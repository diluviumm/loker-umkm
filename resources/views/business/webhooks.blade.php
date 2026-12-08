@extends('layouts.app')

@section('title', 'Webhook & Integrasi - LokerUMKM')

@section('content')
<div class="w-full max-w-4xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-indigo-500 to-violet-600 flex items-center justify-center shadow-md shadow-indigo-500/30">
                <i class="fa-solid fa-plug text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Webhook &amp; Integrasi</h1>
                <p class="text-xs text-slate-500 font-semibold">F28 — terima event lamaran/loker di sistem eksternal (ATS) dengan signature HMAC-SHA256</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 font-bold text-xs">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 font-bold text-xs">{{ session('error') }}</div>
    @endif

    {{-- Daftar webhook --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm mb-5">
        <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-indigo-100">
            <i class="fa-solid fa-link text-indigo-500 mr-2"></i>Endpoint Terdaftar
        </h2>

        @if($webhooks->isEmpty())
            <p class="text-xs font-semibold text-slate-400 py-4 text-center">Belum ada webhook. Daftarkan endpoint di bawah.</p>
        @else
            <div class="space-y-3">
                @foreach($webhooks as $hook)
                    <div class="p-4 rounded-xl border border-slate-100 bg-slate-50/60">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-xs font-bold text-slate-800 truncate">{{ $hook->url }}</p>
                                <div class="flex flex-wrap gap-1.5 mt-1.5">
                                    @foreach($hook->events as $event)
                                        <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-black">{{ $event }}</span>
                                    @endforeach
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $hook->active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">{{ $hook->active ? 'aktif' : 'nonaktif' }}</span>
                                </div>
                                <p class="text-[10px] font-semibold text-slate-400 mt-1.5">Secret: <code class="font-mono">{{ Str::limit($hook->secret, 12) }}…</code> (verifikasi header <code class="font-mono">X-Webhook-Signature</code> = sha256 HMAC dari body)</p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <form action="{{ route('business.webhooks.test', $hook) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 text-[11px] font-black transition-colors" title="Kirim event tes">
                                        <i class="fa-solid fa-vial mr-1"></i>Tes
                                    </button>
                                </form>
                                <form action="{{ route('business.webhooks.destroy', $hook) }}" method="POST" data-confirm="Hapus webhook ini?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-3 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 border border-rose-200 text-[11px] font-black transition-colors" title="Hapus">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Form tambah --}}
    <form action="{{ route('business.webhooks.store') }}" method="POST" class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm mb-5 space-y-4">
        @csrf
        <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-indigo-100">
            <i class="fa-solid fa-plus text-indigo-500 mr-2"></i>Daftarkan Webhook
        </h2>

        <div>
            <label for="url" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">URL Endpoint (https) <span class="text-rose-500">*</span></label>
            <input type="url" name="url" id="url" required placeholder="https://ats.example.com/webhook/lokerumkm"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-indigo-400 focus:outline-none focus:ring-4 focus:ring-indigo-100 font-semibold text-slate-800 text-sm">
            <p class="text-[11px] font-medium text-slate-400 mt-1">Host publik saja (SSR-guard menolak IP privat/internal). Port 80/443/8080/8443.</p>
            @error('url')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <span class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Event <span class="text-rose-500">*</span></span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach(\App\Models\BusinessWebhook::EVENTS as $event)
                    <label class="flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 cursor-pointer hover:bg-indigo-50/50 transition-colors">
                        <input type="checkbox" name="events[]" value="{{ $event }}" class="w-4 h-4 accent-indigo-500">
                        <code class="text-[11px] font-mono font-bold text-slate-700">{{ $event }}</code>
                    </label>
                @endforeach
            </div>
            @error('events')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-sm transition-all">
            <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Webhook
        </button>
    </form>

    {{-- Pengiriman terakhir --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-indigo-100">
            <i class="fa-solid fa-clock-rotate-left text-indigo-500 mr-2"></i>Pengiriman Terakhir
        </h2>

        @if($deliveries->isEmpty())
            <p class="text-xs font-semibold text-slate-400 py-4 text-center">Belum ada pengiriman.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-left text-[10px] uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="py-2 pr-3">Waktu</th>
                            <th class="py-2 px-3">Event</th>
                            <th class="py-2 px-3">Kode</th>
                            <th class="py-2 px-3">Upaya</th>
                            <th class="py-2 pl-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($deliveries as $delivery)
                            <tr>
                                <td class="py-2 pr-3 font-semibold text-slate-600 whitespace-nowrap">{{ $delivery->created_at->translatedFormat('d M H:i') }}</td>
                                <td class="py-2 px-3"><code class="font-mono text-[10px] font-bold text-indigo-700">{{ $delivery->event }}</code></td>
                                <td class="py-2 px-3 font-black {{ $delivery->response_code && $delivery->response_code < 300 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $delivery->response_code ?? '—' }}</td>
                                <td class="py-2 px-3 font-semibold text-slate-600">{{ $delivery->attempts }}</td>
                                <td class="py-2 pl-3 text-slate-500 font-medium max-w-[16rem] truncate" title="{{ $delivery->error }}">{{ $delivery->error ?: ($delivery->delivered_at ? 'terkirim' : '—') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
