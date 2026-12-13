<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\Entity;
use App\Models\JournalEntry;
use App\Services\LedgerPostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class DashboardController extends Controller
{
    //public function index(): Response
    public function index(Request $request): Response
    {
        $entities = Entity::where('is_active', true)
            ->orderBy('id')
            ->whereIn('id', $request->user()->accessibleEntityIds())
            ->get()
            ->map(function (Entity $entity) {
                $totals = $entity->journalEntries()
                    ->where('status', 'posted')
                    ->join('journal_lines', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
                    ->selectRaw('COALESCE(SUM(journal_lines.debit), 0) as total_debits, COALESCE(SUM(journal_lines.credit), 0) as total_credits')
                    ->first();

                return [
                    'id' => $entity->id,
                    'code' => $entity->code,
                    'name' => $entity->name,
                    'total_debits' => (float) $totals->total_debits,
                    'total_credits' => (float) $totals->total_credits,
                    'entry_count' => $entity->journalEntries()->count(),
                ];
            });

        $accounts = ChartOfAccount::where('is_active', true)
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'name', 'type']);

        $recentEntries = JournalEntry::with(['entity:id,code,name', 'lines.account:id,account_code,name'])
            ->latest('entry_date')
            ->latest('id')
            ->whereIn('id', $request->user()->accessibleEntityIds())
            ->take(10)
            ->get();

        return Inertia::render('Dashboard', [
            'entities' => $entities,
            'accounts' => $accounts,
            'recentEntries' => $recentEntries,
        ]);
    }

    public function storeEntry(Request $request, LedgerPostingService $ledger): RedirectResponse
    {
        $validated = $request->validate([
            'entity_code' => ['required', 'string', 'exists:entities,code'],
            'reference_number' => ['required', 'string', 'max:50', 'unique:journal_entries,reference_number'],
            'description' => ['required', 'string', 'max:255'],
            'entry_date' => ['required', 'date'],
            'debit_account_code' => ['required', 'string', 'exists:chart_of_accounts,account_code'],
            'credit_account_code' => ['required', 'string', 'exists:chart_of_accounts,account_code', 'different:debit_account_code'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $ledger->postEntry(
                entityCode: $validated['entity_code'],
                referenceNumber: $validated['reference_number'],
                description: $validated['description'],
                entryDate: $validated['entry_date'],
                lines: [
                    ['account_code' => $validated['debit_account_code'], 'debit' => $validated['amount']],
                    ['account_code' => $validated['credit_account_code'], 'credit' => $validated['amount']],
                ],
                sourceModule: 'core'
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('success', 'Journal entry posted successfully.');
    }
}
