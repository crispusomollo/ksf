<?php

namespace App\Models\Property;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends PropertyModel
{
    protected $fillable = ['code', 'name', 'location', 'type', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function units(): HasMany
    {
        return $this->hasMany(PropertyUnit::class);
    }

    public function boqs(): HasMany
    {
        return $this->hasMany(ConstructionBoq::class);
    }
}

