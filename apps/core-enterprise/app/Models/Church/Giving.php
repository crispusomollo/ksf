<?php

namespace App\Models\Church;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Giving extends ChurchModel
{
    protected $fillable = [
        'congregation_id',
        'member_id',
        'pledge_id',
        'reference_number',
        'category',
        'payment_method',
        'amount',
        'given_date',
        'synced_to_core',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'given_date' => 'date',
        'synced_to_core' => 'boolean',
    ];

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function pledge(): BelongsTo
    {
        return $this->belongsTo(Pledge::class);
    }
}

