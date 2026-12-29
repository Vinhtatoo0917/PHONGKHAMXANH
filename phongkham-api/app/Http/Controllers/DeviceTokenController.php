<?php

namespace App\Http\Controllers;

use App\Services\FcmPushService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceTokenController extends Controller
{
    /**
     * Lưu hoặc cập nhật FCM token của thiết bị hiện tại (tự chuyển chủ sở hữu nếu đổi tài khoản trên cùng máy).
     * POST /device-tokens
     */
    public function store(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $v = $request->validate([
            'fcm_token' => 'required|string|min:20|max:512',
            'platform' => 'nullable|string|max:20',
            'device_name' => 'nullable|string|max:120',
        ]);

        $now = now();
        DB::table('device_tokens')->updateOrInsert(
            ['fcm_token' => trim($v['fcm_token'])],
            [
                'MaTaiKhoan' => (int) $account->MaTaiKhoan,
                'platform' => strtolower(trim((string) ($v['platform'] ?? 'android'))),
                'device_name' => isset($v['device_name']) ? trim((string) $v['device_name']) : null,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Đã đồng bộ thiết bị nhận thông báo đẩy',
            'fcm_configured' => FcmPushService::isConfigured(),
        ]);
    }

    /**
     * Gỡ FCM token khi người dùng đăng xuất (tránh nhận nhầm thông báo của tài khoản cũ).
     * DELETE /device-tokens
     */
    public function destroy(Request $request)
    {
        $token = trim((string) $request->input('fcm_token', ''));
        if ($token !== '') {
            DB::table('device_tokens')->where('fcm_token', $token)->delete();
        }
        return response()->json(['success' => true, 'message' => 'Đã hủy đăng ký thông báo thiết bị']);
    }

    /**
     * Gửi thử 1 thông báo đẩy tới chính tài khoản đang đăng nhập để kiểm tra FCM.
     * POST /device-tokens/test
     */
    public function testPush(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $tieuDe = (string) $request->input('tieu_de', 'MediCore • Kiểm tra thông báo đẩy');
        $noiDung = (string) $request->input('noi_dung', 'Thông báo đẩy FCM đang hoạt động ổn định trên thiết bị của bạn!');
        $notifId = NotificationService::send((int) $account->MaTaiKhoan, 'thong_bao_chung', $tieuDe, $noiDung, true);

        return response()->json([
            'success' => true,
            'message' => FcmPushService::isConfigured()
                ? 'Đã gửi thông báo thử qua FCM Push'
                : 'Đã lưu thông báo trong hệ thống (chưa cấu hình FIREBASE_CREDENTIALS_JSON trên server để bắn FCM Push)',
            'data' => [
                'thong_bao_id' => $notifId,
                'fcm_configured' => FcmPushService::isConfigured(),
            ],
        ]);
    }
}
