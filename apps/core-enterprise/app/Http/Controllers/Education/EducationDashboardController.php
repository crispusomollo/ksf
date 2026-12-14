<?php

namespace App\Http\Controllers\Education;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Education\FeePayment;
use App\Models\Education\Program;
use App\Models\Education\Student;
use App\Models\Entity;
use App\Services\AuditService;
use App\Services\Education\EducationFeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EducationDashboardController extends Controller
{
    public function index(Request $request, EducationFeeService $feeService): Response
    {
        $activeEntityCode = strtoupper($request->query('entity', 'SCHOOL'));
        if (! in_array($activeEntityCode, ['SCHOOL', 'INSTITUTE'], true)) {
            $activeEntityCode = 'SCHOOL';
        }

        $entity = Entity::where('code', $activeEntityCode)->firstOrFail();
        $user = $request->user();
        abort_unless(in_array($entity->id, $user->accessibleEntityIds(), true), 403);

        $conn = $feeService->connectionFor($activeEntityCode);

        $programs = Program::on($conn)->withCount('students')->orderBy('id')->get();
        $students = Student::on($conn)->with('program:id,code,name,term_fee_amount')->latest('id')->take(25)->get();
        $payments = FeePayment::on($conn)->with('student:id,admission_number,first_name,last_name')->latest('id')->take(15)->get();

        $domainTotal = (float) FeePayment::on($conn)->sum('amount');
        $coreGlTotal = (float) $entity->journalEntries()
            ->where('status', 'posted')
            ->join('journal_lines', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->sum('journal_lines.debit');

        $auditTrail = AuditLog::with('user:id,name')
            ->where('entity_id', $entity->id)
            ->latest('id')
            ->take(10)
            ->get();

        return Inertia::render('Education/Index', [
            'activeEntity' => $entity,
            'programs' => $programs,
            'students' => $students,
            'payments' => $payments,
            'reconciliation' => [
                'domain_total' => $domainTotal,
                'core_gl_total' => $coreGlTotal,
            ],
            'permissions' => [
                'can_configure' => $user->canConfigureEntity($entity->id),
                'can_admit' => $user->canManageOperations($entity->id),
                'can_collect_fees' => $user->canRecordPayments($entity->id),
            ],
            'auditTrail' => $auditTrail,
        ]);
    }

    public function storeProgram(Request $request, EducationFeeService $feeService): RedirectResponse
    {
        $entityCode = strtoupper($request->input('entity_code', 'SCHOOL'));
        $entity = Entity::where('code', $entityCode)->firstOrFail();
        abort_unless($request->user()->canConfigureEntity($entity->id), 403);

        $conn = $feeService->connectionFor($entityCode);
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:25'],
            'name' => ['required', 'string', 'max:120'],
            'term_fee_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $program = new Program([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'term_fee_amount' => $validated['term_fee_amount'],
            'is_active' => true,
        ]);
        $program->setConnection($conn)->save();

        AuditService::log('education.program_created', $entity->id, Program::class, $program->id, [
            'entity' => $entityCode,
            'code' => $program->code,
            'fee' => $program->term_fee_amount,
        ]);

        return back()->with('success', "Program {$program->name} added.");
    }

    public function storeStudent(Request $request, EducationFeeService $feeService): RedirectResponse
    {
        $entityCode = strtoupper($request->input('entity_code', 'SCHOOL'));
        $entity = Entity::where('code', $entityCode)->firstOrFail();
        abort_unless($request->user()->canManageOperations($entity->id), 403);

        $validated = $request->validate([
            'program_id' => ['required', 'integer'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_phone' => ['required', 'string', 'max:30'],
            'term_label' => ['nullable', 'string', 'max:40'],
        ]);

        $feeService->admitStudent($entityCode, $validated);

        return back()->with('success', 'Student admitted and opening term invoice generated.');
    }

    public function storePayment(Request $request, EducationFeeService $feeService): RedirectResponse
    {
        $entityCode = strtoupper($request->input('entity_code', 'SCHOOL'));
        $entity = Entity::where('code', $entityCode)->firstOrFail();
        abort_unless($request->user()->canRecordPayments($entity->id), 403);

        $conn = $feeService->connectionFor($entityCode);
        $validated = $request->validate([
            'student_id' => ['required', 'integer'],
            'reference_number' => ['required', 'string', 'max:50', "unique:{$conn}.fee_payments,reference_number"],
            'payment_method' => ['required', 'in:mpesa,bank_transfer,cash,bursary'],
            'amount' => ['required', 'numeric', 'min:1'],
            'paid_date' => ['required', 'date'],
        ]);

        $feeService->recordFeePayment($entityCode, $validated);

        return back()->with('success', 'Fee payment recorded, audited, and queued for Core GL.');
    }
}
