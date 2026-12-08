@extends('layouts.app')

@section('title', 'Laporan Publik - Admin LokerUMKM')

@section('content')

<div class="hero-pink-gradient text-slate-900 py-8 border-b border-pink-200/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <span class="px-4 py-1.5 bg-white/80 text-amber-900 text-xs font-black uppercase tracking-wider rounded-full border-2 border-amber-300 shadow-sm">
            Moderasi Laporan
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold mt-2 tracking-tight">Laporan Lowongan</h1>
        <p class="text-sm text-slate-700 font-semibold mt-1">Laporan penipuan/informasi palsu dari publik. Tinjau, tutup loker bermasalah, atau abaikan.</p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 mb-12 relative z-20">

    <x-admin-nav active="admin.reports" />

    {{-- Statistik status --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
        @foreach(['baru' => ['Rose', 'Baru'], 'ditinjau' => ['Amber', 'Ditinjau'], 'ditutup' => ['Emerald', 'Ditutup'], 'diabaikan' => ['Slate', 'Diabaikan']] as $st => [$color, $label])
            <a href="{{ route('admin.reports.index', ['status' => $st]) }}"
               class="bg-white p-4 rounded-2xl border border-{{ strtolower($color) }}-200 shadow-sm text-center hover:shadow-md transition-all {{ $status === $st ? 'ring-4 ring-' . strtolower($color) . '-300' : '' }}">
                <span class="text-[10px] font-black text-{{ strtolower($color) }}-700 uppercase tracking-wider">{{ $label }}</span>
                <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats[$st] }}</div>
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-lg border border-pink-200/90">
        @if($reports->isEmpty())
            <div class="text-center py-14 text-slate-400">
                <i class="fa-solid fa-flag text-4xl mb-3 text-emerald-200"></i>
                <p class="text-sm font-extrabold text-slate-600">Tidak ada laporan pada status ini.</p>
                <p class="text-xs font-semibold mt-1">Laporan dari tombol "Laporkan lowongan" di halaman detail loker akan muncul di sini.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($reports as $report)
                    <div class="p-5 rounded-2xl border-2 {{ $report->status === 'baru' ? 'bg-rose-50/40 border-rose-200' : 'bg-white border-slate-200' }}">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="max-w-2xl">
                                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[10px] font-black uppercase">{{ \App\Models\JobReport::REASONS[$report->reason] ?? $report->reason }}</span>
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase {{ ['baru' => 'bg-rose-100 text-rose-800', 'ditinjau' => 'bg-amber-100 text-amber-800', 'ditutup' => 'bg-emerald-100 text-emerald-800', 'diabaikan' => 'bg-slate-100 text-slate-600'][$report->status] ?? '' }}">{{ $report->status }}</span>
                                    <span class="text-xs text-slate-500 font-semibold">{{ $report->created_at->translatedFormat('d M Y H:i') }}</span>
                                </div>
                                @if($report->job)
                                    <h2 class="text-base font-extrabold text-slate-900">
                                        <a href="{{ route('jobs.show', $report->job->slug) }}" class="hover:text-rose-600">{{ $report->job->posisi }}</a>
                                        <span class="text-slate-400 font-semibold">· {{ $report->job->nama_usaha }} ({{ $report->job->status }})</span>
                                    </h2>
                                @endif
                                @if($report->business && !$report->job)
                                    <h2 class="text-base font-extrabold text-slate-900">Usaha: {{ $report->business->nama_usaha }}</h2>
                                @endif
                                @if($report->details)
                                    <p class="text-sm text-slate-700 font-medium mt-1.5 italic">"{{ $report->details }}"</p>
                                @endif
                                <p class="text-[11px] font-semibold text-slate-400 mt-1.5">
                                    Pelapor: {{ $report->reporter?->name ?? 'Tamu (anonim)' }} · IP {{ $report->ip ?? '—' }}
                                    @if($report->resolver) · ditindaklanjuti {{ $report->resolver?->name }}{{ $report->resolved_at ? ' (' . $report->resolved_at->translatedFormat('d M Y H:i') . ')' : '' }} @endif
                                </p>
                            </div>

                            @if($report->status === 'baru' || $report->status === 'ditinjau')
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    @if($report->status === 'baru')
                                        <form action="{{ route('admin.reports.update', $report) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status" value="ditinjau">
                                            <button type="submit" class="px-4 py-2.5 text-xs font-black rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 transition-colors">
                                                <i class="fa-solid fa-eye mr-1"></i> Tandai Ditinjau
                                            </button>
                                        </form>
                                    @endif
                                    @if($report->job)
                                        <form action="{{ route('admin.reports.update', $report) }}" method="POST" data-confirm="Tutup loker ini? Status loker akan menjadi DITOLAK (tidak tayang).">
                                            @csrf
                                            <input type="hidden" name="status" value="ditutup">
                                            <input type="hidden" name="close_job" value="1">
                                            <button type="submit" class="px-4 py-2.5 text-xs font-black rounded-xl bg-rose-600 hover:bg-rose-700 text-white transition-colors">
                                                <i class="fa-solid fa-ban mr-1"></i> Tutup Loker
                                            </button>
                                        </form>
                                    @endif
                                    <form action="{{ route('admin.reports.update', $report) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status" value="diabaikan">
                                        <button type="submit" class="px-4 py-2.5 text-xs font-black rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                                            <i class="fa-solid fa-xmark mr-1"></i> Abaikan
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $reports->links() }}
            </div>
        @endif
    </div>
</div>

@endsection
