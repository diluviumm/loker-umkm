<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * Aplikasi hanya dijangkau lewat Cloudflare Tunnel (localhost)
     * atau Tailscale, jadi proxy dibatasi ke rentang itu.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies = ['127.0.0.1', '::1', '100.64.0.0/10'];

    /**
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;
}
