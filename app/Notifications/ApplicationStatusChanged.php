<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi ke PELAMAR saat employer mengubah status lamaran.
 */
class ApplicationStatusChanged extends Notification implements ShouldQueue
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
            'type'           => 'application_status',
            'title'          => 'Lamaran ' . $this->application->status . ': ' . ($job?->posisi ?? '-'),
            'message'        => 'Status lamaran Anda di "' . ($job?->nama_usaha ?? '-') . '" berubah menjadi ' . $this->application->status . '.',
            'url'            => route('pelamar.applications.index'),
            'application_id' => $this->application->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $job = $this->application->job;

        return (new MailMessage())
            ->subject('Status lamaran diperbarui — ' . ($job?->posisi ?? ''))
            ->view('emails.notification', [
                'title'      => 'Status lamaran: ' . ucfirst($this->application->status),
                'lines'      => [
                    'Halo ' . ($notifiable->name ?? ''),
                    'Lamaran Anda untuk posisi "' . ($job?->posisi ?? '-') . '" di ' . ($job?->nama_usaha ?? '-') . ' kini berstatus ' . $this->application->status . '.',
                    $this->application->catatan_employer
                        ? 'Catatan dari employer: ' . $this->application->catatan_employer
                        : 'Tidak ada catatan dari employer.',
                ],
                'actionUrl'  => route('pelamar.applications.index'),
                'actionText' => 'Lihat Lamaran Saya',
            ]);
    }
}
