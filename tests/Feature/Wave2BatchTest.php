<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\BusinessProfile;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\PushSubscription;
use App\Models\SavedSearch;
use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Batch gelombang 2 (9 Des 2026): A5 Web Push + A6 portofolio file + B6 laporan staf.
 */
class Wave2BatchTest extends TestCase
{
    use RefreshDatabase;

    private function pelamar(array $overrides = []): User
    {
        return User::factory()->create(array_merge(['role' => 'pelamar'], $overrides));
    }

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

    private function profile(User $owner): BusinessProfile
    {
        return BusinessProfile::create([
            'user_id'        => $owner->id,
            'nama_pemilik'   => 'Pemilik Test',
            'nama_usaha'     => 'Warung Test',
            'no_hp'          => '081200000077',
            'public_slug'    => 'warung-test-' . uniqid(),
            'profil_lengkap' => true,
        ]);
    }

    // ══ A5: Web Push — subscription CRUD + ketahanan service ══

    public function test_subscribe_dan_unsubscribe_push(): void
    {
        $user = $this->pelamar();

        $this->actingAs($user)
            ->postJson(route('pelamar.push.subscribe'), [
                'endpoint' => 'https://push.example.test/e1',
                'keys'     => ['p256dh' => 'pubkey-abc', 'auth' => 'auth-xyz'],
            ])
            ->assertOk();

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id'  => $user->id,
            'endpoint' => 'https://push.example.test/e1',
            'p256dh'   => 'pubkey-abc',
        ]);

        // Upsert: endpoint sama → satu baris, keys diperbarui.
        $this->actingAs($user)
            ->postJson(route('pelamar.push.subscribe'), [
                'endpoint' => 'https://push.example.test/e1',
                'keys'     => ['p256dh' => 'pubkey-baru', 'auth' => 'auth-xyz'],
            ])
            ->assertOk();
        $this->assertSame(1, PushSubscription::where('user_id', $user->id)->count());
        $this->assertSame('pubkey-baru', PushSubscription::first()->p256dh);

        // Unsubscribe.
        $this->actingAs($user)
            ->deleteJson(route('pelamar.push.unsubscribe'), ['endpoint' => 'https://push.example.test/e1'])
            ->assertOk();
        $this->assertSame(0, PushSubscription::where('user_id', $user->id)->count());
    }

    public function test_subscribe_wajib_login_dan_validasi(): void
    {
        $this->postJson(route('pelamar.push.subscribe'), ['endpoint' => 'https://x.test/e', 'keys' => ['p256dh' => 'a', 'auth' => 'b']])
            ->assertUnauthorized();

        $user = $this->pelamar();
        $this->actingAs($user)
            ->postJson(route('pelamar.push.subscribe'), ['endpoint' => 'bukan-url'])
            ->assertStatus(422);
    }

    public function test_push_service_noop_tanpa_config_dan_tahan_kunci_rusak(): void
    {
        $user = $this->pelamar();
        $job  = $this->job($this->owner(), 'kasir-push');
        PushSubscription::create([
            'user_id'  => $user->id,
            'endpoint' => 'https://push.example.test/e2',
            'p256dh'   => 'k',
            'auth'     => 'a',
        ]);

        $service = app(WebPushService::class);

        // Config kosong → no-op 0, tanpa exception.
        config(['loker.push.vapid_public' => null, 'loker.push.vapid_private' => null]);
        $this->assertSame(0, $service->sendToUser($user, $job));

        // Kunci rusak → tetap no-op aman (exception ditelan + log).
        config(['loker.push.vapid_public' => 'bukan-kunci-valid', 'loker.push.vapid_private' => 'juga-bukan']);
        $this->assertSame(0, $service->sendToUser($user, $job));
    }

    public function test_send_alerts_tetap_berjalan_dengan_push_gagal(): void
    {
        Storage::fake('local');
        $user  = $this->pelamar();
        $owner = $this->owner();
        $job   = $this->job($owner, 'kasir-alert', ['approved_at' => now()]);

        SavedSearch::create([
            'user_id'    => $user->id,
            'label'      => 'Kasir Samarinda',
            'filters'    => [],
            'active'     => true,
            'notify_wa'  => false,
            'notify_email' => false,
        ]);
        PushSubscription::create([
            'user_id'  => $user->id,
            'endpoint' => 'https://push.example.test/e3',
            'p256dh'   => 'k',
            'auth'     => 'a',
        ]);

        config(['loker.push.vapid_public' => 'rusak', 'loker.push.vapid_private' => 'rusak']);

        Artisan::call('loker:send-alerts');

        // Alur utama aman: notifikasi in-app tetap dibuat meski push gagal.
        $this->assertGreaterThan(0, $user->notifications()->count());
    }

    // ══ A6: Portofolio file pelamar ══

    public function test_upload_portofolio_penyimpanan_vault(): void
    {
        Storage::fake('local');
        $user = $this->pelamar();

        $resp = $this->actingAs($user)->post(route('pelamar.profile.update'), [
            'headline'  => 'Kasir berpengalaman',
            'portfolio' => UploadedFile::fake()->create('porto.pdf', 64, 'application/pdf'),
        ]);

        $resp->assertRedirect();
        $resp->assertSessionHasNoErrors();
        $user->load('seekerProfile');
        $path = $user->seekerProfile?->portfolio_path;
        $this->assertNotNull($path, 'portfolio_path harus terisi');
        $this->assertTrue(Storage::disk('local')->exists($path), 'file harus ada di disk lokal (vault)');
    }

    public function test_portofolio_hanya_untuk_pemilik_admin_dan_employer_terkait(): void
    {
        Storage::fake('local');
        $owner  = $this->owner();
        $job    = $this->job($owner, 'kasir-porto');
        $seeker = $this->pelamar();
        $app    = Application::create([
            'job_listing_id' => $job->id,
            'user_id'        => $seeker->id,
            'pesan'          => 'Siap bekerja.',
        ]);

        // Simpan file portofolio via vault (file nyata agar dokumen bisa disajikan).
        $stored = app(\App\Services\DocumentVault::class)->store(
            UploadedFile::fake()->create('porto.pdf', 64, 'application/pdf'),
            'private/portfolio'
        );
        $sp = $seeker->seekerProfile ?? \App\Models\SeekerProfile::create(['user_id' => $seeker->id]);
        $sp->update(['portfolio_path' => $stored]);
        $app->refresh();

        $path = $sp->fresh()->portfolio_path;

        // Employer pemilik loker → boleh.
        $this->actingAs($owner)->get(route('documents.show', ['path' => $path]))->assertOk();

        // Pelamar lain (tak terkait) → 403.
        $stranger = $this->pelamar(['email' => 'asing@loker.test']);
        $this->actingAs($stranger)->get(route('documents.show', ['path' => $path]))->assertForbidden();

        // Inbox owner memuat tautan portofolio.
        $this->actingAs($owner)
            ->get(route('business.applications.index'))
            ->assertOk()
            ->assertSee('Portofolio');
    }

    // ══ B6: Laporan performa per staf ══

    public function test_laporan_staf_menampilkan_owner_dan_staff(): void
    {
        $owner  = $this->owner();
        $staff  = $this->pelamar(['email' => 'staff@loker.test', 'role' => 'pemilik_usaha']);
        $profile = $this->profile($owner);

        \App\Models\BusinessMember::create([
            'business_profile_id' => $profile->id,
            'user_id'             => $staff->id,
            'role'                => 'staff',
            'accepted_at'         => now(),
        ]);

        $jobOwner = $this->job($owner, 'kasir-owner', ['business_profile_id' => $profile->id]);
        $jobStaff = $this->job($staff, 'kasir-staff', ['business_profile_id' => $profile->id]);

        \App\Models\JobStatDaily::create(['job_listing_id' => $jobOwner->id, 'date' => now()->toDateString(), 'views' => 10, 'clicks' => 4, 'applications' => 2]);
        \App\Models\JobStatDaily::create(['job_listing_id' => $jobStaff->id, 'date' => now()->toDateString(), 'views' => 5, 'clicks' => 1, 'applications' => 1]);

        // 2 lamaran NYATA pada loker owner — controller menghitung baris
        // applications (sumber kebenaran), bukan kolom aplikasi job_stat_daily.
        foreach (['satu@loker.test', 'dua@loker.test'] as $em) {
            $pel = $this->pelamar(['email' => $em]);
            Application::create(['job_listing_id' => $jobOwner->id, 'user_id' => $pel->id]);
        }

        // Tamu → login.
        $this->get(route('business.staff-performance'))->assertRedirect();

        // Pelamar biasa → 403.
        $this->actingAs($this->pelamar(['email' => 'bukan-tim@loker.test']))
            ->get(route('business.staff-performance'))
            ->assertForbidden();

        // Owner → tabel berisi kedua anggota + angka.
        $resp = $this->actingAs($owner)->get(route('business.staff-performance'));
        $resp->assertOk()
            ->assertSee($owner->name)
            ->assertSee($staff->name)
            ->assertSee('Staff');

        $rows = $resp->viewData('rows');
        $this->assertCount(2, $rows);
        $byUser = collect($rows)->keyBy(fn ($r) => $r['user']->id);
        $this->assertSame(10, $byUser[$owner->id]['views']);
        $this->assertSame(5, $byUser[$staff->id]['views']);
        $this->assertSame(2, $byUser[$owner->id]['applications']);
    }

    public function test_dashboard_menampilkan_hint_foto_usaha(): void
    {
        $owner = $this->owner();
        $this->profile($owner); // profil lengkap, TANPA foto_publik

        $this->actingAs($owner)
            ->get(route('business.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada foto usaha');
    }
}
