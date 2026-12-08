<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\EmployerReview;
use Illuminate\Http\Request;

/**
 * F19: moderasi review employer sebelum tayang di profil publik.
 */
class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->input('status', 'pending');

        $reviews = EmployerReview::with(['business:id,nama_usaha,public_slug', 'user:id,name'])
            ->when(in_array($status, EmployerReview::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'pending'  => EmployerReview::where('status', 'pending')->count(),
            'approved' => EmployerReview::where('status', 'approved')->count(),
            'rejected' => EmployerReview::where('status', 'rejected')->count(),
        ];

        return view('admin.reviews', compact('reviews', 'stats', 'status'));
    }

    public function update(Request $request, EmployerReview $review)
    {
        $data = $request->validate([
            'status' => 'required|in:approved,rejected',
        ], [
            'status.required' => 'Pilih setujui atau tolak.',
        ]);

        $review->update([
            'status'       => $data['status'],
            'moderated_by' => auth()->id(),
            'moderated_at' => now(),
        ]);

        AdminAuditLog::record(auth()->id(), 'review.moderated', $review, ['status' => $review->status]);

        return back()->with('success', 'Review ' . ($data['status'] === 'approved' ? 'disetujui (tayang).' : 'ditolak.'));
    }
}
