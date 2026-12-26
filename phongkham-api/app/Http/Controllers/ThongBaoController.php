<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ThongBaoController extends Controller
{
    public function index(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $limit = max(1, min(60, (int) $request->query('limit', 60)));

        $items = DB::table('thong_bao')
            ->where('ma_tai_khoan', $account->MaTaiKhoan)
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $unreadCount = (int) DB::table('thong_bao')
            ->where('ma_tai_khoan', $account->MaTaiKhoan)
            ->where('trang_thai', '!=', 'da_doc')
            ->count();

        return response()->json([
            'success' => true,
            'unread_count' => $unreadCount,
            'data' => $items,
        ]);
    }

    public function markRead(Request $request, $id)
    {
        $account = $request->attributes->get('auth_account');
        $exists = DB::table('thong_bao')
            ->where('id', $id)
            ->where('ma_tai_khoan', $account->MaTaiKhoan)
            ->first();

        if (!$exists) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông báo'], 404);
        }

        if ($exists->trang_thai !== 'da_doc') {
            DB::table('thong_bao')
                ->where('id', $id)
                ->where('ma_tai_khoan', $account->MaTaiKhoan)
                ->update([
                    'trang_thai' => 'da_doc',
                    'da_doc_luc' => now(),
                ]);
        }

        return response()->json(['success' => true, 'message' => 'Đã đánh dấu đã đọc']);
    }

    public function destroy(Request $request, $id)
    {
        $account = $request->attributes->get('auth_account');
        $deleted = DB::table('thong_bao')
            ->where('id', $id)
            ->where('ma_tai_khoan', $account->MaTaiKhoan)
            ->delete();

        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông báo'], 404);
        }

        return response()->json(['success' => true, 'message' => 'Đã xóa thông báo']);
    }

    public function markAllRead(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $affected = DB::table('thong_bao')
            ->where('ma_tai_khoan', $account->MaTaiKhoan)
            ->where('trang_thai', '!=', 'da_doc')
            ->update([
                'trang_thai' => 'da_doc',
                'da_doc_luc' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => "Đã đánh dấu đã đọc ($affected thông báo)",
            'updated_count' => $affected,
        ]);
    }

    public function getSettings(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $rows = DB::table('cai_dat_thong_bao')
            ->where('ma_tai_khoan', $account->MaTaiKhoan)
            ->get()
            ->keyBy('loai');

        $defaults = [
            ['loai' => 'lich_kham', 'ten' => 'Lịch khám & Nhắc hẹn', 'bat' => true, 'bat_buoc' => false],
            ['loai' => 'can_lam_sang', 'ten' => 'Kết quả xét nghiệm & CĐHA', 'bat' => true, 'bat_buoc' => false],
            ['loai' => 'hoa_don', 'ten' => 'Hóa đơn & Thanh toán', 'bat' => true, 'bat_buoc' => false],
            ['loai' => 'don_thuoc', 'ten' => 'Đơn thuốc & Dược', 'bat' => true, 'bat_buoc' => false],
            ['loai' => 'thong_bao_chung', 'ten' => 'Thông báo chung bệnh viện', 'bat' => true, 'bat_buoc' => false],
            ['loai' => 'cap_cuu', 'ten' => 'Cảnh báo khẩn cấp / SOS', 'bat' => true, 'bat_buoc' => true],
        ];

        $result = array_map(function ($d) use ($rows) {
            if (isset($rows[$d['loai']])) {
                $d['bat'] = (bool) $rows[$d['loai']]->bat;
            }
            return $d;
        }, $defaults);

        return response()->json(['success' => true, 'data' => $result]);
    }

    public function updateSetting(Request $request)
    {
        $validated = $request->validate([
            'loai' => 'required|string|max:50',
            'bat' => 'required|boolean',
        ]);

        if (!$validated['bat'] && in_array($validated['loai'], NotificationService::MANDATORY_TYPES, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể tắt loại thông báo khẩn cấp/bắt buộc',
            ], 422);
        }

        $account = $request->attributes->get('auth_account');
        $existing = DB::table('cai_dat_thong_bao')
            ->where('ma_tai_khoan', $account->MaTaiKhoan)
            ->where('loai', $validated['loai'])
            ->first();

        if ($existing) {
            DB::table('cai_dat_thong_bao')->where('id', $existing->id)->update([
                'bat' => $validated['bat'],
                'updated_at' => now(),
            ]);
        } else {
            DB::table('cai_dat_thong_bao')->insert([
                'ma_tai_khoan' => $account->MaTaiKhoan,
                'loai' => $validated['loai'],
                'bat' => $validated['bat'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Đã cập nhật cài đặt thông báo']);
    }

    public function broadcast(Request $request)
    {
        $validated = $request->validate([
            'tieu_de' => 'required|string|max:255',
            'noi_dung' => 'required|string',
            'ma_tai_khoan' => 'nullable|integer|exists:taikhoan,MaTaiKhoan',
            'vai_tro' => 'nullable|string|max:40',
        ]);

        if (!empty($validated['ma_tai_khoan'])) {
            $targets = [$validated['ma_tai_khoan']];
        } else {
            $query = DB::table('taikhoan')->where('trangthaihoatdong', 'active');
            $role = trim((string) ($validated['vai_tro'] ?? ''));
            if ($role !== '' && $role !== 'all') {
                $query->where('VaiTro', $role);
            }
            $targets = $query->pluck('MaTaiKhoan')->all();
        }

        $sent = 0;
        foreach ($targets as $uid) {
            if (NotificationService::send((int) $uid, 'thong_bao_chung', $validated['tieu_de'], $validated['noi_dung'])) {
                $sent++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Đã phát thông báo tới $sent tài khoản",
            'sent_count' => $sent,
        ]);
    }
}
