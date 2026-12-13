<?php

namespace App\Http\Controllers\Media;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Entity;
use App\Models\Media\Campaign;
use App\Models\Media\CampaignPayment;
use App\Models\Media\RateCard;
use App\Services\AuditService;
use App\Services\Media\MediaAdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MediaDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $entity = Entity::where('code', 'MEDIA')->firstOrFail();
        $user = $request->user();
        abort_unless(in_array($entity->id, $user->accessibleEntityIds(), true), 403);

        $rateCards = RateCard::withCount('campaigns')->orderBy('id')->get();
        $campaigns = Campaign::with('rateCard:id,code,name,channel,unit_label')
            ->latest('id')
            ->take(20)
            ->get();

        $domainTotal = (float) CampaignPayment::sum('amount');
        $coreGlTotal = (float) $entity->journalEntries()
            ->where('status', 'posted')
            ->join('journal_lines', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->sum('journal_lines.debit');

        $auditTrail = AuditLog::with('user:id,name')
            ->where('entity_id', $entity->id)
            ->latest('id')
            ->take(10)
            ->get();

        return Inertia::render('Media/Index', [
            'rateCards' => $rateCards,
            'campaigns' => $campaigns,
            'permissions' => [
                'can_configure_rates' => $user->canConfigureEntity($entity->id),
                'can_manage_campaigns' => $user->canManageOperations($entity->id),
                'can_record_payments' => $user->canRecordPayments($entity->id),
            ],
            'reconciliation' => [
                'domain_total' => $domainTotal,
                'core_gl_total' => $coreGlTotal,
            ],
            'auditTrail' => $auditTrail,
        ]);
    }

    public function storeRateCard(Request $request): RedirectResponse
    {
        $entity = Entity::where('code', 'MEDIA')->firstOrFail();
        abort_unless($request->user()->canConfigureEntity($entity->id), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:25', 'unique:media_pgsql.rate_cards,code'],
            'name' => ['required', 'string', 'max:120'],
            'channel' => ['required', 'in:tv,radio,digital,livestream,production'],
            'unit_label' => ['required', 'string', 'max:40'],
            'unit_rate' => ['required', 'numeric', 'min:0'],
        ]);

        $rate = RateCard::create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => true,
        ]);

        AuditService::log('media.rate_card_created', $entity->id, RateCard::class, $rate->id, [
            'code' => $rate->code,
            'unit_rate' => $rate->unit_rate,
        ]);

        return back()->with('success', "Rate card {$rate->name} added.");
    }

    public function storeCampaign(Request $request, MediaAdService $service): RedirectResponse
    {
        $entity = Entity::where('code', 'MEDIA')->firstOrFail();
        abort_unless($request->user()->canManageOperations($entity->id), 403);

        $validated = $request->validate([
            'rate_card_id' => ['required', 'integer'],
            'client_name' => ['required', 'string', 'max:120'],
            'client_phone' => ['nullable', 'string', 'max:30'],
            'source_entity_code' => ['nullable', 'string', 'max:20'],
            'quantity' => ['required', 'integer', 'min:1'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $service->scheduleCampaign($validated);

        return back()->with('success', 'Media campaign scheduled and audited.');
    }

    public function storePayment(Request $request, MediaAdService $service): RedirectResponse
    {
        $entity = Entity::where('code', 'MEDIA')->firstOrFail();
        abort_unless($request->user()->canRecordPayments($entity->id), 403);

        $validated = $request->validate([
            'campaign_id' => ['required', 'integer'],
            'reference_number' => ['required', 'string', 'max:50', 'unique:media_pgsql.campaign_payments,reference_number'],
            'payment_method' => ['required', 'in:mpesa,cash,bank_transfer,cheque,internal_transfer'],
            'amount' => ['required', 'numeric', 'min:1'],
            'paid_date' => ['required', 'date'],
        ]);

        $service->recordPayment($validated);

        return back()->with('success', 'Campaign payment recorded, audited, and queued for Core GL.');
    }
}
