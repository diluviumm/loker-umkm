<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BusinessMember;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * F24: manajemen staf per usaha. Hanya OWNER profil yang bisa menambah /
 * menghapus staf. Staf yang ditambahkan harus sudah terdaftar (email);
 * aksesnya: dashboard, loker, inbox — tanpa aksi destruktif/keuangan.
 */
class MemberController extends Controller
{
    private function ownerProfile(): ?\App\Models\BusinessProfile
    {
        $profile = auth()->user()->businessProfile;

        return $profile && (int) $profile->user_id === (int) auth()->id() ? $profile : null;
    }

    public function index()
    {
        $profile = $this->ownerProfile();

        if (! $profile) {
            abort(403, 'Halaman ini khusus pemilik usaha (owner).');
        }

        $members = $profile->membershipRows()->with('user')->get()
            ->sortByDesc(fn ($m) => $m->isOwner());

        return view('business.members', compact('profile', 'members'));
    }

    public function store(Request $request)
    {
        $profile = $this->ownerProfile();

        if (! $profile) {
            abort(403, 'Halaman ini khusus pemilik usaha (owner).');
        }

        $data = $request->validate([
            'email' => 'required|email|max:255',
        ], [
            'email.required' => 'Email staf wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            return back()->withInput()->withErrors(['email' => 'Email belum terdaftar. Minta mereka membuat akun pemilik usaha dulu, lalu ulangi.']);
        }

        if ($user->isSuperAdmin()) {
            return back()->withInput()->withErrors(['email' => 'Akun admin tidak bisa dijadikan staf usaha.']);
        }

        if ((int) $user->id === (int) $profile->user_id) {
            return back()->withInput()->withErrors(['email' => 'Itu akun owner sendiri.']);
        }

        if ($profile->membershipRows()->where('user_id', $user->id)->exists()) {
            return back()->withInput()->withErrors(['email' => 'User ini sudah menjadi anggota usaha ini.']);
        }

        BusinessMember::create([
            'business_profile_id' => $profile->id,
            'user_id'             => $user->id,
            'role'                => 'staff',
            'accepted_at'         => now(),
        ]);

        return back()->with('success', $user->name . ' kini menjadi staf untuk usaha ini. Dia bisa masuk dengan email/password-nya.');
    }

    public function destroy(BusinessMember $member)
    {
        $profile = $this->ownerProfile();

        if (! $profile || (int) $member->business_profile_id !== (int) $profile->id) {
            abort(403, 'Anda bukan owner usaha ini.');
        }

        if ($member->isOwner()) {
            return back()->with('error', 'Baris owner tidak bisa dihapus.');
        }

        $member->delete();

        return back()->with('success', 'Akses staf dicabut.');
    }
}
