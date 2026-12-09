@extends('layouts.app')

@section('title', 'Job Alerts — LokerUMKM')

@section('content')
<div class="w-full max-w-4xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('pelamar.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-emerald-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-600 flex items-center justify-center shadow-md shadow-emerald-500/30">
                <i class="fa-solid fa-bell text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Job Alerts &amp; Notifikasi</h1>
                <p class="text-xs text-slate-500 font-semibold">F15 — simpan pencarian di beranda, kami kabari saat ada loker baru yang cocok (cek per jam)</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 font-bold text-xs">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 font-bold text-xs">{{ session('error') }}</div>
    @endif

    {{-- A5 (9 Des): Web Push — notifikasi loker baru langsung di browser --}}
    @if(config('loker.push.vapid_public'))
        <div class="mb-5 p-4 bg-white border border-pink-200 rounded-2xl shadow-sm flex flex-col sm:flex-row sm:items-center gap-3" data-push-card>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-extrabold text-slate-800"><i class="fa-solid fa-bell text-pink-500 mr-1.5"></i>Notifikasi Push Loker Baru</p>
                <p class="text-xs font-semibold text-slate-500 mt-1">Diberi tahu langsung di browser/HP saat ada loker aktif yang cocok dengan pencarian tersimpan — tanpa harus membuka situs. Perlu izin notifikasi dari browser.</p>
                <p class="text-[11px] font-bold mt-1.5" data-push-status></p>
            </div>
            <button type="button" data-push-enable data-push-key="{{ config('loker.push.vapid_public') }}" data-push-url="{{ route('pelamar.push.subscribe') }}" class="shrink-0 px-4 py-2.5 bg-gradient-to-r from-pink-600 to-rose-600 text-white font-black rounded-xl text-xs hover:from-pink-700 hover:to-rose-700 transition-all">
                <i class="fa-solid fa-bell mr-1"></i> Aktifkan Push
            </button>
        </div>
    @endif

    {{-- Pencarian tersimpan --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm mb-6">
        <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-emerald-100">
            <i class="fa-solid fa-magnifying-glass text-emerald-600 mr-2"></i>Pencarian Tersimpan
        </h2>

        @if($searches->isEmpty())
            <p class="text-xs font-semibold text-slate-400 py-4 text-center">
                Belum ada pencarian tersimpan. Buka <a href="{{ route('home') }}" class="text-emerald-600 font-bold underline">beranda</a>,
                filter loker yang kamu mau, lalu klik "Simpan pencarian ini".
            </p>
        @else
            <div class="space-y-2.5">
                @foreach($searches as $search)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-100 bg-slate-50/60">
                        <div class="min-w-0">
                            <p class="font-extrabold text-slate-900 text-sm truncate">{{ $search->label }}</p>
                            <p class="text-[11px] font-semibold text-slate-500 truncate">
                                @if($search->filters)
                                    {{ collect($search->filters)->filter()->map(fn($v, $k) => $k . ': ' . $v)->implode(' · ') ?: 'Semua loker' }}
                                @else
                                    Semua loker
                                @endif
                            </p>
                            <p class="text-[10px] font-bold text-slate-400 mt-0.5">
                                @if($search->notify_email)<span class="mr-2"><i class="fa-solid fa-envelope mr-0.5"></i>Email</span>@endif
                                @if($search->notify_wa)<span class="mr-2"><i class="fa-brands fa-whatsapp mr-0.5"></i>WA</span>@endif
                                <span><i class="fa-solid fa-clock mr-0.5"></i>Cek terakhir: {{ $search->last_notified_at?->diffForHumans() ?? 'belum pernah' }}</span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <form action="{{ route('pelamar.alerts.toggle', $search) }}" method="POST">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-3 py-2 rounded-xl text-[11px] font-black transition-colors {{ $search->active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border border-slate-200 hover:bg-slate-200' }}">
                                    {{ $search->active ? 'Aktif' : 'Dijeda' }}
                                </button>
                            </form>
                            <form action="{{ route('pelamar.alerts.destroy', $search) }}" method="POST" data-confirm="Hapus pencarian ini?">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 border border-rose-200 text-[11px] font-black transition-colors" title="Hapus">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Notifikasi terbaru --}}
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-emerald-100 mb-4">
            <h2 class="text-sm font-extrabold text-slate-900">
                <i class="fa-solid fa-bell text-emerald-600 mr-2"></i>Notifikasi Terbaru
                @if($unread > 0)
                    <span class="ml-1 px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-black">{{ $unread }} baru</span>
                @endif
            </h2>
            <a href="{{ route('notifications.index') }}" class="text-[11px] font-bold text-emerald-600 hover:underline">Lihat semua →</a>
        </div>

        @if($notifications->isEmpty())
            <p class="text-xs font-semibold text-slate-400 py-4 text-center">Belum ada notifikasi.</p>
        @else
            <div class="space-y-2">
                @foreach($notifications as $note)
                    @php($data = $note->data)
                    <a href="{{ route('notifications.read', $note->id) }}"
                       class="flex items-start gap-3 p-3 rounded-xl border transition-colors {{ $note->read_at ? 'border-slate-100 hover:bg-slate-50' : 'border-emerald-200 bg-emerald-50/60 hover:bg-emerald-50' }}">
                        <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ ($data['type'] ?? '') === 'job_alert' ? 'bg-emerald-100 text-emerald-600' : 'bg-pink-100 text-pink-600' }}">
                            <i class="fa-solid {{ ($data['type'] ?? '') === 'job_alert' ? 'fa-bell' : 'fa-paper-plane' }} text-xs"></i>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-xs font-extrabold text-slate-900 truncate">{{ $data['title'] ?? 'Notifikasi' }}</span>
                            <span class="block text-[11px] font-medium text-slate-500 line-clamp-2">{{ $data['message'] ?? '' }}</span>
                            <span class="block text-[10px] font-semibold text-slate-400 mt-0.5">{{ $note->created_at->diffForHumans() }}</span>
                        </span>
                        @unless($note->read_at)
                            <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0 mt-1.5" aria-label="belum dibaca"></span>
                        @endunless
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
