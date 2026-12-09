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
 * Roadmap desain G1/G2/G3 (9 Des 2026 — "gas semuanya" atas PDF
 * FEEDBACK-VISUAL-DESAIN-LOKER-20261209).
 */
class UiRoadmapTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create(['role' => 'pemilik_usaha']);
    }

    private function category(): Category
    {
        return Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);
    }

    private function job(User $owner, string $slug, array $overrides = []): JobListing
    {
        return JobListing::create(array_merge([
            'user_id'           => $owner->id,
            'category_id'       => $this->category()->id,
            'nama_usaha'        => 'Warung ' . ucfirst($slug),
            'posisi'            => 'Kasir ' . $slug,
            'slug'              => $slug,
            'deskripsi'         => 'Melayani pelanggan dan mengelola transaksi harian di warung.',
            'lokasi'            => 'Samarinda',
            'tipe_pekerjaan'    => 'Full Time',
            'nomor_wa'          => '081234567890',
            'status'            => 'aktif',
            'approved_at'       => now(),
            'is_premium'        => false,
            'premium_requested' => false,
        ], $overrides));
    }

    // G2: badge + widget "Pelamar Baru" di dashboard owner.
    public function test_dashboard_owner_badge_dan_widget_pelamar_baru(): void
    {
        $owner = $this->owner();
        $job   = $this->job($owner, 'kasir-badge');
        $pel   = User::factory()->create(['role' => 'pelamar', 'name' => 'Sri Pelamar']);
        Application::create(['job_listing_id' => $job->id, 'user_id' => $pel->id, 'pesan' => 'Siap.']);

        $resp = $this->actingAs($owner)->get(route('business.dashboard'));
        $resp->assertOk()
            ->assertSee('Pelamar Baru')
            ->assertSee('Sri Pelamar');
        $this->assertSame(1, $resp->viewData('newApplications'));
    }

    // G3: strip statistik platform di beranda.
    public function test_home_strip_statistik_platform(): void
    {
        $owner = $this->owner();
        $this->job($owner, 'kasir-stat');

        $resp = $this->get('/');
        $resp->assertOk()
            ->assertSee('loker aktif')
            ->assertSee('UMKM terdaftar');
        $stats = $resp->viewData('platformStats');
        $this->assertGreaterThanOrEqual(1, $stats['jobs']);
        $this->assertGreaterThanOrEqual(1, $stats['cities']);
    }

    // G2: CTA employer + FAQ + schema FAQPage di landing kota.
    public function test_landing_cta_faq_dan_schema(): void
    {
        $owner = $this->owner();
        $this->job($owner, 'kasir-landing', ['salary_min' => 3000000, 'salary_max' => 5000000]);

        $resp = $this->get('/kota/samarinda');
        $resp->assertOk()
            ->assertSee('Punya usaha di Samarinda?')
            ->assertSee('Pertanyaan Umum')
            ->assertSee('application/ld+json', false)
            ->assertSee('FAQPage', false);
    }

    // G3: meter kelengkapan profil owner.
    public function test_profil_owner_meter_kelengkapan(): void
    {
        $owner = $this->owner();
        BusinessProfile::create([
            'user_id'        => $owner->id,
            'nama_pemilik'   => 'Budi',
            'nama_usaha'     => 'Warung Budi',
            'no_hp'          => '081200000066',
            'public_slug'    => 'warung-budi-meter',
            'profil_lengkap' => true,
        ]);

        $resp = $this->actingAs($owner)->get(route('business.profile.edit'));
        $resp->assertOk()
            ->assertSee('Kelengkapan profil usaha')
            ->assertSee('% lengkap');
        $this->assertGreaterThanOrEqual(0, $resp->viewData('profileProgress'));
    }

    // G1/G2: chips + sticky bar di detail loker; "0 klik" disembunyikan.
    public function test_job_detail_chips_sticky_bar_dan_hide_0_klik(): void
    {
        $owner = $this->owner();
        $this->job($owner, 'kasir-detail', [
            'salary_min'    => 2500000,
            'salary_max'    => 3500000,
            'clicks_count'  => 0,
            'views_count'   => 0,
        ]);

        $resp = $this->get(route('jobs.show', 'kasir-detail'));
        $resp->assertOk()
            ->assertSee('Lamar Sekarang')
            ->assertSee('quick-contact', false)
            ->assertDontSee('0 klik');
    }
}
