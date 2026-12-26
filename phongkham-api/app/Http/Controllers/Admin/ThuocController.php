<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Thuoc;
use Illuminate\Http\Request;

class ThuocController extends Controller
{
    public function index()
    {
        try {
            $list = Thuoc::all();
            return response()->json(['success' => true, 'data' => $list]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'TenThuoc' => 'required|string|max:255',
                'DonViTinh' => 'required|string|max:50',
                'HamLuong' => 'nullable|string|max:100',
                'Gia' => 'required|numeric|min:0',
                'MoTa' => 'nullable|string',
                'TrangThai' => 'nullable|string|max:50',
            ]);

            $thuoc = Thuoc::create($validated);
            return response()->json(['success' => true, 'data' => $thuoc]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        try {
            $thuoc = Thuoc::findOrFail($id);
            return response()->json(['success' => true, 'data' => $thuoc]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'TenThuoc' => 'sometimes|required|string|max:255',
                'DonViTinh' => 'sometimes|required|string|max:50',
                'HamLuong' => 'nullable|string|max:100',
                'Gia' => 'sometimes|required|numeric|min:0',
                'MoTa' => 'nullable|string',
                'TrangThai' => 'nullable|string|max:50',
                'muc_canh_bao' => 'nullable|integer|min:0',
                'duoc_bhyt_chi_tra' => 'nullable|boolean',
            ]);

            $thuoc = Thuoc::findOrFail($id);
            $upd = $validated;
            if (array_key_exists('duoc_bhyt_chi_tra', $upd)) {
                $upd['duoc_bhyt_chi_tra'] = $upd['duoc_bhyt_chi_tra'] ? 1 : 0;
            }
            \Illuminate\Support\Facades\DB::table('thuoc')->where('MaThuoc', $id)->update($upd);
            $thuoc = \Illuminate\Support\Facades\DB::table('thuoc')->where('MaThuoc', $id)->first();
            return response()->json(['success' => true, 'message' => 'Đã cập nhật danh mục thuốc', 'data' => $thuoc]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $thuoc = Thuoc::findOrFail($id);
            $inPrescription = \Illuminate\Support\Facades\DB::table('ct_donthuoc')->where('MaThuoc', $id)->exists();
            $inBatch = \Illuminate\Support\Facades\DB::table('lo_thuoc')->where('MaThuoc', $id)->where('so_don_vi_ton', '>', 0)->exists();
            if ($inPrescription || $inBatch) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể xóa thuốc đang có tồn kho hoặc đã được kê trong đơn thuốc',
                ], 422);
            }
            $thuoc->delete();
            return response()->json(['success' => true, 'message' => 'Xoa thuoc thanh cong']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
