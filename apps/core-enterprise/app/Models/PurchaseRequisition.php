<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequisition extends Model
{
    protected $fillable = [
        'requisition_number',
        'entity_id',
        'supplier_id',
        'requested_by',
        'approved_by',
        'expense_account_code',
        'item_summary',
        'estimated_amount',
        'needed_by_date',
        'status',
    ];

    protected $casts = [
        'estimated_amount' => 'decimal:2',
        'needed_by_date' => 'date',
    ];

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

