<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * F8: Cloudflare Turnstile (gated env).
 * Tanpa TURNSTILE_SITE_KEY/SECRET → isEnabled() false dan form berjalan
 * normal tanpa widget (perilaku sekarang). Dengan key → widget dirender di
 * form dan token diverifikasi server-side (fail-closed).
 */
class TurnstileService
{
    public function isEnabled(): bool
    {
        return filled(config('loker.turnstile.site_key')) && filled(config('loker.turnstile.secret'));
    }

    public function siteKey(): ?string
    {
        return config('loker.turnstile.site_key');
    }

    /**
     * Verifikasi token dari browser. isEnabled() false → selalu true
     * (fitur nonaktif). Token kosong/salah/ditolak CF → false.
     */
    public function verify(?string $token, ?string $ip = null): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        if (! $token) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret'   => config('loker.turnstile.secret'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]);

            return (bool) $response->json('success');
        } catch (\Throwable) {
            // Fail-closed: layanan verifikasi tidak terjangkau → tolak.
            return false;
        }
    }
}
