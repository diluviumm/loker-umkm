<?php

namespace App\Http\Controllers;

use App\Models\PremiumInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * F10 (UU PDP): hak ekspor data & penghapusan akun oleh pemilik akun.
 *
 * - export: semua data pribadi user dalam JSON (unduh).
 * - destroy: hapus akun permanen setelah konfirmasi password.
 *   Pelamar: data pribadi dihapus; lamaran/simpanan ikut cascade FK.
 *   Pemilik usaha: diblokir bila masih punya loker (harus hapus/tutup
 *   dulu lewat dashboard/admin) agar riwayat bisnis tidak hangus sepihak.
 *   File dokumen privat (selfie+KTP, foto usaha, CV, bukti bayar) dihapus
 *   dari disk sebelum baris user dihapus.
 */
class AccountController extends Controller
{
    public function export()
    {
        $user = Auth::user();

        $data = [
            'exported_at'      => now()->toIso8601String(),
            'notice'           => 'Ekspor data pribadi sesuai UU PDP No. 27/2022. File ini berisi data Anda di Info Loker UMKM.',
            'account'          => $user->only(['id', 'name', 'email', 'phone', 'role', 'email_verified_at', 'phone_verified_at', 'created_at']),
            'business_profile' => $user->businessProfile?->only([
                'nama_pemilik', 'nama_usaha', 'no_hp', 'alamat_usaha', 'kategori_usaha',
                'deskripsi_usaha', 'medsos_instagram', 'medsos_tiktok', 'medsos_facebook',
                'website', 'profil_lengkap', 'kyc_status', 'latitude', 'longitude', 'public_slug',
            ]) ?? null,
            'seeker_profile'   => $user->seekerProfile?->only([
                'headline', 'city', 'skills', 'pendidikan', 'pengalaman_tahun',
                'expected_salary', 'availability', 'portfolio_url', 'bio', 'job_search_visible',
            ]) ?? null,
            'job_listings'     => $user->jobListings()->with('category:id,nama')->get()->map(fn ($job) => [
                'posisi'         => $job->posisi,
                'nama_usaha'     => $job->nama_usaha,
                'lokasi'         => $job->lokasi,
                'tipe_pekerjaan' => $job->tipe_pekerjaan,
                'gaji'           => $job->gaji,
                'status'         => $job->status,
                'views'          => $job->views_count,
                'clicks'         => $job->clicks_count,
                'created_at'     => $job->created_at,
            ])->all(),
            'applications'     => $user->applications()->with('job:id,posisi,nama_usaha')->get()->map(fn ($app) => [
                'posisi'     => $app->job?->posisi,
                'usaha'      => $app->job?->nama_usaha,
                'status'     => $app->status,
                'pesan'      => $app->pesan,
                'catatan_employer' => $app->catatan_employer,
                'created_at' => $app->created_at,
            ])->all(),
            'saved_jobs'       => $user->savedJobs()->get()->map(fn ($job) => [
                'posisi' => $job->posisi,
                'usaha'  => $job->nama_usaha,
                'url'    => route('jobs.show', $job->slug),
            ])->all(),
            'invoices'         => PremiumInvoice::where('user_id', $user->id)->get()->map(fn ($inv) => [
                'nomor'   => $inv->invoice_number,
                'amount'  => $inv->amount,
                'status'  => $inv->status,
                'issued'  => $inv->issued_at,
                'paid_at' => $inv->paid_at,
            ])->all(),
            'reviews'          => $user->reviewsWritten()->with('business:id,nama_usaha')->get()->map(fn ($rev) => [
                'usaha'  => $rev->business?->nama_usaha,
                'rating' => $rev->rating,
                'status' => $rev->status,
            ])->all(),
        ];

        return response()->json($data)
            ->withHeaders([
                'Content-Disposition' => 'attachment; filename="data-akun-lokerumkm-' . $user->id . '.json"',
                'Cache-Control'       => 'private, no-store, max-age=0',
            ]);
    }

    public function destroy(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'password'  => 'required',
            'confirmation' => 'required',
        ], [
            'password.required'     => 'Masukkan password Anda untuk konfirmasi.',
            'confirmation.required' => 'Ketik HAPUS untuk konfirmasi.',
        ]);

        if ($data['confirmation'] !== 'HAPUS') {
            return back()->withErrors(['confirmation' => 'Ketik HAPUS (huruf besar) untuk konfirmasi.']);
        }

        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password salah.']);
        }

        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Akun super admin tidak bisa dihapus lewat halaman ini. Hubungi admin lain.');
        }

        if ($user->isPemilikUsaha() && $user->jobListings()->exists()) {
            return back()->with('error', 'Akun pemilik usaha masih punya loker. Hapus/tutup semua loker dulu (atau hubungi admin) sebelum menghapus akun.');
        }

        // Hapus file dokumen privat milik user (best-effort, path dari DB).
        $paths = array_filter([
            $user->businessProfile?->foto_selfie_ktp,
            $user->businessProfile?->foto_ktp,
            $user->businessProfile?->foto_usaha,
            $user->businessProfile?->izin_usaha_path,
            $user->seekerProfile?->cv_path,
            $user->seekerProfile?->photo_path,
        ]);

        foreach ($paths as $path) {
            Storage::disk('local')->delete($path);
        }

        // Bukti pembayaran loker (bila ada — biasanya tidak untuk pelamar).
        foreach ($user->jobListings()->pluck('bukti_pembayaran') as $bukti) {
            if ($bukti) {
                Storage::disk('local')->delete($bukti);
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $user->delete(); // FK cascade: applications, saved_jobs, otp_codes, profiles, memberships

        return redirect()->route('home')->with('success', 'Akun dan data pribadi Anda telah dihapus permanen sesuai permintaan (UU PDP). Terima kasih sudah pernah bergabung.');
    }
}
