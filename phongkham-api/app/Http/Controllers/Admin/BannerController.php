<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BannerController extends Controller
{
    public function publicIndex()
    {
        $rows = DB::table('banners')
            ->where('trang_thai', 1)
            ->orderBy('thu_tu')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function index()
    {
        $rows = DB::table('banners')
            ->orderBy('thu_tu')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tag' => 'nullable|string|max:60',
            'tieu_de' => 'required|string|max:180',
            'mo_ta' => 'nullable|string|max:300',
            'hinh_anh' => 'nullable|string|max:500',
            'image_file' => 'nullable|image|max:5120',
            'mau_nen' => 'nullable|string|max:20',
            'hanh_dong' => 'nullable|string|max:60',
            'thu_tu' => 'nullable|integer|min:1|max:999',
            'trang_thai' => 'nullable',
        ]);

        $imagePath = trim((string) ($validated['hinh_anh'] ?? ''));
        if ($request->hasFile('image_file')) {
            $imagePath = $this->saveUploadedImage($request->file('image_file'));
        }
        if ($imagePath === '') {
            $imagePath = '/images/banners/banner_1.jpg';
        }

        $id = DB::table('banners')->insertGetId([
            'tag' => trim((string) ($validated['tag'] ?? 'ƯU ĐÃI')) ?: 'ƯU ĐÃI',
            'tieu_de' => trim($validated['tieu_de']),
            'mo_ta' => trim((string) ($validated['mo_ta'] ?? '')),
            'hinh_anh' => $imagePath,
            'mau_nen' => trim((string) ($validated['mau_nen'] ?? '#0F4C81')) ?: '#0F4C81',
            'hanh_dong' => trim((string) ($validated['hanh_dong'] ?? 'dat_lich')) ?: 'dat_lich',
            'thu_tu' => (int) ($validated['thu_tu'] ?? 1),
            'trang_thai' => filter_var($request->input('trang_thai', true), FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo banner quảng cáo mới.',
            'data' => DB::table('banners')->where('id', $id)->first(),
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $existing = DB::table('banners')->where('id', $id)->first();
        if (!$existing) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy banner.',
            ], 404);
        }

        $validated = $request->validate([
            'tag' => 'nullable|string|max:60',
            'tieu_de' => 'required|string|max:180',
            'mo_ta' => 'nullable|string|max:300',
            'hinh_anh' => 'nullable|string|max:500',
            'image_file' => 'nullable|image|max:5120',
            'mau_nen' => 'nullable|string|max:20',
            'hanh_dong' => 'nullable|string|max:60',
            'thu_tu' => 'nullable|integer|min:1|max:999',
            'trang_thai' => 'nullable',
        ]);

        $imagePath = trim((string) ($validated['hinh_anh'] ?? $existing->hinh_anh));
        if ($request->hasFile('image_file')) {
            $imagePath = $this->saveUploadedImage($request->file('image_file'));
        }

        DB::table('banners')->where('id', $id)->update([
            'tag' => trim((string) ($validated['tag'] ?? $existing->tag)) ?: 'ƯU ĐÃI',
            'tieu_de' => trim($validated['tieu_de']),
            'mo_ta' => trim((string) ($validated['mo_ta'] ?? '')),
            'hinh_anh' => $imagePath ?: $existing->hinh_anh,
            'mau_nen' => trim((string) ($validated['mau_nen'] ?? $existing->mau_nen)) ?: '#0F4C81',
            'hanh_dong' => trim((string) ($validated['hanh_dong'] ?? $existing->hanh_dong)) ?: 'dat_lich',
            'thu_tu' => (int) ($validated['thu_tu'] ?? $existing->thu_tu),
            'trang_thai' => filter_var($request->input('trang_thai', $existing->trang_thai), FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật banner.',
            'data' => DB::table('banners')->where('id', $id)->first(),
        ]);
    }

    public function destroy(int $id)
    {
        $deleted = DB::table('banners')->where('id', $id)->delete();
        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy banner.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa banner.',
        ]);
    }

    private function saveUploadedImage($file): string
    {
        $dir = public_path('images/banners');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $ext = $file->getClientOriginalExtension() ?: 'png';
        $name = 'banner_' . time() . '_' . Str::random(6) . '.' . $ext;
        $file->move($dir, $name);
        return '/banners/file/' . $name;
    }

    public function serveFile(string $filename)
    {
        $safe = basename($filename);
        $path = public_path('images/banners/' . $safe);
        if (!is_file($path)) {
            abort(404);
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/jpeg',
        };
        return response(file_get_contents($path), 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
}
