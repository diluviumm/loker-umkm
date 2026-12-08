# Info Loker UMKM

Portal lowongan kerja **khusus UMKM Kalimantan Timur** — pencari kerja melihat loker secara publik, nomor WhatsApp pemilik terbuka setelah membuat akun pelamar (gratis), lamaran bisa via WhatsApp **atau** lewat website (inbox employer + tracking status), premium per-loker dengan verifikasi bukti bayar, dan seluruh operasional dimoderasi admin.

- **Stack:** Laravel **12.76** · PHP **8.5** FPM (server) · Blade · Tailwind (Vite) · Alpine.js · Leaflet (peta OSM) · SQLite (WAL) · Caddy · Cloudflare
- **Live:** <https://loker.naygars.site> (Cloudflare → Caddy `dilu:/srv/loker-umkm`)
- **Repo publik:** `diluviumm/loker-umkm` · **backup privat:** `diluviumm/loker-umkm-backup` · **sumber PKL awal:** `2411102441058-blip/pkl`
- **Dokumen teknis:** [`docs/API.md`](docs/API.md) · [`docs/SCALING.md`](docs/SCALING.md) · [`docs/BACKUP-RESTORE.md`](docs/BACKUP-RESTORE.md) · [`docs/SECURITY-NOTES.md`](docs/SECURITY-NOTES.md)

---

## 1. Peran & kemampuan

| Peran | Kemampuan |
|---|---|
| **Super Admin** | `/admin/login` + **2FA TOTP**; nav admin lengkap: Moderasi loker, Premium (verifikasi bukti + invoice), Pengguna (+verifikasi WA manual + **KYC usaha**), Laporan penipuan, Moderasi ulasan, **Pengaturan Premium** (harga/rekening/kontak), **Audit Log**, Keamanan 2FA |
| **Pemilik Usaha** | Profil usaha (+pin peta, foto publik ber-consent, izin usaha/NIB untuk KYC), pasang loker (draft/template/clone, mode kerja, pendidikan, pengalaman, rentang gaji), edit/tutup/perpanjang/hapus, **inbox pelamar** (ubah status + catatan), **ajukan premium** loker aktif, **pembayaran/invoice PDF** (+bayar otomatis Midtrans bila diaktifkan), **staf** (multi-user), **bulk posting CSV**, **cari kandidat** (talent pool opt-in), **laporan performa** per loker (funnel + tren + CSV/PDF), **webhook** + **API token** (Sanctum) |
| **Pelamar** | Profil kaya (pendidikan, pengalaman, ekspektasi gaji, ketersediaan, portofolio, foto, visibilitas talent pool), CV terenkripsi, lamar via website/WA, **Lamaran Saya** (tracking status), loker tersimpan, **job alerts/saved search**, notifikasi in-app, **review employer** (setelah melamar), **ekspor/hapus akun** (UU PDP) |
| **Tamu/publik** | Cari + filter loker (keyword, kategori, lokasi, tipe, mode kerja, pendidikan, pengalaman, gaji), urut terbaru/populer/terlama/**terdekat** (geolocation atas klik user), detail loker (peta + jarak + rating usaha + lapor lowongan + bagikan WA/Telegram/LinkedIn/salin), **profil usaha publik** (`/usaha/{slug}`), landing SEO `/kota/{slug}` & `/kategori/{slug}`, FAQ, sitemap, JSON-LD JobPosting |

Alur loker: posting → `pending` (review admin; **draft** tidak masuk antrean) → `aktif` 30 hari (premium di atas) → `kadaluarsa` otomatis (`loker:check-expired` harian). Edit loker aktif → kembali `pending` (re-review).

## 2. Menjalankan lokal

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed     # data demo lokal
php artisan storage:link
npm run build                        # WAJIB: aset via @vite
php artisan serve                    # http://127.0.0.1:8000
```

Kredensial demo lokal: seeder membuat `admin@loker.com` (password dari `ADMIN_PASSWORD` .env), `umkm@loker.com` & `pelamar@loker.com` (`DEMO_OWNER_PASSWORD`/`DEMO_SEEKER_PASSWORD`, default `password123` di lokal). **Produksi:** kredensial hanya di `/home/mael/loker-demo-credentials.txt` (server, mode 600) — jangan pernah dicantumkan di repo/dokumen publik.

Fitur yang butuh layanan eksternal (gated — tanpa kunci, alur manual tetap jalan):

| Env | Fitur | Tanpa nilai |
|---|---|---|
| `FONNTE_TOKEN` | OTP login WA + notifikasi WA | OTP log-only (lokal), notifikasi WA nonaktif |
| `MAIL_*` (SMTP) | email reset/verifikasi/status | `MAIL_MAILER=log` |
| `TURNSTILE_SITE_KEY*** + `TURNSTILE_SECRET_KEY` | captcha login/daftar/lapor/bulk | form tanpa widget |
| `MIDTRANS_SERVER_KEY` + `MIDTRANS_CLIENT_KEY` (+`MIDTRANS_PRODUCTION`) | bayar otomatis premium | transfer manual + bukti |
| `PREMIUM_PRICE` / pengaturan admin | harga & rekening premium | admin atur di `/admin/pengaturan-premium` |

## 3. Penjadwalan (scheduler Laravel, cron `schedule:run` per menit)

| Job | Jadwal | Fungsi |
|---|---|---|
| `loker:check-expired` | harian | kadaluarsa 30 hari |
| `documents:prune` | bulanan tgl 1 03:15 | retensi dokumen privat (365 hari; `--force` bila `DOCUMENT_RETENTION_ENFORCE=true`) |
| `loker:send-alerts` | per jam | job alerts saved search (notifikasi in-app/email/WA) |
| `queue:work --stop-when-empty` | 5 menit | proses queue database (webhook, notifikasi, mail) — set `QUEUE_CONNECTION=database` |
| `loker:verify-backup` | Minggu 04:30 | restore drill: dekripsi backup + integrity check |

Backup harian **terenkripsi** (openssl AES-256-CBC + PBKDF2, kunci `/home/mael/.loker-backup-key` mode 600) → `~/backups/loker/`, retensi 14 hari. Detail restore: [`docs/BACKUP-RESTORE.md`](docs/BACKUP-RESTORE.md). Dokumen privat dienkripsi at-rest oleh aplikasi (`DocumentVault`, prefix `LOKERENC1`); migrasi file lama: `php artisan loker:encrypt-documents` (idempoten).

## 4. Testing & CI

```bash
php artisan test    # 154 test / 630 assertion (hijau per batch 2026-12-09)
```

Cakupan termasuk: gating privasi (nomor WA tamu/pelamar, feed API tanpa WA), role/IDOR, CSRF, aturan premium (bukti bayar), enkripsi dokumen + EXIF strip, 2FA + backup codes, audit log, throttle, SSR-guard webhook, signature HMAC webhook, KYC, draft/template/bulk, talent pool opt-in, reset password + verifikasi email, ekspor/hapus akun (UU PDP), CSP header, dan alur lamaran→inbox→status→notifikasi.

CI: `.github/workflows/ci.yml` — test + build assets pada tiap push/PR ke `main`.

## 5. Deployment produksi

```bash
bash scripts/deploy.sh
```

Urutan: snapshot DB → rsync (tanpa vendor/.env/storage/db/cache) → `composer install --no-dev` + `migrate --force` + `view:cache` + `optimize` + **reload php8.5-fpm** (opcache `validate_timestamps=0`) → re-apply izin `www-data` → health check `/api/health` → sweep route publik. Gagal di mana pun = exit non-zero.

Server `dilu` (Ubuntu 26.04): Caddy vhost `http://loker.naygars.site` → `php_fastcgi unix//run/php/php8.5-fpm.sock`; Cloudflare di depan (HTTPS/WAF); `TrustProxies` dibatasi loopback/tailscale; `APP_DEBUG=false`; `SESSION_SECURE_COOKIE=true`.

## 6. Keamanan (ringkas — detail: [`docs/SECURITY-NOTES.md`](docs/SECURITY-NOTES.md))

CSP ketat (self-host font/ikon, tanpa CDN; `unsafe-eval` hanya karena Alpine — dikompensasi tanpa skrip inline/eksternal), HSTS preload, COOP/CORP, Permissions-Policy `geolocation=(self)`, rate limiting di semua form sensitif, 2FA admin + backup codes, audit log append-only, dokumen terenkripsi at-rest + EXIF dibuang, webhook SSR-guard, privasi data sesuai UU PDP 27/2022 (ekspor/hapus mandiri, talent pool opt-in, disclosure cookie/banner consent), `composer audit` 0 advisory.

## 7. Repositori (dua remote — selalu kirim keduanya)

| Remote | Repo | Fungsi |
|---|---|---|
| `origin` | `diluviumm/loker-umkm-backup` (**private**) | backup, sumber kebenaran |
| `public` | `diluviumm/loker-umkm` (**public**) | repo publik (tanpa mention AI/Hermes) |
| `upstream` | `2411102441058-blip/pkl` | sumber asli (read-only) |

```bash
./bin/ship.sh   # push origin main && public main
```

## 8. Riwayat

- **2026-12-09 (batch F1–F39):** upgrade Laravel 12.70→12.76 (31 advisory → 0), PHP server 8.3→8.5 (pemulihan upgrade OS Ubuntu 24.04→26.04), 2FA admin, audit log, CSP + self-host assets, enkripsi dokumen at-rest + EXIF strip, GPS/peta/jarak, filter lengkap, landing SEO + JSON-LD, profil usaha publik + KYC, laporan/review/moderasi, job alerts, notifikasi (in-app/email/WA-gated), multi-user staff, template/draft/clone, bulk CSV, talent pool, webhook + API Sanctum, laporan performa CSV/PDF, invoice premium + Midtrans gated, Turnstile gated, ekspor/hapus akun (UU PDP), cookie banner, PWA, reset password + verifikasi email, 154 test.
- **2026-12-08:** perbaikan loker hilang, akun pemilik per usaha, lamaran via website + inbox, performa (WAL/index/opcache), hardening server, halaman premium admin, foto usaha (mengganti SIM di UI).
- **Sebelumnya:** MVP portal (3 role, moderasi, premium, OTP WA siap kode, SEO dasar, legal, axe 0 pelanggaran).
