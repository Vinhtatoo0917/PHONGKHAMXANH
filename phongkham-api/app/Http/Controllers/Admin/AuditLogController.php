<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('audit_log as al')
            ->leftJoin('taikhoan as tk', 'al.ma_tai_khoan', '=', 'tk.MaTaiKhoan')
            ->select(
                'al.id',
                'al.ma_tai_khoan',
                'tk.email',
                'tk.sdt',
                'al.vai_tro',
                'al.hanh_dong',
                'al.bang_du_lieu',
                'al.ban_ghi_id',
                'al.du_lieu_cu',
                'al.du_lieu_moi',
                'al.ip_address',
                'al.created_at'
            );

        if ($request->filled('bang_du_lieu')) {
            $query->where('al.bang_du_lieu', $request->string('bang_du_lieu')->toString());
        }
        if ($request->filled('hanh_dong')) {
            $query->where('al.hanh_dong', $request->string('hanh_dong')->toString());
        }
        if ($request->filled('ma_tai_khoan')) {
            $query->where('al.ma_tai_khoan', (int) $request->input('ma_tai_khoan'));
        }
        if ($request->filled('tu_ngay')) {
            $query->whereDate('al.created_at', '>=', $request->string('tu_ngay')->toString());
        }
        if ($request->filled('den_ngay')) {
            $query->whereDate('al.created_at', '<=', $request->string('den_ngay')->toString());
        }
        if ($request->filled('q')) {
            $q = trim($request->string('q')->toString());
            $query->where(function ($sub) use ($q) {
                $sub->where('tk.email', 'like', "%{$q}%")
                    ->orWhere('tk.sdt', 'like', "%{$q}%")
                    ->orWhere('al.hanh_dong', 'like', "%{$q}%")
                    ->orWhere('al.bang_du_lieu', 'like', "%{$q}%")
                    ->orWhere('al.vai_tro', 'like', "%{$q}%")
                    ->orWhere('al.ip_address', 'like', "%{$q}%");
            });
        }

        $limit = min(max((int) $request->input('limit', 80), 1), 200);
        $logs = $query->orderByDesc('al.id')->limit($limit)->get()->map(function ($row) {
            $row->du_lieu_cu = $row->du_lieu_cu ? json_decode($row->du_lieu_cu, true) : null;
            $row->du_lieu_moi = $row->du_lieu_moi ? json_decode($row->du_lieu_moi, true) : null;
            return $row;
        });

        return response()->json([
            'success' => true,
            'message' => 'Lấy nhật ký kiểm toán thành công',
            'data' => $logs,
        ]);
    }
}
