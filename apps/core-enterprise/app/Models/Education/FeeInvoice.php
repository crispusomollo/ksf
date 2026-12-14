<?php

namespace App\Models\Education;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeInvoice extends Model
{
    protected $fillable = [
        'student_id',
        'invoice_number',
        'term_label',
        'amount_billed',
        'amount_paid',
        'status',
        'billed_date',
    ];

    protected $casts = [
        'amount_billed' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'billed_date' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}

