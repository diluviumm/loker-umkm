@extends('layouts.app')

@section('title', 'Semua Lamaran - Admin LokerUMKM Kaltim')

@section('content')

<div class="hero-pink-gradient text-slate-900 py-8 border-b border-pink-200/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="px-4 py-1.5 bg-white/80 text-amber-900 text-xs font-black uppercase tracking-wider rounded-full border-2 border-amber-300 shadow-sm">
                    Lamaran
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold mt-2 tracking-tight">Semua Lamaran</h1>
                <p class="text-sm text-slate-700 font-semibold mt-1">Lamaran dari seluruh pelamar ke seluruh loker — satu tempat untuk memantau semuanya.</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-amber-900 font-bold rounded-xl border-2 border-amber-300 hover:bg-amber-50 transition-all text-xs sm:text-sm">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Moderasi
            </a>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 mb-12 relative z-20">

    <x-admin-nav active="admin.applications" />

    @if(session('success'))
        <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-xs font-bold text-emerald-800"><i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs font-bold text-rose-800"><i class="fa-solid fa-circle-exclamation mr-1.5"></i>{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 mb-5">
        @foreach(['' => ['Total', $stats['total'], 'bg-slate-100 text-slate-800 border-slate-200'], 'menunggu' => ['Menunggu', $stats['menunggu'], 'bg-amber-100 text-amber-800 border-amber-200'], 'diproses' => ['Diproses', $stats['diproses'], 'bg-blue-100 text-blue-800 border-blue-200'], 'diterima' => ['Diterima', $stats['diterima'], 'bg-emerald-100 text-emerald-800 border-emerald-200'], 'ditolak' => ['Ditolak', $stats['ditolak'], 'bg-rose-100 text-rose-800 border-rose-200']] as $key => [$label, $jumlah, $cls])
            <a href="{{ route('admin.applications', $key !== '' ? ['status' => $key] : []) }}"
               class="rounded-2xl border p-3.5 {{ $cls }} {{ $status === $key ? 'ring-2 ring-pink-400' : '' }} hover:opacity-90 transition-all">
                <span class="block text-[10px] font-black uppercase tracking-wider opacity-70">{{ $label }}</span>
                <span class="block text-xl font-black">{{ $jumlah }}</span>
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-lg border border-pink-200/90">

        <form method="GET" action="{{ route('admin.applications') }}" class="flex flex-col sm:flex-row gap-2.5 mb-5">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400"><i class="fa-solid fa-magnifying-glass text-sm"></i></span>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari pelamar, email, posisi, atau usaha..."
                    class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm transition-all">
            </div>
            <select name="status" data-auto-submit class="px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none font-semibold text-slate-800 text-sm bg-white cursor-pointer">
                <option value="">Semua status</option>
                @foreach(['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $val => $label)
                    <option value="{{ $val }}" {{ $status === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-sm transition-all">
                <i class="fa-solid fa-filter mr-1"></i> Filter
            </button>
            @if($q !== '' || $status !== '')
                <a href="{{ route('admin.applications') }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-sm text-center transition-all">Reset</a>
            @endif
        </form>

        <!-- Desktop -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-[11px] uppercase tracking-wider text-slate-600 border-b border-slate-200">
                        <th class="py-2.5 pr-3">Pelamar</th>
                        <th class="py-2.5 px-3">Loker</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3">Dikirim</th>
                        <th class="py-2.5 pl-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($applications as $app)
                        @php
                            $badge = [
                                'menunggu' => 'bg-amber-100 text-amber-800 border-amber-200',
                                'diproses' => 'bg-blue-100 text-blue-800 border-blue-200',
                                'diterima' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'ditolak'  => 'bg-rose-100 text-rose-800 border-rose-200',
                            ][$app->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                        @endphp
                        <tr class="hover:bg-pink-50/40 transition-colors">
                            <td class="py-3 pr-3">
                                <div class="font-extrabold text-slate-900">{{ $app->user?->name ?? '(akun dihapus)' }}</div>
                                <div class="text-xs font-semibold text-slate-500">{{ $app->user?->email }}</div>
                            </td>
                            <td class="py-3 px-3">
                                @if($app->job)
                                    <a href="{{ route('jobs.show', $app->job->slug ?? '') }}" class="font-bold text-slate-800 hover:text-pink-600">{{ $app->job->posisi }}</a>
                                    <div class="text-xs font-semibold text-slate-500">{{ $app->job->nama_usaha }}</div>
                                @else
                                    <span class="text-xs text-slate-400 font-semibold">(loker dihapus)</span>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2.5 py-1 rounded-lg border {{ $badge }} text-[10px] font-black uppercase">{{ $app->status }}</span>
                            </td>
                            <td class="py-3 px-3 text-xs font-semibold text-slate-600">{{ $app->created_at->translatedFormat('d M Y H:i') }}</td>
                            <td class="py-3 pl-3 text-center">
                                <form method="POST" action="{{ route('admin.applications.destroy', $app) }}" data-confirm="Hapus lamaran ini? Tindakan permanen.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-500 hover:text-rose-700 transition-colors" title="Hapus lamaran">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-sm font-semibold text-slate-500">Tidak ada lamaran yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile -->
        <div class="md:hidden space-y-2.5">
            @forelse($applications as $app)
                @php
                    $badge = [
                        'menunggu' => 'bg-amber-100 text-amber-800',
                        'diproses' => 'bg-blue-100 text-blue-800',
                        'diterima' => 'bg-emerald-100 text-emerald-800',
                        'ditolak'  => 'bg-rose-100 text-rose-800',
                    ][$app->status] ?? 'bg-slate-100 text-slate-700';
                @endphp
                <div class="p-3.5 rounded-xl border border-slate-200">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-extrabold text-slate-900 text-sm truncate">{{ $app->user?->name ?? '(akun dihapus)' }}</p>
                            <p class="text-[11px] font-semibold text-slate-500 truncate">{{ $app->user?->email }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-md {{ $badge }} text-[9px] font-black uppercase shrink-0">{{ $app->status }}</span>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-semibold text-slate-600">
                        <span><i class="fa-solid fa-briefcase mr-1 text-slate-400"></i>{{ $app->job?->posisi ?? '(loker dihapus)' }}</span>
                        <span><i class="fa-solid fa-store mr-1 text-slate-400"></i>{{ $app->job?->nama_usaha }}</span>
                        <span><i class="fa-solid fa-calendar mr-1 text-slate-400"></i>{{ $app->created_at->translatedFormat('d M Y H:i') }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.applications.destroy', $app) }}" data-confirm="Hapus lamaran ini? Tindakan permanen." class="mt-2 text-right">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-[11px] font-bold text-rose-600 hover:text-rose-800 transition-colors">
                            <i class="fa-solid fa-trash-can mr-1"></i>Hapus lamaran
                        </button>
                    </form>
                </div>
            @empty
                <p class="py-8 text-center text-sm font-semibold text-slate-500">Tidak ada lamaran yang cocok.</p>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $applications->links() }}
        </div>
    </div>
</div>
@endsection
