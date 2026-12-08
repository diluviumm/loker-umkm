<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobListing;
use Illuminate\Http\Request;

/**
 * F28: API publik read-only (tanpa token, throttle di level route).
 * PRIVASI: nomor WA TIDAK pernah disertakan di feed publik — sama seperti
 * gating di website (hanya pelamar login yang melihat nomor WA).
 */
class JobApiController extends Controller
{
    public function index(Request $request)
    {
        $jobs = JobListing::aktif()
            ->with('category:id,nama,slug')
            ->when($request->filled('q'), function ($q) use ($request) {
                $search = addcslashes((string) $request->string('q'), '%_\\');
                $q->where(fn ($w) => $w->where('posisi', 'like', "%{$search}%")
                    ->orWhere('nama_usaha', 'like', "%{$search}%"));
            })
            ->when($request->filled('lokasi'), fn ($q) => $q->where('lokasi', $request->string('lokasi')))
            ->latest('approved_at')
            ->paginate(min((int) $request->input('per_page', 20), 50));

        // PRIVASI: hanya field publik yang dikirim — nomor WA, path dokumen
        // internal, dan kolom lain TIDAK pernah keluar dari feed.
        $data = $jobs->getCollection()->map(fn ($job) => [
            'posisi'         => $job->posisi,
            'nama_usaha'     => $job->nama_usaha,
            'deskripsi'      => \Illuminate\Support\Str::limit(strip_tags((string) $job->deskripsi), 300),
            'lokasi'         => $job->lokasi,
            'tipe_pekerjaan' => $job->tipe_pekerjaan,
            'tipe_kerja'     => $job->tipe_kerja,
            'gaji'           => $job->gaji,
            'salary_min'     => $job->salary_min,
            'salary_max'     => $job->salary_max,
            'pendidikan'     => $job->pendidikan,
            'pengalaman'     => $job->pengalaman,
            'is_premium'     => $job->is_premium,
            'slug'           => $job->slug,
            'kategori'       => $job->category?->nama,
            'approved_at'    => $job->approved_at,
            'expires_at'     => $job->expires_at,
        ])->all();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $jobs->currentPage(),
                'last_page'    => $jobs->lastPage(),
                'per_page'     => $jobs->perPage(),
                'total'        => $jobs->total(),
            ],
        ]);
    }

    public function show(string $slug)
    {
        $job = JobListing::aktif()
            ->with(['category:id,nama,slug', 'businessProfile:id,nama_usaha,public_slug,kyc_status'])
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'posisi'         => $job->posisi,
                'nama_usaha'     => $job->nama_usaha,
                'deskripsi'      => $job->deskripsi,
                'syarat'         => $job->syarat,
                'lokasi'         => $job->lokasi,
                'tipe_pekerjaan' => $job->tipe_pekerjaan,
                'tipe_kerja'     => $job->tipe_kerja,
                'gaji'           => $job->gaji,
                'salary_min'     => $job->salary_min,
                'salary_max'     => $job->salary_max,
                'pendidikan'     => $job->pendidikan,
                'pengalaman'     => $job->pengalaman,
                'is_premium'     => $job->is_premium,
                'slug'           => $job->slug,
                'approved_at'    => $job->approved_at,
                'expires_at'     => $job->expires_at,
                'kategori'       => $job->category?->nama,
                'profil_usaha'   => $job->businessProfile?->public_slug
                    ? url('/usaha/' . $job->businessProfile->public_slug)
                    : null,
            ],
        ]);
    }
}
