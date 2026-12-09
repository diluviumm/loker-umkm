@extends('layouts.app')

@section('title', 'Performa per Staf - LokerUMKM')

@section('content')

<div class="hero-pink-gradient text-slate-900 py-10 border-b border-pink-200/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <span class="px-3 py-1 bg-white/80 text-pink-800 text-[11px] font-black uppercase tracking-wider rounded-full border border-pink-300">Tim Usaha</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold mt-2 tracking-tight">Performa per Anggota</h1>
        <p class="text-sm text-slate-700 font-semibold mt-1 max-w-2xl">
            Rekapitulasi per owner/staff: berapa loker yang dipasang, tayangan, klik, dan lamaran
            yang masuk — dari data statistik harian (job_stat_daily) dan status lamaran.
        </p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="bg-white rounded-2xl border border-pink-200/80 shadow-sm overflow-hidden">
        @if(empty($rows))
            <div class="p-10 text-center">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-pink-50 flex items-center justify-center text-pink-300 text-2xl mb-3"><i class="fa-solid fa-users"></i></div>
                <p class="text-sm font-extrabold text-slate-700">Belum ada data anggota.</p>
                <p class="text-xs text-slate-500 font-semibold mt-1">Pasang loker atau undang staff dari dashboard usaha.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-pink-50/80 text-pink-900 uppercase tracking-wide text-[10px] font-black">
                        <tr>
                            <th class="px-4 py-3">Anggota</th>
                            <th class="px-4 py-3">Peran</th>
                            <th class="px-4 py-3 text-right">Loker</th>
                            <th class="px-4 py-3 text-right">Aktif</th>
                            <th class="px-4 py-3 text-right">Tayangan</th>
                            <th class="px-4 py-3 text-right">Klik</th>
                            <th class="px-4 py-3 text-right">Lamaran</th>
                            <th class="px-4 py-3">Status Lamaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                        @foreach($rows as $r)
                            <tr>
                                <td class="px-4 py-3 font-extrabold text-slate-900">{{ $r['user']->name }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black border {{ $r['role'] === 'owner' ? 'bg-amber-50 border-amber-200 text-amber-700' : 'bg-sky-50 border-sky-200 text-sky-700' }}">{{ ucfirst($r['role']) }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">{{ $r['jobs'] }}</td>
                                <td class="px-4 py-3 text-right text-emerald-700">{{ $r['aktif'] }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($r['views']) }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($r['clicks']) }}</td>
                                <td class="px-4 py-3 text-right font-black text-pink-700">{{ $r['applications'] }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex flex-wrap gap-1">
                                        <span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-black">Menunggu {{ $r['status']['menunggu'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-blue-50 border border-blue-200 text-blue-700 text-[10px] font-black">Proses {{ $r['status']['diproses'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-black">Diterima {{ $r['status']['diterima'] }}</span>
                                        <span class="px-1.5 py-0.5 rounded bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-black">Ditolak {{ $r['status']['ditolak'] }}</span>
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <p class="text-[11px] font-semibold text-slate-400 mt-4">
        <i class="fa-solid fa-circle-info mr-1"></i>Tayangan/klik = akumulasi statistik harian loker milik anggota tersebut; lamaran = jumlah aplikasi pada lokernya dengan rincian status. Halaman ini hanya terlihat oleh owner & staff usaha terkait.
    </p>
</div>

@endsection
