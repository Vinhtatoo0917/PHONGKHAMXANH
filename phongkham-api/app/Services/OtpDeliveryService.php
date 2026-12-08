<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OtpDeliveryService implements OtpDeliveryInterface
{
    public function sendSmsOtp(string $phone, string $otp, int $ttlSeconds = 300): array
    {
        $driver = strtolower((string) config('services.otp_sms.driver', ''));
        $apiKey = (string) config('services.otp_sms.api_key', '');
        $endpoint = (string) config('services.otp_sms.endpoint', '');
        $sender = (string) config('services.otp_sms.sender', 'MEDICORE');

        // Trong môi trường local/testing không gọi SMS thật và không ghi OTP ra log
        if (app()->environment('local', 'testing')) {
            return [
                'sent' => true,
                'driver' => 'local_testing',
                'message' => null,
            ];
        }

        // Trong production bắt buộc phải cấu hình nhà cung cấp SMS thực tế
        if (empty($driver) || in_array($driver, ['log', 'array', 'null', 'fake'], true) || empty($apiKey) || empty($endpoint)) {
            return [
                'sent' => false,
                'driver' => $driver ?: 'unconfigured',
                'message' => 'Dịch vụ gửi SMS OTP chưa được cấu hình cho môi trường production (thiếu SMS_DRIVER, SMS_API_KEY hoặc SMS_ENDPOINT).',
            ];
        }

        try {
            $resp = Http::timeout(10)
                ->withToken($apiKey)
                ->post($endpoint, [
                    'to' => $phone,
                    'sender' => $sender,
                    'message' => "Ma OTP xac thuc MediCore cua ban co hieu luc trong " . (int) ceil($ttlSeconds / 60) . " phut: {$otp}",
                ]);

            if ($resp->successful()) {
                return [
                    'sent' => true,
                    'driver' => $driver,
                    'message' => null,
                ];
            }

            return [
                'sent' => false,
                'driver' => $driver,
                'message' => 'Nhà cung cấp SMS từ chối gửi OTP (HTTP ' . $resp->status() . ').',
            ];
        } catch (\Throwable $e) {
            return [
                'sent' => false,
                'driver' => $driver,
                'message' => 'Không thể kết nối tới cổng gửi SMS OTP.',
            ];
        }
    }
}
