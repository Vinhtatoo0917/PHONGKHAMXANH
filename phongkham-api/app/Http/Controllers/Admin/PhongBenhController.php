<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PhongBenhController extends Controller
{
    public function index()
    {
        $rooms = DB::table('phongbenh')->orderBy('MaPhong')->get();
        $beds = DB::table('giuongbenh')->orderBy('MaGiuong')->get()->groupBy('MaPhong');

        $data = $rooms->map(function ($r) use ($beds) {
            $roomBeds = $beds->get($r->MaPhong, collect());
            return [
                'MaPhong' => $r->MaPhong,
                'TenPhong' => $r->TenPhong,
                'LoaiPhong' => $r->LoaiPhong,
                'GiaPhong' => $r->GiaPhong,
                'tong_giuong' => $roomBeds->count(),
                'giuong_trong' => $roomBeds->where('TrangThai', 'trong')->count(),
                'giuong' => $roomBeds->values(),
            ];
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'TenPhong' => 'required|string|max:255',
            'LoaiPhong' => 'nullable|string|max:100',
            'GiaPhong' => 'required|numeric|min:0',
            'so_giuong' => 'nullable|integer|min:0|max:50',
        ]);

        $maPhong = DB::transaction(function () use ($v) {
            $id = DB::table('phongbenh')->insertGetId([
                'TenPhong' => $v['TenPhong'],
                'LoaiPhong' => $v['LoaiPhong'] ?? 'Thường',
                'GiaPhong' => $v['GiaPhong'],
            ]);

            $count = (int) ($v['so_giuong'] ?? 0);
            for ($i = 0; $i < $count; $i++) {
                DB::table('giuongbenh')->insert([
                    'MaPhong' => $id,
                    'TrangThai' => 'trong',
                ]);
            }
            return $id;
        });

        AuditLogger::log('create_inpatient_room', 'phongbenh', $maPhong, null, $v, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo phòng bệnh & giường nội trú',
            'data' => ['MaPhong' => $maPhong],
        ], 201);
    }

    public function addBed(Request $request, $maPhong)
    {
        $room = DB::table('phongbenh')->where('MaPhong', $maPhong)->first();
        if (!$room) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy phòng bệnh'], 404);
        }

        $id = DB::table('giuongbenh')->insertGetId([
            'MaPhong' => $maPhong,
            'TrangThai' => 'trong',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã thêm giường mới',
            'data' => ['MaGiuong' => $id],
        ], 201);
    }

    public function updateBedStatus(Request $request, $maGiuong)
    {
        $v = $request->validate([
            'TrangThai' => 'required|in:trong,bao_tri',
        ]);

        $bed = DB::table('giuongbenh')->where('MaGiuong', $maGiuong)->first();
        if (!$bed) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy giường bệnh'], 404);
        }
        $hasActiveStay = DB::table('nhapvien')->where('MaGiuong', $maGiuong)->where('TrangThai', 'dang_dieu_tri')->exists();
        if (in_array($bed->TrangThai, ['co_benh_nhan', 'dang_su_dung'], true) || $hasActiveStay) {
            return response()->json(['success' => false, 'message' => 'Giường đang có bệnh nhân nằm, không thể đổi trạng thái'], 422);
        }

        DB::table('giuongbenh')->where('MaGiuong', $maGiuong)->update(['TrangThai' => $v['TrangThai']]);

        return response()->json(['success' => true, 'message' => 'Đã cập nhật trạng thái giường']);
    }
}
