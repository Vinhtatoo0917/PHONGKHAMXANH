<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\SlotService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LichLamViecController extends Controller
{
    /**
     * Middleware kiểm tra quyền admin
     */
    private function checkAdmin(Request $request)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Token không hợp lệ'
            ], 401);
        }

        $taikhoan = \App\Services\TokenSecurityService::findAccountByAccessToken($token);

        if (!$taikhoan) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản không tồn tại'
            ], 404);
        }

        if ($taikhoan->VaiTro !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền truy cập'
            ], 403);
        }

        return null;
    }

    /**
     * Lấy danh sách lịch làm việc
     * GET /admin/lich-lam-viec
     */
    public function index(Request $request)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        $query = DB::table('lichlamviec as llv')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->join('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->select(
                'llv.MaLichLamViec',
                'llv.MaBacSi',
                DB::raw("CONCAT(bs.ho, ' ', bs.ten) as TenBacSi"),
                'bs.ChuyenKhoa',
                'bs.MaKhoa',
                'k.TenKhoa',
                'llv.Ngay',
                'llv.MaCa',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'ck.SoLuongToiDa',
                'llv.MaPhong',
                'pk.TenPhong',
                'pk.Khu',
                'llv.trang_thai',
                'llv.ghi_chu',
                DB::raw("(SELECT COUNT(*) FROM slot_kham s WHERE s.MaLichLamViec = llv.MaLichLamViec) as tong_slot"),
                DB::raw("(SELECT COUNT(*) FROM slot_kham s WHERE s.MaLichLamViec = llv.MaLichLamViec AND s.trang_thai = 'da_dat') as da_dat")
            );

        if ($request->filled('MaKhoa')) {
            $query->where('bs.MaKhoa', $request->MaKhoa);
        }

        // Lọc theo ngày
        if ($request->filled('ngay')) {
            $query->whereDate('llv.Ngay', $request->ngay);
        }

        // Lọc theo bác sĩ
        if ($request->filled('MaBacSi')) {
            $query->where('llv.MaBacSi', $request->MaBacSi);
        }

        // Lọc theo ca
        if ($request->filled('MaCa')) {
            $query->where('llv.MaCa', $request->MaCa);
        }

        // Lọc theo phòng
        if ($request->filled('MaPhong')) {
            $query->where('llv.MaPhong', $request->MaPhong);
        }

        // Lọc theo khoảng thời gian
        if ($request->filled('tu_ngay') && $request->filled('den_ngay')) {
            $query->whereDate('llv.Ngay', '>=', $request->tu_ngay)
                ->whereDate('llv.Ngay', '<=', $request->den_ngay);
        }

        $lichLamViec = $query->orderBy('llv.Ngay', 'desc')
            ->orderBy('ck.GioBatDau', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $lichLamViec,
            'total' => count($lichLamViec)
        ], 200);
    }

    /**
     * Lấy chi tiết lịch làm việc
     * GET /admin/lich-lam-viec/{id}
     */
    public function show(Request $request, $id)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        $lichLamViec = DB::table('lichlamviec as llv')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->join('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('llv.MaLichLamViec', $id)
            ->select(
                'llv.MaLichLamViec',
                'llv.MaBacSi',
                DB::raw("CONCAT(bs.ho, ' ', bs.ten) as TenBacSi"),
                'bs.ChuyenKhoa',
                'bs.BangCap',
                'bs.KinhNghiem',
                'llv.Ngay',
                'llv.MaCa',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'ck.SoLuongToiDa',
                'ck.ThoiLuongKham',
                'llv.MaPhong',
                'pk.TenPhong',
                'pk.Khu'
            )
            ->first();

        if (!$lichLamViec) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy lịch làm việc'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $lichLamViec
        ], 200);
    }

    /**
     * Tạo lịch làm việc mới
     * POST /admin/lich-lam-viec
     */
    public function store(Request $request)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        $request->validate([
            'MaBacSi' => 'required|integer',
            'Ngay' => 'required|date',
            'MaCa' => 'required|integer',
            'MaPhong' => 'required|integer'
        ]);

        // Kiểm tra bác sĩ có tồn tại
        $bacsi = DB::table('bacsi')->where('MaBacSi', $request->MaBacSi)->first();
        if (!$bacsi) {
            return response()->json([
                'success' => false,
                'message' => 'Bác sĩ không tồn tại'
            ], 404);
        }

        // Kiểm tra ca khám có tồn tại
        $cakham = DB::table('cakham')->where('MaCa', $request->MaCa)->first();
        if (!$cakham) {
            return response()->json([
                'success' => false,
                'message' => 'Ca khám không tồn tại'
            ], 404);
        }

        // Kiểm tra phòng khám có tồn tại
        $phongkham = DB::table('phongkham')->where('MaPhong', $request->MaPhong)->first();
        if (!$phongkham) {
            return response()->json([
                'success' => false,
                'message' => 'Phòng khám không tồn tại'
            ], 404);
        }

        // Kiểm tra trùng lịch của bác sĩ (cùng ngày, cùng ca, bỏ qua ca đã khóa/hủy)
        $trungLichBacSi = DB::table('lichlamviec')
            ->where('MaBacSi', $request->MaBacSi)
            ->whereDate('Ngay', $request->Ngay)
            ->where('MaCa', $request->MaCa)
            ->where(function ($q) {
                $q->whereNull('trang_thai')->orWhere('trang_thai', '!=', 'da_huy');
            })
            ->exists();

        if ($trungLichBacSi) {
            return response()->json([
                'success' => false,
                'message' => 'Bác sĩ đã có lịch làm việc trong ca này'
            ], 422);
        }

        // Kiểm tra trùng phòng (cùng ngày, cùng ca, cùng phòng, bỏ qua ca đã khóa/hủy)
        $trungPhong = DB::table('lichlamviec')
            ->whereDate('Ngay', $request->Ngay)
            ->where('MaCa', $request->MaCa)
            ->where('MaPhong', $request->MaPhong)
            ->where(function ($q) {
                $q->whereNull('trang_thai')->orWhere('trang_thai', '!=', 'da_huy');
            })
            ->exists();

        if ($trungPhong) {
            return response()->json([
                'success' => false,
                'message' => 'Phòng khám đã được sử dụng trong ca này'
            ], 422);
        }

        // Tạo lịch làm việc mới & tự động sinh slot khám
        $MaLichLamViec = DB::table('lichlamviec')->insertGetId([
            'MaBacSi' => $request->MaBacSi,
            'Ngay' => $request->Ngay,
            'MaCa' => $request->MaCa,
            'MaPhong' => $request->MaPhong,
            'trang_thai' => 'hoat_dong',
        ]);

        $slotsCreated = SlotService::generateForSchedule((int) $MaLichLamViec);

        \App\Services\NotificationService::notifyReception(
            'Admin vừa tạo lịch làm việc mới',
            "Lịch làm việc #{$MaLichLamViec} ngày {$request->Ngay} đã được mở ($slotsCreated slot)."
        );

        return response()->json([
            'success' => true,
            'message' => "Tạo lịch làm việc thành công (đã tự động sinh $slotsCreated slot khám)",
            'data' => [
                'MaLichLamViec' => $MaLichLamViec,
                'slots_created' => $slotsCreated,
            ]
        ], 201);
    }

    /**
     * Xếp lịch nhanh theo khoảng ngày, các thứ trong tuần và danh sách ca (tự né ngày lễ & tự sinh slot).
     * POST /admin/lich-lam-viec/tao-nhanh
     */
    public function storeBulk(Request $request)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        $v = $request->validate([
            'MaBacSi' => 'required|integer|exists:bacsi,MaBacSi',
            'MaPhong' => 'required|integer|exists:phongkham,MaPhong',
            'tu_ngay' => 'required|date',
            'den_ngay' => 'required|date|after_or_equal:tu_ngay',
            'ca_ids' => 'required|array|min:1',
            'ca_ids.*' => 'integer|exists:cakham,MaCa',
            'thu_trong_tuan' => 'nullable|array',
            'thu_trong_tuan.*' => 'integer|min:1|max:7',
        ]);

        $start = Carbon::parse($v['tu_ngay'])->startOfDay();
        $end = Carbon::parse($v['den_ngay'])->startOfDay();
        if ($start->diffInDays($end) > 62) {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ hỗ trợ xếp lịch nhanh tối đa 62 ngày mỗi lần',
            ], 422);
        }

        $allowedDays = !empty($v['thu_trong_tuan']) ? array_map('intval', $v['thu_trong_tuan']) : [1, 2, 3, 4, 5, 6, 7];
        $holidays = DB::table('ngay_nghi_le')->where('cho_phep_truc_le', false)->pluck('ngay')->flip();

        $created = 0;
        $slotsCreated = 0;
        $skippedHoliday = 0;
        $skippedConflict = 0;

        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $dateStr = $d->toDateString();
            if ($holidays->has($dateStr)) {
                $skippedHoliday++;
                continue;
            }
            if (!in_array((int) $d->dayOfWeekIso, $allowedDays, true)) {
                continue;
            }

            foreach ($v['ca_ids'] as $maCa) {
                $conflictDoctor = DB::table('lichlamviec')
                    ->where('MaBacSi', $v['MaBacSi'])
                    ->whereDate('Ngay', $dateStr)
                    ->where('MaCa', $maCa)
                    ->exists();
                $conflictRoom = DB::table('lichlamviec')
                    ->whereDate('Ngay', $dateStr)
                    ->where('MaCa', $maCa)
                    ->where('MaPhong', $v['MaPhong'])
                    ->exists();

                if ($conflictDoctor || $conflictRoom) {
                    $skippedConflict++;
                    continue;
                }

                $id = DB::table('lichlamviec')->insertGetId([
                    'MaBacSi' => $v['MaBacSi'],
                    'Ngay' => $dateStr,
                    'MaCa' => $maCa,
                    'MaPhong' => $v['MaPhong'],
                    'trang_thai' => 'hoat_dong',
                ]);
                $created++;
                $slotsCreated += SlotService::generateForSchedule((int) $id);
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Đã xếp $created buổi khám và sinh $slotsCreated slot" .
                ($skippedConflict > 0 ? " (bỏ qua $skippedConflict buổi trùng)" : '') .
                ($skippedHoliday > 0 ? " (né $skippedHoliday ngày lễ)" : ''),
            'data' => [
                'created' => $created,
                'slots_created' => $slotsCreated,
                'skipped_conflict' => $skippedConflict,
                'skipped_holiday' => $skippedHoliday,
            ],
        ], 201);
    }

    /**
     * Sao chép toàn bộ lịch từ tuần nguồn (7 ngày) sang tuần đích (7 ngày), tự né ngày lễ & sinh slot.
     * POST /admin/lich-lam-viec/sao-chep-tuan
     */
    public function copyWeek(Request $request)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        $v = $request->validate([
            'tu_ngay_nguon' => 'required|date',
            'tu_ngay_dich' => 'required|date',
            'MaKhoa' => 'nullable|integer|exists:khoa,MaKhoa',
        ]);

        $srcStart = Carbon::parse($v['tu_ngay_nguon'])->startOfDay();
        $dstStart = Carbon::parse($v['tu_ngay_dich'])->startOfDay();
        $srcEnd = $srcStart->copy()->addDays(6);

        $srcQuery = DB::table('lichlamviec as llv')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->whereBetween('llv.Ngay', [$srcStart->toDateString(), $srcEnd->toDateString()])
            ->where('llv.trang_thai', '!=', 'da_huy')
            ->select('llv.MaBacSi', 'llv.Ngay', 'llv.MaCa', 'llv.MaPhong');

        if (!empty($v['MaKhoa'])) {
            $srcQuery->where('bs.MaKhoa', $v['MaKhoa']);
        }

        $srcRows = $srcQuery->get();
        if ($srcRows->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tuần nguồn chưa có lịch làm việc nào để sao chép',
            ], 422);
        }

        $holidays = DB::table('ngay_nghi_le')->where('cho_phep_truc_le', false)->pluck('ngay')->flip();
        $created = 0;
        $slotsCreated = 0;
        $skipped = 0;

        foreach ($srcRows as $row) {
            $offset = $srcStart->diffInDays(Carbon::parse($row->Ngay)->startOfDay());
            $targetDate = $dstStart->copy()->addDays($offset)->toDateString();

            if ($holidays->has($targetDate)) {
                $skipped++;
                continue;
            }

            $exists = DB::table('lichlamviec')
                ->where(function ($q) use ($row, $targetDate) {
                    $q->where('MaBacSi', $row->MaBacSi)
                        ->whereDate('Ngay', $targetDate)
                        ->where('MaCa', $row->MaCa);
                })
                ->orWhere(function ($q) use ($row, $targetDate) {
                    $q->where('MaPhong', $row->MaPhong)
                        ->whereDate('Ngay', $targetDate)
                        ->where('MaCa', $row->MaCa);
                })
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            $id = DB::table('lichlamviec')->insertGetId([
                'MaBacSi' => $row->MaBacSi,
                'Ngay' => $targetDate,
                'MaCa' => $row->MaCa,
                'MaPhong' => $row->MaPhong,
                'trang_thai' => 'hoat_dong',
            ]);
            $created++;
            $slotsCreated += SlotService::generateForSchedule((int) $id);
        }

        return response()->json([
            'success' => true,
            'message' => "Đã sao chép $created buổi khám & sinh $slotsCreated slot" . ($skipped > 0 ? " (bỏ qua $skipped buổi trùng/lễ)" : ''),
            'data' => ['created' => $created, 'slots_created' => $slotsCreated, 'skipped' => $skipped],
        ], 201);
    }

    /**
     * Đổi bác sĩ khám thay thế cho 1 buổi lịch làm việc (giữ nguyên toàn bộ slot & lịch hẹn của bệnh nhân).
     * PATCH /admin/lich-lam-viec/{id}/doi-bac-si
     */
    public function swapDoctor(Request $request, $id)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        $v = $request->validate([
            'MaBacSi' => 'required|integer|exists:bacsi,MaBacSi',
            'ghi_chu' => 'nullable|string|max:255',
        ]);

        $llv = DB::table('lichlamviec')->where('MaLichLamViec', $id)->first();
        if (!$llv) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch làm việc'], 404);
        }

        if ((int) $llv->MaBacSi === (int) $v['MaBacSi']) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ thay thế trùng với bác sĩ hiện tại'], 422);
        }

        $conflict = DB::table('lichlamviec')
            ->where('MaBacSi', $v['MaBacSi'])
            ->whereDate('Ngay', $llv->Ngay)
            ->where('MaCa', $llv->MaCa)
            ->where('MaLichLamViec', '!=', $id)
            ->exists();

        if ($conflict) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ thay thế đã có lịch ở phòng khác trong ca này'], 422);
        }

        DB::table('lichlamviec')->where('MaLichLamViec', $id)->update([
            'MaBacSi' => $v['MaBacSi'],
            'ghi_chu' => $v['ghi_chu'] ?? $llv->ghi_chu,
        ]);

        AuditLogger::log('swap_doctor', 'lichlamviec', $id, ['MaBacSi' => $llv->MaBacSi], ['MaBacSi' => $v['MaBacSi'], 'ghi_chu' => $v['ghi_chu'] ?? null], $request);

        $notified = \App\Services\NotificationService::notifyDoctorSwapped((int) $id, (int) $v['MaBacSi'], $v['ghi_chu'] ?? null);

        return response()->json([
            'success' => true,
            'message' => "Đã đổi bác sĩ thay thế thành công và thông báo tới {$notified} bệnh nhân (giữ nguyên STT & slot)",
        ]);
    }

    /**
     * Cập nhật lịch làm việc
     * PUT /admin/lich-lam-viec/{id}
     */
    public function update(Request $request, $id)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        // Kiểm tra lịch làm việc có tồn tại
        $lichLamViec = DB::table('lichlamviec')->where('MaLichLamViec', $id)->first();
        if (!$lichLamViec) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy lịch làm việc'
            ], 404);
        }

        $dataUpdate = [];

        // Validate và cập nhật từng trường
        if ($request->has('MaBacSi')) {
            $bacsi = DB::table('bacsi')->where('MaBacSi', $request->MaBacSi)->first();
            if (!$bacsi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bác sĩ không tồn tại'
                ], 404);
            }
            $dataUpdate['MaBacSi'] = $request->MaBacSi;
        }

        if ($request->has('Ngay')) {
            $dataUpdate['Ngay'] = $request->Ngay;
        }

        if ($request->has('MaCa')) {
            $cakham = DB::table('cakham')->where('MaCa', $request->MaCa)->first();
            if (!$cakham) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ca khám không tồn tại'
                ], 404);
            }
            $dataUpdate['MaCa'] = $request->MaCa;
        }

        if ($request->has('MaPhong')) {
            $phongkham = DB::table('phongkham')->where('MaPhong', $request->MaPhong)->first();
            if (!$phongkham) {
                return response()->json([
                    'success' => false,
                    'message' => 'Phòng khám không tồn tại'
                ], 404);
            }
            $dataUpdate['MaPhong'] = $request->MaPhong;
        }

        if (empty($dataUpdate)) {
            return response()->json([
                'success' => false,
                'message' => 'Không có dữ liệu để cập nhật'
            ], 422);
        }

        $dateOrShiftChanged = (
            ($request->has('Ngay') && substr((string) $request->Ngay, 0, 10) !== substr((string) $lichLamViec->Ngay, 0, 10)) ||
            ($request->has('MaCa') && (int) $request->MaCa !== (int) $lichLamViec->MaCa)
        );
        if ($dateOrShiftChanged) {
            $hasBookedPatients = DB::table('lichkham')
                ->where('MaLichLamViec', $id)
                ->whereNull('deleted_at')
                ->whereNotIn('TrangThai', ['cancelled', 'rejected'])
                ->exists();
            if ($hasBookedPatients) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể đổi ngày hoặc ca khám vì đã có bệnh nhân đặt lịch trong ca này'
                ], 422);
            }
        }

        // Kiểm tra trùng lịch sau khi cập nhật
        $MaBacSi = $dataUpdate['MaBacSi'] ?? $lichLamViec->MaBacSi;
        $Ngay = $dataUpdate['Ngay'] ?? $lichLamViec->Ngay;
        $MaCa = $dataUpdate['MaCa'] ?? $lichLamViec->MaCa;
        $MaPhong = $dataUpdate['MaPhong'] ?? $lichLamViec->MaPhong;

        // Kiểm tra trùng lịch bác sĩ (bỏ qua ca đã khóa/hủy)
        $trungLichBacSi = DB::table('lichlamviec')
            ->where('MaBacSi', $MaBacSi)
            ->whereDate('Ngay', $Ngay)
            ->where('MaCa', $MaCa)
            ->where('MaLichLamViec', '!=', $id)
            ->where(function ($q) {
                $q->whereNull('trang_thai')->orWhere('trang_thai', '!=', 'da_huy');
            })
            ->exists();

        if ($trungLichBacSi) {
            return response()->json([
                'success' => false,
                'message' => 'Bác sĩ đã có lịch làm việc trong ca này'
            ], 422);
        }

        // Kiểm tra trùng phòng (bỏ qua ca đã khóa/hủy)
        $trungPhong = DB::table('lichlamviec')
            ->whereDate('Ngay', $Ngay)
            ->where('MaCa', $MaCa)
            ->where('MaPhong', $MaPhong)
            ->where('MaLichLamViec', '!=', $id)
            ->where(function ($q) {
                $q->whereNull('trang_thai')->orWhere('trang_thai', '!=', 'da_huy');
            })
            ->exists();

        if ($trungPhong) {
            return response()->json([
                'success' => false,
                'message' => 'Phòng khám đã được sử dụng trong ca này'
            ], 422);
        }

        // Cập nhật
        DB::table('lichlamviec')
            ->where('MaLichLamViec', $id)
            ->update($dataUpdate);

        if ($dateOrShiftChanged) {
            DB::table('slot_kham')
                ->where('MaLichLamViec', $id)
                ->where('trang_thai', 'trong')
                ->delete();
            SlotService::generateForSchedule((int) $id);
        }

        \App\Services\NotificationService::notifyReception(
            'Admin cập nhật lịch làm việc #' . $id,
            "Lịch làm việc #{$id} vừa được Admin điều chỉnh thông tin ca/phòng/trạng thái."
        );

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật lịch làm việc thành công'
        ], 200);
    }

    /**
     * Xóa lịch làm việc
     * DELETE /admin/lich-lam-viec/{id}
     */
    public function destroy(Request $request, $id)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        // Kiểm tra lịch làm việc có tồn tại
        $lichLamViec = DB::table('lichlamviec')->where('MaLichLamViec', $id)->first();
        if (!$lichLamViec) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy lịch làm việc'
            ], 404);
        }

        // Xóa lịch làm việc
        DB::table('lichlamviec')->where('MaLichLamViec', $id)->delete();

        \App\Services\NotificationService::notifyReception(
            'Admin đã xóa lịch làm việc #' . $id,
            "Lịch làm việc #{$id} ngày {$lichLamViec->Ngay} đã bị xóa khỏi hệ thống."
        );

        return response()->json([
            'success' => true,
            'message' => 'Xóa lịch làm việc thành công'
        ], 200);
    }

    /**
     * Lấy lịch làm việc của bác sĩ
     * GET /admin/lich-lam-viec/bac-si/{MaBacSi}
     */
    public function getLichBacSi(Request $request, $MaBacSi)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        // Kiểm tra bác sĩ có tồn tại
        $bacsi = DB::table('bacsi')->where('MaBacSi', $MaBacSi)->first();
        if (!$bacsi) {
            return response()->json([
                'success' => false,
                'message' => 'Bác sĩ không tồn tại'
            ], 404);
        }

        $query = DB::table('lichlamviec as llv')
            ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->join('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('llv.MaBacSi', $MaBacSi)
            ->select(
                'llv.MaLichLamViec',
                'llv.Ngay',
                'llv.MaCa',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'llv.MaPhong',
                'pk.TenPhong',
                'pk.Khu',
                'llv.trang_thai',
                'llv.ghi_chu'
            );

        // Lọc theo khoảng thời gian
        if ($request->has('tu_ngay') && $request->has('den_ngay')) {
            $query->whereBetween('llv.Ngay', [$request->tu_ngay, $request->den_ngay]);
        }

        $lichLamViec = $query->orderBy('llv.Ngay', 'asc')
            ->orderBy('ck.GioBatDau', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $lichLamViec,
            'total' => count($lichLamViec)
        ], 200);
    }

    /**
     * Lấy danh sách bác sĩ làm việc trong ngày
     * GET /admin/lich-lam-viec/ngay/{ngay}
     */
    public function getLichNgay(Request $request, $ngay)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        $bacsiLamViec = DB::table('lichlamviec as llv')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->join('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('llv.Ngay', $ngay)
            ->select(
                'llv.MaLichLamViec',
                'bs.MaBacSi',
                DB::raw("CONCAT(bs.ho, ' ', bs.ten) as TenBacSi"),
                'bs.ChuyenKhoa',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'pk.TenPhong',
                'pk.Khu'
            )
            ->orderBy('ck.GioBatDau', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bacsiLamViec,
            'total' => count($bacsiLamViec)
        ], 200);
    }

    /**
     * Lấy danh sách bác sĩ làm việc trong ca
     * GET /admin/lich-lam-viec/ca/{maCa}
     */
    public function getLichCa(Request $request, $maCa)
    {
        $checkAdmin = $this->checkAdmin($request);
        if ($checkAdmin) return $checkAdmin;

        $request->validate([
            'Ngay' => 'required|date'
        ]);

        $bacsiLamViec = DB::table('lichlamviec as llv')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->join('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('llv.Ngay', $request->Ngay)
            ->where('llv.MaCa', $maCa)
            ->select(
                'llv.MaLichLamViec',
                'bs.MaBacSi',
                DB::raw("CONCAT(bs.ho, ' ', bs.ten) as TenBacSi"),
                'bs.ChuyenKhoa',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'pk.TenPhong',
                'pk.Khu'
            )
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bacsiLamViec,
            'total' => count($bacsiLamViec)
        ], 200);
    }
}
