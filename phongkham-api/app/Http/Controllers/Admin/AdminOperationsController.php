<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdminOperationsController extends Controller
{
    /**
     * Danh sách hóa đơn toàn viện kèm bộ lọc.
     * GET /admin/tai-chinh/hoa-don
     */
    public function invoices(Request $request)
    {
        $tuNgay = $request->query('tu_ngay');
        $denNgay = $request->query('den_ngay');
        $trangThai = $request->query('trang_thai');
        $loai = $request->query('loai');

        $query = DB::table('hoadon as hd')
            ->leftJoin('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk_bn', 'bn.MaTaiKhoan', '=', 'tk_bn.MaTaiKhoan')
            ->whereNull('hd.deleted_at')
            ->select(
                'hd.*',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho, ''), ' ', COALESCE(bn.ten, ''))) as TenBenhNhan"),
                'tk_bn.sdt as SdtBenhNhan',
                'bn.BHYT as SoBHYT'
            );

        if ($tuNgay) {
            $query->whereDate('hd.NgayTao', '>=', $tuNgay);
        }
        if ($denNgay) {
            $query->whereDate('hd.NgayTao', '<=', $denNgay);
        }
        if ($trangThai) {
            $query->where('hd.TrangThai', $trangThai);
        }
        if ($loai) {
            $query->where('hd.LoaiHoaDon', $loai);
        }

        $rows = $query->orderByDesc('hd.MaHoaDon')->limit(150)->get();

        $paidTotal = (float) $rows->where('TrangThai', 'paid')->sum('SoTienPhaiTra');
        $pendingTotal = (float) $rows->where('TrangThai', '!=', 'paid')->where('TrangThai', '!=', 'cancelled')->sum('SoTienPhaiTra');
        $bhytTotal = (float) $rows->sum('GiamBHYT');

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_count' => $rows->count(),
                    'paid_count' => $rows->where('TrangThai', 'paid')->count(),
                    'paid_total' => $paidTotal,
                    'pending_total' => $pendingTotal,
                    'bhyt_total' => $bhytTotal,
                ],
                'rows' => $rows,
            ],
        ]);
    }

    /**
     * Danh sách yêu cầu hoàn tiền của bệnh nhân.
     * GET /admin/tai-chinh/hoan-tien
     */
    public function refunds(Request $request)
    {
        $rows = DB::table('yeu_cau_hoan_tien as yc')
            ->leftJoin('benhnhan as bn', 'yc.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk_bn', 'bn.MaTaiKhoan', '=', 'tk_bn.MaTaiKhoan')
            ->select(
                'yc.*',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho, ''), ' ', COALESCE(bn.ten, ''))) as TenBenhNhan"),
                'tk_bn.sdt as SdtBenhNhan'
            )
            ->orderByRaw("CASE WHEN yc.trang_thai = 'cho_duyet' THEN 0 ELSE 1 END")
            ->orderByDesc('yc.id')
            ->limit(100)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total' => $rows->count(),
                    'cho_duyet' => $rows->where('trang_thai', 'cho_duyet')->count(),
                    'da_hoan' => $rows->where('trang_thai', 'da_hoan')->count(),
                    'tu_choi' => $rows->where('trang_thai', 'tu_choi')->count(),
                    'tong_tien_cho' => (float) $rows->where('trang_thai', 'cho_duyet')->sum('so_tien'),
                ],
                'rows' => $rows,
            ],
        ]);
    }

    /**
     * Admin duyệt hoặc từ chối yêu cầu hoàn tiền.
     * POST /admin/tai-chinh/hoan-tien/{id}/duyet
     */
    public function approveRefund(Request $request, int $id)
    {
        $v = $request->validate([
            'trang_thai' => 'required|in:da_hoan,tu_choi',
            'ghi_chu_thu_ngan' => 'nullable|string|max:255',
        ]);

        $row = DB::table('yeu_cau_hoan_tien')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy yêu cầu hoàn tiền'], 404);
        }

        $isApprove = $v['trang_thai'] === 'da_hoan';
        if ($isApprove && !empty($row->MaLichKham)) {
            \App\Services\AppointmentOverdueService::syncIfDue();
            $lkRefund = DB::table('lichkham')->where('MaLichKham', $row->MaLichKham)->first();
            if ($lkRefund && ($lkRefund->trang_thai_coc === 'mat_coc' || $lkRefund->TrangThai === 'no-show')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể duyệt hoàn tiền: lịch khám đã quá giờ và bị mất tiền cọc (mat_coc) theo chính sách.',
                ], 422);
            }
        }

        DB::table('yeu_cau_hoan_tien')->where('id', $id)->update([
            'trang_thai' => $v['trang_thai'],
            'ghi_chu_thu_ngan' => trim((string) ($v['ghi_chu_thu_ngan'] ?? ($isApprove ? 'Admin đã duyệt hoàn tiền' : 'Admin từ chối yêu cầu hoàn tiền'))),
            'thoi_diem_hoan' => $isApprove ? now() : null,
            'updated_at' => now(),
        ]);

        try {
            $bn = DB::table('benhnhan')->where('MaBenhNhan', $row->MaBenhNhan)->first();
            if ($bn && $bn->MaTaiKhoan) {
                $amt = number_format((float) $row->so_tien, 0, ',', '.');
                DB::table('thong_bao')->insert([
                    'ma_tai_khoan' => $bn->MaTaiKhoan,
                    'loai' => 'hoan_tien',
                    'tieu_de' => $isApprove ? 'Yêu cầu hoàn tiền đã được duyệt' : 'Yêu cầu hoàn tiền bị từ chối',
                    'noi_dung' => $isApprove
                        ? "Yêu cầu hoàn {$amt}đ (#{$id}) đã được bệnh viện xác nhận hoàn trả."
                        : "Yêu cầu hoàn {$amt}đ (#{$id}) bị từ chối. Lý do: " . ($v['ghi_chu_thu_ngan'] ?? 'Không đủ điều kiện.'),
                    'kenh' => 'app',
                    'la_khan_cap' => 0,
                    'trang_thai' => 'da_gui',
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $ignore) {
        }

        try {
            $admin = $request->attributes->get('auth_account');
            AuditLogger::log($isApprove ? 'duyet_hoan_tien' : 'tu_choi_hoan_tien', 'yeu_cau_hoan_tien', $id, $admin?->MaTaiKhoan, $v);
        } catch (\Throwable $ignore) {
        }

        return response()->json([
            'success' => true,
            'message' => $isApprove ? 'Đã duyệt hoàn tiền và gửi thông báo cho bệnh nhân.' : 'Đã từ chối yêu cầu hoàn tiền.',
        ]);
    }

    /**
     * Quản lý Gói khám sức khỏe & Danh sách đăng ký gói.
     * GET /admin/goi-kham
     */
    public function packagesIndex()
    {
        $counts = DB::table('dang_ky_goi_kham')
            ->select('goi_kham_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('goi_kham_id')
            ->pluck('cnt', 'goi_kham_id');

        $packages = DB::table('goi_kham')
            ->orderByDesc('kich_hoat')
            ->orderByDesc('id')
            ->get()
            ->map(function ($p) use ($counts) {
                $p->danh_sach_dich_vu = json_decode((string) ($p->danh_sach_dich_vu ?? '[]'), true) ?: [];
                $p->so_luot_dang_ky = (int) ($counts[$p->id] ?? 0);
                return $p;
            });

        $bookings = DB::table('dang_ky_goi_kham as dk')
            ->join('goi_kham as gk', 'dk.goi_kham_id', '=', 'gk.id')
            ->leftJoin('benhnhan as bn', 'dk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk_bn', 'bn.MaTaiKhoan', '=', 'tk_bn.MaTaiKhoan')
            ->select(
                'dk.*',
                'gk.ten_goi',
                'gk.ma_goi',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho, ''), ' ', COALESCE(bn.ten, ''))) as TenBenhNhan"),
                'tk_bn.sdt as SdtBenhNhan'
            )
            ->orderByDesc('dk.id')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'packages' => $packages,
                'bookings' => $bookings,
            ],
        ]);
    }

    public function packageStore(Request $request)
    {
        $v = $request->validate([
            'ma_goi' => 'required|string|max:40|unique:goi_kham,ma_goi',
            'ten_goi' => 'required|string|max:180',
            'loai_goi' => 'nullable|string|max:60',
            'mo_ta' => 'nullable|string|max:1000',
            'gia_goi' => 'required|numeric|min:0',
            'gia_goc' => 'nullable|numeric|min:0',
            'danh_sach_dich_vu' => 'nullable|array',
            'kich_hoat' => 'nullable|boolean',
        ]);

        $id = DB::table('goi_kham')->insertGetId([
            'ma_goi' => strtoupper(trim($v['ma_goi'])),
            'ten_goi' => trim($v['ten_goi']),
            'loai_goi' => trim((string) ($v['loai_goi'] ?? 'tong_quat')) ?: 'tong_quat',
            'mo_ta' => trim((string) ($v['mo_ta'] ?? '')),
            'danh_sach_dich_vu' => json_encode(array_values(array_filter(array_map('trim', $v['danh_sach_dich_vu'] ?? []))), JSON_UNESCAPED_UNICODE),
            'gia_goi' => (float) $v['gia_goi'],
            'gia_goc' => (float) ($v['gia_goc'] ?? $v['gia_goi']),
            'kich_hoat' => ($v['kich_hoat'] ?? true) ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forget('catalog_goi_kham_active_v1');

        return response()->json([
            'success' => true,
            'message' => 'Đã thêm gói khám mới.',
            'data' => DB::table('goi_kham')->where('id', $id)->first(),
        ], 201);
    }

    public function packageUpdate(Request $request, int $id)
    {
        $existing = DB::table('goi_kham')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy gói khám'], 404);
        }

        $v = $request->validate([
            'ten_goi' => 'required|string|max:180',
            'loai_goi' => 'nullable|string|max:60',
            'mo_ta' => 'nullable|string|max:1000',
            'gia_goi' => 'required|numeric|min:0',
            'gia_goc' => 'nullable|numeric|min:0',
            'danh_sach_dich_vu' => 'nullable|array',
            'kich_hoat' => 'nullable|boolean',
        ]);

        DB::table('goi_kham')->where('id', $id)->update([
            'ten_goi' => trim($v['ten_goi']),
            'loai_goi' => trim((string) ($v['loai_goi'] ?? $existing->loai_goi)) ?: 'tong_quat',
            'mo_ta' => trim((string) ($v['mo_ta'] ?? '')),
            'danh_sach_dich_vu' => isset($v['danh_sach_dich_vu'])
                ? json_encode(array_values(array_filter(array_map('trim', $v['danh_sach_dich_vu']))), JSON_UNESCAPED_UNICODE)
                : $existing->danh_sach_dich_vu,
            'gia_goi' => (float) $v['gia_goi'],
            'gia_goc' => (float) ($v['gia_goc'] ?? $v['gia_goi']),
            'kich_hoat' => isset($v['kich_hoat']) ? ($v['kich_hoat'] ? 1 : 0) : $existing->kich_hoat,
            'updated_at' => now(),
        ]);

        Cache::forget('catalog_goi_kham_active_v1');

        return response()->json(['success' => true, 'message' => 'Đã cập nhật gói khám.']);
    }

    public function packageToggle(int $id)
    {
        $row = DB::table('goi_kham')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy gói khám'], 404);
        }
        $next = $row->kich_hoat ? 0 : 1;
        DB::table('goi_kham')->where('id', $id)->update(['kich_hoat' => $next, 'updated_at' => now()]);
        Cache::forget('catalog_goi_kham_active_v1');
        return response()->json([
            'success' => true,
            'message' => $next ? 'Đã kích hoạt gói khám.' : 'Đã tạm ẩn gói khám.',
        ]);
    }

    /**
     * Cấu hình Bệnh viện, GPS chấm công & Danh sách khuôn mặt nhân viên đã đăng ký.
     * GET /admin/cau-hinh-benh-vien
     */
    public function hospitalConfigShow()
    {
        $faces = DB::table('nhan_vien_khuon_mat as km')
            ->join('taikhoan as tk', 'km.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('bacsi as bs', 'tk.MaTaiKhoan', '=', 'bs.MaTaiKhoan')
            ->leftJoin('nhanviencheckin as nvc', 'tk.MaTaiKhoan', '=', 'nvc.MaTaiKhoan')
            ->leftJoin('nhanvienthungan as nvt', 'tk.MaTaiKhoan', '=', 'nvt.MaTaiKhoan')
            ->select(
                'km.id',
                'km.MaTaiKhoan',
                'km.anh_chuan_url',
                'km.so_chieu',
                'km.dang_ky_luc',
                'tk.VaiTro',
                'tk.email',
                'tk.sdt',
                'bs.la_truong_khoa',
                DB::raw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvc.ho, ''), ' ', COALESCE(nvc.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvt.Ho, ''), ' ', COALESCE(nvt.Ten, ''))), ''), tk.email) as HoTen")
            )
            ->orderByDesc('km.dang_ky_luc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'hospital' => config('hospital'),
                'faces' => $faces,
            ],
        ]);
    }

    /**
     * Lưu cấu hình Bệnh viện & GPS chấm công vào storage/app/hospital_settings.json (có hiệu lực ngay).
     * PUT /admin/cau-hinh-benh-vien
     */
    public function hospitalConfigUpdate(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:180',
            'address' => 'required|string|max:300',
            'hotline' => 'nullable|string|max:40',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'checkin_radius_meters' => 'required|integer|min:50|max:20000',
            'enforce_location_check' => 'required|boolean',
            'work_start' => 'nullable|regex:/^\d{2}:\d{2}$/',
            'work_end' => 'nullable|regex:/^\d{2}:\d{2}$/',
            'late_grace_minutes' => 'nullable|integer|min:0|max:120',
        ]);

        $payload = [
            'name' => trim($v['name']),
            'address' => trim($v['address']),
            'hotline' => trim((string) ($v['hotline'] ?? '1900 6868')) ?: '1900 6868',
            'latitude' => (float) $v['latitude'],
            'longitude' => (float) $v['longitude'],
            'checkin_radius_meters' => (int) $v['checkin_radius_meters'],
            'enforce_location_check' => (bool) $v['enforce_location_check'],
            'work_start' => $v['work_start'] ?? '08:00',
            'work_end' => $v['work_end'] ?? '17:00',
            'late_grace_minutes' => (int) ($v['late_grace_minutes'] ?? 15),
        ];

        $path = storage_path('app/hospital_settings.json');
        file_put_contents($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        Cache::forget('hospital_location_cfg');

        try {
            $admin = $request->attributes->get('auth_account');
            AuditLogger::log('cap_nhat_cau_hinh_benh_vien', 'hospital_settings', 0, $admin?->MaTaiKhoan, $payload);
        } catch (\Throwable $ignore) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu cấu hình Bệnh viện & GPS chấm công thành công.',
            'data' => $payload,
        ]);
    }

    /**
     * Admin đặt lại khuôn mặt chuẩn cho 1 nhân viên để đăng ký lại trên App.
     * DELETE /admin/khuon-mat/{maTaiKhoan}
     */
    public function resetStaffFace(Request $request, int $maTaiKhoan)
    {
        $deleted = DB::table('nhan_vien_khuon_mat')->where('MaTaiKhoan', $maTaiKhoan)->delete();
        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Nhân viên này chưa đăng ký khuôn mặt chuẩn.'], 404);
        }

        try {
            $admin = $request->attributes->get('auth_account');
            AuditLogger::log('dat_lai_khuon_mat', 'nhan_vien_khuon_mat', $maTaiKhoan, $admin?->MaTaiKhoan, ['MaTaiKhoan' => $maTaiKhoan]);
        } catch (\Throwable $ignore) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa khuôn mặt chuẩn. Nhân viên có thể quét đăng ký mặt mới ở lần chấm công tiếp theo.',
        ]);
    }

    /**
     * Báo cáo doanh thu chi tiết theo Phương thức thanh toán, Khoa và Bác sĩ.
     * GET /admin/tai-chinh/doanh-thu-chi-tiet?tu_ngay=&den_ngay=
     */
    public function revenueBreakdown(Request $request)
    {
        $tuNgay = $request->query('tu_ngay');
        $denNgay = $request->query('den_ngay');

        $payQuery = DB::table('thanhtoan')
            ->whereIn('TrangThai', ['success', 'completed', 'paid']);
        if ($tuNgay) {
            $payQuery->whereDate('ThoiDiem', '>=', $tuNgay);
        }
        if ($denNgay) {
            $payQuery->whereDate('ThoiDiem', '<=', $denNgay);
        }

        $byMethod = (clone $payQuery)
            ->select(
                DB::raw("COALESCE(NULLIF(PhuongThuc, ''), 'tien_mat') as phuong_thuc"),
                DB::raw('COUNT(*) as so_giao_dich'),
                DB::raw('SUM(SoTien) as tong_tien')
            )
            ->groupBy('phuong_thuc')
            ->orderByDesc('tong_tien')
            ->get();

        $invBase = DB::table('hoadon as hd')
            ->leftJoin('lichkham as lk', 'hd.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->whereNull('hd.deleted_at')
            ->where('hd.TrangThai', 'paid');
        if ($tuNgay) {
            $invBase->whereDate('hd.NgayTao', '>=', $tuNgay);
        }
        if ($denNgay) {
            $invBase->whereDate('hd.NgayTao', '<=', $denNgay);
        }

        $byDept = (clone $invBase)
            ->select(
                DB::raw("COALESCE(NULLIF(k.TenKhoa, ''), 'Dịch vụ chung / Gói khám') as ten_khoa"),
                DB::raw('COUNT(hd.MaHoaDon) as so_hoa_don'),
                DB::raw('SUM(hd.SoTienPhaiTra) as doanh_thu'),
                DB::raw('SUM(hd.GiamBHYT) as bhyt_chi_tra')
            )
            ->groupBy('ten_khoa')
            ->orderByDesc('doanh_thu')
            ->get();

        $byDoctor = (clone $invBase)
            ->whereNotNull('bs.MaBacSi')
            ->select(
                'bs.MaBacSi',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))) as ten_bac_si"),
                'bs.ChuyenKhoa',
                DB::raw('COUNT(hd.MaHoaDon) as so_hoa_don'),
                DB::raw('SUM(hd.SoTienPhaiTra) as doanh_thu')
            )
            ->groupBy('bs.MaBacSi', 'bs.ho', 'bs.ten', 'bs.ChuyenKhoa')
            ->orderByDesc('doanh_thu')
            ->limit(15)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'by_method' => $byMethod,
                'by_department' => $byDept,
                'by_doctor' => $byDoctor,
            ],
        ]);
    }

    /**
     * Admin buộc đăng xuất từ xa (Revoke AccessToken & RefreshToken) của 1 tài khoản nhân sự.
     * POST /admin/nhan-vien/{maTaiKhoan}/dang-xuat-tu-xa
     */
    public function revokeStaffSession(Request $request, int $maTaiKhoan)
    {
        $admin = $request->attributes->get('auth_account');
        if ($admin && (int) $admin->MaTaiKhoan === $maTaiKhoan) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể tự thu hồi phiên đăng nhập đang sử dụng của chính bạn.',
            ], 422);
        }

        $exists = DB::table('taikhoan')->where('MaTaiKhoan', $maTaiKhoan)->exists();
        if (!$exists) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy tài khoản.'], 404);
        }

        DB::table('taikhoan')->where('MaTaiKhoan', $maTaiKhoan)->update([
            'AccessToken' => null,
            'token_expires_at' => null,
            'refresh_token' => null,
            'refresh_token_expires_at' => null,
        ]);

        try {
            AuditLogger::log('buoc_dang_xuat_tu_xa', 'taikhoan', $maTaiKhoan, $admin?->MaTaiKhoan, ['MaTaiKhoan' => $maTaiKhoan]);
        } catch (\Throwable $ignore) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã buộc đăng xuất từ xa thành công (thu hồi toàn bộ Access & Refresh Token).',
        ]);
    }

    /**
     * Chi tiết đầy đủ dòng tiền & các hạng mục chi phí trong 1 lần khám / hóa đơn (dùng chung cho Admin & Thu ngân).
     * GET /tai-chinh/hoa-don/{maHoaDon}/dong-tien
     */
    public function invoiceCashflowDetail(int $maHoaDon)
    {
        $inv = DB::table('hoadon as hd')
            ->leftJoin('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk_bn', 'bn.MaTaiKhoan', '=', 'tk_bn.MaTaiKhoan')
            ->leftJoin('lichkham as lk', 'hd.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('hd.MaHoaDon', $maHoaDon)
            ->select(
                'hd.*',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho, ''), ' ', COALESCE(bn.ten, ''))) as TenBenhNhan"),
                'tk_bn.sdt as SdtBenhNhan',
                'bn.BHYT as SoBHYT',
                'lk.SoThuTu',
                'lk.tien_coc as LichKhamTienCoc',
                'lk.trang_thai_coc',
                'llv.Ngay as NgayKham',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))) as TenBacSi"),
                'k.TenKhoa',
                'pk.TenPhong'
            )
            ->first();

        if (!$inv) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hóa đơn #' . $maHoaDon], 404);
        }

        $items = DB::table('ct_hoadon')
            ->where('MaHoaDon', $maHoaDon)
            ->orderBy('MaChiTiet')
            ->get()
            ->map(function ($it) {
                $loai = strtolower((string) ($it->Loai ?? 'dich_vu'));
                $group = match ($loai) {
                    'kham_benh' => 'phi_kham',
                    'dich_vu', 'dich_vu_yeu_cau' => 'dich_vu',
                    'xet_nghiem', 'cdha', 'can_lam_sang' => 'can_lam_sang',
                    'thuoc', 'thuoc_noi_tru' => 'thuoc',
                    'giuong_noi_tru' => 'noi_tru',
                    'goi_kham' => 'goi_kham',
                    'dat_coc' => 'dat_coc',
                    default => 'khac',
                };
                $groupLabel = match ($group) {
                    'phi_kham' => 'Phí khám lâm sàng',
                    'dich_vu' => 'Dịch vụ khám & kỹ thuật',
                    'can_lam_sang' => 'Cận lâm sàng (XN / CĐHA)',
                    'thuoc' => 'Tiền thuốc',
                    'noi_tru' => 'Giường & Nội trú',
                    'goi_kham' => 'Gói khám sức khỏe',
                    'dat_coc' => 'Tiền đặt cọc',
                    default => 'Chi phí khác',
                };
                $it->nhom_chi_phi = $group;
                $it->ten_nhom = $groupLabel;
                return $it;
            });

        $byCategory = $items->groupBy('nhom_chi_phi')->map(function ($grp, $key) {
            return [
                'nhom' => $key,
                'ten_nhom' => $grp->first()->ten_nhom,
                'so_muc' => $grp->count(),
                'tong_tien' => (float) $grp->sum('ThanhTien'),
                'bhyt_du_dieu_kien' => (float) $grp->where('duoc_bhyt_chi_tra', 1)->sum('ThanhTien'),
            ];
        })->values();

        $payments = DB::table('thanhtoan as tt')
            ->leftJoin('taikhoan as tk', 'tt.MaThuNgan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('nhanvienthungan as nvt', 'tk.MaTaiKhoan', '=', 'nvt.MaTaiKhoan')
            ->where('tt.MaHoaDon', $maHoaDon)
            ->select(
                'tt.*',
                DB::raw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(nvt.Ho, ''), ' ', COALESCE(nvt.Ten, ''))), ''), NULLIF(tk.ho_ten, ''), tk.email, 'Hệ thống tự động') as TenThuNgan")
            )
            ->orderByDesc('tt.ThoiDiem')
            ->get();

        $refunds = DB::table('yeu_cau_hoan_tien')
            ->where(function ($q) use ($maHoaDon, $inv) {
                $q->where('MaHoaDon', $maHoaDon);
                if (!empty($inv->MaLichKham)) {
                    $q->orWhere('MaLichKham', $inv->MaLichKham);
                }
            })
            ->orderByDesc('id')
            ->get();

        $tongGoc = (float) ($inv->TongTien ?? 0);
        if ($tongGoc <= 0 && $items->isNotEmpty()) {
            $tongGoc = (float) $items->sum('ThanhTien');
        }
        $bhyt = (float) ($inv->GiamBHYT ?? 0);
        $phaiTra = (float) ($inv->SoTienPhaiTra ?? max(0, $tongGoc - $bhyt));
        $daCoc = (float) ($inv->da_coc ?? ($inv->trang_thai_coc === 'da_coc' ? ($inv->LichKhamTienCoc ?? 0) : 0));
        $daThanhToan = (float) $payments->whereIn('TrangThai', ['success', 'completed', 'paid'])->sum('SoTien');
        $daHoan = (float) $refunds->where('trang_thai', 'da_hoan')->sum('so_tien');
        $conPhaiThu = ($inv->TrangThai === 'paid' || $inv->TrangThai === 'cancelled')
            ? 0.0
            : max(0.0, $phaiTra - $daThanhToan - $daCoc);

        return response()->json([
            'success' => true,
            'data' => [
                'invoice' => $inv,
                'items' => $items,
                'by_category' => $byCategory,
                'payments' => $payments,
                'refunds' => $refunds,
                'cashflow' => [
                    'tong_tien_goc' => $tongGoc,
                    'bhyt_chi_tra' => $bhyt,
                    'benh_nhan_phai_tra' => $phaiTra,
                    'da_dat_coc' => $daCoc,
                    'da_thanh_toan' => $daThanhToan,
                    'da_hoan_tien' => $daHoan,
                    'con_phai_thu' => $conPhaiThu,
                    'thuc_thu_rong' => max(0.0, $daThanhToan - $daHoan),
                ],
            ],
        ]);
    }
}
