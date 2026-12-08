@extends('layouts.app')

@section('title', 'Pengaturan Premium - Admin LokerUMKM')

@section('content')

<div class="hero-pink-gradient text-slate-900 py-8 border-b border-pink-200/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <span class="px-4 py-1.5 bg-white/80 text-amber-900 text-xs font-black uppercase tracking-wider rounded-full border-2 border-amber-300 shadow-sm">
            Premium Per Loker
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold mt-2 tracking-tight">Pengaturan Premium</h1>
        <p class="text-sm text-slate-700 font-semibold mt-1">
            Harga, rekening pembayaran, dan kontak yang ditampilkan ke pemilik usaha saat mengajukan premium.
            Perubahan langsung dipakai form pengajuan owner (tidak perlu deploy).
        </p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-20">

    <x-admin-nav active="admin.settings" />
</div>

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 mb-12 relative z-10">

    @if(session('success'))
        <div class="mb-5 p-4 bg-emerald-50 border border-emerald-300 text-emerald-950 rounded-2xl shadow-sm flex items-start gap-3">
            <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
            <p class="text-sm font-bold pt-0.5">{{ session('success') }}</p>
        </div>
    @endif

    <form action="{{ route('admin.settings.premium.update') }}" method="POST" class="bg-white rounded-2xl p-6 shadow-lg border border-pink-200/90 space-y-5">
        @csrf

        <div>
            <label for="premium_price" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Harga Premium (Rp) <span class="text-rose-500">*</span></label>
            <input type="number" name="premium_price" id="premium_price" min="0" max="10000000" step="1000" required
                value="{{ old('premium_price', $values['premium_price'] ?? $fallbacks['premium_price']) }}"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-semibold text-slate-800 text-sm">
            <p class="text-[11px] font-medium text-slate-400 mt-1">Default saat ini: Rp {{ number_format($fallbacks['premium_price'] ?? 0, 0, ',', '.') }} (dari .env).</p>
            @error('premium_price')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="premium_bank_name" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Nama Bank</label>
                <input type="text" name="premium_bank_name" id="premium_bank_name" maxlength="100"
                    value="{{ old('premium_bank_name', $values['premium_bank_name']) }}" placeholder="BCA / Mandiri / BRI..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-semibold text-slate-800 text-sm">
            </div>
            <div>
                <label for="premium_bank_account" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Nomor Rekening</label>
                <input type="text" name="premium_bank_account" id="premium_bank_account" maxlength="50" inputmode="numeric"
                    value="{{ old('premium_bank_account', $values['premium_bank_account']) }}" placeholder="1234567890"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-semibold text-slate-800 text-sm">
            </div>
            <div>
                <label for="premium_bank_holder" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Atas Nama</label>
                <input type="text" name="premium_bank_holder" id="premium_bank_holder" maxlength="150"
                    value="{{ old('premium_bank_holder', $values['premium_bank_holder']) }}" placeholder="Nama pemilik rekening"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-semibold text-slate-800 text-sm">
            </div>
        </div>

        <div>
            <label for="premium_contact_wa" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Kontak WA Admin</label>
            <input type="text" name="premium_contact_wa" id="premium_contact_wa" maxlength="20" inputmode="tel"
                value="{{ old('premium_contact_wa', $values['premium_contact_wa']) }}" placeholder="628xxxxxxxxxx"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-semibold text-slate-800 text-sm">
            <p class="text-[11px] font-medium text-slate-400 mt-1">Ditampilkan saat rekening belum diisi, agar owner tahu harus menghubungi siapa.</p>
            @error('premium_contact_wa')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="premium_instructions" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Instruksi Pembayaran</label>
            <textarea name="premium_instructions" id="premium_instructions" rows="3" maxlength="1000"
                placeholder="Transfer sesuai nominal, lalu unggah bukti di form pengajuan premium. Premium aktif setelah diverifikasi admin (maks 1x24 jam)."
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-semibold text-slate-800 text-sm resize-y">{{ old('premium_instructions', $values['premium_instructions']) }}</textarea>
            @error('premium_instructions')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        @if(empty($values['premium_bank_account']) && $fallbacks['premium_instructions'])
            <div class="p-3.5 bg-amber-50 border border-amber-200 rounded-xl">
                <p class="text-[11px] font-bold text-amber-800"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Rekening masih kosong — owner saat ini melihat "Hubungi admin". Isi bank di atas untuk membuka alur transfer.</p>
            </div>
        @endif

        <div class="flex items-center justify-end gap-2 pt-2">
            <button type="submit" class="px-6 py-3 bg-gradient-to-r from-amber-500 to-yellow-500 hover:from-amber-600 hover:to-yellow-600 text-slate-950 font-black rounded-xl text-sm transition-all shadow-md">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Pengaturan
            </button>
        </div>
    </form>
</div>

@endsection
