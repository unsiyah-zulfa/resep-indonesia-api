<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiMetric extends Model
{
    public $timestamps = false;   // kita isi created_at sendiri

    protected $guarded = [];

    protected $casts = [
        'created_at' => 'datetime',
        'status_code' => 'integer',
        'duration_ms' => 'float',
        'db_time_ms' => 'float',
    ];
}