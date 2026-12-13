@extends('layouts.app')

@section('title', 'Profil Pelamar - ' . $pelamar->name)

@section('content')
<div class="w-full max-w-5xl mx-auto px-4 sm:px-6 py-8">

    <a href="{{ route('business.applications.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Inbox Lamaran
    </a>

    <div class="bg-white rounded-2xl border border-pink-200/80 shadow-sm overflow-hidden">
        <div class="p-5 sm:p-6 bg-gradient-to-r from-pink-600 to-rose-600 text-white">
            <div class="flex items-start justify-between gap-3 flex-wrap">
                <div class="min-w-0">
                    <h1 class="text-xl sm:text-2xl font-extrabold truncate">{{ $pelamar->name }}</h1>
                    <p class="text-pink-100 text-xs font-semibold mt-1">
                        <i class="fa-solid fa-user-tag mr-1"></i>Pelamar
                        @if($seeker?->headline) · <i class="fa-solid fa-id-badge mr-1"></i>{{ $seeker->headline }} @endif
                    </p>
                </div>
                <span class="px-3 py-1.5 bg-white/20 rounded-xl text-[11px] font-black border border-white/40">{{ $applications->count() }} lamaran ke usaha Anda</span>
            </div>
        </div>

        <div class="p-5 sm:p-6 space-y-5">
            {{-- Ringkasan profil --}}
            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                @if($seeker?->city)<span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200"><i class="fa-solid fa-location-dot mr-1"></i>{{ $seeker->city }}</span>@endif
                @if($seeker?->pendidikan)<span class="px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 border border-sky-200"><i class="fa-solid fa-graduation-cap mr-1"></i>{{ $seeker->pendidikan }}</span>@endif
                @if($seeker?->pengalaman_tahun !== null)<span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200"><i class="fa-solid fa-briefcase mr-1"></i>{{ $seeker->pengalaman_tahun }} thn</span>@endif
                @if($seeker?->availability)<span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200"><i class="fa-solid fa-clock mr-1"></i>{{ ['segera' => 'Siap segera', '1_minggu' => '1 minggu', '1_bulan' => '1 bulan', 'fleksibel' => 'Fleksibel'][$seeker->availability] ?? $seeker->availability }}</span>@endif
                @if($seeker?->expected_salary)<span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200">Ekspektasi Rp {{ number_format($seeker->expected_salary, 0, ',', '.') }}</span>@endif
            </div>

            @if($seeker?->bio)
                <p class="text-sm text-slate-600 font-medium bg-slate-50 rounded-xl px-4 py-3 border border-slate-100 whitespace-pre-line">{{ $seeker->bio }}</p>
            @endif

            {{-- Dokumen (tautan terotorisasi: hanya untuk pelamar yang melamar ke usaha Anda) --}}
            <div class="flex flex-wrap gap-2">
                @if($seeker?->cv_path)
                    <a href="{{ route('documents.show', ['path' => $seeker->cv_path]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-bold hover:bg-emerald-100 transition-colors"><i class="fa-solid fa-file-pdf"></i> Lihat CV</a>
                @endif
                @if($seeker?->portfolio_path)
                    <a href="{{ route('documents.show', ['path' => $seeker->portfolio_path]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-purple-50 text-purple-700 border border-purple-200 rounded-xl text-xs font-bold hover:bg-purple-100 transition-colors"><i class="fa-solid fa-folder-open"></i> Portofolio</a>
                @elseif($seeker?->portfolio_url)
                    <a href="{{ $seeker->portfolio_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-purple-50 text-purple-700 border border-purple-200 rounded-xl text-xs font-bold hover:bg-purple-100 transition-colors"><i class="fa-solid fa-link"></i> Portofolio</a>
                @endif
                @if($seeker?->photo_path)
                    <a href="{{ route('documents.show', ['path' => $seeker->photo_path]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-sky-50 text-sky-700 border border-sky-200 rounded-xl text-xs font-bold hover:bg-sky-100 transition-colors"><i class="fa-solid fa-image"></i> Foto</a>
                @endif
            </div>

            {{-- Riwayat lamaran ke usaha ini --}}
            <div>
                <h2 class="text-xs font-black uppercase tracking-wide text-slate-600 mb-2">Lamaran ke Usaha Anda</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[11px] uppercase tracking-wider text-slate-600 border-b border-slate-200">
                                <th class="py-2 pr-3">Loker</th>
                                <th class="py-2 px-3">Status</th>
                                <th class="py-2 pl-3">Tanggal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($applications as $app)
                                @php
                                    $badge = [
                                        'menunggu' => 'bg-amber-100 text-amber-800',
                                        'diproses' => 'bg-blue-100 text-blue-800',
                                        'diterima' => 'bg-emerald-100 text-emerald-800',
                                        'ditolak'  => 'bg-rose-100 text-rose-800',
                                    ][$app->status] ?? 'bg-slate-100 text-slate-700';
                                @endphp
                                <tr>
                                    <td class="py-2.5 pr-3">
                                        <span class="font-bold text-slate-800">{{ $app->job?->posisi ?? '(loker dihapus)' }}</span>
                                        <span class="text-xs text-slate-500 font-semibold block">{{ $app->job?->nama_usaha }}</span>
                                    </td>
                                    <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded-md {{ $badge }} text-[10px] font-black uppercase">{{ $app->status }}</span></td>
                                    <td class="py-2.5 pl-3 text-xs font-semibold text-slate-600">{{ $app->created_at->translatedFormat('d M Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
