<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\BusinessProfile;
use App\Models\Category;
use App\Models\EmployerReview;
use App\Models\JobListing;
use App\Models\JobReport;
use App\Models\PremiumInvoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * F13: profil usaha publik (+privasi) · F16: laporan lowongan ·
 * F19: review employer + moderasi · F31: Midtrans gated + webhook signature.
 */
class PublicProfileReviewReportTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $u = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62822' . random_int(10000000, 99999999)]);
        BusinessProfile::create(['user_id' => $u->id, 'nama_pemilik' => 'Pemilik', 'nama_usaha' => 'Profil Terbuka', 'no_hp' => $u->phone, 'alamat_usaha' => 'Samarinda', 'deskripsi_usaha' => 'Kedai kopi lokal.', 'profil_lengkap' => true]);

        return $u;
    }

    private function job(User $owner, array $extra = []): JobListing
    {
        $cat = Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);

        return JobListing::create(array_merge([
            'user_id' => $owner->id, 'business_profile_id' => $owner->businessProfile->id,
            'category_id' => $cat->id, 'nama_usaha' => 'Profil Terbuka', 'posisi' => 'Kasir Publik',
            'slug' => 'pub-' . uniqid(), 'deskripsi' => str_repeat('d ', 30), 'lokasi' => 'Samarinda',
            'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => $owner->phone,
            'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(5),
        ], $extra));
    }

    public function test_profil_publik_tampil_dan_privasi_terjaga(): void
    {
        $owner = $this->owner();
        $profile = $owner->businessProfile;
        $profile->ensurePublicSlug();
        $profile->update([
            'foto_selfie_ktp' => 'private/selfie-ktp/rahasia.jpg',
            'foto_usaha' => 'private/foto-usaha/privat.jpg',
        ]);
        $job = $this->job($owner);

        $resp = $this->get(route('business.public', $profile->public_slug))->assertOk();

        $resp->assertSee('Profil Terbuka')->assertSee('Kasir Publik');
        // Dokumen privat TIDAK pernah tautkan di halaman publik.
        $resp->assertDontSee('selfie-ktp', false);
        $resp->assertDontSee('private/foto-usaha', false);
        // Nomor WA juga tidak bocor di profil publik.
        $resp->assertDontSee($owner->phone, false);

        // Slug tak dikenal → 404.
        $this->get('/usaha/slug-palsu-sekali')->assertNotFound();
    }

    public function test_foto_publik_hanya_dengan_consent(): void
    {
        Storage::fake('public');
        $owner = $this->owner();
        $profile = $owner->businessProfile;
        $profile->ensurePublicSlug();

        // Tanpa consent + tanpa file → tidak ada img publik.
        $this->get(route('business.public', $profile->public_slug))->assertOk()->assertDontSee('storage/foto-usaha-publik', false);

        // Upload dengan consent → tersimpan di disk PUBLIC dan tayang.
        $this->actingAs($owner)->post(route('business.profile.update'), [
            'nama_pemilik' => 'Pemilik',
            'nama_usaha' => 'Profil Terbuka',
            'no_hp' => $profile->no_hp,
            'tampil_foto_publik' => '1',
            'foto_publik' => \Illuminate\Http\UploadedFile::fake()->image('warung.jpg', 800, 600),
        ])->assertRedirect();

        $profile->refresh();
        $this->assertNotNull($profile->foto_publik);
        Storage::disk('public')->assertExists($profile->foto_publik);

        $this->get(route('business.public', $profile->public_slug))
            ->assertOk()
            ->assertSee('foto-usaha-publik', false);
    }

    public function test_laporan_lowongan_dari_guest_dan_tindaklanjut_admin(): void
    {
        $owner = $this->owner();
        $job = $this->job($owner, ['slug' => 'lapor-saya']);

        $this->post(route('reports.store', 'lapor-saya'), ['reason' => 'penipuan', 'details' => 'Meminta biaya administrasi'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('job_reports', 1);
        $report = JobReport::first();
        $this->assertSame('baru', $report->status);
        $this->assertNotNull($report->ip);

        // Duplikat dari IP sama dalam 24 jam → ditolak.
        $this->post(route('reports.store', 'lapor-saya'), ['reason' => 'lainnya'])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('job_reports', 1);

        // Alasan tidak valid → 422 JSON (postJson tidak flash ke sesi).
        $this->postJson(route('reports.store', 'lapor-saya'), ['reason' => 'bukan-alasan'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        // Admin menutup loker via laporan.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.reports.update', $report), ['status' => 'ditutup', 'close_job' => '1'])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertSame('ditutup', $report->fresh()->status);
        $this->assertSame('ditolak', $job->fresh()->status, 'loker harus tidak tayang');
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'report.closed_job']);

        // Loker ditolak → 404 publik.
        $this->get('/loker/lapor-saya')->assertNotFound();
    }

    public function test_review_eligibility_moderasi_dan_tayang(): void
    {
        $owner = $this->owner();
        $profile = $owner->businessProfile;
        $profile->ensurePublicSlug();
        $job = $this->job($owner);

        $stranger = User::factory()->pelamar()->create(['name' => 'Orang Asing']);
        $this->actingAs($stranger)->post(route('pelamar.reviews.store', $profile), ['rating' => 5])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('employer_reviews', 0);

        $exPelamar = User::factory()->pelamar()->create(['name' => 'Alumni Usaha']);
        Application::create(['job_listing_id' => $job->id, 'user_id' => $exPelamar->id, 'status' => 'diterima']);

        $this->actingAs($exPelamar)->post(route('pelamar.reviews.store', $profile), [
            'rating' => 5, 'comment' => 'Pemiliknya ramah, pembayaran tepat waktu.',
        ])->assertSessionHas('success');

        // Review kedua → ditolak (unique).
        $this->actingAs($exPelamar)->post(route('pelamar.reviews.store', $profile), ['rating' => 4])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('employer_reviews', 1);

        $review = EmployerReview::first();
        $this->assertSame('pending', $review->status);

        // Belum moderasi → belum tayang publik.
        $this->get(route('business.public', $profile->public_slug))->assertDontSee('Pemiliknya ramah', false);

        // Admin menyetujui → tayang publik + rating + audit.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.reviews.update', $review), ['status' => 'approved'])
            ->assertRedirect()->assertSessionHas('success');

        $publik = $this->get(route('business.public', $profile->public_slug))->assertOk();
        $publik->assertSee('Pemiliknya ramah', false);
        $publik->assertSee('Alumni Usaha');
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'review.moderated']);
    }

    public function test_midtrans_gated_dan_webhook_signature(): void
    {
        $owner = $this->owner();
        $job = $this->job($owner);

        $invoice = PremiumInvoice::create([
            'invoice_number' => PremiumInvoice::generateNumber(),
            'job_listing_id' => $job->id, 'user_id' => $owner->id,
            'amount' => 50000, 'status' => 'pending', 'issued_at' => now(),
        ]);

        // Tanpa konfigurasi → tombol bayar manual error (bukan 500).
        $this->actingAs($owner)->post(route('business.payments.midtrans', $invoice))
            ->assertSessionHas('error');

        // Dengan konfigurasi sandbox → snap transaction dibuat (Http fake).
        config(['loker.midtrans.server_key' => 'SB-Mid-test', 'loker.midtrans.production' => false]);
        \Illuminate\Support\Facades\Http::fake([
            'sandbox.midtrans.com/*' => \Illuminate\Support\Facades\Http::response(['redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/TEST123'], 201),
        ]);

        $this->actingAs($owner)->post(route('business.payments.midtrans', $invoice))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/TEST123');

        // Webhook signature salah → 403.
        $this->postJson('/payment/midtrans/webhook', [
            'order_id' => $invoice->invoice_number,
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'palsu',
        ])->assertStatus(403);
        $this->assertSame('pending', $invoice->fresh()->status);

        // Webhook valid + settlement → lunas.
        $gross = '50000.00';
        $sig = sha1($invoice->invoice_number . '200' . '.' . $gross . '.' . 'SB-Mid-test');
        $this->postJson('/payment/midtrans/webhook', [
            'order_id' => $invoice->invoice_number,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'signature_key' => $sig,
        ])->assertOk();

        $this->assertSame('lunas', $invoice->fresh()->status);
        $this->assertNotNull($invoice->fresh()->paid_at);
    }
}
