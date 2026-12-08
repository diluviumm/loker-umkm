@extends('layouts.app')

@section('title', 'Audit Log - Admin LokerUMKM')

@section('content')

<div class="hero-pink-gradient text-slate-900 py-8 border-b border-pink-200/50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <span class="px-4 py-1.5 bg-white/80 text-amber-900 text-xs font-black uppercase tracking-wider rounded-full border-2 border-amber-300 shadow-sm">
            Akuntabilitas Admin
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold mt-2 tracking-tight">Audit Log</h1>
        <p class="text-sm text-slate-700 font-semibold mt-1">Jejak semua aksi sensitif admin: siapa, apa, kapan, target, dan IP. Append-only.</p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-8 mb-12 relative z-20">

    <x-admin-nav active="admin.audit-log" />
    <div class="bg-white rounded-2xl p-5 shadow-lg border border-pink-200/90">

        <form method="GET" action="{{ route('admin.audit-log') }}" class="flex flex-col sm:flex-row gap-2.5 mb-5">
            <input type="text" name="action" value="{{ $action }}" placeholder="Cari aksi (mis: job.approved)..."
                class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none focus:ring-4 focus:ring-pink-100 font-semibold text-slate-800 text-sm">
            <select name="admin" class="px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none font-semibold text-slate-800 text-sm bg-white cursor-pointer">
                <option value="">Semua admin</option>
                @foreach($admins as $admin)
                    <option value="{{ $admin->id }}" {{ $adminId === $admin->id ? 'selected' : '' }}>{{ $admin->name }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ $from }}" aria-label="Dari tanggal"
                class="px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none font-semibold text-slate-800 text-sm">
            <input type="date" name="to" value="{{ $to }}" aria-label="Sampai tanggal"
                class="px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-pink-400 focus:outline-none font-semibold text-slate-800 text-sm">
            <button type="submit" class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-sm transition-all">
                <i class="fa-solid fa-filter mr-1"></i> Filter
            </button>
        </form>

        @if($logs->isEmpty())
            <div class="text-center py-14 text-slate-400">
                <i class="fa-solid fa-list-check text-4xl mb-3 text-pink-200"></i>
                <p class="text-sm font-extrabold text-slate-600">Belum ada aktivitas tercatat.</p>
                <p class="text-xs font-semibold mt-1">Aksi admin (setujui/tolak/premium/verifikasi/KYC/pengaturan) akan muncul di sini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-[10px] uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <th class="py-2.5 pr-3">Waktu</th>
                            <th class="py-2.5 px-3">Admin</th>
                            <th class="py-2.5 px-3">Aksi</th>
                            <th class="py-2.5 px-3">Target</th>
                            <th class="py-2.5 px-3">Meta</th>
                            <th class="py-2.5 pl-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($logs as $log)
                            <tr class="hover:bg-pink-50/40 transition-colors align-top">
                                <td class="py-2.5 pr-3 text-xs font-semibold text-slate-600 whitespace-nowrap">{{ $log->created_at->translatedFormat('d M Y H:i') }}</td>
                                <td class="py-2.5 px-3 text-xs font-bold text-slate-800">{{ $log->admin?->name ?? '—' }}</td>
                                <td class="py-2.5 px-3">
                                    <code class="text-[11px] font-mono font-bold text-amber-900 bg-amber-50 border border-amber-200 rounded-lg px-2 py-0.5">{{ $log->action }}</code>
                                </td>
                                <td class="py-2.5 px-3 text-xs font-semibold text-slate-600">
                                    {{ $log->subject_type ? class_basename($log->subject_type) : '—' }}
                                    @if($log->subject_id)#{{ $log->subject_id }}@endif
                                </td>
                                <td class="py-2.5 px-3 text-[11px] font-mono text-slate-500 max-w-[16rem] truncate" title="{{ $log->meta ? json_encode($log->meta) : '' }}">
                                    {{ $log->meta ? json_encode($log->meta, JSON_UNESCAPED_UNICODE) : '—' }}
                                </td>
                                <td class="py-2.5 pl-3 text-xs font-mono text-slate-500">{{ $log->ip ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>

@endsection
