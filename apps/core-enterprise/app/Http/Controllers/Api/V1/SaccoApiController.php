<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Entity;
use App\Models\Sacco\Loan;
use App\Models\Sacco\SaccoMember;
use App\Services\Sacco\SaccoLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaccoApiController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $entity = Entity::where('code', 'SACCO')->firstOrFail();
        abort_unless(in_array($entity->id, $request->user()->accessibleEntityIds(), true), 403);

        return response()->json([
            'total_members' => SaccoMember::where('status', 'active')->count(),
            'total_shares' => (float) SaccoMember::sum('share_capital_balance'),
            'total_deposits' => (float) SaccoMember::sum('deposits_balance'),
            'active_loan_book' => (float) Loan::where('status', 'disbursed')->sum('principal_balance'),
        ]);
    }

    public function memberStatement(Request $request, string $memberNumber): JsonResponse
    {
        $member = SaccoMember::with(['loans.product', 'transactions' => fn ($q) => $q->latest('id')->take(15)])
            ->where('member_number', strtoupper($memberNumber))
            ->firstOrFail();

        return response()->json(['member' => $member]);
    }

    public function recordContribution(Request $request, SaccoLedgerService $service): JsonResponse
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

        return response()->json(['data' => $service->recordContribution($validated)], 201);
    }
}
