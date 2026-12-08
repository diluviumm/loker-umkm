@extends('layouts.app')

@section('title', 'API Token - LokerUMKM')

@section('content')
<div class="w-full max-w-3xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-slate-700 to-slate-900 flex items-center justify-center shadow-md shadow-slate-500/30">
                <i class="fa-solid fa-key text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">API Token</h1>
                <p class="text-xs text-slate-500 font-semibold">F28 — akses data usaha Anda dari sistem lain (read-only) via <code class="font-mono">/api</code></p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-5 p-4 bg-emerald-50 border border-emerald-300 rounded-xl">
            <p class="text-xs font-black text-emerald-900 uppercase tracking-wide mb-1.5"><i class="fa-solid fa-key mr-1"></i>Token baru — salin sekarang, tidak ditampilkan lagi:</p>
            <code class="block text-[11px] font-mono font-bold text-emerald-950 bg-white border border-emerald-200 rounded-lg px-3 py-2 break-all select-all">{{ session('success') }}</code>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 font-bold text-xs">{{ session('error') }}</div>
    @endif

    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm mb-5">
        <h2 class="text-sm font-extrabold text-slate-900 mb-3 pb-2.5 border-b border-pink-100">
            <i class="fa-solid fa-book text-pink-500 mr-2"></i>Cara Pakai
        </h2>
        <pre class="text-[11px] font-mono bg-slate-50 border border-slate-200 rounded-xl p-3 overflow-x-auto text-slate-700">curl -H "Authorization: Bearer ***" \
  https://loker.naygars.site/api/usaha/loker

curl -H "Authorization: Bearer ***" \
  https://loker.naygars.site/api/usaha/lamaran

# Feed publik (tanpa token):
curl https://loker.naygars.site/api/loker</pre>
        <p class="text-[11px] font-medium text-slate-400 mt-2">Dokumentasi lengkap: <code class="font-mono">docs/API.md</code> di repo. Token hanya bisa READ dan hanya data usaha Anda.</p>
    </div>

    <form action="{{ route('business.api-tokens.store') }}" method="POST" class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm mb-5">
        @csrf
        <h2 class="text-sm font-extrabold text-slate-900 mb-1 pb-2.5 border-b border-pink-100">
            <i class="fa-solid fa-plus text-pink-500 mr-2"></i>Buat Token Baru
        </h2>
        <div class="flex flex-col sm:flex-row gap-2.5 mt-3">
            <input type="text" name="name" required maxlength="100" placeholder="Nama token (mis: ATS Kantor Pusat)"
                class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm">
            <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-sm transition-all whitespace-nowrap">
                Buat Token
            </button>
        </div>
        @error('name')<p class="text-rose-600 text-xs font-bold mt-1.5">{{ $message }}</p>@enderror
    </form>

    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        <h2 class="text-sm font-extrabold text-slate-900 mb-4 pb-2.5 border-b border-pink-100">
            <i class="fa-solid fa-list text-pink-500 mr-2"></i>Token Aktif
        </h2>

        @if($tokens->isEmpty())
            <p class="text-xs font-semibold text-slate-400 py-4 text-center">Belum ada token.</p>
        @else
            <div class="space-y-2.5">
                @foreach($tokens as $token)
                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-slate-100 bg-slate-50/60">
                        <div class="min-w-0">
                            <p class="font-extrabold text-slate-900 text-sm truncate">{{ $token->name }}</p>
                            <p class="text-[11px] font-semibold text-slate-500">
                                Dibuat {{ $token->created_at->translatedFormat('d M Y') }}
                                @if($token->last_used_at) · terakhir dipakai {{ $token->last_used_at->diffForHumans() }} @else · belum pernah dipakai @endif
                            </p>
                        </div>
                        <form action="{{ route('business.api-tokens.destroy', $token->id) }}" method="POST" data-confirm="Cabut token {{ $token->name }}? Integrasi yang memakainya akan gagal.">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 border border-rose-200 text-[11px] font-black transition-colors">
                                <i class="fa-solid fa-ban mr-1"></i>Cabut
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
