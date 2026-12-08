<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * F33: endpoint kesehatan aplikasi untuk monitoring eksternal
 * (watchdog cron / uptime monitor). Hanya membocorkan info non-sensitif:
 * status, versi runtime, jumlah antrean, dan ruang disk.
 */
class HealthController extends Controller
{
    public function __invoke(Request $request)
    {
        $dbOk = true;

        try {
            DB::select('select 1');
        } catch (\Throwable) {
            $dbOk = false;
        }

        $queuePending = null;

        try {
            if (DB::getSchemaBuilder()->hasTable('jobs')) {
                $queuePending = DB::table('jobs')->count();
            }
        } catch (\Throwable) {
            // diabaikan — field opsional
        }

        $payload = [
            'status'    => $dbOk ? 'ok' : 'degraded',
            'app'       => config('app.name'),
            'env'       => config('app.env'),
            'time'      => now()->toIso8601String(),
            'php'       => PHP_VERSION,
            'laravel'   => app()->version(),
            'database'  => $dbOk ? 'ok' : 'error',
            'queue_pending' => $queuePending,
            'disk_free_mb'  => (int) ( @disk_free_space(base_path()) / 1048576 ),
        ];

        return response()->json($payload, $dbOk ? 200 : 503);
    }
}
