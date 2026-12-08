<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * F9: DocumentVault (enkripsi at-rest + dekripsi saat serve + fallback legacy)
 * dan ImageSanitizer (normalisasi JPEG, EXIF dibuang).
 * F37: KYC admin + promosi otomatis dokumen masuk.
 */
class DocumentVaultKycTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $u = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62821' . random_int(10000000, 99999999)]);
        BusinessProfile::create(['user_id' => $u->id, 'nama_pemilik' => 'P', 'nama_usaha' => 'Vault Kopi', 'no_hp' => $u->phone, 'profil_lengkap' => true]);

        return $u;
    }

    public function test_upload_dokumen_terenkripsi_dan_bisa_disajikan_ke_owner_admin(): void
    {
        Storage::fake('local');
        $owner = $this->owner();
        $admin = User::factory()->admin()->create();

        $this->actingAs($owner)->post(route('business.profile.update'), [
            'nama_pemilik' => 'P',
            'nama_usaha' => 'Vault Kopi',
            'no_hp' => '6282100000001',
            'foto_selfie_ktp' => UploadedFile::fake()->image('selfie.jpg', 900, 700),
        ])->assertRedirect();

        $profile = $owner->fresh()->businessProfile;
        $this->assertNotNull($profile->foto_selfie_ktp);

        // Di disk: bytes terenkripsi (magic prefix), BUKAN JPEG asli.
        $raw = Storage::disk('local')->get($profile->foto_selfie_ktp);
        $this->assertStringStartsWith(\App\Services\DocumentVault::MAGIC, $raw);

        // Instance fresh: instance $owner memegang relasi businessProfile
        // yang ter-cache sebelum update (perilaku normal per-request di produksi).
        $ownerFresh = $owner->fresh();

        // Owner & admin bisa membuka (dekripsi otomatis, content-type gambar).
        $respOwner = $this->actingAs($ownerFresh)->get(route('documents.show', ['path' => $profile->foto_selfie_ktp]))->assertOk();
        $this->assertStringContainsString('image/', (string) $respOwner->headers->get('Content-Type'));
        $this->assertSame(0xFF, ord(substr($respOwner->getContent(), 0, 1)), 'isi harus JPEG ternormalisasi');

        $this->actingAs($admin)->get(route('documents.show', ['path' => $profile->foto_selfie_ktp]))->assertOk();

        // Owner lain → 403.
        $lain = $this->owner();
        $this->actingAs($lain)->get(route('documents.show', ['path' => $profile->foto_selfie_ktp]))->assertForbidden();

        // Guest → login. (forgetGuards: user guard ter-cache antar request
        // dalam satu test method; produksi PHP-FPM proses baru per request.)
        $this->app['auth']->forgetGuards();
        Storage::disk('local')->delete($profile->foto_selfie_ktp);
        $this->get(route('documents.show', ['path' => $profile->foto_selfie_ktp]))->assertRedirect();
    }

    public function test_file_legacy_plaintext_tetap_terbaca(): void
    {
        Storage::fake('local');
        $owner = $this->owner();

        Storage::disk('local')->put('private/selfie-ktp/legacy.jpg', 'JPEG-PLAINTEXT-LAMA');
        $owner->businessProfile->update(['foto_selfie_ktp' => 'private/selfie-ktp/legacy.jpg']);

        $this->actingAs($owner)->get(route('documents.show', ['path' => 'private/selfie-ktp/legacy.jpg']))
            ->assertOk()
            ->assertSee('JPEG-PLAINTEXT-LAMA', false);
    }

    public function test_kyc_otomatis_naik_saats_dokumen_ada_dan_admin_bisa_verifikasi(): void
    {
        Storage::fake('local');
        $owner = $this->owner();

        // Promosi otomatis: dokumen identitas diunggah → 'dokumen_diterima'.
        $this->actingAs($owner)->post(route('business.profile.update'), [
            'nama_pemilik' => 'P',
            'nama_usaha' => 'Vault Kopi',
            'no_hp' => '6282100000001',
            'foto_selfie_ktp' => UploadedFile::fake()->image('ktp.jpg', 800, 600),
            'izin_usaha' => UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $profile = $owner->fresh()->businessProfile;
        $this->assertSame('dokumen_diterima', $profile->kyc_status);
        $this->assertNotNull($profile->izin_usaha_path);

        // Admin verifikasi manual → 'terverifikasi' + audit log + catatan.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.users.kyc', $owner), [
            'kyc_status' => 'terverifikasi',
            'kyc_notes' => 'Dokumen lengkap dan valid.',
        ])->assertRedirect()->assertSessionHas('success');

        $profile->refresh();
        $this->assertSame('terverifikasi', $profile->kyc_status);
        $this->assertSame('Dokumen lengkap dan valid.', $profile->kyc_notes);
        $this->assertTrue($profile->isKycVerified());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'business.kyc_updated']);
    }

    public function test_ekspor_json_tidak_bocor_ke_dokumen_privat(): void
    {
        $owner = $this->owner();
        $owner->businessProfile->update(['foto_selfie_ktp' => 'private/selfie-ktp/x.jpg']);

        $content = $this->actingAs($owner)->get(route('account.export'))->assertOk()->getContent();

        $this->assertStringNotContainsString('private/selfie-ktp', $content);
        $this->assertStringNotContainsString('foto_selfie', $content);
    }
}
