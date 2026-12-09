{{-- Kartu loker untuk grid (landing, rekomendasi, profil publik) — markup identik
     dengan kartu di beranda + tambahan: link profil usaha, badge WA terverifikasi,
     jarak (opsional), badge mode kerja. --}}
@props(['job', 'distance' => null])

<article class="group bg-white rounded-2xl border transition-all duration-300 hover:-translate-y-1 flex flex-col justify-between overflow-hidden {{ $job->is_premium ? 'border-amber-300 card-premium-glow ring-2 ring-amber-200/60' : 'border-pink-100 card-pink-shadow hover:border-pink-300' }}">

    <div class="{{ $job->is_premium ? 'bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950' : 'bg-pink-100/80 text-pink-900 border-b border-pink-200/60' }} text-[11px] uppercase tracking-wide py-2 px-4 flex items-center justify-between font-bold">
        @if($job->is_premium)
            <span class="flex items-center gap-1.5"><i class="fa-solid fa-crown"></i> Loker Premium</span>
            <span class="text-[10px] bg-slate-950/15 px-2 py-0.5 rounded-full">Rekomendasi</span>
        @else
            <span class="flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-pink-500"></i> Disetujui Admin</span>
            <span class="text-[10px] text-pink-700">{{ $job->created_at->diffForHumans() }}</span>
        @endif
    </div>

    <div class="p-5 flex-grow flex flex-col gap-4">
        <div>
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-pink-800 bg-pink-100/90 px-2.5 py-1 rounded-lg border border-pink-200">
                    <i class="fa-solid {{ $job->category->icon ?? 'fa-briefcase' }} text-pink-500"></i>
                    <span>{{ $job->category->nama ?? 'Umum' }}</span>
                </span>

                @if($job->is_premium)
                    <span class="text-[10px] font-semibold text-slate-500">{{ $job->created_at->diffForHumans() }}</span>
                @endif
            </div>

            <h3 class="text-lg font-extrabold text-slate-900 group-hover:text-pink-600 transition-colors line-clamp-2 leading-snug">
                <a href="{{ route('jobs.show', $job->slug) }}">{{ $job->posisi }}</a>
            </h3>

            @if($job->businessProfile?->public_slug)
                <p class="text-sm font-bold text-pink-800 flex items-center gap-1.5 mt-1.5">
                    <i class="fa-solid fa-store text-pink-500 text-xs"></i>
                    @if(filled($job->businessProfile->foto_publik))
                        <img src="{{ asset('storage/' . $job->businessProfile->foto_publik) }}" alt="Logo {{ $job->nama_usaha }}" loading="lazy" class="w-5 h-5 rounded-full object-cover border border-pink-200 shrink-0">
                    @endif
                    <a href="{{ route('business.public', $job->businessProfile->public_slug) }}" class="truncate hover:underline">{{ $job->nama_usaha }}</a>
                    @if($job->businessProfile->isKycVerified())
                        <span class="shrink-0 inline-flex items-center gap-1 text-[9px] font-black text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded-full" title="Usaha terverifikasi admin (KYC)">
                            <i class="fa-solid fa-shield-halved"></i> KYC
                        </span>
                    @endif
                </p>
            @else
                <p class="text-sm font-bold text-pink-800 flex items-center gap-1.5 mt-1.5">
                    <i class="fa-solid fa-store text-pink-500 text-xs"></i>
                    <span class="truncate">{{ $job->nama_usaha }}</span>
                </p>
            @endif
        </div>

        <div class="pt-3 border-t border-pink-100 space-y-2 text-xs font-semibold text-slate-700">
            <div class="flex items-center gap-2">
                <span class="w-6 h-6 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-location-dot"></i></span>
                <span class="truncate">{{ $job->lokasi }}</span>
                @if($distance !== null && $distance < PHP_INT_MAX)
                    <span class="shrink-0 text-[10px] font-black text-sky-700 bg-sky-50 border border-sky-200 px-1.5 py-0.5 rounded-full">± {{ $distance }} km</span>
                @endif
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="w-6 h-6 rounded-lg bg-sky-100 text-sky-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-clock"></i></span>
                <span>{{ $job->tipe_pekerjaan }}</span>
                @if($job->tipe_kerja && $job->tipe_kerja !== 'Onsite')
                    <span class="text-[10px] font-black text-indigo-700 bg-indigo-50 border border-indigo-200 px-1.5 py-0.5 rounded-full">{{ $job->tipe_kerja }}</span>
                @endif
            </div>
            @if($job->gaji)
                <div class="flex items-center gap-2 text-emerald-700">
                    <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-money-bill-wave"></i></span>
                    <span class="truncate">{{ $job->gaji }}</span>
                </div>
            @endif
            @if($job->user?->phone_verified_at)
                <div class="flex items-center gap-2 text-emerald-700">
                    <span class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0"><i class="fa-brands fa-whatsapp"></i></span>
                    <span class="text-[11px] font-bold">Kontak WA terverifikasi</span>
                </div>
            @endif
        </div>

        <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed font-medium">
            {{ Str::limit(strip_tags($job->deskripsi), 100) }}
        </p>
    </div>

    <div class="p-3 bg-pink-50/70 border-t border-pink-100 grid grid-cols-2 gap-2">
        <a href="{{ route('jobs.show', $job->slug) }}" class="py-2.5 px-3 bg-white hover:bg-pink-100/60 text-pink-950 text-xs font-bold rounded-lg border border-pink-200 text-center transition-colors">
            Detail
        </a>
        @if(auth()->check() && auth()->user()->isPelamar())
            <a href="{{ $job->wa_link }}" target="_blank" rel="noopener" data-track-job="{{ $job->id }}"
               class="inline-flex items-center justify-center gap-2 py-2.5 px-3 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-lg shadow-sm shadow-emerald-600/30 transition-all">
                <i class="fa-brands fa-whatsapp text-sm"></i>
                <span>Lamar WA</span>
            </a>
        @else
            <a href="{{ route('register.pelamar') }}"
               class="inline-flex items-center justify-center gap-2 py-2.5 px-3 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-lg shadow-sm transition-all">
                <i class="fa-solid fa-lock text-amber-300 text-sm"></i>
                <span>Buka WA</span>
            </a>
        @endif
    </div>
</article>
