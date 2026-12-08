<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\BusinessProfile;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\PremiumInvoice;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * §3.3 + F23: pengaturan premium admin, invoice otomatis, alur
 * request→approve→lunas, PDF kuitansi, dan gating staf.
 */
class PremiumInvoiceTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $u = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62813' . random_int(10000000, 99999999)]);
        BusinessProfile::create(['user_id' => $u->id, 'nama_pemilik' => 'P', 'nama_usaha' => 'Kopi Maju', 'no_hp' => '6281300000001', 'profil_lengkap' => true]);
        return $u;
    }

    private function cat(): Category
    {
        return Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);
    }

    private function activeJob(User $owner, array $extra = []): JobListing
    {
        return JobListing::create(array_merge([
            'user_id' => $owner->id, 'business_profile_id' => $owner->businessProfile->id,
            'category_id' => $this->cat()->id, 'nama_usaha' => 'Kopi Maju',
            'posisi' => 'Barista', 'slug' => 'prem-' . uniqid(),
            'deskripsi' => str_repeat('deskripsi ', 10), 'lokasi' => 'Samarinda',
            'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => $owner->phone,
            'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(30),
        ], $extra));
    }

    public function test_admin_mengubah_pengaturan_premium_dan_tercatat_audit(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.settings.premium.update'), [
            'premium_price' => 75000,
            'premium_bank_name' => 'BCA',
            'premium_bank_account' => '1234567890',
            'premium_bank_holder' => 'Bendahara LokerUMKM',
            'premium_contact_wa' => '628119999888',
            'premium_instructions' => 'Transfer lalu unggah bukti.',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('75000', Setting::get('premium_price'));
        $this->assertSame('BCA — 1234567890 — a.n. Bendahara LokerUMKM', \App\Support\PremiumSettings::bankInfo());
        $this->assertSame(75000, \App\Support\PremiumSettings::price());
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'settings.premium_updated']);

        // Harga baru langsung dipakai PremiumSettings (fallback config lewat DB).
    }

    public function test_ajukan_premium_loker_aktif_membuat_invoice_pending(): void
    {
        Storage::fake('local');
        config(['loker.premium.price' => 50000]);
        Setting::put('premium_price', '60000');

        $owner = $this->owner();
        $job = $this->activeJob($owner);

        $this->actingAs($owner)->post(route('business.jobs.premium.request', $job), [
            'bukti_pembayaran' => UploadedFile::fake()->image('bukti.jpg', 800, 600),
        ])->assertRedirect()->assertSessionHas('success');

        $job->refresh();
        $this->assertTrue($job->premium_requested);
        $this->assertNotNull($job->bukti_pembayaran);

        $this->assertDatabaseCount('premium_invoices', 1);
        $invoice = PremiumInvoice::first();
        $this->assertSame('pending', $invoice->status);
        $this->assertSame(60000, (int) $invoice->amount, 'nominal dari settings DB');
        $this->assertStringStartsWith('INV-', $invoice->invoice_number);

        // F9: bukti terenkripsi at-rest.
        $raw = Storage::disk('local')->get($job->bukti_pembayaran);
        $this->assertStringStartsWith(\App\Services\DocumentVault::MAGIC, $raw);
    }

    public function test_approve_premium_oleh_admin_menandai_invoice_lunas_dan_audit(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $owner = $this->owner();

        $job = $this->activeJob($owner, ['premium_requested' => true]);
        $job->update(['bukti_pembayaran' => 'private/pembayaran/x']);
        PremiumInvoice::create([
            'invoice_number' => PremiumInvoice::generateNumber(),
            'job_listing_id' => $job->id, 'user_id' => $owner->id,
            'amount' => 50000, 'status' => 'pending',
            'proof_path' => 'private/pembayaran/x', 'issued_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.jobs.approve', $job), ['is_premium' => '1'])
            ->assertRedirect()->assertSessionHas('success');

        $job->refresh();
        $this->assertTrue((bool) $job->is_premium);
        $this->assertSame('aktif', $job->status);

        $invoice = PremiumInvoice::first();
        $this->assertSame('lunas', $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'job.approved']);
    }

    public function test_approve_gratis_ditolak_bila_sudah_ada_bukti_premium(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = $this->owner();

        // Guard jalur gratis/premium berlaku untuk pengajuan BARU (status pending).
        $job = $this->activeJob($owner);
        $job->update([
            'status' => 'pending',
            'premium_requested' => true,
            'bukti_pembayaran' => 'private/pembayaran/y',
        ]);

        $this->actingAs($admin)->post(route('admin.jobs.approve', $job), ['is_premium' => '0'])
            ->assertSessionHas('error');

        $this->assertFalse((bool) $job->fresh()->is_premium);
        $this->assertSame('pending', $job->fresh()->status, 'loker belum boleh tayang');
    }

    public function test_hanya_owner_yang_bisa_melihat_invoice_dan_pdf(): void
    {
        $owner = $this->owner();
        $other = $this->owner();
        $job = $this->activeJob($owner);

        $invoice = PremiumInvoice::create([
            'invoice_number' => PremiumInvoice::generateNumber(),
            'job_listing_id' => $job->id, 'user_id' => $owner->id,
            'amount' => 50000, 'status' => 'pending', 'issued_at' => now(),
        ]);

        $this->actingAs($owner)->get(route('business.invoices.show', $invoice))->assertOk()->assertSee($invoice->invoice_number);

        $this->actingAs($other)->get(route('business.invoices.show', $invoice))->assertForbidden();
        $this->actingAs($other)->get(route('business.invoices.pdf', $invoice))->assertForbidden();

        $pdf = $this->actingAs($owner)->get(route('business.invoices.pdf', $invoice));
        $pdf->assertOk();
        $this->assertStringContainsString('pdf', (string) $pdf->headers->get('Content-Type'));
    }

    public function test_staf_tidak_boleh_akses_keuangan_dan_member(): void
    {
        $owner = $this->owner();
        $staff = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62814' . random_int(10000000, 99999999)]);
        $owner->businessProfile->members()->attach($staff->id, ['role' => 'staff', 'accepted_at' => now()]);

        $job = $this->activeJob($owner);

        // Staf bisa lihat dashboard + inbox + edit (canManageJob).
        $this->actingAs($staff)->get(route('business.dashboard'))->assertOk()->assertSee('Barista');
        $this->actingAs($staff)->get(route('business.applications.index'))->assertOk();
        $this->actingAs($staff)->get(route('business.jobs.edit', $job))->assertOk();

        // Staf TIDAK bisa: hapus loker, kelola staf, invoice.
        $this->actingAs($staff)->delete(route('business.jobs.destroy', $job))->assertForbidden();
        $this->actingAs($staff)->get(route('business.members.index'))->assertForbidden();

        $invoice = PremiumInvoice::create([
            'invoice_number' => PremiumInvoice::generateNumber(),
            'job_listing_id' => $job->id, 'user_id' => $owner->id,
            'amount' => 50000, 'status' => 'pending', 'issued_at' => now(),
        ]);
        $this->actingAs($staff)->get(route('business.invoices.show', $invoice))->assertForbidden();
    }

    public function test_owner_menambah_staf_dan_staf_mengelola_loker_usaha(): void
    {
        $owner = $this->owner();
        $staff = User::factory()->create(['role' => 'pemilik_usaha', 'email' => 'staf-baru@example.com']);

        $this->actingAs($owner)->post(route('business.members.store'), ['email' => 'staf-baru@example.com'])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('business_members', [
            'business_profile_id' => $owner->businessProfile->id,
            'user_id' => $staff->id,
            'role' => 'staff',
        ]);

        // Admin tidak bisa jadi staf.
        $admin = User::factory()->admin()->create();
        $this->actingAs($owner)->post(route('business.members.store'), ['email' => $admin->email])
            ->assertSessionHasErrors('email');

        // Email belum terdaftar → error.
        $this->actingAs($owner)->post(route('business.members.store'), ['email' => 'tidak@ada.com'])
            ->assertSessionHasErrors('email');
    }

    public function test_loker_usaha_tempah_tidak_terlihat_oleh_owner_lain(): void
    {
        $ownerA = $this->owner();
        $ownerB = $this->owner();
        BusinessProfile::create(['user_id' => $ownerB->id, 'nama_pemilik' => 'P2', 'nama_usaha' => 'Toko Lain', 'no_hp' => '6281500000002', 'profil_lengkap' => true]);

        $jobA = $this->activeJob($ownerA);

        // Owner B (dengan profilnya sendiri) tidak melihat loker A.
        $this->actingAs($ownerB)->get(route('business.dashboard'))->assertOk()->assertDontSee($jobA->posisi);
        $this->actingAs($ownerB)->get(route('business.jobs.edit', $jobA))->assertForbidden();
    }
}
