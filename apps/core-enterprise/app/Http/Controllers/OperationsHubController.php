<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Entity;
use App\Models\FuelLog;
use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use App\Models\Vehicle;
use App\Models\VehicleTrip;
use App\Services\AuditService;
use App\Services\FleetAndProcurementService;
use App\Services\LedgerPostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class OperationsHubController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $accessibleIds = $user->accessibleEntityIds();

        return Inertia::render('Operations/FleetProcurement', [
            'entities' => Entity::whereIn('id', $accessibleIds)->orderBy('id')->get(['id', 'code', 'name']),
            'vehicles' => Vehicle::with('primaryEntity:id,code,name')->orderBy('registration_number')->get(),
            'trips' => VehicleTrip::with(['vehicle:id,registration_number,make_model', 'utilizingEntity:id,code,name'])
                ->whereIn('utilizing_entity_id', $accessibleIds)
                ->latest('id')
                ->take(15)
                ->get(),
            'fuelLogs' => FuelLog::with(['vehicle:id,registration_number', 'chargedEntity:id,code'])
                ->whereIn('charged_entity_id', $accessibleIds)
                ->latest('id')
                ->take(15)
                ->get(),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'requisitions' => PurchaseRequisition::with(['entity:id,code,name', 'supplier:id,name', 'requester:id,name'])
                ->whereIn('entity_id', $accessibleIds)
                ->latest('id')
                ->take(20)
                ->get(),
            'isGroupAdmin' => $user->isGroupAdmin(),
            'auditTrail' => AuditLog::with('user:id,name')
                ->where(fn ($q) => $q->where('action', 'like', 'fleet.%')->orWhere('action', 'like', 'procurement.%'))
                ->latest('id')
                ->take(12)
                ->get(),
        ]);
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $validated = $request->validate([
            'registration_number' => ['required', 'string', 'max:20', 'unique:vehicles,registration_number'],
            'make_model' => ['required', 'string', 'max:100'],
            'primary_entity_id' => ['required', 'integer', 'exists:entities,id'],
            'current_odometer_km' => ['required', 'integer', 'min:0'],
            'insurance_expiry' => ['nullable', 'date'],
            'ntsa_inspection_expiry' => ['nullable', 'date'],
        ]);

        $vehicle = Vehicle::create([
            ...$validated,
            'registration_number' => strtoupper(trim($validated['registration_number'])),
        ]);

        AuditService::log('fleet.vehicle_registered', $vehicle->primary_entity_id, Vehicle::class, $vehicle->id, [
            'reg' => $vehicle->registration_number,
            'model' => $vehicle->make_model,
        ]);

        return back()->with('success', "Vehicle {$vehicle->registration_number} registered.");
    }

    public function dispatchTrip(Request $request, FleetAndProcurementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer'],
            'utilizing_entity_id' => ['required', 'integer'],
            'driver_name' => ['required', 'string', 'max:100'],
            'destination' => ['required', 'string', 'max:150'],
            'purpose' => ['required', 'string', 'max:200'],
            'odometer_start_km' => ['required', 'integer', 'min:0'],
            'trip_date' => ['required', 'date'],
        ]);

        try {
            $service->dispatchTrip($validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['vehicle_id' => $e->getMessage()]);
        }

        return back()->with('success', 'Trip dispatched and logged.');
    }

    public function completeTrip(Request $request, VehicleTrip $trip, FleetAndProcurementService $service): RedirectResponse
    {
        $validated = $request->validate([
            'odometer_end_km' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $service->completeTrip($trip, (int) $validated['odometer_end_km']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['odometer_end_km' => $e->getMessage()]);
        }

        return back()->with('success', "Trip {$trip->trip_number} completed.");
    }

    public function storeFuel(Request $request, FleetAndProcurementService $service, LedgerPostingService $ledger): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer'],
            'charged_entity_id' => ['required', 'integer'],
            'receipt_number' => ['required', 'string', 'max:50', 'unique:fuel_logs,receipt_number'],
            'station_name' => ['required', 'string', 'max:100'],
            'liters' => ['required', 'numeric', 'min:0.5'],
            'total_cost' => ['required', 'numeric', 'min:1'],
            'odometer_km' => ['required', 'integer', 'min:0'],
            'fuel_date' => ['required', 'date'],
        ]);

        try {
            $service->recordFuel($validated, $ledger);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['odometer_km' => $e->getMessage()]);
        }

        return back()->with('success', 'Fuel entry logged and charged to entity ledger.');
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'kra_pin' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'category' => ['required', 'string', 'max:60'],
        ]);

        $nextSeq = (Supplier::max('id') ?? 0) + 1;
        $supplier = Supplier::create([
            ...$validated,
            'code' => sprintf('SUP-%04d', $nextSeq),
        ]);

        AuditService::log('procurement.supplier_added', null, Supplier::class, $supplier->id, ['name' => $supplier->name]);

        return back()->with('success', "Supplier {$supplier->name} registered.");
    }

    public function storeRequisition(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entity_id' => ['required', 'integer', 'exists:entities,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'item_summary' => ['required', 'string', 'max:255'],
            'estimated_amount' => ['required', 'numeric', 'min:1'],
            'needed_by_date' => ['required', 'date'],
        ]);

        $nextSeq = (PurchaseRequisition::max('id') ?? 0) + 1;
        $pr = PurchaseRequisition::create([
            ...$validated,
            'requisition_number' => sprintf('PR-%s-%04d', date('Y'), $nextSeq),
            'requested_by' => $request->user()->id,
            'status' => 'pending_approval',
        ]);

        AuditService::log('procurement.requisition_created', $pr->entity_id, PurchaseRequisition::class, $pr->id, [
            'pr' => $pr->requisition_number,
            'amount' => $pr->estimated_amount,
        ]);

        return back()->with('success', "Requisition {$pr->requisition_number} submitted for approval.");
    }

    public function approveRequisition(Request $request, PurchaseRequisition $requisition, FleetAndProcurementService $service): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);
        $service->approveRequisition($requisition);

        return back()->with('success', "LPO approved for {$requisition->requisition_number}.");
    }

    public function receiveGrn(Request $request, PurchaseRequisition $requisition, FleetAndProcurementService $service, LedgerPostingService $ledger): RedirectResponse
    {
        abort_unless($request->user()->canRecordPayments($requisition->entity_id), 403);
        $service->receiveAndPostGrn($requisition, $ledger);

        return back()->with('success', "GRN received and posted to Accounts Payable.");
    }
}
