#!/usr/bin/env bash
# Deploy loker-umkm ke server dilu. Jalankan dari root repo: bash scripts/deploy.sh
# PENTING: rsync menimpa permission folder database/ → wajib re-apply setelah sync,
# kalau tidak PHP-FPM (www-data) gagal menulis WAL SQLite ("readonly database").
set -euo pipefail
cd "$(dirname "$0")/.."

rsync -a --exclude vendor --exclude node_modules --exclude .git --exclude storage \
  --exclude .env --exclude 'database/*.sqlite' --exclude bootstrap/cache \
  --exclude '.phpunit.result.cache' ./ dilu:/srv/loker-umkm/

ssh dilu 'cd /srv/loker-umkm && php artisan migrate --force && php artisan optimize'

# Re-apply izin DB (butuh sudo bila mael bukan anggota grup www-data).
ssh dilu 'sudo chgrp www-data /srv/loker-umkm/database && sudo chmod 770 /srv/loker-umkm/database && sudo chmod 660 /srv/loker-umkm/database/database.sqlite'

echo "DEPLOY-SELESAI"
