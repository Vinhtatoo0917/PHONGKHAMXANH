<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChamCongLuongController extends Controller
{
    private const STAFF_ROLES = ['bacsi', 'yta', 'checkin', 'thungan', 'duocsi', 'ktv_xn', 'ktv_cdha', 'admin'];

    private function defaultSalaryByRole(string $role): array
    {
        return match ($role) {
            'bacsi' => ['luong_co_ban' => 18000000, 'phu_cap_chuc_vu' => 1500000, 'phu_cap_truc_dem' => 350000, 'phu_cap_truc_le' => 700000, 'don_gia_ca_kham' => 35000, 'don_gia_chi_dinh_cls' => 15000],
            'admin' => ['luong_co_ban' => 16000000, 'phu_cap_chuc_vu' => 2000000, 'phu_cap_truc_dem' => 250000, 'phu_cap_truc_le' => 500000, 'don_gia_ca_kham' => 0, 'don_gia_chi_dinh_cls' => 0],
            'duocsi', 'ktv_xn', 'ktv_cdha' => ['luong_co_ban' => 11000000, 'phu_cap_chuc_vu' => 500000, 'phu_cap_truc_dem' => 250000, 'phu_cap_truc_le' => 500000, 'don_gia_ca_kham' => 0, 'don_gia_chi_dinh_cls' => 10000],
            'yta' => ['luong_co_ban' => 10500000, 'phu_cap_chuc_vu' => 500000, 'phu_cap_truc_dem' => 250000, 'phu_cap_truc_le' => 500000, 'don_gia_ca_kham' => 0, 'don_gia_chi_dinh_cls' => 0],
            default => ['luong_co_ban' => 9000000, 'phu_cap_chuc_vu' => 300000, 'phu_cap_truc_dem' => 200000, 'phu_cap_truc_le' => 400000, 'don_gia_ca_kham' => 0, 'don_gia_chi_dinh_cls' => 0],
        };
    }

    private function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }

    private function staffBaseQuery()
    {
        return DB::table('taikhoan as tk')
            ->leftJoin('bacsi as bs', 'tk.MaTaiKhoan', '=', 'bs.MaTaiKhoan')
            ->leftJoin('nhanviencheckin as nvc', 'tk.MaTaiKhoan', '=', 'nvc.MaTaiKhoan')
            ->leftJoin('nhanvienthungan as nvt', 'tk.MaTaiKhoan', '=', 'nvt.MaTaiKhoan')
            ->whereIn('tk.VaiTro', self::STAFF_ROLES)
            ->select(
                'tk.MaTaiKhoan',
                'tk.VaiTro',
                'tk.email',
                'tk.sdt',
                'bs.MaBacSi',
                DB::raw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvc.ho, ''), ' ', COALESCE(nvc.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvt.Ho, ''), ' ', COALESCE(nvt.Ten, ''))), ''), tk.email) as HoTen")
            );
    }

    /**
     * Thông tin vị trí bệnh viện (ĐH Thủ Dầu Một).
     * GET /hospital/location
     */
    public function hospitalLocation()
    {
        return response()->json([
            'success' => true,
            'data' => config('hospital'),
        ]);
    }

    private function authAccount(Request $request)
    {
        return $request->attributes->get('auth_account');
    }

    private function saveAttendanceImage(Request $request, string $fileKey, string $base64Key, string $prefix): ?string
    {
        $dir = public_path('uploads/cham_cong');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        if ($request->hasFile($fileKey)) {
            $file = $request->file($fileKey);
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $name = "{$prefix}_" . time() . '_' . bin2hex(random_bytes(4)) . ".{$ext}";
            $file->move($dir, $name);
            return '/uploads/cham_cong/' . $name;
        }

        $b64 = trim((string) $request->input($base64Key, ''));
        if ($b64 !== '') {
            $ext = 'jpg';
            if (preg_match('/^data:image\/(\w+);base64,/', $b64, $m)) {
                $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
                $b64 = substr($b64, strpos($b64, ',') + 1);
            }
            $bin = base64_decode($b64, true);
            if ($bin !== false && strlen($bin) > 100) {
                if (!in_array($ext, ['jpg', 'png', 'webp'], true)) {
                    $ext = 'jpg';
                }
                $name = "{$prefix}_" . time() . '_' . bin2hex(random_bytes(4)) . ".{$ext}";
                file_put_contents($dir . DIRECTORY_SEPARATOR . $name, $bin);
                return '/uploads/cham_cong/' . $name;
            }
        }

        return null;
    }

    /**
     * Nhân viên Check-in ca làm việc (bắt buộc quét khuôn mặt & ở trong bán kính 500m ĐH Thủ Dầu Một).
     * POST /nhan-vien/cham-cong/check-in
     */
    public function checkIn(Request $request)
    {
        $user = $this->authAccount($request);
        $v = $request->validate([
            'loai_ca' => 'nullable|in:kham,truc,hanh_chinh',
            'ma_ca' => 'nullable|integer',
            'vi_do' => 'required|numeric',
            'kinh_do' => 'required|numeric',
            'ghi_chu' => 'nullable|string|max:255',
        ]);

        $hosp = config('hospital');
        $radius = (float) ($hosp['checkin_radius_meters'] ?? 500);
        $distance = round($this->distanceMeters(
            (float) $v['vi_do'],
            (float) $v['kinh_do'],
            (float) $hosp['latitude'],
            (float) $hosp['longitude']
        ), 1);

        if ($distance > $radius) {
            return response()->json([
                'success' => false,
                'code' => 'OUT_OF_RANGE',
                'message' => "Bạn đang cách {$hosp['name']} {$distance}m (vượt quá bán kính {$radius}m). Vui lòng đến gần cơ sở để chấm công vào ca.",
                'data' => ['khoang_cach_m' => $distance, 'ban_kinh_m' => $radius],
            ], 422);
        }

        $faceUrl = $this->saveAttendanceImage($request, 'anh_khuon_mat', 'anh_khuon_mat_base64', 'checkin_' . $user->MaTaiKhoan);
        if (!$faceUrl) {
            return response()->json([
                'success' => false,
                'code' => 'FACE_REQUIRED',
                'message' => 'Vui lòng quét / chụp ảnh khuôn mặt để xác thực chấm công vào ca.',
            ], 422);
        }

        $today = today()->toDateString();
        $now = now();
        $loaiCa = $v['loai_ca'] ?? 'hanh_chinh';

        // Kiểm tra giờ bắt đầu ca nếu có ma_ca hoặc lịch hôm nay
        $trangThai = 'dung_gio';
        $maCa = $v['ma_ca'] ?? null;
        if (!$maCa) {
            $duty = DB::table('phan_cong_truc')->where('MaTaiKhoan', $user->MaTaiKhoan)->whereDate('ngay', $today)->first();
            if ($duty) {
                $maCa = $duty->MaCa;
                $loaiCa = 'truc';
            } elseif ($user->VaiTro === 'bacsi') {
                $bs = DB::table('bacsi')->where('MaTaiKhoan', $user->MaTaiKhoan)->first();
                if ($bs) {
                    $llv = DB::table('lichlamviec')->where('MaBacSi', $bs->MaBacSi)->whereDate('Ngay', $today)->first();
                    if ($llv) {
                        $maCa = $llv->MaCa;
                        $loaiCa = 'kham';
                    }
                }
            }
        }

        if ($maCa) {
            $ca = DB::table('cakham')->where('MaCa', $maCa)->first();
            if ($ca && !empty($ca->GioBatDau)) {
                $start = Carbon::parse($today . ' ' . $ca->GioBatDau)->addMinutes(15);
                if ($now->greaterThan($start)) {
                    $trangThai = 'di_muon';
                }
            }
        } elseif ($now->hour > 8 || ($now->hour === 8 && $now->minute > 15)) {
            $trangThai = 'di_muon';
        }

        DB::table('cham_cong_nhan_vien')->updateOrInsert(
            ['MaTaiKhoan' => $user->MaTaiKhoan, 'ngay' => $today, 'loai_ca' => $loaiCa],
            [
                'MaCa' => $maCa,
                'gio_checkin' => $now,
                'vi_do' => $v['vi_do'],
                'kinh_do' => $v['kinh_do'],
                'khoang_cach_m' => $distance,
                'trong_pham_vi' => true,
                'anh_checkin' => $faceUrl,
                'da_xac_thuc_khuon_mat' => true,
                'trang_thai' => $trangThai,
                'ghi_chu' => $v['ghi_chu'] ?? null,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Chấm công vào ca thành công tại {$hosp['name']} (cách {$distance}m)",
            'data' => [
                'ngay' => $today,
                'loai_ca' => $loaiCa,
                'gio_checkin' => $now->toDateTimeString(),
                'khoang_cach_m' => $distance,
                'trong_pham_vi' => true,
                'anh_checkin' => $faceUrl,
                'da_xac_thuc_khuon_mat' => true,
                'trang_thai' => $trangThai,
            ],
        ]);
    }

    /**
     * Nhân viên Check-out ca làm việc.
     * Có thể check-out ở vị trí khác nhưng BẮT BUỘC có lý do & hình ảnh làm hết ca.
     * POST /nhan-vien/cham-cong/check-out
     */
    public function checkOut(Request $request)
    {
        $user = $this->authAccount($request);
        $v = $request->validate([
            'loai_ca' => 'nullable|in:kham,truc,hanh_chinh',
            'vi_do' => 'required|numeric',
            'kinh_do' => 'required|numeric',
            'ly_do_ra_ngoai' => 'nullable|string|max:500',
        ]);

        $today = today()->toDateString();
        $loaiCa = $v['loai_ca'] ?? null;

        $query = DB::table('cham_cong_nhan_vien')
            ->where('MaTaiKhoan', $user->MaTaiKhoan)
            ->whereDate('ngay', $today);
        if ($loaiCa) {
            $query->where('loai_ca', $loaiCa);
        }
        $record = $query->orderByDesc('id')->first();

        if (!$record) {
            return response()->json(['success' => false, 'message' => 'Bạn chưa chấm công vào ca hôm nay'], 400);
        }

        $hosp = config('hospital');
        $radius = (float) ($hosp['checkin_radius_meters'] ?? 500);
        $distance = round($this->distanceMeters(
            (float) $v['vi_do'],
            (float) $v['kinh_do'],
            (float) $hosp['latitude'],
            (float) $hosp['longitude']
        ), 1);
        $isOffsite = $distance > $radius;
        $lyDo = trim((string) ($v['ly_do_ra_ngoai'] ?? ''));
        $proofUrl = $this->saveAttendanceImage($request, 'anh_checkout', 'anh_checkout_base64', 'checkout_' . $user->MaTaiKhoan);

        if ($isOffsite && ($lyDo === '' || !$proofUrl)) {
            return response()->json([
                'success' => false,
                'code' => 'OFFSITE_PROOF_REQUIRED',
                'message' => "Bạn đang chấm công ra ngoài vị trí bệnh viện (cách {$distance}m). Bắt buộc nhập lý do và cung cấp hình ảnh làm hết ca.",
                'data' => ['khoang_cach_m' => $distance, 'checkout_ngoai_vi_tri' => true],
            ], 422);
        }

        DB::table('cham_cong_nhan_vien')->where('id', $record->id)->update([
            'gio_checkout' => now(),
            'vi_do_checkout' => $v['vi_do'],
            'kinh_do_checkout' => $v['kinh_do'],
            'khoang_cach_checkout_m' => $distance,
            'checkout_ngoai_vi_tri' => $isOffsite,
            'ly_do_ra_ngoai' => $isOffsite ? $lyDo : ($lyDo ?: null),
            'anh_checkout' => $proofUrl ?? $record->anh_checkout,
            'trang_thai' => $record->trang_thai === 'di_muon' ? 'di_muon' : 'hoan_thanh',
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $isOffsite
                ? "Đã chấm công ra ca ngoài vị trí (cách {$distance}m) kèm lý do & ảnh minh chứng."
                : "Đã chấm công ra ca thành công tại {$hosp['name']}.",
            'data' => [
                'khoang_cach_checkout_m' => $distance,
                'checkout_ngoai_vi_tri' => $isOffsite,
                'anh_checkout' => $proofUrl,
            ],
        ]);
    }

    /**
     * Nhân viên xem chấm công hôm nay & lịch sử gần đây (đầy đủ ca làm, GPS, khuôn mặt, trạng thái duyệt công).
     * GET /nhan-vien/cham-cong/hom-nay
     */
    public function myAttendance(Request $request)
    {
        $user = $this->authAccount($request);
        $today = today()->toDateString();

        $todayRecords = DB::table('cham_cong_nhan_vien as cc')
            ->leftJoin('cakham as ck', 'cc.MaCa', '=', 'ck.MaCa')
            ->where('cc.MaTaiKhoan', $user->MaTaiKhoan)
            ->whereDate('cc.ngay', $today)
            ->select('cc.*', 'ck.TenCa')
            ->get();

        $historyQuery = DB::table('cham_cong_nhan_vien as cc')
            ->leftJoin('cakham as ck', 'cc.MaCa', '=', 'ck.MaCa')
            ->leftJoin('taikhoan as tk_d', 'cc.duyet_boi', '=', 'tk_d.MaTaiKhoan')
            ->leftJoin('bacsi as bs_d', 'tk_d.MaTaiKhoan', '=', 'bs_d.MaTaiKhoan')
            ->where('cc.MaTaiKhoan', $user->MaTaiKhoan)
            ->select(
                'cc.*',
                'ck.TenCa',
                DB::raw("COALESCE(NULLIF(tk_d.ho_ten, ''), NULLIF(TRIM(CONCAT(COALESCE(bs_d.ho,''), ' ', COALESCE(bs_d.ten,''))), ''), tk_d.email) as NguoiDuyetCong")
            );

        if ($request->filled('nam')) {
            $historyQuery->whereYear('cc.ngay', (int) $request->query('nam'));
        }
        if ($request->filled('thang')) {
            $historyQuery->whereMonth('cc.ngay', (int) $request->query('thang'));
        }

        $limit = ($request->filled('thang') || $request->filled('nam')) ? 62 : 40;
        $history = $historyQuery
            ->orderByDesc('cc.ngay')
            ->orderByDesc('cc.id')
            ->limit($limit)
            ->get();

        $summary = [
            'total' => $history->count(),
            'dung_gio' => $history->whereIn('trang_thai', ['dung_gio', 'hoan_thanh'])->count(),
            'di_tre' => $history->whereIn('trang_thai', ['di_tre', 'di_muon', 've_som'])->count(),
            'ngoai_vi_tri' => $history->where('checkout_ngoai_vi_tri', true)->count(),
            'da_duyet' => $history->where('trang_thai_duyet', 'da_duyet')->count(),
            'cho_duyet' => $history->where('trang_thai_duyet', 'cho_duyet')->count(),
            'tu_choi' => $history->where('trang_thai_duyet', 'tu_choi')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'hospital' => config('hospital'),
                'today' => $todayRecords,
                'history' => $history,
                'summary' => $summary,
            ],
        ]);
    }

    /**
     * Nhân viên tự xem phiếu lương các tháng (đầy đủ khoản thu nhập, KPI, người duyệt chi).
     * GET /nhan-vien/phieu-luong
     */
    public function myPayslips(Request $request)
    {
        $user = $this->authAccount($request);
        $rows = DB::table('bang_luong_thang as bl')
            ->join('taikhoan as tk', 'bl.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('bacsi as bs', 'tk.MaTaiKhoan', '=', 'bs.MaTaiKhoan')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('nhanviencheckin as nvc', 'tk.MaTaiKhoan', '=', 'nvc.MaTaiKhoan')
            ->leftJoin('nhanvienthungan as nvt', 'tk.MaTaiKhoan', '=', 'nvt.MaTaiKhoan')
            ->leftJoin('taikhoan as tk_d', 'bl.duyet_boi', '=', 'tk_d.MaTaiKhoan')
            ->where('bl.MaTaiKhoan', $user->MaTaiKhoan)
            ->select(
                'bl.*',
                'tk.VaiTro',
                'tk.email',
                'tk.sdt',
                'k.TenKhoa',
                DB::raw("COALESCE(NULLIF(tk.ho_ten, ''), NULLIF(TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvc.ho,''), ' ', COALESCE(nvc.ten,''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvt.Ho,''), ' ', COALESCE(nvt.Ten,''))), ''), tk.email) as HoTen"),
                DB::raw("COALESCE(NULLIF(tk_d.ho_ten, ''), tk_d.email) as NguoiDuyet")
            )
            ->orderByDesc('bl.nam')
            ->orderByDesc('bl.thang')
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Admin xem danh sách chấm công toàn viện.
     * GET /admin/cham-cong?ngay=YYYY-MM-DD
     */
    public function adminAttendance(Request $request)
    {
        $ngay = $request->query('ngay', today()->toDateString());
        $thang = $request->query('thang');
        $nam = $request->query('nam');

        $query = DB::table('cham_cong_nhan_vien as cc')
            ->join('taikhoan as tk', 'cc.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('bacsi as bs', 'tk.MaTaiKhoan', '=', 'bs.MaTaiKhoan')
            ->leftJoin('nhanviencheckin as nvc', 'tk.MaTaiKhoan', '=', 'nvc.MaTaiKhoan')
            ->leftJoin('nhanvienthungan as nvt', 'tk.MaTaiKhoan', '=', 'nvt.MaTaiKhoan')
            ->leftJoin('cakham as ca', 'cc.MaCa', '=', 'ca.MaCa')
            ->select(
                'cc.*',
                'tk.VaiTro',
                'tk.email',
                'tk.sdt',
                'ca.TenCa',
                DB::raw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvc.ho, ''), ' ', COALESCE(nvc.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvt.Ho, ''), ' ', COALESCE(nvt.Ten, ''))), ''), tk.email) as HoTen")
            );

        if ($thang && $nam) {
            $query->whereMonth('cc.ngay', (int) $thang)->whereYear('cc.ngay', (int) $nam);
        } elseif ($ngay) {
            $query->whereDate('cc.ngay', $ngay);
        }

        $rows = $query->orderByDesc('cc.ngay')->orderByDesc('cc.id')->get();

        return response()->json([
            'success' => true,
            'data' => [
                'hospital' => config('hospital'),
                'summary' => [
                    'total' => $rows->count(),
                    'dung_gio' => $rows->whereIn('trang_thai', ['dung_gio', 'hoan_thanh'])->count(),
                    'di_muon' => $rows->where('trang_thai', 'di_muon')->count(),
                    'trong_pham_vi' => $rows->where('trong_pham_vi', 1)->count(),
                ],
                'records' => $rows,
            ],
        ]);
    }

    /**
     * Admin xem cấu hình lương & KPI của toàn bộ nhân viên.
     * GET /admin/luong/cau-hinh
     */
    public function salaryConfigs()
    {
        $staff = $this->staffBaseQuery()->orderBy('tk.VaiTro')->get();
        $configs = DB::table('cau_hinh_luong_nhan_vien')->get()->keyBy('MaTaiKhoan');

        $result = $staff->map(function ($s) use ($configs) {
            $cfg = $configs->get($s->MaTaiKhoan);
            $def = $this->defaultSalaryByRole($s->VaiTro);
            return [
                'MaTaiKhoan' => $s->MaTaiKhoan,
                'HoTen' => $s->HoTen,
                'VaiTro' => $s->VaiTro,
                'email' => $s->email,
                'sdt' => $s->sdt,
                'luong_co_ban' => (float) ($cfg->luong_co_ban ?? $def['luong_co_ban']),
                'phu_cap_chuc_vu' => (float) ($cfg->phu_cap_chuc_vu ?? $def['phu_cap_chuc_vu']),
                'phu_cap_truc_dem' => (float) ($cfg->phu_cap_truc_dem ?? $def['phu_cap_truc_dem']),
                'phu_cap_truc_le' => (float) ($cfg->phu_cap_truc_le ?? $def['phu_cap_truc_le']),
                'don_gia_ca_kham' => (float) ($cfg->don_gia_ca_kham ?? $def['don_gia_ca_kham']),
                'don_gia_chi_dinh_cls' => (float) ($cfg->don_gia_chi_dinh_cls ?? $def['don_gia_chi_dinh_cls']),
            ];
        })->values();

        return response()->json(['success' => true, 'data' => $result]);
    }

    /**
     * Admin cập nhật cấu hình lương & KPI cho 1 nhân viên.
     * PUT /admin/luong/cau-hinh/{maTaiKhoan}
     */
    public function updateSalaryConfig(Request $request, $maTaiKhoan)
    {
        $v = $request->validate([
            'luong_co_ban' => 'required|numeric|min:0',
            'phu_cap_chuc_vu' => 'nullable|numeric|min:0',
            'phu_cap_truc_dem' => 'nullable|numeric|min:0',
            'phu_cap_truc_le' => 'nullable|numeric|min:0',
            'don_gia_ca_kham' => 'nullable|numeric|min:0',
            'don_gia_chi_dinh_cls' => 'nullable|numeric|min:0',
        ]);

        DB::table('cau_hinh_luong_nhan_vien')->updateOrInsert(
            ['MaTaiKhoan' => $maTaiKhoan],
            [
                'luong_co_ban' => $v['luong_co_ban'],
                'phu_cap_chuc_vu' => $v['phu_cap_chuc_vu'] ?? 0,
                'phu_cap_truc_dem' => $v['phu_cap_truc_dem'] ?? 250000,
                'phu_cap_truc_le' => $v['phu_cap_truc_le'] ?? 500000,
                'don_gia_ca_kham' => $v['don_gia_ca_kham'] ?? 0,
                'don_gia_chi_dinh_cls' => $v['don_gia_chi_dinh_cls'] ?? 0,
                'updated_by' => $this->authAccount($request)->MaTaiKhoan ?? null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        AuditLogger::log('update_salary_config', 'cau_hinh_luong_nhan_vien', $maTaiKhoan, null, $v, $request);

        return response()->json(['success' => true, 'message' => 'Đã cập nhật cấu hình lương & KPI']);
    }

    /**
     * Tính bảng lương tự động theo tháng/năm từ chấm công + lịch trực + ca khám + CLS.
     * POST /admin/luong/tinh-bang-luong
     */
    public function calculatePayroll(Request $request)
    {
        $v = $request->validate([
            'thang' => 'required|integer|min:1|max:12',
            'nam' => 'required|integer|min:2020|max:2100',
        ]);
        $thang = (int) $v['thang'];
        $nam = (int) $v['nam'];

        $staff = $this->staffBaseQuery()->get();
        $configs = DB::table('cau_hinh_luong_nhan_vien')->get()->keyBy('MaTaiKhoan');

        // Tổng hợp chấm công ĐÃ ĐƯỢC DUYỆT theo MaTaiKhoan (khép kín luồng Trưởng khoa/Admin duyệt -> Tính lương)
        $attendanceCounts = DB::table('cham_cong_nhan_vien')
            ->whereMonth('ngay', $thang)
            ->whereYear('ngay', $nam)
            ->where('trang_thai_duyet', 'da_duyet')
            ->select('MaTaiKhoan', DB::raw('COUNT(DISTINCT ngay) as so_ngay_cong'))
            ->groupBy('MaTaiKhoan')
            ->pluck('so_ngay_cong', 'MaTaiKhoan');

        $pendingAttendanceCount = DB::table('cham_cong_nhan_vien')
            ->whereMonth('ngay', $thang)
            ->whereYear('ngay', $nam)
            ->where('trang_thai_duyet', 'cho_duyet')
            ->count();

        // Tổng hợp ca trực 24/7 theo MaTaiKhoan & loai_truc
        $dutyRows = DB::table('phan_cong_truc')
            ->whereMonth('ngay', $thang)
            ->whereYear('ngay', $nam)
            ->get()
            ->groupBy('MaTaiKhoan');

        // Tổng hợp số ca khám hoàn thành cho Bác sĩ (ketluankham)
        $examCounts = DB::table('ketluankham')
            ->whereNull('deleted_at')
            ->whereMonth('NgayKetLuan', $thang)
            ->whereYear('NgayKetLuan', $nam)
            ->select('MaBacSi', DB::raw('COUNT(*) as cnt'))
            ->groupBy('MaBacSi')
            ->pluck('cnt', 'MaBacSi');

        // Tổng hợp phiếu chỉ định CLS do Bác sĩ chỉ định (qua lichkham -> lichlamviec)
        $clsCounts = DB::table('phieuchidinh as pcd')
            ->join('lichkham as lk', 'pcd.MaLichKham', '=', 'lk.MaLichKham')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->whereNull('pcd.deleted_at')
            ->whereMonth('pcd.NgayChiDinh', $thang)
            ->whereYear('pcd.NgayChiDinh', $nam)
            ->select('llv.MaBacSi', DB::raw('COUNT(*) as cnt'))
            ->groupBy('llv.MaBacSi')
            ->pluck('cnt', 'MaBacSi');

        $now = now();
        $batch = [];
        foreach ($staff as $s) {
            $cfg = $configs->get($s->MaTaiKhoan);
            $def = $this->defaultSalaryByRole($s->VaiTro);

            $luongCoBan = (float) ($cfg->luong_co_ban ?? $def['luong_co_ban']);
            $pcChucVu = (float) ($cfg->phu_cap_chuc_vu ?? $def['phu_cap_chuc_vu']);
            $pcTrucDem = (float) ($cfg->phu_cap_truc_dem ?? $def['phu_cap_truc_dem']);
            $pcTrucLe = (float) ($cfg->phu_cap_truc_le ?? $def['phu_cap_truc_le']);
            $giaCaKham = (float) ($cfg->don_gia_ca_kham ?? $def['don_gia_ca_kham']);
            $giaCls = (float) ($cfg->don_gia_chi_dinh_cls ?? $def['don_gia_chi_dinh_cls']);

            $soNgayCong = (int) ($attendanceCounts[$s->MaTaiKhoan] ?? 0);
            $duties = $dutyRows->get($s->MaTaiKhoan, collect());
            $trucThuong = $duties->where('loai_truc', 'thuong')->count();
            $trucCuoiTuan = $duties->where('loai_truc', 'cuoi_tuan')->count();
            $trucLe = $duties->where('loai_truc', 'ngay_le')->count();

            $soCaKham = $s->MaBacSi ? (int) ($examCounts[$s->MaBacSi] ?? 0) : 0;
            $soCls = $s->MaBacSi ? (int) ($clsCounts[$s->MaBacSi] ?? 0) : 0;

            $tongPhuCap = $pcChucVu + ($trucThuong + $trucCuoiTuan) * $pcTrucDem + $trucLe * $pcTrucLe;
            $thuLaoKpi = ($soCaKham * $giaCaKham) + ($soCls * $giaCls);
            $tongThuNhap = $luongCoBan + $tongPhuCap + $thuLaoKpi;

            $batch[] = [
                'MaTaiKhoan' => $s->MaTaiKhoan,
                'thang' => $thang,
                'nam' => $nam,
                'so_ngay_cong' => $soNgayCong,
                'so_ca_truc_thuong' => $trucThuong,
                'so_ca_truc_cuoi_tuan' => $trucCuoiTuan,
                'so_ca_truc_le' => $trucLe,
                'so_ca_kham_hoan_thanh' => $soCaKham,
                'so_phieu_cls' => $soCls,
                'luong_co_ban' => $luongCoBan,
                'tong_phu_cap' => $tongPhuCap,
                'thu_lao_kpi' => $thuLaoKpi,
                'tong_thu_nhap' => $tongThuNhap,
                'updated_at' => $now,
                'created_at' => $now,
            ];
        }

        if (!empty($batch)) {
            DB::table('bang_luong_thang')->upsert(
                $batch,
                ['MaTaiKhoan', 'thang', 'nam'],
                [
                    'so_ngay_cong', 'so_ca_truc_thuong', 'so_ca_truc_cuoi_tuan', 'so_ca_truc_le',
                    'so_ca_kham_hoan_thanh', 'so_phieu_cls', 'luong_co_ban', 'tong_phu_cap',
                    'thu_lao_kpi', 'tong_thu_nhap', 'updated_at',
                ]
            );
        }
        $count = count($batch);

        AuditLogger::log('calculate_payroll', 'bang_luong_thang', null, null, ['thang' => $thang, 'nam' => $nam, 'count' => $count], $request);

        return response()->json([
            'success' => true,
            'message' => "Đã tính bảng lương tháng {$thang}/{$nam} cho {$count} nhân viên (chỉ tính công đã duyệt)"
                . ($pendingAttendanceCount > 0 ? " — Lưu ý: còn {$pendingAttendanceCount} lượt chấm công chưa duyệt." : '.'),
            'pending_attendance_count' => $pendingAttendanceCount,
        ]);
    }

    /**
     * Admin duyệt tất cả chấm công còn chờ duyệt trong ngày (cho các khối không có Trưởng khoa / toàn viện).
     * POST /admin/cham-cong/duyet-tat-ca
     */
    public function adminApproveAllAttendance(Request $request)
    {
        $admin = $this->authAccount($request);
        $ngay = $request->input('ngay', today()->toDateString());
        $updated = DB::table('cham_cong_nhan_vien')
            ->whereDate('ngay', $ngay)
            ->where('trang_thai_duyet', 'cho_duyet')
            ->update([
                'trang_thai_duyet' => 'da_duyet',
                'duyet_boi' => $admin->MaTaiKhoan ?? null,
                'duyet_luc' => now(),
                'ghi_chu_duyet' => 'Admin duyệt cuối ngày',
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => "Đã duyệt {$updated} lượt chấm công ngày {$ngay}",
            'updated' => $updated,
        ]);
    }

    /**
     * Admin / Kế toán xem danh sách bảng lương tháng đầy đủ trường + danh sách kỳ có dữ liệu.
     * GET /admin/luong/bang-luong?thang=11&nam=2026
     * GET /cashier/luong/bang-luong?thang=11&nam=2026
     */
    public function payrollList(Request $request)
    {
        $thang = (int) $request->query('thang', now()->month);
        $nam = (int) $request->query('nam', now()->year);

        $rows = DB::table('bang_luong_thang as bl')
            ->join('taikhoan as tk', 'bl.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('taikhoan as tk_duyet', 'bl.duyet_boi', '=', 'tk_duyet.MaTaiKhoan')
            ->leftJoin('bacsi as bs', 'tk.MaTaiKhoan', '=', 'bs.MaTaiKhoan')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('nhanviencheckin as nvc', 'tk.MaTaiKhoan', '=', 'nvc.MaTaiKhoan')
            ->leftJoin('nhanvienthungan as nvt', 'tk.MaTaiKhoan', '=', 'nvt.MaTaiKhoan')
            ->where('bl.thang', $thang)
            ->where('bl.nam', $nam)
            ->select(
                'bl.*',
                'tk.VaiTro',
                'tk.email',
                'tk.sdt',
                'k.TenKhoa',
                DB::raw("COALESCE(NULLIF(tk.ho_ten, ''), NULLIF(TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvc.ho, ''), ' ', COALESCE(nvc.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvt.Ho, ''), ' ', COALESCE(nvt.Ten, ''))), ''), tk.email) as HoTen"),
                DB::raw("COALESCE(NULLIF(tk_duyet.ho_ten, ''), tk_duyet.email) as NguoiDuyet")
            )
            ->orderByRaw("CASE WHEN bl.trang_thai = 'cho_ketoan_duyet' THEN 0 WHEN bl.trang_thai = 'da_duyet' THEN 1 WHEN bl.trang_thai = 'da_chi_tra' THEN 2 ELSE 3 END")
            ->orderByDesc('bl.tong_thu_nhap')
            ->get();

        $availablePeriods = DB::table('bang_luong_thang')
            ->select('thang', 'nam', DB::raw('COUNT(*) as cnt'))
            ->groupBy('thang', 'nam')
            ->orderByDesc('nam')
            ->orderByDesc('thang')
            ->limit(12)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'thang' => $thang,
                'nam' => $nam,
                'total_payroll' => (float) $rows->sum('tong_thu_nhap'),
                'total_base' => (float) $rows->sum('luong_co_ban'),
                'total_allowance' => (float) $rows->sum('tong_phu_cap'),
                'total_kpi' => (float) $rows->sum('thu_lao_kpi'),
                'draft_count' => $rows->where('trang_thai', 'nhap')->count(),
                'pending_count' => $rows->where('trang_thai', 'cho_ketoan_duyet')->count(),
                'approved_only_count' => $rows->where('trang_thai', 'da_duyet')->count(),
                'approved_count' => $rows->whereIn('trang_thai', ['da_duyet', 'da_chi_tra'])->count(),
                'paid_count' => $rows->where('trang_thai', 'da_chi_tra')->count(),
                'available_periods' => $availablePeriods,
                'rows' => $rows,
            ],
        ]);
    }

    /**
     * Admin (HR - Maker): Chốt công & gửi Kế toán duyệt (nhap <-> cho_ketoan_duyet).
     * PATCH /admin/luong/bang-luong/{id}/trang-thai
     */
    public function updatePayrollStatus(Request $request, $id)
    {
        $v = $request->validate([
            'trang_thai' => 'required|in:nhap,cho_ketoan_duyet',
        ]);

        $row = DB::table('bang_luong_thang')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu lương'], 404);
        }
        if (in_array($row->trang_thai, ['da_duyet', 'da_chi_tra'], true)) {
            return response()->json(['success' => false, 'message' => 'Phiếu lương đã được Kế toán duyệt/chi trả, không thể sửa ở bước HR'], 422);
        }

        DB::table('bang_luong_thang')->where('id', $id)->update([
            'trang_thai' => $v['trang_thai'],
            'updated_at' => now(),
        ]);

        AuditLogger::log('hr_submit_payroll', 'bang_luong_thang', $id, ['trang_thai' => $row->trang_thai], $v, $request);

        return response()->json([
            'success' => true,
            'message' => $v['trang_thai'] === 'cho_ketoan_duyet' ? 'Đã gửi phiếu lương sang Kế toán duyệt' : 'Đã chuyển về trạng thái Nháp',
        ]);
    }

    /**
     * Kế toán / Thu ngân (Checker): Duyệt chi, trả lại HR, hoặc xác nhận đã chi trả.
     * Đồng bộ thông báo realtime tới Nhân viên (khi duyệt/chi trả) và Admin HR (khi trả lại rà soát).
     * PATCH /cashier/luong/bang-luong/{id}/trang-thai
     */
    public function cashierUpdatePayrollStatus(Request $request, $id)
    {
        $v = $request->validate([
            'trang_thai' => 'required|in:nhap,da_duyet,da_chi_tra',
            'ghi_chu' => 'nullable|string|max:500',
        ]);

        $row = DB::table('bang_luong_thang')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu lương'], 404);
        }

        $update = [
            'trang_thai' => $v['trang_thai'],
            'ngay_duyet' => $v['trang_thai'] !== 'nhap' ? now() : null,
            'duyet_boi' => $this->authAccount($request)->MaTaiKhoan ?? null,
            'updated_at' => now(),
        ];
        if (array_key_exists('ghi_chu', $v) && $v['ghi_chu'] !== null && trim((string) $v['ghi_chu']) !== '') {
            $update['ghi_chu'] = trim((string) $v['ghi_chu']);
        }

        DB::table('bang_luong_thang')->where('id', $id)->update($update);

        AuditLogger::log('finance_payroll_status', 'bang_luong_thang', $id, ['trang_thai' => $row->trang_thai], $v, $request);

        // Đồng bộ thông báo realtime sang Nhân viên hoặc Admin HR
        try {
            $ky = "{$row->thang}/{$row->nam}";
            $tongFmt = number_format((float) ($row->tong_thu_nhap ?? 0), 0, ',', '.') . ' đ';
            if ($v['trang_thai'] === 'da_chi_tra' && !empty($row->MaTaiKhoan)) {
                \App\Services\NotificationService::send(
                    (int) $row->MaTaiKhoan,
                    'thong_bao_chung',
                    "Đã chi trả lương Tháng {$ky}",
                    "Kế toán đã xác nhận chi trả phiếu lương Tháng {$ky} của bạn (Tổng thực nhận: {$tongFmt}). Bạn có thể xem chi tiết trong mục Lịch sử Công & Bảng lương."
                );
            } elseif ($v['trang_thai'] === 'da_duyet' && !empty($row->MaTaiKhoan)) {
                \App\Services\NotificationService::send(
                    (int) $row->MaTaiKhoan,
                    'thong_bao_chung',
                    "Phiếu lương Tháng {$ky} đã được duyệt chi",
                    "Kế toán đã duyệt chi phiếu lương Tháng {$ky} ({$tongFmt}) và đang chuẩn bị chuyển khoản."
                );
            } elseif ($v['trang_thai'] === 'nhap') {
                $admins = DB::table('taikhoan')->where('VaiTro', 'admin')->pluck('MaTaiKhoan');
                $reason = !empty($v['ghi_chu']) ? ' Lý do: ' . trim((string) $v['ghi_chu']) : '';
                foreach ($admins as $admId) {
                    \App\Services\NotificationService::send(
                        (int) $admId,
                        'thong_bao_chung',
                        "Kế toán trả lại phiếu lương #{$id} (Tháng {$ky})",
                        "Phiếu lương #{$id} đã được trả về trạng thái Nháp để HR rà soát lại.{$reason}"
                    );
                }
            }
        } catch (\Throwable $e) {
        }

        $msg = match ($v['trang_thai']) {
            'da_duyet' => 'Kế toán đã duyệt chi phiếu lương & thông báo nhân viên',
            'da_chi_tra' => 'Đã xác nhận chi trả lương & gửi thông báo tới nhân viên',
            default => 'Đã trả lại HR chỉnh sửa & thông báo Admin',
        };

        return response()->json(['success' => true, 'message' => $msg]);
    }
}
