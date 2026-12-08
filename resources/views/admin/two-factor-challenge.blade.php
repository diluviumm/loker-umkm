@extends('layouts.app')

@section('title', 'Verifikasi 2FA - Admin LokerUMKM')

@section('content')

<div class="hero-pink-gradient text-slate-900 py-10 border-b border-pink-200/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="px-4 py-1.5 bg-white/80 text-amber-900 text-xs font-black uppercase tracking-wider rounded-full border-2 border-amber-300 shadow-sm">
            Langkah 2 dari 2
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold mt-2 tracking-tight">Verifikasi Two-Factor</h1>
        <p class="text-sm text-slate-700 font-semibold mt-1">Masukkan kode 6 digit dari aplikasi authenticator, atau backup code.</p>
    </div>
</div>

<div class="max-w-md mx-auto px-4 sm:px-6 -mt-6 mb-16 relative z-20">
    <div class="bg-white rounded-2xl p-6 shadow-lg border border-pink-200/90">
        @if($errors->any())
            <div class="mb-4 p-3 bg-rose-50 border border-rose-200 rounded-xl">
                @foreach($errors->all() as $error)
                    <p class="text-rose-700 font-bold text-xs flex items-center gap-2"><i class="fa-solid fa-circle-exclamation"></i> {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('admin.2fa.verify') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Kode 2FA / backup code</label>
                <input type="text" name="code" id="code" required maxlength="20" autofocus autocomplete="one-time-code"
                    placeholder="123456 atau XXXXX-XXXXX"
                    class="w-full px-3.5 py-3 rounded-xl border border-slate-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-mono font-black text-slate-900 text-center text-lg tracking-widest">
            </div>
            <button type="submit" class="w-full py-3 bg-gradient-to-r from-amber-500 to-yellow-500 hover:from-amber-600 hover:to-yellow-600 text-slate-950 font-black rounded-xl text-sm transition-all shadow-md">
                <i class="fa-solid fa-shield-halved mr-1.5"></i> Verifikasi & Masuk
            </button>
        </form>

        <div class="mt-4 pt-4 border-t border-slate-100 text-center">
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="text-xs font-bold text-slate-500 hover:text-rose-600 transition-colors">
                    <i class="fa-solid fa-right-from-bracket mr-1"></i> Batal & Keluar
                </button>
            </form>
        </div>
    </div>
</div>

@endsection
