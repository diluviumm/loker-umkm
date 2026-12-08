<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;

/**
 * F9: normalisasi gambar saat upload — resize maks 1600px, re-encode JPEG,
 * dan strip SEMUA metadata (EXIF termasuk koordinat GPS kamera) dengan
 * cara encode ulang. Menghasilkan path baru acak (tebakan sulit).
 */
class ImageSanitizer
{
    protected ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new GdDriver());
    }

    /**
     * Simpan gambar privat (disk local). Mengembalikan path relatif.
     */
    public function store(UploadedFile $file, string $folder, int $maxPixels = 1600): string
    {
        return $this->process($file, $folder, $maxPixels, 85, 'local');
    }

    /**
     * Simpan salinan PUBLIK (disk public) untuk halaman profil usaha publik.
     * Lebih kecil (1200px) dan sudah consent owner.
     */
    public function storePublic(UploadedFile $file, string $folder, int $maxPixels = 1200): string
    {
        return $this->process($file, $folder, $maxPixels, 82, 'public');
    }

    /**
     * Encode gambar menjadi bytes JPEG ternormalisasi TANPA menyimpan:
     * resize maks $maxPixels + strip semua metadata (EXIF/GPS).
     */
    public function encodeToBytes(UploadedFile $file, int $maxPixels = 1600, int $quality = 85): string
    {
        // Intervention Image v4: decodePath() membaca file dari disk.
        $image = $this->manager->decodePath($file->getRealPath());

        $image->scaleDown($maxPixels, $maxPixels);

        // strip: true → JPEG ditulis ulang tanpa EXIF/metadata apa pun.
        return (string) $image->encode(new JpegEncoder(quality: $quality, strip: true));
    }

    protected function process(UploadedFile $file, string $folder, int $maxPixels, int $quality, string $disk): string
    {
        $bytes = $this->encodeToBytes($file, $maxPixels, $quality);

        $path = trim($folder, '/') . '/' . bin2hex(random_bytes(12)) . '.jpg';

        Storage::disk($disk)->put($path, $bytes);

        return $path;
    }
}
