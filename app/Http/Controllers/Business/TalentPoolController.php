<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\SeekerProfile;
use Illuminate\Http\Request;

/**
 * F26: talent pool — employer mencari kandidat.
 * PRIVASI: hanya kandidat yang (a) opt-in job_search_visible, ATAU
 * (b) sudah melamar di loker usaha ini yang bisa ditemukan. Email/nomor WA
 * kandidat TIDAK ditampilkan (kontak lewat inbox lamaran yang sudah ada).
 */
class TalentPoolController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $city = trim((string) $request->input('city', ''));
        $availability = trim((string) $request->input('availability', ''));

        $myProfileIds = $this->accessibleBusinessProfileIds() ?: [0];

        $appliedUserIds = \App\Models\Application::whereHas(
            'job',
            fn ($jobQuery) => $jobQuery->where('user_id', auth()->id())
                ->orWhereIn('business_profile_id', $myProfileIds)
        )->pluck('user_id')->unique();

        $candidates = SeekerProfile::query()
            ->with('user:id,name,photo_path')
            ->whereHas('user', fn ($u) => $u->where('role', 'pelamar'))
            ->where(function ($query) use ($appliedUserIds) {
                $query->where('job_search_visible', true)
                    ->orWhereIn('user_id', $appliedUserIds);
            })
            ->when($q !== '', function ($query) use ($q) {
                $needle = '%' . addcslashes($q, '%_\\') . '%';
                $query->where(function ($sub) use ($needle) {
                    $sub->where('headline', 'like', $needle)
                        ->orWhere('skills', 'like', $needle)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $needle));
                });
            })
            ->when($city !== '', fn ($query) => $query->where('city', 'like', '%' . addcslashes($city, '%_\\') . '%'))
            ->when(in_array($availability, ['segera', '1_minggu', '1_bulan', 'fleksibel'], true),
                fn ($query) => $query->where('availability', $availability))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $kotas = \App\Models\JobListing::query()
            ->select('lokasi')->distinct()->orderBy('lokasi')->pluck('lokasi');

        return view('business.talent-pool', compact('candidates', 'q', 'city', 'availability', 'kotas'));
    }
}
