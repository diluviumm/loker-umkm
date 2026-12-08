<?php

namespace App\Http\Controllers\Pelamar;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $savedJobs = $user->savedJobs()
            ->with('category')
            ->where('job_listings.status', 'aktif')
            ->where(function ($q) {
                $q->whereNull('job_listings.expires_at')
                    ->orWhere('job_listings.expires_at', '>', now());
            })
            ->orderByDesc('saved_jobs.created_at')
            ->paginate(9);

        // F17: rekomendasi loker berdasarkan kota/kategori/skill + riwayat.
        $recommendations = app(\App\Services\Recommender::class)->forUser($user, 6);

        $unreadNotifications = $user->unreadNotifications()->count();

        return view('pelamar.dashboard', compact('user', 'savedJobs', 'recommendations', 'unreadNotifications'));
    }
}
