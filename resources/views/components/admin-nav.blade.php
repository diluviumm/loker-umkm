{{-- Navigasi admin (§3.3: "buat agar lebih enak dicari") — pill row konsisten
     dengan gaya tab yang sudah ada. Dipakai sebagai child pertama container
     konten tiap halaman admin (tanpa wrapper margin agar tidak bertabrakan
     dengan container -mt-8 halaman admin). --}}
@props(['active' => ''])

@php
    $pendingReports = \App\Models\JobReport::where('status', 'baru')->count();
    $pendingReviews = \App\Models\EmployerReview::where('status', 'pending')->count();
    $pendingPremium = \App\Models\JobListing::where('premium_requested', true)
        ->where('is_premium', false)
        ->whereNotNull('bukti_pembayaran')
        ->count();

    $currentRoute = request()->route()?->getName() ?? '';

    $links = [
        ['route' => 'admin.dashboard',        'label' => 'Moderasi',            'icon' => 'fa-clipboard-check', 'match' => 'admin.dashboard',  'badge' => 0],
        ['route' => 'admin.premium',          'label' => 'Premium',             'icon' => 'fa-crown',           'match' => 'admin.premium',    'badge' => $pendingPremium],
        ['route' => 'admin.users',            'label' => 'Pengguna',            'icon' => 'fa-users',           'match' => 'admin.users',      'badge' => 0],
        ['route' => 'admin.applications',     'label' => 'Lamaran',             'icon' => 'fa-paper-plane',     'match' => 'admin.applications', 'badge' => 0],
        ['route' => 'admin.reports.index',    'label' => 'Laporan',             'icon' => 'fa-flag',            'match' => 'admin.reports',    'badge' => $pendingReports],
        ['route' => 'admin.reviews.index',    'label' => 'Ulasan',              'icon' => 'fa-star',            'match' => 'admin.reviews',    'badge' => $pendingReviews],
        ['route' => 'admin.settings.premium', 'label' => 'Pengaturan Premium',  'icon' => 'fa-sliders',         'match' => 'admin.settings',   'badge' => 0],
        ['route' => 'admin.audit-log',        'label' => 'Audit Log',           'icon' => 'fa-list-check',      'match' => 'admin.audit-log',  'badge' => 0],
        ['route' => 'admin.security.index',   'label' => 'Keamanan 2FA',        'icon' => 'fa-shield-halved',   'match' => 'admin.security',   'badge' => 0],
    ];
@endphp

<nav aria-label="Navigasi admin" class="bg-white rounded-2xl border border-pink-200/90 shadow-sm p-2 flex items-center gap-1.5 flex-wrap mb-6">
    @foreach($links as $link)
        @php($isActive = $active === $link['match'] || str_starts_with($currentRoute, $link['match']))
        <a href="{{ route($link['route']) }}"
           @if($isActive) aria-current="page" @endif
           class="px-3 py-2 rounded-xl text-[11px] sm:text-xs font-black whitespace-nowrap transition-all inline-flex items-center gap-1.5 {{ $isActive ? 'bg-slate-900 text-white shadow-md' : 'text-slate-700 hover:bg-pink-50' }}">
            <i class="fa-solid {{ $link['icon'] }} {{ $isActive ? '' : 'text-pink-500' }}"></i>
            {{ $link['label'] }}
            @if($link['badge'] > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black {{ $isActive ? 'bg-white/20 text-white' : 'bg-rose-500 text-white' }}">{{ $link['badge'] }}</span>
            @endif
        </a>
    @endforeach
</nav>
