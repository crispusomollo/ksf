<?php

namespace App\Models\Property;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentPayment extends PropertyModel
{
    protected $fillable = [
        'property_unit_id',
        'reference_number',
        'billing_month',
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

    public function unit(): BelongsTo
    {
        return $this->belongsTo(PropertyUnit::class, 'property_unit_id');
    }
}

