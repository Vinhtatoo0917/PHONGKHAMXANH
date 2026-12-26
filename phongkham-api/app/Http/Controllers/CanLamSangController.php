<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CanLamSangController extends Controller
{
    /**
     * Danh sách chỉ định CLS đang chờ thực hiện / chờ BS CĐHA đọc phim (đầy đủ trường BN, BS/Khoa, Nội/Ngoại trú).
     * GET /can-lam-sang/danh-sach?loai=xn|cdha|cho_doc
     */
    public function danhSachCho(Request $request)
    {
        $loai = $request->query('loai', 'all');

        $query = DB::table('chitietphieuchidinh as ct')
            ->join('phieuchidinh as p', 'ct.MaPhieu', '=', 'p.MaPhieu')
            ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('nhapvien as nv', function ($j) {
                $j->on('lk.MaLichKham', '=', 'nv.MaLichKham');
            })
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->select(
                'ct.MaChiTietPhieu',
                'ct.MaPhieu',
                'ct.TrangThai',
                'ct.trang_thai_ket_qua',
                'ct.ChiSo',
                'ct.KetQua',
                'ct.danh_gia',
                'ct.la_gia_tri_nguy_hiem',
                'ct.NgayCoKetQua',
                'ct.FileKetQua',
                'ct.mo_ta_cdha',
                'p.MaLichKham',
                'p.muc_uu_tien',
                'p.GhiChu as thong_tin_lam_sang',
                'p.NgayChiDinh as NgayTao',
                'dv.TenDichVu',
                'dv.loai_dich_vu',
                'dv.don_vi_ket_qua',
                'dv.gia_tri_tham_chieu_min',
                'dv.gia_tri_tham_chieu_max',
                'bn.MaBenhNhan',
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.BHYT',
                'skb.ma_so_kham',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as SdtBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'k.TenKhoa',
                DB::raw("CASE WHEN nv.MaNhapVien IS NOT NULL THEN 1 ELSE 0 END as la_noi_tru")
            )
            ->orderByRaw("CASE WHEN p.muc_uu_tien = 'stat' THEN 0 WHEN p.muc_uu_tien = 'khan' THEN 1 ELSE 2 END")
            ->orderByDesc('ct.MaChiTietPhieu');

        if ($loai === 'cho_doc') {
            $query->where('ct.trang_thai_ket_qua', 'nhap');
        } else {
            $query->whereNotIn('ct.TrangThai', ['completed', 'HoanThanh']);
            if ($loai === 'xn') {
                $query->where('dv.loai_dich_vu', 'xet_nghiem');
            } elseif ($loai === 'cdha') {
                $query->where('dv.loai_dich_vu', 'cdha');
            }
        }

        return response()->json(['success' => true, 'data' => $query->limit(80)->get()]);
    }

    /**
     * Dashboard Tổng quan KTV Xét nghiệm (Hàng đợi chờ, Tiếp nhận mẫu, Đã trả kết quả, Critical Value, Trạng thái thanh toán).
     * GET /can-lam-sang/xn/tong-quan
     */
    public function xnTongQuan()
    {
        $today = now()->toDateString();

        $allXn = DB::table('chitietphieuchidinh as ct')
            ->join('phieuchidinh as p', 'ct.MaPhieu', '=', 'p.MaPhieu')
            ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('taikhoan as tk_ktv', 'ct.xac_nhan_boi', '=', 'tk_ktv.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('nhapvien as nv', 'lk.MaLichKham', '=', 'nv.MaLichKham')
            ->leftJoin('hoadon as hd', function ($j) {
                $j->on('lk.MaLichKham', '=', 'hd.MaLichKham')->whereNull('hd.deleted_at');
            })
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('dv.loai_dich_vu', 'xet_nghiem')
            ->select(
                'ct.MaChiTietPhieu',
                'ct.MaPhieu',
                'ct.TrangThai',
                'ct.ma_mau',
                'ct.loai_benh_pham',
                'ct.may_xet_nghiem',
                'ct.thoi_diem_lay_mau',
                'ct.ly_do_tu_choi_mau',
                'ct.trang_thai_ket_qua',
                'ct.ChiSo',
                'ct.KetQua',
                'ct.danh_gia',
                'ct.muc_do_danh_gia',
                'ct.danh_gia_bs',
                'ct.danh_gia_luc',
                'ct.la_gia_tri_nguy_hiem',
                'ct.da_escalate_truong_khoa',
                'ct.escalate_luc',
                'ct.NgayCoKetQua',
                'p.MaLichKham',
                'p.muc_uu_tien',
                'p.nguon_yeu_cau',
                'p.bs_da_nhan_luc',
                'p.GhiChu as thong_tin_lam_sang',
                'p.NgayChiDinh as NgayTao',
                'lk.SoThuTu',
                'lk.TrangThai as TrangThaiLichKham',
                'lk.ly_do_kham',
                'dv.TenDichVu',
                'dv.loai_dich_vu',
                'dv.don_vi_ket_qua',
                'dv.gia_tri_tham_chieu_min',
                'dv.gia_tri_tham_chieu_max',
                'bn.MaBenhNhan',
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.BHYT',
                'skb.ma_so_kham',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as SdtBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'k.TenKhoa',
                DB::raw("COALESCE(NULLIF(tk_ktv.ho_ten, ''), tk_ktv.email) as NguoiThucHien"),
                DB::raw("COALESCE(hd.TrangThai, 'unpaid') as TrangThaiHoaDon"),
                DB::raw("CASE WHEN nv.MaNhapVien IS NOT NULL THEN 1 ELSE 0 END as la_noi_tru")
            )
            ->orderByDesc('ct.MaChiTietPhieu')
            ->limit(150)
            ->get()
            ->unique('MaChiTietPhieu')
            ->values();

        $pending = $allXn->filter(fn ($r) => !in_array($r->TrangThai, ['completed', 'HoanThanh'], true))->values();
        $completed = $allXn->filter(fn ($r) => in_array($r->TrangThai, ['completed', 'HoanThanh'], true))->values();

        $summary = [
            'pending_total' => $pending->count(),
            'stat_count' => $pending->where('muc_uu_tien', 'stat')->count(),
            'khan_count' => $pending->where('muc_uu_tien', 'khan')->count(),
            'thuong_count' => $pending->filter(fn ($r) => !in_array($r->muc_uu_tien, ['stat', 'khan'], true))->count(),
            'processing_count' => $pending->where('TrangThai', 'processing')->count(),
            'inpatient_pending' => $pending->where('la_noi_tru', 1)->count(),
            'completed_total' => $completed->count(),
            'completed_today' => $completed->filter(fn ($r) => str_starts_with((string) ($r->NgayCoKetQua ?? ''), $today))->count(),
            'critical_count' => $allXn->where('la_gia_tri_nguy_hiem', 1)->count(),
            'critical_completed_count' => $completed->where('la_gia_tri_nguy_hiem', 1)->count(),
            'critical_unacked_count' => $completed->filter(fn ($r) => (int) ($r->la_gia_tri_nguy_hiem ?? 0) === 1 && empty($r->bs_da_nhan_luc) && empty($r->muc_do_danh_gia))->count(),
            'doc_reviewed_count' => $completed->filter(fn ($r) => !empty($r->muc_do_danh_gia) || !empty($r->bs_da_nhan_luc))->count(),
            'abnormal_count' => $completed->filter(fn ($r) => in_array($r->danh_gia, ['high', 'low'], true))->count(),
        ];

        $priorityOrder = ['stat' => 0, 'khan' => 1];
        $pendingSorted = $pending->sortBy(fn ($r) => ($priorityOrder[$r->muc_uu_tien] ?? 2) . '_' . str_pad((string) (99999999 - (int) $r->MaChiTietPhieu), 8, '0', STR_PAD_LEFT))->values();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $summary,
                'pending' => $pendingSorted,
                'completed' => $completed->take(200)->values(),
            ],
        ]);
    }

    /**
     * KTV XN gửi nhắc khẩn Critical Value tới Bác sĩ chỉ định & Escalate lên Trưởng khoa khi chưa thấy BS xác nhận.
     * POST /can-lam-sang/xn/{maChiTietPhieu}/nhac-critical
     */
    public function nhacCriticalValue(Request $request, $maChiTietPhieu)
    {
        $v = $request->validate([
            'ghi_chu' => 'nullable|string|max:255',
        ]);

        $row = DB::table('chitietphieuchidinh as ct')
            ->join('phieuchidinh as p', 'ct.MaPhieu', '=', 'p.MaPhieu')
            ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->where('ct.MaChiTietPhieu', $maChiTietPhieu)
            ->select(
                'ct.*',
                'p.MaLichKham',
                'dv.TenDichVu',
                'bs.MaTaiKhoan as DocAcc',
                'bs.MaKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
            )
            ->first();

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu xét nghiệm'], 404);
        }

        DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->update([
            'da_escalate_truong_khoa' => 1,
            'escalate_luc' => now(),
        ]);

        $note = trim((string) ($v['ghi_chu'] ?? ''));
        $msg = "KHẨN CRITICAL VALUE — BN {$row->TenBenhNhan} (Ca #{$row->MaLichKham}, Phiếu #{$row->MaPhieu}): {$row->TenDichVu} = " . ($row->ChiSo ?: $row->KetQua ?: 'Bất thường nguy hiểm') . ($note ? ". Ghi chú KTV: {$note}" : '. Đề nghị Bác sĩ / Trưởng khoa xử trí ngay!');

        $notified = 0;
        try {
            $targets = collect();
            if ($row->DocAcc) {
                $targets->push((int) $row->DocAcc);
            }
            // Gửi thêm tới Trưởng khoa (nếu có) hoặc Bác sĩ phụ trách khoa
            if ($row->MaKhoa) {
                $chiefAccs = DB::table('bacsi')
                    ->where('MaKhoa', $row->MaKhoa)
                    ->where('la_truong_khoa', 1)
                    ->pluck('MaTaiKhoan');
                foreach ($chiefAccs as $ca) {
                    if ($ca) $targets->push((int) $ca);
                }
            }
            foreach ($targets->unique() as $accId) {
                DB::table('thong_bao')->insert([
                    'ma_tai_khoan' => $accId,
                    'loai' => 'critical_cls',
                    'tieu_de' => "🚨 NHẮC KHẨN CRITICAL VALUE: {$row->TenDichVu}",
                    'noi_dung' => $msg,
                    'kenh' => 'app',
                    'la_khan_cap' => 1,
                    'trang_thai' => 'da_gui',
                    'created_at' => now(),
                ]);
                $notified++;
            }
        } catch (\Throwable $e) {
        }

        AuditLogger::log('nhac_critical_value', 'chitietphieuchidinh', $maChiTietPhieu, null, ['da_escalate_truong_khoa' => 1, 'ghi_chu' => $note, 'notified' => $notified], $request);

        return response()->json([
            'success' => true,
            'message' => "Đã gửi cảnh báo nhắc khẩn Critical Value (#{$maChiTietPhieu}) tới Bác sĩ & Trưởng khoa",
            'data' => DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->first(),
        ]);
    }

    /**
     * KTV XN tiếp nhận mẫu & gán mã vạch ống mẫu (pending -> processing).
     * POST /can-lam-sang/xn/{maChiTietPhieu}/tiep-nhan-mau
     */
    public function tiepNhanMau(Request $request, $maChiTietPhieu)
    {
        $v = $request->validate([
            'loai_benh_pham' => 'nullable|string|max:100',
        ]);

        $ct = DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->first();
        if (!$ct) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu xét nghiệm'], 404);
        }
        if (in_array($ct->TrangThai, ['completed', 'HoanThanh'], true)) {
            return response()->json(['success' => false, 'message' => 'Phiếu xét nghiệm đã có kết quả hoàn tất, không thể từ chối mẫu'], 422);
        }

        $maMau = !empty($ct->ma_mau)
            ? $ct->ma_mau
            : ('MAU-' . now()->format('Ymd') . '-' . str_pad((string) $maChiTietPhieu, 4, '0', STR_PAD_LEFT));
        $loaiBp = trim((string) ($v['loai_benh_pham'] ?? '')) ?: 'Máu toàn phần (EDTA)';

        DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->update([
            'TrangThai' => 'processing',
            'ma_mau' => $maMau,
            'loai_benh_pham' => $loaiBp,
            'thoi_diem_lay_mau' => now(),
            'ly_do_tu_choi_mau' => null,
        ]);

        AuditLogger::log('tiep_nhan_mau_xn', 'chitietphieuchidinh', $maChiTietPhieu, ['TrangThai' => $ct->TrangThai], ['TrangThai' => 'processing', 'ma_mau' => $maMau, 'loai_benh_pham' => $loaiBp], $request);

        return response()->json([
            'success' => true,
            'message' => "Đã tiếp nhận mẫu {$maMau} ({$loaiBp}) — Chuyển sang Đang chạy máy",
            'data' => DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->first(),
        ]);
    }

    /**
     * KTV XN từ chối mẫu không đạt chuẩn (vỡ hồng cầu, đông mẫu, thiếu thể tích, sai nhãn) & báo Bác sĩ / Điều dưỡng lấy lại mẫu.
     * POST /can-lam-sang/xn/{maChiTietPhieu}/tu-choi-mau
     */
    public function tuChoiMau(Request $request, $maChiTietPhieu)
    {
        $v = $request->validate([
            'ly_do' => 'required|string|max:255',
        ]);

        $ct = DB::table('chitietphieuchidinh as ct')
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('ct.MaChiTietPhieu', $maChiTietPhieu)
            ->select('ct.*', 'dv.TenDichVu')
            ->first();

        if (!$ct) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu xét nghiệm'], 404);
        }
        if (in_array($ct->TrangThai, ['completed', 'HoanThanh'], true)) {
            return response()->json(['success' => false, 'message' => 'Phiếu xét nghiệm đã có kết quả hoàn tất, không thể từ chối mẫu'], 422);
        }

        DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->update([
            'TrangThai' => 'pending',
            'ly_do_tu_choi_mau' => trim($v['ly_do']),
        ]);

        AuditLogger::log('tu_choi_mau_xn', 'chitietphieuchidinh', $maChiTietPhieu, ['TrangThai' => $ct->TrangThai], ['TrangThai' => 'pending', 'ly_do' => $v['ly_do']], $request);

        // Thông báo Bác sĩ chỉ định lấy lại mẫu
        try {
            $info = DB::table('phieuchidinh as p')
                ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
                ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->where('p.MaPhieu', $ct->MaPhieu)
                ->select('bs.MaTaiKhoan as DocAcc', 'bn.MaTaiKhoan as PatAcc', DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"))
                ->first();
            if ($info && $info->DocAcc) {
                \App\Services\NotificationService::send(
                    (int) $info->DocAcc,
                    'thong_bao_chung',
                    "Yêu cầu lấy lại mẫu XN #{$maChiTietPhieu}: {$ct->TenDichVu}",
                    "Mẫu xét nghiệm Nội trú của BN {$info->TenBenhNhan} không đạt chuẩn ({$v['ly_do']}). Vui lòng cho Điều dưỡng lấy lại ống mẫu mới."
                );
            }
            $nurseIds = DB::table('taikhoan')->where('VaiTro', 'yta')->pluck('MaTaiKhoan');
            foreach ($nurseIds as $nid) {
                \App\Services\NotificationService::send(
                    (int) $nid,
                    'thong_bao_chung',
                    "Yêu cầu lấy lại mẫu Nội trú #{$maChiTietPhieu}: {$ct->TenDichVu}",
                    "BN {$info->TenBenhNhan}: ống mẫu không đạt chuẩn ({$v['ly_do']}). KTV Lab đề nghị Điều dưỡng lấy lại mẫu gửi xuống phòng Xét nghiệm."
                );
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => "Đã gửi yêu cầu lấy lại mẫu #{$maChiTietPhieu} ({$v['ly_do']}) tới Bác sĩ & Điều dưỡng Nội trú",
        ]);
    }

    /**
     * Danh mục tạo phiếu Xét nghiệm riêng (Bệnh nhân tự yêu cầu không qua BS khám).
     * GET /can-lam-sang/xn/danh-muc-tao-phieu
     */
    public function danhMucTaoPhieuXn()
    {
        $patients = DB::table('benhnhan as bn')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->select(
                'bn.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.BHYT',
                'skb.ma_so_kham',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as SdtBenhNhan")
            )
            ->orderByDesc('bn.MaBenhNhan')
            ->limit(120)
            ->get();

        $services = DB::table('dichvu')
            ->where('loai_dich_vu', 'xet_nghiem')
            ->select('MaDichVu', 'TenDichVu', 'Gia', 'don_vi_ket_qua', 'gia_tri_tham_chieu_min', 'gia_tri_tham_chieu_max')
            ->orderBy('TenDichVu')
            ->get();

        $doctors = DB::table('bacsi as bs')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->select(
                'bs.MaBacSi',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'k.TenKhoa'
            )
            ->orderBy('bs.MaBacSi')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'patients' => $patients,
                'services' => $services,
                'doctors' => $doctors,
            ],
        ]);
    }

    /**
     * Tiếp nhận yêu cầu Xét nghiệm riêng từ Bệnh nhân (Walk-in Lab) & tự đồng bộ hóa đơn sang Thu ngân.
     * POST /can-lam-sang/xn/tao-phieu-rieng
     */
    public function taoPhieuXetNghiemRieng(Request $request)
    {
        $v = $request->validate([
            'ma_benh_nhan' => 'required|integer|exists:benhnhan,MaBenhNhan',
            'dich_vu_ids' => 'required|array|min:1',
            'dich_vu_ids.*' => 'integer|exists:dichvu,MaDichVu',
            'muc_uu_tien' => 'nullable|in:thuong,khan,stat',
            'ma_bac_si_doc_kq' => 'nullable|integer|exists:bacsi,MaBacSi',
            'ghi_chu' => 'nullable|string|max:255',
        ]);

        $services = DB::table('dichvu')
            ->whereIn('MaDichVu', $v['dich_vu_ids'])
            ->where('loai_dich_vu', 'xet_nghiem')
            ->get();

        if ($services->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Vui lòng chọn ít nhất 1 dịch vụ xét nghiệm hợp lệ'], 422);
        }

        $tongTien = (float) $services->sum('Gia');
        $maBacSi = (int) ($v['ma_bac_si_doc_kq'] ?? 0);
        if (!$maBacSi) {
            $maBacSi = (int) (DB::table('bacsi')->orderBy('MaBacSi')->value('MaBacSi') ?? 1);
        }

        $account = $request->attributes->get('auth_account');
        $mucUuTien = $v['muc_uu_tien'] ?? 'thuong';
        $ghiChu = trim((string) ($v['ghi_chu'] ?? ''));

        $created = DB::transaction(function () use ($v, $services, $tongTien, $maBacSi, $account, $mucUuTien, $ghiChu) {
            $maLichKham = DB::table('lichkham')->insertGetId([
                'MaBenhNhan' => $v['ma_benh_nhan'],
                'TrangThai' => 'cho_ket_qua_xn',
                'TrangThaiThanhToan' => 'unpaid',
                'TongTien' => $tongTien,
                'ThoiDiemCheckIn' => now(),
                'MaNhanVienCheckIn' => null,
                'loai_kham' => 'xet_nghiem_rieng',
                'ly_do_kham' => 'Bệnh nhân đăng ký xét nghiệm riêng' . ($ghiChu ? ': ' . $ghiChu : ''),
            ]);

            $maPhieu = DB::table('phieuchidinh')->insertGetId([
                'MaLichKham' => $maLichKham,
                'MaBacSi' => $maBacSi,
                'ma_bac_si_chi_dinh' => $v['ma_bac_si_doc_kq'] ?? null,
                'NgayChiDinh' => now(),
                'TrangThai' => 'pending',
                'GhiChu' => '[XN RIÊNG - BN TỰ YÊU CẦU]' . ($ghiChu ? ' ' . $ghiChu : ''),
                'muc_uu_tien' => $mucUuTien,
                'nguon_yeu_cau' => 'benh_nhan_tu_yeu_cau',
                'la_gia_tri_nguy_hiem' => 0,
            ]);

            $ctIds = [];
            foreach ($services as $sv) {
                $ctIds[] = DB::table('chitietphieuchidinh')->insertGetId([
                    'MaPhieu' => $maPhieu,
                    'MaDichVu' => $sv->MaDichVu,
                    'TrangThai' => 'pending',
                    'trang_thai_ket_qua' => 'nhap',
                    'la_gia_tri_nguy_hiem' => 0,
                ]);
            }

            $maHoaDon = DB::table('hoadon')->insertGetId([
                'MaBenhNhan' => $v['ma_benh_nhan'],
                'MaLichKham' => $maLichKham,
                'LoaiHoaDon' => 'xet_nghiem_rieng',
                'TongTien' => $tongTien,
                'GiamBHYT' => 0,
                'SoTienPhaiTra' => $tongTien,
                'TrangThai' => 'unpaid',
                'NgayTao' => now(),
            ]);

            return [
                'MaLichKham' => $maLichKham,
                'MaPhieu' => $maPhieu,
                'MaHoaDon' => $maHoaDon,
                'ChiTietIds' => $ctIds,
                'TongTien' => $tongTien,
            ];
        });

        AuditLogger::log('tao_phieu_xn_rieng', 'phieuchidinh', $created['MaPhieu'], null, $created, $request);

        // Thông báo cho Bệnh nhân & Thu ngân biết có hóa đơn XN riêng
        try {
            $bn = DB::table('benhnhan')->where('MaBenhNhan', $v['ma_benh_nhan'])->first();
            $tenBn = $bn ? trim(($bn->ho ?? '') . ' ' . ($bn->ten ?? '')) : ('BN #' . $v['ma_benh_nhan']);
            if ($bn && $bn->MaTaiKhoan) {
                \App\Services\NotificationService::send(
                    (int) $bn->MaTaiKhoan,
                    'thong_bao_chung',
                    "Đã tiếp nhận phiếu Xét nghiệm riêng #{$created['MaPhieu']}",
                    "Phiếu xét nghiệm riêng gồm {$services->count()} chỉ số (tổng " . number_format($tongTien) . "đ) đã được tạo. Vui lòng thanh toán tại quầy Thu ngân và lấy mẫu tại Phòng Xét nghiệm."
                );
            }
            $cashierIds = DB::table('taikhoan')->where('VaiTro', 'thungan')->pluck('MaTaiKhoan');
            foreach ($cashierIds as $cid) {
                \App\Services\NotificationService::send(
                    (int) $cid,
                    'thong_bao_chung',
                    "Hóa đơn XN riêng mới #{$created['MaHoaDon']} — {$tenBn}",
                    "Phòng Lab vừa tiếp nhận yêu cầu XN riêng (Ca #{$created['MaLichKham']}) tổng " . number_format($tongTien) . "đ, chờ thu phí."
                );
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => "Đã tạo Phiếu XN riêng #{$created['MaPhieu']} (Ca #{$created['MaLichKham']}, {$services->count()} XN) & đồng bộ Hóa đơn #{$created['MaHoaDon']} sang Thu ngân",
            'data' => $created,
        ]);
    }

    /**
     * KTV XN nhập kết quả (hỗ trợ cả định lượng số VÀ định tính Âm tính/Dương tính), tự đánh giá normal/low/high, lưu máy XN + KTV & đồng bộ BS + BN.
     * POST /can-lam-sang/xn/{maChiTietPhieu}/nhap-ket-qua
     */
    public function nhapKetQuaXn(Request $request, $maChiTietPhieu)
    {
        $validated = $request->validate([
            'gia_tri_so' => 'nullable|numeric',
            'ket_qua_dinh_tinh' => 'nullable|string|max:100',
            'may_xet_nghiem' => 'nullable|string|max:120',
            'ket_qua_text' => 'nullable|string|max:1000',
            'la_gia_tri_nguy_hiem' => 'nullable|boolean',
        ]);

        if (($validated['gia_tri_so'] ?? null) === null && empty(trim((string) ($validated['ket_qua_dinh_tinh'] ?? '')))) {
            return response()->json(['success' => false, 'message' => 'Vui lòng nhập Giá trị số hoặc chọn Kết quả định tính (Âm tính / Dương tính)'], 422);
        }

        $ct = DB::table('chitietphieuchidinh as ct')
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('ct.MaChiTietPhieu', $maChiTietPhieu)
            ->select('ct.*', 'dv.TenDichVu', 'dv.loai_dich_vu', 'dv.don_vi_ket_qua', 'dv.gia_tri_tham_chieu_min', 'dv.gia_tri_tham_chieu_max')
            ->first();

        if (!$ct) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy chi tiết phiếu chỉ định'], 404);
        }

        $danhGia = 'normal';
        $dinhTinh = trim((string) ($validated['ket_qua_dinh_tinh'] ?? ''));
        if ($dinhTinh !== '') {
            $chiSo = $dinhTinh;
            $lowDt = mb_strtolower($dinhTinh);
            if (str_contains($lowDt, 'dương tính') || str_contains($lowDt, 'positive') || str_contains($lowDt, 'nghi ngờ')) {
                $danhGia = 'high';
            }
        } else {
            $val = (float) $validated['gia_tri_so'];
            if ($ct->gia_tri_tham_chieu_min !== null && $val < (float) $ct->gia_tri_tham_chieu_min) {
                $danhGia = 'low';
            } elseif ($ct->gia_tri_tham_chieu_max !== null && $val > (float) $ct->gia_tri_tham_chieu_max) {
                $danhGia = 'high';
            }
            $donVi = ($ct->don_vi_ket_qua && $ct->don_vi_ket_qua !== 'Định tính') ? (' ' . $ct->don_vi_ket_qua) : '';
            $chiSo = $val . $donVi;
        }

        $isCritical = (bool) ($validated['la_gia_tri_nguy_hiem'] ?? false);
        $mayXn = trim((string) ($validated['may_xet_nghiem'] ?? '')) ?: null;
        $account = $request->attributes->get('auth_account');
        $ktvAccId = $account->MaTaiKhoan ?? null;

        DB::transaction(function () use ($ct, $chiSo, $danhGia, $validated, $isCritical, $mayXn, $ktvAccId) {
            DB::table('chitietphieuchidinh')
                ->where('MaChiTietPhieu', $ct->MaChiTietPhieu)
                ->update([
                    'ChiSo' => $chiSo,
                    'KetQua' => trim((string) ($validated['ket_qua_text'] ?? '')) ?: $chiSo,
                    'may_xet_nghiem' => $mayXn ?? $ct->may_xet_nghiem,
                    'danh_gia' => $danhGia,
                    'la_gia_tri_nguy_hiem' => $isCritical,
                    'xac_nhan_boi' => $ktvAccId,
                    'trang_thai_ket_qua' => 'da_ky',
                    'TrangThai' => 'completed',
                    'NgayCoKetQua' => now(),
                ]);

            $stillPending = DB::table('chitietphieuchidinh')
                ->where('MaPhieu', $ct->MaPhieu)
                ->whereNotIn('TrangThai', ['completed', 'HoanThanh'])
                ->exists();

            $phieuUpdate = [];
            if ($isCritical) {
                $phieuUpdate['la_gia_tri_nguy_hiem'] = true;
            }
            if (!$stillPending) {
                $phieuUpdate['TrangThai'] = 'completed';
            }
            if (!empty($phieuUpdate)) {
                DB::table('phieuchidinh')->where('MaPhieu', $ct->MaPhieu)->update($phieuUpdate);
            }
        });

        $updated = DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->first();
        AuditLogger::log('nhap_ket_qua_xn', 'chitietphieuchidinh', $maChiTietPhieu, null, $updated, $request);

        // Đẩy thông báo realtime cho cả Bác sĩ chỉ định VÀ Bệnh nhân (App)
        try {
            $info = DB::table('phieuchidinh as p')
                ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
                ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->where('p.MaPhieu', $ct->MaPhieu)
                ->select('bs.MaTaiKhoan as DocAcc', 'bn.MaTaiKhoan as PatAcc', 'lk.MaLichKham', DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"))
                ->first();
            if ($info && $info->DocAcc) {
                $extraParts = [];
                if ($ct->ma_mau) $extraParts[] = "Mã mẫu: {$ct->ma_mau}";
                if ($mayXn) $extraParts[] = "Máy: {$mayXn}";
                $extraStr = $extraParts ? (' (' . implode(' • ', $extraParts) . ')') : '';
                DB::table('thong_bao')->insert([
                    'ma_tai_khoan' => $info->DocAcc,
                    'loai' => $isCritical ? 'critical_cls' : 'ket_qua_cls',
                    'tieu_de' => $isCritical ? "CẢNH BÁO NGUY HIỂM: {$ct->TenDichVu}" : "Có kết quả XN mới: {$ct->TenDichVu}",
                    'noi_dung' => "BN {$info->TenBenhNhan} (Ca khám #{$info->MaLichKham}, Phiếu #{$ct->MaPhieu}): {$chiSo}{$extraStr}. Mời Bác sĩ kiểm tra trước khi kết luận.",
                    'kenh' => 'app',
                    'la_khan_cap' => $isCritical,
                    'trang_thai' => 'da_gui',
                    'created_at' => now(),
                ]);
            }
            if ($info && $info->PatAcc) {
                \App\Services\NotificationService::send(
                    (int) $info->PatAcc,
                    'thong_bao_chung',
                    "Đã có kết quả xét nghiệm: {$ct->TenDichVu}",
                    "Kết quả xét nghiệm {$ct->TenDichVu} của bạn đã hoàn thành ({$chiSo}). Vui lòng quay lại phòng khám để Bác sĩ đọc kết quả và kết luận."
                );
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Nhập và ký kết quả xét nghiệm thành công — Đã đồng bộ sang Bác sĩ & Bệnh nhân',
            'data' => $updated,
        ]);
    }

    /**
     * Dashboard Tổng quan KTV CĐHA (Hàng đợi chờ chụp, Đang chụp / Chờ BS đọc phim, Đã ký kết quả, Trạng thái thanh toán).
     * GET /can-lam-sang/cdha/tong-quan
     */
    public function cdhaTongQuan()
    {
        $today = now()->toDateString();

        $allCdha = DB::table('chitietphieuchidinh as ct')
            ->join('phieuchidinh as p', 'ct.MaPhieu', '=', 'p.MaPhieu')
            ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('bacsi as bs_ky', 'ct.xac_nhan_boi', '=', 'bs_ky.MaBacSi')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('nhapvien as nv', 'lk.MaLichKham', '=', 'nv.MaLichKham')
            ->leftJoin('hoadon as hd', function ($j) {
                $j->on('lk.MaLichKham', '=', 'hd.MaLichKham')->whereNull('hd.deleted_at');
            })
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('dv.loai_dich_vu', 'cdha')
            ->select(
                'ct.MaChiTietPhieu',
                'ct.MaPhieu',
                'ct.TrangThai',
                'ct.ma_mau',
                'ct.may_xet_nghiem',
                'ct.thoi_diem_lay_mau',
                'ct.trang_thai_ket_qua',
                'ct.FileKetQua',
                'ct.mo_ta_cdha',
                'ct.nhan_xet_bs_cdha',
                'ct.de_nghi_bs_cdha',
                'ct.KetQua',
                'ct.la_gia_tri_nguy_hiem',
                'ct.NgayCoKetQua',
                'p.MaLichKham',
                'p.muc_uu_tien',
                'p.nguon_yeu_cau',
                'p.GhiChu as thong_tin_lam_sang',
                'p.NgayChiDinh as NgayTao',
                'lk.SoThuTu',
                'lk.ly_do_kham',
                'dv.TenDichVu',
                'dv.Gia',
                'bn.MaBenhNhan',
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.BHYT',
                'skb.ma_so_kham',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as SdtBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'k.TenKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(bs_ky.ho,''), ' ', COALESCE(bs_ky.ten,''))) as BacSiDocPhim"),
                DB::raw("COALESCE(hd.TrangThai, 'unpaid') as TrangThaiHoaDon"),
                DB::raw("CASE WHEN nv.MaNhapVien IS NOT NULL THEN 1 ELSE 0 END as la_noi_tru")
            )
            ->orderByDesc('ct.MaChiTietPhieu')
            ->limit(200)
            ->get()
            ->unique('MaChiTietPhieu')
            ->values();

        $pending = $allCdha->filter(fn ($r) => !in_array($r->TrangThai, ['completed', 'HoanThanh'], true) && empty($r->FileKetQua))->values();
        $waitingRead = $allCdha->filter(fn ($r) => !in_array($r->TrangThai, ['completed', 'HoanThanh'], true) && !empty($r->FileKetQua))->values();
        $completed = $allCdha->filter(fn ($r) => in_array($r->TrangThai, ['completed', 'HoanThanh'], true))->values();
        $history = $allCdha->filter(fn ($r) => in_array($r->TrangThai, ['completed', 'HoanThanh'], true) || !empty($r->FileKetQua))->values();

        $summary = [
            'pending_total' => $pending->count(),
            'stat_count' => $pending->where('muc_uu_tien', 'stat')->count(),
            'khan_count' => $pending->where('muc_uu_tien', 'khan')->count(),
            'thuong_count' => $pending->filter(fn ($r) => !in_array($r->muc_uu_tien, ['stat', 'khan'], true))->count(),
            'waiting_read_count' => $waitingRead->count(),
            'inpatient_pending' => $pending->where('la_noi_tru', 1)->count(),
            'completed_total' => $completed->count(),
            'completed_today' => $completed->filter(fn ($r) => str_starts_with((string) ($r->NgayCoKetQua ?? ''), $today))->count(),
            'critical_count' => $allCdha->where('la_gia_tri_nguy_hiem', 1)->count(),
        ];

        $priorityOrder = ['stat' => 0, 'khan' => 1];
        $pendingSorted = $pending->sortBy(fn ($r) => ($priorityOrder[$r->muc_uu_tien] ?? 2) . '_' . str_pad((string) (99999999 - (int) $r->MaChiTietPhieu), 8, '0', STR_PAD_LEFT))->values();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $summary,
                'pending' => $pendingSorted,
                'history' => $history->take(200)->values(),
            ],
        ]);
    }

    /**
     * Danh mục tạo phiếu CĐHA riêng (Bệnh nhân tự đăng ký Siêu âm / X-Quang / ECG).
     * GET /can-lam-sang/cdha/danh-muc-tao-phieu
     */
    public function danhMucTaoPhieuCdha()
    {
        $patients = DB::table('benhnhan as bn')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->select(
                'bn.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.BHYT',
                'skb.ma_so_kham',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as SdtBenhNhan")
            )
            ->orderByDesc('bn.MaBenhNhan')
            ->limit(120)
            ->get();

        $services = DB::table('dichvu')
            ->where('loai_dich_vu', 'cdha')
            ->select('MaDichVu', 'TenDichVu', 'Gia')
            ->orderBy('TenDichVu')
            ->get();

        $doctors = DB::table('bacsi as bs')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->select(
                'bs.MaBacSi',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'k.TenKhoa'
            )
            ->orderBy('bs.MaBacSi')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'patients' => $patients,
                'services' => $services,
                'doctors' => $doctors,
            ],
        ]);
    }

    /**
     * Tiếp nhận yêu cầu CĐHA riêng từ Bệnh nhân (Walk-in Imaging) & tự đồng bộ hóa đơn sang Thu ngân.
     * POST /can-lam-sang/cdha/tao-phieu-rieng
     */
    public function taoPhieuCdhaRieng(Request $request)
    {
        $v = $request->validate([
            'ma_benh_nhan' => 'required|integer|exists:benhnhan,MaBenhNhan',
            'dich_vu_ids' => 'required|array|min:1',
            'dich_vu_ids.*' => 'integer|exists:dichvu,MaDichVu',
            'muc_uu_tien' => 'nullable|in:thuong,khan,stat',
            'ma_bac_si_doc_phim' => 'nullable|integer|exists:bacsi,MaBacSi',
            'ghi_chu' => 'nullable|string|max:255',
        ]);

        $services = DB::table('dichvu')
            ->whereIn('MaDichVu', $v['dich_vu_ids'])
            ->where('loai_dich_vu', 'cdha')
            ->get();

        if ($services->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Vui lòng chọn ít nhất 1 dịch vụ CĐHA hợp lệ'], 422);
        }

        $tongTien = (float) $services->sum('Gia');
        $maBacSi = (int) ($v['ma_bac_si_doc_phim'] ?? 0);
        if (!$maBacSi) {
            $maBacSi = (int) (DB::table('bacsi')->orderBy('MaBacSi')->value('MaBacSi') ?? 1);
        }

        $account = $request->attributes->get('auth_account');
        $mucUuTien = $v['muc_uu_tien'] ?? 'thuong';
        $ghiChu = trim((string) ($v['ghi_chu'] ?? ''));

        $created = DB::transaction(function () use ($v, $services, $tongTien, $maBacSi, $account, $mucUuTien, $ghiChu) {
            $maLichKham = DB::table('lichkham')->insertGetId([
                'MaBenhNhan' => $v['ma_benh_nhan'],
                'TrangThai' => 'cho_ket_qua_xn',
                'TrangThaiThanhToan' => 'unpaid',
                'TongTien' => $tongTien,
                'ThoiDiemCheckIn' => now(),
                'MaNhanVienCheckIn' => null,
                'loai_kham' => 'cdha_rieng',
                'ly_do_kham' => 'Bệnh nhân đăng ký CĐHA riêng' . ($ghiChu ? ': ' . $ghiChu : ''),
            ]);

            $maPhieu = DB::table('phieuchidinh')->insertGetId([
                'MaLichKham' => $maLichKham,
                'MaBacSi' => $maBacSi,
                'ma_bac_si_chi_dinh' => $v['ma_bac_si_doc_phim'] ?? null,
                'NgayChiDinh' => now(),
                'TrangThai' => 'pending',
                'GhiChu' => '[CĐHA RIÊNG - BN TỰ YÊU CẦU]' . ($ghiChu ? ' ' . $ghiChu : ''),
                'muc_uu_tien' => $mucUuTien,
                'nguon_yeu_cau' => 'benh_nhan_tu_yeu_cau',
                'la_gia_tri_nguy_hiem' => 0,
            ]);

            $ctIds = [];
            foreach ($services as $sv) {
                $ctIds[] = DB::table('chitietphieuchidinh')->insertGetId([
                    'MaPhieu' => $maPhieu,
                    'MaDichVu' => $sv->MaDichVu,
                    'TrangThai' => 'pending',
                    'trang_thai_ket_qua' => 'cho_thuc_hien',
                    'la_gia_tri_nguy_hiem' => 0,
                ]);
            }

            $maHoaDon = DB::table('hoadon')->insertGetId([
                'MaBenhNhan' => $v['ma_benh_nhan'],
                'MaLichKham' => $maLichKham,
                'LoaiHoaDon' => 'cdha_rieng',
                'TongTien' => $tongTien,
                'GiamBHYT' => 0,
                'SoTienPhaiTra' => $tongTien,
                'TrangThai' => 'unpaid',
                'NgayTao' => now(),
            ]);

            return [
                'MaLichKham' => $maLichKham,
                'MaPhieu' => $maPhieu,
                'MaHoaDon' => $maHoaDon,
                'ChiTietIds' => $ctIds,
                'TongTien' => $tongTien,
            ];
        });

        AuditLogger::log('tao_phieu_cdha_rieng', 'phieuchidinh', $created['MaPhieu'], null, $created, $request);

        try {
            $bn = DB::table('benhnhan')->where('MaBenhNhan', $v['ma_benh_nhan'])->first();
            $tenBn = $bn ? trim(($bn->ho ?? '') . ' ' . ($bn->ten ?? '')) : ('BN #' . $v['ma_benh_nhan']);
            if ($bn && $bn->MaTaiKhoan) {
                \App\Services\NotificationService::send(
                    (int) $bn->MaTaiKhoan,
                    'thong_bao_chung',
                    "Đã tiếp nhận phiếu CĐHA riêng #{$created['MaPhieu']}",
                    "Phiếu CĐHA riêng gồm {$services->count()} kỹ thuật (tổng " . number_format($tongTien) . "đ) đã được tạo. Vui lòng thanh toán tại Thu ngân và vào phòng chụp."
                );
            }
            $cashierIds = DB::table('taikhoan')->where('VaiTro', 'thungan')->pluck('MaTaiKhoan');
            foreach ($cashierIds as $cid) {
                \App\Services\NotificationService::send(
                    (int) $cid,
                    'thong_bao_chung',
                    "Hóa đơn CĐHA riêng mới #{$created['MaHoaDon']} — {$tenBn}",
                    "Khoa CĐHA vừa tiếp nhận yêu cầu chụp riêng (Ca #{$created['MaLichKham']}) tổng " . number_format($tongTien) . "đ, chờ thu phí."
                );
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => "Đã tạo Phiếu CĐHA riêng #{$created['MaPhieu']} (Ca #{$created['MaLichKham']}) & đồng bộ Hóa đơn #{$created['MaHoaDon']} sang Thu ngân",
            'data' => $created,
        ]);
    }

    /**
     * KTV CĐHA tiếp nhận bệnh nhân vào phòng chụp, kiểm tra an toàn trước chụp & tự sinh mã ca chụp (Study ID).
     * POST /can-lam-sang/cdha/{maChiTietPhieu}/tiep-nhan-chup
     */
    public function tiepNhanChupCdha(Request $request, $maChiTietPhieu)
    {
        $v = $request->validate([
            'may_xet_nghiem' => 'nullable|string|max:120',
            'ghi_chu_an_toan' => 'nullable|string|max:100',
        ]);

        $ct = DB::table('chitietphieuchidinh as ct')
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('ct.MaChiTietPhieu', $maChiTietPhieu)
            ->select('ct.*', 'dv.TenDichVu')
            ->first();
        if (!$ct) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu CĐHA'], 404);
        }

        $studyCode = !empty($ct->ma_mau)
            ? $ct->ma_mau
            : ('CDHA-' . now()->format('Ymd') . '-' . str_pad((string) $maChiTietPhieu, 4, '0', STR_PAD_LEFT));
        $device = trim((string) ($v['may_xet_nghiem'] ?? '')) ?: ($ct->may_xet_nghiem ?: 'Máy CĐHA trung tâm');
        $safety = trim((string) ($v['ghi_chu_an_toan'] ?? '')) ?: ($ct->loai_benh_pham ?: 'Đã xác minh danh tính & an toàn trước chụp');

        DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->update([
            'TrangThai' => 'processing',
            'ma_mau' => $studyCode,
            'may_xet_nghiem' => $device,
            'loai_benh_pham' => $safety,
            'thoi_diem_lay_mau' => now(),
        ]);

        AuditLogger::log('tiep_nhan_chup_cdha', 'chitietphieuchidinh', $maChiTietPhieu, ['TrangThai' => $ct->TrangThai], ['TrangThai' => 'processing', 'ma_mau' => $studyCode, 'may_xet_nghiem' => $device, 'an_toan' => $safety], $request);

        // Thông báo cho Bệnh nhân mời vào phòng chụp
        try {
            $info = DB::table('phieuchidinh as p')
                ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->where('p.MaPhieu', $ct->MaPhieu)
                ->select('bn.MaTaiKhoan as PatAcc', 'lk.MaLichKham')
                ->first();
            if ($info && $info->PatAcc) {
                \App\Services\NotificationService::send(
                    (int) $info->PatAcc,
                    'thong_bao_chung',
                    "Mời vào phòng Chẩn đoán Hình ảnh ({$ct->TenDichVu})",
                    "Ca #{$info->MaLichKham} • Mã ca {$studyCode}: Mời bạn vào phòng {$device} để thực hiện {$ct->TenDichVu}."
                );
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => "Đã tiếp nhận ca chụp {$studyCode} ({$device})",
            'data' => DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->first(),
        ]);
    }

    /**
     * KTV CĐHA gọi bệnh nhân vào phòng chụp (gửi thông báo realtime tới Bệnh nhân).
     * POST /can-lam-sang/cdha/{maChiTietPhieu}/goi-benh-nhan
     */
    public function goiBenhNhanCdha(Request $request, $maChiTietPhieu)
    {
        $row = DB::table('chitietphieuchidinh as ct')
            ->join('phieuchidinh as p', 'ct.MaPhieu', '=', 'p.MaPhieu')
            ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('ct.MaChiTietPhieu', $maChiTietPhieu)
            ->select(
                'ct.MaChiTietPhieu',
                'ct.ma_mau',
                'ct.may_xet_nghiem',
                'lk.MaLichKham',
                'bn.MaTaiKhoan as PatAcc',
                'dv.TenDichVu',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
            )
            ->first();

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu CĐHA'], 404);
        }

        $room = $row->may_xet_nghiem ?: 'Phòng Chẩn đoán Hình ảnh';
        try {
            if ($row->PatAcc) {
                \App\Services\NotificationService::send(
                    (int) $row->PatAcc,
                    'thong_bao_chung',
                    "🔊 Mời vào phòng CĐHA: {$row->TenDichVu}",
                    "Mời BN {$row->TenBenhNhan} (Ca #{$row->MaLichKham}) vào {$room} để thực hiện {$row->TenDichVu}."
                );
            }
        } catch (\Throwable $e) {
        }

        AuditLogger::log('goi_benh_nhan_cdha', 'chitietphieuchidinh', $maChiTietPhieu, null, ['room' => $room], $request);

        return response()->json([
            'success' => true,
            'message' => "Đã gọi BN {$row->TenBenhNhan} vào {$room}",
        ]);
    }

    /**
     * KTV CĐHA upload ảnh DICOM/JPEG/PNG/PDF & mô tả sơ bộ (chưa ký — chờ BS CĐHA đọc phim, MediCore 8.4).
     * POST /can-lam-sang/cdha/{maChiTietPhieu}/upload-ket-qua
     */
    public function uploadCdha(Request $request, $maChiTietPhieu)
    {
        $validated = $request->validate([
            'file_anh' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:10240',
            'file_ket_qua' => 'nullable|string|max:255',
            'may_xet_nghiem' => 'nullable|string|max:120',
            'thuoc_can_quang' => 'nullable|string|max:120',
            'so_luong_phim' => 'nullable|integer|min:1|max:50',
            'bao_bs_doc_gap' => 'nullable|boolean',
            'mo_ta_cdha' => 'required|string',
        ]);

        $ct = DB::table('chitietphieuchidinh as ct')
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('ct.MaChiTietPhieu', $maChiTietPhieu)
            ->select('ct.*', 'dv.TenDichVu')
            ->first();

        if (!$ct) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy chi tiết phiếu chỉ định'], 404);
        }

        $fileUrl = trim((string) ($validated['file_ket_qua'] ?? ''));
        if ($fileUrl !== '' && !preg_match('#^(https?://|/)#i', $fileUrl)) {
            return response()->json(['success' => false, 'message' => 'Đường dẫn file kết quả không hợp lệ'], 422);
        }
        if ($request->hasFile('file_anh')) {
            $fileUrl = \App\Services\SecureImageService::storeUploadedFile(
                $request->file('file_anh'),
                'cdha',
                'cdha_' . $maChiTietPhieu,
                true
            );
        }

        if ($fileUrl === '') {
            return response()->json(['success' => false, 'message' => 'Vui lòng tải lên tệp ảnh/PDF phim chụp hoặc nhập đường dẫn file ảnh CĐHA'], 422);
        }

        $studyCode = !empty($ct->ma_mau)
            ? $ct->ma_mau
            : ('CDHA-' . now()->format('Ymd') . '-' . str_pad((string) $maChiTietPhieu, 4, '0', STR_PAD_LEFT));
        $device = trim((string) ($validated['may_xet_nghiem'] ?? '')) ?: ($ct->may_xet_nghiem ?: null);
        $isUrgent = filter_var($validated['bao_bs_doc_gap'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $techPrefix = [];
        $contrast = trim((string) ($validated['thuoc_can_quang'] ?? ''));
        if ($contrast !== '' && $contrast !== 'Không dùng thuốc cản quang') {
            $techPrefix[] = "Cản quang: {$contrast}";
        }
        if (!empty($validated['so_luong_phim'])) {
            $techPrefix[] = "Số phim/tư thế: {$validated['so_luong_phim']}";
        }
        $moTa = trim($validated['mo_ta_cdha']);
        if (!empty($techPrefix) && !str_contains($moTa, '[Thông số:')) {
            $moTa = '[Thông số: ' . implode(' • ', $techPrefix) . '] ' . $moTa;
        }

        DB::table('chitietphieuchidinh')
            ->where('MaChiTietPhieu', $maChiTietPhieu)
            ->update([
                'FileKetQua' => $fileUrl,
                'mo_ta_cdha' => $moTa,
                'ma_mau' => $studyCode,
                'may_xet_nghiem' => $device,
                'la_gia_tri_nguy_hiem' => $isUrgent ? 1 : ($ct->la_gia_tri_nguy_hiem ?? 0),
                'trang_thai_ket_qua' => 'nhap',
                'TrangThai' => 'processing',
            ]);

        $updated = DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->first();
        AuditLogger::log('upload_cdha', 'chitietphieuchidinh', $maChiTietPhieu, null, $updated, $request);

        // Gửi thông báo realtime tới Bác sĩ chỉ định HOẶC Bác sĩ phụ trách phiếu (hỗ trợ cả ca CĐHA riêng Walk-in)
        try {
            $info = DB::table('phieuchidinh as p')
                ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
                ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->leftJoin('bacsi as bs_llv', 'llv.MaBacSi', '=', 'bs_llv.MaBacSi')
                ->leftJoin('bacsi as bs_p', 'p.MaBacSi', '=', 'bs_p.MaBacSi')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->where('p.MaPhieu', $ct->MaPhieu)
                ->select(
                    DB::raw('COALESCE(bs_llv.MaTaiKhoan, bs_p.MaTaiKhoan) as DocAcc'),
                    'bn.MaTaiKhoan as PatAcc',
                    'lk.MaLichKham',
                    DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
                )
                ->first();
            if ($info && $info->DocAcc) {
                DB::table('thong_bao')->insert([
                    'ma_tai_khoan' => $info->DocAcc,
                    'loai' => $isUrgent ? 'critical_cls' : 'ket_qua_cls',
                    'tieu_de' => $isUrgent ? "🚨 CĐHA KHẨN — ĐỀ NGHỊ BS ĐỌC GẤP: {$ct->TenDichVu}" : "Phim CĐHA mới chờ đọc & ký: {$ct->TenDichVu}",
                    'noi_dung' => "BN {$info->TenBenhNhan} (Ca #{$info->MaLichKham}, Mã ca {$studyCode}) đã có ảnh phim CĐHA. Mời Bác sĩ xem phim & ký kết luận.",
                    'kenh' => 'app',
                    'la_khan_cap' => $isUrgent ? 1 : 0,
                    'trang_thai' => 'da_gui',
                    'created_at' => now(),
                ]);
            }
            if ($info && $info->PatAcc) {
                \App\Services\NotificationService::send(
                    (int) $info->PatAcc,
                    'thong_bao_chung',
                    "Đã có kết quả CĐHA: {$ct->TenDichVu}",
                    "Kết quả {$ct->TenDichVu} đã hoàn thành và đồng bộ về Bác sĩ. Vui lòng quay lại phòng khám ban đầu để Bác sĩ đọc kết quả và kết luận."
                );
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => $isUrgent
                ? "Đã upload ảnh CĐHA ({$studyCode}) & gửi CẢNH BÁO KHẨN đề nghị Bác sĩ đọc gấp!"
                : "Đã upload ảnh CĐHA ({$studyCode}) và gửi Bác sĩ đọc phim & ký kết quả",
            'data' => $updated,
        ]);
    }

    /**
     * KTV CĐHA gửi nhắc Bác sĩ đọc & ký phim CĐHA đang chờ đọc.
     * POST /can-lam-sang/cdha/{maChiTietPhieu}/nhac-doc-phim
     */
    public function nhacBsDocPhimCdha(Request $request, $maChiTietPhieu)
    {
        $row = DB::table('chitietphieuchidinh as ct')
            ->join('phieuchidinh as p', 'ct.MaPhieu', '=', 'p.MaPhieu')
            ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs_llv', 'llv.MaBacSi', '=', 'bs_llv.MaBacSi')
            ->leftJoin('bacsi as bs_p', 'p.MaBacSi', '=', 'bs_p.MaBacSi')
            ->where('ct.MaChiTietPhieu', $maChiTietPhieu)
            ->select(
                'ct.*',
                'p.MaLichKham',
                'dv.TenDichVu',
                DB::raw('COALESCE(bs_llv.MaTaiKhoan, bs_p.MaTaiKhoan) as DocAcc'),
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
            )
            ->first();

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy ca CĐHA'], 404);
        }

        try {
            if ($row->DocAcc) {
                DB::table('thong_bao')->insert([
                    'ma_tai_khoan' => $row->DocAcc,
                    'loai' => $row->la_gia_tri_nguy_hiem ? 'critical_cls' : 'ket_qua_cls',
                    'tieu_de' => "🔔 Nhắc Bác sĩ đọc & ký phim CĐHA: {$row->TenDichVu}",
                    'noi_dung' => "Phim CĐHA của BN {$row->TenBenhNhan} (Ca #{$row->MaLichKham}, Mã ca " . ($row->ma_mau ?: '#' . $row->MaChiTietPhieu) . ") đã upload lên hệ thống, mời Bác sĩ xem phim & ký kết luận.",
                    'kenh' => 'app',
                    'la_khan_cap' => (int) ($row->la_gia_tri_nguy_hiem ?? 0),
                    'trang_thai' => 'da_gui',
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
        }

        AuditLogger::log('nhac_bs_doc_phim_cdha', 'chitietphieuchidinh', $maChiTietPhieu, null, ['DocAcc' => $row->DocAcc], $request);

        return response()->json([
            'success' => true,
            'message' => "Đã gửi thông báo nhắc Bác sĩ đọc phim ca #{$maChiTietPhieu} ({$row->TenBenhNhan})",
        ]);
    }

    /**
     * Bác sĩ CĐHA đọc phim và ký kết quả (KTV CĐHA bị chặn bởi middleware bacsi,admin - MediCore 8.4 & 17.4).
     * POST /can-lam-sang/cdha/{maChiTietPhieu}/ky-doc-phim
     */
    public function kyDocPhimCdha(Request $request, $maChiTietPhieu)
    {
        $validated = $request->validate([
            'nhan_xet_bs_cdha' => 'required|string',
            'de_nghi_bs_cdha' => 'nullable|string',
            'la_gia_tri_nguy_hiem' => 'nullable|boolean',
        ]);

        $account = $request->attributes->get('auth_account');
        $maBacSi = DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)->value('MaBacSi');

        $ct = DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->first();
        if (!$ct) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy chi tiết phiếu chỉ định'], 404);
        }

        $isCritical = (bool) ($validated['la_gia_tri_nguy_hiem'] ?? false);

        DB::transaction(function () use ($ct, $validated, $maBacSi, $isCritical) {
            DB::table('chitietphieuchidinh')
                ->where('MaChiTietPhieu', $ct->MaChiTietPhieu)
                ->update([
                    'nhan_xet_bs_cdha' => $validated['nhan_xet_bs_cdha'],
                    'de_nghi_bs_cdha' => $validated['de_nghi_bs_cdha'] ?? null,
                    'KetQua' => $validated['nhan_xet_bs_cdha'],
                    'xac_nhan_boi' => $maBacSi,
                    'la_gia_tri_nguy_hiem' => $isCritical,
                    'trang_thai_ket_qua' => 'da_ky',
                    'TrangThai' => 'completed',
                    'NgayCoKetQua' => now(),
                ]);

            $stillPending = DB::table('chitietphieuchidinh')
                ->where('MaPhieu', $ct->MaPhieu)
                ->where('TrangThai', '!=', 'completed')
                ->exists();

            $phieuUpdate = [];
            if ($isCritical) {
                $phieuUpdate['la_gia_tri_nguy_hiem'] = true;
            }
            if (!$stillPending) {
                $phieuUpdate['TrangThai'] = 'completed';
            }
            if (!empty($phieuUpdate)) {
                DB::table('phieuchidinh')->where('MaPhieu', $ct->MaPhieu)->update($phieuUpdate);
            }
        });

        $updated = DB::table('chitietphieuchidinh')->where('MaChiTietPhieu', $maChiTietPhieu)->first();
        AuditLogger::log('ky_doc_phim_cdha', 'chitietphieuchidinh', $maChiTietPhieu, null, $updated, $request);

        return response()->json([
            'success' => true,
            'message' => 'Bác sĩ CĐHA đã đọc phim và ký kết quả thành công',
            'data' => $updated,
        ]);
    }
}
