<?php

namespace App\Http\Controllers\bacsi;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HoSoBenhAnController extends Controller
{
    private function currentDoctorId(Request $request): ?int
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return null;
        }

        return DB::table('bacsi')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->value('MaBacSi');
    }

    /**
     * Khóa hồ sơ khi bác sĩ mở để chỉnh sửa (TTL 30 phút - MediCore 7.2).
     * POST /bacsi/ho-so/{maLichKham}/lock
     */
    public function lock(Request $request, $maLichKham)
    {
        $maBacSi = $this->currentDoctorId($request);
        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $ketLuan = DB::table('ketluankham')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->first();

        if (!$ketLuan) {
            return response()->json(['success' => false, 'message' => 'Chưa có hồ sơ kết luận khám để khóa'], 404);
        }

        if (in_array($ketLuan->trang_thai, ['da_ky', 'co_bo_sung'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Hồ sơ đã ký là bất biến, không thể khóa để sửa',
            ], 422);
        }

        if (
            $ketLuan->dang_chinh_sua_boi &&
            (int) $ketLuan->dang_chinh_sua_boi !== (int) $maBacSi &&
            $ketLuan->khoa_chinh_sua_luc &&
            Carbon::parse($ketLuan->khoa_chinh_sua_luc)->greaterThan(now()->subMinutes(30))
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Hồ sơ đang được bác sĩ khác chỉnh sửa',
            ], 409);
        }

        DB::table('ketluankham')
            ->where('MaKetLuanKham', $ketLuan->MaKetLuanKham)
            ->update([
                'dang_chinh_sua_boi' => $maBacSi,
                'khoa_chinh_sua_luc' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã khóa hồ sơ để chỉnh sửa (hiệu lực 30 phút)',
        ]);
    }

    /**
     * Giải phóng khóa hồ sơ.
     * POST /bacsi/ho-so/{maLichKham}/unlock
     */
    public function unlock(Request $request, $maLichKham)
    {
        $maBacSi = $this->currentDoctorId($request);
        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $ketLuan = DB::table('ketluankham')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->first();

        if (!$ketLuan) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ khám'], 404);
        }

        if (in_array($ketLuan->trang_thai, ['da_ky', 'co_bo_sung'], true)) {
            return response()->json(['success' => false, 'message' => 'Hồ sơ đã ký niêm phong, không thể mở khóa'], 422);
        }

        if ($ketLuan->dang_chinh_sua_boi && (int) $ketLuan->dang_chinh_sua_boi !== (int) $maBacSi) {
            return response()->json(['success' => false, 'message' => 'Chỉ bác sĩ đang giữ khóa mới được mở khóa hồ sơ'], 409);
        }

        DB::table('ketluankham')
            ->where('MaKetLuanKham', $ketLuan->MaKetLuanKham)
            ->update([
                'dang_chinh_sua_boi' => null,
                'khoa_chinh_sua_luc' => null,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã giải phóng khóa hồ sơ',
        ]);
    }

    /**
     * Ký điện tử hồ sơ bệnh án — bắt buộc có mã ICD-10 chính (MediCore 7.3 & 7.4).
     * POST /bacsi/ho-so/{maLichKham}/ky
     */
    public function sign(Request $request, $maLichKham)
    {
        $maBacSi = $this->currentDoctorId($request);
        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $validated = $request->validate([
            'ma_icd10_chinh' => 'nullable|string|max:20',
            'icd10_phu' => 'nullable|array',
            'icd10_phu.*.ma_icd10' => 'required_with:icd10_phu|string|max:20',
            'icd10_phu.*.ten_benh' => 'nullable|string|max:255',
            'la_nhay_cam' => 'nullable|boolean',
        ]);

        $ketLuan = DB::table('ketluankham')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->first();

        if (!$ketLuan) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ khám'], 404);
        }

        if (in_array($ketLuan->trang_thai, ['da_ky', 'co_bo_sung'], true)) {
            return response()->json(['success' => false, 'message' => 'Hồ sơ này đã được ký trước đó'], 422);
        }

        $icd10 = trim((string) ($validated['ma_icd10_chinh'] ?? $ketLuan->ma_icd10_chinh ?? ''));
        if ($icd10 === '') {
            return response()->json([
                'success' => false,
                'message' => 'Phải có ít nhất 1 mã ICD-10 chính (ma_icd10_chinh) trước khi ký hồ sơ',
            ], 422);
        }

        // Ràng buộc nghiệp vụ: Không còn phiếu CLS chưa hoàn tất
        $pendingCls = DB::table('phieuchidinh')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->whereNotIn('TrangThai', ['HoanThanh', 'DaHuy', 'completed'])
            ->count();
        if ($pendingCls > 0) {
            return response()->json([
                'success' => false,
                'message' => "Còn {$pendingCls} phiếu xét nghiệm/CĐHA chưa có kết quả. Vui lòng hoàn tất kết quả CLS trước khi ký kết thúc hồ sơ.",
            ], 422);
        }

        // Ràng buộc nghiệp vụ: Nếu đã nhập viện thì phải xuất viện (khỏi bệnh / ổn định) trước khi đóng hồ sơ
        $activeInpatient = DB::table('nhapvien')
            ->where('MaLichKham', $maLichKham)
            ->where('TrangThai', '!=', 'da_xuat_vien')
            ->exists();
        if ($activeInpatient) {
            return response()->json([
                'success' => false,
                'message' => 'Bệnh nhân đang điều trị nội trú. Chỉ được phép ký kết thúc hồ sơ sau khi đã cho xuất viện (khỏi bệnh / ổn định).',
            ], 422);
        }

        $now = now();
        DB::transaction(function () use ($ketLuan, $maLichKham, $icd10, $validated, $now) {
            DB::table('ketluankham')
                ->where('MaKetLuanKham', $ketLuan->MaKetLuanKham)
                ->update([
                    'trang_thai' => 'da_ky',
                    'ma_icd10_chinh' => $icd10,
                    'la_nhay_cam' => array_key_exists('la_nhay_cam', $validated) ? (bool) $validated['la_nhay_cam'] : ($ketLuan->la_nhay_cam ?? false),
                    'ky_luc' => $now,
                    'dang_chinh_sua_boi' => null,
                    'khoa_chinh_sua_luc' => null,
                ]);

            DB::table('lichkham')
                ->where('MaLichKham', $maLichKham)
                ->whereNull('deleted_at')
                ->update([
                    'TrangThai' => 'completed',
                    'hoan_thanh_luc' => $now,
                ]);

            if (!empty($validated['icd10_phu'])) {
                foreach ($validated['icd10_phu'] as $sub) {
                    DB::table('icd10_phu_cua_dot_kham')->updateOrInsert(
                        ['MaKetLuanKham' => $ketLuan->MaKetLuanKham, 'ma_icd10' => trim($sub['ma_icd10'])],
                        ['ten_benh' => $sub['ten_benh'] ?? null, 'updated_at' => $now, 'created_at' => $now]
                    );
                }
            }
        });

        $updated = DB::table('ketluankham')->where('MaKetLuanKham', $ketLuan->MaKetLuanKham)->first();
        AuditLogger::log('sign', 'ketluankham', $ketLuan->MaKetLuanKham, $ketLuan, $updated, $request);

        return response()->json([
            'success' => true,
            'message' => 'Ký hồ sơ bệnh án thành công (hồ sơ đã bất biến)',
            'data' => $updated,
        ]);
    }

    /**
     * Thêm ghi chú bổ sung (addendum) cho hồ sơ đã ký (MediCore 7.4).
     * POST /bacsi/ho-so/{maLichKham}/bo-sung
     */
    public function addAddendum(Request $request, $maLichKham)
    {
        $maBacSi = $this->currentDoctorId($request);
        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $validated = $request->validate([
            'noi_dung' => 'required|string|min:2',
        ]);

        $ketLuan = DB::table('ketluankham')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->first();

        if (!$ketLuan) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ khám'], 404);
        }

        if (!in_array($ketLuan->trang_thai, ['da_ky', 'co_bo_sung'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ được thêm ghi chú bổ sung sau khi hồ sơ đã ký',
            ], 422);
        }

        $now = now();
        $id = DB::table('ghi_chu_bo_sung')->insertGetId([
            'MaKetLuanKham' => $ketLuan->MaKetLuanKham,
            'MaBacSi' => $maBacSi,
            'noi_dung' => $validated['noi_dung'],
            'ky_luc' => $now,
            'created_at' => $now,
        ]);

        if ($ketLuan->trang_thai !== 'co_bo_sung') {
            DB::table('ketluankham')
                ->where('MaKetLuanKham', $ketLuan->MaKetLuanKham)
                ->update(['trang_thai' => 'co_bo_sung']);
        }

        $record = DB::table('ghi_chu_bo_sung')->where('id', $id)->first();
        AuditLogger::log('add_addendum', 'ghi_chu_bo_sung', $id, null, $record, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã thêm ghi chú bổ sung vào hồ sơ',
            'data' => $record,
        ], 201);
    }

    /**
     * Lấy danh sách ghi chú bổ sung của hồ sơ.
     * GET /bacsi/ho-so/{maLichKham}/bo-sung
     */
    public function listAddendums(Request $request, $maLichKham)
    {
        $ketLuan = DB::table('ketluankham')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->first();

        if (!$ketLuan) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ khám'], 404);
        }

        $items = DB::table('ghi_chu_bo_sung as gc')
            ->leftJoin('bacsi as bs', 'gc.MaBacSi', '=', 'bs.MaBacSi')
            ->where('gc.MaKetLuanKham', $ketLuan->MaKetLuanKham)
            ->select(
                'gc.*',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->orderBy('gc.id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    /**
     * Xem hồ sơ bệnh án chi tiết (RULE-05: hồ sơ nhạy cảm chỉ BS điều trị hoặc Trưởng khoa).
     * GET /bacsi/ho-so/{maLichKham}
     */
    public function showRecord(Request $request, $maLichKham)
    {
        $account = $request->attributes->get('auth_account');
        $bacsi = $account ? DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->first() : null;

        $ketLuan = DB::table('ketluankham as kl')
            ->join('lichkham as lk', 'kl.MaLichKham', '=', 'lk.MaLichKham')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->where('kl.MaLichKham', $maLichKham)
            ->whereNull('kl.deleted_at')
            ->select('kl.*', 'llv.MaBacSi as BacSiDieuTriId')
            ->first();

        if (!$ketLuan) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ khám'], 404);
        }

        if ($ketLuan->la_nhay_cam) {
            $isTreating = $bacsi && (int) $bacsi->MaBacSi === (int) $ketLuan->BacSiDieuTriId;
            $isChief = $bacsi && (bool) $bacsi->la_truong_khoa;
            if (!$isTreating && !$isChief) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hồ sơ chứa dữ liệu nhạy cảm — chỉ bác sĩ điều trị trực tiếp hoặc Trưởng khoa được phép xem (RULE-05)',
                ], 403);
            }
        }

        $icd10Phu = DB::table('icd10_phu_cua_dot_kham')
            ->where('MaKetLuanKham', $ketLuan->MaKetLuanKham)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'ho_so' => $ketLuan,
                'icd10_phu' => $icd10Phu,
            ],
        ]);
    }

    /**
     * Dữ liệu đầy đủ để xuất/in Hồ sơ bệnh án PDF chuẩn bệnh viện.
     * GET /bacsi/ho-so/{maLichKham}/in-benh-an
     */
    public function printData(Request $request, $maLichKham)
    {
        $visit = DB::table('lichkham as lk')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk_bn', 'bn.MaTaiKhoan', '=', 'tk_bn.MaTaiKhoan')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('lk.MaLichKham', $maLichKham)
            ->whereNull('lk.deleted_at')
            ->select(
                'lk.MaLichKham',
                'lk.SoThuTu',
                'lk.TrangThai as TrangThaiKham',
                'lk.ThoiDiemCheckIn',
                'lk.bat_dau_kham_luc',
                'lk.hoan_thanh_luc',
                'llv.Ngay as NgayKham',
                'pk.TenPhong',
                'bn.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.diachi',
                'tk_bn.sdt as SdtBenhNhan',
                'bs.MaBacSi',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa',
                'bs.BangCap'
            )
            ->first();

        if (!$visit) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lượt khám'], 404);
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

        $sinhHieu = DB::table('sinh_hieu')->where('MaLichKham', $maLichKham)->first();

        $clsItems = DB::table('phieuchidinh as pcd')
            ->join('chitietphieuchidinh as ct', 'pcd.MaPhieu', '=', 'ct.MaPhieu')
            ->leftJoin('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('pcd.MaLichKham', $maLichKham)
            ->whereNull('pcd.deleted_at')
            ->select('pcd.MaPhieu', 'pcd.TrangThai as TrangThaiPhieu', 'dv.TenDichVu', 'ct.TrangThai', 'ct.KetQua', 'ct.nhan_xet_bs_cdha')
            ->get();

        $donThuoc = DB::table('donthuoc as dt')
            ->join('ct_donthuoc as ct', 'dt.MaDonThuoc', '=', 'ct.MaDonThuoc')
            ->leftJoin('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
            ->where('dt.MaLichKham', $maLichKham)
            ->whereNull('dt.deleted_at')
            ->select('t.TenThuoc', 't.DonViTinh', 'ct.SoLuong', 'ct.LieuDung')
            ->get();

        $inpatient = DB::table('nhapvien as nv')
            ->leftJoin('xuatvien as xv', 'nv.MaNhapVien', '=', 'xv.MaNhapVien')
            ->leftJoin('giuongbenh as g', 'nv.MaGiuong', '=', 'g.MaGiuong')
            ->leftJoin('phongbenh as p', 'g.MaPhong', '=', 'p.MaPhong')
            ->where('nv.MaLichKham', $maLichKham)
            ->select('nv.MaNhapVien', 'nv.NgayNhap', 'nv.TrangThai as TrangThaiNoiTru', 'p.TenPhong as TenPhongNoiTru', 'g.MaGiuong as SoGiuong', 'xv.NgayXuatVien', 'xv.TinhTrangRaVien', 'xv.LoiCanDan', 'xv.kieu_xuat_vien')
            ->first();

        $addendums = $ketLuan ? DB::table('ghi_chu_bo_sung as gc')
            ->leftJoin('bacsi as bs', 'gc.MaBacSi', '=', 'bs.MaBacSi')
            ->where('gc.MaKetLuanKham', $ketLuan->MaKetLuanKham)
            ->select('gc.noi_dung', 'gc.ky_luc', DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"))
            ->orderBy('gc.id')
            ->get() : collect();

        $transfer = DB::table('chuyen_khoa_chuyen_vien as ck')
            ->leftJoin('khoa as kt', 'ck.tu_khoa_id', '=', 'kt.MaKhoa')
            ->leftJoin('khoa as kd', 'ck.den_khoa_id', '=', 'kd.MaKhoa')
            ->where('ck.MaLichKham', $maLichKham)
            ->orderByDesc('ck.id')
            ->select('ck.*', 'kt.TenKhoa as TenKhoaChuyenDi', 'kd.TenKhoa as TenKhoaChuyenDen')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'hospital' => config('hospital'),
                'visit' => $visit,
                'ket_luan' => $ketLuan,
                'sinh_hieu' => $sinhHieu,
                'cls_items' => $clsItems,
                'don_thuoc' => $donThuoc,
                'inpatient' => $inpatient,
                'addendums' => $addendums,
                'transfer' => $transfer,
            ],
        ]);
    }

    /**
     * Danh sách Khoa cho bác sĩ chọn khi chuyển khoa.
     * GET /bacsi/khoa
     */
    public function departments()
    {
        return response()->json([
            'success' => true,
            'data' => DB::table('khoa')->select('MaKhoa', 'TenKhoa')->orderBy('TenKhoa')->get(),
        ]);
    }

    /**
     * Chuyển khoa / chuyển viện (MediCore 7.5).
     * POST /bacsi/ho-so/{maLichKham}/chuyen-khoa
     */
    public function transferDepartment(Request $request, $maLichKham)
    {
        $maBacSi = $this->currentDoctorId($request);
        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $ketLuan = DB::table('ketluankham')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->first();
        if ($ketLuan && in_array($ketLuan->trang_thai, ['da_ky', 'co_bo_sung'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Hồ sơ đã ký niêm phong, không thể lập lệnh chuyển khoa / chuyển viện mới.',
            ], 422);
        }

        $v = $request->validate([
            'loai' => 'required|in:chuyen_khoa,chuyen_vien',
            'den_khoa_id' => 'nullable|integer|exists:khoa,MaKhoa',
            'den_bac_si_id' => 'nullable|integer|exists:bacsi,MaBacSi',
            'benh_vien_chuyen_den' => 'nullable|string|max:255',
            'khoa_ngoai_vien' => 'nullable|string|max:150',
            'phuong_tien_van_chuyen' => 'nullable|string|max:100',
            'ly_do' => 'required|string|max:255',
            'tom_tat_lam_sang' => 'nullable|string',
        ]);

        if ($v['loai'] === 'chuyen_khoa' && empty($v['den_khoa_id'])) {
            return response()->json(['success' => false, 'message' => 'Vui lòng chọn Khoa chuyển đến'], 422);
        }
        if ($v['loai'] === 'chuyen_vien' && trim((string) ($v['benh_vien_chuyen_den'] ?? '')) === '') {
            return response()->json(['success' => false, 'message' => 'Vui lòng nhập Tên bệnh viện chuyển đến'], 422);
        }

        $tuKhoaId = DB::table('bacsi')->where('MaBacSi', $maBacSi)->value('MaKhoa');
        $id = DB::table('chuyen_khoa_chuyen_vien')->insertGetId([
            'MaLichKham' => (int) $maLichKham,
            'tu_khoa_id' => $tuKhoaId,
            'den_khoa_id' => $v['loai'] === 'chuyen_khoa' ? ($v['den_khoa_id'] ?? null) : null,
            'tu_bac_si_id' => $maBacSi,
            'den_bac_si_id' => $v['den_bac_si_id'] ?? null,
            'benh_vien_chuyen_den' => $v['loai'] === 'chuyen_vien' ? trim($v['benh_vien_chuyen_den']) : null,
            'khoa_ngoai_vien' => $v['loai'] === 'chuyen_vien' ? ($v['khoa_ngoai_vien'] ?? null) : null,
            'phuong_tien_van_chuyen' => $v['loai'] === 'chuyen_vien' ? ($v['phuong_tien_van_chuyen'] ?? 'tu_tuc') : null,
            'ly_do' => $v['ly_do'],
            'tom_tat_lam_sang' => $v['tom_tat_lam_sang'] ?? null,
            'loai' => $v['loai'],
            'trang_thai' => 'da_chuyen',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $record = DB::table('chuyen_khoa_chuyen_vien')->where('id', $id)->first();
        AuditLogger::log('transfer_department', 'chuyen_khoa_chuyen_vien', $id, null, $record, $request);

        return response()->json([
            'success' => true,
            'message' => $v['loai'] === 'chuyen_vien'
                ? 'Đã lập phiếu chuyển viện đến ' . trim($v['benh_vien_chuyen_den'])
                : 'Đã ghi nhận chuyển khoa nội bộ',
            'data' => $record,
        ], 201);
    }
}
