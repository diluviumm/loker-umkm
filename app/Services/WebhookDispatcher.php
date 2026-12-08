<?php

namespace App\Services;

use App\Jobs\SendWebhook;
use App\Models\BusinessWebhook;
use App\Models\WebhookDelivery;
use Illuminate\Support\Facades\Http;

/**
 * F28: fired → antre pengiriman webhook ke URL owner untuk event yang
 * cocok. Signature HMAC-SHA256 ditambahkan di SendWebhook.
 *
 * SSR-guard: URL harus publik (bukan IP privat/reserved/loopback),
 * skema http/https, port terbatas — dicek saat daftar DAN saat kirim.
 */
class WebhookDispatcher
{
    public const SAFE_PORTS = [80, 443, 8080, 8443];

    public static function fire(string $event, array $data, ?int $ownerUserId = null): void
    {
        foreach (BusinessWebhook::matchingFor($event) as $hook) {
            if ($ownerUserId !== null && (int) $hook->user_id !== (int) $ownerUserId) {
                continue;
            }

            SendWebhook::dispatch($hook->id, $event, $data);
        }
    }

    /**
     * Kirim sinkron (dipakai tombol "Tes" di halaman webhook).
     *
     * @return array{ok: bool, message: string}
     */
    public static function fireSync(string $event, array $data, BusinessWebhook $hook): array
    {
        if (! self::assertSafeUrl($hook->url)) {
            return ['ok' => false, 'message' => 'URL webhook ditolak SSR-guard (host privat/port tidakizinkan/gagal resolve).'];
        }

        $body = json_encode([
            'event'   => $event,
            'sent_at' => now()->toIso8601String(),
            'data'    => $data,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $signature = hash_hmac('sha256', (string) $body, $hook->secret);

        try {
            $response = Http::withHeaders([
                    'X-Webhook-Signature' => 'sha256=' . $signature,
                    'X-Webhook-Event'     => $event,
                    'User-Agent'          => 'LokerUMKM-Webhooks/1.0',
                ])
                ->timeout(10)
                ->withBody((string) $body, 'application/json')
                ->post($hook->url);

            WebhookDelivery::create([
                'business_webhook_id' => $hook->id,
                'event'               => $event,
                'response_code'       => $response->status(),
                'attempts'            => 1,
                'delivered_at'        => $response->successful() ? now() : null,
                'error'               => $response->successful() ? null : mb_substr($response->body(), 0, 480),
            ]);

            return $response->successful()
                ? ['ok' => true, 'message' => 'Webhook merespons ' . $response->status() . ' — signature terkirim di header X-Webhook-Signature.']
                : ['ok' => false, 'message' => 'Webhook merespons ' . $response->status() . ': ' . mb_substr($response->body(), 0, 120)];
        } catch (\Throwable $e) {
            WebhookDelivery::create([
                'business_webhook_id' => $hook->id,
                'event'               => $event,
                'attempts'            => 1,
                'error'               => mb_substr($e->getMessage(), 0, 480),
            ]);

            return ['ok' => false, 'message' => 'Gagal terhubung: ' . mb_substr($e->getMessage(), 0, 160)];
        }
    }

    /**
     * Validasi keamanan URL webhook: skema http/https, host resolve ke IP
     * publik (tidak privat/reserved/loopback/link-local), port terbatas.
     */
    public static function assertSafeUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return false;
        }

        $host = $parts['host'] ?? '';

        if ($host === '') {
            return false;
        }

        // IP literal?
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        // Hostname: harus resolve, dan SEMUA hasilnya harus IP publik.
        $ips = @gethostbynamel($host);

        if ($ips === [] || $ips === false) {
            return false;
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        $port = $parts['port'] ?? (strtolower($parts['scheme']) === 'https' ? 443 : 80);

        return in_array((int) $port, self::SAFE_PORTS, true);
    }
}
