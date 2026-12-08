<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F12 (GPS/urutan terdekat) + F14 (filter lanjutan) + F17 (rekomendasi)
 * + F22 (landing SEO).
 */
class GeoFilterTest extends TestCase
{
    use RefreshDatabase;

    private function cat(): Category
    {
        return Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);
    }

    private function job(array $overrides = []): JobListing
    {
        return JobListing::create(array_merge([
            'user_id' => User::factory()->create(['role' => 'pemilik_usaha'])->id,
            'category_id' => $this->cat()->id,
            'nama_usaha' => 'U', 'posisi' => 'Kasir', 'slug' => 'k-' . uniqid(),
            'deskripsi' => str_repeat('deskripsi ', 10), 'lokasi' => 'Samarinda',
            'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => '6281200000001',
            'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(30),
        ], $overrides));
    }

    public function test_filter_tipe_kerja_pendidikan_dan_gaji(): void
    {
        $this->job(['posisi' => 'Remote Cashier', 'slug' => 'remote-1', 'tipe_kerja' => 'Remote', 'pendidikan' => 'S1', 'salary_min' => 4000000, 'salary_max' => 6000000]);
        $this->job(['posisi' => 'Onsite Kasir', 'slug' => 'onsite-1', 'tipe_kerja' => 'Onsite', 'salary_max' => 2500000]);
        $this->job(['posisi' => 'Nego Kasir', 'slug' => 'nego-1', 'tipe_kerja' => 'Onsite']); // gaji null → ikut filter

        $this->get('/?tipe_kerja=Remote')->assertOk()->assertSee('Remote Cashier')->assertDontSee('Onsite Kasir');

        $this->get('/?pendidikan=S1')->assertOk()->assertSee('Remote Cashier')->assertDontSee('Onsite Kasir');

        // Filter gaji min 3jt: yang max>=3jt ATAU negosiasi (null) ikut; max 2.5jt tidak.
        $this->get('/?salary_min=3000000')
            ->assertOk()
            ->assertSee('Remote Cashier')
            ->assertSee('Nego Kasir')
            ->assertDontSee('Onsite Kasir');
    }

    public function test_urutan_terdekat_dengan_param_lat_lng(): void
    {
        // Dekat Samarinda (-0.50, 117.15) vs jauh (Balikpapan 1.24, 116.83 masih dekat; pakai Jakarta -6.2, 106.8).
        $this->job(['posisi' => 'Jauh Jakarta', 'slug' => 'jauh-1', 'latitude' => -6.2088, 'longitude' => 106.8456, 'lokasi' => 'Samarinda']);
        $this->job(['posisi' => 'Dekat Samarinda', 'slug' => 'dekat-1', 'latitude' => -0.502, 'longitude' => 117.153, 'lokasi' => 'Samarinda']);

        $this->get('/?lat=-0.502&lng=117.153')
            ->assertOk()
            ->assertSeeInOrder(['Dekat Samarinda', 'Jauh Jakarta']);
    }

    public function test_detail_loker_bergeo_menampilkan_peta_dan_jsonld(): void
    {
        $job = $this->job(['slug' => 'geo-detail', 'latitude' => -0.502, 'longitude' => 117.153, 'tipe_kerja' => 'Remote']);

        $resp = $this->get(route('jobs.show', $job->slug))->assertOk();

        $resp->assertSee('data-job-map', false);
        $resp->assertSee('Hitung jarak dari lokasi saya', false);

        // JSON-LD JobPosting (F22).
        $content = $resp->getContent();
        $this->assertStringContainsString('application/ld+json', $content);
        $this->assertStringContainsString('"@type":"JobPosting"', str_replace(' ', '', $content));
        $this->assertStringContainsString('"TELECOMMUTE"', $content);
        $this->assertStringContainsString('"GeoCoordinates"', $content);
    }

    public function test_rekomendasi_pelamar_berdasar_kota_dan_riwayat(): void
    {
        $seeker = User::factory()->pelamar()->create();
        $seeker->seekerProfile()->create(['city' => 'Samarinda', 'skills' => 'kopi, barista', 'headline' => 'Barista']);

        $this->job(['posisi' => 'Barista Samarinda', 'slug' => 'rec-dekat', 'lokasi' => 'Samarinda', 'deskripsi' => 'Membuat kopi barista manual brew']);
        $this->job(['posisi' => 'Stok Gudang', 'slug' => 'rec-jauh', 'lokasi' => 'Bontang', 'deskripsi' => 'Menata stok gudang']);

        $resp = $this->actingAs($seeker)->get(route('pelamar.dashboard'))->assertOk();

        // Rekomendasi memuat yang cocok kota/skill sebelum yang tidak.
        $content = $resp->getContent();
        $this->assertStringContainsString('Rekomendasi untukmu', $content);
        $pos1 = strpos($content, 'Barista Samarinda');
        $pos2 = strpos($content, 'Stok Gudang');
        $this->assertNotFalse($pos1);
        $this->assertNotFalse($pos2);
        $this->assertLessThan($pos2, $pos1, 'loker cocok kota/skill harus lebih dulu');
    }

    public function test_landing_kota_dan_kategori(): void
    {
        $this->job(['posisi' => 'Kasir Bontang', 'slug' => 'landing-1', 'lokasi' => 'Bontang']);

        $this->get('/kota/bontang')->assertOk()->assertSee('Kasir Bontang')->assertSee('Lowongan Kerja');
        $this->get('/kota/tidak-ada')->assertNotFound();

        $this->get('/kategori/kuliner')->assertOk()->assertSee('Kasir Bontang');
        $this->get('/kategori/xxx')->assertNotFound();
    }

    public function test_draft_tidak_tayang_di_home_dan_admin(): void
    {
        $this->job(['posisi' => 'Loker Draft', 'slug' => 'draft-1', 'is_draft' => true, 'status' => 'pending']);
        $this->job(['posisi' => 'Loker Biasa', 'slug' => 'biasa-1', 'status' => 'aktif']);

        $this->get('/')->assertOk()->assertDontSee('Loker Draft')->assertSee('Loker Biasa');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertDontSee('Loker Draft');
    }
}
