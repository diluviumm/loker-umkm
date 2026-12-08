<?php

namespace App\Http\Controllers;

use App\Models\BusinessProfile;
use App\Models\JobListing;

/**
 * F13: halaman PUBLIK profil usaha — /usaha/{public_slug}.
 * Menampilkan: identitas usaha, foto publik (hanya yang di-consent
 * owner), verifikasi/KYC, rating, loker aktif, dan tautan lapor.
 * Data privat (KTP/selfie/bukti bayar) TIDAK pernah disajikan di sini.
 */
class PublicProfileController extends Controller
{
    public function show(string $slug)
    {
        $profile = BusinessProfile::where('public_slug', $slug)
            ->where('profil_lengkap', true)
            ->firstOrFail();

        $jobs = JobListing::aktif()
            ->with(['category', 'user:id,phone_verified_at', 'businessProfile:id,nama_usaha,public_slug,kyc_status'])
            ->where(function ($q) use ($profile) {
                // Loker dengan profil usaha → match profil.
                // Loker legacy (business_profile_id NULL) → hanya milik
                // owner profil ini (bukan loker usaha lain).
                $q->where('business_profile_id', $profile->id)
                    ->orWhere(function ($q2) use ($profile) {
                        $q2->whereNull('business_profile_id')
                            ->where('user_id', $profile->user_id);
                    });
            })
            ->get();

        $reviews = $profile->approvedReviews()
            ->with('user:id,name')
            ->latest()
            ->limit(10)
            ->get();

        $ratingAvg = $profile->averageRating();
        $ratingCount = $profile->ratingCount();

        return view('business.public-profile', compact('profile', 'jobs', 'reviews', 'ratingAvg', 'ratingCount'));
    }
}
