<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobListing;
use App\Models\JobStatDaily;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * F29/F30: laporan performa per loker — funnel (dilihat → klik WA →
 * lamaran), tren 30 hari, dan ekspor CSV/PDF. Owner & staff (bukan
 * aksi destruktif) boleh melihat.
 */
class PerformanceController extends Controller
{
    public function show(Request $request, JobListing $job)
    {
        if (! $this->canManageJob($job)) {
            abort(403, 'Loker ini bukan usaha Anda.');
        }

        $data = $this->aggregate($job);

        return view('business.performance', $data + ['job' => $job]);
    }

    public function exportCsv(JobListing $job): StreamedResponse
    {
        if (! $this->canManageJob($job)) {
            abort(403, 'Loker ini bukan usaha Anda.');
        }

        $data = $this->aggregate($job);

        $filename = 'performa-' . \Illuminate\Support\Str::slug($job->posisi) . '-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'Dilihat', 'Klik WA', 'Lamaran']);

            foreach ($data['daily'] as $row) {
                fputcsv($out, [
                    $row['date'],
                    $row['views'],
                    $row['clicks'],
                    $row['applications'],
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Ringkasan']);
            fputcsv($out, ['Total dilihat', $data['totals']['views']]);
            fputcsv($out, ['Total klik WA', $data['totals']['clicks']]);
            fputcsv($out, ['Total lamaran', $data['totals']['applications']]);
            fputcsv($out, ['Konversi lihat→klik', $data['totals']['ctr'] . '%']);
            fputcsv($out, ['Konversi klik→lamar', $data['totals']['apply_rate'] . '%']);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(JobListing $job)
    {
        if (! $this->canManageJob($job)) {
            abort(403, 'Loker ini bukan usaha Anda.');
        }

        $data = $this->aggregate($job);

        $pdf = Pdf::loadView('business.performance-pdf', $data + ['job' => $job]);

        return $pdf->stream('laporan-' . \Illuminate\Support\Str::slug($job->posisi) . '-' . now()->format('Ymd') . '.pdf');
    }

    private function aggregate(JobListing $job): array
    {
        $daily = JobStatDaily::where('job_listing_id', $job->id)
            ->where('date', '>=', now()->subDays(29)->toDateString())
            ->orderBy('date')
            ->get()
            ->map(fn ($row) => [
                'date'         => $row->date->translatedFormat('d M'),
                'views'        => $row->views,
                'clicks'       => $row->clicks,
                'applications' => $row->applications,
            ])
            ->all();

        $views = (int) $job->views_count;
        $clicks = (int) $job->clicks_count;
        $applications = Application::where('job_listing_id', $job->id)->count();

        $byStatus = Application::where('job_listing_id', $job->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return [
            'daily'      => $daily,
            'byStatus'   => $byStatus,
            'totals'     => [
                'views'        => $views,
                'clicks'       => $clicks,
                'applications' => $applications,
                'ctr'          => $views > 0 ? round($clicks / $views * 100, 1) : 0,
                'apply_rate'   => $clicks > 0 ? round($applications / $clicks * 100, 1) : ($views > 0 ? round($applications / $views * 100, 1) : 0),
            ],
        ];
    }
}
