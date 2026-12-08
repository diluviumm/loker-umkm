<?php
namespace Tests\Feature;

use App\Models\Application;
use App\Models\BusinessProfile;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationsTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $u = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62812'.random_int(10000000, 99999999)]);
        BusinessProfile::create(['user_id'=>$u->id,'nama_pemilik'=>'P','nama_usaha'=>'U','no_hp'=>'6281200000001','profil_lengkap'=>true]);
        return $u;
    }

    private function job(User $owner, array $a = []): JobListing
    {
        $cat = Category::firstOrCreate(['nama'=>'Kuliner'], ['slug'=>'kuliner']);
        return JobListing::create(array_merge([
            'user_id'=>$owner->id,'category_id'=>$cat->id,'nama_usaha'=>'U','posisi'=>'Kasir','slug'=>'k-'.uniqid(),
            'deskripsi'=>str_repeat('deskripsi lengkap ',5),'lokasi'=>'Samarinda','tipe_pekerjaan'=>'Full Time',
            'nomor_wa'=>'6281200000001','status'=>'aktif','expires_at'=>now()->addDays(5),
        ], $a));
    }

    public function test_pelamar_bisa_melamar_dan_tidak_bisa_dua_kali(): void
    {
        Storage::fake('local');
        $job = $this->job($this->owner());
        $seeker = User::factory()->create(['role'=>'pelamar']);

        $this->actingAs($seeker)->post(route('pelamar.applications.store', $job), [
            'pesan' => 'Saya tertarik',
            'cv' => UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('pelamar.applications.index'));

        $this->assertDatabaseCount('applications', 1);

        $this->actingAs($seeker)->post(route('pelamar.applications.store', $job))->assertSessionHas('error');
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_pemilik_tidak_bisa_melamar(): void
    {
        $owner = $this->owner();
        $job = $this->job($owner);
        $this->actingAs($owner)->post(route('pelamar.applications.store', $job))->assertForbidden();
    }

    public function test_loker_kadaluarsa_tidak_bisa_dilamar(): void
    {
        $job = $this->job($this->owner(), ['expires_at' => now()->subDay()]);
        $seeker = User::factory()->create(['role'=>'pelamar']);
        $this->actingAs($seeker)->post(route('pelamar.applications.store', $job))->assertSessionHas('error');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_employer_hanya_melihat_lamaran_lokernya_dan_bisa_ubah_status(): void
    {
        $owner = $this->owner();
        $job = $this->job($owner);
        $seeker = User::factory()->create(['role'=>'pelamar']);
        $app = Application::create(['job_listing_id'=>$job->id,'user_id'=>$seeker->id,'status'=>'menunggu']);

        // Pemilik lain tidak boleh melihat/mengubah.
        $other = $this->owner();
        $this->actingAs($other)->get(route('business.applications.index'))->assertOk()->assertDontSee($seeker->name);
        $this->actingAs($other)->post(route('business.applications.status', $app), ['status'=>'diterima'])->assertForbidden();

        $this->actingAs($owner)->get(route('business.applications.index'))->assertOk()->assertSee($seeker->name);
        $this->actingAs($owner)->post(route('business.applications.status', $app), ['status'=>'diterima','catatan_employer'=>'Mantap'])->assertRedirect();

        $app->refresh();
        $this->assertSame('diterima', $app->status);
        $this->assertNotNull($app->reviewed_at);
    }

    public function test_pelamar_bisa_batalkan_lamaran_menunggu(): void
    {
        $job = $this->job($this->owner());
        $seeker = User::factory()->create(['role'=>'pelamar']);
        $app = Application::create(['job_listing_id'=>$job->id,'user_id'=>$seeker->id,'status'=>'menunggu']);

        $this->actingAs($seeker)->delete(route('pelamar.applications.destroy', $app))->assertRedirect();
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_employer_bisa_lihat_cv_pelamar_lain_tidak(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('private/cv/cv-uji.pdf', '%PDF-1.4 uji');
        $owner = $this->owner();
        $job = $this->job($owner);
        $seeker = User::factory()->create(['role'=>'pelamar']);
        Application::create(['job_listing_id'=>$job->id,'user_id'=>$seeker->id,'cv_path'=>'private/cv/cv-uji.pdf']);

        $this->actingAs($owner)->get(route('documents.show', ['path'=>'private/cv/cv-uji.pdf']))->assertOk();

        $other = User::factory()->create(['role'=>'pemilik_usaha']);
        $this->actingAs($other)->get(route('documents.show', ['path'=>'private/cv/cv-uji.pdf']))->assertForbidden();
    }
}
