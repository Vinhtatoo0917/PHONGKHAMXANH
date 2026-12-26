<?php

namespace App\Http\Controllers\benhnhan;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PatientExtrasController extends Controller
{
    private function patientIdsForAccount(int $maTaiKhoan): array
    {
        return DB::table('benhnhan')
            ->where('MaTaiKhoan', $maTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->pluck('MaBenhNhan')
            ->toArray();
    }

    private function defaultPatientId(int $maTaiKhoan): ?int
    {
        return DB::table('benhnhan')
            ->where('MaTaiKhoan', $maTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->orderByDesc('la_mac_dinh')
            ->orderBy('MaBenhNhan')
            ->value('MaBenhNhan');
    }

    /**
     * Bảng giá dịch vụ khám & cận lâm sàng.
     * GET /dich-vu/bang-gia
     */
    public function bangGiaDichVu(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $loai = trim((string) $request->query('loai', ''));
        $maKhoa = $request->query('ma_khoa');
        $bhytOnly = $request->query('bhyt_only');
        $sort = trim((string) $request->query('sort', ''));

        $isUnfiltered = $q === ''
            && $loai === ''
            && ($maKhoa === null || $maKhoa === '')
            && $bhytOnly !== '1'
            && $bhytOnly !== 'true'
            && $sort === '';

        if ($isUnfiltered) {
            $rows = Cache::remember('public_dichvu_banggia_v1', 120, function () {
                return DB::table('dichvu as dv')
                    ->leftJoin('khoa as k', 'dv.MaKhoa', '=', 'k.MaKhoa')
                    ->select(
                        'dv.MaDichVu',
                        'dv.MaKhoa',
                        'dv.madichvuyte',
                        'dv.TenDichVu',
                        'dv.Gia',
                        'dv.loai_dich_vu',
                        'dv.don_vi_ket_qua',
                        'dv.gia_tri_tham_chieu_min',
                        'dv.gia_tri_tham_chieu_max',
                        'dv.duoc_bhyt_chi_tra',
                        'k.TenKhoa'
                    )
                    ->orderBy('dv.loai_dich_vu')
                    ->orderBy('dv.TenDichVu')
                    ->get()
                    ->map(fn ($r) => (array) $r)
                    ->all();
            });

            return response()->json([
                'success' => true,
                'data' => $rows,
            ]);
        }

        $query = DB::table('dichvu as dv')
            ->leftJoin('khoa as k', 'dv.MaKhoa', '=', 'k.MaKhoa')
            ->select(
                'dv.MaDichVu',
                'dv.MaKhoa',
                'dv.madichvuyte',
                'dv.TenDichVu',
                'dv.Gia',
                'dv.loai_dich_vu',
                'dv.don_vi_ket_qua',
                'dv.gia_tri_tham_chieu_min',
                'dv.gia_tri_tham_chieu_max',
                'dv.duoc_bhyt_chi_tra',
                'k.TenKhoa'
            );

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('dv.TenDichVu', 'like', "%{$q}%")
                    ->orWhere('dv.madichvuyte', 'like', "%{$q}%")
                    ->orWhere('k.TenKhoa', 'like', "%{$q}%");
            });
        }
        if ($loai !== '') {
            $normalizedLoai = match (mb_strtolower($loai, 'UTF-8')) {
                'khám bệnh', 'kham benh', 'kham' => 'kham',
                'xét nghiệm', 'xet nghiem', 'xet_nghiem' => 'xet_nghiem',
                'cđha', 'cdha' => 'cdha',
                'thủ thuật', 'thu thuat', 'thu_thuat' => 'thu_thuat',
                default => $loai,
            };
            $query->where('dv.loai_dich_vu', $normalizedLoai);
        }
        if ($maKhoa !== null && $maKhoa !== '') {
            $query->where('dv.MaKhoa', (int) $maKhoa);
        }
        if ($bhytOnly === '1' || $bhytOnly === 'true') {
            $query->where('dv.duoc_bhyt_chi_tra', 1);
        }

        if ($sort === 'price_asc') {
            $query->orderBy('dv.Gia', 'asc')->orderBy('dv.TenDichVu');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('dv.Gia', 'desc')->orderBy('dv.TenDichVu');
        } else {
            $query->orderBy('dv.loai_dich_vu')->orderBy('dv.TenDichVu');
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    /**
     * Kết quả Xét nghiệm & Chẩn đoán hình ảnh của bệnh nhân.
     * GET /benhnhan/ket-qua-cls
     */
    public function ketQuaCls(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $bnIds = $this->patientIdsForAccount((int) $account->MaTaiKhoan);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = DB::table('chitietphieuchidinh as ct')
            ->join('phieuchidinh as p', 'ct.MaPhieu', '=', 'p.MaPhieu')
            ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', DB::raw('COALESCE(p.ma_bac_si_chi_dinh, p.MaBacSi, llv.MaBacSi)'), '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('taikhoan as tk_ktv', 'ct.xac_nhan_boi', '=', 'tk_ktv.MaTaiKhoan')
            ->leftJoin('bacsi as bs_cdha', 'ct.xac_nhan_boi', '=', 'bs_cdha.MaBacSi')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNull('lk.deleted_at')
            ->whereNull('p.deleted_at')
            ->select(
                'ct.MaChiTietPhieu',
                'ct.MaPhieu',
                'lk.MaLichKham',
                'lk.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'p.NgayChiDinh',
                'p.muc_uu_tien',
                'p.nguon_yeu_cau',
                'p.GhiChu as GhiChuChiDinh',
                'dv.TenDichVu',
                'dv.madichvuyte',
                'dv.loai_dich_vu',
                'dv.don_vi_ket_qua',
                'dv.gia_tri_tham_chieu_min',
                'dv.gia_tri_tham_chieu_max',
                'ct.TrangThai',
                'ct.trang_thai_ket_qua',
                'ct.ma_mau',
                'ct.loai_benh_pham',
                'ct.may_xet_nghiem',
                'ct.thoi_diem_lay_mau',
                'ct.ly_do_tu_choi_mau',
                'ct.KetQua',
                'ct.ChiSo',
                'ct.danh_gia',
                'ct.muc_do_danh_gia',
                'ct.danh_gia_bs',
                'ct.danh_gia_luc',
                'ct.la_gia_tri_nguy_hiem',
                'ct.mo_ta_cdha',
                'ct.nhan_xet_bs_cdha',
                'ct.de_nghi_bs_cdha',
                'ct.FileKetQua',
                'ct.NgayCoKetQua',
                'k.TenKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSiChiDinh"),
                DB::raw("CASE WHEN dv.loai_dich_vu = 'cdha' THEN TRIM(CONCAT(COALESCE(bs_cdha.ho,''), ' ', COALESCE(bs_cdha.ten,''))) ELSE COALESCE(NULLIF(tk_ktv.ho_ten, ''), tk_ktv.email) END as NguoiThucHien")
            )
            ->orderByDesc('p.NgayChiDinh')
            ->orderByDesc('ct.MaChiTietPhieu')
            ->limit(100)
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Nhắc lịch uống thuốc từ các đơn thuốc đã kê.
     * GET /benhnhan/nhac-uong-thuoc
     */
    public function nhacUongThuoc(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $bnIds = $this->patientIdsForAccount((int) $account->MaTaiKhoan);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = DB::table('ct_donthuoc as ct')
            ->join('donthuoc as dt', 'ct.MaDonThuoc', '=', 'dt.MaDonThuoc')
            ->join('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
            ->leftJoin('bacsi as bs', 'dt.MaBacSi', '=', 'bs.MaBacSi')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNull('dt.deleted_at')
            ->whereNull('lk.deleted_at')
            ->select(
                'ct.MaChiTiet',
                'dt.MaDonThuoc',
                'dt.MaLichKham',
                'dt.trang_thai as TrangThaiDonThuoc',
                'lk.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'dt.NgayKe',
                't.TenThuoc',
                't.HamLuong',
                't.DonViTinh',
                't.MoTa as MoTaThuoc',
                'ct.SoLuong',
                'ct.LieuDung',
                'ct.so_ngay_dung',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->orderByDesc('dt.NgayKe')
            ->limit(50)
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Danh sách lượt khám đã hoàn tất & đánh giá.
     * GET /benhnhan/danh-gia
     */
    public function danhGiaIndex(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $bnIds = $this->patientIdsForAccount((int) $account->MaTaiKhoan);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('danh_gia_kham as dg', 'lk.MaLichKham', '=', 'dg.MaLichKham')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->where('lk.TrangThai', 'completed')
            ->whereNull('lk.deleted_at')
            ->select(
                'lk.MaLichKham',
                'lk.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'llv.MaBacSi',
                'llv.Ngay',
                'bs.ChuyenKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'dg.so_sao',
                'dg.nhan_xet',
                'dg.created_at as ngay_danh_gia',
                'dg.updated_at as ngay_cap_nhat'
            )
            ->orderByDesc('llv.Ngay')
            ->orderByDesc('lk.MaLichKham')
            ->limit(30)
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Gửi đánh giá chất lượng khám.
     * POST /benhnhan/danh-gia
     */
    public function danhGiaStore(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $bnIds = $this->patientIdsForAccount((int) $account->MaTaiKhoan);

        $v = $request->validate([
            'MaLichKham' => 'required|integer|exists:lichkham,MaLichKham',
            'so_sao' => 'required|integer|min:1|max:5',
            'nhan_xet' => 'nullable|string|max:1000',
        ]);

        $lk = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->where('lk.MaLichKham', $v['MaLichKham'])
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNull('lk.deleted_at')
            ->select('lk.MaLichKham', 'lk.MaBenhNhan', 'lk.TrangThai', 'llv.MaBacSi')
            ->first();

        if (!$lk) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám của bạn'], 404);
        }

        if ($lk->TrangThai !== 'completed') {
            return response()->json(['success' => false, 'message' => 'Chỉ có thể đánh giá các buổi khám đã hoàn tất'], 422);
        }

        $nhanXet = trim((string) ($v['nhan_xet'] ?? ''));

        DB::transaction(function () use ($lk, $v, $nhanXet) {
            $existing = DB::table('danh_gia_kham')
                ->where('MaLichKham', $lk->MaLichKham)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                DB::table('danh_gia_kham')
                    ->where('id', $existing->id)
                    ->update([
                        'so_sao' => (int) $v['so_sao'],
                        'nhan_xet' => $nhanXet !== '' ? $nhanXet : null,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('danh_gia_kham')->insert([
                    'MaLichKham' => $lk->MaLichKham,
                    'MaBenhNhan' => $lk->MaBenhNhan,
                    'MaBacSi' => $lk->MaBacSi,
                    'so_sao' => (int) $v['so_sao'],
                    'nhan_xet' => $nhanXet !== '' ? $nhanXet : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Cảm ơn bạn đã gửi đánh giá!']);
    }

    /**
     * Danh sách câu hỏi tư vấn từ xa (Telehealth).
     * GET /benhnhan/tu-van
     */
    public function tuVanIndex(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $bnIds = $this->patientIdsForAccount((int) $account->MaTaiKhoan);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = DB::table('tu_van_truc_tuyen as tv')
            ->leftJoin('bacsi as bs', 'tv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('benhnhan as bn', 'tv.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->whereIn('tv.MaBenhNhan', $bnIds)
            ->select(
                'tv.*',
                'bs.ChuyenKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
            )
            ->orderByDesc('tv.updated_at')
            ->orderByDesc('tv.id')
            ->get();

        $ids = $rows->pluck('id')->all();
        $msgStats = collect();
        $lastMessages = collect();

        if (!empty($ids)) {
            $msgStats = DB::table('tu_van_tin_nhan')
                ->whereIn('tu_van_id', $ids)
                ->groupBy('tu_van_id')
                ->select(
                    'tu_van_id',
                    DB::raw('COUNT(*) as so_tin_nhan'),
                    DB::raw("SUM(CASE WHEN nguoi_gui_loai = 'bac_si' AND da_doc = 0 THEN 1 ELSE 0 END) as chua_doc"),
                    DB::raw('MAX(id) as max_msg_id')
                )
                ->get()
                ->keyBy('tu_van_id');

            $maxIds = $msgStats->pluck('max_msg_id')->filter()->values()->all();
            if (!empty($maxIds)) {
                $lastMessages = DB::table('tu_van_tin_nhan')
                    ->whereIn('id', $maxIds)
                    ->select('id', 'tu_van_id', 'noi_dung', 'nguoi_gui_loai', 'created_at')
                    ->get()
                    ->keyBy('tu_van_id');
            }
        }

        $enriched = $rows->map(function ($row) use ($msgStats, $lastMessages) {
            $stat = $msgStats->get($row->id);
            $last = $lastMessages->get($row->id);
            return (object) array_merge((array) $row, [
                'so_tin_nhan' => (int) ($stat->so_tin_nhan ?? 0),
                'chua_doc' => (int) ($stat->chua_doc ?? 0),
                'tin_nhan_cuoi' => $last->noi_dung ?? ($row->tra_loi ?: $row->cau_hoi),
                'nguoi_gui_cuoi' => $last->nguoi_gui_loai ?? (!empty($row->tra_loi) ? 'bac_si' : 'benh_nhan'),
                'thoi_gian_cuoi' => $last->created_at ?? $row->updated_at ?? $row->created_at,
            ]);
        });

        return response()->json(['success' => true, 'data' => $enriched]);
    }

    /**
     * Chọn bác sĩ lâm sàng đang hoạt động có ít hội thoại tư vấn đang chờ nhất (chia đều tải tự động).
     */
    private function pickLeastLoadedDoctor(?int $maKhoa = null): ?int
    {
        $doctors = DB::table('bacsi as bs')
            ->join('taikhoan as tk', 'bs.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->where('tk.trangthaihoatdong', 'active')
            ->where(function ($q) {
                $q->whereNull('bs.ChuyenKhoa')
                  ->orWhere(function ($sub) {
                      $sub->where('bs.ChuyenKhoa', 'not like', '%Xét nghiệm%')
                          ->where('bs.ChuyenKhoa', 'not like', '%Chẩn đoán hình ảnh%');
                  });
            })
            ->when($maKhoa, fn($q) => $q->where('bs.MaKhoa', $maKhoa))
            ->orderBy('bs.MaBacSi')
            ->pluck('bs.MaBacSi')
            ->all();

        if (empty($doctors)) {
            $doctors = DB::table('bacsi')->orderBy('MaBacSi')->pluck('MaBacSi')->all();
        }
        if (empty($doctors)) {
            return null;
        }

        $pendingCounts = DB::table('tu_van_truc_tuyen')
            ->whereIn('MaBacSi', $doctors)
            ->where('trang_thai', 'cho_tra_loi')
            ->groupBy('MaBacSi')
            ->select('MaBacSi', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'MaBacSi');

        $todayCounts = DB::table('tu_van_truc_tuyen')
            ->whereIn('MaBacSi', $doctors)
            ->whereDate('created_at', today()->toDateString())
            ->groupBy('MaBacSi')
            ->select('MaBacSi', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'MaBacSi');

        usort($doctors, function ($a, $b) use ($pendingCounts, $todayCounts) {
            $pa = (int) ($pendingCounts[$a] ?? 0);
            $pb = (int) ($pendingCounts[$b] ?? 0);
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            $ta = (int) ($todayCounts[$a] ?? 0);
            $tb = (int) ($todayCounts[$b] ?? 0);
            if ($ta !== $tb) {
                return $ta <=> $tb;
            }
            return $a <=> $b;
        });

        return (int) $doctors[0];
    }

    /**
     * Gửi câu hỏi tư vấn bác sĩ từ xa (tự động chia đều bác sĩ nếu BN không chỉ định).
     * POST /benhnhan/tu-van
     */
    public function tuVanStore(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $ownBnIds = $this->patientIdsForAccount((int) $account->MaTaiKhoan);
        if (empty($ownBnIds)) {
            return response()->json(['success' => false, 'message' => 'Chưa có hồ sơ bệnh nhân'], 422);
        }

        $v = $request->validate([
            'MaBenhNhan' => 'nullable|integer',
            'MaBacSi' => 'nullable|integer|exists:bacsi,MaBacSi',
            'MaKhoa' => 'nullable|integer|exists:khoa,MaKhoa',
            'tieu_de' => 'required|string|max:200',
            'cau_hoi' => 'required|string|max:2000',
        ]);

        $maBn = !empty($v['MaBenhNhan']) ? (int) $v['MaBenhNhan'] : (int) $this->defaultPatientId((int) $account->MaTaiKhoan);
        if (!in_array($maBn, $ownBnIds, true)) {
            return response()->json(['success' => false, 'message' => 'Hồ sơ bệnh nhân không thuộc tài khoản của bạn'], 403);
        }

        $assignedDoctorId = !empty($v['MaBacSi'])
            ? (int) $v['MaBacSi']
            : $this->pickLeastLoadedDoctor(!empty($v['MaKhoa']) ? (int) $v['MaKhoa'] : null);

        $cauHoi = trim($v['cau_hoi']);
        $tieuDe = trim($v['tieu_de']);

        $id = DB::transaction(function () use ($maBn, $assignedDoctorId, $tieuDe, $cauHoi, $account) {
            $tvId = DB::table('tu_van_truc_tuyen')->insertGetId([
                'MaBenhNhan' => $maBn,
                'MaBacSi' => $assignedDoctorId,
                'tieu_de' => $tieuDe,
                'cau_hoi' => $cauHoi,
                'trang_thai' => 'cho_tra_loi',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('tu_van_tin_nhan')->insert([
                'tu_van_id' => $tvId,
                'nguoi_gui_loai' => 'benh_nhan',
                'nguoi_gui_id' => $account->MaTaiKhoan ?? null,
                'noi_dung' => $cauHoi,
                'da_doc' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $tvId;
        });

        $doctorName = null;
        if ($assignedDoctorId) {
            $doc = DB::table('bacsi')->where('MaBacSi', $assignedDoctorId)->first();
            if ($doc) {
                $doctorName = trim(($doc->ho ?? '') . ' ' . ($doc->ten ?? ''));
                if (!empty($doc->MaTaiKhoan)) {
                    NotificationService::send(
                        (int) $doc->MaTaiKhoan,
                        'thong_bao_chung',
                        'Bạn có bệnh nhân tư vấn mới',
                        "Chủ đề: {$tieuDe}"
                    );
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => $doctorName
                ? "Đã gửi câu hỏi và tự động phân công tới BS. {$doctorName}"
                : 'Đã gửi câu hỏi tư vấn tới bác sĩ',
            'data' => [
                'id' => $id,
                'MaBacSi' => $assignedDoctorId,
                'TenBacSi' => $doctorName,
            ],
        ], 201);
    }

    /**
     * Admin tự động chia đều các câu hỏi tư vấn chưa phân công (hoặc đang chờ) ra các bác sĩ.
     * POST /admin/tu-van/tu-dong-phan-bo
     */
    public function adminTuVanAutoDistribute(Request $request)
    {
        $rebalanceAllPending = $request->boolean('rebalance_all_pending', false);
        $q = DB::table('tu_van_truc_tuyen')->where('trang_thai', 'cho_tra_loi');
        if (!$rebalanceAllPending) {
            $q->whereNull('MaBacSi');
        }
        $rows = $q->orderBy('id')->get();

        if ($rebalanceAllPending && $rows->isNotEmpty()) {
            DB::table('tu_van_truc_tuyen')
                ->whereIn('id', $rows->pluck('id')->all())
                ->update(['MaBacSi' => null]);
        }

        $assigned = 0;
        foreach ($rows as $row) {
            $docId = $this->pickLeastLoadedDoctor();
            if (!$docId) {
                break;
            }
            DB::table('tu_van_truc_tuyen')->where('id', $row->id)->update([
                'MaBacSi' => $docId,
                'updated_at' => now(),
            ]);
            $assigned++;
        }

        return response()->json([
            'success' => true,
            'message' => "Đã tự động phân bổ đều {$assigned} hội thoại tư vấn cho các bác sĩ",
            'assigned' => $assigned,
        ]);
    }

    /**
     * Danh sách các lượt khám đã hoàn tất để xem toàn bộ kết quả.
     * GET /benhnhan/ket-qua-kham
     */
    public function ketQuaKhamList(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $bnIds = $this->patientIdsForAccount((int) $account->MaTaiKhoan);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->leftJoin('ketluankham as kl', 'lk.MaLichKham', '=', 'kl.MaLichKham')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->where('lk.TrangThai', 'completed')
            ->whereNull('lk.deleted_at')
            ->select(
                'lk.MaLichKham',
                'lk.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'lk.SoThuTu',
                'lk.TrangThai',
                'lk.TongTien',
                'llv.Ngay',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'pk.TenPhong',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa',
                'kl.ChanDoan',
                'kl.HuongDieuTri',
                'kl.ngay_tai_kham'
            )
            ->orderByDesc('llv.Ngay')
            ->orderByDesc('lk.MaLichKham')
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Toàn bộ kết quả của 1 lượt khám (sinh hiệu, kết luận BS, CLS, đơn thuốc, hóa đơn).
     * GET /benhnhan/ket-qua-kham/{maLichKham}
     */
    public function ketQuaKhamDetail(Request $request, int $maLichKham)
    {
        $account = $request->attributes->get('auth_account');
        $bnIds = $this->patientIdsForAccount((int) $account->MaTaiKhoan);
        if (empty($bnIds)) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ bệnh nhân'], 404);
        }

        $visit = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('lk.MaLichKham', $maLichKham)
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNull('lk.deleted_at')
            ->select(
                'lk.MaLichKham',
                'lk.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'lk.SoThuTu',
                'lk.TrangThai',
                'lk.TrangThaiThanhToan',
                'lk.TongTien',
                'lk.tien_coc',
                'lk.trang_thai_coc',
                'lk.loai_kham',
                'lk.ly_do_kham',
                'llv.Ngay',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'pk.TenPhong',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa'
            )
            ->first();

        if (!$visit) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lượt khám'], 404);
        }

        $sinhHieu = DB::table('sinh_hieu')->where('MaLichKham', $maLichKham)->first();
        $ketLuan = DB::table('ketluankham')->where('MaLichKham', $maLichKham)->first();

        $canLamSang = DB::table('phieuchidinh as p')
            ->join('chitietphieuchidinh as ct', 'p.MaPhieu', '=', 'ct.MaPhieu')
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('p.MaLichKham', $maLichKham)
            ->whereNull('p.deleted_at')
            ->select(
                'ct.MaChiTietPhieu',
                'dv.TenDichVu',
                'dv.loai_dich_vu',
                'dv.don_vi_ket_qua',
                'dv.gia_tri_tham_chieu_min',
                'dv.gia_tri_tham_chieu_max',
                'ct.TrangThai',
                'ct.KetQua',
                'ct.ChiSo',
                'ct.ma_mau',
                'ct.danh_gia',
                'ct.muc_do_danh_gia',
                'ct.danh_gia_bs',
                'ct.la_gia_tri_nguy_hiem',
                'ct.mo_ta_cdha',
                'ct.nhan_xet_bs_cdha',
                'ct.de_nghi_bs_cdha',
                'ct.FileKetQua',
                'ct.NgayCoKetQua'
            )
            ->get();

        $donThuoc = DB::table('donthuoc as dt')
            ->join('ct_donthuoc as ct', 'dt.MaDonThuoc', '=', 'ct.MaDonThuoc')
            ->join('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
            ->where('dt.MaLichKham', $maLichKham)
            ->whereNull('dt.deleted_at')
            ->select(
                'dt.MaDonThuoc',
                'dt.trang_thai as TrangThaiDonThuoc',
                'dt.nguon_cap_thuoc',
                't.TenThuoc',
                't.HamLuong',
                't.DonViTinh',
                't.Gia as DonGia',
                'ct.SoLuong',
                DB::raw('ct.SoLuong * t.Gia as ThanhTien'),
                'ct.LieuDung',
                'ct.so_ngay_dung'
            )
            ->get();

        $hoaDon = DB::table('hoadon')
            ->where('MaLichKham', $maLichKham)
            ->where('LoaiHoaDon', '!=', 'dat_coc')
            ->whereNull('deleted_at')
            ->orderByDesc('MaHoaDon')
            ->select('MaHoaDon', 'LoaiHoaDon', 'TongTien', 'GiamBHYT', 'da_coc', 'SoTienPhaiTra', 'TrangThai', 'NgayTao')
            ->first();

        $nhapVien = DB::table('nhapvien as nv')
            ->leftJoin('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khu_dieu_tri as kdt', 'pb.MaKhu', '=', 'kdt.id')
            ->where('nv.MaLichKham', $maLichKham)
            ->select('nv.MaNhapVien', 'nv.TrangThai', 'gb.MaGiuong as SoGiuong', 'pb.TenPhong as TenPhongBenh', 'kdt.ten_khu as TenKhu')
            ->first();

        $hasUnpaidCls = $canLamSang->contains(fn ($c) => ($c->TrangThai ?? '') !== 'completed');
        $nguonThuoc = $donThuoc->first()->nguon_cap_thuoc ?? 'tu_tuc_benh_vien';
        $rxStatus = $donThuoc->first()->TrangThaiDonThuoc ?? '';
        $rxReady = $rxStatus === 'san_sang_nhan';
        $rxDispensed = in_array($rxStatus, ['da_cap', 'da_cap_phat', 'completed'], true);
        $unpaidBill = $hoaDon && ($hoaDon->TrangThai ?? '') !== 'paid' && (float) ($hoaDon->SoTienPhaiTra ?? 0) > 0;

        $steps = [];
        if ($nhapVien) {
            $loc = trim(($nhapVien->TenKhu ? $nhapVien->TenKhu . ' • ' : '') . ($nhapVien->TenPhongBenh ?? 'Phòng bệnh') . ($nhapVien->SoGiuong ? ' • Giường ' . $nhapVien->SoGiuong : ''));
            $steps = [
                ['title' => 'Di chuyển đến khu điều trị nội trú', 'detail' => $loc, 'done' => true, 'action' => null],
                ['title' => 'Theo dõi nội trú & đóng tạm ứng', 'detail' => 'Thực hiện tạm ứng viện phí theo hướng dẫn của điều dưỡng/thu ngân.', 'done' => false, 'action' => 'inpatient'],
            ];
            $nextStep = [
                'action' => 'inpatient',
                'title' => 'Nhập viện điều trị nội trú',
                'location' => $loc,
                'description' => 'Vui lòng di chuyển tới khoa/phòng điều trị nội trú theo phân giường và làm thủ tục tạm ứng.',
                'steps' => $steps,
            ];
        } elseif ($visit->TrangThai === 'cho_ket_qua_xn' || ($visit->TrangThai !== 'completed' && $hasUnpaidCls)) {
            $clsDone = !$hasUnpaidCls && $canLamSang->isNotEmpty();
            $steps = [
                ['title' => 'Thanh toán chỉ định Cận lâm sàng', 'detail' => $unpaidBill ? 'Thanh toán online qua PayOS QR hoặc tại quầy thu ngân.' : 'Đã hoàn tất thanh toán CLS.', 'done' => !$unpaidBill, 'action' => $unpaidBill ? 'pay_invoice' : null],
                ['title' => 'Thực hiện Xét nghiệm / Chụp chiếu', 'detail' => 'Đến Phòng Xét nghiệm / CĐHA theo hướng dẫn.', 'done' => $clsDone, 'action' => null],
                ['title' => 'Quay lại phòng khám đọc kết quả', 'detail' => 'Quay lại ' . ($visit->TenPhong ?? 'Phòng khám ban đầu') . ' để bác sĩ kết luận.', 'done' => $visit->TrangThai === 'completed', 'action' => null],
            ];
            $nextStep = [
                'action' => $unpaidBill ? 'pay_invoice' : 'do_cls',
                'title' => 'Thực hiện Cận lâm sàng (Xét nghiệm / CĐHA)',
                'location' => 'Phòng Xét nghiệm / Chẩn đoán hình ảnh → ' . ($visit->TenPhong ?? 'Phòng khám ban đầu'),
                'description' => 'Hoàn thành các bước dưới đây để bác sĩ đọc kết quả và kê đơn cho bạn.',
                'steps' => $steps,
            ];
        } elseif ($donThuoc->isNotEmpty() && $nguonThuoc === 'bhyt') {
            $steps = [
                ['title' => 'Thanh toán phần đồng chi trả (nếu có)', 'detail' => $unpaidBill ? 'Thanh toán số tiền còn lại qua PayOS QR.' : 'Không còn khoản phải trả.', 'done' => !$unpaidBill, 'action' => $unpaidBill ? 'pay_invoice' : null],
                ['title' => $rxReady ? 'Dược sĩ đã chuẩn bị xong — Mời lại quầy!' : 'Chờ Dược sĩ chuẩn bị đơn thuốc', 'detail' => 'Quầy phát thuốc BHYT sẽ gọi khi đơn #DT' . ($donThuoc->first()->MaDonThuoc ?? '') . ' sẵn sàng.', 'done' => $rxReady || $rxDispensed, 'action' => null],
                ['title' => 'Nhận thuốc tại Quầy phát thuốc BHYT', 'detail' => 'Xuất trình mã phiếu #' . $maLichKham . ' tại Quầy BHYT.', 'done' => $rxDispensed, 'action' => null],
                ['title' => 'Uống thuốc đúng giờ theo đơn', 'detail' => 'Mở mục Nhắc uống thuốc để theo dõi liều dùng hàng ngày.', 'done' => false, 'action' => 'med_reminder'],
            ];
            $nextStep = [
                'action' => $unpaidBill ? 'pay_invoice' : 'pharmacy_bhyt',
                'title' => $rxReady ? 'Mời đến Quầy phát thuốc BHYT nhận thuốc!' : 'Nhận thuốc theo danh mục BHYT',
                'location' => 'Quầy phát thuốc BHYT (Nhà thuốc Bệnh viện)',
                'description' => 'Làm theo từng bước bên dưới để nhận thuốc nhanh chóng.',
                'steps' => $steps,
            ];
        } elseif ($donThuoc->isNotEmpty() && $nguonThuoc === 'mua_ngoai') {
            $steps = [
                ['title' => 'Thanh toán tiền khám (nếu còn)', 'detail' => $unpaidBill ? 'Thanh toán trực tuyến qua PayOS QR.' : 'Đã hoàn tất thanh toán.', 'done' => !$unpaidBill, 'action' => $unpaidBill ? 'pay_invoice' : null],
                ['title' => 'Mua thuốc theo toa điện tử bên ngoài', 'detail' => 'Toa thuốc đã lưu sẵn trên app để bạn đối chiếu khi mua.', 'done' => true, 'action' => 'med_reminder'],
            ];
            $nextStep = [
                'action' => $unpaidBill ? 'pay_invoice' : 'done',
                'title' => 'Hoàn tất khám • Toa thuốc mua ngoài',
                'location' => 'Đã hoàn tất tại bệnh viện',
                'description' => 'Toa thuốc điện tử đã đồng bộ trên ứng dụng.',
                'steps' => $steps,
            ];
        } elseif ($donThuoc->isNotEmpty()) {
            $steps = [
                ['title' => 'Thanh toán tiền khám & đơn thuốc', 'detail' => $unpaidBill ? 'Bấm thanh toán ngay qua PayOS QR (đã trừ cọc nếu có).' : 'Đã thanh toán đầy đủ.', 'done' => !$unpaidBill, 'action' => $unpaidBill ? 'pay_invoice' : null],
                ['title' => $rxReady ? 'Dược sĩ đã chuẩn bị xong — Mời lại quầy!' : 'Chờ Dược sĩ chuẩn bị đơn thuốc', 'detail' => 'Hệ thống tự báo Dược sĩ ngay khi bạn thanh toán xong.', 'done' => $rxReady || $rxDispensed, 'action' => null],
                ['title' => 'Nhận thuốc tại Quầy phát thuốc Dịch vụ', 'detail' => 'Đến Quầy phát thuốc Dịch vụ xuất trình mã phiếu #' . $maLichKham . '.', 'done' => $rxDispensed, 'action' => null],
                ['title' => 'Theo dõi Nhắc uống thuốc', 'detail' => 'Xem liều dùng & giờ uống thuốc tự động trên ứng dụng.', 'done' => false, 'action' => 'med_reminder'],
            ];
            $nextStep = [
                'action' => $unpaidBill ? 'pay_invoice' : 'pharmacy_service',
                'title' => $unpaidBill ? 'Thanh toán đơn thuốc & chờ gọi nhận thuốc' : ($rxReady ? 'Mời đến Quầy Dịch vụ nhận thuốc ngay!' : 'Chờ Dược sĩ gọi nhận thuốc'),
                'location' => 'Quầy phát thuốc Dịch vụ (Nhà thuốc Bệnh viện)',
                'description' => 'Hoàn tất từng bước theo thứ tự dưới đây.',
                'steps' => $steps,
            ];
        } else {
            $steps = [
                ['title' => 'Hoàn tất thanh toán viện phí', 'detail' => $unpaidBill ? 'Thanh toán trực tuyến qua PayOS QR hoặc quầy Thu ngân.' : 'Đã hoàn tất thanh toán.', 'done' => !$unpaidBill, 'action' => $unpaidBill ? 'pay_invoice' : null],
                ['title' => 'Theo dõi sức khỏe & tái khám', 'detail' => 'Đặt lịch tái khám theo dặn dò của bác sĩ khi cần.', 'done' => !$unpaidBill, 'action' => null],
            ];
            $nextStep = [
                'action' => $unpaidBill ? 'pay_invoice' : 'done',
                'title' => $unpaidBill ? 'Hoàn tất thanh toán viện phí' : 'Đã hoàn tất quy trình khám',
                'location' => $unpaidBill ? 'Thanh toán online trên App hoặc Quầy Thu ngân' : 'Theo dõi sức khỏe tại nhà',
                'description' => 'Xem kết luận bác sĩ và hoàn tất các bước dưới đây.',
                'steps' => $steps,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'visit' => $visit,
                'sinh_hieu' => $sinhHieu,
                'ket_luan' => $ketLuan,
                'can_lam_sang' => $canLamSang,
                'don_thuoc' => $donThuoc,
                'hoa_don' => $hoaDon,
                'nhap_vien' => $nhapVien,
                'next_step' => $nextStep,
            ],
        ]);
    }

    /**
     * Bác sĩ xem danh sách câu hỏi tư vấn từ xa của bệnh nhân.
     * GET /bacsi/tu-van
     */
    public function doctorTuVanIndex(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $maBacSi = DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->value('MaBacSi');

        $query = DB::table('tu_van_truc_tuyen as tv')
            ->join('benhnhan as bn', 'tv.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('bacsi as bs', 'tv.MaBacSi', '=', 'bs.MaBacSi')
            ->select(
                'tv.*',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.gioitinh',
                'bn.ngaysinh',
                'bn.cccd',
                'bn.BHYT',
                'bn.diachi',
                DB::raw("COALESCE(tk.sdt, bn.sdt_lien_he) as sdt"),
                'tk.email',
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                'skb.tien_su_benh as benh_nen',
                'skb.nguoi_lien_he_khan',
                'skb.sdt_khan_cap',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->orderByRaw("CASE WHEN tv.trang_thai = 'cho_tra_loi' THEN 0 ELSE 1 END")
            ->orderByDesc('tv.id');

        if ($maBacSi) {
            $query->where(function ($q) use ($maBacSi) {
                $q->where('tv.MaBacSi', $maBacSi)->orWhereNull('tv.MaBacSi');
            });
        }

        $rows = $query->orderByDesc('tv.updated_at')->limit(60)->get();
        $ids = $rows->pluck('id')->all();
        $bnIds = $rows->pluck('MaBenhNhan')->unique()->values()->all();

        $unreadCounts = empty($ids) ? collect() : DB::table('tu_van_tin_nhan')
            ->whereIn('tu_van_id', $ids)
            ->where('nguoi_gui_loai', 'benh_nhan')
            ->where('da_doc', false)
            ->groupBy('tu_van_id')
            ->select('tu_van_id', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'tu_van_id');

        $lastMsgs = empty($ids) ? collect() : DB::table('tu_van_tin_nhan')
            ->whereIn('tu_van_id', $ids)
            ->orderByDesc('id')
            ->get()
            ->unique('tu_van_id')
            ->keyBy('tu_van_id');

        $latestVisits = empty($bnIds) ? collect() : DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('ketluankham as kl', 'lk.MaLichKham', '=', 'kl.MaLichKham')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNull('lk.deleted_at')
            ->orderByDesc('llv.Ngay')
            ->orderByDesc('lk.MaLichKham')
            ->select('lk.MaBenhNhan', 'llv.Ngay', 'kl.ChanDoan', 'kl.ma_icd10_chinh')
            ->get()
            ->unique('MaBenhNhan')
            ->keyBy('MaBenhNhan');

        $visitCounts = empty($bnIds) ? collect() : DB::table('lichkham')
            ->whereIn('MaBenhNhan', $bnIds)
            ->whereNull('deleted_at')
            ->select('MaBenhNhan', DB::raw('COUNT(*) as cnt'))
            ->groupBy('MaBenhNhan')
            ->pluck('cnt', 'MaBenhNhan');

        $enriched = $rows->map(function ($r) use ($unreadCounts, $lastMsgs, $latestVisits, $visitCounts) {
            $lm = $lastMsgs->get($r->id);
            $lv = $latestVisits->get($r->MaBenhNhan);
            $r->tuoi = $r->ngaysinh ? \Carbon\Carbon::parse($r->ngaysinh)->age : null;
            $r->so_lan_kham = (int) ($visitCounts[$r->MaBenhNhan] ?? 0);
            $r->ngay_kham_gan_nhat = $lv->Ngay ?? null;
            $r->chan_doan_gan_nhat = $lv->ChanDoan ?? null;
            $r->icd10_gan_nhat = $lv->ma_icd10_chinh ?? null;
            $r->so_tin_chua_doc = (int) ($unreadCounts[$r->id] ?? 0);
            $r->tin_nhan_cuoi = $lm->noi_dung ?? ($r->tra_loi ?: $r->cau_hoi);
            $r->nguoi_gui_cuoi = $lm->nguoi_gui_loai ?? ($r->tra_loi ? 'bac_si' : 'benh_nhan');
            $r->thoi_gian_cuoi = $lm->created_at ?? ($r->updated_at ?? $r->created_at);
            return $r;
        });

        return response()->json([
            'success' => true,
            'data' => $enriched,
        ]);
    }

    /**
     * Lấy danh sách tin nhắn trong 1 cuộc hội thoại tư vấn (hỗ trợ realtime ?after_id=).
     * GET /tu-van/{id}/tin-nhan
     */
    public function tuVanMessagesIndex(Request $request, int $id)
    {
        $account = $request->attributes->get('auth_account');
        $row = DB::table('tu_van_truc_tuyen')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy cuộc hội thoại'], 404);
        }

        $role = strtolower((string) ($account->VaiTro ?? ''));
        $isAdmin = ($role === 'admin');
        $isDoctor = ($role === 'bacsi');
        if ($isDoctor) {
            $myMaBacSi = DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->value('MaBacSi');
            if ($row->MaBacSi !== null && (int) $row->MaBacSi !== (int) $myMaBacSi) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền xem hội thoại của bác sĩ khác'], 403);
            }
        } elseif (!$isAdmin) {
            $myBnIds = DB::table('benhnhan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->pluck('MaBenhNhan')
                ->all();
            if (!in_array((int) $row->MaBenhNhan, array_map('intval', $myBnIds), true)) {
                return response()->json(['success' => false, 'message' => 'Không có quyền xem hội thoại này'], 403);
            }
        }

        // Đánh dấu đã đọc tin nhắn từ phía đối diện
        DB::table('tu_van_tin_nhan')
            ->where('tu_van_id', $id)
            ->where('nguoi_gui_loai', ($isDoctor || $isAdmin) ? 'benh_nhan' : 'bac_si')
            ->where('da_doc', false)
            ->update(['da_doc' => true, 'updated_at' => now()]);

        $afterId = (int) $request->query('after_id', 0);
        $msgs = DB::table('tu_van_tin_nhan')
            ->where('tu_van_id', $id)
            ->when($afterId > 0, fn($q) => $q->where('id', '>', $afterId))
            ->orderBy('id')
            ->limit(200)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $msgs,
        ]);
    }

    /**
     * Gửi tin nhắn realtime trong cuộc hội thoại tư vấn (cả Bác sĩ và Bệnh nhân).
     * POST /tu-van/{id}/tin-nhan
     */
    public function tuVanMessagesStore(Request $request, int $id)
    {
        $v = $request->validate([
            'noi_dung' => 'required|string|max:3000',
        ]);

        $account = $request->attributes->get('auth_account');
        $row = DB::table('tu_van_truc_tuyen')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy cuộc hội thoại'], 404);
        }

        $role = strtolower((string) ($account->VaiTro ?? ''));
        $isAdmin = ($role === 'admin');
        $isDoctor = ($role === 'bacsi');
        if ($isDoctor) {
            $myMaBacSi = DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->value('MaBacSi');
            if ($row->MaBacSi !== null && (int) $row->MaBacSi !== (int) $myMaBacSi) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền gửi tin nhắn vào hội thoại của bác sĩ khác'], 403);
            }
        } elseif (!$isAdmin) {
            $myBnIds = DB::table('benhnhan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->pluck('MaBenhNhan')
                ->all();
            if (!in_array((int) $row->MaBenhNhan, array_map('intval', $myBnIds), true)) {
                return response()->json(['success' => false, 'message' => 'Không có quyền gửi tin nhắn vào hội thoại này'], 403);
            }
        }
        $isDoctorOrAdmin = $isDoctor || $isAdmin;

        $text = trim($v['noi_dung']);
        $msgId = DB::table('tu_van_tin_nhan')->insertGetId([
            'tu_van_id' => $id,
            'nguoi_gui_loai' => $isDoctorOrAdmin ? 'bac_si' : 'benh_nhan',
            'nguoi_gui_id' => $account->MaTaiKhoan ?? null,
            'noi_dung' => $text,
            'da_doc' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($isDoctorOrAdmin) {
            $maBacSi = DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->value('MaBacSi');
            DB::table('tu_van_truc_tuyen')->where('id', $id)->update([
                'MaBacSi' => $row->MaBacSi ?? $maBacSi,
                'tra_loi' => $text,
                'trang_thai' => 'da_tra_loi',
                'updated_at' => now(),
            ]);

            $patAccId = DB::table('benhnhan')
                ->where('MaBenhNhan', $row->MaBenhNhan)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->value('MaTaiKhoan');
            if ($patAccId) {
                NotificationService::send(
                    (int) $patAccId,
                    'thong_bao_chung',
                    'Tin nhắn tư vấn mới từ Bác sĩ',
                    mb_substr($text, 0, 140)
                );
            }
        } else {
            DB::table('tu_van_truc_tuyen')->where('id', $id)->update([
                'trang_thai' => 'cho_tra_loi',
                'updated_at' => now(),
            ]);

            if ($row->MaBacSi) {
                $docAccId = DB::table('bacsi')->where('MaBacSi', $row->MaBacSi)->value('MaTaiKhoan');
                if ($docAccId) {
                    NotificationService::send(
                        (int) $docAccId,
                        'thong_bao_chung',
                        'Bệnh nhân vừa nhắn tin tư vấn',
                        mb_substr($text, 0, 140)
                    );
                }
            }
        }

        $msg = DB::table('tu_van_tin_nhan')->where('id', $msgId)->first();
        return response()->json([
            'success' => true,
            'message' => 'Đã gửi tin nhắn',
            'data' => $msg,
        ], 201);
    }

    /**
     * Bác sĩ trả lời câu hỏi tư vấn từ xa và gửi thông báo cho bệnh nhân.
     * POST /bacsi/tu-van/{id}/tra-loi
     */
    public function doctorTuVanReply(Request $request, int $id)
    {
        $v = $request->validate([
            'tra_loi' => 'required|string|max:3000',
        ]);

        $row = DB::table('tu_van_truc_tuyen')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy câu hỏi tư vấn'], 404);
        }

        $account = $request->attributes->get('auth_account');
        $role = strtolower((string) ($account->VaiTro ?? ''));
        $isAdmin = ($role === 'admin');
        $maBacSi = DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->value('MaBacSi');

        // SUP-05A: Chỉ bác sĩ phụ trách hội thoại (hoặc hội thoại chưa phân công) hoặc admin mới được trả lời
        if (!$isAdmin) {
            if ($role !== 'bacsi' || !$maBacSi) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền trả lời tư vấn'], 403);
            }
            if ($row->MaBacSi !== null && (int) $row->MaBacSi !== (int) $maBacSi) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền trả lời hội thoại của bác sĩ khác'], 403);
            }
        }

        // Kiểm tra hồ sơ bệnh nhân vẫn tồn tại hợp lệ
        $patientActive = DB::table('benhnhan')
            ->where('MaBenhNhan', $row->MaBenhNhan)
            ->whereNull('deleted_at')
            ->exists();
        if (!$patientActive) {
            return response()->json(['success' => false, 'message' => 'Hồ sơ bệnh nhân không còn tồn tại'], 404);
        }

        DB::transaction(function () use ($id, $row, $maBacSi, $account, $v) {
            DB::table('tu_van_truc_tuyen')->where('id', $id)->update([
                'MaBacSi' => $row->MaBacSi ?? $maBacSi,
                'tra_loi' => trim($v['tra_loi']),
                'trang_thai' => 'da_tra_loi',
                'updated_at' => now(),
            ]);

            DB::table('tu_van_tin_nhan')->insert([
                'tu_van_id' => $id,
                'nguoi_gui_loai' => 'bac_si',
                'nguoi_gui_id' => $maBacSi ?: $account->MaTaiKhoan,
                'noi_dung' => trim($v['tra_loi']),
                'da_doc' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $patientAccountId = DB::table('benhnhan')
            ->where('MaBenhNhan', $row->MaBenhNhan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->value('MaTaiKhoan');

        if ($patientAccountId) {
            NotificationService::send(
                (int) $patientAccountId,
                'thong_bao_chung',
                'Bác sĩ đã trả lời tư vấn của bạn',
                'Câu hỏi "' . $row->tieu_de . '" đã có phản hồi mới từ bác sĩ.'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã gửi phản hồi tư vấn tới bệnh nhân',
        ]);
    }

    /**
     * Admin xem thống kê & danh sách đánh giá chất lượng khám.
     * GET /admin/danh-gia
     */
    public function adminDanhGiaIndex(Request $request)
    {
        $maxStars = $request->query('max_stars');

        $all = DB::table('danh_gia_kham as dg')
            ->join('benhnhan as bn', 'dg.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('bacsi as bs', 'dg.MaBacSi', '=', 'bs.MaBacSi')
            ->select(
                'dg.*',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa'
            )
            ->orderByDesc('dg.id')
            ->get();

        $total = $all->count();
        $avg = $total > 0 ? round($all->avg('so_sao'), 2) : 0;
        $lowCount = $all->where('so_sao', '<=', 2)->count();

        $byDoctor = $all->groupBy('MaBacSi')->map(function ($group) {
            $first = $group->first();
            return [
                'MaBacSi' => $first->MaBacSi,
                'TenBacSi' => $first->TenBacSi,
                'ChuyenKhoa' => $first->ChuyenKhoa,
                'so_luot' => $group->count(),
                'trung_binh' => round($group->avg('so_sao'), 2),
            ];
        })->values();

        $list = $all;
        if ($maxStars !== null && is_numeric($maxStars)) {
            $list = $all->where('so_sao', '<=', (int) $maxStars)->values();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => [
                    'total' => $total,
                    'avg_stars' => $avg,
                    'low_count' => $lowCount,
                ],
                'by_doctor' => $byDoctor,
                'list' => $list,
            ],
        ]);
    }

    /**
     * Admin giám sát toàn bộ câu hỏi tư vấn trực tuyến.
     * GET /admin/tu-van
     */
    public function adminTuVanIndex()
    {
        $rows = DB::table('tu_van_truc_tuyen as tv')
            ->join('benhnhan as bn', 'tv.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('bacsi as bs', 'tv.MaBacSi', '=', 'bs.MaBacSi')
            ->select(
                'tv.*',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa'
            )
            ->orderByRaw("CASE WHEN tv.trang_thai = 'cho_tra_loi' THEN 0 ELSE 1 END")
            ->orderByDesc('tv.id')
            ->limit(100)
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Admin phân công / chuyển bác sĩ phụ trách câu hỏi tư vấn.
     * PATCH /admin/tu-van/{id}/phan-cong
     */
    public function adminTuVanAssign(Request $request, int $id)
    {
        $v = $request->validate([
            'MaBacSi' => 'required|integer|exists:bacsi,MaBacSi',
        ]);

        $row = DB::table('tu_van_truc_tuyen')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy câu hỏi'], 404);
        }

        DB::table('tu_van_truc_tuyen')->where('id', $id)->update([
            'MaBacSi' => (int) $v['MaBacSi'],
            'updated_at' => now(),
        ]);

        $docAccountId = DB::table('bacsi')->where('MaBacSi', $v['MaBacSi'])->value('MaTaiKhoan');
        if ($docAccountId) {
            NotificationService::send(
                (int) $docAccountId,
                'thong_bao_chung',
                'Bạn được phân công tư vấn mới',
                'Admin vừa chuyển câu hỏi "' . $row->tieu_de . '" cho bạn xử lý.'
            );
        }

        return response()->json(['success' => true, 'message' => 'Đã phân công bác sĩ phụ trách']);
    }

    /**
     * Admin điều chỉnh thông tin định danh bệnh nhân (có ghi Audit Log).
     * PATCH /admin/benh-nhan/{id}/dinh-danh
     */
    public function adminUpdatePatientIdentity(Request $request, int $id)
    {
        $patient = DB::table('benhnhan')
            ->where('MaBenhNhan', $id)
            ->whereNull('deleted_at')
            ->first();

        if (!$patient) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy bệnh nhân'], 404);
        }

        $v = $request->validate([
            'ho' => 'required|string|max:50',
            'ten' => 'required|string|max:50',
            'ngaysinh' => 'nullable|date',
            'gioitinh' => 'nullable|string|max:10',
            'cccd' => 'required|string|max:20',
            'ly_do_dieu_chinh' => 'required|string|max:255',
        ]);

        $newData = [
            'ho' => trim($v['ho']),
            'ten' => trim($v['ten']),
            'ngaysinh' => $v['ngaysinh'] ?? $patient->ngaysinh,
            'gioitinh' => $v['gioitinh'] ?? $patient->gioitinh,
            'cccd' => trim($v['cccd']),
        ];

        DB::table('benhnhan')->where('MaBenhNhan', $id)->update($newData);

        AuditLogger::log(
            'UPDATE_IDENTITY',
            'benhnhan',
            $id,
            [
                'ho' => $patient->ho,
                'ten' => $patient->ten,
                'ngaysinh' => $patient->ngaysinh,
                'gioitinh' => $patient->gioitinh,
                'cccd' => $patient->cccd,
            ],
            array_merge($newData, ['ly_do' => trim($v['ly_do_dieu_chinh'])]),
            $request
        );

        if ($patient->MaTaiKhoan) {
            NotificationService::send(
                (int) $patient->MaTaiKhoan,
                'thong_bao_chung',
                'Hồ sơ định danh đã được cập nhật',
                'Quản trị viên đã điều chỉnh thông tin định danh hồ sơ của bạn theo yêu cầu đối chiếu.'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật thông tin định danh & ghi Audit Log',
        ]);
    }

    /**
     * Tổng hợp dữ liệu Trang chủ Bệnh nhân trong 1 request duy nhất.
     * GET /benhnhan/home-summary
     */
    public function homeSummary(Request $request)
    {
        $extract = static function (callable $fn): array {
            try {
                $res = $fn();
                if ($res instanceof \Illuminate\Http\JsonResponse) {
                    $data = $res->getData(true);
                    return is_array($data['data'] ?? null) ? $data['data'] : [];
                }
            } catch (\Throwable $e) {
                // Fallback gracefully per section
            }
            return [];
        };

        $appointments = $extract(fn () => app(\App\Http\Controllers\benhnhan\LichKhamController::class)->getMyAppointments($request));
        $notifReq = clone $request;
        $notifReq->query->set('limit', 15);
        $notifications = $extract(fn () => app(\App\Http\Controllers\ThongBaoController::class)->index($notifReq));
        $followUps = $extract(fn () => app(\App\Http\Controllers\ChinhSachVaTaiKhamController::class)->followUpReminders($request));
        $profiles = $extract(fn () => app(\App\Http\Controllers\benhnhan\ProfileController::class)->familyProfiles($request));

        $doctors = Cache::remember('catalog_doctors_public_v1', 180, function () use ($extract, $request) {
            return $extract(fn () => app(\App\Http\Controllers\Admin\BacSiController::class)->index($request));
        });
        // Reuse BannerController & KhoaController caches directly so Admin updates invalidate home-summary immediately
        $banners = $extract(fn () => app(\App\Http\Controllers\Admin\BannerController::class)->publicIndex());
        $departments = $extract(fn () => app(\App\Http\Controllers\Admin\KhoaController::class)->index($request));

        return response()->json([
            'success' => true,
            'data' => [
                'appointments' => $appointments,
                'notifications' => $notifications,
                'follow_ups' => $followUps,
                'profiles' => $profiles,
                'doctors' => $doctors,
                'banners' => $banners,
                'departments' => $departments,
            ],
        ]);
    }
}
