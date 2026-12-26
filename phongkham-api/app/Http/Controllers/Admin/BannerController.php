<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BannerController extends Controller
{
    public function publicIndex()
    {
        $rows = Cache::remember('catalog_banners_public_v2', 120, function () {
            return DB::table('banners')
                ->where('trang_thai', 1)
                ->orderBy('thu_tu')
                ->orderByDesc('id')
                ->get()
                ->map(fn ($r) => (array) $r)
                ->all();
        });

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

        Cache::forget('catalog_banners_public_v2');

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

        Cache::forget('catalog_banners_public_v2');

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

        Cache::forget('catalog_banners_public_v2');

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa banner.',
        ]);
    }

    private function saveUploadedImage($file): string
    {
        return \App\Services\SecureImageService::storeUploadedFile($file, 'banners', 'banner');
    }

    public function serveFile(string $filename)
    {
        $safe = basename($filename);
        $baseDir = realpath(public_path('images/banners'));
        $path = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $safe) : false;
        if (!$path || !$baseDir || !str_starts_with($path, $baseDir . DIRECTORY_SEPARATOR) || !is_file($path)) {
            abort(404);
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            default => null,
        };
        if (!$mime) {
            abort(403);
        }
        return response()->file($path, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
}
