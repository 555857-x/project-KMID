<?php

namespace App\Http\Controllers;

use App\Models\EmailOtp;
use App\Models\User;
use App\Rules\UgmEmail;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class OtpAuthController extends Controller
{
    /** Batas waktu (menit) mengisi sandi baru setelah OTP reset benar. */
    private const RESET_WINDOW_MINUTES = 10;

    private const SESSION_KEYS = [
        EmailOtp::PURPOSE_REGISTER => 'otp.register_email',
        EmailOtp::PURPOSE_RESET => 'otp.reset_email',
    ];

    public function __construct(private OtpService $otp) {}

    // ---------------------------------------------------------------------
    // REGISTER
    // ---------------------------------------------------------------------

    /**
     * Langkah 1 register: validasi form, simpan data sementara, kirim OTP.
     * Akun BELUM dibuat sampai kode OTP dari email dimasukkan dengan benar.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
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

        $email = Str::lower(trim($validated['email']));

        $sent = $this->sendOrFail($email, EmailOtp::PURPOSE_REGISTER, [
            'name' => $validated['name'],
            'password' => Hash::make($validated['password']),
        ]);

        if (! $sent) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Gagal mengirim kode OTP ke email. Coba lagi beberapa saat lagi.']);
        }

        $request->session()->put(self::SESSION_KEYS[EmailOtp::PURPOSE_REGISTER], $email);

        return redirect()->route('register.otp');
    }

    public function showRegisterOtp(Request $request): View|RedirectResponse
    {
        return $this->otpPage($request, EmailOtp::PURPOSE_REGISTER);
    }

    /**
     * Langkah 2 register: kode benar → akun dibuat, email tercatat terverifikasi, langsung login.
     */
    public function verifyRegister(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_KEYS[EmailOtp::PURPOSE_REGISTER]);
        if (! $email) {
            return redirect()->route('register');
        }

        $code = $this->validatedCode($request);
        [$otp, $error] = $this->otp->verify($email, EmailOtp::PURPOSE_REGISTER, $code);

        if ($error) {
            return back()->withErrors(['code' => $error]);
        }

        // Jaga-jaga: email sempat terdaftar lewat jalur lain (mis. Google) selama menunggu OTP.
        if (User::where('email', $email)->exists()) {
            $request->session()->forget(self::SESSION_KEYS[EmailOtp::PURPOSE_REGISTER]);

            return redirect()->route('login')->withErrors([
                'email' => 'Email ini sudah terdaftar. Silakan masuk menggunakan akun Anda.',
            ]);
        }

        $user = new User;
        $user->forceFill([
            'name' => $otp->payload['name'],
            'email' => $email,
            'password' => $otp->payload['password'], // sudah di-hash, cast "hashed" tidak meng-hash ulang
            'role' => 'pendaftar',
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        $request->session()->forget(self::SESSION_KEYS[EmailOtp::PURPOSE_REGISTER]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('open-recruitment')
            ->with('success', 'Email berhasil diverifikasi. Akun KMID kamu sudah aktif!');
    }

    // ---------------------------------------------------------------------
    // LUPA KATA SANDI
    // ---------------------------------------------------------------------

    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Isi email → kirim OTP jika akunnya ada.
     * Respons selalu sama (ada atau tidak ada akun) supaya orang tidak bisa menebak email terdaftar.
     */
    public function sendForgot(Request $request): RedirectResponse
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

            if ($wait === 0 && ! $this->sendOrFail($email, EmailOtp::PURPOSE_RESET)) {
                return back()->withInput()->withErrors([
                    'email' => 'Gagal mengirim kode OTP ke email. Coba lagi beberapa saat lagi.',
                ]);
            }
        }

        $request->session()->put(self::SESSION_KEYS[EmailOtp::PURPOSE_RESET], $email);
        $request->session()->forget('otp.reset_verified');

        return redirect()->route('password.otp');
    }

    public function showResetOtp(Request $request): View|RedirectResponse
    {
        return $this->otpPage($request, EmailOtp::PURPOSE_RESET);
    }

    public function verifyReset(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_KEYS[EmailOtp::PURPOSE_RESET]);
        if (! $email) {
            return redirect()->route('password.request');
        }

        $code = $this->validatedCode($request);
        [, $error] = $this->otp->verify($email, EmailOtp::PURPOSE_RESET, $code);

        if ($error) {
            return back()->withErrors(['code' => $error]);
        }

        $request->session()->put('otp.reset_verified', [
            'email' => $email,
            'until' => now()->addMinutes(self::RESET_WINDOW_MINUTES)->timestamp,
        ]);

        return redirect()->route('password.reset');
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        if (! $this->resetEmail($request)) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi reset kata sandi berakhir. Silakan ulangi dari awal.']);
        }

        return view('auth.reset-password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $email = $this->resetEmail($request);
        if (! $email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi reset kata sandi berakhir. Silakan ulangi dari awal.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::where('email', $email)->first();
        if ($user) {
            $user->forceFill([
                'password' => $validated['password'],
                'remember_token' => Str::random(60),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        }

        $request->session()->forget([self::SESSION_KEYS[EmailOtp::PURPOSE_RESET], 'otp.reset_verified']);

        return redirect()->route('login')
            ->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }

    // ---------------------------------------------------------------------
    // BERSAMA
    // ---------------------------------------------------------------------

    public function resend(Request $request, string $purpose): RedirectResponse
    {
        abort_unless(isset(self::SESSION_KEYS[$purpose]), 404);

        $email = $request->session()->get(self::SESSION_KEYS[$purpose]);
        $backRoute = $purpose === EmailOtp::PURPOSE_RESET ? 'password.otp' : 'register.otp';

        if (! $email) {
            return redirect()->route($purpose === EmailOtp::PURPOSE_RESET ? 'password.request' : 'register');
        }

        try {
            $wait = $this->otp->resend($email, $purpose);
        } catch (Throwable $e) {
            Log::error('Gagal kirim ulang OTP', ['email' => $email, 'error' => $e->getMessage()]);

            return redirect()->route($backRoute)->withErrors(['code' => 'Gagal mengirim ulang kode. Coba lagi beberapa saat lagi.']);
        }

        if ($wait === null) {
            // Data register sudah tidak ada (mis. sudah dipakai). Untuk reset: tidak ada akun, tetap diam.
            if ($purpose === EmailOtp::PURPOSE_REGISTER) {
                return redirect()->route('register')->withErrors(['email' => 'Data pendaftaran tidak ditemukan. Silakan isi form lagi.']);
            }

            return redirect()->route($backRoute)->with('success', 'Kode baru sudah dikirim jika email terdaftar.');
        }

        if ($wait > 0) {
            return redirect()->route($backRoute)->withErrors(['code' => "Tunggu {$wait} detik sebelum meminta kode baru."]);
        }

        return redirect()->route($backRoute)->with('success', 'Kode OTP baru sudah dikirim ke email kamu.');
    }

    private function otpPage(Request $request, string $purpose): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_KEYS[$purpose]);

        if (! $email) {
            return redirect()->route($purpose === EmailOtp::PURPOSE_RESET ? 'password.request' : 'register');
        }

        $existing = $this->otp->find($email, $purpose);

        return view('auth.otp', [
            'purpose' => $purpose,
            'maskedEmail' => OtpService::maskEmail($email),
            'minutes' => OtpService::TTL_MINUTES,
            'resendWait' => $existing ? $this->otp->secondsUntilResend($existing) : 0,
            'verifyRoute' => $purpose === EmailOtp::PURPOSE_RESET ? route('password.otp.verify') : route('register.otp.verify'),
            'resendRoute' => route('otp.resend', $purpose),
        ]);
    }

    private function validatedCode(Request $request): string
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Masukkan 6 angka kode OTP.',
            'code.digits' => 'Kode OTP harus 6 angka.',
        ]);

        return (string) $request->input('code');
    }

    private function resetEmail(Request $request): ?string
    {
        $state = $request->session()->get('otp.reset_verified');

        if (! is_array($state) || ($state['until'] ?? 0) < now()->timestamp) {
            return null;
        }

        return $state['email'] ?? null;
    }

    private function sendOrFail(string $email, string $purpose, ?array $payload = null): bool
    {
        try {
            $this->otp->issue($email, $purpose, $payload);

            return true;
        } catch (Throwable $e) {
            Log::error('Gagal kirim OTP', ['email' => $email, 'purpose' => $purpose, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
