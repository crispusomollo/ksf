<?php

namespace App\Models\PrayerMtn;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends PrayerMtnModel
{
    protected $fillable = ['code', 'name', 'type', 'capacity', 'rate_per_night', 'is_active'];

    protected $casts = [
        'rate_per_night' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}

