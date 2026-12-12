<!DOCTYPE html>
<html lang="id" class="h-full bg-pink-50/60">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Info Loker UMKM - Portal Lowongan Kerja Terpercaya')</title>
    <meta name="description" content="@yield('description', 'Portal lowongan kerja UMKM Kalimantan Timur. Temukan lowongan di Samarinda, Balikpapan, Bontang, dan kota lainnya, lalu lamar langsung via WhatsApp.')">
    <meta name="theme-color" content="#db2777">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">

    @hasSection('meta')
        @yield('meta')
    @else
        <meta property="og:site_name" content="LokerUMKM Kaltim">
        <meta property="og:type" content="website">
        <meta property="og:title" content="@yield('title', 'Info Loker UMKM Kalimantan Timur')">
        <meta property="og:description" content="@yield('description', 'Portal lowongan kerja UMKM Kalimantan Timur.')">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="{{ asset('images/og-default.png') }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
    @endif

    {{-- Preload font teks utama dari manifest Vite agar tidak ada font swap yang menggeser layout (CLS). --}}
    @php
        $__manifestPath = public_path('build/manifest.json');
        $__manifest = is_file($__manifestPath) ? (json_decode((string) file_get_contents($__manifestPath), true) ?: []) : [];
        $__preloadFonts = [];
        foreach (['outfit-latin-400-normal.woff2', 'outfit-latin-500-normal.woff2', 'outfit-latin-600-normal.woff2'] as $__needle) {
            foreach ($__manifest as $__key => $__entry) {
                if (str_ends_with((string) $__key, $__needle) && !empty($__entry['file'])) {
                    $__preloadFonts[] = $__entry['file'];
                    break;
                }
            }
        }
    @endphp
    @foreach (array_unique($__preloadFonts) as $__font)
        <link rel="preload" href="{{ asset('build/' . $__font) }}" as="font" type="font/woff2" crossorigin>
    @endforeach

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- F36: font (Outfit + Plus Jakarta Sans) &FontAwesome di-self-host via Vite (@import di app.css) — tanpa CDN, CSP ketat. --}}
</head>
<body class="flex flex-col min-h-full font-sans antialiased text-slate-800 bg-pink-50/50 selection:bg-pink-400 selection:text-white">

    <!-- Header -->
    <header class="sticky top-0 z-50 w-full border-b border-pink-200/80 glass-header">
        <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-3 h-16 sm:h-20">

                <!-- Logo -->
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-pink-500 via-rose-400 to-pink-400 flex items-center justify-center shadow-lg shadow-pink-500/30 group-hover:scale-105 transition-transform duration-300">
                        <i class="fa-solid fa-briefcase text-white text-lg"></i>
                    </div>
                    <div class="flex flex-col leading-none">
                        <span class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight">
                            Loker<span class="bg-gradient-to-r from-pink-500 to-rose-500 bg-clip-text text-transparent">UMKM</span>
                        </span>
                        <span class="text-[9px] sm:text-[10px] font-bold tracking-widest text-pink-600 uppercase mt-1">Portal Kerja UMKM</span>
                    </div>
                </a>

                <!-- Nav -->
                <div class="flex items-center gap-1 sm:gap-2" x-data="{ mobileNav: false }">
                    {{-- G2 (9 Des): hamburger mobile (target sentuh >= 44px) --}}
                    <button type="button" @click="mobileNav = !mobileNav" class="sm:hidden px-3 py-2 rounded-xl text-slate-700 hover:bg-pink-100/60 transition-all inline-flex items-center justify-center border border-slate-200 min-w-[44px] min-h-[44px]" aria-label="Buka menu navigasi">
                        <i class="fa-solid fa-bars text-base" x-show="!mobileNav"></i>
                        <i class="fa-solid fa-xmark text-base" x-show="mobileNav" x-cloak></i>
                    </button>

                    {{-- G2: drawer navigasi mobile — WAJIB <template x-teleport> (Alpine: directive
                         teleport hanya valid di tag <template>; div biasa = crash cloneNode).
                         glass-header punya backdrop-filter = containing block fixed → teleport body perlu. --}}
                    <template x-teleport="body">
                    <div x-show="mobileNav" x-cloak class="sm:hidden fixed inset-0 z-[80]" role="dialog" aria-modal="true" aria-label="Menu navigasi">
                        <div class="absolute inset-0 bg-slate-900/40" @click="mobileNav = false"></div>
                        <div class="absolute top-0 right-0 h-full w-72 max-w-[85vw] bg-white shadow-2xl p-5 flex flex-col gap-1 overflow-y-auto">
                            {{-- QA-v2 #3 (9 Des): tombol tutup × (target sentuh 44px) --}}
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-sm font-black text-slate-900 uppercase tracking-wider">Menu</span>
                                <button type="button" @click="mobileNav = false" aria-label="Tutup menu" class="w-11 h-11 -mr-2 -mt-2 rounded-xl inline-flex items-center justify-center text-slate-400 hover:text-pink-600 hover:bg-pink-50 transition-all">
                                    <i class="fa-solid fa-xmark text-lg"></i>
                                </button>
                            </div>
                            <a href="{{ route('home') }}" @click="mobileNav = false" class="px-3 py-2.5 rounded-xl text-sm font-bold text-slate-700 hover:bg-pink-50 transition-all flex items-center gap-2.5"><i class="fa-solid fa-house text-pink-500 w-4"></i> Beranda</a>
                            @auth
                                @if(auth()->user()->isSuperAdmin())
                                    <a href="{{ route('admin.dashboard') }}" @click="mobileNav = false" class="px-3 py-2.5 rounded-xl text-sm font-bold text-amber-800 bg-amber-50 hover:bg-amber-100 transition-all flex items-center gap-2.5"><i class="fa-solid fa-shield-halved text-amber-600 w-4"></i> Dashboard Admin</a>
                                @elseif(auth()->user()->isPelamar())
                                    <a href="{{ route('pelamar.dashboard') }}" @click="mobileNav = false" class="px-3 py-2.5 rounded-xl text-sm font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 transition-all flex items-center gap-2.5"><i class="fa-solid fa-user text-emerald-600 w-4"></i> Dashboard Pelamar</a>
                                @else
                                    <a href="{{ route('business.dashboard') }}" @click="mobileNav = false" class="px-3 py-2.5 rounded-xl text-sm font-bold text-pink-700 bg-pink-50 hover:bg-pink-100 transition-all flex items-center gap-2.5"><i class="fa-solid fa-store text-pink-500 w-4"></i> Dashboard Saya</a>
                                    <a href="{{ route('business.jobs.create') }}" @click="mobileNav = false" class="px-3 py-2.5 rounded-xl text-sm font-bold text-slate-700 hover:bg-pink-50 transition-all flex items-center gap-2.5"><i class="fa-solid fa-plus-circle text-pink-500 w-4"></i> Pasang Loker</a>
                                @endif
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-3 py-2.5 rounded-xl text-sm font-bold text-slate-600 hover:text-red-600 hover:bg-red-50 transition-all flex items-center gap-2.5"><i class="fa-solid fa-right-from-bracket w-4"></i> Keluar</button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" @click="mobileNav = false" class="px-3 py-2.5 rounded-xl text-sm font-bold text-slate-700 hover:bg-pink-50 transition-all flex items-center gap-2.5"><i class="fa-solid fa-right-to-bracket text-pink-500 w-4"></i> Masuk</a>
                                <a href="{{ route('register') }}" @click="mobileNav = false" class="px-3 py-2.5 rounded-xl text-sm font-black text-white bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 transition-all flex items-center gap-2.5 justify-center mt-1"><i class="fa-solid fa-user-plus w-4"></i> Daftar Akun</a>
                            @endif
                            <div class="h-px bg-slate-100 my-2"></div>
                            <a href="{{ route('faq') }}" @click="mobileNav = false" class="px-3 py-2.5 rounded-xl text-sm font-bold text-slate-600 hover:bg-pink-50 transition-all flex items-center gap-2.5"><i class="fa-solid fa-circle-question text-pink-400 w-4"></i> Bantuan / FAQ</a>
                            <a href="{{ route('legal.terms') }}" @click="mobileNav = false" class="px-3 py-2.5 rounded-xl text-sm font-bold text-slate-600 hover:bg-pink-50 transition-all flex items-center gap-2.5"><i class="fa-solid fa-file-contract text-pink-400 w-4"></i> Syarat &amp; Ketentuan</a>
                            <a href="{{ route('legal.privacy') }}" @click="mobileNav = false" class="px-3 py-2.5 rounded-xl text-sm font-bold text-slate-600 hover:bg-pink-50 transition-all flex items-center gap-2.5"><i class="fa-solid fa-user-shield text-pink-400 w-4"></i> Kebijakan Privasi</a>
                        </div>
                    </div>
                    </template>

                    <a href="{{ route('home') }}" class="px-3 py-2 rounded-xl text-sm font-bold text-slate-700 hover:text-pink-600 hover:bg-pink-100/70 transition-all hidden sm:inline-flex items-center gap-2">
                        <i class="fa-solid fa-house text-pink-500"></i> Beranda
                    </a>

                    @auth
                        @if(auth()->user()->isSuperAdmin())
                            <a href="{{ route('admin.dashboard') }}" aria-label="Dashboard Admin" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-amber-900 bg-amber-100 hover:bg-amber-200 transition-all border border-amber-300 inline-flex items-center gap-2">
                                <i class="fa-solid fa-shield-halved text-amber-600"></i>
                                <span class="hidden sm:inline">Dashboard Admin</span>
                            </a>
                        @elseif(auth()->user()->isPelamar())
                            <a href="{{ route('pelamar.dashboard') }}" aria-label="Dashboard Pelamar" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-emerald-800 bg-emerald-100 hover:bg-emerald-200 transition-all border border-emerald-300 inline-flex items-center gap-2">
                                <i class="fa-solid fa-user text-emerald-600"></i>
                                <span class="hidden sm:inline">Dashboard Pelamar</span>
                            </a>
                        @else
                            <a href="{{ route('business.dashboard') }}" aria-label="Dashboard Saya" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-pink-700 bg-pink-100 hover:bg-pink-200 transition-all border border-pink-300 inline-flex items-center gap-2">
                                <i class="fa-solid fa-store text-pink-500"></i>
                                <span class="hidden sm:inline">Dashboard Saya</span>
                            </a>
                        @endif
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-slate-600 hover:text-red-600 hover:bg-red-50 transition-all border border-slate-200 inline-flex items-center gap-2" title="Keluar">
                                <i class="fa-solid fa-right-from-bracket"></i>
                                <span class="hidden md:inline">Keluar</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-slate-700 hover:text-pink-600 hover:bg-pink-100/60 transition-all hidden md:inline-flex items-center gap-2">
                            <i class="fa-solid fa-right-to-bracket text-pink-500"></i> Masuk
                        </a>
                    @endauth

                    <!-- Notifikasi (bell) — F15/F2 -->
                    @auth
                        @php($unreadCount = auth()->user()->unreadNotifications()->count())
                        <a href="{{ route('notifications.index') }}" class="relative px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-slate-600 hover:text-pink-600 hover:bg-pink-100/60 transition-all inline-flex items-center gap-2 border border-slate-200" title="Notifikasi" aria-label="Notifikasi{{ $unreadCount > 0 ? ' — ' . $unreadCount . ' belum dibaca' : '' }}">
                            <i class="fa-solid fa-bell"></i>
                            @if($unreadCount > 0)
                                <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-black flex items-center justify-center shadow-sm">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                            @endif
                        </a>
                    @endauth

                    <!-- Bookmark -->
                    @auth
                        @if(auth()->user()->isPelamar())
                            <a href="{{ route('pelamar.dashboard') }}#tersimpan" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 transition-all inline-flex items-center gap-2 border border-rose-200" title="Loker tersimpan">
                                <i class="fa-solid fa-heart"></i>
                                <span class="hidden lg:inline">Tersimpan</span>
                            </a>
                        @else
                            <button x-data @click="$dispatch('open-bookmark-modal')" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 transition-all inline-flex items-center gap-2 border border-rose-200" title="Loker tersimpan">
                                <i class="fa-solid fa-heart"></i>
                                <span class="hidden lg:inline">Tersimpan</span>
                            </button>
                        @endif
                    @else
                        <button x-data @click="$dispatch('open-bookmark-modal')" class="px-3 py-2 rounded-xl text-xs sm:text-sm font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 transition-all inline-flex items-center gap-2 border border-rose-200" title="Loker tersimpan">
                            <i class="fa-solid fa-heart"></i>
                            <span class="hidden lg:inline">Tersimpan</span>
                        </button>
                    @endauth

                    <!-- Pasang Loker -->
                    @auth
                        @if(auth()->user()->isPemilikUsaha())
                            <a href="{{ route('business.jobs.create') }}" aria-label="Pasang Loker" class="inline-flex items-center gap-1 px-2 sm:px-4 py-2.5 text-xs sm:text-sm font-bold text-white bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 rounded-xl shadow-md shadow-pink-500/30 transition-all">
                                <i class="fa-solid fa-plus-circle"></i>
                                <span class="hidden sm:inline">Pasang Loker</span>
                            </a>
                        @endif
                    @else
                        <a href="{{ route('register.usaha') }}" aria-label="Pasang Loker" class="inline-flex items-center gap-1 px-2 sm:px-4 py-2.5 text-xs sm:text-sm font-bold text-white bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 rounded-xl shadow-md shadow-pink-500/30 transition-all">
                            <i class="fa-solid fa-plus-circle"></i>
                            <span class="hidden sm:inline">Pasang Loker</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Flash Message -->
    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-transition class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="flex items-start justify-between gap-4 p-4 bg-emerald-50 border border-emerald-300 text-emerald-950 rounded-2xl shadow-sm">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-md shadow-emerald-500/30">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <p class="text-sm font-bold pt-1.5">{{ session('success') }}</p>
                </div>
                <button @click="show = false" class="text-emerald-600 hover:text-emerald-900 p-1 transition-colors" aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div x-data="{ show: true }" x-show="show" x-transition class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="flex items-start justify-between gap-4 p-4 bg-rose-50 border border-rose-300 text-rose-950 rounded-2xl shadow-sm">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow-md shadow-rose-500/30">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <p class="text-sm font-bold pt-1.5">{{ session('error') }}</p>
                </div>
                <button @click="show = false" class="text-rose-600 hover:text-rose-900 p-1 transition-colors" aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="p-4 bg-rose-50 border border-rose-300 text-rose-950 rounded-2xl shadow-sm">
                <div class="flex items-center gap-2.5 font-bold text-sm mb-2 text-rose-900">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                    <span>Terdapat isian yang perlu diperbaiki:</span>
                </div>
                <ul class="list-disc list-inside text-sm font-medium space-y-1 text-rose-800">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- Main Content -->
    <main class="flex-grow">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="mt-16 bg-slate-900 text-slate-300">
        <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8">

                <div class="md:col-span-5 space-y-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-pink-500 to-rose-500 text-white flex items-center justify-center font-bold shadow-lg shadow-pink-500/30">
                            <i class="fa-solid fa-briefcase"></i>
                        </div>
                        <span class="text-xl font-extrabold text-white tracking-tight">Loker<span class="text-pink-400">UMKM</span></span>
                    </div>
                    <p class="text-sm text-slate-300 leading-relaxed max-w-md">
                        Direktori lowongan kerja UMKM. Membantu usaha kecil menemukan pekerja lokal terbaik, langsung lewat WhatsApp.
                    </p>
                    <div class="flex items-center gap-2 pt-1">
                        <span class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center text-pink-400">
                            <i class="fa-brands fa-instagram"></i>
                        </span>
                        <span class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center text-pink-400">
                            <i class="fa-brands fa-tiktok"></i>
                        </span>
                        <span class="w-9 h-9 rounded-xl bg-slate-800 border border-slate-700 flex items-center justify-center text-emerald-400">
                            <i class="fa-brands fa-whatsapp"></i>
                        </span>
                    </div>
                </div>

                <div class="md:col-span-3 space-y-3">
                    <p class="text-xs font-bold text-pink-400 uppercase tracking-widest">Navigasi</p>
                    <ul class="space-y-2 text-sm font-semibold">
                        <li><a href="{{ route('home') }}" class="hover:text-pink-300 transition-colors"><i class="fa-solid fa-chevron-right text-[10px] text-pink-400 mr-1.5"></i>Cari Lowongan</a></li>
                        <li><a href="{{ route('register.usaha') }}" class="hover:text-pink-300 transition-colors"><i class="fa-solid fa-chevron-right text-[10px] text-pink-400 mr-1.5"></i>Pasang Loker UMKM</a></li>
                        <li><a href="{{ route('register.pelamar') }}" class="hover:text-pink-300 transition-colors"><i class="fa-solid fa-chevron-right text-[10px] text-pink-400 mr-1.5"></i>Daftar Akun Pelamar</a></li>
                        <li><a href="{{ route('legal.terms') }}" class="hover:text-pink-300 transition-colors"><i class="fa-solid fa-chevron-right text-[10px] text-pink-400 mr-1.5"></i>Syarat &amp; Ketentuan</a></li>
                        <li><a href="{{ route('legal.privacy') }}" class="hover:text-pink-300 transition-colors"><i class="fa-solid fa-chevron-right text-[10px] text-pink-400 mr-1.5"></i>Kebijakan Privasi</a></li>
                        <li><a href="{{ route('login') }}" class="hover:text-pink-300 transition-colors"><i class="fa-solid fa-chevron-right text-[10px] text-pink-400 mr-1.5"></i>Login Akun</a></li>
                    </ul>
                </div>

                <div class="md:col-span-4 space-y-3">
                    <p class="text-xs font-bold text-pink-400 uppercase tracking-widest">Fitur Unggulan</p>
                    <ul class="space-y-2 text-sm font-semibold">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-pink-400"></i> Moderasi loker oleh admin</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-pink-400"></i> Prioritas loker premium</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-400"></i> Lamar langsung via WhatsApp</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-pink-400"></i> Auto-arsip setelah 30 hari</li>
                    </ul>
                </div>

            </div>

            <div class="border-t border-slate-800 mt-8 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400 font-medium">
                <p>&copy; {{ date('Y') }} Info Loker UMKM. Dibuat untuk kemajuan UMKM Indonesia.</p>
                <div class="flex items-center gap-5">
                    <a href="{{ route('legal.privacy') }}" class="hover:text-pink-300 transition-colors">Privasi</a>
                    <a href="{{ route('legal.terms') }}" class="hover:text-pink-300 transition-colors">Ketentuan</a>
                    <a href="{{ route('faq') }}" class="hover:text-pink-300 transition-colors">Bantuan</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bookmark Modal -->
    <div x-data="{
            isOpen: false,
            savedJobs: [],
            init() {
                this.loadJobs();
                window.addEventListener('open-bookmark-modal', () => {
                    this.loadJobs();
                    this.isOpen = true;
                });
                window.addEventListener('jobs-bookmarked', () => {
                    this.loadJobs();
                });
            },
            loadJobs() {
                this.savedJobs = JSON.parse(localStorage.getItem('bookmarked_jobs') || '[]');
            },
            removeJob(id) {
                this.savedJobs = this.savedJobs.filter(j => j.id != id);
                localStorage.setItem('bookmarked_jobs', JSON.stringify(this.savedJobs));
                window.dispatchEvent(new CustomEvent('jobs-bookmarked'));
            }
        }"
        x-show="isOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
        @keydown.escape.window="isOpen = false"
    >
        <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl overflow-hidden flex flex-col max-h-[85vh]" @click.away="isOpen = false">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-gradient-to-r from-rose-50 to-white">
                <h3 class="text-lg font-extrabold text-slate-800 flex items-center gap-2"><i class="fa-solid fa-heart text-rose-500"></i> Loker Tersimpan</h3>
                <button @click="isOpen = false" class="text-slate-400 hover:text-slate-600 w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center transition-all" aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-5 overflow-y-auto flex-1 bg-slate-50">
                <template x-if="savedJobs.length === 0">
                    <div class="text-center py-8">
                        <i class="fa-regular fa-folder-open text-4xl text-slate-300 mb-3 block"></i>
                        <p class="text-slate-500 font-bold text-sm">Belum ada loker yang disimpan.</p>
                        <p class="text-xs text-slate-400 mt-1">Klik tombol hati pada loker untuk menyimpannya.</p>
                    </div>
                </template>
                <div class="space-y-3" x-show="savedJobs.length > 0">
                    <template x-for="job in savedJobs" :key="job.id">
                        <div class="bg-white p-3.5 rounded-xl shadow-sm border border-slate-100 flex items-center justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <a :href="job.url" class="font-bold text-slate-800 hover:text-rose-600 truncate block text-sm" x-text="job.posisi"></a>
                                <p class="text-xs font-semibold text-slate-500 truncate mt-0.5">
                                    <i class="fa-solid fa-building text-slate-400 mr-1"></i><span x-text="job.perusahaan"></span>
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <a :href="job.url" class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center hover:bg-blue-500 hover:text-white transition-all text-xs">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                                <button @click="removeJob(job.id)" class="w-8 h-8 rounded-lg bg-rose-50 text-rose-500 flex items-center justify-center hover:bg-rose-500 hover:text-white transition-all text-xs" aria-label="Hapus dari tersimpan">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
            <div class="p-3 border-t border-slate-100 bg-white">
                <button @click="isOpen = false" class="px-4 py-2 rounded-xl text-sm font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-all w-full">Tutup</button>
            </div>
        </div>
    </div>

    @include('partials.cookie-banner')

</body>
</html>