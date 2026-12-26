<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class TokenSecurityService
{
    public static function hash(string $raw): string
    {
        return hash('sha256', $raw);
    }

    public static function findAccountByAccessToken(?string $token): ?object
    {
        if (!$token) {
            return null;
        }

        $hashed = self::hash($token);

        return DB::table('taikhoan')
            ->whereIn('AccessToken', [$hashed, $token])
            ->first();
    }

    public static function findAccountByRefreshToken(?string $token): ?object
    {
        if (!$token) {
            return null;
        }

        $hashed = self::hash($token);

        return DB::table('taikhoan')
            ->whereIn('refresh_token', [$hashed, $token])
            ->first();
    }
}
