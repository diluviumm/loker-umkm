# Backup & Restore — Info Loker UMKM

## Skema backup (sejak batch 2026-12-09, TERENKRIPTSI)

| Item | Nilai |
|---|---|
| Script | `/home/mael/scripts/backup-loker.sh` (dilu) |
| Jadwal | cron `20 3 * * *` (harian) |
| Lokasi | `/home/mael/backups/loker/` |
| Isi | `db-<stamp>.sqlite.enc` (online backup SQLite) + `docs-<stamp>.tar.gz.enc` (seluruh `storage/app/private`) |
| Enkripsi | openssl AES-256-CBC + PBKDF2 + salt, pass-phrase dari file kunci |
| Kunci | `/home/mael/.loker-backup-key` (mode 600) — **JANGAN** masuk git/backup publik |
| Retensi | 14 hari (pruning otomatis di script) |
| Verifikasi mingguan | `php artisan loker:verify-backup` (jadwal Sunday 04:30 via scheduler) — dekripsi + `PRAGMA integrity_check` + hitung tabel |
| Offsite interim | laptop menarik backup terenkripsi tiap malam via tailscale (cron `~/scripts/loker-offsite-pull.sh`) |
| Offsite permanen | **MENUNGGU KEPUTUSAN MAEL** (rclone/GDrive belum dikonfigurasi di dilu) — lihat PDF handover |

## Restore database (bencana)

```bash
# 1. Salin backup terbaru dari server/laptop
scp dilu:/home/mael/backups/loker/db-<stamp>.sqlite.enc /tmp/

# 2. Dekripsi (butuh kunci di server dilu)
ssh dilu 'openssl enc -d -aes-256-cbc -pbkdf2 -pass file:/home/mael/.loker-backup-key -in /tmp/db-<stamp>.sqlite.enc -out /tmp/db-restored.sqlite'

# 3. Integrity check
sqlite3 /tmp/db-restored.sqlite 'PRAGMA integrity_check;'   # harus: ok

# 4. Hentikan penulisan & tukar (di dilu, sebagai mael + sudo bila perlu)
ssh dilu 'sudo systemctl stop php8.5-fpm'
ssh dilu 'cp /srv/loker-umkm/database/database.sqlite /srv/loker-umkm/database/database.sqlite.old-$(date +%s)'
ssh dilu 'cp /tmp/db-restored.sqlite /srv/loker-umkm/database/database.sqlite && sudo chgrp www-data /srv/loker-umkm/database/database.sqlite && sudo chmod 660 /srv/loker-umkm/database/database.sqlite'
ssh dilu 'sudo systemctl start php8.5-fpm && cd /srv/loker-umkm && php artisan migrate:status'

# 5. Verifikasi situs
curl -s -o /dev/null -w '%{http_code}\n' -H 'Host: loker.naygars.site' http://127.0.0.1/
```

## Restore dokumen privat

```bash
scp dilu:/home/mael/backups/loker/docs-<stamp>.tar.gz.enc /tmp/
ssh dilu 'openssl enc -d -aes-256-cbc -pbkdf2 -pass file:/home/mael/.loker-backup-key -in /tmp/docs-<stamp>.tar.gz.enc -out /tmp/docs.tar.gz'
ssh dilu 'sudo tar -xzf /tmp/docs.tar.gz -C /srv/loker-umkm/storage/app/ && sudo chgrp -R www-data /srv/loker-umkm/storage/app/private && sudo chmod -R 770 /srv/loker-umkm/storage/app/private'
```

Catatan: dokumen sejak batch ini **dienkripsi at-rest oleh aplikasi** (DocumentVault, prefix `LOKERENC1`). Isi tar.gz backup sudah berupa ciphertext aplikasi — restore apa adanya ke `storage/app/private` adalah bentuk yang benar. File lama (pra-2026-12-09) sudah dilewati oleh `php artisan loker:encrypt-documents` (idempoten).

## Kunci hilang = backup tidak bisa dibaca

- Simpan salinan `/home/mael/.loker-backup-key` di tempat aman Mael (password manager/vault).
- `APP_KEY` `.env` juga wajib dicadangkan terpisah (enkripsi dokumen at-rest + cookie + cast encrypted memakainya). Tanpa APP_KEY, dokumen privat tidak dapat didekripsi meski backup utuh.

## Drill

`php artisan loker:verify-backup` (mingguan otomatis) = restore drill tanpa mengganggu production: dekripsi → integrity_check → jumlah baris. Hasil dicatat ke log aplikasi.
