<?php

namespace App\Models\Media;

use Illuminate\Database\Eloquent\Relations\HasMany;

class RateCard extends MediaModel
{
    protected $fillable = ['code', 'name', 'channel', 'unit_label', 'unit_rate', 'is_active'];

    protected $casts = [
        'unit_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }
}

