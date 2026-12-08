<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * F4: gerbang 2FA admin. Setelah login password, admin yang sudah mengaktif
 * TOTP WAJIB melewati /admin/2fa (kode atau backup code) sebelum bisa membuka
 * route admin mana pun. Session flag terikat id user (logout → hilang).
 */
class EnsureAdmin2FA
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isSuperAdmin() && $user->hasTotp()) {
            $verifiedFor = $request->session()->get('admin_2fa_verified_for');

            if ((int) $verifiedFor !== (int) $user->id) {
                return redirect()->route('admin.2fa.challenge');
            }
        }

        return $next($request);
    }
}
