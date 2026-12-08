<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SoKhamBenhController extends Controller
{
    private function ensureBookExists(int $maBenhNhan): object
    {
        $book = DB::table('so_kham_benh')->where('MaBenhNhan', $maBenhNhan)->first();
        if (!$book) {
            $now = now();
            $id = DB::table('so_kham_benh')->insertGetId([
                'MaBenhNhan' => $maBenhNhan,
                'ma_so_kham' => 'SKB-' . str_pad((string) $maBenhNhan, 6, '0', STR_PAD_LEFT),
                'ngay_cap' => $now->toDateString(),
                'trang_thai' => 'hoat_dong',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $book = DB::table('so_kham_benh')->where('id', $id)->first();
        }
        return $book;
    }

    private function buildFullBook(int $maBenhNhan): ?array
    {
        $patient = DB::table('benhnhan as bn')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->where('bn.MaBenhNhan', $maBenhNhan)
            ->whereNull('bn.deleted_at')
            ->select(
                'bn.MaBenhNhan',
                'bn.ho',
                'bn.ten',
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.cccd',
                'bn.diachi',
                'bn.BHYT',
                DB::raw("COALESCE(tk.sdt, bn.sdt_lien_he) as sdt"),
                'tk.email'
            )
            ->first();

        if (!$patient) {
            return null;
        }

        $book = $this->ensureBookExists($maBenhNhan);

        $visits = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->leftJoin('ketluankham as kl', 'lk.MaLichKham', '=', 'kl.MaLichKham')
            ->leftJoin('sinh_hieu as sh', 'lk.MaLichKham', '=', 'sh.MaLichKham')
            ->where('lk.MaBenhNhan', $maBenhNhan)
            ->whereNull('lk.deleted_at')
            ->select(
                'lk.MaLichKham',
                'lk.SoThuTu',
                'lk.TrangThai',
                'lk.ly_do_kham',
                'llv.Ngay',
                'ck.TenCa',
                'pk.TenPhong',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa',
                'kl.ChanDoan',
                'kl.TinhTrang',
                'kl.HuongDieuTri',
                'kl.ma_icd10_chinh',
                'kl.trang_thai as trang_thai_ho_so',
                'kl.ngay_tai_kham',
                'sh.nhiet_do',
                'sh.huyet_ap_tam_thu',
                'sh.huyet_ap_tam_truong',
                'sh.nhip_tim',
                'sh.spo2',
                'sh.nhip_tho',
                'sh.bmi'
            )
            ->orderByDesc('llv.Ngay')
            ->orderByDesc('lk.MaLichKham')
            ->get();

        foreach ($visits as $v) {
            $v->don_thuoc = DB::table('donthuoc as dt')
                ->join('ct_donthuoc as ct', 'dt.MaDonThuoc', '=', 'ct.MaDonThuoc')
                ->join('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
                ->where('dt.MaLichKham', $v->MaLichKham)
                ->whereNull('dt.deleted_at')
                ->select('t.TenThuoc', 't.DonViTinh', 'ct.SoLuong', 'ct.LieuDung')
                ->get();

            $v->can_lam_sang = DB::table('phieuchidinh as p')
                ->join('chitietphieuchidinh as ct', 'p.MaPhieu', '=', 'ct.MaPhieu')
                ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
                ->where('p.MaLichKham', $v->MaLichKham)
                ->whereNull('p.deleted_at')
                ->select('dv.TenDichVu', 'ct.ChiSo', 'ct.KetQua', 'ct.danh_gia', 'ct.nhan_xet_bs_cdha')
                ->get();
        }

        return [
            'so_kham_benh' => $book,
            'benh_nhan' => $patient,
            'lich_su_kham' => $visits,
        ];
    }

    /**
     * Bệnh nhân xem sổ khám bệnh của chính mình.
     * GET /so-kham-benh/cua-toi
     */
    public function myBook(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $maBenhNhan = DB::table('benhnhan')
            ->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->orderByDesc('la_mac_dinh')
            ->orderBy('MaBenhNhan')
            ->value('MaBenhNhan');

        if (!$maBenhNhan) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ bệnh nhân'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lấy sổ khám bệnh thành công',
            'data' => $this->buildFullBook((int) $maBenhNhan),
        ]);
    }

    /**
     * Xem sổ khám bệnh theo MaBenhNhan (RULE-04: Bệnh nhân chỉ xem được hồ sơ thuộc tài khoản của mình).
     * GET /so-kham-benh/benh-nhan/{maBenhNhan}
     */
    public function showByPatient(Request $request, $maBenhNhan)
    {
        $account = $request->attributes->get('auth_account');
        $role = strtolower((string) ($account->VaiTro ?? ''));

        if (in_array($role, ['benhnhan', 'user'], true)) {
            $ownIds = DB::table('benhnhan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->pluck('MaBenhNhan')
                ->map(fn ($id) => (int) $id)
                ->all();
            if (!in_array((int) $maBenhNhan, $ownIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền xem sổ khám bệnh này'], 403);
            }
        } elseif (!in_array($role, ['admin', 'bacsi', 'yta', 'checkin', 'nhanvien', 'receptionist'], true)) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền truy cập sổ khám bệnh'], 403);
        }

        $data = $this->buildFullBook((int) $maBenhNhan);
        if (!$data) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy bệnh nhân'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Cập nhật thông tin nền của sổ khám bệnh (nhóm máu, tiền sử bệnh, dị ứng, liên hệ khẩn).
     * PUT /so-kham-benh/benh-nhan/{maBenhNhan}
     */
    public function updateBook(Request $request, $maBenhNhan)
    {
        $account = $request->attributes->get('auth_account');
        $role = strtolower((string) ($account->VaiTro ?? ''));

        if (in_array($role, ['benhnhan', 'user'], true)) {
            $ownIds = DB::table('benhnhan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->pluck('MaBenhNhan')
                ->map(fn ($id) => (int) $id)
                ->all();
            if (!in_array((int) $maBenhNhan, $ownIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền sửa sổ khám bệnh này'], 403);
            }
        } elseif (!in_array($role, ['admin', 'bacsi', 'yta', 'checkin', 'nhanvien', 'receptionist'], true)) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền cập nhật sổ khám bệnh'], 403);
        }

        $validated = $request->validate([
            'nhom_mau' => 'nullable|string|max:10',
            'tien_su_benh' => 'nullable|string|max:2000',
            'tien_su_di_ung' => 'nullable|string|max:2000',
            'nguoi_lien_he_khan' => 'nullable|string|max:100',
            'sdt_khan_cap' => 'nullable|string|max:20',
            'ghi_chu' => 'nullable|string|max:2000',
        ]);

        $old = $this->ensureBookExists((int) $maBenhNhan);
        DB::table('so_kham_benh')->where('id', $old->id)->update(array_merge($validated, ['updated_at' => now()]));
        $updated = DB::table('so_kham_benh')->where('id', $old->id)->first();

        AuditLogger::log('update', 'so_kham_benh', $old->id, $old, $updated, $request);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật sổ khám bệnh thành công',
            'data' => $updated,
        ]);
    }
}
