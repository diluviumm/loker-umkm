@extends('layouts.app')

@section('title', 'Template Loker - LokerUMKM')

@section('content')
<div class="w-full max-w-3xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-pink-500 to-rose-500 flex items-center justify-center shadow-md shadow-pink-500/30">
                <i class="fa-solid fa-copy text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Template Loker</h1>
                <p class="text-xs text-slate-500 font-semibold">F25 — simpan form loker berulang, mulai posting dari template dalam 1 klik</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 font-bold text-xs">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        @if($templates->isEmpty())
            <div class="text-center py-12">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-pink-50 flex items-center justify-center mb-3">
                    <i class="fa-solid fa-copy text-pink-300 text-2xl"></i>
                </div>
                <p class="text-sm font-extrabold text-slate-700">Belum ada template</p>
                <p class="text-xs font-medium text-slate-400 mt-1 max-w-sm mx-auto">Saat pasang loker, centang "Simpan juga sebagai template" agar posisi yang sama bisa dipasang ulang cepat.</p>
                <a href="{{ route('business.jobs.create') }}" class="inline-flex items-center gap-2 mt-4 px-5 py-2.5 bg-slate-900 text-white text-xs font-bold rounded-xl hover:bg-slate-800 transition-colors">
                    <i class="fa-solid fa-plus"></i> Pasang Loker
                </a>
            </div>
        @else
            <div class="space-y-2.5">
                @foreach($templates as $template)
                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-100 bg-slate-50/60">
                        <div class="min-w-0">
                            <p class="font-extrabold text-slate-900 text-sm truncate">{{ $template->name }}</p>
                            <p class="text-[11px] font-semibold text-slate-500">
                                Posisi: {{ $template->payload['posisi'] ?? '—' }} · Lokasi: {{ $template->payload['lokasi'] ?? '—' }} · {{ $template->created_at->diffForHumans() }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('business.jobs.create', ['template' => $template->id]) }}"
                               class="px-3.5 py-2 rounded-xl bg-pink-50 text-pink-700 hover:bg-pink-100 border border-pink-200 text-[11px] font-black transition-colors">
                                <i class="fa-solid fa-clone mr-1"></i>Pakai
                            </a>
                            <form action="{{ route('business.templates.destroy', $template) }}" method="POST" data-confirm="Hapus template {{ $template->name }}?">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 border border-rose-200 text-[11px] font-black transition-colors" title="Hapus template">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
