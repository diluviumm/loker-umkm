@extends('layouts.app')

@section('title', 'Lamaran Saya - LokerUMKM')

@section('content')
<div class="w-full max-w-5xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('pelamar.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-2">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
            </a>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Lamaran Saya <i class="fa-solid fa-paper-plane text-pink-500 text-base ml-1"></i></h1>
            <p class="text-xs text-slate-500 font-semibold mt-0.5">Semua lamaran yang Anda kirim melalui website.</p>
        </div>
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-pink-600 text-white font-bold rounded-xl hover:bg-pink-700 transition-all text-xs shadow-md shadow-pink-500/25">
            <i class="fa-solid fa-magnifying-glass"></i> Cari Loker
        </a>
    </div>

    @if(session('success'))
        <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-xs font-bold text-emerald-800"><i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs font-bold text-rose-800"><i class="fa-solid fa-circle-exclamation mr-1.5"></i>{{ session('error') }}</div>
    @endif

    {{-- Ringkasan riwayat + filter status (klik chip untuk memfilter) --}}
    @php
        $chips = [
            ''         => ['Total', $stats['total'], 'bg-slate-100 text-slate-800 border-slate-200'],
            'menunggu' => ['Menunggu', $stats['menunggu'], 'bg-amber-100 text-amber-800 border-amber-200'],
            'diproses' => ['Diproses', $stats['diproses'], 'bg-blue-100 text-blue-800 border-blue-200'],
            'diterima' => ['Diterima', $stats['diterima'], 'bg-emerald-100 text-emerald-800 border-emerald-200'],
            'ditolak'  => ['Ditolak', $stats['ditolak'], 'bg-rose-100 text-rose-800 border-rose-200'],
        ];
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 mb-5">
        @foreach($chips as $key => [$label, $jumlah, $cls])
            <a href="{{ route('pelamar.applications.index', $key !== '' ? ['status' => $key] : []) }}"
               class="rounded-2xl border p-3.5 {{ $cls }} {{ $status === $key ? 'ring-2 ring-pink-400' : '' }} hover:opacity-90 transition-all">
                <span class="block text-[10px] font-black uppercase tracking-wider opacity-70">{{ $label }}</span>
                <span class="block text-xl font-black">{{ $jumlah }}</span>
            </a>
        @endforeach
    </div>

    @if($applications->isEmpty())
        <div class="bg-white rounded-2xl border border-pink-200/80 p-10 text-center shadow-sm">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-pink-50 flex items-center justify-center text-pink-300 text-2xl mb-4"><i class="fa-solid fa-paper-plane"></i></div>
            <p class="text-sm font-extrabold text-slate-700">Belum ada lamaran.</p>
            <p class="text-xs text-slate-500 font-semibold mt-1">Buka detail loker dan klik "Kirim Lamaran" untuk mulai melamar.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach($applications as $app)
                @php
                    $badge = [
                        'menunggu' => ['bg-amber-100 text-amber-800 border-amber-200', 'fa-clock', 'Menunggu'],
                        'diproses' => ['bg-blue-100 text-blue-800 border-blue-200', 'fa-spinner', 'Diproses'],
                        'diterima' => ['bg-emerald-100 text-emerald-800 border-emerald-200', 'fa-circle-check', 'Diterima'],
                        'ditolak'  => ['bg-rose-100 text-rose-800 border-rose-200', 'fa-circle-xmark', 'Ditolak'],
                    ][$app->status] ?? ['bg-slate-100 text-slate-700 border-slate-200', 'fa-circle', $app->status];
                @endphp
                <div class="bg-white rounded-2xl border border-pink-200/80 p-4 sm:p-5 shadow-sm flex flex-col sm:flex-row sm:items-center gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-0.5">
                            <h2 class="font-black text-slate-900 text-sm truncate">{{ $app->job?->posisi ?? '(loker dihapus)' }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border {{ $badge[0] }}"><i class="fa-solid {{ $badge[1] }} mr-1"></i>{{ $badge[2] }}</span>
                        </div>
                        <p class="text-xs text-slate-500 font-semibold">
                            {{ $app->job?->nama_usaha }} · {{ $app->job?->lokasi }} · dikirim {{ $app->created_at->translatedFormat('d M Y H:i') }}
                        </p>
                        @if($app->catatan_employer)
                            <p class="text-[11px] text-slate-600 font-medium mt-1.5 bg-slate-50 rounded-lg px-2.5 py-1.5 border border-slate-100"><i class="fa-solid fa-comment-dots text-slate-400 mr-1"></i>Catatan pemilik: {{ $app->catatan_employer }}</p>
                        @endif
                        @if($app->reviewed_at)
                            <p class="text-[10px] text-slate-400 font-bold mt-1"><i class="fa-solid fa-clock-rotate-left mr-1"></i>Ditinjau {{ $app->reviewed_at->translatedFormat('d M Y H:i') }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if($app->job)
                            <a href="{{ route('jobs.show', $app->job->slug) }}" class="px-3.5 py-2 bg-blue-50 text-blue-600 font-black rounded-xl text-xs border border-blue-200 hover:bg-blue-100 transition-colors"><i class="fa-solid fa-eye"></i></a>
                        @endif
                        @if($app->status === 'menunggu')
                            <form action="{{ route('pelamar.applications.destroy', $app) }}" method="POST" data-confirm="Batalkan lamaran ini?">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3.5 py-2 bg-rose-50 text-rose-600 font-black rounded-xl text-xs border border-rose-200 hover:bg-rose-100 transition-colors"><i class="fa-solid fa-xmark"></i></button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $applications->links() }}</div>
    @endif
</div>
@endsection
