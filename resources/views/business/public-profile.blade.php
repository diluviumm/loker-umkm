@extends('layouts.app')

@section('title', $profile->nama_usaha . ' — Profil Usaha | Info Loker UMKM')
@section('description', 'Profil usaha ' . $profile->nama_usaha . ' di ' . ($profile->alamat_usaha ?: 'Kalimantan Timur') . '. Lihat lowongan aktif dan lamar langsung via WhatsApp.')

@section('meta')
    <meta property="og:site_name" content="LokerUMKM Kaltim">
    <meta property="og:type" content="profile">
    <meta property="og:title" content="{{ $profile->nama_usaha }} — Profil Usaha">
    <meta property="og:description" content="{{ Str::limit(strip_tags($profile->deskripsi_usaha ?: 'Profil usaha UMKM Kalimantan Timur di Info Loker UMKM'), 150) }}">
    <meta property="og:url" content="{{ route('business.public', $profile->public_slug) }}">
    <meta property="og:image" content="{{ asset('images/og-default.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ route('business.public', $profile->public_slug) }}">
@endsection

@section('content')

{{-- Hero --}}
<div class="hero-pink-gradient text-slate-900 pt-8 pb-16 border-b border-pink-200/50">
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-semibold text-slate-600 mb-6 flex-wrap">
            <a href="{{ route('home') }}" class="hover:text-pink-600 transition-colors">Beranda</a>
            <i class="fa-solid fa-chevron-right text-[9px] text-pink-400"></i>
            <span class="text-pink-700 font-bold">Profil Usaha</span>
        </nav>

        <div class="flex flex-col lg:flex-row gap-6 lg:items-center">
            @if($profile->hasPublicFoto())
                <img src="{{ asset('storage/' . $profile->foto_publik) }}" alt="Foto {{ $profile->nama_usaha }}"
                     class="w-28 h-28 sm:w-36 sm:h-36 rounded-2xl object-cover border-4 border-white shadow-lg shrink-0" width="144" height="144" loading="lazy">
            @else
                <div class="w-28 h-28 sm:w-36 sm:h-36 rounded-2xl bg-gradient-to-tr from-pink-500 to-rose-500 text-white flex items-center justify-center shadow-lg shrink-0">
                    <i class="fa-solid fa-store text-4xl"></i>
                </div>
            @endif

            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    @if($profile->isKycVerified())
                        <span class="px-3 py-1 bg-emerald-100 text-emerald-800 text-[11px] font-black rounded-full border border-emerald-300">
                            <i class="fa-solid fa-shield-halved mr-1"></i>Usaha Terverifikasi (KYC)
                        </span>
                    @endif
                    @if($profile->user?->phone_verified_at)
                        <span class="px-3 py-1 bg-white/90 text-emerald-700 text-[11px] font-black rounded-full border border-emerald-300">
                            <i class="fa-brands fa-whatsapp mr-1"></i>WA Terverifikasi
                        </span>
                    @endif
                    @if($profile->kategori_usaha)
                        <span class="px-3 py-1 bg-pink-100 text-pink-900 text-[11px] font-bold rounded-full border border-pink-300">
                            <i class="fa-solid fa-tag mr-1"></i>{{ $profile->kategori_usaha }}
                        </span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 leading-tight">{{ $profile->nama_usaha }}</h1>

                {{-- F41 (9 Des): foto owner — hanya tampil bila owner memberi consent --}}
                @if($profile->hasPublicFotoOwner())
                    <div class="flex items-center gap-2 mt-3">
                        <img src="{{ route('business.foto-owner', $profile->public_slug) }}" alt="Foto owner {{ $profile->nama_pemilik ?? $profile->nama_usaha }}"
                             class="w-10 h-10 rounded-full object-cover border-2 border-white shadow shrink-0" width="40" height="40" loading="lazy">
                        <span class="text-xs font-bold text-slate-700">Owner: {{ $profile->nama_pemilik ?? '—' }}</span>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 mt-3 text-sm font-semibold text-slate-700">
                    @if($profile->alamat_usaha)
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-location-dot text-rose-500"></i>{{ $profile->alamat_usaha }}</span>
                    @endif
                    @if($profile->website)
                        <a href="{{ $profile->website }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-1.5 text-pink-700 hover:underline">
                            <i class="fa-solid fa-globe"></i>Website
                        </a>
                    @endif
                    @foreach([['medsos_instagram', 'fa-instagram', 'Instagram'], ['medsos_tiktok', 'fa-tiktok', 'TikTok'], ['medsos_facebook', 'fa-facebook', 'Facebook']] as [$field, $icon, $label])
                        @if($profile->$field)
                            <span class="flex items-center gap-1.5 text-slate-600" title="{{ $label }}: {{ $profile->$field }}">
                                <i class="fa-brands {{ $icon }} text-pink-500"></i>{{ $profile->$field }}
                            </span>
                        @endif
                    @endforeach
                </div>

                {{-- Rating --}}
                <div class="flex items-center gap-2 mt-3">
                    @if($ratingAvg !== null)
                        <span class="flex items-center gap-1" aria-label="Rating {{ $ratingAvg }} dari 5">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fa-solid fa-star text-sm {{ $i <= round($ratingAvg) ? 'text-amber-400' : 'text-slate-300' }}"></i>
                            @endfor
                        </span>
                        <span class="text-sm font-black text-slate-800">{{ $ratingAvg }}</span>
                        <span class="text-xs font-semibold text-slate-500">({{ $ratingCount }} ulasan)</span>
                    @else
                        <span class="text-xs font-semibold text-slate-500"><i class="fa-solid fa-star text-slate-300 mr-1"></i>Belum ada ulasan</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 mb-16 relative z-20">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        {{-- Main: deskripsi + loker + ulasan --}}
        <div class="lg:col-span-8 space-y-6">
            @if($profile->deskripsi_usaha)
                <article class="bg-white rounded-2xl p-6 sm:p-8 shadow-lg border border-pink-200/90">
                    <h2 class="text-lg font-extrabold text-slate-900 border-b border-pink-100 pb-3 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-store text-pink-500"></i> Tentang Usaha
                    </h2>
                    <div class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line">{{ $profile->deskripsi_usaha }}</div>
                </article>
            @endif

            <section>
                <h2 class="text-lg font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-briefcase text-pink-500"></i> Lowongan Aktif
                    <span class="text-xs font-bold text-pink-700 bg-white border border-pink-200 px-2.5 py-1 rounded-xl">{{ $jobs->count() }} loker</span>
                </h2>

                @if($jobs->isEmpty())
                    <div class="bg-white rounded-2xl p-10 text-center border border-pink-200 shadow-sm">
                        <i class="fa-solid fa-mug-hot text-pink-200 text-3xl mb-3"></i>
                        <p class="text-sm font-extrabold text-slate-700">Belum ada lowongan aktif</p>
                        <p class="text-xs font-medium text-slate-400 mt-1">Pantau halaman ini — loker baru akan muncul di sini.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach($jobs as $job)
                            <x-job-card :job="$job" />
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Ulasan --}}
            <section class="bg-white rounded-2xl p-6 sm:p-8 shadow-lg border border-pink-200/90">
                <h2 class="text-lg font-extrabold text-slate-900 border-b border-pink-100 pb-3 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-star text-amber-400"></i> Ulasan Pelamar
                </h2>

                @if($reviews->isEmpty())
                    <p class="text-sm font-medium text-slate-400">Belum ada ulasan yang tayang.</p>
                @else
                    <div class="space-y-4">
                        @foreach($reviews as $review)
                            <div class="p-4 rounded-xl border border-slate-100 bg-slate-50/60">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="flex items-center gap-1" aria-label="{{ $review->rating }} dari 5 bintang">
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="fa-solid fa-star text-xs {{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-200' }}"></i>
                                        @endfor
                                    </span>
                                    <span class="text-[11px] font-semibold text-slate-400">{{ $review->created_at->translatedFormat('d M Y') }}</span>
                                </div>
                                <p class="text-sm font-bold text-slate-800 mt-1.5">{{ $review->user?->name ?? 'Pelamar' }}</p>
                                @if($review->comment)
                                    <p class="text-sm text-slate-600 font-medium mt-1">{{ $review->comment }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if(auth()->check() && auth()->user()->isPelamar())
                    <form action="{{ route('pelamar.reviews.store', $profile) }}" method="POST" class="mt-5 pt-5 border-t border-pink-100 space-y-3">
                        @csrf
                        <h3 class="text-sm font-extrabold text-slate-900">Tulis ulasan</h3>
                        <p class="text-[11px] font-semibold text-slate-400">Hanya pelamar yang sudah melamar di usaha ini yang bisa memberi ulasan (diverifikasi sistem). Ulasan dimoderasi admin sebelum tayang.</p>
                        <div>
                            <label for="rating" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Rating <span class="text-rose-500">*</span></label>
                            <select name="rating" id="rating" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-semibold text-slate-800 text-sm bg-white cursor-pointer">
                                <option value="">— pilih —</option>
                                @for($i = 5; $i >= 1; $i--)
                                    <option value="{{ $i }}" {{ old('rating') == $i ? 'selected' : '' }}>{{ $i }} bintang {{ str_repeat('★', $i) }}</option>
                                @endfor
                            </select>
                            @error('rating')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="comment" class="block text-[11px] font-bold text-slate-700 mb-1.5 uppercase tracking-wide">Komentar (opsional)</label>
                            <textarea name="comment" id="comment" rows="3" maxlength="1000" placeholder="Bagaimana pengalaman Anda melamar/working di sini..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-amber-400 focus:outline-none focus:ring-4 focus:ring-amber-100 font-semibold text-slate-800 text-sm resize-y">{{ old('comment') }}</textarea>
                            @error('comment')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="px-5 py-2.5 bg-amber-500 hover:bg-amber-600 text-slate-950 font-black rounded-xl text-xs transition-colors">
                            <i class="fa-solid fa-star mr-1"></i>Kirim Ulasan
                        </button>
                    </form>
                @else
                    <p class="text-[11px] font-semibold text-slate-400 mt-4 pt-4 border-t border-pink-100">
                        <i class="fa-solid fa-lock mr-1"></i>Masuk sebagai pelamar yang sudah melamar di usaha ini untuk menulis ulasan.
                    </p>
                @endif
            </section>
        </div>

        {{-- Sidebar --}}
        <aside class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-2xl p-6 shadow-lg border border-pink-200/90 space-y-4 text-sm">
                <h2 class="font-extrabold text-slate-900 text-base border-b border-pink-100 pb-3">Info Usaha</h2>

                <div>
                    <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Nama Pemilik</span>
                    <span class="font-extrabold text-slate-900">{{ $profile->nama_pemilik ?: '—' }}</span>
                </div>

                @if($profile->hasGeo())
                    <div>
                        <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Lokasi di Peta</span>
                        <div data-job-map data-lat="{{ $profile->latitude }}" data-lng="{{ $profile->longitude }}"
                             data-tile-url="{{ config('loker.map.tile_url') }}" data-attribution="{{ config('loker.map.attribution') }}"
                             data-popup="{{ $profile->nama_usaha }}"
                             class="w-full h-44 rounded-xl border border-slate-200 mt-1.5 relative z-0" role="img" aria-label="Peta lokasi {{ $profile->nama_usaha }}"></div>
                    </div>
                @endif

                <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl">
                    <p class="text-xs font-bold text-rose-900">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>Waspada penipuan
                    </p>
                    <p class="text-[11px] font-medium text-rose-800 mt-1">Info Loker UMKM tidak pernah memungut biaya dari pelamar. Laporkan kejanggalan lewat tombol di halaman loker.</p>
                </div>
            </div>

            <div class="bg-pink-100/80 rounded-2xl p-5 border border-pink-300 text-sm text-pink-950 font-medium">
                <strong class="font-extrabold flex items-center gap-2 text-pink-900 mb-1">
                    <i class="fa-solid fa-briefcase text-pink-600"></i>Cari loker lain
                </strong>
                <a href="{{ route('home', ['kategori' => \Illuminate\Support\Str::slug($profile->kategori_usaha ?: '')]) }}" class="underline font-bold">Lihat semua lowongan di portal →</a>
            </div>
        </aside>
    </div>
</div>

@endsection
