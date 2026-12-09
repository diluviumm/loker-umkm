<?php

namespace App\Console\Commands;

use App\Models\JobListing;
use App\Models\SavedSearch;
use App\Notifications\JobAlertMatch;
use App\Services\JobFilterService;
use App\Services\WhatsAppGateway;
use App\Services\WebPushService;
use Illuminate\Console\Command;

/**
 * F15: kirim job alert untuk saved search yang aktif.
 * Dijadwalkan per jam di Console/Kernel. Notifikasi: in-app (database)
 * + email (kanal mail, aktif penuh setelah SMTP dikonfigurasi) + WA
 * (hanya bila notify_wa dan token Fonnte tersedia).
 */
class SendJobAlerts extends Command
{
    protected $signature = 'loker:send-alerts';

    protected $description = 'Kirim notifikasi loker baru yang cocok dengan saved search pelamar (job alerts)';

    public function handle(JobFilterService $filters, WhatsAppGateway $gateway, WebPushService $push): int
    {
        $sent = 0;

        SavedSearch::where('active', true)
            ->with('user')
            ->chunkById(50, function ($searches) use ($filters, $gateway, $push, &$sent) {
                foreach ($searches as $search) {
                    if (! $search->user) {
                        continue;
                    }

                    $since = $search->last_notified_at ?? $search->created_at->copy()->subDays(7);

                    $query = JobListing::aktif()
                        ->with('category')
                        ->where('approved_at', '>', $since)
                        ->where('approved_at', '<=', now());

                    $filters->apply($query, $search->filters ?? []);

                    $jobs = $query->latest('approved_at')->limit(10)->get();

                    foreach ($jobs as $job) {
                        $search->user->notify(new JobAlertMatch($job, $search));
                        $sent++;

                        // A5 (9 Des): dor juga via Web Push bila subscription ada
                        // (no-op aman saat config kosong/gagal — alur utama tak terkait).
                        $push->sendToUser($search->user, $job);

                        if ($search->notify_wa && $search->user->phone && $gateway->isConfigured()) {
                            $gateway->send(
                                $search->user->phone,
                                "Loker baru cocok dengan pencarian \"{$search->label}\": {$job->posisi} di {$job->nama_usaha} ({$job->lokasi}). Lihat: " . route('jobs.show', $job->slug)
                            );
                        }
                    }

                    if ($jobs->isNotEmpty()) {
                        $search->update(['last_notified_at' => now()]);
                    }
                }
            });

        $this->info("Job alerts terkirim: {$sent}");

        return self::SUCCESS;
    }
}
