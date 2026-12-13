@extends('layouts.app')

@section('title', 'Dashboard Usaha Saya - ' . ($profile?->nama_usaha ?? 'LokerUMKM'))

@section('content')
<div class="w-full max-w-6xl mx-auto px-4 sm:px-6 py-8">

    {{-- ── Header Selamat Datang ─────────────────────────────────────── --}}
    <div class="mb-6 p-5 bg-gradient-to-r from-pink-600 to-rose-600 rounded-2xl text-white shadow-lg shadow-pink-500/25">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <p class="text-pink-100 font-bold text-sm mb-1">Selamat datang kembali 👋</p>
                <h1 class="text-xl sm:text-2xl font-extrabold">{{ $profile?->nama_usaha ?? auth()->user()->name }}</h1>
                @if($profile?->alamat_usaha)
                    <p class="text-pink-100 font-semibold text-sm mt-1"><i class="fa-solid fa-location-dot mr-1"></i>{{ $profile->alamat_usaha }}</p>
                @endif
            </div>
            <div class="flex gap-3 flex-wrap">
                <a href="{{ route('business.jobs.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-pink-600 font-bold rounded-xl hover:bg-pink-50 transition-all shadow-md text-xs">
                    <i class="fa-solid fa-plus-circle"></i> Pasang Loker Baru
                </a>
                <a href="{{ route('business.applications.index') }}" class="relative inline-flex items-center gap-2 px-4 py-2.5 bg-white text-pink-600 font-bold rounded-xl hover:bg-pink-50 transition-all shadow-md text-xs">
                    <i class="fa-solid fa-inbox"></i> Inbox Pelamar
                    @if(($newApplications ?? 0) > 0)
                        <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-black flex items-center justify-center shadow-sm">{{ $newApplications > 99 ? '99+' : $newApplications }}</span>
                    @endif
                </a>
                <a href="{{ route('business.profile.edit') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white/20 text-white font-bold rounded-xl hover:bg-white/30 transition-all border border-white/40 text-xs">
                    <i class="fa-solid fa-pen-to-square"></i> Edit Profil
                </a>
            </div>
        </div>
    </div>

    {{-- Pintasan tools usaha (F23-F28) --}}
    <div class="mb-6 bg-white rounded-2xl border border-slate-100 shadow-sm p-2.5 flex items-center gap-1.5 overflow-x-auto" aria-label="Navigasi tools usaha">
        <a href="{{ route('business.members.index') }}" class="px-3 py-2 rounded-xl text-[11px] font-black text-slate-700 hover:bg-pink-50 whitespace-nowrap inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-user-group text-pink-500"></i> Staf
        </a>
        <a href="{{ route('business.templates.index') }}" class="px-3 py-2 rounded-xl text-[11px] font-black text-slate-700 hover:bg-pink-50 whitespace-nowrap inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-copy text-pink-500"></i> Template
        </a>
        <a href="{{ route('business.jobs.bulk') }}" class="px-3 py-2 rounded-xl text-[11px] font-black text-slate-700 hover:bg-pink-50 whitespace-nowrap inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-file-csv text-pink-500"></i> Bulk CSV
        </a>
        <a href="{{ route('business.talent.index') }}" class="px-3 py-2 rounded-xl text-[11px] font-black text-slate-700 hover:bg-pink-50 whitespace-nowrap inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-magnifying-glass text-pink-500"></i> Cari Kandidat
        </a>
        <a href="{{ route('business.invoices.index') }}" class="px-3 py-2 rounded-xl text-[11px] font-black text-slate-700 hover:bg-pink-50 whitespace-nowrap inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-receipt text-amber-500"></i> Pembayaran
        </a>
        <a href="{{ route('business.webhooks.index') }}" class="px-3 py-2 rounded-xl text-[11px] font-black text-slate-700 hover:bg-pink-50 whitespace-nowrap inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-plug text-indigo-500"></i> Webhook
        </a>
        <a href="{{ route('business.api-tokens.index') }}" class="px-3 py-2 rounded-xl text-[11px] font-black text-slate-700 hover:bg-pink-50 whitespace-nowrap inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-key text-slate-500"></i> API Token
        </a>
    </div>

    {{-- ── Peringatan Profil Belum Lengkap ──────────────────────────── --}}
    @if(!$profile || !$profile->profil_lengkap)
        <div class="mb-5 p-4 bg-amber-50 border border-amber-300 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center gap-3">
            <div class="w-12 h-12 bg-amber-400 rounded-2xl flex items-center justify-center shrink-0">
                <i class="fa-solid fa-triangle-exclamation text-white text-xl"></i>
            </div>
            <div class="flex-1">
                <p class="font-black text-amber-900 text-sm">Profil usaha belum dilengkapi!</p>
                <p class="text-amber-700 font-semibold text-xs mt-0.5">Lengkapi data usaha Anda terlebih dahulu agar bisa mulai posting loker.</p>
            </div>
            <a href="{{ route('business.profile.edit') }}" class="px-5 py-2.5 bg-amber-400 text-amber-900 font-black rounded-xl hover:bg-amber-500 transition-all text-sm whitespace-nowrap">
                Lengkapi Sekarang →
            </a>
        </div>
    @endif

    {{-- G2 (9 Des): widget "Pelamar Baru" — lamaran menunggu + tautan inbox --}}
    @if(($newApplications ?? 0) > 0)
        <div class="mb-5 bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
            <div class="flex items-center justify-between gap-2 mb-2">
                <h2 class="text-sm font-extrabold text-slate-900"><i class="fa-solid fa-user-plus text-pink-500 mr-1.5"></i>Pelamar Baru</h2>
                <a href="{{ route('business.applications.index', ['status' => 'menunggu']) }}" class="text-[11px] font-bold text-pink-600 hover:underline whitespace-nowrap">Lihat semua →</a>
            </div>
            @foreach($latestApps as $la)
                <div class="flex items-center justify-between gap-3 py-1.5 border-b border-slate-50 last:border-0">
                    <span class="text-xs font-bold text-slate-800 truncate">{{ $la->user?->name ?? 'Pelamar' }}</span>
                    <span class="text-[11px] font-semibold text-slate-500 truncate text-right">{{ $la->job?->posisi ?? '—' }} · {{ $la->created_at->diffForHumans() }}</span>
                </div>
            @endforeach
        </div>
    @endif

    {{-- D21 (9 Des): hint foto usaha — aktivasi logo kartu loker (B3) & profil publik --}}
    @if($profile && ! filled($profile->foto_publik))
        <div class="mb-5 p-4 bg-amber-50 border border-amber-200 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center gap-3">
            <div class="w-12 h-12 bg-amber-100 rounded-2xl flex items-center justify-center shrink-0">
                <i class="fa-solid fa-camera text-amber-500 text-xl"></i>
            </div>
            <div class="flex-1">
                <p class="font-black text-amber-900 text-sm">Belum ada foto usaha</p>
                <p class="text-amber-700 font-semibold text-xs mt-0.5">Unggah foto tempat usaha/produk (dengan consent) — logo akan tampil di kartu loker &amp; halaman profil publik usaha Anda.</p>
            </div>
            <a href="{{ route('business.profile.edit') }}" class="px-5 py-2.5 bg-amber-400 text-amber-900 font-black rounded-xl hover:bg-amber-500 transition-all text-sm whitespace-nowrap">
                Upload Foto →
            </a>
        </div>
    @endif

    {{-- ── Statistik ─────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
        @php
            $statItems = [
                ['label' => 'Total Loker', 'value' => $stats['total'], 'icon' => 'fa-briefcase', 'bg' => 'bg-slate-100', 'fg' => 'text-slate-600'],
                ['label' => 'Aktif', 'value' => $stats['aktif'], 'icon' => 'fa-circle-check', 'bg' => 'bg-emerald-100', 'fg' => 'text-emerald-600'],
                ['label' => 'Menunggu', 'value' => $stats['pending'], 'icon' => 'fa-clock', 'bg' => 'bg-amber-100', 'fg' => 'text-amber-800'],
                ['label' => 'Ditolak', 'value' => $stats['ditolak'], 'icon' => 'fa-circle-xmark', 'bg' => 'bg-rose-100', 'fg' => 'text-rose-600'],
                ['label' => 'Kadaluarsa', 'value' => $stats['kadaluarsa'], 'icon' => 'fa-calendar-xmark', 'bg' => 'bg-slate-100', 'fg' => 'text-slate-500'],
                ['label' => 'Premium', 'value' => $stats['premium'], 'icon' => 'fa-crown', 'bg' => 'bg-orange-100', 'fg' => 'text-orange-500'],
            ];
        @endphp
        @foreach($statItems as $stat)
            <div class="bg-white rounded-xl p-3.5 border border-slate-100 shadow-sm text-center">
                <div class="w-10 h-10 rounded-xl {{ $stat['bg'] }} flex items-center justify-center mx-auto mb-2">
                    <i class="fa-solid {{ $stat['icon'] }} {{ $stat['fg'] }} text-base"></i>
                </div>
                <p class="text-xl font-extrabold text-slate-900">{{ $stat['value'] }}</p>
                <p class="text-xs font-bold text-slate-500 mt-0.5">{{ $stat['label'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- ── Daftar Loker Saya ─────────────────────────────────────────── --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-lg font-black text-slate-900">
                <i class="fa-solid fa-list-check text-pink-500 mr-2"></i> Loker yang Saya Posting
            </h2>
            @if($profile?->profil_lengkap)
                <a href="{{ route('business.jobs.create') }}" class="text-sm font-black text-pink-600 hover:text-pink-700 flex items-center gap-1.5">
                    <i class="fa-solid fa-plus"></i> Tambah Loker
                </a>
            @endif
        </div>

        @if($lokers->isEmpty())
            <div class="text-center py-16 px-6">
                <div class="w-20 h-20 bg-pink-50 rounded-3xl flex items-center justify-center mx-auto mb-4">
                    <i class="fa-solid fa-briefcase text-pink-300 text-3xl"></i>
                </div>
                <p class="text-lg font-black text-slate-700">Belum ada loker yang diposting</p>
                <p class="text-slate-400 font-semibold text-sm mt-1 mb-6">Mulai pasang loker pertama Anda sekarang!</p>
                @if($profile?->profil_lengkap)
                    <a href="{{ route('business.jobs.create') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-pink-600 to-rose-600 text-white font-bold rounded-2xl shadow-lg shadow-pink-500/30 hover:shadow-pink-500/50 transition-all text-sm">
                        <i class="fa-solid fa-plus-circle"></i> Pasang Loker Pertama
                    </a>
                @else
                    <a href="{{ route('business.profile.edit') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-amber-400 text-amber-900 font-black rounded-2xl text-sm">
                        <i class="fa-solid fa-store"></i> Lengkapi Profil Usaha Dulu
                    </a>
                @endif
            </div>
        @else
            <div class="divide-y divide-slate-50">
                @foreach($lokers as $loker)
                    <div class="px-4 py-3.5 hover:bg-pink-50/50 transition-colors">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap mb-1">
                                    <h3 class="font-black text-slate-900 text-sm truncate">{{ $loker->posisi }}</h3>
                                    @if($loker->is_draft)
                                        <span class="px-2 py-0.5 bg-slate-200 text-slate-700 font-bold rounded-full text-[10px] border border-slate-300 flex items-center gap-1">
                                            <i class="fa-solid fa-floppy-disk text-slate-500"></i> Draft
                                        </span>
                                    @endif
                                    @if($loker->is_premium)
                                        <span class="px-2 py-0.5 bg-amber-100 text-amber-700 font-bold rounded-full text-[10px] border border-amber-200 flex items-center gap-1">
                                            <i class="fa-solid fa-crown text-amber-500"></i> Premium aktif
                                        </span>
                                    @elseif($loker->premium_requested)
                                        <span class="px-2 py-0.5 bg-amber-50 text-amber-700 font-bold rounded-full text-[10px] border border-amber-200 flex items-center gap-1">
                                            <i class="fa-solid fa-hourglass-half text-amber-500"></i> Pengajuan premium
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-3 text-xs text-slate-500 font-semibold flex-wrap">
                                    <span><i class="fa-solid fa-tag text-pink-400 mr-1"></i>{{ $loker->category?->nama ?? '-' }}</span>
                                    <span><i class="fa-solid fa-location-dot text-pink-400 mr-1"></i>{{ $loker->lokasi }}</span>
                                    <span><i class="fa-solid fa-calendar text-pink-400 mr-1"></i>{{ $loker->created_at->diffForHumans() }}</span>
                                    @if($loker->expires_at && $loker->status === 'aktif')
                                        <span class="text-amber-800"><i class="fa-solid fa-hourglass-half mr-1"></i>Berakhir {{ $loker->expires_at->translatedFormat('d M Y') }}</span>
                                    @endif
                                    <span class="text-blue-700"><i class="fa-solid fa-eye mr-1"></i>{{ $loker->views_count }} dilihat</span>
                                    <span class="text-emerald-700"><i class="fa-brands fa-whatsapp mr-1"></i>{{ $loker->clicks_count }} klik WA</span>
                                    <a href="{{ route('business.applications.index', ['job' => $loker->id]) }}" class="text-pink-700 hover:text-pink-900 font-bold"><i class="fa-solid fa-user-group mr-1"></i>{{ $loker->applications_count }} pelamar</a>
                                    <span class="text-violet-700"><i class="fa-solid fa-chair mr-1"></i>{{ max(0, ($loker->slots ?? 1) - $loker->accepted_count) }}/{{ $loker->slots ?? 1 }} slot</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                {{-- Status Badge --}}
                                @php
                                    $statusConfig = [
                                        'aktif'      => ['bg-emerald-100 text-emerald-700 border-emerald-200', 'fa-circle-check', 'Aktif'],
                                        'pending'    => ['bg-amber-100 text-amber-700 border-amber-200', 'fa-clock', 'Menunggu Review'],
                                        'ditolak'    => ['bg-rose-100 text-rose-700 border-rose-200', 'fa-circle-xmark', 'Ditolak'],
                                        'kadaluarsa' => ['bg-slate-100 text-slate-600 border-slate-200', 'fa-calendar-xmark', 'Kadaluarsa'],
                                    ];
                                    [$badgeClass, $badgeIcon, $badgeLabel] = $loker->is_draft
                                        ? ['bg-slate-100 text-slate-500 border-slate-200', 'fa-floppy-disk', 'Draft']
                                        : ($statusConfig[$loker->status] ?? ['bg-slate-100 text-slate-600 border-slate-200', 'fa-circle', $loker->status]);
                                @endphp
                                <span class="px-3 py-1.5 {{ $badgeClass }} font-black rounded-xl text-xs border flex items-center gap-1.5">
                                    <i class="fa-solid {{ $badgeIcon }}"></i> {{ $badgeLabel }}
                                </span>

                                {{-- F29: laporan performa --}}
                                <a href="{{ route('business.jobs.performance', $loker) }}" title="Laporan performa" aria-label="Laporan performa loker" class="px-3.5 py-2.5 bg-sky-50 text-sky-600 font-black rounded-xl text-xs border border-sky-200 hover:bg-sky-100 transition-colors">
                                    <i class="fa-solid fa-chart-line"></i>
                                </a>

                                {{-- F25: clone loker --}}
                                <a href="{{ route('business.jobs.create', ['clone' => $loker->id]) }}" title="Clone loker (pasang salinan)" aria-label="Clone loker" class="px-3.5 py-2.5 bg-indigo-50 text-indigo-600 font-black rounded-xl text-xs border border-indigo-200 hover:bg-indigo-100 transition-colors">
                                    <i class="fa-solid fa-clone"></i>
                                </a>

                                {{-- Aksi --}}
                                @if($loker->is_draft)
                                    <form action="{{ route('business.jobs.submit-draft', $loker) }}" method="POST" class="inline-block" data-confirm="Ajukan draft ini untuk review admin?">
                                        @csrf
                                        <button type="submit" title="Ajukan review" aria-label="Ajukan draft untuk review" class="px-3.5 py-2.5 bg-emerald-50 text-emerald-600 font-black rounded-xl text-xs border border-emerald-200 hover:bg-emerald-100 transition-colors">
                                            <i class="fa-solid fa-paper-plane"></i> Ajukan
                                        </button>
                                    </form>
                                @endif
                                @if(in_array($loker->status, ['pending', 'aktif', 'ditolak'], true))
                                    <a href="{{ route('business.jobs.edit', $loker) }}" title="Edit Loker" aria-label="Edit loker" class="px-3.5 py-2.5 bg-slate-50 text-slate-700 font-black rounded-xl text-xs border border-slate-200 hover:bg-slate-100 transition-colors">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                @endif
                                @if($loker->status === 'aktif')
                                    <a href="{{ route('jobs.show', $loker->slug) }}" target="_blank" title="Lihat Loker" aria-label="Lihat loker" class="px-3.5 py-2.5 bg-blue-50 text-blue-600 font-black rounded-xl text-xs border border-blue-200 hover:bg-blue-100 transition-colors">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <form action="{{ route('business.jobs.close', $loker) }}" method="POST" class="inline-block" data-confirm="Tandai loker ini sebagai sudah terisi/tutup?">
                                        @csrf
                                        <button type="submit" title="Tutup Loker" aria-label="Tutup loker" class="px-3.5 py-2.5 bg-slate-50 text-slate-600 font-black rounded-xl text-xs border border-slate-200 hover:bg-slate-100 transition-colors">
                                            <i class="fa-solid fa-lock"></i>
                                        </button>
                                    </form>
                                @endif
                                @if($loker->status === 'kadaluarsa')
                                    <form action="{{ route('business.jobs.renew', $loker) }}" method="POST" class="inline-block" data-confirm="Ajukan perpanjangan tayang loker ini?">
                                        @csrf
                                        <button type="submit" title="Perpanjang" aria-label="Perpanjang loker" class="px-3.5 py-2.5 bg-emerald-50 text-emerald-600 font-black rounded-xl text-xs border border-emerald-200 hover:bg-emerald-100 transition-colors">
                                            <i class="fa-solid fa-rotate-right"></i> Perpanjang
                                        </button>
                                    </form>
                                @endif
                                @if($loker->status === 'aktif' && ! $loker->is_premium && ! $loker->premium_requested)
                                    <details class="relative">
                                        <summary class="px-3.5 py-2.5 bg-amber-50 text-amber-700 font-black rounded-xl text-xs border border-amber-300 hover:bg-amber-100 transition-colors cursor-pointer list-none inline-flex items-center gap-1.5">
                                            <i class="fa-solid fa-crown text-amber-500"></i> Ajukan Premium
                                        </summary>
                                        <form action="{{ route('business.jobs.premium.request', $loker) }}" method="POST" enctype="multipart/form-data" class="absolute right-0 bottom-full mb-2 w-72 bg-white p-4 rounded-2xl border border-amber-300 shadow-xl z-20">
                                            @csrf
                                            <p class="text-xs font-bold text-amber-900 mb-1">Premium — Rp {{ number_format(config('loker.premium.price'), 0, ',', '.') }}</p>
                                            @if(config('loker.premium.bank_info'))
                                                <p class="text-[11px] text-slate-600 font-semibold mb-2">Transfer ke <strong>{{ config('loker.premium.bank_info') }}</strong>, lalu unggah bukti.</p>
                                            @else
                                                <p class="text-[11px] text-slate-600 font-semibold mb-2">Hubungi admin untuk info pembayaran, lalu unggah bukti transfer.</p>
                                            @endif
                                            <input type="file" name="bukti_pembayaran" accept="image/jpeg,image/png,image/webp" required class="block w-full text-xs font-semibold text-slate-700 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-amber-100 file:text-amber-900 file:font-bold">
                                            @error('bukti_pembayaran')<p class="text-rose-600 text-[11px] font-bold mt-1">{{ $message }}</p>@enderror
                                            <button type="submit" class="mt-2.5 w-full py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 font-black rounded-xl text-xs transition-colors">Kirim Pengajuan</button>
                                        </form>
                                    </details>
                                @endif
                                @if(in_array($loker->status, ['pending', 'ditolak']))
                                    <form action="{{ route('business.jobs.destroy', $loker) }}" method="POST" class="inline-block" data-confirm="Hapus loker ini?">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Hapus" aria-label="Hapus loker" class="px-3.5 py-2.5 bg-rose-50 text-rose-600 font-black rounded-xl text-xs border border-rose-200 hover:bg-rose-100 transition-colors">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="px-5 py-4 border-t border-slate-100">
                {{ $lokers->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
