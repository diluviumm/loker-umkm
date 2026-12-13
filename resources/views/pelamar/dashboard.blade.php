@extends('layouts.app')

@section('title', 'Dashboard Pelamar - LokerUMKM')

@section('content')
<div class="w-full max-w-6xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6 p-5 bg-gradient-to-r from-emerald-600 to-teal-600 rounded-2xl text-white shadow-lg shadow-emerald-600/25">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-emerald-100 font-semibold text-xs mb-1">Selamat datang kembali 👋</p>
                <h1 class="text-xl sm:text-2xl font-extrabold">{{ $user->name }}</h1>
                <p class="text-emerald-100 font-medium text-xs mt-1">
                    <i class="fa-solid fa-user-tag mr-1"></i>{{ $user->roleLabel() }}
                    @if($user->phone)
                        · <i class="fa-brands fa-whatsapp mr-1"></i>{{ $user->phone }}
                    @endif
                </p>
                @if($user->seekerProfile?->headline)
                    <p class="text-emerald-50 font-semibold text-xs mt-1"><i class="fa-solid fa-id-badge mr-1"></i>{{ $user->seekerProfile->headline }}</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pelamar.applications.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-emerald-700 font-bold rounded-xl hover:bg-emerald-50 transition-all text-xs shadow-md">
                    <i class="fa-solid fa-paper-plane"></i> Lamaran Saya
                </a>
                <a href="{{ route('pelamar.alerts.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white/20 text-white font-bold rounded-xl hover:bg-white/30 border border-white/40 transition-all text-xs">
                    <i class="fa-solid fa-bell"></i> Alert
                    @if($unreadNotifications > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-rose-500 text-white text-[9px] font-black">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                    @endif
                </a>
                <a href="{{ route('pelamar.profile.edit') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white/20 text-white font-bold rounded-xl hover:bg-white/30 border border-white/40 transition-all text-xs">
                    <i class="fa-solid fa-id-badge"></i> Profil Saya
                </a>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-emerald-700 font-bold rounded-xl hover:bg-emerald-50 transition-all text-xs">
                    <i class="fa-solid fa-magnifying-glass"></i> Cari Loker Baru
                </a>
            </div>
        </div>
    </div>

    {{-- F2: pengingat verifikasi email (soft — tidak memblokir) --}}
    @if(! $user->hasVerifiedEmail())
        <div class="mb-5 p-3.5 bg-amber-50 border border-amber-200 rounded-xl flex flex-col sm:flex-row sm:items-center gap-2.5">
            <p class="text-xs font-bold text-amber-800 flex-1">
                <i class="fa-solid fa-envelope-open-text mr-1"></i>
                Email kamu belum diverifikasi. Verifikasi agar akun lebih aman & bisa menerima notifikasi email.
            </p>
            <form action="{{ route('verification.resend') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="px-4 py-2 bg-amber-400 hover:bg-amber-500 text-amber-950 font-black rounded-xl text-[11px] transition-colors">
                    Kirim Ulang Email
                </button>
            </form>
        </div>
    @endif

    {{-- Overview data pelamar: ringkasan seluruh aktivitas akun --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 mb-5">
        @foreach([
            ['Total Lamaran', $stats['lamaran'], 'bg-slate-100 text-slate-800 border-slate-200', 'fa-paper-plane'],
            ['Menunggu', $stats['menunggu'], 'bg-amber-100 text-amber-800 border-amber-200', 'fa-clock'],
            ['Diterima', $stats['diterima'], 'bg-emerald-100 text-emerald-800 border-emerald-200', 'fa-circle-check'],
            ['Tersimpan', $stats['tersimpan'], 'bg-pink-100 text-pink-800 border-pink-200', 'fa-heart'],
            ['Alert', $stats['alerts'], 'bg-indigo-100 text-indigo-800 border-indigo-200', 'fa-bell'],
        ] as [$label, $jumlah, $cls, $icon])
            <div class="rounded-2xl border p-3.5 {{ $cls }}">
                <span class="block text-[10px] font-black uppercase tracking-wider opacity-70"><i class="fa-solid {{ $icon }} mr-1"></i>{{ $label }}</span>
                <span class="block text-xl font-black">{{ $jumlah }}</span>
            </div>
        @endforeach
    </div>

    {{-- Lamaran terakhir + status profil --}}
    <div class="grid sm:grid-cols-2 gap-3 mb-6">
        <div class="bg-white rounded-2xl border border-emerald-200 p-4">
            <div class="flex items-center justify-between mb-2">
                <h2 class="text-xs font-black uppercase tracking-wide text-slate-600">Lamaran Terakhir</h2>
                <a href="{{ route('pelamar.applications.index') }}" class="text-[11px] font-bold text-emerald-700 hover:underline">Riwayat lengkap</a>
            </div>
            @forelse($latestApplications as $la)
                <p class="text-xs font-semibold text-slate-700 truncate">{{ $la->job?->posisi ?? '(loker dihapus)' }} <span class="text-slate-400">·</span> {{ ucfirst($la->status) }}</p>
            @empty
                <p class="text-xs font-semibold text-slate-500">Belum ada lamaran.</p>
            @endforelse
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-4">
            <h2 class="text-xs font-black uppercase tracking-wide text-slate-600 mb-2">Profil &amp; Dokumen</h2>
            <p class="text-xs font-semibold text-slate-700">CV: @if($user->seekerProfile?->cv_path)<span class="text-emerald-700 font-bold">terlampir</span>@else<span class="text-amber-700 font-bold">belum ada</span>@endif · Foto: @if($user->seekerProfile?->photo_path)<span class="text-emerald-700 font-bold">ada</span>@else<span class="text-amber-700 font-bold">belum</span>@endif</p>
            <a href="{{ route('pelamar.profile.edit') }}" class="inline-flex items-center gap-1.5 mt-2 text-[11px] font-bold text-emerald-700 hover:underline"><i class="fa-solid fa-pen-to-square"></i>Lengkapi profil</a>
        </div>
    </div>

    {{-- F17: Rekomendasi loker --}}
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-extrabold text-slate-900">
            <i class="fa-solid fa-wand-magic-sparkles text-emerald-600 mr-2"></i>Rekomendasi untukmu
        </h2>
        <a href="{{ route('pelamar.alerts.index') }}" class="text-[11px] font-bold text-emerald-600 hover:underline">Atur job alert →</a>
    </div>

    @if($recommendations->isEmpty())
        <div class="bg-white rounded-2xl p-8 text-center border border-slate-100 shadow-sm mb-8">
            <p class="text-sm font-semibold text-slate-500">Belum ada rekomendasi — <a href="{{ route('home') }}" class="text-emerald-600 font-bold underline">jelajahi loker</a> dan lengkapi profil agar rekomendasi makin akurat.</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
            @foreach($recommendations as $rec)
                <x-job-card :job="$rec" />
            @endforeach
        </div>
    @endif

    <div class="flex items-center justify-between mb-4" id="tersimpan">
        <h2 class="text-lg font-extrabold text-slate-900">
            <i class="fa-solid fa-heart text-rose-500 mr-2"></i>Loker Tersimpan
        </h2>
        <span class="text-xs font-bold text-slate-600">{{ $savedJobs->total() }} loker</span>
    </div>

    @if($savedJobs->isEmpty())
        <div class="bg-white rounded-2xl p-12 text-center border border-slate-100 shadow-sm">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-rose-50 flex items-center justify-center text-rose-300 text-2xl mb-4">
                <i class="fa-regular fa-heart"></i>
            </div>
            <h3 class="text-lg font-extrabold text-slate-800">Belum ada loker tersimpan</h3>
            <p class="text-sm text-slate-500 font-medium mt-1">Buka detail loker lalu tekan tombol <strong>Simpan</strong>.</p>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 mt-6 px-5 py-2.5 bg-emerald-600 text-white text-sm font-bold rounded-xl hover:bg-emerald-700 transition-colors">
                <i class="fa-solid fa-magnifying-glass"></i> Jelajahi Loker
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($savedJobs as $job)
                <article class="bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition-all p-5 flex flex-col gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-pink-800 bg-pink-100 px-2.5 py-1 rounded-lg border border-pink-200">
                            <i class="fa-solid {{ $job->category->icon ?? 'fa-briefcase' }} text-pink-500"></i> {{ $job->category->nama ?? 'Umum' }}
                        </span>
                        @if($job->is_premium)
                            <span class="text-[10px] font-bold text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full"><i class="fa-solid fa-crown"></i> Premium</span>
                        @endif
                    </div>

                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 line-clamp-2">{{ $job->posisi }}</h3>
                        <p class="text-xs font-bold text-pink-700 mt-1 truncate"><i class="fa-solid fa-store mr-1"></i>{{ $job->nama_usaha }}</p>
                        <p class="text-xs font-semibold text-slate-500 mt-1 truncate"><i class="fa-solid fa-location-dot text-rose-400 mr-1"></i>{{ $job->lokasi }}</p>
                    </div>

                    <div class="mt-auto flex items-center gap-2 pt-3 border-t border-slate-100">
                        <a href="{{ route('jobs.show', $job->slug) }}" class="flex-1 py-2 text-center text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">Detail</a>
                        <a href="{{ $job->wa_link }}" target="_blank" rel="noopener" data-track-job="{{ $job->id }}"
                           class="flex-1 py-2 text-center text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 rounded-lg transition-colors">
                            <i class="fa-brands fa-whatsapp mr-1"></i>Lamar
                        </a>
                        <form action="{{ route('pelamar.saved.destroy', $job) }}" method="POST"
                              data-confirm="Hapus loker ini dari daftar tersimpan?">
                            @csrf @method('DELETE')
                            <button type="submit" title="Hapus dari tersimpan" aria-label="Hapus dari tersimpan"
                                class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition-colors flex items-center justify-center text-xs">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-8">{{ $savedJobs->links() }}</div>
    @endif
</div>
@endsection
