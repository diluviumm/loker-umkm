<?php

namespace App\Console\Commands;

use App\Models\JobListing;
use App\Notifications\JobExpiryReminder;
use Illuminate\Console\Command;

/**
 * B2 (feedback 3 pandangan, 9 Des 2026): ingatkan owner tentang loker AKTIF
 * yang akan kedaluwarsa dalam 3 hari (auto-arsip 30 hari). Tepat sekali per
 * loker — ditandai kolom expiry_notified_at. Dijadwalkan harian 07:00 WITA.
 */
class RemindExpiringJobs extends Command
{
    protected $signature = 'loker:remind-expiry';

    protected $description = 'Kirim pengingat in-app untuk loker yang akan kedaluwarsa dalam 3 hari (sekali per loker)';

    public function handle(): int
    {
        $jobs = JobListing::where('status', 'aktif')
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), now()->addDays(3)])
            ->whereNull('expiry_notified_at')
            ->with('user:id,name')
            ->get();

        $sent = 0;
        foreach ($jobs as $job) {
            if ($job->user) {
                $job->user->notify(new JobExpiryReminder($job));
                $sent++;
            }
            $job->expiry_notified_at = now();
            $job->save();
        }

        $this->info("loker:remind-expiry — {$sent} pengingat dari {$jobs->count()} loker yang akan kedaluwarsa dalam 3 hari.");

        return self::SUCCESS;
    }
}
