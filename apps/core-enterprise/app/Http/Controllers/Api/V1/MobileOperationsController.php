<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Church\Congregation;
use App\Models\Church\Member as ChurchMember;
use App\Models\Entity;
use App\Models\PayrollRun;
use App\Models\PurchaseRequisition;
use App\Models\Sacco\Loan;
use App\Models\Sacco\SaccoMember;
use App\Services\Church\ChurchGivingService;
use App\Services\FleetAndProcurementService;
use App\Services\KenyaPayrollService;
use App\Services\LedgerPostingService;
use App\Services\Sacco\SaccoLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileOperationsController extends Controller
{
    /**
     * Fetch all pending approvals across SACCO Loans, Procurement LPOs, and Payroll Runs.
     */
    public function pendingApprovals(Request $request): JsonResponse
    {
        $user = $request->user();
        $accessibleIds = $user->accessibleEntityIds();

        $saccoEntityId = Entity::where('code', 'SACCO')->value('id');
        $pendingLoans = ($user->isGroupAdmin() || ($saccoEntityId && $user->canConfigureEntity($saccoEntityId)))
            ? Loan::with(['member:id,member_number,first_name,last_name', 'product:id,name'])
                ->where('status', 'pending_approval')
                ->latest('id')
                ->get()
            : [];

        $pendingLpos = $user->isGroupAdmin()
            ? PurchaseRequisition::with(['entity:id,code,name', 'supplier:id,name'])
                ->whereIn('entity_id', $accessibleIds)
                ->where('status', 'pending_approval')
                ->latest('id')
                ->get()
            : [];

        $pendingPayrolls = $user->isGroupAdmin()
            ? PayrollRun::where('status', 'draft')->latest('period_month')->get()
            : [];

        return response()->json([
            'loans' => $pendingLoans,
            'requisitions' => $pendingLpos,
            'payroll_runs' => $pendingPayrolls,
        ]);
    }

    public function approveLoan(Request $request, Loan $loan, SaccoLedgerService $saccoService): JsonResponse
    {
        $saccoEntity = Entity::where('code', 'SACCO')->firstOrFail();
        abort_unless($request->user()->canConfigureEntity($saccoEntity->id), 403);

        $ref = 'MOB-DISB-' . strtoupper(uniqid());
        $tx = $saccoService->disburseLoan($loan, $ref);

        return response()->json(['message' => "Loan {$loan->loan_number} disbursed.", 'transaction' => $tx]);
    }

    public function approveLpo(Request $request, PurchaseRequisition $requisition, FleetAndProcurementService $opsService): JsonResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);
        $updated = $opsService->approveRequisition($requisition);

        return response()->json(['message' => "LPO {$updated->requisition_number} approved.", 'requisition' => $updated]);
    }

    public function approvePayroll(
        Request $request,
        PayrollRun $payrollRun,
        KenyaPayrollService $payrollService,
        LedgerPostingService $ledger
    ): JsonResponse {
        abort_unless($request->user()->isGroupAdmin(), 403);
        $updated = $payrollService->approveAndPostToLedger($payrollRun, $ledger);

        return response()->json(['message' => "Payroll {$updated->run_number} posted to Core GL.", 'payroll_run' => $updated]);
    }

    /**
     * Lookup lists for mobile field collections (Church & SACCO).
     */
    public function fieldLookups(Request $request): JsonResponse
    {
        return response()->json([
            'congregations' => Congregation::where('is_active', true)->get(['id', 'code', 'name']),
            'church_members' => ChurchMember::where('membership_status', 'active')
                ->orderBy('first_name')
                ->take(100)
                ->get(['id', 'member_number', 'first_name', 'last_name']),
            'sacco_members' => SaccoMember::where('status', 'active')
                ->orderBy('first_name')
                ->take(100)
                ->get(['id', 'member_number', 'first_name', 'last_name', 'deposits_balance']),
        ]);
    }

    public function recordChurchGiving(Request $request, ChurchGivingService $givingService): JsonResponse
    {
        $churchEntity = Entity::where('code', 'CHURCH')->firstOrFail();
        abort_unless($request->user()->canRecordPayments($churchEntity->id), 403);

        $validated = $request->validate([
            'congregation_id' => ['required', 'integer'],
            'member_id' => ['nullable', 'integer'],
            'reference_number' => ['required', 'string', 'max:50', 'unique:church_pgsql.givings,reference_number'],
            'category' => ['required', 'in:tithe,offering,thanksgiving,welfare,project_pledge,missions'],
            'payment_method' => ['required', 'in:mpesa,cash,bank_transfer,cheque'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $giving = $givingService->recordGiving([
            ...$validated,
            'given_date' => now()->toDateString(),
        ]);

        return response()->json(['message' => 'Giving recorded and synced to Core GL.', 'data' => $giving], 201);
    }
}
