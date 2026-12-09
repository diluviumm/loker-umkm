@extends('layouts.app')

@section('title', 'Profil Usaha - LokerUMKM')

@section('content')
<div class="w-full max-w-3xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-pink-500 to-rose-500 flex items-center justify-center shadow-md shadow-pink-500/30">
                <i class="fa-solid fa-store text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Profil Usaha</h1>
                <p class="text-xs text-slate-500 font-semibold">Diisi sekali, dipakai otomatis saat posting loker</p>
            </div>
        </div>
    </div>

    @if(!$profile->profil_lengkap || !$profile->exists)
        <div class="mb-5 p-3.5 bg-blue-50 border border-blue-200 rounded-xl">
            <p class="text-blue-800 font-semibold text-xs flex items-start gap-2">
                <i class="fa-solid fa-circle-info text-blue-500 mt-0.5 shrink-0"></i>
                Lengkapi profil Anda. Setelah terisi, nama usaha &amp; nomor WA akan otomatis dipakai saat memasang loker berikutnya.
            </p>
        </div>
    @endif

    <form action="{{ route('business.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf

        {{-- G3 (9 Des): meter kelengkapan profil --}}
        <div class="mb-5 bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
            <div class="flex items-center justify-between gap-3 mb-2">
                <p class="text-xs font-extrabold text-slate-700"><i class="fa-solid fa-clipboard-check text-pink-500 mr-1.5"></i>Kelengkapan profil usaha</p>
                <span class="text-xs font-black {{ $profileProgress >= 80 ? 'text-emerald-600' : ($profileProgress >= 50 ? 'text-amber-600' : 'text-rose-600') }}">{{ $profileProgress }}% lengkap</span>
            </div>
            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full {{ $profileProgress >= 80 ? 'bg-emerald-500' : ($profileProgress >= 50 ? 'bg-amber-400' : 'bg-rose-400') }} transition-all" style="width: {{ $profileProgress }}%"></div>
            </div>
            <p class="text-[10px] font-semibold text-slate-500 mt-1.5">Profil makin lengkap makin dipercaya — termasuk foto usaha (logo di kartu loker), foto owner (consent), dan verifikasi KYC.</p>
        </div>

        {{-- Data Pemilik --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-user text-pink-500 mr-2"></i>Data Pemilik
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="nama_pemilik" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Nama Pemilik <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama_pemilik" id="nama_pemilik" value="{{ old('nama_pemilik', $profile->nama_pemilik) }}" required
                        placeholder="Nama lengkap pemilik usaha"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                    @error('nama_pemilik')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- Data Usaha --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-store text-pink-500 mr-2"></i>Data Usaha
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="nama_usaha" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Nama Usaha <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama_usaha" id="nama_usaha" value="{{ old('nama_usaha', $profile->nama_usaha) }}" required
                        placeholder="Nama usaha/toko"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                    @error('nama_usaha')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="no_hp" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Nomor HP / WA <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="no_hp" id="no_hp" value="{{ old('no_hp', $profile->no_hp) }}" required
                        placeholder="08xxxxxxxxxx"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                    <p class="text-[11px] text-slate-400 font-medium mt-1">Dipakai untuk redirect WA pelamar</p>
                    @error('no_hp')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="kategori_usaha" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Kategori Usaha</label>
                    <select name="kategori_usaha" id="kategori_usaha"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all bg-white">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach(['Kuliner & F&B', 'Fashion & Clothing', 'Kerajinan Tangan', 'Teknologi & Digital', 'Jasa & Layanan', 'Retail & Toko', 'Pertanian & Peternakan', 'Pendidikan & Pelatihan', 'Kesehatan & Kecantikan', 'Lainnya'] as $kat)
                            <option value="{{ $kat }}" {{ old('kategori_usaha', $profile->kategori_usaha) === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="website" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Website (opsional)</label>
                    <input type="url" name="website" id="website" value="{{ old('website', $profile->website) }}"
                        placeholder="https://usahaanda.com"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                    @error('website')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="alamat_usaha" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Alamat Usaha</label>
                    <input type="text" name="alamat_usaha" id="alamat_usaha" value="{{ old('alamat_usaha', $profile->alamat_usaha) }}"
                        placeholder="Jl. Contoh No.1, Kota"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                </div>
                <div class="sm:col-span-2">
                    <label for="deskripsi_usaha" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Deskripsi Usaha (opsional)</label>
                    <textarea name="deskripsi_usaha" id="deskripsi_usaha" rows="3"
                        placeholder="Ceritakan singkat tentang usaha Anda..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all resize-y">{{ old('deskripsi_usaha', $profile->deskripsi_usaha) }}</textarea>
                </div>
            </div>
        </div>

        {{-- F12: Pin lokasi usaha (peta) --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-map-location-dot text-pink-500 mr-2"></i>Pin Lokasi Usaha
                <span class="text-slate-400 font-medium text-xs normal-case">(opsional — untuk fitur "terdekat")</span>
            </h2>
            <p class="text-xs font-medium text-slate-500 mt-2 mb-3">Klik peta untuk menandai titik usaha, atau gunakan lokasi perangkat. Pin otomatis dipakai loker yang Anda posting dan menampilkan peta di halaman detail.</p>

            <div data-map-picker
                 data-lat-input="latitude" data-lng-input="longitude"
                 data-tile-url="{{ config('loker.map.tile_url') }}"
                 data-attribution="{{ config('loker.map.attribution') }}"
                 data-default-lat="{{ config('loker.map.default_lat') }}" data-default-lng="{{ config('loker.map.default_lng') }}"
                 data-zoom="{{ config('loker.map.default_zoom') }}">
                <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude', $profile->latitude) }}">
                <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude', $profile->longitude) }}">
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
            @error('longitude')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        {{-- F13/F41: Foto publik (consent eksplisit) --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-image text-pink-500 mr-2"></i>Foto Profil Usaha Publik
            </h2>
            <p class="text-xs font-medium text-slate-500 mt-2 mb-3">Foto ini (jika disetujui) tampil di <strong>halaman profil usaha publik</strong> — bukan dokumen identitas. Foto "Verifikasi Identitas" di atas tetap privat.</p>

            @if($profile->public_slug)
                <p class="text-[11px] font-semibold text-slate-500 mb-3">
                    <i class="fa-solid fa-link text-pink-400 mr-1"></i>Halaman publik Anda:
                    <a href="{{ route('business.public', $profile->public_slug) }}" target="_blank" rel="noopener" class="text-pink-600 font-bold hover:underline">{{ url('/usaha/' . $profile->public_slug) }}</a>
                </p>
            @endif

            @if($profile->foto_publik)
                <div class="mb-3 relative">
                    <img src="{{ asset('storage/' . $profile->foto_publik) }}" alt="Foto publik usaha" class="w-full h-32 object-cover rounded-xl border-2 border-emerald-300" loading="lazy">
                    <span class="absolute top-2 right-2 px-2 py-0.5 bg-emerald-500 text-white text-[10px] font-bold rounded-md"><i class="fa-solid fa-check"></i> Tayang publik</span>
                </div>
            @endif

            <label class="flex items-start gap-3 cursor-pointer mb-3">
                <input type="checkbox" name="tampil_foto_publik" value="1" {{ old('tampil_foto_publik', $profile->foto_publik ? '1' : '0') ? 'checked' : '' }}
                    class="w-4 h-4 mt-0.5 rounded border-pink-400 text-pink-500 focus:ring-pink-400">
                <span class="text-xs font-bold text-slate-700">Ya, tampilkan foto usaha saya secara publik di halaman profil usaha</span>
            </label>

            <label for="foto_publik" class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-pink-300 rounded-xl cursor-pointer hover:bg-pink-50 transition-colors">
                <div class="text-center px-2">
                    <i class="fa-solid fa-cloud-arrow-up text-pink-400 text-xl mb-1"></i>
                    <p class="text-[11px] font-bold text-slate-600">Pilih foto publik (tempat usaha/produk)</p>
                    <p class="text-[10px] text-slate-500 font-medium">JPG, PNG, WEBP · maks 4MB · otomatis dinormalkan (EXIF dibuang)</p>
                </div>
                <input type="file" name="foto_publik" id="foto_publik" accept="image/jpeg,image/png,image/webp" data-filename-target="publik-filename" class="hidden">
            </label>
            <p class="text-[11px] text-slate-400 font-medium mt-1.5" id="publik-filename"></p>
            @error('foto_publik')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        {{-- F41 (9 Des): foto owner — privat & terenkripsi; publik hanya dengan consent --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-indigo-100">
                <i class="fa-solid fa-user-tie text-indigo-600 mr-2"></i>Foto Pemilik Usaha (Owner)
            </h2>
            <p class="text-xs font-medium text-slate-500 mt-2 mb-4">Potret formal pemilik usaha (gaya foto SIM/KTP). Tersimpan <strong>privat &amp; terenkripsi</strong> — hanya Anda dan admin (review KYC) yang bisa membuka. Bisa tampil di halaman profil usaha publik <strong>hanya jika Anda memberi consent</strong> di bawah.</p>

            @if($profile->foto_owner)
                <div class="mb-3 p-3 bg-indigo-50 border border-indigo-200 rounded-xl flex items-center justify-between gap-3">
                    <span class="flex items-center gap-2 min-w-0">
                        <img src="{{ route('documents.show', ['path' => $profile->foto_owner]) }}" alt="Pratinjau foto owner" class="w-10 h-10 rounded-full object-cover border border-indigo-200 shrink-0" loading="lazy">
                        <span class="text-xs font-bold text-indigo-800 truncate">Foto owner sudah terunggah</span>
                    </span>
                    <a href="{{ route('documents.show', ['path' => $profile->foto_owner]) }}" target="_blank" rel="noopener"
                       class="text-[11px] font-bold text-indigo-700 hover:text-indigo-900 whitespace-nowrap">
                        <i class="fa-solid fa-eye mr-1"></i>Lihat
                    </a>
                </div>
            @endif

            <label class="flex items-start gap-3 cursor-pointer mb-3">
                <input type="checkbox" name="tampil_foto_owner" value="1" {{ old('tampil_foto_owner', $profile->tampil_foto_owner ? '1' : '0') ? 'checked' : '' }}
                    class="w-4 h-4 mt-0.5 rounded border-indigo-400 text-indigo-500 focus:ring-indigo-400">
                <span class="text-xs font-bold text-slate-700">Ya, tampilkan foto owner saya di halaman profil usaha publik (hanya aktif bila foto sudah diunggah)</span>
            </label>

            <label for="foto_owner" class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-indigo-300 rounded-xl cursor-pointer hover:bg-indigo-50 transition-colors">
                <div class="text-center px-2">
                    <i class="fa-solid fa-cloud-arrow-up text-indigo-500 text-xl mb-1"></i>
                    <p class="text-[11px] font-bold text-slate-600">Pilih foto owner (potret formal)</p>
                    <p class="text-[10px] text-slate-500 font-medium">JPG, PNG, WEBP · maks 4MB · otomatis dinormalkan (EXIF dibuang)</p>
                </div>
                <input type="file" name="foto_owner" id="foto_owner" accept="image/jpeg,image/png,image/webp" data-filename-target="owner-filename" class="hidden">
            </label>
            <p class="text-[11px] text-slate-400 font-medium mt-1.5" id="owner-filename"></p>
            @error('foto_owner')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        {{-- Media Sosial --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-share-nodes text-pink-500 mr-2"></i>Media Sosial Aktif
                <span class="text-slate-400 font-medium text-xs normal-case">(opsional)</span>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="medsos_instagram" class="block text-[11px] font-bold text-slate-700 mb-1.5">
                        <i class="fa-brands fa-instagram text-pink-500 mr-1"></i>Instagram
                    </label>
                    <input type="text" name="medsos_instagram" id="medsos_instagram" value="{{ old('medsos_instagram', $profile->medsos_instagram) }}"
                        placeholder="@namaakun"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                </div>
                <div>
                    <label for="medsos_tiktok" class="block text-[11px] font-bold text-slate-700 mb-1.5">
                        <i class="fa-brands fa-tiktok text-slate-700 mr-1"></i>TikTok
                    </label>
                    <input type="text" name="medsos_tiktok" id="medsos_tiktok" value="{{ old('medsos_tiktok', $profile->medsos_tiktok) }}"
                        placeholder="@namaakun"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                </div>
                <div>
                    <label for="medsos_facebook" class="block text-[11px] font-bold text-slate-700 mb-1.5">
                        <i class="fa-brands fa-facebook text-blue-600 mr-1"></i>Facebook
                    </label>
                    <input type="text" name="medsos_facebook" id="medsos_facebook" value="{{ old('medsos_facebook', $profile->medsos_facebook) }}"
                        placeholder="Nama halaman FB"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
                </div>
            </div>
        </div>

        {{-- Verifikasi Identitas --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-pink-100">
                <i class="fa-solid fa-id-card text-pink-500 mr-2"></i>Verifikasi Identitas
                <span class="text-slate-400 font-medium text-xs normal-case">(opsional, mempercepat verifikasi)</span>
            </h2>
            <p class="text-xs font-medium text-slate-500 mt-2 mb-4">
                Unggah <strong>foto selfie sambil memegang KTP</strong> — wajah dan data KTP harus terlihat jelas.
                Format JPG/PNG/WEBP, maks 4MB.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                {{-- Selfie + KTP --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-2 uppercase tracking-wide">Foto Selfie + KTP</label>

                    @if($profile->foto_selfie_ktp)
                        <div class="mb-3 relative">
                            <img src="{{ route('documents.show', ['path' => $profile->foto_selfie_ktp]) }}" alt="Foto selfie bersama KTP" class="w-full h-32 object-cover rounded-xl border-2 border-emerald-300">
                            <span class="absolute top-2 right-2 px-2 py-0.5 bg-emerald-500 text-white text-[10px] font-bold rounded-md">
                                <i class="fa-solid fa-check"></i> Terunggah
                            </span>
                        </div>
                        <p class="text-[11px] font-semibold text-slate-400 mb-2">Unggah ulang untuk mengganti:</p>
                    @endif

                    <label for="foto_selfie_ktp" class="flex flex-col items-center justify-center w-full h-28 border-2 border-dashed border-pink-300 rounded-xl cursor-pointer hover:bg-pink-50 transition-colors">
                        <div class="text-center px-2">
                            <i class="fa-solid fa-camera-retro text-pink-400 text-xl mb-1"></i>
                            <p class="text-[11px] font-bold text-slate-600">Pilih foto selfie + KTP</p>
                            <p class="text-[10px] text-slate-500 font-medium">JPG, PNG, WEBP · maks 4MB</p>
                        </div>
                        <input type="file" name="foto_selfie_ktp" id="foto_selfie_ktp" accept="image/jpeg,image/png,image/webp" data-filename-target="selfie-filename" class="hidden">
                    </label>
                    <p class="text-[11px] text-slate-400 font-medium mt-1.5" id="selfie-filename"></p>
                    @error('foto_selfie_ktp')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                {{-- Foto Usaha UMKM (revisi #3-3.1: mengganti Foto SIM) --}}
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-2 uppercase tracking-wide">Foto Usaha / UMKM (opsional)</label>

                    @if($profile->foto_usaha)
                        <div class="mb-3 relative">
                            <img src="{{ route('documents.show', ['path' => $profile->foto_usaha]) }}" alt="Foto usaha" class="w-full h-32 object-cover rounded-xl border-2 border-emerald-300">
                            <span class="absolute top-2 right-2 px-2 py-0.5 bg-emerald-500 text-white text-[10px] font-bold rounded-md">
                                <i class="fa-solid fa-check"></i> Terunggah
                            </span>
                        </div>
                        <p class="text-[11px] font-semibold text-slate-400 mb-2">Unggah ulang untuk mengganti:</p>
                    @endif

                    <label for="foto_usaha" class="flex flex-col items-center justify-center w-full h-28 border-2 border-dashed border-pink-300 rounded-xl cursor-pointer hover:bg-pink-50 transition-colors">
                        <div class="text-center px-2">
                            <i class="fa-solid fa-id-card text-pink-400 text-xl mb-1"></i>
                            <p class="text-[11px] font-bold text-slate-600">Pilih foto usaha</p>
                            <p class="text-[10px] text-slate-500 font-medium">JPG, PNG, WEBP · maks 4MB</p>
                        </div>
                        <input type="file" name="foto_usaha" id="foto_usaha" accept="image/jpeg,image/png,image/webp" data-filename-target="usaha-filename" class="hidden">
                    </label>
                    <p class="text-[11px] text-slate-400 font-medium mt-1.5">Foto tempat usaha / produk Anda — bukan dokumen identitas.</p>
                    <p class="text-[11px] text-slate-400 font-medium mt-1.5" id="usaha-filename"></p>
                    @error('foto_usaha')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                {{-- F37 KYC: izin usaha / NIB (privat, terenkripsi) --}}
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-700 mb-2 uppercase tracking-wide">Izin Usaha / NIB <span class="text-slate-400 font-medium normal-case">(opsional — mempercepat verifikasi KYC)</span></label>

                    @if($profile->izin_usaha_path)
                        <div class="mb-2 p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between gap-3">
                            <span class="text-xs font-bold text-emerald-800 truncate"><i class="fa-solid fa-file-shield mr-1"></i>Dokumen izin sudah terunggah</span>
                            <a href="{{ route('documents.show', ['path' => $profile->izin_usaha_path]) }}" target="_blank" rel="noopener"
                               class="text-[11px] font-bold text-emerald-700 hover:text-emerald-900 whitespace-nowrap">
                                <i class="fa-solid fa-download mr-1"></i>Buka
                            </a>
                        </div>
                    @endif

                    <label for="izin_usaha" class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-pink-300 rounded-xl cursor-pointer hover:bg-pink-50 transition-colors">
                        <div class="text-center px-2">
                            <i class="fa-solid fa-file-contract text-pink-400 text-xl mb-1"></i>
                            <p class="text-[11px] font-bold text-slate-600">Unggah izin usaha / NIB (PDF atau foto)</p>
                            <p class="text-[10px] text-slate-500 font-medium">Maks 4MB · tersimpan privat & terenkripsi</p>
                        </div>
                        <input type="file" name="izin_usaha" id="izin_usaha" accept="application/pdf,image/jpeg,image/png,image/webp" data-filename-target="izin-filename" class="hidden">
                    </label>
                    <p class="text-[11px] text-slate-400 font-medium mt-1.5" id="izin-filename"></p>
                    @error('izin_usaha')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror

                    {{-- Status KYC --}}
                    @php
                        $kycInfo = [
                            'belum_verifikasi' => ['bg-slate-100 text-slate-600 border-slate-200', 'fa-circle-minus', 'Belum diverifikasi — unggah selfie+KTP dan/atau izin usaha untuk dimulai'],
                            'dokumen_diterima'  => ['bg-amber-100 text-amber-800 border-amber-200', 'fa-hourglass-half', 'Dokumen diterima — menunggu tinjauan admin'],
                            'terverifikasi'     => ['bg-emerald-100 text-emerald-800 border-emerald-200', 'fa-shield-halved', 'Usaha TERVERIFIKASI — badge KYC tampil di profil publik & kartu loker'],
                            'ditolak'           => ['bg-rose-100 text-rose-800 border-rose-200', 'fa-circle-xmark', 'Verifikasi ditolak — periksa catatan admin dan unggah ulang bila perlu'],
                        ][$profile->kyc_status] ?? ['bg-slate-100 text-slate-600 border-slate-200', 'fa-circle-minus', '—'];
                    @endphp
                    <div class="mt-2.5 p-3 rounded-xl border {{ $kycInfo[0] }} flex items-start gap-2">
                        <i class="fa-solid {{ $kycInfo[1] }} mt-0.5"></i>
                        <div class="text-[11px] font-bold">
                            KYC: {{ $kycInfo[2] }}
                            @if($profile->kyc_notes)
                                <span class="block font-medium mt-0.5 opacity-80">Catatan admin: {{ $profile->kyc_notes }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5">
            <button type="submit" id="btn-save-profile" class="flex-1 py-3 bg-gradient-to-r from-pink-600 to-rose-600 text-white font-bold rounded-xl hover:from-pink-700 hover:to-rose-700 shadow-md shadow-pink-500/25 transition-all text-sm">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Profil Usaha
            </button>
            <a href="{{ route('business.dashboard') }}" class="px-5 py-3 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200 transition-all text-sm text-center">
                Batal
            </a>
        </div>
    </form>

    {{-- F10: hak data pribadi (UU PDP No. 27/2022) --}}
    <div class="mt-6 bg-white rounded-2xl p-5 border border-rose-100 shadow-sm">
        <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-rose-100">
            <i class="fa-solid fa-user-shield text-rose-500 mr-2"></i>Data &amp; Privasi Usaha
        </h2>
        <p class="text-xs font-medium text-slate-500 mt-2 mb-3">Sesuai UU PDP, Anda berhak mengekspor dan menghapus data pribadi Anda. Menghapus akun owner memerlukan tidak ada loker tersisa.</p>
        <div class="flex flex-col sm:flex-row gap-2.5 items-start">
            <a href="{{ route('account.export') }}" class="w-full sm:flex-1 py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs text-center transition-colors">
                <i class="fa-solid fa-download mr-1"></i> Unduh Data Saya (JSON)
            </a>
            <details class="w-full sm:flex-1 relative">
                <summary class="w-full py-2.5 px-4 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold rounded-xl text-xs text-center cursor-pointer list-none transition-colors select-none">
                    <i class="fa-solid fa-trash-can mr-1"></i> Hapus Akun Permanen
                </summary>
                <form action="{{ route('account.destroy') }}" method="POST" data-confirm="HAPUS AKUN? Tindakan ini permanen dan tidak dapat dibatalkan."
                    class="mt-2 p-4 bg-white rounded-2xl border-2 border-rose-300 shadow-xl space-y-2.5 relative z-30">
                    @csrf
                    @method('DELETE')
                    <p class="text-[11px] font-bold text-rose-800">
                        Semua data pribadi + usaha dihapus permanen. Anda masih memiliki loker — hapus/tutup semua loker terlebih dahulu (loker aktif/pending memblokir penghapusan).
                    </p>
                    <input type="password" name="password" required placeholder="Password (konfirmasi)"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:border-rose-400 focus:outline-none focus:ring-4 focus:ring-rose-100">
                    <input type="text" name="confirmation" required placeholder="Ketik HAPUS (huruf besar)" pattern="HAPUS"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:border-rose-400 focus:outline-none focus:ring-4 focus:ring-rose-100">
                    @error('password')<p class="text-rose-600 text-[11px] font-bold">{{ $message }}</p>@enderror
                    @error('confirmation')<p class="text-rose-600 text-[11px] font-bold">{{ $message }}</p>@enderror
                    <button type="submit" class="w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-black rounded-xl text-xs transition-colors">
                        Ya, Hapus Akun Saya
                    </button>
                </form>
            </details>
        </div>
    </div>
</div>
@endsection
