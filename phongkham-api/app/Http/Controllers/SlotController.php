<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\SlotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SlotController extends Controller
{
    /**
     * Lấy danh sách slot theo lịch làm việc (tự động dọn lock hết hạn & sinh slot nếu chưa có).
     * GET /lich-kham/slots/{maLichLamViec}
     */
    public function listBySchedule(Request $request, $maLichLamViec)
    {
        $llv = DB::table('lichlamviec')->where('MaLichLamViec', $maLichLamViec)->first();
        if (!$llv) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch làm việc'], 404);
        }

        $count = DB::table('slot_kham')->where('MaLichLamViec', $maLichLamViec)->count();
        if ($count === 0) {
            SlotService::generateForSchedule((int) $maLichLamViec);
        }

        SlotService::cleanupExpiredSlots();

        $query = DB::table('slot_kham')
            ->where('MaLichLamViec', $maLichLamViec)
            ->orderBy('gio_bat_dau');

        if ($request->filled('kenh')) {
            $query->where('kenh', $request->string('kenh')->toString());
        }

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách slot khám thành công',
            'data' => $query->get(),
        ]);
    }

    /**
     * Admin sinh slot thủ công cho 1 lịch làm việc.
     * POST /admin/lich-lam-viec/{id}/sinh-slot
     */
    public function generate(Request $request, $id)
    {
        $quotaOnline = $request->filled('quota_online') ? (int) $request->input('quota_online') : null;
        $created = SlotService::generateForSchedule((int) $id, $quotaOnline);

        return response()->json([
            'success' => true,
            'message' => "Đã sinh $created slot khám",
            'created' => $created,
        ]);
    }

    /**
     * Soft-lock slot khám trong 10 phút (MediCore 4.2 & 5.2).
     * POST /lich-kham/slots/{slotId}/lock
     */
    public function lockSlot(Request $request, $slotId)
    {
        SlotService::cleanupExpiredSlots();

        $account = $request->attributes->get('auth_account');
        $accountId = $account->MaTaiKhoan ?? 0;
        $role = strtolower((string) ($account->VaiTro ?? ''));
        $isStaff = in_array($role, ['admin', 'checkin', 'receptionist', 'nhanvien'], true);
        $reqBnId = $request->filled('ma_benh_nhan') ? (int) $request->input('ma_benh_nhan') : null;

        $holderId = null;
        if ($reqBnId && $accountId) {
            $belongs = DB::table('benhnhan')
                ->where('MaBenhNhan', $reqBnId)
                ->where('MaTaiKhoan', $accountId)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->exists();
            if ($belongs || $isStaff) {
                $holderId = $reqBnId;
            } else {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền giữ slot cho hồ sơ bệnh nhân này'], 403);
            }
        }
        if (!$holderId && $accountId) {
            $holderId = DB::table('benhnhan')
                ->where('MaTaiKhoan', $accountId)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->orderByDesc('la_mac_dinh')
                ->value('MaBenhNhan');
        }
        if (!$holderId && $isStaff && $reqBnId) {
            $holderId = $reqBnId;
        }

        if (!$holderId) {
            return response()->json(['success' => false, 'message' => 'Không xác định được bệnh nhân'], 422);
        }

        $result = DB::transaction(function () use ($slotId, $holderId, $isStaff) {
            $slot = DB::table('slot_kham')->where('id', $slotId)->lockForUpdate()->first();
            if (!$slot) {
                return ['status' => 404, 'message' => 'Không tìm thấy slot'];
            }

            // BN-06: Bệnh nhân đặt online không được khóa slot kênh quầy
            if (!$isStaff && ($slot->kenh ?? 'online') !== 'online') {
                return ['status' => 422, 'message' => 'Khung giờ này chỉ dành cho đăng ký trực tiếp tại quầy'];
            }

            if ($slot->trang_thai === 'dang_giu' && (int) $slot->khoa_boi === (int) $holderId) {
                $expiresAt = now()->addMinutes(10);
                DB::table('slot_kham')->where('id', $slotId)->update([
                    'het_han_khoa' => $expiresAt,
                    'updated_at' => now(),
                ]);
                return ['status' => 200, 'slot' => DB::table('slot_kham')->where('id', $slotId)->first()];
            }

            if ($slot->trang_thai !== 'trong') {
                $suggestions = DB::table('slot_kham')
                    ->where('MaLichLamViec', $slot->MaLichLamViec)
                    ->where('trang_thai', 'trong')
                    ->orderBy('gio_bat_dau')
                    ->limit(3)
                    ->get();

                return [
                    'status' => 409,
                    'message' => 'Slot này đã có người giữ hoặc đặt, vui lòng chọn slot khác',
                    'suggestions' => $suggestions,
                ];
            }

            $expiresAt = now()->addMinutes(10);
            DB::table('slot_kham')->where('id', $slotId)->update([
                'trang_thai' => 'dang_giu',
                'khoa_boi' => $holderId,
                'het_han_khoa' => $expiresAt,
                'updated_at' => now(),
            ]);

            return ['status' => 200, 'slot' => DB::table('slot_kham')->where('id', $slotId)->first()];
        });

        if ($result['status'] !== 200) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
                'suggestions' => $result['suggestions'] ?? [],
            ], $result['status']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã giữ slot trong 10 phút',
            'data' => $result['slot'],
        ]);
    }

    /**
     * Hủy giữ slot khám.
     * POST /lich-kham/slots/{slotId}/unlock
     */
    public function unlockSlot(Request $request, $slotId)
    {
        $account = $request->attributes->get('auth_account');
        $accountId = $account->MaTaiKhoan ?? 0;
        $patientIds = $accountId
            ? DB::table('benhnhan')
                ->where('MaTaiKhoan', $accountId)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->pluck('MaBenhNhan')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        $role = strtolower((string) ($account->VaiTro ?? ''));
        $isStaff = in_array($role, ['admin', 'checkin', 'receptionist', 'nhanvien'], true);

        if (!$isStaff && empty($patientIds)) {
            return response()->json(['success' => false, 'message' => 'Không có quyền mở khóa slot'], 403);
        }

        if (!$isStaff) {
            $slotRow = DB::table('slot_kham')
                ->where('id', $slotId)
                ->where('trang_thai', 'dang_giu')
                ->first();
            if ($slotRow && !in_array((int) $slotRow->khoa_boi, $patientIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền mở khóa slot này'], 403);
            }
        }

        $query = DB::table('slot_kham')
            ->where('id', $slotId)
            ->where('trang_thai', 'dang_giu');

        if (!$isStaff) {
            $query->whereIn('khoa_boi', $patientIds);
        }

        $affected = $query->update([
            'trang_thai' => 'trong',
            'khoa_boi' => null,
            'het_han_khoa' => null,
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $affected ? 'Đã giải phóng slot' : 'Không có lock nào được giải phóng',
        ]);
    }

    /**
     * Admin block ca làm việc khi bác sĩ nghỉ đột xuất (MediCore 5.3).
     * POST /admin/lich-lam-viec/{id}/block
     */
    public function blockSchedule(Request $request, $id)
    {
        $validated = $request->validate([
            'ghi_chu' => 'required|string|max:255',
        ]);

        $llv = DB::table('lichlamviec')->where('MaLichLamViec', $id)->first();
        if (!$llv) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch làm việc'], 404);
        }

        $affectedPatients = DB::transaction(function () use ($id, $validated) {
            DB::table('lichlamviec')->where('MaLichLamViec', $id)->update([
                'trang_thai' => 'da_huy',
                'ghi_chu' => $validated['ghi_chu'],
            ]);

            DB::table('slot_kham')
                ->where('MaLichLamViec', $id)
                ->whereIn('trang_thai', ['trong', 'dang_giu', 'da_dat'])
                ->update([
                    'trang_thai' => 'bi_khoa',
                    'khoa_boi' => null,
                    'het_han_khoa' => null,
                    'updated_at' => now(),
                ]);

            $appointments = DB::table('lichkham')
                ->where('MaLichLamViec', $id)
                ->whereIn('TrangThai', ['pending', 'confirmed'])
                ->whereNull('deleted_at')
                ->get(['MaLichKham', 'MaBenhNhan']);

            DB::table('lichkham')
                ->where('MaLichLamViec', $id)
                ->whereIn('TrangThai', ['pending', 'confirmed'])
                ->whereNull('deleted_at')
                ->update(['TrangThai' => 'cancelled']);

            return $appointments;
        });

        AuditLogger::log('block_schedule', 'lichlamviec', $id, $llv, [
            'trang_thai' => 'da_huy',
            'ghi_chu' => $validated['ghi_chu'],
            'cancelled_appointments' => $affectedPatients->pluck('MaLichKham')->all(),
        ], $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã khóa ca làm việc và hủy các lịch hẹn liên quan',
            'cancelled_count' => $affectedPatients->count(),
            'affected_appointments' => $affectedPatients,
        ]);
    }

    public function holidays()
    {
        return response()->json(['success' => true, 'data' => DB::table('ngay_nghi_le')->orderBy('ngay')->get()]);
    }

    public function storeHoliday(Request $request)
    {
        $v = $request->validate([
            'ngay' => 'required|date',
            'ten_ngay_le' => 'required|string|max:150',
            'cho_phep_truc_le' => 'boolean',
        ]);
        DB::table('ngay_nghi_le')->updateOrInsert(
            ['ngay' => $v['ngay']],
            [
                'ten_ngay_le' => $v['ten_ngay_le'],
                'cho_phep_truc_le' => (bool) ($v['cho_phep_truc_le'] ?? false),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
        return response()->json(['success' => true, 'message' => 'Đã lưu ngày nghỉ lễ']);
    }

    public function deleteHoliday($id)
    {
        $deleted = DB::table('ngay_nghi_le')->where('id', $id)->delete();
        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy ngày nghỉ lễ'], 404);
        }
        return response()->json(['success' => true, 'message' => 'Đã xóa ngày nghỉ lễ']);
    }

    public function weeklyTemplates()
    {
        $rows = DB::table('mau_lich_tuan as m')
            ->join('bacsi as bs', 'm.MaBacSi', '=', 'bs.MaBacSi')
            ->join('cakham as ck', 'm.MaCa', '=', 'ck.MaCa')
            ->join('phongkham as pk', 'm.MaPhong', '=', 'pk.MaPhong')
            ->select(
                'm.*',
                DB::raw("CONCAT(bs.ho, ' ', bs.ten) as TenBacSi"),
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'pk.TenPhong'
            )
            ->orderBy('m.thu_trong_tuan')
            ->orderBy('ck.GioBatDau')
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function storeWeeklyTemplate(Request $request)
    {
        $v = $request->validate([
            'MaBacSi' => 'required|integer|exists:bacsi,MaBacSi',
            'thu_trong_tuan' => 'required|integer|min:1|max:7',
            'MaCa' => 'required|integer|exists:cakham,MaCa',
            'MaPhong' => 'required|integer|exists:phongkham,MaPhong',
            'quota_online' => 'nullable|integer|min:0',
            'quota_quay' => 'nullable|integer|min:0',
        ]);
        $id = DB::table('mau_lich_tuan')->insertGetId([
            'MaBacSi' => $v['MaBacSi'],
            'thu_trong_tuan' => $v['thu_trong_tuan'],
            'MaCa' => $v['MaCa'],
            'MaPhong' => $v['MaPhong'],
            'quota_online' => $v['quota_online'] ?? 20,
            'quota_quay' => $v['quota_quay'] ?? 10,
            'kich_hoat' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'message' => 'Đã lưu mẫu lịch tuần', 'id' => $id], 201);
    }

    public function toggleWeeklyTemplate($id)
    {
        $tpl = DB::table('mau_lich_tuan')->where('id', $id)->first();
        if (!$tpl) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy mẫu lịch tuần'], 404);
        }
        $next = !((bool) $tpl->kich_hoat);
        DB::table('mau_lich_tuan')->where('id', $id)->update([
            'kich_hoat' => $next,
            'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'message' => $next ? 'Đã bật mẫu lịch tuần' : 'Đã tạm dừng mẫu lịch tuần', 'kich_hoat' => $next]);
    }

    public function deleteWeeklyTemplate($id)
    {
        $deleted = DB::table('mau_lich_tuan')->where('id', $id)->delete();
        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy mẫu lịch tuần'], 404);
        }
        return response()->json(['success' => true, 'message' => 'Đã xóa mẫu lịch tuần']);
    }

    public function generateWeekly(Request $request)
    {
        $weeks = max(1, min(12, (int) $request->input('weeks', 4)));
        $res = SlotService::generateWeeklyFromTemplates($weeks);
        return response()->json(['success' => true, 'message' => 'Đã sinh lịch làm việc & slot theo mẫu tuần', 'data' => $res]);
    }
}
