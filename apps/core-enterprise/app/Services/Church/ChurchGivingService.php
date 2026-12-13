<?php

namespace App\Services\Church;

use App\Jobs\RecordExternalJournalEntry;
use App\Models\Church\Giving;
use App\Models\Church\Pledge;
use App\Models\Entity;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ChurchGivingService
{
    /**
     * Record a church giving/tithe/pledge in church_db, log an immutable audit event,
     * and dispatch a balanced double-entry journal to Core GL via Redis.
     */
    public function recordGiving(array $data): Giving
    {
        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            throw new InvalidArgumentException('Giving amount must be greater than zero.');
        }

        return DB::connection('church_pgsql')->transaction(function () use ($data, $amount) {
            $giving = Giving::create([
                'congregation_id' => $data['congregation_id'],
                'member_id' => $data['member_id'] ?? null,
                'pledge_id' => $data['pledge_id'] ?? null,
                'reference_number' => strtoupper(trim($data['reference_number'])),
                'category' => $data['category'],
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'given_date' => $data['given_date'],
                'synced_to_core' => true,
            ]);

            // If tied to a building/project pledge, update paid_amount and status atomically
            if (! empty($data['pledge_id'])) {
                $pledge = Pledge::lockForUpdate()->findOrFail($data['pledge_id']);
                $pledge->paid_amount = (float) $pledge->paid_amount + $amount;
                if ((float) $pledge->paid_amount >= (float) $pledge->target_amount) {
                    $pledge->status = 'fulfilled';
                }
                $pledge->save();
            }

            $giving->load(['congregation', 'member']);
            $churchEntityId = Entity::where('code', 'CHURCH')->value('id');

            // 1. Immutable Audit Log in core_enterprise_db
            AuditService::log(
                action: 'church.giving_recorded',
                entityId: $churchEntityId,
                auditableType: Giving::class,
                auditableId: $giving->id,
                metadata: [
                    'reference_number' => $giving->reference_number,
                    'congregation' => $giving->congregation?->code,
                    'category' => $giving->category,
                    'payment_method' => $giving->payment_method,
                    'amount' => $giving->amount,
                    'member_number' => $giving->member?->member_number,
                ]
            );

            // 2. Dispatch Double-Entry Journal to Core GL via Redis
            $debitAccount = $giving->payment_method === 'bank_transfer' ? '1010' : '1000';
            $donorLabel = $giving->member
                ? "{$giving->member->first_name} {$giving->member->last_name} ({$giving->member->member_number})"
                : 'General Congregation';

            RecordExternalJournalEntry::dispatch(
                entityCode: 'CHURCH',
                referenceNumber: $giving->reference_number,
                description: sprintf(
                    '[%s] %s - %s (%s)',
                    $giving->congregation->code,
                    ucfirst(str_replace('_', ' ', $giving->category)),
                    $donorLabel,
                    strtoupper($giving->payment_method)
                ),
                entryDate: $giving->given_date->toDateString(),
                lines: [
                    ['account_code' => $debitAccount, 'debit' => $amount],
                    ['account_code' => '4100', 'credit' => $amount],
                ],
                sourceModule: 'church'
            );

            return $giving;
        });
    }
}

