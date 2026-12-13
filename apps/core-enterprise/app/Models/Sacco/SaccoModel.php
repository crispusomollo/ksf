<?php

namespace App\Models\Sacco;

use Illuminate\Database\Eloquent\Model;

abstract class SaccoModel extends Model
{
    protected $connection = 'sacco_pgsql';
}

