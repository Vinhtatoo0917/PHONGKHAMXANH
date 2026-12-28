<?php

namespace App\Http\Controllers\cashier;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;



class HoaDonController extends Controller
{
    /**
     * Lấy danh sách hóa đơn chưa thanh toán đầy đủ trường nghiệp vụ (Bệnh nhân, BHYT, Bác sĩ/Khoa, RULE-08 ký hồ sơ, Đơn thuốc chờ Dược)
     * GET /cashier/unpaid-invoices
     */
    public function getUnpaidInvoices(Request $request)
    {
        try {
            $date = $request->query('date');

            $query = DB::table('hoadon as hd')
                ->leftJoin('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
                ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
                ->leftJoin('lichkham as lk', 'hd.MaLichKham', '=', 'lk.MaLichKham')
                ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
                ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
                ->whereNull('hd.deleted_at')
                ->whereIn('hd.TrangThai', ['pending', 'unpaid', 'thanh_toan_1_phan'])
                ->select(
                    'hd.MaHoaDon',
                    'hd.MaLichKham',
                    'hd.MaBenhNhan',
                    'hd.LoaiHoaDon',
                    DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                    'bn.BHYT',
                    'bn.ngaysinh',
                    'bn.gioitinh',
                    'bn.diachi',
                    'skb.ma_so_kham',
                    DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as SdtBenhNhan"),
                    'llv.Ngay as NgayKham',
                    'lk.TrangThai as TrangThaiLichKham',
                    'lk.tien_coc',
                    'lk.trang_thai_coc',
                    DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                    'k.TenKhoa',
                    'hd.TongTien',
                    'hd.GiamBHYT',
                    'hd.GiamBHYT as TienBHYTChiTra',
                    'hd.da_coc',
                    'hd.SoTienPhaiTra',
                    'hd.TrangThai',
                    'hd.NgayTao'
                );

            if ($date) {
                $query->whereBetween('hd.NgayTao', [$date . ' 00:00:00', $date . ' 23:59:59']);
            }

            $invoices = $query->orderByDesc('hd.NgayTao')->orderByDesc('hd.MaHoaDon')->get();

            // Gắn thêm trạng thái RULE-08 (ký hồ sơ BS), chẩn đoán, đơn thuốc chờ Dược, nội trú
            $lkIds = $invoices->pluck('MaLichKham')->filter()->unique()->values()->all();
            $klMap = $lkIds
                ? DB::table('ketluankham')
                    ->whereIn('MaLichKham', $lkIds)
                    ->whereNull('deleted_at')
                    ->get(['MaLichKham', 'ChanDoan', 'ma_icd10_chinh', 'ky_luc'])
                    ->keyBy('MaLichKham')
                : collect();
            $rxMap = $lkIds
                ? DB::table('donthuoc')
                    ->whereIn('MaLichKham', $lkIds)
                    ->whereNull('deleted_at')
                    ->get(['MaLichKham', 'MaDonThuoc', 'trang_thai'])
                    ->keyBy('MaLichKham')
                : collect();
            $inpSet = $lkIds
                ? DB::table('nhapvien')->whereIn('MaLichKham', $lkIds)->pluck('MaLichKham')->flip()
                : collect();
            $itemBreakdowns = $invoices->isNotEmpty()
                ? DB::table('ct_hoadon')
                    ->whereIn('MaHoaDon', $invoices->pluck('MaHoaDon')->all())
                    ->select(
                        'MaHoaDon',
                        DB::raw('COUNT(*) as cnt'),
                        DB::raw("SUM(CASE WHEN Loai IN ('dich_vu', 'kham') THEN ThanhTien ELSE 0 END) as tien_kham"),
                        DB::raw("SUM(CASE WHEN Loai = 'thuoc' THEN ThanhTien ELSE 0 END) as tien_thuoc"),
                        DB::raw("SUM(CASE WHEN Loai NOT IN ('dich_vu', 'kham', 'thuoc', 'dat_coc') THEN ThanhTien ELSE 0 END) as tien_phat_sinh")
                    )
                    ->groupBy('MaHoaDon')
                    ->get()
                    ->keyBy('MaHoaDon')
                : collect();

            foreach ($invoices as $inv) {
                $kl = $inv->MaLichKham ? ($klMap[$inv->MaLichKham] ?? null) : null;
                $rx = $inv->MaLichKham ? ($rxMap[$inv->MaLichKham] ?? null) : null;
                $isInpatient = $inv->MaLichKham && isset($inpSet[$inv->MaLichKham]);

                $inv->ChanDoan = $kl->ChanDoan ?? null;
                $inv->ma_icd10_chinh = $kl->ma_icd10_chinh ?? null;
                $inv->ky_luc = $kl->ky_luc ?? null;
                // RULE-08 chỉ chặn khi là ngoại trú (không phải dat_coc, không phải nội trú) VÀ có ketluankham nhưng chưa ký (ky_luc IS NULL)
                $inv->cho_bs_ky = ($inv->LoaiHoaDon !== 'dat_coc' && !$isInpatient && $kl && empty($kl->ky_luc));
                $inv->la_noi_tru = $isInpatient || ($inv->LoaiHoaDon === 'noi_tru');
                $inv->MaDonThuoc = $rx->MaDonThuoc ?? null;
                $inv->TrangThaiDonThuoc = $rx->trang_thai ?? null;
                $bd = $itemBreakdowns[$inv->MaHoaDon] ?? null;
                $inv->so_dong_chi_tiet = (int) ($bd->cnt ?? 0);
                $inv->tien_kham = (float) ($bd->tien_kham ?? 0);
                $inv->tien_thuoc = (float) ($bd->tien_thuoc ?? 0);
                $inv->tien_phat_sinh = (float) ($bd->tien_phat_sinh ?? 0);
            }

            return response()->json([
                'success' => true,
                'data' => $invoices,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Thống kê tổng quan Dashboard Thu ngân & BHYT (Hôm nay + Toàn hệ thống + Cơ cấu PTTT + Nội trú + Lương)
     * GET /cashier/today-statistics
     */
    public function getTodayStatistics(Request $request)
    {
        try {
            $today = Carbon::today()->toDateString();

            // 1. Hóa đơn chờ thu (toàn bộ pending/unpaid/thanh_toan_1_phan)
            $pendingStats = DB::table('hoadon')
                ->whereNull('deleted_at')
                ->whereIn('TrangThai', ['pending', 'unpaid', 'thanh_toan_1_phan'])
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(SoTienPhaiTra), 0) as amt, COALESCE(SUM(GiamBHYT), 0) as bhyt')
                ->first();

            // 2. Hóa đơn đã thanh toán hôm nay (sargable range tận dụng index NgayTao / ThoiDiem)
            $todayStart = $today . ' 00:00:00';
            $todayEnd = $today . ' 23:59:59';
            $paidToday = DB::table('hoadon as hd')
                ->whereNull('hd.deleted_at')
                ->where('hd.TrangThai', 'paid')
                ->where(function ($q) use ($todayStart, $todayEnd) {
                    $q->whereBetween('hd.NgayTao', [$todayStart, $todayEnd])
                        ->orWhereExists(function ($sub) use ($todayStart, $todayEnd) {
                            $sub->select(DB::raw(1))
                                ->from('thanhtoan as tt')
                                ->whereColumn('tt.MaHoaDon', 'hd.MaHoaDon')
                                ->whereIn('tt.TrangThai', ['thanh_cong', 'completed', 'paid', 'success'])
                                ->whereBetween('tt.ThoiDiem', [$todayStart, $todayEnd]);
                        });
                })
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(hd.SoTienPhaiTra), 0) as rev, COALESCE(SUM(hd.GiamBHYT), 0) as bhyt')
                ->first();

            $paidAll = DB::table('hoadon')
                ->whereNull('deleted_at')
                ->where('TrangThai', 'paid')
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(SoTienPhaiTra), 0) as rev, COALESCE(SUM(GiamBHYT), 0) as bhyt')
                ->first();

            // 3. Cơ cấu giao dịch theo phương thức thanh toán (Hôm nay & Toàn hệ thống)
            $pmTodayRows = DB::table('thanhtoan')
                ->whereIn('TrangThai', ['thanh_cong', 'completed', 'paid', 'success'])
                ->whereBetween('ThoiDiem', [$todayStart, $todayEnd])
                ->selectRaw('PhuongThuc, loai_giao_dich, COUNT(*) as cnt, COALESCE(SUM(SoTien), 0) as amt')
                ->groupBy('PhuongThuc', 'loai_giao_dich')
                ->get();

            $pmAllRows = DB::table('thanhtoan')
                ->whereIn('TrangThai', ['thanh_cong', 'completed', 'paid', 'success'])
                ->selectRaw('PhuongThuc, loai_giao_dich, COUNT(*) as cnt, COALESCE(SUM(SoTien), 0) as amt')
                ->groupBy('PhuongThuc', 'loai_giao_dich')
                ->get();

            $summarizePm = function ($rows) {
                $out = ['cash' => 0.0, 'cash_cnt' => 0, 'transfer' => 0.0, 'transfer_cnt' => 0, 'vnpay' => 0.0, 'vnpay_cnt' => 0, 'advance' => 0.0, 'advance_cnt' => 0, 'total' => 0.0];
                foreach ($rows as $r) {
                    $amt = (float) ($r->amt ?? 0);
                    $cnt = (int) ($r->cnt ?? 0);
                    $pm = strtolower((string) ($r->PhuongThuc ?? ''));
                    if ($r->loai_giao_dich === 'tam_ung') {
                        $out['advance'] += $amt;
                        $out['advance_cnt'] += $cnt;
                    }
                    if (in_array($pm, ['cash', 'tien_mat'], true)) {
                        $out['cash'] += $amt;
                        $out['cash_cnt'] += $cnt;
                    } elseif (in_array($pm, ['vnpay', 'payos'], true)) {
                        $out['vnpay'] += $amt;
                        $out['vnpay_cnt'] += $cnt;
                    } else {
                        $out['transfer'] += $amt;
                        $out['transfer_cnt'] += $cnt;
                    }
                    $out['total'] += $amt;
                }
                return $out;
            };

            $pmToday = $summarizePm($pmTodayRows);
            $pmAll = $summarizePm($pmAllRows);

            // 4. Nội trú đang chờ quyết toán & Bảng lương chờ Kế toán duyệt
            $inpatientActive = DB::table('nhapvien')
                ->whereIn('TrangThai', ['dang_dieu_tri', 'cho_ra_vien'])
                ->count();

            $payrollPending = DB::table('bang_luong_thang')
                ->where('trang_thai', 'cho_ketoan_duyet')
                ->count();

            // 5. 20 giao dịch thu tiền gần nhất (kèm phương thức thanh toán)
            $recentTx = DB::table('thanhtoan as tt')
                ->leftJoin('hoadon as hd', 'tt.MaHoaDon', '=', 'hd.MaHoaDon')
                ->leftJoin('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->whereIn('tt.TrangThai', ['thanh_cong', 'completed', 'paid'])
                ->orderByDesc('tt.ThoiDiem')
                ->orderByDesc('tt.MaThanhToan')
                ->limit(20)
                ->select(
                    'tt.MaThanhToan',
                    'tt.MaHoaDon',
                    'tt.SoTien',
                    'tt.PhuongThuc',
                    'tt.loai_giao_dich',
                    'tt.ThoiDiem',
                    'hd.GiamBHYT',
                    'hd.LoaiHoaDon',
                    DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                    'bn.BHYT'
                )
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    // Backward-compatible fields
                    'total_pending' => (int) ($pendingStats->cnt ?? 0),
                    'total_paid' => (int) ($paidToday->cnt ?? 0),
                    'paid_count' => (int) ($paidToday->cnt ?? 0),
                    'total_amount' => (float) ($paidToday->rev ?? 0),
                    'total_revenue' => (float) ($paidToday->rev ?? 0),

                    // Rich Dashboard summary
                    'pending_count' => (int) ($pendingStats->cnt ?? 0),
                    'pending_amount' => (float) ($pendingStats->amt ?? 0),
                    'pending_bhyt' => (float) ($pendingStats->bhyt ?? 0),

                    'today_paid_count' => (int) ($paidToday->cnt ?? 0),
                    'today_revenue' => (float) ($pmToday['total'] > 0 ? $pmToday['total'] : ($paidToday->rev ?? 0)),
                    'today_bhyt' => (float) ($paidToday->bhyt ?? 0),
                    'pm_today' => $pmToday,

                    'all_paid_count' => (int) ($paidAll->cnt ?? 0),
                    'all_revenue' => (float) ($paidAll->rev ?? 0),
                    'all_bhyt' => (float) ($paidAll->bhyt ?? 0),
                    'pm_all' => $pmAll,

                    'inpatient_active_count' => (int) $inpatientActive,
                    'payroll_pending_count' => (int) $payrollPending,
                    'recent_transactions' => $recentTx,
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lấy tất cả hóa đơn (tất cả ngày, có filter)
     * GET /cashier/all-invoices?status=pending|paid|all&date_from=2026-01-01&date_to=2026-12-31&search=keyword
     */
    public function getAllInvoices(Request $request)
    {
        try {
            $status = $request->query('status', 'all');
            $dateFrom = $request->query('date_from');
            $dateTo = $request->query('date_to');
            $search = $request->query('search');

            $latestPmSub = DB::table('thanhtoan')
                ->whereIn('TrangThai', ['thanh_cong', 'completed', 'paid'])
                ->select('MaHoaDon', DB::raw('MAX(PhuongThuc) as PhuongThuc'), DB::raw('MAX(ThoiDiem) as ThoiDiemThanhToan'))
                ->groupBy('MaHoaDon');

            $query = DB::table('hoadon as hd')
                ->leftJoin('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->leftJoinSub($latestPmSub, 'pm', fn ($j) => $j->on('hd.MaHoaDon', '=', 'pm.MaHoaDon'))
                ->whereNull('hd.deleted_at')
                ->select(
                    'hd.MaHoaDon',
                    'hd.MaLichKham',
                    'hd.MaBenhNhan',
                    'hd.LoaiHoaDon',
                    DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                    'bn.BHYT',
                    'hd.TongTien',
                    'hd.GiamBHYT',
                    'hd.GiamBHYT as TienBHYTChiTra',
                    'hd.da_coc',
                    'hd.SoTienPhaiTra',
                    'hd.TrangThai',
                    'hd.NgayTao',
                    'pm.PhuongThuc',
                    'pm.ThoiDiemThanhToan'
                );

            if ($status !== 'all') {
                $query->where('hd.TrangThai', $status);
            }

            if ($dateFrom) {
                $query->where('hd.NgayTao', '>=', $dateFrom . ' 00:00:00');
            }

            if ($dateTo) {
                $query->where('hd.NgayTao', '<=', $dateTo . ' 23:59:59');
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('hd.MaHoaDon', 'like', "%{$search}%")
                      ->orWhereRaw("CONCAT(bn.ho, ' ', bn.ten) LIKE ?", ["%{$search}%"]);
                });
            }

            $invoices = $query->orderByDesc('hd.NgayTao')->orderByDesc('hd.MaHoaDon')->limit(200)->get();

            return response()->json([
                'success' => true,
                'data' => $invoices,
                'total' => $invoices->count(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cập nhật trạng thái thanh toán của hóa đơn
     * POST /cashier/invoices/{maHoaDon}/mark-paid
     */
    public function markInvoicePaid(Request $request, $maHoaDon)
    {
        try {
            $validated = $request->validate([
                'payment_method' => 'required|in:bank,cash,tien_mat,chuyen_khoan,bank_transfer,vnpay,payos',
            ]);
            $pmRaw = strtolower($validated['payment_method']);
            $normalizedPm = in_array($pmRaw, ['cash', 'tien_mat'], true)
                ? 'tien_mat'
                : (in_array($pmRaw, ['vnpay', 'payos'], true) ? $pmRaw : 'chuyen_khoan');
            $validated['payment_method'] = $normalizedPm;

            $invoice = DB::table('hoadon')
                ->where('MaHoaDon', $maHoaDon)
                ->whereNull('deleted_at')
                ->first();

            if (!$invoice) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy hóa đơn',
                ], 404);
            }

            if ($invoice->TrangThai === 'paid') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hóa đơn đã được thanh toán',
                ], 400);
            }

            // RULE-08: Hóa đơn ngoại trú (trừ hóa đơn đặt cọc trước khám) chỉ được chốt thu tiền sau khi bác sĩ ký hồ sơ bệnh án
            if (
                $invoice->LoaiHoaDon !== 'dat_coc' &&
                $invoice->MaLichKham &&
                !DB::table('nhapvien')->where('MaLichKham', $invoice->MaLichKham)->exists()
            ) {
                $unsigned = DB::table('ketluankham')
                    ->where('MaLichKham', $invoice->MaLichKham)
                    ->whereNull('deleted_at')
                    ->whereNull('ky_luc')
                    ->exists();
                if ($unsigned) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Hồ sơ bệnh án chưa được bác sĩ ký (RULE-08) — vui lòng yêu cầu bác sĩ ký trước khi thu tiền',
                    ], 422);
                }
            }

            // Lấy MaThuNgan từ token của thu ngân đang đăng nhập
            $token = $request->bearerToken();
            $maThuNgan = null;
            if ($token) {
                $taikhoan = \App\Services\TokenSecurityService::findAccountByAccessToken($token);
                if ($taikhoan) {
                    $maThuNgan = DB::table('nhanvienthungan')
                        ->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)
                        ->value('MaThuNgan');
                }
            }

            $alreadyPaid = false;
            DB::transaction(function () use ($maHoaDon, $validated, $maThuNgan, &$alreadyPaid) {
                $lockedInv = DB::table('hoadon')->where('MaHoaDon', $maHoaDon)->whereNull('deleted_at')->lockForUpdate()->first();
                if (!$lockedInv || $lockedInv->TrangThai === 'paid') {
                    $alreadyPaid = true;
                    return;
                }

                $isDeposit = ($lockedInv->LoaiHoaDon === 'dat_coc');

                DB::table('thanhtoan')->insert([
                    'MaHoaDon' => (int) $maHoaDon,
                    'MaThuNgan' => $maThuNgan,
                    'SoTien' => $lockedInv->SoTienPhaiTra,
                    'PhuongThuc' => $validated['payment_method'],
                    'TrangThai' => 'completed',
                    'loai_giao_dich' => $isDeposit ? 'dat_coc' : 'thanh_toan',
                    'khoa_idempotency' => 'cashier_hd_' . $maHoaDon,
                    'ThoiDiem' => Carbon::now(),
                ]);

                DB::table('hoadon')
                    ->where('MaHoaDon', $maHoaDon)
                    ->update(['TrangThai' => 'paid']);

                if ($isDeposit && !empty($lockedInv->MaLichKham)) {
                    $lk = DB::table('lichkham')->where('MaLichKham', $lockedInv->MaLichKham)->lockForUpdate()->first();
                    if ($lk) {
                        DB::table('lichkham')->where('MaLichKham', $lockedInv->MaLichKham)->update([
                            'tien_coc' => $lockedInv->SoTienPhaiTra,
                            'trang_thai_coc' => 'da_coc',
                            'TrangThai' => $lk->TrangThai === 'pending' ? 'confirmed' : $lk->TrangThai,
                        ]);
                    }
                } elseif (!empty($lockedInv->MaLichKham)) {
                    DB::table('lichkham')
                        ->where('MaLichKham', $lockedInv->MaLichKham)
                        ->update(['TrangThaiThanhToan' => 'paid']);
                }
            });

            if ($alreadyPaid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hóa đơn đã được thanh toán',
                ], 400);
            }

            AuditLogger::log(
                'mark_paid',
                'hoadon',
                $maHoaDon,
                ['TrangThai' => $invoice->TrangThai],
                ['TrangThai' => 'paid', 'PhuongThuc' => $validated['payment_method'], 'SoTien' => $invoice->SoTienPhaiTra],
                $request
            );

            // Đồng bộ thông báo realtime sang Bệnh nhân & Dược sĩ (nếu có đơn thuốc chờ phát FEFO)
            $syncedRxId = null;
            try {
                $bnInfo = DB::table('benhnhan')->where('MaBenhNhan', $invoice->MaBenhNhan)->first(['MaTaiKhoan', 'ho', 'ten']);
                $bnName = trim(($bnInfo->ho ?? '') . ' ' . ($bnInfo->ten ?? ''));
                $rx = ($invoice->MaLichKham && !in_array($invoice->LoaiHoaDon, ['can_lam_sang', 'dat_coc'], true))
                    ? DB::table('donthuoc')->where('MaLichKham', $invoice->MaLichKham)->whereNull('deleted_at')->whereNotIn('trang_thai', ['da_cap', 'da_huy'])->first(['MaDonThuoc'])
                    : null;
                $syncedRxId = $rx->MaDonThuoc ?? null;

                if ($bnInfo && !empty($bnInfo->MaTaiKhoan)) {
                    $soTienFmt = number_format((float) $invoice->SoTienPhaiTra, 0, ',', '.') . ' đ';
                    $msgBn = $invoice->LoaiHoaDon === 'dat_coc'
                        ? "Đã xác nhận thanh toán tiền cọc {$soTienFmt} cho hóa đơn #{$maHoaDon}. Lịch khám của bạn đã được xác nhận."
                        : ($syncedRxId
                            ? "Đã thanh toán thành công {$soTienFmt} cho hóa đơn #{$maHoaDon}. Vui lòng đến quầy Nhà thuốc để nhận đơn thuốc #{$syncedRxId}."
                            : "Đã thanh toán thành công {$soTienFmt} cho hóa đơn #{$maHoaDon}. Cảm ơn bạn đã sử dụng dịch vụ tại Bệnh viện MediCore.");
                    NotificationService::send((int) $bnInfo->MaTaiKhoan, 'thong_bao_chung', 'Xác nhận thanh toán viện phí', $msgBn);
                }

                if ($syncedRxId) {
                    $pharmacistIds = DB::table('taikhoan')->where('VaiTro', 'duocsi')->pluck('MaTaiKhoan');
                    foreach ($pharmacistIds as $dsAccId) {
                        NotificationService::send(
                            (int) $dsAccId,
                            'thong_bao_chung',
                            "Đơn thuốc #{$syncedRxId} đã thanh toán",
                            "Thu ngân đã thu tiền hóa đơn #{$maHoaDon} của BN {$bnName}. Đơn thuốc #{$syncedRxId} đã sẵn sàng xuất kho FEFO."
                        );
                    }
                }
            } catch (\Throwable $e) {
                // Không làm gián đoạn giao dịch thu tiền nếu gửi thông báo phụ gặp lỗi
            }

            return response()->json([
                'success' => true,
                'message' => $syncedRxId
                    ? "Đã thu tiền hóa đơn #{$maHoaDon} & đồng bộ sang Nhà thuốc (Đơn #{$syncedRxId})"
                    : "Đã xác nhận thanh toán hóa đơn #{$maHoaDon} thành công",
                'data' => [
                    'MaHoaDon' => $maHoaDon,
                    'TrangThai' => 'paid',
                    'PhuongThuc' => $validated['payment_method'],
                    'MaThuNgan' => $maThuNgan,
                    'MaDonThuoc' => $syncedRxId,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
