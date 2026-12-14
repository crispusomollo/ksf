<?php

namespace App\Services;

use App\Models\Church\Giving;
use App\Models\Education\FeePayment;
use App\Models\Entity;
use App\Models\FuelLog;
use App\Models\JournalLine;
use App\Models\Media\CampaignPayment;
use App\Models\PrayerMtn\BookingPayment;
use App\Models\Property\RentPayment;
use App\Models\Sacco\SaccoTransaction;
use Illuminate\Support\Facades\DB;

class AuditReconciliationService
{
    public function getCrossDatabaseReconciliation(): array
    {
        $domainSources = [
            'CHURCH' => fn () => (float) Giving::sum('amount'),
            'PRAYER_MTN' => fn () => (float) BookingPayment::sum('amount'),
            'MEDIA' => fn () => (float) CampaignPayment::sum('amount'),
            'SACCO' => fn () => (float) SaccoTransaction::sum('amount'),
            'SCHOOL' => fn () => (float) FeePayment::on('school_pgsql')->sum('amount'),
            'INSTITUTE' => fn () => (float) FeePayment::on('institute_pgsql')->sum('amount'),
            'PROPERTY' => fn () => (float) RentPayment::sum('amount'),
        ];

        $entities = Entity::where('is_active', true)->orderBy('id')->get();

        return $entities->map(function (Entity $entity) use ($domainSources) {
            $domainTotal = isset($domainSources[$entity->code]) ? ($domainSources[$entity->code])() : 0.0;

            $corePostedTotal = (float) $entity->journalEntries()
                ->where('status', 'posted')
                ->where('source_module', '!=', 'core')
                ->join('journal_lines', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                ->sum('journal_lines.debit');

            $variance = round($domainTotal - $corePostedTotal, 2);

            return [
                'entity_id' => $entity->id,
                'code' => $entity->code,
                'name' => $entity->name,
                'has_isolated_db' => isset($domainSources[$entity->code]),
                'domain_db_total' => $domainTotal,
                'core_gl_synced_total' => $corePostedTotal,
                'variance' => $variance,
                'status' => abs($variance) < 0.01 ? 'RECONCILED' : 'VARIANCE_DETECTED',
            ];
        })->all();
    }

    public function getTrialBalanceAndPnl(): array
    {
        $totals = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->where('journal_entries.status', 'posted')
            ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as total_debits, COALESCE(SUM(journal_lines.credit), 0) as total_credits')
            ->first();

        $totalDebits = (float) $totals->total_debits;
        $totalCredits = (float) $totals->total_credits;

        // Consolidated Income Statement (Revenue 4xxx vs Expense 5xxx)
        $byType = JournalLine::join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('chart_of_accounts', 'journal_lines.account_id', '=', 'chart_of_accounts.id')
            ->where('journal_entries.status', 'posted')
            ->groupBy('chart_of_accounts.type')
            ->selectRaw('chart_of_accounts.type, COALESCE(SUM(journal_lines.debit), 0) as debits, COALESCE(SUM(journal_lines.credit), 0) as credits')
            ->get()
            ->keyBy('type');

        $revenue = (float) (($byType['revenue']->credits ?? 0) - ($byType['revenue']->debits ?? 0));
        $expenses = (float) (($byType['expense']->debits ?? 0) - ($byType['expense']->credits ?? 0));

        // Entity-by-Entity Revenue & Expense Breakdown
        $entityPnl = Entity::where('is_active', true)->orderBy('id')->get()->map(function (Entity $entity) {
            $rev = (float) DB::table('journal_lines')
                ->join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
                ->join('chart_of_accounts', 'journal_lines.account_id', '=', 'chart_of_accounts.id')
                ->where('journal_entries.entity_id', $entity->id)
                ->where('journal_entries.status', 'posted')
                ->where('chart_of_accounts.type', 'revenue')
                ->selectRaw('COALESCE(SUM(journal_lines.credit - journal_lines.debit), 0) as net')
                ->value('net');

            $exp = (float) DB::table('journal_lines')
                ->join('journal_entries', 'journal_lines.journal_entry_id', '=', 'journal_entries.id')
                ->join('chart_of_accounts', 'journal_lines.account_id', '=', 'chart_of_accounts.id')
                ->where('journal_entries.entity_id', $entity->id)
                ->where('journal_entries.status', 'posted')
                ->where('chart_of_accounts.type', 'expense')
                ->selectRaw('COALESCE(SUM(journal_lines.debit - journal_lines.credit), 0) as net')
                ->value('net');

            return [
                'code' => $entity->code,
                'name' => $entity->name,
                'revenue' => $rev,
                'expenses' => $exp,
                'net_surplus' => $rev - $exp,
            ];
        })->all();

        return [
            'trial_balance' => [
                'total_debits' => $totalDebits,
                'total_credits' => $totalCredits,
                'is_balanced' => round($totalDebits - $totalCredits, 2) === 0.0,
            ],
            'consolidated_pnl' => [
                'total_revenue' => $revenue,
                'total_expenses' => $expenses,
                'net_surplus' => $revenue - $expenses,
            ],
            'entity_pnl' => $entityPnl,
            'flagged_fuel_count' => FuelLog::where('audit_flagged', true)->count(),
        ];
    }
}

