<?php

namespace App\Http\Controllers\benhnhan;

use App\Models\LichKham;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Services\SlotService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientJourneyController extends Controller
{
    private function myPatientIds(Request $request): array
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return [];
        }
        return DB::table('benhnhan')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->pluck('MaBenhNhan')
            ->all();
    }

    /**
     * Đổi lịch khám (Reschedule) giữ nguyên tiền cọc.
     * POST /lich-kham/{maLichKham}/doi-lich
     */
    public function reschedule(Request $request, int $maLichKham)
    {
        $account = $request->attributes->get('auth_account');
        $bnIds = $this->myPatientIds($request);

        $v = $request->validate([
            'ma_lich_lam_viec_moi' => 'required|integer|exists:lichlamviec,MaLichLamViec',
            'slot_id_moi' => 'nullable|integer|exists:slot_kham,id',
        ]);

        $lk = DB::table('lichkham')
            ->where('MaLichKham', $maLichKham)
            ->whereIn('MaBenhNhan', $bnIds)
            ->whereNull('deleted_at')
            ->first();

        if (!$lk) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám của bạn'], 404);
        }

        if (!in_array($lk->TrangThai, ['pending', 'confirmed'], true) || !empty($lk->ThoiDiemCheckIn)) {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ có thể đổi lịch khi chưa check-in và lịch đang ở trạng thái chờ khám',
            ], 422);
        }

        $newSchedule = DB::table('lichlamviec as llv')
            ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->where('llv.MaLichLamViec', $v['ma_lich_lam_viec_moi'])
            ->select(
                'llv.*',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'ck.SoLuongToiDa',
                'ck.TrangThai as CaTrangThai',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->first();

        if (!$newSchedule) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch làm việc mới'], 404);
        }

        if (($newSchedule->trang_thai ?? '') === 'da_huy' || ($newSchedule->CaTrangThai ?? '') === 'inactive') {
            return response()->json(['success' => false, 'message' => 'Ca khám mới đang tạm ngưng hoặc đã bị hủy'], 422);
        }

        $newDate = substr((string) $newSchedule->Ngay, 0, 10);
        if (
            $newDate < now()->toDateString() ||
            ($newDate === now()->toDateString() && !empty($newSchedule->GioKetThuc) && $newSchedule->GioKetThuc <= now()->format('H:i:s'))
        ) {
            return response()->json(['success' => false, 'message' => 'Không thể đổi sang ca khám đã qua giờ'], 422);
        }

        // SUP-06A: Dọn slot hết hạn giữ chỗ trước khi kiểm tra trạng thái slot mới
        SlotService::cleanupExpiredSlots();

        $slotError = null;
        DB::transaction(function () use ($lk, $newSchedule, $v, $bnIds, &$slotError) {
            $lockedLk = DB::table('lichkham')
                ->where('MaLichKham', $lk->MaLichKham)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (!$lockedLk || !in_array($lockedLk->TrangThai, ['pending', 'confirmed'], true) || !empty($lockedLk->ThoiDiemCheckIn)) {
                $slotError = ['code' => 422, 'message' => 'Lịch khám không còn hợp lệ để đổi'];
                return;
            }

            // Chặn đổi sang ca hoặc bác sĩ bị trùng lịch khác của cùng bệnh nhân trong ngày mới
            $conflictNewDay = DB::table('lichkham as lk2')
                ->join('lichlamviec as llv2', 'lk2.MaLichLamViec', '=', 'llv2.MaLichLamViec')
                ->where('lk2.MaBenhNhan', $lockedLk->MaBenhNhan)
                ->where('lk2.MaLichKham', '!=', $lockedLk->MaLichKham)
                ->whereNull('lk2.deleted_at')
                ->whereNotIn('lk2.TrangThai', ['cancelled', 'rejected', 'no-show', 'vang_mat'])
                ->whereDate('llv2.Ngay', substr((string) $newSchedule->Ngay, 0, 10))
                ->where(function ($q) use ($newSchedule) {
                    $q->where('llv2.MaCa', $newSchedule->MaCa)
                      ->orWhere('llv2.MaBacSi', $newSchedule->MaBacSi);
                })
                ->exists();

            if ($conflictNewDay) {
                $slotError = ['code' => 422, 'message' => 'Hồ sơ này đã có lịch khám khác trùng ca hoặc trùng bác sĩ vào ngày mới. Vui lòng chọn ca/ngày khác.'];
                return;
            }

            $bookedCount = DB::table('lichkham')
                ->where('MaLichLamViec', $newSchedule->MaLichLamViec)
                ->where('MaLichKham', '!=', $lk->MaLichKham)
                ->whereNull('deleted_at')
                ->whereNotIn('TrangThai', ['cancelled', 'rejected', 'no-show', 'vang_mat'])
                ->lockForUpdate()
                ->count();

            if ($newSchedule->SoLuongToiDa && $bookedCount >= (int) $newSchedule->SoLuongToiDa) {
                $slotError = ['code' => 422, 'message' => 'Ca khám mới đã đầy, vui lòng chọn ca khác'];
                return;
            }

            $claimedNewSlotId = null;
            if (!empty($v['slot_id_moi'])) {
                $newSlot = DB::table('slot_kham')
                    ->where('id', $v['slot_id_moi'])
                    ->where('MaLichLamViec', $newSchedule->MaLichLamViec)
                    ->lockForUpdate()
                    ->first();

                if (!$newSlot) {
                    $slotError = ['code' => 422, 'message' => 'Khung giờ mới không thuộc ca khám đã chọn'];
                    return;
                }

                if (($newSlot->kenh ?? 'online') !== 'online') {
                    $slotError = ['code' => 422, 'message' => 'Khung giờ mới chỉ dành cho đăng ký trực tiếp tại quầy'];
                    return;
                }

                $canClaim = (
                    $newSlot->trang_thai === 'trong' ||
                    ($newSlot->trang_thai === 'dang_giu' && in_array((int) $newSlot->khoa_boi, $bnIds, true))
                );

                if (!$canClaim) {
                    $slotError = ['code' => 409, 'message' => 'Khung giờ mới không khả dụng hoặc đã có người đặt'];
                    return;
                }

                // Giữ/chốt slot mới TRƯỚC khi giải phóng slot cũ
                DB::table('slot_kham')
                    ->where('id', $newSlot->id)
                    ->update([
                        'trang_thai' => 'da_dat',
                        'khoa_boi' => null,
                        'het_han_khoa' => null,
                        'MaLichKham' => $lk->MaLichKham,
                        'updated_at' => now(),
                    ]);
                $claimedNewSlotId = (int) $newSlot->id;
            } else {
                // Nếu ca mới có slot online khả dụng -> bắt buộc truyền slot_id_moi
                $hasOnlineSlots = DB::table('slot_kham')
                    ->where('MaLichLamViec', $newSchedule->MaLichLamViec)
                    ->where('kenh', 'online')
                    ->exists();
                if ($hasOnlineSlots) {
                    $slotError = ['code' => 422, 'message' => 'Vui lòng chọn khung giờ khám online cụ thể cho ca mới'];
                    return;
                }
            }

            // Chỉ giải phóng slot cũ SAU KHI đã xác nhận & chốt slot mới thành công
            $releaseQuery = DB::table('slot_kham')
                ->where('MaLichKham', $lk->MaLichKham)
                ->where('trang_thai', 'da_dat');
            if ($claimedNewSlotId) {
                $releaseQuery->where('id', '!=', $claimedNewSlotId);
            }
            $releaseQuery->update([
                'trang_thai' => 'trong',
                'MaLichKham' => null,
                'updated_at' => now(),
            ]);

            // Khóa dòng ca khám mới và cấp lại SoThuTu theo đúng ca khám đó
            DB::table('bacsi')->where('MaBacSi', $newSchedule->MaBacSi)->lockForUpdate()->first();
            $newStt = LichKham::nextQueueNumber((int) $newSchedule->MaLichLamViec, (int) $lk->MaLichKham);

            // Giữ nguyên trạng thái (không tự nâng pending -> confirmed nếu chưa cọc)
            DB::table('lichkham')
                ->where('MaLichKham', $lk->MaLichKham)
                ->update([
                    'MaLichLamViec' => $newSchedule->MaLichLamViec,
                    'SoThuTu' => $newStt,
                ]);
        });

        if ($slotError) {
            return response()->json(['success' => false, 'message' => $slotError['message']], $slotError['code']);
        }

        NotificationService::send(
            (int) $account->MaTaiKhoan,
            'thong_bao_chung',
            'Đổi lịch khám thành công',
            "Lịch khám #{$lk->MaLichKham} đã được chuyển sang ngày {$newSchedule->Ngay} ({$newSchedule->TenCa}) với BS. {$newSchedule->TenBacSi}. Tiền cọc được giữ nguyên."
        );

        return response()->json([
            'success' => true,
            'message' => 'Đổi lịch khám thành công (giữ nguyên tiền cọc)',
            'data' => [
                'MaLichKham' => $lk->MaLichKham,
                'MaLichLamViec' => $newSchedule->MaLichLamViec,
                'Ngay' => $newSchedule->Ngay,
                'TenCa' => $newSchedule->TenCa,
                'TenBacSi' => $newSchedule->TenBacSi,
                'tien_coc' => $lk->tien_coc ?? 0,
                'trang_thai_coc' => $lk->trang_thai_coc ?? null,
            ],
        ]);
    }

    /**
     * Lộ trình khám realtime trong ngày cho Bệnh nhân (Patient Journey Tracker).
     * GET /benhnhan/lo-trinh-kham/{maLichKham}
     */
    public function journeyTracker(Request $request, int $maLichKham)
    {
        $bnIds = $this->myPatientIds($request);
        $visit = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->where('lk.MaLichKham', $maLichKham)
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNull('lk.deleted_at')
            ->select(
                'lk.*',
                'llv.Ngay',
                'ck.TenCa',
                'pk.TenPhong',
                'pk.Khu',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->first();

        if (!$visit) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám'], 404);
        }

        $hasVitals = DB::table('sinh_hieu')->where('MaLichKham', $maLichKham)->exists();
        $hasConclusion = DB::table('ketluankham')->where('MaLichKham', $maLichKham)->whereNull('deleted_at')->exists();

        $clsOrders = DB::table('phieuchidinh as pcd')
            ->join('chitietphieuchidinh as ct', 'pcd.MaPhieu', '=', 'ct.MaPhieu')
            ->leftJoin('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('pcd.MaLichKham', $maLichKham)
            ->whereNull('pcd.deleted_at')
            ->select('pcd.MaPhieu', 'dv.TenDichVu', 'ct.TrangThai', 'ct.KetQua')
            ->get();

        $allInvoices = DB::table('hoadon')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->whereNotIn('TrangThai', ['cancelled', 'da_huy'])
            ->orderBy('MaHoaDon')
            ->get();

        $depositInvoices = $allInvoices->filter(fn($h) => ($h->LoaiHoaDon ?? '') === 'dat_coc');
        $serviceInvoices = $allInvoices->filter(fn($h) => ($h->LoaiHoaDon ?? '') !== 'dat_coc');

        $donThuoc = DB::table('donthuoc')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->orderByDesc('MaDonThuoc')
            ->first();

        $isNoShow = ($visit->TrangThai ?? '') === 'no-show';
        $isCancelled = in_array($visit->TrangThai ?? '', ['cancelled', 'da_huy', 'rejected'], true);
        $isClosedWithoutExam = $isNoShow || $isCancelled;

        $checkedIn = !empty($visit->ThoiDiemCheckIn);
        $clsTotal = $clsOrders->count();
        $clsPending = $clsOrders->filter(fn($c) => empty($c->KetQua) && ($c->TrangThai ?? '') !== 'completed')->count();
        $examDone = $visit->TrangThai === 'completed' || $hasConclusion;
        $examInProgress = in_array($visit->TrangThai, ['examining', 'cho_ket_qua_xn'], true) || ($checkedIn && $hasVitals);

        $depositStatus = (string) ($visit->trang_thai_coc ?? '');
        $depositAmount = (float) ($visit->tien_coc ?? 0);
        if ($depositAmount <= 0 && $depositInvoices->isNotEmpty()) {
            $depositAmount = (float) $depositInvoices->sum('TongTien');
        }
        $hasDepositFlow = $depositAmount > 0 || $depositInvoices->isNotEmpty() || in_array($depositStatus, ['chua_coc', 'da_coc', 'mat_coc', 'hoan_coc'], true);
        $depositPaid = $depositInvoices->contains(fn($h) => in_array($h->TrangThai ?? '', ['paid', 'da_thanh_toan'], true))
            || in_array($depositStatus, ['da_coc', 'mat_coc', 'hoan_coc'], true);
        $fmtDeposit = number_format($depositAmount, 0, ',', '.') . 'đ';

        $serviceUnpaid = $serviceInvoices->filter(fn($h) => !in_array($h->TrangThai ?? '', ['paid', 'da_thanh_toan'], true));
        $serviceUnpaidCount = $serviceUnpaid->count();
        $serviceUnpaidAmount = (float) $serviceUnpaid->sum(fn($h) => (float) ($h->so_tien_benh_nhan_tra ?? $h->TongTien ?? 0));
        $servicePaidAmount = (float) $serviceInvoices
            ->filter(fn($h) => in_array($h->TrangThai ?? '', ['paid', 'da_thanh_toan'], true))
            ->sum(fn($h) => (float) ($h->so_tien_benh_nhan_tra ?? $h->TongTien ?? 0));
        $allServicePaid = $serviceInvoices->isNotEmpty() && $serviceUnpaidCount === 0;
        $fmtUnpaid = number_format($serviceUnpaidAmount, 0, ',', '.') . 'đ';
        $fmtPaidService = number_format($servicePaidAmount, 0, ',', '.') . 'đ';

        $rxStatus = strtolower((string) ($donThuoc->trang_thai ?? $donThuoc->TrangThai ?? ''));
        $rxDispensed = $donThuoc && in_array($rxStatus, ['da_cap', 'da_phat', 'completed'], true);

        $roomLabel = trim(($visit->TenPhong ?? 'Phòng khám') . ($visit->Khu ? " ({$visit->Khu})" : ''));

        $steps = [];

        if ($hasDepositFlow) {
            if ($depositStatus === 'mat_coc') {
                $depStepStatus = 'skipped';
                $depDetail = "Đã đóng cọc {$fmtDeposit} • Mất cọc do quá giờ / không đến khám";
            } elseif ($depositStatus === 'hoan_coc') {
                $depStepStatus = 'completed';
                $depDetail = "Đã hoàn lại tiền cọc {$fmtDeposit} theo chính sách";
            } elseif ($depositPaid) {
                $depStepStatus = 'completed';
                $depDetail = "Đã đóng cọc giữ lịch {$fmtDeposit} (khấu trừ vào viện phí cuối buổi — chưa phải toàn bộ viện phí)";
            } else {
                $depStepStatus = $isClosedWithoutExam ? 'skipped' : 'current';
                $depDetail = $isClosedWithoutExam
                    ? 'Lịch khám đã hủy / quá giờ trước khi đóng cọc'
                    : "Cần đóng cọc giữ lịch {$fmtDeposit} qua PayOS QR hoặc quầy Thu ngân";
            }

            $steps[] = [
                'key' => 'deposit',
                'title' => 'Đặt cọc giữ lịch hẹn',
                'status' => $depStepStatus,
                'detail' => $depDetail,
            ];
        }

        $steps[] = [
            'key' => 'checkin',
            'title' => 'Check-in & Lấy số thứ tự',
            'status' => $checkedIn
                ? 'completed'
                : ($isClosedWithoutExam ? 'skipped' : ($hasDepositFlow && !$depositPaid ? 'pending' : 'current')),
            'detail' => $checkedIn
                ? ($visit->SoThuTu !== null ? "Đã check-in • STT #{$visit->SoThuTu}" : 'Đã tiếp nhận (Nội trú / Cấp cứu)')
                : ($isNoShow
                    ? 'Đã quá giờ khám (không đến check-in)'
                    : ($isCancelled ? 'Lịch khám đã hủy' : 'Mở app tại bệnh viện (tự động check-in GPS) hoặc xác nhận tại quầy')),
        ];

        $steps[] = [
            'key' => 'vitals',
            'title' => 'Đo sinh hiệu (Điều dưỡng)',
            'status' => $hasVitals ? 'completed' : ($isClosedWithoutExam ? 'skipped' : ($checkedIn ? 'current' : 'pending')),
            'detail' => $hasVitals
                ? 'Đã ghi nhận mạch, huyết áp, nhiệt độ, BMI'
                : ($isClosedWithoutExam ? 'Không thực hiện' : 'Vui lòng đến bàn Điều dưỡng đo sinh hiệu'),
        ];

        $steps[] = [
            'key' => 'exam',
            'title' => 'Khám Bác sĩ chuyên khoa',
            'status' => $examDone ? 'completed' : ($isClosedWithoutExam ? 'skipped' : ($examInProgress ? 'current' : 'pending')),
            'detail' => "{$roomLabel} • BS. {$visit->TenBacSi}",
        ];

        $steps[] = [
            'key' => 'cls',
            'title' => 'Xét nghiệm & Chẩn đoán hình ảnh',
            'status' => $clsTotal === 0 ? 'skipped' : ($clsPending === 0 ? 'completed' : 'current'),
            'detail' => $clsTotal === 0
                ? 'Không có chỉ định CLS'
                : ($clsPending === 0 ? "Đã hoàn tất {$clsTotal}/{$clsTotal} dịch vụ CLS" : "Còn {$clsPending}/{$clsTotal} dịch vụ chờ thực hiện/kết quả"),
        ];

        if ($serviceInvoices->isEmpty()) {
            $payStatus = $isClosedWithoutExam ? 'skipped' : 'pending';
            $payDetail = $isClosedWithoutExam
                ? 'Không phát sinh viện phí khám do lịch đã hủy / vắng mặt'
                : 'Chưa phát sinh viện phí cuối buổi (tiền cọc tách riêng; thanh toán khám + CLS + thuốc sau khi khám)';
        } elseif ($allServicePaid) {
            $payStatus = 'completed';
            $deductTxt = ($depositPaid && $depositStatus !== 'mat_coc' && $depositAmount > 0)
                ? " • đã khấu trừ cọc {$fmtDeposit}"
                : '';
            $payDetail = "Đã thanh toán đầy đủ toàn bộ viện phí ({$fmtPaidService}{$deductTxt})";
        } else {
            $payStatus = 'current';
            $payDetail = "Còn {$serviceUnpaidCount} hóa đơn viện phí chưa thanh toán ({$fmtUnpaid}, đã trừ cọc nếu có). Thanh toán qua PayOS QR hoặc quầy Thu ngân";
        }

        $steps[] = [
            'key' => 'payment',
            'title' => 'Thanh toán toàn bộ Viện phí / BHYT',
            'status' => $payStatus,
            'detail' => $payDetail,
        ];

        $steps[] = [
            'key' => 'pharmacy',
            'title' => 'Nhận thuốc tại Nhà thuốc',
            'status' => !$donThuoc ? 'skipped' : ($rxDispensed ? 'completed' : ($allServicePaid ? 'current' : 'pending')),
            'detail' => !$donThuoc
                ? 'Không có đơn thuốc'
                : ($rxDispensed ? 'Đã nhận thuốc đầy đủ' : "Đơn thuốc #{$donThuoc->MaDonThuoc} — thanh toán xong đến Quầy Dược nhận thuốc"),
        ];

        $currentStep = collect($steps)->firstWhere('status', 'current');
        if ($isNoShow) {
            $nextInstruction = 'Lịch khám đã quá giờ (vắng mặt)' . ($depositStatus === 'mat_coc' ? " • Mất cọc {$fmtDeposit} theo chính sách." : '.');
        } elseif ($isCancelled) {
            $nextInstruction = 'Lịch khám đã được hủy' . ($depositStatus === 'hoan_coc' ? " • Tiền cọc {$fmtDeposit} đã được xử lý hoàn." : '.');
        } else {
            $nextInstruction = $currentStep
                ? "{$currentStep['title']}: {$currentStep['detail']}"
                : 'Bạn đã hoàn thành toàn bộ quy trình khám hôm nay. Chúc bạn mau khỏe!';
        }

        return response()->json([
            'success' => true,
            'data' => [
                'MaLichKham' => $visit->MaLichKham,
                'Ngay' => $visit->Ngay,
                'TenCa' => $visit->TenCa,
                'SoThuTu' => $visit->SoThuTu,
                'TrangThai' => $visit->TrangThai,
                'next_instruction' => $nextInstruction,
                'steps' => $steps,
            ],
        ]);
    }

    /**
     * Theo dõi Nội trú & Tạm ứng viện phí cho Bệnh nhân / Người nhà.
     * GET /benhnhan/noi-tru-cua-toi
     */
    public function myInpatientStays(Request $request)
    {
        $bnIds = $this->myPatientIds($request);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $stays = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khu_dieu_tri as kz', 'pb.MaKhu', '=', 'kz.id')
            ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('xuatvien as xv', 'nv.MaNhapVien', '=', 'xv.MaNhapVien')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->orderByDesc('nv.MaNhapVien')
            ->select(
                'nv.*',
                'bn.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSiDieuTri"),
                'pb.TenPhong',
                'pb.LoaiPhong',
                'pb.GiaPhong',
                'kz.ten_khu as TenKhu',
                'kz.tang as Tang',
                'k.TenKhoa',
                'xv.NgayXuatVien',
                'xv.TinhTrangRaVien',
                'xv.LoiCanDan',
                'xv.kieu_xuat_vien'
            )
            ->limit(20)
            ->get();

        $lkIds = $stays->pluck('MaLichKham')->all();
        $advancesByLk = empty($lkIds) ? collect() : DB::table('hoadon as hd')
            ->join('thanhtoan as tt', 'hd.MaHoaDon', '=', 'tt.MaHoaDon')
            ->whereIn('hd.MaLichKham', $lkIds)
            ->whereNull('hd.deleted_at')
            ->whereIn('tt.TrangThai', ['completed', 'thanh_cong'])
            ->where(function ($q) {
                $q->where('tt.loai_giao_dich', 'tam_ung')
                    ->orWhereNull('tt.loai_giao_dich');
            })
            ->groupBy('hd.MaLichKham')
            ->select('hd.MaLichKham', DB::raw('SUM(tt.SoTien) as tong_da_dong'))
            ->pluck('tong_da_dong', 'MaLichKham');

        $nvIds = $stays->pluck('MaNhapVien')->all();
        $allNotes = empty($nvIds) ? collect() : DB::table('theodoinoitru')
            ->whereIn('MaNhapVien', $nvIds)
            ->orderByDesc('NgayGio')
            ->get()
            ->groupBy('MaNhapVien');

        $allOrders = empty($nvIds) ? collect() : DB::table('y_lenh as yl')
            ->leftJoin('thuoc as t', 'yl.MaThuoc', '=', 't.MaThuoc')
            ->whereIn('yl.MaNhapVien', $nvIds)
            ->orderByDesc('yl.id')
            ->select(
                'yl.id',
                'yl.MaNhapVien',
                'yl.loai_y_lenh',
                'yl.so_luong',
                'yl.noi_dung',
                'yl.muc_uu_tien',
                'yl.trang_thai',
                'yl.trang_thai_duoc',
                'yl.created_at',
                't.TenThuoc',
                't.DonViTinh'
            )
            ->get()
            ->groupBy('MaNhapVien');

        $enriched = $stays->map(function ($s) use ($advancesByLk, $allNotes, $allOrders) {
            $start = Carbon::parse($s->NgayNhap);
            $end = $s->NgayXuatVien ? Carbon::parse($s->NgayXuatVien) : now();
            $days = max(1, (int) ceil($start->diffInHours($end) / 24));
            $bedCost = $days * (float) ($s->GiaPhong ?? 0);
            $paid = (float) ($advancesByLk[$s->MaLichKham] ?? 0);
            $notesForStay = ($allNotes->get($s->MaNhapVien) ?? collect())->take(10)->values();
            $ordersForStay = ($allOrders->get($s->MaNhapVien) ?? collect())->take(15)->values();

            $s->so_ngay_nam = $days;
            $s->tien_giuong_tam_tinh = $bedCost;
            $s->tong_tam_ung_da_dong = $paid;
            $s->dien_bien_gan_nhat = $notesForStay->first();
            $s->dien_bien_list = $notesForStay;
            $s->y_lenh_list = $ordersForStay;
            return $s;
        });

        return response()->json(['success' => true, 'data' => $enriched]);
    }

    /**
     * Xuất toàn bộ dữ liệu Giấy tờ Y tế (Đơn thuốc, Kết quả CLS, Bệnh án, Biên lai) cho Bệnh nhân tải/in PDF.
     * GET /benhnhan/ho-so/{maLichKham}/giay-to
     */
    public function medicalDocuments(Request $request, int $maLichKham)
    {
        $bnIds = $this->myPatientIds($request);

        $visit = DB::table('lichkham as lk')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('lk.MaLichKham', $maLichKham)
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNull('lk.deleted_at')
            ->select(
                'lk.MaLichKham',
                'lk.TrangThai',
                'llv.Ngay as NgayKham',
                'pk.TenPhong',
                'bn.MaBenhNhan',
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.diachi',
                'bn.BHYT',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa',
                'bs.BangCap'
            )
            ->first();

        if (!$visit) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ khám của bạn'], 404);
        }

        $ketLuan = DB::table('ketluankham as kl')
            ->leftJoin('benh as b', 'kl.MaBenh', '=', 'b.MaBenh')
            ->where('kl.MaLichKham', $maLichKham)
            ->whereNull('kl.deleted_at')
            ->select('kl.*', 'b.TenBenh')
            ->first();

        if ($ketLuan) {
            $ketLuan->icd10_phu = DB::table('icd10_phu_cua_dot_kham')
                ->where('MaKetLuanKham', $ketLuan->MaKetLuanKham)
                ->select('ma_icd10', 'ten_benh')
                ->get();
        }

        $donThuoc = DB::table('donthuoc as dt')
            ->join('ct_donthuoc as ct', 'dt.MaDonThuoc', '=', 'ct.MaDonThuoc')
            ->leftJoin('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
            ->where('dt.MaLichKham', $maLichKham)
            ->whereNull('dt.deleted_at')
            ->select('dt.MaDonThuoc', 't.TenThuoc', 't.HamLuong', 't.DonViTinh', 'ct.SoLuong', 'ct.LieuDung')
            ->get();

        $clsItems = DB::table('phieuchidinh as pcd')
            ->join('chitietphieuchidinh as ct', 'pcd.MaPhieu', '=', 'ct.MaPhieu')
            ->leftJoin('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('pcd.MaLichKham', $maLichKham)
            ->whereNull('pcd.deleted_at')
            ->select('pcd.MaPhieu', 'dv.TenDichVu', 'ct.TrangThai', 'ct.KetQua', 'ct.ChiSo', 'ct.nhan_xet_bs_cdha', 'ct.danh_gia_bs', 'ct.muc_do_danh_gia', 'ct.NgayCoKetQua')
            ->get();

        $hoaDon = DB::table('hoadon')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->orderByDesc('MaHoaDon')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'hospital' => config('hospital'),
                'visit' => $visit,
                'ket_luan' => $ketLuan,
                'don_thuoc' => $donThuoc,
                'cls_items' => $clsItems,
                'hoa_don' => $hoaDon,
            ],
        ]);
    }
}
