@extends('layouts.app')

@section('title', 'Edit Loker - ' . ($profile?->nama_usaha ?? 'LokerUMKM'))

@section('content')
<div class="w-full max-w-3xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-pink-500 to-rose-500 flex items-center justify-center shadow-md shadow-pink-500/30">
                <i class="fa-solid fa-pen-to-square text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Edit Loker</h1>
                <p class="text-xs text-slate-500 font-semibold">{{ $job->posisi }} · {{ $job->nama_usaha }}</p>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl">
            <p class="text-xs font-black text-rose-700 mb-1"><i class="fa-solid fa-circle-exclamation mr-1"></i>Periksa kembali isian Anda:</p>
            <ul class="list-disc list-inside text-xs text-rose-700 font-semibold space-y-0.5">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if($job->status === 'aktif')
        <div class="mb-5 p-3.5 bg-amber-50 border border-amber-200 rounded-xl flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation text-amber-500"></i>
            <p class="text-xs font-bold text-amber-800">Loker ini sedang tayang. Setelah diedit, status kembali <strong>menunggu review admin</strong> sebelum tayang lagi.</p>
        </div>
    @endif

    <form action="{{ route('business.jobs.update', $job) }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-briefcase text-pink-500 mr-2"></i>Informasi Posisi
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="posisi" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Posisi / Jabatan <span class="text-rose-500">*</span></label>
                    <input type="text" name="posisi" id="posisi" value="{{ old('posisi', $job->posisi) }}" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                </div>
                <div>
                    <label for="category_id" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Kategori <span class="text-rose-500">*</span></label>
                    <select name="category_id" id="category_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm bg-white transition-all">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) old('category_id', $job->category_id) === (string) $cat->id ? 'selected' : '' }}>{{ $cat->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tipe_pekerjaan" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Tipe Pekerjaan <span class="text-rose-500">*</span></label>
                    <select name="tipe_pekerjaan" id="tipe_pekerjaan" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm bg-white transition-all">
                        @foreach(['Full Time', 'Part Time', 'Freelance', 'Magang'] as $tipe)
                            <option value="{{ $tipe }}" {{ old('tipe_pekerjaan', $job->tipe_pekerjaan) === $tipe ? 'selected' : '' }}>{{ $tipe }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lokasi" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Lokasi <span class="text-rose-500">*</span></label>
                    <select name="lokasi" id="lokasi" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm bg-white transition-all">
                        @foreach(config('wilayah.kota') as $kota)
                            <option value="{{ $kota }}" {{ old('lokasi', $job->lokasi) === $kota ? 'selected' : '' }}>{{ $kota }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="gaji" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Gaji (opsional)</label>
                    <input type="text" name="gaji" id="gaji" value="{{ old('gaji', $job->gaji) }}"
                        placeholder="Rp 2.500.000 - Rp 3.200.000"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-align-left text-pink-500 mr-2"></i>Detail Pekerjaan
            </h2>
            <div class="space-y-4">
                <div>
                    <label for="deskripsi" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Deskripsi <span class="text-rose-500">*</span></label>
                    <textarea name="deskripsi" id="deskripsi" rows="5" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">{{ old('deskripsi', $job->deskripsi) }}</textarea>
                </div>
                <div>
                    <label for="syarat" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Syarat (opsional)</label>
                    <textarea name="syarat" id="syarat" rows="4"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">{{ old('syarat', $job->syarat) }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2">
            <a href="{{ route('business.dashboard') }}" class="px-4 py-2.5 rounded-xl text-xs font-black text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-black text-white bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 shadow-md shadow-pink-500/30 transition-all active:scale-95">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i>Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
