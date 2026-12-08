<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * F2: verifikasi email (soft — tidak memblokir fungsi, hanya badge +
 * pengingat di dashboard sampai email diverifikasi).
 */
class EmailVerificationController extends Controller
{
    /** Menerima tautan verifikasi bertanda tangan (signed URL). */
    public function verify(Request $request, int $id, string $hash)
    {
        $user = $request->user();

        abort_unless($user && (int) $user->id === $id, 403);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            abort(403, 'Tautan verifikasi tidak valid.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route($this->dashboardRouteFor($user))
            ->with('success', 'Email berhasil diverifikasi. Terima kasih!');
    }

    /** Kirim ulang email verifikasi (throttle di level route). */
    public function resend(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return back()->with('status', 'Email Anda sudah terverifikasi.');
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', 'Email verifikasi dikirim ulang. Cek kotak masuk Anda.');
    }

    private function dashboardRouteFor($user): string
    {
        return match (true) {
            $user->isSuperAdmin() => 'admin.dashboard',
            $user->isPelamar()    => 'pelamar.dashboard',
            default               => 'business.dashboard',
        };
    }
}
