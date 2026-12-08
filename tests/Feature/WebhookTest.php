<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\BusinessWebhook;
use App\Models\WebhookDelivery;
use App\Models\User;
use App\Services\WebhookDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * F28: webhook — SSR guard (tolak host privat), signature HMAC,
 * pengiriman sinkron (tombol tes) + log delivery.
 */
class WebhookTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        $u = User::factory()->create(['role' => 'pemilik_usaha', 'phone' => '62819' . random_int(10000000, 99999999)]);
        BusinessProfile::create(['user_id' => $u->id, 'nama_pemilik' => 'P', 'nama_usaha' => 'Hook Kopi', 'no_hp' => $u->phone, 'profil_lengkap' => true]);

        return $u;
    }

    public function test_ssrf_guard_menolak_url_privat(): void
    {
        $this->assertFalse(WebhookDispatcher::assertSafeUrl('http://127.0.0.1/x'));
        $this->assertFalse(WebhookDispatcher::assertSafeUrl('https://10.0.0.5/hook'));
        $this->assertFalse(WebhookDispatcher::assertSafeUrl('https://192.168.1.1/hook'));
        $this->assertFalse(WebhookDispatcher::assertSafeUrl('https://169.254.169.254/latest/meta-data/'));
        $this->assertFalse(WebhookDispatcher::assertSafeUrl('https://localhost/hook'));
        $this->assertFalse(WebhookDispatcher::assertSafeUrl('ftp://example.com/x'));
        $this->assertFalse(WebhookDispatcher::assertSafeUrl('https://example.com:9001/hook'));
        $this->assertTrue(WebhookDispatcher::assertSafeUrl('https://8.8.8.8/hook'));
    }

    public function test_store_webhook_dengan_url_privat_ditolak(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post(route('business.webhooks.store'), [
            'url' => 'https://127.0.0.1/internal',
            'events' => ['application.created'],
        ])->assertSessionHasErrors('url');

        $this->assertDatabaseCount('business_webhooks', 0);
    }

    public function test_tes_webhook_mengirim_signature_dan_mencatat_delivery(): void
    {
        Http::fake(['example.com/*' => Http::response('ok', 200)]);

        $owner = $this->owner();

        $hook = BusinessWebhook::create([
            'user_id' => $owner->id,
            'url' => 'https://example.com/hook',
            'secret' => 'rahasia-tes',
            'events' => ['webhook.test', 'application.created'],
            'active' => true,
        ]);

        $this->actingAs($owner)->post(route('business.webhooks.test', $hook))
            ->assertRedirect()
            ->assertSessionHas('success');

        Http::assertSent(function ($request) use ($hook) {
            $body = $request->body();
            $expected = 'sha256=' . hash_hmac('sha256', $body, 'rahasia-tes');

            return $request->url() === 'https://example.com/hook'
                && $request->header('X-Webhook-Signature')[0] === $expected;
        });

        $this->assertDatabaseHas('webhook_deliveries', [
            'business_webhook_id' => $hook->id,
            'event' => 'webhook.test',
            'response_code' => 200,
        ]);
    }

    public function test_webhook_lamaran_baru_terkirim_otomatis(): void
    {
        Http::fake(['example.com/*' => Http::response('ok', 200)]);

        $owner = $this->owner();
        BusinessWebhook::create([
            'user_id' => $owner->id,
            'url' => 'https://example.com/hook',
            'secret' => 's',
            'events' => ['application.created'],
            'active' => true,
        ]);

        $cat = \App\Models\Category::firstOrCreate(['slug' => 'kuliner'], ['nama' => 'Kuliner', 'icon' => 'fa-utensils']);
        $job = \App\Models\JobListing::create([
            'user_id' => $owner->id, 'business_profile_id' => $owner->businessProfile->id,
            'category_id' => $cat->id, 'nama_usaha' => 'Hook Kopi', 'posisi' => 'Kasir Hook',
            'slug' => 'hook-' . uniqid(), 'deskripsi' => str_repeat('d ', 30), 'lokasi' => 'Samarinda',
            'tipe_pekerjaan' => 'Full Time', 'nomor_wa' => $owner->phone,
            'status' => 'aktif', 'approved_at' => now(), 'expires_at' => now()->addDays(5),
        ]);

        $seeker = User::factory()->pelamar()->create();

        \Illuminate\Support\Facades\Storage::fake('local');
        $this->actingAs($seeker)->post(route('pelamar.applications.store', $job), ['pesan' => 'Saya tertarik'])->assertRedirect();

        $this->assertSame(1, WebhookDelivery::where('event', 'application.created')->count());
        Http::assertSent(fn ($request) => $request->url() === 'https://example.com/hook'
            && str_contains($request->body(), 'application.created'));
    }

    public function test_webhook_owner_lain_tidak_bisa_menghapus(): void
    {
        $owner = $this->owner();
        $lain = $this->owner();

        $hook = BusinessWebhook::create([
            'user_id' => $owner->id, 'url' => 'https://example.com/h', 'secret' => 'x',
            'events' => ['application.created'], 'active' => true,
        ]);

        $this->actingAs($lain)->delete(route('business.webhooks.destroy', $hook))->assertForbidden();
        $this->assertDatabaseHas('business_webhooks', ['id' => $hook->id]);
    }
}
