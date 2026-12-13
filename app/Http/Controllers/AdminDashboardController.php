<?php

namespace App\Http\Controllers;

use App\Mail\JobStatusMail;
use App\Models\AdminAuditLog;
use App\Models\JobListing;
use App\Models\PremiumInvoice;
use App\Models\User;
use App\Services\WhatsAppGateway;
use App\Services\WebhookDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class AdminDashboardController extends Controller
{
    public function __construct(private WhatsAppGateway $whatsapp)
    {
    }

    /**
     * Pintu login admin.
     *
     * 13 Des 2026: dikonsolidasikan ke /login (satu form untuk semua peran;
     * admin tetap diarahkan ke dashboard admin + gerbang 2FA). Route GET
     * /admin/login dipertahankan sebagai redirect agar bookmark lama dan
     * middleware Authenticate (redirectTo admin.login) tetap bekerja.
     */
    public function loginForm()
    {
        return redirect()->route('login');
    }

    /**
     * Proses login Admin.
     *
     * Catatan keamanan: tidak ada lagi "auto-fix password" saat hash korup.
     * Perilaku lama memungkinkan siapa pun menimpa password akun mana pun
     * hanya dengan memicu RuntimeException dari Hash::check().
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ], [
            'email.required'    => 'Email admin wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (! Auth::user()->isSuperAdmin()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akses ditolak. Halaman ini khusus Admin.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();

            // F4: admin dengan 2FA aktif wajib lolos challenge TOTP dulu.
            if (Auth::user()->hasTotp()) {
                return redirect()->route('admin.2fa.challenge');
            }

            return redirect()->route('admin.dashboard')
                ->with('success', 'Selamat datang kembali, Admin!');
        }

        return back()->withErrors([
            'email' => 'Email atau password yang dimasukkan salah.',
        ])->onlyInput('email');
    }

    /**
     * Logout Admin.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Berhasil keluar dari sesi Admin.');
    }

    /**
     * Dashboard moderasi: daftar loker + statistik.
     */
    public function dashboard(Request $request)
    {
        $statusFilter = $request->input('status', 'pending');
        $allowed = ['pending', 'aktif', 'ditolak', 'kadaluarsa'];
        $q = trim((string) $request->input('q', ''));

        $stats = [
            'total'      => JobListing::count(),
            'pending'    => JobListing::where('status', 'pending')->count(),
            'aktif'      => JobListing::where('status', 'aktif')->count(),
            'ditolak'    => JobListing::where('status', 'ditolak')->count(),
            'kadaluarsa' => JobListing::where('status', 'kadaluarsa')->count(),
            'premium'    => JobListing::where('is_premium', true)->count(),
            // B1 (revisi 9 Des): hitungan sama dengan badge nav admin —
            // pengajuan premium berserta bukti bayar (siap ditindak admin).
            'premium_pending' => JobListing::where('premium_requested', true)
                ->where('is_premium', false)
                ->whereNotNull('bukti_pembayaran')
                ->count(),
        ];

        $query = JobListing::moderatable()->with(['category', 'user.businessProfile'])->withCount('applications')->latest();

        if (in_array($statusFilter, $allowed, true)) {
            $query->where('status', $statusFilter);
        }

        // Kelola semua loker: cari posisi, nama usaha, atau pemiliknya.
        if ($q !== '') {
            $needle = '%' . addcslashes($q, '%_\\') . '%';
            $query->where(function ($sub) use ($needle) {
                $sub->where('posisi', 'like', $needle)
                    ->orWhere('nama_usaha', 'like', $needle)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $needle)->orWhere('email', 'like', $needle));
            });
        }

        $jobs = $query->paginate(15)->withQueryString();

        return view('admin.dashboard', compact('jobs', 'stats', 'statusFilter', 'q'));
    }

    /**
     * Setujui loker.
     *
     * Revisi PR Premium: status premium ditentukan oleh bukti pembayaran.
     * - Sudah bayar (pengajuan premium + bukti ada) → wajib Premium.
     * - Belum bayar → wajib Gratis (tombol premium tidak tersedia di UI,
     *   dan parameter is_premium dari request diabaikan/ditolak).
     */
    /**
     * Traffic pendaftar: siapa yang mendaftar sebagai pelamar dan pemilik usaha.
     */
    public function users(Request $request)
    {
        $role = (string) $request->input('role', '');
        $q = trim((string) $request->input('q', ''));
        $allowed = ['pelamar', 'pemilik_usaha', 'super_admin'];

        $users = User::query()
            ->when(in_array($role, $allowed, true), fn ($query) => $query->where('role', $role))
            ->when($q !== '', function ($query) use ($q) {
                $needle = '%' . addcslashes($q, '%_\\') . '%';
                $query->where(function ($sub) use ($needle) {
                    $sub->where('name', 'like', $needle)
                        ->orWhere('email', 'like', $needle)
                        ->orWhere('phone', 'like', $needle);
                });
            })
            ->withCount(['jobListings', 'savedJobs'])
            ->with('businessProfile:id,user_id,nama_usaha,kyc_status,kyc_notes')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'pelamar'         => User::where('role', 'pelamar')->count(),
            'pemilik'         => User::where('role', 'pemilik_usaha')->count(),
            'pelamar_baru'    => User::where('role', 'pelamar')->where('created_at', '>=', now()->subDays(7))->count(),
            'pemilik_baru'    => User::where('role', 'pemilik_usaha')->where('created_at', '>=', now()->subDays(7))->count(),
            'wa_terverifikasi' => User::whereNotNull('phone_verified_at')->count(),
            'wa_belum'        => User::where('role', 'pemilik_usaha')->whereNull('phone_verified_at')->count(),
            'total_views'     => (int) JobListing::sum('views_count'),
            'total_clicks'    => (int) JobListing::sum('clicks_count'),
        ];

        return view('admin.users', compact('users', 'stats', 'role', 'q'));
    }

    /**
     * Verifikasi manual nomor WA oleh admin (revisi #3 / temuan 2.3-B).
     * Hanya pemilik usaha yang boleh diverifikasi manual.
     */
    public function verifyPhone(User $user)
    {
        if (! $user->isPemilikUsaha()) {
            return back()->with('error', 'Hanya akun pemilik usaha yang bisa diverifikasi manual.');
        }

        if (! $user->phone) {
            return back()->with('error', 'Pengguna belum punya nomor WA untuk diverifikasi.');
        }

        $user->forceFill(['phone_verified_at' => now()])->save();

        AdminAuditLog::record(Auth::id(), 'user.wa_verified_manual', $user);

        return back()->with('success', "Nomor WA '{$user->name}' berhasil diverifikasi manual oleh admin.");
    }

    /**
     * Halaman premium admin (revisi #3-3.2): daftar loker yang mengajukan
     * premium + bukti bayar, untuk diperiksa admin. Tidak mengubah alur
     * approve yang sudah ada.
     */
    public function premium(Request $request)
    {
        $tab = (string) $request->input('tab', 'menunggu');
        $allowed = ['menunggu', 'aktif', 'berakhir', 'riwayat'];
        $q = trim((string) $request->input('q', ''));

        $base = JobListing::with(['category', 'user.businessProfile', 'invoices']);

        // §3.3: pencarian posisi/usaha/lokasi agar admin mudah menemukan pengajuan.
        if ($q !== '') {
            $needle = '%' . addcslashes($q, '%_\\') . '%';
            $base->where(function ($w) use ($needle) {
                $w->where('posisi', 'like', $needle)
                    ->orWhere('nama_usaha', 'like', $needle)
                    ->orWhere('lokasi', 'like', $needle);
            });
        }

        $query = match ($tab) {
            'aktif'   => (clone $base)->where('is_premium', true)->where('status', 'aktif'),
            'berakhir'=> (clone $base)->where('is_premium', true)
                            ->whereNotNull('expires_at')
                            ->where('expires_at', '<=', now()->addDays(7)),
            'riwayat' => (clone $base)->where(function ($q) {
                            $q->where('premium_requested', true)->orWhere('is_premium', true);
                         }),
            default   => (clone $base)->where('premium_requested', true)
                            ->where('is_premium', false)
                            ->whereNotNull('bukti_pembayaran'),
        };

        $jobs = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'menunggu' => JobListing::where('premium_requested', true)->where('is_premium', false)->whereNotNull('bukti_pembayaran')->count(),
            'aktif'    => JobListing::where('is_premium', true)->count(),
            'berakhir' => JobListing::where('is_premium', true)->whereNotNull('expires_at')->where('expires_at', '<=', now()->addDays(7))->count(),
        ];

        return view('admin.premium', compact('jobs', 'tab', 'stats', 'q'));
    }

    /**
     * Admin menerima pengajuan premium dari pemilik untuk loker aktif
     * (revisi #3-3.2 poin 5). Premium hanya aktif bila bukti bayar ada.
     */
    public function requestPremium(JobListing $job)
    {
        if ($job->status !== 'aktif') {
            return back()->with('error', 'Hanya loker aktif yang bisa diajukan premium.');
        }

        if ($job->is_premium) {
            return back()->with('error', 'Loker ini sudah berstatus Premium.');
        }

        $job->update([
            'premium_requested' => true,
        ]);

        return back()->with('success', "Pengajuan premium untuk loker '{$job->posisi}' tercatat. Tunggu bukti pembayaran dari pemilik, lalu verifikasi di halaman Premium.");
    }

    public function approve(Request $request, JobListing $job)
    {
        $paidPremium = $job->hasPaidPremium();
        $isReactivation = $job->status !== 'pending';

        // Aturan pemilihan jalur hanya berlaku saat menyetujui pengajuan baru.
        if (! $isReactivation) {
            if ($request->boolean('is_premium') && ! $paidPremium) {
                return back()->with('error', 'Loker ini belum punya bukti pembayaran premium yang valid. Setujui sebagai Gratis, atau minta pemilik mengunggah bukti pembayaran.');
            }

            if (! $request->boolean('is_premium') && $paidPremium) {
                return back()->with('error', 'Loker ini sudah dibayar sebagai Premium — persetujuan gratis dinonaktifkan. Gunakan tombol Setujui Premium.');
            }
        }

        $job->update([
            'status'      => 'aktif',
            'is_premium'  => $paidPremium,
            'approved_at' => now(),
            'expires_at'  => now()->addDays(30),
        ]);

        $this->notifyOwner($job, $paidPremium ? 'approved_premium' : 'approved_gratis');

        // F23: tandai invoice premium pending → lunas saat premium disetujui.
        if ($paidPremium) {
            $invoice = PremiumInvoice::where('job_listing_id', $job->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first();

            $invoice?->markPaid();
        }

        // F28: webhook + F5: audit log.
        WebhookDispatcher::fire('job.approved', [
            'job_id'     => $job->id,
            'posisi'     => $job->posisi,
            'usaha'      => $job->nama_usaha,
            'premium'    => $paidPremium,
            'expires_at' => (string) $job->expires_at,
        ], $job->user_id);

        AdminAuditLog::record(Auth::id(), 'job.approved', $job, ['premium' => $paidPremium]);

        $statusText = $paidPremium ? 'Aktif (PREMIUM)' : 'Aktif (Gratis)';

        return back()->with('success', "Lowongan '{$job->posisi}' di '{$job->nama_usaha}' berhasil disetujui dengan status: {$statusText}.");
    }

    /**
     * Tolak loker.
     */
    public function reject(JobListing $job)
    {
        $job->update(['status' => 'ditolak']);

        $this->notifyOwner($job, 'rejected');

        WebhookDispatcher::fire('job.rejected', [
            'job_id' => $job->id,
            'posisi' => $job->posisi,
            'usaha'  => $job->nama_usaha,
        ], $job->user_id);

        AdminAuditLog::record(Auth::id(), 'job.rejected', $job);

        return back()->with('success', "Lowongan '{$job->posisi}' di '{$job->nama_usaha}' telah ditolak.");
    }

    /**
     * Toggle fitur premium pada loker yang sudah aktif.
     */
    public function togglePremium(JobListing $job)
    {
        $job->update([
            'is_premium' => ! $job->is_premium,
        ]);

        AdminAuditLog::record(Auth::id(), 'job.premium_toggled', $job, ['is_premium' => $job->is_premium]);

        $statusStr = $job->is_premium
            ? 'diaktifkan sebagai Premium'
            : 'diubah menjadi Gratis';

        return back()->with('success', "Status premium loker '{$job->posisi}' berhasil {$statusStr}.");
    }

    /**
     * Hapus loker dari database.
     */
    public function destroy(JobListing $job)
    {
        AdminAuditLog::record(Auth::id(), 'job.deleted', $job, ['posisi' => $job->posisi, 'usaha' => $job->nama_usaha]);

        $job->delete();

        return back()->with('success', 'Data lowongan kerja berhasil dihapus.');
    }

    /**
     * F37 KYC/KYB: admin memperbarui status verifikasi usaha.
     */
    public function updateKyc(Request $request, User $user)
    {
        $profile = $user->businessProfile;

        if (! $profile) {
            return back()->with('error', 'Pengguna ini belum punya profil usaha.');
        }

        $data = $request->validate([
            'kyc_status' => 'required|in:belum_verifikasi,dokumen_diterima,terverifikasi,ditolak',
            'kyc_notes'  => 'nullable|string|max:1000',
        ], [
            'kyc_status.required' => 'Pilih status verifikasi.',
        ]);

        $profile->update([
            'kyc_status' => $data['kyc_status'],
            'kyc_notes'  => $data['kyc_notes'] ?? null,
        ]);

        AdminAuditLog::record(Auth::id(), 'business.kyc_updated', $profile, [
            'user_id'     => $user->id,
            'kyc_status'  => $profile->kyc_status,
        ]);

        return back()->with('success', "Status verifikasi usaha '{$profile->nama_usaha}' → {$profile->kyc_status}.");
    }

    /**
     * Hapus akun pengguna (pelamar / pemilik usaha) beserta data terkait.
     *
     * Loker milik pemilik usaha dihapus eksplisit: FK job_listings.user_id
     * adalah ON DELETE SET NULL, sehingga tanpa ini loker menjadi yatim.
     * Akun admin dan akun sendiri tidak bisa dihapus dari sini.
     */
    public function destroyUser(User $user)
    {
        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Akun admin tidak bisa dihapus.');
        }

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }

        $meta = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role];

        DB::transaction(function () use ($user) {
            // File dokumen privat milik user (best-effort, path dari DB).
            $paths = array_filter([
                $user->businessProfile?->foto_ktp,
                $user->businessProfile?->foto_sim,
                $user->businessProfile?->foto_selfie_ktp,
                $user->businessProfile?->foto_usaha,
                $user->businessProfile?->foto_publik,
                $user->businessProfile?->izin_usaha_path,
                $user->seekerProfile?->cv_path,
                $user->seekerProfile?->photo_path,
            ]);
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }

            // Loker milik user + bukti pembayarannya (FK user_id = SET NULL).
            foreach ($user->jobListings()->get() as $job) {
                if ($job->bukti_pembayaran) {
                    Storage::disk('local')->delete($job->bukti_pembayaran);
                }
                $job->delete();
            }

            $user->delete(); // FK cascade: applications, saved_jobs, otp_codes, profiles, memberships
        });

        AdminAuditLog::record(Auth::id(), 'user.deleted', $user, $meta);

        return back()->with('success', "Akun {$meta['name']} ({$meta['email']}) berhasil dihapus.");
    }

    /**
     * Ubah data akun pengguna oleh admin: identitas, password (opsional),
     * serta data profil usaha (pemilik) / profil pencari kerja (pelamar).
     * Akun admin tidak bisa diubah dari sini.
     */
    public function updateUser(Request $request, User $user)
    {
        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Akun admin tidak bisa diubah dari sini.');
        }

        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone'    => 'nullable|string|min:9|max:20',
            'password' => 'nullable|string|min:8|confirmed',
            // Profil usaha (pemilik).
            'nama_usaha' => 'nullable|string|max:255',
            'no_hp'      => 'nullable|string|max:20',
            // Profil pencari kerja (pelamar).
            'headline'   => 'nullable|string|max:255',
            'city'       => 'nullable|string|max:100',
        ], [
            'name.required'    => 'Nama wajib diisi.',
            'email.unique'     => 'Email sudah dipakai akun lain.',
            'phone.min'        => 'Nomor WA tidak valid.',
            'password.min'     => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $phone = filled($data['phone'] ?? null) ? $this->whatsapp->normalize($data['phone']) : null;

        if ($phone && User::where('phone', $phone)->whereKeyNot($user->id)->exists()) {
            return back()->withErrors(['phone' => 'Nomor WA sudah dipakai akun lain.'])->withInput();
        }

        $before = $user->only(['name', 'email', 'phone']);
        $phoneChanged = $phone !== $user->getOriginal('phone');
        $passwordChanged = filled($data['password'] ?? null);

        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $phone]);

        if ($phoneChanged) {
            // phone_verified_at di luar $fillable → set langsung, bukan mass-assign.
            $user->phone_verified_at = null;
        }

        if ($passwordChanged) {
            $user->password = \Illuminate\Support\Facades\Hash::make($data['password']);
            $user->setRememberToken(\Illuminate\Support\Str::random(60));
        }

        $user->save();

        // Data profil sesuai peran.
        if ($user->isPemilikUsaha() && $user->businessProfile) {
            $profil = array_filter([
                'nama_usaha' => $request->input('nama_usaha'),
                'no_hp'      => $request->input('no_hp'),
            ], fn ($v) => filled($v));
            if ($profil) {
                $user->businessProfile->update($profil);
            }
        }

        if ($user->isPelamar()) {
            $sp = $user->seekerProfile()->firstOrCreate(['user_id' => $user->id]);
            $profil = array_filter([
                'headline' => $request->input('headline'),
                'city'     => $request->input('city'),
            ], fn ($v) => filled($v));
            if ($profil) {
                $sp->update($profil);
            }
        }

        AdminAuditLog::record(Auth::id(), 'user.updated', $user, [
            'before'           => $before,
            'after'            => $user->only(['name', 'email', 'phone']),
            'password_changed' => $passwordChanged,
        ]);

        return back()->with('success', "Data akun {$user->name} berhasil diperbarui.");
    }

    /**
     * Semua lamaran lintas usaha (read-only) + filter status dan pencarian.
     */
    public function applications(Request $request)
    {
        $status = (string) $request->input('status', '');
        $allowed = ['menunggu', 'diproses', 'diterima', 'ditolak'];
        $q = trim((string) $request->input('q', ''));

        $base = \App\Models\Application::query();

        $stats = [
            'total'    => (clone $base)->count(),
            'menunggu' => (clone $base)->where('status', 'menunggu')->count(),
            'diproses' => (clone $base)->where('status', 'diproses')->count(),
            'diterima' => (clone $base)->where('status', 'diterima')->count(),
            'ditolak'  => (clone $base)->where('status', 'ditolak')->count(),
        ];

        $applications = $base->with(['job:id,posisi,nama_usaha,user_id,slug', 'user:id,name,email'])
            ->when(in_array($status, $allowed, true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $needle = '%' . addcslashes($q, '%_\\') . '%';
                $query->where(function ($sub) use ($needle) {
                    $sub->whereHas('user', fn ($u) => $u->where('name', 'like', $needle)->orWhere('email', 'like', $needle))
                        ->orWhereHas('job', fn ($j) => $j->where('posisi', 'like', $needle)->orWhere('nama_usaha', 'like', $needle));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.applications', compact('applications', 'stats', 'status', 'q'));
    }

    /**
     * Hapus/batalkan satu lamaran dari halaman Lamaran admin.
     * File CV di vault ikut dibersihkan (best-effort) dan aksi dicatat.
     */
    public function destroyApplication(\App\Models\Application $application)
    {
        $meta = [
            'pelamar' => $application->user?->name,
            'email'   => $application->user?->email,
            'loker'   => $application->job?->posisi,
            'status'  => $application->status,
        ];

        if ($application->cv_path) {
            Storage::disk('local')->delete($application->cv_path);
        }

        AdminAuditLog::record(Auth::id(), 'application.deleted', $application, $meta);
        $application->delete();

        return back()->with('success', 'Lamaran berhasil dihapus.');
    }

    /**
     * Ubah konten loker oleh admin (tanpa menyentuh alur moderasi
     * approve/reject yang punya efek samping status/notifikasi).
     */
    public function updateJob(Request $request, JobListing $job)
    {
        $data = $request->validate([
            'posisi'         => 'required|string|max:255',
            'nama_usaha'     => 'required|string|max:255',
            'lokasi'         => 'required|string|max:255',
            'tipe_pekerjaan' => 'required|string|max:100',
            'slots'          => 'nullable|integer|min:1|max:999',
            'nomor_wa'       => 'nullable|string|max:20',
        ], [
            'posisi.required'     => 'Posisi wajib diisi.',
            'nama_usaha.required' => 'Nama usaha wajib diisi.',
            'lokasi.required'     => 'Lokasi wajib diisi.',
        ]);

        $before = $job->only(array_keys($data));
        $job->update($data);
        AdminAuditLog::record(Auth::id(), 'job.updated', $job, ['before' => $before, 'after' => $data]);

        return back()->with('success', "Loker '{$job->posisi}' berhasil diperbarui.");
    }

    /**
     * Kirim email status ke pemilik usaha tanpa membuat request 500
     * ketika SMTP belum dikonfigurasi.
     */
    private function notifyOwner(JobListing $job, string $status): void
    {
        $email = $job->user?->email;

        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->send(new JobStatusMail($job, $status));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email status loker', [
                'job_id' => $job->id,
                'email'  => $email,
                'error'  => $e->getMessage(),
            ]);
        }

        // Notifikasi WhatsApp (opsional, memakai Fonnte bila token tersedia).
        $phone = $job->user?->phone ?? $job->user?->businessProfile?->no_hp;

        if ($phone) {
            $this->whatsapp->send($phone, $this->statusMessage($job, $status));
        }
    }

    private function statusMessage(JobListing $job, string $status): string
    {
        $url = route('jobs.show', $job->slug);

        return match ($status) {
            'approved_premium' => "Halo {$job->user?->name}, loker *{$job->posisi}* di {$job->nama_usaha} sudah DISETUJUI sebagai PREMIUM dan tayang 30 hari. Lihat: {$url}",
            'approved_gratis'  => "Halo {$job->user?->name}, loker *{$job->posisi}* di {$job->nama_usaha} sudah DISETUJUI dan tayang 30 hari. Lihat: {$url}",
            default            => "Halo {$job->user?->name}, mohon maaf loker *{$job->posisi}* di {$job->nama_usaha} DITOLAK oleh admin. Silakan perbaiki dan ajukan ulang.",
        };
    }

    private function redirectByRole()
    {
        return Auth::user()->isSuperAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('business.dashboard');
    }
}
