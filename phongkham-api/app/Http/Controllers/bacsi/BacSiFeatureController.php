<?php

namespace App\Http\Controllers\bacsi;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BacSiFeatureController extends Controller
{
    private function currentDoctor(Request $request): ?object
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return null;
        }
        return DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->first();
    }

    /**
     * Danh sách mẫu đơn thuốc & mẫu chỉ định CLS của bác sĩ.
     * GET /bacsi/mau-nhanh
     */
    public function templatesIndex(Request $request)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $q = DB::table('mau_chi_dinh_bac_si')
            ->where('MaBacSi', $doc->MaBacSi)
            ->orderByDesc('id');

        if ($request->filled('loai')) {
            $q->where('loai', $request->query('loai'));
        }

        $rows = $q->get()->map(function ($r) {
            $r->chi_tiet = is_string($r->chi_tiet) ? (json_decode($r->chi_tiet, true) ?: []) : $r->chi_tiet;
            return $r;
        });

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Lưu mẫu đơn thuốc / mẫu chỉ định CLS mới.
     * POST /bacsi/mau-nhanh
     */
    public function templatesStore(Request $request)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $v = $request->validate([
            'loai' => 'required|in:don_thuoc,cls',
            'ten_mau' => 'required|string|max:160',
            'MaBenh' => 'nullable|integer',
            'chi_tiet' => 'required|array|min:1',
        ]);

        $id = DB::table('mau_chi_dinh_bac_si')->insertGetId([
            'MaBacSi' => $doc->MaBacSi,
            'loai' => $v['loai'],
            'ten_mau' => trim($v['ten_mau']),
            'MaBenh' => $v['MaBenh'] ?? null,
            'chi_tiet' => json_encode($v['chi_tiet'], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu mẫu nhanh thành công',
            'data' => ['id' => $id],
        ], 201);
    }

    /**
     * Xóa mẫu nhanh của bác sĩ.
     * DELETE /bacsi/mau-nhanh/{id}
     */
    public function templatesDestroy(Request $request, int $id)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $deleted = DB::table('mau_chi_dinh_bac_si')
            ->where('id', $id)
            ->where('MaBacSi', $doc->MaBacSi)
            ->delete();

        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy mẫu để xóa'], 404);
        }

        return response()->json(['success' => true, 'message' => 'Đã xóa mẫu nhanh']);
    }

    /**
     * CDSS: Kiểm tra dị ứng theo Sổ khám bệnh + Sinh hiệu & Tương tác thuốc / Trùng thuốc.
     * POST /bacsi/cdss/kiem-tra-don
     */
    public function checkPrescriptionSafety(Request $request)
    {
        $v = $request->validate([
            'ma_lich_kham' => 'required|integer',
            'thuoc_ids' => 'required|array',
            'thuoc_ids.*' => 'integer',
        ]);

        $lk = DB::table('lichkham')->where('MaLichKham', $v['ma_lich_kham'])->first();
        if (!$lk) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lượt khám'], 404);
        }

        $thuocIds = array_values(array_filter(array_map('intval', $v['thuoc_ids'])));
        $drugs = DB::table('thuoc')->whereIn('MaThuoc', $thuocIds)->get()->keyBy('MaThuoc');

        $allergySources = [];
        $shAllergy = trim((string) (DB::table('sinh_hieu')->where('MaLichKham', $lk->MaLichKham)->value('di_ung') ?? ''));
        if ($shAllergy !== '' && mb_strtolower($shAllergy) !== 'không') {
            $allergySources[] = $shAllergy;
        }
        $skbAllergy = trim((string) (DB::table('so_kham_benh')->where('MaBenhNhan', $lk->MaBenhNhan)->value('tien_su_di_ung') ?? ''));
        if ($skbAllergy !== '' && mb_strtolower($skbAllergy) !== 'không') {
            $allergySources[] = $skbAllergy;
        }

        $allergyText = mb_strtolower(implode(', ', $allergySources));
        $tokens = array_values(array_filter(array_map('trim', preg_split('/[,;|\/\n]+/', $allergyText) ?: []), fn($t) => mb_strlen($t) >= 2));

        $warnings = [];
        // 1. Check duplicate drugs in list
        $counts = array_count_values($thuocIds);
        foreach ($counts as $tid => $cnt) {
            if ($cnt > 1 && isset($drugs[$tid])) {
                $warnings[] = [
                    'type' => 'duplicate',
                    'severity' => 'medium',
                    'message' => "Thuốc {$drugs[$tid]->TenThuoc} đang bị chọn trùng {$cnt} lần trong đơn.",
                ];
            }
        }

        // 2. Check allergy match
        foreach (array_unique($thuocIds) as $tid) {
            $drug = $drugs->get($tid);
            if (!$drug) {
                continue;
            }
            $haystack = mb_strtolower($drug->TenThuoc . ' ' . ($drug->MoTa ?? ''));
            foreach ($tokens as $tok) {
                if (str_contains($haystack, $tok)) {
                    $warnings[] = [
                        'type' => 'allergy',
                        'severity' => 'high',
                        'message' => "Cảnh báo dị ứng: Bệnh nhân có tiền sử dị ứng \"{$tok}\" — trùng với {$drug->TenThuoc}!",
                    ];
                }
            }
            if ((int) ($drug->SoLuongTon ?? 0) <= 0) {
                $warnings[] = [
                    'type' => 'stock',
                    'severity' => 'medium',
                    'message' => "Thuốc {$drug->TenThuoc} hiện đang hết tồn kho (0 {$drug->DonViTinh}).",
                ];
            }
        }

        // 3. Check drug-drug interactions from tuong_tac_thuoc
        $uniqueIds = array_values(array_unique($thuocIds));
        if (count($uniqueIds) >= 2) {
            $interactions = DB::table('tuong_tac_thuoc')
                ->whereIn('thuoc_a_id', $uniqueIds)
                ->whereIn('thuoc_b_id', $uniqueIds)
                ->get();

            foreach ($interactions as $it) {
                $aName = $drugs->get($it->thuoc_a_id)->TenThuoc ?? ('#' . $it->thuoc_a_id);
                $bName = $drugs->get($it->thuoc_b_id)->TenThuoc ?? ('#' . $it->thuoc_b_id);
                $warnings[] = [
                    'type' => 'interaction',
                    'severity' => $it->muc_do === 'nghiem_trong' ? 'high' : 'medium',
                    'message' => "Tương tác thuốc ({$it->muc_do}): {$aName} + {$bName} — {$it->mo_ta}",
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'allergy_note' => implode('; ', $allergySources),
                'warnings' => $warnings,
            ],
        ]);
    }

    /**
     * Lịch sử kê đơn (để kê lại đơn cũ) & Diễn biến kết quả CLS của bệnh nhân.
     * GET /bacsi/benh-nhan/{maBenhNhan}/lich-su-chuyen-mon
     */
    public function patientClinicalHistory(Request $request, int $maBenhNhan)
    {
        $prescriptions = DB::table('donthuoc as dt')
            ->join('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('ketluankham as kl', 'lk.MaLichKham', '=', 'kl.MaLichKham')
            ->where('lk.MaBenhNhan', $maBenhNhan)
            ->whereNull('dt.deleted_at')
            ->orderByDesc('llv.Ngay')
            ->orderByDesc('dt.MaDonThuoc')
            ->limit(10)
            ->select('dt.MaDonThuoc', 'lk.MaLichKham', 'llv.Ngay as NgayKham', 'kl.ChanDoan', 'kl.ma_icd10_chinh')
            ->get();

        $rxIds = $prescriptions->pluck('MaDonThuoc')->all();
        $rxItems = empty($rxIds) ? collect() : DB::table('ct_donthuoc as ct')
            ->join('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
            ->whereIn('ct.MaDonThuoc', $rxIds)
            ->select('ct.MaDonThuoc', 'ct.MaThuoc', 't.TenThuoc', 't.DonViTinh', 'ct.SoLuong', 'ct.LieuDung', 't.SoLuongTon')
            ->get()
            ->groupBy('MaDonThuoc');

        $prescriptions = $prescriptions->map(function ($rx) use ($rxItems) {
            $rx->items = $rxItems->get($rx->MaDonThuoc, collect())->values();
            return $rx;
        });

        $clsHistory = DB::table('phieuchidinh as pcd')
            ->join('lichkham as lk', 'pcd.MaLichKham', '=', 'lk.MaLichKham')
            ->join('chitietphieuchidinh as ct', 'pcd.MaPhieu', '=', 'ct.MaPhieu')
            ->leftJoin('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('lk.MaBenhNhan', $maBenhNhan)
            ->whereNull('pcd.deleted_at')
            ->whereNotNull('ct.KetQua')
            ->orderByDesc('ct.NgayCoKetQua')
            ->orderByDesc('ct.MaChiTietPhieu')
            ->limit(30)
            ->select(
                'pcd.MaLichKham',
                'pcd.MaPhieu',
                'dv.TenDichVu',
                'ct.KetQua',
                'ct.ChiSo',
                'ct.la_gia_tri_nguy_hiem',
                'ct.NgayCoKetQua',
                'ct.muc_do_danh_gia'
            )
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'prescriptions' => $prescriptions,
                'cls_history' => $clsHistory,
            ],
        ]);
    }

    /**
     * Thống kê hiệu suất, đánh giá từ bệnh nhân & phiếu lương KPI cá nhân của bác sĩ.
     * GET /bacsi/thong-ke-ca-nhan
     */
    public function personalStats(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $curDoc = $this->currentDoctor($request);
        if (!$account || !$curDoc) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $isChief = (bool) ($curDoc->la_truong_khoa ?? false);
        $targetDoc = $curDoc;
        $targetAccountId = (int) $account->MaTaiKhoan;

        // Trưởng khoa có thể tra cứu KPI & Đánh giá khách quan của bác sĩ khác thuộc khoa mình
        if ($isChief && $request->filled('ma_bac_si') && $curDoc->MaKhoa) {
            $reqDocId = (int) $request->query('ma_bac_si');
            if ($reqDocId > 0 && $reqDocId !== (int) $curDoc->MaBacSi) {
                $colleague = DB::table('bacsi')
                    ->where('MaBacSi', $reqDocId)
                    ->where('MaKhoa', $curDoc->MaKhoa)
                    ->first();
                if ($colleague) {
                    $targetDoc = $colleague;
                    $targetAccountId = (int) $colleague->MaTaiKhoan;
                }
            }
        }

        $isViewingSelf = ((int) $targetDoc->MaBacSi === (int) $curDoc->MaBacSi);
        $doc = $targetDoc;

        $today = today()->toDateString();
        $monthStart = today()->startOfMonth()->toDateString();

        $tenKhoa = $doc->MaKhoa
            ? DB::table('khoa')->where('MaKhoa', $doc->MaKhoa)->value('TenKhoa')
            : null;

        $baseVisits = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->where('llv.MaBacSi', $doc->MaBacSi)
            ->whereNull('lk.deleted_at');

        $todayCount = (clone $baseVisits)->whereDate('llv.Ngay', $today)->count();
        $todayDone = (clone $baseVisits)->whereDate('llv.Ngay', $today)->where('lk.TrangThai', 'completed')->count();
        $monthCount = (clone $baseVisits)->whereDate('llv.Ngay', '>=', $monthStart)->count();
        $monthDone = (clone $baseVisits)->whereDate('llv.Ngay', '>=', $monthStart)->where('lk.TrangThai', 'completed')->count();
        $totalDone = (clone $baseVisits)->where('lk.TrangThai', 'completed')->count();
        $monthRate = $monthCount > 0 ? round(($monthDone / $monthCount) * 100, 1) : 0;

        $monthRxCount = DB::table('donthuoc')
            ->where('MaBacSi', $doc->MaBacSi)
            ->whereNull('deleted_at')
            ->whereDate('NgayKe', '>=', $monthStart)
            ->count();

        $monthClsCount = DB::table('phieuchidinh')
            ->where(function ($q) use ($doc) {
                $q->where('MaBacSi', $doc->MaBacSi)
                    ->orWhere('ma_bac_si_chi_dinh', $doc->MaBacSi);
            })
            ->whereNull('deleted_at')
            ->whereDate('NgayChiDinh', '>=', $monthStart)
            ->count();

        $monthErCount = DB::table('ho_so_cap_cuu')
            ->where('MaBacSi', $doc->MaBacSi)
            ->whereDate('thoi_diem_tiep_nhan', '>=', $monthStart)
            ->count();

        $raw7Days = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->where('llv.MaBacSi', $doc->MaBacSi)
            ->whereNull('lk.deleted_at')
            ->whereDate('llv.Ngay', '>=', today()->subDays(6)->toDateString())
            ->groupBy('llv.Ngay')
            ->orderBy('llv.Ngay')
            ->select(
                'llv.Ngay',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN lk.TrangThai = 'completed' THEN 1 ELSE 0 END) as completed")
            )
            ->get()
            ->keyBy('Ngay');

        $last7Days = collect();
        for ($i = 6; $i >= 0; $i--) {
            $dStr = today()->subDays($i)->toDateString();
            $row = $raw7Days->get($dStr);
            $tot = (int) ($row->total ?? 0);
            $comp = (int) ($row->completed ?? 0);
            $last7Days->push([
                'Ngay' => $dStr,
                'total' => $tot,
                'completed' => $comp,
                'rate' => $tot > 0 ? round(($comp / $tot) * 100) : 0,
            ]);
        }

        $reviews = DB::table('danh_gia_kham as dg')
            ->join('benhnhan as bn', 'dg.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('lichkham as lk', 'dg.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('ketluankham as kl', 'lk.MaLichKham', '=', 'kl.MaLichKham')
            ->where('dg.MaBacSi', $doc->MaBacSi)
            ->orderByDesc('dg.id')
            ->limit(50)
            ->select(
                'dg.id',
                'dg.MaLichKham',
                'dg.MaBenhNhan',
                'dg.so_sao',
                'dg.nhan_xet',
                'dg.created_at',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.gioitinh',
                'bn.ngaysinh',
                'bn.BHYT',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as sdt"),
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                'llv.Ngay as ngay_kham',
                'ck.TenCa as ca_kham',
                'lk.TrangThai as trang_thai_kham',
                'lk.ly_do_kham',
                'kl.ChanDoan',
                'kl.ma_icd10_chinh'
            )
            ->get();

        $avgStars = DB::table('danh_gia_kham')->where('MaBacSi', $doc->MaBacSi)->avg('so_sao');
        $totalReviews = DB::table('danh_gia_kham')->where('MaBacSi', $doc->MaBacSi)->count();
        $rawStarCounts = DB::table('danh_gia_kham')
            ->where('MaBacSi', $doc->MaBacSi)
            ->groupBy('so_sao')
            ->select('so_sao', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'so_sao');

        $starBreakdown = [];
        for ($s = 5; $s >= 1; $s--) {
            $starBreakdown[(string) $s] = (int) ($rawStarCounts[$s] ?? 0);
        }

        // Chỉ hiển thị phiếu lương cá nhân khi xem của chính mình (bảo mật thu nhập cá nhân)
        $payslips = $isViewingSelf
            ? DB::table('bang_luong_thang as bl')
                ->leftJoin('taikhoan as approver', 'bl.duyet_boi', '=', 'approver.MaTaiKhoan')
                ->where('bl.MaTaiKhoan', $targetAccountId)
                ->orderByDesc('bl.nam')
                ->orderByDesc('bl.thang')
                ->limit(12)
                ->select('bl.*', 'approver.email as nguoi_duyet_email')
                ->get()
            : collect();

        // Bảng so sánh KPI khách quan các bác sĩ trong khoa (chỉ dành cho Trưởng khoa)
        $deptDoctors = collect();
        if ($isChief && $curDoc->MaKhoa) {
            $docsInDept = DB::table('bacsi as bs')
                ->join('taikhoan as tk', 'bs.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
                ->where('bs.MaKhoa', $curDoc->MaKhoa)
                ->orderByDesc('bs.la_truong_khoa')
                ->orderBy('bs.ten')
                ->select(
                    'bs.MaBacSi',
                    'bs.MaTaiKhoan',
                    'bs.la_truong_khoa',
                    'bs.BangCap',
                    'bs.ChuyenKhoa',
                    'tk.sdt',
                    DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as HoTen")
                )
                ->get();

            $deptDocIds = $docsInDept->pluck('MaBacSi')->all();
            $deptAccIds = $docsInDept->pluck('MaTaiKhoan')->all();

            $visitsAgg = empty($deptDocIds) ? collect() : DB::table('lichkham as lk')
                ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->whereIn('llv.MaBacSi', $deptDocIds)
                ->whereNull('lk.deleted_at')
                ->whereDate('llv.Ngay', '>=', $monthStart)
                ->groupBy('llv.MaBacSi')
                ->select(
                    'llv.MaBacSi',
                    DB::raw('COUNT(*) as total'),
                    DB::raw("SUM(CASE WHEN lk.TrangThai = 'completed' THEN 1 ELSE 0 END) as completed")
                )
                ->get()
                ->keyBy('MaBacSi');

            $revAgg = empty($deptDocIds) ? collect() : DB::table('danh_gia_kham')
                ->whereIn('MaBacSi', $deptDocIds)
                ->groupBy('MaBacSi')
                ->select('MaBacSi', DB::raw('AVG(so_sao) as avg_s'), DB::raw('COUNT(*) as cnt'))
                ->get()
                ->keyBy('MaBacSi');

            $dutyAgg = empty($deptAccIds) ? collect() : DB::table('phan_cong_truc')
                ->whereIn('MaTaiKhoan', $deptAccIds)
                ->whereDate('ngay', '>=', $monthStart)
                ->groupBy('MaTaiKhoan')
                ->select('MaTaiKhoan', DB::raw('COUNT(*) as cnt'))
                ->pluck('cnt', 'MaTaiKhoan');

            $deptDoctors = $docsInDept->map(function ($d) use ($visitsAgg, $revAgg, $dutyAgg, $curDoc) {
                $va = $visitsAgg->get($d->MaBacSi);
                $ra = $revAgg->get($d->MaBacSi);
                $tot = (int) ($va->total ?? 0);
                $comp = (int) ($va->completed ?? 0);
                return [
                    'MaBacSi' => $d->MaBacSi,
                    'HoTen' => $d->HoTen,
                    'BangCap' => $d->BangCap,
                    'ChuyenKhoa' => $d->ChuyenKhoa,
                    'la_truong_khoa' => (bool) $d->la_truong_khoa,
                    'is_self' => ((int) $d->MaBacSi === (int) $curDoc->MaBacSi),
                    'sdt' => $d->sdt,
                    'month_total' => $tot,
                    'month_completed' => $comp,
                    'month_rate' => $tot > 0 ? round(($comp / $tot) * 100, 1) : 0,
                    'avg_stars' => ($ra && $ra->avg_s) ? round((float) $ra->avg_s, 2) : 0,
                    'total_reviews' => (int) ($ra->cnt ?? 0),
                    'month_duty_count' => (int) ($dutyAgg[$d->MaTaiKhoan] ?? 0),
                ];
            })->values();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'is_chief' => $isChief,
                'is_viewing_self' => $isViewingSelf,
                'self_ma_bac_si' => (int) $curDoc->MaBacSi,
                'dept_doctors' => $deptDoctors,
                'doctor' => [
                    'MaBacSi' => $doc->MaBacSi,
                    'ho_ten' => trim(($doc->ho ?? '') . ' ' . ($doc->ten ?? '')),
                    'ChuyenKhoa' => $doc->ChuyenKhoa ?? null,
                    'BangCap' => $doc->BangCap ?? null,
                    'ten_khoa' => $tenKhoa,
                    'la_truong_khoa' => (bool) ($doc->la_truong_khoa ?? false),
                ],
                'kpi' => [
                    'today_total' => $todayCount,
                    'today_completed' => $todayDone,
                    'month_total' => $monthCount,
                    'month_completed' => $monthDone,
                    'month_rate' => $monthRate,
                    'total_completed' => $totalDone,
                    'month_rx_count' => $monthRxCount,
                    'month_cls_count' => $monthClsCount,
                    'month_er_count' => $monthErCount,
                    'avg_stars' => $avgStars ? round((float) $avgStars, 2) : 0,
                    'total_reviews' => $totalReviews,
                    'star_breakdown' => $starBreakdown,
                ],
                'last_7_days' => $last7Days,
                'reviews' => $reviews,
                'payslips' => $payslips,
            ],
        ]);
    }

    /**
     * Danh sách đơn xin nghỉ phép / đổi ca trực của bác sĩ.
     * GET /bacsi/nghi-phep-doi-ca
     */
    public function leaveRequestsIndex(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $doc = $this->currentDoctor($request);
        if (!$account || !$doc) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $todayStr = today()->toDateString();
        $monthStartStr = today()->startOfMonth()->toDateString();
        $yearStartStr = today()->startOfYear()->toDateString();

        $requests = DB::table('don_xin_nghi_doi_ca as d')
            ->leftJoin('taikhoan as tk_rep', 'd.nguoi_nhan_thay_id', '=', 'tk_rep.MaTaiKhoan')
            ->leftJoin('bacsi as bs_rep', 'd.nguoi_nhan_thay_id', '=', 'bs_rep.MaTaiKhoan')
            ->leftJoin('taikhoan as tk_app', 'd.nguoi_duyet_id', '=', 'tk_app.MaTaiKhoan')
            ->leftJoin('phan_cong_truc as pct', 'd.phan_cong_truc_id', '=', 'pct.id')
            ->leftJoin('cakham as ck', 'pct.MaCa', '=', 'ck.MaCa')
            ->leftJoin('khoa as k_truc', 'pct.MaKhoa', '=', 'k_truc.MaKhoa')
            ->where('d.MaTaiKhoan', $account->MaTaiKhoan)
            ->orderByDesc('d.id')
            ->select(
                'd.*',
                'tk_rep.email as EmailNguoiNhanThay',
                'tk_rep.sdt as SdtNguoiNhanThay',
                DB::raw("TRIM(CONCAT(COALESCE(bs_rep.ho,''), ' ', COALESCE(bs_rep.ten,''))) as TenNguoiNhanThay"),
                'bs_rep.ChuyenKhoa as ChuyenKhoaNguoiNhanThay',
                'tk_app.email as EmailNguoiDuyet',
                'pct.ngay as NgayTruc',
                'pct.loai_truc as LoaiTruc',
                'ck.TenCa as TenCaTruc',
                'ck.GioBatDau as GioBatDauTruc',
                'ck.GioKetThuc as GioKetThucTruc',
                'k_truc.TenKhoa as TenKhoaTruc'
            )
            ->get()
            ->map(function ($r) use ($doc) {
                $from = $r->tu_ngay ? \Carbon\Carbon::parse($r->tu_ngay) : null;
                $to = $r->den_ngay ? \Carbon\Carbon::parse($r->den_ngay) : $from;
                $r->so_ngay = ($from && $to) ? max(1, (int) $from->diffInDays($to) + 1) : 1;
                $r->affected_visits_count = ($r->tu_ngay && $r->den_ngay)
                    ? DB::table('lichkham as lk')
                        ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                        ->where('llv.MaBacSi', $doc->MaBacSi)
                        ->whereNull('lk.deleted_at')
                        ->whereNotIn('lk.TrangThai', ['cancelled', 'huy'])
                        ->whereBetween('llv.Ngay', [$r->tu_ngay, $r->den_ngay])
                        ->count()
                    : 0;
                return $r;
            });

        $incomingSwaps = DB::table('don_xin_nghi_doi_ca as d')
            ->join('taikhoan as tk_from', 'd.MaTaiKhoan', '=', 'tk_from.MaTaiKhoan')
            ->leftJoin('bacsi as bs_from', 'd.MaTaiKhoan', '=', 'bs_from.MaTaiKhoan')
            ->leftJoin('phan_cong_truc as pct', 'd.phan_cong_truc_id', '=', 'pct.id')
            ->leftJoin('cakham as ck', 'pct.MaCa', '=', 'ck.MaCa')
            ->leftJoin('khoa as k_truc', 'pct.MaKhoa', '=', 'k_truc.MaKhoa')
            ->where('d.nguoi_nhan_thay_id', $account->MaTaiKhoan)
            ->where('d.loai', 'doi_ca')
            ->orderByDesc('d.id')
            ->limit(20)
            ->select(
                'd.*',
                'tk_from.email as EmailNguoiGui',
                'tk_from.sdt as SdtNguoiGui',
                DB::raw("TRIM(CONCAT(COALESCE(bs_from.ho,''), ' ', COALESCE(bs_from.ten,''))) as TenNguoiGui"),
                'bs_from.ChuyenKhoa as ChuyenKhoaNguoiGui',
                'pct.ngay as NgayTruc',
                'ck.TenCa as TenCaTruc',
                'k_truc.TenKhoa as TenKhoaTruc'
            )
            ->get();

        $myShifts = DB::table('phan_cong_truc as pct')
            ->leftJoin('cakham as ck', 'pct.MaCa', '=', 'ck.MaCa')
            ->leftJoin('khoa as k', 'pct.MaKhoa', '=', 'k.MaKhoa')
            ->where('pct.MaTaiKhoan', $account->MaTaiKhoan)
            ->whereDate('pct.ngay', '>=', $monthStartStr)
            ->orderBy('pct.ngay')
            ->select(
                'pct.id',
                'pct.ngay',
                'pct.loai_truc',
                'pct.da_xac_nhan',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'k.TenKhoa'
            )
            ->get()
            ->map(function ($s) use ($todayStr) {
                $s->is_upcoming = ($s->ngay >= $todayStr);
                return $s;
            });

        $colleagues = DB::table('bacsi as bs')
            ->join('taikhoan as tk', 'bs.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->where('tk.MaTaiKhoan', '!=', $account->MaTaiKhoan)
            ->select(
                'tk.MaTaiKhoan',
                'tk.sdt',
                'tk.email',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa',
                'bs.MaKhoa',
                'k.TenKhoa'
            )
            ->orderByRaw('CASE WHEN bs.MaKhoa = ? THEN 0 ELSE 1 END', [(int) ($doc->MaKhoa ?? 0)])
            ->orderBy('bs.ten')
            ->get()
            ->map(function ($c) use ($doc) {
                $c->same_dept = ((int) ($c->MaKhoa ?? 0) === (int) ($doc->MaKhoa ?? -1));
                return $c;
            });

        $upcomingVisitsCount = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->where('llv.MaBacSi', $doc->MaBacSi)
            ->whereNull('lk.deleted_at')
            ->whereNotIn('lk.TrangThai', ['cancelled', 'huy', 'completed'])
            ->whereBetween('llv.Ngay', [$todayStr, today()->addDays(7)->toDateString()])
            ->count();

        $approvedLeaveDays = $requests
            ->filter(fn ($r) => $r->loai === 'nghi_phep' && $r->trang_thai === 'da_duyet' && $r->tu_ngay >= $yearStartStr)
            ->sum('so_ngay');

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total' => $requests->count(),
                    'cho_duyet' => $requests->where('trang_thai', 'cho_duyet')->count(),
                    'da_duyet' => $requests->where('trang_thai', 'da_duyet')->count(),
                    'tu_choi' => $requests->where('trang_thai', 'tu_choi')->count(),
                    'approved_leave_days_year' => (int) $approvedLeaveDays,
                    'upcoming_shifts_count' => $myShifts->where('is_upcoming', true)->count(),
                    'total_month_shifts_count' => $myShifts->count(),
                    'upcoming_visits_7d' => $upcomingVisitsCount,
                    'incoming_swaps_count' => $incomingSwaps->count(),
                ],
                'requests' => $requests,
                'incoming_swaps' => $incomingSwaps,
                'my_shifts' => $myShifts,
                'colleagues' => $colleagues,
            ],
        ]);
    }

    /**
     * Tra cứu bệnh nhân & ca trực bị ảnh hưởng trong khoảng ngày nghỉ / đổi ca.
     * GET /bacsi/nghi-phep-doi-ca/benh-nhan-anh-huong?tu_ngay=YYYY-MM-DD&den_ngay=YYYY-MM-DD
     */
    public function leaveAffectedPatients(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $doc = $this->currentDoctor($request);
        if (!$account || !$doc) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $tuNgay = $request->query('tu_ngay') ?: today()->toDateString();
        $denNgay = $request->query('den_ngay') ?: $tuNgay;
        if ($denNgay < $tuNgay) {
            $denNgay = $tuNgay;
        }

        $outpatients = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('llv.MaBacSi', $doc->MaBacSi)
            ->whereNull('lk.deleted_at')
            ->whereNotIn('lk.TrangThai', ['cancelled', 'huy'])
            ->whereBetween('llv.Ngay', [$tuNgay, $denNgay])
            ->orderBy('llv.Ngay')
            ->orderBy('llv.MaCa')
            ->orderBy('lk.SoThuTu')
            ->limit(100)
            ->select(
                'lk.MaLichKham',
                'lk.MaBenhNhan',
                'lk.SoThuTu',
                'lk.TrangThai',
                'lk.ly_do_kham',
                'lk.la_uu_tien',
                'llv.Ngay',
                'ck.TenCa',
                'pk.TenPhong',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.gioitinh',
                'bn.ngaysinh',
                'bn.BHYT',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as sdt"),
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung'
            )
            ->get();

        $dutyShifts = DB::table('phan_cong_truc as pct')
            ->leftJoin('cakham as ck', 'pct.MaCa', '=', 'ck.MaCa')
            ->leftJoin('khoa as k', 'pct.MaKhoa', '=', 'k.MaKhoa')
            ->where('pct.MaTaiKhoan', $account->MaTaiKhoan)
            ->whereBetween('pct.ngay', [$tuNgay, $denNgay])
            ->orderBy('pct.ngay')
            ->select('pct.id', 'pct.ngay', 'pct.loai_truc', 'ck.TenCa', 'ck.GioBatDau', 'ck.GioKetThuc', 'k.TenKhoa')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'tu_ngay' => $tuNgay,
                'den_ngay' => $denNgay,
                'outpatients' => $outpatients,
                'duty_shifts' => $dutyShifts,
            ],
        ]);
    }

    /**
     * Hủy đơn xin nghỉ phép / đổi ca khi đang ở trạng thái chờ duyệt.
     * DELETE /bacsi/nghi-phep-doi-ca/{id}
     */
    public function leaveRequestsDestroy(Request $request, int $id)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $row = DB::table('don_xin_nghi_doi_ca')
            ->where('id', $id)
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->first();

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn'], 404);
        }

        if ($row->trang_thai !== 'cho_duyet') {
            return response()->json(['success' => false, 'message' => 'Chỉ có thể hủy đơn đang ở trạng thái Chờ duyệt'], 422);
        }

        DB::table('don_xin_nghi_doi_ca')->where('id', $id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã hủy đơn thành công',
        ]);
    }

    /**
     * Tạo đơn xin nghỉ phép hoặc đề xuất đổi ca trực.
     * POST /bacsi/nghi-phep-doi-ca
     */
    public function leaveRequestsStore(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $v = $request->validate([
            'loai' => 'required|in:nghi_phep,doi_ca',
            'tu_ngay' => 'required|date',
            'den_ngay' => 'required|date|after_or_equal:tu_ngay',
            'phan_cong_truc_id' => 'nullable|integer|exists:phan_cong_truc,id',
            'nguoi_nhan_thay_id' => 'nullable|integer|exists:taikhoan,MaTaiKhoan',
            'ly_do' => 'required|string|max:1000',
        ]);

        $id = DB::table('don_xin_nghi_doi_ca')->insertGetId([
            'MaTaiKhoan' => $account->MaTaiKhoan,
            'loai' => $v['loai'],
            'tu_ngay' => $v['tu_ngay'],
            'den_ngay' => $v['den_ngay'],
            'phan_cong_truc_id' => $v['phan_cong_truc_id'] ?? null,
            'nguoi_nhan_thay_id' => $v['nguoi_nhan_thay_id'] ?? null,
            'ly_do' => trim($v['ly_do']),
            'trang_thai' => 'cho_duyet',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã gửi đơn thành công, đang chờ Admin phê duyệt',
            'data' => ['id' => $id],
        ], 201);
    }

    /**
     * Admin xem danh sách đơn nghỉ phép / đổi ca trực.
     * GET /admin/nghi-phep-doi-ca
     */
    public function adminLeaveIndex(Request $request)
    {
        $rows = DB::table('don_xin_nghi_doi_ca as d')
            ->join('taikhoan as tk', 'd.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('taikhoan as tk_rep', 'd.nguoi_nhan_thay_id', '=', 'tk_rep.MaTaiKhoan')
            ->orderByRaw("CASE WHEN d.trang_thai = 'cho_duyet' THEN 0 ELSE 1 END")
            ->orderByDesc('d.id')
            ->select('d.*', 'tk.email as EmailNguoiGui', 'tk.VaiTro', 'tk_rep.email as EmailNguoiNhanThay')
            ->limit(100)
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Admin duyệt / từ chối đơn nghỉ phép / đổi ca trực.
     * POST /admin/nghi-phep-doi-ca/{id}/duyet
     */
    public function adminLeaveApprove(Request $request, int $id)
    {
        $account = $request->attributes->get('auth_account');
        $v = $request->validate([
            'trang_thai' => 'required|in:da_duyet,tu_choi',
            'ghi_chu_duyet' => 'nullable|string|max:255',
        ]);

        $row = DB::table('don_xin_nghi_doi_ca')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn'], 404);
        }

        if ($v['trang_thai'] === 'da_duyet' && $row->loai === 'doi_ca' && $row->phan_cong_truc_id && $row->nguoi_nhan_thay_id) {
            $duty = DB::table('phan_cong_truc')->where('id', $row->phan_cong_truc_id)->first();
            if ($duty) {
                $dupDuty = DB::table('phan_cong_truc')
                    ->where('MaTaiKhoan', $row->nguoi_nhan_thay_id)
                    ->whereDate('ngay', $duty->ngay)
                    ->where('MaCa', $duty->MaCa)
                    ->where('id', '!=', $duty->id)
                    ->exists();
                if ($dupDuty) {
                    return response()->json(['success' => false, 'message' => 'Nhân sự nhận thay đã có ca trực trùng trong ngày/ca này'], 422);
                }
            }
        }

        DB::transaction(function () use ($row, $v, $account, $id) {
            DB::table('don_xin_nghi_doi_ca')->where('id', $id)->update([
                'trang_thai' => $v['trang_thai'],
                'nguoi_duyet_id' => $account->MaTaiKhoan ?? null,
                'ghi_chu_duyet' => $v['ghi_chu_duyet'] ?? null,
                'updated_at' => now(),
            ]);

            if ($v['trang_thai'] === 'da_duyet' && $row->loai === 'doi_ca' && $row->phan_cong_truc_id && $row->nguoi_nhan_thay_id) {
                DB::table('phan_cong_truc')->where('id', $row->phan_cong_truc_id)->update([
                    'MaTaiKhoan' => $row->nguoi_nhan_thay_id,
                    'da_xac_nhan' => 0,
                    'xac_nhan_luc' => null,
                    'updated_at' => now(),
                ]);
            }
        });

        NotificationService::send(
            (int) $row->MaTaiKhoan,
            'thong_bao_chung',
            $v['trang_thai'] === 'da_duyet' ? 'Đơn nghỉ phép / đổi ca đã được duyệt' : 'Đơn nghỉ phép / đổi ca bị từ chối',
            $v['ghi_chu_duyet'] ?: "Đơn từ {$row->tu_ngay} đến {$row->den_ngay} đã được xử lý."
        );

        return response()->json(['success' => true, 'message' => 'Đã cập nhật trạng thái đơn']);
    }

    /**
     * Nhật ký điều trị nội trú (theodoinoitru + y_lenh).
     * GET /noi-tru/{maNhapVien}/nhat-ky
     */
    public function inpatientNotesIndex(Request $request, int $maNhapVien)
    {
        $notes = DB::table('theodoinoitru as td')
            ->leftJoin('bacsi as bs', 'td.MaBacSi', '=', 'bs.MaBacSi')
            ->where('td.MaNhapVien', $maNhapVien)
            ->orderByDesc('td.NgayGio')
            ->orderByDesc('td.MaTheoDoi')
            ->select(
                'td.*',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->get();

        $orders = DB::table('y_lenh as yl')
            ->leftJoin('bacsi as bs', 'yl.MaBacSi', '=', 'bs.MaBacSi')
            ->where('yl.MaNhapVien', $maNhapVien)
            ->orderByDesc('yl.id')
            ->select(
                'yl.*',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'notes' => $notes,
                'orders' => $orders,
            ],
        ]);
    }

    /**
     * Ghi nhận diễn biến điều trị nội trú & y lệnh hằng ngày.
     * POST /noi-tru/{maNhapVien}/nhat-ky
     */
    public function inpatientNotesStore(Request $request, int $maNhapVien)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc) {
            return response()->json(['success' => false, 'message' => 'Chỉ bác sĩ mới được ghi diễn biến & y lệnh'], 403);
        }

        $v = $request->validate([
            'tinh_trang' => 'required|string|max:1000',
            'ghi_chu' => 'nullable|string|max:1000',
            'y_lenh_noi_dung' => 'nullable|string|max:1000',
            'loai_y_lenh' => 'nullable|in:thuoc,xet_nghiem,cham_soc,khac',
            'muc_uu_tien' => 'nullable|in:thuong,khan',
            'MaThuoc' => 'nullable|integer|exists:thuoc,MaThuoc',
            'so_luong' => 'nullable|integer|min:1',
        ]);

        $nv = DB::table('nhapvien')->where('MaNhapVien', $maNhapVien)->first();
        if (!$nv) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhập viện'], 404);
        }

        DB::transaction(function () use ($maNhapVien, $doc, $v) {
            DB::table('theodoinoitru')->insert([
                'MaNhapVien' => $maNhapVien,
                'MaBacSi' => $doc->MaBacSi,
                'NgayGio' => now(),
                'TinhTrang' => trim($v['tinh_trang']),
                'GhiChu' => !empty($v['ghi_chu']) ? trim($v['ghi_chu']) : null,
            ]);

            if (!empty($v['y_lenh_noi_dung']) || !empty($v['MaThuoc'])) {
                $loai = $v['loai_y_lenh'] ?? (!empty($v['MaThuoc']) ? 'thuoc' : 'cham_soc');
                $maThuoc = ($loai === 'thuoc' && !empty($v['MaThuoc'])) ? (int) $v['MaThuoc'] : null;
                $soLuong = $maThuoc ? max(1, (int) ($v['so_luong'] ?? 1)) : null;
                $noiDung = trim((string) ($v['y_lenh_noi_dung'] ?? ''));
                if ($noiDung === '' && $maThuoc) {
                    $tenThuoc = DB::table('thuoc')->where('MaThuoc', $maThuoc)->value('TenThuoc');
                    $noiDung = "Dùng thuốc {$tenThuoc} (SL: {$soLuong})";
                }
                DB::table('y_lenh')->insert([
                    'MaNhapVien' => $maNhapVien,
                    'MaBacSi' => $doc->MaBacSi,
                    'loai_y_lenh' => $loai,
                    'MaThuoc' => $maThuoc,
                    'so_luong' => $soLuong,
                    'noi_dung' => $noiDung,
                    'muc_uu_tien' => $v['muc_uu_tien'] ?? 'thuong',
                    'trang_thai' => 'moi',
                    'trang_thai_duoc' => $maThuoc ? 'cho_duoc_duyet' : null,
                    'created_at' => now(),
                ]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Đã lưu diễn biến điều trị & y lệnh'], 201);
    }
}
