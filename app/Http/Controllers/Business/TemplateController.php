<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\JobTemplate;
use Illuminate\Http\Request;

/**
 * F25: template loker — simpan payload form sebagai template dan
 * prefill form posting dari template ("mulai dari template").
 */
class TemplateController extends Controller
{
    public function index()
    {
        $templates = JobTemplate::where('user_id', auth()->id())->latest()->get();

        return view('business.templates', compact('templates'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'  => 'required|string|max:150',
        ], [
            'name.required' => 'Nama template wajib diisi.',
            'name.max'      => 'Nama template maksimal 150 karakter.',
        ]);

        $payload = $request->only([
            'category_id', 'posisi', 'deskripsi', 'syarat', 'lokasi',
            'tipe_pekerjaan', 'tipe_kerja', 'gaji', 'pendidikan',
            'pengalaman', 'salary_min', 'salary_max',
        ]);

        JobTemplate::create([
            'user_id' => auth()->id(),
            'name'    => $data['name'],
            'payload' => $payload,
        ]);

        return back()->with('success', 'Template "' . $data['name'] . '" disimpan.');
    }

    public function destroy(JobTemplate $template)
    {
        if ((int) $template->user_id !== (int) auth()->id()) {
            abort(403, 'Template ini bukan milik Anda.');
        }

        $template->delete();

        return back()->with('success', 'Template dihapus.');
    }
}
