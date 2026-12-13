<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\Request;

/**
 * Inbox pelamar untuk pemilik usaha: lihat lamaran masuk dan ubah status.
 */
class ApplicationInboxController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->input('status', '');
        $allowed = ['', 'menunggu', 'diproses', 'diterima', 'ditolak'];

        // F24: owner + staff melihat inbox usaha yang mereka kelola.
        $profileIds = $this->accessibleBusinessProfileIds();

        $inboxJobs = fn () => Application::whereHas('job', fn ($q) => $q
            ->where('user_id', auth()->id())
            ->orWhereIn('business_profile_id', $profileIds ?: [0]));

        $query = $inboxJobs()->with(['job', 'user.seekerProfile']);

        if (in_array($status, $allowed, true) && $status !== '') {
            $query->where('status', $status);
        }

        // B5 (9 Des): filter shortlist (bintang) — ?star=1.
        $star = $request->boolean('star');
        if ($star) {
            $query->where('starred', true);
        }

        // Filter per loker (?job=ID) dari kartu dashboard; query tetap
        // ter-scope inbox (milik usaha ini), jadi tidak ada IDOR.
        $jobId = (int) $request->input('job');
        if ($jobId > 0) {
            $query->where('job_listing_id', $jobId);
        }

        $applications = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'menunggu' => $inboxJobs()->where('status', 'menunggu')->count(),
            'diproses' => $inboxJobs()->where('status', 'diproses')->count(),
            'diterima' => $inboxJobs()->where('status', 'diterima')->count(),
            'ditolak'  => $inboxJobs()->where('status', 'ditolak')->count(),
        ];

        return view('business.applications', compact('applications', 'stats', 'status', 'star', 'jobId'));
    }

    /**
     * B5 (9 Des): toggle shortlist (bintang) pelamar — hanya owner/staff
     * loker terkait. Catatan employer (catatan_employer) sudah ada di form status.
     */
    public function star(Request $request, Application $application)
    {
        if (! $this->canManageJob($application->job)) {
            abort(403, 'Loker ini bukan milik usaha Anda.');
        }

        $application->starred = ! $application->starred;
        $application->save();

        return back()->with('success', $application->starred
            ? 'Pelamar ditandai shortlist.'
            : 'Tanda shortlist dilepas.');
    }

    public function updateStatus(Request $request, Application $application)
    {
        if (! $this->canManageJob($application->job)) {
            abort(403, 'Loker ini bukan milik usaha Anda.');
        }

        $data = $request->validate([
            'status'          => 'required|in:menunggu,diproses,diterima,ditolak',
            'catatan_employer'=> 'nullable|string|max:500',
        ]);

        // Slot: menerima pelamar mengisi 1 slot; tolak bila kuota sudah habis.
        if ($data['status'] === 'diterima' && $application->status !== 'diterima'
            && $application->job && $application->job->slotsTersisa() <= 0) {
            return back()->with('error', 'Slot loker ini sudah penuh. Naikkan jumlah slot di detail loker bila ingin menerima lebih banyak pelamar.');
        }

        $application->update([
            'status'           => $data['status'],
            'catatan_employer' => $data['catatan_employer'] ?? $application->catatan_employer,
            'reviewed_at'      => now(),
        ]);

        // Notifikasi pelamar (in-app + email; WA bila token Fonnte aktif).
        try {
            $fresh = $application->fresh();
            $fresh->user?->notify(new \App\Notifications\ApplicationStatusChanged($fresh));

            $phone = $fresh->user?->phone;

            if ($phone && app(\App\Services\WhatsAppGateway::class)->isConfigured()) {
                app(\App\Services\WhatsAppGateway::class)->send(
                    $phone,
                    "Status lamaran kamu untuk *{$fresh->job?->posisi}* di {$fresh->job?->nama_usaha}: *{$fresh->status}*."
                        . ($fresh->catatan_employer ? "\nCatatan employer: {$fresh->catatan_employer}" : '')
                );
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal notifikasi status lamaran', ['error' => $e->getMessage()]);
        }

        // F28: webhook ke sistem eksternal owner.
        \App\Services\WebhookDispatcher::fire('application.status_changed', [
            'application_id' => $application->id,
            'status'         => $application->status,
            'job_id'         => $application->job_listing_id,
            'posisi'         => $application->job?->posisi,
        ], $application->job?->user_id);

        return back()->with('success', 'Status lamaran diperbarui.');
    }
}
