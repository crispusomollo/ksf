<?php

namespace App\Http\Controllers\Church;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Church\Congregation;
use App\Models\Church\Giving;
use App\Models\Church\Member;
use App\Models\Church\Pledge;
use App\Models\Entity;
use App\Services\AuditService;
use App\Services\Church\ChurchGivingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChurchDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $churchEntity = Entity::where('code', 'CHURCH')->firstOrFail();
        abort_unless(in_array($churchEntity->id, $request->user()->accessibleEntityIds(), true), 403);

        $congregations = Congregation::withCount(['members', 'ministries'])
            ->withSum('givings', 'amount')
            ->orderBy('id')
            ->get();

        $members = Member::with(['congregation:id,code,name', 'ministry:id,name'])
            ->latest('id')
            ->take(20)
            ->get();

        $pledges = Pledge::with(['member:id,member_number,first_name,last_name', 'congregation:id,code'])
            ->where('status', 'open')
            ->get();

        $recentGivings = Giving::with(['congregation:id,code,name', 'member:id,member_number,first_name,last_name'])
            ->latest('given_date')
            ->latest('id')
            ->take(15)
            ->get();

        // Cross-DB Audit Reconciliation Check for Internal Auditor
        $churchDomainTotal = (float) Giving::sum('amount');
        $coreLedgerTotal = (float) $churchEntity->journalEntries()
            ->where('status', 'posted')
            ->join('journal_lines', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->sum('journal_lines.debit');

        $auditTrail = AuditLog::with('user:id,name')
            ->where('entity_id', $churchEntity->id)
            ->latest('id')
            ->take(10)
            ->get();

        return Inertia::render('Church/Index', [
            'congregations' => $congregations,
            'members' => $members,
            'pledges' => $pledges,
            'recentGivings' => $recentGivings,
            'canWrite' => $request->user()->canPostToEntity($churchEntity->id),
            'reconciliation' => [
                'church_db_total' => $churchDomainTotal,
                'core_gl_total' => $coreLedgerTotal,
                'variance' => round($churchDomainTotal - $coreLedgerTotal, 2),
            ],
            'auditTrail' => $auditTrail,
        ]);
    }

    public function storeMember(Request $request): RedirectResponse
    {
        $churchEntity = Entity::where('code', 'CHURCH')->firstOrFail();
        abort_unless($request->user()->canPostToEntity($churchEntity->id), 403);

        $validated = $request->validate([
            'congregation_id' => ['required', 'integer'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'in:male,female'],
        ]);

        $nextSeq = Member::max('id') + 1;
        $member = Member::create([
            ...$validated,
            'member_number' => sprintf('CH-%s-%04d', date('Y'), $nextSeq),
            'date_joined' => now()->toDateString(),
            'membership_status' => 'active',
        ]);

        AuditService::log('church.member_registered', $churchEntity->id, Member::class, $member->id, [
            'member_number' => $member->member_number,
            'name' => "{$member->first_name} {$member->last_name}",
        ]);

        return back()->with('success', "Member {$member->member_number} registered.");
    }

    public function storeGiving(Request $request, ChurchGivingService $givingService): RedirectResponse
    {
        $churchEntity = Entity::where('code', 'CHURCH')->firstOrFail();
        abort_unless($request->user()->canPostToEntity($churchEntity->id), 403);

        $validated = $request->validate([
            'congregation_id' => ['required', 'integer'],
            'member_id' => ['nullable', 'integer'],
            'pledge_id' => ['nullable', 'integer'],
            'reference_number' => ['required', 'string', 'max:50', 'unique:church_pgsql.givings,reference_number'],
            'category' => ['required', 'in:tithe,offering,thanksgiving,welfare,project_pledge,missions'],
            'payment_method' => ['required', 'in:mpesa,cash,bank_transfer,cheque'],
            'amount' => ['required', 'numeric', 'min:1'],
            'given_date' => ['required', 'date'],
        ]);

        $givingService->recordGiving($validated);

        return back()->with('success', 'Giving recorded, audited, and queued for Core Ledger.');
    }
}
