# API — Info Loker UMKM

Dasar: `https://loker.naygars.site/api` · Versi: 1 (Des 2026) · Autentikasi: **Sanctum Bearer token** (kecuali endpoint publik).

> Riwayat: `routes/api.php` sempat kosong karena CVE TokenGuard Laravel 10 (CVE-2026-114509). Sejak upgrade ke **Laravel 12.76** permukaan API dibuka kembali dengan design ketat: feed publik TANPA nomor WA, endpoint usaha ter-token & terbatas milik sendiri.

## Publik (tanpa token, throttle 60/menit)

### `GET /api/health`
Probe monitoring (F33). Respons: `status`, `app`, `env`, `time`, `php`, `laravel`, `database`, `queue_pending`, `disk_free_mb`.

### `GET /api/loker`
Feed loker aktif (bukan draft, belum kedaluwarsa). Query: `q` (posisi/usaha), `lokasi`, `per_page` (maks 50).

```json
{
  "data": [
    {
      "posisi": "Barista",
      "nama_usaha": "Kopi Sejahtera",
      "deskripsi": "…(dipotong 300 karakter)…",
      "lokasi": "Samarinda",
      "tipe_pekerjaan": "Full Time",
      "tipe_kerja": "Onsite",
      "gaji": "Rp 3 jt",
      "salary_min": 2500000,
      "salary_max": 3500000,
      "pendidikan": "SMA",
      "pengalaman": "1-3 Tahun",
      "is_premium": false,
      "slug": "barista-kopi-sejahtera-abc123",
      "kategori": "Kuliner & F&B",
      "approved_at": "2026-12-09T00:00:00+08:00",
      "expires_at": "2027-01-09T00:00:00+08:00"
    }
  ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 20, "total": 1 }
}
```

**PRIVASI:** `nomor_wa` TIDAK PERNAH dikirim di API publik (sama seperti gating di website — nomor WA hanya untuk pelamar login).

### `GET /api/loker/{slug}`
Detail satu loker aktif (field sama + `profil_usaha` URL publik bila ada). 404 untuk pending/ditolak/kadaluarsa.

## Terautentikasi (Bearer token, dibuat owner di `/usaha/api-token`)

### `GET /api/me`
Profil token: id, name, email, role, phone_verified, created_at.

### `GET /api/usaha/loker`
Loker milik usaha token (owner ATAU staff dari business yang sama): id, posisi, slug, status, is_premium, lokasi, tipe, gaji, views, clicks, lamaran (jumlah), expires_at, created_at. Query: `per_page` (maks 50).

### `GET /api/usaha/lamaran`
Lamaran masuk ke loker usaha token: id, status, posisi, pelamar, headline, kota, pesan, catatan, created_at, reviewed_at. Query: `per_page` (maks 50).

## Cara pakai

```bash
# 1. Buat token: dashboard owner → Tools → API Token → "Buat Token"
#    (token ditampilkan SEKALI; abilities: loker:read, lamaran:read)

# 2. Panggil:
curl -H "Authorization: Bearer ***" \
  https://loker.naygars.site/api/usaha/loker

# 3. Cabut token kapan saja dari halaman yang sama.
```

## Webhook (keluar, F28)

Owner mendaftarkan endpoint di `/usaha/webhook`. Event: `application.created`, `application.status_changed`, `job.approved`, `job.rejected`.

- Header: `X-Webhook-Signature: sha256=<HMAC-SHA256(body, secret)>`, `X-Webhook-Event: <event>`, `User-Agent: LokerUMKM-Webhooks/1.0`.
- Body: `{"event": "...", "sent_at": "...", "data": {...}}`.
- Verifikasi di sisi penerima:
  ```js
  const crypto = require('crypto');
  const sig = 'sha256=' + crypto.createHmac('sha256', SECRET).update(rawBody).digest('hex');
  if (sig !== req.headers['x-webhook-signature']) return res.sendStatus(403);
  ```
- Retry: 3× (60 dtk / 5 mnt / 15 mnt). Hasil tiap kirim tercatat di `/usaha/webhook` (tabel deliveries).
- **SSR-guard:** URL harus publik (host resolve ke IP publik, port 80/443/8080/8443) — URL privat/internal ditolak saat daftar & saat kirim.

## Rate limit

| Endpoint | Limit |
|---|---|
| Feed publik + health | 60/menit (per IP/user) |
| auth:sanctum | 60/menit (group api) |
