@extends('layouts.app')

@section('title', 'Laporan Performa — ' . $job->posisi . ' - LokerUMKM')

@section('content')
@php
    $maxViews = collect($daily)->max('views') ?: 1;
@endphp
<div class="w-full max-w-5xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-sky-500 to-blue-600 flex items-center justify-center shadow-md shadow-sky-500/30">
                    <i class="fa-solid fa-chart-line text-white text-lg"></i>
                </div>
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900">Laporan Performa Loker</h1>
                    <p class="text-xs text-slate-500 font-semibold">{{ $job->posisi }} · {{ $job->nama_usaha }} · 30 hari terakhir</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('business.jobs.performance.csv', $job) }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition-colors">
                    <i class="fa-solid fa-file-csv mr-1"></i> CSV
                </a>
                <a href="{{ route('business.jobs.performance.pdf', $job) }}" class="px-4 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold rounded-xl text-xs border border-rose-200 transition-colors">
                    <i class="fa-solid fa-file-pdf mr-1"></i> PDF
                </a>
            </div>
        </div>
    </div>

    {{-- Funnel --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-sky-200 shadow-sm text-center">
            <span class="text-[10px] font-black text-sky-700 uppercase tracking-wider"><i class="fa-solid fa-eye mr-1"></i>Dilihat</span>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($totals['views']) }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-emerald-200 shadow-sm text-center">
            <span class="text-[10px] font-black text-emerald-700 uppercase tracking-wider"><i class="fa-brands fa-whatsapp mr-1"></i>Klik WA</span>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($totals['clicks']) }}</div>
            <span class="text-[10px] font-bold text-slate-400">CTR {{ $totals['ctr'] }}%</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-pink-200 shadow-sm text-center">
            <span class="text-[10px] font-black text-pink-700 uppercase tracking-wider"><i class="fa-solid fa-paper-plane mr-1"></i>Lamaran</span>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($totals['applications']) }}</div>
            <span class="text-[10px] font-bold text-slate-400">Konversi klik→lamar {{ $totals['apply_rate'] }}%</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-amber-200 shadow-sm text-center">
            <span class="text-[10px] font-black text-amber-700 uppercase tracking-wider"><i class="fa-solid fa-inbox mr-1"></i>Status</span>
            <div class="text-xs font-bold text-slate-700 mt-2 space-y-0.5">
                @forelse($byStatus as $status => $total)
                    <div>{{ ucfirst($status) }}: <strong>{{ $total }}</strong></div>
                @empty
                    <div class="text-slate-400">Belum ada lamaran</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Tren 30 hari --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm mb-6">
        <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-pink-100">
            <i class="fa-solid fa-chart-column text-pink-500 mr-2"></i>Tren Harian (30 hari)
        </h2>

        @if(empty($daily))
            <p class="text-xs font-semibold text-slate-400 py-6 text-center">Belum ada data — grafik terisi setelah loker mulai dilihat.</p>
        @else
            <div class="flex items-end gap-[3px] h-28" role="img" aria-label="Grafik batang dilihat per hari 30 hari terakhir">
                @foreach($daily as $day)
                    <div class="flex-1 rounded-t bg-pink-200 hover:bg-pink-500 transition-colors min-w-[4px]"
                         style="height: {{ max(3, (int) round($day['views'] / $maxViews * 100)) }}%"
                         title="{{ $day['date'] }} — {{ $day['views'] }} dilihat · {{ $day['clicks'] }} klik · {{ $day['applications'] }} lamaran"></div>
                @endforeach
            </div>
            <div class="flex justify-between text-[10px] font-bold text-slate-400 mt-2">
                <span>{{ $daily[0]['date'] ?? '' }}</span>
                <span class="text-pink-500">■ dilihat/hari</span>
                <span>{{ $daily[count($daily) - 1]['date'] ?? '' }}</span>
            </div>

            <div class="overflow-x-auto mt-4">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-left text-[10px] uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="py-2 pr-3">Tanggal</th>
                            <th class="py-2 px-3 text-right">Dilihat</th>
                            <th class="py-2 px-3 text-right">Klik WA</th>
                            <th class="py-2 pl-3 text-right">Lamaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach(array_reverse($daily) as $day)
                            <tr>
                                <td class="py-1.5 pr-3 font-semibold text-slate-600">{{ $day['date'] }}</td>
                                <td class="py-1.5 px-3 text-right font-bold text-slate-800">{{ $day['views'] }}</td>
                                <td class="py-1.5 px-3 text-right font-bold text-emerald-700">{{ $day['clicks'] }}</td>
                                <td class="py-1.5 pl-3 text-right font-bold text-pink-700">{{ $day['applications'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <p class="text-center text-[11px] font-medium text-slate-400">
        <i class="fa-solid fa-circle-info mr-1"></i>Data agregat harian (views/klik/lamaran). Counter total selamanya ada di kartu loker dashboard.
    </p>
</div>
@endsection
