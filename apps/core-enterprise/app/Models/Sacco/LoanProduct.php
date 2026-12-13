<?php

namespace App\Models\Sacco;

use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanProduct extends SaccoModel
{
    protected $fillable = [
        'code',
        'name',
        'annual_interest_rate',
        'max_months',
        'deposit_multiplier',
        'is_active',
    ];

    protected $casts = [
        'annual_interest_rate' => 'decimal:2',
        'deposit_multiplier' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }
}

