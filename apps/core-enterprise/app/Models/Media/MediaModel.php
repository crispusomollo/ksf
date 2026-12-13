<?php

namespace App\Models\Media;

use Illuminate\Database\Eloquent\Model;

abstract class MediaModel extends Model
{
    protected $connection = 'media_pgsql';
}

