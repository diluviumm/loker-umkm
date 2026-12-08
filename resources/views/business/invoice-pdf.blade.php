<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #334155; font-size: 12px; }
        .head { border-bottom: 3px solid #ec4899; padding-bottom: 12px; margin-bottom: 18px; }
        h1 { color: #be185d; font-size: 22px; margin: 0; }
        .brand { font-size: 11px; color: #64748b; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: .05em; color: #64748b; border-bottom: 2px solid #fbcfe8; padding: 7px 8px; }
        td { padding: 7px 8px; border-bottom: 1px solid #f1f5f9; font-size: 12px; }
        .num { text-align: right; font-weight: 700; }
        .total-row td { border-top: 2px solid #0f172a; border-bottom: none; font-size: 14px; font-weight: 800; color: #0f172a; }
        .meta { margin-top: 16px; font-size: 11px; color: #475569; }
        .meta strong { color: #0f172a; }
        .status { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 10px; font-weight: 800; text-transform: uppercase; }
        .status-lunas { background: #d1fae5; color: #065f46; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-ditolak, .status-batal { background: #ffe4e6; color: #9f1239; }
        .footer { margin-top: 28px; font-size: 10px; color: #94a3b8; text-align: center; border-top: 1px solid #e2e8f0; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="head">
        <h1>INVOICE PREMIUM</h1>
        <div class="brand">Info Loker UMKM — Portal Kerja UMKM Kalimantan Timur</div>
    </div>

    <table>
        <tr>
            <td><strong>No. Invoice</strong><br>{{ $invoice->invoice_number }}</td>
            <td><strong>Tanggal Terbit</strong><br>{{ $invoice->issued_at?->translatedFormat('d F Y H:i') ?? $invoice->created_at->translatedFormat('d F Y') }} WITA</td>
            <td class="num"><strong>Status</strong><br>
                <span class="status status-{{ $invoice->status }}">{{ $invoice->status }}</span>
            </td>
        </tr>
    </table>

    <table>
        <tr><th>Item</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Jumlah</th></tr>
        <tr>
            <td>
                Loker Premium — <strong>{{ $invoice->job?->posisi ?? 'loker' }}</strong><br>
                <span style="color:#64748b">{{ $invoice->job?->nama_usaha ?? '—' }} · {{ $invoice->job?->lokasi ?? '—' }}</span>
            </td>
            <td class="num">1</td>
            <td class="num">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
            <td class="num">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
        </tr>
        <tr class="total-row">
            <td colspan="3">TOTAL</td>
            <td class="num">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="meta">
        <strong>Pembayaran:</strong> {{ $invoice->bank_info_snapshot ?: 'Transfer ke rekening yang diinformasikan admin' }}<br>
        <strong>Dibayarkan pada:</strong> {{ $invoice->paid_at ? $invoice->paid_at->translatedFormat('d F Y H:i') . ' WITA' : '—' }}<br>
        <strong>Catatan:</strong> Premium aktif setelah admin memverifikasi pembayaran (maks 1×24 jam). Masa tayang 30 hari.
    </div>

    <div class="footer">
        Dokumen ini dibuat otomatis oleh sistem Info Loker UMKM dan sah tanpa tanda tangan tangan. · {{ now()->translatedFormat('d F Y') }}
    </div>
</body>
</html>
