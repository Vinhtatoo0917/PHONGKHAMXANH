<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmPushService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const TOKEN_URI = 'https://oauth2.googleapis.com/token';

    /**
     * Đọc Service Account JSON từ biến môi trường FIREBASE_CREDENTIALS_JSON (hỗ trợ JSON thuần hoặc Base64).
     */
    private static function loadServiceAccount(): ?array
    {
        $raw = trim((string) env('FIREBASE_CREDENTIALS_JSON', ''));
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $b64 = base64_decode($raw, true);
            if ($b64 !== false) {
                $decoded = json_decode($b64, true);
            }
        }
        if (!is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key']) || empty($decoded['project_id'])) {
            return null;
        }
        return $decoded;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Xin Google OAuth2 Access Token cho FCM HTTP v1 (cache 50 phút).
     */
    private static function getAccessToken(array $sa): ?string
    {
        $cacheKey = 'medicore_fcm_oauth_token_' . md5((string) $sa['client_email']);
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $now = time();
        $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claim = self::base64UrlEncode(json_encode([
            'iss' => $sa['client_email'],
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URI,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));
        $unsigned = $header . '.' . $claim;

        $privateKey = str_replace('\\n', "\n", (string) $sa['private_key']);
        $signature = '';
        if (!@openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            Log::warning('FCM openssl_sign failed');
            return null;
        }

        $jwt = $unsigned . '.' . self::base64UrlEncode($signature);

        try {
            $res = Http::asForm()->timeout(6)->post(self::TOKEN_URI, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);
            if ($res->successful()) {
                $token = (string) ($res->json('access_token') ?? '');
                if ($token !== '') {
                    Cache::put($cacheKey, $token, 3000);
                    return $token;
                }
            }
            Log::warning('FCM OAuth token request failed', ['status' => $res->status(), 'body' => $res->body()]);
        } catch (\Throwable $e) {
            Log::warning('FCM OAuth exception', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Gửi Push Notification (FCM HTTP v1) tới tất cả thiết bị đang đăng nhập của 1 tài khoản.
     */
    public static function sendToAccount(int $maTaiKhoan, string $title, string $body, array $data = []): int
    {
        try {
            $sa = self::loadServiceAccount();
            if (!$sa) {
                return 0;
            }

            $tokens = DB::table('device_tokens')
                ->where('MaTaiKhoan', $maTaiKhoan)
                ->pluck('fcm_token')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (empty($tokens)) {
                return 0;
            }

            $accessToken = self::getAccessToken($sa);
            if (!$accessToken) {
                return 0;
            }

            $endpoint = "https://fcm.googleapis.com/v1/projects/{$sa['project_id']}/messages:send";
            $strData = [];
            foreach ($data as $k => $v) {
                $strData[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
            }

            $sent = 0;
            foreach ($tokens as $fcmToken) {
                $payload = [
                    'message' => [
                        'token' => $fcmToken,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => $strData,
                        'android' => [
                            'priority' => 'HIGH',
                            'notification' => [
                                'channel_id' => 'medicore_high_importance',
                                'sound' => 'default',
                                'default_sound' => true,
                                'default_vibrate_timings' => true,
                                'notification_priority' => 'PRIORITY_MAX',
                            ],
                        ],
                    ],
                ];

                try {
                    $res = Http::withToken($accessToken)
                        ->timeout(4)
                        ->post($endpoint, $payload);

                    if ($res->successful()) {
                        $sent++;
                    } else {
                        $errCode = (string) ($res->json('error.details.0.errorCode') ?? $res->json('error.status') ?? '');
                        if (in_array($errCode, ['UNREGISTERED', 'NOT_FOUND', 'INVALID_ARGUMENT'], true) || $res->status() === 404) {
                            DB::table('device_tokens')->where('fcm_token', $fcmToken)->delete();
                        }
                    }
                } catch (\Throwable $e) {
                    // Không làm gián đoạn luồng chính nếu mạng FCM chập chờn
                }
            }

            return $sent;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public static function isConfigured(): bool
    {
        return self::loadServiceAccount() !== null;
    }
}
