<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmailOtp;
use App\Models\User;
use App\Rules\UgmEmail;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Auth untuk aplikasi mobile. Alurnya sama dengan web (OtpAuthController),
 * tapi tanpa session: email dikirim di body, hasil login berupa token Sanctum.
 */
class AuthController extends Controller
{
    /** Batas waktu (menit) mengisi sandi baru setelah OTP reset benar. */
    private const RESET_WINDOW_MINUTES = 10;

    public function __construct(private OtpService $otp) {}

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', new UgmEmail],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', Str::lower(trim($data['email'])))->first();

        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau kata sandi yang dimasukkan tidak sesuai.',
                'errors' => ['email' => ['Email atau kata sandi yang dimasukkan tidak sesuai.']],
            ], 422);
        }

        if (($user->is_active ?? true) === false) {
            return response()->json(['message' => 'Akun tidak aktif. Hubungi admin KMID.'], 403);
        }

        // Aplikasi mobile hanya untuk pengunjung dan pendaftar. Admin/staff memakai website.
        if (in_array($user->role, ['admin', 'staff'], true)) {
            return response()->json([
                'message' => 'Akun admin/staff hanya bisa masuk lewat website KMID.',
                'errors' => ['email' => ['Akun admin/staff hanya bisa masuk lewat website KMID.']],
            ], 403);
        }

        return response()->json($this->tokenPayload($user, $data['device_name'] ?? 'android'));
    }

    /** Langkah 1 register: validasi, simpan data sementara, kirim OTP. Akun belum dibuat. */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email', new UgmEmail],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk menggunakan akun Anda.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = Str::lower(trim($data['email']));

        if (! $this->send($email, EmailOtp::PURPOSE_REGISTER, [
            'name' => $data['name'],
            'password' => Hash::make($data['password']),
        ])) {
            return response()->json(['message' => 'Gagal mengirim kode OTP ke email. Coba lagi beberapa saat lagi.'], 503);
        }

        return response()->json($this->otpInfo($email, EmailOtp::PURPOSE_REGISTER, 'Kode OTP sudah dikirim ke email kamu.'));
    }

    /** Langkah 2 register: kode benar, akun dibuat, langsung dapat token. */
    public function verifyRegister(Request $request): JsonResponse
    {
        $data = $this->validateCode($request);
        $email = Str::lower(trim($data['email']));

        [$otp, $error] = $this->otp->verify($email, EmailOtp::PURPOSE_REGISTER, $data['code']);
        if ($error) {
            return $this->codeError($error);
        }

        if (User::where('email', $email)->exists()) {
            return response()->json([
                'message' => 'Email ini sudah terdaftar. Silakan masuk menggunakan akun Anda.',
                'errors' => ['email' => ['Email ini sudah terdaftar. Silakan masuk menggunakan akun Anda.']],
            ], 422);
        }

        $user = new User;
        $user->forceFill([
            'name' => $otp->payload['name'],
            'email' => $email,
            'password' => $otp->payload['password'], // sudah di-hash
            'role' => 'pendaftar',
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        return response()->json($this->tokenPayload($user, 'android') + [
            'message' => 'Email berhasil diverifikasi. Akun KMID kamu sudah aktif!',
        ], 201);
    }

    /** Lupa sandi langkah 1. Respons selalu sama supaya email terdaftar tidak bisa ditebak. */
    public function forgot(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim($request->input('email')));
        $user = User::where('email', $email)->first();

        if ($user && ($user->is_active ?? true)) {
            $existing = $this->otp->find($email, EmailOtp::PURPOSE_RESET);
            $wait = $existing ? $this->otp->secondsUntilResend($existing) : 0;

            if ($wait === 0 && ! $this->send($email, EmailOtp::PURPOSE_RESET)) {
                return response()->json(['message' => 'Gagal mengirim kode OTP ke email. Coba lagi beberapa saat lagi.'], 503);
            }
        }

        return response()->json($this->otpInfo($email, EmailOtp::PURPOSE_RESET, 'Jika email terdaftar, kode OTP sudah dikirim.'));
    }

    /** Lupa sandi langkah 2: kode benar, dapat reset_token (berlaku 10 menit). */
    public function verifyForgot(Request $request): JsonResponse
    {
        $data = $this->validateCode($request);
        $email = Str::lower(trim($data['email']));

        [, $error] = $this->otp->verify($email, EmailOtp::PURPOSE_RESET, $data['code']);
        if ($error) {
            return $this->codeError($error);
        }

        $token = Str::random(64);
        Cache::put('api_reset:'.hash('sha256', $token), $email, now()->addMinutes(self::RESET_WINDOW_MINUTES));

        return response()->json([
            'message' => 'Kode benar. Silakan buat kata sandi baru.',
            'reset_token' => $token,
            'expires_in_minutes' => self::RESET_WINDOW_MINUTES,
        ]);
    }

    /** Lupa sandi langkah 3: simpan sandi baru. */
    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reset_token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $key = 'api_reset:'.hash('sha256', $data['reset_token']);
        $email = Cache::pull($key);

        if (! $email) {
            return response()->json(['message' => 'Sesi reset kata sandi berakhir. Silakan ulangi dari awal.'], 410);
        }

        $user = User::where('email', $email)->first();
        if ($user) {
            $user->forceFill([
                'password' => $data['password'],
                'remember_token' => Str::random(60),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
            // Keluarkan semua perangkat yang masih login dengan sandi lama.
            $user->tokens()->delete();
        }

        return response()->json(['message' => 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.']);
    }

    public function resend(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'purpose' => ['required', 'in:register,reset'],
        ]);
        $email = Str::lower(trim($data['email']));

        try {
            $wait = $this->otp->resend($email, $data['purpose']);
        } catch (Throwable $e) {
            Log::error('Gagal kirim ulang OTP (API)', ['email' => $email, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Gagal mengirim ulang kode. Coba lagi beberapa saat lagi.'], 503);
        }

        if ($wait === null) {
            if ($data['purpose'] === EmailOtp::PURPOSE_REGISTER) {
                return response()->json(['message' => 'Data pendaftaran tidak ditemukan. Silakan isi form lagi.'], 404);
            }

            return response()->json(['message' => 'Kode baru sudah dikirim jika email terdaftar.', 'resend_wait' => OtpService::RESEND_COOLDOWN]);
        }

        if ($wait > 0) {
            return response()->json(['message' => "Tunggu {$wait} detik sebelum meminta kode baru.", 'resend_wait' => $wait], 429);
        }

        return response()->json(['message' => 'Kode OTP baru sudah dikirim ke email kamu.', 'resend_wait' => OtpService::RESEND_COOLDOWN]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userData($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Anda telah berhasil keluar.']);
    }

    // ------------------------------------------------------------------

    private function tokenPayload(User $user, string $device): array
    {
        return [
            'token' => $user->createToken($device)->plainTextToken,
            'token_type' => 'Bearer',
            'user' => $this->userData($user),
        ];
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role ?? 'pendaftar',
        ];
    }

    private function otpInfo(string $email, string $purpose, string $message): array
    {
        $existing = $this->otp->find($email, $purpose);

        return [
            'message' => $message,
            'email' => $email,
            'masked_email' => OtpService::maskEmail($email),
            'ttl_minutes' => OtpService::TTL_MINUTES,
            'resend_wait' => $existing ? $this->otp->secondsUntilResend($existing) : OtpService::RESEND_COOLDOWN,
        ];
    }

    private function validateCode(Request $request): array
    {
        return $request->validate([
            'email' => ['required', 'string', 'email'],
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Masukkan 6 angka kode OTP.',
            'code.digits' => 'Kode OTP harus 6 angka.',
        ]);
    }

    private function codeError(string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'errors' => ['code' => [$message]]], 422);
    }

    private function send(string $email, string $purpose, ?array $payload = null): bool
    {
        try {
            $this->otp->issue($email, $purpose, $payload);

            return true;
        } catch (Throwable $e) {
            Log::error('Gagal kirim OTP (API)', ['email' => $email, 'purpose' => $purpose, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
