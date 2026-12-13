@extends('layouts.app')

@section('title', $job->posisi . ' - ' . $job->nama_usaha . ' | Info Loker UMKM')
@section('description', Str::limit(strip_tags($job->deskripsi), 155))

@section('meta')
    <meta property="og:title" content="{{ $job->posisi }} di {{ $job->nama_usaha }}">
    <meta property="og:description" content="{{ Str::limit(strip_tags($job->deskripsi), 150) }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ route('jobs.show', $job->slug) }}">
    <meta property="og:site_name" content="LokerUMKM Kaltim">
    <meta property="og:image" content="{{ asset('images/og-default.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="id_ID">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $job->posisi }} di {{ $job->nama_usaha }}">
    <meta name="twitter:description" content="{{ Str::limit(strip_tags($job->deskripsi), 150) }}">

    {{-- F22: structured data JobPosting (schema.org) — data block JSON-LD, bukan skrip eksekusi --}}
    @php
        $jsonLd = [
            '@context'       => 'https://schema.org',
            '@type'          => 'JobPosting',
            'title'          => $job->posisi,
            'description'    => Str::limit(strip_tags($job->deskripsi), 500),
            'datePosted'     => ($job->approved_at ?? $job->created_at)->toIso8601String(),
            'validThrough'   => $job->expires_at?->toIso8601String(),
            'employmentType' => match ($job->tipe_pekerjaan) {
                'Part Time' => 'PART_TIME',
                'Freelance' => 'CONTRACTOR',
                'Magang'    => 'INTERN',
                default     => 'FULL_TIME',
            },
            'hiringOrganization' => [
                '@type' => 'Organization',
                'name'  => $job->nama_usaha,
            ],
            'jobLocation' => [
                '@type'   => 'Place',
                'address' => [
                    '@type'           => 'PostalAddress',
                    'addressLocality' => $job->lokasi,
                    'addressRegion'   => 'Kalimantan Timur',
                    'addressCountry'  => 'ID',
                ],
            ],
        ];

        if ($profile?->public_slug) {
            $jsonLd['hiringOrganization']['sameAs'] = route('business.public', $profile->public_slug);
        }

        if ($job->hasGeo()) {
            $jsonLd['jobLocation']['geo'] = [
                '@type'     => 'GeoCoordinates',
                'latitude'  => (float) $job->latitude,
                'longitude' => (float) $job->longitude,
            ];
        }

        if ($job->tipe_kerja === 'Remote') {
            $jsonLd['jobLocationType'] = 'TELECOMMUTE';
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection

@section('content')

<!-- Header -->
<div class="hero-pink-gradient text-slate-900 pt-8 pb-16 relative overflow-hidden border-b border-pink-200/50">
    <div class="absolute top-0 right-0 w-[420px] h-[260px] bg-pink-300/30 blur-[100px] rounded-full pointer-events-none"></div>

    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">

        <!-- Breadcrumb -->
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-600 mb-6 flex-wrap">
            <a href="{{ route('home') }}" class="hover:text-pink-600 transition-colors">Beranda</a>
            <i class="fa-solid fa-chevron-right text-[9px] text-pink-400"></i>
            <span class="text-slate-700">{{ $job->category->nama ?? 'Loker' }}</span>
            <i class="fa-solid fa-chevron-right text-[9px] text-pink-400"></i>
            <span class="text-pink-700 font-bold truncate max-w-[16rem]">{{ $job->posisi }}</span>
        </nav>

        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    @if($job->is_premium)
                        <span class="px-3 py-1 bg-gradient-to-r from-amber-400 to-yellow-500 text-slate-950 text-[11px] font-bold rounded-full uppercase tracking-wide shadow-sm">
                            <i class="fa-solid fa-crown mr-1"></i> Loker Premium
                        </span>
                    @endif
                    <span class="px-3 py-1 bg-white/90 text-pink-800 text-[11px] font-bold rounded-full border border-pink-300 shadow-sm">
                        <i class="fa-solid {{ $job->category->icon ?? 'fa-briefcase' }} mr-1 text-pink-500"></i> {{ $job->category->nama ?? 'Umum' }}
                    </span>
                    <span class="px-3 py-1 bg-pink-100 text-pink-900 text-[11px] font-bold rounded-full border border-pink-200">
                        {{ $job->tipe_pekerjaan }}
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 leading-tight">
                    {{ $job->posisi }}
                </h1>

                {{-- G2 (9 Des): quick-info chips — konteks cepat (lokasi/gaji/mode) sebelum deskripsi --}}
                <div class="flex flex-wrap items-center gap-1.5 mt-3 text-[11px] font-bold">
                    <span class="px-2.5 py-1 rounded-lg bg-white/90 border border-pink-200 text-slate-700"><i class="fa-solid fa-location-dot text-rose-500 mr-1"></i>{{ $job->lokasi }}</span>
                    @if($job->salary_min && $job->salary_max)
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700"><i class="fa-solid fa-money-bill-wave mr-1"></i>Rp {{ number_format($job->salary_min, 0, ',', '.') }} – Rp {{ number_format($job->salary_max, 0, ',', '.') }}</span>
                    @endif
                    @if($job->tipe_kerja && $job->tipe_kerja !== 'Onsite')
                        <span class="px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700">{{ $job->tipe_kerja }}</span>
                    @endif
                </div>

                <p class="text-base sm:text-lg font-bold text-pink-700 flex items-center gap-2 flex-wrap">
                    <i class="fa-solid fa-store text-pink-500"></i>
                    @if($profile?->public_slug)
                        <a href="{{ route('business.public', $profile->public_slug) }}" class="hover:underline">{{ $job->nama_usaha }}</a>
                    @else
                        <span>{{ $job->nama_usaha }}</span>
                    @endif
                    @if($profile?->isKycVerified())
                        <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 text-[10px] font-black rounded-full border border-emerald-300"><i class="fa-solid fa-shield-halved mr-1"></i>KYC</span>
                    @endif
                    @if($job->user?->phone_verified_at)
                        <span class="px-2.5 py-0.5 bg-white/90 text-emerald-700 text-[10px] font-black rounded-full border border-emerald-300"><i class="fa-brands fa-whatsapp mr-1"></i>WA Terverifikasi</span>
                    @endif
                </p>
            </div>

            <!-- Quick Contact -->
            <div id="quick-contact" class="bg-white/95 backdrop-blur-md p-5 rounded-2xl border border-pink-200 flex flex-col items-center shrink-0 text-center shadow-lg max-w-sm w-full lg:w-auto">
                <span class="text-xs text-slate-600 font-semibold">Lamar pekerjaan ini</span>

                @if(auth()->check() && auth()->user()->isPelamar())
                    <a href="{{ $job->wa_link }}" target="_blank" rel="noopener" data-track-job="{{ $job->id }}"
                       class="mt-3 inline-flex items-center gap-2 px-5 py-3 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm rounded-xl shadow-md shadow-emerald-600/30 transition-all w-full justify-center">
                        <i class="fa-brands fa-whatsapp text-xl"></i>
                        <span>Lamar via WhatsApp</span>
                    </a>
                @else
                    <a href="{{ route('register.pelamar') }}"
                       class="mt-3 inline-flex items-center gap-2 px-5 py-3 bg-slate-800 hover:bg-slate-900 text-white font-bold text-sm rounded-xl shadow-md transition-all w-full justify-center">
                        <i class="fa-solid fa-lock text-amber-300"></i>
                        <span>Buat akun untuk lihat WA</span>
                    </a>
                    <p class="text-[10px] text-slate-500 font-semibold mt-2">Gratis · cukup email &amp; password</p>
                @endif

                <div class="flex items-center gap-2 w-full mt-3">
                    @php
                        $isSeeker = auth()->check() && auth()->user()->isPelamar();
                        $isSaved = $isSeeker && auth()->user()->savedJobs()->whereKey($job->id)->exists();
                    @endphp

                    @if($isSeeker)
                        <form action="{{ route($isSaved ? 'pelamar.saved.destroy' : 'pelamar.saved.store', $job) }}" method="POST" class="flex-1">
                            @csrf
                            @if($isSaved) @method('DELETE') @endif
                            <button type="submit" class="w-full py-2.5 rounded-xl font-bold text-xs transition-all border inline-flex items-center justify-center gap-1.5 {{ $isSaved ? 'bg-rose-500 text-white border-rose-500' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' }}">
                                <i class="fa-solid fa-heart"></i> {{ $isSaved ? 'Tersimpan' : 'Simpan' }}
                            </button>
                        </form>
                    @else
                    <button
                        x-data="{
                            isSaved: false,
                            init() {
                                this.sync();
                                window.addEventListener('jobs-bookmarked', () => this.sync());
                            },
                            sync() {
                                const saved = JSON.parse(localStorage.getItem('bookmarked_jobs') || '[]');
                                this.isSaved = saved.some(j => String(j.id) === this.$el.dataset.id);
                            },
                            toggleSave() {
                                const d = this.$el.dataset;
                                let saved = JSON.parse(localStorage.getItem('bookmarked_jobs') || '[]');
                                if (this.isSaved) {
                                    saved = saved.filter(j => String(j.id) !== d.id);
                                } else {
                                    saved.push({ id: d.id, posisi: d.posisi, perusahaan: d.usaha, url: d.url });
                                }
                                localStorage.setItem('bookmarked_jobs', JSON.stringify(saved));
                                this.isSaved = !this.isSaved;
                                window.dispatchEvent(new CustomEvent('jobs-bookmarked'));
                            }
                        }"
                        data-id="{{ $job->id }}"
                        data-posisi="{{ $job->posisi }}"
                        data-usaha="{{ $job->nama_usaha }}"
                        data-url="{{ route('jobs.show', $job->slug) }}"
                        @click="toggleSave()"
                        :class="isSaved ? 'bg-rose-500 text-white border-rose-500' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'"
                        class="flex-1 py-2.5 rounded-xl font-bold text-xs transition-all border inline-flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-heart"></i> <span x-text="isSaved ? 'Tersimpan' : 'Simpan'"></span>
                    </button>
                    @endif

                    {{-- F20: bagikan ke WhatsApp / Telegram / LinkedIn / salin tautan --}}
                    <details class="flex-1 relative">
                        <summary class="w-full py-2.5 bg-blue-50 hover:bg-blue-100 text-blue-600 border border-blue-200 rounded-xl font-bold text-xs transition-all inline-flex items-center justify-center gap-1.5 cursor-pointer list-none select-none">
                            <i class="fa-solid fa-share-nodes"></i> Bagikan
                        </summary>
                        <div class="absolute right-0 top-full mt-2 w-56 bg-white p-2 rounded-2xl border border-blue-200 shadow-xl z-30 space-y-1">
                            <button type="button" data-share="whatsapp"
                                data-share-url="{{ route('jobs.show', $job->slug) }}"
                                data-share-text="Lowongan {{ $job->posisi }} di {{ $job->nama_usaha }}"
                                class="w-full px-3 py-2 rounded-xl text-left text-xs font-bold text-emerald-700 hover:bg-emerald-50 transition-colors inline-flex items-center gap-2">
                                <i class="fa-brands fa-whatsapp"></i> WhatsApp
                            </button>
                            <button type="button" data-share="telegram"
                                data-share-url="{{ route('jobs.show', $job->slug) }}"
                                data-share-text="Lowongan {{ $job->posisi }} di {{ $job->nama_usaha }}"
                                class="w-full px-3 py-2 rounded-xl text-left text-xs font-bold text-sky-700 hover:bg-sky-50 transition-colors inline-flex items-center gap-2">
                                <i class="fa-brands fa-telegram"></i> Telegram
                            </button>
                            <button type="button" data-share="linkedin"
                                data-share-url="{{ route('jobs.show', $job->slug) }}"
                                class="w-full px-3 py-2 rounded-xl text-left text-xs font-bold text-blue-700 hover:bg-blue-50 transition-colors inline-flex items-center gap-2">
                                <i class="fa-brands fa-linkedin"></i> LinkedIn
                            </button>
                            <button type="button" data-share="copy"
                                data-share-url="{{ route('jobs.show', $job->slug) }}"
                                class="w-full px-3 py-2 rounded-xl text-left text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors inline-flex items-center gap-2">
                                <i class="fa-solid fa-link"></i> Salin tautan
                            </button>
                        </div>
                    </details>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Details -->
<div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 mb-16 relative z-20">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Main -->
        <div class="lg:col-span-8 space-y-6">
            <article class="bg-white rounded-2xl p-6 sm:p-8 shadow-lg border border-pink-200/90">

                <h2 class="text-lg font-extrabold text-slate-900 border-b border-pink-100 pb-3 mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-file-lines text-pink-500"></i> Deskripsi Pekerjaan
                </h2>

                <div class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line">
                    {{ $job->deskripsi }}
                </div>

                @if($job->syarat)
                    <h2 class="text-lg font-extrabold text-slate-900 border-b border-pink-100 pb-3 mb-4 mt-8 flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-pink-500"></i> Persyaratan Pelamar
                    </h2>
                    <div class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line">
                        {{ $job->syarat }}
                    </div>
                @endif

                <div class="mt-8 p-6 bg-gradient-to-r from-pink-50 via-rose-50 to-pink-50 rounded-2xl border border-pink-200 text-center">
                    <h3 class="text-base font-extrabold text-pink-950">Tertarik mengisi posisi ini?</h3>
                    <p class="text-sm text-pink-800 font-medium mt-1 max-w-lg mx-auto">
                        Kontak WhatsApp pemilik usaha hanya terbuka untuk pelamar yang sudah punya akun.
                    </p>
                    @if(auth()->check() && auth()->user()->isPelamar())
                        <a href="{{ $job->wa_link }}" target="_blank" rel="noopener" data-track-job="{{ $job->id }}"
                           class="inline-flex items-center gap-2.5 mt-4 px-6 py-3 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm rounded-xl shadow-md shadow-emerald-600/30 transition-all">
                            <i class="fa-brands fa-whatsapp text-2xl"></i>
                            <span>Kirim Lamaran Sekarang (WA)</span>
                        </a>
                    @else
                        <a href="{{ route('register.pelamar') }}"
                           class="inline-flex items-center gap-2.5 mt-4 px-6 py-3 bg-slate-800 hover:bg-slate-900 text-white font-bold text-sm rounded-xl shadow-md transition-all">
                            <i class="fa-solid fa-lock text-amber-300"></i>
                            <span>Buat Akun Pelamar (Gratis)</span>
                        </a>
                        <p class="text-[11px] text-pink-900/70 font-semibold mt-2">Sudah punya akun? <a href="{{ route('login') }}" class="underline font-extrabold">Masuk</a></p>
                    @endif
                </div>

                @if(auth()->check() && auth()->user()->isPelamar())
                    <div class="mt-6 p-5 sm:p-6 bg-white rounded-2xl border-2 border-emerald-200 shadow-md">
                        <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-paper-plane text-emerald-700"></i> Lamar via Website
                        </h3>
                        @if($myApplication)
                            @php
                                $myBadge = [
                                    'menunggu' => 'text-amber-700', 'diproses' => 'text-blue-700',
                                    'diterima' => 'text-emerald-700', 'ditolak' => 'text-rose-700',
                                ][$myApplication->status] ?? 'text-slate-700';
                            @endphp
                            <p class="text-sm text-slate-600 font-semibold mt-2">
                                Anda sudah melamar pada {{ $myApplication->created_at->translatedFormat('d M Y') }}.
                                Status: <span class="font-black {{ $myBadge }}">{{ ucfirst($myApplication->status) }}</span> ·
                                <a href="{{ route('pelamar.applications.index') }}" class="underline font-bold text-emerald-700">Lihat Lamaran Saya</a>
                            </p>
                        @elseif($job->slotsTersisa() <= 0)
                            <p class="text-sm text-amber-800 font-semibold mt-2 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5">
                                <i class="fa-solid fa-chair mr-1"></i> Slot loker ini sudah penuh ({{ $job->slots ?? 1 }}/{{ $job->slots ?? 1 }} terisi). Lamaran baru tidak bisa dikirim.
                            </p>
                        @else
                            <p class="text-xs text-slate-500 font-semibold mt-1">Kirim lamaran resmi (tidak perlu buka WhatsApp). Pemilik usaha akan meninjau di inbox-nya.</p>
                            <form action="{{ route('pelamar.applications.store', $job) }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-3">
                                @csrf
                                <div>
                                    <label for="pesan" class="block text-[11px] font-bold text-slate-700 mb-1 uppercase tracking-wide">Pesan singkat (opsional)</label>
                                    <textarea name="pesan" id="pesan" rows="2" maxlength="1000" placeholder="Perkenalan singkat, pengalaman relevan..."
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-400 focus:outline-none focus:ring-4 focus:ring-emerald-100 font-semibold text-slate-800 text-sm">{{ old('pesan') }}</textarea>
                                    @error('pesan')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="cv" class="block text-[11px] font-bold text-slate-700 mb-1 uppercase tracking-wide">CV PDF (opsional, maks 5MB)</label>
                                    <input type="file" name="cv" id="cv" accept="application/pdf"
                                        class="block w-full text-xs font-semibold text-slate-700 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-emerald-100 file:text-emerald-900 file:font-bold">
                                    <p class="text-[11px] text-slate-400 font-medium mt-1">Kosongkan untuk memakai CV di profil Anda.</p>
                                    @error('cv')<p class="text-rose-600 text-xs font-bold mt-1">{{ $message }}</p>@enderror
                                </div>
                                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm rounded-xl shadow-md shadow-emerald-600/25 transition-all active:scale-95">
                                    <i class="fa-solid fa-paper-plane"></i> Kirim Lamaran
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

            </article>
        </div>

        <!-- Sidebar -->
        <aside class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-2xl p-6 shadow-lg border border-pink-200/90 space-y-4 text-sm">
                <h2 class="font-extrabold text-slate-900 text-base border-b border-pink-100 pb-3">Ringkasan Loker</h2>

                <div>
                    <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Nama UMKM</span>
                    @if($profile?->public_slug)
                        <a href="{{ route('business.public', $profile->public_slug) }}" class="font-extrabold text-slate-900 hover:text-pink-600 hover:underline transition-colors">{{ $job->nama_usaha }}</a>
                    @else
                        <span class="font-extrabold text-slate-900">{{ $job->nama_usaha }}</span>
                    @endif
                    @if($profile?->isKycVerified())
                        <span class="block mt-1 text-[10px] font-black text-emerald-700"><i class="fa-solid fa-shield-halved mr-1"></i>Usaha terverifikasi admin (KYC)</span>
                    @endif
                </div>

                <div>
                    <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Lokasi</span>
                    <span class="font-semibold text-slate-800 flex items-center gap-1.5 mt-0.5">
                        <i class="fa-solid fa-location-dot text-rose-500"></i> {{ $job->lokasi }}
                    </span>
                </div>

                <div>
                    <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Tipe Pekerjaan</span>
                    <span class="font-semibold text-slate-800">{{ $job->tipe_pekerjaan }}</span>
                </div>

                @if($job->gaji)
                    <div>
                        <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Penawaran Gaji</span>
                        <span class="font-extrabold text-emerald-700">{{ $job->gaji }}</span>
                    </div>
                @endif

                <div>
                    <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Tanggal Tayang</span>
                    <span class="font-semibold text-slate-700">{{ $job->approved_at ? $job->approved_at->translatedFormat('d M Y') : $job->created_at->translatedFormat('d M Y') }}</span>
                </div>

                {{-- F19: rating usaha (ulasan termoderasi) --}}
                @if($ratingCount > 0)
                    <div>
                        <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Rating Usaha</span>
                        <span class="flex items-center gap-1 mt-0.5">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fa-solid fa-star text-xs {{ $i <= round($ratingAvg) ? 'text-amber-400' : 'text-slate-300' }}"></i>
                            @endfor
                            <span class="text-xs font-black text-slate-800 ml-1">{{ $ratingAvg }}</span>
                            <span class="text-[10px] font-semibold text-slate-500">({{ $ratingCount }} ulasan)</span>
                        </span>
                        @if($profile?->public_slug)
                            <a href="{{ route('business.public', $profile->public_slug) }}" class="block text-[10px] font-bold text-pink-600 hover:underline mt-0.5">Lihat ulasan →</a>
                        @endif
                    </div>
                @endif

                {{-- F12: peta lokasi + jarak (dihitung hanya atas klik user) --}}
                @if($job->hasGeo())
                    <div>
                        <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Lokasi di Peta</span>
                        <div data-job-map data-lat="{{ $job->latitude }}" data-lng="{{ $job->longitude }}"
                             data-tile-url="{{ config('loker.map.tile_url') }}" data-attribution="{{ config('loker.map.attribution') }}"
                             data-popup="{{ $job->nama_usaha }}"
                             class="w-full h-40 rounded-xl border border-slate-200 mt-1.5 relative z-0" role="img" aria-label="Peta lokasi {{ $job->nama_usaha }}"></div>
                        <button type="button" data-geo-distance="jarak-output" data-lat="{{ $job->latitude }}" data-lng="{{ $job->longitude }}"
                            class="mt-2 px-3 py-2 rounded-xl bg-sky-50 text-sky-700 hover:bg-sky-100 border border-sky-200 text-[11px] font-black transition-colors inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-location-crosshairs"></i> Hitung jarak dari lokasi saya
                        </button>
                        <p id="jarak-output" class="text-[11px] font-bold text-sky-800 mt-1.5" aria-live="polite"></p>
                    </div>
                @endif

                <div>
                    <span class="text-slate-500 font-bold text-[10px] uppercase tracking-wider block">Nomor WhatsApp</span>
                    @if(auth()->check() && auth()->user()->isPelamar())
                        <span class="font-mono font-bold text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-xl border border-emerald-200 inline-block mt-1">{{ $job->nomor_wa }}</span>
                    @else
                        <span class="font-mono font-bold text-slate-600 bg-slate-100 px-3 py-1.5 rounded-xl border border-slate-200 inline-block mt-1 select-none">•••• •••• ••••</span>
                        <a href="{{ route('register.pelamar') }}" class="block text-[10px] font-bold text-pink-600 hover:text-pink-700 mt-1">
                            <i class="fa-solid fa-lock mr-1"></i>Buat akun untuk membuka
                        </a>
                    @endif
                </div>

                <div class="flex items-center gap-3 pt-2 border-t border-slate-100 text-xs font-semibold text-slate-500">
                    <span><i class="fa-solid fa-eye text-blue-500 mr-1"></i>{{ number_format($job->views_count) }} dilihat</span>
                    <span><i class="fa-solid fa-user-group text-pink-500 mr-1"></i>{{ number_format($applicantCount) }} pelamar</span>
                    <span><i class="fa-solid fa-chair text-violet-500 mr-1"></i>Sisa slot {{ $job->slotsTersisa() }}/{{ $job->slots ?? 1 }}</span>
                    {{-- G1 (9 Des): sembunyikan "0 klik" — social proof kontraproduktif sebelum ada interaksi --}}
                    @if($job->clicks_count > 0)
                        <span><i class="fa-brands fa-whatsapp text-emerald-500 mr-1"></i>{{ number_format($job->clicks_count) }} klik</span>
                    @endif
                </div>

                {{-- F16: laporkan lowongan (guest boleh; throttle di route) --}}
                <div class="pt-2 border-t border-slate-100">
                    <details class="relative">
                        <summary class="text-[11px] font-bold text-slate-500 hover:text-rose-600 cursor-pointer list-none inline-flex items-center gap-1.5 transition-colors select-none">
                            <i class="fa-solid fa-flag"></i> Laporkan lowongan ini
                        </summary>
                        <form action="{{ route('reports.store', $job->slug) }}" method="POST" class="mt-2 p-3.5 bg-white rounded-2xl border border-rose-200 shadow-lg space-y-2.5 text-left relative z-30">
                            @csrf
                            <div>
                                <label for="report-reason" class="block text-[11px] font-bold text-slate-700 mb-1">Alasan</label>
                                <select name="reason" id="report-reason" required
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold bg-white cursor-pointer focus:border-rose-400 focus:outline-none focus:ring-4 focus:ring-rose-100">
                                    @foreach($reportReasons as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('reason')<p class="text-rose-600 text-[11px] font-bold mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="report-details" class="block text-[11px] font-bold text-slate-700 mb-1">Detail (opsional)</label>
                                <textarea name="details" id="report-details" rows="2" maxlength="1000" placeholder="Jelaskan singkat apa yang tidak beres..."
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold focus:border-rose-400 focus:outline-none focus:ring-4 focus:ring-rose-100 resize-y"></textarea>
                            </div>
                            @include('partials.turnstile')
                            <button type="submit" class="w-full py-2 bg-rose-600 hover:bg-rose-700 text-white font-black rounded-xl text-xs transition-colors">
                                <i class="fa-solid fa-paper-plane mr-1"></i> Kirim Laporan
                            </button>
                        </form>
                    </details>
                </div>
            </div>

            <div class="bg-pink-100/80 rounded-2xl p-5 border border-pink-300 text-sm text-pink-950 font-medium">
                <strong class="font-extrabold flex items-center gap-2 text-pink-900 mb-1">
                    <i class="fa-solid fa-shield-halved text-pink-600"></i> Hati-hati penipuan
                </strong>
                Info Loker UMKM tidak pernah meminta biaya apa pun dari pelamar. Jangan mentransfer uang untuk alasan apa pun.
            </div>
        </aside>

    </div>

    @if($relatedJobs->isNotEmpty())
        <section class="mt-10">
            <h2 class="text-lg font-extrabold text-slate-900 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-layer-group text-pink-500"></i> Loker serupa
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($relatedJobs as $related)
                    <a href="{{ route('jobs.show', $related->slug) }}" class="group bg-white rounded-2xl p-4 border border-pink-100 hover:border-pink-300 shadow-sm hover:shadow-md transition-all">
                        <span class="text-[10px] font-bold text-pink-700 bg-pink-100 px-2 py-0.5 rounded-full">{{ $related->category->nama ?? 'Umum' }}</span>
                        <h3 class="text-sm font-extrabold text-slate-900 mt-2 group-hover:text-pink-600 line-clamp-2">{{ $related->posisi }}</h3>
                        <p class="text-xs font-semibold text-slate-500 mt-1 truncate"><i class="fa-solid fa-store mr-1"></i>{{ $related->nama_usaha }}</p>
                        <p class="text-xs font-semibold text-slate-500 mt-1 truncate"><i class="fa-solid fa-location-dot text-rose-400 mr-1"></i>{{ $related->lokasi }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

</div>

{{-- G2 (9 Des): sticky apply bar mobile — CTA utama selalu terlihat saat scroll.
     QA-v2 #2: posisi mengikuti tinggi cookie banner (var --cookie-banner-h, app.js §12)
     sehingga tidak tertutup pada kunjungan pertama; turun ke bottom-0 setelah consent. --}}
<div class="sticky-apply-bar lg:hidden fixed bottom-[var(--cookie-banner-h,0px)] inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-pink-200 p-3 shadow-[0_-4px_16px_rgba(0,0,0,0.08)]">
    <a href="#quick-contact" class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 text-white font-black rounded-xl text-sm shadow-lg shadow-pink-500/30 transition-all">
        <i class="fa-solid fa-paper-plane"></i> Lamar Sekarang
    </a>
</div>

@endsection
