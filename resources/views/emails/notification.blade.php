<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Info Loker UMKM</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; background-color: #fce7f3; margin: 0; padding: 20px; color: #334155; }
        .container { max-width: 600px; width: 100%; background: #ffffff; margin: 0 auto; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border-top: 6px solid #ec4899; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #be185d; font-size: 24px; margin: 0; }
        .content { line-height: 1.6; font-size: 16px; }
        .btn { display: inline-block; padding: 12px 24px; background-color: #ec4899; color: #ffffff; text-decoration: none; font-weight: bold; border-radius: 8px; margin-top: 20px; }
        .footer { text-align: center; margin-top: 30px; font-size: 12px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Info Loker UMKM</h1>
        </div>
        <div class="content">
            <h2 style="color:#0f172a; font-size:20px; margin-top:0;">{{ $title }}</h2>
            @foreach(($lines ?? []) as $line)
                <p>{{ $line }}</p>
            @endforeach
            @if(!empty($actionUrl))
                <p style="text-align:center;">
                    <a href="{{ $actionUrl }}" class="btn">{{ $actionText ?? 'Buka' }}</a>
                </p>
            @endif
        </div>
        <div class="footer">
            © {{ date('Y') }} Info Loker UMKM — Portal Kerja UMKM Kalimantan Timur.<br>
            Email otomatis, mohon tidak membalas langsung.
        </div>
    </div>
</body>
</html>
