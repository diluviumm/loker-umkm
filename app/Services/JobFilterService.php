<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

/**
 * F14: builder filter loker yang dipakai BERGABUNG oleh HomeController,
 * command loker:send-alerts (saved search), dan landing kota/kategori —
 * supaya logika filter tidak duplikan dan selalu konsisten.
 */
class JobFilterService
{
    public const TIPE_OPTIONS = ['Full Time', 'Part Time', 'Freelance', 'Magang'];

    public const TIPE_KERJA_OPTIONS = ['Onsite', 'Hybrid', 'Remote'];

    public const PENDIDIKAN_OPTIONS = ['Tidak Ada', 'SMP', 'SMA', 'SMK', 'D1', 'D2', 'S1', 'S2', 'S3'];

    public const PENGALAMAN_OPTIONS = ['Tidak Perlu', '<1 Tahun', '1-3 Tahun', '>3 Tahun'];

    /**
     * Terapkan filter ke query JobListing (query harus sudah scope aktif).
     */
    public function apply(Builder $query, array $filters): Builder
    {
        // Keyword: posisi / nama usaha / deskripsi (wildcard LIKE di-escape).
        if (filled($filters['q'] ?? null)) {
            $search = addcslashes((string) $filters['q'], '%_\\');

            $query->where(function (Builder $q) use ($search) {
                $q->where('posisi', 'like', "%{$search}%")
                    ->orWhere('nama_usaha', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        // Kategori (slug).
        if (filled($filters['kategori'] ?? null)) {
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', (string) $filters['kategori']));
        }

        // Lokasi (kota/kabupaten, LIKE).
        if (filled($filters['lokasi'] ?? null)) {
            $lok = addcslashes((string) $filters['lokasi'], '%_\\');
            $query->where('lokasi', 'like', "%{$lok}%");
        }

        // Tipe pekerjaan.
        if (filled($filters['tipe'] ?? null) && in_array($filters['tipe'], self::TIPE_OPTIONS, true)) {
            $query->where('tipe_pekerjaan', (string) $filters['tipe']);
        }

        // Mode kerja.
        if (filled($filters['tipe_kerja'] ?? null) && in_array($filters['tipe_kerja'], self::TIPE_KERJA_OPTIONS, true)) {
            $query->where('tipe_kerja', (string) $filters['tipe_kerja']);
        }

        // Pendidikan minimal.
        if (filled($filters['pendidikan'] ?? null) && in_array($filters['pendidikan'], self::PENDIDIKAN_OPTIONS, true)) {
            $query->where('pendidikan', (string) $filters['pendidikan']);
        }

        // Pengalaman.
        if (filled($filters['pengalaman'] ?? null) && in_array($filters['pengalaman'], self::PENGALAMAN_OPTIONS, true)) {
            $query->where('pengalaman', (string) $filters['pengalaman']);
        }

        // Gaji minimum: loker dengan salary_max >= nilai, ATAU gaji negosiasi
        // (salary_max null) tetap ikut agar tidak ada loker yang tersembunyi.
        $salaryMin = (int) ($filters['salary_min'] ?? 0);

        if ($salaryMin > 0) {
            $query->where(function (Builder $q) use ($salaryMin) {
                $q->whereNull('salary_max')
                    ->orWhere('salary_max', '>=', $salaryMin);
            });
        }

        return $query;
    }

    /**
     * Ambil hanya kunci filter yang dikenal dari input request.
     */
    public function sanitize(array $input): array
    {
        $keys = ['q', 'kategori', 'lokasi', 'tipe', 'tipe_kerja', 'pendidikan', 'pengalaman', 'salary_min'];

        return array_intersect_key($input, array_flip($keys));
    }
}
