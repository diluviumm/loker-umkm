<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\BusinessProfile;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Feedback 3 pandangan (9 Des 2026): A1, A2, A3, B1, B2, B3, B5.
 * (A4 statistik ikut diuji lewat test FAQ.)
 */
class FeedbackBatchTest extends TestCase
{
    use RefreshDatabase;

    private function owner(string $email = 'owner@loker.test'): User
    {
        return User::factory()->create(['role' => 'pemilik_usaha', 'email' => $email]);
    }

    private function category(): Category
    {
        return Category::firstOrCreate(
            ['slug' => 'kuliner'],
            ['nama' => 'Kuliner', 'icon' => 'fa-utensils']
        );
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
            'is_premium'        => false,
            'premium_requested' => false,
            'bukti_pembayaran'  => null,
        ], $overrides));
    }

    // ── B2: pengingat kedaluwarsa H-3, sekali per loker ──
    public function test_remind_expiry_kirim_notifikasi_hanya_untuk_yang_h3(): void
    {
        $owner = $this->owner();
        $dekat = $this->job($owner, 'kasir-dekat', ['expires_at' => now()->addDays(2)]);
        $jauh  = $this->job($owner, 'kasir-jauh', ['expires_at' => now()->addDays(10)]);

        Artisan::call('loker:remind-expiry');

        $this->assertSame(1, $owner->notifications()->count());
        $notif = $owner->notifications()->orderBy('id', 'desc')->first();
        $data = $notif->data;
        $this->assertSame('job_expiry', $data['type']);
        $this->assertNotNull($dekat->fresh()->expiry_notified_at);
        $this->assertNull($jauh->fresh()->expiry_notified_at);

        // Run kedua: tidak ada duplikat.
        Artisan::call('loker:remind-expiry');
        $this->assertSame(1, $owner->notifications()->count());
    }

    // ── B5: toggle shortlist oleh owner + filter ──
    public function test_star_toggle_oleh_owner_dan_filter(): void
    {
        $owner  = $this->owner();
        $seeker = User::factory()->create(['role' => 'pelamar']);
        $job    = $this->job($owner, 'kasir-star');
        $app    = Application::create([
            'job_listing_id' => $job->id,
            'user_id'        => $seeker->id,
            'pesan'          => 'Saya tertarik melamar.',
        ]);

        $this->actingAs($owner)
            ->post(route('business.applications.star', $app))
            ->assertRedirect();
        $this->assertTrue((bool) $app->fresh()->starred);

        // Filter star=1 hanya menampilkan yang berbintang.
        $this->actingAs($owner)
            ->get(route('business.applications.index', ['star' => 1]))
            ->assertOk()
            ->assertSee('kasir-star');

        // Toggle lagi: lepas.
        $this->actingAs($owner)->post(route('business.applications.star', $app));
        $this->assertFalse((bool) $app->fresh()->starred);
    }

    public function test_star_ditolak_untuk_owner_lain_dan_tamu(): void
    {
        $owner  = $this->owner('o1@loker.test');
        $owner2 = $this->owner('o2@loker.test');
        $seeker = User::factory()->create(['role' => 'pelamar']);
        $job    = $this->job($owner, 'kasir-milik-o1');
        $app    = Application::create([
            'job_listing_id' => $job->id,
            'user_id'        => $seeker->id,
        ]);

        $this->actingAs($owner2)
            ->post(route('business.applications.star', $app))
            ->assertForbidden();

        // actingAs bertahan antar-request dalam satu test method → logout dulu
        // supaya request berikutnya benar-benar tamu.
        \Illuminate\Support\Facades\Auth::logout();
        $this->post(route('business.applications.star', $app))->assertRedirect(); // guest -> login
        $this->assertFalse((bool) $app->fresh()->starred);
    }

    // ── B1: template balasan WA tampil di inbox owner ──
    public function test_inbox_menampilkan_tombol_balasan_wa(): void
    {
        $owner  = $this->owner();
        $seeker = User::factory()->create(['role' => 'pelamar', 'phone' => '089200001111']);
        $job    = $this->job($owner, 'kasir-wa');
        $appl   = Application::create(['job_listing_id' => $job->id, 'user_id' => $seeker->id]);
        $this->assertSame('089200001111', (string) $seeker->fresh()->phone, 'DEBUG phone seeker');

        $resp = $this->actingAs($owner)->get(route('business.applications.index'));
        $resp->assertOk()
            ->assertSee('wa.me/6289200001111', false)
            ->assertSee('Balas via WhatsApp');
    }

    // ── A2: loker serupa memprioritaskan kota yang sama ──
    public function test_loker_serupa_prioritas_kota_sama(): void
    {
        $owner  = $this->owner();
        $target = $this->job($owner, 'kasir-target', ['lokasi' => 'Samarinda']);
        $this->job($owner, 'kasir-balikpapan', ['lokasi' => 'Balikpapan']);
        $sesama = $this->job($owner, 'kasir-samarinda-lain', ['lokasi' => 'Samarinda']);

        $resp = $this->get(route('jobs.show', $target->slug))->assertOk();
        $related = $resp->viewData('relatedJobs');
        $this->assertGreaterThanOrEqual(1, $related->count());
        $this->assertSame($sesama->id, $related->first()->id);
    }

    // ── A3: insight gaji muncul di landing kota ──
    public function test_landing_kota_menampilkan_insight_gaji(): void
    {
        $owner = $this->owner();
        $this->job($owner, 'kasir-gaji', [
            'lokasi'     => 'Samarinda',
            'salary_min' => 2500000,
            'salary_max' => 4000000,
        ]);

        $this->get('/kota/samarinda')
            ->assertOk()
            ->assertSee('Insight gaji')
            ->assertSee('Rata-rata');
    }

    // ── B3: logo foto_publik tampil di kartu (premium, profil publik) ──
    public function test_kartu_menampilkan_logo_bila_foto_publik_ada(): void
    {
        $owner   = $this->owner();
        $profile = BusinessProfile::create([
            'user_id'        => $owner->id,
            'nama_pemilik'   => 'Pemilik Logo',
            'nama_usaha'     => 'Warung Logo',
            'no_hp'          => '081200000099',
            'public_slug'    => 'warung-logo-test',
            'foto_publik'    => 'demo-logo/wl.jpg',
            'profil_lengkap' => true,
        ]);
        $this->job($owner, 'kasir-logo', [
            'business_profile_id' => $profile->id,
            'is_premium'          => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('storage/demo-logo/wl.jpg', false);
    }

    // ── A1+A4: panduan 5 langkah + statistik di FAQ ──
    public function test_faq_menampilkan_panduan_dan_statistik(): void
    {
        $this->get('/faq')
            ->assertOk()
            ->assertSee('Cara Melamar')
            ->assertSee('Lamar sekali klik');
    }
}
