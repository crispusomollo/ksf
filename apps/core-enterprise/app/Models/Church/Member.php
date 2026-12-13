<?php

namespace App\Models\Church;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends ChurchModel
{
    protected $fillable = [
        'congregation_id',
        'ministry_id',
        'member_number',
        'first_name',
        'last_name',
        'phone',
        'gender',
        'date_joined',
        'baptism_date',
        'membership_status',
    ];

    protected $casts = [
        'date_joined' => 'date',
        'baptism_date' => 'date',
    ];

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    public function ministry(): BelongsTo
    {
        return $this->belongsTo(Ministry::class);
    }

    public function givings(): HasMany
    {
        return $this->hasMany(Giving::class);
    }
}

