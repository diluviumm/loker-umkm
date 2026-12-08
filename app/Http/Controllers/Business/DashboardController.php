<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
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
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $unreadNotifications = $user->unreadNotifications()->count();

        return view('business.dashboard', compact('user', 'profile', 'lokers', 'stats', 'unreadNotifications'));
    }
}
