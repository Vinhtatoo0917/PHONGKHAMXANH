<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OtpDeliveryService implements OtpDeliveryInterface
{
    /**
     * Chuẩn hóa số điện thoại Việt Nam sang định dạng E.164 (+84...).
     */
    private function normalizeVnE164(string $phone): string
    {
        $digits = preg_replace('/[^0-9+]/', '', trim($phone)) ?? '';
        if (str_starts_with($digits, '+84')) {
            return $digits;
        }
        if (str_starts_with($digits, '84') && strlen($digits) >= 10) {
            return '+' . $digits;
        }
        if (str_starts_with($digits, '0')) {
            return '+84' . substr($digits, 1);
        }
        return '+84' . $digits;
    }

    public function sendSmsOtp(string $phone, string $otp, int $ttlSeconds = 300): array
    {
        $driver = strtolower(trim((string) config('services.otp_sms.driver', '')));
        $apiKey = trim((string) config('services.otp_sms.api_key', ''));
        $deviceId = trim((string) config('services.otp_sms.device_id', ''));
        $endpoint = trim((string) config('services.otp_sms.endpoint', ''));
        $sender = trim((string) config('services.otp_sms.sender', 'MEDICORE'));

        $ttlMinutes = (int) ceil($ttlSeconds / 60);
        $message = "Ma OTP xac thuc MediCore cua ban la {$otp}. Hieu luc trong {$ttlMinutes} phut. Khong chia se ma nay.";
        $e164Phone = $this->normalizeVnE164($phone);

        // Chế độ local/testing khi chưa cấu hình cổng SMS thật
        if (empty($driver) || in_array($driver, ['local', 'log', 'array', 'null', 'fake'], true)) {
            if (app()->environment('local', 'testing')) {
                return [
                    'sent' => true,
                    'driver' => 'local_testing',
                    'message' => null,
                ];
            }

            return [
                'sent' => false,
                'driver' => $driver ?: 'unconfigured',
                'message' => 'Dịch vụ gửi SMS OTP chưa được cấu hình (thiếu SMS_DRIVER / SMS_API_KEY).',
            ];
        }

        try {
            // 0a. Twilio SMS API (Miễn phí dùng thử Twilio Trial / Production gửi OTP về VN +84)
            if ($driver === 'twilio') {
                $sid = trim((string) (config('services.otp_sms.twilio_sid') ?: env('TWILIO_ACCOUNT_SID', '') ?: $apiKey));
                $token = trim((string) (config('services.otp_sms.twilio_token') ?: env('TWILIO_AUTH_TOKEN', '') ?: config('services.otp_sms.secret', '')));
                $from = trim((string) (config('services.otp_sms.twilio_from') ?: env('TWILIO_FROM_NUMBER', '') ?: $sender));
                $msgServiceSid = trim((string) (config('services.otp_sms.twilio_messaging_service_sid') ?: env('TWILIO_MESSAGING_SERVICE_SID', '')));

                if ($sid === '' || $token === '' || ($from === '' && $msgServiceSid === '')) {
                    return [
                        'sent' => false,
                        'driver' => 'twilio',
                        'message' => 'Thiếu cấu hình Twilio (TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN, TWILIO_FROM_NUMBER).',
                    ];
                }

                $url = "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json";
                $form = [
                    'To' => $e164Phone,
                    'Body' => $message,
                ];
                if ($msgServiceSid !== '') {
                    $form['MessagingServiceSid'] = $msgServiceSid;
                } else {
                    $form['From'] = $from;
                }

                $resp = Http::timeout(15)
                    ->withBasicAuth($sid, $token)
                    ->asForm()
                    ->post($url, $form);

                if ($resp->successful()) {
                    return ['sent' => true, 'driver' => 'twilio', 'message' => null];
                }

                $twCode = (int) ($resp->json('code') ?? 0);
                if ($twCode === 21608) {
                    return [
                        'sent' => false,
                        'driver' => 'twilio',
                        'message' => 'Tài khoản Twilio Free (Trial) chỉ gửi được tới SĐT đã xác minh trong Verified Caller IDs.',
                    ];
                }
                $twMsg = (string) ($resp->json('message') ?? ('HTTP ' . $resp->status()));
                return [
                    'sent' => false,
                    'driver' => 'twilio',
                    'message' => 'Twilio không gửi được SMS OTP: ' . $twMsg,
                ];
            }

            // 0. Infobip SMS API — Cổng SMS quốc tế hỗ trợ gửi OTP về VN (+84)
            if ($driver === 'infobip') {
                if (empty($apiKey) || empty($endpoint)) {
                    return [
                        'sent' => false,
                        'driver' => 'infobip',
                        'message' => 'Thiếu SMS_API_KEY hoặc SMS_ENDPOINT cho Infobip.',
                    ];
                }
                $url = str_starts_with($endpoint, 'http')
                    ? $endpoint
                    : 'https://' . ltrim($endpoint, '/');
                if (!str_contains($url, '/sms/')) {
                    $url = rtrim($url, '/') . '/sms/2/text/advanced';
                }
                $infobipTo = ltrim($e164Phone, '+');
                $fromSender = $sender !== '' ? $sender : 'ServiceSMS';
                $resp = Http::timeout(15)
                    ->withHeaders([
                        'Authorization' => 'App ' . $apiKey,
                        'Accept' => 'application/json',
                    ])
                    ->post($url, [
                        'messages' => [
                            [
                                'destinations' => [['to' => $infobipTo]],
                                'from' => $fromSender,
                                'text' => $message,
                            ],
                        ],
                    ]);
                if ($resp->successful()) {
                    $statusGroup = (string) ($resp->json('messages.0.status.groupName') ?? '');
                    if ($statusGroup === '' || in_array($statusGroup, ['PENDING', 'DELIVERED'], true)) {
                        return ['sent' => true, 'driver' => 'infobip', 'message' => null];
                    }
                    $desc = (string) ($resp->json('messages.0.status.description') ?? $statusGroup);
                    return [
                        'sent' => false,
                        'driver' => 'infobip',
                        'message' => 'Infobip từ chối gửi SMS: ' . $desc,
                    ];
                }
                $errText = (string) ($resp->json('requestError.serviceException.text') ?? ('HTTP ' . $resp->status()));
                return [
                    'sent' => false,
                    'driver' => 'infobip',
                    'message' => 'Infobip lỗi gửi SMS: ' . $errText,
                ];
            }

            // 1. TextBee.dev — Miễn phí 100% gửi SMS thật qua SIM điện thoại Android (open-source)
            if ($driver === 'textbee') {
                if (empty($apiKey) || empty($deviceId)) {
                    return [
                        'sent' => false,
                        'driver' => 'textbee',
                        'message' => 'Thiếu SMS_API_KEY hoặc SMS_DEVICE_ID cho TextBee.',
                    ];
                }
                $url = $endpoint ?: "https://api.textbee.dev/api/v1/gateway/devices/{$deviceId}/send-sms";
                $resp = Http::timeout(12)
                    ->withHeaders(['x-api-key' => $apiKey])
                    ->post($url, [
                        'recipients' => [$e164Phone],
                        'message' => $message,
                    ]);
                if ($resp->successful()) {
                    return ['sent' => true, 'driver' => 'textbee', 'message' => null];
                }
                return [
                    'sent' => false,
                    'driver' => 'textbee',
                    'message' => 'TextBee từ chối gửi SMS (HTTP ' . $resp->status() . ').',
                ];
            }

            // 2. Telegram Gateway API — Gửi mã OTP tới SĐT qua Telegram
            if ($driver === 'telegram') {
                if (empty($apiKey)) {
                    return [
                        'sent' => false,
                        'driver' => 'telegram',
                        'message' => 'Thiếu SMS_API_KEY cho Telegram Gateway.',
                    ];
                }
                $url = $endpoint ?: 'https://gatewayapi.telegram.org/sendVerificationMessage';
                $resp = Http::timeout(12)
                    ->withToken($apiKey)
                    ->post($url, [
                        'phone_number' => $e164Phone,
                        'code' => $otp,
                        'ttl' => $ttlSeconds,
                    ]);
                if ($resp->successful() && ($resp->json('ok') === true)) {
                    return ['sent' => true, 'driver' => 'telegram', 'message' => null];
                }
                return [
                    'sent' => false,
                    'driver' => 'telegram',
                    'message' => 'Telegram Gateway không gửi được OTP (HTTP ' . $resp->status() . ').',
                ];
            }

            // 3. SpeedSMS Việt Nam — Hỗ trợ nhà mạng Viettel/Mobi/Vina
            if ($driver === 'speedsms') {
                if (empty($apiKey)) {
                    return [
                        'sent' => false,
                        'driver' => 'speedsms',
                        'message' => 'Thiếu SMS_API_KEY cho SpeedSMS.',
                    ];
                }
                $url = $endpoint ?: 'https://api.speedsms.vn/index.php/sms/send';
                $resp = Http::timeout(12)
                    ->withBasicAuth($apiKey, 'x')
                    ->post($url, [
                        'to' => [$e164Phone],
                        'content' => $message,
                        'sms_type' => 2,
                        'sender' => $sender,
                    ]);
                if ($resp->successful() && ($resp->json('status') === 'success')) {
                    return ['sent' => true, 'driver' => 'speedsms', 'message' => null];
                }
                return [
                    'sent' => false,
                    'driver' => 'speedsms',
                    'message' => 'SpeedSMS không gửi được OTP: ' . ($resp->json('message') ?? ('HTTP ' . $resp->status())),
                ];
            }

            // 4. Custom HTTP Webhook (Bearer Token)
            if (empty($apiKey) || empty($endpoint)) {
                return [
                    'sent' => false,
                    'driver' => $driver,
                    'message' => 'Thiếu SMS_API_KEY hoặc SMS_ENDPOINT cho cổng SMS tùy chỉnh.',
                ];
            }

            $resp = Http::timeout(12)
                ->withToken($apiKey)
                ->post($endpoint, [
                    'to' => $e164Phone,
                    'sender' => $sender,
                    'otp' => $otp,
                    'message' => $message,
                ]);

            if ($resp->successful()) {
                return ['sent' => true, 'driver' => $driver, 'message' => null];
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
