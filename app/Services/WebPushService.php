<?php

namespace App\Services;

use App\Models\JobListing;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * A5 (feedback 3 pandangan, 9 Des 2026): Web Push (VAPID) untuk notifikasi
 * loker baru. Dirancang NO-OP ANGGUN: konfigurasi kosong / kunci rusak /
 * jaringan gagal → log + return, tidak pernah mematahkan alur utama
 * (notifikasi in-app + WA tetap jalan dari SendJobAlerts).
 */
class WebPushService
{
    public function isConfigured(): bool
    {
        return filled(config('loker.push.vapid_public')) && filled(config('loker.push.vapid_private'));
    }

    /**
     * Kirim notifikasi satu loker ke semua subscription user.
     *
     * @return int jumlah report sukses
     */
    public function sendToUser(User $user, JobListing $job): int
    {
        if (! $this->isConfigured()) {
            return 0;
        }

        $subs = PushSubscription::where('user_id', $user->id)->get();
        if ($subs->isEmpty()) {
            return 0;
        }

        $payload = json_encode([
            'title' => 'Loker baru: ' . $job->posisi,
            'body'  => $job->nama_usaha . ' · ' . $job->lokasi,
            'url'   => route('jobs.show', $job->slug),
            'tag'   => 'job-' . $job->id,
        ]);

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject'    => config('loker.push.subject', 'mailto:admin@naygars.site'),
                    'publicKey'  => config('loker.push.vapid_public'),
                    'privateKey' => config('loker.push.vapid_private'),
                ],
            ]);

            foreach ($subs as $sub) {
                $webPush->queueNotification(Subscription::create([
                    'endpoint'            => $sub->endpoint,
                    'publicKey'           => $sub->p256dh,
                    'authenticationToken' => $sub->auth,
                ]), $payload, ['TTL' => 86400]);
            }

            $sent = 0;
            foreach ($webPush->flush() as $report) {
                if ($report->isSuccess()) {
                    $sent++;
                    continue;
                }
                $status = $report->getResponse()?->getStatusCode() ?? 0;
                if (in_array($status, [404, 410], true)) {
                    // Subscription mati (browser unsubscribe / endpoint hangus) → bersihkan.
                    PushSubscription::where('endpoint', $report->getEndpoint())->delete();
                }
            }

            return $sent;
        } catch (\Throwable $e) {
            Log::warning('Web push gagal (no-op aman): ' . $e->getMessage());

            return 0;
        }
    }
}
