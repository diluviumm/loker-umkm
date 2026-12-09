# 💼 Info Loker UMKM — Portal Lowongan Kerja UMKM Kalimantan Timur

[![Live](https://img.shields.io/badge/live-loker.naygars.site-e91e63?style=flat-square)](https://loker.naygars.site)
![PHP](https://img.shields.io/badge/PHP-8.5-777bb3?style=flat-square&logo=php)
![Laravel](https://img.shields.io/badge/Laravel-12.76-ff2d20?style=flat-square&logo=laravel)
![Tests](https://img.shields.io/badge/tests-182%20%2F%20749%20assertions-22c55e?style=flat-square)
![Tailwind](https://img.shields.io/badge/Tailwind_CSS-06B6D4?style=flat-square&logo=tailwindcss)
![PWA](https://img.shields.io/badge/PWA-ready-5A0FC8?style=flat-square)
![Security](https://img.shields.io/badge/composer%20audit-0%20advisory-16a34a?style=flat-square)

Portal lowongan kerja **khusus UMKM Kalimantan Timur** — pencari kerja melihat loker secara publik, nomor WhatsApp pemilik terbuka setelah membuat akun pelamar (**gratis**), lamaran bisa via WhatsApp **atau** lewat website (inbox employer + tracking status + template pesan), premium per-loker dengan verifikasi bukti bayar, dan seluruh operasional dimoderasi admin. Dibangun sebagai proyek **PKL (Praktik Kerja Lapangan)** — kini live di produksi dengan 182 test otomatis, PWA, Web Push, dan hardening keamanan berlapis.

- **Live:** <https://loker.naygars.site> (Cloudflare → tunnel → Caddy `dilu:/srv/loker-umkm`)
- **Stack:** Laravel **12.76** · PHP **8.5** FPM · Blade · Tailwind (Vite) · Alpine.js · Leaflet (peta OSM) · SQLite (WAL) · Caddy · Cloudflare
- **Repo publik:** `diluviumm/loker-umkm` · **backup privat:** `diluviumm/loker-umkm-backup` · **sumber PKL awal:** `2411102441058-blip/pkl`
- **Dokumen teknis:** [`docs/API.md`](docs/API.md) · [`docs/SCALING.md`](docs/SCALING.md) · [`docs/BACKUP-RESTORE.md`](docs/BACKUP-RESTORE.md) · [`docs/SECURITY-NOTES.md`](docs/SECURITY-NOTES.md)

---

## 📸 Tangkapan Layar

| Beranda (desktop) | Detail loker (desktop) | Landing SEO kota |
|---|---|---|
| ![Beranda desktop](docs/screenshots/01-beranda-desktop.png) | ![Detail loker](docs/screenshots/04-detail-loker-desktop.png) | ![Landing kota](docs/screenshots/06-landing-kota-desktop.png) |

| Beranda (mobile) | Drawer navigasi mobile | Sticky bar lamaran (mobile) |
|---|---|---|
| ![Beranda mobile](docs/screenshots/02-beranda-mobile.png) | ![Drawer mobile](docs/screenshots/03-drawer-mobile.png) | ![Sticky bar mobile](docs/screenshots/05-stickybar-mobile.png) |

| Dashboard pemilik usaha | Inbox pelamar (employer) | Profil usaha + meter kelengkapan |
|---|---|---|
| ![Dash owner](docs/screenshots/08-dashboard-owner.png) | ![Inbox owner](docs/screenshots/09-inbox-owner.png) | ![Profil usaha](docs/screenshots/10-profil-usaha.png) |

| Dashboard pelamar | Dashboard admin | Login (Turnstile + pemisah "atau") |
|---|---|---|
| ![Dash pelamar](docs/screenshots/11-dashboard-pelamar.png) | ![Dash admin](docs/screenshots/12-dashboard-admin.png) | ![Login](docs/screenshots/07-login-desktop.png) |

---

## 🏗️ Arsitektur

```text
Pengguna (desktop / mobile / PWA)
   │
   ▼
Cloudflare — DNS · HTTPS · WAF · Turnstile (captcha anti-bot)
   │
   ▼   cloudflared tunnel (perangkat ish — tanpa IP publik / buka port)
Caddy :80 — server dilu (Ubuntu 26.04)
   │
   ▼
PHP 8.5-FPM (+ OPcache)
   │
   ▼
Laravel 12.76 — Blade + Alpine.js + Vite (Tailwind CSS)
   │
   ├──▶ SQLite (WAL) — database.sqlite
   ├──▶ Vault privat — dokumen AES-256 (prefix LOKERENC1, EXIF di-strip)
   │
   └──▶ Layanan eksternal (GATED — tanpa kunci, alur manual tetap jalan):
          ··· Fonnte API — OTP login WA + notifikasi WhatsApp
          ··· Web Push (VAPID) — notifikasi loker baru / job alerts
          ··· Brevo SMTP — email reset/verifikasi/status (opsional)
          ··· Midtrans — pembayaran otomatis premium (opsional)
          ··· Tile peta OSM — Leaflet + geolocation "Terdekat" (atas klik user)
```

**Mengapa begini:** satu server kecil + SQLite WAL cukup untuk trafik portal UMKM (origin 16–18 ms, TTFB edge 0,17–0,21 s); Cloudflare Tunnel menghilangkan kebutuhan IP publik/buka-port; dokumen privat (CV, KTP/selfie KYC, foto usaha/owner, bukti bayar) dienkripsi **at-rest** oleh aplikasi (`DocumentVault`, prefix `LOKERENC1`) dan hanya didekripsi lewat route berotorisasi; layanan eksternal (Fonnte/Turnstile/Midtrans/Brevo) **gated** — tanpa kunci, alur manual tetap jalan (gagal halus, tercatat di log).

---

## ✨ Kemampuan per Peran

| Peran | Kemampuan |
|---|---|
| **Super Admin** | `/admin/login` + **2FA TOTP** (+ backup codes); **Moderasi loker** (setujui/tolak + alasan → notifikasi owner), **Premium** (verifikasi bukti transfer, invoice, durasi, auto-archive), **Pengguna** (verifikasi WA manual, **review KYC usaha** dengan pratinjau privat ber-consent-gate), **Laporan penipuan**, **Moderasi ulasan**, **Pengaturan Premium** (harga/rekening/kontak), **Audit Log** append-only, Keamanan 2FA |
| **Pemilik Usaha** | Profil usaha publik (`/usaha/{slug}`) + **meter kelengkapan**; pin peta; **foto usaha ber-consent** (logo di kartu loker); **foto owner ber-consent** (vault privat, avatar di profil publik, EXIF di-strip); KYC (selfie+KTP, NIB); pasang loker (draft/template/clone, mode kerja, pendidikan, pengalaman, rentang gaji); edit/tutup/perpanjang/hapus (edit loker aktif → re-review); **inbox pelamar** (status + catatan, **template pesan WA** — shortlist solid & "Tidak lanjut" ghost, tinjau CV/portofolio); **ajukan premium**; **invoice PDF** (+ Midtrans opsional); **staf** multi-user + **laporan performa staf**; **bulk posting CSV**; **cari kandidat** (talent pool opt-in); **laporan performa** per loker (funnel tayang→dilihat→klik WA→lamar + tren 7/30 hari + ekspor CSV/PDF); **webhook** + **API token** (Sanctum); **widget "Pelamar Baru"** + badge inbox di dashboard |
| **Pelamar** | Profil kaya (pendidikan, pengalaman, ekspektasi gaji, ketersediaan, **portofolio file terenkripsi**, foto, visibilitas talent pool); **CV terenkripsi**; lamar via website (sekali klik) **atau** WA; **Lamaran Saya** (tracking status + catatan owner); loker tersimpan; **job alerts / saved search** (cron per jam: in-app/email/WA); **notifikasi in-app + Web Push** (VAPID, opt-in browser); **review employer** (setelah melamar); **ekspor/hapus akun** mandiri (UU PDP 27/2022) |
| **Tamu/publik** | Cari + filter loker (keyword, kategori, lokasi/kota-kabupaten Kaltim, tipe, mode kerja, pendidikan, pengalaman, rentang gaji); urut terbaru/populer/terlama/**terdekat** (geolocation atas klik user); detail loker (**quick-info chips**, insight gaji, peta + jarak, rating usaha, **lapor penipuan**, bagikan WA/Telegram/LinkedIn/salin); landing SEO `/kota/{slug}` & `/kategori/{slug}` (**CTA employer + FAQ accordion + schema FAQPage**); **FAQ dengan pencarian real-time**; sitemap + robots + JSON-LD (JobPosting/FAQPage/Breadcrumb); PWA (installable, cache aset) |

**Alur loker:** posting → `pending` (review admin; **draft** tidak masuk antrean) → `aktif` 30 hari (premium di atas, badge LOKKER PREMIUM) → `kadaluarsa` otomatis (`loker:check-expired` harian). Edit loker aktif → kembali `pending` (re-review).

---

## 🔒 Keamanan & Hardening (ringkas — detail: [`docs/SECURITY-NOTES.md`](docs/SECURITY-NOTES.md))

- **CSP ketat** (self-host font/ikon, tanpa CDN; `unsafe-eval` hanya karena Alpine — dikompensasi tanpa skrip inline/eksternal), **HSTS preload**, COOP/CORP, Permissions-Policy `geolocation=(self)`, `X-Content-Type-Options`, referrer-policy.
- **Cloudflare Turnstile LIVE di produksi** (login, daftar, lapor, bulk) — captcha anti-bot; di lokal otomatis absen (gated).
- **Rate limiting** di semua form sensitif (login/daftar/reset/OTP/lapor/push) + throttle endpoint API.
- **2FA TOTP** untuk admin (wajib enroll) + backup codes; sesi & cookie Secure di produksi.
- **Enkripsi dokumen at-rest** (AES-256-CBC + PBKDF2 via `DocumentVault`): CV, portofolio, selfie/KTP KYC, foto usaha/owner, bukti bayar — EXIF/GPS di-strip saat upload; foto owner **hanya publik dengan consent eksplisit** (route ber-gerbang: 404 tanpa consent; admin punya akses KYC via ikon mata).
- **Webhook**: SSR-guard (tolak URL privat/metadata), signature HMAC-SHA256, retry + delivery log.
- **Audit log append-only** (siapa/mengapa/kapan untuk aksi sensitif admin & owner).
- **Privasi UU PDP 27/2022**: ekspor/hapus akun mandiri, talent pool opt-in, cookie banner (esensial saja + disclosure `<details>`), retention policy dokumen (cron prune 365 hari).
- **Rantai pasok**: `composer audit` **0 advisory** (Laravel 12.76), gitleaks pre-commit/CI, dependabot-style review manual, deploy diverifikasi `hermes verify` (bootstrap+build+182 test+readiness).
- **Backup terenkripsi** harian (openssl AES-256-CBC + PBKDF2, kunci mode 600, retensi 14 hari) + **restore drill** mingguan (`loker:verify-backup`).

---

## 🧪 Testing

```bash
php artisan test    # 182 test / 749 assertion — hijau (batch 2026-12-09)
```

Cakupan termasuk: gating privasi (nomor WA tamu/pelamar, feed API tanpa WA), role/IDOR, CSRF, aturan premium (bukti bayar + durasi + auto-archive), enkripsi dokumen + EXIF strip + consent foto owner, 2FA + backup codes, audit log, throttle, SSR-guard webhook, signature HMAC, KYC, draft/template/bulk/clone, talent pool opt-in, reset password + verifikasi email, ekspor/hapus akun (UU PDP), CSP header, Web Push (subscribe/noop-safe), portofolio + otorisasi, laporan performa staf, **roadmap UI** (widget Pelamar Baru + badge, strip statistik, landing CTA/FAQ/schema, meter profil, chips/sticky bar/hide-0-klik), dan alur lengkap lamaran→inbox→status→notifikasi.

CI: `.github/workflows/ci.yml` — test + build assets pada tiap push/PR ke `main`.

---

## 🚀 Menjalankan Lokal

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed     # data demo lokal (20 loker realistis)
php artisan storage:link
npm run build                        # WAJIB: aset via @vite
php artisan serve                    # http://127.0.0.1:8000
```

Kredensial demo lokal: seeder membuat `admin@loker.com` (password dari `ADMIN_PASSWORD` .env), `umkm@loker.com` & `pelamar@loker.com` (`DEMO_OWNER_PASSWORD`/`DEMO_SEEKER_PASSWORD`, default `password123` di lokal). **Produksi:** kredensial hanya di `/home/mael/loker-demo-credentials.txt` (server, mode 600) dan PDF privat di perangkat pemilik — jangan pernah dicantumkan di repo/dokumen publik.

Fitur yang butuh layanan eksternal (gated — tanpa kunci, alur manual tetap jalan):

| Env | Fitur | Status produksi 9 Des 2026 |
|---|---|---|
| `FONNTE_TOKEN` | OTP login WA + notifikasi WA | Terpasang & terautentikasi; **device WA perlu reconnect** (scan QR) |
| `MAIL_*` (SMTP Brevo) | email reset/verifikasi/status | DNS terpasang; **terisa Verify domain + isi MAIL_*** (kini `log`) |
| `TURNSTILE_SITE_KEY` + `TURNSTILE_SECRET_KEY` | captcha login/daftar/lapor/bulk | ✅ **LIVE di produksi** (lokal: widget absen by design) |
| `VAPID_PUBLIC_KEY` + `VAPID_PRIVATE_KEY` + `VAPID_SUBJECT` | Web Push loker baru | ✅ Terpasang; izin push = per perangkat (opt-in user) |
| `MIDTRANS_SERVER_KEY` + `MIDTRANS_CLIENT_KEY` | bayar otomatis premium | Belum — invoice manual (transfer + bukti) jalan penuh |
| `PREMIUM_PRICE` / admin | harga & rekening premium | Dikonfigurasi admin di `/admin/pengaturan-premium` |

---

## ⏰ Penjadwalan (scheduler Laravel, cron `schedule:run` per menit)

| Job | Jadwal | Fungsi |
|---|---|---|
| `loker:check-expired` | harian | kadaluarsa 30 hari |
| `documents:prune` | bulanan tgl 1 03:15 | retensi dokumen privat (365 hari; `--force` bila `DOCUMENT_RETENTION_ENFORCE=true`) |
| `loker:send-alerts` | per jam | job alerts saved search (notifikasi in-app/email/WA) |
| `queue:work --stop-when-empty` | 5 menit | proses queue database (webhook, notifikasi, mail) — `QUEUE_CONNECTION=database` |
| `loker:verify-backup` | Minggu 04:30 | restore drill: dekripsi backup + integrity check |

Backup harian **terenkripsi** → `~/backups/loker/`, retensi 14 hari; offsite ke Google Drive (laptop, 04:30). Detail restore: [`docs/BACKUP-RESTORE.md`](docs/BACKUP-RESTORE.md). Migrasi file lama ke vault: `php artisan loker:encrypt-documents` (idempoten).

---

## 📦 Deployment Produksi

```bash
bash scripts/deploy.sh
```

Urutan: snapshot DB → rsync (tanpa vendor/.env/storage/db/cache) → `composer install --no-dev` + `migrate --force` + `view:cache` + `optimize` + **reload php8.5-fpm** (opcache `validate_timestamps=0`) → re-apply izin `www-data` → health check `/api/health` → sweep route publik (semua harus 200). Gagal di mana pun = exit non-zero. Setelah deploy: `hermes verify --json` (bootstrap + build + test + readiness) sebagai gerbang kesiapan.

Server `dilu` (Ubuntu 26.04): Caddy vhost `http://loker.naygars.site` → `php_fastcgi unix//run/php/php8.5-fpm.sock`; Cloudflare di depan (HTTPS/WAF/Turnstile); `TrustProxies` dibatasi loopback/tailscale; `APP_DEBUG=false`; `SESSION_SECURE_COOKIE=true`. **Staging telah dihapus** (keputusan 9 Des 2026) — satu domain produksi saja, zero exposure.

---

## 📁 Struktur Proyek (ringkas)

```
app/
  Console/Commands/        # loker:check-expired · send-alerts · verify-backup · encrypt-documents
  Http/Controllers/        # Auth · Admin · Business · Pelamar · Landing · PublicProfile · Webhook · API
  Models/                  # User · JobListing · Application · BusinessProfile · Notification
                           # PushSubscription · Webhook · AuditLog · TwoFactorChallenge · …
  Services/                # DocumentVault (AES) · FonnteService · TurnstileService · WebPushService · …
database/migrations/       # skema lengkap + vault paths + push_subscriptions + portfolio_path
resources/views/           # Blade: layouts (header+drawer mobile), auth, business, pelamar, admin,
                           # jobs, landing (kota/kategori), legal (FAQ+schema), partials (cookie banner)
resources/js/app.js        # Alpine helpers · push (§10) · password reveal + FAQ search (§11) · cookie bar (§12)
public/sw.js               # Service Worker PWA (cache aset + push/notificationclick)
scripts/deploy.sh          # deploy + health + sweep
docs/                      # API · SCALING · BACKUP-RESTORE · SECURITY-NOTES · screenshots (README)
tests/Feature/             # 182 test (Auth, Business, Pelamar, Admin, Security, Wave2, UiRoadmap, …)
```

---

## 📚 Dokumentasi & Panduan

| Dokumen | Isi | Lokasi |
|---|---|---|
| [`docs/API.md`](docs/API.md) | Endpoint API/token Sanctum, webhook (signature, retry) | repo (publik) |
| [`docs/SCALING.md`](docs/SCALING.md) | Capacity planning SQLite→Postgres, cache, queue | repo (publik) |
| [`docs/BACKUP-RESTORE.md`](docs/BACKUP-RESTORE.md) | Backup terenkripsi + prosedur restore + drill | repo (publik) |
| [`docs/SECURITY-NOTES.md`](docs/SECURITY-NOTES.md) | Threat model + hardening + UU PDP | repo (publik) |
| **Panduan Pengguna PDF** | Manual lengkap 3 peran + mobile/PWA + troubleshooting + glosarium (visual) | privat — `~/Documents/pkl/PANDUAN-WEBSITE-LOKER-20261209.pdf` |
| **Manual Aksi Owner** | Checklist tindakan manual (Akun, kredensial layanan, verifikasi) | privat — `~/Documents/pkl/MANUAL-WEBSITE-LOKER-20261209.pdf` |

---

## 🕘 Riwayat Perkembangan

- **2026-12-09 (batch F40–F41 + Gelombang 2 + Roadmap UI):** 12 loker UMKM realistis ter-seed (total 20, sitemap 16 aktif) · **F41 foto owner** (vault privat + consent + avatar profil publik + akses KYC admin) · **Gelombang 2**: Web Push VAPID + job alerts, portofolio pelamar terenkripsi, laporan performa staf (`/usaha/performa-staf`), staging (kemudian **dihapus** per keputusan) · **Turnstile LIVE produksi** · **Roadmap desain G1+G2+G3**: hamburger drawer mobile, sticky apply bar + quick-info chips, widget "Pelamar Baru" + badge inbox, hierarki tombol inbox, cookie banner ringkas, strip statistik beranda, meter kelengkapan profil, pencarian FAQ, password reveal, landing CTA employer + FAQ accordion + schema FAQPage, insight gaji diperkuat — 182 test / 749 assertion, audit visual 6 loop konvergen, TTFB 0,17–0,21 s.
- **2026-12-09 (batch F1–F39):** upgrade Laravel 12.70→12.76 (31 advisory → 0), PHP server 8.3→8.5, 2FA admin, audit log, CSP + self-host assets, enkripsi dokumen at-rest + EXIF strip, GPS/peta/jarak, filter lengkap, landing SEO + JSON-LD, profil usaha publik + KYC, laporan/review/moderasi, job alerts, notifikasi (in-app/email/WA-gated), multi-user staff, template/draft/clone, bulk CSV, talent pool, webhook + API Sanctum, laporan performa CSV/PDF, invoice premium + Midtrans gated, Turnstile gated, ekspor/hapus akun (UU PDP), cookie banner, PWA, reset password + verifikasi email.
- **2026-12-08:** perbaikan loker hilang, akun pemilik per usaha, lamaran via website + inbox, performa (WAL/index/opcache), hardening server, halaman premium admin, foto usaha (mengganti SIM di UI).
- **Sebelumnya:** MVP portal (3 role, moderasi, premium, OTP WA siap kode, SEO dasar, legal, axe 0 pelanggaran).

---

## 🗳️ Repositori (dua remote — selalu kirim keduanya)

| Remote | Repo | Fungsi |
|---|---|---|
| `origin` | `diluviumm/loker-umkm-backup` (**private**) | backup, sumber kebenaran |
| `public` | `diluviumm/loker-umkm` (**public**) | repo publik (dibagikan) |
| `upstream` | `2411102441058-blip/pkl` | sumber asli (read-only) |

```bash
./bin/ship.sh   # push origin main && public main
```

---

## 📄 Catatan

Repo publik ini **mirror** — berisi kode, dokumentasi teknis, dan screenshot berbasis **data demo/seeder** (bukan data pengguna nyata). Kredensial, kunci, dan data privat tidak pernah masuk repo (diverifikasi gitleaks di CI). Proyek PKL — Program Studi Teknik Informatika, UMKT Samarinda, 2026.
