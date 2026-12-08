<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F28 Log pengiriman webhook (observability: kode respons, percobaan, error).
 */
class WebhookDelivery extends Model
{
    protected $fillable = [
        'business_webhook_id',
        'event',
        'response_code',
        'attempts',
        'error',
        'delivered_at',
    ];

    protected $casts = [
        'delivered_at' => 'datetime',
        'response_code' => 'integer',
        'attempts'      => 'integer',
    ];

    public function webhook(): BelongsTo
    {
        return $this->belongsTo(BusinessWebhook::class, 'business_webhook_id');
    }
}
