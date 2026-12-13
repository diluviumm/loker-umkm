<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\User;

/**
 * Profil ringkas pelamar untuk pemilik usaha.
 *
 * Hanya pelamar yang pernah melamar ke loker usaha ini (owner/staff) yang
 * boleh dilihat. Privasi: email/nomor HP pelamar tidak ditampilkan di sini.
 */
class TalentController extends Controller
{
    public function show(User $user)
    {
        abort_unless($user->isPelamar(), 404);

        $profileIds = $this->accessibleBusinessProfileIds();

        $applications = Application::where('user_id', $user->id)
            ->whereHas('job', fn ($q) => $q
                ->where('user_id', auth()->id())
                ->orWhereIn('business_profile_id', $profileIds ?: [0]))
            ->with('job:id,posisi,nama_usaha,slug')
            ->latest()
            ->get();

        abort_if($applications->isEmpty(), 403, 'Pelamar ini tidak pernah melamar ke loker usaha Anda.');

        return view('business.talent-show', [
            'pelamar'      => $user,
            'seeker'       => $user->seekerProfile,
            'applications' => $applications,
        ]);
    }
}
