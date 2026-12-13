<?php

namespace App\Models\PrayerMtn;

use Illuminate\Database\Eloquent\Model;

abstract class PrayerMtnModel extends Model
{
    protected $connection = 'prayer_mtn_pgsql';
}

