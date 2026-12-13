<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentRoutingRule extends Model
{
    protected $fillable = [
        'prefix',
        'entity_id',
        'credit_account_id',
        'source_module',
        'description',
        'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function creditAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'credit_account_id');
    }
}
