<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // F31: webhook Midtrans dipanggil server-ke-server (signature key
        // diverifikasi manual di PaymentController@webhook).
        'payment/midtrans/webhook',
    ];
}
