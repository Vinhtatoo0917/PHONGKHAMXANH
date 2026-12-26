<?php

namespace App\Http\Controllers;

use App\Services\SecureImageService;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    /**
     * Phục vụ ảnh an toàn từ thư mục bảo mật storage/app/media_vault.
     * GET /media/{category}/{filename}
     */
    public function serve(Request $request, string $category, string $filename)
    {
        $path = SecureImageService::resolveSafeFile($category, $filename);
        if (!$path) {
            abort(404);
        }

        $mtime = @filemtime($path) ?: time();
        $size = @filesize($path) ?: 0;
        $etag = '"' . sha1($category . '|' . basename($path) . '|' . $mtime . '|' . $size) . '"';

        $isPublic = SecureImageService::isPublicCacheCategory($category);
        $cacheControl = $isPublic
            ? 'public, max-age=2592000, immutable'
            : 'private, max-age=86400';

        $ifNoneMatch = trim((string) $request->header('If-None-Match', ''));
        if ($ifNoneMatch !== '' && $ifNoneMatch === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => $cacheControl,
                'Access-Control-Allow-Origin' => '*',
            ]);
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'webp' => 'image/webp',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'pdf' => 'application/pdf',
            default => 'application/octet-stream',
        };

        $headers = [
            'Content-Type' => $mime,
            'Content-Length' => (string) $size,
            'ETag' => $etag,
            'Cache-Control' => $cacheControl,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
            'Access-Control-Allow-Origin' => '*',
        ];

        if ($mime === 'application/octet-stream') {
            $headers['Content-Disposition'] = 'attachment; filename="' . basename($path) . '"';
        }

        return response()->file($path, $headers);
    }
}
