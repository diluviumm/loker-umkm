<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use App\Services\WhatsAppGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regresi untuk perbaikan §2.3-B + §3 (Plan revisi #3), audit 7 Des 2026.
 */
class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $user = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '6281200000001']);
        BusinessProfile::create([
            'user_id'     => $user->id,
            'nama_pemilik'=> 'Pemilik Uji',
            'nama_usaha'  => 'Usaha Uji',
            'no_hp'       => '6281200000001',
            'profil_lengkap' => true,
        ]);
        return $user;
    }

    private function makeJob(User $owner, array $attrs = []): JobListing
    {
        $cat = Category::firstOrCreate(['nama' => 'Kuliner'], ['slug' => 'kuliner']);
        return JobListing::create(array_merge([
            'user_id' => $owner->id, 'category_id' => $cat->id,
            'nama_usaha' => 'Usaha Uji', 'posisi' => 'Kasir', 'slug' => 'kasir-'.uniqid(),
            'deskripsi' => str_repeat('deskripsi lengkap ', 5),
            'lokasi' => 'Samarinda', 'tipe_pekerjaan' => 'Full Time',
            'nomor_wa' => '6281200000001', 'status' => 'pending',
        ], $attrs));
    }

    public function test_renew_resets_premium_proof_so_it_cannot_be_reused(): void
    {
        $owner = $this->owner();
        $job = $this->makeJob($owner, [
            'status' => 'kadaluarsa', 'is_premium' => true,
            'premium_requested' => true, 'bukti_pembayaran' => 'private/pembayaran/x.jpg',
        ]);

        $this->actingAs($owner)->post(route('business.jobs.renew', $job));

        $job->refresh();
        $this->assertFalse((bool) $job->is_premium);
        $this->assertFalse((bool) $job->premium_requested);
        $this->assertEmpty($job->bukti_pembayaran);
    }

    public function test_saved_jobs_hide_expired_jobs(): void
    {
        $owner = $this->owner();
        $seeker = User::factory()->create(['role' => 'pelamar']);
        $active = $this->makeJob($owner, ['status' => 'aktif', 'expires_at' => now()->addDays(5)]);
        $expired = $this->makeJob($owner, ['status' => 'aktif', 'expires_at' => now()->subDay()]);
        $seeker->savedJobs()->attach([$active->id, $expired->id]);

        $resp = $this->actingAs($seeker)->get(route('pelamar.dashboard'));
        $resp->assertSee($active->posisi);
        $resp->assertDontSee('href="'.route('jobs.show', $expired->slug).'"');
    }

    public function test_job_nomor_wa_dinormalkan_62(): void
    {
        $owner = $this->owner();
        $owner->update(['phone' => '6281200000009']);
        $this->postAsOwner($owner);

        $job = JobListing::latest('id')->first();
        $this->assertSame('6281200000009', $job->nomor_wa, 'nomor WA loker: '.$job->nomor_wa);
    }

    public function test_only_pelamar_sees_job_whatsapp_number(): void
    {
        $owner = $this->owner();
        $job = $this->makeJob($owner, ['status' => 'aktif', 'expires_at' => now()->addDays(5), 'nomor_wa' => '628999888777']);

        $this->get(route('jobs.show', $job->slug))->assertDontSee('628999888777');

        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $this->actingAs($pelamar)->get(route('jobs.show', $job->slug))->assertSee('628999888777');
    }

    public function test_owner_only_sees_wa_to_pelamar_not_to_other_owner(): void
    {
        $owner = $this->owner();
        $job = $this->makeJob($owner, ['status' => 'aktif', 'expires_at' => now()->addDays(5), 'nomor_wa' => '628999888777']);

        $this->actingAs($owner)->get(route('jobs.show', $job->slug))->assertDontSee('628999888777');
    }

    public function test_job_whatsapp_number_comes_from_verified_user_phone(): void
    {
        $owner = $this->owner();
        $owner->update(['phone' => '6281200000009']);
        $owner->businessProfile()->update(['no_hp' => '628777000111']);

        $this->postAsOwner($owner);

        $this->assertDatabaseHas('job_listings', ['nomor_wa' => '6281200000009']);
    }

    private function postAsOwner(User $owner): void
    {
        Storage::fake('local');
        $this->actingAs($owner)->post(route('business.jobs.store'), [
            'category_id' => Category::firstOrCreate(['nama' => 'Kuliner'], ['slug' => 'kuliner'])->id,
            'posisi' => 'Barista', 'deskripsi' => str_repeat('detail pekerjaan ', 5),
            'lokasi' => 'Samarinda', 'tipe_pekerjaan' => 'Full Time',
        ])->assertRedirect(route('business.dashboard'));
    }

    public function test_admin_card_premium_links_to_premium_page(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $resp = $this->actingAs($admin)->get(route('admin.dashboard'));
        $resp->assertSee(route('admin.premium'));
    }

    public function test_admin_can_manually_verify_owner_phone(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $owner = $this->owner();

        $this->actingAs($admin)->post(route('admin.users.verify-phone', $owner))
            ->assertRedirect();

        $this->assertNotNull($owner->fresh()->phone_verified_at);
    }

    public function test_foto_usaha_upload_and_admin_sees_it(): void
    {
        Storage::fake('local');
        $owner = $this->owner();

        $this->actingAs($owner)->post(route('business.profile.update'), [
            'nama_pemilik' => 'Pemilik Uji', 'nama_usaha' => 'Usaha Uji', 'no_hp' => '6281200000001',
            'foto_usaha' => UploadedFile::fake()->image('usaha.jpg', 800, 600),
        ])->assertSessionHasNoErrors();

        $profile = $owner->businessProfile()->first();
        $this->assertNotEmpty($profile->foto_usaha);
        Storage::disk('local')->assertExists($profile->foto_usaha);

        $this->actingAs($owner->fresh())->get(route('documents.show', ['path' => $profile->foto_usaha]))->assertOk();

        $other = User::factory()->create(['role' => 'pemilik_usaha']);
        $this->actingAs($other)->get(route('documents.show', ['path' => $profile->foto_usaha]))->assertForbidden();
    }

    public function test_job_click_tracking_requires_active_and_unexpired(): void
    {
        $owner = $this->owner();
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $job = $this->makeJob($owner, ['status' => 'aktif', 'expires_at' => now()->subDay()]);

        $this->actingAs($pelamar)->postJson(route('jobs.track-click', $job))->assertStatus(422);
        $this->assertSame(0, $job->fresh()->clicks_count);
    }

    public function test_whatsapp_gateway_rejects_fonnte_status_false(): void
    {
        $g = new WhatsAppGateway();
        config(['services.fonnte.token' => 'test-token', 'services.fonnte.url' => 'https://fonnte.test/send/msg']);

        \Illuminate\Support\Facades\Http::fake([
            'https://fonnte.test/*' => \Illuminate\Support\Facades\Http::response(['status' => false, 'reason' => 'nomor invalid'], 200),
        ]);

        $this->assertFalse($g->send('6281200000001', 'test'));
    }

    public function test_whatsapp_gateway_accepts_fonnte_status_true(): void
    {
        $g = new WhatsAppGateway();
        config(['services.fonnte.token' => 'test-token', 'services.fonnte.url' => 'https://fonnte.test/send/msg']);

        \Illuminate\Support\Facades\Http::fake([
            'https://fonnte.test/*' => \Illuminate\Support\Facades\Http::response(['status' => true], 200),
        ]);

        $this->assertTrue($g->send('6281200000001', 'test'));
    }

    public function test_pemilik_ajukan_premium_via_form_bukti(): void
    {
        Storage::fake('local');
        $owner = $this->owner();
        $job = $this->makeJob($owner, ['status' => 'aktif']);

        $this->actingAs($owner)->post(route('business.jobs.premium.request', $job), [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.jpg', 800, 600),
        ])->assertSessionHasNoErrors();

        $job->refresh();
        $this->assertTrue((bool) $job->premium_requested);
        $this->assertFalse((bool) $job->is_premium);
        $this->assertNotEmpty($job->bukti_pembayaran);
    }

    public function test_pemilik_bisa_ajukan_premium_untuk_loker_non_aktif(): void
    {
        Storage::fake('local');
        $owner = $this->owner();
        $job = $this->makeJob($owner, ['status' => 'pending']);

        $resp = $this->actingAs($owner)->post(route('business.jobs.premium.request', $job), [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.jpg', 800, 600),
        ]);
        $resp->assertSessionHasNoErrors();
        $resp->assertRedirect();

        $job->refresh();
        $this->assertFalse((bool) $job->premium_requested);
    }

    public function test_admin_premium_page_and_request_flow(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $owner = $this->owner();
        $job = $this->makeJob($owner, ['status' => 'aktif', 'premium_requested' => false]);

        $this->actingAs($admin)->get(route('admin.premium'))->assertOk()->assertSee('Kelola Pengajuan Premium');

        $this->actingAs($owner)->post(route('admin.jobs.premium.request', $job->id))
            ->assertForbidden();

        $this->actingAs($admin)->post(route('admin.jobs.premium.request', $job->id))
            ->assertRedirect();

        $this->assertTrue((bool) $job->fresh()->premium_requested);
    }

    public function test_admin_can_verify_phone_and_non_owner_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $owner = $this->owner();

        $this->actingAs($admin)->post(route('admin.users.verify-phone', $owner))->assertRedirect();
        $this->assertNotNull($owner->fresh()->phone_verified_at);

        $other = User::factory()->create(['role' => 'pemilik_usaha']);
        $other->update(['phone_verified_at' => null]);
        $this->actingAs($other)->post(route('admin.users.verify-phone', $owner))->assertForbidden();
    }

    public function test_pemilik_bisa_edit_lokernya(): void
    {
        $owner = $this->owner();
        $job = $this->makeJob($owner, ['status' => 'pending']);

        $this->actingAs($owner)->get(route('business.jobs.edit', $job))->assertOk();

        $this->actingAs($owner)->put(route('business.jobs.update', $job), [
            'category_id' => $job->category_id,
            'posisi' => 'Kasir Senior',
            'deskripsi' => str_repeat('deskripsi baru ', 5),
            'lokasi' => 'Samarinda',
            'tipe_pekerjaan' => 'Full Time',
        ])->assertRedirect(route('business.dashboard'));

        $this->assertSame('Kasir Senior', $job->fresh()->posisi);
    }

    public function test_edit_loker_aktif_kembali_pending(): void
    {
        $owner = $this->owner();
        $job = $this->makeJob($owner, ['status' => 'aktif', 'expires_at' => now()->addDays(10), 'approved_at' => now()]);

        $this->actingAs($owner)->put(route('business.jobs.update', $job), [
            'category_id' => $job->category_id,
            'posisi' => 'Kasir Senior',
            'deskripsi' => str_repeat('deskripsi baru ', 5),
            'lokasi' => 'Samarinda',
            'tipe_pekerjaan' => 'Full Time',
        ])->assertRedirect();

        $job->refresh();
        $this->assertSame('pending', $job->status);
        $this->assertNull($job->approved_at);
    }

    public function test_pemilik_lain_tidak_bisa_edit(): void
    {
        $owner = $this->owner();
        $job = $this->makeJob($owner, ['status' => 'pending']);
        $other = User::factory()->create(['role' => 'pemilik_usaha']);

        $this->actingAs($other)->get(route('business.jobs.edit', $job))->assertForbidden();
    }

    public function test_filter_tipe_dan_sort(): void
    {
        $owner = $this->owner();
        $this->makeJob($owner, ['status' => 'aktif', 'expires_at' => now()->addDays(5), 'tipe_pekerjaan' => 'Magang', 'posisi' => 'Intern Magang']);
        $this->makeJob($owner, ['status' => 'aktif', 'expires_at' => now()->addDays(5), 'tipe_pekerjaan' => 'Full Time', 'posisi' => 'Staf Penuh']);

        $this->get(route('home', ['tipe' => 'Magang']))->assertOk()->assertSee('Intern Magang')->assertDontSee('Staf Penuh');
        $this->get(route('home', ['sort' => 'populer']))->assertOk();
        $this->get(route('home', ['sort' => 'lama']))->assertOk();
    }

    public function test_faq_tampil(): void
    {
        $this->get(route('faq'))->assertOk()->assertSee('Pusat Bantuan');
    }

    public function test_admin_users_page_shows_verify_button(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->owner();

        $this->actingAs($admin)->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Verifikasi');
    }

    public function test_views_count_hanya_sekali_per_sesi(): void
    {
        $owner = $this->owner();
        $job = $this->makeJob($owner, ['status' => 'aktif', 'expires_at' => now()->addDays(5)]);

        $this->get(route('jobs.show', $job->slug))->assertOk();
        $this->get(route('jobs.show', $job->slug))->assertOk();

        $this->assertSame(1, (int) $job->fresh()->views_count);
    }

    public function test_timezone_wita(): void
    {
        $this->assertSame('Asia/Makassar', config('app.timezone'));
        $this->assertSame('+08:00', now()->format('P'));
    }

    public function test_email_usaha_accepted_in_form_payload(): void
    {
        // Form usaha tidak mengirim email_usaha (sengaja dihapus: tidak ada kolom di tabel).
        // Pastikan request lama tidak merusak alur saat field tidak ada.
        $owner = $this->owner();
        $this->actingAs($owner)->post(route('business.profile.update'), [
            'nama_pemilik' => 'P', 'nama_usaha' => 'U', 'no_hp' => '6281200000001',
            'email_usaha' => 'faktur@usaha.com',
        ])->assertRedirect();

        $this->assertNull($owner->businessProfile()->first()->email_usaha ?? null);
    }
}
