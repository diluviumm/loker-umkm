<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F28: API publik (feed loker tanpa WA) + Sanctum (me/usaha) + F33 health.
 */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function ownerWithJob(): array
    {
        $owner = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62818' . random_int(10000000, 99999999)]);
        $profile = BusinessProfile::create(['user_id' => $owner->id, 'nama_pemilik' => 'P', 'nama_usaha' => 'Api Kopi', 'no_hp' => $owner->phone, 'profil_lengkap' => true]);
        $cat = Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);
        $job = JobListing::create([
            'user_id' => $owner->id, 'business_profile_id' => $profile->id, 'category_id' => $cat->id,
            'nama_usaha' => 'Api Kopi', 'posisi' => 'Barista API', 'slug' => 'api-' . uniqid(),
            'deskripsi' => str_repeat('deskripsi ', 10), 'lokasi' => 'Samarinda',
            'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => $owner->phone,
            'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(5),
        ]);

        return [$owner, $job];
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/api/health')->assertOk()->assertJson(['status' => 'ok', 'database' => 'ok']);
    }

    public function test_feed_publik_tanpa_token_dan_tanpa_nomor_wa(): void
    {
        [$owner, $job] = $this->ownerWithJob();

        $resp = $this->getJson('/api/loker')->assertOk();

        $resp->assertJsonCount(1, 'data');
        $resp->assertJsonPath('data.0.posisi', 'Barista API');
        $resp->assertJsonMissingPath('data.0.nomor_wa');
        $this->assertStringNotContainsString($owner->phone, $resp->getContent(), 'nomor WA tidak boleh bocor di feed publik');

        // Detail publik juga tanpa WA.
        $detail = $this->getJson('/api/loker/' . $job->slug)->assertOk();
        $detail->assertJsonMissingPath('data.nomor_wa');

        // Loker pending tidak muncul.
        JobListing::where('id', $job->id)->update(['status' => 'pending']);
        $this->getJson('/api/loker')->assertJsonCount(0, 'data');
    }

    public function test_endpoint_terautentikasi_dengan_sanctum(): void
    {
        [$owner, $job] = $this->ownerWithJob();

        // Tanpa token → 401.
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/usaha/loker')->assertUnauthorized();

        $plain = $owner->createToken('tes', ['loker:read', 'lamaran:read'])->plainTextToken;
        $headers = ['Authorization' => 'Bearer ' . $plain];

        $this->getJson('/api/me', $headers)->assertOk()->assertJsonPath('data.email', $owner->email);

        $this->getJson('/api/usaha/loker', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.posisi', 'Barista API')
            ->assertJsonPath('data.0.lamaran', 0);

        // Owner lain tidak melihat loker ini.
        // CATATAN TEST-ENV: guard sanctum (RequestGuard) meng-cache user per
        // instance guard; dalam satu method test, app TIDAK dibuat ulang antar
        // request (produksi PHP-FPM: proses baru per request → aman). Maka
        // forgetGuards() wajib saat berganti identitas dalam satu test.
        $this->app['auth']->forgetGuards();

        $lain = User::factory()->create(['role' => 'pemilik_usaha']);
        $plainLain = $lain->createToken('x')->plainTextToken;
        $this->getJson('/api/usaha/loker', ['Authorization' => 'Bearer ' . $plainLain])
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
