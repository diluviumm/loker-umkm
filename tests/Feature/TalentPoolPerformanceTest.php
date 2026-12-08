<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\BusinessProfile;
use App\Models\JobListing;
use App\Models\SeekerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F26: talent pool — privasi opt-in; kandidat yang sudah melamar tetap terlihat.
 * F29/F30: agregat statistik harian + ekspor laporan performa.
 */
class TalentPoolPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $u = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62820' . random_int(10000000, 99999999)]);
        BusinessProfile::create(['user_id' => $u->id, 'nama_pemilik' => 'P', 'nama_usaha' => 'Toko Talent', 'no_hp' => $u->phone, 'profil_lengkap' => true]);

        return $u;
    }

    private function job(User $owner, array $extra = []): JobListing
    {
        $cat = \App\Models\Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);

        return JobListing::create(array_merge([
            'user_id' => $owner->id, 'business_profile_id' => $owner->businessProfile->id,
            'category_id' => $cat->id, 'nama_usaha' => 'Toko Talent', 'posisi' => 'Kasir',
            'slug' => 'tal-' . uniqid(), 'deskripsi' => str_repeat('d ', 30), 'lokasi' => 'Samarinda',
            'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => $owner->phone,
            'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(5),
        ], $extra));
    }

    public function test_hanya_kandidat_opt_in_atau_pelamar_yang_terlihat(): void
    {
        $owner = $this->owner();
        $this->job($owner);

        $optIn = User::factory()->pelamar()->create(['name' => 'Kandidat Terang']);
        SeekerProfile::create(['user_id' => $optIn->id, 'headline' => 'Barista', 'city' => 'Samarinda', 'skills' => 'kopi', 'job_search_visible' => true]);

        $privat = User::factory()->pelamar()->create(['name' => 'Kandidat Privat', 'email' => 'privat-rahasia@example.com']);
        SeekerProfile::create(['user_id' => $privat->id, 'headline' => 'Admin', 'city' => 'Bontang', 'skills' => 'excel', 'job_search_visible' => false]);

        $resp = $this->actingAs($owner)->get(route('business.talent.index'))->assertOk();

        $resp->assertSee('Kandidat Terang');
        $resp->assertDontSee('Kandidat Privat');
        $resp->assertDontSee('privat-rahasia@example.com', false);
        $resp->assertDontSee($optIn->email, false);
    }

    public function test_kandidat_yang_melamar_tetap_terlihat_walaupun_privat(): void
    {
        $owner = $this->owner();
        $job = $this->job($owner);

        $pelamar = User::factory()->pelamar()->create(['name' => 'Pelamar Aktif']);
        SeekerProfile::create(['user_id' => $pelamar->id, 'headline' => 'Kasir senior', 'city' => 'Samarinda', 'skills' => 'kasir', 'job_search_visible' => false]);
        Application::create(['job_listing_id' => $job->id, 'user_id' => $pelamar->id, 'status' => 'menunggu']);

        $this->actingAs($owner)->get(route('business.talent.index'))->assertOk()->assertSee('Pelamar Aktif');
    }

    public function test_filter_kota_dan_availability(): void
    {
        $owner = $this->owner();

        $a = User::factory()->pelamar()->create(['name' => 'Warga Bontang']);
        SeekerProfile::create(['user_id' => $a->id, 'city' => 'Bontang', 'availability' => 'segera', 'job_search_visible' => true]);

        $b = User::factory()->pelamar()->create(['name' => 'Warga Samarinda']);
        SeekerProfile::create(['user_id' => $b->id, 'city' => 'Samarinda', 'availability' => '1_bulan', 'job_search_visible' => true]);

        $this->actingAs($owner)->get(route('business.talent.index', ['city' => 'Bontang']))
            ->assertOk()->assertSee('Warga Bontang')->assertDontSee('Warga Samarinda');

        $this->actingAs($owner)->get(route('business.talent.index', ['availability' => 'segera']))
            ->assertOk()->assertSee('Warga Bontang')->assertDontSee('Warga Samarinda');
    }

    public function test_stat_harian_naik_saats_dilihat_diklik_dan_melamar(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $owner = $this->owner();
        $job = $this->job($owner, ['slug' => 'stat-1']);

        // Dilihat (guest, sesi baru → hitung).
        $this->get(route('jobs.show', $job->slug))->assertOk();
        $this->assertDatabaseHas('job_stat_daily', ['job_listing_id' => $job->id, 'views' => 1, 'clicks' => 0, 'applications' => 0]);

        // Klik WA (harus login pelamar).
        $seeker = User::factory()->pelamar()->create();
        $this->actingAs($seeker)->postJson(route('jobs.track-click', $job))->assertOk();
        $this->assertDatabaseHas('job_stat_daily', ['job_listing_id' => $job->id, 'clicks' => 1]);

        // Lamaran.
        $this->actingAs($seeker)->post(route('pelamar.applications.store', $job), ['pesan' => 'Gas'])->assertRedirect();
        $this->assertDatabaseHas('job_stat_daily', ['job_listing_id' => $job->id, 'applications' => 1]);

        // Views anti-inflasi: kunjungan kedua di sesi sama tidak menambah.
        $this->withSession(['viewed_job_' . $job->id => true])
            ->get(route('jobs.show', $job->slug))->assertOk();
        $row = \App\Models\JobStatDaily::where('job_listing_id', $job->id)->first();
        $this->assertSame(1, (int) $row->views);
    }

    public function test_laporan_performa_csv_dan_pdf(): void
    {
        $owner = $this->owner();
        $job = $this->job($owner);

        $this->get(route('jobs.show', $job->slug))->assertOk();

        $this->actingAs($owner)->get(route('business.jobs.performance', $job))
            ->assertOk()
            ->assertSee('Laporan Performa');

        $csv = $this->actingAs($owner)->get(route('business.jobs.performance.csv', $job));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('Dilihat', $csv->streamedContent());

        $pdf = $this->actingAs($owner)->get(route('business.jobs.performance.pdf', $job));
        $pdf->assertOk();
        $this->assertStringContainsString('pdf', (string) $pdf->headers->get('Content-Type'));

        // Owner lain ditolak.
        $lain = $this->owner();
        $this->actingAs($lain)->get(route('business.jobs.performance', $job))->assertForbidden();
    }
}
