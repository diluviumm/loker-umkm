<?php

namespace App\Http\Controllers\Pelamar;

use App\Http\Controllers\Controller;
use App\Models\SeekerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth()->user();
        $profile = $user->seekerProfile ?? new SeekerProfile();

        return view('pelamar.profile', compact('user', 'profile'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'headline' => 'nullable|string|max:120',
            'city'     => 'nullable|string|max:100',
            'skills'   => 'nullable|string|max:1000',
            'cv'       => 'nullable|file|mimes:pdf|max:5120',
            'portfolio' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:4096', // A6 (9 Des).
            // Batch 2026-12-09 (F18 profil lebih kaya + F26 talent pool).
            'pendidikan'         => 'nullable|in:Tidak Ada,SMP,SMA,SMK,D1,D2,S1,S2,S3',
            'pengalaman_tahun'   => 'nullable|integer|min:0|max:50',
            'expected_salary'    => 'nullable|integer|min:0|max:100000000',
            'availability'       => 'nullable|in:segera,1_minggu,1_bulan,fleksibel',
            'portfolio_url'      => 'nullable|url|max:255',
            'bio'                => 'nullable|string|max:1000',
            'photo'              => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'job_search_visible' => 'nullable|boolean',
        ], [
            'headline.max'       => 'Headline maksimal 120 karakter.',
            'cv.mimes'           => 'CV harus berformat PDF.',
            'cv.max'             => 'Ukuran CV maksimal 5MB.',
            'portfolio.mimes'    => 'Portofolio harus PDF atau gambar (JPG/PNG/WEBP).',
            'portfolio.max'      => 'Ukuran portofolio maksimal 4MB.',
            'portfolio_url.url'  => 'Format URL portofolio tidak valid.',
            'photo.image'        => 'Foto profil harus berupa gambar.',
            'photo.max'          => 'Ukuran foto maksimal 4MB.',
        ]);

        $user = auth()->user();

        if ($request->hasFile('cv')) {
            if ($user->seekerProfile?->cv_path) {
                Storage::disk('local')->delete($user->seekerProfile->cv_path);
            }

            // F9: CV dienkripsi at-rest (DocumentVault).
            $data['cv_path'] = app(\App\Services\DocumentVault::class)->store($request->file('cv'), 'private/cv');
        }

        unset($data['cv']);

        // A6 (9 Des): file portofolio — privat, terenkripsi (DocumentVault).
        if ($request->hasFile('portfolio')) {
            if ($user->seekerProfile?->portfolio_path) {
                Storage::disk('local')->delete($user->seekerProfile->portfolio_path);
            }
            $data['portfolio_path'] = app(\App\Services\DocumentVault::class)->store($request->file('portfolio'), 'private/portfolio');
        }

        unset($data['portfolio']);

        // F18: foto profil — dinormalisasi (resize + strip EXIF) lalu disimpan privat.
        if ($request->hasFile('photo')) {
            if ($user->seekerProfile?->photo_path) {
                Storage::disk('local')->delete($user->seekerProfile->photo_path);
            }

            $data['photo_path'] = app(\App\Services\ImageSanitizer::class)->store($request->file('photo'), 'private/foto-pelamar');
        }

        unset($data['photo']);

        // F26: opt-in talent pool (default false — privasi).
        $data['job_search_visible'] = $request->boolean('job_search_visible');

        $user->seekerProfile()->updateOrCreate(
            ['user_id' => $user->id],
            $data
        );

        return redirect()->route('pelamar.dashboard')
            ->with('success', 'Profil pelamar berhasil disimpan.');
    }
}
