<?php

namespace App\Console\Commands;

use App\Services\DocumentVault;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * F9: enkripsi file dokumen lama in-place (tanpa mengubah path di DB).
 * Idempoten — file yang sudah punya magic LOKERENC1 dilewati.
 * Jalankan sekali di server setelah deploy: php artisan loker:encrypt-documents
 */
class EncryptLegacyDocuments extends Command
{
    protected $signature = 'loker:encrypt-documents {--dry-run : Hanya hitung, jangan tulis}';

    protected $description = 'Enkripsi dokumen privat lama (selfie+KTP, foto usaha, CV, bukti bayar) di disk local';

    public function handle(DocumentVault $vault): int
    {
        $root = Storage::disk('local')->path('private');

        if (! is_dir($root)) {
            $this->warn('Folder private tidak ada: ' . $root);

            return self::SUCCESS;
        }

        $encrypted = 0;
        $skipped = 0;
        $failed = 0;

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            if (! $file->isFile()) {
                continue;
            }

            // File tidak terbaca (permission) → lewati dengan warning, JANGAN
            // gagalkan seluruh proses (satu file bermasalah ≠ backup gagal).
            if (! $file->isReadable()) {
                $skipped++;
                $this->warn('Dilewati (tidak terbaca): ' . $file->getPathname());
                continue;
            }

            $path = $file->getPathname();
            $raw = @file_get_contents($path);

            if ($raw === false) {
                $skipped++;
                continue;
            }

            if (str_starts_with($raw, DocumentVault::MAGIC)) {
                $skipped++;
                continue;
            }

            if ($this->option('dry-run')) {
                $encrypted++;
                continue;
            }

            $enc = $vault->encryptBytes($raw);

            if (file_put_contents($path, $enc) !== false) {
                $encrypted++;
            } else {
                $failed++;
            }
        }

        $this->info("Dokumen: {$encrypted} " . ($this->option('dry-run') ? 'akan dienkripsi (dry-run)' : 'dienkripsi') . " · {$skipped} dilewati (tidak terbaca/sudah enkripsi) · {$failed} gagal tulis");

        // Gagal TULIS = masalah nyata (exit 1). Dilewati karena permission =
        // warning operasional (tangani dengan chgrp/chown), bukan kegagalan.
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
