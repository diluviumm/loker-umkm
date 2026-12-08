<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Reset Password - Info Loker UMKM</title>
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
                    <i class="fa-solid fa-lock text-pink-500 text-2xl"></i>
                </div>
                <h1 class="text-xl font-extrabold text-slate-900">Reset Password</h1>
                <p class="text-slate-500 font-medium mt-1 text-sm">Buat password baru untuk akun Anda.</p>
            </div>

            @if($errors->any())
                <div class="mb-5 p-4 bg-rose-50 border border-rose-200 rounded-2xl">
                    @foreach($errors->all() as $error)
                        <p class="text-rose-700 font-bold text-sm flex items-center gap-2">
                            <i class="fa-solid fa-circle-exclamation"></i> {{ $error }}
                        </p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST" class="space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2" for="email">Email</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-envelope text-pink-400"></i>
                        </span>
                        <input type="email" name="email" id="email" value="{{ old('email', $email) }}" required
                            class="w-full pl-11 pr-4 py-3.5 rounded-2xl border-2 border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 text-slate-800 font-semibold transition-all text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2" for="password">Password Baru <span class="text-slate-400 font-medium">(min. 8 karakter)</span></label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-lock text-pink-400"></i>
                        </span>
                        <input type="password" name="password" id="password" required minlength="8"
                            class="w-full pl-11 pr-4 py-3.5 rounded-2xl border-2 border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 text-slate-800 font-semibold transition-all text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2" for="password_confirmation">Ulangi Password Baru</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fa-solid fa-lock text-pink-400"></i>
                        </span>
                        <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8"
                            class="w-full pl-11 pr-4 py-3.5 rounded-2xl border-2 border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 text-slate-800 font-semibold transition-all text-sm">
                    </div>
                </div>

                <button type="submit" class="w-full py-3 bg-gradient-to-r from-pink-600 to-rose-600 text-white font-bold rounded-xl hover:from-pink-700 hover:to-rose-700 shadow-lg shadow-pink-500/35 transition-all text-sm">
                    <i class="fa-solid fa-floppy-disk mr-2"></i> Simpan Password Baru
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-pink-100 text-center">
                <a href="{{ route('login') }}" class="text-sm font-bold text-slate-500 hover:text-pink-500 transition-colors">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Masuk
                </a>
            </div>
        </div>
    </main>

</body>
</html>
