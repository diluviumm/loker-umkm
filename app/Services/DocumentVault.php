<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * F9: enkripsi dokumen sensitif at-rest (selfie+KTP, foto usaha, CV,
 * bukti pembayaran). Konten di-encrypt dengan APP_KEY lalu disimpan di
 * disk local dengan prefix magic "LOKERENC1".
 *
 * File lama (tanpa magic) tetap bisa dibaca masa transisi — jalankan
 * `php artisan loker:encrypt-documents` sekali di server untuk
 * mengenkripsi file yang ada tanpa mengubah path-nya.
 */
class DocumentVault
{
    public const MAGIC = 'LOKERENC1';

    public function encryptBytes(string $raw): string
    {
        if (str_starts_with($raw, self::MAGIC)) {
            return $raw;
        }

        return self::MAGIC . Crypt::encryptString($raw);
    }

    public function decryptBytes(string $stored): string
    {
        if (str_starts_with($stored, self::MAGIC)) {
            return Crypt::decryptString(substr($stored, strlen(self::MAGIC)));
        }

        // Data lama plaintext (masa transisi sebelum encrypt-documents jalan).
        return $stored;
    }

    /**
     * Simpan bytes (mis. hasil ImageSanitizer) terenkripsi di disk local.
     * Path acak tanpa ekstensi. Mengembalikan path relatif.
     */
    public function storeBytes(string $raw, string $folder): string
    {
        $path = trim($folder, '/') . '/' . bin2hex(random_bytes(12));

        Storage::disk('local')->put($path, $this->encryptBytes($raw));

        return $path;
    }

    /**
     * Simpan upload privat terenkripsi. Mengembalikan path relatif disk local.
     */
    public function store(UploadedFile $file, string $folder): string
    {
        $raw = file_get_contents($file->getRealPath());

        if ($raw === false) {
            throw new \RuntimeException('Gagal membaca file upload: ' . $file->getRealPath());
        }

        return $this->storeBytes($raw, $folder);
    }

    /**
     * Baca kembali isi dokumen (terdekripsi). Null bila tidak ada.
     */
    public function read(string $path): ?string
    {
        if (! Storage::disk('local')->exists($path)) {
            return null;
        }

        return $this->decryptBytes(Storage::disk('local')->get($path));
    }

    /**
     * Deteksi MIME dari bytes terdekripsi (fallback ekstensi path).
     */
    public function guessMime(string $path, string $bytes): string
    {
        $guesser = new \Symfony\Component\Mime\MimeTypes();

        $byExt = $guesser->getMimeTypes($path);

        if (! empty($byExt)) {
            return $byExt[0];
        }

        if (function_exists('finfo_buffer')) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->buffer($bytes);
            if ($detected !== false) {
                return $detected;
            }
        }

        return 'application/octet-stream';
    }
}
