<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F28 Webhook keluar milik owner (integrasi ATS pihak ketiga).
 */
class BusinessWebhook extends Model
{
    protected $fillable = [
        'user_id',
        'url',
        'secret',
        'events',
        'active',
    ];

    protected $casts = [
        'events' => 'array',
        'active' => 'boolean',
    ];

    public const EVENTS = [
        'application.created',
        'application.status_changed',
        'job.approved',
        'job.rejected',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public static function matchingFor(string $event): array
    {
        return static::where('active', true)
            ->whereJsonContains('events', $event)
            ->get()
            ->all();
    }
}
