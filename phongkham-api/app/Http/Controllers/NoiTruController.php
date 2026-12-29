<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NoiTruController extends Controller
{
    /**
     * Danh sách giường trống (kèm khoa, loại phòng, giá, BHYT) và giường đang chờ vệ sinh (RULE-10).
     * GET /noi-tru/giuong-trong
     */
    public function availableBeds()
    {
        $beds = DB::table('giuongbenh as gb')
            ->join('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('khu_dieu_tri as khu', 'pb.MaKhu', '=', 'khu.id')
            ->where('gb.TrangThai', 'trong')
            ->select(
                'gb.MaGiuong',
                'gb.MaPhong',
                'gb.TrangThai',
                'pb.TenPhong',
                'pb.LoaiPhong',
                'pb.GiaPhong',
                'pb.MaKhoa',
                'pb.MaKhu',
                'pb.duoc_bhyt_chi_tra',
                'k.TenKhoa',
                'khu.ten_khu',
                'khu.tang'
            )
            ->orderBy('pb.MaPhong')
            ->orderBy('gb.MaGiuong')
            ->get();

        $cleaningBeds = DB::table('giuongbenh as gb')
            ->join('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('khu_dieu_tri as khu', 'pb.MaKhu', '=', 'khu.id')
            ->where('gb.TrangThai', 'bao_tri')
            ->select(
                'gb.MaGiuong',
                'gb.MaPhong',
                'gb.TrangThai',
                'pb.TenPhong',
                'pb.LoaiPhong',
                'pb.GiaPhong',
                'k.TenKhoa',
                'khu.ten_khu',
                'khu.tang'
            )
            ->orderBy('pb.MaPhong')
            ->orderBy('gb.MaGiuong')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $beds,
            'cleaning_beds' => $cleaningBeds,
        ]);
    }

    /**
     * Danh sách bệnh nhân đang điều trị nội trú.
     * GET /noi-tru/danh-sach
     */
    public function index()
    {
        $rows = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('khu_dieu_tri as khu', 'pb.MaKhu', '=', 'khu.id')
            ->where('nv.TrangThai', 'dang_dieu_tri')
            ->select(
                'nv.*',
                'bn.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.cccd',
                'bn.BHYT',
                'tk.sdt',
                'skb.ma_so_kham',
                'gb.TrangThai as TrangThaiGiuong',
                'pb.TenPhong',
                'pb.LoaiPhong',
                'pb.GiaPhong',
                'k.TenKhoa',
                'khu.ten_khu',
                'khu.tang'
            )
            ->orderByDesc('nv.MaNhapVien')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    /**
     * Nhập viện và phân giường (hỗ trợ cả nhập viện từ lịch khám lẫn nhập viện ĐỘT XUẤT theo MaBenhNhan - RULE-10).
     * POST /noi-tru/nhap-vien
     */
    public function admit(Request $request)
    {
        $validated = $request->validate([
            'MaLichKham' => 'nullable|integer|exists:lichkham,MaLichKham|required_without:MaBenhNhan',
            'MaBenhNhan' => 'nullable|integer|exists:benhnhan,MaBenhNhan|required_without:MaLichKham',
            'MaGiuong' => 'required|integer|exists:giuongbenh,MaGiuong',
            'LyDo' => 'required|string|max:1000',
            'nguon_nhap_vien' => 'nullable|in:ngoai_tru,cap_cuu,chuyen_vien,ke_hoach',
            'ma_icd10_chinh' => 'nullable|string|max:20',
            'nguoi_lien_he_khan' => 'nullable|string|max:100',
            'sdt_khan_cap' => 'nullable|string|max:20',
            'so_tien_tam_ung' => 'nullable|numeric|min:0',
        ]);

        $account = $request->attributes->get('auth_account');

        $result = DB::transaction(function () use ($validated, $account) {
            $bed = DB::table('giuongbenh')
                ->where('MaGiuong', $validated['MaGiuong'])
                ->lockForUpdate()
                ->first();

            if (!$bed || $bed->TrangThai !== 'trong') {
                abort(422, 'Giường này không ở trạng thái trống (có thể đang có bệnh nhân hoặc bảo trì)');
            }

            $maLichKham = $validated['MaLichKham'] ?? null;
            $maBenhNhan = $validated['MaBenhNhan'] ?? null;

            if ($maLichKham) {
                $lk = DB::table('lichkham')->where('MaLichKham', $maLichKham)->first();
                $maBenhNhan = $lk?->MaBenhNhan ?? $maBenhNhan;
            } else {
                // Nhập viện đột xuất không cần lịch khám trước -> tự tạo hồ sơ lượt khám trực tiếp
                $today = now()->toDateString();
                $llvId = DB::table('lichlamviec')
                    ->where('Ngay', $today)
                    ->where('trang_thai', '!=', 'da_huy')
                    ->orderBy('MaLichLamViec')
                    ->value('MaLichLamViec')
                    ?? DB::table('lichlamviec')->orderByDesc('MaLichLamViec')->value('MaLichLamViec');

                $maNvCheckIn = DB::table('nhanviencheckin')
                    ->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)
                    ->value('MaNhanVien');

                $maLichKham = DB::table('lichkham')->insertGetId([
                    'MaBenhNhan' => $maBenhNhan,
                    'MaLichLamViec' => $llvId,
                    'TrangThai' => 'examining',
                    'TrangThaiThanhToan' => 'unpaid',
                    'TongTien' => 0,
                    'ThoiDiemCheckIn' => now(),
                    'MaNhanVienCheckIn' => $maNvCheckIn,
                    'la_uu_tien' => 1,
                    'doi_tuong_uu_tien' => 'Nhập viện đột xuất',
                    'loai_kham' => 'truc_tiep',
                    'ly_do_kham' => $validated['LyDo'],
                ]);
            }

            // Đảm bảo có Sổ khám bệnh & cập nhật người liên hệ khẩn nếu có
            $maSoKham = null;
            if ($maBenhNhan) {
                $book = DB::table('so_kham_benh')->where('MaBenhNhan', $maBenhNhan)->first();
                if (!$book) {
                    $maSoKham = 'SKB-' . str_pad((string) $maBenhNhan, 6, '0', STR_PAD_LEFT);
                    DB::table('so_kham_benh')->insert([
                        'MaBenhNhan' => $maBenhNhan,
                        'ma_so_kham' => $maSoKham,
                        'ngay_cap' => now()->toDateString(),
                        'trang_thai' => 'hoat_dong',
                        'nguoi_lien_he_khan' => $validated['nguoi_lien_he_khan'] ?? null,
                        'sdt_khan_cap' => $validated['sdt_khan_cap'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $maSoKham = $book->ma_so_kham;
                    $bookUpd = [];
                    if (!empty($validated['nguoi_lien_he_khan'])) $bookUpd['nguoi_lien_he_khan'] = $validated['nguoi_lien_he_khan'];
                    if (!empty($validated['sdt_khan_cap'])) $bookUpd['sdt_khan_cap'] = $validated['sdt_khan_cap'];
                    if (!empty($bookUpd)) {
                        $bookUpd['updated_at'] = now();
                        DB::table('so_kham_benh')->where('id', $book->id)->update($bookUpd);
                    }
                }
            }

            $nguon = $validated['nguon_nhap_vien'] ?? (empty($validated['MaLichKham']) ? 'cap_cuu' : 'ngoai_tru');
            $id = DB::table('nhapvien')->insertGetId([
                'MaLichKham' => $maLichKham,
                'MaGiuong' => $validated['MaGiuong'],
                'NgayNhap' => now(),
                'LyDo' => $validated['LyDo'],
                'TrangThai' => 'dang_dieu_tri',
                'nguon_nhap_vien' => $nguon,
                'ma_icd10_chinh' => $validated['ma_icd10_chinh'] ?? null,
            ]);

            DB::table('giuongbenh')
                ->where('MaGiuong', $validated['MaGiuong'])
                ->update(['TrangThai' => 'co_benh_nhan']);

            $phong = DB::table('phongbenh as pb')
                ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
                ->where('pb.MaPhong', $bed->MaPhong)
                ->select('pb.*', 'k.TenKhoa')
                ->first();
            $giaPhong = (float) ($phong?->GiaPhong ?? 0);

            DB::table('lich_su_chuyen_giuong')->insert([
                'MaNhapVien' => $id,
                'MaGiuong' => $validated['MaGiuong'],
                'MaPhong' => $bed->MaPhong,
                'don_gia_ngay' => $giaPhong,
                'tu_luc' => now(),
                'ly_do' => $validated['LyDo'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $tamUng = (float) ($validated['so_tien_tam_ung'] ?? 0);
            if ($tamUng > 0 && $maBenhNhan) {
                DB::table('tam_ung_noi_tru')->insert([
                    'MaBenhNhan' => $maBenhNhan,
                    'ma_nhap_vien' => $id,
                    'so_tien' => $tamUng,
                    'phuong_thuc' => 'tien_mat',
                    'trang_thai' => 'cho_thu',
                    'ghi_chu' => 'Tạm ứng nhập viện ban đầu (Lễ tân lập)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $bn = $maBenhNhan ? DB::table('benhnhan as b')
                ->leftJoin('taikhoan as t', 'b.MaTaiKhoan', '=', 't.MaTaiKhoan')
                ->where('b.MaBenhNhan', $maBenhNhan)
                ->select(
                    DB::raw("TRIM(CONCAT(COALESCE(b.ho,''), ' ', COALESCE(b.ten,''))) as HoTen"),
                    'b.ngaysinh', 'b.gioitinh', 'b.cccd', 'b.BHYT', 't.sdt'
                )->first() : null;

            return [
                'id' => $id,
                'record' => DB::table('nhapvien')->where('MaNhapVien', $id)->first(),
                'extra' => [
                    'MaBenhNhan' => $maBenhNhan,
                    'TenBenhNhan' => $bn?->HoTen,
                    'sdt' => $bn?->sdt,
                    'cccd' => $bn?->cccd,
                    'BHYT' => $bn?->BHYT,
                    'ma_so_kham' => $maSoKham,
                    'TenPhong' => $phong?->TenPhong,
                    'LoaiPhong' => $phong?->LoaiPhong,
                    'GiaPhong' => $giaPhong,
                    'TenKhoa' => $phong?->TenKhoa,
                    'so_tien_tam_ung' => $tamUng,
                    'nguoi_lien_he_khan' => $validated['nguoi_lien_he_khan'] ?? null,
                    'sdt_khan_cap' => $validated['sdt_khan_cap'] ?? null,
                ],
            ];
        });

        AuditLogger::log('admit_inpatient', 'nhapvien', $result['id'], null, $result['record'], $request);

        return response()->json([
            'success' => true,
            'message' => 'Nhập viện và phân giường thành công (Mã NV #' . $result['id'] . ')',
            'data' => array_merge((array) $result['record'], $result['extra']),
        ], 201);
    }

    /**
     * Bác sĩ ra y lệnh hàng ngày cho bệnh nhân nội trú (MediCore 10.4).
     * POST /noi-tru/{maNhapVien}/y-lenh
     */
    public function addOrder(Request $request, $maNhapVien)
    {
        $validated = $request->validate([
            'loai_y_lenh' => 'required|in:thuoc,xet_nghiem,che_do_an,theo_doi,vat_ly_tri_lieu,han_che',
            'noi_dung' => 'required|string',
            'muc_uu_tien' => 'nullable|in:thuong,khan,ngay',
            'MaThuoc' => 'nullable|integer|exists:thuoc,MaThuoc',
            'so_luong' => 'nullable|integer|min:1|max:500',
        ]);

        $account = $request->attributes->get('auth_account');
        $maBacSi = DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)->value('MaBacSi');

        $maThuoc = $validated['MaThuoc'] ?? null;
        $soLuong = $validated['so_luong'] ?? null;
        $trangThaiDuoc = null;

        if ($validated['loai_y_lenh'] === 'thuoc') {
            // Tự động nhận diện MaThuoc từ nội dung nếu form chỉ nhập văn bản (VD: "Paracetamol 500mg x 2 viên")
            if (!$maThuoc) {
                $contentLower = mb_strtolower($validated['noi_dung']);
                $drugs = DB::table('thuoc')->select('MaThuoc', 'TenThuoc')->get();
                foreach ($drugs as $d) {
                    $drugName = mb_strtolower(trim((string) $d->TenThuoc));
                    if ($drugName !== '' && str_contains($contentLower, $drugName)) {
                        $maThuoc = (int) $d->MaThuoc;
                        break;
                    }
                }
            }
            if ($maThuoc) {
                $soLuong = $soLuong ?: 1;
                $trangThaiDuoc = 'cho_duoc_xuat';
            }
        }

        $insertData = [
            'MaNhapVien' => $maNhapVien,
            'MaBacSi' => $maBacSi,
            'loai_y_lenh' => $validated['loai_y_lenh'],
            'noi_dung' => $validated['noi_dung'],
            'muc_uu_tien' => $validated['muc_uu_tien'] ?? 'thuong',
            'trang_thai' => 'chua_thuc_hien',
            'created_at' => now(),
        ];
        if ($maThuoc) {
            $insertData['MaThuoc'] = $maThuoc;
            $insertData['so_luong'] = $soLuong;
            $insertData['trang_thai_duoc'] = $trangThaiDuoc;
        }

        $id = DB::table('y_lenh')->insertGetId($insertData);

        $record = DB::table('y_lenh')->where('id', $id)->first();
        AuditLogger::log('create', 'y_lenh', $id, null, $record, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo y lệnh nội trú',
            'data' => $record,
        ], 201);
    }

    /**
     * Y tá / Bác sĩ ghi nhật ký theo dõi điều dưỡng hàng ngày (MediCore 10.4).
     * POST /noi-tru/{maNhapVien}/theo-doi
     */
    public function addMonitoringNote(Request $request, $maNhapVien)
    {
        $validated = $request->validate([
            'TinhTrang' => 'required|string',
            'GhiChu' => 'nullable|string',
            'MaBacSi' => 'nullable|integer',
        ]);

        $account = $request->attributes->get('auth_account');
        $maBacSi = $validated['MaBacSi'] ?? (DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)->value('MaBacSi') ?? 0);

        $id = DB::table('theodoinoitru')->insertGetId([
            'MaNhapVien' => $maNhapVien,
            'MaBacSi' => $maBacSi,
            'NgayGio' => now(),
            'TinhTrang' => $validated['TinhTrang'],
            'GhiChu' => $validated['GhiChu'] ?? null,
        ]);

        $record = DB::table('theodoinoitru')->where('MaTheoDoi', $id)->first();
        AuditLogger::log('create', 'theodoinoitru', $id, null, $record, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã ghi nhật ký theo dõi nội trú',
            'data' => $record,
        ], 201);
    }

    /**
     * Xuất viện — chuyển giường sang trạng thái bao_tri theo RULE-10 (MediCore 10.6).
     * POST /noi-tru/{maNhapVien}/xuat-vien
     */
    public function discharge(Request $request, $maNhapVien)
    {
        $validated = $request->validate([
            'TinhTrangRaVien' => 'required|string|max:255',
            'LoiCanDan' => 'nullable|string',
            'kieu_xuat_vien' => 'nullable|in:khoi_phuc,on_dinh_ra_vien,chuyen_vien,tu_vong,tu_xin_ra,trai_chi_dinh',
        ]);

        $account = $request->attributes->get('auth_account');
        $maBacSi = DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)->value('MaBacSi');

        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Chỉ bác sĩ mới được ký cho ra viện'], 403);
        }

        $nhapVien = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('giuongbenh as g', 'nv.MaGiuong', '=', 'g.MaGiuong')
            ->leftJoin('phongbenh as p', 'g.MaPhong', '=', 'p.MaPhong')
            ->where('nv.MaNhapVien', $maNhapVien)
            ->select('nv.*', 'lk.MaBenhNhan', 'p.GiaPhong')
            ->first();
        if (!$nhapVien) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhập viện'], 404);
        }
        if (in_array($nhapVien->TrangThai, ['da_xuat_vien', 'cho_quyet_toan'], true)) {
            return response()->json(['success' => false, 'message' => 'Bệnh nhân đã được cho xuất viện hoặc đang chờ quyết toán'], 422);
        }

        // Ràng buộc nghiệp vụ: Không cho xuất viện khi còn phiếu XN/CĐHA chưa có kết quả (trừ chuyển viện / tự xin ra)
        $kieu = $validated['kieu_xuat_vien'] ?? 'khoi_phuc';
        if (!in_array($kieu, ['chuyen_vien', 'tu_xin_ra'], true)) {
            $pendingCls = DB::table('phieuchidinh')
                ->where('MaLichKham', $nhapVien->MaLichKham)
                ->whereNull('deleted_at')
                ->whereNotIn('TrangThai', ['HoanThanh', 'DaHuy', 'completed'])
                ->count();
            if ($pendingCls > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Còn {$pendingCls} phiếu xét nghiệm/CĐHA chưa có kết quả. Chưa thể cho bệnh nhân xuất viện.",
                ], 422);
            }
        }

        $soNgayNam = max(1, (int) \Carbon\Carbon::parse($nhapVien->NgayNhap ?? now())->startOfDay()->diffInDays(now()->startOfDay()) + 1);
        $giaPhong = (float) ($nhapVien->GiaPhong ?? 500000);
        $tienPhong = $soNgayNam * $giaPhong;

        $settlement = DB::transaction(function () use ($maNhapVien, $nhapVien, $validated, $maBacSi, $tienPhong) {
            $id = DB::table('xuatvien')->insertGetId([
                'MaNhapVien' => $maNhapVien,
                'NgayXuatVien' => now(),
                'TinhTrangRaVien' => $validated['TinhTrangRaVien'],
                'LoiCanDan' => $validated['LoiCanDan'] ?? null,
                'kieu_xuat_vien' => $validated['kieu_xuat_vien'] ?? 'khoi_phuc',
                'MaBacSiChoRaVien' => $maBacSi,
            ]);

            DB::table('nhapvien')
                ->where('MaNhapVien', $maNhapVien)
                ->update(['TrangThai' => 'cho_quyet_toan']);

            if (!empty($nhapVien->MaGiuong)) {
                DB::table('giuongbenh')
                    ->where('MaGiuong', $nhapVien->MaGiuong)
                    ->update(['TrangThai' => 'bao_tri']);
            }

            DB::table('lich_su_chuyen_giuong')
                ->where('MaNhapVien', $maNhapVien)
                ->whereNull('den_luc')
                ->update(['den_luc' => now(), 'updated_at' => now()]);

            // Tự động cộng tiền giường vào hóa đơn & đối trừ tạm ứng (MediCore 10.5 & 10.6)
            $hoaDon = DB::table('hoadon')
                ->where('MaLichKham', $nhapVien->MaLichKham)
                ->whereNull('deleted_at')
                ->first();

            if (!$hoaDon) {
                $maHoaDon = DB::table('hoadon')->insertGetId([
                    'MaLichKham' => $nhapVien->MaLichKham,
                    'MaBenhNhan' => $nhapVien->MaBenhNhan,
                    'TongTien' => $tienPhong,
                    'SoTienPhaiTra' => $tienPhong,
                    'TrangThai' => 'unpaid',
                    'NgayTao' => now(),
                ]);
                $tongTien = $tienPhong;
                $daCoc = 0.0;
            } else {
                $maHoaDon = $hoaDon->MaHoaDon;
                $tongTien = (float) $hoaDon->TongTien + $tienPhong;
                $daCoc = (float) ($hoaDon->da_coc ?? 0);
            }

            $tongTamUng = (float) DB::table('thanhtoan')
                ->where('MaHoaDon', $maHoaDon)
                ->where('loai_giao_dich', 'tam_ung')
                ->where('TrangThai', 'thanh_cong')
                ->sum('SoTien');

            $conPhaiTra = max(0.0, $tongTien - $daCoc - $tongTamUng);
            $hoanLai = max(0.0, ($tongTamUng + $daCoc) - $tongTien);

            $trangThaiHd = $conPhaiTra <= 0 ? ($hoanLai > 0 ? 'da_hoan' : 'paid') : ($tongTamUng > 0 ? 'thanh_toan_1_phan' : 'unpaid');

            DB::table('hoadon')->where('MaHoaDon', $maHoaDon)->update([
                'TongTien' => $tongTien,
                'SoTienPhaiTra' => $conPhaiTra,
                'TrangThai' => $trangThaiHd,
            ]);

            if ($hoanLai > 0) {
                DB::table('thanhtoan')->insert([
                    'MaHoaDon' => $maHoaDon,
                    'SoTien' => $hoanLai,
                    'PhuongThuc' => 'hoan',
                    'TrangThai' => 'da_hoan',
                    'loai_giao_dich' => 'hoan_tam_ung',
                    'ThoiDiem' => now(),
                ]);
            }

            return [
                'MaXuatVien' => $id,
                'MaHoaDon' => $maHoaDon,
                'tong_tam_ung' => $tongTamUng,
                'con_phai_tra' => $conPhaiTra,
                'hoan_lai' => $hoanLai,
            ];
        });

        AuditLogger::log('discharge', 'xuatvien', $settlement['MaXuatVien'], null, [
            'MaNhapVien' => $maNhapVien,
            'MaGiuong' => $nhapVien->MaGiuong,
            'giuong_trang_thai' => 'bao_tri',
            'so_ngay_nam' => $soNgayNam,
            'tien_phong' => $tienPhong,
            'con_phai_tra' => $settlement['con_phai_tra'],
            'hoan_lai' => $settlement['hoan_lai'],
        ], $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã xuất viện, chốt tiền giường & đối trừ tạm ứng, chuyển giường sang bảo trì vệ sinh',
            'data' => [
                'MaXuatVien' => $settlement['MaXuatVien'],
                'MaHoaDon' => $settlement['MaHoaDon'],
                'TrangThaiGiuong' => 'bao_tri',
                'so_ngay_nam' => $soNgayNam,
                'tien_phong' => $tienPhong,
                'tong_tam_ung' => $settlement['tong_tam_ung'],
                'so_tien_phai_tra' => $settlement['con_phai_tra'],
                'so_tien_hoan_lai' => $settlement['hoan_lai'],
            ],
        ]);
    }

    /**
     * Hoàn tất vệ sinh giường sau xuất viện (bao_tri -> trong - RULE-10).
     * POST /noi-tru/giuong/{maGiuong}/hoan-tat-ve-sinh
     */
    public function markBedReady(Request $request, $maGiuong)
    {
        $bed = DB::table('giuongbenh')->where('MaGiuong', $maGiuong)->first();
        if (!$bed) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy giường'], 404);
        }

        DB::table('giuongbenh')->where('MaGiuong', $maGiuong)->update(['TrangThai' => 'trong']);
        AuditLogger::log('bed_ready', 'giuongbenh', $maGiuong, ['TrangThai' => $bed->TrangThai], ['TrangThai' => 'trong'], $request);

        return response()->json([
            'success' => true,
            'message' => 'Giường đã vệ sinh xong và sẵn sàng đón bệnh nhân mới',
        ]);
    }

    /**
     * Danh sách phân công trực 24/7 (MediCore 10.3).
     * GET /noi-tru/lich-truc
     */
    public function dutyRoster(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $curDoc = $account ? DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->first() : null;
        $isChief = $curDoc && (bool) ($curDoc->la_truong_khoa ?? false);
        $myKhoaId = $curDoc->MaKhoa ?? null;
        $myKhoaName = $myKhoaId ? DB::table('khoa')->where('MaKhoa', $myKhoaId)->value('TenKhoa') : null;

        $query = DB::table('phan_cong_truc as pct')
            ->join('taikhoan as tk', 'pct.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('bacsi as bs', 'tk.MaTaiKhoan', '=', 'bs.MaTaiKhoan')
            ->leftJoin('khoa as k', 'pct.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('khu_dieu_tri as khu', 'pct.MaKhoa', '=', 'khu.MaKhoa')
            ->leftJoin('cakham as ck', 'pct.MaCa', '=', 'ck.MaCa')
            ->select(
                'pct.*',
                'tk.email',
                'tk.sdt',
                'tk.VaiTro',
                DB::raw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))), ''), NULLIF(tk.ho_ten, ''), tk.email) as HoTen"),
                'bs.ChuyenKhoa',
                'bs.la_truong_khoa',
                'k.TenKhoa',
                'khu.ten_khu',
                'khu.tang',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc'
            )
            ->orderByDesc('pct.ngay')
            ->orderBy('pct.MaCa');

        $isMobileClient = strtolower(trim((string) $request->header('X-Client-Platform', ''))) === 'mobile';
        if (($request->boolean('mine') || ($isMobileClient && !$request->boolean('dept_only') && !$request->boolean('all'))) && $account) {
            $query->where('pct.MaTaiKhoan', $account->MaTaiKhoan);
        } elseif ($request->boolean('dept_only') && $myKhoaId) {
            $query->where('pct.MaKhoa', $myKhoaId);
        }

        if ($request->filled('ngay')) {
            $query->whereDate('pct.ngay', $request->string('ngay')->toString());
        }
        if ($request->filled('tu_ngay') && $request->filled('den_ngay')) {
            $query->whereDate('pct.ngay', '>=', $request->string('tu_ngay')->toString())
                  ->whereDate('pct.ngay', '<=', $request->string('den_ngay')->toString());
        }
        if ($request->filled('ma_khoa')) {
            $query->where('pct.MaKhoa', (int) $request->query('ma_khoa'));
        }
        if ($request->filled('loai_truc')) {
            $query->where('pct.loai_truc', $request->string('loai_truc')->toString());
        }
        if ($request->filled('vai_tro')) {
            $query->where('tk.VaiTro', $request->string('vai_tro')->toString());
        }

        $rows = $query->limit(150)->get();

        // Đếm số bệnh nhân đang điều trị nội trú theo từng Khoa để bác sĩ trực nắm tình hình
        $inpatientByDept = DB::table('nhapvien as nv')
            ->join('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->join('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->where('nv.TrangThai', 'dang_dieu_tri')
            ->select('pb.MaKhoa', DB::raw('COUNT(*) as cnt'))
            ->groupBy('pb.MaKhoa')
            ->pluck('cnt', 'MaKhoa');

        $myAccId = $account->MaTaiKhoan ?? 0;
        $rows = $rows->map(function ($r) use ($inpatientByDept, $myAccId, $isChief, $myKhoaId) {
            $r->is_mine = ((int) $r->MaTaiKhoan === (int) $myAccId);
            $r->can_manage = ($isChief && $myKhoaId && (int) $r->MaKhoa === (int) $myKhoaId);
            $r->so_bn_noi_tru_khoa = (int) ($inpatientByDept[$r->MaKhoa] ?? 0);
            return $r;
        });

        // Thống kê công bằng chia ca trực trong tháng của các Bác sĩ & Y tá thuộc khoa/khu hiện tại
        $deptFairness = collect();
        if ($myKhoaId) {
            $monthStart = today()->startOfMonth()->toDateString();
            $deptDocs = DB::table('bacsi as bs')
                ->join('taikhoan as tk', 'bs.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
                ->where('bs.MaKhoa', $myKhoaId)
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

            $deptNurses = DB::table('taikhoan as tk')
                ->leftJoin('khu_dieu_tri as kz', 'tk.MaKhu', '=', 'kz.id')
                ->where('tk.VaiTro', 'yta')
                ->where(function ($q) use ($myKhoaId) {
                    $q->where('tk.MaKhoa', $myKhoaId)
                        ->orWhere('kz.MaKhoa', $myKhoaId);
                })
                ->orderBy('tk.ho_ten')
                ->select(
                    'tk.MaTaiKhoan',
                    'tk.sdt',
                    'tk.email',
                    DB::raw("COALESCE(NULLIF(tk.ho_ten, ''), tk.email) as HoTen"),
                    'kz.ten_khu',
                    'kz.tang'
                )
                ->get();

            $deptAccIds = array_values(array_unique(array_merge(
                $deptDocs->pluck('MaTaiKhoan')->all(),
                $deptNurses->pluck('MaTaiKhoan')->all()
            )));
            $monthDuties = empty($deptAccIds) ? collect() : DB::table('phan_cong_truc')
                ->whereIn('MaTaiKhoan', $deptAccIds)
                ->where('ngay', '>=', $monthStart)
                ->get()
                ->groupBy('MaTaiKhoan');

            $docRows = $deptDocs->map(function ($d) use ($monthDuties) {
                $list = $monthDuties->get($d->MaTaiKhoan, collect());
                return [
                    'MaBacSi' => $d->MaBacSi,
                    'MaTaiKhoan' => $d->MaTaiKhoan,
                    'VaiTro' => 'bacsi',
                    'HoTen' => $d->HoTen,
                    'BangCap' => $d->BangCap,
                    'la_truong_khoa' => (bool) $d->la_truong_khoa,
                    'ten_khu' => null,
                    'sdt' => $d->sdt,
                    'total' => $list->count(),
                    'thuong' => $list->where('loai_truc', 'thuong')->count(),
                    'cuoi_tuan' => $list->where('loai_truc', 'cuoi_tuan')->count(),
                    'ngay_le' => $list->where('loai_truc', 'ngay_le')->count(),
                    'confirmed' => $list->where('da_xac_nhan', 1)->count(),
                    'pending' => $list->where('da_xac_nhan', 0)->count(),
                ];
            });

            $nurseRows = $deptNurses->map(function ($n) use ($monthDuties) {
                $list = $monthDuties->get($n->MaTaiKhoan, collect());
                return [
                    'MaBacSi' => null,
                    'MaTaiKhoan' => $n->MaTaiKhoan,
                    'VaiTro' => 'yta',
                    'HoTen' => $n->HoTen,
                    'BangCap' => 'Điều dưỡng',
                    'la_truong_khoa' => false,
                    'ten_khu' => $n->ten_khu,
                    'sdt' => $n->sdt,
                    'total' => $list->count(),
                    'thuong' => $list->where('loai_truc', 'thuong')->count(),
                    'cuoi_tuan' => $list->where('loai_truc', 'cuoi_tuan')->count(),
                    'ngay_le' => $list->where('loai_truc', 'ngay_le')->count(),
                    'confirmed' => $list->where('da_xac_nhan', 1)->count(),
                    'pending' => $list->where('da_xac_nhan', 0)->count(),
                ];
            });

            $deptFairness = $docRows->concat($nurseRows)->values();
        }

        $shiftsCatalog = DB::table('cakham')
            ->where('TrangThai', 'active')
            ->orderBy('MaCa')
            ->get(['MaCa', 'TenCa', 'GioBatDau', 'GioKetThuc']);

        return response()->json([
            'success' => true,
            'data' => $rows,
            'meta' => [
                'is_chief' => $isChief,
                'my_khoa_id' => $myKhoaId,
                'my_khoa_name' => $myKhoaName,
                'shifts_catalog' => $shiftsCatalog,
                'dept_fairness' => $deptFairness,
            ],
        ]);
    }

    /**
     * Phân công ca trực 24/7 (MediCore 10.3).
     * POST /noi-tru/lich-truc
     */
    public function assignDuty(Request $request)
    {
        $v = $request->validate([
            'MaTaiKhoan' => 'required|integer|exists:taikhoan,MaTaiKhoan',
            'MaKhoa' => 'nullable|integer|exists:khoa,MaKhoa',
            'ngay' => 'required|date',
            'MaCa' => 'required|integer|exists:cakham,MaCa',
            'loai_truc' => 'nullable|in:thuong,cuoi_tuan,ngay_le',
        ]);

        $onApprovedLeave = DB::table('don_xin_nghi_doi_ca')
            ->where('MaTaiKhoan', $v['MaTaiKhoan'])
            ->where('loai', 'nghi_phep')
            ->where('trang_thai', 'da_duyet')
            ->where('tu_ngay', '<=', $v['ngay'])
            ->where('den_ngay', '>=', $v['ngay'])
            ->exists();
        if ($onApprovedLeave) {
            return response()->json(['success' => false, 'message' => 'Nhân sự đang có đơn nghỉ phép đã duyệt trong ngày này'], 422);
        }

        $dupDuty = DB::table('phan_cong_truc')
            ->where('MaTaiKhoan', $v['MaTaiKhoan'])
            ->where('ngay', $v['ngay'])
            ->where('MaCa', $v['MaCa'])
            ->exists();
        if ($dupDuty) {
            return response()->json(['success' => false, 'message' => 'Nhân sự này đã được phân công trực ca này trong ngày rồi'], 422);
        }

        DB::table('phan_cong_truc')->insert([
            'MaTaiKhoan' => $v['MaTaiKhoan'],
            'ngay' => $v['ngay'],
            'MaCa' => $v['MaCa'],
            'MaKhoa' => $v['MaKhoa'] ?? null,
            'loai_truc' => $v['loai_truc'] ?? 'thuong',
            'da_xac_nhan' => 0,
            'xac_nhan_luc' => null,
            'updated_at' => now(),
            'created_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Đã phân công lịch trực thành công'], 201);
    }

    /**
     * Nhân viên xác nhận ca trực.
     * POST /noi-tru/lich-truc/{id}/xac-nhan
     */
    public function confirmDuty(Request $request, $id)
    {
        $account = $request->attributes->get('auth_account');
        $row = DB::table('phan_cong_truc')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy ca trực'], 404);
        }
        if ($account && (int) $row->MaTaiKhoan !== (int) $account->MaTaiKhoan && $account->VaiTro !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Bạn chỉ có thể xác nhận ca làm việc của chính mình'], 403);
        }

        DB::table('phan_cong_truc')->where('id', $id)->update([
            'da_xac_nhan' => true,
            'xac_nhan_luc' => now(),
            'updated_at' => now(),
        ]);
        return response()->json(['success' => true, 'message' => 'Đã xác nhận nhận ca làm việc']);
    }

    /**
     * Xóa phân công ca trực.
     * DELETE /noi-tru/lich-truc/{id}
     */
    public function deleteDuty($id)
    {
        $deleted = DB::table('phan_cong_truc')->where('id', $id)->delete();
        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy ca trực'], 404);
        }
        return response()->json(['success' => true, 'message' => 'Đã xóa phân công trực']);
    }

    /**
     * Đóng tạm ứng viện phí nội trú nhiều lần (MediCore 10.5).
     * POST /noi-tru/{maNhapVien}/tam-ung
     */
    public function addAdvancePayment(Request $request, $maNhapVien)
    {
        $v = $request->validate([
            'so_tien' => 'required|numeric|min:1000',
            'phuong_thuc' => 'nullable|string|max:50',
            'khoa_idempotency' => 'nullable|string|max:64',
        ]);

        $nhapVien = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->where('nv.MaNhapVien', $maNhapVien)
            ->select('nv.*', 'lk.MaBenhNhan')
            ->first();

        if (!$nhapVien) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhập viện'], 404);
        }

        if (!empty($v['khoa_idempotency'])) {
            $dup = DB::table('thanhtoan')->where('khoa_idempotency', $v['khoa_idempotency'])->first();
            if ($dup) {
                return response()->json(['success' => true, 'message' => 'Giao dịch tạm ứng đã được ghi nhận trước đó', 'data' => $dup]);
            }
        }

        $hoaDon = DB::table('hoadon')
            ->where('MaLichKham', $nhapVien->MaLichKham)
            ->whereNull('deleted_at')
            ->first();

        if (!$hoaDon) {
            $maHoaDon = DB::table('hoadon')->insertGetId([
                'MaLichKham' => $nhapVien->MaLichKham,
                'MaBenhNhan' => $nhapVien->MaBenhNhan,
                'TongTien' => 0,
                'SoTienPhaiTra' => 0,
                'TrangThai' => 'thanh_toan_1_phan',
                'NgayTao' => now(),
            ]);
        } else {
            $maHoaDon = $hoaDon->MaHoaDon;
            DB::table('hoadon')->where('MaHoaDon', $maHoaDon)->update(['TrangThai' => 'thanh_toan_1_phan']);
        }

        $account = $request->attributes->get('auth_account');
        $maThuNgan = DB::table('nhanvienthungan')->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)->value('MaThuNgan');

        $maThanhToan = DB::table('thanhtoan')->insertGetId([
            'MaHoaDon' => $maHoaDon,
            'MaThuNgan' => $maThuNgan,
            'SoTien' => $v['so_tien'],
            'PhuongThuc' => $v['phuong_thuc'] ?? 'tien_mat',
            'TrangThai' => 'thanh_cong',
            'loai_giao_dich' => 'tam_ung',
            'khoa_idempotency' => $v['khoa_idempotency'] ?? null,
            'ThoiDiem' => now(),
        ]);

        AuditLogger::log('inpatient_advance', 'thanhtoan', $maThanhToan, null, ['MaHoaDon' => $maHoaDon, 'SoTien' => $v['so_tien']], $request);

        // Đồng bộ thông báo realtime sang App Bệnh nhân
        try {
            $bnAccId = DB::table('benhnhan')->where('MaBenhNhan', $nhapVien->MaBenhNhan)->value('MaTaiKhoan');
            if ($bnAccId) {
                \App\Services\NotificationService::send(
                    (int) $bnAccId,
                    'thong_bao_chung',
                    'Xác nhận tạm ứng viện phí nội trú',
                    'Bệnh viện đã ghi nhận khoản tạm ứng ' . number_format((float) $v['so_tien'], 0, ',', '.') . ' đ cho hồ sơ nhập viện #' . $maNhapVien . '.'
                );
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã ghi nhận tạm ứng viện phí nội trú (' . number_format((float) $v['so_tien'], 0, ',', '.') . ' đ)',
            'data' => ['MaThanhToan' => $maThanhToan, 'MaHoaDon' => $maHoaDon],
        ], 201);
    }

    /**
     * Tính bảng kê chi tiết chi phí nội trú:
     * 1) Tiền giường theo từng chặng chuyển giường (lich_su_chuyen_giuong)
     * 2) Chi phí CLS phát sinh trong đợt khám/nằm viện
     * 3) Chi phí Y lệnh thuốc nội trú đã xuất kho FEFO
     */
    private function buildInpatientCostBreakdown(int $maNhapVien, int $maLichKham, ?object $nvRow = null): array
    {
        $items = [];

        // 1. Tiền giường theo từng chặng
        $segments = DB::table('lich_su_chuyen_giuong as ls')
            ->leftJoin('phongbenh as pb', 'ls.MaPhong', '=', 'pb.MaPhong')
            ->where('ls.MaNhapVien', $maNhapVien)
            ->orderBy('ls.tu_luc')
            ->select('ls.*', 'pb.TenPhong', 'pb.LoaiPhong', 'pb.duoc_bhyt_chi_tra')
            ->get();

        $totalDays = 0;
        $bedTotal = 0.0;
        if ($segments->isNotEmpty()) {
            foreach ($segments as $seg) {
                $start = \Carbon\Carbon::parse($seg->tu_luc);
                $end = $seg->den_luc ? \Carbon\Carbon::parse($seg->den_luc) : now();
                $days = max(1, (int) ceil($start->diffInHours($end) / 24));
                $price = (float) ($seg->don_gia_ngay ?? 0);
                $amt = $days * $price;
                $totalDays += $days;
                $bedTotal += $amt;
                $bhytOk = (bool) ($seg->duoc_bhyt_chi_tra ?? true);
                $items[] = [
                    'Loai' => 'giuong_noi_tru',
                    'MaThamChieu' => (int) $seg->MaGiuong,
                    'TenHienThi' => "Giường #{$seg->MaGiuong} ({$seg->TenPhong}" . ($seg->LoaiPhong ? " - {$seg->LoaiPhong}" : '') . ")",
                    'SoLuong' => $days,
                    'DonGia' => $price,
                    'ThanhTien' => $amt,
                    'duoc_bhyt_chi_tra' => $bhytOk,
                ];
            }
        } elseif ($nvRow) {
            $start = \Carbon\Carbon::parse($nvRow->NgayNhap ?? now());
            $end = !empty($nvRow->NgayXuatVien) ? \Carbon\Carbon::parse($nvRow->NgayXuatVien) : now();
            $days = max(1, (int) ceil($start->diffInHours($end) / 24));
            $price = (float) ($nvRow->GiaPhong ?? 0);
            $bedTotal = $days * $price;
            $totalDays = $days;
            $items[] = [
                'Loai' => 'giuong_noi_tru',
                'MaThamChieu' => (int) ($nvRow->MaGiuong ?? 0),
                'TenHienThi' => 'Tiền giường nội trú',
                'SoLuong' => $days,
                'DonGia' => $price,
                'ThanhTien' => $bedTotal,
                'duoc_bhyt_chi_tra' => (bool) ($nvRow->duoc_bhyt_chi_tra ?? true),
            ];
        }

        // 2. Chi phí CLS gắn với lượt khám
        $clsRows = DB::table('phieuchidinh as pcd')
            ->join('chitietphieuchidinh as ct', 'pcd.MaPhieu', '=', 'ct.MaPhieu')
            ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
            ->where('pcd.MaLichKham', $maLichKham)
            ->whereNull('pcd.deleted_at')
            ->whereNotIn('pcd.TrangThai', ['DaHuy'])
            ->select('dv.MaDichVu', 'dv.TenDichVu', 'dv.Gia', 'dv.duoc_bhyt_chi_tra')
            ->get();

        $clsTotal = 0.0;
        foreach ($clsRows as $c) {
            $p = (float) ($c->Gia ?? 0);
            $clsTotal += $p;
            $items[] = [
                'Loai' => 'cls_noi_tru',
                'MaThamChieu' => (int) $c->MaDichVu,
                'TenHienThi' => "CLS: {$c->TenDichVu}",
                'SoLuong' => 1,
                'DonGia' => $p,
                'ThanhTien' => $p,
                'duoc_bhyt_chi_tra' => (bool) ($c->duoc_bhyt_chi_tra ?? true),
            ];
        }

        // 3. Chi phí Y lệnh thuốc nội trú đã được Dược xuất kho FEFO
        $drugOrders = DB::table('y_lenh as yl')
            ->join('thuoc as t', 'yl.MaThuoc', '=', 't.MaThuoc')
            ->where('yl.MaNhapVien', $maNhapVien)
            ->where('yl.loai_y_lenh', 'thuoc')
            ->where('yl.trang_thai_duoc', 'da_xuat_kho')
            ->select('yl.id', 't.MaThuoc', 't.TenThuoc', 't.Gia', 'yl.so_luong', 't.duoc_bhyt_chi_tra')
            ->get();

        $drugTotal = 0.0;
        foreach ($drugOrders as $d) {
            $qty = max(1, (int) ($d->so_luong ?? 1));
            $p = (float) ($d->Gia ?? 0);
            $amt = $qty * $p;
            $drugTotal += $amt;
            $items[] = [
                'Loai' => 'thuoc_noi_tru',
                'MaThamChieu' => (int) $d->MaThuoc,
                'TenHienThi' => "Thuốc nội trú: {$d->TenThuoc}",
                'SoLuong' => $qty,
                'DonGia' => $p,
                'ThanhTien' => $amt,
                'duoc_bhyt_chi_tra' => (bool) ($d->duoc_bhyt_chi_tra ?? true),
            ];
        }

        $grandTotal = $bedTotal + $clsTotal + $drugTotal;
        $bhytEligible = array_reduce($items, fn($carry, $it) => $carry + ($it['duoc_bhyt_chi_tra'] ? $it['ThanhTien'] : 0), 0.0);
        $nonBhyt = $grandTotal - $bhytEligible;

        return [
            'so_ngay_nam' => $totalDays,
            'tien_giuong' => $bedTotal,
            'tien_cls' => $clsTotal,
            'tien_thuoc_noi_tru' => $drugTotal,
            'tong_chi_phi' => $grandTotal,
            'chi_phi_trong_bhyt' => $bhytEligible,
            'chi_phi_yeu_cau' => $nonBhyt,
            'items' => $items,
            'segments' => $segments,
        ];
    }

    /**
     * Chuyển giường / chuyển phòng nội trú (VD: ICU -> Phòng thường), lưu lịch sử để tính tiền theo từng chặng.
     * POST /noi-tru/{maNhapVien}/chuyen-giuong
     */
    public function transferBed(Request $request, int $maNhapVien)
    {
        $v = $request->validate([
            'MaGiuongMoi' => 'required|integer|exists:giuongbenh,MaGiuong',
            'ly_do' => 'nullable|string|max:255',
        ]);

        $account = $request->attributes->get('auth_account');
        $nv = DB::table('nhapvien')->where('MaNhapVien', $maNhapVien)->first();
        if (!$nv || $nv->TrangThai !== 'dang_dieu_tri') {
            return response()->json(['success' => false, 'message' => 'Hồ sơ nhập viện không ở trạng thái đang điều trị'], 422);
        }
        if ((int) $nv->MaGiuong === (int) $v['MaGiuongMoi']) {
            return response()->json(['success' => false, 'message' => 'Giường mới trùng với giường hiện tại'], 422);
        }

        DB::transaction(function () use ($nv, $v, $maNhapVien, $account) {
            $newBed = DB::table('giuongbenh')->where('MaGiuong', $v['MaGiuongMoi'])->lockForUpdate()->first();
            if (!$newBed || $newBed->TrangThai !== 'trong') {
                abort(422, 'Giường mới không ở trạng thái trống');
            }

            // Đóng chặng giường cũ & chuyển giường cũ sang bảo trì vệ sinh
            DB::table('lich_su_chuyen_giuong')
                ->where('MaNhapVien', $maNhapVien)
                ->whereNull('den_luc')
                ->update(['den_luc' => now(), 'updated_at' => now()]);

            if ($nv->MaGiuong) {
                DB::table('giuongbenh')->where('MaGiuong', $nv->MaGiuong)->update(['TrangThai' => 'bao_tri']);
            }

            // Mở chặng giường mới & khóa giường mới
            $giaMoi = (float) (DB::table('phongbenh')->where('MaPhong', $newBed->MaPhong)->value('GiaPhong') ?? 0);
            DB::table('lich_su_chuyen_giuong')->insert([
                'MaNhapVien' => $maNhapVien,
                'MaGiuong' => $v['MaGiuongMoi'],
                'MaPhong' => $newBed->MaPhong,
                'don_gia_ngay' => $giaMoi,
                'tu_luc' => now(),
                'ly_do' => $v['ly_do'] ?? 'Chuyển giường / chuyển phòng nội trú',
                'chuyen_boi' => $account->MaTaiKhoan ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('giuongbenh')->where('MaGiuong', $v['MaGiuongMoi'])->update(['TrangThai' => 'co_benh_nhan']);
            DB::table('nhapvien')->where('MaNhapVien', $maNhapVien)->update(['MaGiuong' => $v['MaGiuongMoi']]);
        });

        AuditLogger::log('transfer_bed', 'nhapvien', $maNhapVien, ['MaGiuong' => $nv->MaGiuong], ['MaGiuong' => $v['MaGiuongMoi']], $request);

        return response()->json([
            'success' => true,
            'message' => "Đã chuyển sang Giường #{$v['MaGiuongMoi']} và chuyển giường cũ sang trạng thái vệ sinh",
        ]);
    }

    /**
     * Thu ngân xem danh sách nội trú kèm bảng kê chi phí tạm tính, tổng tạm ứng & số tiền chênh lệch quyết toán.
     * GET /noi-tru/bang-ke-tam-ung
     */
    public function advanceBillingSummary()
    {
        $rows = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('khu_dieu_tri as kz', 'pb.MaKhu', '=', 'kz.id')
            ->leftJoin('khoa as k', 'pb.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('xuatvien as xv', 'nv.MaNhapVien', '=', 'xv.MaNhapVien')
            ->orderByRaw("CASE WHEN nv.TrangThai = 'cho_quyet_toan' THEN 0 WHEN nv.TrangThai = 'dang_dieu_tri' THEN 1 ELSE 2 END")
            ->orderByDesc('nv.MaNhapVien')
            ->limit(60)
            ->select(
                'nv.*',
                'bn.MaBenhNhan',
                'bn.BHYT',
                'bn.ngaysinh',
                'bn.gioitinh',
                'skb.ma_so_kham',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as SdtBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'pb.TenPhong',
                'pb.LoaiPhong',
                'pb.GiaPhong',
                'pb.MaKhu',
                'pb.duoc_bhyt_chi_tra',
                'kz.ten_khu as TenKhu',
                'k.TenKhoa',
                'xv.NgayXuatVien',
                'xv.TinhTrangRaVien'
            )
            ->get();

        $lkIds = $rows->pluck('MaLichKham')->all();
        $invoicesByLk = empty($lkIds) ? collect() : DB::table('hoadon')
            ->whereIn('MaLichKham', $lkIds)
            ->whereNull('deleted_at')
            ->orderByDesc('MaHoaDon')
            ->get()
            ->unique('MaLichKham')
            ->keyBy('MaLichKham');

        $hdIds = $invoicesByLk->pluck('MaHoaDon')->all();
        $paymentsByHd = empty($hdIds) ? collect() : DB::table('thanhtoan')
            ->whereIn('MaHoaDon', $hdIds)
            ->where('TrangThai', 'thanh_cong')
            ->orderBy('ThoiDiem')
            ->get()
            ->groupBy('MaHoaDon');

        $enriched = $rows->map(function ($r) use ($invoicesByLk, $paymentsByHd) {
            $hd = $invoicesByLk->get($r->MaLichKham);
            $payments = $hd ? $paymentsByHd->get($hd->MaHoaDon, collect()) : collect();
            $advances = $payments->where('loai_giao_dich', 'tam_ung')->values();

            $bd = $this->buildInpatientCostBreakdown((int) $r->MaNhapVien, (int) $r->MaLichKham, $r);
            $totalEstimated = $bd['tong_chi_phi'];
            $bhytCovered = (float) ($hd->GiamBHYT ?? 0);
            $totalAdvance = (float) $advances->sum('SoTien');
            $balance = ($totalEstimated - $bhytCovered) - $totalAdvance;

            $r->MaHoaDon = $hd->MaHoaDon ?? null;
            $r->TrangThaiHoaDon = $hd->TrangThai ?? 'chua_tao';
            $r->so_ngay_nam = $bd['so_ngay_nam'];
            $r->tien_giuong_tam_tinh = $bd['tien_giuong'];
            $r->tien_cls = $bd['tien_cls'];
            $r->tien_thuoc_noi_tru = $bd['tien_thuoc_noi_tru'];
            $r->tong_chi_phi_tam_tinh = $totalEstimated;
            $r->chi_phi_trong_bhyt = $bd['chi_phi_trong_bhyt'];
            $r->chi_phi_yeu_cau = $bd['chi_phi_yeu_cau'];
            $r->chi_tiet_chi_phi = $bd['items'];
            $r->bhyt_chi_tra = $bhytCovered;
            $r->tong_tam_ung = $totalAdvance;
            $r->so_lan_tam_ung = $advances->count();
            $r->lich_su_tam_ung = $advances;
            $r->chenh_lech_quyet_toan = $balance;
            return $r;
        });

        return response()->json(['success' => true, 'data' => $enriched]);
    }

    /**
     * Thu ngân quyết toán viện phí nội trú:
     * - Gom đầy đủ Giường (từng chặng) + CLS + Thuốc nội trú vào ct_hoadon
     * - Áp BHYT chỉ trên phần chi phí thuộc danh mục BHYT (không áp phòng VIP / dịch vụ yêu cầu)
     * - Bù trừ tạm ứng -> thu thêm hoặc hoàn tiền thừa
     * - Hoàn tất xuất viện (cho_quyet_toan -> da_xuat_vien) & chuyển giường sang bao_tri
     * POST /noi-tru/{maNhapVien}/quyet-toan
     */
    public function settleInpatient(Request $request, int $maNhapVien)
    {
        $v = $request->validate([
            'phuong_thuc' => 'nullable|string|max:50',
            'chi_phi_phat_sinh' => 'nullable|numeric|min:0',
        ]);

        $nv = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('giuongbenh as gb', 'nv.MaGiuong', '=', 'gb.MaGiuong')
            ->leftJoin('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->leftJoin('xuatvien as xv', 'nv.MaNhapVien', '=', 'xv.MaNhapVien')
            ->where('nv.MaNhapVien', $maNhapVien)
            ->select('nv.*', 'lk.MaBenhNhan', 'bn.BHYT', 'bn.MaTaiKhoan as PatientAccountId', 'pb.GiaPhong', 'pb.duoc_bhyt_chi_tra', 'xv.NgayXuatVien')
            ->first();

        if (!$nv) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhập viện'], 404);
        }

        $account = $request->attributes->get('auth_account');
        $maThuNgan = DB::table('nhanvienthungan')->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)->value('MaThuNgan');

        $result = DB::transaction(function () use ($nv, $v, $maThuNgan, $maNhapVien) {
            $bd = $this->buildInpatientCostBreakdown($maNhapVien, (int) $nv->MaLichKham, $nv);
            $extraCost = (float) ($v['chi_phi_phat_sinh'] ?? 0);
            $tongChiPhi = $bd['tong_chi_phi'] + $extraCost;

            $hd = DB::table('hoadon')
                ->where('MaLichKham', $nv->MaLichKham)
                ->whereNull('deleted_at')
                ->first();

            $bhyt = 0.0;
            $bhytCard = DB::table('bhyt')->where('MaBenhNhan', $nv->MaBenhNhan)->orderByDesc('MaBHYT')->first();
            $hasBhyt = !empty($bhytCard) || !empty($nv->BHYT);
            if ($hasBhyt && $hd && !empty($hd->he_so_tuyen)) {
                $mucHuong = $bhytCard->MucHuong ?? 80;
                $bhyt = round($bd['chi_phi_trong_bhyt'] * ($mucHuong / 100.0) * (float) $hd->he_so_tuyen, 2);
            } elseif ($hasBhyt && $hd) {
                $bhyt = min((float) ($hd->GiamBHYT ?? 0), $bd['chi_phi_trong_bhyt']);
            }

            $phaiTra = max(0, round($tongChiPhi - $bhyt, 2));

            if (!$hd) {
                $maHoaDon = DB::table('hoadon')->insertGetId([
                    'MaLichKham' => $nv->MaLichKham,
                    'MaBenhNhan' => $nv->MaBenhNhan,
                    'MaNhapVien' => $maNhapVien,
                    'LoaiHoaDon' => 'noi_tru',
                    'TongTien' => $tongChiPhi,
                    'GiamBHYT' => $bhyt,
                    'SoTienPhaiTra' => $phaiTra,
                    'TrangThai' => 'paid',
                    'NgayTao' => now(),
                ]);
            } else {
                $maHoaDon = $hd->MaHoaDon;
                DB::table('hoadon')->where('MaHoaDon', $maHoaDon)->update([
                    'MaNhapVien' => $maNhapVien,
                    'TongTien' => $tongChiPhi,
                    'GiamBHYT' => $bhyt,
                    'SoTienPhaiTra' => $phaiTra,
                    'TrangThai' => 'paid',
                ]);
            }

            // Đồng bộ chi tiết từng khoản vào ct_hoadon
            DB::table('ct_hoadon')
                ->where('MaHoaDon', $maHoaDon)
                ->whereIn('Loai', ['giuong_noi_tru', 'cls_noi_tru', 'thuoc_noi_tru'])
                ->delete();

            foreach ($bd['items'] as $it) {
                DB::table('ct_hoadon')->insert([
                    'MaHoaDon' => $maHoaDon,
                    'Loai' => $it['Loai'],
                    'MaThamChieu' => $it['MaThamChieu'],
                    'TenHienThi' => $it['TenHienThi'],
                    'SoLuong' => $it['SoLuong'],
                    'DonGia' => $it['DonGia'],
                    'ThanhTien' => $it['ThanhTien'],
                    'duoc_bhyt_chi_tra' => $it['duoc_bhyt_chi_tra'],
                ]);
            }

            $tongTamUng = (float) DB::table('thanhtoan')
                ->where('MaHoaDon', $maHoaDon)
                ->where('TrangThai', 'thanh_cong')
                ->where('loai_giao_dich', 'tam_ung')
                ->sum('SoTien');

            $chenhLech = $phaiTra - $tongTamUng;
            if ($chenhLech > 0) {
                DB::table('thanhtoan')->insert([
                    'MaHoaDon' => $maHoaDon,
                    'MaThuNgan' => $maThuNgan,
                    'SoTien' => $chenhLech,
                    'PhuongThuc' => $v['phuong_thuc'] ?? 'tien_mat',
                    'TrangThai' => 'thanh_cong',
                    'loai_giao_dich' => 'quyet_toan_thu_them',
                    'ThoiDiem' => now(),
                ]);
            } elseif ($chenhLech < 0) {
                DB::table('thanhtoan')->insert([
                    'MaHoaDon' => $maHoaDon,
                    'MaThuNgan' => $maThuNgan,
                    'SoTien' => abs($chenhLech),
                    'PhuongThuc' => $v['phuong_thuc'] ?? 'tien_mat',
                    'TrangThai' => 'thanh_cong',
                    'loai_giao_dich' => 'hoan_tam_ung',
                    'ThoiDiem' => now(),
                ]);
            }

            // Đồng bộ trạng thái thanh toán trên lịch khám
            if (!empty($nv->MaLichKham)) {
                DB::table('lichkham')->where('MaLichKham', $nv->MaLichKham)->update(['TrangThaiThanhToan' => 'paid']);
            }

            // Hoàn tất xuất viện & giải phóng giường sang bảo trì vệ sinh nếu đang chờ quyết toán
            $dischargedNow = false;
            if ($nv->TrangThai === 'cho_quyet_toan') {
                DB::table('nhapvien')->where('MaNhapVien', $maNhapVien)->update(['TrangThai' => 'da_xuat_vien']);
                if ($nv->MaGiuong) {
                    DB::table('giuongbenh')->where('MaGiuong', $nv->MaGiuong)->update(['TrangThai' => 'bao_tri']);
                }
                $dischargedNow = true;
            }

            return [
                'MaHoaDon' => $maHoaDon,
                'so_ngay_nam' => $bd['so_ngay_nam'],
                'tien_giuong' => $bd['tien_giuong'],
                'tien_cls' => $bd['tien_cls'],
                'tien_thuoc_noi_tru' => $bd['tien_thuoc_noi_tru'],
                'tong_chi_phi' => $tongChiPhi,
                'chi_phi_trong_bhyt' => $bd['chi_phi_trong_bhyt'],
                'chi_phi_yeu_cau' => $bd['chi_phi_yeu_cau'],
                'bhyt_chi_tra' => $bhyt,
                'tong_tam_ung' => $tongTamUng,
                'chenh_lech' => $chenhLech,
                'hinh_thuc_bu_tru' => $chenhLech > 0 ? 'thu_them' : ($chenhLech < 0 ? 'hoan_tien_thua' : 'du_tien'),
                'da_hoan_tat_xuat_vien' => $dischargedNow,
            ];
        });

        AuditLogger::log('settle_inpatient', 'nhapvien', $maNhapVien, null, $result, $request);

        // Nếu giường vừa được giải phóng sang bảo trì vệ sinh -> thông báo Điều dưỡng phụ trách Khu
        if (!empty($result['da_hoan_tat_xuat_vien']) && !empty($nv->MaGiuong)) {
            try {
                $maKhu = DB::table('giuongbenh as gb')
                    ->join('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
                    ->where('gb.MaGiuong', $nv->MaGiuong)
                    ->value('pb.MaKhu');
                if ($maKhu) {
                    $nurseIds = DB::table('taikhoan')->where('VaiTro', 'yta')->where('MaKhu', $maKhu)->pluck('MaTaiKhoan');
                    foreach ($nurseIds as $nId) {
                        \App\Services\NotificationService::send(
                            (int) $nId,
                            'thong_bao_chung',
                            'Giường bệnh cần vệ sinh sau xuất viện',
                            "Hồ sơ NV #{$maNhapVien} đã quyết toán ra viện. Giường #{$nv->MaGiuong} đã chuyển sang trạng thái chờ vệ sinh."
                        );
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if (!empty($nv->PatientAccountId)) {
            $msg = $result['chenh_lech'] > 0
                ? 'Đã quyết toán nội trú — Thu thêm: ' . number_format($result['chenh_lech']) . ' đ'
                : ($result['chenh_lech'] < 0
                    ? 'Đã quyết toán nội trú — Bệnh viện hoàn lại tiền thừa: ' . number_format(abs($result['chenh_lech'])) . ' đ'
                    : 'Đã quyết toán nội trú hoàn tất (vừa đủ tiền tạm ứng)');
            \App\Services\NotificationService::send(
                (int) $nv->PatientAccountId,
                'thong_bao_chung',
                'Quyết toán viện phí nội trú hoàn tất',
                $msg
            );
        }

        return response()->json([
            'success' => true,
            'message' => $result['chenh_lech'] > 0
                ? 'Quyết toán thành công — Đã thu thêm ' . number_format($result['chenh_lech']) . ' đ'
                : ($result['chenh_lech'] < 0
                    ? 'Quyết toán thành công — Đã hoàn trả tiền thừa ' . number_format(abs($result['chenh_lech'])) . ' đ'
                    : 'Quyết toán thành công — Đã bù trừ đủ tiền tạm ứng'),
            'data' => $result,
        ]);
    }
}
