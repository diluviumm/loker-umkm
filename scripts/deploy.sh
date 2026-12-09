#!/usr/bin/env bash
# Deploy loker-umkm ke server dilu. Jalankan dari root repo: bash scripts/deploy.sh
#
# PENTING:
# 1. rsync menimpa permission folder database/ → wajib re-apply setelah sync,
#    kalau tidak PHP-FPM (www-data) gagal menulis WAL SQLite ("readonly database").
# 2. OPcache validate_timestamps=0 di server → WAJIB reload php-fpm setelah
#    kode berubah, kalau tidak opcache menyajikan file lama (deploy "hijau" palsu).
# 3. vendor/ di-exclude dari rsync → dependencies dipasang di server dari
#    composer.lock (composer sudah terpasang di dilu sejak 2026-12-09).
# 4. Health check /api/health di akhir — deploy dianggap GAGAL bila bukan 200.
set -euo pipefail
cd "$(dirname "$0")/.."

echo "==> [1/6] Snapshot DB server (pre-deploy)"
ssh dilu '/home/mael/scripts/backup-loker.sh >/dev/null 2>&1 && echo "    snapshot ok" || echo "    PERINGATAN: snapshot gagal — lanjut (backup harian 03:20 tetap ada)"'

echo "==> [2/6] rsync kode (tanpa vendor/node_modules/.git/storage/.env/db/cache)"
rsync -a --exclude vendor --exclude node_modules --exclude .git --exclude storage \
  --exclude .env --exclude 'database/*.sqlite' --exclude bootstrap/cache \
  --exclude '.phpunit.result.cache' --exclude '.jspace' ./ dilu:/srv/loker-umkm/

echo "==> [2b/6] cleanup aset build tak direferensi (arsip + hapus — C8)"
ssh dilu 'bash /srv/loker-umkm/scripts/clean-build-server.sh || echo "    cleanup dilewati (gagal / tidak ada yang usang)"'

echo "==> [3/6] composer install + migrate + cache + reload fpm di server"
ssh dilu 'cd /srv/loker-umkm && \
  composer install --no-dev --optimize-autoloader --no-interaction --quiet && \
  php artisan migrate --force && \
  php artisan view:cache && \
  php artisan optimize && \
  sudo systemctl reload php8.5-fpm'

echo "==> [4/6] re-apply izin DB (WAL SQLite)"
ssh dilu 'sudo chgrp www-data /srv/loker-umkm/database && sudo chmod 770 /srv/loker-umkm/database && sudo chmod 660 /srv/loker-umkm/database/database.sqlite'

echo "==> [5/6] health check (via SSH ke server)"
CODE=$(ssh dilu 'curl -s -o /dev/null -w "%{http_code}" --max-time 20 -H "Host: loker.naygars.site" http://127.0.0.1/api/health' 2>/dev/null || true)
CODE=${CODE:-000}
echo "    /api/health → $CODE"
if [ "$CODE" != "200" ]; then
  echo "==> DEPLOY GAGAL: health $CODE. Cek: ssh dilu 'tail -50 /srv/loker-umkm/storage/logs/laravel.log'"
  exit 1
fi

echo "==> [6/6] sweep route publik"
for path in / /faq /sitemap.xml /robots.txt /.well-known/security.txt; do
  C=$(ssh dilu "curl -s -o /dev/null -w '%{http_code}' --max-time 15 -H 'Host: loker.naygars.site' http://127.0.0.1$path" 2>/dev/null || echo 000)
  echo "    $path → $C"
  [ "$C" = "200" ] || { echo "DEPLOY GAGAL: $path bukan 200"; exit 1; }
done

echo "DEPLOY-SELESAI"
