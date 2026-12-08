<?php

namespace App\Services;

interface OtpDeliveryInterface
{
    /**
     * Gửi mã OTP qua SMS/ZNS tới số điện thoại.
     * Trả về ['sent' => bool, 'driver' => string, 'message' => ?string]
     */
    public function sendSmsOtp(string $phone, string $otp, int $ttlSeconds = 300): array;
}
