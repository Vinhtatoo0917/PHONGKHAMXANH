<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepartmentZoneController extends Controller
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
     * Tổng quan Khu điều trị theo Khoa -> Phòng -> Giường & Bệnh nhân đang nằm + Nhân sự quản lý.
     * GET /khu-dieu-tri
     */
    public function zonesOverview(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $doc = $this->currentDoctor($request);
        $isAdmin = $account && $account->VaiTro === 'admin';
        $isChief = $doc && (bool) ($doc->la_truong_khoa ?? false);

        $zonesQ = DB::table('khu_dieu_tri as kz')
            ->leftJoin('khoa as k', 'kz.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('bacsi as tk_bs', 'kz.truong_khoa_id', '=', 'tk_bs.MaBacSi')
            ->leftJoin('taikhoan as tk_acc', 'tk_bs.MaTaiKhoan', '=', 'tk_acc.MaTaiKhoan')
            ->select(
                'kz.*',
                'k.TenKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(tk_bs.ho,''), ' ', COALESCE(tk_bs.ten,''))) as TenTruongKhoa"),
                'tk_bs.BangCap as BangCapTruongKhoa',
                'tk_bs.ChuyenKhoa as ChuyenKhoaTruongKhoa',
                'tk_acc.email as EmailTruongKhoa'
            )
            ->orderBy('kz.id');

        if (!$isAdmin && $doc && $doc->MaKhoa && !$request->boolean('all')) {
            $zonesQ->where('kz.MaKhoa', $doc->MaKhoa);
        }

        $zones = $zonesQ->get();
        $zoneIds = $zones->pluck('id')->all();
        $khoaIds = $zones->pluck('MaKhoa')->filter()->unique()->values()->all();

        $rooms = DB::table('phongbenh as pb')
            ->when(!$isAdmin && !empty($zoneIds), fn($q) => $q->whereIn('pb.MaKhu', $zoneIds))
            ->orderBy('pb.MaPhong')
            ->get();

        $beds = DB::table('giuongbenh')->orderBy('MaGiuong')->get()->groupBy('MaPhong');

        $activeAdmissions = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs_pt', 'llv.MaBacSi', '=', 'bs_pt.MaBacSi')
            ->where('nv.TrangThai', 'dang_dieu_tri')
            ->select(
                'nv.MaNhapVien',
                'nv.MaLichKham',
                'nv.MaGiuong',
                'nv.NgayNhap',
                'nv.LyDo',
                'nv.ma_icd10_chinh',
                'nv.nguon_nhap_vien',
                'bn.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.gioitinh',
                'bn.ngaysinh',
                'bn.BHYT',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as sdt"),
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                DB::raw("TRIM(CONCAT(COALESCE(bs_pt.ho,''), ' ', COALESCE(bs_pt.ten,''))) as TenBacSiPhuTrach")
            )
            ->get()
            ->map(function ($a) {
                $a->loai_luu_tru = 'noi_tru';
                $a->so_ngay_nam = $a->NgayNhap
                    ? max(1, (int) \Carbon\Carbon::parse($a->NgayNhap)->diffInDays(today()) + 1)
                    : 1;
                return $a;
            })
            ->keyBy('MaGiuong');

        $activeErBeds = DB::table('ho_so_cap_cuu as cc')
            ->join('benhnhan as bn', 'cc.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('bacsi as bs_cc', 'cc.MaBacSi', '=', 'bs_cc.MaBacSi')
            ->whereNotNull('cc.MaGiuong')
            ->where(function ($q) {
                $q->whereNull('cc.ket_qua_dieu_tri')
                    ->orWhereIn('cc.ket_qua_dieu_tri', ['dang_theo_doi', 'dang_cap_cuu', '']);
            })
            ->orderByDesc('cc.id')
            ->select(
                'cc.id as MaCapCuu',
                'cc.MaGiuong',
                'cc.mau_triage',
                'cc.diem_glasgow',
                'cc.mo_ta_ban_dau as LyDo',
                'cc.thoi_diem_tiep_nhan as NgayNhap',
                'bn.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.gioitinh',
                'bn.ngaysinh',
                'bn.BHYT',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as sdt"),
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                DB::raw("TRIM(CONCAT(COALESCE(bs_cc.ho,''), ' ', COALESCE(bs_cc.ten,''))) as TenBacSiPhuTrach")
            )
            ->get()
            ->map(function ($e) {
                $e->loai_luu_tru = 'cap_cuu';
                $e->MaNhapVien = null;
                $e->so_ngay_nam = 1;
                return $e;
            })
            ->keyBy('MaGiuong');

        $doctorsByKhoa = empty($khoaIds) ? collect() : DB::table('bacsi as bs')
            ->leftJoin('taikhoan as tk', 'bs.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->whereIn('bs.MaKhoa', $khoaIds)
            ->select(
                'bs.MaBacSi',
                'bs.MaTaiKhoan',
                'bs.MaKhoa',
                'bs.la_truong_khoa',
                'bs.ChuyenKhoa',
                'bs.BangCap',
                'tk.email',
                'tk.sdt',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as HoTen")
            )
            ->orderByDesc('bs.la_truong_khoa')
            ->orderBy('bs.ten')
            ->get()
            ->groupBy('MaKhoa');

        $roomsByZone = $rooms->groupBy('MaKhu');

        $enrichedZones = $zones->map(function ($z) use ($roomsByZone, $beds, $activeAdmissions, $activeErBeds, $doctorsByKhoa) {
            $zRooms = $roomsByZone->get($z->id, collect())->map(function ($rm) use ($beds, $activeAdmissions, $activeErBeds) {
                $rmBeds = $beds->get($rm->MaPhong, collect())->map(function ($b) use ($activeAdmissions, $activeErBeds) {
                    $adm = $activeAdmissions->get($b->MaGiuong) ?: $activeErBeds->get($b->MaGiuong);
                    $b->benh_nhan = $adm;
                    return $b;
                })->values();
                $rm->giuong = $rmBeds;
                $rm->tong_giuong = $rmBeds->count();
                $rm->giuong_trong = $rmBeds->where('TrangThai', 'trong')->count();
                $rm->giuong_bao_tri = $rmBeds->where('TrangThai', 'bao_tri')->count();
                $rm->giuong_dang_nam = $rmBeds->filter(fn ($b) => in_array($b->TrangThai, ['dang_su_dung', 'co_benh_nhan'], true) || !empty($b->benh_nhan))->count();
                return $rm;
            })->values();

            $zDoctors = $z->MaKhoa ? $doctorsByKhoa->get($z->MaKhoa, collect())->values() : collect();
            if (!$z->TenTruongKhoa) {
                $chief = $zDoctors->firstWhere('la_truong_khoa', 1);
                if ($chief) {
                    $z->truong_khoa_id = $chief->MaBacSi;
                    $z->TenTruongKhoa = $chief->HoTen;
                    $z->BangCapTruongKhoa = $chief->BangCap;
                    $z->EmailTruongKhoa = $chief->email;
                }
            }

            $z->phong = $zRooms;
            $z->so_phong = $zRooms->count();
            $z->tong_giuong = $zRooms->sum('tong_giuong');
            $z->giuong_trong = $zRooms->sum('giuong_trong');
            $z->giuong_bao_tri = $zRooms->sum('giuong_bao_tri');
            $z->giuong_dang_nam = $zRooms->sum('giuong_dang_nam');
            $z->bac_si_trong_khoa = $zDoctors;
            return $z;
        });

        $unassignedRooms = $isAdmin
            ? $rooms->whereNull('MaKhu')->values()
            : collect();

        $extra = [];
        if ($isAdmin) {
            $extra['khoas'] = DB::table('khoa')->orderBy('TenKhoa')->get(['MaKhoa', 'TenKhoa']);
            $extra['doctors'] = DB::table('bacsi')
                ->orderBy('ten')
                ->get(['MaBacSi', 'MaKhoa', 'la_truong_khoa', 'ho', 'ten', 'ChuyenKhoa']);
        }

        return response()->json([
            'success' => true,
            'data' => array_merge([
                'is_chief' => $isChief,
                'my_khoa_id' => $doc->MaKhoa ?? null,
                'zones' => $enrichedZones,
                'unassigned_rooms' => $unassignedRooms,
            ], $extra),
        ]);
    }

    /**
     * Admin tạo hoặc cập nhật Khu điều trị & phân công Trưởng khoa phụ trách.
     * POST /admin/khu-dieu-tri
     */
    public function saveZone(Request $request)
    {
        $v = $request->validate([
            'id' => 'nullable|integer|exists:khu_dieu_tri,id',
            'ten_khu' => 'required|string|max:150',
            'tang' => 'nullable|string|max:50',
            'MaKhoa' => 'required|integer|exists:khoa,MaKhoa',
            'truong_khoa_id' => 'nullable|integer|exists:bacsi,MaBacSi',
            'mo_ta' => 'nullable|string|max:255',
        ]);

        $zoneId = DB::transaction(function () use ($v) {
            if (!empty($v['truong_khoa_id'])) {
                DB::table('bacsi')
                    ->where('MaKhoa', $v['MaKhoa'])
                    ->update(['la_truong_khoa' => 0]);

                DB::table('bacsi')
                    ->where('MaBacSi', $v['truong_khoa_id'])
                    ->update([
                        'MaKhoa' => $v['MaKhoa'],
                        'la_truong_khoa' => 1,
                    ]);
            }

            $payload = [
                'ten_khu' => trim($v['ten_khu']),
                'tang' => $v['tang'] ? trim($v['tang']) : null,
                'MaKhoa' => $v['MaKhoa'],
                'truong_khoa_id' => $v['truong_khoa_id'] ?? null,
                'mo_ta' => $v['mo_ta'] ?? null,
                'updated_at' => now(),
            ];

            if (!empty($v['id'])) {
                DB::table('khu_dieu_tri')->where('id', $v['id'])->update($payload);
                DB::table('phongbenh')->where('MaKhu', $v['id'])->update(['MaKhoa' => $v['MaKhoa']]);
                return (int) $v['id'];
            }

            $payload['created_at'] = now();
            return DB::table('khu_dieu_tri')->insertGetId($payload);
        });

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu Khu điều trị & phân công Trưởng khoa thành công',
            'data' => ['id' => $zoneId],
        ]);
    }

    /**
     * Admin gán Phòng bệnh vào Khu điều trị.
     * PATCH /admin/phong-benh/{maPhong}/khu
     */
    public function assignRoomZone(Request $request, int $maPhong)
    {
        $v = $request->validate([
            'MaKhu' => 'nullable|integer|exists:khu_dieu_tri,id',
        ]);

        $maKhoa = null;
        if (!empty($v['MaKhu'])) {
            $maKhoa = DB::table('khu_dieu_tri')->where('id', $v['MaKhu'])->value('MaKhoa');
        }

        $updated = DB::table('phongbenh')->where('MaPhong', $maPhong)->update([
            'MaKhu' => $v['MaKhu'] ?? null,
            'MaKhoa' => $maKhoa,
        ]);

        if (!$updated) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phòng bệnh'], 404);
        }

        return response()->json(['success' => true, 'message' => 'Đã gán phòng vào khu điều trị']);
    }

    /**
     * Trưởng khoa xem & quản lý chấm công cuối ngày + nhân sự + đơn nghỉ phép của khoa mình.
     * GET /bacsi/truong-khoa/cham-cong
     */
    public function chiefAttendanceIndex(Request $request)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false)) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền truy cập chức năng này'], 403);
        }
        if (!$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Tài khoản Trưởng khoa chưa được gán Khoa'], 422);
        }

        $ngay = $request->query('ngay', today()->toDateString());
        $tenKhoa = DB::table('khoa')->where('MaKhoa', $doc->MaKhoa)->value('TenKhoa');

        $staff = DB::table('bacsi as bs')
            ->join('taikhoan as tk', 'bs.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->where('bs.MaKhoa', $doc->MaKhoa)
            ->select(
                'bs.MaBacSi',
                'bs.MaTaiKhoan',
                'bs.la_truong_khoa',
                'bs.BangCap',
                'bs.ChuyenKhoa',
                'bs.KinhNghiem',
                'tk.email',
                'tk.sdt',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as HoTen")
            )
            ->orderByDesc('bs.la_truong_khoa')
            ->orderBy('bs.ten')
            ->get();

        $staffDoctorIds = $staff->pluck('MaBacSi')->unique()->values()->all();
        $staffAccountIds = $staff->pluck('MaTaiKhoan')->unique()->values()->all();

        $deptNursesRaw = DB::table('taikhoan as tk')
            ->leftJoin('khu_dieu_tri as kz', 'tk.MaKhu', '=', 'kz.id')
            ->where('tk.VaiTro', 'yta')
            ->where(function ($q) use ($doc) {
                $q->where('tk.MaKhoa', $doc->MaKhoa)
                    ->orWhere('kz.MaKhoa', $doc->MaKhoa);
            })
            ->orderBy('tk.ho_ten')
            ->select(
                'tk.MaTaiKhoan',
                'tk.email',
                'tk.sdt',
                'tk.MaKhu',
                DB::raw("COALESCE(NULLIF(tk.ho_ten, ''), tk.email) as HoTen"),
                'kz.ten_khu',
                'kz.tang'
            )
            ->get();
        $nurseAccountIds = $deptNursesRaw->pluck('MaTaiKhoan')->unique()->values()->all();

        $dutyAccountIds = DB::table('phan_cong_truc')
            ->where('MaKhoa', $doc->MaKhoa)
            ->whereDate('ngay', $ngay)
            ->pluck('MaTaiKhoan')
            ->all();

        $allAccountIds = array_values(array_unique(array_merge($staffAccountIds, $nurseAccountIds, $dutyAccountIds)));

        $attendance = empty($allAccountIds) ? collect() : DB::table('cham_cong_nhan_vien as cc')
            ->join('taikhoan as tk', 'cc.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('bacsi as bs', 'tk.MaTaiKhoan', '=', 'bs.MaTaiKhoan')
            ->leftJoin('taikhoan as app_tk', 'cc.duyet_boi', '=', 'app_tk.MaTaiKhoan')
            ->leftJoin('nhan_vien_khuon_mat as km', 'cc.MaTaiKhoan', '=', 'km.MaTaiKhoan')
            ->whereIn('cc.MaTaiKhoan', $allAccountIds)
            ->whereDate('cc.ngay', $ngay)
            ->select(
                'cc.*',
                'tk.email',
                'tk.sdt',
                'tk.VaiTro',
                'bs.ChuyenKhoa',
                'app_tk.email as nguoi_duyet_email',
                'km.anh_chuan_url',
                'km.dang_ky_luc as anh_chuan_luc',
                DB::raw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))), ''), NULLIF(tk.ho_ten, ''), tk.email) as HoTen")
            )
            ->orderBy('cc.gio_checkin')
            ->get()
            ->map(function ($a) {
                $hours = null;
                if ($a->gio_checkin && $a->gio_checkout) {
                    try {
                        $t1 = \Carbon\Carbon::parse($a->gio_checkin);
                        $t2 = \Carbon\Carbon::parse($a->gio_checkout);
                        $hours = round(max(0, $t1->diffInMinutes($t2)) / 60, 2);
                    } catch (\Throwable $e) {
                        $hours = null;
                    }
                }
                $a->so_gio_lam = $hours;
                return $a;
            });

        $attByAccount = $attendance->keyBy('MaTaiKhoan');

        // Outpatient visits of all doctors in this department on selected date
        $deptOutpatients = empty($staffDoctorIds) ? collect() : DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->leftJoin('bacsi as bs_k', 'llv.MaBacSi', '=', 'bs_k.MaBacSi')
            ->leftJoin('ketluankham as kl', 'lk.MaLichKham', '=', 'kl.MaLichKham')
            ->whereIn('llv.MaBacSi', $staffDoctorIds)
            ->whereDate('llv.Ngay', $ngay)
            ->whereNull('lk.deleted_at')
            ->whereNotIn('lk.TrangThai', ['cancelled', 'huy'])
            ->orderBy('llv.MaCa')
            ->orderBy('lk.SoThuTu')
            ->select(
                'lk.MaLichKham',
                'lk.MaBenhNhan',
                'lk.SoThuTu',
                'lk.TrangThai',
                'lk.ly_do_kham',
                'llv.MaBacSi',
                'llv.Ngay',
                'ck.TenCa',
                'pk.TenPhong',
                DB::raw("TRIM(CONCAT(COALESCE(bs_k.ho,''), ' ', COALESCE(bs_k.ten,''))) as TenBacSiKham"),
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.gioitinh',
                'bn.ngaysinh',
                'bn.BHYT',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as sdt"),
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                'kl.ChanDoan',
                'kl.ma_icd10_chinh'
            )
            ->get();

        // Active inpatients in this department's rooms
        $deptInpatients = DB::table('nhapvien as nv')
            ->join('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->join('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khu_dieu_tri as kz', 'pb.MaKhu', '=', 'kz.id')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs_pt', 'llv.MaBacSi', '=', 'bs_pt.MaBacSi')
            ->where('pb.MaKhoa', $doc->MaKhoa)
            ->where('nv.TrangThai', 'dang_dieu_tri')
            ->orderBy('pb.MaPhong')
            ->orderBy('gb.MaGiuong')
            ->select(
                'nv.MaNhapVien',
                'nv.MaLichKham',
                'nv.MaGiuong',
                'nv.NgayNhap',
                'nv.LyDo',
                'nv.ma_icd10_chinh',
                'pb.TenPhong',
                'pb.LoaiPhong',
                'kz.ten_khu',
                'kz.tang',
                'llv.MaBacSi as MaBacSiPhuTrach',
                DB::raw("TRIM(CONCAT(COALESCE(bs_pt.ho,''), ' ', COALESCE(bs_pt.ten,''))) as TenBacSiPhuTrach"),
                'bn.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.gioitinh',
                'bn.ngaysinh',
                'bn.BHYT',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as sdt"),
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung'
            )
            ->get()
            ->map(function ($ip) {
                $ip->so_ngay_nam = $ip->NgayNhap
                    ? max(1, (int) \Carbon\Carbon::parse($ip->NgayNhap)->diffInDays(today()) + 1)
                    : 1;
                return $ip;
            });

        // Bed capacity of this department
        $deptBeds = DB::table('giuongbenh as gb')
            ->join('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->where('pb.MaKhoa', $doc->MaKhoa)
            ->get(['gb.MaGiuong', 'gb.TrangThai']);

        // Enrich staff with daily workload & attendance status
        $visitsByDoc = $deptOutpatients->groupBy('MaBacSi');
        $inpatientsByDoc = $deptInpatients->groupBy('MaBacSiPhuTrach');
        $staff = $staff->map(function ($s) use ($visitsByDoc, $inpatientsByDoc, $attByAccount) {
            $docVisits = $visitsByDoc->get($s->MaBacSi, collect());
            $att = $attByAccount->get($s->MaTaiKhoan);
            $s->visits_today_total = $docVisits->count();
            $s->visits_today_done = $docVisits->where('TrangThai', 'completed')->count();
            $s->active_inpatients_count = $inpatientsByDoc->get($s->MaBacSi, collect())->count();
            $s->att_checkin = $att->gio_checkin ?? null;
            $s->att_checkout = $att->gio_checkout ?? null;
            $s->att_approval = $att->trang_thai_duyet ?? null;
            return $s;
        });

        $leaveRequests = empty($staffAccountIds) ? collect() : DB::table('don_xin_nghi_doi_ca as d')
            ->join('taikhoan as tk', 'd.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('bacsi as bs', 'tk.MaTaiKhoan', '=', 'bs.MaTaiKhoan')
            ->leftJoin('taikhoan as tk_rep', 'd.nguoi_nhan_thay_id', '=', 'tk_rep.MaTaiKhoan')
            ->leftJoin('bacsi as bs_rep', 'd.nguoi_nhan_thay_id', '=', 'bs_rep.MaTaiKhoan')
            ->leftJoin('phan_cong_truc as pct', 'd.phan_cong_truc_id', '=', 'pct.id')
            ->leftJoin('cakham as ck', 'pct.MaCa', '=', 'ck.MaCa')
            ->leftJoin('khoa as k_truc', 'pct.MaKhoa', '=', 'k_truc.MaKhoa')
            ->whereIn('d.MaTaiKhoan', $staffAccountIds)
            ->orderByRaw("CASE WHEN d.trang_thai = 'cho_duyet' THEN 0 ELSE 1 END")
            ->orderByDesc('d.id')
            ->select(
                'd.*',
                'tk.email',
                'tk.sdt as SdtNguoiGui',
                'bs.MaBacSi as MaBacSiGui',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenNguoiGui"),
                'tk_rep.email as EmailNguoiNhanThay',
                'tk_rep.sdt as SdtNguoiNhanThay',
                DB::raw("TRIM(CONCAT(COALESCE(bs_rep.ho,''), ' ', COALESCE(bs_rep.ten,''))) as TenNguoiNhanThay"),
                'pct.ngay as NgayTruc',
                'ck.TenCa as TenCaTruc',
                'k_truc.TenKhoa as TenKhoaTruc'
            )
            ->limit(40)
            ->get()
            ->map(function ($lv) {
                $from = $lv->tu_ngay ? \Carbon\Carbon::parse($lv->tu_ngay) : null;
                $to = $lv->den_ngay ? \Carbon\Carbon::parse($lv->den_ngay) : $from;
                $lv->so_ngay = ($from && $to) ? max(1, (int) $from->diffInDays($to) + 1) : 1;
                $lv->affected_visits_count = ($lv->MaBacSiGui && $lv->tu_ngay && $lv->den_ngay)
                    ? DB::table('lichkham as lk')
                        ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                        ->where('llv.MaBacSi', $lv->MaBacSiGui)
                        ->whereNull('lk.deleted_at')
                        ->whereNotIn('lk.TrangThai', ['cancelled', 'huy'])
                        ->whereBetween('llv.Ngay', [$lv->tu_ngay, $lv->den_ngay])
                        ->count()
                    : 0;
                return $lv;
            });

        $monthStartStr = today()->startOfMonth()->toDateString();
        $nurseDutyCounts = empty($nurseAccountIds) ? collect() : DB::table('phan_cong_truc')
            ->whereIn('MaTaiKhoan', $nurseAccountIds)
            ->whereDate('ngay', '>=', $monthStartStr)
            ->groupBy('MaTaiKhoan')
            ->select('MaTaiKhoan', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'MaTaiKhoan');

        $deptNurses = $deptNursesRaw->map(function ($n) use ($attByAccount, $nurseDutyCounts) {
            $att = $attByAccount->get($n->MaTaiKhoan);
            $n->shifts_month_count = (int) ($nurseDutyCounts[$n->MaTaiKhoan] ?? 0);
            $n->att_checkin = $att->gio_checkin ?? null;
            $n->att_checkout = $att->gio_checkout ?? null;
            return $n;
        });

        return response()->json([
            'success' => true,
            'data' => [
                'ngay' => $ngay,
                'MaKhoa' => $doc->MaKhoa,
                'TenKhoa' => $tenKhoa,
                'summary' => [
                    'staff_count' => $staff->count(),
                    'nurse_count' => $deptNurses->count(),
                    'att_total' => $attendance->count(),
                    'att_cho_duyet' => $attendance->filter(fn ($a) => ($a->trang_thai_duyet ?? 'cho_duyet') === 'cho_duyet')->count(),
                    'att_da_duyet' => $attendance->where('trang_thai_duyet', 'da_duyet')->count(),
                    'att_tu_choi' => $attendance->where('trang_thai_duyet', 'tu_choi')->count(),
                    'att_offsite' => $attendance->filter(fn ($a) => (int) ($a->trong_pham_vi ?? 1) === 0 || (int) ($a->checkout_ngoai_vi_tri ?? 0) === 1)->count(),
                    'leave_total' => $leaveRequests->count(),
                    'leave_cho_duyet' => $leaveRequests->where('trang_thai', 'cho_duyet')->count(),
                    'today_visits_total' => $deptOutpatients->count(),
                    'today_visits_done' => $deptOutpatients->where('TrangThai', 'completed')->count(),
                    'active_inpatients_count' => $deptInpatients->count(),
                    'beds_total' => $deptBeds->count(),
                    'beds_free' => $deptBeds->where('TrangThai', 'trong')->count(),
                    'beds_maint' => $deptBeds->where('TrangThai', 'bao_tri')->count(),
                ],
                'staff' => $staff,
                'dept_nurses' => $deptNurses,
                'attendance' => $attendance,
                'leave_requests' => $leaveRequests,
                'dept_inpatients' => $deptInpatients,
                'dept_outpatients' => $deptOutpatients,
            ],
        ]);
    }

    /**
     * Trưởng khoa duyệt hoặc từ chối 1 bản ghi chấm công cuối ngày.
     * POST /bacsi/truong-khoa/cham-cong/{id}/duyet
     */
    public function chiefApproveAttendance(Request $request, int $id)
    {
        $account = $request->attributes->get('auth_account');
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false)) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền duyệt chấm công'], 403);
        }

        $v = $request->validate([
            'trang_thai_duyet' => 'required|in:da_duyet,tu_choi',
            'ghi_chu_duyet' => 'nullable|string|max:255',
        ]);

        $row = DB::table('cham_cong_nhan_vien')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy bản ghi chấm công'], 404);
        }

        if ((int) $row->MaTaiKhoan === (int) $account->MaTaiKhoan) {
            return response()->json([
                'success' => false,
                'message' => 'Trưởng khoa không thể tự duyệt chấm công của chính mình (do Admin duyệt).',
            ], 403);
        }

        $deptStaffIds = DB::table('bacsi')->where('MaKhoa', $doc->MaKhoa)->pluck('MaTaiKhoan')->all();
        $deptNurseIds = DB::table('taikhoan as tk')
            ->leftJoin('khu_dieu_tri as kz', 'tk.MaKhu', '=', 'kz.id')
            ->where('tk.VaiTro', 'yta')
            ->where(function ($q) use ($doc) {
                $q->where('tk.MaKhoa', $doc->MaKhoa)->orWhere('kz.MaKhoa', $doc->MaKhoa);
            })
            ->pluck('tk.MaTaiKhoan')
            ->all();
        $deptDutyIds = DB::table('phan_cong_truc')->where('MaKhoa', $doc->MaKhoa)->whereDate('ngay', $row->ngay)->pluck('MaTaiKhoan')->all();
        $allowedIds = array_values(array_unique(array_merge($deptStaffIds, $deptNurseIds, $deptDutyIds)));
        if (!in_array((int) $row->MaTaiKhoan, array_map('intval', $allowedIds), true)) {
            return response()->json([
                'success' => false,
                'message' => 'Nhân sự này (bác sĩ/y tá) không thuộc khoa phụ trách của bạn.',
            ], 403);
        }

        DB::table('cham_cong_nhan_vien')->where('id', $id)->update([
            'trang_thai_duyet' => $v['trang_thai_duyet'],
            'duyet_boi' => $account->MaTaiKhoan,
            'duyet_luc' => now(),
            'ghi_chu_duyet' => $v['ghi_chu_duyet'] ?? 'Trưởng khoa duyệt công',
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Trưởng khoa đã cập nhật duyệt chấm công']);
    }

    /**
     * Trưởng khoa duyệt tất cả chấm công trong ngày của khoa mình (gồm Bác sĩ & Y tá thuộc khoa, không tự duyệt bản thân).
     * POST /bacsi/truong-khoa/cham-cong/duyet-tat-ca
     */
    public function chiefApproveAllAttendance(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền duyệt chấm công khoa'], 403);
        }

        $ngay = $request->input('ngay', today()->toDateString());
        $staffAccountIds = DB::table('bacsi')->where('MaKhoa', $doc->MaKhoa)->pluck('MaTaiKhoan')->all();
        $nurseAccountIds = DB::table('taikhoan as tk')
            ->leftJoin('khu_dieu_tri as kz', 'tk.MaKhu', '=', 'kz.id')
            ->where('tk.VaiTro', 'yta')
            ->where(function ($q) use ($doc) {
                $q->where('tk.MaKhoa', $doc->MaKhoa)->orWhere('kz.MaKhoa', $doc->MaKhoa);
            })
            ->pluck('tk.MaTaiKhoan')
            ->all();
        $dutyAccountIds = DB::table('phan_cong_truc')->where('MaKhoa', $doc->MaKhoa)->whereDate('ngay', $ngay)->pluck('MaTaiKhoan')->all();
        $allIds = array_values(array_filter(
            array_unique(array_merge($staffAccountIds, $nurseAccountIds, $dutyAccountIds)),
            fn ($accId) => (int) $accId !== (int) $account->MaTaiKhoan
        ));

        $count = empty($allIds) ? 0 : DB::table('cham_cong_nhan_vien')
            ->whereIn('MaTaiKhoan', $allIds)
            ->whereDate('ngay', $ngay)
            ->where('trang_thai_duyet', 'cho_duyet')
            ->update([
                'trang_thai_duyet' => 'da_duyet',
                'duyet_boi' => $account->MaTaiKhoan,
                'duyet_luc' => now(),
                'ghi_chu_duyet' => 'Trưởng khoa duyệt cuối ngày',
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => "Đã duyệt {$count} lượt chấm công ngày {$ngay} của khoa",
        ]);
    }

    /**
     * Trưởng khoa duyệt đơn nghỉ phép / đổi ca của nhân sự thuộc khoa mình.
     * POST /bacsi/truong-khoa/nghi-phep/{id}/duyet
     */
    public function chiefApproveLeave(Request $request, int $id)
    {
        $account = $request->attributes->get('auth_account');
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền duyệt đơn trong khoa'], 403);
        }

        $v = $request->validate([
            'trang_thai' => 'required|in:da_duyet,tu_choi',
            'ghi_chu_duyet' => 'nullable|string|max:255',
        ]);

        $row = DB::table('don_xin_nghi_doi_ca')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn'], 404);
        }

        $belongsDoc = DB::table('bacsi')
            ->where('MaTaiKhoan', $row->MaTaiKhoan)
            ->where('MaKhoa', $doc->MaKhoa)
            ->exists();
        $belongsNurse = DB::table('taikhoan as tk')
            ->leftJoin('khu_dieu_tri as kz', 'tk.MaKhu', '=', 'kz.id')
            ->where('tk.MaTaiKhoan', $row->MaTaiKhoan)
            ->where('tk.VaiTro', 'yta')
            ->where(function ($q) use ($doc) {
                $q->where('tk.MaKhoa', $doc->MaKhoa)->orWhere('kz.MaKhoa', $doc->MaKhoa);
            })
            ->exists();
        if (!$belongsDoc && !$belongsNurse) {
            return response()->json(['success' => false, 'message' => 'Nhân sự này không thuộc khoa bạn quản lý'], 403);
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
                'nguoi_duyet_id' => $account->MaTaiKhoan,
                'ghi_chu_duyet' => $v['ghi_chu_duyet'] ?? 'Trưởng khoa xử lý',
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
            $v['trang_thai'] === 'da_duyet' ? 'Trưởng khoa đã duyệt đơn của bạn' : 'Trưởng khoa đã từ chối đơn của bạn',
            !empty($v['ghi_chu_duyet']) ? $v['ghi_chu_duyet'] : "Đơn từ {$row->tu_ngay} đến {$row->den_ngay} đã được Trưởng khoa xử lý."
        );

        return response()->json(['success' => true, 'message' => 'Đã xử lý đơn trong khoa']);
    }

    /**
     * Điều dưỡng xem danh sách Y lệnh Nội trú cần thực hiện (ưu tiên Khẩn & chưa hoàn thành).
     * GET /yta/y-lenh-noi-tru
     */
    public function nurseOrdersIndex()
    {
        $rows = DB::table('y_lenh as yl')
            ->join('nhapvien as nv', 'yl.MaNhapVien', '=', 'nv.MaNhapVien')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khu_dieu_tri as kz', 'pb.MaKhu', '=', 'kz.id')
            ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('bacsi as bs', 'yl.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('thuoc as t', 'yl.MaThuoc', '=', 't.MaThuoc')
            ->where('nv.TrangThai', 'dang_dieu_tri')
            ->orderByRaw("CASE WHEN yl.trang_thai = 'hoan_thanh' THEN 1 ELSE 0 END")
            ->orderByRaw("CASE WHEN yl.muc_uu_tien = 'khan' THEN 0 ELSE 1 END")
            ->orderByDesc('yl.id')
            ->select(
                'yl.*',
                'nv.MaGiuong',
                'nv.LyDo as ChanDoanNhapVien',
                'nv.ma_icd10_chinh',
                'pb.TenPhong',
                'pb.LoaiPhong',
                'kz.ten_khu',
                'kz.tang',
                'k.TenKhoa',
                'bn.MaBenhNhan',
                'bn.gioitinh',
                'bn.ngaysinh',
                'bn.BHYT',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as sdt"),
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                't.TenThuoc',
                't.DonViTinh',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->limit(100)
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Điều dưỡng đánh dấu đã thực hiện Y lệnh nội trú & báo về Bác sĩ.
     * POST /yta/y-lenh/{id}/thuc-hien
     */
    public function nurseCompleteOrder(Request $request, int $id)
    {
        $row = DB::table('y_lenh')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy y lệnh'], 404);
        }
        if ($row->loai_y_lenh === 'thuoc' && !empty($row->MaThuoc) && $row->trang_thai_duoc !== 'da_xuat_kho') {
            return response()->json([
                'success' => false,
                'message' => 'Y lệnh thuốc này chưa được Dược sĩ duyệt xuất kho FEFO — không thể đánh dấu đã phát tại giường',
            ], 422);
        }

        DB::table('y_lenh')->where('id', $id)->update([
            'trang_thai' => 'hoan_thanh',
        ]);

        if ($row->MaBacSi) {
            $docAccId = DB::table('bacsi')->where('MaBacSi', $row->MaBacSi)->value('MaTaiKhoan');
            if ($docAccId) {
                NotificationService::send(
                    (int) $docAccId,
                    'thong_bao_chung',
                    'Điều dưỡng đã thực hiện Y lệnh nội trú',
                    "Y lệnh #{$id} ({$row->loai_y_lenh}): {$row->noi_dung} đã được hoàn tất."
                );
            }
        }

        return response()->json(['success' => true, 'message' => 'Đã đánh dấu hoàn thành y lệnh']);
    }

    /**
     * Chi tiết hóa đơn để Thu ngân in Biên lai PDF chuẩn (tách rõ BHYT & đồng chi trả).
     * GET /cashier/invoices/{maHoaDon}/chi-tiet
     */
    public function cashierInvoiceDetail(int $maHoaDon)
    {
        $hd = DB::table('hoadon as hd')
            ->join('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('lichkham as lk', 'hd.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->where('hd.MaHoaDon', $maHoaDon)
            ->select(
                'hd.*',
                'bn.MaBenhNhan',
                'bn.BHYT',
                'bn.diachi',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as SdtBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
            )
            ->first();

        if (!$hd) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hóa đơn'], 404);
        }

        $items = DB::table('ct_hoadon')
            ->where('MaHoaDon', $maHoaDon)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'hospital' => config('hospital'),
                'invoice' => $hd,
                'items' => $items,
            ],
        ]);
    }

    /**
     * Chi tiết đơn thuốc để Dược sĩ in Nhãn hướng dẫn dùng thuốc dán túi thuốc.
     * GET /duoc/don-thuoc/{maDonThuoc}/chi-tiet
     */
    public function pharmacyPrescriptionDetail(int $maDonThuoc)
    {
        $rx = DB::table('donthuoc as dt')
            ->join('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('ketluankham as kl', 'lk.MaLichKham', '=', 'kl.MaLichKham')
            ->where('dt.MaDonThuoc', $maDonThuoc)
            ->select(
                'dt.*',
                'bn.MaBenhNhan',
                'bn.ngaysinh',
                'bn.gioitinh',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'kl.ChanDoan',
                'kl.ngay_tai_kham'
            )
            ->first();

        if (!$rx) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn thuốc'], 404);
        }

        $items = DB::table('ct_donthuoc as ct')
            ->join('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
            ->where('ct.MaDonThuoc', $maDonThuoc)
            ->select('ct.MaThuoc', 't.TenThuoc', 't.HamLuong', 't.DonViTinh', 'ct.SoLuong', 'ct.LieuDung')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'hospital' => config('hospital'),
                'prescription' => $rx,
                'items' => $items,
            ],
        ]);
    }

    /**
     * Dược sĩ xem danh sách Y lệnh thuốc Nội trú đang chờ xuất kho FEFO.
     * GET /duoc/y-lenh-noi-tru
     */
    public function pharmacyInpatientOrders()
    {
        $rows = DB::table('y_lenh as yl')
            ->join('nhapvien as nv', 'yl.MaNhapVien', '=', 'nv.MaNhapVien')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->join('thuoc as t', 'yl.MaThuoc', '=', 't.MaThuoc')
            ->leftJoin('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khu_dieu_tri as kz', 'pb.MaKhu', '=', 'kz.id')
            ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('bacsi as bs', 'yl.MaBacSi', '=', 'bs.MaBacSi')
            ->where('yl.loai_y_lenh', 'thuoc')
            ->whereNotNull('yl.MaThuoc')
            ->orderByRaw("CASE WHEN yl.trang_thai_duoc = 'cho_duoc_duyet' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN yl.muc_uu_tien = 'khan' THEN 0 ELSE 1 END")
            ->orderByDesc('yl.id')
            ->select(
                'yl.*',
                't.TenThuoc',
                't.HamLuong',
                't.DonViTinh',
                't.SoLuongTon',
                'nv.MaGiuong',
                'nv.LyDo as ChanDoanNhapVien',
                'pb.TenPhong',
                'kz.ten_khu',
                'kz.tang',
                'k.TenKhoa',
                'skb.ma_so_kham',
                'skb.tien_su_di_ung',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->limit(80)
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Dược sĩ duyệt xuất kho FEFO cho 1 Y lệnh thuốc Nội trú -> trừ kho lô thuốc & bàn giao Điều dưỡng.
     * POST /duoc/y-lenh-noi-tru/{id}/duyet-xuat
     */
    public function pharmacyApproveInpatientOrder(Request $request, int $id)
    {
        $order = DB::table('y_lenh')->where('id', $id)->first();
        if (!$order || !$order->MaThuoc) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy y lệnh thuốc nội trú'], 404);
        }
        if ($order->trang_thai_duoc === 'da_xuat_kho') {
            return response()->json(['success' => false, 'message' => 'Y lệnh thuốc này đã được xuất kho trước đó'], 422);
        }

        $qtyNeeded = max(1, (int) ($order->so_luong ?? 1));
        $account = $request->attributes->get('auth_account');

        DB::transaction(function () use ($order, $qtyNeeded, $id, $account) {
            $batches = DB::table('lo_thuoc')
                ->where('MaThuoc', $order->MaThuoc)
                ->where('so_don_vi_ton', '>', 0)
                ->whereDate('ngay_het_han', '>=', today()->toDateString())
                ->orderBy('ngay_het_han')
                ->lockForUpdate()
                ->get();

            $remaining = $qtyNeeded;
            foreach ($batches as $b) {
                if ($remaining <= 0) {
                    break;
                }
                $take = min($remaining, (int) $b->so_don_vi_ton);
                DB::table('lo_thuoc')->where('id', $b->id)->decrement('so_don_vi_ton', $take);
                $remaining -= $take;
            }

            if ($remaining > 0) {
                $stock = (int) (DB::table('thuoc')->where('MaThuoc', $order->MaThuoc)->value('SoLuongTon') ?? 0);
                if ($stock < $qtyNeeded) {
                    abort(422, 'Tồn kho không đủ để xuất y lệnh thuốc nội trú này');
                }
            }

            DB::table('thuoc')->where('MaThuoc', $order->MaThuoc)->decrement('SoLuongTon', $qtyNeeded);
            DB::table('y_lenh')->where('id', $id)->update([
                'trang_thai_duoc' => 'da_xuat_kho',
                'duoc_duyet_luc' => now(),
            ]);
        });

        \App\Services\AuditLogger::log('duyet_xuat_noi_tru', 'y_lenh_noi_tru', $id, null, ['trang_thai_duoc' => 'da_xuat_kho'], $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã xuất kho FEFO cho y lệnh nội trú — Điều dưỡng có thể phát thuốc tại giường',
        ]);
    }

    /**
     * Trưởng khoa tự động chia ca trực 24/7 ĐỀU cho tất cả bác sĩ thuộc khoa trong khoảng ngày.
     * POST /bacsi/truong-khoa/lich-truc/chia-deu
     */
    public function chiefAutoBalanceDuty(Request $request)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền chia ca trực của khoa'], 403);
        }

        $v = $request->validate([
            'tu_ngay' => 'required|date',
            'den_ngay' => 'required|date|after_or_equal:tu_ngay',
            'ca_ids' => 'required|array|min:1',
            'ca_ids.*' => 'integer|exists:cakham,MaCa',
            'doi_tuong' => 'nullable|in:bacsi,yta,tat_ca',
            'ghi_de' => 'nullable|boolean',
        ]);

        $start = \Carbon\Carbon::parse($v['tu_ngay'])->startOfDay();
        $end = \Carbon\Carbon::parse($v['den_ngay'])->startOfDay();
        if ($start->diffInDays($end) > 31) {
            return response()->json(['success' => false, 'message' => 'Chỉ hỗ trợ chia ca tự động tối đa 31 ngày mỗi lần'], 422);
        }

        $targetRole = $v['doi_tuong'] ?? 'bacsi';
        $deptDoctors = collect();
        if (in_array($targetRole, ['bacsi', 'tat_ca'], true)) {
            $deptDoctors = DB::table('bacsi as bs')
                ->join('taikhoan as tk', 'bs.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
                ->where('bs.MaKhoa', $doc->MaKhoa)
                ->orderBy('bs.MaBacSi')
                ->select('bs.MaBacSi', 'bs.MaTaiKhoan', DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as HoTen"))
                ->get();
        }
        if (in_array($targetRole, ['yta', 'tat_ca'], true)) {
            $nurses = DB::table('taikhoan as tk')
                ->leftJoin('khu_dieu_tri as kz', 'tk.MaKhu', '=', 'kz.id')
                ->where('tk.VaiTro', 'yta')
                ->where(function ($q) use ($doc) {
                    $q->where('tk.MaKhoa', $doc->MaKhoa)->orWhere('kz.MaKhoa', $doc->MaKhoa);
                })
                ->orderBy('tk.MaTaiKhoan')
                ->select(DB::raw('tk.MaTaiKhoan as MaBacSi'), 'tk.MaTaiKhoan', DB::raw("COALESCE(NULLIF(tk.ho_ten, ''), tk.email) as HoTen"))
                ->get();
            $deptDoctors = $deptDoctors->concat($nurses)->values();
        }

        if ($deptDoctors->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Khoa/Khu hiện chưa có nhân sự phù hợp để phân công'], 422);
        }

        $caIds = array_values(array_unique(array_map('intval', $v['ca_ids'])));
        $overwrite = (bool) ($v['ghi_de'] ?? false);
        $monthStart = $start->copy()->startOfMonth()->toDateString();
        $accountIds = $deptDoctors->pluck('MaTaiKhoan')->all();

        // Đếm số ca trực hiện có trong tháng để chia công bằng nhất
        $existingCounts = DB::table('phan_cong_truc')
            ->whereIn('MaTaiKhoan', $accountIds)
            ->whereDate('ngay', '>=', $monthStart)
            ->when($overwrite, function ($q) use ($start, $end, $doc, $caIds) {
                $q->whereNot(function ($sub) use ($start, $end, $doc, $caIds) {
                    $sub->where('MaKhoa', $doc->MaKhoa)
                        ->whereBetween('ngay', [$start->toDateString(), $end->toDateString()])
                        ->whereIn('MaCa', $caIds);
                });
            })
            ->groupBy('MaTaiKhoan')
            ->select('MaTaiKhoan', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'MaTaiKhoan')
            ->all();

        // Lấy danh sách đơn nghỉ phép đã duyệt trùng khoảng ngày để tránh xếp ca
        $approvedLeaves = DB::table('don_xin_nghi_doi_ca')
            ->whereIn('MaTaiKhoan', $accountIds)
            ->where('loai', 'nghi_phep')
            ->where('trang_thai', 'da_duyet')
            ->where('tu_ngay', '<=', $end->toDateString())
            ->where('den_ngay', '>=', $start->toDateString())
            ->get(['MaTaiKhoan', 'tu_ngay', 'den_ngay']);

        $isOnLeave = function (int $accId, string $dateStr) use ($approvedLeaves): bool {
            foreach ($approvedLeaves as $lv) {
                if ((int) $lv->MaTaiKhoan === $accId && $dateStr >= $lv->tu_ngay && $dateStr <= $lv->den_ngay) {
                    return true;
                }
            }
            return false;
        };

        $loadMap = [];
        foreach ($deptDoctors as $d) {
            $loadMap[(int) $d->MaTaiKhoan] = (int) ($existingCounts[$d->MaTaiKhoan] ?? 0);
        }

        $createdCount = 0;
        $skippedExisting = 0;

        DB::transaction(function () use (
            $start, $end, $caIds, $overwrite, $doc, $deptDoctors, &$loadMap, $isOnLeave, &$createdCount, &$skippedExisting
        ) {
            if ($overwrite) {
                DB::table('phan_cong_truc')
                    ->where('MaKhoa', $doc->MaKhoa)
                    ->whereBetween('ngay', [$start->toDateString(), $end->toDateString()])
                    ->whereIn('MaCa', $caIds)
                    ->delete();
            }

            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $dateStr = $cursor->toDateString();
                $isWeekend = in_array($cursor->dayOfWeekIso, [6, 7], true);
                $loaiTruc = $isWeekend ? 'cuoi_tuan' : 'thuong';

                $assignedToday = DB::table('phan_cong_truc')
                    ->where('MaKhoa', $doc->MaKhoa)
                    ->whereDate('ngay', $dateStr)
                    ->pluck('MaTaiKhoan', 'MaCa')
                    ->all();

                $usedAccToday = array_values(array_unique(array_map('intval', $assignedToday)));

                foreach ($caIds as $caId) {
                    if (!$overwrite && isset($assignedToday[$caId])) {
                        $skippedExisting++;
                        continue;
                    }

                    // Ưu tiên BS không nghỉ phép, chưa trực ca nào hôm nay và có tổng số ca tháng ít nhất
                    $candidates = $deptDoctors->filter(fn ($d) => !$isOnLeave((int) $d->MaTaiKhoan, $dateStr));
                    if ($candidates->isEmpty()) {
                        $candidates = $deptDoctors;
                    }

                    $sorted = $candidates->sort(function ($a, $b) use ($loadMap, $usedAccToday) {
                        $aUsedToday = in_array((int) $a->MaTaiKhoan, $usedAccToday, true) ? 1 : 0;
                        $bUsedToday = in_array((int) $b->MaTaiKhoan, $usedAccToday, true) ? 1 : 0;
                        if ($aUsedToday !== $bUsedToday) {
                            return $aUsedToday <=> $bUsedToday;
                        }
                        $la = $loadMap[(int) $a->MaTaiKhoan] ?? 0;
                        $lb = $loadMap[(int) $b->MaTaiKhoan] ?? 0;
                        if ($la !== $lb) {
                            return $la <=> $lb;
                        }
                        return $a->MaBacSi <=> $b->MaBacSi;
                    });

                    $picked = $sorted->first();
                    if (!$picked) {
                        continue;
                    }

                    $accId = (int) $picked->MaTaiKhoan;
                    DB::table('phan_cong_truc')->updateOrInsert(
                        ['MaTaiKhoan' => $accId, 'ngay' => $dateStr, 'MaCa' => $caId],
                        [
                            'MaKhoa' => $doc->MaKhoa,
                            'loai_truc' => $loaiTruc,
                            'da_xac_nhan' => 0,
                            'xac_nhan_luc' => null,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );

                    $loadMap[$accId] = ($loadMap[$accId] ?? 0) + 1;
                    $usedAccToday[] = $accId;
                    $createdCount++;
                }

                $cursor->addDay();
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Đã chia đều tự động {$createdCount} ca trực cho {$deptDoctors->count()} bác sĩ trong khoa" . ($skippedExisting > 0 ? " (giữ nguyên {$skippedExisting} ca đã xếp trước đó)" : ''),
            'data' => [
                'created' => $createdCount,
                'skipped_existing' => $skippedExisting,
            ],
        ]);
    }

    /**
     * Trưởng khoa phân công thủ công 1 ca trực cho bác sĩ thuộc khoa mình.
     * POST /bacsi/truong-khoa/lich-truc
     */
    public function chiefAssignDuty(Request $request)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền phân công lịch trực khoa'], 403);
        }

        $v = $request->validate([
            'MaTaiKhoan' => 'required|integer|exists:taikhoan,MaTaiKhoan',
            'ngay' => 'required|date',
            'MaCa' => 'required|integer|exists:cakham,MaCa',
            'loai_truc' => 'nullable|in:thuong,cuoi_tuan,ngay_le',
        ]);

        $belongsDoc = DB::table('bacsi')
            ->where('MaTaiKhoan', $v['MaTaiKhoan'])
            ->where('MaKhoa', $doc->MaKhoa)
            ->exists();
        $belongsNurse = DB::table('taikhoan as tk')
            ->leftJoin('khu_dieu_tri as kz', 'tk.MaKhu', '=', 'kz.id')
            ->where('tk.MaTaiKhoan', $v['MaTaiKhoan'])
            ->where('tk.VaiTro', 'yta')
            ->where(function ($q) use ($doc) {
                $q->where('tk.MaKhoa', $doc->MaKhoa)->orWhere('kz.MaKhoa', $doc->MaKhoa);
            })
            ->exists();
        if (!$belongsDoc && !$belongsNurse) {
            return response()->json(['success' => false, 'message' => 'Nhân sự được chọn không thuộc Khoa/Khu bạn quản lý'], 403);
        }

        $loai = $v['loai_truc'] ?? null;
        if (!$loai) {
            $dow = \Carbon\Carbon::parse($v['ngay'])->dayOfWeekIso;
            $loai = in_array($dow, [6, 7], true) ? 'cuoi_tuan' : 'thuong';
        }

        DB::table('phan_cong_truc')->updateOrInsert(
            ['MaTaiKhoan' => $v['MaTaiKhoan'], 'ngay' => $v['ngay'], 'MaCa' => $v['MaCa']],
            [
                'MaKhoa' => $doc->MaKhoa,
                'loai_truc' => $loai,
                'da_xac_nhan' => 0,
                'xac_nhan_luc' => null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Đã phân công ca trực thành công',
        ], 201);
    }

    /**
     * Trưởng khoa xóa 1 ca trực thuộc khoa mình.
     * DELETE /bacsi/truong-khoa/lich-truc/{id}
     */
    public function chiefDeleteDuty(Request $request, int $id)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền xóa ca trực của khoa'], 403);
        }

        $deleted = DB::table('phan_cong_truc')
            ->where('id', $id)
            ->where('MaKhoa', $doc->MaKhoa)
            ->delete();

        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy ca trực thuộc khoa của bạn'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa ca trực thành công',
        ]);
    }

    /**
     * Trưởng khoa xem lịch làm việc của các Bác sĩ cùng khoa & danh sách phòng khám, ca khám thuộc khoa.
     * GET /bacsi/truong-khoa/lich-lam-viec?tu_ngay=...&den_ngay=...
     */
    public function chiefWorkSchedulesIndex(Request $request)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền quản lý lịch làm việc của khoa'], 403);
        }

        $tuNgay = $request->query('tu_ngay') ?: today()->toDateString();
        $denNgay = $request->query('den_ngay') ?: today()->addDays(13)->toDateString();

        $deptDoctors = DB::table('bacsi as bs')
            ->join('taikhoan as tk', 'bs.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->where('bs.MaKhoa', $doc->MaKhoa)
            ->orderByDesc('bs.la_truong_khoa')
            ->orderBy('bs.ten')
            ->select(
                'bs.MaBacSi',
                'bs.MaTaiKhoan',
                'bs.la_truong_khoa',
                'bs.BangCap',
                'tk.sdt',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as HoTen")
            )
            ->get();

        $docIds = $deptDoctors->pluck('MaBacSi')->all();

        $schedules = empty($docIds) ? collect() : DB::table('lichlamviec as llv')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->whereIn('llv.MaBacSi', $docIds)
            ->whereBetween('llv.Ngay', [$tuNgay, $denNgay])
            ->orderBy('llv.Ngay')
            ->orderBy('llv.MaCa')
            ->select(
                'llv.*',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'pk.TenPhong',
                DB::raw("(SELECT COUNT(*) FROM lichkham lk WHERE lk.MaLichLamViec = llv.MaLichLamViec AND lk.deleted_at IS NULL AND lk.TrangThai NOT IN ('cancelled','huy')) as booked_count")
            )
            ->get();

        $rooms = DB::table('phongkham')
            ->where('MaKhoa', $doc->MaKhoa)
            ->orderBy('TenPhong')
            ->get(['MaPhong', 'TenPhong', 'Khu']);

        if ($rooms->isEmpty()) {
            $rooms = DB::table('phongkham')->orderBy('MaPhong')->limit(10)->get(['MaPhong', 'TenPhong', 'Khu']);
        }

        $shifts = DB::table('cakham')->where('TrangThai', 'active')->orderBy('MaCa')->get(['MaCa', 'TenCa', 'GioBatDau', 'GioKetThuc', 'SoLuongToiDa']);
        $holidays = DB::table('ngay_nghi_le')
            ->whereBetween('ngay', [$tuNgay, $denNgay])
            ->get(['ngay', 'ten_ngay_le']);

        return response()->json([
            'success' => true,
            'data' => [
                'tu_ngay' => $tuNgay,
                'den_ngay' => $denNgay,
                'doctors' => $deptDoctors,
                'rooms' => $rooms,
                'shifts' => $shifts,
                'holidays' => $holidays,
                'schedules' => $schedules,
            ],
        ]);
    }

    private function hasActiveRoomConflict(string $date, int $maCa, int $maPhong, ?int $excludeLlvId = null): bool
    {
        return DB::table('lichlamviec')
            ->whereDate('Ngay', $date)
            ->where('MaCa', $maCa)
            ->where('MaPhong', $maPhong)
            ->where(function ($q) {
                $q->whereNull('trang_thai')->orWhere('trang_thai', '!=', 'da_huy');
            })
            ->when($excludeLlvId, fn ($q) => $q->where('MaLichLamViec', '!=', $excludeLlvId))
            ->exists();
    }

    private function hasActiveDoctorConflict(int $maBacSi, string $date, int $maCa, ?int $excludeLlvId = null): bool
    {
        return DB::table('lichlamviec')
            ->where('MaBacSi', $maBacSi)
            ->whereDate('Ngay', $date)
            ->where('MaCa', $maCa)
            ->where(function ($q) {
                $q->whereNull('trang_thai')->orWhere('trang_thai', '!=', 'da_huy');
            })
            ->when($excludeLlvId, fn ($q) => $q->where('MaLichLamViec', '!=', $excludeLlvId))
            ->exists();
    }

    /**
     * Trưởng khoa xếp lịch làm việc trực tiếp cho bác sĩ cùng khoa.
     * POST /bacsi/truong-khoa/lich-lam-viec
     */
    public function chiefWorkScheduleStore(Request $request)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền xếp lịch làm việc của khoa'], 403);
        }

        $v = $request->validate([
            'MaBacSi' => 'required|integer|exists:bacsi,MaBacSi',
            'Ngay' => 'required|date',
            'MaCa' => 'required|integer|exists:cakham,MaCa',
            'MaPhong' => 'required|integer|exists:phongkham,MaPhong',
            'quota_online' => 'nullable|integer|min:1|max:60',
            'quota_quay' => 'nullable|integer|min:0|max:40',
            'ghi_chu' => 'nullable|string|max:255',
        ]);

        $sameDept = DB::table('bacsi')
            ->where('MaBacSi', $v['MaBacSi'])
            ->where('MaKhoa', $doc->MaKhoa)
            ->exists();
        if (!$sameDept) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ này không thuộc khoa bạn quản lý'], 403);
        }

        $exists = DB::table('lichlamviec')
            ->where('MaBacSi', $v['MaBacSi'])
            ->whereDate('Ngay', $v['Ngay'])
            ->where('MaCa', $v['MaCa'])
            ->first();

        if ($this->hasActiveRoomConflict((string) $v['Ngay'], (int) $v['MaCa'], (int) $v['MaPhong'], $exists?->MaLichLamViec)) {
            return response()->json(['success' => false, 'message' => 'Phòng khám đã có bác sĩ khác trực trong ca này'], 422);
        }

        if ($exists) {
            DB::table('lichlamviec')->where('MaLichLamViec', $exists->MaLichLamViec)->update([
                'MaPhong' => $v['MaPhong'],
                'quota_online' => $v['quota_online'] ?? 20,
                'quota_quay' => $v['quota_quay'] ?? 8,
                'ghi_chu' => $v['ghi_chu'] ?? null,
                'trang_thai' => 'hoat_dong',
            ]);
            return response()->json(['success' => true, 'message' => 'Đã cập nhật lịch làm việc thành công']);
        }

        $id = DB::table('lichlamviec')->insertGetId([
            'MaBacSi' => $v['MaBacSi'],
            'Ngay' => $v['Ngay'],
            'MaCa' => $v['MaCa'],
            'MaPhong' => $v['MaPhong'],
            'trang_thai' => 'hoat_dong',
            'ghi_chu' => $v['ghi_chu'] ?? null,
            'quota_online' => $v['quota_online'] ?? 20,
            'quota_quay' => $v['quota_quay'] ?? 8,
            'la_truc_le' => 0,
        ]);

        $slotsCreated = \App\Services\SlotService::generateForSchedule((int) $id, $v['quota_online'] ?? null);

        return response()->json([
            'success' => true,
            'message' => "Đã xếp lịch làm việc cho bác sĩ thành công (sinh {$slotsCreated} slot)",
            'data' => ['id' => $id, 'slots_created' => $slotsCreated],
        ], 201);
    }

    /**
     * Trưởng khoa xóa 1 lịch làm việc chưa có bệnh nhân đặt của bác sĩ cùng khoa.
     * DELETE /bacsi/truong-khoa/lich-lam-viec/{id}
     */
    public function chiefWorkScheduleDestroy(Request $request, int $id)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền xóa lịch làm việc của khoa'], 403);
        }

        $row = DB::table('lichlamviec as llv')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->where('llv.MaLichLamViec', $id)
            ->where('bs.MaKhoa', $doc->MaKhoa)
            ->first(['llv.MaLichLamViec', 'llv.MaBacSi', 'llv.Ngay', 'llv.MaCa']);

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch làm việc thuộc khoa bạn'], 404);
        }

        if ((int) $row->MaBacSi === (int) $v['MaBacSi']) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ thay thế trùng với bác sĩ hiện tại'], 422);
        }

        if ($this->hasActiveDoctorConflict((int) $v['MaBacSi'], substr((string) $row->Ngay, 0, 10), (int) $row->MaCa, $id)) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ thay thế đã có lịch ở phòng khác trong ca này'], 422);
        }

        $booked = DB::table('lichkham')
            ->where('MaLichLamViec', $id)
            ->whereNull('deleted_at')
            ->whereNotIn('TrangThai', ['cancelled', 'huy'])
            ->count();
        if ($booked > 0) {
            return response()->json(['success' => false, 'message' => "Không thể xóa vì đã có {$booked} bệnh nhân đặt lịch trong ca này"], 422);
        }

        DB::table('lichlamviec')->where('MaLichLamViec', $id)->delete();
        return response()->json(['success' => true, 'message' => 'Đã xóa lịch làm việc']);
    }

    /**
     * Admin phân công Y tá vào Khu điều trị / Khoa.
     * PATCH /admin/y-ta/{maTaiKhoan}/phan-khu
     */
    public function adminAssignNurseZone(Request $request, int $maTaiKhoan)
    {
        $v = $request->validate([
            'MaKhu' => 'required|integer|exists:khu_dieu_tri,id',
            'ho_ten' => 'nullable|string|max:120',
        ]);

        $zone = DB::table('khu_dieu_tri')->where('id', $v['MaKhu'])->first();
        $upd = [
            'MaKhu' => $zone->id,
            'MaKhoa' => $zone->MaKhoa,
        ];
        if (!empty($v['ho_ten'])) {
            $upd['ho_ten'] = trim($v['ho_ten']);
        }

        $affected = DB::table('taikhoan')
            ->where('MaTaiKhoan', $maTaiKhoan)
            ->where('VaiTro', 'yta')
            ->update($upd);

        if (!$affected) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy tài khoản Y tá'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => "Đã phân công Y tá về {$zone->ten_khu}",
        ]);
    }

    /**
     * Y tá xem thông tin Khu & Khoa được phân công + Trưởng khoa phụ trách + đồng nghiệp cùng khu.
     * GET /yta/thong-tin-khu
     */
    public function nurseMyZoneInfo(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $me = DB::table('taikhoan as tk')
            ->leftJoin('khu_dieu_tri as kz', 'tk.MaKhu', '=', 'kz.id')
            ->leftJoin('khoa as k', DB::raw('COALESCE(tk.MaKhoa, kz.MaKhoa)'), '=', 'k.MaKhoa')
            ->leftJoin('bacsi as chief', 'kz.truong_khoa_id', '=', 'chief.MaBacSi')
            ->leftJoin('taikhoan as chief_tk', 'chief.MaTaiKhoan', '=', 'chief_tk.MaTaiKhoan')
            ->where('tk.MaTaiKhoan', $account->MaTaiKhoan)
            ->select(
                'tk.MaTaiKhoan',
                DB::raw("COALESCE(NULLIF(tk.ho_ten, ''), tk.email) as HoTen"),
                'tk.email',
                'tk.sdt',
                'tk.MaKhu',
                DB::raw('COALESCE(tk.MaKhoa, kz.MaKhoa) as MaKhoa'),
                'kz.ten_khu',
                'kz.tang',
                'k.TenKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(chief.ho,''), ' ', COALESCE(chief.ten,''))) as TenTruongKhoa"),
                'chief_tk.sdt as SdtTruongKhoa'
            )
            ->first();

        $colleagues = ($me && $me->MaKhu)
            ? DB::table('taikhoan')
                ->where('VaiTro', 'yta')
                ->where('MaKhu', $me->MaKhu)
                ->orderBy('ho_ten')
                ->select('MaTaiKhoan', DB::raw("COALESCE(NULLIF(ho_ten, ''), email) as HoTen"), 'sdt', 'email')
                ->get()
            : collect();

        return response()->json([
            'success' => true,
            'data' => [
                'profile' => $me,
                'colleagues' => $colleagues,
            ],
        ]);
    }

    /**
     * Trưởng khoa xếp lịch làm việc nhiều ngày (Bulk) cho bác sĩ cùng khoa (tự né ngày lễ).
     * POST /bacsi/truong-khoa/lich-lam-viec/tao-nhanh
     */
    public function chiefWorkScheduleBulk(Request $request)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền xếp lịch của khoa'], 403);
        }

        $v = $request->validate([
            'MaBacSi' => 'required|integer|exists:bacsi,MaBacSi',
            'MaPhong' => 'required|integer|exists:phongkham,MaPhong',
            'tu_ngay' => 'required|date',
            'den_ngay' => 'required|date|after_or_equal:tu_ngay',
            'thu' => 'required|array|min:1',
            'thu.*' => 'integer|min:1|max:7',
            'ca_ids' => 'required|array|min:1',
            'ca_ids.*' => 'integer|exists:cakham,MaCa',
        ]);

        $sameDept = DB::table('bacsi')->where('MaBacSi', $v['MaBacSi'])->where('MaKhoa', $doc->MaKhoa)->exists();
        if (!$sameDept) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ được chọn không thuộc khoa bạn quản lý'], 403);
        }

        $start = \Carbon\Carbon::parse($v['tu_ngay'])->startOfDay();
        $end = \Carbon\Carbon::parse($v['den_ngay'])->startOfDay();
        if ($start->diffInDays($end) > 60) {
            return response()->json(['success' => false, 'message' => 'Chỉ hỗ trợ xếp nhanh tối đa 60 ngày mỗi lần'], 422);
        }

        $holidays = DB::table('ngay_nghi_le')
            ->whereBetween('ngay', [$start->toDateString(), $end->toDateString()])
            ->pluck('ngay')
            ->all();

        $daysWanted = array_map('intval', $v['thu']);
        $caIds = array_values(array_unique(array_map('intval', $v['ca_ids'])));
        $created = 0;
        $skipped = 0;

        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $dateStr = $cursor->toDateString();
            if (in_array($cursor->dayOfWeekIso, $daysWanted, true) && !in_array($dateStr, $holidays, true)) {
                foreach ($caIds as $maCa) {
                    if ($this->hasActiveDoctorConflict((int) $v['MaBacSi'], $dateStr, (int) $maCa) || $this->hasActiveRoomConflict($dateStr, (int) $maCa, (int) $v['MaPhong'])) {
                        $skipped++;
                        continue;
                    }
                    $newId = DB::table('lichlamviec')->insertGetId([
                        'MaBacSi' => $v['MaBacSi'],
                        'Ngay' => $dateStr,
                        'MaCa' => $maCa,
                        'MaPhong' => $v['MaPhong'],
                        'trang_thai' => 'hoat_dong',
                        'quota_online' => 20,
                        'quota_quay' => 8,
                        'la_truc_le' => 0,
                    ]);
                    \App\Services\SlotService::generateForSchedule((int) $newId);
                    $created++;
                }
            }
            $cursor->addDay();
        }

        return response()->json([
            'success' => true,
            'message' => "Đã xếp nhanh {$created} ca làm việc" . ($skipped > 0 ? " (bỏ qua {$skipped} ca đã có sẵn)" : ''),
        ]);
    }

    /**
     * Trưởng khoa sao chép lịch làm việc từ tuần trước sang tuần đang chọn cho toàn bộ bác sĩ cùng khoa.
     * POST /bacsi/truong-khoa/lich-lam-viec/sao-chep-tuan
     */
    public function chiefWorkScheduleCopyWeek(Request $request)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền sao chép lịch khoa'], 403);
        }

        $v = $request->validate([
            'target_start' => 'required|date',
        ]);

        $targetStart = \Carbon\Carbon::parse($v['target_start'])->startOfDay();
        $sourceStart = $targetStart->copy()->subDays(7);
        $sourceEnd = $sourceStart->copy()->addDays(6);
        $targetEnd = $targetStart->copy()->addDays(6);

        $docIds = DB::table('bacsi')->where('MaKhoa', $doc->MaKhoa)->pluck('MaBacSi')->all();
        if (empty($docIds)) {
            return response()->json(['success' => false, 'message' => 'Khoa chưa có bác sĩ nào'], 422);
        }

        $sourceRows = DB::table('lichlamviec')
            ->whereIn('MaBacSi', $docIds)
            ->whereBetween('Ngay', [$sourceStart->toDateString(), $sourceEnd->toDateString()])
            ->where('trang_thai', '!=', 'da_huy')
            ->get();

        if ($sourceRows->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Tuần trước không có lịch làm việc nào của khoa để sao chép'], 422);
        }

        $holidays = DB::table('ngay_nghi_le')
            ->whereBetween('ngay', [$targetStart->toDateString(), $targetEnd->toDateString()])
            ->pluck('ngay')
            ->all();

        $created = 0;
        foreach ($sourceRows as $row) {
            $newDate = \Carbon\Carbon::parse($row->Ngay)->addDays(7)->toDateString();
            if (in_array($newDate, $holidays, true)) {
                continue;
            }
            if ($this->hasActiveDoctorConflict((int) $row->MaBacSi, $newDate, (int) $row->MaCa) || $this->hasActiveRoomConflict($newDate, (int) $row->MaCa, (int) $row->MaPhong)) {
                continue;
            }
            $newId = DB::table('lichlamviec')->insertGetId([
                'MaBacSi' => $row->MaBacSi,
                'Ngay' => $newDate,
                'MaCa' => $row->MaCa,
                'MaPhong' => $row->MaPhong,
                'trang_thai' => 'hoat_dong',
                'ghi_chu' => $row->ghi_chu,
                'quota_online' => $row->quota_online ?? 20,
                'quota_quay' => $row->quota_quay ?? 8,
                'la_truc_le' => 0,
            ]);
            \App\Services\SlotService::generateForSchedule((int) $newId);
            $created++;
        }

        return response()->json([
            'success' => true,
            'message' => "Đã sao chép {$created} ca làm việc từ tuần trước sang tuần {$targetStart->format('d/m')} – {$targetEnd->format('d/m')}",
        ]);
    }

    /**
     * Trưởng khoa đổi bác sĩ thay thế trong cùng khoa (giữ nguyên toàn bộ lịch hẹn BN).
     * PATCH /bacsi/truong-khoa/lich-lam-viec/{id}/doi-bac-si
     */
    public function chiefWorkScheduleSwapDoctor(Request $request, int $id)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền đổi bác sĩ'], 403);
        }

        $v = $request->validate([
            'MaBacSi' => 'required|integer|exists:bacsi,MaBacSi',
            'ghi_chu' => 'nullable|string|max:255',
        ]);

        $sameDept = DB::table('bacsi')->where('MaBacSi', $v['MaBacSi'])->where('MaKhoa', $doc->MaKhoa)->exists();
        if (!$sameDept) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ thay thế phải thuộc cùng khoa'], 403);
        }

        $row = DB::table('lichlamviec as llv')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->where('llv.MaLichLamViec', $id)
            ->where('bs.MaKhoa', $doc->MaKhoa)
            ->first(['llv.MaLichLamViec', 'llv.MaBacSi', 'llv.Ngay', 'llv.MaCa']);

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch làm việc thuộc khoa bạn'], 404);
        }

        if ((int) $row->MaBacSi === (int) $v['MaBacSi']) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ thay thế trùng với bác sĩ hiện tại'], 422);
        }

        if ($this->hasActiveDoctorConflict((int) $v['MaBacSi'], substr((string) $row->Ngay, 0, 10), (int) $row->MaCa, $id)) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ thay thế đã có lịch ở phòng khác trong ca này'], 422);
        }

        DB::table('lichlamviec')->where('MaLichLamViec', $id)->update([
            'MaBacSi' => $v['MaBacSi'],
            'ghi_chu' => $v['ghi_chu'] ?? 'Trưởng khoa điều chuyển bác sĩ',
        ]);

        $notified = \App\Services\NotificationService::notifyDoctorSwapped($id, (int) $v['MaBacSi'], $v['ghi_chu'] ?? null);

        return response()->json(['success' => true, 'message' => "Đã đổi bác sĩ khám thay thế và thông báo tới {$notified} bệnh nhân"]);
    }

    /**
     * Trưởng khoa khóa / tạm ngưng 1 ca làm việc thuộc khoa.
     * POST /bacsi/truong-khoa/lich-lam-viec/{id}/block
     */
    public function chiefWorkScheduleBlock(Request $request, int $id)
    {
        $doc = $this->currentDoctor($request);
        if (!$doc || !(bool) ($doc->la_truong_khoa ?? false) || !$doc->MaKhoa) {
            return response()->json(['success' => false, 'message' => 'Chỉ Trưởng khoa mới có quyền khóa ca làm việc'], 403);
        }

        $row = DB::table('lichlamviec as llv')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->where('llv.MaLichLamViec', $id)
            ->where('bs.MaKhoa', $doc->MaKhoa)
            ->first(['llv.MaLichLamViec', 'llv.MaBacSi', 'llv.Ngay', 'llv.MaCa']);

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch làm việc thuộc khoa bạn'], 404);
        }

        if ((int) $row->MaBacSi === (int) $v['MaBacSi']) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ thay thế trùng với bác sĩ hiện tại'], 422);
        }

        if ($this->hasActiveDoctorConflict((int) $v['MaBacSi'], substr((string) $row->Ngay, 0, 10), (int) $row->MaCa, $id)) {
            return response()->json(['success' => false, 'message' => 'Bác sĩ thay thế đã có lịch ở phòng khác trong ca này'], 422);
        }

        DB::table('lichlamviec')->where('MaLichLamViec', $id)->update([
            'trang_thai' => 'da_huy',
            'ghi_chu' => $request->input('ghi_chu', 'Trưởng khoa khóa ca'),
        ]);

        return response()->json(['success' => true, 'message' => 'Đã khóa ca làm việc thành công']);
    }

    /**
     * Admin tra cứu & đánh giá hiệu suất, chấm công, số giờ làm và đánh giá bệnh nhân của từng Bác sĩ.
     * GET /admin/bac-si-hieu-suat?q=...&ma_khoa=...
     */
    public function adminDoctorsPerformanceIndex(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $maKhoa = $request->query('ma_khoa');
        $monthStart = today()->startOfMonth()->toDateString();

        $docsQ = DB::table('bacsi as bs')
            ->join('taikhoan as tk', 'bs.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->select(
                'bs.MaBacSi',
                'bs.MaTaiKhoan',
                'bs.MaKhoa',
                'bs.la_truong_khoa',
                'bs.BangCap',
                'bs.ChuyenKhoa',
                'tk.email',
                'tk.sdt',
                'k.TenKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as HoTen")
            )
            ->orderBy('k.TenKhoa')
            ->orderByDesc('bs.la_truong_khoa')
            ->orderBy('bs.ten');

        if (!empty($maKhoa)) {
            $docsQ->where('bs.MaKhoa', (int) $maKhoa);
        }

        $docs = $docsQ->get();
        if ($q !== '') {
            $qLow = mb_strtolower($q);
            $docs = $docs->filter(function ($d) use ($qLow) {
                $hay = mb_strtolower(($d->HoTen ?? '') . ' ' . ($d->TenKhoa ?? '') . ' ' . ($d->ChuyenKhoa ?? '') . ' ' . ($d->sdt ?? '') . ' ' . ($d->email ?? ''));
                return str_contains($hay, $qLow);
            })->values();
        }

        $docIds = $docs->pluck('MaBacSi')->all();
        $accIds = $docs->pluck('MaTaiKhoan')->all();

        $visitsMonth = empty($docIds) ? collect() : DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->whereIn('llv.MaBacSi', $docIds)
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

        $visitsAllDone = empty($docIds) ? collect() : DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->whereIn('llv.MaBacSi', $docIds)
            ->whereNull('lk.deleted_at')
            ->where('lk.TrangThai', 'completed')
            ->groupBy('llv.MaBacSi')
            ->select('llv.MaBacSi', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'MaBacSi');

        $reviewsAgg = empty($docIds) ? collect() : DB::table('danh_gia_kham')
            ->whereIn('MaBacSi', $docIds)
            ->groupBy('MaBacSi')
            ->select(
                'MaBacSi',
                DB::raw('AVG(so_sao) as avg_stars'),
                DB::raw('COUNT(*) as total_reviews'),
                DB::raw('SUM(CASE WHEN so_sao <= 3 THEN 1 ELSE 0 END) as low_reviews')
            )
            ->get()
            ->keyBy('MaBacSi');

        $attRows = empty($accIds) ? collect() : DB::table('cham_cong_nhan_vien')
            ->whereIn('MaTaiKhoan', $accIds)
            ->whereDate('ngay', '>=', $monthStart)
            ->get(['MaTaiKhoan', 'gio_checkin', 'gio_checkout', 'trang_thai', 'trang_thai_duyet'])
            ->groupBy('MaTaiKhoan');

        $dutyCounts = empty($accIds) ? collect() : DB::table('phan_cong_truc')
            ->whereIn('MaTaiKhoan', $accIds)
            ->whereDate('ngay', '>=', $monthStart)
            ->groupBy('MaTaiKhoan')
            ->select('MaTaiKhoan', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'MaTaiKhoan');

        $rows = $docs->map(function ($d) use ($visitsMonth, $visitsAllDone, $reviewsAgg, $attRows, $dutyCounts) {
            $vm = $visitsMonth->get($d->MaBacSi);
            $rv = $reviewsAgg->get($d->MaBacSi);
            $atts = $attRows->get($d->MaTaiKhoan, collect());

            $totM = (int) ($vm->total ?? 0);
            $compM = (int) ($vm->completed ?? 0);
            $rateM = $totM > 0 ? round(($compM / $totM) * 100, 1) : 0;

            $totalHours = 0.0;
            foreach ($atts as $a) {
                if ($a->gio_checkin && $a->gio_checkout) {
                    try {
                        $t1 = \Carbon\Carbon::parse($a->gio_checkin);
                        $t2 = \Carbon\Carbon::parse($a->gio_checkout);
                        $totalHours += max(0, $t1->diffInMinutes($t2)) / 60.0;
                    } catch (\Throwable $e) {
                    }
                }
            }

            $avgStars = ($rv && $rv->avg_stars) ? round((float) $rv->avg_stars, 2) : 0;
            $totalReviews = (int) ($rv->total_reviews ?? 0);
            $lowReviews = (int) ($rv->low_reviews ?? 0);
            $attLate = $atts->where('trang_thai', 'di_muon')->count();

            $evalStatus = 'dat_chuan';
            if (($totalReviews > 0 && $avgStars < 4.0) || $lowReviews >= 2 || $attLate >= 3) {
                $evalStatus = 'can_chu_y';
            } elseif ($avgStars >= 4.7 && $compM >= 5 && $attLate === 0) {
                $evalStatus = 'xuat_sac';
            }

            return [
                'MaBacSi' => $d->MaBacSi,
                'MaTaiKhoan' => $d->MaTaiKhoan,
                'HoTen' => $d->HoTen,
                'BangCap' => $d->BangCap,
                'TenKhoa' => $d->TenKhoa,
                'ChuyenKhoa' => $d->ChuyenKhoa,
                'la_truong_khoa' => (bool) $d->la_truong_khoa,
                'sdt' => $d->sdt,
                'email' => $d->email,
                'month_total' => $totM,
                'month_completed' => $compM,
                'month_rate' => $rateM,
                'total_completed' => (int) ($visitsAllDone[$d->MaBacSi] ?? 0),
                'avg_stars' => $avgStars,
                'total_reviews' => $totalReviews,
                'low_reviews' => $lowReviews,
                'att_count' => $atts->count(),
                'att_approved' => $atts->where('trang_thai_duyet', 'da_duyet')->count(),
                'att_pending' => $atts->filter(fn ($a) => ($a->trang_thai_duyet ?? 'cho_duyet') === 'cho_duyet')->count(),
                'att_late' => $attLate,
                'total_hours' => round($totalHours, 1),
                'duty_shifts_month' => (int) ($dutyCounts[$d->MaTaiKhoan] ?? 0),
                'eval_status' => $evalStatus,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    /**
     * Admin xem chi tiết hiệu suất, lịch sử chấm công (số giờ, Trưởng khoa duyệt), lịch làm việc & đánh giá BN của 1 Bác sĩ.
     * GET /admin/bac-si/{maBacSi}/hieu-suat
     */
    public function adminDoctorPerformanceDetail(Request $request, int $maBacSi)
    {
        $doc = DB::table('bacsi as bs')
            ->join('taikhoan as tk', 'bs.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->where('bs.MaBacSi', $maBacSi)
            ->select(
                'bs.*',
                'tk.email',
                'tk.sdt',
                'k.TenKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as HoTen")
            )
            ->first();

        if (!$doc) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy bác sĩ'], 404);
        }

        $attendance = DB::table('cham_cong_nhan_vien as cc')
            ->leftJoin('taikhoan as app', 'cc.duyet_boi', '=', 'app.MaTaiKhoan')
            ->where('cc.MaTaiKhoan', $doc->MaTaiKhoan)
            ->orderByDesc('cc.ngay')
            ->limit(30)
            ->select('cc.*', 'app.email as nguoi_duyet_email')
            ->get()
            ->map(function ($a) {
                $hrs = null;
                if ($a->gio_checkin && $a->gio_checkout) {
                    try {
                        $hrs = round(max(0, \Carbon\Carbon::parse($a->gio_checkin)->diffInMinutes(\Carbon\Carbon::parse($a->gio_checkout))) / 60, 2);
                    } catch (\Throwable $e) {
                    }
                }
                $a->so_gio_lam = $hrs;
                return $a;
            });

        $reviews = DB::table('danh_gia_kham as dg')
            ->join('benhnhan as bn', 'dg.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->where('dg.MaBacSi', $doc->MaBacSi)
            ->orderByDesc('dg.id')
            ->limit(20)
            ->select(
                'dg.id',
                'dg.MaLichKham',
                'dg.so_sao',
                'dg.nhan_xet',
                'dg.created_at',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
            )
            ->get();

        $schedules = DB::table('lichlamviec as llv')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('llv.MaBacSi', $doc->MaBacSi)
            ->whereDate('llv.Ngay', '>=', today()->subDays(3)->toDateString())
            ->orderBy('llv.Ngay')
            ->orderBy('llv.MaCa')
            ->limit(20)
            ->select('llv.Ngay', 'llv.trang_thai', 'ck.TenCa', 'ck.GioBatDau', 'ck.GioKetThuc', 'pk.TenPhong')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'doctor' => $doc,
                'attendance' => $attendance,
                'reviews' => $reviews,
                'schedules' => $schedules,
            ],
        ]);
    }
}
