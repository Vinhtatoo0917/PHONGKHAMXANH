<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class NhanVienController extends Controller
{
    private const ALLOWED_ROLES = ['yta', 'checkin', 'duocsi', 'ktv_xn', 'ktv_cdha', 'thungan', 'admin'];
    private const ALL_STAFF_ROLES = ['bacsi', 'yta', 'checkin', 'thungan', 'duocsi', 'ktv_xn', 'ktv_cdha', 'admin'];
    private const ROLE_LABELS = [
        'bacsi' => 'Bác sĩ',
        'yta' => 'Y tá / Điều dưỡng',
        'checkin' => 'Lễ tân (Check-in)',
        'thungan' => 'Thu ngân',
        'duocsi' => 'Dược sĩ',
        'ktv_xn' => 'KTV Xét nghiệm',
        'ktv_cdha' => 'KTV CĐHA',
        'admin' => 'Quản trị viên',
    ];

    /**
     * Dashboard thống kê tổng quan toàn bộ nhân viên (bao gồm cả Bác sĩ).
     * GET /admin/nhan-vien/dashboard
     */
    public function dashboard()
    {
        $rows = DB::table('taikhoan as tk')
            ->leftJoin('bacsi as bs', 'tk.MaTaiKhoan', '=', 'bs.MaTaiKhoan')
            ->leftJoin('nhanviencheckin as nvc', 'tk.MaTaiKhoan', '=', 'nvc.MaTaiKhoan')
            ->leftJoin('nhanvienthungan as nvt', 'tk.MaTaiKhoan', '=', 'nvt.MaTaiKhoan')
            ->whereIn('tk.VaiTro', self::ALL_STAFF_ROLES)
            ->select(
                'tk.MaTaiKhoan',
                'tk.sdt',
                'tk.email',
                'tk.VaiTro',
                'tk.avatar',
                'tk.cho_phep_chinh_sua',
                'tk.trangthaihoatdong',
                'tk.dangnhaplancuoi',
                'tk.ngaytao',
                'bs.ChuyenKhoa',
                DB::raw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvc.ho, ''), ' ', COALESCE(nvc.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvt.Ho, ''), ' ', COALESCE(nvt.Ten, ''))), ''), '') as HoTen")
            )
            ->get();

        $totalStaff = $rows->count();
        $activeStaff = $rows->where('trangthaihoatdong', 'active')->count();
        $inactiveStaff = $totalStaff - $activeStaff;
        $editableStaff = $rows->filter(fn ($r) => (int) ($r->cho_phep_chinh_sua ?? 0) === 1)->count();
        $today = today()->toDateString();
        $activeToday = $rows->filter(fn ($r) => !empty($r->dangnhaplancuoi) && str_starts_with((string) $r->dangnhaplancuoi, $today))->count();

        $byRole = [];
        foreach (self::ALL_STAFF_ROLES as $roleKey) {
            $roleRows = $rows->where('VaiTro', $roleKey);
            $byRole[] = [
                'role' => $roleKey,
                'label' => self::ROLE_LABELS[$roleKey] ?? $roleKey,
                'total' => $roleRows->count(),
                'active' => $roleRows->where('trangthaihoatdong', 'active')->count(),
                'inactive' => $roleRows->where('trangthaihoatdong', '!=', 'active')->count(),
            ];
        }

        $recentLogins = $rows
            ->filter(fn ($r) => !empty($r->dangnhaplancuoi))
            ->sortByDesc('dangnhaplancuoi')
            ->take(8)
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_staff' => $totalStaff,
                    'active_staff' => $activeStaff,
                    'inactive_staff' => $inactiveStaff,
                    'editable_staff' => $editableStaff,
                    'active_today' => $activeToday,
                ],
                'by_role' => $byRole,
                'recent_logins' => $recentLogins,
            ],
        ]);
    }

    /**
     * Danh sách nhân sự theo vai trò.
     * GET /admin/nhan-vien?role=yta&search=...&status=active&include_doctors=1
     */
    public function index(Request $request)
    {
        $role = $request->query('role');
        $status = $request->query('status');
        $includeDoctors = $request->boolean('include_doctors', false) || $role === 'bacsi';
        $search = trim((string) $request->query('search', ''));

        $rolesPool = $includeDoctors ? self::ALL_STAFF_ROLES : self::ALLOWED_ROLES;

        $query = DB::table('taikhoan as tk')
            ->leftJoin('bacsi as bs', 'tk.MaTaiKhoan', '=', 'bs.MaTaiKhoan')
            ->leftJoin('nhanviencheckin as nvc', 'tk.MaTaiKhoan', '=', 'nvc.MaTaiKhoan')
            ->leftJoin('nhanvienthungan as nvt', 'tk.MaTaiKhoan', '=', 'nvt.MaTaiKhoan')
            ->whereIn('tk.VaiTro', $rolesPool)
            ->select(
                'tk.MaTaiKhoan',
                'tk.sdt',
                'tk.email',
                'tk.VaiTro',
                'tk.avatar',
                'tk.cho_phep_chinh_sua',
                'tk.trangthaihoatdong',
                'tk.dangnhaplancuoi',
                'tk.ngaytao',
                'bs.MaBacSi',
                'bs.ChuyenKhoa',
                'nvt.MaThuNgan',
                DB::raw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvc.ho, ''), ' ', COALESCE(nvc.ten, ''))), ''), NULLIF(TRIM(CONCAT(COALESCE(nvt.Ho, ''), ' ', COALESCE(nvt.Ten, ''))), ''), '') as HoTen")
            );

        if ($role && in_array($role, $rolesPool, true)) {
            $query->where('tk.VaiTro', $role);
        }

        if ($status && in_array($status, ['active', 'inactive'], true)) {
            $query->where('tk.trangthaihoatdong', $status);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('tk.email', 'like', $like)
                    ->orWhere('tk.sdt', 'like', $like)
                    ->orWhere('bs.ho', 'like', $like)
                    ->orWhere('bs.ten', 'like', $like)
                    ->orWhereRaw("TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))) LIKE ?", [$like])
                    ->orWhere('bs.ChuyenKhoa', 'like', $like)
                    ->orWhere('nvc.ho', 'like', $like)
                    ->orWhere('nvc.ten', 'like', $like)
                    ->orWhereRaw("TRIM(CONCAT(COALESCE(nvc.ho, ''), ' ', COALESCE(nvc.ten, ''))) LIKE ?", [$like])
                    ->orWhere('nvt.Ho', 'like', $like)
                    ->orWhere('nvt.Ten', 'like', $like)
                    ->orWhereRaw("TRIM(CONCAT(COALESCE(nvt.Ho, ''), ' ', COALESCE(nvt.Ten, ''))) LIKE ?", [$like]);
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderByDesc('tk.MaTaiKhoan')->get(),
        ]);
    }

    /**
     * Tạo mới tài khoản nhân viên (Y tá, Lễ tân, Dược sĩ, KTV XN, KTV CĐHA, Thu ngân, Admin).
     * POST /admin/nhan-vien
     */
    public function store(Request $request)
    {
        $v = $request->validate([
            'vai_tro' => 'required|in:yta,checkin,duocsi,ktv_xn,ktv_cdha,thungan,admin',
            'email' => 'required|email|unique:taikhoan,email',
            'sdt' => 'required|string|max:15|unique:taikhoan,sdt',
            'mat_khau' => 'required|string|min:6',
            'ho' => 'nullable|string|max:50',
            'ten' => 'nullable|string|max:50',
        ]);

        $maTaiKhoan = DB::transaction(function () use ($v) {
            $id = DB::table('taikhoan')->insertGetId([
                'sdt' => $v['sdt'],
                'email' => $v['email'],
                'MatKhau' => Hash::make($v['mat_khau']),
                'VaiTro' => $v['vai_tro'],
                'trangthaihoatdong' => 'active',
                'ngaytao' => now(),
            ]);

            $ho = $v['ho'] ?? '';
            $ten = $v['ten'] ?? '';

            if ($v['vai_tro'] === 'checkin') {
                DB::table('nhanviencheckin')->insert([
                    'MaTaiKhoan' => $id,
                    'ho' => $ho ?: 'Lễ',
                    'ten' => $ten ?: 'Tân',
                    'sdt' => $v['sdt'],
                    'email' => $v['email'],
                    'trangthai' => 'active',
                    'ngaybatdaulam' => now(),
                ]);
            } elseif ($v['vai_tro'] === 'thungan') {
                DB::table('nhanvienthungan')->insert([
                    'MaTaiKhoan' => $id,
                    'Ho' => $ho ?: 'Thu',
                    'Ten' => $ten ?: 'Ngân',
                    'SDT' => $v['sdt'],
                    'Email' => $v['email'],
                    'TrangThai' => 'active',
                    'NgayBatDauLam' => now(),
                ]);
            }

            return $id;
        });

        AuditLogger::log('create_staff', 'taikhoan', $maTaiKhoan, null, [
            'VaiTro' => $v['vai_tro'],
            'email' => $v['email'],
        ], $request);

        return response()->json([
            'success' => true,
            'message' => 'Tạo tài khoản nhân viên thành công',
            'data' => ['MaTaiKhoan' => $maTaiKhoan],
        ], 201);
    }

    /**
     * Cập nhật thông tin cơ bản nhân viên.
     * PUT /admin/nhan-vien/{maTaiKhoan}
     */
    public function update(Request $request, $maTaiKhoan)
    {
        $tk = DB::table('taikhoan')->where('MaTaiKhoan', $maTaiKhoan)->first();
        if (!$tk || !in_array($tk->VaiTro, self::ALL_STAFF_ROLES, true)) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy nhân viên'], 404);
        }

        $v = $request->validate([
            'email' => 'required|email|unique:taikhoan,email,' . $maTaiKhoan . ',MaTaiKhoan',
            'sdt' => 'required|string|max:15|unique:taikhoan,sdt,' . $maTaiKhoan . ',MaTaiKhoan',
            'ho' => 'nullable|string|max:50',
            'ten' => 'nullable|string|max:50',
            'vai_tro' => 'nullable|in:yta,checkin,duocsi,ktv_xn,ktv_cdha,thungan,admin,bacsi',
        ]);

        DB::transaction(function () use ($v, $tk, $maTaiKhoan) {
            $tkUpdate = [
                'email' => $v['email'],
                'sdt' => $v['sdt'],
            ];
            if (!empty($v['vai_tro']) && $tk->VaiTro !== 'bacsi' && $v['vai_tro'] !== 'bacsi') {
                $tkUpdate['VaiTro'] = $v['vai_tro'];
            }
            DB::table('taikhoan')->where('MaTaiKhoan', $maTaiKhoan)->update($tkUpdate);

            $ho = trim((string) ($v['ho'] ?? ''));
            $ten = trim((string) ($v['ten'] ?? ''));

            if ($tk->VaiTro === 'checkin') {
                $upd = ['email' => $v['email'], 'sdt' => $v['sdt']];
                if ($ho !== '') $upd['ho'] = $ho;
                if ($ten !== '') $upd['ten'] = $ten;
                DB::table('nhanviencheckin')->where('MaTaiKhoan', $maTaiKhoan)->update($upd);
            } elseif ($tk->VaiTro === 'thungan') {
                $upd = ['Email' => $v['email'], 'SDT' => $v['sdt']];
                if ($ho !== '') $upd['Ho'] = $ho;
                if ($ten !== '') $upd['Ten'] = $ten;
                DB::table('nhanvienthungan')->where('MaTaiKhoan', $maTaiKhoan)->update($upd);
            } elseif ($tk->VaiTro === 'bacsi') {
                $upd = [];
                if ($ho !== '') $upd['ho'] = $ho;
                if ($ten !== '') $upd['ten'] = $ten;
                if (!empty($upd)) {
                    DB::table('bacsi')->where('MaTaiKhoan', $maTaiKhoan)->update($upd);
                }
            }
        });

        AuditLogger::log('update_staff', 'taikhoan', $maTaiKhoan, [
            'email' => $tk->email,
            'sdt' => $tk->sdt,
            'VaiTro' => $tk->VaiTro,
        ], $v, $request);

        return response()->json(['success' => true, 'message' => 'Cập nhật thông tin nhân viên thành công']);
    }

    /**
     * Khóa / Mở khóa tài khoản nhân viên.
     * PATCH /admin/nhan-vien/{maTaiKhoan}/trang-thai
     */
    public function updateStatus(Request $request, $maTaiKhoan)
    {
        $v = $request->validate([
            'trangthaihoatdong' => 'required|in:active,inactive',
        ]);

        $auth = $request->attributes->get('auth_account');
        if ($auth && (int) $auth->MaTaiKhoan === (int) $maTaiKhoan && $v['trangthaihoatdong'] === 'inactive') {
            return response()->json(['success' => false, 'message' => 'Không thể tự khóa tài khoản đang đăng nhập'], 422);
        }

        $tk = DB::table('taikhoan')->where('MaTaiKhoan', $maTaiKhoan)->first();
        if (!$tk) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy tài khoản'], 404);
        }

        DB::table('taikhoan')->where('MaTaiKhoan', $maTaiKhoan)->update([
            'trangthaihoatdong' => $v['trangthaihoatdong'],
        ]);

        if ($tk->VaiTro === 'checkin') {
            DB::table('nhanviencheckin')->where('MaTaiKhoan', $maTaiKhoan)->update(['trangthai' => $v['trangthaihoatdong']]);
        } elseif ($tk->VaiTro === 'thungan') {
            DB::table('nhanvienthungan')->where('MaTaiKhoan', $maTaiKhoan)->update(['TrangThai' => $v['trangthaihoatdong']]);
        }

        AuditLogger::log('toggle_staff_status', 'taikhoan', $maTaiKhoan, ['trangthaihoatdong' => $tk->trangthaihoatdong], $v, $request);

        return response()->json(['success' => true, 'message' => 'Cập nhật trạng thái nhân viên thành công']);
    }

    /**
     * Đặt lại mật khẩu nhân viên.
     * PATCH /admin/nhan-vien/{maTaiKhoan}/reset-mat-khau
     */
    public function resetPassword(Request $request, $maTaiKhoan)
    {
        $v = $request->validate([
            'mat_khau' => 'required|string|min:6',
        ]);

        $updated = DB::table('taikhoan')->where('MaTaiKhoan', $maTaiKhoan)->update([
            'MatKhau' => Hash::make($v['mat_khau']),
        ]);

        if (!$updated) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy tài khoản'], 404);
        }

        AuditLogger::log('reset_staff_password', 'taikhoan', $maTaiKhoan, null, null, $request);

        return response()->json(['success' => true, 'message' => 'Đặt lại mật khẩu thành công']);
    }
}
