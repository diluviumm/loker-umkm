<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * F41 (9 Des 2026 — keputusan Mael "F41 ya"): foto owner/wajah pemilik usaha.
 * Privat terenkripsi (vault) + consent publik eksplisit + admin KYC可查看.
 */
class OwnerPhotoF41Test extends TestCase
{
    use RefreshDatabase;

    private function ownerWithProfile(array $overrides = []): array
    {
        $owner = User::factory()->create(['role' => 'pemilik_usaha']);
        $profile = BusinessProfile::create(array_merge([
            'user_id'        => $owner->id,
            'nama_pemilik'   => 'Budi Owners',
            'nama_usaha'     => 'Warung Owner Photo',
            'no_hp'          => '081200000055',
            'public_slug'    => 'warung-owner-photo-test',
            'profil_lengkap' => true,
        ], $overrides));

        return [$owner, $profile];
    }

    public function test_upload_foto_owner_tersimpan_privat_dan_404_tanpa_consent(): void
    {
        Storage::fake('local');
        [$owner, $profile] = $this->ownerWithProfile();

        $resp = $this->actingAs($owner)->post(route('business.profile.update'), [
            'nama_pemilik' => 'Budi Owners',
            'nama_usaha'   => 'Warung Owner Photo',
            'no_hp'        => '081200000055',
            'foto_owner'   => UploadedFile::fake()->image('owner.jpg', 240, 240),
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHasNoErrors();

        $profile->refresh();
        $this->assertNotNull($profile->foto_owner, 'foto_owner harus tersimpan (vault privat)');
        $this->assertTrue(Storage::disk('local')->exists($profile->foto_owner));
        $this->assertFalse((bool) $profile->tampil_foto_owner);

        // Tanpa consent → route publik 404.
        $this->get(route('business.foto-owner', $profile->public_slug))->assertNotFound();
    }

    public function test_consent_menyalakan_dan_mencabut_mematikan_foto_publik(): void
    {
        Storage::fake('local');
        [$owner, $profile] = $this->ownerWithProfile();

        $this->actingAs($owner)->post(route('business.profile.update'), [
            'nama_pemilik'       => 'Budi Owners',
            'nama_usaha'         => 'Warung Owner Photo',
            'no_hp'              => '081200000055',
            'foto_owner'         => UploadedFile::fake()->image('owner2.jpg', 240, 240),
            'tampil_foto_owner'  => '1',
        ])->assertSessionHasNoErrors();

        $profile->refresh();
        $this->assertTrue((bool) $profile->tampil_foto_owner);
        $this->assertTrue($profile->hasPublicFotoOwner());

        // Route publik 200 + header nosniff.
        $this->get(route('business.foto-owner', $profile->public_slug))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Halaman profil publik menampilkan avatar owner.
        $this->get(route('business.public', $profile->public_slug))
            ->assertOk()
            ->assertSee('foto-owner', false);

        // Consent dicabut → 404 lagi.
        $this->actingAs($owner)->post(route('business.profile.update'), [
            'nama_pemilik'       => 'Budi Owners',
            'nama_usaha'         => 'Warung Owner Photo',
            'no_hp'              => '081200000055',
            'tampil_foto_owner'  => '0',
        ])->assertSessionHasNoErrors();

        $profile->refresh();
        $this->assertFalse((bool) $profile->tampil_foto_owner);
        $this->get(route('business.foto-owner', $profile->public_slug))->assertNotFound();
    }

    public function test_admin_dan_pemilik_bisa_membuka_versus_orang_asing_403(): void
    {
        Storage::fake('local');
        [$owner, $profile] = $this->ownerWithProfile();

        $this->actingAs($owner)->post(route('business.profile.update'), [
            'nama_pemilik' => 'Budi Owners',
            'nama_usaha'   => 'Warung Owner Photo',
            'no_hp'        => '081200000055',
            'foto_owner'   => UploadedFile::fake()->image('owner3.jpg', 240, 240),
        ])->assertSessionHasNoErrors();

        $profile->refresh();
        $path = $profile->foto_owner;
        $this->assertNotNull($path);

        // Instance auth dibagikan antar-request dalam satu test method (produksi:
        // tiap request = instance baru) → muat ulang relasi agar tidak basi.
        $owner->load('businessProfile');

        // Pemilik sendiri → 200 (route dokumen privat).
        $this->actingAs($owner)->get(route('documents.show', ['path' => $path]))->assertOk();

        // Admin (review KYC) → 200.
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)->get(route('documents.show', ['path' => $path]))->assertOk();

        // Pelamar tak terkait → 403.
        $stranger = User::factory()->create(['role' => 'pelamar']);
        $this->actingAs($stranger)->get(route('documents.show', ['path' => $path]))->assertForbidden();
    }
}
