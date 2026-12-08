<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\JobReport;
use Illuminate\Http\Request;

/**
 * F16: moderasi laporan publik (loker/usaha). Aksi: tandai ditinjau,
 * tutup loker terkait (→ ditolak, tidak tayang), atau abaikan.
 * Semua aksi dicatat ke audit log.
 */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->input('status', 'baru');

        $reports = JobReport::with(['job:id,posisi,slug,status,nama_usaha', 'business:id,nama_usaha,public_slug', 'reporter:id,name,email'])
            ->when(in_array($status, JobReport::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'baru'      => JobReport::where('status', 'baru')->count(),
            'ditinjau'  => JobReport::where('status', 'ditinjau')->count(),
            'ditutup'   => JobReport::where('status', 'ditutup')->count(),
            'diabaikan' => JobReport::where('status', 'diabaikan')->count(),
        ];

        return view('admin.reports', compact('reports', 'stats', 'status'));
    }

    public function update(Request $request, JobReport $report)
    {
        $data = $request->validate([
            'status'    => 'required|in:ditinjau,ditutup,diabaikan',
            'close_job' => 'nullable|boolean',
        ], [
            'status.required' => 'Pilih tindakan untuk laporan ini.',
        ]);

        $report->update([
            'status'      => $data['status'],
            'resolved_by' => auth()->id(),
            'resolved_at' => now(),
        ]);

        if ($data['status'] === 'ditutup' && $report->job && $request->boolean('close_job')) {
            $report->job->update(['status' => 'ditolak']);

            AdminAuditLog::record(auth()->id(), 'report.closed_job', $report->job, ['report_id' => $report->id]);
        }

        AdminAuditLog::record(auth()->id(), 'report.resolved', $report, ['status' => $report->status]);

        return back()->with('success', 'Laporan ditandai "' . $data['status'] . '".');
    }
}
