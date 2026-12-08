<?php

namespace App\Notifications;

use App\Models\JobListing;
use App\Models\SavedSearch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * F15: job alert — loker baru cocok dengan saved search pelamar.
 */
class JobAlertMatch extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public JobListing $job, public SavedSearch $search)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'      => 'job_alert',
            'title'     => 'Loker baru: ' . $this->job->posisi,
            'message'   => "Cocok dengan pencarian \"{$this->search->label}\": {$this->job->posisi} di {$this->job->nama_usaha} ({$this->job->lokasi}).",
            'url'       => route('jobs.show', $this->job->slug),
            'job_id'    => $this->job->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Loker baru sesuai pencarian Anda — ' . $this->job->posisi)
            ->view('emails.notification', [
                'title'      => 'Ada loker baru untuk Anda! 💼',
                'lines'      => [
                    'Halo ' . ($notifiable->name ?? ''),
                    "Pencarian \"{$this->search->label}\" Anda menemukan loker baru:",
                    "{$this->job->posisi} — {$this->job->nama_usaha} ({$this->job->lokasi}, {$this->job->tipe_pekerjaan})",
                    'Segera lamar sebelum posisi ini terisi.',
                ],
                'actionUrl'  => route('jobs.show', $this->job->slug),
                'actionText' => 'Lihat & Lamar',
            ]);
    }
}
