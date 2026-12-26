<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpRegisterMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $otpCode) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Mã OTP xác thực đăng ký tài khoản - Bệnh viện MediCore');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp_register');
    }

    public function attachments(): array
    {
        return [];
    }
}
