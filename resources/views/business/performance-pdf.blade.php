<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Performa — {{ $job->posisi }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #334155; font-size: 12px; }
        h1 { color: #be185d; font-size: 20px; margin: 0 0 4px; }
        h2 { color: #0f172a; font-size: 14px; margin: 18px 0 8px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; }
        .meta { color: #64748b; font-size: 11px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th { text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: .05em; color: #64748b; border-bottom: 2px solid #fbcfe8; padding: 6px 8px; }
        td { padding: 5px 8px; border-bottom: 1px solid #f1f5f9; font-size: 11px; }
        .num { text-align: right; font-weight: 700; }
        .cards { display: table; width: 100%; margin: 10px 0; }
        .card { display: table-cell; width: 25%; background: #fdf2f8; border: 1px solid #fbcfe8; border-radius: 10px; padding: 10px; text-align: center; }
        .card .label { font-size: 9px; text-transform: uppercase; letter-spacing: .06em; color: #be185d; font-weight: 800; }
        .card .value { font-size: 18px; font-weight: 800; color: #0f172a; margin-top: 2px; }
        .footer { margin-top: 24px; font-size: 10px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
    <h1>Laporan Performa Loker</h1>
    <div class="meta">
        {{ $job->posisi }} — {{ $job->nama_usaha }} ({{ $job->lokasi }}) · Dicetak {{ now()->translatedFormat('d F Y H:i') }} WITA · Periode 30 hari
    </div>

    <div class="cards">
        <div class="card"><div class="label">Dilihat</div><div class="value">{{ number_format($totals['views']) }}</div></div>
        <div class="card"><div class="label">Klik WA</div><div class="value">{{ number_format($totals['clicks']) }}</div></div>
        <div class="card"><div class="label">Lamaran</div><div class="value">{{ number_format($totals['applications']) }}</div></div>
        <div class="card"><div class="label">CTR</div><div class="value">{{ $totals['ctr'] }}%</div></div>
    </div>

    <h2>Status Lamaran</h2>
    <table>
        <tr><th>Status</th><th class="num">Jumlah</th></tr>
        @forelse($byStatus as $status => $total)
            <tr><td>{{ ucfirst($status) }}</td><td class="num">{{ $total }}</td></tr>
        @empty
            <tr><td colspan="2">Belum ada lamaran.</td></tr>
        @endforelse
    </table>

    <h2>Rincian Harian (30 hari)</h2>
    <table>
        <tr><th>Tanggal</th><th class="num">Dilihat</th><th class="num">Klik WA</th><th class="num">Lamaran</th></tr>
        @foreach(array_reverse($daily) as $day)
            <tr>
                <td>{{ $day['date'] }}</td>
                <td class="num">{{ $day['views'] }}</td>
                <td class="num">{{ $day['clicks'] }}</td>
                <td class="num">{{ $day['applications'] }}</td>
            </tr>
        @endforeach
    </table>

    <div class="footer">Info Loker UMKM — Portal Kerja UMKM Kalimantan Timur · dokumen internal employer</div>
</body>
</html>
