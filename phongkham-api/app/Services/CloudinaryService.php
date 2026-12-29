<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CloudinaryService
{
    public static function cloudName(): string
    {
        return trim((string) (config('services.cloudinary.cloud_name') ?: env('CLOUDINARY_CLOUD_NAME', '')));
    }

    public static function apiKey(): string
    {
        return trim((string) (config('services.cloudinary.api_key') ?: env('CLOUDINARY_API_KEY', '')));
    }

    public static function apiSecret(): string
    {
        return trim((string) (config('services.cloudinary.api_secret') ?: env('CLOUDINARY_API_SECRET', '')));
    }

    public static function baseFolder(): string
    {
        return trim((string) (config('services.cloudinary.folder') ?: env('CLOUDINARY_FOLDER', 'medicore')), '/');
    }

    public static function isConfigured(): bool
    {
        return self::cloudName() !== ''
            && self::apiKey() !== ''
            && self::apiSecret() !== '';
    }

    /**
     * Upload nhị phân ảnh/tệp trực tiếp lên Cloudinary (Signed Upload SHA-1)
     * và trả về link CDN HTTPS vĩnh viễn (`secure_url`).
     */
    public static function uploadBytes(
        string $binary,
        string $filename,
        string $category,
        string $resourceType = 'image'
    ): ?string {
        if (!self::isConfigured() || $binary === '') {
            return null;
        }

        $cloudName = self::cloudName();
        $apiKey = self::apiKey();
        $apiSecret = self::apiSecret();
        $folder = self::baseFolder() . '/' . trim($category, '/');
        $publicId = pathinfo($filename, PATHINFO_FILENAME);
        $timestamp = (string) time();

        // Ký tham số theo thứ tự chữ cái (folder, public_id, timestamp) theo chuẩn Cloudinary API
        $paramsToSign = [
            'folder' => $folder,
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];
        ksort($paramsToSign);
        $signPairs = [];
        foreach ($paramsToSign as $k => $v) {
            $signPairs[] = "{$k}={$v}";
        }
        $signature = sha1(implode('&', $signPairs) . $apiSecret);

        $endpoint = "https://api.cloudinary.com/v1_1/{$cloudName}/{$resourceType}/upload";

        try {
            $response = Http::timeout(20)
                ->attach('file', $binary, $filename)
                ->post($endpoint, [
                    'api_key' => $apiKey,
                    'timestamp' => $timestamp,
                    'folder' => $folder,
                    'public_id' => $publicId,
                    'signature' => $signature,
                ]);

            if ($response->successful()) {
                $secureUrl = (string) $response->json('secure_url', '');
                if ($secureUrl !== '') {
                    return $secureUrl;
                }
            }

            Log::warning('CloudinaryService::uploadBytes failed', [
                'status' => $response->status(),
                'body' => substr((string) $response->body(), 0, 400),
                'category' => $category,
            ]);
        } catch (\Throwable $e) {
            Log::warning('CloudinaryService::uploadBytes exception', [
                'category' => $category,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }
}
