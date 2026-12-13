<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $fillable = [
        'registration_number',
        'make_model',
        'primary_entity_id',
        'current_odometer_km',
        'insurance_expiry',
        'ntsa_inspection_expiry',
        'status',
    ];

    protected $casts = [
        'insurance_expiry' => 'date',
        'ntsa_inspection_expiry' => 'date',
    ];

    public function primaryEntity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'primary_entity_id');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(VehicleTrip::class);
    }

    public function fuelLogs(): HasMany
    {
        return $this->hasMany(FuelLog::class);
    }
}

