<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\JobListing;
use App\Services\Geo;
use App\Services\JobFilterService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $filterService = app(JobFilterService::class);
        $filters = $filterService->sanitize($request->all());

        $query = JobListing::aktif()
            ->with(['category', 'user:id,phone_verified_at', 'businessProfile:id,nama_usaha,public_slug,kyc_status,foto_publik']);

        $filterService->apply($query, $filters);

        // F12: urutan "terdekat" — lat/lng dikirim browser user HANYA saat
        // user menekan tombol lokasi (persetujuan eksplisit; tanpa tracking).
        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;

        if ($lat !== null && $lng !== null && abs($lat) <= 90 && abs($lng) <= 180) {
            $all = Geo::sortByDistance($query->get(), $lat, $lng);
            $page = max(1, (int) $request->input('page', 1));

            $jobs = new LengthAwarePaginator(
                $all->forPage($page, 12)->values(),
                $all->count(),
                12,
                $page,
                ['path' => $request->url()]
            );

            $jobs->appends($request->query());
        } else {
            // Urutan opsional; default tetap urutan tayang yang sudah ada.
            match ($request->string('sort')->toString()) {
                'populer' => $query->orderByDesc('views_count'),
                'lama'    => $query->oldest(),
                default   => null,
            };

            $jobs = $query->paginate(12)->withQueryString();
        }

        // Jumlah loker per kategori harus sama dengan yang benar-benar tayang.
        $categories = Category::withCount(['jobListings' => function ($q) {
            $q->where('status', 'aktif')
                ->where('is_draft', false)
                ->where(function ($qq) {
                    $qq->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                });
        }])->orderBy('nama')->get();

        // G3 (9 Des): strip statistik platform — social proof kuantitatif beranda.
        $platformStats = [
            'jobs'       => JobListing::where('status', 'aktif')->count(),
            'businesses' => \App\Models\BusinessProfile::where('profil_lengkap', true)->count(),
            'cities'     => count(config('wilayah.kota')),
        ];

        return view('home', compact('jobs', 'categories', 'filters', 'platformStats'));
    }
}
