<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * F1: lupa password / reset password (alur standar Laravel broker).
 * Email terkirim via SMTP yang dikonfigurasi admin (sebelumnya MAIL_MAILER=log).
 */
class PasswordResetController extends Controller
{
    public function linkForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request, PasswordBroker $brokers)
    {
        $data = $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
        ]);

        $status = $brokers->sendResetLink($data);

        // Pesan generik: tidak membocorkan apakah email terdaftar.
        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', 'Jika email terdaftar, tautan reset sudah dikirim. Cek kotak masuk (dan folder spam) Anda.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Tautan reset belum bisa dikirim (layanan email belum dikonfigurasi atau email ditolak). Coba lagi sebentar.']);
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function reset(Request $request, PasswordBroker $brokers)
    {
        $data = $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => 'required|min:8|confirmed',
        ], [
            'email.required'    => 'Email wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min'      => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        // Laravel 12: broker::reset WAJIB callback pembaruan password.
        $status = $brokers->reset(
            $request->only('email', 'token', 'password', 'password_confirmation'),
            function ($user, $password) {
                $user->forceFill([
                    'password'      => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Password berhasil diperbarui. Silakan masuk dengan password baru.');
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru ya.']);
    }
}
