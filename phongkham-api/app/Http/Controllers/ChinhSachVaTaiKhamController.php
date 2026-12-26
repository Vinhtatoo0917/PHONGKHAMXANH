<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChinhSachVaTaiKhamController extends Controller
{
    public static function resolvePolicy(?int $maKhoa = null, ?int $maBacSi = null): object
    {
        $all = Cache::remember('booking_policies_all_v1', 300, function () {
            return DB::table('chinh_sach_dat_lich')
                ->get()
                ->map(fn ($r) => (array) $r)
                ->all();
        });

        if ($maBacSi) {
            foreach ($all as $row) {
                if (($row['pham_vi'] ?? null) === 'bac_si' && (int) ($row['pham_vi_id'] ?? 0) === $maBacSi) {
                    return (object) $row;
                }
            }
        }

        if ($maKhoa) {
            foreach ($all as $row) {
                if (($row['pham_vi'] ?? null) === 'khoa' && (int) ($row['pham_vi_id'] ?? 0) === $maKhoa) {
                    return (object) $row;
                }
            }
        }

        foreach ($all as $row) {
            if (($row['pham_vi'] ?? null) === 'toan_vien' && ($row['pham_vi_id'] ?? null) === null) {
                return (object) $row;
            }
        }

        return (object) [
            'pham_vi' => 'toan_vien',
            'pham_vi_id' => null,
            'yeu_cau_coc' => false,
            'so_tien_coc' => 0,
            'hoan_coc_truoc_gio' => 24,
        ];
    }

    /**
     * Lấy chính sách đặt lịch & tiền cọc theo 3 cấp (MediCore 16.4).
     * GET /chinh-sach-dat-lich
     */
    public function getPolicy(Request $request)
    {
        $maKhoa = $request->filled('ma_khoa') ? (int) $request->input('ma_khoa') : null;
        $maBacSi = $request->filled('ma_bac_si') ? (int) $request->input('ma_bac_si') : null;

        return response()->json([
            'success' => true,
            'data' => self::resolvePolicy($maKhoa, $maBacSi),
        ]);
    }

    /**
     * Admin cấu hình chính sách đặt lịch 3 cấp.
     * POST /admin/chinh-sach-dat-lich
     */
    public function upsertPolicy(Request $request)
    {
        $validated = $request->validate([
            'pham_vi' => 'required|in:toan_vien,khoa,bac_si',
            'pham_vi_id' => 'nullable|integer',
            'yeu_cau_coc' => 'required|boolean',
            'so_tien_coc' => 'required|numeric|min:0',
            'hoan_coc_truoc_gio' => 'required|integer|min:0|max:168',
        ]);

        $phamViId = $validated['pham_vi'] === 'toan_vien' ? null : ($validated['pham_vi_id'] ?? null);

        $existing = DB::table('chinh_sach_dat_lich')
            ->where('pham_vi', $validated['pham_vi'])
            ->where('pham_vi_id', $phamViId)
            ->first();

        $payload = [
            'pham_vi' => $validated['pham_vi'],
            'pham_vi_id' => $phamViId,
            'yeu_cau_coc' => $validated['yeu_cau_coc'],
            'so_tien_coc' => $validated['so_tien_coc'],
            'hoan_coc_truoc_gio' => $validated['hoan_coc_truoc_gio'],
            'updated_at' => now(),
        ];

        if ($existing) {
            DB::table('chinh_sach_dat_lich')->where('id', $existing->id)->update($payload);
            $record = DB::table('chinh_sach_dat_lich')->where('id', $existing->id)->first();
        } else {
            $payload['created_at'] = now();
            $id = DB::table('chinh_sach_dat_lich')->insertGetId($payload);
            $record = DB::table('chinh_sach_dat_lich')->where('id', $id)->first();
        }

        Cache::forget('booking_policies_all_v1');

        AuditLogger::log('upsert_policy', 'chinh_sach_dat_lich', $record->id, $existing, $record, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu chính sách đặt lịch',
            'data' => $record,
        ]);
    }

    /**
     * Thanh toán tiền cọc cho lịch khám (MediCore 16.2).
     * POST /lich-kham/{maLichKham}/dat-coc
     */
    public function payDeposit(Request $request, $maLichKham)
    {
        $validated = $request->validate([
            'so_tien_coc' => 'nullable|numeric|min:1000',
            'phuong_thuc' => 'nullable|in:payos,vnpay,cash',
            'app_return_url' => 'nullable|string|max:500',
        ]);

        $account = $request->attributes->get('auth_account');
        $role = strtolower((string) ($account->VaiTro ?? ''));
        $isCashier = in_array($role, ['admin', 'thungan', 'cashier'], true);
        $isStaff = in_array($role, ['admin', 'checkin', 'receptionist', 'cashier', 'thungan', 'nhanvien'], true);
        $method = $validated['phuong_thuc'] ?? 'payos';

        if ($method === 'cash' && !$isCashier) {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ Thu ngân hoặc Quản trị viên mới được xác nhận thu cọc tiền mặt',
            ], 403);
        }

        $lichKham = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->where('lk.MaLichKham', $maLichKham)
            ->whereNull('lk.deleted_at')
            ->select('lk.*', 'llv.Ngay', 'llv.MaBacSi', 'bs.ChuyenKhoa')
            ->first();

        if (!$lichKham) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám'], 404);
        }

        if (!$isStaff) {
            $ownBnIds = DB::table('benhnhan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->pluck('MaBenhNhan')
                ->map(fn ($id) => (int) $id)
                ->all();
            if (!in_array((int) $lichKham->MaBenhNhan, $ownBnIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền thao tác lịch khám này'], 403);
            }
        }

        if (in_array($lichKham->TrangThai, ['cancelled', 'completed', 'rejected'], true)) {
            return response()->json(['success' => false, 'message' => 'Không thể đóng cọc cho lịch khám ở trạng thái hiện tại'], 422);
        }

        if (!empty($lichKham->Ngay) && substr((string) $lichKham->Ngay, 0, 10) < now()->toDateString()) {
            return response()->json(['success' => false, 'message' => 'Không thể đóng cọc cho lịch khám đã quá ngày'], 422);
        }

        if ($lichKham->trang_thai_coc === 'da_coc') {
            return response()->json(['success' => false, 'message' => 'Lịch khám này đã đóng cọc rồi'], 422);
        }

        $maKhoa = $lichKham->ChuyenKhoa
            ? DB::table('khoa')->where('TenKhoa', $lichKham->ChuyenKhoa)->value('MaKhoa')
            : null;
        $policy = self::resolvePolicy($maKhoa ? (int) $maKhoa : null, (int) $lichKham->MaBacSi);
        $expectedDeposit = (float) ($policy->so_tien_coc ?? 0);
        $depositAmount = $expectedDeposit > 0
            ? $expectedDeposit
            : (float) ($validated['so_tien_coc'] ?? 0);

        if ($depositAmount < 1000) {
            return response()->json(['success' => false, 'message' => 'Số tiền cọc không hợp lệ'], 422);
        }

        // BN-03: Nếu là Thu ngân thu tiền mặt tại quầy -> tạo/chốt hóa đơn cọc + ghi nhận thanh toán + xác nhận lịch
        if ($method === 'cash') {
            $maThuNgan = DB::table('nhanvienthungan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)
                ->value('MaThuNgan');

            $result = DB::transaction(function () use ($maLichKham, $lichKham, $depositAmount, $maThuNgan) {
                $lkLocked = DB::table('lichkham')->where('MaLichKham', $maLichKham)->lockForUpdate()->first();
                if ($lkLocked->trang_thai_coc === 'da_coc') {
                    return ['already_paid' => true];
                }

                $idempotencyKey = $lkLocked->khoa_idempotency_coc ?: (string) Str::uuid();

                $hoaDon = DB::table('hoadon')
                    ->where('MaLichKham', $maLichKham)
                    ->where('LoaiHoaDon', 'dat_coc')
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first();

                if ($hoaDon) {
                    $maHoaDon = (int) $hoaDon->MaHoaDon;
                    DB::table('hoadon')->where('MaHoaDon', $maHoaDon)->update([
                        'TongTien' => $depositAmount,
                        'SoTienPhaiTra' => $depositAmount,
                        'TrangThai' => 'paid',
                    ]);
                } else {
                    $maHoaDon = (int) DB::table('hoadon')->insertGetId([
                        'MaBenhNhan' => $lichKham->MaBenhNhan,
                        'MaLichKham' => $maLichKham,
                        'LoaiHoaDon' => 'dat_coc',
                        'TongTien' => $depositAmount,
                        'GiamBHYT' => 0,
                        'SoTienPhaiTra' => $depositAmount,
                        'TrangThai' => 'paid',
                        'NgayTao' => now(),
                    ]);
                    DB::table('ct_hoadon')->insert([
                        'MaHoaDon' => $maHoaDon,
                        'Loai' => 'dat_coc',
                        'MaThamChieu' => $maLichKham,
                        'TenHienThi' => "Tiền cọc đặt lịch khám #{$maLichKham}",
                        'SoLuong' => 1,
                        'DonGia' => $depositAmount,
                        'ThanhTien' => $depositAmount,
                        'duoc_bhyt_chi_tra' => 0,
                    ]);
                }

                DB::table('thanhtoan')->insert([
                    'MaHoaDon' => $maHoaDon,
                    'MaThuNgan' => $maThuNgan,
                    'SoTien' => $depositAmount,
                    'PhuongThuc' => 'cash',
                    'TrangThai' => 'completed',
                    'loai_giao_dich' => 'dat_coc',
                    'khoa_idempotency' => $idempotencyKey,
                    'ThoiDiem' => now(),
                ]);

                DB::table('lichkham')->where('MaLichKham', $maLichKham)->update([
                    'tien_coc' => $depositAmount,
                    'trang_thai_coc' => 'da_coc',
                    'khoa_idempotency_coc' => $idempotencyKey,
                    'TrangThai' => $lkLocked->TrangThai === 'pending' ? 'confirmed' : $lkLocked->TrangThai,
                ]);

                return [
                    'already_paid' => false,
                    'MaHoaDon' => $maHoaDon,
                    'lichKham' => DB::table('lichkham')->where('MaLichKham', $maLichKham)->first(),
                ];
            });

            if (!empty($result['already_paid'])) {
                return response()->json(['success' => false, 'message' => 'Lịch khám này đã đóng cọc rồi'], 422);
            }

            AuditLogger::log('pay_deposit_cash', 'lichkham', $maLichKham, null, $result['lichKham'], $request);

            return response()->json([
                'success' => true,
                'requires_payment' => false,
                'message' => 'Thu ngân đã xác nhận thu tiền cọc và xác nhận lịch khám',
                'data' => [
                    'MaLichKham' => (int) $maLichKham,
                    'MaHoaDon' => $result['MaHoaDon'],
                    'SoTienCoc' => $depositAmount,
                    'trang_thai_coc' => 'da_coc',
                    'TrangThai' => $result['lichKham']->TrangThai,
                ],
            ]);
        }

        // BN-03: Thanh toán online qua VNPay -> chỉ tạo hóa đơn cọc ở trạng thái chờ thanh toán (cho_coc), KHÔNG xác nhận lịch trước
        $hoaDonId = DB::transaction(function () use ($maLichKham, $lichKham, $depositAmount) {
            $lkLocked = DB::table('lichkham')->where('MaLichKham', $maLichKham)->lockForUpdate()->first();
            $idempotencyKey = $lkLocked->khoa_idempotency_coc ?: (string) Str::uuid();

            $existingHd = DB::table('hoadon')
                ->where('MaLichKham', $maLichKham)
                ->where('LoaiHoaDon', 'dat_coc')
                ->where('TrangThai', '!=', 'paid')
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if ($existingHd) {
                $maHd = (int) $existingHd->MaHoaDon;
                DB::table('hoadon')->where('MaHoaDon', $maHd)->update([
                    'TongTien' => $depositAmount,
                    'SoTienPhaiTra' => $depositAmount,
                ]);
            } else {
                $maHd = (int) DB::table('hoadon')->insertGetId([
                    'MaBenhNhan' => $lichKham->MaBenhNhan,
                    'MaLichKham' => $maLichKham,
                    'LoaiHoaDon' => 'dat_coc',
                    'TongTien' => $depositAmount,
                    'GiamBHYT' => 0,
                    'SoTienPhaiTra' => $depositAmount,
                    'TrangThai' => 'pending',
                    'NgayTao' => now(),
                ]);

                DB::table('ct_hoadon')->insert([
                    'MaHoaDon' => $maHd,
                    'Loai' => 'dat_coc',
                    'MaThamChieu' => $maLichKham,
                    'TenHienThi' => "Tiền cọc đặt lịch khám #{$maLichKham}",
                    'SoLuong' => 1,
                    'DonGia' => $depositAmount,
                    'ThanhTien' => $depositAmount,
                    'duoc_bhyt_chi_tra' => 0,
                ]);
            }

            DB::table('lichkham')->where('MaLichKham', $maLichKham)->update([
                'tien_coc' => $depositAmount,
                'trang_thai_coc' => 'cho_coc',
                'khoa_idempotency_coc' => $idempotencyKey,
            ]);

            return $maHd;
        });

        $isPayos = ($method === 'payos');
        $payPayload = $isPayos
            ? (new \App\Http\Controllers\cashier\PayOSController())->buildPaymentPayload(
                $hoaDonId,
                $depositAmount,
                $request,
                $validated['app_return_url'] ?? null
            )
            : (new \App\Http\Controllers\cashier\VNPayController())->buildPaymentPayload(
                $hoaDonId,
                $depositAmount,
                $request,
                $validated['app_return_url'] ?? null
            );

        AuditLogger::log($isPayos ? 'init_deposit_payos' : 'init_deposit_vnpay', 'lichkham', $maLichKham, null, [
            'MaHoaDon' => $hoaDonId,
            'SoTienCoc' => $depositAmount,
            'trang_thai_coc' => 'cho_coc',
        ], $request);

        return response()->json([
            'success' => true,
            'requires_payment' => true,
            'message' => $isPayos
                ? 'Đã tạo hóa đơn cọc. Vui lòng hoàn tất thanh toán qua PayOS để xác nhận lịch khám.'
                : 'Đã tạo hóa đơn cọc. Vui lòng hoàn tất thanh toán qua VNPay để xác nhận lịch khám.',
            'data' => [
                'MaLichKham' => (int) $maLichKham,
                'MaHoaDon' => $hoaDonId,
                'SoTienCoc' => $depositAmount,
                'trang_thai_coc' => 'cho_coc',
                'TrangThai' => $lichKham->TrangThai,
                'payment_url' => $payPayload['payment_url'],
                'orderCode' => $payPayload['orderCode'] ?? null,
                'qrCode' => $payPayload['qrCode'] ?? null,
                'vnp_TxnRef' => $payPayload['vnp_TxnRef'] ?? null,
            ],
        ]);
    }

    /**
     * Hủy lịch kèm xử lý hoàn/mất cọc theo chính sách & idempotency key (MediCore 16.3 & 17.6).
     * POST /lich-kham/{maLichKham}/huy-co-chinh-sach
     */
    public function cancelWithPolicy(Request $request, $maLichKham)
    {
        $validated = $request->validate([
            'ly_do_huy' => 'nullable|string|max:255',
        ]);

        $account = $request->attributes->get('auth_account');
        $role = strtolower((string) ($account->VaiTro ?? ''));
        $isHospitalCancel = in_array($role, ['admin', 'checkin', 'receptionist', 'nhanvien'], true);

        $lichKham = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->where('lk.MaLichKham', $maLichKham)
            ->whereNull('lk.deleted_at')
            ->select('lk.*', 'llv.Ngay', 'llv.MaBacSi', 'bs.ChuyenKhoa', 'ck.GioBatDau')
            ->first();

        if (!$lichKham) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám'], 404);
        }

        if (!$isHospitalCancel) {
            $ownBnIds = DB::table('benhnhan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->pluck('MaBenhNhan')
                ->map(fn ($id) => (int) $id)
                ->all();
            if (!in_array((int) $lichKham->MaBenhNhan, $ownBnIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền hủy lịch khám này'], 403);
            }
        }

        if (in_array($lichKham->TrangThai, ['cancelled', 'completed', 'rejected', 'examining', 'cho_ket_qua_xn'], true) || !empty($lichKham->ThoiDiemCheckIn)) {
            return response()->json(['success' => false, 'message' => 'Lịch khám không thể hủy ở trạng thái hiện tại'], 422);
        }

        $maKhoa = $lichKham->ChuyenKhoa
            ? DB::table('khoa')->where('TenKhoa', $lichKham->ChuyenKhoa)->value('MaKhoa')
            : null;
        $policy = self::resolvePolicy($maKhoa ? (int) $maKhoa : null, (int) $lichKham->MaBacSi);
        $appointmentTime = Carbon::parse(substr((string) $lichKham->Ngay, 0, 10) . ' ' . ($lichKham->GioBatDau ?? '07:00:00'));
        $hoursRemaining = now()->diffInHours($appointmentTime, false);

        $trangThaiCoc = $lichKham->trang_thai_coc;
        if ($lichKham->trang_thai_coc === 'da_coc') {
            if ($isHospitalCancel || $hoursRemaining >= (int) $policy->hoan_coc_truoc_gio) {
                $trangThaiCoc = 'hoan_coc';
            } else {
                $trangThaiCoc = 'mat_coc';
            }
        }

        DB::transaction(function () use ($maLichKham, $trangThaiCoc, $validated, $account) {
            DB::table('lichkham')->where('MaLichKham', $maLichKham)->update([
                'TrangThai' => 'cancelled',
                'trang_thai_coc' => $trangThaiCoc,
                'ly_do_huy' => $validated['ly_do_huy'] ?? 'Hủy lịch hẹn',
                'nguoi_huy' => $account->MaTaiKhoan ?? null,
            ]);

            DB::table('slot_kham')
                ->where('MaLichKham', $maLichKham)
                ->where('trang_thai', 'da_dat')
                ->update([
                    'trang_thai' => 'trong',
                    'MaLichKham' => null,
                    'updated_at' => now(),
                ]);

            // Đồng bộ Thu ngân / Hóa đơn: hủy hóa đơn cọc đang chờ thanh toán (tránh treo nợ ảo)
            DB::table('hoadon')
                ->where('MaLichKham', $maLichKham)
                ->where('LoaiHoaDon', 'dat_coc')
                ->where('TrangThai', 'pending')
                ->whereNull('deleted_at')
                ->update([
                    'TrangThai' => 'cancelled',
                ]);
        });

        try {
            if ($account) {
                DB::table('thong_bao')->insert([
                    'ma_tai_khoan' => $account->MaTaiKhoan,
                    'loai' => 'lich_kham',
                    'tieu_de' => 'Đã hủy lịch khám #' . $maLichKham,
                    'noi_dung' => 'Lịch khám #' . $maLichKham . ' đã được hủy thành công.' . ($trangThaiCoc === 'hoan_coc' ? ' Tiền cọc đủ điều kiện hoàn lại.' : ''),
                    'kenh' => 'app',
                    'la_khan_cap' => 0,
                    'trang_thai' => 'da_gui',
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $ignore) {
        }

        AuditLogger::log('cancel_with_policy', 'lichkham', $maLichKham, ['TrangThai' => $lichKham->TrangThai], [
            'TrangThai' => 'cancelled',
            'trang_thai_coc' => $trangThaiCoc,
        ], $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã hủy lịch khám theo chính sách',
            'data' => [
                'MaLichKham' => $maLichKham,
                'TrangThai' => 'cancelled',
                'trang_thai_coc' => $trangThaiCoc,
            ],
        ]);
    }

    /**
     * Danh sách nhắc lịch tái khám của bệnh nhân (MediCore 15.2).
     * GET /benhnhan/nhac-tai-kham
     */
    public function followUpReminders(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $bnIds = DB::table('benhnhan')
            ->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->pluck('MaBenhNhan')
            ->all();

        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $reminders = DB::table('ketluankham as kl')
            ->join('lichkham as lk', 'kl.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('bacsi as bs', 'kl.MaBacSi', '=', 'bs.MaBacSi')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNotNull('kl.ngay_tai_kham')
            ->whereDate('kl.ngay_tai_kham', '>=', now()->toDateString())
            ->whereNull('kl.deleted_at')
            ->whereNull('lk.deleted_at')
            ->select(
                'kl.MaKetLuanKham',
                'kl.MaLichKham as lich_hen_goc_id',
                'lk.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'kl.MaBacSi',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa',
                'kl.ChanDoan',
                'kl.ngay_tai_kham'
            )
            ->orderBy('kl.ngay_tai_kham')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $reminders,
        ]);
    }
}
