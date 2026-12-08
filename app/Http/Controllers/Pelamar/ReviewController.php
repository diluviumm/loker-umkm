<?php

namespace App\Http\Controllers\Pelamar;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\EmployerReview;
use Illuminate\Http\Request;

/**
 * F19: pelamar memberi review usaha tempat ia pernah melamar.
 * Eligibility: punya minimal 1 application ke loker usaha itu.
 * Satu review per usaha; tayang setelah moderasi admin.
 */
class ReviewController extends Controller
{
    public function store(Request $request, BusinessProfile $business)
    {
        $user = auth()->user();

        $eligible = $user->applications()
            ->whereHas('job', function ($q) use ($business, $user) {
                $q->where(function ($qq) use ($business, $user) {
                    $qq->where('business_profile_id', $business->id)
                        ->orWhere('user_id', $business->user_id);
                });
            })
            ->exists();

        if (! $eligible) {
            return back()->with('error', 'Review hanya bisa diberikan pelamar yang sudah pernah melamar di usaha ini.');
        }

        if (EmployerReview::where('business_profile_id', $business->id)->where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Kamu sudah menulis review untuk usaha ini.');
        }

        $data = $request->validate([
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ], [
            'rating.required' => 'Pilih bintang (1-5).',
            'rating.min'      => 'Minimal 1 bintang.',
            'rating.max'      => 'Maksimal 5 bintang.',
            'comment.max'     => 'Komentar maksimal 1000 karakter.',
        ]);

        EmployerReview::create([
            'business_profile_id' => $business->id,
            'user_id'             => $user->id,
            'rating'              => $data['rating'],
            'comment'             => $data['comment'] ?? null,
            'status'              => 'pending',
        ]);

        return back()->with('success', 'Review terkirim — akan tayang setelah dimoderasi admin. Terima kasih!');
    }
}
