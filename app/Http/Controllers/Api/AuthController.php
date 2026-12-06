<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['nip' => 'required|string', 'password' => 'required|string']);
        $user = User::where('nip', $data['nip'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'NIP atau kata sandi salah'], 401);
        }

        return ['token' => $user->createToken('mobile')->plainTextToken];
    }
}
