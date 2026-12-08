@extends('layouts.app')

@section('title', 'Pembayaran & Invoice Premium - LokerUMKM')

@section('content')
<div class="w-full max-w-4xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-amber-500 to-yellow-500 flex items-center justify-center shadow-md shadow-amber-500/30">
                <i class="fa-solid fa-receipt text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Pembayaran &amp; Invoice Premium</h1>
                <p class="text-xs text-slate-500 font-semibold">F23 — riwayat invoice premium, status, dan unduh kuitansi PDF</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 font-bold text-xs">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 font-bold text-xs">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-3 gap-3 mb-6">
        <div class="bg-white p-4 rounded-2xl border border-amber-200 shadow-sm text-center">
            <span class="text-[10px] font-black text-amber-700 uppercase tracking-wider">Menunggu</span>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['pending'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-emerald-200 shadow-sm text-center">
            <span class="text-[10px] font-black text-emerald-700 uppercase tracking-wider">Lunas</span>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['lunas'] }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm text-center">
            <span class="text-[10px] font-black text-slate-600 uppercase tracking-wider">Total Invoice</span>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</div>
        </div>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        @if($invoices->isEmpty())
            <div class="text-center py-12">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-amber-50 flex items-center justify-center mb-3">
                    <i class="fa-solid fa-receipt text-amber-300 text-2xl"></i>
                </div>
                <p class="text-sm font-extrabold text-slate-700">Belum ada invoice</p>
                <p class="text-xs font-medium text-slate-400 mt-1 max-w-sm mx-auto">Invoice dibuat otomatis saat Anda mengajukan premium (saat posting loker atau lewat tombol "Ajukan Premium" pada loker aktif).</p>
            </div>
        @else
            <div class="space-y-2.5">
                @foreach($invoices as $invoice)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-xl border border-slate-100 bg-slate-50/60">
                        <div class="min-w-0">
                            <p class="font-mono text-xs font-black text-slate-900">{{ $invoice->invoice_number }}</p>
                            <p class="text-[11px] font-semibold text-slate-500 truncate">
                                {{ $invoice->job?->posisi ?? 'loker' }} · Rp {{ number_format($invoice->amount, 0, ',', '.') }} ·
                                {{ $invoice->issued_at?->translatedFormat('d M Y H:i') ?? $invoice->created_at->translatedFormat('d M Y') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @php
                                $badge = ['pending' => 'bg-amber-100 text-amber-800 border-amber-200', 'lunas' => 'bg-emerald-100 text-emerald-800 border-emerald-200', 'ditolak' => 'bg-rose-100 text-rose-800 border-rose-200', 'batal' => 'bg-slate-100 text-slate-600 border-slate-200'][$invoice->status] ?? '';
                            @endphp
                            <span class="px-2.5 py-1 rounded-lg border text-[10px] font-black uppercase {{ $badge }}">{{ $invoice->status }}</span>
                            <a href="{{ route('business.invoices.show', $invoice) }}" class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-[11px] font-black transition-colors">
                                <i class="fa-solid fa-eye mr-1"></i>Detail
                            </a>
                            <a href="{{ route('business.invoices.pdf', $invoice) }}" class="px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 text-[11px] font-black transition-colors">
                                <i class="fa-solid fa-file-pdf mr-1"></i>PDF
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-5">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
