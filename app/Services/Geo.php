<?php

namespace App\Services;

/**
 * F12: perhitungan jarak haversine (km) untuk sorting "terdekat" dan
 * display jarak di detail loker. Murni matematis — tanpa layanan eksternal.
 */
class Geo
{
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0088;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadiusKm * $c, 1);
    }

    /**
     * Urutkan koleksi loker ber-koordinat berdasarkan jarak dari titik
     * pengguna (lat,lng). Loker tanpa koordinat didorong ke akhir.
     *
     * @param  iterable<\App\Models\JobListing>  $jobs
     * @return \Illuminate\Support\Collection<int, \App\Models\JobListing>
     */
    public static function sortByDistance(iterable $jobs, float $lat, float $lng)
    {
        return collect($jobs)
            ->map(function ($job) use ($lat, $lng) {
                $job->distance_km = $job->hasGeo()
                    ? self::distanceKm($lat, $lng, (float) $job->latitude, (float) $job->longitude)
                    : PHP_INT_MAX;

                return $job;
            })
            ->sortBy(fn ($job) => $job->distance_km)
            ->values();
    }
}
