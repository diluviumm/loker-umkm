<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\BusinessProfile;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F10 (UU PDP): ekspor data & penghapusan akun + F15 job alerts
 * (saved search + command notifikasi).
 */
class AccountRightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_ekspor_data_json_berisi_akun_dan_lamaran(): void
    {
        $seeker = User::factory()->pelamar()->create();
        $cat = Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $job = JobListing::create([
            'user_id' => $owner->id, 'category_id' => $cat->id, 'nama_usaha' => 'U',
            'posisi' => 'Kasir', 'slug' => 'export-' . uniqid(), 'deskripsi' => str_repeat('d ', 30),
            'lokasi' => 'Samarinda', 'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => '6281100000002',
            'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(5),
        ]);
        Application::create(['job_listing_id' => $job->id, 'user_id' => $seeker->id, 'status' => 'menunggu']);

        $resp = $this->actingAs($seeker)->get(route('account.export'));

        $resp->assertOk();
        $this->assertStringContainsString('attachment', $resp->headers->get('Content-Disposition'));

        $data = $resp->json();
        $this->assertSame($seeker->email, $data['account']['email']);
        $this->assertCount(1, $data['applications']);
        $this->assertSame('Kasir', $data['applications'][0]['posisi']);
    }

    public function test_hapus_akun_pelamar_menghapus_data(): void
    {
        $seeker = User::factory()->pelamar()->create();
        $cat = Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $job = JobListing::create([
            'user_id' => $owner->id, 'category_id' => $cat->id, 'nama_usaha' => 'U',
            'posisi' => 'Kasir', 'slug' => 'hapus-' . uniqid(), 'deskripsi' => str_repeat('d ', 30),
            'lokasi' => 'Samarinda', 'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => '6281100000003',
            'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(5),
        ]);
        Application::create(['job_listing_id' => $job->id, 'user_id' => $seeker->id, 'status' => 'menunggu']);

        // Konfirmasi salah → ditolak.
        $this->actingAs($seeker)->delete(route('account.destroy'), [
            'password' => 'password', 'confirmation' => 'HAPUSK',
        ])->assertSessionHasErrors('confirmation');
        $this->assertDatabaseHas('users', ['id' => $seeker->id]);

        // Password salah → ditolak.
        $this->actingAs($seeker)->delete(route('account.destroy'), [
            'password' => 'salah', 'confirmation' => 'HAPUS',
        ])->assertSessionHasErrors('password');

        // Valid → terhapus (lamaran ikut cascade).
        $this->actingAs($seeker)->delete(route('account.destroy'), [
            'password' => 'password', 'confirmation' => 'HAPUS',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseMissing('users', ['id' => $seeker->id]);
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_pemilik_usaha_dengan_loker_diblokir_hapus_akun(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        BusinessProfile::create(['user_id' => $owner->id, 'nama_pemilik' => 'P', 'nama_usaha' => 'U', 'no_hp' => '6281200000009', 'profil_lengkap' => true]);
        $cat = Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);
        JobListing::create([
            'user_id' => $owner->id, 'category_id' => $cat->id, 'nama_usaha' => 'U',
            'posisi' => 'Kasir', 'slug' => 'blokir-' . uniqid(), 'deskripsi' => str_repeat('d ', 30),
            'lokasi' => 'Samarinda', 'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => '6281200000009',
            'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(5),
        ]);

        $this->actingAs($owner)->delete(route('account.destroy'), [
            'password' => 'password', 'confirmation' => 'HAPUS',
        ])->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $owner->id]);
    }

    public function test_saved_search_dan_command_alert_mengirim_notifikasi(): void
    {
        $seeker = User::factory()->pelamar()->create(['phone' => '62822' . random_int(10000000, 99999999)]);

        $this->actingAs($seeker)->post(route('pelamar.alerts.store'), [
            'label' => 'Kasir Samarinda',
            'q' => 'Kasir',
            'lokasi' => 'Samarinda',
            'notify_email' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('saved_searches', ['user_id' => $seeker->id, 'label' => 'Kasir Samarinda']);

        // Loker baru yang cocok.
        $cat = Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        JobListing::create([
            'user_id' => $owner->id, 'category_id' => $cat->id, 'nama_usaha' => 'Warung Baru',
            'posisi' => 'Kasir Malam', 'slug' => 'alert-' . uniqid(), 'deskripsi' => str_repeat('d ', 30),
            'lokasi' => 'Samarinda', 'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => '6281100000004',
            'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(5),
        ]);

        $this->artisan('loker:send-alerts')->assertSuccessful();

        $this->assertDatabaseHas('notifications', ['notifiable_id' => $seeker->id, 'notifiable_type' => User::class]);
    }
}
