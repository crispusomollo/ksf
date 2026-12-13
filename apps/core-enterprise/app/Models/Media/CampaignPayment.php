<?php

namespace App\Models\Media;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignPayment extends MediaModel
{
    protected $fillable = [
        'campaign_id',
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

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}

