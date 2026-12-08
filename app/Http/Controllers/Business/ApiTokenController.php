<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * F28: manajemen API token (Sanctum) untuk owner — akses read-only ke
 * data loker/lamaran usaha sendiri dari sistem eksternal.
 */
class ApiTokenController extends Controller
{
    public function index()
    {
        $tokens = auth()->user()->tokens()->latest()->get();

        return view('business.api-tokens', compact('tokens'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
        ], [
            'name.required' => 'Nama token wajib diisi (mis: "ATS Kantor Pusat").',
        ]);

        $token = auth()->user()->createToken($data['name'], ['loker:read', 'lamaran:read']);

        return back()->with('success', 'Token dibuat: ' . $token->plainTextToken . ' — salin sekarang, tidak akan ditampilkan lagi.');
    }

    public function destroy(string $tokenId)
    {
        $token = auth()->user()->tokens()->where('id', $tokenId)->firstOrFail();
        $token->delete();

        return back()->with('success', 'Token dicabut.');
    }
}
