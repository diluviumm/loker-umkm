<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Api\BusinessApiController;
use App\Http\Controllers\Api\JobApiController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\WhatsAppLoginController;
use App\Http\Controllers\Business\ApiTokenController;
use App\Http\Controllers\Business\ApplicationInboxController;
use App\Http\Controllers\Business\BulkPostController;
use App\Http\Controllers\Business\DashboardController as BusinessDashboard;
use App\Http\Controllers\Business\InvoiceController;
use App\Http\Controllers\Business\JobPostController;
use App\Http\Controllers\Business\MemberController;
use App\Http\Controllers\Business\PerformanceController;
use App\Http\Controllers\Business\ProfileController as BusinessProfile;
use App\Http\Controllers\Business\TalentPoolController;
use App\Http\Controllers\Business\TemplateController;
use App\Http\Controllers\Business\WebhookController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobDetailController;
use App\Http\Controllers\JobTrackController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Pelamar\ApplicationController;
use App\Http\Controllers\Pelamar\DashboardController as PelamarDashboard;
use App\Http\Controllers\Pelamar\ProfileController as PelamarProfile;
use App\Http\Controllers\Pelamar\ReviewController;
use App\Http\Controllers\Pelamar\SavedJobController;
use App\Http\Controllers\Pelamar\SavedSearchController;
use App\Http\Controllers\Pelamar\PushController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Portal Lowongan Kerja UMKM
|--------------------------------------------------------------------------
*/

// ─── PUBLIC: Pelamar / Pengunjung (tidak perlu login) ──────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

// Halaman legal + sitemap (SEO)
Route::view('/syarat-ketentuan', 'legal.syarat')->name('legal.terms');
Route::view('/kebijakan-privasi', 'legal.privasi')->name('legal.privacy');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/loker/{slug}', [JobDetailController::class, 'show'])->name('jobs.show');
Route::post('/loker/{job}/track-click', [JobTrackController::class, 'trackClick'])
    ->middleware(['auth', 'throttle:30,1'])
    ->name('jobs.track-click');

// F16: laporkan lowongan (guest boleh; throttle per IP/user di route).
Route::post('/loker/{slug}/lapor', [ReportController::class, 'store'])
    ->middleware('throttle:10,60')
    ->name('reports.store');

// ─── AUTH: Login & Register ────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.post');

    // Daftar dipisah: pelamar (email+password) vs pemilik usaha (WA + verifikasi).
    Route::get('/daftar', [AuthController::class, 'chooseForm'])->name('register');

    Route::get('/daftar/pelamar', [AuthController::class, 'pelamarForm'])->name('register.pelamar');
    Route::post('/daftar/pelamar', [AuthController::class, 'registerPelamar'])
        ->middleware('throttle:5,1')
        ->name('register.pelamar.post');

    Route::get('/daftar/usaha', [AuthController::class, 'usahaForm'])->name('register.usaha');
    Route::post('/daftar/usaha', [AuthController::class, 'registerUsaha'])
        ->middleware('throttle:5,1')
        ->name('register.usaha.post');

    Route::get('/daftar/usaha/verifikasi', [AuthController::class, 'usahaVerifyForm'])->name('register.usaha.verify');
    Route::post('/daftar/usaha/verifikasi', [AuthController::class, 'usahaVerify'])
        ->middleware('throttle:10,1')
        ->name('register.usaha.verify.post');
    Route::post('/daftar/usaha/kirim-ulang', [AuthController::class, 'resendUsahaOtp'])
        ->middleware('throttle:3,1')
        ->name('register.usaha.resend');

    // Login via WhatsApp (OTP Fonnte)
    Route::get('/login-wa', [WhatsAppLoginController::class, 'showForm'])->name('login.wa');
    Route::post('/login-wa/kirim', [WhatsAppLoginController::class, 'send'])
        ->middleware('throttle:3,1')
        ->name('login.wa.send');
    Route::post('/login-wa/verifikasi', [WhatsAppLoginController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('login.wa.verify');

    // F1: lupa / reset password.
    Route::get('/lupa-password', [PasswordResetController::class, 'linkForm'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,60')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,60')
        ->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ─── AKUN (semua role login): F10 ekspor/hapus data + notifikasi ──────
Route::middleware('auth')->group(function () {
    Route::get('/saya/data', [AccountController::class, 'export'])->name('account.export');
    Route::delete('/saya/akun', [AccountController::class, 'destroy'])
        ->middleware('throttle:5,60')
        ->name('account.destroy');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/{id}/baca', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // F2: verifikasi email (soft).
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/verify-email/resend', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:3,60')
        ->name('verification.resend');
});

// ─── BUSINESS OWNER (+ STAFF — scope di controller via canManageJob) ──
Route::middleware(['auth', 'role:pemilik_usaha'])->prefix('usaha')->name('business.')->group(function () {
    Route::get('/dashboard', [BusinessDashboard::class, 'index'])->name('dashboard');
    // B6 (9 Des): laporan performa per owner/staff. URI beda dari /staf
    // (milik business.members) agar tidak tabrakan.
    Route::get('/performa-staf', [BusinessDashboard::class, 'staffPerformance'])->name('staff-performance');

    Route::get('/profil', [BusinessProfile::class, 'edit'])->name('profile.edit');
    Route::post('/profil', [BusinessProfile::class, 'update'])
        ->middleware('throttle:20,60')
        ->name('profile.update');

    Route::get('/pasang-loker', [JobPostController::class, 'create'])->name('jobs.create');
    Route::post('/pasang-loker', [JobPostController::class, 'store'])
        ->middleware('throttle:10,60')
        ->name('jobs.store');
    Route::delete('/loker/{job}', [JobPostController::class, 'destroy'])->name('jobs.destroy');
    Route::post('/loker/{job}/renew', [JobPostController::class, 'renew'])->name('jobs.renew');
    Route::post('/loker/{job}/close', [JobPostController::class, 'close'])->name('jobs.close');
    Route::post('/loker/{job}/premium', [JobPostController::class, 'requestPremium'])
        ->middleware('throttle:10,60')
        ->name('jobs.premium.request');
    Route::post('/loker/{job}/submit-draft', [JobPostController::class, 'submitDraft'])->name('jobs.submit-draft');
    Route::get('/lamaran', [ApplicationInboxController::class, 'index'])->name('applications.index');
    Route::get('/pelamar/{user}', [\App\Http\Controllers\Business\TalentController::class, 'show'])->name('talent.show');
    Route::post('/lamaran/{application}/status', [ApplicationInboxController::class, 'updateStatus'])->name('applications.status');
    Route::post('/lamaran/{application}/star', [ApplicationInboxController::class, 'star'])->name('applications.star');
    Route::get('/loker/{job}/edit', [JobPostController::class, 'edit'])->name('jobs.edit');
    Route::put('/loker/{job}', [JobPostController::class, 'update'])
        ->middleware('throttle:30,60')
        ->name('jobs.update');

    // F24: staf usaha.
    Route::get('/staf', [MemberController::class, 'index'])->name('members.index');
    Route::post('/staf', [MemberController::class, 'store'])
        ->middleware('throttle:20,60')
        ->name('members.store');
    Route::delete('/staf/{member}', [MemberController::class, 'destroy'])->name('members.destroy');

    // F25: template loker.
    Route::get('/template', [TemplateController::class, 'index'])->name('templates.index');
    Route::post('/template', [TemplateController::class, 'store'])
        ->middleware('throttle:30,60')
        ->name('templates.store');
    Route::delete('/template/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');

    // F27: bulk posting.
    Route::get('/bulk', [BulkPostController::class, 'show'])->name('jobs.bulk');
    Route::post('/bulk', [BulkPostController::class, 'store'])
        ->middleware('throttle:5,60')
        ->name('jobs.bulk.store');

    // F26: talent pool (cari kandidat).
    Route::get('/kandidat', [TalentPoolController::class, 'index'])->name('talent.index');

    // F29/F30: laporan performa per loker.
    Route::get('/loker/{job}/laporan', [PerformanceController::class, 'show'])->name('jobs.performance');
    Route::get('/loker/{job}/laporan.csv', [PerformanceController::class, 'exportCsv'])->name('jobs.performance.csv');
    Route::get('/loker/{job}/laporan.pdf', [PerformanceController::class, 'exportPdf'])->name('jobs.performance.pdf');

    // F28: webhook + API token.
    Route::get('/webhook', [WebhookController::class, 'index'])->name('webhooks.index');
    Route::post('/webhook', [WebhookController::class, 'store'])
        ->middleware('throttle:10,60')
        ->name('webhooks.store');
    Route::delete('/webhook/{webhook}', [WebhookController::class, 'destroy'])->name('webhooks.destroy');
    Route::post('/webhook/{webhook}/tes', [WebhookController::class, 'test'])
        ->middleware('throttle:10,60')
        ->name('webhooks.test');

    Route::get('/api-token', [ApiTokenController::class, 'index'])->name('api-tokens.index');
    Route::post('/api-token', [ApiTokenController::class, 'store'])
        ->middleware('throttle:10,60')
        ->name('api-tokens.store');
    Route::delete('/api-token/{tokenId}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');

    // F23: invoice & pembayaran premium.
    Route::get('/pembayaran', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/pembayaran/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/pembayaran/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::post('/pembayaran/{invoice}/bayar', [PaymentController::class, 'pay'])
        ->middleware('throttle:10,60')
        ->name('payments.midtrans');
});

// ─── PELAMAR (pencari kerja) ───────────────────────────────────────────
Route::middleware(['auth', 'role:pelamar'])->prefix('pelamar')->name('pelamar.')->group(function () {
    Route::get('/dashboard', [PelamarDashboard::class, 'index'])->name('dashboard');
    Route::get('/profil', [PelamarProfile::class, 'edit'])->name('profile.edit');
    Route::post('/profil', [PelamarProfile::class, 'update'])
        ->middleware('throttle:20,60')
        ->name('profile.update');
    Route::post('/simpan/{job}', [SavedJobController::class, 'store'])->name('saved.store');
    Route::delete('/simpan/{job}', [SavedJobController::class, 'destroy'])->name('saved.destroy');
    Route::get('/lamaran', [ApplicationController::class, 'index'])->name('applications.index');
    Route::post('/loker/{job}/lamar', [ApplicationController::class, 'store'])
        ->middleware('throttle:20,60')
        ->name('applications.store');
    Route::delete('/lamaran/{application}', [ApplicationController::class, 'destroy'])->name('applications.destroy');

    // F15: job alerts / saved search.
    Route::get('/alert', [SavedSearchController::class, 'index'])->name('alerts.index');
    Route::post('/alert', [SavedSearchController::class, 'store'])
        ->middleware('throttle:20,60')
        ->name('alerts.store');
    Route::patch('/alert/{savedSearch}/toggle', [SavedSearchController::class, 'toggle'])->name('alerts.toggle');
    Route::delete('/alert/{savedSearch}', [SavedSearchController::class, 'destroy'])->name('alerts.destroy');

    // A5 (9 Des): Web Push subscription (dipanggil app.js setelah izin browser).
    Route::post('/push/subscribe', [PushController::class, 'subscribe'])
        ->middleware('throttle:30,60')
        ->name('push.subscribe');
    Route::delete('/push/unsubscribe', [PushController::class, 'unsubscribe'])
        ->middleware('throttle:30,60')
        ->name('push.unsubscribe');

    // F19: review employer ( eligibility di controller).
    Route::post('/usaha/{business}/review', [ReviewController::class, 'store'])
        ->middleware('throttle:10,60')
        ->name('reviews.store');
});

// ─── ADMIN: 2FA challenge + keamanan (di luar gerbang admin2fa) ───────
Route::middleware(['auth', 'role:super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/2fa', [SecurityController::class, 'challengeForm'])
        ->middleware('throttle:20,60')
        ->name('2fa.challenge');
    Route::post('/2fa', [SecurityController::class, 'challenge'])
        ->middleware('throttle:10,1')
        ->name('2fa.verify');

    Route::get('/keamanan', [SecurityController::class, 'index'])->name('security.index');
    Route::post('/keamanan/confirm', [SecurityController::class, 'confirm'])
        ->middleware('throttle:10,1')
        ->name('security.confirm');
    Route::post('/keamanan/disable', [SecurityController::class, 'disable'])
        ->middleware('throttle:10,1')
        ->name('security.disable');
});

// ─── ADMIN (gerbang 2FA) ───────────────────────────────────────────────
Route::middleware(['auth', 'role:super_admin', 'admin2fa'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('/pengguna', [AdminDashboardController::class, 'users'])->name('users');
    Route::post('/pengguna/{user}/verifikasi-wa', [AdminDashboardController::class, 'verifyPhone'])->name('users.verify-phone');
    Route::post('/pengguna/{user}/kyc', [AdminDashboardController::class, 'updateKyc'])->name('users.kyc');
    Route::delete('/pengguna/{user}', [AdminDashboardController::class, 'destroyUser'])->name('users.destroy');
    Route::post('/pengguna/{user}/update', [AdminDashboardController::class, 'updateUser'])->name('users.update');
    Route::get('/lamaran', [AdminDashboardController::class, 'applications'])->name('applications');
    Route::delete('/lamaran/{application}', [AdminDashboardController::class, 'destroyApplication'])->name('applications.destroy');
    Route::get('/premium', [AdminDashboardController::class, 'premium'])->name('premium');
    Route::post('/loker/{job}/approve', [AdminDashboardController::class, 'approve'])->name('jobs.approve');
    Route::post('/loker/{job}/reject', [AdminDashboardController::class, 'reject'])->name('jobs.reject');
    Route::post('/loker/{job}/request-premium', [AdminDashboardController::class, 'requestPremium'])->name('jobs.premium.request');
    Route::post('/loker/{job}/toggle-premium', [AdminDashboardController::class, 'togglePremium'])->name('jobs.toggle-premium');
    Route::delete('/loker/{job}', [AdminDashboardController::class, 'destroy'])->name('jobs.destroy');
    Route::post('/loker/{job}/update', [AdminDashboardController::class, 'updateJob'])->name('jobs.update');

    // Batch 2026-12-09.
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log');
    Route::get('/laporan', [AdminReportController::class, 'index'])->name('reports.index');
    Route::post('/laporan/{report}', [AdminReportController::class, 'update'])->name('reports.update');
    Route::get('/ulasan', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::post('/ulasan/{review}', [AdminReviewController::class, 'update'])->name('reviews.update');
    Route::get('/pengaturan-premium', [SettingsController::class, 'edit'])->name('settings.premium');
    Route::post('/pengaturan-premium', [SettingsController::class, 'update'])
        ->middleware('throttle:30,60')
        ->name('settings.premium.update');
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminDashboardController::class, 'loginForm'])->name('admin.login');
    Route::post('/admin/login', [AdminDashboardController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('admin.login.post');
});

Route::post('/admin/logout', [AdminDashboardController::class, 'logout'])
    ->middleware('auth')
    ->name('admin.logout');

// ─── DOKUMEN PRIVAT (selfie+KTP, foto usaha, CV, bukti bayar, izin) ───
Route::get('/dokumen/{path}', [DocumentController::class, 'show'])
    ->where('path', '.*')
    ->middleware('auth')
    ->name('documents.show');

// ─── FAQ / Bantuan ────────────────────────────────────────────────────
Route::view('/faq', 'legal.faq')->name('faq');

// ─── F13: PROFIL USAHA PUBLIK (setelah grup auth agar tidak menimpa) ──
Route::get('/usaha/{slug}', [PublicProfileController::class, 'show'])->name('business.public');
// F41 (9 Des): foto owner — disajikan HANYA bila owner memberi consent (gerbang di controller).
Route::get('/usaha/{slug}/foto-owner', [PublicProfileController::class, 'fotoOwner'])->name('business.foto-owner');

// ─── F22: LANDING SEO kota/kabupaten & kategori ───────────────────────
Route::get('/kota/{slug}', [LandingController::class, 'kota'])->name('landing.kota');
Route::get('/kategori/{slug}', [LandingController::class, 'kategori'])->name('landing.kategori');

// ─── F31: webhook pembayaran Midtrans (CSRF dikecualikan; signature) ──
Route::post('/payment/midtrans/webhook', [PaymentController::class, 'webhook'])
    ->name('payments.midtrans.webhook');
