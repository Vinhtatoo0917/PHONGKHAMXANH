<?php

namespace App\Services;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * Gửi email OTP ưu tiên qua HTTPS API (port 443 — không bao giờ bị Render Free chặn SMTP port 587)
 * và tự động fallback về Laravel Mailer (SMTP với timeout 6s) nếu chưa cấu hình HTTPS API.
 */
class OtpMailService
{
    public static function sendOtp(string $toEmail, string $otp, string $subject, string $purposeLabel, Mailable $fallbackMailable): array
    {
        $fromEmail = trim((string) (config('mail.from.address') ?: env('MAIL_FROM_ADDRESS', 'no-reply@medicore.vn')));
        $fromName = trim((string) (config('mail.from.name') ?: env('MAIL_FROM_NAME', 'Bệnh viện Đa khoa MediCore')));
        $html = "<div style=\"font-family:Arial,sans-serif;max-width:520px;margin:auto;padding:20px;border:1px solid #e2e8f0;border-radius:12px\">"
            . "<h2 style=\"color:#0f4c81;margin:0 0 8px\">Bệnh viện Đa khoa MediCore</h2>"
            . "<p style=\"color:#334155;font-size:14px\">Mã OTP <strong>{$purposeLabel}</strong> của bạn là:</p>"
            . "<div style=\"font-size:32px;font-weight:800;letter-spacing:6px;color:#059669;background:#ecfdf5;padding:14px;text-align:center;border-radius:10px;margin:14px 0\">{$otp}</div>"
            . "<p style=\"color:#64748b;font-size:12px\">Mã có hiệu lực trong ít phút. Tuyệt đối không chia sẻ mã này cho bất kỳ ai.</p>"
            . "</div>";

        // 1. Brevo HTTP API (miễn phí 300 email/ngày qua HTTPS port 443)
        $brevoKey = trim((string) env('BREVO_API_KEY', ''));
        if ($brevoKey !== '') {
            try {
                $resp = Http::timeout(8)
                    ->withHeaders([
                        'api-key' => $brevoKey,
                        'Accept' => 'application/json',
                    ])
                    ->post('https://api.brevo.com/v3/smtp/email', [
                        'sender' => ['name' => $fromName, 'email' => $fromEmail],
                        'to' => [['email' => $toEmail]],
                        'subject' => $subject,
                        'htmlContent' => $html,
                    ]);
                if ($resp->successful()) {
                    return ['sent' => true, 'channel' => 'brevo_https', 'error' => null];
                }
            } catch (\Throwable $e) {
                // Fallback tiếp
            }
        }

        // 2. Resend HTTP API (miễn phí 100 email/ngày qua HTTPS port 443)
        $resendKey = trim((string) env('RESEND_API_KEY', ''));
        if ($resendKey !== '') {
            try {
                $resp = Http::timeout(8)
                    ->withToken($resendKey)
                    ->post('https://api.resend.com/emails', [
                        'from' => "{$fromName} <{$fromEmail}>",
                        'to' => [$toEmail],
                        'subject' => $subject,
                        'html' => $html,
                    ]);
                if ($resp->successful()) {
                    return ['sent' => true, 'channel' => 'resend_https', 'error' => null];
                }
            } catch (\Throwable $e) {
                // Fallback tiếp
            }
        }

        // 3. Google Apps Script HTTPS Webhook (miễn phí 100% gửi từ Gmail cá nhân qua HTTPS 443)
        $webhookUrl = trim((string) env('MAIL_WEBHOOK_URL', ''));
        if ($webhookUrl !== '') {
            try {
                $resp = Http::timeout(10)->post($webhookUrl, [
                    'secret' => (string) env('MAIL_WEBHOOK_SECRET', ''),
                    'to' => $toEmail,
                    'subject' => $subject,
                    'html' => $html,
                    'otp' => $otp,
                ]);
                if ($resp->successful() && ($resp->json('ok') === true || $resp->json('success') === true)) {
                    return ['sent' => true, 'channel' => 'gmail_https_script', 'error' => null];
                }
            } catch (\Throwable $e) {
                // Fallback tiếp
            }
        }

        // 4. Fallback Laravel Mailer (SMTP với timeout chặt 6 giây tránh treo 60s trên Render Free)
        try {
            Mail::to($toEmail)->send($fallbackMailable);
            $mailer = strtolower((string) config('mail.default', 'log'));
            return ['sent' => true, 'channel' => $mailer === 'log' ? 'email_log' : 'gmail_smtp', 'error' => null];
        } catch (\Throwable $e) {
            return [
                'sent' => false,
                'channel' => 'smtp_failed',
                'error' => 'Máy chủ Cloud (Render Free) hiện chặn cổng gửi mail SMTP (587). Vui lòng cấu hình BREVO_API_KEY hoặc MAIL_WEBHOOK_URL (HTTPS) để gửi OTP tức thì.',
            ];
        }
    }
}
