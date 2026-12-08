@extends('layouts.app')

@section('title', 'Notifikasi - LokerUMKM')

@section('content')
<div class="w-full max-w-3xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6 flex items-start justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-pink-500 to-rose-500 flex items-center justify-center shadow-md shadow-pink-500/30">
                <i class="fa-solid fa-bell text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Notifikasi</h1>
                <p class="text-xs text-slate-500 font-semibold">
                    @if($unread > 0) {{ $unread }} belum dibaca @else Semua sudah dibaca @endif
                </p>
            </div>
        </div>
        @if($unread > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition-colors">
                    <i class="fa-solid fa-check-double mr-1"></i> Tandai semua dibaca
                </button>
            </form>
        @endif
    </div>

    @if(session('success'))
        <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 font-bold text-xs">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        @if($notifications->isEmpty())
            <div class="text-center py-12">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-pink-50 flex items-center justify-center mb-3">
                    <i class="fa-regular fa-bell-slash text-pink-300 text-2xl"></i>
                </div>
                <p class="text-sm font-extrabold text-slate-700">Belum ada notifikasi</p>
                <p class="text-xs font-medium text-slate-400 mt-1">Lamaran baru, perubahan status lamaran, dan job alert akan muncul di sini.</p>
            </div>
        @else
            <div class="space-y-2">
                @foreach($notifications as $note)
                    @php($data = $note->data)
                    @php($noteIcon = match ($data['type'] ?? '') {
                        'job_alert' => 'fa-bell',
                        'application_status' => 'fa-arrows-rotate',
                        default => 'fa-paper-plane',
                    })
                    <a href="{{ route('notifications.read', $note->id) }}"
                       class="flex items-start gap-3 p-3.5 rounded-xl border transition-colors {{ $note->read_at ? 'border-slate-100 hover:bg-slate-50' : 'border-pink-200 bg-pink-50/50 hover:bg-pink-50' }}">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ ($data['type'] ?? '') === 'job_alert' ? 'bg-emerald-100 text-emerald-600' : ((($data['type'] ?? '') === 'application_status') ? 'bg-sky-100 text-sky-600' : 'bg-pink-100 text-pink-600') }}">
                            <i class="fa-solid {{ $noteIcon }} text-sm"></i>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-extrabold text-slate-900">{{ $data['title'] ?? 'Notifikasi' }}</span>
                            <span class="block text-xs font-medium text-slate-500 mt-0.5">{{ $data['message'] ?? '' }}</span>
                            <span class="block text-[10px] font-semibold text-slate-400 mt-1">{{ $note->created_at->translatedFormat('d M Y H:i') }}</span>
                        </span>
                        @unless($note->read_at)
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0 mt-1.5" aria-label="belum dibaca"></span>
                        @endunless
                    </a>
                @endforeach
            </div>

            <div class="mt-5">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
