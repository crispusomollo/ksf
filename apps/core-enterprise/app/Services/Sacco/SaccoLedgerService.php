<?php

namespace App\Services\Sacco;

use App\Jobs\RecordExternalJournalEntry;
use App\Models\Entity;
use App\Models\Sacco\Loan;
use App\Models\Sacco\LoanProduct;
use App\Models\Sacco\SaccoMember;
use App\Models\Sacco\SaccoTransaction;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SaccoLedgerService
{
    public function recordContribution(array $data): SaccoTransaction
    {
        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            throw new InvalidArgumentException('Contribution amount must be greater than zero.');
        }

        return DB::connection('sacco_pgsql')->transaction(function () use ($data, $amount) {
            $member = SaccoMember::lockForUpdate()->findOrFail($data['sacco_member_id']);

            $tx = SaccoTransaction::create([
                'sacco_member_id' => $member->id,
                'reference_number' => strtoupper(trim($data['reference_number'])),
                'type' => $data['type'], // 'share_capital' or 'deposit'
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'transaction_date' => $data['transaction_date'],
                'synced_to_core' => true,
            ]);

            if ($tx->type === 'share_capital') {
                $member->share_capital_balance = (float) $member->share_capital_balance + $amount;
            } else {
                $member->deposits_balance = (float) $member->deposits_balance + $amount;
            }
            $member->save();

            $entityId = Entity::where('code', 'SACCO')->value('id');
            AuditService::log("sacco.{$tx->type}_recorded", $entityId, SaccoTransaction::class, $tx->id, [
                'reference_number' => $tx->reference_number,
                'member_number' => $member->member_number,
                'amount' => $amount,
                'new_deposits_bal' => $member->deposits_balance,
                'new_shares_bal' => $member->share_capital_balance,
            ]);

            $debitAccount = $tx->payment_method === 'bank_transfer' ? '1010' : '1000';

            RecordExternalJournalEntry::dispatch(
                entityCode: 'SACCO',
                referenceNumber: $tx->reference_number,
                description: sprintf(
                    '[%s] %s - %s %s (%s)',
                    $member->member_number,
                    ucfirst(str_replace('_', ' ', $tx->type)),
                    $member->first_name,
                    $member->last_name,
                    strtoupper($tx->payment_method)
                ),
                entryDate: $tx->transaction_date->toDateString(),
                lines: [
                    ['account_code' => $debitAccount, 'debit' => $amount],
                    ['account_code' => '2000', 'credit' => $amount],
                ],
                sourceModule: 'sacco'
            );

            return $tx;
        });
    }

    public function applyLoan(array $data): Loan
    {
        $member = SaccoMember::where('status', 'active')->findOrFail($data['sacco_member_id']);
        $product = LoanProduct::where('is_active', true)->findOrFail($data['loan_product_id']);
        $principal = (float) $data['principal_amount'];

        $maxEligible = (float) $member->deposits_balance * (float) $product->deposit_multiplier;
        if ($principal > $maxEligible) {
            throw new InvalidArgumentException(
                sprintf('Loan exceeds %.1fx deposit limit (Max eligible: KES %.2f).', $product->deposit_multiplier, $maxEligible)
            );
        }

        if ((int) $data['term_months'] > $product->max_months) {
            throw new InvalidArgumentException("Term cannot exceed {$product->max_months} months for {$product->name}.");
        }

        $nextSeq = (Loan::max('id') ?? 0) + 1;
        $loanNumber = sprintf('LN-%s-%04d', date('Y'), $nextSeq);

        $loan = Loan::create([
            'sacco_member_id' => $member->id,
            'loan_product_id' => $product->id,
            'loan_number' => $loanNumber,
            'principal_amount' => $principal,
            'interest_rate' => $product->annual_interest_rate,
            'term_months' => (int) $data['term_months'],
            'principal_balance' => $principal,
            'applied_date' => now()->toDateString(),
            'status' => 'pending_approval',
        ]);

        $entityId = Entity::where('code', 'SACCO')->value('id');
        AuditService::log('sacco.loan_applied', $entityId, Loan::class, $loan->id, [
            'loan_number' => $loanNumber,
            'member_number' => $member->member_number,
            'principal' => $principal,
            'product' => $product->code,
        ]);

        return $loan;
    }

    public function disburseLoan(Loan $loan, string $referenceNumber): SaccoTransaction
    {
        if (! in_array($loan->status, ['pending_approval', 'approved'], true)) {
            throw new InvalidArgumentException("Loan {$loan->loan_number} is already {$loan->status}.");
        }

        return DB::connection('sacco_pgsql')->transaction(function () use ($loan, $referenceNumber) {
            $lockedLoan = Loan::lockForUpdate()->with('member')->findOrFail($loan->id);
            $amount = (float) $lockedLoan->principal_amount;

            $tx = SaccoTransaction::create([
                'sacco_member_id' => $lockedLoan->sacco_member_id,
                'loan_id' => $lockedLoan->id,
                'reference_number' => strtoupper(trim($referenceNumber)),
                'type' => 'loan_disbursement',
                'payment_method' => 'mpesa',
                'amount' => $amount,
                'transaction_date' => now()->toDateString(),
                'synced_to_core' => true,
            ]);

            $lockedLoan->update([
                'status' => 'disbursed',
                'disbursed_date' => now()->toDateString(),
            ]);

            $entityId = Entity::where('code', 'SACCO')->value('id');
            AuditService::log('sacco.loan_disbursed', $entityId, Loan::class, $lockedLoan->id, [
                'loan_number' => $lockedLoan->loan_number,
                'reference_number' => $tx->reference_number,
                'amount' => $amount,
            ]);

            // Core GL: Debit Loans Receivable (1200), Credit Cash/M-Pesa Clearing (1000)
            RecordExternalJournalEntry::dispatch(
                entityCode: 'SACCO',
                referenceNumber: $tx->reference_number,
                description: "Loan Disbursement {$lockedLoan->loan_number} - {$lockedLoan->member->first_name} {$lockedLoan->member->last_name}",
                entryDate: now()->toDateString(),
                lines: [
                    ['account_code' => '1200', 'debit' => $amount],
                    ['account_code' => '1000', 'credit' => $amount],
                ],
                sourceModule: 'sacco'
            );

            return $tx;
        });
    }

    public function recordLoanRepayment(array $data): SaccoTransaction
    {
        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            throw new InvalidArgumentException('Repayment amount must be greater than zero.');
        }

        return DB::connection('sacco_pgsql')->transaction(function () use ($data, $amount) {
            $loan = Loan::lockForUpdate()->with('member')->findOrFail($data['loan_id']);

            $tx = SaccoTransaction::create([
                'sacco_member_id' => $loan->sacco_member_id,
                'loan_id' => $loan->id,
                'reference_number' => strtoupper(trim($data['reference_number'])),
                'type' => 'loan_repayment',
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'transaction_date' => $data['transaction_date'],
                'synced_to_core' => true,
            ]);

            $loan->principal_balance = max(0, (float) $loan->principal_balance - $amount);
            if ((float) $loan->principal_balance === 0.0) {
                $loan->status = 'cleared';
            }
            $loan->save();

            $entityId = Entity::where('code', 'SACCO')->value('id');
            AuditService::log('sacco.loan_repayment_recorded', $entityId, SaccoTransaction::class, $tx->id, [
                'loan_number' => $loan->loan_number,
                'reference_number' => $tx->reference_number,
                'amount' => $amount,
                'remaining_principal' => $loan->principal_balance,
            ]);

            // Core GL: Debit Cash/M-Pesa (1000), Credit Loans Receivable (1200)
            RecordExternalJournalEntry::dispatch(
                entityCode: 'SACCO',
                referenceNumber: $tx->reference_number,
                description: "Loan Repayment {$loan->loan_number} - {$loan->member->first_name} {$loan->member->last_name}",
                entryDate: $tx->transaction_date->toDateString(),
                lines: [
                    ['account_code' => '1000', 'debit' => $amount],
                    ['account_code' => '1200', 'credit' => $amount],
                ],
                sourceModule: 'sacco'
            );

            return $tx;
        });
    }
}

