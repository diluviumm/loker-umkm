<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserEditTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    public function test_admin_mengubah_nama_email_dan_wa_pelamar(): void
    {
        $admin = $this->admin();
        $pelamar = User::factory()->create(['role' => 'pelamar', 'phone' => null]);

        $this->actingAs($admin)
            ->post(route('admin.users.update', $pelamar), [
                'name'  => 'Nama Baru',
                'email' => 'baru@contoh.test',
                'phone' => '08123456789',
            ])
            ->assertRedirect();

        $pelamar->refresh();
        $this->assertSame('Nama Baru', $pelamar->name);
        $this->assertSame('baru@contoh.test', $pelamar->email);
        $this->assertSame('628123456789', $pelamar->phone);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'user.updated', 'subject_id' => $pelamar->id]);
    }

    public function test_admin_mengubah_pemilik_usaha_dan_verifikasi_wa_reset_saat_nomor_berubah(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create([
            'role' => 'pemilik_usaha', 'phone' => '620000000001', 'phone_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.update', $owner), [
                'name'  => $owner->name,
                'email' => $owner->email,
                'phone' => '628111222333',
            ])
            ->assertRedirect();

        $owner->refresh();
        $this->assertSame('628111222333', $owner->phone);
        $this->assertNull($owner->phone_verified_at);
    }

    public function test_email_duplikat_ditolak(): void
    {
        $admin = $this->admin();
        $lain = User::factory()->create();
        $target = User::factory()->create(['role' => 'pelamar']);

        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->post(route('admin.users.update', $target), [
                'name'  => $target->name,
                'email' => $lain->email,
                'phone' => null,
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_admin_tidak_bisa_mengubah_akun_admin(): void
    {
        $admin = $this->admin();
        $lain = User::factory()->create(['role' => 'super_admin', 'name' => 'Admin Lain']);

        $this->actingAs($admin)
            ->post(route('admin.users.update', $lain), [
                'name'  => 'Diubah',
                'email' => $lain->email,
                'phone' => null,
            ])
            ->assertRedirect();

        $this->assertSame('Admin Lain', $lain->fresh()->name);
    }

    public function test_pelamar_tidak_bisa_mengubah_pengguna(): void
    {
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $target = User::factory()->create(['role' => 'pelamar']);

        $this->actingAs($pelamar)
            ->post(route('admin.users.update', $target), [
                'name'  => 'X',
                'email' => 'x@contoh.test',
                'phone' => null,
            ])
            ->assertForbidden();
    }

    public function test_admin_mereset_password_pengguna(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['role' => 'pelamar']);

        $this->actingAs($admin)->post(route('admin.users.update', $target), [
            'name'                  => $target->name,
            'email'                 => $target->email,
            'password'              => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertRedirect();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('PasswordBaru123', $target->fresh()->password));
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'user.updated', 'subject_id' => $target->id]);
    }

    public function test_admin_mengubah_profil_usaha_dan_profil_pelamar(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $owner->businessProfile()->create([
            'nama_pemilik' => $owner->name, 'nama_usaha' => 'Usaha Lama', 'no_hp' => '0811111111',
        ]);
        $pelamar = User::factory()->create(['role' => 'pelamar']);

        $this->actingAs($admin)->post(route('admin.users.update', $owner), [
            'name'       => $owner->name,
            'email'      => $owner->email,
            'nama_usaha' => 'Usaha Baru',
            'no_hp'      => '0822222222',
        ])->assertRedirect();
        $this->assertSame('Usaha Baru', $owner->businessProfile->fresh()->nama_usaha);

        $this->actingAs($admin)->post(route('admin.users.update', $pelamar), [
            'name'     => $pelamar->name,
            'email'    => $pelamar->email,
            'headline' => 'Web Developer',
            'city'     => 'Samarinda',
        ])->assertRedirect();
        $this->assertSame('Web Developer', $pelamar->seekerProfile->fresh()->headline);
    }
}
