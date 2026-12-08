@extends('layouts.app')

@section('title', 'Keamanan 2FA - Admin LokerUMKM')

@section('content')

<div class="hero-pink-gradient text-slate-900 py-8 border-b border-pink-200/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <span class="px-4 py-1.5 bg-white/80 text-amber-900 text-xs font-black uppercase tracking-wider rounded-full border-2 border-amber-300 shadow-sm">
            Keamanan Admin
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold mt-2 tracking-tight">Two-Factor Authentication (2FA)</h1>
        <p class="text-sm text-slate-700 font-semibold mt-1">Lapis kedua login admin memakai aplikasi authenticator (TOTP) + backup codes.</p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 relative z-20">

    <x-admin-nav active="admin.security" />
</div>

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 mb-12 relative z-10">

    @if(session('success'))
        <div class="mb-5 p-4 bg-emerald-50 border border-emerald-300 text-emerald-950 rounded-2xl shadow-sm flex items-start gap-3">
            <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
            <p class="text-sm font-bold pt-0.5">{{ session('success') }}</p>
        </div>
    @endif

    @if($enabled ?? false)
        {{-- ══ 2FA AKTIF ══ --}}
        <div class="bg-white rounded-2xl p-6 shadow-lg border border-pink-200/90 mb-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-shield-halved text-lg"></i></div>
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">2FA Aktif</h2>
                    <p class="text-xs font-semibold text-slate-500">Login admin sekarang meminta kode TOTP setelah password.</p>
                </div>
            </div>

            @if(!empty($backupCodes))
                <div class="mb-4 p-4 bg-amber-50 border border-amber-300 rounded-xl">
                    <p class="text-xs font-black text-amber-900 uppercase tracking-wide mb-2"><i class="fa-solid fa-key mr-1"></i> Backup codes — SIMPAN SEKARANG (hanya tampil sekali)</p>
                    <div class="grid grid-cols-2 gap-1.5">
                        @foreach($backupCodes as $code)
                            <code class="text-xs font-mono font-bold text-amber-950 bg-white border border-amber-200 rounded-lg px-2 py-1 text-center">{{ $code }}</code>
                        @endforeach
                    </div>
                    <p class="text-[11px] font-semibold text-amber-800 mt-2">Tiap kode hanya dipakai sekali. Gunakan bila aplikasi authenticator hilang.</p>
                </div>
            @endif

            <form action="{{ route('admin.security.disable') }}" method="POST" data-confirm="Yakin mematikan 2FA admin? Ini menurunkan keamanan akun.">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="disable_password" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Password (konfirmasi)</label>
                        <input type="password" name="password" id="disable_password" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-rose-400 focus:outline-none focus:ring-4 focus:ring-rose-100 font-semibold text-slate-800 text-sm">
                    </div>
                    <div>
                        <label for="disable_code" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Kode 2FA / backup code</label>
                        <input type="text" name="code" id="disable_code" required maxlength="20"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-rose-400 focus:outline-none focus:ring-4 focus:ring-rose-100 font-semibold text-slate-800 text-sm">
                    </div>
                </div>
                @error('password')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                @error('code')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                <button type="submit" class="mt-4 px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs transition-all">
                    <i class="fa-solid fa-unlock-keyhole mr-1.5"></i> Matikan 2FA
                </button>
            </form>
        </div>
    @else
        {{-- ══ ENROLLMENT ══ --}}
        <div class="bg-white rounded-2xl p-6 shadow-lg border border-pink-200/90">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-qrcode text-lg"></i></div>
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Aktifkan 2FA</h2>
                    <p class="text-xs font-semibold text-slate-500">Pindai QR dengan Google Authenticator / Authy / Aegis, lalu masukkan kode 6 digit.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 items-center">
                <div class="flex flex-col items-center gap-2">
                    <img src="{{ $qrDataUri }}" alt="QR code 2FA" class="w-52 h-52 rounded-xl border border-slate-200" width="208" height="208" loading="lazy">
                    <p class="text-[11px] font-semibold text-slate-500 text-center">Atau masukkan kunci manual:</p>
                    <code class="text-sm font-mono font-black text-slate-900 bg-pink-50 border border-pink-200 rounded-lg px-3 py-1.5 select-all">{{ $otpkey }}</code>
                </div>

                <form action="{{ route('admin.security.confirm') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label for="code" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Kode 6 digit dari aplikasi</label>
                        <input type="text" name="code" id="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus
                            placeholder="123456"
                            class="w-full px-3.5 py-3 rounded-xl border border-slate-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-mono font-black text-slate-900 text-center text-lg tracking-widest">
                        @error('code')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="w-full py-3 bg-gradient-to-r from-amber-500 to-yellow-500 hover:from-amber-600 hover:to-yellow-600 text-slate-950 font-black rounded-xl text-sm transition-all shadow-md">
                        <i class="fa-solid fa-check-double mr-1.5"></i> Verifikasi & Aktifkan 2FA
                    </button>
                    <p class="text-[11px] font-medium text-slate-400 text-center">Setelah aktif, Anda akan menerima 10 backup codes sekali tampil.</p>
                </form>
            </div>
        </div>
    @endif
</div>

@endsection
