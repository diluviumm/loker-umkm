<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * B6 (feedback 3 pandangan, 9 Des 2026): laporan performa per anggota
     * usaha (owner + staff) — loker dipasang, tayangan/klik/lamaran dari
     * job_stat_daily, dan rincian status lamaran pada loker mereka.
     */
    public function staffPerformance()
    {
        $profileIds = $this->accessibleBusinessProfileIds();
        abort_if(empty($profileIds), 403, 'Profil usaha tidak ditemukan.');

        $ownerIds   = \App\Models\BusinessProfile::whereIn('id', $profileIds)->pluck('user_id');
        $memberRows = \App\Models\BusinessMember::whereIn('business_profile_id', $profileIds)
            ->get(['user_id', 'role']);

        $roleOf = [];
        foreach ($ownerIds as $oid) {
            $roleOf[$oid] = 'owner';
        }
        foreach ($memberRows as $row) {
            if (! isset($roleOf[$row->user_id])) {
                $roleOf[$row->user_id] = $row->role;
            }
        }

        $allIds = $ownerIds->merge($memberRows->pluck('user_id'))->unique()->values();

        $jobs = \App\Models\JobListing::whereIn('user_id', $allIds)
            ->get(['id', 'user_id', 'status']);
        $jobIds = $jobs->pluck('id');

        $stats = \App\Models\JobStatDaily::whereIn('job_listing_id', $jobIds)
            ->selectRaw('job_listing_id, SUM(views) AS views, SUM(clicks) AS clicks, SUM(applications) AS applications')
            ->groupBy('job_listing_id')
            ->get()
            ->keyBy('job_listing_id');

        $appsByJob = \App\Models\Application::whereIn('job_listing_id', $jobIds)
            ->selectRaw('job_listing_id, status, COUNT(*) AS n')
            ->groupBy('job_listing_id', 'status')
            ->get()
            ->groupBy('job_listing_id');

        $rows = [];
        foreach ($allIds as $uid) {
            $user = \App\Models\User::find($uid);
            if (! $user) {
                continue;
            }

            $uidJobs = $jobs->where('user_id', $uid);
            $views = $clicks = $appCount = 0;
            $statusCount = ['menunggu' => 0, 'diproses' => 0, 'diterima' => 0, 'ditolak' => 0];

            foreach ($uidJobs as $j) {
                $s = $stats->get($j->id);
                $views   += (int) ($s->views ?? 0);
                $clicks  += (int) ($s->clicks ?? 0);
                foreach ($appsByJob->get($j->id, collect()) as $a) {
                    $appCount += (int) $a->n;
                    if (isset($statusCount[$a->status])) {
                        $statusCount[$a->status] += (int) $a->n;
                    }
                }
            }

            $rows[] = [
                'user'         => $user,
                'role'         => $roleOf[$uid] ?? 'staff',
                'jobs'         => $uidJobs->count(),
                'aktif'        => $uidJobs->where('status', 'aktif')->count(),
                'views'        => $views,
                'clicks'       => $clicks,
                'applications' => $appCount,
                'status'       => $statusCount,
            ];
        }

        return view('business.staff-performance', ['rows' => $rows]);
    }

    public function index()
    {
        $user    = auth()->user();
        $profile = $user->businessProfile;

        // F24: owner melihat loker miliknya + loker usaha tempat ia staff.
        $profileIds = $this->accessibleBusinessProfileIds();

        $jobScope = fn () => \App\Models\JobListing::query()->where(function ($q) use ($user, $profileIds) {
            $q->where('user_id', $user->id);

            if ($profileIds) {
                $q->orWhereIn('business_profile_id', $profileIds);
            }
        });

        $stats = [
            'total'      => $jobScope()->count(),
            'aktif'      => $jobScope()->where('status', 'aktif')->count(),
            'pending'    => $jobScope()->where('status', 'pending')->count(),
            'ditolak'    => $jobScope()->where('status', 'ditolak')->count(),
            'kadaluarsa' => $jobScope()->where('status', 'kadaluarsa')->count(),
            'premium'    => $jobScope()->where('is_premium', true)->count(),
        ];

        $lokers = $jobScope()
            ->with('category')
            ->withCount(['applications', 'applications as accepted_count' => fn ($q) => $q->where('status', 'diterima')])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $unreadNotifications = $user->unreadNotifications()->count();

        // G2 (9 Des): ringkasan pelamar baru — badge Inbox + widget dashboard.
        $appQuery = fn () => \App\Models\Application::whereHas('job', $jobScope);
        $newApplications = $appQuery()->where('status', 'menunggu')->count();
        $latestApps = $appQuery()->with(['user:id,name', 'job:id,posisi'])
            ->latest()->limit(3)->get();

        return view('business.dashboard', compact('user', 'profile', 'lokers', 'stats', 'unreadNotifications', 'newApplications', 'latestApps'));
    }
}
