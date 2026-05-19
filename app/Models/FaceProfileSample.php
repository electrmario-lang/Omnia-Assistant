<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceProfileSample extends Model
{
    protected $fillable = [
        'face_profile_id',
        'name',
        'descriptor',
        'detection_score',
    ];

    protected $casts = [
        'descriptor' => 'array',
        'detection_score' => 'float',
    ];

    public function faceProfile(): BelongsTo
    {
        return $this->belongsTo(FaceProfile::class);
    }
}