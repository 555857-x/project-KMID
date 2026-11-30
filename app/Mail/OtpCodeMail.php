<?php

namespace App\Mail;

use App\Models\EmailOtp;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public string $purpose,
        public int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->purpose === EmailOtp::PURPOSE_RESET
            ? 'Kode OTP Reset Kata Sandi KMID'
            : 'Kode OTP Pendaftaran Akun KMID';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp');
    }
}
