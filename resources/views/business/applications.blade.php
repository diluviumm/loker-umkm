@extends('layouts.app')

@section('title', 'Inbox Pelamar - LokerUMKM')

@section('content')
<div class="w-full max-w-6xl mx-auto px-4 sm:px-6 py-8">

    <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('business.dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-pink-600 transition-colors mb-2">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
            </a>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Inbox Pelamar <i class="fa-solid fa-inbox text-pink-500 text-base ml-1"></i></h1>
            <p class="text-xs text-slate-500 font-semibold mt-0.5">Lamaran yang masuk ke loker milik usaha Anda.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl text-xs font-bold text-emerald-800"><i class="fa-solid fa-circle-check mr-1.5"></i>{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs font-bold text-rose-800"><i class="fa-solid fa-circle-exclamation mr-1.5"></i>{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
        @foreach([
            'menunggu' => ['Menunggu', 'text-amber-800 bg-amber-50 border-amber-200', 'fa-clock'],
            'diproses' => ['Diproses', 'text-blue-800 bg-blue-50 border-blue-200', 'fa-spinner'],
            'diterima' => ['Diterima', 'text-emerald-800 bg-emerald-50 border-emerald-200', 'fa-circle-check'],
            'ditolak'  => ['Ditolak', 'text-rose-800 bg-rose-50 border-rose-200', 'fa-circle-xmark'],
        ] as $key => [$label, $cls, $icon])
            <a href="{{ route('business.applications.index', ['status' => $key]) }}" class="rounded-2xl border p-3.5 {{ $cls }} {{ $status === $key ? 'ring-2 ring-pink-400' : '' }} hover:opacity-90 transition-all">
                <div class="flex items-center justify-between"><span class="text-[10px] font-black uppercase tracking-wider">{{ $label }}</span><i class="fa-solid {{ $icon }} text-xs"></i></div>
                <div class="text-2xl font-extrabold mt-1">{{ $stats[$key] }}</div>
            </a>
        @endforeach
    </div>

    @if($status !== '')
        <div class="mb-4"><a href="{{ route('business.applications.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-pink-600"><i class="fa-solid fa-filter-circle-xmark"></i>Hapus filter ({{ $status }})</a></div>
    @endif
    @if($jobId)
        <div class="mb-4"><a href="{{ route('business.applications.index', request()->except('job')) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-pink-600"><i class="fa-solid fa-filter-circle-xmark"></i>Hapus filter loker #{{ $jobId }}</a></div>
    @endif
    {{-- B5 (9 Des): chip filter shortlist --}}
    @if($star ?? false)
        <div class="mb-4"><a href="{{ route('business.applications.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-600 hover:text-amber-700"><i class="fa-solid fa-star"></i> Filter shortlist aktif — klik untuk menampilkan semua lamaran</a></div>
    @else
        <div class="mb-4"><a href="{{ route('business.applications.index', array_filter(['status' => $status !== '' ? $status : null, 'star' => 1])) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-amber-600 transition-colors"><i class="fa-regular fa-star"></i> Tampilkan hanya shortlist (★)</a></div>
    @endif

    <div class="bg-white rounded-2xl border border-pink-200/80 shadow-sm overflow-hidden">
        @if($applications->isEmpty())
            <div class="p-10 text-center">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-pink-50 flex items-center justify-center text-pink-300 text-2xl mb-4"><i class="fa-solid fa-inbox"></i></div>
                <p class="text-sm font-extrabold text-slate-700">Belum ada lamaran.</p>
                <p class="text-xs text-slate-500 font-semibold mt-1">Lamaran pelamar akan tampil di sini.</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($applications as $app)
                    @php
                        $badge = [
                            'menunggu' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'diproses' => 'bg-blue-100 text-blue-800 border-blue-200',
                            'diterima' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'ditolak'  => 'bg-rose-100 text-rose-800 border-rose-200',
                        ][$app->status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                    @endphp
                    <div class="p-4 sm:p-5">
                        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap mb-0.5">
                                    <h2 class="font-black text-slate-900 text-sm">{{ $app->user?->name ?? '(pelamar dihapus)' }}</h2>
                                    @if($app->user)
                                        <a href="{{ route('business.talent.show', $app->user) }}" class="text-[10px] font-bold text-emerald-700 hover:underline"><i class="fa-solid fa-id-card"></i> Profil pelamar</a>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black border {{ $badge }}">{{ ucfirst($app->status) }}</span>
                                </div>
                                <p class="text-xs text-slate-500 font-semibold">
                                    Melamar <strong class="text-pink-700">{{ $app->job?->posisi }}</strong> · {{ $app->job?->nama_usaha }} · {{ $app->created_at->translatedFormat('d M Y H:i') }}
                                </p>
                                @if($app->user?->seekerProfile)
                                    @php
                                        $sp = $app->user->seekerProfile;
                                    @endphp
                                    {{-- F18: data pendukung pelamar (headline, kota, pendidikan, pengalaman, availability, ekspektasi gaji) --}}
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5 text-[10px] font-bold">
                                        @if($sp->headline)
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $sp->headline }}</span>
                                        @endif
                                        @if($sp->city)
                                            <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200"><i class="fa-solid fa-location-dot mr-0.5"></i>{{ $sp->city }}</span>
                                        @endif
                                        @if($sp->pendidikan)
                                            <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200"><i class="fa-solid fa-graduation-cap mr-0.5"></i>{{ $sp->pendidikan }}</span>
                                        @endif
                                        @if($sp->pengalaman_tahun !== null)
                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200"><i class="fa-solid fa-briefcase mr-0.5"></i>{{ $sp->pengalaman_tahun }} thn</span>
                                        @endif
                                        @if($sp->availability)
                                            <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200"><i class="fa-solid fa-clock mr-0.5"></i>{{ ['segera' => 'Siap segera', '1_minggu' => '1 minggu', '1_bulan' => '1 bulan', 'fleksibel' => 'Fleksibel'][$sp->availability] ?? $sp->availability }}</span>
                                        @endif
                                        @if($sp->expected_salary)
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200">Ekspektasi Rp {{ number_format($sp->expected_salary, 0, ',', '.') }}</span>
                                        @endif
                                        @if($sp->portfolio_url)
                                            <a href="{{ $sp->portfolio_url }}" target="_blank" rel="noopener noreferrer" class="px-2 py-0.5 rounded-full bg-pink-50 text-pink-700 border border-pink-200 hover:bg-pink-100 transition-colors"><i class="fa-solid fa-link mr-0.5"></i>Portofolio</a>
                                        @endif
                                    </div>
                                    @if($sp->bio)
                                        <p class="text-[11px] text-slate-500 font-medium mt-1.5 line-clamp-3">{{ $sp->bio }}</p>
                                    @endif
                                @endif
                                @if($app->pesan)
                                    <p class="text-xs text-slate-600 font-medium mt-2 bg-slate-50 rounded-lg px-3 py-2 border border-slate-100 whitespace-pre-line">{{ $app->pesan }}</p>
                                @endif
                                @if($app->cvUrl())
                                    <a href="{{ $app->cvUrl() }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 mt-2 text-xs font-bold text-emerald-700 hover:text-emerald-800">
                                        <i class="fa-solid fa-file-pdf"></i> Lihat CV
                                    </a>
                                @else
                                    <p class="text-[11px] font-semibold text-amber-700 mt-2"><i class="fa-solid fa-triangle-exclamation mr-1"></i>Pelamar tidak melampirkan CV.</p>
                                @endif
                                @if($app->user?->seekerProfile?->portfolio_path)
                                    <a href="{{ route('documents.show', ['path' => $app->user->seekerProfile->portfolio_path]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 mt-2 text-xs font-bold text-purple-700 hover:text-purple-900">
                                        <i class="fa-solid fa-folder-open"></i> Portofolio
                                    </a>
                                @endif
                                @if($app->user?->seekerProfile?->photo_path)
                                    <a href="{{ route('documents.show', ['path' => $app->user->seekerProfile->photo_path]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 mt-2 ml-3 text-xs font-bold text-sky-700 hover:text-sky-900">
                                        <i class="fa-solid fa-image"></i> Foto pelamar
                                    </a>
                                @endif
                            </div>

                            <div class="shrink-0 w-full lg:w-64 space-y-3">
                                {{-- B5 (9 Des): shortlist (bintang) --}}
                                <form action="{{ route('business.applications.star', $app) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-black border transition-all {{ $app->starred ? 'bg-amber-400 border-amber-500 text-amber-950 hover:bg-amber-500 shadow-sm' : 'bg-white border-slate-200 text-slate-500 hover:border-amber-300 hover:text-amber-600' }}" title="{{ $app->starred ? 'Lepas tanda shortlist' : 'Tandai sebagai shortlist' }}">
                                        <i class="fa-solid fa-star{{ $app->starred ? '' : ' text-slate-300' }}"></i> {{ $app->starred ? 'Shortlist' : 'Tandai Shortlist' }}
                                    </button>
                                </form>

                                {{-- B1 (9 Des): balasan cepat via WhatsApp — deep link wa.me, tanpa dependensi gateway --}}
                                @if($app->user?->phone)
                                    @php
                                        $wa = preg_replace('/\D/', '', ltrim((string) $app->user->phone, '+'));
                                        if (str_starts_with($wa, '0')) {
                                            $wa = '62' . substr($wa, 1);
                                        }
                                        $nm = $app->user->name ?? 'Pelamar';
                                        $ps = $app->job?->posisi ?? 'posisi yang dilamar';
                                        $us = $app->job?->nama_usaha ?? 'usaha kami';
                                        $templates = [
                                            ['Terima', 'Halo ' . $nm . ', lamaran Anda untuk ' . $ps . ' di ' . $us . ' sudah kami terima. Kami akan meninjau dan menghubungi Anda. Terima kasih!', 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100'],
                                            ['Proses', 'Halo ' . $nm . ', lamaran Anda untuk ' . $ps . ' sedang kami proses. Mohon menunggu informasi selanjutnya ya.', 'bg-blue-50 border-blue-200 text-blue-700 hover:bg-blue-100'],
                                            ['Interview', 'Halo ' . $nm . ', lamaran Anda untuk ' . $ps . ' di ' . $us . ' kami undang ke tahap interview. Balas pesan ini untuk konfirmasi waktu.', 'bg-amber-50 border-amber-200 text-amber-700 hover:bg-amber-100'],
                                            ['Tidak lanjut', 'Halo ' . $nm . ', terima kasih sudah melamar di ' . $us . '. Mohon maaf, untuk saat ini kami belum bisa melanjutkan lamaran Anda untuk ' . $ps . '. Semoga sukses!', 'bg-white border-rose-300 text-rose-700 hover:bg-rose-50'],
                                        ];
                                    @endphp
                                    <div>
                                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1.5">Balas via WhatsApp</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($templates as [$lbl, $msg, $cls])
                                                <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($msg) }}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1.5 rounded-lg border text-[10px] font-black transition-colors {{ $cls }}"><i class="fa-brands fa-whatsapp mr-1"></i>{{ $lbl }}</a>
                                            @endforeach
                                        </div>
                                        <p class="text-[10px] font-semibold text-slate-500 mt-1.5">Template membuka WhatsApp dengan pesan siap kirim — status lamaran diubah manual lewat form "Ubah status" di bawah.</p>
                                    </div>
                                @endif

                                <form action="{{ route('business.applications.status', $app) }}" method="POST" class="space-y-2">
                                    @csrf
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide">Ubah status</label>
                                    <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-bold text-slate-800 text-xs bg-white">
                                        @foreach(['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $val => $label)
                                            <option value="{{ $val }}" {{ $app->status === $val ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="catatan_employer" maxlength="500" value="{{ $app->catatan_employer }}" placeholder="Catatan untuk pelamar (opsional)"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-xs">
                                    <button type="submit" class="w-full px-3 py-2 bg-gradient-to-r from-pink-600 to-rose-600 text-white font-black rounded-xl text-xs hover:from-pink-700 hover:to-rose-700 transition-all">
                                        <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="p-4 border-t border-slate-100">{{ $applications->links() }}</div>
        @endif
    </div>
</div>
@endsection
