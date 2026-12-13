<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleTrip extends Model
{
    protected $fillable = [
        'vehicle_id',
        'utilizing_entity_id',
        'trip_number',
        'driver_name',
        'destination',
        'purpose',
        'odometer_start_km',
        'odometer_end_km',
        'trip_date',
        'status',
    ];

    protected $casts = ['trip_date' => 'date'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function utilizingEntity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'utilizing_entity_id');
    }
}

