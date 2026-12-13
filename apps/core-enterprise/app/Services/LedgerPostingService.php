<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\Entity;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LedgerPostingService
{
    /**
     * Post a strictly balanced double-entry journal transaction.
     *
     * @param string $entityCode e.g. 'SACCO', 'SCHOOL'
     * @param string $referenceNumber Unique transaction ref (e.g. M-Pesa receipt)
     * @param string $description Narration
     * @param string $entryDate YYYY-MM-DD
     * @param array<int, array{account_code: string, debit?: float|string, credit?: float|string}> $lines
     * @param string $sourceModule
     */
    public function postEntry(

        string $entityCode,
        string $referenceNumber,
        string $description,
        string $entryDate,
        array $lines,
        string $sourceModule = 'core'
    ): JournalEntry {

        $closedPeriod = \App\Models\FiscalPeriod::where('status', 'closed')
            ->where('start_date', '<=', $entryDate)
            ->where('end_date', '>=', $entryDate)
            ->first();

        if ($closedPeriod) {
            throw new InvalidArgumentException(
                "Accounting period {$closedPeriod->name} ({$closedPeriod->period_code}) is CLOSED by Audit. Entries cannot be posted to {$entryDate}."
            );
        }
        
        if (count($lines) < 2) {
            throw new InvalidArgumentException('A journal entry requires at least two lines.');
        }

        // Compare in integer cents to prevent floating-point rounding drift
        $totalDebitCents = 0;
        $totalCreditCents = 0;

        foreach ($lines as $line) {
            $debit = (float) ($line['debit'] ?? 0);
            $credit = (float) ($line['credit'] ?? 0);

            if ($debit < 0 || $credit < 0) {
                throw new InvalidArgumentException('Debit and credit amounts cannot be negative.');
            }
            if ($debit > 0 && $credit > 0) {
                throw new InvalidArgumentException('A single journal line cannot have both debit and credit.');
            }

            $totalDebitCents += (int) round($debit * 100);
            $totalCreditCents += (int) round($credit * 100);
        }

        if ($totalDebitCents === 0 || $totalDebitCents !== $totalCreditCents) {
            throw new InvalidArgumentException(
                sprintf('Unbalanced journal entry: Debits (%d cents) != Credits (%d cents).', $totalDebitCents, $totalCreditCents)
            );
        }

        return DB::transaction(function () use ($entityCode, $referenceNumber, $description, $entryDate, $lines, $sourceModule) {
            $entity = Entity::where('code', $entityCode)->where('is_active', true)->firstOrFail();

            $entry = JournalEntry::create([
                'entity_id' => $entity->id,
                'reference_number' => $referenceNumber,
                'description' => $description,
                'entry_date' => $entryDate,
                'source_module' => $sourceModule,
                'status' => 'posted',
            ]);

            foreach ($lines as $line) {
                $account = ChartOfAccount::where('account_code', $line['account_code'])
                    ->where('is_active', true)
                    ->firstOrFail();

                $entry->lines()->create([
                    'account_id' => $account->id,
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                ]);
            }

            return $entry->load('lines.account', 'entity');
        });
    }
}

