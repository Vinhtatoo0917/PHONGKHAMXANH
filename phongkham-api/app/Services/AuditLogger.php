<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    private const SENSITIVE_KEYS = [
        'matkhau',
        'mat_khau',
        'password',
        'accesstoken',
        'access_token',
        'refresh_token',
        'otp_reset_code',
    ];

    /**
     * Ghi nhật ký kiểm toán thao tác dữ liệu y tế (MediCore RULE-01 & 17.7).
     */
    public static function log(
        string $action,
        string $table,
        mixed $recordId = null,
        mixed $oldData = null,
        mixed $newData = null,
        ?Request $request = null
    ): void {
        try {
            $req = $request ?? request();
            $account = $req?->attributes->get('auth_account');

            if (!$account && $req?->bearerToken()) {
                $account = DB::table('taikhoan')
                    ->where('AccessToken', $req->bearerToken())
                    ->first();
            }

            DB::table('audit_log')->insert([
                'ma_tai_khoan' => $account->MaTaiKhoan ?? null,
                'vai_tro' => $account->VaiTro ?? null,
                'hanh_dong' => $action,
                'bang_du_lieu' => $table,
                'ban_ghi_id' => $recordId !== null ? (string) $recordId : null,
                'du_lieu_cu' => $oldData !== null ? json_encode(self::sanitize($oldData), JSON_UNESCAPED_UNICODE) : null,
                'du_lieu_moi' => $newData !== null ? json_encode(self::sanitize($newData), JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => $req?->ip(),
                'user_agent' => $req?->userAgent() ? mb_substr($req->userAgent(), 0, 255) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('AuditLogger failed: ' . $e->getMessage());
        }
    }

    /**
     * Ẩn thông tin nhạy cảm (mật khẩu, token, số thẻ BHYT đầy đủ).
     */
    private static function sanitize(mixed $data): mixed
    {
        if (is_object($data)) {
            $data = (array) $data;
        }

        if (!is_array($data)) {
            return $data;
        }

        $clean = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            if (in_array($lowerKey, self::SENSITIVE_KEYS, true)) {
                $clean[$key] = '***';
                continue;
            }
            if ($lowerKey === 'bhyt' && is_string($value) && strlen($value) > 6) {
                $clean[$key] = substr($value, 0, 3) . str_repeat('*', strlen($value) - 6) . substr($value, -3);
                continue;
            }
            $clean[$key] = is_array($value) || is_object($value) ? self::sanitize($value) : $value;
        }

        return $clean;
    }
}
