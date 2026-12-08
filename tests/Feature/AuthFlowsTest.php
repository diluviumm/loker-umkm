<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * F1 (reset password) + F2 (verifikasi email soft).
 */
class AuthFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_form_lupa_password_dan_reset_dengan_token_valid(): void
    {
        $user = User::factory()->create();

        $this->get(route('password.request'))->assertOk();

        // Kirim link → token dibuat di tabel password_reset_tokens.
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertNotNull(
            DB::table('password_reset_tokens')->where('email', $user->email)->value('token'),
            'hash token reset harus tersimpan di DB'
        );

        // Token di DB = hash SHA-256; token PLAIN hanya ada di email —
        // ambil lewat broker seperti yang diterima user dari tautan email.
        $token = \Illuminate\Support\Facades\Password::createToken($user);

        // Reset dengan token valid.
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ])->assertRedirect(route('login'))->assertSessionHas('success');

        // Bisa login dengan password baru.
        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'rahasia-baru-123',
        ])->assertSessionHasNoErrors();
    }

    public function test_token_reset_palsu_ditolak(): void
    {
        $user = User::factory()->create();

        $this->post(route('password.update'), [
            'token' => 'token-pals',
            'email' => $user->email,
            'password' => 'coba-coba-123',
            'password_confirmation' => 'coba-coba-123',
        ])->assertSessionHasErrors('email');

        // Password lama tetap berlaku.
        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasNoErrors();
    }

    public function test_verifikasi_email_signed_url_dan_resend(): void
    {
        $user = User::factory()->unverified()->pelamar()->create();

        // Belum verifikasi → dashboard menampilkan banner (cek hasVerifiedEmail false).
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $signed = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(10),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->actingAs($user)->get($signed)->assertRedirect(route('pelamar.dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Resend untuk yang sudah terverifikasi → pesan status, bukan error.
        $this->actingAs($user)->post(route('verification.resend'))->assertSessionHas('status');
    }

    public function test_signed_url_tanpa_tanda_tangan_ditolak(): void
    {
        $user = User::factory()->unverified()->pelamar()->create();

        $this->actingAs($user)->get("/verify-email/{$user->id}/" . sha1($user->getEmailForVerification()))
            ->assertStatus(403);
    }

    public function test_registrasi_pelamar_mengirim_notifikasi_verifikasi(): void
    {
        \Illuminate\Support\Facades\Notification::fake();

        $email = 'baru-' . uniqid() . '@example.com';

        $this->post(route('register.pelamar.post'), [
            'name' => 'Pelamar Baru',
            'email' => $email,
            'password' => 'cukup-panjang123',
            'password_confirmation' => 'cukup-panjang123',
            'terms' => '1',
        ])->assertRedirect(route('pelamar.dashboard'));

        $user = User::where('email', $email)->firstOrFail();

        \Illuminate\Support\Facades\Notification::assertSentTo(
            $user,
            \Illuminate\Auth\Notifications\VerifyEmail::class
        );
    }
}
