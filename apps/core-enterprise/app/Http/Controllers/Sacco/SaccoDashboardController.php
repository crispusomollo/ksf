<?php

namespace App\Http\Controllers\Sacco;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Entity;
use App\Models\Sacco\Loan;
use App\Models\Sacco\LoanProduct;
use App\Models\Sacco\SaccoMember;
use App\Models\Sacco\SaccoTransaction;
use App\Services\AuditService;
use App\Services\Sacco\SaccoLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SaccoDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $entity = Entity::where('code', 'SACCO')->firstOrFail();
        $user = $request->user();
        abort_unless(in_array($entity->id, $user->accessibleEntityIds(), true), 403);

        $members = SaccoMember::orderByDesc('id')->take(25)->get();
        $products = LoanProduct::where('is_active', true)->get();
        $loans = Loan::with(['member:id,member_number,first_name,last_name', 'product:id,code,name'])
            ->latest('id')
            ->take(20)
            ->get();
        $transactions = SaccoTransaction::with(['member:id,member_number,first_name,last_name', 'loan:id,loan_number'])
            ->latest('id')
            ->take(20)
            ->get();

        $auditTrail = AuditLog::with('user:id,name')
            ->where('entity_id', $entity->id)
            ->latest('id')
            ->take(10)
            ->get();

        return Inertia::render('Sacco/Index', [
            'summary' => [
                'total_members' => SaccoMember::where('status', 'active')->count(),
                'total_shares' => (float) SaccoMember::sum('share_capital_balance'),
                'total_deposits' => (float) SaccoMember::sum('deposits_balance'),
                'active_loan_book' => (float) Loan::where('status', 'disbursed')->sum('principal_balance'),
            ],
            'members' => $members,
            'products' => $products,
            'loans' => $loans,
            'transactions' => $transactions,
            'permissions' => [
                'can_manage_members' => $user->canManageOperations($entity->id),
                'can_record_payments' => $user->canRecordPayments($entity->id),
                'can_approve_loans' => $user->canConfigureEntity($entity->id),
            ],
            'auditTrail' => $auditTrail,
        ]);
    }

    public function storeMember(Request $request): RedirectResponse
    {
        $entity = Entity::where('code', 'SACCO')->firstOrFail();
        abort_unless($request->user()->canManageOperations($entity->id), 403);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'national_id' => ['required', 'string', 'max:30', 'unique:sacco_pgsql.sacco_members,national_id'],
            'phone' => ['required', 'string', 'max:30'],
            'source_entity_code' => ['nullable', 'string', 'max:20'],
        ]);

        $nextSeq = (SaccoMember::max('id') ?? 0) + 1;
        $member = SaccoMember::create([
            ...$validated,
            'member_number' => sprintf('SACCO-%s-%04d', date('Y'), $nextSeq),
            'joined_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        AuditService::log('sacco.member_registered', $entity->id, SaccoMember::class, $member->id, [
            'member_number' => $member->member_number,
            'name' => "{$member->first_name} {$member->last_name}",
        ]);

        return back()->with('success', "SACCO Member {$member->member_number} registered.");
    }

    public function storeContribution(Request $request, SaccoLedgerService $service): RedirectResponse
    {
        $entity = Entity::where('code', 'SACCO')->firstOrFail();
        abort_unless($request->user()->canRecordPayments($entity->id), 403);

        $validated = $request->validate([
            'sacco_member_id' => ['required', 'integer'],
            'reference_number' => ['required', 'string', 'max:50', 'unique:sacco_pgsql.sacco_transactions,reference_number'],
            'type' => ['required', 'in:share_capital,deposit'],
            'payment_method' => ['required', 'in:mpesa,bank_transfer,cash,payroll_deduction'],
            'amount' => ['required', 'numeric', 'min:1'],
            'transaction_date' => ['required', 'date'],
        ]);

        $service->recordContribution($validated);

        return back()->with('success', 'SACCO contribution posted, audited, and queued for Core GL.');
    }

    public function storeLoan(Request $request, SaccoLedgerService $service): RedirectResponse
    {
        $entity = Entity::where('code', 'SACCO')->firstOrFail();
        abort_unless($request->user()->canManageOperations($entity->id), 403);

        $validated = $request->validate([
            'sacco_member_id' => ['required', 'integer'],
            'loan_product_id' => ['required', 'integer'],
            'principal_amount' => ['required', 'numeric', 'min:100'],
            'term_months' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $service->applyLoan($validated);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['principal_amount' => $e->getMessage()]);
        }

        return back()->with('success', 'Loan application submitted for credit approval.');
    }

    public function disburseLoan(Request $request, Loan $loan, SaccoLedgerService $service): RedirectResponse
    {
        $entity = Entity::where('code', 'SACCO')->firstOrFail();
        abort_unless($request->user()->canConfigureEntity($entity->id), 403, 'Only SACCO Manager / Admin can approve disbursements.');

        $ref = 'DISB-' . strtoupper(uniqid());
        $service->disburseLoan($loan, $ref);

        return back()->with('success', "Loan {$loan->loan_number} disbursed and posted to Core GL.");
    }

    public function storeRepayment(Request $request, SaccoLedgerService $service): RedirectResponse
    {
        $entity = Entity::where('code', 'SACCO')->firstOrFail();
        abort_unless($request->user()->canRecordPayments($entity->id), 403);

        $validated = $request->validate([
            'loan_id' => ['required', 'integer'],
            'reference_number' => ['required', 'string', 'max:50', 'unique:sacco_pgsql.sacco_transactions,reference_number'],
            'payment_method' => ['required', 'in:mpesa,bank_transfer,cash,payroll_deduction'],
            'amount' => ['required', 'numeric', 'min:1'],
            'transaction_date' => ['required', 'date'],
        ]);

        $service->recordLoanRepayment($validated);

        return back()->with('success', 'Loan repayment posted, audited, and queued for Core GL.');
    }
}
