<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Batch keamanan: F4 (2FA admin), F5 (audit log), F36 (CSP/header),
 * F8 (turnstile gating), F7 (throttle report).
 */
class SecurityBatchTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function otp(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp($user->fresh()->totp_secret);
    }

    public function test_enrollment_2FA_menghasilkan_qr_dan_aktif_setelah_kode_valid(): void
    {
        $admin = $this->admin();

        // Halaman keamanan: secret + QR dibuat.
        $this->actingAs($admin)->get(route('admin.security.index'))
            ->assertOk()
            ->assertViewHas('qrDataUri')
            ->assertViewHas('otpkey');

        $secret = $admin->fresh()->totp_secret;
        $this->assertNotNull($secret, 'secret TOTP harus tersimpan (terenkripsi)');

        // Kode salah → ditolak.
        $this->actingAs($admin)->post(route('admin.security.confirm'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertNull($admin->fresh()->totp_confirmed_at);

        // Kode valid → aktif + backup codes.
        $google2fa = app(Google2FA::class);
        // Hitung OTP current dari secret.
        $otp = $google2fa->getCurrentOtp($secret);

        $resp = $this->actingAs($admin)->post(route('admin.security.confirm'), ['code' => $otp])
            ->assertOk()
            ->assertViewHas('backupCodes');

        $this->assertNotNull($admin->fresh()->totp_confirmed_at);
        $this->assertCount(10, $admin->fresh()->backup_codes);
        $this->assertCount(10, $resp->viewData('backupCodes'));
        $this->assertDatabaseHas('admin_audit_logs', ['action' => '2fa.enabled']);
    }

    public function test_middleware_2FA_memblokir_dashboard_sampai_challenge(): void
    {
        $admin = $this->admin();
        $admin->forceFill([
            'totp_secret' => app(Google2FA::class)->generateSecretKey(),
            'totp_confirmed_at' => now(),
        ])->save();
        $admin->refresh();

        // Tanpa flag sesi → dialihkan ke challenge.
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.2fa.challenge'));

        $this->actingAs($admin)->get(route('admin.2fa.challenge'))->assertOk();

        // Kode salah → tetap di challenge.
        $this->actingAs($admin)->post(route('admin.2fa.verify'), ['code' => '123456'])
            ->assertSessionHasErrors('code');

        // Kode valid → masuk dashboard.
        $otp = app(Google2FA::class)->getCurrentOtp($admin->totp_secret);
        $this->actingAs($admin)->post(route('admin.2fa.verify'), ['code' => $otp])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('admin_audit_logs', ['action' => '2fa.verified']);
    }

    public function test_backup_code_dipakai_sekali_lalu_hapus(): void
    {
        $admin = $this->admin();
        $secret = app(Google2FA::class)->generateSecretKey();

        $admin->forceFill(['totp_secret' => $secret])->save();
        $plain = 'ABCDE-12345';
        $admin->forceFill([
            'totp_confirmed_at' => now(),
            'backup_codes' => [Hash::make($plain)],
        ])->save();

        $this->actingAs($admin)->post(route('admin.2fa.verify'), ['code' => $plain])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertCount(0, $admin->fresh()->backup_codes, 'backup code harus hangus');

        // Kode yang sama tidak bisa dipakai lagi.
        $this->actingAs($admin)->post(route('admin.2fa.verify'), ['code' => $plain])
            ->assertSessionHasErrors('code');
    }

    public function test_disable_2FA_butuh_password_dan_kode(): void
    {
        $admin = $this->admin();
        $admin->forceFill([
            'totp_secret' => 'JBSWY3DPEHPK3PXP',
            'totp_confirmed_at' => now(),
        ])->save();

        // Password salah → ditolak.
        $this->actingAs($admin)->post(route('admin.security.disable'), [
            'password' => 'salah',
            'code' => app(Google2FA::class)->getCurrentOtp('JBSWY3DPEHPK3PXP'),
        ])->assertSessionHasErrors('password');

        // Valid → nonaktif.
        $this->actingAs($admin)->post(route('admin.security.disable'), [
            'password' => 'password',
            'code' => app(Google2FA::class)->getCurrentOtp('JBSWY3DPEHPK3PXP'),
        ])->assertSessionHas('success');

        $this->assertFalse($admin->fresh()->hasTotp());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => '2fa.disabled']);
    }

    public function test_aksi_admin_tercatat_di_audit_log(): void
    {
        $admin = $this->admin();
        $cat = Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);

        $owner = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62811' . random_int(10000000, 99999999)]);
        $job = JobListing::create([
            'user_id' => $owner->id, 'category_id' => $cat->id, 'nama_usaha' => 'U',
            'posisi' => 'Kasir', 'slug' => 'audit-' . uniqid(), 'deskripsi' => str_repeat('d ', 30),
            'lokasi' => 'Samarinda', 'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => '6281100000001',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('admin.jobs.approve', $job), ['is_premium' => '0'])
            ->assertRedirect();

        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'job.approved',
            'admin_id' => $admin->id,
            'subject_type' => 'JobListing',
            'subject_id' => $job->id,
        ]);

        $this->actingAs($admin)->post(route('admin.jobs.reject', $job))->assertRedirect();
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'job.rejected', 'subject_id' => $job->id]);
    }

    public function test_header_keamanan_dan_csp(): void
    {
        $resp = $this->get('/');

        $csp = $resp->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp, 'CSP harus ada');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);

        $this->assertSame('nosniff', $resp->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $resp->headers->get('X-Frame-Options'));
        $this->assertStringContainsString('geolocation=(self)', $resp->headers->get('Permissions-Policy'));
        $this->assertSame('same-origin', $resp->headers->get('Cross-Origin-Opener-Policy'));
    }

    public function test_turnstile_nonaktif_bila_tanpa_config(): void
    {
        // Default test: tanpa TURNSTILE key → login tetap jalan tanpa captcha.
        $this->assertFalse(app(\App\Services\TurnstileService::class)->isEnabled());
        $this->assertTrue(app(\App\Services\TurnstileService::class)->verify(null));

        // Config ada tapi token kosong → verify(null) = false (fail-closed).
        config(['loker.turnstile.site_key' => 'x', 'loker.turnstile.secret' => 'y']);
        $this->assertTrue(app(\App\Services\TurnstileService::class)->isEnabled());
        $this->assertFalse(app(\App\Services\TurnstileService::class)->verify(null));
    }

    public function test_halaman_audit_log_hanya_admin(): void
    {
        // Guest → redirect login ADMIN (middleware Authenticate redirectTo admin/*).
        $this->get(route('admin.audit-log'))->assertRedirect(route('admin.login'));

        $pelamar = User::factory()->pelamar()->create();
        $this->actingAs($pelamar)->get(route('admin.audit-log'))->assertForbidden();

        $this->actingAs($this->admin())->get(route('admin.audit-log'))->assertOk();
    }
}
