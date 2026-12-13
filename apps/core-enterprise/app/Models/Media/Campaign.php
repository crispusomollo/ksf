<?php

namespace App\Models\Media;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends MediaModel
{
    protected $fillable = [
        'rate_card_id',
        'campaign_number',
        'client_name',
        'client_phone',
        'source_entity_code',
        'quantity',
        'start_date',
        'end_date',
        'total_amount',
        'amount_paid',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
    ];

    public function rateCard(): BelongsTo
    {
        return $this->belongsTo(RateCard::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CampaignPayment::class);
    }
}

