<?php

namespace App\Models\Property;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConstructionBoq extends PropertyModel
{
    protected $fillable = [
        'property_id',
        'boq_code',
        'milestone_name',
        'contractor_name',
        'budget_amount',
        'spent_amount',
        'status',
    ];

    protected $casts = [
        'budget_amount' => 'decimal:2',
        'spent_amount' => 'decimal:2',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}

