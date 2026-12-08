<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * F28: endpoint API terautentikasi (Sanctum token, ability loker:read /
 * lamaran:read). Data dibatasi milik usaha token itu sendiri.
 */
class BusinessApiController extends Controller
{
    public function jobs(Request $request)
    {
        $profileIds = $request->user()->staffBusinesses()->pluck('business_profiles.id')->all();
        $ownProfile = $request->user()->businessProfile?->id;

        $jobs = \App\Models\JobListing::query()
            ->where('user_id', $request->user()->id)
            ->when($profileIds || $ownProfile, fn ($q) => $q->orWhereIn('business_profile_id', array_filter([$ownProfile, ...$profileIds]) ?: [0]))
            ->with('category:id,nama')
            ->latest()
            ->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => $jobs->getCollection()->map(fn ($job) => [
                'id'          => $job->id,
                'posisi'      => $job->posisi,
                'slug'        => $job->slug,
                'status'      => $job->status,
                'is_premium'  => $job->is_premium,
                'lokasi'      => $job->lokasi,
                'tipe'        => $job->tipe_pekerjaan,
                'gaji'        => $job->gaji,
                'views'       => $job->views_count,
                'clicks'      => $job->clicks_count,
                'lamaran'     => $job->applications()->count(),
                'expires_at'  => $job->expires_at,
                'created_at'  => $job->created_at,
            ]),
            'meta' => [
                'current_page' => $jobs->currentPage(),
                'last_page'    => $jobs->lastPage(),
                'total'        => $jobs->total(),
            ],
        ]);
    }

    public function applications(Request $request)
    {
        $profileIds = $request->user()->staffBusinesses()->pluck('business_profiles.id')->all();

        $applications = \App\Models\Application::with(['job:id,posisi,user:id,name', 'user.seekerProfile:id,user_id,headline,city,skills'])
            ->whereHas('job', fn ($q) => $q->where('user_id', $request->user()->id)
                ->orWhereIn('business_profile_id', $profileIds ?: [0]))
            ->latest()
            ->paginate(min((int) $request->input('per_page', 20), 50));

        return response()->json([
            'data' => $applications->getCollection()->map(fn ($app) => [
                'id'         => $app->id,
                'status'     => $app->status,
                'posisi'     => $app->job?->posisi,
                'pelamar'    => $app->user?->name,
                'headline'   => $app->user?->seekerProfile?->headline,
                'kota'       => $app->user?->seekerProfile?->city,
                'pesan'      => $app->pesan,
                'catatan'    => $app->catatan_employer,
                'created_at' => $app->created_at,
                'reviewed_at' => $app->reviewed_at,
            ]),
            'meta' => [
                'current_page' => $applications->currentPage(),
                'last_page'    => $applications->lastPage(),
                'total'        => $applications->total(),
            ],
        ]);
    }
}
