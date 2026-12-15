<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payslip extends Model
{
    protected $fillable = [
        'payroll_run_id',
        'employee_id',
        'entity_id',
        'basic_salary',
        'allowances',
        'gross_pay',
        'nssf_deduction',
        'shif_deduction',
        'housing_levy',
        'paye_tax',
        'sacco_deduction',
        'total_deductions',
        'net_pay',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'allowances' => 'decimal:2',
        'gross_pay' => 'decimal:2',
        'nssf_deduction' => 'decimal:2',
        'shif_deduction' => 'decimal:2',
        'housing_levy' => 'decimal:2',
        'paye_tax' => 'decimal:2',
        'sacco_deduction' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'net_pay' => 'decimal:2',
    ];

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }
}

