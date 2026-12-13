<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    private function ownerWithJob(): array
    {
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $category = Category::firstOrCreate(
            ['slug' => 'kuliner'],
            ['nama' => 'Kuliner', 'icon' => 'fa-utensils']
        );
        $job = JobListing::create([
            'user_id'          => $owner->id,
            'category_id'      => $category->id,
            'nama_usaha'       => 'Warung Hapus',
            'posisi'           => 'Kasir',
            'slug'             => 'kasir-warung-hapus',
            'deskripsi'        => 'Melayani pelanggan dan mengelola transaksi harian.',
            'lokasi'           => 'Samarinda',
            'tipe_pekerjaan'   => 'Full Time',
            'nomor_wa'         => '081234567890',
            'status'           => 'aktif',
            'is_premium'       => false,
            'premium_requested'=> false,
            'bukti_pembayaran' => null,
        ]);

        return [$owner, $job];
    }

    public function test_admin_menghapus_akun_pelamar(): void
    {
        $admin = $this->admin();
        $pelamar = User::factory()->create(['role' => 'pelamar']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $pelamar))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $pelamar->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'user.deleted', 'subject_id' => $pelamar->id]);
    }

    public function test_admin_menghapus_pemilik_usaha_beserta_lokernya(): void
    {
        $admin = $this->admin();
        [$owner, $job] = $this->ownerWithJob();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $owner))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('job_listings', ['id' => $job->id]);
    }

    public function test_admin_tidak_bisa_menghapus_akun_admin(): void
    {
        $admin = $this->admin();
        $lain = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $lain))
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $lain->id]);
    }

    public function test_pelamar_tidak_bisa_menghapus_pengguna(): void
    {
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $target = User::factory()->create(['role' => 'pelamar']);

        $this->actingAs($pelamar)
            ->delete(route('admin.users.destroy', $target))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }
}
