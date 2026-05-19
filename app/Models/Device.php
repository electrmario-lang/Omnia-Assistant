<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    protected $fillable = [
        'name',
        'type',
        'identifier',
        'status',
        'last_seen_at',
        'active',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'active' => 'boolean',
    ];
}