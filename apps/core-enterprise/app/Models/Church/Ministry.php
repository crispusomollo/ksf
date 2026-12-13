<?php

namespace App\Models\Church;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ministry extends ChurchModel
{
    protected $fillable = ['congregation_id', 'name', 'type'];

    public function congregation(): BelongsTo
    {
        return $this->belongsTo(Congregation::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }
}

