<?php

namespace App\Models\Property;

use Illuminate\Database\Eloquent\Model;

abstract class PropertyModel extends Model
{
    protected $connection = 'property_pgsql';
}

