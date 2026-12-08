<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F25 Template loker (payload form posting, prefill "mulai dari template").
 */
class JobTemplate extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
