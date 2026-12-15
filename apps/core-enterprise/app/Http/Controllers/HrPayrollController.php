<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\AuditService;
use App\Services\KenyaPayrollService;
use App\Services\LedgerPostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class HrPayrollController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $accessibleIds = $user->accessibleEntityIds();

        return Inertia::render('Hr/Payroll', [
            'entities' => Entity::whereIn('id', $accessibleIds)->orderBy('id')->get(['id', 'code', 'name']),
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'employees' => Employee::with(['primaryEntity:id,code,name', 'user:id,email'])
                ->whereIn('primary_entity_id', $accessibleIds)
                ->orderBy('staff_number')
                ->get(),
            'payrollRuns' => PayrollRun::with(['preparer:id,name', 'approver:id,name', 'payslips.employee', 'payslips.entity:id,code,name'])
                ->latest('period_month')
                ->take(12)
                ->get(),
            'isGroupAdmin' => $user->isGroupAdmin(),
            'auditTrail' => AuditLog::with('user:id,name')
                ->where(fn ($q) => $q->where('action', 'like', 'hr.%')->orWhere('action', 'like', 'payroll.%'))
                ->latest('id')
                ->take(12)
                ->get(),
        ]);
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'primary_entity_id' => ['required', 'integer', 'exists:entities,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'job_title' => ['required', 'string', 'max:100'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
        ]);

        abort_unless($user->canConfigureEntity((int) $validated['primary_entity_id']), 403);

        $nextSeq = (Employee::max('id') ?? 0) + 1;
        $emp = Employee::create([
            ...$validated,
            'staff_number' => sprintf('EMP-%04d', $nextSeq),
            'status' => 'active',
        ]);

        AuditService::log('hr.employee_onboarded', $emp->primary_entity_id, Employee::class, $emp->id, [
            'staff_number' => $emp->staff_number,
            'name' => "{$emp->first_name} {$emp->last_name}",
            'job_title' => $emp->job_title,
            'basic_salary' => $emp->basic_salary,
        ]);

        return back()->with('success', "Employee {$emp->staff_number} onboarded.");
    }

    public function generateRun(Request $request, KenyaPayrollService $payrollService): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403, 'Only Group Admin / HR Lead can generate consolidated payroll.');

        $validated = $request->validate([
            'period_month' => ['required', 'string', 'max:10'],
            'pay_date' => ['required', 'date'],
        ]);

        try {
            $payrollService->generateMonthlyRun($validated['period_month'], $validated['pay_date']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['period_month' => $e->getMessage()]);
        }

        return back()->with('success', "Draft payroll generated for {$validated['period_month']}.");
    }

    public function approveRun(Request $request, PayrollRun $payrollRun, KenyaPayrollService $payrollService, LedgerPostingService $ledger): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403, 'Only Group Admin can approve and post payroll to Core GL.');

        try {
            $payrollService->approveAndPostToLedger($payrollRun, $ledger);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['run' => $e->getMessage()]);
        }

        return back()->with('success', "Payroll {$payrollRun->run_number} approved and posted across entity ledgers.");
    }
}
