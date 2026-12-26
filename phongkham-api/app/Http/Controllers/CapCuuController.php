<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CapCuuController extends Controller
{
    /**
     * Tiếp nhận cấp cứu ngay lập tức, hỗ trợ bệnh nhân chưa rõ danh tính & tính điểm Glasgow (MediCore 14.2–14.3).
     * POST /cap-cuu/tiep-nhan
     */
    public function intake(Request $request)
    {
        $validated = $request->validate([
            'MaBenhNhan' => 'nullable|integer|exists:benhnhan,MaBenhNhan',
            'MaBacSi' => 'nullable|integer|exists:bacsi,MaBacSi',
            'MaGiuong' => 'nullable|integer|exists:giuongbenh,MaGiuong',
            'mau_triage' => 'required|in:do,vang,xanh,den',
            'glasgow_mo_mat' => 'nullable|integer|min:1|max:4',
            'glasgow_loi_noi' => 'nullable|integer|min:1|max:5',
            'glasgow_van_dong' => 'nullable|integer|min:1|max:6',
            'nhiet_do' => 'nullable|numeric|min:30|max:45',
            'huyet_ap_tam_thu' => 'nullable|integer|min:40|max:300',
            'huyet_ap_tam_truong' => 'nullable|integer|min:20|max:200',
            'nhip_tim' => 'nullable|integer|min:0|max:250',
            'spo2' => 'nullable|integer|min:0|max:100',
            'nhip_tho' => 'nullable|integer|min:0|max:80',
            'hinh_thuc_den' => 'nullable|string|max:60',
            'ghi_chu_nhan_dang' => 'nullable|string|max:255',
            'mo_ta_ban_dau' => 'nullable|string',
            'xu_tri_ban_dau' => 'nullable|string',
            'nguoi_lien_he_khan' => 'nullable|string|max:120',
            'sdt_khan_cap' => 'nullable|string|max:20',
            'la_benh_nhan_chua_ro' => 'nullable|boolean',
            'ho_ten_nhanh' => 'nullable|string|max:120',
            'gioi_tinh_nhanh' => 'nullable|string|max:20',
            'ngay_sinh_nhanh' => 'nullable|date',
            'cccd_nhanh' => 'nullable|string|max:30',
            'bhyt_nhanh' => 'nullable|string|max:30',
        ]);

        $account = $request->attributes->get('auth_account');
        $diemGlasgow = null;
        if (isset($validated['glasgow_mo_mat'], $validated['glasgow_loi_noi'], $validated['glasgow_van_dong'])) {
            $diemGlasgow = $validated['glasgow_mo_mat'] + $validated['glasgow_loi_noi'] + $validated['glasgow_van_dong'];
        }

        $record = DB::transaction(function () use ($validated, $account, $diemGlasgow) {
            if (!empty($validated['MaGiuong'])) {
                $bed = DB::table('giuongbenh')->where('MaGiuong', $validated['MaGiuong'])->lockForUpdate()->first();
                if (!$bed || $bed->TrangThai !== 'trong') {
                    abort(422, 'Giường cấp cứu đã chọn không còn trống, vui lòng chọn giường khác');
                }
            }

            $maBenhNhan = $validated['MaBenhNhan'] ?? null;
            $isUnknown = !empty($validated['la_benh_nhan_chua_ro']);

            if (!$maBenhNhan) {
                $fullName = trim((string) ($validated['ho_ten_nhanh'] ?? ''));
                if (!$isUnknown && $fullName !== '') {
                    $parts = preg_split('/\s+/', $fullName);
                    $ten = array_pop($parts);
                    $ho = implode(' ', $parts);
                    $maBenhNhan = DB::table('benhnhan')->insertGetId([
                        'ho' => $ho !== '' ? $ho : $ten,
                        'ten' => $ho !== '' ? $ten : '',
                        'gioitinh' => $validated['gioi_tinh_nhanh'] ?? null,
                        'ngaysinh' => $validated['ngay_sinh_nhanh'] ?? null,
                        'cccd' => $validated['cccd_nhanh'] ?? null,
                        'BHYT' => $validated['bhyt_nhanh'] ?? null,
                        'sdt_lien_he' => $validated['sdt_khan_cap'] ?? null,
                        'la_benh_nhan_chua_ro' => false,
                    ]);
                } else {
                    $maBenhNhan = DB::table('benhnhan')->insertGetId([
                        'ho' => 'Bệnh nhân chưa rõ',
                        'ten' => date('His'),
                        'gioitinh' => $validated['gioi_tinh_nhanh'] ?? null,
                        'sdt_lien_he' => $validated['sdt_khan_cap'] ?? null,
                        'la_benh_nhan_chua_ro' => true,
                    ]);
                }
            }

            if (!empty($validated['nguoi_lien_he_khan']) || !empty($validated['sdt_khan_cap'])) {
                $hasBook = DB::table('so_kham_benh')->where('MaBenhNhan', $maBenhNhan)->first();
                if ($hasBook) {
                    DB::table('so_kham_benh')->where('id', $hasBook->id)->update([
                        'nguoi_lien_he_khan' => $validated['nguoi_lien_he_khan'] ?? $hasBook->nguoi_lien_he_khan,
                        'sdt_khan_cap' => $validated['sdt_khan_cap'] ?? $hasBook->sdt_khan_cap,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('so_kham_benh')->insert([
                        'MaBenhNhan' => $maBenhNhan,
                        'ma_so_kham' => 'SKB-' . str_pad((string) $maBenhNhan, 5, '0', STR_PAD_LEFT),
                        'ngay_cap' => now()->toDateString(),
                        'nguoi_lien_he_khan' => $validated['nguoi_lien_he_khan'] ?? null,
                        'sdt_khan_cap' => $validated['sdt_khan_cap'] ?? null,
                        'trang_thai' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $id = DB::table('ho_so_cap_cuu')->insertGetId([
                'MaBenhNhan' => $maBenhNhan,
                'ma_tai_khoan_tiep_nhan' => $account->MaTaiKhoan ?? null,
                'MaBacSi' => $validated['MaBacSi'] ?? null,
                'MaGiuong' => $validated['MaGiuong'] ?? null,
                'mau_triage' => $validated['mau_triage'],
                'glasgow_mo_mat' => $validated['glasgow_mo_mat'] ?? null,
                'glasgow_loi_noi' => $validated['glasgow_loi_noi'] ?? null,
                'glasgow_van_dong' => $validated['glasgow_van_dong'] ?? null,
                'diem_glasgow' => $diemGlasgow,
                'nhiet_do' => $validated['nhiet_do'] ?? null,
                'huyet_ap_tam_thu' => $validated['huyet_ap_tam_thu'] ?? null,
                'huyet_ap_tam_truong' => $validated['huyet_ap_tam_truong'] ?? null,
                'nhip_tim' => $validated['nhip_tim'] ?? null,
                'spo2' => $validated['spo2'] ?? null,
                'nhip_tho' => $validated['nhip_tho'] ?? null,
                'hinh_thuc_den' => $validated['hinh_thuc_den'] ?? null,
                'ghi_chu_nhan_dang' => $validated['ghi_chu_nhan_dang'] ?? null,
                'mo_ta_ban_dau' => $validated['mo_ta_ban_dau'] ?? null,
                'xu_tri_ban_dau' => $validated['xu_tri_ban_dau'] ?? null,
                'ket_qua_dieu_tri' => 'dang_cap_cuu',
                'thoi_diem_tiep_nhan' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (!empty($validated['MaGiuong'])) {
                DB::table('giuongbenh')
                    ->where('MaGiuong', $validated['MaGiuong'])
                    ->update(['TrangThai' => 'co_benh_nhan']);
            }

            return $this->baseEmergencyQuery()->where('cc.id', $id)->first();
        });

        AuditLogger::log('emergency_intake', 'ho_so_cap_cuu', $record->id, null, $record, $request);

        $triLabelMap = ['do' => 'ĐỎ - NGUY KỊCH', 'vang' => 'VÀNG - KHẨN CẤP', 'xanh' => 'XANH - ỔN ĐỊNH', 'den' => 'ĐEN - NGƯNG TUẦN HOÀN'];
        $triText = $triLabelMap[$record->mau_triage] ?? strtoupper((string) $record->mau_triage);
        NotificationService::notifyEmergencyTeam(
            "Ca cấp cứu mới #CC-{$record->id} ({$triText})",
            "BN: {$record->TenBenhNhan} • " . ($record->mo_ta_ban_dau ?: 'Cần xử trí khẩn') . ($record->MaGiuong ? " • Giường #{$record->MaGiuong}" : ''),
            in_array($record->mau_triage, ['do', 'vang'], true),
            $record->MaBacSi ? (int) $record->MaBacSi : null
        );

        return response()->json([
            'success' => true,
            'message' => "Đã tiếp nhận ca cấp cứu #CC-{$record->id}",
            'data' => $record,
        ], 201);
    }

    private function baseEmergencyQuery()
    {
        return DB::table('ho_so_cap_cuu as cc')
            ->join('benhnhan as bn', 'cc.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('giuongbenh as gb', 'cc.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('bacsi as bs', 'cc.MaBacSi', '=', 'bs.MaBacSi')
            ->select(
                'cc.*',
                'bn.la_benh_nhan_chua_ro',
                'bn.gioitinh',
                'bn.ngaysinh',
                'bn.cccd',
                'bn.BHYT',
                'bn.diachi',
                'bn.sdt_lien_he',
                'skb.nguoi_lien_he_khan',
                'skb.sdt_khan_cap',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                'tk.sdt',
                'skb.ma_so_kham',
                'gb.MaGiuong as SoGiuong',
                'pb.TenPhong',
                'pb.LoaiPhong',
                'k.TenKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("(SELECT ck.id FROM chuyen_khoa_chuyen_vien ck JOIN lichkham lk2 ON ck.MaLichKham = lk2.MaLichKham WHERE lk2.MaBenhNhan = cc.MaBenhNhan AND ck.loai = 'chuyen_vien' ORDER BY ck.id DESC LIMIT 1) as ma_phieu_chuyen_vien"),
                DB::raw("(SELECT ck.benh_vien_chuyen_den FROM chuyen_khoa_chuyen_vien ck JOIN lichkham lk2 ON ck.MaLichKham = lk2.MaLichKham WHERE lk2.MaBenhNhan = cc.MaBenhNhan AND ck.loai = 'chuyen_vien' ORDER BY ck.id DESC LIMIT 1) as benh_vien_chuyen_den"),
                DB::raw("(SELECT ck.khoa_ngoai_vien FROM chuyen_khoa_chuyen_vien ck JOIN lichkham lk2 ON ck.MaLichKham = lk2.MaLichKham WHERE lk2.MaBenhNhan = cc.MaBenhNhan AND ck.loai = 'chuyen_vien' ORDER BY ck.id DESC LIMIT 1) as khoa_ngoai_vien"),
                DB::raw("(SELECT ck.phuong_tien_van_chuyen FROM chuyen_khoa_chuyen_vien ck JOIN lichkham lk2 ON ck.MaLichKham = lk2.MaLichKham WHERE lk2.MaBenhNhan = cc.MaBenhNhan AND ck.loai = 'chuyen_vien' ORDER BY ck.id DESC LIMIT 1) as phuong_tien_van_chuyen"),
                DB::raw("(SELECT ck.ly_do FROM chuyen_khoa_chuyen_vien ck JOIN lichkham lk2 ON ck.MaLichKham = lk2.MaLichKham WHERE lk2.MaBenhNhan = cc.MaBenhNhan AND ck.loai = 'chuyen_vien' ORDER BY ck.id DESC LIMIT 1) as ly_do_chuyen_vien"),
                DB::raw("(SELECT ck.tom_tat_lam_sang FROM chuyen_khoa_chuyen_vien ck JOIN lichkham lk2 ON ck.MaLichKham = lk2.MaLichKham WHERE lk2.MaBenhNhan = cc.MaBenhNhan AND ck.loai = 'chuyen_vien' ORDER BY ck.id DESC LIMIT 1) as tom_tat_lam_sang")
            );
    }

    /**
     * Danh sách ca cấp cứu sắp xếp theo mức độ nguy kịch (Đỏ -> Vàng -> Xanh -> Đen).
     * GET /cap-cuu/danh-sach
     */
    public function index()
    {
        $rows = $this->baseEmergencyQuery()
            ->orderByRaw("FIELD(cc.ket_qua_dieu_tri, 'dang_cap_cuu', 'nhap_vien', 'chuyen_vien', 'cho_ve', 'tu_vong')")
            ->orderByRaw("FIELD(cc.mau_triage, 'do', 'vang', 'xanh', 'den')")
            ->orderByDesc('cc.thoi_diem_tiep_nhan')
            ->get();

        $doctors = DB::table('bacsi as bs')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->select(
                'bs.MaBacSi',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as HoTen"),
                'k.TenKhoa'
            )
            ->orderBy('k.TenKhoa')
            ->orderBy('bs.ten')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rows,
            'doctors' => $doctors,
        ]);
    }

    /**
     * Bổ sung / xác minh danh tính cho bệnh nhân cấp cứu chưa rõ danh tính.
     * PATCH /cap-cuu/{id}/bo-sung-danh-tinh
     */
    public function identifyPatient(Request $request, $id)
    {
        $validated = $request->validate([
            'ho_ten' => 'required|string|max:120',
            'gioitinh' => 'nullable|string|max:20',
            'ngaysinh' => 'nullable|date',
            'cccd' => 'nullable|string|max:30',
            'BHYT' => 'nullable|string|max:30',
            'nguoi_lien_he_khan' => 'nullable|string|max:120',
            'sdt_khan_cap' => 'nullable|string|max:20',
        ]);

        $existing = DB::table('ho_so_cap_cuu')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ cấp cứu'], 404);
        }

        $parts = preg_split('/\s+/', trim($validated['ho_ten']));
        $ten = array_pop($parts);
        $ho = implode(' ', $parts);

        DB::table('benhnhan')->where('MaBenhNhan', $existing->MaBenhNhan)->update([
            'ho' => $ho !== '' ? $ho : $ten,
            'ten' => $ho !== '' ? $ten : '',
            'gioitinh' => $validated['gioitinh'] ?? null,
            'ngaysinh' => $validated['ngaysinh'] ?? null,
            'cccd' => $validated['cccd'] ?? null,
            'BHYT' => $validated['BHYT'] ?? null,
            'sdt_lien_he' => $validated['sdt_khan_cap'] ?? null,
            'la_benh_nhan_chua_ro' => false,
        ]);

        if (!empty($validated['nguoi_lien_he_khan']) || !empty($validated['sdt_khan_cap'])) {
            $hasBook = DB::table('so_kham_benh')->where('MaBenhNhan', $existing->MaBenhNhan)->first();
            if ($hasBook) {
                DB::table('so_kham_benh')->where('id', $hasBook->id)->update([
                    'nguoi_lien_he_khan' => $validated['nguoi_lien_he_khan'] ?? $hasBook->nguoi_lien_he_khan,
                    'sdt_khan_cap' => $validated['sdt_khan_cap'] ?? $hasBook->sdt_khan_cap,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('so_kham_benh')->insert([
                    'MaBenhNhan' => $existing->MaBenhNhan,
                    'ma_so_kham' => 'SKB-' . str_pad((string) $existing->MaBenhNhan, 5, '0', STR_PAD_LEFT),
                    'ngay_cap' => now()->toDateString(),
                    'nguoi_lien_he_khan' => $validated['nguoi_lien_he_khan'] ?? null,
                    'sdt_khan_cap' => $validated['sdt_khan_cap'] ?? null,
                    'trang_thai' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $updated = $this->baseEmergencyQuery()->where('cc.id', $id)->first();
        AuditLogger::log('emergency_identify', 'ho_so_cap_cuu', $id, $existing, $updated, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật danh tính bệnh nhân cấp cứu',
            'data' => $updated,
        ]);
    }

    /**
     * Y tá / Bác sĩ đo lại dấu hiệu sinh tồn, đánh giá Glasgow, cập nhật phân loại Triage & chăm sóc điều dưỡng.
     * PATCH /cap-cuu/{id}/sinh-hieu
     */
    public function updateVitalsAndCare(Request $request, $id)
    {
        $validated = $request->validate([
            'mau_triage' => 'nullable|in:do,vang,xanh,den',
            'glasgow_mo_mat' => 'nullable|integer|min:1|max:4',
            'glasgow_loi_noi' => 'nullable|integer|min:1|max:5',
            'glasgow_van_dong' => 'nullable|integer|min:1|max:6',
            'nhiet_do' => 'nullable|numeric|min:30|max:45',
            'huyet_ap_tam_thu' => 'nullable|integer|min:40|max:300',
            'huyet_ap_tam_truong' => 'nullable|integer|min:20|max:200',
            'nhip_tim' => 'nullable|integer|min:0|max:250',
            'spo2' => 'nullable|integer|min:0|max:100',
            'nhip_tho' => 'nullable|integer|min:0|max:80',
            'ghi_chu_cham_soc' => 'nullable|string|max:1000',
        ]);

        $existing = DB::table('ho_so_cap_cuu')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ cấp cứu'], 404);
        }

        $e = $validated['glasgow_mo_mat'] ?? $existing->glasgow_mo_mat;
        $v = $validated['glasgow_loi_noi'] ?? $existing->glasgow_loi_noi;
        $m = $validated['glasgow_van_dong'] ?? $existing->glasgow_van_dong;
        $gcs = ($e && $v && $m) ? ((int) $e + (int) $v + (int) $m) : $existing->diem_glasgow;

        $xuTri = $existing->xu_tri_ban_dau;
        $careNote = trim((string) ($validated['ghi_chu_cham_soc'] ?? ''));
        if ($careNote !== '') {
            $stamp = '[' . now()->format('H:i') . ' Điều dưỡng]: ' . $careNote;
            $xuTri = $xuTri ? ($xuTri . "\n" . $stamp) : $stamp;
        }

        DB::table('ho_so_cap_cuu')->where('id', $id)->update([
            'mau_triage' => $validated['mau_triage'] ?? $existing->mau_triage,
            'glasgow_mo_mat' => $e,
            'glasgow_loi_noi' => $v,
            'glasgow_van_dong' => $m,
            'diem_glasgow' => $gcs,
            'nhiet_do' => array_key_exists('nhiet_do', $validated) && $validated['nhiet_do'] !== null ? $validated['nhiet_do'] : $existing->nhiet_do,
            'huyet_ap_tam_thu' => array_key_exists('huyet_ap_tam_thu', $validated) && $validated['huyet_ap_tam_thu'] !== null ? $validated['huyet_ap_tam_thu'] : $existing->huyet_ap_tam_thu,
            'huyet_ap_tam_truong' => array_key_exists('huyet_ap_tam_truong', $validated) && $validated['huyet_ap_tam_truong'] !== null ? $validated['huyet_ap_tam_truong'] : $existing->huyet_ap_tam_truong,
            'nhip_tim' => array_key_exists('nhip_tim', $validated) && $validated['nhip_tim'] !== null ? $validated['nhip_tim'] : $existing->nhip_tim,
            'spo2' => array_key_exists('spo2', $validated) && $validated['spo2'] !== null ? $validated['spo2'] : $existing->spo2,
            'nhip_tho' => array_key_exists('nhip_tho', $validated) && $validated['nhip_tho'] !== null ? $validated['nhip_tho'] : $existing->nhip_tho,
            'xu_tri_ban_dau' => $xuTri,
            'updated_at' => now(),
        ]);

        $updated = $this->baseEmergencyQuery()->where('cc.id', $id)->first();
        AuditLogger::log('emergency_vitals_update', 'ho_so_cap_cuu', $id, $existing, $updated, $request);

        return response()->json([
            'success' => true,
            'message' => "Đã cập nhật sinh hiệu & chăm sóc cho ca cấp cứu #CC-{$id}",
            'data' => $updated,
        ]);
    }

    /**
     * Bác sĩ cập nhật xử trí và kết quả cấp cứu (cho về / nhập viện / chuyển viện / tử vong).
     * Tự động giải phóng giường cấp cứu cũ sang trạng thái chờ vệ sinh (bao_tri) khi kết thúc hoặc chuyển giường.
     * POST /cap-cuu/{id}/xu-tri
     */
    public function updateOutcome(Request $request, $id)
    {
        $validated = $request->validate([
            'xu_tri_ban_dau' => 'required|string',
            'ket_qua_dieu_tri' => 'required|in:dang_cap_cuu,cho_ve,nhap_vien,chuyen_vien,tu_vong',
            'MaGiuong' => 'nullable|integer|exists:giuongbenh,MaGiuong',
            'benh_vien_chuyen_den' => 'required_if:ket_qua_dieu_tri,chuyen_vien|nullable|string|max:255',
            'khoa_ngoai_vien' => 'nullable|string|max:150',
            'phuong_tien_van_chuyen' => 'nullable|string|max:100',
            'ly_do_chuyen_vien' => 'nullable|string|max:255',
            'tom_tat_lam_sang' => 'nullable|string',
        ]);

        $account = $request->attributes->get('auth_account');
        $maBacSi = DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)->value('MaBacSi');

        $existing = DB::table('ho_so_cap_cuu')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ cấp cứu'], 404);
        }

        $maNhapVien = null;
        $releasedBedId = null;
        $transferId = null;

        DB::transaction(function () use ($validated, $maBacSi, $existing, $id, &$maNhapVien, &$releasedBedId, &$transferId) {
            $newOutcome = $validated['ket_qua_dieu_tri'];
            $targetBedId = !empty($validated['MaGiuong']) ? (int) $validated['MaGiuong'] : null;
            $oldBedId = !empty($existing->MaGiuong) ? (int) $existing->MaGiuong : null;

            DB::table('ho_so_cap_cuu')->where('id', $id)->update([
                'MaBacSi' => $maBacSi ?? $existing->MaBacSi,
                'xu_tri_ban_dau' => $validated['xu_tri_ban_dau'],
                'ket_qua_dieu_tri' => $newOutcome,
                'MaGiuong' => ($newOutcome === 'nhap_vien' && $targetBedId) ? $targetBedId : $existing->MaGiuong,
                'updated_at' => now(),
            ]);

            $ensureLichKham = function () use ($existing, $maBacSi) {
                $maLichKham = DB::table('lichkham')
                    ->where('MaBenhNhan', $existing->MaBenhNhan)
                    ->whereNull('deleted_at')
                    ->whereIn('TrangThai', ['pending', 'confirmed', 'examining', 'cho_ket_qua_xn'])
                    ->whereBetween('ThoiDiemCheckIn', [now()->toDateString() . ' 00:00:00', now()->toDateString() . ' 23:59:59'])
                    ->orderByDesc('MaLichKham')
                    ->value('MaLichKham');

                if (!$maLichKham) {
                    $llvId = DB::table('lichlamviec')
                        ->when($maBacSi, fn($q) => $q->where('MaBacSi', $maBacSi))
                        ->orderByDesc('Ngay')
                        ->value('MaLichLamViec')
                        ?? DB::table('lichlamviec')->orderByDesc('Ngay')->value('MaLichLamViec');

                    if ($llvId) {
                        $maLichKham = DB::table('lichkham')->insertGetId([
                            'MaBenhNhan' => $existing->MaBenhNhan,
                            'MaLichLamViec' => $llvId,
                            'TrangThai' => 'examining',
                            'ThoiDiemCheckIn' => now(),
                            'la_uu_tien' => 1,
                        ]);
                    }
                }
                return $maLichKham;
            };

            if ($newOutcome === 'nhap_vien' && $targetBedId) {
                $sameBed = ($oldBedId && $oldBedId === $targetBedId);
                $bed = DB::table('giuongbenh')->where('MaGiuong', $targetBedId)->lockForUpdate()->first();
                if (!$bed || (!$sameBed && $bed->TrangThai !== 'trong')) {
                    abort(422, 'Giường đã chọn không còn trống, vui lòng chọn giường khác');
                }

                $maLichKham = $ensureLichKham();
                if ($maLichKham) {
                    $maNhapVien = DB::table('nhapvien')->insertGetId([
                        'MaLichKham' => $maLichKham,
                        'MaGiuong' => $targetBedId,
                        'NgayNhap' => now(),
                        'LyDo' => $validated['xu_tri_ban_dau'] ?: ($existing->mo_ta_ban_dau ?? 'Nhập viện từ Cấp cứu'),
                        'TrangThai' => 'dang_dieu_tri',
                        'nguon_nhap_vien' => 'cap_cuu',
                    ]);

                    DB::table('giuongbenh')->where('MaGiuong', $targetBedId)->update([
                        'TrangThai' => 'co_benh_nhan',
                    ]);

                    if ($oldBedId && !$sameBed) {
                        DB::table('giuongbenh')->where('MaGiuong', $oldBedId)->update([
                            'TrangThai' => 'bao_tri',
                        ]);
                        $releasedBedId = $oldBedId;
                    }
                }
            } elseif ($newOutcome === 'chuyen_vien') {
                $maLichKham = $ensureLichKham();
                $tuKhoaId = $maBacSi ? DB::table('bacsi')->where('MaBacSi', $maBacSi)->value('MaKhoa') : null;
                if ($maLichKham) {
                    $transferId = DB::table('chuyen_khoa_chuyen_vien')->insertGetId([
                        'MaLichKham' => $maLichKham,
                        'tu_khoa_id' => $tuKhoaId,
                        'den_khoa_id' => null,
                        'tu_bac_si_id' => $maBacSi ?? $existing->MaBacSi,
                        'den_bac_si_id' => null,
                        'benh_vien_chuyen_den' => trim((string) ($validated['benh_vien_chuyen_den'] ?? '')),
                        'khoa_ngoai_vien' => $validated['khoa_ngoai_vien'] ?? 'Khoa Cấp cứu',
                        'phuong_tien_van_chuyen' => $validated['phuong_tien_van_chuyen'] ?? 'Xe cứu thương bệnh viện (có BS + ĐD hộ tống)',
                        'ly_do' => $validated['ly_do_chuyen_vien'] ?? 'Đủ điều kiện chuyển tuyến — Vượt khả năng chuyên môn',
                        'tom_tat_lam_sang' => $validated['tom_tat_lam_sang'] ?? $validated['xu_tri_ban_dau'],
                        'loai' => 'chuyen_vien',
                        'trang_thai' => 'da_chuyen',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($oldBedId) {
                    DB::table('giuongbenh')->where('MaGiuong', $oldBedId)->update([
                        'TrangThai' => 'bao_tri',
                    ]);
                    $releasedBedId = $oldBedId;
                }
            } elseif (in_array($newOutcome, ['cho_ve', 'tu_vong'], true) && $oldBedId) {
                DB::table('giuongbenh')->where('MaGiuong', $oldBedId)->update([
                    'TrangThai' => 'bao_tri',
                ]);
                $releasedBedId = $oldBedId;
            }
        });

        $updated = $this->baseEmergencyQuery()->where('cc.id', $id)->first();
        AuditLogger::log('emergency_outcome', 'ho_so_cap_cuu', $id, $existing, $updated, $request);

        if ($validated['ket_qua_dieu_tri'] === 'chuyen_vien') {
            NotificationService::notifyReception(
                "Hồ sơ Chuyển viện Cấp cứu #CC-{$id}",
                "BN {$updated->TenBenhNhan} chuyển đến {$updated->benh_vien_chuyen_den} ({$updated->phuong_tien_van_chuyen}). Vui lòng hỗ trợ đóng dấu Giấy chuyển tuyến BHYT & điều xe.",
                true
            );
        }

        $msg = 'Đã cập nhật xử trí & kết thúc ca cấp cứu';
        if ($maNhapVien) {
            $msg = "Đã cập nhật xử trí cấp cứu và chuyển bệnh nhân vào Nội trú (#NV-{$maNhapVien})";
        } elseif ($transferId) {
            $msg = "Đã lập Giấy chuyển viện #CV-{$transferId} đến {$updated->benh_vien_chuyen_den}";
        }
        if ($releasedBedId) {
            $msg .= " • Giường #{$releasedBedId} đã chuyển sang Chờ vệ sinh";
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'data' => $updated,
            'ma_nhap_vien' => $maNhapVien,
            'ma_phieu_chuyen_vien' => $transferId,
            'released_bed_id' => $releasedBedId,
        ]);
    }
}
