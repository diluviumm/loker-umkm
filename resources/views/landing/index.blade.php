@extends('layouts.app')

@section('title', $title)
@section('description', $description)

@section('meta')
    <meta property="og:site_name" content="LokerUMKM Kaltim">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/og-default.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="{{ url()->current() }}">
    {{-- G2 (9 Des): schema FAQPage — peluang rich result Google untuk landing kota/kategori --}}
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://***',
        '@type' => 'FAQPage',
        'mainEntity' => [
            ['@type' => 'Question', 'name' => 'Berapa gaji rata-rata di ' . $judul . '?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Rentang gaji tercantum pada masing-masing loker yang tayang di halaman ini; statistik rata-rata dan median ditampilkan pada strip insight gaji.']],
            ['@type' => 'Question', 'name' => 'Apakah melamar di halaman ini gratis?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Ya, gratis untuk pencari kerja. Daftar akun pelamar lalu lamar sekali klik atau via WhatsApp.']],
            ['@type' => 'Question', 'name' => 'Apakah semua loker dimoderasi admin?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Ya, setiap loker direview admin sebelum tayang dan tersedia fitur lapor penipuan di halaman detail.']],
            ['@type' => 'Question', 'name' => 'Berapa lama loker tayang?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Loker aktif 30 hari sejak posting lalu diarsip otomatis; loker Premium diprioritaskan di atas.']],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection

@section('content')

{{-- Hero --}}
<section class="relative hero-pink-gradient text-slate-900 pt-10 pb-16 overflow-hidden border-b border-pink-200/50">
    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[900px] h-[320px] bg-pink-300/30 blur-[110px] rounded-full pointer-events-none"></div>

    <div class="relative w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-semibold text-slate-600 mb-5 flex-wrap">
            <a href="{{ route('home') }}" class="hover:text-pink-600 transition-colors">Beranda</a>
            <i class="fa-solid fa-chevron-right text-[9px] text-pink-400"></i>
            <span class="text-slate-700">Lowongan</span>
            <i class="fa-solid fa-chevron-right text-[9px] text-pink-400"></i>
            <span class="text-pink-700 font-bold">{{ $judul }}</span>
        </nav>

        <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/95 border border-pink-300 text-pink-700 text-[11px] sm:text-xs font-bold uppercase tracking-wider shadow-sm">
            <i class="fa-solid {{ $jenis === 'kota' ? 'fa-city text-amber-500' : 'fa-layer-group text-pink-500' }}"></i>
            {{ $jenis === 'kota' ? 'Lowongan per Kota/Kabupaten' : 'Lowongan per Kategori' }}
        </span>

        <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900 max-w-4xl leading-tight">
            Lowongan Kerja <span class="bg-gradient-to-r from-pink-600 via-rose-600 to-pink-500 bg-clip-text text-transparent">{{ $jenis === 'kota' ? 'UMKM ' . $judul : $judul }}</span>
            di Kalimantan Timur
        </h1>

        <p class="mt-3 text-sm sm:text-base text-slate-700 max-w-2xl font-medium leading-relaxed">
            {{ $jenis === 'kota'
                ? 'Kumpulkan lowongan kerja UMKM di ' . $judul . '. Lamar langsung via WhatsApp atau lewat website — gratis untuk pencari kerja.'
                : 'Lowongan kerja UMKM bidang ' . $judul . ' di Samarinda, Balikpapan, Bontang, dan seluruh Kalimantan Timur.' }}
        </p>
    </div>
</section>

{{-- A3 (9 Des, upgrade spesifikasi): insight gaji — rata-rata + median + bar skala --}}
@if(isset($salary) && ($salary['n'] ?? 0) > 0)
    <section class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
        <div class="bg-white rounded-2xl border border-pink-200/80 shadow-sm p-4 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-bold text-slate-700">
            <span class="inline-flex items-center gap-2 text-pink-800">
                <i class="fa-solid fa-chart-line text-pink-500"></i>
                Insight gaji {{ $jenis === 'kota' ? 'di ' . $judul : 'bidang ' . $judul }}:
            </span>
            <span><i class="fa-solid fa-money-bill-wave text-emerald-500 mr-1.5"></i>Rata-rata <strong class="text-slate-900">Rp {{ number_format($salary['avg_min'], 0, ',', '.') }} – Rp {{ number_format($salary['avg_max'], 0, ',', '.') }}</strong></span>
            <span><i class="fa-solid fa-scale-balanced text-emerald-600 mr-1.5"></i>Median <strong class="text-slate-900">Rp {{ number_format($salary['med_min'], 0, ',', '.') }} – Rp {{ number_format($salary['med_max'], 0, ',', '.') }}</strong></span>
            @if(($salary['min_max'] ?? 0) > 0)
                <span class="text-slate-500"><i class="fa-solid fa-arrow-up-right-dots mr-1.5"></i>Tercatat: Rp {{ number_format($salary['min_min'], 0, ',', '.') }} – Rp {{ number_format($salary['min_max'], 0, ',', '.') }}</span>
            @endif
            <span class="inline-flex items-center gap-2" title="Skala median atas sampai Rp 10 juta">
                <span class="h-1.5 w-24 sm:w-36 rounded-full bg-emerald-100 overflow-hidden inline-block">
                    <span class="block h-full rounded-full bg-emerald-500" style="width: {{ min(100, (int) round(($salary['med_max'] / 10000000) * 100)) }}%"></span>
                </span>
            </span>
            <span class="text-slate-500 font-semibold">dari {{ number_format($salary['n']) }} loker dengan rentang gaji terisi</span>
        </div>
    </section>
@endif

{{-- Grid loker --}}
<section class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7">
        <div>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Lowongan Aktif</h2>
            <p class="text-sm text-pink-700 font-semibold mt-1">Loker <strong>Premium</strong> ditampilkan paling atas.</p>
        </div>
        <div class="text-sm font-bold text-pink-900 bg-white border border-pink-300 px-4 py-2 rounded-xl shadow-sm self-start sm:self-auto flex items-center gap-2">
            <i class="fa-solid fa-briefcase text-pink-500"></i> {{ $jobs->total() }} lowongan tayang
        </div>
    </div>

    @if($jobs->isEmpty())
        <div class="bg-white rounded-2xl p-12 text-center border border-pink-200 shadow-sm">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-pink-100 flex items-center justify-center text-pink-400 text-2xl mb-4">
                <i class="fa-solid fa-folder-open"></i>
            </div>
            <h3 class="text-lg font-extrabold text-slate-800">Belum ada lowongan di {{ $judul }}</h3>
            <p class="text-sm text-slate-500 font-medium mt-1 max-w-md mx-auto">
                Coba lihat kota/kategori lain di bawah, atau pasang notifikasi dari beranda.
            </p>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 mt-6 px-5 py-2.5 bg-slate-900 text-white text-sm font-bold rounded-xl hover:bg-slate-800 transition-colors">
                <i class="fa-solid fa-house"></i> Ke Beranda
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 items-stretch">
            @foreach($jobs as $job)
                <x-job-card :job="$job" />
            @endforeach
        </div>

        <div class="mt-10">
            {{ $jobs->links() }}
        </div>
    @endif
</section>

{{-- Internal links SEO --}}
{{-- G2 (9 Des): CTA employer + FAQ kota (accordion + schema FAQPage) --}}
<section class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-10">
    <div class="bg-gradient-to-r from-pink-600 to-rose-600 rounded-2xl p-6 sm:p-8 text-white shadow-lg shadow-pink-500/25 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-9">
        <div>
            <h2 class="text-lg sm:text-xl font-extrabold">Punya usaha di {{ $judul }}?</h2>
            <p class="text-sm font-semibold text-pink-100 mt-1 max-w-xl">Pasang lowongan gratis — menjangkau pencari kerja lokal yang melamar langsung via WhatsApp. Moderasi admin, loker tayang 30 hari.</p>
        </div>
        <a href="{{ route('register.usaha') }}" class="shrink-0 inline-flex items-center gap-2 px-5 py-3 bg-white text-pink-700 font-black rounded-xl hover:bg-pink-50 transition-all text-sm shadow-md whitespace-nowrap">
            <i class="fa-solid fa-plus-circle"></i> Pasang Loker Gratis
        </a>
    </div>

    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 mb-4"><i class="fa-solid fa-circle-question text-pink-500 mr-2"></i>Pertanyaan Umum — {{ $judul }}</h2>
    <div class="space-y-2.5 max-w-4xl">
        @foreach([
            ['Berapa gaji rata-rata di ' . $judul . '?', (isset($salary) && ($salary['n'] ?? 0) > 0) ? 'Dari ' . $salary['n'] . ' loker dengan rentang gaji terisi: rata-rata Rp ' . number_format($salary['avg_min'], 0, ',', '.') . ' – Rp ' . number_format($salary['avg_max'], 0, ',', '.') . ', median Rp ' . number_format($salary['med_min'], 0, ',', '.') . ' – Rp ' . number_format($salary['med_max'], 0, ',', '.') . '. Gaji aktual tiap loker tercantum pada kartunya.' : 'Rentang gaji tercantum pada masing-masing loker yang tayang di halaman ini.'],
            ['Apakah melamar di halaman ini gratis?', 'Ya, 100% gratis untuk pencari kerja. Daftar akun pelamar (email + password), lalu lamar sekali klik atau hubungi owner langsung via WhatsApp.'],
            ['Bagaimana cara melamar via WhatsApp?', 'Klik "Buka WA" pada kartu loker (nomor terbuka untuk pelamar berakun), kirim pesan lamaran, lalu pantau statusnya di menu "Lamaran Saya".'],
            ['Apakah semua loker dimoderasi admin?', 'Ya. Setiap loker melewati review admin ("Disetujui Admin") sebelum tayang, dan tersedia fitur laporkan lowongan penipuan di setiap halaman detail.'],
            ['Berapa lama loker tayang?', 'Loker aktif 30 hari sejak posting, lalu diarsip otomatis. Owner dapat memasang ulang; loker Premium diprioritaskan di atas daftar.'],
        ] as [$q, $a])
            <details class="bg-white rounded-2xl border border-pink-200/80 shadow-sm group">
                <summary class="px-5 py-3.5 cursor-pointer list-none flex items-center justify-between gap-3 text-sm font-extrabold text-slate-800">
                    {{ $q }}
                    <i class="fa-solid fa-chevron-down text-pink-400 text-xs transition-transform group-open:rotate-180"></i>
                </summary>
                <p class="px-5 pb-4 text-sm text-slate-600 font-medium leading-relaxed">{{ $a }}</p>
            </details>
        @endforeach
    </div>
</section>

@if(!empty($linksInternal))
    <section class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
        <div class="bg-white rounded-2xl p-6 border border-pink-200/90 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 mb-3">
                <i class="fa-solid fa-compass text-pink-500 mr-2"></i>Jelajahi {{ $jenis === 'kota' ? 'kota/kabupaten lain' : 'kategori lain' }}
            </h2>
            <div class="flex flex-wrap gap-2">
                @foreach($linksInternal as $link)
                    <a href="{{ route($jenis === 'kota' ? 'landing.kota' : 'landing.kategori', $link['slug']) }}"
                       class="px-3 py-1.5 rounded-lg text-[11px] font-bold bg-pink-50 text-slate-800 hover:bg-pink-100 border border-pink-200 transition-all">
                        {{ $link['nama'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif

@endsection
