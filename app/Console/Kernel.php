<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('loker:check-expired')
            ->daily()
            ->withoutOverlapping();

        // Retensi dokumen: pratinjau bulanan; hapus hanya bila ENFORCE=true.
        $prune = 'documents:prune'.(config('loker.retention.enforce') ? ' --force' : '');

        $schedule->command($prune)
            ->monthlyOn(1, '03:15')
            ->withoutOverlapping();

        // F15: job alerts per jam.
        $schedule->command('loker:send-alerts')
            ->hourly()
            ->withoutOverlapping();

        // B2 (9 Des): pengingat loker kedaluwarsa H-3 (sekali per loker).
        $schedule->command('loker:remind-expiry')
            ->dailyAt('07:00')
            ->withoutOverlapping();

        // F38/F28: proses queue database (webhook, notifikasi) tiap 5 menit.
        $schedule->command('queue:work --stop-when-empty --max-time=240')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        // F34: restore drill mingguan (dekripsi + integrity check backup).
        $schedule->command('loker:verify-backup')
            ->weeklyOn(7, '04:30')
            ->withoutOverlapping();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
