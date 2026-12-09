<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Services\DocumentVault;
use App\Services\ImageSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit()
    {
        $user    = auth()->user();
        $profile = $user->businessProfile ?? new BusinessProfile();

        // G3 (9 Des): meter kelengkapan profil — orientasi onboarding owner.
        $checks = [
            filled($profile->nama_pemilik),
            filled($profile->nama_usaha),
            filled($profile->no_hp),
            filled($profile->alamat_usaha),
            filled($profile->kategori_usaha),
            filled($profile->deskripsi_usaha),
            filled($profile->latitude),
            filled($profile->foto_publik) || filled($profile->foto_usaha),
            filled($profile->foto_selfie_ktp),
            filled($profile->izin_usaha_path),
            filled($profile->public_slug),
        ];
        $profileProgress = (int) round(array_sum($checks) / count($checks) * 100);

        return view('business.profile', compact('user', 'profile', 'profileProgress'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'nama_pemilik'     => 'required|string|max:255',
            'nama_usaha'       => 'required|string|max:255',
            'no_hp'            => 'required|string|max:20',
            'alamat_usaha'     => 'nullable|string|max:500',
            'kategori_usaha'   => 'nullable|string|max:100',
            'deskripsi_usaha'  => 'nullable|string|max:1000',
            'medsos_instagram' => 'nullable|string|max:100',
            'medsos_tiktok'    => 'nullable|string|max:100',
            'medsos_facebook'  => 'nullable|string|max:100',
            'website'          => 'nullable|url|max:255',
            // Revisi: unggah KTP diganti foto selfie bersama KTP.
            'foto_selfie_ktp'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'foto_usaha'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            // Batch 2026-12-09: F12 pin peta, F13 consent foto publik, F37 izin usaha.
            'latitude'           => 'nullable|numeric|between:-90,90',
            'longitude'          => 'nullable|numeric|between:-180,180',
            'foto_publik'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'tampil_foto_publik' => 'nullable|boolean',
            'izin_usaha'         => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
            // F41 (9 Des): foto owner (vault privat) + consent sajian publik.
            'foto_owner'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'tampil_foto_owner'  => 'nullable|boolean',
        ], [
            'nama_pemilik.required' => 'Nama pemilik wajib diisi.',
            'nama_usaha.required'   => 'Nama usaha wajib diisi.',
            'no_hp.required'        => 'Nomor HP wajib diisi.',
            'foto_selfie_ktp.image' => 'File selfie + KTP harus berupa gambar.',
            'foto_selfie_ktp.mimes' => 'Format selfie + KTP harus JPG, PNG, atau WEBP.',
            'foto_selfie_ktp.max'   => 'Ukuran foto selfie + KTP maksimal 4MB.',
            'foto_usaha.image'      => 'File foto usaha harus berupa gambar.',
            'foto_usaha.mimes'      => 'Format foto usaha harus JPG, PNG, atau WEBP.',
            'foto_usaha.max'      => 'Ukuran foto usaha maksimal 4MB.',
            'foto_owner.image'    => 'Foto owner harus berupa gambar.',
            'foto_owner.mimes'    => 'Format foto owner harus JPG, PNG, atau WEBP.',
            'foto_owner.max'      => 'Ukuran foto owner maksimal 4MB.',
            'website.url'           => 'Format URL website tidak valid.',
        ]);

        $user = auth()->user();

        $data = $request->only([
            'nama_pemilik', 'nama_usaha', 'no_hp', 'alamat_usaha',
            'kategori_usaha', 'deskripsi_usaha', 'medsos_instagram',
            'medsos_tiktok', 'medsos_facebook', 'website', 'email_usaha',
            'latitude', 'longitude',
        ]);

        // Nomor disimpan dalam format 62xxx agar konsisten untuk WA link & OTP.
        if (! empty($data['no_hp'])) {
            $data['no_hp'] = app(\App\Services\WhatsAppOtpService::class)->normalize($data['no_hp']);
        }

        // F9: gambar dinormalisasi (resize + strip EXIF) lalu dienkripsi at-rest.
        $sanitizer = app(ImageSanitizer::class);
        $vault = app(DocumentVault::class);

        $privateImages = [
            'foto_selfie_ktp' => 'private/selfie-ktp',
            'foto_usaha'      => 'private/foto-usaha',
            'foto_owner'      => 'private/foto-owner', // F41 (9 Des).
        ];

        foreach ($privateImages as $field => $folder) {
            if (! $request->hasFile($field)) {
                continue;
            }

            $oldPath = $user->businessProfile?->{$field};

            if ($oldPath) {
                Storage::disk('local')->delete($oldPath);
                Storage::disk('public')->delete($oldPath);
            }

            $data[$field] = $vault->storeBytes(
                $sanitizer->encodeToBytes($request->file($field), 1600, 85),
                $folder
            );
        }

        // F13/F41: foto PUBLIK — hanya dengan consent eksplisit owner,
        // disimpan sebagai salinan ternormalisasi di disk public.
        $oldPublik = $user->businessProfile?->foto_publik;

        if ($request->hasFile('foto_publik')) {
            if ($oldPublik) {
                Storage::disk('public')->delete($oldPublik);
            }

            $data['foto_publik'] = $sanitizer->storePublic($request->file('foto_publik'), 'foto-usaha-publik');
        } elseif (! $request->boolean('tampil_foto_publik') && $oldPublik) {
            // Consent dicabut → hapus salinan publik.
            Storage::disk('public')->delete($oldPublik);
            $data['foto_publik'] = null;
        }

        // F41 (9 Des): consent foto owner — route publik hanya aktif bila dicentang.
        $data['tampil_foto_owner'] = $request->boolean('tampil_foto_owner');

        // F37 KYC: dokumen izin usaha (NIB) — privat, terenkripsi.
        if ($request->hasFile('izin_usaha')) {
            $oldIzin = $user->businessProfile?->izin_usaha_path;

            if ($oldIzin) {
                Storage::disk('local')->delete($oldIzin);
            }

            $data['izin_usaha_path'] = $vault->store($request->file('izin_usaha'), 'private/izin-usaha');
        }

        // Profil dianggap lengkap bila data wajib terisi.
        $data['profil_lengkap'] = filled($data['nama_pemilik'] ?? null)
            && filled($data['nama_usaha'] ?? null)
            && filled($data['no_hp'] ?? null);

        // Tidak mengisi password/role/email: hanya data profil usaha.
        $profileModel = $user->businessProfile()->updateOrCreate(
            ['user_id' => $user->id],
            $data
        );

        // F13: generate slug publik sekali (permanen).
        $profileModel->ensurePublicSlug();

        // F37: ada dokumen identitas/izin → status KYC naik otomatis.
        if ($profileModel->kyc_status === 'belum_verifikasi'
            && (filled($profileModel->foto_selfie_ktp) || filled($profileModel->izin_usaha_path))) {
            $profileModel->update(['kyc_status' => 'dokumen_diterima']);
        }

        if (! $user->phone && ! empty($data['no_hp'])) {
            $taken = \App\Models\User::where('phone', $data['no_hp'])
                ->whereKeyNot($user->id)
                ->exists();

            if (! $taken) {
                $user->update(['phone' => $data['no_hp']]);
            }
        }

        return redirect()->route('business.dashboard')
            ->with('success', 'Profil usaha berhasil disimpan!');
    }
}
