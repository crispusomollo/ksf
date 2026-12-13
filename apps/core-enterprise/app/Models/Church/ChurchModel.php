<?php

namespace App\Models\Church;

use Illuminate\Database\Eloquent\Model;

abstract class ChurchModel extends Model
{
    protected $connection = 'church_pgsql';
}

