#!/usr/bin/env bash
# C8 (feedback 3 pandangan, 9 Des 2026): jalankan DI SERVER (dilu).
# Arsipkan + hapus aset build yang tidak direferensi manifest.json Vite.
# Never-delete: semua yang dihapus primero di-tar ke storage/build-archive/.
set -euo pipefail
cd /srv/loker-umkm/public/build

python3 - <<'PYEOF'
import json, os, tarfile, time

manifest = json.load(open('manifest.json'))
refs = set()

def walk(d):
    if isinstance(d, dict):
        for v in d.values():
            if isinstance(v, dict) and 'file' in v:
                refs.add(os.path.basename(v['file']))
            walk(v)
    elif isinstance(d, list):
        for x in d:
            walk(x)

walk(manifest)

adir = 'assets'
if not os.path.isdir(adir):
    print('clean-build: folder assets tidak ada — skip')
    raise SystemExit(0)

unref = sorted(f for f in os.listdir(adir) if f not in refs)
if not unref:
    print('clean-build: tidak ada aset usang')
    raise SystemExit(0)

os.makedirs('/srv/loker-umkm/storage/build-archive', exist_ok=True)
stamp = time.strftime('%Y%m%d-%H%M%S')
tar_path = f'/srv/loker-umkm/storage/build-archive/unreferenced-{stamp}.tar.gz'
with tarfile.open(tar_path, 'w:gz') as tar:
    for f in unref:
        tar.add(os.path.join(adir, f), arcname=f)
os.chmod(tar_path, 0o640)
for f in unref:
    os.remove(os.path.join(adir, f))
print(f'clean-build: {len(unref)} aset diarsipkan ke {tar_path} lalu dihapus')
PYEOF
