# Scaling & Performa — Info Loker UMKM

Dokumen ini mencatat keputusan skala yang SENGAJA diambil untuk proyek PKL + jalur upgrade bila trafik tumbuh.

## Kondisi saat ini (des 2026, pasca batch F1–F39)

| Lapis | Pilihan | Alasan |
|---|---|---|
| Database | **SQLite (WAL mode)** + 6 indexQuery panas | Trafik portal UMKM rendah-menengah; WAL.allow concurrency read+1 write; zero-ops vs Postgres |
| Cache | file (64MB) + OPcache 192MB/20000 file | Cukup; tidak perlu Redis sebelum multi-node |
| Queue | **database driver** (`QUEUE_CONNECTION=database`) | Webhook + notifikasi + mail antre; diproses `queue:work --stop-when-empty --max-time=240` tiap 5 menit via scheduler — tanpa supervisor |
| Web server | Caddy (encode zstd/gzip, Cache-Control immutable `/build/*`) | Static assets tidak membebani origin |
| Edge | Cloudflare (proxy + tunnel) | DDoS/TLS/WAF di edge |
| App | Laravel 12.76 + PHP 8.5-FPM, config/route/view cache via `artisan optimize` | — |

## Yang sudah dioptimasi (batch 2026-12-09)

1. **Eager loading** di semua query kartu loker (home, rekomendasi, landing, profil publik): `category`, `user:id,phone_verified_at`, `businessProfile:id,...` — mencegah N+1.
2. **Index** untuk filter baru: `tipe_kerja`, `(salary_min,salary_max)`, `(is_draft,status)`.
3. **job_stat_daily** agregat harian — laporan performa tidak memindai event mentah.
4. **Asset self-host** (fontsource + FontAwesome via Vite, hashed, immutable cache) — tidak ada roundtrip CDN; CSP ketat dimungkinkan.
5. **Service worker PWA** — build assets cache-first, halaman publik network-first; area auth/dokumen TIDAK pernah di-cache.
6. **ImageSanitizer** — upload gambar di-resize ≤1600px + re-encode JPEG: byte lebih kecil, EXIF (GPS!) dibuang.
7. OPcache `validate_timestamps=0` → **deploy wajib reload php-fpm** (sudah ada di `scripts/deploy.sh`).

## Jalur upgrade bila trafik tumbuh (urutan)

1. **Redis**: `CACHE_DRIVER=redis`, `SESSION_DRIVER=redis`, queue redis — perlu instance Redis di dilu/vium.
2. **Supervisor untuk queue**: ganti cron `queue:work --stop-when-empty` dengan `queue:work` daemon (restart otomatis).
3. **PostgreSQL/MySQL**: migration path — dump SQLite → `pgloader`/skema Eloquent → ganti `DB_CONNECTION` di `.env` → `migrate --force` → verifikasi. Skema sudah portabel (tanpa fitur spesifik SQLite).
4. **Multi-node**: session/cache/queue di Redis wajib dulu; storage dokumen pindah S3-compatible (MinIO di vium).
5. **CDN assets**: sudah efektif via Cloudflare; pertimbangkan Cloudflare APO untuk HTML.

## Ambang praktis

- <50k view/bulan: stack sekarang lebih dari cukup (origin ~9ms, sudah terukur 8 Des).
- 50k–500k: Redis + Postgres.
- >500k: baca-dominan → read replica + cache halaman beranda penuh.
