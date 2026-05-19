<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OmniaEvent extends Model
{
    protected $fillable = [
        'user_id',
        'face_profile_id',
        'type',
        'level',
        'message',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function faceProfile(): BelongsTo
    {
        return $this->belongsTo(FaceProfile::class);
    }
}