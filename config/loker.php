<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Retensi dokumen sensitif (UU PDP: simpan selama diperlukan)
    |--------------------------------------------------------------------------
    |
    | Dokumen yang dihapus otomatis hanya yang sudah tidak diperlukan lagi:
    | bukti pembayaran loker yang sudah final, identitas pemilik usaha yang
    | sudah lolos moderasi, dan CV pelamar yang tidak diperbarui.
    |
    */

    'premium' => [
        'price'     => (int) env('PREMIUM_PRICE', 50000),
        'bank_info' => env('PREMIUM_BANK_INFO'),
    ],

    'retention' => [
        'days'    => (int) env('DOCUMENT_RETENTION_DAYS', 365),
        'enforce' => (bool) env('DOCUMENT_RETENTION_ENFORCE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Backup terenkripsi (F34) — dipakai loker:verify-backup
    |--------------------------------------------------------------------------
    */

    'backup' => [
        'dir'      => env('LOKER_BACKUP_DIR', '/home/mael/backups/loker'),
        'key_file' => env('LOKER_BACKUP_KEY_FILE', '/home/mael/.loker-backup-key'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Peta (F12) — tile OSM publik; self-host opsional via env
    |--------------------------------------------------------------------------
    */

    'map' => [
        'tile_url'      => env('LOKER_MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution'   => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        'default_zoom'  => 13,
        'default_lat'   => (float) env('LOKER_MAP_DEFAULT_LAT', -0.502),   // Samarinda
        'default_lng'   => (float) env('LOKER_MAP_DEFAULT_LNG', 117.153),
    ],

    /*
    |--------------------------------------------------------------------------
    | Integrasi opsional (gated env — kosong = fitur nonaktif, alur manual
    | tetap jalan). F8 Turnstile + F31 Midtrans.
    |--------------------------------------------------------------------------
    */

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret'   => env('TURNSTILE_SECRET_KEY'),
    ],

    // A5 (feedback 3 pandangan, 9 Des 2026): Web Push VAPID. Kosong = fitur
    // push no-op (notifikasi in-app + WA tetap jalan dari SendJobAlerts).
    'push' => [
        'vapid_public'  => env('VAPID_PUBLIC_KEY'),
        'vapid_private' => env('VAPID_PRIVATE_KEY'),
        'subject'       => env('VAPID_SUBJECT', 'mailto:admin@naygars.site'),
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'production' => (bool) env('MIDTRANS_PRODUCTION', false),
    ],

    'alerts' => [
        'max_jobs_per_search' => (int) env('LOKER_ALERT_MAX_JOBS', 10),
    ],

];
