@extends('layouts.app')

@section('title', 'Cari Kandidat - LokerUMKM')

@section('content')
<div class="w-full max-w-5xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6">
        <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-3">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-600 flex items-center justify-center shadow-md shadow-emerald-500/30">
                <i class="fa-solid fa-magnifying-glass text-white text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Cari Kandidat (Talent Pool)</h1>
                <p class="text-xs text-slate-500 font-semibold">F26 — hanya kandidat yang <strong>opt-in</strong> bisa ditemukan, plus yang sudah melamar di loker Anda</p>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('business.talent.index') }}" class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm mb-5 grid grid-cols-1 md:grid-cols-12 gap-3">
        <div class="md:col-span-5">
            <label for="q" class="sr-only">Cari nama/keahlian</label>
            <input type="text" id="q" name="q" value="{{ $q }}" placeholder="Cari nama, keahlian, headline..."
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-400 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm">
        </div>
        <div class="md:col-span-3">
            <label for="city" class="sr-only">Kota</label>
            <select id="city" name="city" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-400 focus:outline-none font-semibold text-slate-800 text-sm bg-white cursor-pointer">
                <option value="">Semua kota</option>
                @foreach($kotas as $kota)
                    <option value="{{ $kota }}" {{ $city === $kota ? 'selected' : '' }}>{{ $kota }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label for="availability" class="sr-only">Ketersediaan</label>
            <select id="availability" name="availability" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-400 focus:outline-none font-semibold text-slate-800 text-sm bg-white cursor-pointer">
                <option value="">Kapan saja</option>
                @foreach(['segera' => 'Segera', '1_minggu' => '1 minggu', '1_bulan' => '1 bulan', 'fleksibel' => 'Fleksibel'] as $val => $label)
                    <option value="{{ $val }}" {{ $availability === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-sm transition-all"><i class="fa-solid fa-filter mr-1"></i>Filter</button>
        </div>
    </form>

    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm">
        @if($candidates->isEmpty())
            <div class="text-center py-14">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-50 flex items-center justify-center mb-3">
                    <i class="fa-solid fa-user-slash text-emerald-300 text-2xl"></i>
                </div>
                <p class="text-sm font-extrabold text-slate-700">Tidak ada kandidat yang cocok</p>
                <p class="text-xs font-medium text-slate-400 mt-1 max-w-md mx-auto">Kandidat harus menyalakan "Bisa ditemukan employer" di profil mereka, atau sudah melamar di loker Anda.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($candidates as $candidate)
                    @php($cUser = $candidate->user)
                    <div class="p-4 rounded-2xl border border-slate-100 bg-slate-50/60 hover:border-emerald-200 transition-colors">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-500 to-teal-600 text-white flex items-center justify-center font-black text-sm shrink-0">
                                {{ strtoupper(substr($cUser?->name ?? '?', 0, 1)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="font-extrabold text-slate-900 text-sm truncate">{{ $cUser?->name ?? '—' }}</p>
                                <p class="text-[11px] font-semibold text-slate-500 truncate">{{ $candidate->headline ?: 'Pelamar' }}</p>
                                <div class="flex flex-wrap items-center gap-1.5 mt-2 text-[10px] font-bold">
                                    @if($candidate->city)
                                        <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200"><i class="fa-solid fa-location-dot mr-0.5"></i>{{ $candidate->city }}</span>
                                    @endif
                                    @if($candidate->availability)
                                        <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200"><i class="fa-solid fa-clock mr-0.5"></i>{{ ['segera' => 'Segera', '1_minggu' => '1 minggu', '1_bulan' => '1 bulan', 'fleksibel' => 'Fleksibel'][$candidate->availability] ?? $candidate->availability }}</span>
                                    @endif
                                    @if($candidate->pengalaman_tahun !== null)
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200"><i class="fa-solid fa-briefcase mr-0.5"></i>{{ $candidate->pengalaman_tahun }} thn</span>
                                    @endif
                                    @if($candidate->expected_salary)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Ekspektasi Rp {{ number_format($candidate->expected_salary, 0, ',', '.') }}</span>
                                    @endif
                                </div>
                                @if($candidate->skills)
                                    <p class="text-[11px] font-medium text-slate-600 mt-2 line-clamp-2"><i class="fa-solid fa-star text-amber-400 mr-1"></i>{{ Str::limit($candidate->skills, 120) }}</p>
                                @endif
                                @if($candidate->portfolio_url)
                                    <a href="{{ $candidate->portfolio_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 hover:underline mt-1.5">
                                        <i class="fa-solid fa-link"></i> Portofolio
                                    </a>
                                @endif
                            </div>
                        </div>
                        <p class="text-[10px] font-semibold text-slate-400 mt-3 pt-2.5 border-t border-slate-200/70">
                            <i class="fa-solid fa-lock mr-1"></i>Kontak penuh (email/WA) tidak ditampilkan — hubungi lewat inbox lamaran jika kandidat melamar di usaha Anda.
                        </p>
                    </div>
                @endforeach
            </div>

            <div class="mt-5">
                {{ $candidates->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
