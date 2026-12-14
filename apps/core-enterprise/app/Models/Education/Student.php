<?php

namespace App\Models\Education;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'program_id',
        'admission_number',
        'first_name',
        'last_name',
        'guardian_name',
        'guardian_phone',
        'fee_balance',
        'status',
        'admitted_date',
    ];

    protected $casts = [
        'fee_balance' => 'decimal:2',
        'admitted_date' => 'date',
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(FeeInvoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }
}

