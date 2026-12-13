<?php

namespace App\Http\Controllers;

use App\Models\JobListing;

class JobDetailController extends Controller
{
    /**
     * Halaman detail loker.
     *
     * Hanya loker berstatus aktif & belum kedaluwarsa yang boleh tayang
     * untuk publik (loker pending/ditolak tidak boleh bocor lewat slug).
     */
    public function show($slug)
    {
        $job = JobListing::with([
                'category',
                'user:id,name,phone,phone_verified_at',
                'businessProfile:id,nama_usaha,public_slug,kyc_status,foto_publik',
            ])
            ->where('slug', $slug)
            ->where('status', 'aktif')
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->firstOrFail();

        // Satu tampilan dihitung sekali per sesi per loker (anti-inflasi counter).
        $viewedKey = 'viewed_job_' . $job->id;
        if (! session()->has($viewedKey)) {
            session()->put($viewedKey, true);
            $job->increment('views_count');
            \App\Models\JobStatDaily::bump($job->id, 'views');
        }

        // Status lamaran saya (jika pelamar) untuk ditampilkan di halaman detail.
        $myApplication = auth()->check() && auth()->user()->isPelamar()
            ? $job->applications()->where('user_id', auth()->id())->first()
            : null;

        // A2 (9 Des): prioritas kota yang sama, lalu terbaru; eager load kategori.
        $relatedJobs = JobListing::aktif()
            ->with('category')
            ->where('id', '!=', $job->id)
            ->when($job->category_id, fn ($q) => $q->where('category_id', $job->category_id))
            ->orderByRaw('CASE WHEN lokasi = ? THEN 0 ELSE 1 END', [$job->lokasi])
            ->latest()
            ->limit(3)
            ->get();

        // F13/F19: profil usaha + ringkasan rating untuk sidebar.
        $profile = $job->businessProfile ?? $job->user?->businessProfile;
        $ratingAvg = $profile?->averageRating();
        $ratingCount = $profile ? $profile->ratingCount() : 0;

        // F16: daftar alasan untuk modal "Laporkan lowongan".
        $reportReasons = \App\Models\JobReport::REASONS;

        // Jumlah pelamar (agregat publik, bukan identitas) — social proof.
        $applicantCount = $job->applications()->count();

        return view('jobs.show', compact('job', 'relatedJobs', 'myApplication', 'profile', 'ratingAvg', 'ratingCount', 'reportReasons', 'applicantCount'));
    }
}
