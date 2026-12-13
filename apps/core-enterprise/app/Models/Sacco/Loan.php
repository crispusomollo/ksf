<?php

namespace App\Models\Sacco;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends SaccoModel
{
    protected $fillable = [
        'sacco_member_id',
        'loan_product_id',
        'loan_number',
        'principal_amount',
        'interest_rate',
        'term_months',
        'principal_balance',
        'applied_date',
        'disbursed_date',
        'status',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'principal_balance' => 'decimal:2',
        'applied_date' => 'date',
        'disbursed_date' => 'date',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(SaccoMember::class, 'sacco_member_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(LoanProduct::class, 'loan_product_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(SaccoTransaction::class);
    }
}

