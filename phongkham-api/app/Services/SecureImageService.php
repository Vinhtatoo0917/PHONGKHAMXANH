<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SecureImageService
{
    public const VAULT_SUBDIR = 'app/media_vault';

    /**
     * Cấu hình tối ưu dung lượng theo từng loại ảnh nhưng giữ nguyên độ nét.
     * - WebP chất lượng 82–88 giảm ~45–75% dung lượng so với JPEG/PNG gốc mà không bị mờ.
     * - Chỉ thu nhỏ khi ảnh vượt quá maxDim (không bao giờ phóng to ảnh nhỏ).
     */
    private const PRESETS = [
        'avatars'   => ['max_dim' => 640,  'quality' => 82, 'public_cache' => true],
        'banners'   => ['max_dim' => 1440, 'quality' => 84, 'public_cache' => true],
        'cdha'      => ['max_dim' => 1920, 'quality' => 88, 'public_cache' => false],
        'bhyt'      => ['max_dim' => 1920, 'quality' => 86, 'public_cache' => false],
        'cham_cong' => ['max_dim' => 960,  'quality' => 82, 'public_cache' => false],
        'general'   => ['max_dim' => 1600, 'quality' => 84, 'public_cache' => false],
    ];

    private const ALLOWED_RASTER_MIMES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
        'image/gif',
        'image/bmp',
        'image/x-ms-bmp',
    ];

    public static function isAllowedCategory(string $category): bool
    {
        return array_key_exists($category, self::PRESETS);
    }

    public static function isPublicCacheCategory(string $category): bool
    {
        return (bool) (self::PRESETS[$category]['public_cache'] ?? false);
    }

    public static function vaultDir(string $category): string
    {
        if (!self::isAllowedCategory($category)) {
            throw new RuntimeException('Danh mục lưu trữ ảnh không hợp lệ.');
        }

        $dir = storage_path(self::VAULT_SUBDIR . DIRECTORY_SEPARATOR . $category);
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        return $dir;
    }

    /**
     * Lưu file tải lên vào thư mục bảo mật media_vault & nén WebP tối ưu độ nét.
     */
    public static function storeUploadedFile(
        UploadedFile $file,
        string $category,
        string $prefix = 'img',
        bool $allowPdf = false
    ): string {
        if (!$file->isValid()) {
            throw new RuntimeException('Tệp tải lên không hợp lệ.');
        }

        $realPath = $file->getRealPath();
        if (!$realPath || !is_file($realPath)) {
            throw new RuntimeException('Không đọc được tệp tạm.');
        }

        $mime = self::detectMime($realPath);

        if ($allowPdf && $mime === 'application/pdf') {
            $filename = self::safeFilename($prefix, 'pdf');
            $pdfBytes = @file_get_contents($realPath);
            if ($pdfBytes !== false && $pdfBytes !== '' && CloudinaryService::isConfigured()) {
                $cloudUrl = CloudinaryService::uploadBytes($pdfBytes, $filename, $category, 'raw');
                if ($cloudUrl !== null) {
                    return $cloudUrl;
                }
            }

            $dir = self::vaultDir($category);
            $dest = $dir . DIRECTORY_SEPARATOR . $filename;
            if (!copy($realPath, $dest)) {
                throw new RuntimeException('Không thể lưu tệp PDF.');
            }
            @chmod($dest, 0640);
            if ($pdfBytes !== false && $pdfBytes !== '') {
                self::persistBlob($category, $filename, 'application/pdf', $pdfBytes);
            }
            return "/media/{$category}/{$filename}";
        }

        if (!in_array($mime, self::ALLOWED_RASTER_MIMES, true)) {
            throw new RuntimeException('Chỉ chấp nhận tệp ảnh hợp lệ (JPG, PNG, WEBP, GIF).');
        }

        $binary = file_get_contents($realPath);
        if ($binary === false || $binary === '') {
            throw new RuntimeException('Tệp ảnh rỗng.');
        }

        return self::processAndSaveBinary($binary, $mime, $category, $prefix, $realPath);
    }

    /**
     * Lưu ảnh base64 vào thư mục bảo mật media_vault & nén WebP.
     */
    public static function storeBase64Image(
        string $base64Input,
        string $category,
        string $prefix = 'img'
    ): ?string {
        $raw = trim($base64Input);
        if ($raw === '') {
            return null;
        }

        if (str_contains($raw, ',')) {
            $raw = substr($raw, strpos($raw, ',') + 1);
        }

        $binary = base64_decode($raw, true);
        if ($binary === false || strlen($binary) < 64) {
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $finfo->buffer($binary));
        if (!in_array($mime, self::ALLOWED_RASTER_MIMES, true)) {
            return null;
        }

        return self::processAndSaveBinary($binary, $mime, $category, $prefix);
    }

    /**
     * Lưu avatar SVG mặc định (ưu tiên đẩy lên Cloudinary CDN, fallback media_vault).
     */
    public static function storeRawSvg(string $svgContent, string $category = 'avatars', string $prefix = 'avatar'): string
    {
        $filename = self::safeFilename($prefix, 'svg');
        if ($svgContent !== '' && CloudinaryService::isConfigured()) {
            $cloudUrl = CloudinaryService::uploadBytes($svgContent, $filename, $category, 'image');
            if ($cloudUrl !== null) {
                return $cloudUrl;
            }
        }

        $dir = self::vaultDir($category);
        $dest = $dir . DIRECTORY_SEPARATOR . $filename;
        file_put_contents($dest, $svgContent);
        @chmod($dest, 0640);
        self::persistBlob($category, $filename, 'image/svg+xml', $svgContent);
        return "/media/{$category}/{$filename}";
    }

    /**
     * Kiểm tra an toàn đường dẫn trước khi trả file ra HTTP (chống path traversal).
     */
    public static function resolveSafeFile(string $category, string $filename): ?string
    {
        if (!self::isAllowedCategory($category)) {
            return null;
        }

        $safeName = basename($filename);
        if ($safeName === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $safeName)) {
            return null;
        }

        $dirPath = storage_path(self::VAULT_SUBDIR . DIRECTORY_SEPARATOR . $category);
        $dir = realpath($dirPath);
        if ($dir) {
            $candidate = realpath($dir . DIRECTORY_SEPARATOR . $safeName);
            if ($candidate && is_file($candidate) && str_starts_with($candidate, $dir . DIRECTORY_SEPARATOR)) {
                return $candidate;
            }
        }

        // Fallback 1: Phục hồi ảnh từ TiDB Cloud (media_blobs) nếu container Render vừa khởi động lại / redeploy
        $hydrated = self::hydrateFromBlob($category, $safeName);
        if ($hydrated !== null) {
            return $hydrated;
        }

        // Fallback 2: Kiểm tra thư mục public/uploads/{category}/{filename}
        $pubDir = realpath(public_path('uploads' . DIRECTORY_SEPARATOR . $category));
        if ($pubDir) {
            $pubCandidate = realpath($pubDir . DIRECTORY_SEPARATOR . $safeName);
            if ($pubCandidate && is_file($pubCandidate) && str_starts_with($pubCandidate, $pubDir . DIRECTORY_SEPARATOR)) {
                return $pubCandidate;
            }
        }

        return null;
    }

    /**
     * Lưu bản sao nhị phân vào bảng media_blobs trên DB (TiDB Cloud) để ảnh không bị mất khi Render redeploy.
     */
    public static function persistBlob(string $category, string $filename, string $mimeType, string $binary): void
    {
        try {
            $now = now()->format('Y-m-d H:i:s');
            DB::table('media_blobs')->updateOrInsert(
                ['category' => $category, 'filename' => $filename],
                [
                    'mime_type' => $mimeType,
                    'size' => strlen($binary),
                    'data' => $binary,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('SecureImageService::persistBlob skipped/failed', [
                'category' => $category,
                'filename' => $filename,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Nạp lại file từ bảng media_blobs xuống local disk cache khi file chưa có trên container.
     */
    private static function hydrateFromBlob(string $category, string $safeName): ?string
    {
        try {
            $row = DB::table('media_blobs')
                ->select('data')
                ->where('category', $category)
                ->where('filename', $safeName)
                ->first();

            if (!$row || $row->data === null || $row->data === '') {
                return null;
            }

            $dir = self::vaultDir($category);
            $dest = $dir . DIRECTORY_SEPARATOR . $safeName;
            $tmp = $dest . '.tmp_' . bin2hex(random_bytes(4));
            if (@file_put_contents($tmp, $row->data) === false) {
                @unlink($tmp);
                return null;
            }
            if (!@rename($tmp, $dest)) {
                @copy($tmp, $dest);
                @unlink($tmp);
            }
            @chmod($dest, 0640);

            $realDir = realpath($dir);
            $realDest = realpath($dest);
            if ($realDir && $realDest && is_file($realDest) && str_starts_with($realDest, $realDir . DIRECTORY_SEPARATOR)) {
                return $realDest;
            }
        } catch (\Throwable $e) {
            Log::warning('SecureImageService::hydrateFromBlob failed', [
                'category' => $category,
                'filename' => $safeName,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    private static function processAndSaveBinary(
        string $binary,
        string $mime,
        string $category,
        string $prefix,
        ?string $exifFilePath = null
    ): string {
        $info = @getimagesizefromstring($binary);
        if ($info === false || empty($info[0]) || empty($info[1])) {
            throw new RuntimeException('Tệp ảnh bị lỗi hoặc không phải ảnh thật.');
        }

        $srcW = (int) $info[0];
        $srcH = (int) $info[1];
        if ($srcW > 10000 || $srcH > 10000) {
            throw new RuntimeException('Kích thước ảnh vượt quá giới hạn an toàn (10000px).');
        }

        $srcImg = @imagecreatefromstring($binary);
        if (!$srcImg) {
            throw new RuntimeException('Không thể giải mã dữ liệu ảnh.');
        }

        try {
            // Tự xoay ảnh theo EXIF Orientation trước khi xóa metadata
            if ($exifFilePath && in_array($mime, ['image/jpeg', 'image/jpg'], true) && function_exists('exif_read_data')) {
                $exif = @exif_read_data($exifFilePath);
                $orientation = (int) ($exif['Orientation'] ?? 1);
                $rotated = match ($orientation) {
                    3 => imagerotate($srcImg, 180, 0),
                    6 => imagerotate($srcImg, -90, 0),
                    8 => imagerotate($srcImg, 90, 0),
                    default => null,
                };
                if ($rotated instanceof \GdImage) {
                    imagedestroy($srcImg);
                    $srcImg = $rotated;
                    $srcW = imagesx($srcImg);
                    $srcH = imagesy($srcImg);
                }
            }

            $preset = self::PRESETS[$category] ?? self::PRESETS['general'];
            $maxDim = $preset['max_dim'];
            $quality = $preset['quality'];

            // Tính kích thước mới (chỉ thu nhỏ khi vượt maxDim, giữ nguyên tỷ lệ)
            $dstW = $srcW;
            $dstH = $srcH;
            if ($srcW > $maxDim || $srcH > $maxDim) {
                $ratio = min($maxDim / $srcW, $maxDim / $srcH);
                $dstW = max(1, (int) round($srcW * $ratio));
                $dstH = max(1, (int) round($srcH * $ratio));
            }

            $outImg = imagecreatetruecolor($dstW, $dstH);
            imagealphablending($outImg, false);
            imagesavealpha($outImg, true);
            $transparent = imagecolorallocatealpha($outImg, 0, 0, 0, 127);
            imagefilledrectangle($outImg, 0, 0, $dstW, $dstH, $transparent);

            imagecopyresampled($outImg, $srcImg, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

            $dir = self::vaultDir($category);
            if (function_exists('imagewebp')) {
                $filename = self::safeFilename($prefix, 'webp');
                $outMime = 'image/webp';
                $dest = $dir . DIRECTORY_SEPARATOR . $filename;
                if (!imagewebp($outImg, $dest, $quality)) {
                    imagedestroy($outImg);
                    throw new RuntimeException('Không thể nén ảnh WebP.');
                }
            } else {
                $filename = self::safeFilename($prefix, 'jpg');
                $outMime = 'image/jpeg';
                $dest = $dir . DIRECTORY_SEPARATOR . $filename;
                imagejpeg($outImg, $dest, $quality);
            }

            imagedestroy($outImg);
            @chmod($dest, 0640);

            $savedBytes = @file_get_contents($dest);
            if ($savedBytes !== false && $savedBytes !== '') {
                if (CloudinaryService::isConfigured()) {
                    $cloudUrl = CloudinaryService::uploadBytes($savedBytes, $filename, $category, 'image');
                    if ($cloudUrl !== null) {
                        @unlink($dest);
                        return $cloudUrl;
                    }
                }
                self::persistBlob($category, $filename, $outMime, $savedBytes);
            }

            return "/media/{$category}/{$filename}";
        } finally {
            imagedestroy($srcImg);
        }
    }

    private static function detectMime(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        return strtolower((string) $finfo->file($path));
    }

    private static function safeFilename(string $prefix, string $ext): string
    {
        $cleanPrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix) ?: 'img';
        return $cleanPrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    }
}
