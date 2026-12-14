<?php

namespace App\Services\Education;

use App\Jobs\RecordExternalJournalEntry;
use App\Models\Education\FeeInvoice;
use App\Models\Education\FeePayment;
use App\Models\Education\Program;
use App\Models\Education\Student;
use App\Models\Entity;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class EducationFeeService
{
    public function connectionFor(string $entityCode): string
    {
        return match (strtoupper($entityCode)) {
            'SCHOOL' => 'school_pgsql',
            'INSTITUTE' => 'institute_pgsql',
            default => throw new InvalidArgumentException("Unsupported education entity: {$entityCode}"),
        };
    }

    public function admitStudent(string $entityCode, array $data): Student
    {
        $conn = $this->connectionFor($entityCode);
        $program = Program::on($conn)->findOrFail($data['program_id']);

        return DB::connection($conn)->transaction(function () use ($conn, $entityCode, $data, $program) {
            $prefix = $entityCode === 'SCHOOL' ? 'SCH' : 'INST';
            $nextSeq = (Student::on($conn)->max('id') ?? 0) + 1;
            $admNo = sprintf('%s-%s-%04d', $prefix, date('Y'), $nextSeq);

            $student = new Student([
                'program_id' => $program->id,
                'admission_number' => $admNo,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'guardian_name' => $data['guardian_name'] ?? null,
                'guardian_phone' => $data['guardian_phone'],
                'fee_balance' => (float) $program->term_fee_amount,
                'status' => 'active',
                'admitted_date' => now()->toDateString(),
            ]);
            $student->setConnection($conn)->save();

            // Auto-issue opening term/semester invoice
            $invSeq = (FeeInvoice::on($conn)->max('id') ?? 0) + 1;
            $invoice = new FeeInvoice([
                'student_id' => $student->id,
                'invoice_number' => sprintf('INV-%s-%04d', date('Y'), $invSeq),
                'term_label' => $data['term_label'] ?? 'Term 1 ' . date('Y'),
                'amount_billed' => (float) $program->term_fee_amount,
                'amount_paid' => 0,
                'status' => 'unpaid',
                'billed_date' => now()->toDateString(),
            ]);
            $invoice->setConnection($conn)->save();

            $entityId = Entity::where('code', $entityCode)->value('id');
            AuditService::log('education.student_admitted', $entityId, Student::class, $student->id, [
                'entity' => $entityCode,
                'admission_number' => $admNo,
                'program' => $program->code,
                'initial_billed' => $program->term_fee_amount,
            ]);

            return $student;
        });
    }

    public function recordFeePayment(string $entityCode, array $data): FeePayment
    {
        $conn = $this->connectionFor($entityCode);
        $amount = (float) $data['amount'];

        if ($amount <= 0) {
            throw new InvalidArgumentException('Fee payment amount must be greater than zero.');
        }

        return DB::connection($conn)->transaction(function () use ($conn, $entityCode, $data, $amount) {
            $student = Student::on($conn)->lockForUpdate()->with('program')->findOrFail($data['student_id']);

            $payment = new FeePayment([
                'student_id' => $student->id,
                'reference_number' => strtoupper(trim($data['reference_number'])),
                'payment_method' => $data['payment_method'],
                'amount' => $amount,
                'paid_date' => $data['paid_date'],
                'synced_to_core' => true,
            ]);
            $payment->setConnection($conn)->save();

            $student->fee_balance = (float) $student->fee_balance - $amount;
            $student->save();

            $entityId = Entity::where('code', $entityCode)->value('id');
            AuditService::log('education.fee_paid', $entityId, FeePayment::class, $payment->id, [
                'entity' => $entityCode,
                'admission_number' => $student->admission_number,
                'reference_number' => $payment->reference_number,
                'amount' => $amount,
                'new_balance' => $student->fee_balance,
            ]);

            $debitAccount = $payment->payment_method === 'bank_transfer' ? '1010' : '1000';

            RecordExternalJournalEntry::dispatch(
                entityCode: $entityCode,
                referenceNumber: $payment->reference_number,
                description: sprintf(
                    '[%s] Tuition Fee - %s %s (%s)',
                    $student->admission_number,
                    $student->first_name,
                    $student->last_name,
                    strtoupper($payment->payment_method)
                ),
                entryDate: $payment->paid_date->toDateString(),
                lines: [
                    ['account_code' => $debitAccount, 'debit' => $amount],
                    ['account_code' => '4000', 'credit' => $amount],
                ],
                sourceModule: strtolower($entityCode)
            );

            return $payment;
        });
    }
}

