<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * F27: bulk posting via CSV — validasi per baris, maks 50, tetap pending.
 */
class BulkPostTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $u = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62817' . random_int(10000000, 99999999)]);
        BusinessProfile::create(['user_id' => $u->id, 'nama_pemilik' => 'P', 'nama_usaha' => 'Toko Bulk', 'no_hp' => '6281700000001', 'profil_lengkap' => true]);
        return $u;
    }

    public function test_csv_valid_membuat_loker_pending(): void
    {
        $owner = $this->owner();
        \App\Models\Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner & F&B', 'icon' => 'fa-utensils']);

        $csv = "posisi,kategori,lokasi,tipe_pekerjaan,tipe_kerja,pendidikan,pengalaman,gaji_min,gaji_max,deskripsi,syarat\n"
            . "Kasir Toko,Kuliner & F&B,Samarinda,Full Time,Onsite,SMA,Tidak Perlu,2000000,3000000,Melayani kasir dan stok harian toko,min SMA\n"
            . "Barista,Kuliner & F&B,Balikpapan,Part Time,Hybrid,SMP,1-3 Tahun,2500000,,Membuat kopi manual brew dan espresso harian,pengalaman 1 tahun\n";

        $this->actingAs($owner)->post(route('business.jobs.bulk.store'), [
            'csv' => UploadedFile::fake()->createWithContent('loker.csv', $csv),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(2, JobListing::where('user_id', $owner->id)->count());

        $kasir = JobListing::where('posisi', 'Kasir Toko')->firstOrFail();
        $this->assertSame('pending', $kasir->status, 'bulk tetap masuk moderasi admin');
        $this->assertSame(2000000, (int) $kasir->salary_min);
        $this->assertSame('Hybrid', JobListing::where('posisi', 'Barista')->firstOrFail()->tipe_kerja);
        $this->assertSame($owner->businessProfile->id, $kasir->business_profile_id);
    }

    public function test_baris_invalid_dilaporkan_dan_tidak_dibuat(): void
    {
        $owner = $this->owner();
        \App\Models\Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner & F&B', 'icon' => 'fa-utensils']);

        $csv = "posisi,kategori,lokasi,tipe_pekerjaan,deskripsi\n"
            . "Kasir Toko,Kuliner & F&B,Jakarta,Full Time,Deskripsi valid minimal tiga puluh karakter\n"
            . ",Kuliner & F&B,Samarinda,Full Time,Deskripsi valid minimal tiga puluh karakter\n";

        $this->actingAs($owner)->post(route('business.jobs.bulk.store'), [
            'csv' => UploadedFile::fake()->createWithContent('bad.csv', $csv),
        ])->assertSessionHas('error');

        // Hanya baris valid yang dibuat; lokasi Jakarta (non-Kaltim) & posisi kosong ditolak.
        $this->assertSame(0, JobListing::where('user_id', $owner->id)->count());
    }

    public function test_format_teks_blok_juga_didukung(): void
    {
        $owner = $this->owner();
        \App\Models\Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner & F&B', 'icon' => 'fa-utensils']);

        $rows = "Posisi: Admin Toko\n"
            . "Kategori: Kuliner & F&B\n"
            . "Lokasi: Samarinda\n"
            . "Tipe Pekerjaan: Full Time\n"
            . "Deskripsi: Mengelola administrasi toko dan stok harian secara rapi\n";

        $this->actingAs($owner)->post(route('business.jobs.bulk.store'), ['rows' => $rows])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertSame(1, JobListing::where('user_id', $owner->id)->count());
        $this->assertSame('Admin Toko', JobListing::firstWhere('user_id', $owner->id)->posisi);
    }
}
