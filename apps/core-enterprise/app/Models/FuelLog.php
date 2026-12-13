<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelLog extends Model
{
    protected $fillable = [
        'vehicle_id',
        'charged_entity_id',
        'receipt_number',
        'station_name',
        'liters',
        'total_cost',
        'odometer_km',
        'computed_km_per_liter',
        'audit_flagged',
        'fuel_date',
    ];

    protected $casts = [
        'liters' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'computed_km_per_liter' => 'decimal:2',
        'audit_flagged' => 'boolean',
        'fuel_date' => 'date',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function chargedEntity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'charged_entity_id');
    }
}

