<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use App\Models\OtpCode;
use App\Mail\OtpMail;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => 'user',
            'password' => $data['password'],
            'is_active' => false, // Nonaktif sampai verifikasi
        ]);

        // Generate 6 digit code
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        OtpCode::create([
            'email' => $user->email,
            'code' => $code,
            'type' => 'register',
            'expires_at' => now()->addMinutes(10),
        ]);

        Mail::to($user->email)->send(new OtpMail($code, 'register'));

        return response()->json([
            'message' => 'Registrasi berhasil. Silakan cek email Anda untuk kode verifikasi.',
            'email' => $user->email,
        ]);
    }

    public function verifyRegistration(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $otp = OtpCode::where('email', $data['email'])
            ->where('code', $data['code'])
            ->where('type', 'register')
            ->where('expires_at', '>', now())
            ->first();

        if (! $otp) {
            return response()->json(['message' => 'Kode verifikasi tidak valid atau sudah kadaluarsa.'], 422);
        }

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json(['message' => 'User tidak ditemukan.'], 404);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'is_active' => true,
        ])->save();

        $otp->delete();

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'message' => 'Email berhasil diverifikasi.',
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 422);
        }
        if (! $user->is_active) {
            return response()->json(['message' => 'Akun diblokir.'], 403);
        }
        if (! $user->email_verified_at) {
            return response()->json([
                'message' => 'Email belum diverifikasi. Silakan cek email Anda.',
                'code' => 'NEED_VERIFY',
                'email' => $user->email
            ], 403);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function google(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $client = new \Google_Client(['client_id' => config('services.google.client_id')]);
        $payload = $client->verifyIdToken($data['token']);

        if (! $payload) {
            return response()->json(['message' => 'Token Google tidak valid atau sudah kadaluarsa.'], 422);
        }

        $email = $payload['email'];

        $user = User::where('email', $email)->first();
        if (! $user) {
            return response()->json([
                'message' => 'Akun belum terdaftar. Silakan register dulu.',
                'code' => 'NEED_REGISTER',
            ], 409);
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Akun diblokir.'], 403);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $user]);
    }

    public function googleRegister(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $client = new \Google_Client(['client_id' => config('services.google.client_id')]);
        $payload = $client->verifyIdToken($data['token']);

        if (! $payload) {
            return response()->json(['message' => 'Token Google tidak valid.'], 422);
        }

        $email = $payload['email'];
        $name = $payload['name'] ?? ($payload['given_name'] ?? 'Google User');

        if (User::where('email', $email)->exists()) {
            return response()->json([
                'message' => 'Email sudah terdaftar. Silakan login.',
                'code' => 'ALREADY_REGISTERED',
            ], 409);
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'role' => 'user',
            'password' => Str::random(40),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $token = $user->createToken('api')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $user], 201);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->currentAccessToken()?->delete();
        }

        return response()->json(['message' => 'Berhasil keluar']);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $data['email'])->first();
        
        if (! $user) {
            return response()->json(['message' => 'Email tidak terdaftar.'], 404);
        }

        // Generate 6 digit code
        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        OtpCode::updateOrCreate(
            ['email' => $user->email, 'type' => 'reset'],
            ['code' => $code, 'expires_at' => now()->addMinutes(10)]
        );

        Mail::to($user->email)->send(new OtpMail($code, 'reset'));

        return response()->json([
            'message' => 'Kode reset password telah dikirim ke email Anda.',
        ]);
    }

    public function verifyResetCode(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $otp = OtpCode::where('email', $data['email'])
            ->where('code', $data['code'])
            ->where('type', 'reset')
            ->where('expires_at', '>', now())
            ->first();

        if (! $otp) {
            return response()->json(['message' => 'Kode tidak valid atau sudah kadaluarsa.'], 422);
        }

        // Return a temporary token for resetting
        $tempToken = Str::random(64);
        $otp->update(['code' => $tempToken]); // Reuse column to store temp token

        return response()->json([
            'message' => 'Kode valid. Silakan atur ulang password Anda.',
            'token' => $tempToken,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $otp = OtpCode::where('email', $data['email'])
            ->where('code', $data['token'])
            ->where('type', 'reset')
            ->first();

        if (! $otp) {
            return response()->json(['message' => 'Sesi reset tidak valid.'], 422);
        }

        $user = User::where('email', $data['email'])->first();
        if ($user) {
            if (Hash::check($data['password'], $user->password)) {
                return response()->json(['message' => 'Password baru tidak boleh sama dengan password lama.'], 422);
            }

            $user->forceFill(['password' => $data['password']])->save();
            $otp->delete();
            return response()->json(['message' => 'Password berhasil diubah.']);
        }

        return response()->json(['message' => 'Gagal mengubah password.'], 422);
    }

    public function resendVerification(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json(['message' => 'Email tidak terdaftar.'], 404);
        }

        if ($user->email_verified_at) {
            return response()->json(['message' => 'Email sudah diverifikasi.'], 422);
        }

        $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        OtpCode::updateOrCreate(
            ['email' => $user->email, 'type' => 'register'],
            ['code' => $code, 'expires_at' => now()->addMinutes(10)]
        );

        Mail::to($user->email)->send(new OtpMail($code, 'register'));

        return response()->json(['message' => 'Kode verifikasi baru telah dikirim.']);
    }

    public function verifyEmail(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
        ]);

        $row = DB::table('email_verification_tokens')
            ->where('email', $data['email'])
            ->where('token', $data['token'])
            ->first();

        if (! $row) {
            return response()->json(['message' => 'Token verifikasi tidak valid.'], 422);
        }
        if ($row->expires_at && now()->greaterThan($row->expires_at)) {
            return response()->json(['message' => 'Token verifikasi sudah kadaluarsa.'], 422);
        }

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json(['message' => 'User tidak ditemukan.'], 404);
        }

        $user->forceFill(['email_verified_at' => now()])->save();
        DB::table('email_verification_tokens')->where('id', $row->id)->delete();

        return response()->json(['message' => 'Email berhasil diverifikasi']);
    }

    private function decodeJwtWithoutVerify(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) < 2) {
            return [];
        }
        $payload = $parts[1];
        $payload .= str_repeat('=', (4 - strlen($payload) % 4) % 4);
        $json = base64_decode(strtr($payload, '-_', '+/')) ?: '';
        $data = json_decode($json, true);

        return is_array($data) ? $data : [];
    }
}
