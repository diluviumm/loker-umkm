@extends('layouts.app')

@section('title', 'Moderasi Ulasan - Admin LokerUMKM')

@section('content')

<div class="hero-pink-gradient text-slate-900 py-8 border-b border-pink-200/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <span class="px-4 py-1.5 bg-white/80 text-amber-900 text-xs font-black uppercase tracking-wider rounded-full border-2 border-amber-300 shadow-sm">
            Moderasi Review
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold mt-2 tracking-tight">Ulasan Employer</h1>
        <p class="text-sm text-slate-700 font-semibold mt-1">Review hanya dari pelamar yang sudah pernah melamar di usaha itu. Setujui sebelum tayang publik.</p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 mb-12 relative z-20">

    <x-admin-nav active="admin.reviews" />

    <div class="grid grid-cols-3 gap-3 mb-6">
        @foreach(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $st => $label)
            <a href="{{ route('admin.reviews.index', ['status' => $st]) }}"
               class="bg-white p-4 rounded-2xl border shadow-sm text-center hover:shadow-md transition-all {{ $status === $st ? 'ring-4 ring-amber-300 border-amber-300' : 'border-slate-200' }}">
                <span class="text-[10px] font-black text-slate-600 uppercase tracking-wider">{{ $label }}</span>
                <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats[$st] }}</div>
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-lg border border-pink-200/90">
        @if($reviews->isEmpty())
            <div class="text-center py-14 text-slate-400">
                <i class="fa-solid fa-star text-4xl mb-3 text-amber-200"></i>
                <p class="text-sm font-extrabold text-slate-600">Tidak ada ulasan pada status ini.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($reviews as $review)
                    <div class="p-5 rounded-2xl border-2 {{ $review->status === 'pending' ? 'bg-amber-50/40 border-amber-200' : 'bg-white border-slate-200' }}">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="max-w-2xl">
                                <div class="flex items-center gap-1.5 mb-1.5" aria-label="Rating {{ $review->rating }} dari 5">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="fa-solid fa-star text-sm {{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-200' }}"></i>
                                    @endfor
                                    <span class="ml-2 text-xs font-black text-slate-700">{{ $review->rating }}/5</span>
                                </div>
                                <h2 class="text-base font-extrabold text-slate-900">{{ $review->business?->nama_usaha ?? '—' }}</h2>
                                <p class="text-sm text-slate-700 font-medium mt-1">{{ $review->comment ?: '(tanpa komentar)' }}</p>
                                <p class="text-[11px] font-semibold text-slate-400 mt-1.5">
                                    Oleh {{ $review->user?->name ?? '—' }} · {{ $review->created_at->translatedFormat('d M Y H:i') }}
                                    @if($review->moderator) · dimoderasi {{ $review->moderator?->name }} @endif
                                </p>
                            </div>

                            @if($review->status === 'pending')
                                <div class="flex items-center gap-2 shrink-0">
                                    <form action="{{ route('admin.reviews.update', $review) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="px-4 py-2.5 text-xs font-black rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white transition-colors">
                                            <i class="fa-solid fa-check mr-1"></i> Setujui
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.reviews.update', $review) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="px-4 py-2.5 text-xs font-black rounded-xl bg-rose-100 hover:bg-rose-200 text-rose-900 border border-rose-300 transition-colors">
                                            <i class="fa-solid fa-xmark mr-1"></i> Tolak
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span class="px-3 py-1.5 rounded-xl text-[10px] font-black uppercase {{ $review->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }} self-start">{{ $review->status }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $reviews->links() }}
            </div>
        @endif
    </div>
</div>

@endsection
