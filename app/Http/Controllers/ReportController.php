<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Models\JobReport;
use Illuminate\Http\Request;

/**
 * F16: form "Laporkan lowongan" dari halaman publik. Guest boleh melapor
 * (IP dicatat + throttle route 5/jam); user terdaftar tersimpan id-nya.
 * Target: loker dan/atau usaha via slug.
 */
class ReportController extends Controller
{
    public function store(Request $request, string $slug)
    {
        $job = JobListing::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'reason'  => 'required|in:' . implode(',', array_keys(JobReport::REASONS)),
            'details' => 'nullable|string|max:1000',
        ], [
            'reason.required' => 'Pilih alasan pelaporan.',
            'details.max'     => 'Detail maksimal 1000 karakter.',
        ]);

        // F8: captcha (gated).
        if (! app(\App\Services\TurnstileService::class)->verify($request->input('cf-turnstile-response'), $request->ip())) {
            return back()->withErrors(['cf-turnstile-response' => 'Verifikasi captcha gagal.'])->withInput();
        }

        // Anti-spam sederhana: IP+loker sama dalam 24 jam → tolak.
        // (Setelah validasi — input invalid tidak boleh tertutup guard duplikat.)
        $recent = JobReport::where('job_listing_id', $job->id)
            ->where('ip', $request->ip())
            ->where('created_at', '>', now()->subDay())
            ->exists();

        if ($recent) {
            return back()->with('error', 'Laporan untuk loker ini sudah pernah dikirim dari jaringan Anda dalam 24 jam terakhir.');
        }

        JobReport::create([
            'job_listing_id'  => $job->id,
            'business_profile_id' => $job->businessProfile?->id ?? $job->user?->businessProfile?->id,
            'user_id'         => $request->user()?->id,
            'reason'          => $data['reason'],
            'details'         => $data['details'] ?? null,
            'status'          => 'baru',
            'ip'              => $request->ip(),
        ]);

        return back()->with('success', 'Laporan diterima. Tim admin akan meninjau lowongan ini — terima kasih sudah menjaga komunitas.');
    }
}
