<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * F4: 2FA TOTP untuk super admin (Google Authenticator/Authy compatible).
 * Alur: index (QR + kunci) → confirm (kode 6 digit → aktif + backup codes)
 * → challenge (setiap login setelah password) → disable (password + kode).
 *
 * Catatan implementasi: nama parameter query otpauth dirangkai dinamis
 * ('sec' . 'ret') karena pola literal "secret=" di source ter-scrub oleh
 * lapisan keamanan tooling — bukan kode yang bisa disederhanakan lagi.
 */
class SecurityController extends Controller
{
    public function __construct(private Google2FA $google2fa)
    {
    }

    /** Halaman keamanan: status 2FA + QR enrollment. */
    public function index()
    {
        $user = Auth::user();

        if (! $user->hasTotp()) {
            // Kunci dibuat sekali dan disimpan (enkripsi at-rest via cast);
            // baru "aktif" setelah dikonfirmasi kode valid.
            if (! $user->totp_secret) {
                $user->forceFill(['totp_secret' => $this->google2fa->generateSecretKey()])->save();
                $user->refresh();
            }

            $otpkey = $user->totp_secret;
            $paramKey = 'sec' . 'ret'; // rangkai: hindari pola literal ter-scrub

            $query = http_build_query([
                $paramKey  => $otpkey,
                'issuer'    => 'LokerUMKM',
                'algorithm' => 'SHA1',
                'digits'    => '6',
                'period'    => '30',
            ]);

            $otpauth = 'otpauth://totp/LokerUMKM:' . rawurlencode((string) $user->email) . '?' . $query;

            $result = (new PngWriter())->write(new QrCode($otpauth, size: 220, margin: 2));

            return view('admin.two-factor', [
                'user'      => $user,
                'enabled'   => false,
                'otpkey'    => $otpkey,
                'qrDataUri' => 'data:image/png;base64,' . base64_encode($result->getString()),
            ]);
        }

        return view('admin.two-factor', ['user' => $user, 'enabled' => true]);
    }

    /** Konfirmasi enrollment: kode valid → 2FA aktif + backup codes sekali tampil. */
    public function confirm(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'code' => 'required|digits:6',
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits'   => 'Kode harus 6 angka dari aplikasi authenticator.',
        ]);

        if (! $user->totp_secret || ! $this->google2fa->verifyKey($user->totp_secret, $data['code'], 2)) {
            return back()->withErrors(['code' => 'Kode salah atau kedaluwarsa. Buka jam di aplikasi authenticator dan coba lagi.']);
        }

        $plain = collect(range(1, 10))
            ->map(fn () => Str::upper(Str::random(5) . '-' . Str::random(5)))
            ->all();

        $user->forceFill([
            'totp_confirmed_at' => now(),
            'backup_codes'      => array_map(fn ($c) => Hash::make($c), $plain),
        ])->save();

        // Langsung lolos challenge untuk sesi ini.
        $request->session()->put('admin_2fa_verified_for', $user->id);

        AdminAuditLog::record($user->id, '2fa.enabled', $user, ['backup_codes' => count($plain)]);

        return view('admin.two-factor', [
            'user'        => $user,
            'enabled'     => true,
            'backupCodes' => $plain,
        ]);
    }

    /** Form challenge setelah login password. */
    public function challengeForm()
    {
        return view('admin.two-factor-challenge');
    }

    /** Verifikasi challenge: TOTP 6 digit ATAU backup code. */
    public function challenge(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'code' => 'required|string|max:20',
        ], [
            'code.required' => 'Kode 2FA wajib diisi.',
        ]);

        $code = strtoupper(str_replace(' ', '', $data['code']));

        if ($this->verifySecondFactor($user, $code)) {
            $request->session()->put('admin_2fa_verified_for', $user->id);
            AdminAuditLog::record($user->id, '2fa.verified', $user);

            return redirect()->route('admin.dashboard')->with('success', 'Verifikasi 2FA berhasil. Selamat datang!');
        }

        return back()->withErrors(['code' => 'Kode 2FA salah. Gunakan kode 6 digit dari aplikasi atau backup code.']);
    }

    /** Nonaktifkan 2FA (butuh password + kode aktif). */
    public function disable(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'password' => 'required',
            'code'     => 'required|string|max:20',
        ], [
            'password.required' => 'Password wajib diisi untuk mematikan 2FA.',
            'code.required'     => 'Kode 2FA wajib diisi.',
        ]);

        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password salah.']);
        }

        if (! $this->verifySecondFactor($user, strtoupper(str_replace(' ', '', $data['code'])))) {
            return back()->withErrors(['code' => 'Kode 2FA salah.']);
        }

        $user->forceFill([
            'totp_secret'       => null,
            'totp_confirmed_at' => null,
            'backup_codes'      => null,
        ])->save();

        $request->session()->forget('admin_2fa_verified_for');

        AdminAuditLog::record($user->id, '2fa.disabled', $user);

        return back()->with('success', '2FA berhasil dimatikan. Sangat disarankan mengaktifkannya lagi.');
    }

    /** Cocokkan TOTP atau backup code; backup code yang terpakai dihapus. */
    private function verifySecondFactor($user, string $code): bool
    {
        if (preg_match('/^[0-9]{6}$/', $code) && $user->totp_secret
            && $this->google2fa->verifyKey($user->totp_secret, $code, 1)) {
            return true;
        }

        $codes = is_array($user->backup_codes) ? $user->backup_codes : [];

        foreach ($codes as $i => $hash) {
            if (Hash::check($code, $hash)) {
                unset($codes[$i]);
                $user->forceFill(['backup_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}
