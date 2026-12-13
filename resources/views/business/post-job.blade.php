@extends('layouts.app')

@section('title', 'Pasang Loker - ' . ($profile?->nama_usaha ?? 'LokerUMKM'))

@section('content')
<div class="w-full max-w-3xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-pink-500 to-rose-500 flex items-center justify-center shadow-md shadow-pink-500/30">
                <i class="fa-solid fa-plus-circle text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Pasang Loker Baru</h1>
                <p class="text-xs text-slate-500 font-semibold">Data usaha otomatis terisi dari profil Anda</p>
            </div>
        </div>
    </div>

    @if($profile && $profile->profil_lengkap)
        <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center gap-3">
            <div class="w-9 h-9 bg-emerald-500 rounded-lg flex items-center justify-center shrink-0">
                <i class="fa-solid fa-circle-check text-white text-sm"></i>
            </div>
            <div class="flex-1">
                <p class="font-bold text-emerald-800 text-xs">Data usaha sudah terisi otomatis</p>
                <p class="text-emerald-700 font-medium text-[11px]">
                    Atas nama <strong>{{ $profile->nama_usaha }}</strong> · kontak WA <strong>{{ $profile->no_hp }}</strong>
                </p>
            </div>
            <a href="{{ route('business.profile.edit') }}" class="text-[11px] font-bold text-emerald-600 hover:text-emerald-800 whitespace-nowrap">
                <i class="fa-solid fa-pen-to-square mr-1"></i>Edit
            </a>
        </div>
    @endif

    {{-- F25: mulai dari template --}}
    @if($templates->isNotEmpty())
        <div class="mb-5 p-3.5 bg-white border border-slate-200 rounded-xl flex flex-col sm:flex-row sm:items-center gap-2.5">
            <label for="template-select" class="text-xs font-bold text-slate-600 shrink-0">
                <i class="fa-solid fa-copy text-pink-400 mr-1"></i>Mulai dari template:
            </label>
            <select id="template-select" data-template-select
                class="flex-1 px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold bg-white cursor-pointer focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100">
                <option value="">— pilih template —</option>
                @foreach($templates as $template)
                    <option value="{{ route('business.jobs.create', ['template' => $template->id]) }}">{{ $template->name }}</option>
                @endforeach
            </select>
            <a href="{{ route('business.templates.index') }}" class="text-[11px] font-bold text-pink-600 hover:underline shrink-0">Kelola template</a>
        </div>
    @endif

    <form action="{{ route('business.jobs.store') }}" method="POST" class="space-y-5" enctype="multipart/form-data" x-data="{ isPremium: {{ old('is_premium') ? 'true' : 'false' }} }">
        @csrf

        {{-- Info Posisi & Kategori --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-briefcase text-pink-500 mr-2"></i>Informasi Posisi
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="posisi" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Posisi / Jabatan <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="posisi" id="posisi" value="{{ old('posisi', $prefill['posisi'] ?? '') }}" required
                        placeholder="Contoh: Kasir, Chef, Admin Social Media, Driver..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                    @error('posisi')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="category_id" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Kategori <span class="text-rose-500">*</span>
                    </label>
                    <select name="category_id" id="category_id" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all bg-white">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) old('category_id', $prefill['category_id'] ?? '') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->nama }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="tipe_pekerjaan" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Tipe Pekerjaan <span class="text-rose-500">*</span>
                    </label>
                    <select name="tipe_pekerjaan" id="tipe_pekerjaan" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all bg-white">
                        @foreach(['Full Time', 'Part Time', 'Freelance', 'Magang'] as $tipe)
                            <option value="{{ $tipe }}" {{ old('tipe_pekerjaan', $prefill['tipe_pekerjaan'] ?? '') === $tipe ? 'selected' : '' }}>{{ $tipe }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="slots" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Jumlah Slot <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" name="slots" id="slots" min="1" max="999" required value="{{ old('slots', $prefill['slots'] ?? 1) }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                    <p class="text-[10px] font-semibold text-slate-500 mt-1">Sisa slot berkurang otomatis setiap pelamar Anda terima.</p>
                </div>

                {{-- F14: mode kerja --}}
                <div>
                    <label for="tipe_kerja" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Mode Kerja</label>
                    <select name="tipe_kerja" id="tipe_kerja"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all bg-white cursor-pointer">
                        @foreach(['Onsite' => 'Onsite (di lokasi usaha)', 'Hybrid' => 'Hybrid', 'Remote' => 'Remote (dari mana saja)'] as $val => $label)
                            <option value="{{ $val }}" {{ old('tipe_kerja', $prefill['tipe_kerja'] ?? 'Onsite') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- F14: pendidikan & pengalaman --}}
                <div>
                    <label for="pendidikan" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Pendidikan Minimal</label>
                    <select name="pendidikan" id="pendidikan"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all bg-white cursor-pointer">
                        <option value="">— Tidak ditentukan —</option>
                        @foreach(['Tidak Ada', 'SMP', 'SMA', 'SMK', 'D1', 'D2', 'S1', 'S2', 'S3'] as $opt)
                            <option value="{{ $opt }}" {{ old('pendidikan', $prefill['pendidikan'] ?? '') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="pengalaman" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Pengalaman</label>
                    <select name="pengalaman" id="pengalaman"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all bg-white cursor-pointer">
                        <option value="">— Tidak ditentukan —</option>
                        @foreach(['Tidak Perlu', '<1 Tahun', '1-3 Tahun', '>3 Tahun'] as $opt)
                            <option value="{{ $opt }}" {{ old('pengalaman', $prefill['pengalaman'] ?? '') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="lokasi" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Lokasi Kerja <span class="text-rose-500">*</span>
                    </label>
                    <select name="lokasi" id="lokasi" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all bg-white cursor-pointer">
                        <option value="">Pilih kota/kabupaten</option>
                        @foreach(config('wilayah.kota') as $kota)
                            <option value="{{ $kota }}" {{ old('lokasi', $prefill['lokasi'] ?? '') === $kota ? 'selected' : '' }}>{{ $kota }}</option>
                        @endforeach
                    </select>
                    <p class="text-[10px] text-slate-500 font-semibold mt-1">Hanya kota/kabupaten di Kalimantan Timur.</p>
                    @error('lokasi')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="gaji" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Gaji / Upah (opsional)</label>
                    <input type="text" name="gaji" id="gaji" value="{{ old('gaji', $prefill['gaji'] ?? '') }}"
                        placeholder="Rp 2.000.000 / Sesuai UMR / Nego"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                </div>

                {{-- F14: rentang gaji terstruktur (untuk filter gaji di beranda) --}}
                <div class="sm:col-span-2">
                    <span class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Rentang Gaji (Rp, opsional — untuk filter "gaji minimal")</span>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="relative">
                            <input type="number" name="salary_min" id="salary_min" min="0" max="100000000" step="50000"
                                value="{{ old('salary_min', $prefill['salary_min'] ?? '') }}" placeholder="2000000"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400">minimal</span>
                        </div>
                        <div class="relative">
                            <input type="number" name="salary_max" id="salary_max" min="0" max="100000000" step="50000"
                                value="{{ old('salary_max', $prefill['salary_max'] ?? '') }}" placeholder="3500000"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[10px] font-bold text-slate-400">maksimal</span>
                        </div>
                    </div>
                    @error('salary_min')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                    @error('salary_max')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                    <p class="text-[10px] text-slate-400 font-medium mt-1">Tanpa titik/strip. Kosongkan bila gaji negosiasi.</p>
                </div>
            </div>
        </div>

        {{-- F12: Pin lokasi loker (default dari profil usaha) --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-map-location-dot text-pink-500 mr-2"></i>Pin Lokasi Loker
                <span class="text-slate-400 font-medium text-xs normal-case">(opsional — untuk peta & "terdekat")</span>
            </h2>
            <p class="text-xs font-medium text-slate-500 mt-2 mb-3">Default mengikuti pin profil usaha. Klik peta untuk menyesuaikan titik spesifik loker ini.</p>

            <div data-map-picker
                 data-lat-input="latitude" data-lng-input="longitude"
                 data-tile-url="{{ config('loker.map.tile_url') }}"
                 data-attribution="{{ config('loker.map.attribution') }}"
                 data-default-lat="{{ config('loker.map.default_lat') }}" data-default-lng="{{ config('loker.map.default_lng') }}"
                 data-zoom="{{ config('loker.map.default_zoom') }}">
                <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude', $prefill['latitude'] ?? $profile?->latitude) }}">
                <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude', $prefill['longitude'] ?? $profile?->longitude) }}">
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
            @error('latitude')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        {{-- Premium --}}
        <div class="bg-gradient-to-r from-amber-50 to-orange-50 rounded-2xl p-5 border border-amber-200 shadow-sm">
            <h2 class="text-sm font-extrabold text-amber-900 mb-4 pb-2.5 border-b border-amber-200 flex items-center">
                <i class="fa-solid fa-crown text-amber-500 mr-2"></i> Ajukan Loker Premium?
            </h2>

            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="is_premium" value="1" x-model="isPremium" {{ old('is_premium', $prefill['is_premium'] ?? '') ? 'checked' : '' }}
                    class="w-4 h-4 mt-0.5 rounded border-amber-400 text-amber-500 focus:ring-amber-500">
                <div>
                    <span class="block font-bold text-amber-900 text-sm">Ya, ajukan Premium (Rp {{ number_format(\App\Support\PremiumSettings::price(), 0, ',', '.') }})</span>
                    <p class="text-xs font-medium text-amber-700 mt-0.5">
                        Loker premium tampil paling atas dan diberi badge khusus. Status premium baru aktif
                        setelah admin memverifikasi bukti pembayaran Anda. Invoice otomatis terbit di halaman Pembayaran.
                    </p>
                </div>
            </label>

            <div x-show="isPremium" x-cloak class="mt-4 pt-4 border-t border-amber-200">
                <div class="bg-white p-3.5 rounded-xl border border-amber-100 text-xs font-medium text-amber-800 mb-3">
                    @if(\App\Support\PremiumSettings::bankInfo())
                        Transfer ke <strong>{{ \App\Support\PremiumSettings::bankInfo() }}</strong> sebesar
                        <strong>Rp {{ number_format(\App\Support\PremiumSettings::price(), 0, ',', '.') }}</strong>,
                        lalu unggah bukti transfer di bawah ini.
                    @elseif(\App\Support\PremiumSettings::contactWa())
                        Hubungi admin WA <strong>{{ \App\Support\PremiumSettings::contactWa() }}</strong> untuk rekening tujuan sebesar
                        <strong>Rp {{ number_format(\App\Support\PremiumSettings::price(), 0, ',', '.') }}</strong>,
                        lalu unggah bukti transfer di bawah ini.
                    @else
                        Hubungi admin untuk info pembayaran, lalu unggah bukti transfer di bawah ini.
                    @endif
                    @if(\App\Support\PremiumSettings::instructions())
                        <span class="block mt-1.5 text-[11px] text-amber-700">{{ \App\Support\PremiumSettings::instructions() }}</span>
                    @endif
                </div>

                <label for="bukti_pembayaran" class="block text-[11px] font-bold text-amber-900 mb-1.5 uppercase tracking-wide">
                    Upload Bukti Pembayaran <span class="text-rose-500">*</span>
                </label>
                <input type="file" name="bukti_pembayaran" id="bukti_pembayaran" accept="image/jpeg,image/png,image/webp" :required="isPremium"
                    class="w-full px-3.5 py-2.5 bg-white rounded-xl border border-amber-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-semibold text-slate-800 text-sm transition-all">
                <p class="text-[11px] text-amber-700 mt-1.5 font-medium">Format JPG/PNG/WEBP, maksimal 4MB.</p>
                @error('bukti_pembayaran')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Deskripsi --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-file-lines text-pink-500 mr-2"></i>Detail Pekerjaan
            </h2>
            <div class="space-y-4">
                <div>
                    <label for="deskripsi" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Deskripsi Pekerjaan <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="deskripsi" id="deskripsi" rows="5" required
                        placeholder="Jelaskan tugas dan tanggung jawab pekerjaan ini...&#10;Contoh:&#10;- Melayani pelanggan di kasir&#10;- Mengelola transaksi penjualan"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all resize-y">{{ old('deskripsi', $prefill['deskripsi'] ?? '') }}</textarea>
                    @error('deskripsi')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="syarat" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Syarat &amp; Kualifikasi <span class="text-slate-400 font-medium normal-case">(opsional)</span>
                    </label>
                    <textarea name="syarat" id="syarat" rows="4"
                        placeholder="Contoh:&#10;- Min. SMA/SMK sederajat&#10;- Domisili dekat lokasi usaha"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all resize-y">{{ old('syarat', $prefill['syarat'] ?? '') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Auto-filled --}}
        <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200">
            <p class="text-[11px] font-bold text-slate-600 mb-1.5">
                <i class="fa-solid fa-robot text-pink-500 mr-1"></i>Diisi otomatis dari profil usaha:
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1 text-[11px] font-semibold text-slate-500">
                <div><i class="fa-solid fa-store text-pink-400 mr-1"></i> <strong>Nama Usaha:</strong> {{ $profile?->nama_usaha ?? '—' }}</div>
                <div><i class="fa-brands fa-whatsapp text-emerald-500 mr-1"></i> <strong>Kontak WA:</strong> {{ $profile?->no_hp ?? '—' }}</div>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5">
            <button type="submit" name="aksi" value="kirim" id="btn-post-job" class="flex-1 py-3 bg-gradient-to-r from-pink-600 to-rose-600 text-white font-bold rounded-xl hover:from-pink-700 hover:to-rose-700 shadow-md shadow-pink-500/25 transition-all text-sm">
                <i class="fa-solid fa-paper-plane mr-1.5"></i> Kirim untuk Ditinjau Admin
            </button>
            <button type="submit" name="aksi" value="draft" class="px-5 py-3 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200 transition-all text-sm whitespace-nowrap">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Draft
            </button>
            <button type="submit" name="aksi" value="template" class="px-5 py-3 bg-amber-50 text-amber-800 font-bold rounded-xl hover:bg-amber-100 border border-amber-200 transition-all text-sm whitespace-nowrap">
                <i class="fa-solid fa-copy mr-1.5"></i> Kirim + Simpan Template
            </button>
        </div>

        <p class="text-center text-[11px] font-medium text-slate-400">
            <i class="fa-solid fa-shield-halved text-pink-400 mr-1"></i>
            Loker ditinjau admin sebelum tayang, biasanya 1×24 jam. Draft tidak tayang & tidak masuk antrean admin sampai Anda ajukan review.
        </p>
    </form>
</div>
@endsection
