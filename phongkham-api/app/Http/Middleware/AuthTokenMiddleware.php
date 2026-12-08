<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthTokenMiddleware
{
    /**
     * Xác thực Bearer AccessToken, kiểm tra trạng thái tài khoản,
     * thời hạn token và phân quyền theo VaiTro (MediCore PHẦN 2 & 17.7).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Token không hợp lệ hoặc chưa đăng nhập',
            ], 401);
        }

        $account = DB::table('taikhoan')
            ->where('AccessToken', $token)
            ->first();

        if (!$account) {
            return response()->json([
                'success' => false,
                'message' => 'Token không hợp lệ hoặc đã đăng xuất',
            ], 401);
        }

        if ($account->trangthaihoatdong !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản đã bị khóa',
            ], 403);
        }

        if (!empty($account->token_expires_at) && now()->greaterThan($account->token_expires_at)) {
            return response()->json([
                'success' => false,
                'code' => 'TOKEN_EXPIRED',
                'message' => 'Phiên đăng nhập đã hết hạn, vui lòng làm mới token hoặc đăng nhập lại',
            ], 401);
        }

        if (!empty($roles)) {
            $allowedRoles = array_map(fn ($r) => strtolower(trim($r)), $roles);
            $userRole = strtolower(trim((string) $account->VaiTro));

            if (!in_array($userRole, $allowedRoles, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn không có quyền truy cập chức năng này',
                ], 403);
            }
        }

        $request->attributes->set('auth_account', $account);

        return $next($request);
    }
}
