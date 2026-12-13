<?php

namespace App\Models\PrayerMtn;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends PrayerMtnModel
{
    protected $fillable = [
        'facility_id',
        'booking_reference',
        'guest_or_group_name',
        'phone',
        'source_entity_code',
        'guests_count',
        'check_in_date',
        'check_out_date',
        'total_amount',
        'amount_paid',
        'status',
    ];

    protected $casts = [
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
    ];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPayment::class);
    }
}

