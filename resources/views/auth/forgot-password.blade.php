<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Lupa Password - Info Loker UMKM</title>
    @vite('resources/css/app.css')
    <style>
        .pink-gradient { background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 50%, #fecdd3 100%); }
        .card-shadow { box-shadow: 0 25px 60px -10px rgba(244,63,94,0.2); }
    </style>
</head>
<body class="min-h-full font-sans antialiased pink-gradient flex items-center justify-center p-4">

    <main class="w-full max-w-sm">
        <a href="{{ route('home') }}" class="flex items-center justify-center gap-3 mb-8 group">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-pink-500 to-rose-500 flex items-center justify-center shadow-lg shadow-pink-500/40 group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-briefcase text-white text-xl"></i>
            </div>
            <span class="text-2xl font-extrabold text-slate-900">Loker<span class="text-pink-500">UMKM</span></span>
        </a>

        <div class="bg-white rounded-2xl p-6 card-shadow border border-pink-100">
            <div class="text-center mb-6">
                <div class="w-14 h-14 bg-pink-100 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-key text-pink-500 text-2xl"></i>
                </div>
                <h1 class="text-xl font-extrabold text-slate-900">Lupa Password?</h1>
                <p class="text-slate-500 font-medium mt-1 text-sm">Masukkan email akun Anda — kami kirimkan tautan reset password.</p>
            </div>

            @if(session('status'))
                <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 rounded-2xl">
                    <p class="text-emerald-700 font-bold text-sm flex items-start gap-2">
                        <i class="fa-solid fa-circle-check mt-0.5"></i> {{ session('status') }}
                    </p>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 p-4 bg-rose-50 border border-rose-200 rounded-2xl">
                    @foreach($errors->all() as $error)
                        <p class="text-rose-700 font-bold text-sm flex items-center gap-2">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $error }}
                        </p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2" for="email">Email</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-envelope text-pink-400"></i>
                        </span>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" required
                            placeholder="email@contoh.com"
                            class="w-full pl-11 pr-4 py-3.5 rounded-2xl border-2 border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 text-slate-800 font-semibold transition-all text-sm">
                    </div>
                </div>

                <button type="submit" class="w-full py-3 bg-gradient-to-r from-pink-600 to-rose-600 text-white font-bold rounded-xl hover:from-pink-700 hover:to-rose-700 shadow-lg shadow-pink-500/35 transition-all text-sm">
                    <i class="fa-solid fa-paper-plane mr-2"></i> Kirim Tautan Reset
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-pink-100 text-center">
                <a href="{{ route('login') }}" class="text-sm font-bold text-slate-500 hover:text-pink-500 transition-colors">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Masuk
                </a>
            </div>
        </div>

        <p class="mt-5 text-center text-[11px] font-semibold text-slate-500">
            Tautan reset berlaku 60 menit dan hanya bisa dipakai sekali.
        </p>
    </main>

</body>
</html>
