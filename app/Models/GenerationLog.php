<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GenerationLog extends Model
{
    protected $guarded = [];

    protected $casts = ['success' => 'boolean'];
}
