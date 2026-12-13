<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\JobListing;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class JobPostController extends Controller
{
    public function create(Request $request)
    {
        $user       = auth()->user();
        $profile    = $user->businessProfile;
        $categories = Category::orderBy('nama')->get();
        $templates  = \App\Models\JobTemplate::where('user_id', $user->id)->latest()->get();

        // F25: prefill dari template (?template=id) atau clone loker (?clone=id).
        $prefill = old();

        if ($request->filled('template')) {
            $tpl = \App\Models\JobTemplate::where('user_id', $user->id)
                ->where('id', $request->input('template'))
                ->first();

            if ($tpl) {
                $prefill = array_merge($prefill, $tpl->payload ?? []);
            }
        } elseif ($request->filled('clone')) {
            $src = \App\Models\JobListing::where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereIn('business_profile_id', $this->accessibleBusinessProfileIds() ?: [0]);
            })->where('id', $request->input('clone'))->first();

            if ($src) {
                $prefill = array_merge($prefill, [
                    'category_id'    => $src->category_id,
                    'posisi'         => $src->posisi,
                    'deskripsi'      => $src->deskripsi,
                    'syarat'         => $src->syarat,
                    'lokasi'         => $src->lokasi,
                    'tipe_pekerjaan' => $src->tipe_pekerjaan,
                    'tipe_kerja'     => $src->tipe_kerja,
                    'gaji'           => $src->gaji,
                    'pendidikan'     => $src->pendidikan,
                    'pengalaman'     => $src->pengalaman,
                    'salary_min'     => $src->salary_min,
                    'salary_max'     => $src->salary_max,
                ]);
            }
        }

        return view('business.post-job', compact('user', 'profile', 'categories', 'templates', 'prefill'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'category_id'      => 'required|exists:categories,id',
            'posisi'           => 'required|string|max:255',
            'deskripsi'        => 'required|string|min:30',
            'syarat'           => 'nullable|string',
            'lokasi'           => 'required|string|in:' . implode(',', config('wilayah.kota')),
            'tipe_pekerjaan'   => 'required|in:Full Time,Part Time,Freelance,Magang',
            'slots'            => 'nullable|integer|min:1|max:999',
            'gaji'             => 'nullable|string|max:100',
            'is_premium'       => 'nullable|boolean',
            'bukti_pembayaran' => 'nullable|required_if:is_premium,1|image|mimes:jpeg,png,jpg,webp|max:4096',
            // Batch 2026-12-09 (F14 field filter + F25 draft/template).
            'tipe_kerja'   => 'nullable|in:Onsite,Hybrid,Remote',
            'pendidikan'   => 'nullable|in:Tidak Ada,SMP,SMA,SMK,D1,D2,S1,S2,S3',
            'pengalaman'   => 'nullable|in:Tidak Perlu,<1 Tahun,1-3 Tahun,>3 Tahun',
            'salary_min'   => 'nullable|integer|min:0|max:100000000',
            'salary_max'   => 'nullable|integer|min:0|max:100000000|gte:salary_min',
            'aksi'         => 'nullable|in:kirim,draft,template',
        ], [
            'category_id.required'     => 'Kategori wajib dipilih.',
            'posisi.required'          => 'Posisi wajib diisi.',
            'deskripsi.required'       => 'Deskripsi pekerjaan wajib diisi.',
            'deskripsi.min'            => 'Deskripsi minimal 30 karakter.',
            'lokasi.required'          => 'Lokasi wajib dipilih.',
            'lokasi.in'                => 'Lokasi harus kota/kabupaten di Kalimantan Timur.',
            'tipe_pekerjaan.required'  => 'Tipe pekerjaan wajib dipilih.',
            'tipe_pekerjaan.in'        => 'Tipe pekerjaan tidak valid.',
            'bukti_pembayaran.required_if' => 'Bukti pembayaran wajib diunggah bila memilih paket Premium.',
            'bukti_pembayaran.image'   => 'Bukti pembayaran harus berupa gambar.',
            'bukti_pembayaran.mimes'   => 'Bukti pembayaran harus JPG, PNG, atau WEBP.',
            'bukti_pembayaran.max'     => 'Ukuran maksimal foto bukti adalah 4MB.',
        ]);

        $user    = auth()->user();
        $profile = $user->businessProfile;

        if (! $profile || ! $profile->profil_lengkap) {
            return redirect()->route('business.profile.edit')
                ->with('error', 'Harap lengkapi profil usaha Anda terlebih dahulu sebelum posting loker.');
        }

        $posisi = $request->string('posisi')->toString();
        $slug   = Str::slug($profile->nama_usaha . '-' . $posisi . '-' . Str::lower(Str::random(6)));

        // F9: bukti bayar → normalisasi gambar (strip EXIF) + enkripsi at-rest.
        $buktiPath = null;

        if ($request->hasFile('bukti_pembayaran')) {
            $buktiPath = app(\App\Services\DocumentVault::class)->storeBytes(
                app(\App\Services\ImageSanitizer::class)->encodeToBytes($request->file('bukti_pembayaran'), 1600, 85),
                'private/pembayaran'
            );
        }

        $wantsPremium = $request->boolean('is_premium');
        $aksi = $request->input('aksi', 'kirim');

        // F12: pin loker — koordinat request bila ada, default dari profil usaha.
        $lat = $request->filled('latitude') ? $request->input('latitude') : $profile->latitude;
        $lng = $request->filled('longitude') ? $request->input('longitude') : $profile->longitude;

        $job = JobListing::create([
            'user_id'             => $user->id,
            'business_profile_id' => $profile->id,
            'category_id'         => $request->input('category_id'),
            'nama_usaha'          => $profile->nama_usaha,
            'posisi'              => $posisi,
            'slug'                => $slug,
            'deskripsi'           => $request->input('deskripsi'),
            'syarat'              => $request->input('syarat'),
            'lokasi'              => $request->input('lokasi'),
            'tipe_pekerjaan'      => $request->input('tipe_pekerjaan'),
            'slots'               => max(1, (int) $request->input('slots', 1)),
            'tipe_kerja'          => $request->input('tipe_kerja', 'Onsite'),
            'pendidikan'          => $request->input('pendidikan'),
            'pengalaman'          => $request->input('pengalaman'),
            'salary_min'          => $request->input('salary_min'),
            'salary_max'          => $request->input('salary_max'),
            'gaji'                => $request->input('gaji'),
            'latitude'            => $lat,
            'longitude'           => $lng,
            'nomor_wa'            => $user->phone ?: $profile->no_hp,
            'status'              => 'pending',
            // Premium baru aktif setelah admin menyetujui (lihat AdminDashboardController@approve).
            'is_premium'          => false,
            'premium_requested'   => $wantsPremium,
            'bukti_pembayaran'    => $buktiPath,
            'is_draft'            => $aksi === 'draft',
        ]);

        // F23: invoice premium otomatis saat pengajuan dengan bukti bayar.
        if ($wantsPremium && $buktiPath) {
            \App\Models\PremiumInvoice::create([
                'invoice_number'     => \App\Models\PremiumInvoice::generateNumber(),
                'job_listing_id'     => $job->id,
                'user_id'            => $user->id,
                'amount'             => \App\Support\PremiumSettings::price(),
                'status'             => 'pending',
                'proof_path'         => $buktiPath,
                'bank_info_snapshot' => \App\Support\PremiumSettings::bankInfo(),
                'issued_at'          => now(),
            ]);
        }

        // F25: simpan sebagai template reusable.
        if ($aksi === 'template') {
            \App\Models\JobTemplate::create([
                'user_id' => $user->id,
                'name'    => $posisi . ' — ' . $profile->nama_usaha,
                'payload' => $request->only(['category_id', 'posisi', 'deskripsi', 'syarat', 'lokasi', 'tipe_pekerjaan', 'tipe_kerja', 'gaji', 'pendidikan', 'pengalaman', 'salary_min', 'salary_max']),
            ]);
        }

        $pesan = match ($aksi) {
            'draft'    => "Draft loker '{$posisi}' disimpan. Ajukan review saat siap tayang.",
            'template' => "Loker '{$posisi}' dikirim dan disimpan sebagai template.",
            default    => "Loker '{$posisi}' berhasil dikirim dan menunggu persetujuan admin.",
        };

        return redirect()->route('business.dashboard')
            ->with('success', $pesan);
    }

    public function edit(JobListing $job)
    {
        if (! $this->canManageJob($job)) {
            abort(403, 'Anda bukan pemilik loker ini.');
        }

        $categories = Category::orderBy('nama')->get();
        $user       = auth()->user();
        $profile    = $user->businessProfile;

        return view('business.edit-job', compact('job', 'categories', 'user', 'profile'));
    }

    public function update(Request $request, JobListing $job)
    {
        if (! $this->canManageJob($job)) {
            abort(403, 'Anda bukan pemilik loker ini.');
        }

        if (! in_array($job->status, ['pending', 'aktif', 'ditolak'], true)) {
            return back()->with('error', 'Loker kadaluarsa/tertutup tidak bisa diedit. Ajukan perpanjangan dulu.');
        }

        $request->validate([
            'category_id'    => 'required|exists:categories,id',
            'posisi'         => 'required|string|max:255',
            'deskripsi'      => 'required|string|min:30',
            'syarat'         => 'nullable|string',
            'lokasi'         => 'required|string|in:' . implode(',', config('wilayah.kota')),
            'tipe_pekerjaan' => 'required|in:Full Time,Part Time,Freelance,Magang',
            'slots'          => 'nullable|integer|min:1|max:999',
            'gaji'           => 'nullable|string|max:100',
            'tipe_kerja'     => 'nullable|in:Onsite,Hybrid,Remote',
            'pendidikan'     => 'nullable|in:Tidak Ada,SMP,SMA,SMK,D1,D2,S1,S2,S3',
            'pengalaman'     => 'nullable|in:Tidak Perlu,<1 Tahun,1-3 Tahun,>3 Tahun',
            'salary_min'     => 'nullable|integer|min:0|max:100000000',
            'salary_max'     => 'nullable|integer|min:0|max:100000000|gte:salary_min',
        ], [
            'category_id.required'    => 'Kategori wajib dipilih.',
            'posisi.required'         => 'Posisi wajib diisi.',
            'deskripsi.required'      => 'Deskripsi pekerjaan wajib diisi.',
            'deskripsi.min'           => 'Deskripsi minimal 30 karakter.',
            'lokasi.required'         => 'Lokasi wajib dipilih.',
            'lokasi.in'               => 'Lokasi harus kota/kabupaten di Kalimantan Timur.',
            'tipe_pekerjaan.required' => 'Tipe pekerjaan wajib dipilih.',
            'tipe_pekerjaan.in'       => 'Tipe pekerjaan tidak valid.',
        ]);

        $wasAktif = $job->status === 'aktif';

        $job->update([
            'category_id'    => $request->input('category_id'),
            'posisi'         => $request->string('posisi')->toString(),
            'deskripsi'      => $request->input('deskripsi'),
            'syarat'         => $request->input('syarat'),
            'lokasi'         => $request->input('lokasi'),
            'tipe_pekerjaan' => $request->input('tipe_pekerjaan'),
            'slots'          => max(1, (int) $request->input('slots', $job->slots ?? 1)),
            'tipe_kerja'     => $request->input('tipe_kerja', $job->tipe_kerja),
            'pendidikan'     => $request->input('pendidikan'),
            'pengalaman'     => $request->input('pengalaman'),
            'salary_min'     => $request->input('salary_min'),
            'salary_max'     => $request->input('salary_max'),
            'gaji'           => $request->input('gaji'),
            'nomor_wa'       => auth()->user()->phone ?: $job->nomor_wa,
            // Perubahan pada loker yang tayang wajib ditinjau ulang admin.
            'status'         => $wasAktif ? 'pending' : $job->status,
            'approved_at'    => $wasAktif ? null : $job->approved_at,
        ]);

        return redirect()->route('business.dashboard')
            ->with('success', $wasAktif
                ? 'Loker diperbarui dan menunggu persetujuan ulang admin sebelum tayang kembali.'
                : 'Loker berhasil diperbarui.');
    }

    public function destroy(JobListing $job)
    {
        if ((int) $job->user_id !== (int) auth()->id()) {
            abort(403, 'Anda bukan pemilik loker ini.');
        }

        if (! in_array($job->status, ['pending', 'ditolak'], true)) {
            return back()->with('error', 'Loker yang aktif atau kadaluarsa tidak dapat dihapus. Hubungi admin.');
        }

        $job->delete();

        return back()->with('success', 'Loker berhasil dihapus.');
    }

    public function renew(JobListing $job)
    {
        if ((int) $job->user_id !== (int) auth()->id()) {
            abort(403, 'Anda bukan pemilik loker ini.');
        }

        if (! in_array($job->status, ['kadaluarsa', 'ditolak'], true)) {
            return back()->with('error', 'Hanya loker kadaluarsa/ditolak yang bisa diajukan perpanjangan.');
        }

        $job->update([
            'status'            => 'pending',
            'approved_at'       => null,
            'expires_at'        => null,
            // Cegah pemakaian ulang bukti bayar premium lama saat renew.
            'is_premium'        => false,
            'premium_requested' => false,
            'bukti_pembayaran'  => null,
        ]);

        return back()->with('success', 'Permintaan perpanjangan loker berhasil dikirim ke Admin.');
    }

    /**
     * Ajukan premium untuk loker yang sudah aktif (revisi #3-3.2).
     */
    public function requestPremium(Request $request, JobListing $job)
    {
        if ((int) $job->user_id !== (int) auth()->id()) {
            abort(403, 'Anda bukan pemilik loker ini.');
        }

        if ($job->status !== 'aktif') {
            return back()->with('error', 'Hanya loker aktif yang bisa diajukan premium.');
        }

        if ($job->is_premium) {
            return back()->with('error', 'Loker ini sudah berstatus Premium.');
        }

        $request->validate([
            'bukti_pembayaran' => 'required|image|mimes:jpeg,png,jpg,webp|max:4096',
        ], [
            'bukti_pembayaran.required' => 'Bukti pembayaran wajib diunggah.',
            'bukti_pembayaran.image'   => 'Bukti pembayaran harus berupa gambar.',
            'bukti_pembayaran.mimes'   => 'Bukti pembayaran harus JPG, PNG, atau WEBP.',
            'bukti_pembayaran.max'     => 'Ukuran maksimal foto bukti adalah 4MB.',
        ]);

        $buktiPath = app(\App\Services\DocumentVault::class)->storeBytes(
            app(\App\Services\ImageSanitizer::class)->encodeToBytes($request->file('bukti_pembayaran'), 1600, 85),
            'private/pembayaran'
        );

        $job->update([
            'premium_requested' => true,
            'bukti_pembayaran'  => $buktiPath,
        ]);

        // F23: invoice pending untuk pengajuan premium loker aktif.
        \App\Models\PremiumInvoice::create([
            'invoice_number'     => \App\Models\PremiumInvoice::generateNumber(),
            'job_listing_id'     => $job->id,
            'user_id'            => $job->user_id,
            'amount'             => \App\Support\PremiumSettings::price(),
            'status'             => 'pending',
            'proof_path'         => $buktiPath,
            'bank_info_snapshot' => \App\Support\PremiumSettings::bankInfo(),
            'issued_at'          => now(),
        ]);

        return back()->with('success', 'Pengajuan premium terkirim. Menunggu verifikasi admin — invoice tercatat di halaman Pembayaran.');
    }

    /**
     * F25: ajukan draft untuk moderasi admin.
     */
    public function submitDraft(JobListing $job)
    {
        if (! $this->canManageJob($job)) {
            abort(403, 'Anda bukan pemilik loker ini.');
        }

        if (! $job->is_draft) {
            return back()->with('error', 'Loker ini bukan draft.');
        }

        $job->update(['is_draft' => false]);

        return back()->with('success', "Draft '{$job->posisi}' diajukan — menunggu persetujuan admin.");
    }

    public function close(JobListing $job)
    {
        if ((int) $job->user_id !== (int) auth()->id()) {
            abort(403, 'Anda bukan pemilik loker ini.');
        }

        if ($job->status !== 'aktif') {
            return back()->with('error', 'Hanya loker aktif yang bisa ditutup.');
        }

        $job->update(['status' => 'kadaluarsa']);

        return back()->with('success', 'Loker berhasil ditandai sebagai sudah terisi / ditutup.');
    }
}
