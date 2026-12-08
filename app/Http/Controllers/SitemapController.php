<?php

namespace App\Http\Controllers;

use App\Models\JobListing;

class SitemapController extends Controller
{
    public function __invoke()
    {
        $jobs = JobListing::aktif()
            ->latest('approved_at')
            ->get(['slug', 'updated_at']);

        // F13: profil usaha publik yang sudah punya slug.
        $profiles = \App\Models\BusinessProfile::whereNotNull('public_slug')
            ->where('profil_lengkap', true)
            ->get(['public_slug', 'updated_at']);

        // F22: landing kota/kabupaten.
        $kota = collect(config('wilayah.kota'))
            ->map(fn ($k) => ['slug' => \Illuminate\Support\Str::slug($k), 'updated_at' => now()])
            ->values();

        // F22: landing kategori.
        $kategori = \App\Models\Category::pluck('slug')->map(fn ($slug) => [
            'slug' => $slug,
            'updated_at' => now(),
        ])->values();

        return response()
            ->view('sitemap', compact('jobs', 'profiles', 'kota', 'kategori'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
