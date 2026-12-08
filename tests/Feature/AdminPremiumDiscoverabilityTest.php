<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B1-B3 (revisi 9 Des): discoverability premium di admin.
 * - Banner + stats premium_pending di dashboard admin.
 * - Toggle manual premium tanpa bukti bayar (route sudah ada; kini terkunci test).
 * - Owner tidak boleh menyentuh route toggle milik admin.
 */
class AdminPremiumDiscoverabilityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    private function owner(): User
    {
        return User::factory()->create(['role' => 'pemilik_usaha']);
    }

    private function job(array $overrides = []): JobListing
    {
        $category = Category::firstOrCreate(
            ['slug' => 'kuliner'],
            ['nama' => 'Kuliner', 'icon' => 'fa-utensils']
        );

        return JobListing::create(array_merge([
            'user_id'           => $this->owner()->id,
            'category_id'       => $category->id,
            'nama_usaha'        => 'Warung Test',
            'posisi'            => 'Kasir',
            'slug'              => 'kasir-warung-test-' . uniqid(),
            'deskripsi'         => 'Melayani pelanggan dan mengelola transaksi harian.',
            'lokasi'            => 'Samarinda',
            'tipe_pekerjaan'    => 'Full Time',
            'nomor_wa'          => '081234567890',
            'status'            => 'aktif',
            'is_premium'        => false,
            'premium_requested' => false,
            'bukti_pembayaran'  => null,
        ], $overrides));
    }

    public function test_dashboard_tanpa_banner_premium_bila_antrian_kosong(): void
    {
        $this->job();

        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('pengajuan premium menunggu verifikasi');
    }

    public function test_dashboard_banner_dan_stats_premium_pending(): void
    {
        $this->job([
            'premium_requested' => true,
            'bukti_pembayaran'  => 'private/pembayaran/x.jpg',
        ]);

        $resp = $this->actingAs($this->admin())->get('/admin/dashboard');
        $resp->assertOk()
            ->assertSee('pengajuan premium menunggu verifikasi')
            ->assertSee(route('admin.premium', ['tab' => 'menunggu']), false);

        $stats = $resp->viewData('stats');
        $this->assertSame(1, $stats['premium_pending']);
    }

    public function test_admin_dapat_mengaktifkan_premium_manual_tanpa_bukti(): void
    {
        $job = $this->job();

        $this->actingAs($this->admin())
            ->post('/admin/loker/' . $job->id . '/toggle-premium')
            ->assertRedirect();

        $this->assertTrue((bool) $job->fresh()->is_premium);
        $this->assertDatabaseHas('admin_audit_logs', [
            'action'       => 'job.premium_toggled',
            'subject_type' => 'JobListing',
            'subject_id'   => $job->id,
        ]);
    }

    public function test_pemilik_usaha_tidak_boleh_toggle_premium_admin(): void
    {
        $job = $this->job();

        $this->actingAs($this->owner())
            ->post('/admin/loker/' . $job->id . '/toggle-premium')
            ->assertForbidden();

        $this->assertFalse((bool) $job->fresh()->is_premium);
    }
}
