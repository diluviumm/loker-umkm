<?php

namespace App\Http\Controllers\Pelamar;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Lamaran dari sisi pencari kerja: kirim lamaran + halaman "Lamaran Saya".
 */
class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->input('status', '');
        $allowed = ['menunggu', 'diproses', 'diterima', 'ditolak'];

        $base = Application::where('user_id', auth()->id());

        // Ringkasan riwayat: satu angka per status agar progres terlihat jelas.
        $stats = [
            'total'    => (clone $base)->count(),
            'menunggu' => (clone $base)->where('status', 'menunggu')->count(),
            'diproses' => (clone $base)->where('status', 'diproses')->count(),
            'diterima' => (clone $base)->where('status', 'diterima')->count(),
            'ditolak'  => (clone $base)->where('status', 'ditolak')->count(),
        ];

        $applications = $base->with(['job.category'])
            ->when(in_array($status, $allowed, true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('pelamar.applications', compact('applications', 'stats', 'status'));
    }

    public function store(Request $request, JobListing $job)
    {
        if ($job->status !== 'aktif' || ($job->expires_at && $job->expires_at->isPast())) {
            return back()->with('error', 'Loker ini sudah tidak aktif.');
        }

        // Slot penuh (semua slot sudah terisi pelamar diterima) → tolak otomatis.
        if ($job->slotsTersisa() <= 0) {
            return back()->with('error', 'Slot loker ini sudah penuh. Lamaran tidak bisa dikirim.');
        }

        if (Application::where('job_listing_id', $job->id)->where('user_id', auth()->id())->exists()) {
            return back()->with('error', 'Anda sudah pernah melamar loker ini.');
        }

        $request->validate([
            'pesan' => 'nullable|string|max:1000',
            'cv'    => 'nullable|file|mimes:pdf|max:5120',
        ], [
            'pesan.max' => 'Pesan maksimal 1000 karakter.',
            'cv.mimes'  => 'CV harus berformat PDF.',
            'cv.max'    => 'Ukuran CV maksimal 5MB.',
        ]);

        $cvPath = $request->hasFile('cv')
            ? app(\App\Services\DocumentVault::class)->store($request->file('cv'), 'private/cv')
            : auth()->user()->seekerProfile?->cv_path;

        $application = Application::create([
            'job_listing_id' => $job->id,
            'user_id'        => auth()->id(),
            'cv_path'        => $cvPath,
            'pesan'          => $request->input('pesan'),
            'status'         => 'menunggu',
        ]);

        \App\Models\JobStatDaily::bump($job->id, 'applications');

        // Notifikasi owner usaha (in-app + email; WA bila token aktif).
        try {
            $owner = $job->user;

            if ($owner) {
                $owner->notify(new \App\Notifications\ApplicationReceived($application));

                $phone = $owner->phone ?? $owner->businessProfile?->no_hp;

                if ($phone && app(\App\Services\WhatsAppGateway::class)->isConfigured()) {
                    app(\App\Services\WhatsAppGateway::class)->send(
                        $phone,
                        "Lamaran baru untuk *{$job->posisi}* ({$job->nama_usaha}): pelamar "
                            . ($application->user?->name ?? '-') . ". Buka inbox dashboard untuk detail & CV."
                    );
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal notifikasi lamaran baru', ['error' => $e->getMessage()]);
        }

        // F28: webhook ke sistem eksternal owner.
        \App\Services\WebhookDispatcher::fire('application.created', [
            'application_id' => $application->id,
            'job_id'         => $job->id,
            'posisi'         => $job->posisi,
            'pelamar'        => $application->user?->name,
        ], $job->user_id);

        return redirect()->route('pelamar.applications.index')
            ->with('success', "Lamaran untuk '{$job->posisi}' terkirim. Status akan diperbarui pemilik usaha.");
    }

    public function destroy(Application $application)
    {
        if ((int) $application->user_id !== (int) auth()->id()) {
            abort(403, 'Anda bukan pemilik lamaran ini.');
        }

        if ($application->status !== 'menunggu') {
            return back()->with('error', 'Lamaran yang sudah diproses tidak bisa dibatalkan.');
        }

        $profileCv = auth()->user()->seekerProfile?->cv_path;
        if ($application->cv_path && $application->cv_path !== $profileCv) {
            // CV unggahan khusus lamaran ikut dibersihkan.
            Storage::disk('local')->delete($application->cv_path);
        }

        $application->delete();

        return back()->with('success', 'Lamaran dibatalkan dan dihapus.');
    }
}
