<?php

namespace App\Http\Controllers\Pelamar;

use App\Http\Controllers\Controller;
use App\Models\SavedSearch;
use App\Services\JobFilterService;
use Illuminate\Http\Request;

/**
 * F15: saved search / job alert pelamar. Filter diambil dari query
 * beranda saat ini (sanitize), lalu command loker:send-alerts mencocokkan
 * loker baru tiap jam dan mengirim notifikasi in-app + email/WA opsional.
 */
class SavedSearchController extends Controller
{
    public function __construct(private JobFilterService $filters)
    {
    }

    public function index()
    {
        $searches = SavedSearch::where('user_id', auth()->id())->latest()->get();

        $notifications = auth()->user()->notifications()->latest()->limit(20)->get();
        $unread = auth()->user()->unreadNotifications()->count();

        return view('pelamar.alerts', compact('searches', 'notifications', 'unread'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label'        => 'required|string|max:100',
            'notify_email' => 'nullable|boolean',
            'notify_wa'    => 'nullable|boolean',
        ], [
            'label.required' => 'Beri nama pencarian agar mudah diingat.',
            'label.max'      => 'Nama maksimal 100 karakter.',
        ]);

        if (SavedSearch::where('user_id', auth()->id())->count() >= 20) {
            return back()->with('error', 'Maksimal 20 pencarian tersimpan. Hapus salah satu dulu.');
        }

        SavedSearch::create([
            'user_id'      => auth()->id(),
            'label'        => $data['label'],
            'filters'      => $this->filters->sanitize($request->only([
                'q', 'kategori', 'lokasi', 'tipe', 'tipe_kerja', 'pendidikan', 'pengalaman', 'salary_min',
            ])),
            'notify_email' => $request->boolean('notify_email', true),
            'notify_wa'    => $request->boolean('notify_wa', false),
            'active'       => true,
        ]);

        return back()->with('success', 'Pencarian "' . $data['label'] . '" disimpan. Kamu akan diberi tahu saat ada loker baru yang cocok.');
    }

    public function toggle(SavedSearch $savedSearch)
    {
        $this->authorizeOwner($savedSearch);

        $savedSearch->update(['active' => ! $savedSearch->active]);

        return back()->with('success', $savedSearch->active ? 'Alert diaktifkan.' : 'Alert dijeda.');
    }

    public function destroy(SavedSearch $savedSearch)
    {
        $this->authorizeOwner($savedSearch);

        $savedSearch->delete();

        return back()->with('success', 'Pencarian dihapus.');
    }

    private function authorizeOwner(SavedSearch $savedSearch): void
    {
        if ((int) $savedSearch->user_id !== (int) auth()->id()) {
            abort(403, 'Ini bukan pencarian Anda.');
        }
    }
}
