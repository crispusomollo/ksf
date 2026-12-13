<?php

namespace App\Models\Church;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pledge extends ChurchModel
{
    protected $fillable = [
        'congregation_id',
        'member_id',
        'project_name',
        'target_amount',
        'paid_amount',
        'due_date',
        'status',
    ];

    protected $casts = [
        'target_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_date' => 'date',
    ];

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}

