<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * F13/R2: notifikasi ke OWNER usaha saat ada lamaran baru via website.
 * Kanal: database (in-app) + mail (aktif penuh setelah SMTP dikonfigurasi).
 */
class ApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Application $application)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase(object $notifiable): array
    {
        $job = $this->application->job;

        return [
            'type'           => 'application_received',
            'title'          => 'Lamaran baru: ' . ($job?->posisi ?? '-'),
            'message'        => ($this->application->user?->name ?? 'Seorang pelamar') . ' melamar loker Anda' . ($job ? " ({$job->nama_usaha})" : '') . '.',
            'url'            => route('business.applications.index'),
            'application_id' => $this->application->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $job = $this->application->job;

        return (new MailMessage())
            ->subject('Lamaran baru untuk loker Anda — ' . ($job?->posisi ?? ''))
            ->view('emails.notification', [
                'title'      => 'Ada lamaran baru! 🎉',
                'lines'      => [
                    'Halo ' . ($notifiable->name ?? 'Pemilik Usaha') . ',',
                    ($this->application->user?->name ?? 'Seorang pelamar') . ' baru saja melamar loker "' . ($job?->posisi ?? '-') . '" di ' . ($job?->nama_usaha ?? '-') . '.',
                    'Buka inbox untuk melihat profil, CV, dan pesan pelamar — lalu update status lamarannya.',
                ],
                'actionUrl'  => route('business.applications.index'),
                'actionText' => 'Buka Inbox Pelamar',
            ]);
    }
}
