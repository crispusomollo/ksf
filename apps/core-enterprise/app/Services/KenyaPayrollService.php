<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Entity;
use App\Models\PayrollRun;
use App\Models\Payslip;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class KenyaPayrollService
{
    /**
     * Compute Kenya statutory payroll deductions for a given gross monthly salary.
     */
    public function calculateStatutoryBreakdown(float $grossPay, float $saccoDeduction = 0.0): array
    {
        // 1. NSSF (6% of pensionable pay capped at Tier II upper limit KES 72,000 => max KES 4,320)
        $pensionable = min($grossPay, 72000.00);
        $nssf = round($pensionable * 0.06, 2);

        // 2. SHIF (2.75% of gross pay, minimum KES 300)
        $shif = $grossPay > 0 ? max(300.00, round($grossPay * 0.0275, 2)) : 0.0;

        // 3. Affordable Housing Levy (1.5% of gross pay)
        $housingLevy = round($grossPay * 0.015, 2);

        // 4. Taxable Income (NSSF, SHIF, and Housing Levy are allowable deductions)
        $taxableIncome = max(0.0, $grossPay - ($nssf + $shif + $housingLevy));

        // 5. Graduated Monthly PAYE Bands (KRA)
        $grossTax = $this->computePayeBands($taxableIncome);
        $personalRelief = 2400.00;
        $paye = max(0.0, round($grossTax - $personalRelief, 2));

        $totalDeductions = round($nssf + $shif + $housingLevy + $paye + $saccoDeduction, 2);
        $netPay = max(0.0, round($grossPay - $totalDeductions, 2));

        return [
            'nssf_deduction' => $nssf,
            'shif_deduction' => $shif,
            'housing_levy' => $housingLevy,
            'paye_tax' => $paye,
            'sacco_deduction' => round($saccoDeduction, 2),
            'total_deductions' => $totalDeductions,
            'net_pay' => $netPay,
        ];
    }

    private function computePayeBands(float $taxable): float
    {
        if ($taxable <= 24000.00) {
            return $taxable * 0.10;
        }

        $tax = 24000.00 * 0.10; // First 24,000 @ 10%
        $remaining = $taxable - 24000.00;

        // Next 8,333 @ 25%
        $band2 = min($remaining, 8333.00);
        $tax += $band2 * 0.25;
        $remaining -= $band2;

        if ($remaining <= 0) {
            return $tax;
        }

        // Next 467,667 @ 30%
        $band3 = min($remaining, 467667.00);
        $tax += $band3 * 0.30;
        $remaining -= $band3;

        if ($remaining <= 0) {
            return $tax;
        }

        // Next 300,000 @ 32.5%
        $band4 = min($remaining, 300000.00);
        $tax += $band4 * 0.325;
        $remaining -= $band4;

        if ($remaining <= 0) {
            return $tax;
        }

        // Above 800,000 @ 35%
        $tax += $remaining * 0.35;

        return $tax;
    }

    /**
     * Generate a draft consolidated payroll run across all active staff.
     */
    public function generateMonthlyRun(string $periodMonth, string $payDate): PayrollRun
    {
        if (PayrollRun::where('period_month', $periodMonth)->exists()) {
            throw new InvalidArgumentException("A payroll run for {$periodMonth} already exists.");
        }

        $activeEmployees = Employee::where('status', 'active')
            ->where('basic_salary', '>', 0)
            ->get();

        if ($activeEmployees->isEmpty()) {
            throw new InvalidArgumentException('No active employees with a basic salary found. Onboard staff in HR first.');
        }

        return DB::transaction(function () use ($periodMonth, $payDate, $activeEmployees) {
            $run = PayrollRun::create([
                'run_number' => 'PAY-' . $periodMonth,
                'period_month' => $periodMonth,
                'pay_date' => $payDate,
                'status' => 'draft',
                'prepared_by' => Auth::id(),
            ]);

            $sumGross = 0;
            $sumDeductions = 0;
            $sumNet = 0;

            foreach ($activeEmployees as $emp) {
                $gross = (float) $emp->basic_salary;
                $calc = $this->calculateStatutoryBreakdown($gross);

                Payslip::create([
                    'payroll_run_id' => $run->id,
                    'employee_id' => $emp->id,
                    'entity_id' => $emp->primary_entity_id,
                    'basic_salary' => $gross,
                    'allowances' => 0,
                    'gross_pay' => $gross,
                    ...$calc,
                ]);

                $sumGross += $gross;
                $sumDeductions += $calc['total_deductions'];
                $sumNet += $calc['net_pay'];
            }

            $run->update([
                'total_gross' => round($sumGross, 2),
                'total_deductions' => round($sumDeductions, 2),
                'total_net_pay' => round($sumNet, 2),
            ]);

            AuditService::log('payroll.run_generated', null, PayrollRun::class, $run->id, [
                'run_number' => $run->run_number,
                'staff_count' => $activeEmployees->count(),
                'total_gross' => $run->total_gross,
                'total_net_pay' => $run->total_net_pay,
            ]);

            return $run->load('payslips.employee', 'payslips.entity');
        });
    }

    /**
     * Approve payroll run and post balanced double-entry journals per entity to Core GL:
     * DR 5000 Staff Payroll & Allowances (Gross Pay)
     * CR 1010 Group Operating Bank Account (Net Pay)
     * CR 2200 Statutory Payroll Deductions Payable (PAYE + NSSF + SHIF + Housing Levy)
     */
    public function approveAndPostToLedger(PayrollRun $run, LedgerPostingService $ledger): PayrollRun
    {
        if ($run->status !== 'draft') {
            throw new InvalidArgumentException("Payroll run {$run->run_number} is already approved and posted.");
        }

        return DB::transaction(function () use ($run, $ledger) {
            $lockedRun = PayrollRun::lockForUpdate()->with('payslips')->findOrFail($run->id);

            $groupedByEntity = $lockedRun->payslips->groupBy('entity_id');

            foreach ($groupedByEntity as $entityId => $entitySlips) {
                $entity = Entity::findOrFail($entityId);

                $entityGross = round((float) $entitySlips->sum('gross_pay'), 2);
                $entityNet = round((float) $entitySlips->sum('net_pay'), 2);
                $entityDeductions = round((float) $entitySlips->sum('total_deductions'), 2);

                $lines = [
                    ['account_code' => '5000', 'debit' => $entityGross],
                    ['account_code' => '1010', 'credit' => $entityNet],
                ];

                if ($entityDeductions > 0) {
                    $lines[] = ['account_code' => '2200', 'credit' => $entityDeductions];
                }

                $ledger->postEntry(
                    entityCode: $entity->code,
                    referenceNumber: "{$lockedRun->run_number}-{$entity->code}",
                    description: "Monthly Payroll ({$lockedRun->period_month}) - {$entity->name} ({$entitySlips->count()} staff)",
                    entryDate: $lockedRun->pay_date->toDateString(),
                    lines: $lines,
                    sourceModule: 'hr_payroll'
                );
            }

            $lockedRun->update([
                'status' => 'approved_posted',
                'approved_by' => Auth::id(),
            ]);

            AuditService::log('payroll.run_approved_posted', null, PayrollRun::class, $lockedRun->id, [
                'run_number' => $lockedRun->run_number,
                'entities_posted' => $groupedByEntity->count(),
                'total_gross' => $lockedRun->total_gross,
                'total_net_pay' => $lockedRun->total_net_pay,
            ]);

            return $lockedRun;
        });
    }
}

