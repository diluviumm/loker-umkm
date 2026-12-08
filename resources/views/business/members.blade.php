@extends('layouts.app')

@section('title', 'Staf Usaha - LokerUMKM')

@section('content')
<div class="w-full max-w-3xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-pink-500 to-rose-500 flex items-center justify-center shadow-md shadow-pink-500/30">
                <i class="fa-solid fa-user-group text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Staf Usaha</h1>
                <p class="text-xs text-slate-500 font-semibold">F24 — tambahkan staf untuk mengelola loker & inbox usaha <strong>{{ $profile->nama_usaha }}</strong></p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 font-bold text-xs">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 font-bold text-xs">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm mb-5">
        <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-pink-100">
            <i class="fa-solid fa-users text-pink-500 mr-2"></i>Anggota Usaha
        </h2>

        <div class="space-y-2.5">
            @foreach($members as $member)
                <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-100 bg-slate-50/60">
                    <div class="min-w-0">
                        <p class="font-extrabold text-slate-900 text-sm truncate">
                            {{ $member->user?->name ?? '(akun dihapus)' }}
                            @if($member->isOwner())
                                <span class="ml-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-black uppercase border border-amber-200">Owner</span>
                            @else
                                <span class="ml-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[9px] font-black uppercase border border-emerald-200">Staf</span>
                            @endif
                        </p>
                        <p class="text-[11px] font-semibold text-slate-500 truncate">{{ $member->user?->email ?? '—' }}</p>
                    </div>

                    @if(! $member->isOwner())
                        <form action="{{ route('business.members.destroy', $member) }}" method="POST" data-confirm="Cabut akses staf {{ $member->user?->name ?? 'ini' }}?">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 border border-rose-200 text-[11px] font-black transition-colors" title="Cabut akses">
                                <i class="fa-solid fa-user-minus mr-1"></i>Cabut
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        <p class="text-[11px] font-medium text-slate-400 mt-3">
            <i class="fa-solid fa-circle-info mr-1"></i>Staf bisa: lihat dashboard, kelola loker, dan inbox pelamar. Staf TIDAK bisa: hapus loker, atur staf, pembayaran, dan webhook.
        </p>
    </div>

    <form action="{{ route('business.members.store') }}" method="POST" class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        @csrf
        <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-pink-100">
            <i class="fa-solid fa-user-plus text-pink-500 mr-2"></i>Tambah Staf
        </h2>
        <p class="text-xs font-medium text-slate-500 mt-2 mb-4">Staf harus sudah punya akun (daftar sebagai <strong>Pemilik Usaha</strong> dulu — email bebas, nomor WA sama). Masukkan email akunnya di bawah.</p>

        <div class="flex flex-col sm:flex-row gap-2.5">
            <input type="email" name="email" required placeholder="staf@email.com"
                class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm">
            <button type="submit" class="px-5 py-2.5 bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 text-white font-bold rounded-xl text-sm transition-all whitespace-nowrap">
                <i class="fa-solid fa-plus mr-1"></i> Jadikan Staf
            </button>
        </div>
        @error('email')<p class="text-rose-600 text-xs font-bold mt-1.5">{{ $message }}</p>@enderror
    </form>
</div>
@endsection
