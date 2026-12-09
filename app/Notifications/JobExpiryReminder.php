<?php

namespace App\Notifications;

use App\Models\JobListing;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * B2 (9 Des 2026): pengingat loker akan kedaluwarsa untuk owner.
 * Channel database saja (in-app/lonceng) — tidak perlu SMTP/gateway,
 * tidak di-queue agar langsung tersimpan saat scheduler jalan.
 */
class JobExpiryReminder extends Notification
{
    use Queueable;

    public function __construct(public JobListing $job)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $days = max(0, (int) now()->diffInDays($this->job->expires_at, false));

        return [
            'type'   => 'job_expiry',
            'title'  => 'Loker akan kedaluwarsa: ' . $this->job->posisi,
            'message' => '"' . $this->job->posisi . '" di ' . $this->job->nama_usaha
                . ' kedaluwarsa ' . $this->job->expires_at->translatedFormat('d M Y')
                . " (sekitar {$days} hari lagi). Edit/perpanjang loker agar tetap tayang — setelah kedaluwarsa loker diarsip otomatis.",
            'url'    => route('business.dashboard'),
            'job_id' => $this->job->id,
        ];
    }
}
