<?php

namespace App\Models\Church;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Congregation extends ChurchModel
{
    protected $fillable = ['code', 'name', 'location', 'pastor_employee_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function ministries(): HasMany
    {
        return $this->hasMany(Ministry::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function givings(): HasMany
    {
        return $this->hasMany(Giving::class);
    }
}

