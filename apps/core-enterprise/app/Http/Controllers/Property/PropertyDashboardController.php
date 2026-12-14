<?php

namespace App\Http\Controllers\Property;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Entity;
use App\Models\Property\ConstructionBoq;
use App\Models\Property\Property;
use App\Models\Property\PropertyUnit;
use App\Models\Property\RentPayment;
use App\Services\AuditService;
use App\Services\Property\PropertyManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class PropertyDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $entity = Entity::where('code', 'PROPERTY')->firstOrFail();
        $user = $request->user();
        abort_unless(in_array($entity->id, $user->accessibleEntityIds(), true), 403);

        $properties = Property::withCount('units')->orderBy('id')->get();
        $units = PropertyUnit::with('property:id,code,name')->orderBy('unit_code')->get();
        $boqs = ConstructionBoq::with('property:id,code,name')->latest('id')->get();

        $domainRentTotal = (float) RentPayment::sum('amount');
        $auditTrail = AuditLog::with('user:id,name')
            ->where('entity_id', $entity->id)
            ->latest('id')
            ->take(10)
            ->get();

        return Inertia::render('Property/Index', [
            'properties' => $properties,
            'units' => $units,
            'boqs' => $boqs,
            'rentCollectedTotal' => $domainRentTotal,
            'permissions' => [
                'can_configure' => $user->canConfigureEntity($entity->id),
                'can_manage_leases' => $user->canManageOperations($entity->id),
                'can_record_payments' => $user->canRecordPayments($entity->id),
            ],
            'auditTrail' => $auditTrail,
        ]);
    }

    public function storeProperty(Request $request): RedirectResponse
    {
        $entity = Entity::where('code', 'PROPERTY')->firstOrFail();
        abort_unless($request->user()->canConfigureEntity($entity->id), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:25', 'unique:property_pgsql.properties,code'],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:commercial,residential,mixed_use,development_site'],
        ]);

        $prop = Property::create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
        ]);

        AuditService::log('property.asset_registered', $entity->id, Property::class, $prop->id, ['code' => $prop->code]);

        return back()->with('success', "Property {$prop->name} registered.");
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $entity = Entity::where('code', 'PROPERTY')->firstOrFail();
        abort_unless($request->user()->canManageOperations($entity->id), 403);

        $validated = $request->validate([
            'property_id' => ['required', 'integer'],
            'unit_code' => ['required', 'string', 'max:30', 'unique:property_pgsql.property_units,unit_code'],
            'tenant_name' => ['nullable', 'string', 'max:120'],
            'tenant_phone' => ['nullable', 'string', 'max:30'],
            'monthly_rent' => ['required', 'numeric', 'min:0'],
        ]);

        $unit = PropertyUnit::create([
            ...$validated,
            'unit_code' => strtoupper(trim($validated['unit_code'])),
            'status' => ! empty($validated['tenant_name']) ? 'occupied' : 'vacant',
        ]);

        AuditService::log('property.unit_created', $entity->id, PropertyUnit::class, $unit->id, ['unit' => $unit->unit_code]);

        return back()->with('success', "Unit {$unit->unit_code} added.");
    }

    public function storeRent(Request $request, PropertyManagementService $service): RedirectResponse
    {
        $entity = Entity::where('code', 'PROPERTY')->firstOrFail();
        abort_unless($request->user()->canRecordPayments($entity->id), 403);

        $validated = $request->validate([
            'property_unit_id' => ['required', 'integer'],
            'reference_number' => ['required', 'string', 'max:50', 'unique:property_pgsql.rent_payments,reference_number'],
            'billing_month' => ['required', 'string', 'max:10'],
            'payment_method' => ['required', 'in:mpesa,bank_transfer,cheque,cash'],
            'amount' => ['required', 'numeric', 'min:1'],
            'paid_date' => ['required', 'date'],
        ]);

        $service->recordRentPayment($validated);

        return back()->with('success', 'Rent payment recorded, audited, and queued for Core GL.');
    }

    public function payoutBoq(Request $request, ConstructionBoq $boq, PropertyManagementService $service): RedirectResponse
    {
        $entity = Entity::where('code', 'PROPERTY')->firstOrFail();
        abort_unless($request->user()->canConfigureEntity($entity->id), 403);

        $validated = $request->validate([
            'reference_number' => ['required', 'string', 'max:50'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $service->recordBoqPayout($boq, $validated['reference_number'], (float) $validated['amount']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['boq' => $e->getMessage()]);
        }

        return back()->with('success', "BOQ payout posted for {$boq->boq_code}.");
    }
}
