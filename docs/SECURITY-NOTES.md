# Catatan Keamanan — Info Loker UMKM (batch 2026-12-09)

## Content-Security-Policy (F36)

CSP dikirim oleh `App\Http\Middleware\SecurityHeaders`:

```
default-src 'self';
script-src 'self' 'unsafe-eval' [+ challenges.cloudflare.com bila Turnstile aktif]
               [+ domain midtrans bila Midtrans aktif];
style-src 'self' 'unsafe-inline';
img-src 'self' data: blob: https://*.tile.openstreetmap.org;
font-src 'self' data:;
connect-src 'self' [+ turnstile/midtrans bila aktif];
frame-src 'self' [+ turnstile/midtrans bila aktif];
object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self';
worker-src 'self'; manifest-src 'self'; upgrade-insecure-requests;
```

### Trade-off yang SENGAJA diambil & alasannya

1. **`'unsafe-eval'` di script-src** — Alpine.js (framework interaktif situs: modal, dropdown, x-data, bookmark) mengevaluasi ekspresi via `new Function()`. Tanpa `unsafe-eval` seluruh interaktivitas mati. Plugin resmi `@alpinejs/csp` tidak mampu mengevaluasi ekspresi kompleks (`x-data="{ obj: ..., method() {} }"`) tanpa interpreter penuh — berisiko merusak perilaku (design/behavior freeze).
   **Kompensasi:** SEMUA `<script>` inline & handler `on*=` (onclick/onsubmit/onchange) sudah dieksternalisasi ke bundle Vite (`script-src 'self'` tetap menutup injeksi skrip eksternal/inline — vektor XSS utama). `'unsafe-eval'` hanya membuka eval() DARI skrip bundle sendiri + ekspresi Alpine di atribut `x-*` yang dirender Blade (user content selalu lolos escaping `{{ }}`, tidak bisa menjadi atribut ekspresi).
2. **`'unsafe-inline'` di style-src** — banyak atribut `style=`/`<style>` bawaan (halaman auth/admin memakai style tulisan tangan). Inline CSS bukan vektor eksekusi skrip; risikoo jauh lebih rendah. Bila nanti dirapikan, bisa di-nonce/hash.
3. **`frame-ancestors 'self'` + X-Frame-Options SAMEORIGIN** — clickjacking tertutup; widget Turnstile (iframe CF) dikecualikan hanya saat Turnstile aktif (frame-src kondisional).

## Header & proteksi lain

- HSTS `max-age=31536000; includeSubDomains; preload` (https saja).
- `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`.
- `Permissions-Policy: geolocation=(self), microphone=(), camera=()` — geolocation HANYA untuk origin sendiri (fitur jarak F12, jalan hanya atas klik user + prompt browser; tidak ada tracking pasif).
- COOP/CORP `same-origin`.
- HTML: `Cache-Control: no-cache` (publik) / `no-store` (permukaan auth — bfcache fix 9 Des). `no-transform` DIHAPUS 9 Des 2026: memblokir kompresi Caddy `encode` + edge CF (HTML 107KB → ~20KB gzip); suntingan body CF (insiden M1 28 Okt) ditopang CSP `script-src 'self'`.

## Enkripsi at-rest dokumen (F9)

`App\Services\DocumentVault` — selfie+KTP, foto usaha, CV, bukti bayar, izin usaha: konten di-encrypt (APP_KEY, prefix magic `LOKERENC1`) sebelum masuk disk `storage/app/private`; didekripsi hanya saat penyajian via `DocumentController` (authorization: owner/admin/pelamar terkait). File lama plaintext tetap terbaca (masa transisi) dan dienkripsi in-place oleh `php artisan loker:encrypt-documents` (idempoten).
`App\Services\ImageSanitizer` — semua upload gambar: resize ≤1600px + re-encode JPEG q85 (**EXIF/GPS kamera dibuang**).

## 2FA admin (F4)

TOTP (Google Authenticator/Authy/Aegis) + 10 backup codes (hash bcrypt, sekali pakai). Middleware `admin2fa` memaksa challenge setelah password login. Enrollment: `/admin/keamanan`. Disable butuh password + kode aktif. Semua aksi tercatat di audit log.

## Audit log (F5) — append-only

Tabel `admin_audit_logs`: approve/reject/toggle-premium/delete loker, verifikasi WA manual, KYC, pengaturan premium, moderasi laporan/ulasan, 2FA. Menyimpan admin_id, aksi, subject, meta, IP, waktu. Tidak ada endpoint hapus/ubah.

## Rate limiting (F7/F8)

Login 10/m, admin-login 5/m, register 5/m, OTP 3/m, verify OTP 10/m, track-click 30/m, posting loker 10/j, update profil 20/j, lamar 20/j, laporan 10/j (per IP+user), bulk 5/j, webhook simpan/tes 10/j, reset password 5/j, resend verifikasi 3/j, hapus akun 5/j, API 60/m. CAPTCHA: Cloudflare Turnstile (gated env, fail-closed bila aktif).

## SSRF guard webhook (F28)

`WebhookDispatcher::assertSafeUrl` — skema http/https, host resolve ke IP PUBLIK (tolak privat/reserved/loopback/link-local), port 80/443/8080/8443. Dicek saat daftar DAN saat kirim (anti DNS-rebind parsial).

## Privasi data (UU PDP)

- Feed API & halaman publik TIDAK pernah memuat nomor WA (gating login pelamar).
- Talent pool: opt-in eksplisit (`job_search_visible`, default OFF); email/WA kandidat tidak pernah ditampilkan.
- Ekspor data (JSON) + hapus akun mandiri: `/saya/data`, `/saya/akun` (F10) — owner diblokir hapus akun selama masih punya loker.
- Cookie: hanya esensial (sesi + CSRF) + localStorage preferensi; banner consent (F11); disclosure pihak ketiga lengkap di `/kebijakan-privasi` §7.
- Retensi dokumen privat: prune otomatis (max 365 hari, `documents:prune` bulanan; enforce via env).

## Supply chain (F36)

Google Fonts & FontAwesome CDN **dihapus** — font & ikon di-self-host via npm (@fontsource, @fortawesome/fontawesome-free) dan dibundel Vite (hashed, immutable). Tidak ada lagi asset lintas-origin tanpa SRI. Dependensi dipantau `composer audit` (0 advisory sejak 12.76) + CI mingguan.

## Verifikasi

- 154 test/630 assertion hijau (batch 2026-12-09), termasuk test CSP header, enkripsi vault, SSR guard, signature webhook, 2FA flow, dan gating privasi API.
- CI: `.github/workflows/ci.yml` (test + build di tiap push/PR).
- Scan: `composer audit` 0 advisory; nuclei 0 temuan (8 Des); trivy 0 HIGH setelah upgrade 12.76 (CVE-2026-142610/142612 tertutup).
