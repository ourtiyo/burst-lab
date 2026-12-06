<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MobileLog extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['payload' => 'array'];
}
