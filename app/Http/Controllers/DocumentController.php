<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    /**
     * Sajikan dokumen privat (selfie+KTP, foto usaha, bukti pembayaran).
     * Hanya pemilik dokumen dan super admin yang boleh melihat.
     */
    public function show(string $path)
    {
        abort_if(str_contains($path, '..') || str_starts_with($path, '/'), 404);

        // Hanya folder dokumen yang boleh disajikan.
        abort_unless(
            str_starts_with($path, 'private/')
            || str_starts_with($path, 'dokumen/')
            ||            str_starts_with($path, 'pembayaran/')
            || str_starts_with($path, 'private/cv/'),
            404
        );

        $user = auth()->user();
        $profile = $user->businessProfile;

        $ownDocuments = array_filter([
            $profile?->foto_selfie_ktp,
            $profile?->foto_usaha,
            $profile?->foto_ktp,
            $profile?->izin_usaha_path,
            $profile?->foto_owner, // F41 (9 Des): foto owner — pemilik + admin saja.
        ]);

        $allowed = $user->isSuperAdmin()
            || in_array($path, $ownDocuments, true)
            || $user->jobListings()->where('bukti_pembayaran', $path)->exists()
            || ($user->seekerProfile?->cv_path === $path)
            || ($user->seekerProfile?->portfolio_path === $path)
            || $user->applications()->where('cv_path', $path)->exists()
            || $user->jobListings()->whereHas('applications', fn ($q) => $q->where('cv_path', $path))->exists()
            // F18: employer boleh melihat foto pelamar yang melamar di loker mereka.
            || \App\Models\SeekerProfile::where('photo_path', $path)
                ->whereHas('user.applications.job', fn ($q) => $q->where('user_id', $user->id))
                ->exists()
            // A6 (9 Des): employer boleh melihat file portofolio pelamar yang melamar di loker mereka.
            || \App\Models\SeekerProfile::where('portfolio_path', $path)
                ->whereHas('user.applications.job', fn ($q) => $q->where('user_id', $user->id))
                ->exists();

        abort_unless($allowed, 403);

        $headers = [
            'Cache-Control'         => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // F9: dokumen privat dienkripsi at-rest — dekripsi saat penyajian.
        $vault = app(\App\Services\DocumentVault::class);
        $bytes = $vault->read($path);

        if ($bytes !== null) {
            $mime = $vault->guessMime($path, $bytes);

            return response($bytes, 200, $headers + [
                'Content-Type'   => $mime,
                'Content-Length' => (string) strlen($bytes),
            ]);
        }

        // Kompatibilitas data lama yang tersimpan di disk publik.
        if (Storage::disk('public')->exists($path)) {
            return response()->file(Storage::disk('public')->path($path), $headers);
        }

        abort(404);
    }
}
