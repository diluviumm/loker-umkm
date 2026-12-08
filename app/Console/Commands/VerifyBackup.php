<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * F34: restore drill — verifikasi backup terbaru bisa didekripsi &
 * database-nya integrity. Dijadwalkan mingguan. Backup terenkripsi
 * openssl (aes-256-cbc, pbkdf2) dengan kunci di file 600.
 */
class VerifyBackup extends Command
{
    protected $signature = 'loker:verify-backup';

    protected $description = 'Uji dekripsi + integritas backup loker terbaru (restore drill)';

    public function handle(): int
    {
        $dir = config('loker.backup.dir');
        $keyFile = config('loker.backup.key_file');

        if (! is_dir($dir)) {
            $this->error("Folder backup tidak ditemukan: {$dir}");

            return self::FAILURE;
        }

        $files = glob(rtrim($dir, '/') . '/db-*.sqlite*') ?: [];

        if (! $files) {
            $this->error('Tidak ada file backup database.');

            return self::FAILURE;
        }

        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        $latest = $files[0];
        $isEnc = str_ends_with($latest, '.enc');

        $target = $latest;
        $tmp = null;

        if ($isEnc) {
            if (! is_readable($keyFile)) {
                $this->error("Kunci backup tidak terbaca: {$keyFile}");

                return self::FAILURE;
            }

            $tmp = tempnam(sys_get_temp_dir(), 'lokerbak');
            $cmd = sprintf(
                'openssl enc -d -aes-256-cbc -pbkdf2 -pass file:%s -in %s -out %s',
                escapeshellarg($keyFile),
                escapeshellarg($latest),
                escapeshellarg($tmp)
            );

            exec($cmd, $out, $rc);

            if ($rc !== 0) {
                @unlink($tmp);
                $this->error('Gagal didekripsi (kunci salah / file rusak).');
                Log::error('loker:verify-backup gagal dekripsi', ['file' => $latest]);

                return self::FAILURE;
            }

            $target = $tmp;
        }

        try {
            $pdo = new \PDO('sqlite:' . $target);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);

            $check = $pdo->query('PRAGMA integrity_check')->fetchColumn();

            if ($check !== 'ok') {
                $this->error('Integrity check GAGAL: ' . $check);
                Log::error('loker:verify-backup integrity gagal', ['file' => $latest, 'check' => $check]);

                return self::FAILURE;
            }

            $tables = [
                'users'        => $pdo->query('select count(*) from users')->fetchColumn(),
                'job_listings' => $pdo->query('select count(*) from job_listings')->fetchColumn(),
                'applications' => $pdo->query('select count(*) from applications')->fetchColumn(),
            ];

            $this->info('Backup OK: ' . basename($latest) . ($isEnc ? ' (terenkripsi)' : ' (plaintext)'));
            $this->line('  integrity: ok · users=' . $tables['users'] . ' · job_listings=' . $tables['job_listings'] . ' · applications=' . $tables['applications']);

            Log::info('loker:verify-backup OK', ['file' => $latest] + $tables);

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Gagal membuka database backup: ' . $e->getMessage());
            Log::error('loker:verify-backup gagal', ['file' => $latest, 'error' => $e->getMessage()]);

            return self::FAILURE;
        } finally {
            if ($tmp && is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }
}
