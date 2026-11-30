<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use App\Models\EmailOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    /** Masa berlaku kode (menit). */
    public const TTL_MINUTES = 5;

    /** Jeda minimal sebelum boleh kirim ulang (detik). */
    public const RESEND_COOLDOWN = 60;

    /** Batas salah input sebelum kode hangus. */
    public const MAX_ATTEMPTS = 5;

    /**
     * Buat kode baru (menimpa kode lama untuk email + tujuan yang sama) lalu kirim ke email.
     */
    public function issue(string $email, string $purpose, ?array $payload = null): EmailOtp
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Kirim dulu. Kalau email gagal terkirim, data lama tidak ikut berubah.
        Mail::to($email)->send(new OtpCodeMail($code, $purpose, self::TTL_MINUTES));

        $otp = EmailOtp::updateOrCreate(
            ['email' => $email, 'purpose' => $purpose],
            [
                'code_hash' => Hash::make($code),
                'payload' => $payload,
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
                'last_sent_at' => now(),
            ]
        );

        return $otp;
    }

    /**
     * Kirim ulang kode. Payload lama (data register) tetap dipakai.
     * Mengembalikan sisa detik tunggu jika masih cooldown, 0 jika terkirim.
     */
    public function resend(string $email, string $purpose): ?int
    {
        $otp = $this->find($email, $purpose);

        if (! $otp) {
            return null;
        }

        $wait = $this->secondsUntilResend($otp);
        if ($wait > 0) {
            return $wait;
        }

        $this->issue($email, $purpose, $otp->payload);

        return 0;
    }

    public function secondsUntilResend(EmailOtp $otp): int
    {
        $elapsed = (int) $otp->last_sent_at->diffInSeconds(now(), true);

        return max(0, self::RESEND_COOLDOWN - $elapsed);
    }

    public function find(string $email, string $purpose): ?EmailOtp
    {
        return EmailOtp::where('email', $email)->where('purpose', $purpose)->first();
    }

    /**
     * Cek kode. Mengembalikan [EmailOtp|null, pesan error|null].
     * Kode yang benar langsung dihapus supaya tidak bisa dipakai dua kali.
     *
     * @return array{0: ?EmailOtp, 1: ?string}
     */
    public function verify(string $email, string $purpose, string $code): array
    {
        $otp = $this->find($email, $purpose);

        if (! $otp) {
            return [null, 'Kode OTP tidak ditemukan. Silakan minta kode baru.'];
        }

        if ($otp->expires_at->isPast()) {
            return [null, 'Kode OTP sudah kedaluwarsa. Klik "Kirim ulang kode" untuk mendapatkan kode baru.'];
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            return [null, 'Terlalu banyak percobaan salah. Klik "Kirim ulang kode" untuk mendapatkan kode baru.'];
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            $left = self::MAX_ATTEMPTS - $otp->attempts;

            return [null, $left > 0
                ? "Kode OTP salah. Sisa percobaan: {$left}."
                : 'Kode OTP salah dan sudah hangus. Klik "Kirim ulang kode" untuk mendapatkan kode baru.'];
        }

        $otp->delete();

        return [$otp, null];
    }

    /** a***@mail.ugm.ac.id */
    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).'***@'.$domain;
    }
}
