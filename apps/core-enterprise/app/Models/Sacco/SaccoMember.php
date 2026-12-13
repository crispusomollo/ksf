<?php

namespace App\Models\Sacco;

use Illuminate\Database\Eloquent\Relations\HasMany;

class SaccoMember extends SaccoModel
{
    protected $fillable = [
        'member_number',
        'first_name',
        'last_name',
        'national_id',
        'phone',
        'source_entity_code',
        'share_capital_balance',
        'deposits_balance',
        'status',
        'joined_date',
    ];

    protected $casts = [
        'share_capital_balance' => 'decimal:2',
        'deposits_balance' => 'decimal:2',
        'joined_date' => 'date',
    ];

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(SaccoTransaction::class);
    }
}

