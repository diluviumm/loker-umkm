<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * F28: profil token saat ini (/api/me).
 */
class UserApiController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
                'phone_verified' => $user->phone_verified_at !== null,
                'created_at' => $user->created_at,
            ],
        ]);
    }
}
