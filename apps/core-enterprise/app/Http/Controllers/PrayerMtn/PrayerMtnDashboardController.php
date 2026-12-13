<?php

namespace App\Http\Controllers\PrayerMtn;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Entity;
use App\Models\PrayerMtn\Booking;
use App\Models\PrayerMtn\BookingPayment;
use App\Models\PrayerMtn\Facility;
use App\Services\AuditService;
use App\Services\PrayerMtn\RetreatBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class PrayerMtnDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $entity = Entity::where('code', 'PRAYER_MTN')->firstOrFail();
        $user = $request->user();
        abort_unless(in_array($entity->id, $user->accessibleEntityIds(), true), 403);

        $today = now()->toDateString();

        $facilities = Facility::orderBy('id')->get()->map(function (Facility $facility) use ($today) {
            $activeBooking = $facility->bookings()
                ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                ->where('check_in_date', '<=', $today)
                ->where('check_out_date', '>', $today)
                ->first();

            $upcomingBooking = $facility->bookings()
                ->whereIn('status', ['pending', 'confirmed'])
                ->where('check_in_date', '>', $today)
                ->orderBy('check_in_date')
                ->first();

            return [
                'id' => $facility->id,
                'code' => $facility->code,
                'name' => $facility->name,
                'type' => $facility->type,
                'capacity' => $facility->capacity,
                'rate_per_night' => $facility->rate_per_night,
                'is_available_today' => $activeBooking === null,
                'current_booking' => $activeBooking ? [
                    'reference' => $activeBooking->booking_reference,
                    'guest' => $activeBooking->guest_or_group_name,
                    'check_out' => $activeBooking->check_out_date->toDateString(),
                ] : null,
                'next_booking_date' => $upcomingBooking?->check_in_date->toDateString(),
            ];
        });

        $bookings = Booking::with('facility:id,code,name,rate_per_night')
            ->latest('id')
            ->take(20)
            ->get();

        $domainTotal = (float) BookingPayment::sum('amount');
        $coreGlTotal = (float) $entity->journalEntries()
            ->where('status', 'posted')
            ->join('journal_lines', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->sum('journal_lines.debit');

        $auditTrail = AuditLog::with('user:id,name')
            ->where('entity_id', $entity->id)
            ->latest('id')
            ->take(10)
            ->get();

        return Inertia::render('PrayerMtn/Index', [
            'facilities' => $facilities,
            'bookings' => $bookings,
            'permissions' => [
                'can_configure_facilities' => $user->canConfigureEntity($entity->id),
                'can_create_bookings' => $user->canManageOperations($entity->id),
                'can_record_payments' => $user->canRecordPayments($entity->id),
            ],
            'reconciliation' => [
                'domain_total' => $domainTotal,
                'core_gl_total' => $coreGlTotal,
            ],
            'auditTrail' => $auditTrail,
        ]);
    }

    public function storeFacility(Request $request): RedirectResponse
    {
        $entity = Entity::where('code', 'PRAYER_MTN')->firstOrFail();
        abort_unless($request->user()->canConfigureEntity($entity->id), 403, 'Only Facility Managers can provision facilities.');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:prayer_mtn_pgsql.facilities,code'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:cottage,dormitory,conference_hall,campsite'],
            'capacity' => ['required', 'integer', 'min:1'],
            'rate_per_night' => ['required', 'numeric', 'min:0'],
        ]);

        $facility = Facility::create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => true,
        ]);

        AuditService::log('prayer_mtn.facility_created', $entity->id, Facility::class, $facility->id, [
            'code' => $facility->code,
            'name' => $facility->name,
            'rate_per_night' => $facility->rate_per_night,
        ]);

        return back()->with('success', "Facility {$facility->name} added.");
    }

    public function storeBooking(Request $request, RetreatBookingService $service): RedirectResponse
    {
        $entity = Entity::where('code', 'PRAYER_MTN')->firstOrFail();
        abort_unless($request->user()->canManageOperations($entity->id), 403, 'Unauthorized to create bookings.');

        $validated = $request->validate([
            'facility_id' => ['required', 'integer'],
            'guest_or_group_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'source_entity_code' => ['nullable', 'string', 'max:20'],
            'guests_count' => ['required', 'integer', 'min:1'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
        ]);

        try {
            $service->createBooking($validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['facility_id' => $e->getMessage()]);
        }

        return back()->with('success', 'Retreat booking created and logged.');
    }

    public function storePayment(Request $request, RetreatBookingService $service): RedirectResponse
    {
        $entity = Entity::where('code', 'PRAYER_MTN')->firstOrFail();
        abort_unless($request->user()->canRecordPayments($entity->id), 403, 'Unauthorized to record payments.');

        $validated = $request->validate([
            'booking_id' => ['required', 'integer'],
            'reference_number' => ['required', 'string', 'max:50', 'unique:prayer_mtn_pgsql.booking_payments,reference_number'],
            'payment_method' => ['required', 'in:mpesa,cash,bank_transfer,internal_transfer'],
            'amount' => ['required', 'numeric', 'min:1'],
            'paid_date' => ['required', 'date'],
        ]);

        $service->recordPayment($validated);

        return back()->with('success', 'Booking payment recorded, audited, and queued for Core GL.');
    }
}
