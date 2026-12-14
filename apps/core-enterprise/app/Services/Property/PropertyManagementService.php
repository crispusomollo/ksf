<?php

namespace App\Services\Property;

use App\Jobs\RecordExternalJournalEntry;
use App\Models\Entity;
use App\Models\Property\ConstructionBoq;
use App\Models\Property\PropertyUnit;
use App\Models\Property\RentPayment;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PropertyManagementService
{
    public function recordRentPayment(array $data): RentPayment
    {
        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            throw new InvalidArgumentException('Rent payment amount must be greater than zero.');
        }

        return DB::connection('property_pgsql')->transaction(function () use ($data, $amount) {
            $unit = PropertyUnit::with('property')->findOrFail($data['property_unit_id']);

            $payment = RentPayment::create([
                'property_unit_id' => $unit->id,
                'reference_number' => strtoupper(trim($data['reference_number'])),
                'billing_month' => $data['billing_month'],
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'paid_date' => $data['paid_date'],
                'synced_to_core' => true,
            ]);

            $entityId = Entity::where('code', 'PROPERTY')->value('id');
            AuditService::log('property.rent_collected', $entityId, RentPayment::class, $payment->id, [
                'unit' => $unit->unit_code,
                'tenant' => $unit->tenant_name,
                'month' => $payment->billing_month,
                'reference_number' => $payment->reference_number,
                'amount' => $amount,
            ]);

            $debitAccount = in_array($payment->payment_method, ['bank_transfer', 'cheque'], true) ? '1010' : '1000';

            RecordExternalJournalEntry::dispatch(
                entityCode: 'PROPERTY',
                referenceNumber: $payment->reference_number,
                description: sprintf(
                    '[%s] Rent %s (%s) - %s',
                    $unit->unit_code,
                    $payment->billing_month,
                    $unit->tenant_name ?? 'Tenant',
                    strtoupper($payment->payment_method)
                ),
                entryDate: $payment->paid_date->toDateString(),
                lines: [
                    ['account_code' => $debitAccount, 'debit' => $amount],
                    ['account_code' => '4200', 'credit' => $amount],
                ],
                sourceModule: 'property'
            );

            return $payment;
        });
    }

    public function recordBoqPayout(ConstructionBoq $boq, string $referenceNumber, float $amount): ConstructionBoq
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payout amount must be greater than zero.');
        }

        return DB::connection('property_pgsql')->transaction(function () use ($boq, $referenceNumber, $amount) {
            $lockedBoq = ConstructionBoq::lockForUpdate()->with('property')->findOrFail($boq->id);

            $newSpent = (float) $lockedBoq->spent_amount + $amount;
            if ($newSpent > (float) $lockedBoq->budget_amount) {
                throw new InvalidArgumentException(
                    sprintf(
                        'BOQ Budget Guard: Payout exceeds remaining BOQ budget (Remaining: KES %.2f).',
                        (float) $lockedBoq->budget_amount - (float) $lockedBoq->spent_amount
                    )
                );
            }

            $lockedBoq->spent_amount = $newSpent;
            if ($newSpent === (float) $lockedBoq->budget_amount) {
                $lockedBoq->status = 'completed';
            }
            $lockedBoq->save();

            $entityId = Entity::where('code', 'PROPERTY')->value('id');
            AuditService::log('property.boq_payout_posted', $entityId, ConstructionBoq::class, $lockedBoq->id, [
                'boq_code' => $lockedBoq->boq_code,
                'contractor' => $lockedBoq->contractor_name,
                'reference_number' => strtoupper(trim($referenceNumber)),
                'amount' => $amount,
                'spent_to_date' => $newSpent,
            ]);

            RecordExternalJournalEntry::dispatch(
                entityCode: 'PROPERTY',
                referenceNumber: strtoupper(trim($referenceNumber)),
                description: "BOQ Payout {$lockedBoq->boq_code} ({$lockedBoq->contractor_name}): {$lockedBoq->milestone_name}",
                entryDate: now()->toDateString(),
                lines: [
                    ['account_code' => '5100', 'debit' => $amount],
                    ['account_code' => '1010', 'credit' => $amount],
                ],
                sourceModule: 'property'
            );

            return $lockedBoq;
        });
    }
}

