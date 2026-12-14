<?php

namespace App\Models\Property;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PropertyUnit extends PropertyModel
{
    protected $fillable = [
        'property_id',
        'unit_code',
        'tenant_name',
        'tenant_phone',
        'monthly_rent',
        'status',
    ];

    protected $casts = ['monthly_rent' => 'decimal:2'];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(RentPayment::class);
    }
}

