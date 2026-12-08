<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BusinessWebhook;
use App\Models\WebhookDelivery;
use App\Services\WebhookDispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * F28: manajemen webhook keluar (integrasi ATS). URL divalidasi aman
 * ( SSR-guard di WebhookDispatcher::assertSafeUrl), secret otomatis,
 * event dipilih dari daftar tetap, + tombol uji kirim.
 */
class WebhookController extends Controller
{
    public function index()
    {
        $webhooks = auth()->user()->webhooks()->latest()->get();
        $deliveries = WebhookDelivery::whereIn('business_webhook_id', $webhooks->pluck('id'))
            ->latest()
            ->limit(20)
            ->get();

        return view('business.webhooks', compact('webhooks', 'deliveries'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'url'    => 'required|url:http,https|max:500',
            'events' => 'required|array|min:1',
            'events.*' => 'string|in:' . implode(',', BusinessWebhook::EVENTS),
        ], [
            'url.required'   => 'URL webhook wajib diisi.',
            'url.url'        => 'Format URL tidak valid (harus http/https).',
            'events.required' => 'Pilih minimal satu event.',
        ]);

        if (! WebhookDispatcher::assertSafeUrl($data['url'])) {
            return back()->withInput()->withErrors(['url' => 'URL webhook tidak diizinkan (menargetkan host privat/internal).']);
        }

        $hook = auth()->user()->webhooks()->create([
            'url'    => $data['url'],
            'secret' => Str::random(48),
            'events' => $data['events'],
            'active' => $request->boolean('active', true),
        ]);

        return back()->with('success', 'Webhook terdaftar. Secret: ' . $hook->secret . ' (simpan untuk verifikasi signature).');
    }

    public function destroy(BusinessWebhook $webhook)
    {
        if ((int) $webhook->user_id !== (int) auth()->id()) {
            abort(403, 'Webhook ini bukan milik Anda.');
        }

        $webhook->delete();

        return back()->with('success', 'Webhook dihapus.');
    }

    public function test(BusinessWebhook $webhook)
    {
        if ((int) $webhook->user_id !== (int) auth()->id()) {
            abort(403, 'Webhook ini bukan milik Anda.');
        }

        $result = WebhookDispatcher::fireSync('webhook.test', [
            'message'   => 'Ini tes webhook dari Info Loker UMKM.',
            'sent_at'   => now()->toIso8601String(),
        ], $webhook);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
