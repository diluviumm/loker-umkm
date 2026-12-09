<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\JobListing;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * F22: landing page SEO per kota/kabupaten dan per kategori.
 * Render grid loker aktif dengan judul + meta + breadcrumb unik, plus
 * tautan internal antar landing (internal linking untuk SEO).
 */
class LandingController extends Controller
{
    public function kota(Request $request, string $slug)
    {
        $kota = collect(config('wilayah.kota'))
            ->first(fn ($k) => Str::slug($k) === $slug);

        abort_if($kota === null, 404);

        $jobs = JobListing::aktif()
            ->with(['category', 'user:id,phone_verified_at', 'businessProfile:id,nama_usaha,public_slug,kyc_status,foto_publik'])
            ->where('lokasi', $kota)
            ->paginate(12)
            ->withQueryString();

        $kotaLain = collect(config('wilayah.kota'))
            ->reject(fn ($k) => $k === $kota)
            ->map(fn ($k) => ['nama' => $k, 'slug' => Str::slug($k)])
            ->values();

        // A3 (9 Des, upgrade spesifikasi): rata-rata + MEDIAN rentang gaji.
        $salaryRows = JobListing::aktif()
            ->where('lokasi', $kota)
            ->whereNotNull('salary_min')
            ->whereNotNull('salary_max')
            ->get(['salary_min', 'salary_max']);
        $salary = [
            'n'       => $salaryRows->count(),
            'avg_min' => $salaryRows->avg('salary_min'),
            'avg_max' => $salaryRows->avg('salary_max'),
            'med_min' => $salaryRows->median('salary_min'),
            'med_max' => $salaryRows->median('salary_max'),
            'min_min' => $salaryRows->min('salary_min'), // G2 (9 Des): rentang tercatat
            'min_max' => $salaryRows->max('salary_max'),
        ];

        return view('landing.index', [
            'jenis'      => 'kota',
            'judul'      => $kota,
            'slug'       => $slug,
            'jobs'       => $jobs,
            'linksInternal' => $kotaLain->take(15),
            'salary'      => $salary,
            'title'      => 'Lowongan Kerja ' . $kota . ' — UMKM Kalimantan Timur | Info Loker UMKM',
            'description' => 'Kumpulkan lowongan kerja UMKM di ' . $kota . ' Kalimantan Timur. Lamar langsung via WhatsApp, gratis untuk pencari kerja.',
        ]);
    }

    public function kategori(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->firstOrFail();

        $jobs = JobListing::aktif()
            ->with(['category', 'user:id,phone_verified_at', 'businessProfile:id,nama_usaha,public_slug,kyc_status,foto_publik'])
            ->where('category_id', $category->id)
            ->paginate(12)
            ->withQueryString();

        $kategoriLain = Category::where('id', '!=', $category->id)
            ->orderBy('nama')
            ->get()
            ->map(fn ($c) => ['nama' => $c->nama, 'slug' => $c->slug])
            ->values();

        // A3 (9 Des, upgrade spesifikasi): rata-rata + MEDIAN rentang gaji.
        $salaryRows = JobListing::aktif()
            ->where('category_id', $category->id)
            ->whereNotNull('salary_min')
            ->whereNotNull('salary_max')
            ->get(['salary_min', 'salary_max']);
        $salary = [
            'n'       => $salaryRows->count(),
            'avg_min' => $salaryRows->avg('salary_min'),
            'avg_max' => $salaryRows->avg('salary_max'),
            'med_min' => $salaryRows->median('salary_min'),
            'med_max' => $salaryRows->median('salary_max'),
            'min_min' => $salaryRows->min('salary_min'), // G2 (9 Des): rentang tercatat
            'min_max' => $salaryRows->max('salary_max'),
        ];

        return view('landing.index', [
            'jenis'      => 'kategori',
            'judul'      => $category->nama,
            'slug'       => $slug,
            'jobs'       => $jobs,
            'linksInternal' => $kategoriLain->take(15),
            'salary'      => $salary,
            'title'      => 'Lowongan ' . $category->nama . ' — UMKM Kalimantan Timur | Info Loker UMKM',
            'description' => 'Lowongan kerja UMKM bidang ' . $category->nama . ' di seluruh Kalimantan Timur. Lamar langsung via WhatsApp.',
        ]);
    }
}
