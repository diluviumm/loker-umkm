<?php

namespace App\Jobs;

use App\Models\BusinessWebhook;
use App\Models\WebhookDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

/**
 * F28: kirim satu event webhook ke URL owner dengan tanda tangan
 * HMAC-SHA256 (header X-Webhook-Signature: sha256=<hmac>).
 * Retry otomatis 3× (60s/5m/15m); hasil dicatat ke webhook_deliveries.
 */
class SendWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $webhookId,
        public string $event,
        public array $data,
    ) {
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        $hook = BusinessWebhook::find($this->webhookId);

        if (! $hook || ! $hook->active) {
            return;
        }

        // SSR-guard: jangan pernah kirim ke host privat/internal.
        if (! \App\Services\WebhookDispatcher::assertSafeUrl($hook->url)) {
            WebhookDelivery::create([
                'business_webhook_id' => $hook->id,
                'event'               => $this->event,
                'attempts'            => 0,
                'error'               => 'URL ditolak SSR-guard (privat/reserved/port).',
            ]);

            return;
        }

        $payload = [
            'event'   => $this->event,
            'sent_at' => now()->toIso8601String(),
            'data'    => $this->data,
        ];

        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $signature = hash_hmac('sha256', (string) $body, $hook->secret);

        $delivery = WebhookDelivery::create([
            'business_webhook_id' => $hook->id,
            'event'               => $this->event,
            'attempts'            => 0,
        ]);

        try {
            $response = Http::withHeaders([
                    'X-Webhook-Signature' => 'sha256=' . $signature,
                    'X-Webhook-Event'     => $this->event,
                    'User-Agent'          => 'LokerUMKM-Webhooks/1.0',
                ])
                ->timeout(10)
                ->withBody((string) $body, 'application/json')
                ->post($hook->url);

            $delivery->update([
                'response_code' => $response->status(),
                'attempts'      => 1,
                'delivered_at'  => $response->successful() ? now() : null,
                'error'         => $response->successful() ? null : mb_substr($response->body(), 0, 480),
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException('Webhook non-2xx: ' . $response->status());
            }
        } catch (\Throwable $e) {
            $delivery->increment('attempts');
            $delivery->update(['error' => mb_substr($e->getMessage(), 0, 480)]);

            throw $e; // trigger retry queue
        }
    }
}
