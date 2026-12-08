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
