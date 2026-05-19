<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FaceProfile extends Model
{
    protected $fillable = [
        'created_by',
        'name',
        'label',
        'notes',
        'descriptor',
        'is_trusted',
        'last_seen_at',
    ];

    protected $casts = [
        'descriptor' => 'array',
        'is_trusted' => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function samples(): HasMany
    {
        return $this->hasMany(FaceProfileSample::class);
    }
}