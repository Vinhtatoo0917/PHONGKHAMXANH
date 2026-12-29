<?php

namespace App\Http\Controllers\bacsi;

use App\Http\Controllers\Controller;
use App\Models\LichKham;
use App\Models\LichLamViec;
use App\Models\Benh;
use App\Models\KetLuanKham;
use App\Models\DonThuoc;
use App\Models\CtDonThuoc;
use App\Models\Thuoc;
use App\Models\PhieuChiDinh;
use App\Models\ChiTietPhieuChiDinh;
use App\Models\BacSi;
use App\Models\DichVu;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class LichKhamController extends Controller
{
    private function currentAccount(Request $request)
    {
        $token = $request->bearerToken();
        if (!$token) return null;

        return \App\Services\TokenSecurityService::findAccountByAccessToken($token);
    }

    private function currentDoctorId(Request $request): ?int
    {
        $account = $this->currentAccount($request);
        if (!$account) return null;

        return DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->value('MaBacSi');
    }

    public function index(Request $request)
    {
        try {
            \App\Services\AppointmentOverdueService::syncIfDue();
            $maBacSi = $this->currentDoctorId($request);
            if (!$maBacSi) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay thong tin bac si'], 401);
            }

            $validated = $request->validate([
                'ngay_bat_dau' => 'nullable|date',
                'ngay_ket_thuc' => 'nullable|date',
            ]);

            $doctorInfo = DB::table('bacsi as b')
                ->leftJoin('khoa as k', 'b.MaKhoa', '=', 'k.MaKhoa')
                ->leftJoin('khu_dieu_tri as khu', 'b.MaKhoa', '=', 'khu.MaKhoa')
                ->where('b.MaBacSi', $maBacSi)
                ->select(
                    'b.MaBacSi',
                    DB::raw("TRIM(CONCAT(COALESCE(b.ho,''), ' ', COALESCE(b.ten,''))) as HoTen"),
                    'b.ChuyenKhoa',
                    'b.BangCap',
                    'b.MaKhoa',
                    'k.TenKhoa',
                    'khu.ten_khu as KhuDieuTri',
                    'khu.tang as TangKhu'
                )
                ->first();

            $query = LichLamViec::where('MaBacSi', $maBacSi)
                ->with(['caKham', 'phongKham.khoa', 'lichKham' => function($q) {
                    $q->whereIn('TrangThai', ['pending', 'confirmed', 'examining', 'cho_ket_qua_xn', 'completed', 'no-show', 'vang_mat']);
                }, 'lichKham.benhNhan.taiKhoan', 'lichKham.chiTietLichKham.dichVu', 'lichKham.ketLuanKham.benh', 'lichKham.donThuoc.chiTiet.thuoc', 'lichKham.phieuChiDinh.bacSi', 'lichKham.phieuChiDinh.chiTiet.dichVu.khoa']);

            if (!empty($validated['ngay_bat_dau'])) {
                $query->where('Ngay', '>=', $validated['ngay_bat_dau']);
            }

            if (!empty($validated['ngay_ket_thuc'])) {
                $query->where('Ngay', '<=', $validated['ngay_ket_thuc']);
            }

            $schedules = $query->orderBy('Ngay', 'asc')
                ->get();

            $maLichKhamIds = $schedules->flatMap(function ($schedule) {
                return $schedule->lichKham->pluck('MaLichKham');
            })->unique()->values();

            $maBenhNhanIds = $schedules->flatMap(function ($schedule) {
                return $schedule->lichKham->pluck('MaBenhNhan');
            })->unique()->values();

            $sinhHieuMap = $maLichKhamIds->isEmpty()
                ? collect()
                : DB::table('sinh_hieu')
                    ->whereIn('MaLichKham', $maLichKhamIds)
                    ->get()
                    ->keyBy('MaLichKham');

            $soKhamMap = $maBenhNhanIds->isEmpty()
                ? collect()
                : DB::table('so_kham_benh')
                    ->whereIn('MaBenhNhan', $maBenhNhanIds)
                    ->get()
                    ->keyBy('MaBenhNhan');

            $schedules = $schedules->map(function ($schedule) use ($sinhHieuMap, $soKhamMap, $doctorInfo) {
                    return [
                        'MaLichLamViec' => $schedule->MaLichLamViec,
                        'Ngay' => $schedule->Ngay->format('Y-m-d'),
                        'TenCa' => $schedule->caKham?->TenCa,
                        'GioBatDau' => $schedule->caKham?->GioBatDau,
                        'GioKetThuc' => $schedule->caKham?->GioKetThuc,
                        'MaPhong' => $schedule->phongKham?->MaPhong,
                        'TenPhong' => $schedule->phongKham?->TenPhong,
                        'KhuPhong' => $schedule->phongKham?->Khu,
                        'TenKhoaPhong' => $schedule->phongKham?->khoa?->TenKhoa ?? $doctorInfo?->TenKhoa,
                        'LichKham' => $schedule->lichKham->map(function ($lich) use ($sinhHieuMap, $soKhamMap) {
                            $sh = $sinhHieuMap->get($lich->MaLichKham);
                            $skb = $soKhamMap->get($lich->MaBenhNhan);
                            $bn = $lich->benhNhan;
                            $tuoi = ($bn && $bn->ngaysinh) ? Carbon::parse($bn->ngaysinh)->age : null;
                            $dichVuList = $lich->chiTietLichKham->map(fn($ct) => $ct->dichVu?->TenDichVu)->filter()->values()->all();
                            return [
                                'MaLichKham' => $lich->MaLichKham,
                                'MaBenhNhan' => $lich->MaBenhNhan,
                                'ma_so_kham' => $skb->ma_so_kham ?? null,
                                'nhom_mau' => $skb->nhom_mau ?? null,
                                'tien_su_benh' => $skb->tien_su_benh ?? null,
                                'tien_su_di_ung' => $skb->tien_su_di_ung ?? null,
                                'SoThuTu' => $lich->SoThuTu,
                                'TenBenhNhan' => $bn ? trim($bn->ho . ' ' . $bn->ten) : 'N/A',
                                'GioiTinh' => $bn->gioitinh ?? null,
                                'NgaySinh' => $bn->ngaysinh ?? null,
                                'Tuoi' => $tuoi,
                                'Sdt' => $bn?->taiKhoan?->sdt ?? $bn->sdt_lien_he ?? null,
                                'CCCD' => $bn->cccd ?? null,
                                'BHYT' => $bn->BHYT ?? null,
                                'DiaChi' => $bn->diachi ?? null,
                                'la_uu_tien' => (bool) ($lich->la_uu_tien ?? false),
                                'doi_tuong_uu_tien' => $lich->doi_tuong_uu_tien ?? null,
                                'den_tre' => (bool) ($lich->den_tre ?? false),
                                'loai_kham' => $lich->loai_kham ?? null,
                                'hinh_thuc_kham' => $lich->hinh_thuc_kham ?? null,
                                'ly_do_kham' => $lich->ly_do_kham ?? $sh?->ly_do_kham ?? null,
                                'DichVuKham' => $dichVuList,
                                'TrangThai' => $lich->TrangThai,
                                'ThoiDiemCheckIn' => $lich->ThoiDiemCheckIn,
                                'SinhHieu' => $sh ? [
                                    'id' => $sh->id,
                                    'nhiet_do' => $sh->nhiet_do,
                                    'huyet_ap_tam_thu' => $sh->huyet_ap_tam_thu,
                                    'huyet_ap_tam_truong' => $sh->huyet_ap_tam_truong,
                                    'nhip_tim' => $sh->nhip_tim,
                                    'nhip_tho' => $sh->nhip_tho,
                                    'spo2' => $sh->spo2,
                                    'can_nang' => $sh->can_nang,
                                    'chieu_cao' => $sh->chieu_cao,
                                    'bmi' => $sh->bmi,
                                    'di_ung' => $sh->di_ung,
                                    'ly_do_kham' => $sh->ly_do_kham,
                                    'thoi_diem_do' => $sh->thoi_diem_do,
                                ] : null,
                                'KetLuan' => $lich->ketLuanKham,
                                'DonThuoc' => $lich->donThuoc ? [
                                    'MaDonThuoc' => $lich->donThuoc->MaDonThuoc,
                                    'ChiTiet' => $lich->donThuoc->chiTiet->map(function($ct) {
                                        return [
                                            'MaThuoc' => $ct->MaThuoc,
                                            'TenThuoc' => $ct->thuoc?->TenThuoc,
                                            'HamLuong' => $ct->thuoc?->HamLuong,
                                            'DonViTinh' => $ct->thuoc?->DonViTinh,
                                            'SoLuong' => $ct->SoLuong,
                                            'LieuDung' => $ct->LieuDung,
                                        ];
                                    })
                                ] : null,
                                'PhieuChiDinh' => $lich->phieuChiDinh->map(function ($phieu) {
                                    return [
                                        'MaPhieu' => $phieu->MaPhieu,
                                        'TrangThai' => $phieu->TrangThai,
                                        'GhiChu' => $phieu->GhiChu,
                                        'NgayChiDinh' => $phieu->NgayChiDinh,
                                        'muc_uu_tien' => $phieu->muc_uu_tien ?? 'thuong',
                                        'nguon_yeu_cau' => $phieu->nguon_yeu_cau ?? 'bac_si',
                                        'la_gia_tri_nguy_hiem' => (bool) ($phieu->la_gia_tri_nguy_hiem ?? false),
                                        'BacSiThucHien' => $phieu->bacSi ? trim($phieu->bacSi->ho . ' ' . $phieu->bacSi->ten) : null,
                                        'ChiTiet' => $phieu->chiTiet->map(function ($ct) {
                                            return [
                                                'MaChiTietPhieu' => $ct->MaChiTietPhieu,
                                                'TenDichVu' => $ct->dichVu?->TenDichVu,
                                                'TenKhoa' => $ct->dichVu?->khoa?->TenKhoa,
                                                'don_vi_ket_qua' => $ct->dichVu?->don_vi_ket_qua,
                                                'gia_tri_tham_chieu_min' => $ct->dichVu?->gia_tri_tham_chieu_min,
                                                'gia_tri_tham_chieu_max' => $ct->dichVu?->gia_tri_tham_chieu_max,
                                                'Gia' => $ct->dichVu?->Gia,
                                                'TrangThai' => $ct->TrangThai,
                                                'ma_mau' => $ct->ma_mau,
                                                'loai_benh_pham' => $ct->loai_benh_pham,
                                                'may_xet_nghiem' => $ct->may_xet_nghiem,
                                                'ly_do_tu_choi_mau' => $ct->ly_do_tu_choi_mau,
                                                'KetQua' => $ct->KetQua,
                                                'ChiSo' => $ct->ChiSo,
                                                'FileKetQua' => $ct->FileKetQua,
                                                'NgayCoKetQua' => $ct->NgayCoKetQua,
                                                'la_gia_tri_nguy_hiem' => (bool) ($ct->la_gia_tri_nguy_hiem ?? false),
                                                'danh_gia' => $ct->danh_gia,
                                                'nhan_xet_bs_cdha' => $ct->nhan_xet_bs_cdha,
                                                'muc_do_danh_gia' => $ct->muc_do_danh_gia,
                                                'danh_gia_bs' => $ct->danh_gia_bs,
                                            ];
                                        })
                                    ];
                                }),
                            ];
                        })->values(),
                    ];
                });

            return response()->json([
                'success' => true,
                'doctor_info' => $doctorInfo,
                'data' => $schedules,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateStatus(Request $request, $maLichKham)
    {
        try {
            $maBacSi = $this->currentDoctorId($request);
            if (!$maBacSi) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay thong tin bac si'], 401);
            }

            $validated = $request->validate([
                'trang_thai' => 'required|in:confirmed,completed,no-show',
            ]);

            $lichKham = LichKham::where('MaLichKham', $maLichKham)
                ->whereHas('lichLamViec', function($q) use ($maBacSi) {
                    $q->where('MaBacSi', $maBacSi);
                })
                ->firstOrFail();

            $lichKham->update(['TrangThai' => $validated['trang_thai']]);

            return response()->json([
                'success' => true,
                'message' => 'Cap nhat trang thai thanh cong',
                'trang_thai' => $validated['trang_thai']
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    public function getBenhList()
    {
        try {
            $list = Benh::all(['MaBenh', 'TenBenh']);
            return response()->json(['success' => true, 'data' => $list]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function searchPatients(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $gioiTinh = trim((string) $request->query('gioitinh', ''));
        $coBhyt = $request->query('co_bhyt', '');
        $coDiUng = $request->query('co_di_ung', '');
        $dangNoiTru = $request->query('dang_noi_tru', '');
        $nhomMau = trim((string) $request->query('nhom_mau', ''));

        $query = DB::table('benhnhan as bn')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->whereNull('bn.deleted_at')
            ->select(
                'bn.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as HoTen"),
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.cccd',
                'bn.BHYT',
                'bn.diachi',
                'bn.la_benh_nhan_chua_ro',
                'tk.email',
                DB::raw("COALESCE(tk.sdt, bn.sdt_lien_he) as sdt"),
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                'skb.tien_su_benh as benh_nen',
                'skb.nguoi_lien_he_khan',
                'skb.sdt_khan_cap'
            );

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where(DB::raw("CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))"), 'like', "%{$q}%")
                    ->orWhere('tk.sdt', 'like', "%{$q}%")
                    ->orWhere('bn.sdt_lien_he', 'like', "%{$q}%")
                    ->orWhere('bn.cccd', 'like', "%{$q}%")
                    ->orWhere('bn.BHYT', 'like', "%{$q}%")
                    ->orWhere('bn.diachi', 'like', "%{$q}%")
                    ->orWhere('tk.email', 'like', "%{$q}%")
                    ->orWhere('skb.ma_so_kham', 'like', "%{$q}%")
                    ->orWhere('skb.nguoi_lien_he_khan', 'like', "%{$q}%")
                    ->orWhere('skb.sdt_khan_cap', 'like', "%{$q}%")
                    ->orWhere('bn.MaBenhNhan', $q);
            });
        }

        if ($gioiTinh !== '') {
            $query->where('bn.gioitinh', $gioiTinh);
        }
        if ($coBhyt === '1') {
            $query->whereNotNull('bn.BHYT')->where('bn.BHYT', '!=', '');
        } elseif ($coBhyt === '0') {
            $query->where(fn($w) => $w->whereNull('bn.BHYT')->orWhere('bn.BHYT', ''));
        }
        if ($nhomMau !== '') {
            $query->where('skb.nhom_mau', $nhomMau);
        }
        if ($coDiUng === '1') {
            $query->whereNotNull('skb.tien_su_di_ung')
                ->whereRaw("TRIM(LOWER(skb.tien_su_di_ung)) NOT IN ('', 'không', 'khong', 'không có', 'khong co', 'none', 'no', '-')");
        }
        if ($dangNoiTru === '1') {
            $query->whereExists(function ($ex) {
                $ex->select(DB::raw(1))
                    ->from('nhapvien as nv')
                    ->join('lichkham as lk_nv', 'nv.MaLichKham', '=', 'lk_nv.MaLichKham')
                    ->whereColumn('lk_nv.MaBenhNhan', 'bn.MaBenhNhan')
                    ->where('nv.TrangThai', 'dang_dieu_tri');
            });
        }

        $totalMatched = (clone $query)->count();
        $patients = $query->orderByDesc('bn.MaBenhNhan')->limit(40)->get();
        $bnIds = $patients->pluck('MaBenhNhan')->all();

        $visitCounts = empty($bnIds) ? collect() : DB::table('lichkham')
            ->whereIn('MaBenhNhan', $bnIds)
            ->whereNull('deleted_at')
            ->select('MaBenhNhan', DB::raw('COUNT(*) as cnt'))
            ->groupBy('MaBenhNhan')
            ->pluck('cnt', 'MaBenhNhan');

        $latestVisits = empty($bnIds) ? collect() : DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('ketluankham as kl', 'lk.MaLichKham', '=', 'kl.MaLichKham')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNull('lk.deleted_at')
            ->orderByDesc('llv.Ngay')
            ->orderByDesc('lk.MaLichKham')
            ->select(
                'lk.MaBenhNhan',
                'lk.MaLichKham',
                'llv.Ngay',
                'kl.ChanDoan',
                'kl.ma_icd10_chinh',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->get()
            ->unique('MaBenhNhan')
            ->keyBy('MaBenhNhan');

        $todayVisits = empty($bnIds) ? collect() : DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->where('llv.Ngay', now()->toDateString())
            ->whereNull('lk.deleted_at')
            ->orderByDesc('lk.MaLichKham')
            ->select('lk.MaBenhNhan', 'lk.MaLichKham', 'lk.SoThuTu', 'lk.TrangThai')
            ->get()
            ->unique('MaBenhNhan')
            ->keyBy('MaBenhNhan');

        $activeInpatients = empty($bnIds) ? collect() : DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->where('nv.TrangThai', 'dang_dieu_tri')
            ->select('lk.MaBenhNhan', 'nv.MaNhapVien', 'nv.MaGiuong', 'pb.TenPhong', 'k.TenKhoa')
            ->get()
            ->unique('MaBenhNhan')
            ->keyBy('MaBenhNhan');

        $rxCounts = empty($bnIds) ? collect() : DB::table('donthuoc as dt')
            ->join('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->select('lk.MaBenhNhan', DB::raw('COUNT(*) as cnt'))
            ->groupBy('lk.MaBenhNhan')
            ->pluck('cnt', 'MaBenhNhan');

        $clsCounts = empty($bnIds) ? collect() : DB::table('phieuchidinh as pc')
            ->join('lichkham as lk', 'pc.MaLichKham', '=', 'lk.MaLichKham')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->select('lk.MaBenhNhan', DB::raw('COUNT(*) as cnt'))
            ->groupBy('lk.MaBenhNhan')
            ->pluck('cnt', 'MaBenhNhan');

        $erCounts = empty($bnIds) ? collect() : DB::table('ho_so_cap_cuu')
            ->whereIn('MaBenhNhan', $bnIds)
            ->select('MaBenhNhan', DB::raw('COUNT(*) as cnt'))
            ->groupBy('MaBenhNhan')
            ->pluck('cnt', 'MaBenhNhan');

        $enriched = $patients->map(function ($p) use ($visitCounts, $latestVisits, $todayVisits, $activeInpatients, $rxCounts, $clsCounts, $erCounts) {
            $lv = $latestVisits->get($p->MaBenhNhan);
            $tv = $todayVisits->get($p->MaBenhNhan);
            $nv = $activeInpatients->get($p->MaBenhNhan);
            $p->tuoi = $p->ngaysinh ? Carbon::parse($p->ngaysinh)->age : null;
            $p->so_lan_kham = (int) ($visitCounts[$p->MaBenhNhan] ?? 0);
            $p->so_don_thuoc = (int) ($rxCounts[$p->MaBenhNhan] ?? 0);
            $p->so_phieu_cls = (int) ($clsCounts[$p->MaBenhNhan] ?? 0);
            $p->so_ca_cap_cuu = (int) ($erCounts[$p->MaBenhNhan] ?? 0);
            $p->ngay_kham_gan_nhat = $lv->Ngay ?? null;
            $p->chan_doan_gan_nhat = $lv->ChanDoan ?? null;
            $p->icd10_gan_nhat = $lv->ma_icd10_chinh ?? null;
            $p->bac_si_gan_nhat = $lv->TenBacSi ?? null;
            $p->lich_kham_hom_nay = $tv ? [
                'MaLichKham' => $tv->MaLichKham,
                'SoThuTu' => $tv->SoThuTu,
                'TrangThai' => $tv->TrangThai,
            ] : null;
            $p->noi_tru_hien_tai = $nv ? [
                'MaNhapVien' => $nv->MaNhapVien,
                'MaGiuong' => $nv->MaGiuong,
                'TenPhong' => $nv->TenPhong,
                'TenKhoa' => $nv->TenKhoa,
            ] : null;
            return $p;
        });

        return response()->json([
            'success' => true,
            'total_matched' => $totalMatched,
            'data' => $enriched,
        ]);
    }

    /**
     * Hồ sơ 360° tổng hợp toàn bộ thông tin liên quan của 1 bệnh nhân cho Bác sĩ tra cứu nhanh.
     * GET /bacsi/benh-nhan/{maBenhNhan}/tong-hop
     */
    public function patientProfile360($maBenhNhan)
    {
        $bn = DB::table('benhnhan as bn')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->where('bn.MaBenhNhan', (int) $maBenhNhan)
            ->select(
                'bn.*',
                'tk.email',
                DB::raw("COALESCE(tk.sdt, bn.sdt_lien_he) as sdt"),
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as HoTen"),
                'skb.ma_so_kham',
                'skb.ngay_cap',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                'skb.tien_su_benh',
                'skb.nguoi_lien_he_khan',
                'skb.sdt_khan_cap'
            )
            ->first();

        if (!$bn) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy bệnh nhân'], 404);
        }
        $bn->tuoi = $bn->ngaysinh ? Carbon::parse($bn->ngaysinh)->age : null;

        $visits = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('cakham as ca', 'llv.MaCa', '=', 'ca.MaCa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('ketluankham as kl', 'lk.MaLichKham', '=', 'kl.MaLichKham')
            ->leftJoin('sinh_hieu as sh', 'lk.MaLichKham', '=', 'sh.MaLichKham')
            ->where('lk.MaBenhNhan', (int) $maBenhNhan)
            ->whereNull('lk.deleted_at')
            ->orderByDesc('llv.Ngay')
            ->orderByDesc('lk.MaLichKham')
            ->limit(15)
            ->select(
                'lk.MaLichKham',
                'lk.TrangThai',
                'lk.ly_do_kham',
                'llv.Ngay',
                'ca.TenCa',
                'pk.TenPhong',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'kl.ChanDoan',
                'kl.ma_icd10_chinh',
                'kl.HuongDieuTri',
                'kl.TinhTrang',
                'sh.nhiet_do',
                'sh.huyet_ap_tam_thu',
                'sh.huyet_ap_tam_truong',
                'sh.nhip_tim',
                'sh.spo2',
                'sh.bmi'
            )
            ->get();

        $lkIds = $visits->pluck('MaLichKham')->all();
        $rxByLk = empty($lkIds) ? collect() : DB::table('donthuoc as dt')
            ->join('ct_donthuoc as ct', 'dt.MaDonThuoc', '=', 'ct.MaDonThuoc')
            ->join('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
            ->whereIn('dt.MaLichKham', $lkIds)
            ->select('dt.MaLichKham', 't.TenThuoc', 'ct.SoLuong', 'ct.LieuDung')
            ->get()
            ->groupBy('MaLichKham');

        $visits = $visits->map(function ($v) use ($rxByLk) {
            $v->don_thuoc = ($rxByLk->get($v->MaLichKham) ?? collect())->values()->all();
            return $v;
        });

        $clsList = DB::table('chitietphieuchidinh as ct')
            ->join('phieuchidinh as pc', 'ct.MaPhieu', '=', 'pc.MaPhieu')
            ->join('lichkham as lk', 'pc.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('lk.MaBenhNhan', (int) $maBenhNhan)
            ->orderByDesc('pc.NgayChiDinh')
            ->limit(20)
            ->select(
                'pc.MaPhieu',
                'pc.NgayChiDinh',
                'dv.TenDichVu',
                'ct.TrangThai',
                'ct.KetQua',
                'ct.ChiSo',
                'ct.FileKetQua',
                'ct.ma_mau',
                'ct.mo_ta_cdha',
                'ct.la_gia_tri_nguy_hiem',
                'ct.danh_gia_bs'
            )
            ->get();

        $inpatients = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
            ->where('lk.MaBenhNhan', (int) $maBenhNhan)
            ->orderByDesc('nv.NgayNhap')
            ->limit(10)
            ->select('nv.MaNhapVien', 'nv.NgayNhap', 'nv.LyDo', 'nv.TrangThai', 'nv.nguon_nhap_vien', 'nv.ma_icd10_chinh', 'nv.MaGiuong', 'pb.TenPhong', 'k.TenKhoa')
            ->get();

        $emergencies = DB::table('ho_so_cap_cuu as cc')
            ->leftJoin('bacsi as bs', 'cc.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('giuongbenh as gb', 'cc.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->where('cc.MaBenhNhan', (int) $maBenhNhan)
            ->orderByDesc('cc.thoi_diem_tiep_nhan')
            ->limit(10)
            ->select('cc.id', 'cc.mau_triage', 'cc.diem_glasgow', 'cc.mo_ta_ban_dau', 'cc.xu_tri_ban_dau', 'cc.ket_qua_dieu_tri', 'cc.thoi_diem_tiep_nhan', 'pb.TenPhong', DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"))
            ->get();

        $transfers = DB::table('chuyen_khoa_chuyen_vien as ck')
            ->join('lichkham as lk', 'ck.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('khoa as kd', 'ck.den_khoa_id', '=', 'kd.MaKhoa')
            ->where('lk.MaBenhNhan', (int) $maBenhNhan)
            ->orderByDesc('ck.created_at')
            ->limit(10)
            ->select('ck.id', 'ck.loai', 'ck.benh_vien_chuyen_den', 'ck.khoa_ngoai_vien', 'kd.TenKhoa as TenKhoaNoiBo', 'ck.phuong_tien_van_chuyen', 'ck.ly_do', 'ck.created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'benh_nhan' => $bn,
                'lich_su_kham' => $visits,
                'lich_su_cls' => $clsList,
                'lich_su_noi_tru' => $inpatients,
                'lich_su_cap_cuu' => $emergencies,
                'lich_su_chuyen_vien' => $transfers,
            ],
        ]);
    }

    public function ketLuanKham(Request $request)
    {
        try {
            $maBacSi = $this->currentDoctorId($request);
            if (!$maBacSi) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay thong tin bac si'], 401);
            }

            $validated = $request->validate([
                'ma_lich_kham' => 'required|exists:lichkham,MaLichKham',
                'ma_benh' => 'required|exists:benh,MaBenh',
                'chan_doan' => 'required|string',
                'tinh_trang' => 'required|string',
                'huong_dieu_tri' => 'required|string',
                'ma_icd10_chinh' => 'nullable|string|max:20',
                'ngay_tai_kham' => 'nullable|date',
                'nguon_cap_thuoc' => 'nullable|in:bhyt,tu_tuc_benh_vien,mua_ngoai',
            ]);

            $existingKetLuan = KetLuanKham::where('MaLichKham', $validated['ma_lich_kham'])->first();
            if ($existingKetLuan && in_array($existingKetLuan->trang_thai, ['da_ky', 'co_bo_sung'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hồ sơ đã ký là bất biến, không thể sửa trực tiếp — vui lòng thêm ghi chú bổ sung',
                ], 422);
            }
            if (
                $existingKetLuan &&
                $existingKetLuan->dang_chinh_sua_boi &&
                (int) $existingKetLuan->dang_chinh_sua_boi !== (int) $maBacSi &&
                $existingKetLuan->khoa_chinh_sua_luc &&
                Carbon::parse($existingKetLuan->khoa_chinh_sua_luc)->greaterThan(now()->subMinutes(30))
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hồ sơ đang được bác sĩ khác chỉnh sửa',
                ], 409);
            }

            $lichKham = LichKham::where('MaLichKham', $validated['ma_lich_kham'])
                ->whereHas('lichLamViec', function($q) use ($maBacSi) {
                    $q->where('MaBacSi', $maBacSi);
                })
                ->firstOrFail();

            DB::beginTransaction();
            try {
                $ketLuan = KetLuanKham::updateOrCreate(
                    ['MaLichKham' => $validated['ma_lich_kham']],
                    [
                        'MaBacSi' => $maBacSi,
                        'MaBenh' => $validated['ma_benh'],
                        'ChanDoan' => $validated['chan_doan'],
                        'TinhTrang' => $validated['tinh_trang'],
                        'HuongDieuTri' => $validated['huong_dieu_tri'],
                        'ma_icd10_chinh' => $validated['ma_icd10_chinh'] ?? ($existingKetLuan->ma_icd10_chinh ?? null),
                        'ngay_tai_kham' => $validated['ngay_tai_kham'] ?? ($existingKetLuan->ngay_tai_kham ?? null),
                        'trang_thai' => $existingKetLuan->trang_thai ?? 'nhap',
                        'NgayKetLuan' => Carbon::now(),
                    ]
                );

                // Xu ly don thuoc neu co + kiểm tra cảnh báo dị ứng / trùng thuốc / tồn kho (MediCore 9.1)
                $canhBaoKeDon = [];
                if ($request->has('don_thuoc') && is_array($request->don_thuoc)) {
                    $diUngText = mb_strtolower((string) (DB::table('sinh_hieu')
                        ->where('MaLichKham', $validated['ma_lich_kham'])
                        ->value('di_ung') ?? ''));
                    $seenThuoc = [];

                    // Xoa don thuoc cu neu co (chan neu da cap phat)
                    $oldDonThuoc = DonThuoc::where('MaLichKham', $validated['ma_lich_kham'])->first();
                    if ($oldDonThuoc) {
                        if ($oldDonThuoc->trang_thai === 'da_cap') {
                            DB::rollBack();
                            return response()->json([
                                'success' => false,
                                'message' => 'Đơn thuốc đã được Dược sĩ cấp phát, không thể sửa hoặc ghi đè',
                            ], 422);
                        }
                        CtDonThuoc::where('MaDonThuoc', $oldDonThuoc->MaDonThuoc)->delete();
                        $oldDonThuoc->delete();
                    }

                    $nguonCapThuoc = $validated['nguon_cap_thuoc'] ?? 'tu_tuc_benh_vien';
                    $donThuoc = DonThuoc::create([
                        'MaLichKham' => $validated['ma_lich_kham'],
                        'MaBacSi' => $maBacSi,
                        'NgayKe' => Carbon::now(),
                        'nguon_cap_thuoc' => $nguonCapThuoc,
                    ]);

                    $thuocIds = array_map(fn ($i) => (int) $i['ma_thuoc'], $request->don_thuoc);
                    $interactions = DB::table('tuong_tac_thuoc')
                        ->whereIn('thuoc_a_id', $thuocIds)
                        ->whereIn('thuoc_b_id', $thuocIds)
                        ->get();
                    foreach ($interactions as $ix) {
                        $canhBaoKeDon[] = "Tương tác thuốc ({$ix->muc_do}): {$ix->mo_ta}";
                    }

                    foreach ($request->don_thuoc as $item) {
                        $thuoc = Thuoc::find($item['ma_thuoc']);
                        if (in_array((int) $item['ma_thuoc'], $seenThuoc, true)) {
                            $canhBaoKeDon[] = "Trùng thuốc: " . ($thuoc->TenThuoc ?? $item['ma_thuoc']);
                        }
                        $seenThuoc[] = (int) $item['ma_thuoc'];

                        if ($thuoc && (int) ($thuoc->SoLuongTon ?? 0) <= 0) {
                            $canhBaoKeDon[] = "Thuốc hết tồn kho: {$thuoc->TenThuoc}";
                        }
                        if ($thuoc && $diUngText !== '' && str_contains($diUngText, mb_strtolower($thuoc->TenThuoc))) {
                            $canhBaoKeDon[] = "CẢNH BÁO DỊ ỨNG: Bệnh nhân có tiền sử dị ứng liên quan {$thuoc->TenThuoc}";
                        }

                        DB::table('ct_donthuoc')->insert([
                            'MaDonThuoc' => $donThuoc->MaDonThuoc,
                            'MaThuoc' => $item['ma_thuoc'],
                            'LieuDung' => $item['lieu_dung'],
                            'SoLuong' => $item['so_luong'],
                            'ly_do_override' => $item['ly_do_override'] ?? null,
                        ]);
                    }
                }

                // Cap nhat trang thai lich kham thanh completed
                $lichKham->update([
                    'TrangThai' => 'completed',
                    'hoan_thanh_luc' => Carbon::now(),
                ]);

                // Tao hoa don tu cac dich vu da su dung
                $this->taoHoaDon($validated['ma_lich_kham'], $lichKham->MaBenhNhan);

                DB::commit();

                // Thông báo kết luận & hướng dẫn nhận thuốc theo Nguồn cấp thuốc (UMC Care Bước 5)
                try {
                    $patAcc = DB::table('benhnhan')->where('MaBenhNhan', $lichKham->MaBenhNhan)->value('MaTaiKhoan');
                    if ($patAcc) {
                        $nguon = $validated['nguon_cap_thuoc'] ?? 'tu_tuc_benh_vien';
                        $rxMsg = match ($nguon) {
                            'bhyt' => 'Đơn thuốc BHYT: Vui lòng đến Quầy phát thuốc BHYT nộp mã phiếu để nhận thuốc.',
                            'mua_ngoai' => 'Đơn thuốc mua ngoài: Đã đồng bộ toa điện tử trên App, bạn đã hoàn tất quy trình khám.',
                            default => 'Đơn thuốc tự túc tại BV: Bạn có thể thanh toán tiền thuốc qua App → Đến Quầy phát thuốc dịch vụ nhận thuốc.',
                        };
                        \App\Services\NotificationService::send(
                            (int) $patAcc,
                            'thong_bao_chung',
                            'Bác sĩ đã hoàn tất khám & xuất đơn thuốc',
                            "Ca khám #{$validated['ma_lich_kham']} đã có kết luận. " . ($request->has('don_thuoc') && !empty($request->don_thuoc) ? $rxMsg : 'Chúc bạn mau khỏe!')
                        );
                    }
                    if ($request->has('don_thuoc') && !empty($request->don_thuoc) && ($validated['nguon_cap_thuoc'] ?? 'tu_tuc_benh_vien') !== 'mua_ngoai') {
                        $rxRow = DB::table('donthuoc')->where('MaLichKham', $validated['ma_lich_kham'])->whereNull('deleted_at')->orderByDesc('MaDonThuoc')->first(['MaDonThuoc']);
                        $rxLabel = ($validated['nguon_cap_thuoc'] ?? 'tu_tuc_benh_vien') === 'bhyt' ? 'BHYT (chuẩn bị ngay)' : 'Dịch vụ (chờ BN thanh toán)';
                        if ($rxRow) {
                            \App\Services\NotificationService::sendToRole(
                                'duocsi',
                                'don_thuoc_moi',
                                "Đơn thuốc mới #DT{$rxRow->MaDonThuoc}",
                                "Bác sĩ vừa kê đơn #DT{$rxRow->MaDonThuoc} (Lịch #{$validated['ma_lich_kham']}) • {$rxLabel}."
                            );
                        }
                    }
                } catch (\Throwable $e) {
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Kết luận khám và kê đơn thành công',
                    'data' => $ketLuan,
                    'canh_bao_ke_don' => $canhBaoKeDon,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getServicesByBenh($maBenh)
    {
        try {
            $benh = Benh::with('dichVu')->where('MaBenh', $maBenh)->firstOrFail();
            return response()->json(['success' => true, 'data' => $benh->dichVu]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getTestingDoctors($maLichKham)
    {
        try {
            // Lấy ca + ngày của lịch khám, ưu tiên ca đang diễn ra theo giờ thực tế nếu khám hôm nay
            $lichKham = LichKham::with('lichLamViec')->where('MaLichKham', $maLichKham)->first();
            if (!$lichKham || !$lichKham->lichLamViec) {
                return response()->json([
                    'success' => false,
                    'message' => 'Khong tim thay lich kham hoac lich lam viec tuong ung'
                ], 404);
            }

            $ngay = $lichKham->lichLamViec->Ngay;
            $maCa = $lichKham->lichLamViec->MaCa;
            $tenCa = null;

            if ($ngay === Carbon::today()->toDateString()) {
                $nowTime = Carbon::now()->format('H:i:s');
                $activeShift = DB::table('cakham')
                    ->where('TrangThai', 'active')
                    ->where('GioBatDau', '<=', $nowTime)
                    ->where('GioKetThuc', '>=', $nowTime)
                    ->first();
                if ($activeShift) {
                    $maCa = $activeShift->MaCa;
                    $tenCa = $activeShift->TenCa;
                }
            }

            if (!$tenCa) {
                $tenCa = DB::table('cakham')->where('MaCa', $maCa)->value('TenCa');
            }

            // Bác sĩ / KTV thuộc khoa Xét nghiệm hoặc Chẩn đoán hình ảnh đang có lịch làm việc trong ca
            $doctors = BacSi::where(function ($q) {
                    $q->where('ChuyenKhoa', 'like', '%Xét nghiệm%')
                      ->orWhere('ChuyenKhoa', 'like', '%XN%')
                      ->orWhere('ChuyenKhoa', 'like', '%Chẩn đoán hình ảnh%')
                      ->orWhere('ChuyenKhoa', 'like', '%CĐHA%');
                })
                ->whereHas('lichLamViec', function ($q) use ($ngay, $maCa) {
                    $q->whereDate('Ngay', $ngay)->where('MaCa', $maCa);
                })
                ->get(['MaBacSi', 'ho', 'ten', 'ChuyenKhoa'])
                ->map(function ($d) use ($tenCa) {
                    $d->TenCa = $tenCa;
                    return $d;
                });

            return response()->json(['success' => true, 'data' => $doctors]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getAllServices()
    {
        try {
            // Chỉ lấy các dịch vụ thuộc các khoa cận lâm sàng/hỗ trợ (Xét nghiệm, CĐHA, ...)
            // Loại bỏ các dịch vụ thuộc Khoa Khám bệnh (ID 1)
            $services = DichVu::where('MaKhoa', '!=', 1)
                ->get(['MaDichVu', 'TenDichVu', 'Gia']);
            return response()->json(['success' => true, 'data' => $services]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function taoPhieuChiDinh(Request $request)
    {
        try {
            $maBacSiChiDinh = $this->currentDoctorId($request);
            if (!$maBacSiChiDinh) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay thong tin bac si'], 401);
            }

            $validated = $request->validate([
                'ma_lich_kham' => 'required|exists:lichkham,MaLichKham',
                'ma_bac_si_thuc_hien' => 'required|exists:bacsi,MaBacSi',
                'muc_uu_tien' => 'nullable|in:thuong,khan,stat',
                'ghi_chu' => 'nullable|string',
                'dich_vu' => 'required|array|min:1',
                'dich_vu.*.ma_dich_vu' => 'required|exists:dichvu,MaDichVu',
            ]);

            // RULE-08: Hồ sơ bệnh án đã ký & niêm phong là bất biến -> khóa triệt để không cho tạo thêm chỉ định CLS
            $signedEmr = DB::table('ketluankham')
                ->where('MaLichKham', $validated['ma_lich_kham'])
                ->whereNull('deleted_at')
                ->where(function ($q) {
                    $q->whereIn('trang_thai', ['da_ky', 'co_bo_sung'])
                      ->orWhereNotNull('ky_luc');
                })
                ->exists();
            if ($signedEmr) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hồ sơ bệnh án đã được ký & niêm phong (RULE-08), không thể tạo thêm chỉ định Xét nghiệm / CĐHA cho ca khám này.',
                ], 422);
            }

            DB::beginTransaction();
            try {
                $phieu = PhieuChiDinh::create([
                    'MaLichKham' => $validated['ma_lich_kham'],
                    'MaBacSi' => $validated['ma_bac_si_thuc_hien'], // Ở đây gán cho bác sĩ thực hiện (xét nghiệm)
                    'ma_bac_si_chi_dinh' => $maBacSiChiDinh,
                    'muc_uu_tien' => $validated['muc_uu_tien'] ?? 'thuong',
                    'NgayChiDinh' => Carbon::now(),
                    'TrangThai' => 'pending',
                    'GhiChu' => $validated['ghi_chu'] ?? null
                ]);

                foreach ($validated['dich_vu'] as $item) {
                    ChiTietPhieuChiDinh::create([
                        'MaPhieu' => $phieu->MaPhieu,
                        'MaDichVu' => $item['ma_dich_vu'],
                        'TrangThai' => 'pending'
                    ]);
                }

                // MediCore 8.5: tạm chuyển lịch khám sang chờ kết quả XN
                LichKham::where('MaLichKham', $validated['ma_lich_kham'])
                    ->whereIn('TrangThai', ['confirmed', 'examining'])
                    ->update(['TrangThai' => 'cho_ket_qua_xn']);

                // UMC Care Bước 4: Tự động tạo hóa đơn Cận lâm sàng để bệnh nhân thanh toán trực tuyến trên App
                $maBenhNhanCls = DB::table('lichkham')->where('MaLichKham', $validated['ma_lich_kham'])->value('MaBenhNhan');
                $clsIds = array_map(fn ($i) => (int) $i['ma_dich_vu'], $validated['dich_vu']);
                $clsServices = DB::table('dichvu')->whereIn('MaDichVu', $clsIds)->get(['MaDichVu', 'TenDichVu', 'Gia']);
                $clsTotal = $clsServices->sum(fn ($s) => (float) ($s->Gia ?? 0));
                if ($maBenhNhanCls && $clsTotal > 0) {
                    $maHdCls = DB::table('hoadon')->insertGetId([
                        'MaBenhNhan' => $maBenhNhanCls,
                        'MaLichKham' => $validated['ma_lich_kham'],
                        'LoaiHoaDon' => 'can_lam_sang',
                        'TongTien' => $clsTotal,
                        'GiamBHYT' => 0,
                        'SoTienPhaiTra' => $clsTotal,
                        'TrangThai' => 'pending',
                        'NgayTao' => Carbon::now(),
                    ]);
                    foreach ($clsServices as $sv) {
                        $gia = (float) ($sv->Gia ?? 0);
                        DB::table('ct_hoadon')->insert([
                            'MaHoaDon' => $maHdCls,
                            'Loai' => 'xet_nghiem',
                            'MaThamChieu' => $sv->MaDichVu,
                            'TenHienThi' => $sv->TenDichVu,
                            'SoLuong' => 1,
                            'DonGia' => $gia,
                            'ThanhTien' => $gia,
                        ]);
                    }
                }

                DB::commit();

                try {
                    $patAcc = $maBenhNhanCls ? DB::table('benhnhan')->where('MaBenhNhan', $maBenhNhanCls)->value('MaTaiKhoan') : null;
                    if ($patAcc) {
                        \App\Services\NotificationService::send(
                            (int) $patAcc,
                            'thong_bao_chung',
                            'Có chỉ định Cận lâm sàng mới',
                            "Ca khám #{$validated['ma_lich_kham']} có chỉ định Cận lâm sàng. Vui lòng mở mục Thanh toán viện phí trên App để thanh toán online trước khi đến phòng chức năng."
                        );
                    }
                } catch (\Throwable $e) {
                }

                AuditLogger::log('create', 'phieuchidinh', $phieu->MaPhieu, null, $phieu->toArray(), $request);
                return response()->json(['success' => true, 'message' => 'Tạo phiếu chỉ định cận lâm sàng thành công', 'data' => $phieu]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function phieuChiDinhCuaToi(Request $request)
    {
        try {
            $maBacSi = $this->currentDoctorId($request);
            if (!$maBacSi) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay thong tin bac si'], 401);
            }

            $validated = $request->validate([
                'ngay_bat_dau' => 'nullable|date',
                'ngay_ket_thuc' => 'nullable|date',
                'trang_thai' => 'nullable|in:pending,processing,completed',
            ]);

            $query = PhieuChiDinh::where('MaBacSi', $maBacSi)
                ->with([
                    'lichKham.benhNhan.taiKhoan',
                    'lichKham.ketLuanKham.benh',
                    'lichKham.lichLamViec.bacSi',
                    'lichKham.lichLamViec.caKham',
                    'lichKham.lichLamViec.phongKham',
                    'chiTiet.dichVu.khoa',
                ]);

            if (!empty($validated['trang_thai'])) {
                $query->where('TrangThai', $validated['trang_thai']);
            }

            if (!empty($validated['ngay_bat_dau'])) {
                $query->where('NgayChiDinh', '>=', $validated['ngay_bat_dau'] . ' 00:00:00');
            }

            if (!empty($validated['ngay_ket_thuc'])) {
                $query->where('NgayChiDinh', '<=', $validated['ngay_ket_thuc'] . ' 23:59:59');
            }

            $phieus = $query->orderBy('NgayChiDinh', 'desc')->get()->map(function ($phieu) {
                $lichKham = $phieu->lichKham;
                $benhNhan = $lichKham?->benhNhan;
                $taiKhoan = $benhNhan?->taiKhoan;
                $lichLamViec = $lichKham?->lichLamViec;
                $bacSiYC = $lichLamViec?->bacSi;
                $ketLuan = $lichKham?->ketLuanKham;

                $ngaySinh = $benhNhan?->ngaysinh;
                $tuoi = null;
                if ($ngaySinh) {
                    try {
                        $tuoi = Carbon::parse($ngaySinh)->age;
                    } catch (\Exception $e) {
                        $tuoi = null;
                    }
                }

                return [
                    'MaPhieu' => $phieu->MaPhieu,
                    'MaLichKham' => $phieu->MaLichKham,
                    'NgayChiDinh' => $phieu->NgayChiDinh,
                    'TrangThai' => $phieu->TrangThai,
                    'GhiChu' => $phieu->GhiChu,
                    'TenBenhNhan' => $benhNhan ? trim($benhNhan->ho . ' ' . $benhNhan->ten) : 'N/A',
                    'NgaySinh' => $ngaySinh ? Carbon::parse($ngaySinh)->format('d/m/Y') : null,
                    'Tuoi' => $tuoi,
                    'GioiTinh' => $benhNhan?->gioitinh,
                    'CCCD' => $benhNhan?->cccd,
                    'DiaChi' => $benhNhan?->diachi,
                    'BHYT' => $benhNhan?->BHYT,
                    'SoDienThoai' => $taiKhoan?->sdt,
                    'Email' => $taiKhoan?->email,
                    'SoThuTu' => $lichKham?->SoThuTu,
                    'BacSiYeuCau' => $bacSiYC ? trim($bacSiYC->ho . ' ' . $bacSiYC->ten) : null,
                    'ChuyenKhoaYeuCau' => $bacSiYC?->ChuyenKhoa,
                    'NgayKham' => $lichLamViec?->Ngay?->format('Y-m-d'),
                    'TenCa' => $lichLamViec?->caKham?->TenCa,
                    'GioBatDau' => $lichLamViec?->caKham?->GioBatDau,
                    'GioKetThuc' => $lichLamViec?->caKham?->GioKetThuc,
                    'TenPhong' => $lichLamViec?->phongKham?->TenPhong,
                    'ChanDoan' => $ketLuan?->ChanDoan,
                    'TinhTrang' => $ketLuan?->TinhTrang,
                    'HuongDieuTri' => $ketLuan?->HuongDieuTri,
                    'TenBenh' => $ketLuan?->benh?->TenBenh,
                    'ChiTiet' => $phieu->chiTiet->map(function ($ct) {
                        return [
                            'MaChiTietPhieu' => $ct->MaChiTietPhieu,
                            'MaDichVu' => $ct->dichVu?->MaDichVu,
                            'TenDichVu' => $ct->dichVu?->TenDichVu,
                            'MaDichVuYTe' => $ct->dichVu?->madichvuyte,
                            'Gia' => $ct->dichVu?->Gia,
                            'TenKhoa' => $ct->dichVu?->khoa?->TenKhoa,
                            'TrangThai' => $ct->TrangThai,
                            'KetQua' => $ct->KetQua,
                            'ChiSo' => $ct->ChiSo,
                            'NgayCoKetQua' => $ct->NgayCoKetQua,
                        ];
                    })->values(),
                ];
            });

            return response()->json(['success' => true, 'data' => $phieus]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function tiepNhanPhieuChiDinh(Request $request, $maPhieu)
    {
        try {
            $maBacSi = $this->currentDoctorId($request);
            if (!$maBacSi) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay thong tin bac si'], 401);
            }

            $phieu = PhieuChiDinh::where('MaPhieu', $maPhieu)
                ->where('MaBacSi', $maBacSi)
                ->first();

            if (!$phieu) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay phieu chi dinh hoac ban khong co quyen'], 404);
            }

            if ($phieu->TrangThai !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Phieu nay khong o trang thai cho tiep nhan (hien tai: ' . $phieu->TrangThai . ')'
                ], 422);
            }

            DB::beginTransaction();
            try {
                $phieu->update(['TrangThai' => 'processing']);
                ChiTietPhieuChiDinh::where('MaPhieu', $maPhieu)
                    ->where('TrangThai', 'pending')
                    ->update(['TrangThai' => 'processing']);

                DB::commit();
                return response()->json([
                    'success' => true,
                    'message' => 'Da tiep nhan phieu chi dinh',
                    'trang_thai' => 'processing',
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function hoanTatPhieuChiDinh(Request $request, $maPhieu)
    {
        try {
            $maBacSi = $this->currentDoctorId($request);
            if (!$maBacSi) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay thong tin bac si'], 401);
            }

            $validated = $request->validate([
                'ket_qua' => 'required|array|min:1',
                'ket_qua.*.ma_chi_tiet_phieu' => 'required|integer',
                'ket_qua.*.ket_qua' => 'nullable|string',
                'ket_qua.*.chi_so' => 'nullable|string|max:100',
                'ket_qua.*.file_ket_qua' => 'nullable|string|max:255',
                'ket_qua.*.la_gia_tri_nguy_hiem' => 'nullable|boolean',
            ]);

            $phieu = PhieuChiDinh::where('MaPhieu', $maPhieu)
                ->where('MaBacSi', $maBacSi)
                ->first();

            if (!$phieu) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay phieu chi dinh hoac ban khong co quyen'], 404);
            }

            if (!in_array($phieu->TrangThai, ['processing', 'pending'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Phieu nay da o trang thai ' . $phieu->TrangThai . ', khong the cap nhat'
                ], 422);
            }

            $chiTietIds = ChiTietPhieuChiDinh::where('MaPhieu', $maPhieu)->pluck('MaChiTietPhieu')->all();
            foreach ($validated['ket_qua'] as $item) {
                if (!in_array($item['ma_chi_tiet_phieu'], $chiTietIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Chi tiet phieu ' . $item['ma_chi_tiet_phieu'] . ' khong thuoc phieu nay'
                    ], 422);
                }
            }

            DB::beginTransaction();
            try {
                $now = Carbon::now();
                $hasCritical = false;
                foreach ($validated['ket_qua'] as $item) {
                    $isCritical = !empty($item['la_gia_tri_nguy_hiem']);
                    if ($isCritical) {
                        $hasCritical = true;
                    }
                    ChiTietPhieuChiDinh::where('MaChiTietPhieu', $item['ma_chi_tiet_phieu'])
                        ->update([
                            'KetQua' => $item['ket_qua'] ?? null,
                            'ChiSo' => $item['chi_so'] ?? null,
                            'FileKetQua' => $item['file_ket_qua'] ?? null,
                            'la_gia_tri_nguy_hiem' => $isCritical,
                            'NgayCoKetQua' => $now,
                            'TrangThai' => 'completed',
                        ]);
                }

                $phieu->update([
                    'TrangThai' => 'completed',
                    'la_gia_tri_nguy_hiem' => $hasCritical,
                ]);

                DB::commit();
                AuditLogger::log('complete', 'phieuchidinh', $phieu->MaPhieu, null, [
                    'TrangThai' => 'completed',
                    'la_gia_tri_nguy_hiem' => $hasCritical,
                ], $request);
                return response()->json([
                    'success' => true,
                    'message' => $hasCritical
                        ? 'Đã hoàn tất xét nghiệm (CẢNH BÁO: có giá trị nguy hiểm cần bác sĩ xác nhận)'
                        : 'Da hoan tat xet nghiem va luu ket qua',
                    'trang_thai' => 'completed',
                    'la_gia_tri_nguy_hiem' => $hasCritical,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Tạo hoá đơn từ các dịch vụ đã sử dụng
     */
    private function taoHoaDon($maLichKham, $maBenhNhan)
    {
        try {
            // 1. Dịch vụ khám trực tiếp
            $dichVuKham = DB::table('chitietlichkham as ct')
                ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
                ->where('ct.MaLichKham', $maLichKham)
                ->select(
                    'ct.MaDichVu as MaThamChieu',
                    'dv.TenDichVu as TenHienThi',
                    'ct.SoLuong',
                    DB::raw('COALESCE(ct.DonGia, dv.Gia) as DonGia'),
                    DB::raw('COALESCE(ct.ThanhTien, ct.SoLuong * COALESCE(ct.DonGia, dv.Gia)) as ThanhTien')
                )
                ->get()
                ->map(fn($r) => (array)$r + ['Loai' => 'dich_vu']);

            // 2. Dịch vụ xét nghiệm từ phiếu chỉ định (loại trừ nếu đã có hóa đơn can_lam_sang riêng)
            $hasClsInvoice = DB::table('hoadon')
                ->where('MaLichKham', $maLichKham)
                ->where('LoaiHoaDon', 'can_lam_sang')
                ->whereNotIn('TrangThai', ['cancelled', 'da_huy'])
                ->whereNull('deleted_at')
                ->exists();
            $xetNghiem = $hasClsInvoice ? collect() : DB::table('phieuchidinh as pc')
                ->join('chitietphieuchidinh as ctpc', 'pc.MaPhieu', '=', 'ctpc.MaPhieu')
                ->join('dichvu as dv', 'ctpc.MaDichVu', '=', 'dv.MaDichVu')
                ->where('pc.MaLichKham', $maLichKham)
                ->where('pc.TrangThai', 'completed')
                ->select(
                    'ctpc.MaDichVu as MaThamChieu',
                    'dv.TenDichVu as TenHienThi',
                    DB::raw('1 as SoLuong'),
                    'dv.Gia as DonGia',
                    'dv.Gia as ThanhTien'
                )
                ->get()
                ->map(fn($r) => (array)$r + ['Loai' => 'xet_nghiem']);

            // 3. Thuốc từ đơn thuốc (chỉ tính tiền tại BV nếu không phải mua_ngoai)
            $thuoc = DB::table('donthuoc as dt')
                ->join('ct_donthuoc as ctdt', 'dt.MaDonThuoc', '=', 'ctdt.MaDonThuoc')
                ->join('thuoc as t', 'ctdt.MaThuoc', '=', 't.MaThuoc')
                ->where('dt.MaLichKham', $maLichKham)
                ->whereRaw("COALESCE(dt.nguon_cap_thuoc, 'tu_tuc_benh_vien') != 'mua_ngoai'")
                ->select(
                    'ctdt.MaThuoc as MaThamChieu',
                    't.TenThuoc as TenHienThi',
                    'ctdt.SoLuong',
                    't.Gia as DonGia',
                    DB::raw('ctdt.SoLuong * t.Gia as ThanhTien'),
                    DB::raw('COALESCE(t.duoc_bhyt_chi_tra, 1) as duoc_bhyt_chi_tra')
                )
                ->get()
                ->map(fn($r) => (array)$r + ['Loai' => 'thuoc']);

            $tatCaChiTiet = collect()
                ->merge($dichVuKham)
                ->merge($xetNghiem)
                ->merge($thuoc);

            if ($tatCaChiTiet->isEmpty()) {
                return;
            }

            $tongTien = (float) $tatCaChiTiet->sum('ThanhTien');

            // Chỉ xóa hoá đơn khám ngoại trú CHƯA thanh toán (không xóa hóa đơn đã paid hoặc hóa đơn CLS riêng)
            $hoaDonCu = DB::table('hoadon')
                ->where('MaLichKham', $maLichKham)
                ->where('LoaiHoaDon', 'khám_ngoại_trú')
                ->where('TrangThai', 'pending')
                ->whereNull('deleted_at')
                ->first();
            if ($hoaDonCu) {
                DB::table('ct_hoadon')->where('MaHoaDon', $hoaDonCu->MaHoaDon)->delete();
                DB::table('hoadon')->where('MaHoaDon', $hoaDonCu->MaHoaDon)->delete();
            }

            // Khấu trừ tiền cọc đã đóng (tránh trừ trùng nếu đã có hóa đơn paid trừ cọc trước đó)
            $lichKhamRow = DB::table('lichkham')->where('MaLichKham', $maLichKham)->first();
            $alreadyDeducted = DB::table('hoadon')
                ->where('MaLichKham', $maLichKham)
                ->where('LoaiHoaDon', 'khám_ngoại_trú')
                ->where('TrangThai', 'paid')
                ->where('da_coc', '>', 0)
                ->whereNull('deleted_at')
                ->exists();
            $daCoc = 0.0;
            if (
                !$alreadyDeducted &&
                $lichKhamRow &&
                in_array($lichKhamRow->trang_thai_coc ?? null, ['da_coc', 'da_thu'], true) &&
                (float) ($lichKhamRow->tien_coc ?? 0) > 0
            ) {
                $daCoc = min((float) $lichKhamRow->tien_coc, $tongTien);
            }
            $soTienPhaiTra = max(0.0, round($tongTien - $daCoc, 2));
            $trangThaiHd = $soTienPhaiTra <= 0 ? 'paid' : 'pending';

            $maHoaDon = DB::table('hoadon')->insertGetId([
                'MaBenhNhan' => $maBenhNhan,
                'MaLichKham' => $maLichKham,
                'LoaiHoaDon' => 'khám_ngoại_trú',
                'TongTien' => $tongTien,
                'GiamBHYT' => 0,
                'da_coc' => $daCoc,
                'SoTienPhaiTra' => $soTienPhaiTra,
                'TrangThai' => $trangThaiHd,
                'NgayTao' => Carbon::now(),
            ]);

            foreach ($tatCaChiTiet as $item) {
                DB::table('ct_hoadon')->insert([
                    'MaHoaDon' => $maHoaDon,
                    'Loai' => $item['Loai'],
                    'MaThamChieu' => $item['MaThamChieu'],
                    'TenHienThi' => $item['TenHienThi'],
                    'SoLuong' => $item['SoLuong'],
                    'DonGia' => $item['DonGia'],
                    'ThanhTien' => $item['ThanhTien'],
                    'duoc_bhyt_chi_tra' => (int) ($item['duoc_bhyt_chi_tra'] ?? 1),
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Tao hoa don that bai: ' . $e->getMessage());
        }
    }

    /**
     * Lấy hoá đơn của bác sĩ
     * GET /bacsi/hoa-don/{maLichKham}
     */
    public function getHoaDon(Request $request, $maLichKham)
    {
        try {
            $maBacSi = $this->currentDoctorId($request);
            if (!$maBacSi) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay thong tin bac si'], 401);
            }

            // Kiểm tra bác sĩ có phải là bác sĩ chủ trị
            $lichKham = LichKham::with('lichLamViec')
                ->where('MaLichKham', $maLichKham)
                ->first();

            if (!$lichKham || $lichKham->lichLamViec->MaBacSi !== $maBacSi) {
                return response()->json(['success' => false, 'message' => 'Bac si khong co quyen xem hoa don nay'], 403);
            }

            // Lấy hoá đơn
            $hoaDon = DB::table('hoadon as hd')
                ->leftJoin('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->where('hd.MaLichKham', $maLichKham)
                ->select(
                    'hd.MaHoaDon',
                    'hd.MaBenhNhan',
                    DB::raw("CONCAT(bn.ho, ' ', bn.ten) as TenBenhNhan"),
                    'bn.cccd',
                    'bn.diachi',
                    'hd.LoaiHoaDon',
                    'hd.TongTien',
                    'hd.GiamBHYT',
                    'hd.SoTienPhaiTra',
                    'hd.TrangThai',
                    'hd.NgayTao'
                )
                ->first();

            if (!$hoaDon) {
                return response()->json(['success' => false, 'message' => 'Khong tim thay hoa don'], 404);
            }

            // Lấy chi tiết hoá đơn
            $chiTiet = DB::table('ct_hoadon')
                ->where('MaHoaDon', $hoaDon->MaHoaDon)
                ->select('TenHienThi', 'SoLuong', 'DonGia', 'ThanhTien')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'hoaDon' => $hoaDon,
                    'chiTiet' => $chiTiet
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Doctor accepts patient (sets check-in time)
     * PATCH /bacsi/lich-kham/{maLichKham}/tiep-nhan
     */
    public function tiepNhanBenhNhan(Request $request, $maLichKham)
    {
        try {
            $validated = $request->validate([
                'accept' => 'required|boolean',
            ]);

            $maBacSi = $this->currentDoctorId($request);
            if (!$maBacSi) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
            }

            $lichKham = DB::table('lichkham')->where('MaLichKham', $maLichKham)->first();
            if (!$lichKham) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám'], 404);
            }

            // Validate doctor owns this appointment
            $lichLamViec = DB::table('lichlamviec')->where('MaLichLamViec', $lichKham->MaLichLamViec)->first();
            if (!$lichLamViec || $lichLamViec->MaBacSi != $maBacSi) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền với lịch khám này'], 403);
            }

            if ($validated['accept']) {
                // Accept patient - set check-in time to now and update status to examining
                DB::table('lichkham')
                    ->where('MaLichKham', $maLichKham)
                    ->update([
                        'ThoiDiemCheckIn' => now(),
                        'TrangThai' => 'examining',
                    ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Tiếp nhận bệnh nhân thành công',
                    'data' => [
                        'MaLichKham' => $maLichKham,
                        'ThoiDiemCheckIn' => now()->toDateTimeString(),
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Từ chối tiếp nhận không hỗ trợ',
                ], 422);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Get doctor acceptance status (check ThoiDiemCheckIn)
     * GET /bacsi/lich-kham/{maLichKham}/tiep-nhan-status
     */
    public function getTiepNhanStatus(Request $request, $maLichKham)
    {
        try {
            $lichKham = DB::table('lichkham')
                ->where('MaLichKham', $maLichKham)
                ->first();

            if (!$lichKham) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy lịch khám'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'MaLichKham' => $maLichKham,
                    'TrangThaiTiepNhan' => $lichKham->ThoiDiemCheckIn ? 'accepted' : null,
                    'ThoiDiemCheckIn' => $lichKham->ThoiDiemCheckIn,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Lấy tất cả hóa đơn hôm nay (cho cashier dashboard)
     */
    public function getAllInvoicesToday(Request $request)
    {
        try {
            $todayStr = Carbon::today()->toDateString();

            $invoices = DB::table('hoadon as hd')
                ->leftJoin('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->whereBetween('hd.NgayTao', [$todayStr . ' 00:00:00', $todayStr . ' 23:59:59'])
                ->select(
                    'hd.MaHoaDon',
                    'hd.MaBenhNhan',
                    DB::raw("CONCAT(bn.ho, ' ', bn.ten) as TenBenhNhan"),
                    'hd.TongTien',
                    'hd.GiamBHYT',
                    'hd.SoTienPhaiTra',
                    'hd.TrangThai',
                    'hd.NgayTao'
                )
                ->orderBy('hd.NgayTao', 'desc')
                ->get();

            $totalPending = 0;
            $totalPaid = 0;
            $totalAmount = 0;

            foreach ($invoices as $invoice) {
                $amount = is_string($invoice->SoTienPhaiTra)
                    ? floatval($invoice->SoTienPhaiTra)
                    : $invoice->SoTienPhaiTra;
                $totalAmount += $amount;

                if ($invoice->TrangThai === 'paid') {
                    $totalPaid++;
                } else if ($invoice->TrangThai === 'pending') {
                    $totalPending++;
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'invoices' => $invoices,
                    'statistics' => [
                        'total_pending' => $totalPending,
                        'total_paid' => $totalPaid,
                        'total_amount' => $totalAmount,
                    ]
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Bác sĩ gọi lại bệnh nhân sau khi có kết quả XN (cho_ket_qua_xn -> examining).
     * PATCH /bacsi/lich-kham/{maLichKham}/tiep-tuc-kham
     */
    public function tiepTucKhamSauXn(Request $request, $maLichKham)
    {
        $maBacSi = $this->currentDoctorId($request);
        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $lichKham = LichKham::where('MaLichKham', $maLichKham)
            ->whereHas('lichLamViec', fn ($q) => $q->where('MaBacSi', $maBacSi))
            ->first();

        if (!$lichKham) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám'], 404);
        }

        if ($lichKham->TrangThai !== 'cho_ket_qua_xn') {
            return response()->json([
                'success' => false,
                'message' => 'Lịch khám không ở trạng thái chờ kết quả XN',
            ], 422);
        }

        $lichKham->update(['TrangThai' => 'examining']);
        AuditLogger::log('resume_after_lab', 'lichkham', $maLichKham, ['TrangThai' => 'cho_ket_qua_xn'], ['TrangThai' => 'examining'], $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã chuyển lịch khám sang tiếp tục khám',
            'data' => ['MaLichKham' => $lichKham->MaLichKham, 'TrangThai' => 'examining'],
        ]);
    }

    /**
     * Danh sách cảnh báo giá trị xét nghiệm nguy hiểm (Critical Value) chưa xác nhận.
     * GET /bacsi/critical-alerts
     */
    public function criticalAlerts(Request $request)
    {
        $maBacSi = $this->currentDoctorId($request);
        $account = $request->attributes->get('auth_account');
        $isAdmin = strtolower((string) ($account->VaiTro ?? '')) === 'admin';

        $query = DB::table('phieuchidinh as p')
            ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->where('p.la_gia_tri_nguy_hiem', true)
            ->whereNull('p.bs_da_nhan_luc')
            ->whereNull('p.deleted_at');

        if (!$isAdmin && $maBacSi) {
            $query->where(function ($q) use ($maBacSi) {
                $q->where('p.ma_bac_si_chi_dinh', $maBacSi)
                    ->orWhereNull('p.ma_bac_si_chi_dinh');
            });
        }

        $alerts = $query->select(
            'p.MaPhieu',
            'p.MaLichKham',
            'p.muc_uu_tien',
            'p.NgayChiDinh',
            'p.GhiChu',
            'lk.SoThuTu',
            DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
            DB::raw("(SELECT dv.TenDichVu FROM chitietphieuchidinh ct JOIN dichvu dv ON ct.MaDichVu = dv.MaDichVu WHERE ct.MaPhieu = p.MaPhieu ORDER BY ct.la_gia_tri_nguy_hiem DESC, ct.MaChiTietPhieu ASC LIMIT 1) as TenDichVu"),
            DB::raw("(SELECT ct.KetQua FROM chitietphieuchidinh ct WHERE ct.MaPhieu = p.MaPhieu ORDER BY ct.la_gia_tri_nguy_hiem DESC, ct.MaChiTietPhieu ASC LIMIT 1) as KetQua")
        )->orderByDesc('p.MaPhieu')->get();

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách cảnh báo giá trị nguy hiểm thành công',
            'data' => $alerts,
        ]);
    }

    /**
     * Bác sĩ xác nhận đã đọc kết quả xét nghiệm nguy hiểm (ACK trong 30 phút - MediCore 8.5).
     * POST /bacsi/phieu-chi-dinh/{maPhieu}/acknowledge
     */
    public function acknowledgeCritical(Request $request, $maPhieu)
    {
        $maBacSi = $this->currentDoctorId($request);
        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $phieu = PhieuChiDinh::where('MaPhieu', $maPhieu)->first();
        if (!$phieu) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu chỉ định'], 404);
        }

        if (!$phieu->la_gia_tri_nguy_hiem) {
            return response()->json(['success' => false, 'message' => 'Phiếu này không có cảnh báo giá trị nguy hiểm'], 422);
        }

        $phieu->update(['bs_da_nhan_luc' => Carbon::now()]);
        AuditLogger::log('acknowledge_critical', 'phieuchidinh', $maPhieu, null, ['bs_da_nhan_luc' => $phieu->bs_da_nhan_luc], $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã xác nhận tiếp nhận kết quả nguy hiểm',
            'data' => $phieu,
        ]);
    }

    /**
     * Danh sách kết quả CLS đã hoàn tất hôm nay của bác sĩ (phục vụ realtime notification).
     * GET /bacsi/cls-updates
     */
    public function clsUpdates(Request $request)
    {
        $maBacSi = $this->currentDoctorId($request);
        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $rows = DB::table('chitietphieuchidinh as ct')
            ->join('phieuchidinh as p', 'ct.MaPhieu', '=', 'p.MaPhieu')
            ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->leftJoin('taikhoan as tk_ktv', 'ct.xac_nhan_boi', '=', 'tk_ktv.MaTaiKhoan')
            ->where('llv.MaBacSi', $maBacSi)
            ->whereNull('p.deleted_at')
            ->where('ct.TrangThai', 'completed')
            ->whereBetween('ct.NgayCoKetQua', [today()->toDateString() . ' 00:00:00', today()->toDateString() . ' 23:59:59'])
            ->select(
                'ct.MaChiTietPhieu',
                'ct.MaPhieu',
                'p.nguon_yeu_cau',
                'lk.MaLichKham',
                'lk.SoThuTu',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'dv.TenDichVu',
                'dv.loai_dich_vu',
                'dv.don_vi_ket_qua',
                'dv.gia_tri_tham_chieu_min',
                'dv.gia_tri_tham_chieu_max',
                'ct.ma_mau',
                'ct.loai_benh_pham',
                'ct.may_xet_nghiem',
                'ct.ChiSo',
                'ct.KetQua',
                'ct.danh_gia',
                'ct.muc_do_danh_gia',
                'ct.danh_gia_bs',
                'ct.danh_gia_luc',
                'ct.la_gia_tri_nguy_hiem',
                'ct.FileKetQua',
                'ct.nhan_xet_bs_cdha',
                'ct.NgayCoKetQua',
                DB::raw("COALESCE(NULLIF(tk_ktv.ho_ten, ''), tk_ktv.email) as NguoiThucHien")
            )
            ->orderByDesc('ct.NgayCoKetQua')
            ->limit(30)
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Bác sĩ điều trị đánh giá / ghi chú lâm sàng lên kết quả CLS.
     * POST /bacsi/phieu-chi-dinh/{maChiTietPhieu}/danh-gia
     */
    public function evaluateClsResult(Request $request, $maChiTietPhieu)
    {
        $maBacSi = $this->currentDoctorId($request);
        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $v = $request->validate([
            'muc_do_danh_gia' => 'required|in:binh_thuong,theo_doi,bat_thuong,can_lam_lai',
            'danh_gia_bs' => 'nullable|string|max:1000',
        ]);

        $updated = DB::table('chitietphieuchidinh')
            ->where('MaChiTietPhieu', $maChiTietPhieu)
            ->update([
                'muc_do_danh_gia' => $v['muc_do_danh_gia'],
                'danh_gia_bs' => $v['danh_gia_bs'] ?? null,
                'danh_gia_luc' => now(),
            ]);

        if (!$updated) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy chi tiết kết quả CLS'], 404);
        }

        AuditLogger::log('evaluate_cls_result', 'chitietphieuchidinh', $maChiTietPhieu, null, $v, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu đánh giá kết quả cận lâm sàng',
        ]);
    }
}
