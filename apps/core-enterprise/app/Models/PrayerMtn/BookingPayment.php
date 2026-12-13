<?php

namespace App\Models\PrayerMtn;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPayment extends PrayerMtnModel
{
    protected $fillable = [
        'booking_id',
        'reference_number',
        'payment_method',
        'amount',
        'paid_date',
        'synced_to_core',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_date' => 'date',
        'synced_to_core' => 'boolean',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}

