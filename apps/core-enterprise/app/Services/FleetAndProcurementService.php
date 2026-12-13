<?php

namespace App\Services;

use App\Models\Entity;
use App\Models\FuelLog;
use App\Models\PurchaseRequisition;
use App\Models\Vehicle;
use App\Models\VehicleTrip;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FleetAndProcurementService
{
    public function dispatchTrip(array $data): VehicleTrip
    {
        return DB::transaction(function () use ($data) {
            $vehicle = Vehicle::lockForUpdate()->findOrFail($data['vehicle_id']);

            if ($vehicle->status !== 'available') {
                throw new InvalidArgumentException("Vehicle {$vehicle->registration_number} is currently {$vehicle->status}.");
            }

            $startKm = (int) $data['odometer_start_km'];
            if ($startKm < $vehicle->current_odometer_km) {
                throw new InvalidArgumentException("Start odometer ({$startKm} km) cannot be less than vehicle odometer ({$vehicle->current_odometer_km} km).");
            }

            $nextSeq = (VehicleTrip::max('id') ?? 0) + 1;
            $tripNumber = sprintf('TRIP-%s-%04d', date('Y'), $nextSeq);

            $trip = VehicleTrip::create([
                'vehicle_id' => $vehicle->id,
                'utilizing_entity_id' => $data['utilizing_entity_id'],
                'trip_number' => $tripNumber,
                'driver_name' => $data['driver_name'],
                'destination' => $data['destination'],
                'purpose' => $data['purpose'],
                'odometer_start_km' => $startKm,
                'trip_date' => $data['trip_date'],
                'status' => 'in_progress',
            ]);

            $vehicle->update(['status' => 'on_trip', 'current_odometer_km' => $startKm]);

            AuditService::log('fleet.trip_dispatched', $trip->utilizing_entity_id, VehicleTrip::class, $trip->id, [
                'trip_number' => $tripNumber,
                'vehicle' => $vehicle->registration_number,
                'driver' => $trip->driver_name,
                'destination' => $trip->destination,
            ]);

            return $trip;
        });
    }

    public function completeTrip(VehicleTrip $trip, int $endOdometerKm): VehicleTrip
    {
        return DB::transaction(function () use ($trip, $endOdometerKm) {
            $lockedTrip = VehicleTrip::lockForUpdate()->with('vehicle')->findOrFail($trip->id);

            if ($endOdometerKm <= $lockedTrip->odometer_start_km) {
                throw new InvalidArgumentException("End odometer must exceed start odometer ({$lockedTrip->odometer_start_km} km).");
            }

            $distance = $endOdometerKm - $lockedTrip->odometer_start_km;

            $lockedTrip->update([
                'odometer_end_km' => $endOdometerKm,
                'status' => 'completed',
            ]);

            $lockedTrip->vehicle->update([
                'status' => 'available',
                'current_odometer_km' => $endOdometerKm,
            ]);

            AuditService::log('fleet.trip_completed', $lockedTrip->utilizing_entity_id, VehicleTrip::class, $lockedTrip->id, [
                'trip_number' => $lockedTrip->trip_number,
                'distance_km' => $distance,
                'end_odometer' => $endOdometerKm,
            ]);

            return $lockedTrip;
        });
    }

    public function recordFuel(array $data, LedgerPostingService $ledger): FuelLog
    {
        return DB::transaction(function () use ($data, $ledger) {
            $vehicle = Vehicle::lockForUpdate()->findOrFail($data['vehicle_id']);
            $odo = (int) $data['odometer_km'];
            $liters = (float) $data['liters'];
            $cost = (float) $data['total_cost'];

            if ($odo < $vehicle->current_odometer_km) {
                throw new InvalidArgumentException("Fuel odometer ({$odo} km) cannot be below current odometer ({$vehicle->current_odometer_km} km).");
            }

            $lastFuel = FuelLog::where('vehicle_id', $vehicle->id)->latest('id')->first();
            $kmPerLiter = null;
            $auditFlagged = false;

            if ($lastFuel && $odo > $lastFuel->odometer_km && $liters > 0) {
                $kmPerLiter = round(($odo - $lastFuel->odometer_km) / $liters, 2);
                if ($kmPerLiter < 4.0) {
                    $auditFlagged = true; // Flag abnormal fuel draw for Internal Auditor
                }
            }

            $fuel = FuelLog::create([
                'vehicle_id' => $vehicle->id,
                'charged_entity_id' => $data['charged_entity_id'],
                'receipt_number' => strtoupper(trim($data['receipt_number'])),
                'station_name' => $data['station_name'],
                'liters' => $liters,
                'total_cost' => $cost,
                'odometer_km' => $odo,
                'computed_km_per_liter' => $kmPerLiter,
                'audit_flagged' => $auditFlagged,
                'fuel_date' => $data['fuel_date'],
            ]);

            $vehicle->update(['current_odometer_km' => $odo]);

            $entity = Entity::findOrFail($fuel->charged_entity_id);
            $ledger->postEntry(
                entityCode: $entity->code,
                referenceNumber: $fuel->receipt_number,
                description: "Fuel ({$fuel->liters}L @ {$fuel->station_name}) - {$vehicle->registration_number}",
                entryDate: $fuel->fuel_date->toDateString(),
                lines: [
                    ['account_code' => '5100', 'debit' => $cost],
                    ['account_code' => '1000', 'credit' => $cost],
                ],
                sourceModule: 'fleet'
            );

            AuditService::log('fleet.fuel_recorded', $entity->id, FuelLog::class, $fuel->id, [
                'vehicle' => $vehicle->registration_number,
                'liters' => $liters,
                'cost' => $cost,
                'km_per_liter' => $kmPerLiter,
                'audit_flagged' => $auditFlagged,
            ]);

            return $fuel;
        });
    }

    public function approveRequisition(PurchaseRequisition $pr): PurchaseRequisition
    {
        if ($pr->status !== 'pending_approval') {
            throw new InvalidArgumentException("Requisition {$pr->requisition_number} is already {$pr->status}.");
        }

        $pr->update([
            'status' => 'approved_lpo',
            'approved_by' => Auth::id(),
        ]);

        AuditService::log('procurement.lpo_approved', $pr->entity_id, PurchaseRequisition::class, $pr->id, [
            'requisition_number' => $pr->requisition_number,
            'amount' => $pr->estimated_amount,
        ]);

        return $pr;
    }

    public function receiveAndPostGrn(PurchaseRequisition $pr, LedgerPostingService $ledger): PurchaseRequisition
    {
        if ($pr->status !== 'approved_lpo') {
            throw new InvalidArgumentException('Only approved LPOs can be received.');
        }

        return DB::transaction(function () use ($pr, $ledger) {
            $lockedPr = PurchaseRequisition::lockForUpdate()->with(['entity', 'supplier'])->findOrFail($pr->id);
            $amount = (float) $lockedPr->estimated_amount;

            $ledger->postEntry(
                entityCode: $lockedPr->entity->code,
                referenceNumber: 'GRN-' . $lockedPr->requisition_number,
                description: "Procurement GRN {$lockedPr->requisition_number} ({$lockedPr->supplier->name}): {$lockedPr->item_summary}",
                entryDate: now()->toDateString(),
                lines: [
                    ['account_code' => $lockedPr->expense_account_code, 'debit' => $amount],
                    ['account_code' => '2100', 'credit' => $amount], // Accounts Payable
                ],
                sourceModule: 'procurement'
            );

            $lockedPr->update(['status' => 'received_posted']);

            AuditService::log('procurement.grn_posted', $lockedPr->entity_id, PurchaseRequisition::class, $lockedPr->id, [
                'requisition_number' => $lockedPr->requisition_number,
                'supplier' => $lockedPr->supplier->name,
                'amount' => $amount,
            ]);

            return $lockedPr;
        });
    }
}

