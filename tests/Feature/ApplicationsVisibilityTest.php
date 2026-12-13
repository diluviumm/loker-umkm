<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationsVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function jobFor(User $owner, array $overrides = []): JobListing
    {
        $category = Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);

        return JobListing::create(array_merge([
            'user_id'          => $owner->id,
            'category_id'      => $category->id,
            'nama_usaha'       => 'Warung ' . $owner->id,
            'posisi'           => 'Kasir',
            'slug'             => 'kasir-' . $owner->id . '-' . uniqid(),
            'deskripsi'        => 'Melayani pelanggan dan mengelola transaksi harian.',
            'lokasi'           => 'Samarinda',
            'tipe_pekerjaan'   => 'Full Time',
            'nomor_wa'         => '081234567890',
            'status'           => 'aktif',
            'is_premium'       => false,
            'premium_requested'=> false,
            'bukti_pembayaran' => null,
        ], $overrides));
    }

    private function apply(JobListing $job, User $pelamar, string $status = 'menunggu'): Application
    {
        return Application::create([
            'job_listing_id' => $job->id,
            'user_id'        => $pelamar->id,
            'status'         => $status,
        ]);
    }

    public function test_riwayat_pelamar_punya_ringkasan_dan_filter_status(): void
    {
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $this->apply($this->jobFor($owner, ['posisi' => 'Kasir A']), $pelamar, 'menunggu');
        $this->apply($this->jobFor($owner, ['posisi' => 'Kasir B']), $pelamar, 'diterima');

        $this->actingAs($pelamar)->get(route('pelamar.applications.index'))
            ->assertOk()->assertSee('Kasir A')->assertSee('Kasir B');

        $this->actingAs($pelamar)->get(route('pelamar.applications.index', ['status' => 'diterima']))
            ->assertOk()->assertSee('Kasir B')->assertDontSee('Kasir A');
    }

    public function test_halaman_detail_loker_menampilkan_jumlah_pelamar(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $job = $this->jobFor($owner);
        $this->apply($job, User::factory()->create(['role' => 'pelamar']));
        $this->apply($job, User::factory()->create(['role' => 'pelamar']));

        $this->get(route('jobs.show', $job->slug))->assertOk()->assertSee('2 pelamar');
    }

    public function test_inbox_pemilik_bisa_difilter_per_loker_tanpa_bocor(): void
    {
        $ownerA = User::factory()->create(['role' => 'pemilik_usaha']);
        $ownerB = User::factory()->create(['role' => 'pemilik_usaha']);
        $jobA = $this->jobFor($ownerA, ['posisi' => 'Posisi A']);
        $jobB = $this->jobFor($ownerB, ['posisi' => 'Posisi B']);
        $this->apply($jobA, User::factory()->create(['role' => 'pelamar', 'name' => 'Pelamar A']));
        $this->apply($jobB, User::factory()->create(['role' => 'pelamar', 'name' => 'Pelamar B']));

        $this->actingAs($ownerA)->get(route('business.applications.index', ['job' => $jobA->id]))
            ->assertOk()->assertSee('Pelamar A')->assertDontSee('Pelamar B');

        // Filter loker milik usaha lain tidak membocorkan data (query tetap ter-scope).
        $this->actingAs($ownerA)->get(route('business.applications.index', ['job' => $jobB->id]))
            ->assertOk()->assertDontSee('Pelamar B');
    }

    public function test_admin_melihat_semua_lamaran_dan_pelamar_ditolak(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $this->apply($this->jobFor($owner), User::factory()->create(['role' => 'pelamar', 'name' => 'Pelamar Satu']));

        $this->actingAs($admin)->get(route('admin.applications'))->assertOk()->assertSee('Pelamar Satu');

        $this->actingAs(User::factory()->create(['role' => 'pelamar']))
            ->get(route('admin.applications'))->assertForbidden();
    }

    public function test_admin_bisa_mengubah_konten_loker(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $job = $this->jobFor(User::factory()->create(['role' => 'pemilik_usaha']));

        $this->actingAs($admin)->post(route('admin.jobs.update', $job), [
            'posisi'         => 'Kasir Senior',
            'nama_usaha'     => 'Warung Baru',
            'lokasi'         => 'Balikpapan',
            'tipe_pekerjaan' => 'Paruh Waktu',
            'nomor_wa'       => '081200000001',
        ])->assertRedirect();

        $job->refresh();
        $this->assertSame('Kasir Senior', $job->posisi);
        $this->assertSame('Balikpapan', $job->lokasi);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'job.updated', 'subject_id' => $job->id]);

        $this->actingAs(User::factory()->create(['role' => 'pelamar']))
            ->post(route('admin.jobs.update', $job), [
                'posisi' => 'Hack', 'nama_usaha' => 'X', 'lokasi' => 'X', 'tipe_pekerjaan' => 'X',
            ])->assertForbidden();
    }

    public function test_admin_bisa_menghapus_lamaran_dan_pelamar_ditolak(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $app = $this->apply($this->jobFor($owner), User::factory()->create(['role' => 'pelamar']));

        $this->actingAs(User::factory()->create(['role' => 'pelamar']))
            ->delete(route('admin.applications.destroy', $app))->assertForbidden();

        $this->actingAs($admin)->delete(route('admin.applications.destroy', $app))->assertRedirect();

        $this->assertDatabaseMissing('applications', ['id' => $app->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'application.deleted', 'subject_id' => $app->id]);
    }

    public function test_slot_berkurang_saat_pelamar_diterima_dan_tidak_bisa_melebihi_kuota(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $job = $this->jobFor($owner, ['slots' => 1]);
        $a1 = $this->apply($job, User::factory()->create(['role' => 'pelamar']));
        $a2 = $this->apply($job, User::factory()->create(['role' => 'pelamar']));

        $this->actingAs($owner)
            ->post(route('business.applications.status', $a1), ['status' => 'diterima'])
            ->assertRedirect();
        $this->assertSame(0, $job->fresh()->slotsTersisa());

        $this->actingAs($owner)
            ->post(route('business.applications.status', $a2), ['status' => 'diterima'])
            ->assertSessionHas('error');
        $this->assertSame('menunggu', $a2->fresh()->status);
    }

    public function test_pemilik_bisa_mengatur_jumlah_slot_di_edit_loker(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $job = $this->jobFor($owner, ['slots' => 1]);

        $this->actingAs($owner)->put(route('business.jobs.update', $job), [
            'category_id'    => $job->category_id,
            'posisi'         => $job->posisi,
            'deskripsi'      => $job->deskripsi,
            'lokasi'         => $job->lokasi,
            'tipe_pekerjaan' => $job->tipe_pekerjaan,
            'slots'          => 3,
        ])->assertRedirect();

        $this->assertSame(3, $job->fresh()->slots);
    }

    public function test_pemilik_melihat_profil_pelamar_yang_melamar_ke_lokernya(): void
    {
        $ownerA = User::factory()->create(['role' => 'pemilik_usaha']);
        $ownerB = User::factory()->create(['role' => 'pemilik_usaha']);
        $pelamar = User::factory()->create(['role' => 'pelamar', 'name' => 'Pelamar Profil']);
        $this->apply($this->jobFor($ownerA), $pelamar);

        $this->actingAs($ownerA)->get(route('business.talent.show', $pelamar))
            ->assertOk()->assertSee('Pelamar Profil');

        // Pemilik lain tidak berhak melihat profil pelamar tersebut.
        $this->actingAs($ownerB)->get(route('business.talent.show', $pelamar))
            ->assertForbidden();
    }

    public function test_dashboard_pelamar_menampilkan_overview(): void
    {
        $pelamar = User::factory()->create(['role' => 'pelamar']);
        $this->apply($this->jobFor(User::factory()->create(['role' => 'pemilik_usaha'])), $pelamar, 'diterima');

        $this->actingAs($pelamar)->get(route('pelamar.dashboard'))
            ->assertOk()->assertSee('Total Lamaran')->assertSee('Lamaran Terakhir');
    }

    public function test_admin_mencari_loker_di_halaman_moderasi(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $this->jobFor($owner, ['posisi' => 'Kasir Unik']);
        $this->jobFor($owner, ['posisi' => 'Satpam Unik']);

        $this->actingAs($admin)->get(route('admin.dashboard', ['status' => 'semua', 'q' => 'Kasir Unik']))
            ->assertOk()->assertSee('Kasir Unik')->assertDontSee('Satpam Unik');
    }

    public function test_lamaran_ditolak_otomatis_saat_slot_penuh(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $job = $this->jobFor($owner, ['slots' => 1]);
        $this->apply($job, User::factory()->create(['role' => 'pelamar']), 'diterima');

        $pendaftar = User::factory()->create(['role' => 'pelamar']);
        $this->actingAs($pendaftar)
            ->post(route('pelamar.applications.store', $job))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('applications', ['job_listing_id' => $job->id, 'user_id' => $pendaftar->id]);
    }
}
