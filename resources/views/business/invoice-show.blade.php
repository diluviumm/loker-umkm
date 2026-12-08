@extends('layouts.app')

@section('title', 'Invoice ' . $invoice->invoice_number . ' - LokerUMKM')

@section('content')
<div class="w-full max-w-2xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.invoices.index') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Pembayaran
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-amber-500 to-yellow-500 flex items-center justify-center shadow-md shadow-amber-500/30">
                <i class="fa-solid fa-file-invoice text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 font-mono">{{ $invoice->invoice_number }}</h1>
                <p class="text-xs text-slate-500 font-semibold">Invoice premium loker — terbit {{ $invoice->issued_at?->translatedFormat('d M Y H:i') ?? $invoice->created_at->translatedFormat('d M Y') }}</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 font-bold text-xs">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 font-bold text-xs">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm mb-5">
        <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100 mb-4">
            <span class="text-xs font-black text-slate-500 uppercase tracking-wider">Status</span>
            @php
                $badge = ['pending' => 'bg-amber-100 text-amber-800 border-amber-300', 'lunas' => 'bg-emerald-100 text-emerald-800 border-emerald-300', 'ditolak' => 'bg-rose-100 text-rose-800 border-rose-300', 'batal' => 'bg-slate-100 text-slate-600 border-slate-300'][$invoice->status] ?? '';
            @endphp
            <span class="px-3 py-1.5 rounded-xl border text-[11px] font-black uppercase {{ $badge }}">{{ $invoice->status }}</span>
        </div>

        <dl class="space-y-3 text-sm">
            <div class="flex justify-between gap-3">
                <dt class="font-semibold text-slate-500">Loker</dt>
                <dd class="font-extrabold text-slate-900 text-right">
                    {{ $invoice->job?->posisi ?? '—' }}
                    @if($invoice->job)
                        <span class="block text-[11px] font-semibold text-slate-400">{{ $invoice->job->nama_usaha }} · {{ $invoice->job->lokasi }}</span>
                    @endif
                </dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt class="font-semibold text-slate-500">Nominal</dt>
                <dd class="font-extrabold text-slate-900">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt class="font-semibold text-slate-500">Rekening (snapshot)</dt>
                <dd class="font-bold text-slate-800 text-right">{{ $invoice->bank_info_snapshot ?: '— (lihat pengaturan admin)' }}</dd>
            </div>
            @if($invoice->paid_at)
                <div class="flex justify-between gap-3">
                    <dt class="font-semibold text-slate-500">Dibayar</dt>
                    <dd class="font-bold text-emerald-700">{{ $invoice->paid_at->translatedFormat('d M Y H:i') }}</dd>
                </div>
            @endif
            @if($invoice->notes)
                <div class="flex justify-between gap-3">
                    <dt class="font-semibold text-slate-500">Catatan</dt>
                    <dd class="font-medium text-slate-700 text-right">{{ $invoice->notes }}</dd>
                </div>
            @endif
        </dl>

        @if($invoice->proof_path)
            <div class="mt-4 pt-4 border-t border-slate-100">
                <a href="{{ route('documents.show', ['path' => $invoice->proof_path]) }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold rounded-xl text-xs transition-colors">
                    <i class="fa-solid fa-receipt"></i> Lihat bukti pembayaran terunggah
                </a>
            </div>
        @endif
    </div>

    @if($invoice->status === 'pending')
        @if(app(\App\Services\MidtransService::class)->isConfigured())
            <form action="{{ route('business.payments.midtrans', $invoice) }}" method="POST" class="mb-5">
                @csrf
                <button type="submit" class="w-full py-3.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black rounded-xl text-sm transition-all shadow-md">
                    <i class="fa-solid fa-credit-card mr-2"></i>Bayar Otomatis (Midtrans — QRIS/e-wallet/virtual account)
                </button>
            </form>
        @else
            <div class="mb-5 p-4 bg-sky-50 border border-sky-200 rounded-xl">
                <p class="text-xs font-bold text-sky-900"><i class="fa-solid fa-circle-info mr-1"></i>Alur manual:</p>
                <ol class="text-[11px] font-semibold text-sky-800 mt-1.5 space-y-1 list-decimal list-inside">
                    <li>Transfer sebesar <strong>Rp {{ number_format($invoice->amount, 0, ',', '.') }}</strong> ke rekening di atas (atau hubungi admin bila kosong).</li>
                    <li>Ajukan/unggah bukti pembayaran lewat dashboard loker (tombol "Ajukan Premium").</li>
                    <li>Admin memverifikasi bukti → premium aktif &amp; invoice otomatis <strong>lunas</strong>.</li>
                </ol>
            </div>
        @endif
    @endif

    <div class="flex flex-col sm:flex-row gap-2.5">
        <a href="{{ route('business.invoices.pdf', $invoice) }}" class="flex-1 py-3 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-sm text-center transition-all">
            <i class="fa-solid fa-file-pdf mr-1.5"></i>Unduh Kuitansi PDF
        </a>
        <a href="{{ route('business.dashboard') }}" class="px-5 py-3 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200 transition-all text-sm text-center">
            Kembali
        </a>
    </div>
</div>
@endsection
