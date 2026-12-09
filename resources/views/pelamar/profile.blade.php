@extends('layouts.app')

@section('title', 'Profil Pelamar - LokerUMKM')

@section('content')
<div class="w-full max-w-3xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('pelamar.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-emerald-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-600 flex items-center justify-center shadow-md shadow-emerald-500/30">
                <i class="fa-solid fa-user text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Profil Pelamar</h1>
                <p class="text-xs text-slate-500 font-semibold">Bantu pemilik usaha mengenal Anda lebih cepat</p>
            </div>
        </div>
    </div>

    <form action="{{ route('pelamar.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
        @csrf

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-emerald-100">
                <i class="fa-solid fa-id-badge text-emerald-600 mr-2"></i>Ringkasan Diri
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label for="headline" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">
                        Headline
                    </label>
                    <input type="text" name="headline" id="headline" value="{{ old('headline', $profile->headline) }}"
                        placeholder="Contoh: Barista berpengalaman 2 tahun"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm transition-all">
                    @error('headline')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="city" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Kota Domisili</label>
                    <input type="text" name="city" id="city" value="{{ old('city', $profile->city) }}"
                        placeholder="Contoh: Bandung"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm transition-all">
                    @error('city')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="skills" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Keahlian / Pengalaman</label>
                    <textarea name="skills" id="skills" rows="4"
                        placeholder="Contoh:&#10;- Melayani pelanggan & membuat kopi manual brew&#10;- Menangani kasir dan stok harian"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm transition-all resize-y">{{ old('skills', $profile->skills) }}</textarea>
                    @error('skills')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- F18: Pendidikan, pengalaman, ekspektasi, ketersediaan --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-emerald-100">
                <i class="fa-solid fa-graduation-cap text-emerald-600 mr-2"></i>Data Pendukung
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="pendidikan" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Pendidikan Terakhir</label>
                    <select name="pendidikan" id="pendidikan"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm bg-white cursor-pointer transition-all">
                        <option value="">— Pilih —</option>
                        @foreach(['Tidak Ada', 'SMP', 'SMA', 'SMK', 'D1', 'D2', 'S1', 'S2', 'S3'] as $opt)
                            <option value="{{ $opt }}" {{ old('pendidikan', $profile->pendidikan) === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="pengalaman_tahun" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Pengalaman (tahun)</label>
                    <input type="number" name="pengalaman_tahun" id="pengalaman_tahun" min="0" max="50"
                        value="{{ old('pengalaman_tahun', $profile->pengalaman_tahun) }}" placeholder="0"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm transition-all">
                    @error('pengalaman_tahun')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="expected_salary" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Ekspektasi Gaji (Rp, opsional)</label>
                    <input type="number" name="expected_salary" id="expected_salary" min="0" max="100000000" step="100000"
                        value="{{ old('expected_salary', $profile->expected_salary) }}" placeholder="3000000"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm transition-all">
                    <p class="text-[10px] text-slate-400 font-medium mt-1">Tanpa titik/strip. Kosongkan bila negosiasi.</p>
                    @error('expected_salary')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="availability" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Ketersediaan</label>
                    <select name="availability" id="availability"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm bg-white cursor-pointer transition-all">
                        <option value="">— Pilih —</option>
                        @foreach(['segera' => 'Segera', '1_minggu' => '1 minggu lagi', '1_bulan' => '1 bulan lagi', 'fleksibel' => 'Fleksibel'] as $val => $label)
                            <option value="{{ $val }}" {{ old('availability', $profile->availability) === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="portfolio_url" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">URL Portofolio / LinkedIn (opsional)</label>
                    <input type="url" name="portfolio_url" id="portfolio_url" value="{{ old('portfolio_url', $profile->portfolio_url) }}"
                        placeholder="https://..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm transition-all">
                    @error('portfolio_url')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="bio" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Tentang Kamu (opsional, maks 1000 karakter)</label>
                    <textarea name="bio" id="bio" rows="3" maxlength="1000"
                        placeholder="Ceritakan singkat tentang diri kamu..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm transition-all resize-y">{{ old('bio', $profile->bio) }}</textarea>
                    @error('bio')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- F26: visibilitas talent pool --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-emerald-100">
                <i class="fa-solid fa-eye text-emerald-600 mr-2"></i>Visibilitas di Talent Pool
            </h2>
            <label class="flex items-start gap-3 cursor-pointer mt-3">
                <input type="checkbox" name="job_search_visible" value="1" {{ old('job_search_visible', $profile->job_search_visible) ? 'checked' : '' }}
                    class="w-4 h-4 mt-0.5 rounded border-emerald-400 text-emerald-500 focus:ring-emerald-400">
                <span class="text-xs font-bold text-slate-700">
                    Izinkan employer menemukan profil saya di "Cari Kandidat"
                    <span class="block font-medium text-slate-400 mt-0.5">Default OFF (privasi). Yang ditampilkan hanya: nama, headline, kota, keahlian, ketersediaan, ekspektasi gaji — email/WA tidak pernah ditampilkan.</span>
                </span>
            </label>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-emerald-100">
                <i class="fa-solid fa-camera text-emerald-600 mr-2"></i>Foto Profil (opsional)
            </h2>
            <p class="text-xs font-medium text-slate-500 mt-2 mb-3">Hanya terlihat oleh employer yang menerima lamaran kamu + admin. Otomatis dinormalkan (EXIF dibuang).</p>

            @if($profile->photo_path)
                <div class="mb-3 p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between gap-3">
                    <span class="text-xs font-bold text-emerald-800 truncate"><i class="fa-solid fa-image mr-1"></i>Foto sudah terunggah</span>
                    <a href="{{ route('documents.show', ['path' => $profile->photo_path]) }}" target="_blank" rel="noopener"
                       class="text-[11px] font-bold text-emerald-700 hover:text-emerald-900 whitespace-nowrap">
                        <i class="fa-solid fa-download mr-1"></i>Buka
                    </a>
                </div>
            @endif

            <label for="photo" class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-emerald-300 rounded-xl cursor-pointer hover:bg-emerald-50 transition-colors">
                <div class="text-center px-2">
                    <i class="fa-solid fa-cloud-arrow-up text-emerald-500 text-xl mb-1"></i>
                    <p class="text-[11px] font-bold text-slate-600">Pilih foto profil</p>
                    <p class="text-[10px] text-slate-400 font-medium">JPG/PNG/WEBP · maks 4MB</p>
                </div>
                <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" data-filename-target="photo-filename" class="hidden">
            </label>
            <p class="text-[11px] text-slate-500 font-medium mt-1.5" id="photo-filename"></p>
            @error('photo')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-emerald-100">
                <i class="fa-solid fa-file-pdf text-emerald-600 mr-2"></i>CV (PDF)
            </h2>
            <p class="text-xs font-medium text-slate-500 mt-2 mb-4">Opsional. Format PDF, maksimal 5MB. Hanya Anda dan admin yang bisa mengunduhnya.</p>

            @if($profile->cv_path)
                <div class="mb-3 p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center justify-between gap-3">
                    <span class="text-xs font-bold text-emerald-800 truncate"><i class="fa-solid fa-file-lines mr-1"></i>CV sudah terunggah</span>
                    <a href="{{ route('documents.show', ['path' => $profile->cv_path]) }}" target="_blank" rel="noopener"
                       class="text-[11px] font-bold text-emerald-700 hover:text-emerald-900 whitespace-nowrap">
                        <i class="fa-solid fa-download mr-1"></i>Buka
                    </a>
                </div>
            @endif

            <label for="cv" class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-emerald-300 rounded-xl cursor-pointer hover:bg-emerald-50 transition-colors">
                <div class="text-center px-2">
                    <i class="fa-solid fa-cloud-arrow-up text-emerald-500 text-xl mb-1"></i>
                    <p class="text-[11px] font-bold text-slate-600">Pilih file CV (PDF)</p>
                    <p class="text-[10px] text-slate-400 font-medium">Maks 5MB</p>
                </div>
                <input type="file" name="cv" id="cv" accept="application/pdf" data-filename-target="cv-filename" class="hidden">
            </label>
            <p class="text-[11px] text-slate-500 font-medium mt-1.5" id="cv-filename"></p>
            @error('cv')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-purple-100">
                <i class="fa-solid fa-folder-open text-purple-600 mr-2"></i>File Portofolio
            </h2>
            <p class="text-xs font-medium text-slate-500 mt-2 mb-4">Opsional. PDF atau gambar (JPG/PNG/WEBP), maksimal 4MB. Privat terenkripsi — hanya Anda, admin, dan employer yang Anda lamar yang bisa membukanya. (URL portofolio publik tetap di atas.)</p>

            @if($profile->portfolio_path)
                <div class="mb-3 p-3 bg-purple-50 border border-purple-200 rounded-xl flex items-center justify-between gap-3">
                    <span class="text-xs font-bold text-purple-800 truncate"><i class="fa-solid fa-file-lines mr-1"></i>Portofolio sudah terunggah</span>
                    <a href="{{ route('documents.show', ['path' => $profile->portfolio_path]) }}" target="_blank" rel="noopener"
                       class="text-[11px] font-bold text-purple-700 hover:text-purple-900 whitespace-nowrap">
                        <i class="fa-solid fa-download mr-1"></i>Buka
                    </a>
                </div>
            @endif

            <label for="portfolio" class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-purple-300 rounded-xl cursor-pointer hover:bg-purple-50 transition-colors">
                <div class="text-center px-2">
                    <i class="fa-solid fa-cloud-arrow-up text-purple-500 text-xl mb-1"></i>
                    <p class="text-[11px] font-bold text-slate-600">Pilih file portofolio</p>
                    <p class="text-[10px] text-slate-400 font-medium">PDF/JPG/PNG/WEBP · Maks 4MB</p>
                </div>
                <input type="file" name="portfolio" id="portfolio" accept="application/pdf,image/jpeg,image/png,image/webp" data-filename-target="portfolio-filename" class="hidden">
            </label>
            <p class="text-[11px] text-slate-500 font-medium mt-1.5" id="portfolio-filename"></p>
            @error('portfolio')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5">
            <button type="submit" class="flex-1 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-md shadow-emerald-600/25 transition-all text-sm">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Profil
            </button>
            <a href="{{ route('pelamar.dashboard') }}" class="px-5 py-3 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200 transition-all text-sm text-center">
                Batal
            </a>
        </div>
    </form>

    {{-- F10: hak data pribadi (UU PDP No. 27/2022) --}}
    <div class="mt-6 bg-white rounded-2xl p-5 border border-rose-100 shadow-sm">
        <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-rose-100">
            <i class="fa-solid fa-user-shield text-rose-500 mr-2"></i>Data &amp; Privasi Anda
        </h2>
        <p class="text-xs font-medium text-slate-500 mt-2 mb-3">Sesuai UU PDP, Anda berhak mengekspor dan menghapus data pribadi Anda sendiri.</p>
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
                        Semua data pribadi dihapus permanen.@if(auth()->user()->isPemilikUsaha()) Anda masih memiliki loker — hapus/tutup semua loker terlebih dahulu.@endif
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
