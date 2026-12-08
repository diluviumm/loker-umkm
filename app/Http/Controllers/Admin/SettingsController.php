<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * §3.3/F23: halaman "Pengaturan Premium" — harga, rekening bank,
 * kontak WA admin, dan instruksi pembayaran. Nilainya disimpan di tabel
 * settings (DB) dan langsung dipakai form pengajuan premium owner.
 * Ini jawaban atas "dimana letak agar bisa membuat/mengatur user premium":
 * premium = atribut LOKER; admin mengatur harga+rekening di sini, lalu
 * menyetujui pengajuan di /admin/premium.
 */
class SettingsController extends Controller
{
    private const KEYS = [
        'premium_price',
        'premium_bank_name',
        'premium_bank_account',
        'premium_bank_holder',
        'premium_contact_wa',
        'premium_instructions',
    ];

    public function edit()
    {
        $values = [];

        foreach (self::KEYS as $key) {
            $values[$key] = Setting::get($key);
        }

        // Tampilkan fallback env/config saat DB kosong (read-only hint).
        $fallbacks = [
            'premium_price' => (string) config('loker.premium.price'),
            'premium_bank_name' => null,
            'premium_bank_account' => null,
            'premium_bank_holder' => null,
            'premium_contact_wa' => null,
            'premium_instructions' => config('loker.premium.bank_info'),
        ];

        return view('admin.settings-premium', compact('values', 'fallbacks'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'premium_price'          => 'required|integer|min:0|max:10000000',
            'premium_bank_name'      => 'nullable|string|max:100',
            'premium_bank_account'   => 'nullable|string|max:50',
            'premium_bank_holder'    => 'nullable|string|max:150',
            'premium_contact_wa'     => 'nullable|string|max:20|regex:/^[0-9+\-\s]+$/',
            'premium_instructions'   => 'nullable|string|max:1000',
        ], [
            'premium_price.required' => 'Harga premium wajib diisi (angka rupiah).',
            'premium_price.integer'  => 'Harga harus angka (contoh: 50000).',
            'premium_contact_wa.regex' => 'Kontak WA hanya boleh angka/+/-/spasi.',
        ]);

        foreach (self::KEYS as $key) {
            Setting::put($key, $data[$key] ?? null);
        }

        AdminAuditLog::record(Auth::id(), 'settings.premium_updated', null, [
            'price' => $data['premium_price'],
            'bank_filled' => filled($data['premium_bank_account'] ?? null),
        ]);

        return back()->with('success', 'Pengaturan premium disimpan. Form pengajuan owner langsung memakai nilai baru.');
    }
}
