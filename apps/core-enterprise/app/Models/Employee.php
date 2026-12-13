<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    protected $fillable = [
        'user_id',
        'primary_entity_id',
        'staff_number',
        'first_name',
        'last_name',
        'phone',
        'job_title',
        'basic_salary',
        'status',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function primaryEntity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'primary_entity_id');
    }
}
