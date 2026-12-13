<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * F36: header keamanan including Content-Security-Policy ketat.
 *
 * Catatan 'unsafe-eval': Alpine.js (framework interaktif situs ini) mengevalu
 * ekspresi via new Function(). Tanpa 'unsafe-eval' seluruh interaktivitas
 * (modal, dropdown, x-data) mati. Kompensasi: SEMUA skrip inline & handler
 * on* sudah dieksternalisasi ke bundle Vite (script-src 'self'), sehingga
 * vektor XSS utama (injeksi <script>/onerror) tetap tertutup. Trade-off ini
 * terdokumentasi di docs/SECURITY-NOTES.md.
 *
 * Domain eksternal HANYA ditambahkan bila fiturnya dikonfigurasi admin
 * (Turnstile/Midtrans) — default site ini tidak memuat skrip dari luar.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->remove('X-Powered-By');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // F12: geolocation DIIZINKAN untuk origin sendiri (fitur jarak/peta
        // hanya jalan atas klik user); microphone & camera tetap diblokir.
        $response->headers->set('Permissions-Policy', 'geolocation=(self), microphone=(), camera=()');

        // COOP/CORP — isolasi browsing context & resource.
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        $response->headers->set('Content-Security-Policy', $this->buildCsp());

        // 9 Des 2026 (optimisasi final): 'no-transform' DIHAPUS dari Cache-Control HTML.
        // Terbukti via probe origin: directive itu membuat Caddy `encode` MELEWATI
        // kompresi HTML (CSS/JS gzip OK, HTML 107KB tanpa Content-Encoding) dan
        // mematikan kompresi edge Cloudflare. Proteksi terhadap suntingan body CF
        // (insiden M1 28 Okt: beacon static.cloudflareinsights.com disuntik ke HTML)
        // kini ditopang CSP script-src 'self' — skrip suntikan tetap diblokir
        // eksekusinya; diverifikasi ulang pasca-deploy bahwa beacon tidak muncul.
        //
        // Bug 9 Des (Mael): setelah login, tombol MUNDUR browser menampilkan
        // halaman login dari back/forward cache (bfcache). Perbaikan dua lapis:
        // (1) no-store untuk permukaan auth — Chrome/Safari mengecualikan
        //     halaman no-store dari bfcache; (2) pageshow guard di app.js.
        // Halaman publik SENGAJA tetap no-cache: Cache API (SW PWA) menolak
        // menyimpan respons no-store, jadi offline fallback halaman publik
        // harus tetap bisa ter-cache.
        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $authSurface = $request->is(
                'login*', 'daftar*', 'register*', 'lupa-password*', 'reset-password*',
                'verify-email*', 'admin*', 'logout*'
            ) || auth()->check();
            $response->headers->set(
                'Cache-Control',
                $authSurface ? 'no-store' : 'no-cache'
            );
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        return $response;
    }

    protected function buildCsp(): string
    {
        $scriptSrc  = ["'self'", "'unsafe-eval'"];
        $frameSrc   = ["'self'"];
        $connectSrc = ["'self'"];
        // CATATAN CSP: wildcard *.tile.openstreetmap.org TIDAK match apex
        // domain — kedua bentuk harus dicantumkan eksplisit.
        $imgSrc     = ["'self'", 'data:', 'blob:', 'https://tile.openstreetmap.org', 'https://*.tile.openstreetmap.org'];

        // F8: Cloudflare Turnstile (widget + verifikasi).
        if (filled(config('loker.turnstile.site_key'))) {
            $scriptSrc[]  = 'https://challenges.cloudflare.com';
            $frameSrc[]   = 'https://challenges.cloudflare.com';
            $connectSrc[] = 'https://challenges.cloudflare.com';
        }

        // F31: Midtrans Snap (popup/iframe + API).
        if (filled(config('loker.midtrans.server_key'))) {
            foreach (['https://app.midtrans.com', 'https://api.midtrans.com',
                      'https://app.sandbox.midtrans.com', 'https://api.sandbox.midtrans.com'] as $domain) {
                $scriptSrc[]  = $domain;
                $connectSrc[] = $domain;
            }
            $frameSrc[] = 'https://app.midtrans.com';
            $frameSrc[] = 'https://app.sandbox.midtrans.com';
        }

        $directives = [
            "default-src 'self'",
            'script-src ' . implode(' ', $scriptSrc),
            "style-src 'self' 'unsafe-inline'",
            'img-src ' . implode(' ', $imgSrc),
            "font-src 'self' data:",
            'connect-src ' . implode(' ', $connectSrc),
            'frame-src ' . implode(' ', $frameSrc),
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "worker-src 'self'",
            "manifest-src 'self'",
        ];

        // upgrade-insecure-requests hanya masuk akal di atas HTTPS. Di serve
        // lokal HTTP (php artisan serve) direktif ini justru menaikkan aset
        // http://localhost ke https dan mematikan seluruh halaman.
        if (request()->isSecure() || app()->environment('production')) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }
}
