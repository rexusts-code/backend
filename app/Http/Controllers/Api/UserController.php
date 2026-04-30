<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function updateMe(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'avatar' => ['sometimes', 'nullable', 'string'],
        ]);

        $user->fill($data)->save();

        return response()->json($user);
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json(['message' => 'Password lama salah.'], 422);
        }

        $user->forceFill(['password' => $data['password']])->save();

        return response()->json(['message' => 'OK']);
    }

    public function deleteAccount(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Berhasil dihapus']);
    }
}
