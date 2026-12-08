@extends('layouts.app')

@section('title', 'Kelola Premium - Admin LokerUMKM Kaltim')

@section('content')

<div class="hero-pink-gradient text-slate-900 py-8 border-b border-pink-200/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="px-4 py-1.5 bg-white/80 text-amber-900 text-xs font-black uppercase tracking-wider rounded-full border-2 border-amber-300 shadow-sm">
                    Premium Per Loker
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold mt-2 tracking-tight">Kelola Pengajuan Premium</h1>
                <p class="text-sm text-slate-700 font-semibold mt-1">Dua cara mengaktifkan premium: <b>(1)</b> tab "Menunggu Verifikasi" — periksa bukti bayar lalu klik "Setujui Premium"; <b>(2)</b> tombol "Set Premium" di setiap baris (semua tab) — aktivasi manual admin, tercatat di Audit Log. Tombol "Cabut Premium" mengembalikan loker ke status gratis.</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-amber-900 font-bold rounded-xl border-2 border-amber-300 hover:bg-amber-50 transition-all text-xs sm:text-sm">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Moderasi
            </a>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 mb-12 relative z-20">

    <x-admin-nav active="admin.premium" />

    {{-- §3.3: pencarian pengajuan premium --}}
    <form method="GET" action="{{ route('admin.premium') }}" class="flex flex-col sm:flex-row gap-2.5 mb-6">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400"><i class="fa-solid fa-magnifying-glass text-sm"></i></span>
            <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Cari posisi, nama usaha, atau lokasi..."
                class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm bg-white">
        </div>
        <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-sm transition-all"><i class="fa-solid fa-filter mr-1"></i> Cari</button>
        @if(filled($q ?? null))
            <a href="{{ route('admin.premium', ['tab' => $tab]) }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-sm text-center transition-all">Reset</a>
        @endif
    </form>

    {{-- Tab --}}
    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar mb-6">
        @php
            $tabs = [
                'menunggu' => ['label' => 'Menunggu Verifikasi', 'count' => $stats['menunggu'], 'icon' => 'fa-clock', 'active' => 'bg-amber-700 text-white shadow-lg shadow-amber-700/30'],
                'aktif'    => ['label' => 'Premium Aktif', 'count' => $stats['aktif'], 'icon' => 'fa-crown', 'active' => 'bg-amber-500 text-slate-950 shadow-lg shadow-amber-500/30'],
                'berakhir' => ['label' => 'Akan Berakhir (7 hari)', 'count' => $stats['berakhir'], 'icon' => 'fa-hourglass-half', 'active' => 'bg-rose-600 text-white shadow-lg shadow-rose-600/30'],
                'riwayat'  => ['label' => 'Riwayat', 'count' => null, 'icon' => 'fa-list', 'active' => 'bg-slate-900 text-white shadow-lg'],
            ];
        @endphp
        @foreach($tabs as $key => $t)
            <a href="{{ route('admin.premium', array_filter(['tab' => $key, 'q' => $q ?? null])) }}" class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-black whitespace-nowrap transition-all inline-flex items-center gap-2 {{ $tab === $key ? $t['active'] : 'bg-white text-slate-700 hover:bg-pink-50 border border-pink-200/60' }}">
                <i class="fa-solid {{ $t['icon'] }}"></i> {{ $t['label'] }}
                @if($t['count'] !== null)
                    <span class="px-2 py-0.5 text-[10px] font-black rounded-full {{ $tab === $key ? 'bg-black/15' : 'bg-pink-100 text-pink-800' }}">{{ $t['count'] }}</span>
                @endif
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-lg border border-pink-200/90">
        @if($jobs->isEmpty())
            <div class="text-center py-14 text-slate-400">
                <i class="fa-solid fa-crown text-4xl mb-3 text-amber-300"></i>
                <p class="text-sm font-extrabold text-slate-600">{{ ($q ?? '') !== '' ? 'Tidak ada hasil untuk pencarian "' . $q . '".' : ($tab === 'menunggu' ? 'Antrean verifikasi kosong — tidak ada pengajuan premium yang menunggu.' : ($tab === 'aktif' ? 'Belum ada loker premium yang aktif.' : ($tab === 'berakhir' ? 'Tidak ada premium yang akan berakhir dalam 7 hari.' : 'Belum ada riwayat pengajuan premium.'))) }}</p>
                @if(($q ?? '') === '' && $tab === 'menunggu')
                    <p class="text-xs font-semibold mt-1 max-w-md mx-auto">Pengajuan masuk dari dashboard owner — tombol "Ajukan Premium" pada loker aktif, atau checkbox Premium saat posting loker + unggah bukti transfer. Cek juga tab "Premium Aktif" dan "Riwayat".</p>
                @elseif(($q ?? '') === '')
                    <p class="text-xs font-semibold mt-1 max-w-md mx-auto">Pindah tab di atas untuk melihat status premium lainnya.</p>
                @endif
            </div>
        @else
            <div class="space-y-4">
                @foreach($jobs as $job)
                    <div class="p-5 rounded-2xl border-2 flex flex-col lg:flex-row lg:items-center justify-between gap-4 {{ $job->is_premium ? 'bg-amber-50/60 border-amber-200' : 'bg-white border-pink-200' }}">
                        <div class="max-w-2xl">
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                @if($job->is_premium)
                                    <span class="px-3 py-1 rounded-full text-xs font-black uppercase bg-yellow-400 text-slate-950 shadow-sm"><i class="fa-solid fa-crown mr-1"></i> Premium</span>
                                @elseif($job->premium_requested)
                                    <span class="px-3 py-1 rounded-full text-xs font-black uppercase bg-amber-200 text-amber-950 border border-amber-300"><i class="fa-solid fa-clock mr-1"></i> Menunggu verifikasi</span>
                                @endif
                                <span class="text-xs text-slate-500 font-semibold">{{ $job->created_at->translatedFormat('d M Y H:i') }}</span>
                            </div>
                            <h2 class="text-base sm:text-lg font-extrabold text-slate-900">{{ $job->posisi }}</h2>
                            <p class="text-sm font-bold text-pink-700">{{ $job->nama_usaha }} <span class="text-slate-400 font-semibold">· {{ $job->lokasi }} · {{ $job->status }}</span></p>
                            @if($job->expires_at)
                                <p class="text-xs font-semibold text-amber-800 mt-1"><i class="fa-solid fa-hourglass-half mr-1"></i> Berakhir {{ $job->expires_at->translatedFormat('d M Y') }}</p>
                            @endif
                            @if($job->bukti_pembayaran)
                                <a href="{{ route('documents.show', ['path' => $job->bukti_pembayaran]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 mt-2 text-xs font-bold text-emerald-700 hover:text-emerald-800">
                                    <i class="fa-solid fa-receipt"></i> Lihat bukti pembayaran
                                </a>
                            @else
                                <p class="text-xs font-semibold text-amber-700 mt-2"><i class="fa-solid fa-triangle-exclamation mr-1"></i> Belum ada bukti pembayaran terlampir.</p>
                            @endif
                            @if($job->invoices->isNotEmpty())
                                @php($inv = $job->invoices->first())
                                <p class="text-xs font-semibold text-slate-500 mt-1.5">
                                    <i class="fa-solid fa-file-invoice mr-1"></i> Invoice <code class="font-mono font-bold text-slate-700">{{ $inv->invoice_number }}</code>
                                    · Rp {{ number_format($inv->amount, 0, ',', '.') }}
                                    · <span class="uppercase font-black {{ $inv->status === 'lunas' ? 'text-emerald-700' : ($inv->status === 'pending' ? 'text-amber-700' : 'text-slate-500') }}">{{ $inv->status }}</span>
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if(! $job->is_premium)
                                <form action="{{ route('admin.jobs.approve', $job->id) }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="is_premium" value="1">
                                    <button type="submit" @disabled(! $job->hasPaidPremium()) title="{{ $job->hasPaidPremium() ? 'Setujui sebagai Premium' : 'Belum ada bukti bayar yang valid' }}" class="px-4 py-2.5 text-xs font-black rounded-xl transition-all {{ $job->hasPaidPremium() ? 'bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-sm' : 'bg-slate-200 text-slate-400 cursor-not-allowed' }}">
                                        <i class="fa-solid fa-crown mr-1"></i> Setujui Premium
                                    </button>
                                </form>
                            @endif
                            <form action="{{ route('admin.jobs.toggle-premium', $job->id) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-4 py-2.5 text-xs font-black rounded-xl border transition-colors {{ $job->is_premium ? 'bg-rose-50 border-rose-200 text-rose-700 hover:bg-rose-100' : 'bg-pink-50 border-pink-200 text-pink-900 hover:bg-pink-100' }}">
                                    <i class="fa-solid fa-crown mr-1.5 text-amber-500"></i> {{ $job->is_premium ? 'Cabut Premium' : 'Set Premium' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $jobs->links() }}
            </div>
        @endif
    </div>
</div>

@endsection
