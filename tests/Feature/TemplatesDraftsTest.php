<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\JobTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F25: template loker + draft + clone.
 */
class TemplatesDraftsTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $u = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62816' . random_int(10000000, 99999999)]);
        BusinessProfile::create(['user_id' => $u->id, 'nama_pemilik' => 'P', 'nama_usaha' => 'Kopi Draft', 'no_hp' => '6281600000001', 'profil_lengkap' => true]);
        return $u;
    }

    private function cat(): Category
    {
        return Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);
    }

    private function postData(User $owner, array $extra = []): array
    {
        return array_merge([
            'category_id' => $this->cat()->id,
            'posisi' => 'Kasir Draft',
            'deskripsi' => str_repeat('deskripsi lengkap ', 8),
            'lokasi' => 'Samarinda',
            'tipe_pekerjaan' => 'Full Time',
            'tipe_kerja' => 'Onsite',
        ], $extra);
    }

    public function test_simpan_draft_tidak_tayang_dan_bisa_diajukan(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post(route('business.jobs.store'), $this->postData($owner, ['aksi' => 'draft']))
            ->assertRedirect(route('business.dashboard'))->assertSessionHas('success');

        $job = JobListing::where('user_id', $owner->id)->firstOrFail();
        $this->assertTrue((bool) $job->is_draft);
        $this->assertSame('pending', $job->status);

        // Bersihkan flash owner agar tidak bocor ke request admin berikutnya.
        $this->app['session']->flush();

        // Admin tidak melihat draft di antrean moderasi.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertDontSee('Kasir Draft');

        // Publik tidak melihat.
        $this->get('/')->assertOk()->assertDontSee('Kasir Draft');

        // Owner mengajukan draft → masuk antrean admin.
        $this->actingAs($owner)->post(route('business.jobs.submit-draft', $job))
            ->assertRedirect()->assertSessionHas('success');

        $this->assertFalse((bool) $job->fresh()->is_draft);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Kasir Draft');
    }

    public function test_simpan_template_dan_prefill_form(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post(route('business.jobs.store'), $this->postData($owner, [
            'aksi' => 'template',
            'gaji' => 'Rp 3 jt',
            'pendidikan' => 'SMA',
        ]))->assertRedirect();

        $this->assertDatabaseCount('job_templates', 1);
        $template = JobTemplate::first();
        $this->assertStringContainsString('Kasir Draft', $template->name);
        $this->assertSame('SMA', $template->payload['pendidikan']);

        // Form posting dengan ?template=id → prefill terisi.
        $this->actingAs($owner)->get(route('business.jobs.create', ['template' => $template->id]))
            ->assertOk()
            ->assertSee('value="Kasir Draft"', false)
            ->assertSee('Rp 3 jt', false);
    }

    public function test_clone_loker_membawa_isi_form(): void
    {
        $owner = $this->owner();
        $job = JobListing::create([
            'user_id' => $owner->id, 'business_profile_id' => $owner->businessProfile->id,
            'category_id' => $this->cat()->id, 'nama_usaha' => 'Kopi Draft',
            'posisi' => 'Barista Clone', 'slug' => 'clone-src', 'deskripsi' => str_repeat('x', 60),
            'lokasi' => 'Balikpapan', 'tipe_pekerjaan' => 'Part Time', 'tipe_kerja' => 'Hybrid',
            'nomor_wa' => $owner->phone, 'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(10),
        ]);

        $this->actingAs($owner)->get(route('business.jobs.create', ['clone' => $job->id]))
            ->assertOk()
            ->assertSee('value="Barista Clone"', false)
            ->assertSee('Hybrid', false);

        // Clone loker orang lain → tidak ketemu (prefill kosong), bukan bocor.
        $other = $this->owner();
        $this->actingAs($other)->get(route('business.jobs.create', ['clone' => $job->id]))
            ->assertOk()
            ->assertDontSee('Barista Clone', false);
    }

    public function test_draft_bisa_diedit_owner(): void
    {
        $owner = $this->owner();
        $job = JobListing::create([
            'user_id' => $owner->id, 'business_profile_id' => $owner->businessProfile->id,
            'category_id' => $this->cat()->id, 'nama_usaha' => 'Kopi Draft',
            'posisi' => 'Draft Lama', 'slug' => 'draft-lama', 'deskripsi' => str_repeat('y', 60),
            'lokasi' => 'Samarinda', 'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => $owner->phone,
            'status' => 'pending', 'is_draft' => true,
        ]);

        $this->actingAs($owner)->get(route('business.jobs.edit', $job))->assertOk();

        $this->actingAs($owner)->put(route('business.jobs.update', $job), $this->postData($owner, ['posisi' => 'Draft Baru']))
            ->assertRedirect();

        $this->assertSame('Draft Baru', $job->fresh()->posisi);
    }
}
