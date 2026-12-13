<?php

namespace App\Models\Sacco;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaccoTransaction extends SaccoModel
{
    protected $fillable = [
        'sacco_member_id',
        'loan_id',
        'reference_number',
        'type',
        'payment_method',
        'amount',
        'transaction_date',
        'synced_to_core',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'date',
        'synced_to_core' => 'boolean',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(SaccoMember::class, 'sacco_member_id');
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }
}

