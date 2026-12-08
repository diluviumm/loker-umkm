<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\Http\Request;

/**
 * Inbox pelamar untuk pemilik usaha: lihat lamaran masuk dan ubah status.
 */
class ApplicationInboxController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->input('status', '');
        $allowed = ['', 'menunggu', 'diproses', 'diterima', 'ditolak'];

        $query = Application::with(['job', 'user.seekerProfile'])
            ->whereHas('job', fn ($q) => $q->where('user_id', auth()->id()));

        if (in_array($status, $allowed, true) && $status !== '') {
            $query->where('status', $status);
        }

        $applications = $query->latest()->paginate(15)->withQueryString();

        $stats = [
            'menunggu' => Application::whereHas('job', fn ($q) => $q->where('user_id', auth()->id()))->where('status', 'menunggu')->count(),
            'diproses' => Application::whereHas('job', fn ($q) => $q->where('user_id', auth()->id()))->where('status', 'diproses')->count(),
            'diterima' => Application::whereHas('job', fn ($q) => $q->where('user_id', auth()->id()))->where('status', 'diterima')->count(),
            'ditolak'  => Application::whereHas('job', fn ($q) => $q->where('user_id', auth()->id()))->where('status', 'ditolak')->count(),
        ];

        return view('business.applications', compact('applications', 'stats', 'status'));
    }

    public function updateStatus(Request $request, Application $application)
    {
        if ((int) $application->job->user_id !== (int) auth()->id()) {
            abort(403, 'Loker ini bukan milik Anda.');
        }

        $data = $request->validate([
            'status'          => 'required|in:menunggu,diproses,diterima,ditolak',
            'catatan_employer'=> 'nullable|string|max:500',
        ]);

        $application->update([
            'status'           => $data['status'],
            'catatan_employer' => $data['catatan_employer'] ?? $application->catatan_employer,
            'reviewed_at'      => now(),
        ]);

        return back()->with('success', 'Status lamaran diperbarui.');
    }
}
