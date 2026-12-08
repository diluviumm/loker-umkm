@extends('layouts.app')

@section('title', 'Bulk Posting Loker - LokerUMKM')

@section('content')
<div class="w-full max-w-3xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-pink-500 to-rose-500 flex items-center justify-center shadow-md shadow-pink-500/30">
                <i class="fa-solid fa-file-csv text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Bulk Posting Loker</h1>
                <p class="text-xs text-slate-500 font-semibold">F27 — unggah banyak loker sekaligus (maks 50 baris). Semua tetap masuk antrean moderasi admin.</p>
            </div>
        </div>
    </div>

    @if(! $profile || ! $profile->profil_lengkap)
        <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl text-amber-800 font-bold text-xs">
            Lengkapi profil usaha dulu: <a href="{{ route('business.profile.edit') }}" class="underline">Edit Profil</a>
        </div>
    @else
        @if(session('success'))
            <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 font-bold text-xs">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 font-bold text-xs">{{ session('error') }}</div>
        @endif

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm mb-5">
            <h2 class="text-sm font-extrabold text-slate-900 mb-2 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-circle-info text-pink-500 mr-2"></i>Format CSV
            </h2>
            <p class="text-xs font-medium text-slate-500 mb-3">Header wajib: <code class="font-mono font-bold text-pink-700">posisi,kategori,lokasi,tipe_pekerjaan,tipe_kerja,pendidikan,pengalaman,gaji_min,gaji_max,deskripsi,syarat</code></p>
            <pre class="text-[11px] font-mono bg-slate-50 border border-slate-200 rounded-xl p-3 overflow-x-auto text-slate-700">posisi,kategori,lokasi,tipe_pekerjaan,tipe_kerja,pendidikan,pengalaman,gaji_min,gaji_max,deskripsi,syarat
Kasir Toko,Kuliner & F&B,Samarinda,Full Time,Onsite,SMA,Tidak Perlu,2000000,3000000,Melayani kasir dan stok harian,min SMA/SMK
Barista,Kuliner & F&B,Balikpapan,Full Time,Onsite,SMA,1-3 Tahun,2500000,3500000,Membuat kopi manual brew,pengalaman 1 tahun</pre>
            <ul class="text-[11px] font-semibold text-slate-500 mt-3 space-y-1 list-disc list-inside">
                <li><strong>lokasi</strong>: salah satu kota/kabupaten di Kalimantan Timur.</li>
                <li><strong>kategori</strong>: nama kategori portal (mis. "Kuliner & F&B").</li>
                <li><strong>tipe_pekerjaan</strong>: Full Time / Part Time / Freelance / Magang. <strong>tipe_kerja</strong>: Onsite / Hybrid / Remote.</li>
                <li><strong>gaji_min/gaji_max</strong>: angka rupiah tanpa titik (opsional, untuk filter gaji).</li>
                <li><strong>deskripsi</strong>: minimal 30 karakter.</li>
            </ul>
        </div>

        <form action="{{ route('business.jobs.bulk.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm space-y-4">
            @csrf

            <div>
                <label for="csv" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">File CSV (maks 2MB)</label>
                <input type="file" name="csv" id="csv" accept=".csv,text/csv" data-filename-target="bulk-filename"
                    class="block w-full text-xs font-semibold text-slate-700 file:mr-2 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:bg-pink-100 file:text-pink-900 file:font-bold">
                <p class="text-[11px] text-slate-400 font-medium mt-1.5" id="bulk-filename"></p>
            </div>

            <div class="flex items-center gap-3 text-[11px] font-black text-slate-400 uppercase tracking-wider">
                <span class="h-px flex-1 bg-slate-200"></span> atau tempel teks <span class="h-px flex-1 bg-slate-200"></span>
            </div>

            <div>
                <label for="rows" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Tempel baris CSV</label>
                <textarea name="rows" id="rows" rows="6" placeholder="posisi,kategori,lokasi,...&#10;Kasir Toko,Kuliner & F&B,Samarinda,..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-mono text-xs text-slate-800 resize-y"></textarea>
                @error('rows')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                @error('csv')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
            </div>

            @include('partials.turnstile')

            <div class="flex flex-col sm:flex-row gap-2.5">
                <button type="submit" class="flex-1 py-3 bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 text-white font-bold rounded-xl shadow-md shadow-pink-500/25 transition-all text-sm">
                    <i class="fa-solid fa-upload mr-1.5"></i> Unggah & Validasi
                </button>
                <a href="{{ route('business.dashboard') }}" class="px-5 py-3 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200 transition-all text-sm text-center">Batal</a>
            </div>
        </form>
    @endif
</div>
@endsection
