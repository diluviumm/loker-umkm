<?php

namespace App\Services;

use App\Models\JobListing;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * F17: rekomendasi loker untuk pelamar — scoring heuristik transparan
 * (bukan ML): kota sama +3, kategori dari riwayat lamaran/simpan +2,
 * kata kunci skill muncul di posisi/deskripsi +1 (maks 3), premium +0.5,
 * tayang ≤7 hari +0.25. Loker yang sudah dilamar/disimpan dikecualikan.
 */
class Recommender
{
    public function forUser(User $user, int $limit = 6): Collection
    {
        $profile = $user->seekerProfile;

        $appliedIds = $user->applications()->pluck('job_listing_id')->all();
        $savedIds   = $user->savedJobs()->pluck('job_listings.id')->all();

        $exclude = array_unique(array_merge($appliedIds, $savedIds));

        // Afiniasi kategori: kategori dari loker yang pernah dilamar/disimpan.
        $catAffinity = JobListing::whereIn('id', $exclude)->pluck('category_id')->filter()->unique()->all();

        $city = mb_strtolower(trim((string) ($profile->city ?? '')));

        $skills = collect(preg_split('/[,\n;]+/u', (string) ($profile->skills ?? '')))
            ->map(fn ($s) => mb_strtolower(trim($s)))
            ->filter(fn ($s) => mb_strlen($s) >= 3)
            ->unique()
            ->values()
            ->all();

        $candidates = JobListing::aktif()
            ->with(['category', 'user:id,phone_verified_at', 'businessProfile:id,nama_usaha,public_slug,kyc_status'])
            ->when($exclude, fn ($q) => $q->whereNotIn('id', $exclude))
            ->get();

        $scored = $candidates->map(function (JobListing $job) use ($city, $skills, $catAffinity) {
            $score = 0.0;

            if ($city !== '' && mb_strtolower((string) $job->lokasi) === $city) {
                $score += 3;
            }

            if ($job->category_id && in_array($job->category_id, $catAffinity)) {
                $score += 2;
            }

            $text = mb_strtolower($job->posisi . ' ' . $job->deskripsi);
            $hits = 0;

            foreach ($skills as $skill) {
                if (str_contains($text, $skill)) {
                    $hits++;
                }
            }

            $score += min($hits, 3);

            if ($job->is_premium) {
                $score += 0.5;
            }

            if ($job->approved_at && $job->approved_at->gt(now()->subDays(7))) {
                $score += 0.25;
            }

            $job->recommendation_score = $score;

            return $job;
        });

        $recommended = $scored->sortByDesc('recommendation_score')->take($limit);

        // Bila kandidat sedikit, genapkan dengan loker populer (views terbanyak).
        if ($recommended->count() < $limit) {
            $filler = JobListing::aktif()
                ->with(['category', 'user:id,phone_verified_at', 'businessProfile:id,nama_usaha,public_slug,kyc_status'])
                ->when($exclude, fn ($q) => $q->whereNotIn('id', $exclude))
                ->whereNotIn('id', $recommended->pluck('id'))
                ->orderByDesc('views_count')
                ->take($limit - $recommended->count())
                ->get();

            $recommended = $recommended->concat($filler);
        }

        return $recommended->values();
    }
}
