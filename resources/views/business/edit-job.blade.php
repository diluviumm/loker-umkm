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
                    <label for="slots" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Jumlah Slot <span class="text-rose-500">*</span></label>
                    <input type="number" name="slots" id="slots" min="1" max="999" required value="{{ old('slots', $job->slots ?? 1) }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm bg-white transition-all">
                    <p class="text-[10px] font-semibold text-slate-500 mt-1">Terisi {{ $job->slotsTerisi() }} · sisa {{ $job->slotsTersisa() }} slot.</p>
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

                {{-- F14: mode kerja + pendidikan + pengalaman + rentang gaji --}}
                <div>
                    <label for="tipe_kerja" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Mode Kerja</label>
                    <select name="tipe_kerja" id="tipe_kerja"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm bg-white transition-all cursor-pointer">
                        @foreach(['Onsite' => 'Onsite (di lokasi usaha)', 'Hybrid' => 'Hybrid', 'Remote' => 'Remote (dari mana saja)'] as $val => $label)
                            <option value="{{ $val }}" {{ old('tipe_kerja', $job->tipe_kerja) === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="pendidikan" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Pendidikan Minimal</label>
                    <select name="pendidikan" id="pendidikan"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm bg-white transition-all cursor-pointer">
                        <option value="">— Tidak ditentukan —</option>
                        @foreach(['Tidak Ada', 'SMP', 'SMA', 'SMK', 'D1', 'D2', 'S1', 'S2', 'S3'] as $opt)
                            <option value="{{ $opt }}" {{ old('pendidikan', $job->pendidikan) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="pengalaman" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Pengalaman</label>
                    <select name="pengalaman" id="pengalaman"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm bg-white transition-all cursor-pointer">
                        <option value="">— Tidak ditentukan —</option>
                        @foreach(['Tidak Perlu', '<1 Tahun', '1-3 Tahun', '>3 Tahun'] as $opt)
                            <option value="{{ $opt }}" {{ old('pengalaman', $job->pengalaman) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <span class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Rentang Gaji (Rp, opsional)</span>
                    <div class="grid grid-cols-2 gap-3">
                        <input type="number" name="salary_min" min="0" max="100000000" step="50000" value="{{ old('salary_min', $job->salary_min) }}" placeholder="Gaji minimal"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                        <input type="number" name="salary_max" min="0" max="100000000" step="50000" value="{{ old('salary_max', $job->salary_max) }}" placeholder="Gaji maksimal"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                    </div>
                    @error('salary_min')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                    @error('salary_max')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                {{-- F12: pin lokasi loker --}}
                <div class="sm:col-span-2">
                    <span class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Pin Lokasi (opsional — peta & "terdekat")</span>
                    <div data-map-picker
                         data-lat-input="latitude" data-lng-input="longitude"
                         data-tile-url="{{ config('loker.map.tile_url') }}"
                         data-attribution="{{ config('loker.map.attribution') }}"
                         data-default-lat="{{ config('loker.map.default_lat') }}" data-default-lng="{{ config('loker.map.default_lng') }}"
                         data-zoom="{{ config('loker.map.default_zoom') }}">
                        <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude', $job->latitude) }}">
                        <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude', $job->longitude) }}">
                        <div data-map class="w-full h-64 rounded-xl border border-slate-200 relative z-0"></div>
                        <div class="flex flex-wrap items-center gap-2 mt-2.5">
                            <button type="button" data-map-locate class="px-3.5 py-2 rounded-xl bg-sky-50 text-sky-700 hover:bg-sky-100 border border-sky-200 text-[11px] font-black transition-colors">
                                <i class="fa-solid fa-location-crosshairs mr-1"></i>Gunakan lokasi saya
                            </button>
                            <button type="button" data-map-clear class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200 text-[11px] font-black transition-colors">
                                <i class="fa-solid fa-eraser mr-1"></i>Hapus pin
                            </button>
                            <span data-map-output class="text-[11px] font-semibold text-slate-400">Belum ada pin.</span>
                        </div>
                    </div>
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
