@extends('layouts.app')

@section('title', 'Bantuan & FAQ - LokerUMKM Kaltim')

@section('content')

<div class="hero-pink-gradient text-slate-900 py-10 border-b border-pink-200/50">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="px-4 py-1.5 bg-white/80 text-pink-800 text-xs font-black uppercase tracking-wider rounded-full border-2 border-pink-300 shadow-sm">Pusat Bantuan</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold mt-3 tracking-tight">Ada yang bisa kami bantu? (´･ᴗ･ `)</h1>
        <p class="text-sm text-slate-700 font-semibold mt-1">Pertanyaan umum seputar LokerUMKM Kalimantan Timur.</p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

    {{-- G3 (9 Des): pencarian FAQ (client-side, app.js §11) --}}
    <div class="relative">
        <i class="fa-solid fa-magnifying-glass text-pink-400 absolute left-4 top-1/2 -translate-y-1/2 text-sm pointer-events-none"></i>
        <input type="search" id="faq-search" placeholder="Cari pertanyaan... (contoh: gaji, lamar, WhatsApp)"
               class="w-full pl-11 pr-4 py-3 rounded-2xl border-2 border-pink-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 text-sm font-semibold text-slate-800 bg-white shadow-sm">
    </div>

    <section>
        <h2 class="text-base font-extrabold text-slate-900 mb-3"><i class="fa-solid fa-user-tie text-pink-500 mr-2"></i>Untuk Pencari Kerja</h2>
        <div class="space-y-2.5">
            @foreach([
                ['Bagaimana cara melamar?', 'Buka detail loker, lihat kontak WhatsApp pemilik usaha, lalu kirim pesan lamaran lewat tombol WA. Anda juga bisa menyimpan loker dari halaman detail.'],
                ['Apakah akun saya perlu verifikasi?', 'Disarankan menggunakan nomor WhatsApp aktif. Pemilik usaha wajib memverifikasi nomor WA sebelum kontaknya ditampilkan di loker.'],
                ['Loker saya tidak muncul kenapa?', 'Hanya loker berstatus aktif yang tayang. Loker yang sudah lewat masa tayang (30 hari) atau ditutup pemilik tidak ditampilkan lagi.'],
            ] as [$q, $a])
                <details class="bg-white rounded-2xl border border-pink-200/80 shadow-sm group">
                    <summary class="px-5 py-3.5 cursor-pointer list-none flex items-center justify-between gap-3 text-sm font-extrabold text-slate-800">
                        {{ $q }}
                        <i class="fa-solid fa-chevron-down text-pink-400 text-xs transition-transform group-open:rotate-180"></i>
                    </summary>
                    <p class="px-5 pb-4 text-sm text-slate-600 font-medium leading-relaxed">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>

    {{-- A1+A4 (9 Des): panduan melamar 5 langkah + statistik platform ringkas --}}
    <section class="bg-white rounded-2xl border border-pink-200/80 shadow-sm p-5">
        <h2 class="text-base font-extrabold text-slate-900 mb-3"><i class="fa-solid fa-route text-pink-500 mr-2"></i>Cara Melamar — 5 Langkah</h2>
        <ol class="space-y-2.5 text-sm text-slate-700 font-medium">
            @foreach([
                ['Daftar &amp; isi profil', 'Buat akun pencari kerja, lengkapi profil (pendidikan, pengalaman, ekspektasi gaji) agar lamaran lebih dipercaya pemilik usaha.'],
                ['Cari &amp; filter lowongan', 'Gunakan pencarian, filter kota/kategori/tipe kerja/gaji, atau fitur "Terdekat dari saya" di beranda.'],
                ['Lamar sekali klik', 'Di halaman loker klik tombol lamar — lamaran otomatis terkirim ke owner. Beberapa loker juga bisa langsung dihubungi via WhatsApp.'],
                ['Pantau status lamaran', 'Menu "Lamaran Saya" menampilkan status: Menunggu, Diproses, Diterima, atau Ditolak — plus catatan dari employer.'],
                ['Siap dihubungi owner', 'Owner akan menghubungi via WhatsApp/telepon bila lamaran lanjut. Nyalakan notifikasi (lonceng) agar tidak ketinggalan update.'],
            ] as $i => [$step, $desc])
                <li class="flex gap-3">
                    <span class="shrink-0 w-6 h-6 rounded-full bg-pink-100 text-pink-700 text-xs font-black flex items-center justify-center border border-pink-200">{{ $i + 1 }}</span>
                    <span><strong class="text-slate-900 block mb-0.5">{!! $step !!}</strong><span class="block">{!! $desc !!}</span></span>
                </li>
            @endforeach
        </ol>
        @php
            // A4: statistik aggregate saja (tanpa data pribadi), di-cache 10 menit.
            $faqStats = cache()->remember('faq-public-stats', 600, function () {
                $apps = \App\Models\Application::count();
                // A4 (spesifikasi): ditindak owner ≤3 hari sejak lamaran masuk.
                $reviewed = \App\Models\Application::whereNotNull('reviewed_at')->get()
                    ->filter(fn ($a) => $a->reviewed_at !== null
                        && $a->created_at !== null
                        && $a->reviewed_at <= $a->created_at->copy()->addDays(3))
                    ->count();
                return [
                    'jobs' => \App\Models\JobListing::where('status', 'aktif')->count(),
                    'apps' => $apps,
                    'pct'  => $apps > 0 ? (int) round($reviewed / $apps * 100) : null,
                ];
            });
        @endphp
        @if($faqStats['jobs'] > 0)
            <div class="mt-4 pt-3 border-t border-pink-100 flex flex-wrap gap-x-5 gap-y-1.5 text-[11px] font-bold text-slate-600">
                <span><i class="fa-solid fa-briefcase text-pink-400 mr-1"></i>{{ number_format($faqStats['jobs']) }} loker aktif tayang</span>
                @if($faqStats['apps'] > 0)
                    <span><i class="fa-solid fa-paper-plane text-pink-400 mr-1"></i>{{ number_format($faqStats['apps']) }} lamaran terkirim via platform</span>
                @endif
                @if($faqStats['pct'] !== null)
                    <span><i class="fa-solid fa-check-double text-emerald-500 mr-1"></i>{{ $faqStats['pct'] }}% lamaran ditindak owner ≤3 hari</span>
                @endif
            </div>
        @endif
    </section>

    <section>
        <h2 class="text-base font-extrabold text-slate-900 mb-3"><i class="fa-solid fa-store text-pink-500 mr-2"></i>Untuk Pemilik Usaha</h2>
        <div class="space-y-2.5">
            @foreach([
                ['Bagaimana cara memasang loker?', 'Daftar akun usaha, lengkapi profil usaha (termasuk foto usaha), lalu klik "Pasang Loker". Loker akan tayang setelah disetujui admin.'],
                ['Apa itu Premium?', 'Loker Premium ditampilkan lebih menonjol dan paling atas daftar. Premium berlaku per loker, diverifikasi admin setelah bukti pembayaran diunggah.'],
                ['Bisakah mengedit loker?', 'Bisa. Dari dashboard usaha klik ikon pensil pada loker. Loker yang sedang tayang akan menunggu review ulang admin setelah diedit.'],
                ['Kenapa kontak WA saya tidak muncul?', 'Kontak WA hanya ditampilkan setelah nomor diverifikasi (OTP atau verifikasi manual oleh admin) dan hanya terlihat oleh akun pencari kerja.'],
            ] as [$q, $a])
                <details class="bg-white rounded-2xl border border-pink-200/80 shadow-sm group">
                    <summary class="px-5 py-3.5 cursor-pointer list-none flex items-center justify-between gap-3 text-sm font-extrabold text-slate-800">
                        {{ $q }}
                        <i class="fa-solid fa-chevron-down text-pink-400 text-xs transition-transform group-open:rotate-180"></i>
                    </summary>
                    <p class="px-5 pb-4 text-sm text-slate-600 font-medium leading-relaxed">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>

    <section class="bg-white rounded-2xl border border-pink-200/80 shadow-sm p-5">
        <h2 class="text-base font-extrabold text-slate-900 mb-2"><i class="fa-solid fa-envelope text-pink-500 mr-2"></i>Kontak Admin</h2>
        <p class="text-sm text-slate-600 font-medium leading-relaxed">
            Masih ada kendala? Hubungi admin di
            <a href="mailto:admin@naygars.site" class="font-bold text-pink-600 hover:text-pink-800">admin@naygars.site</a>
            atau melalui menu WhatsApp yang tersedia di halaman loker.
        </p>
    </section>

</div>
@endsection
