<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OmniaMemory extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'importance',
        'source',
        'last_used_at',
    ];

    protected $casts = [
        'importance' => 'integer',
        'last_used_at' => 'datetime',
    ];
}