<?php

use App\Http\Controllers\Api\BusinessApiController;
use App\Http\Controllers\Api\JobApiController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — F28
|--------------------------------------------------------------------------
|
| CATATAN SEJARAH: sebelumnya file ini sengaja kosong karena framework
| Laravel 10 punya celah TokenGuard (CVE-2026-114509) yang tidak ditambal
| di 10.x. Sejak upgrade ke Laravel 12.76 (Des 2026), permukaan API dibuka
| kembali dengan design ketat:
|
| - Feed loker PUBLIK: read-only, TANPA nomor WA (privasi sama seperti
|   gating di website), throttle 60/menit.
| - Endpoint usaha: auth:sanctum (token dibuat owner di /usaha/api-token,
|   ability loker:read / lamaran:read), data dibatasi milik usaha token.
| - /api/health: probe monitoring (F33), non-sensitif, throttle 60/menit.
|
*/

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/health', HealthController::class)->name('api.health');
    Route::get('/loker', [JobApiController::class, 'index'])->name('api.jobs.index');
    Route::get('/loker/{slug}', [JobApiController::class, 'show'])->name('api.jobs.show');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [UserApiController::class, 'me'])->name('api.me');

    Route::prefix('usaha')->group(function () {
        Route::get('/loker', [BusinessApiController::class, 'jobs'])->name('api.business.jobs');
        Route::get('/lamaran', [BusinessApiController::class, 'applications'])->name('api.business.applications');
    });
});
