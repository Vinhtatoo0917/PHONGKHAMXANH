<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TtsController extends Controller
{
    /**
     * GET /tts/vi?text=...
     * Trả về audio/mpeg giọng tiếng Việt chuẩn (proxy Google Translate TTS + cache local)
     * để mọi trình duyệt trên Windows/Mac/Mobile đều đọc tiếng Việt chuẩn,
     * không bị fallback sang giọng tiếng Anh khi máy chưa cài gói giọng vi-VN.
     */
    public function speakVi(Request $request)
    {
        $rawText = (string) $request->query('text', '');
        $text = trim(preg_replace('/\s+/u', ' ', $rawText) ?? '');

        if ($text === '') {
            return response()->json([
                'success' => false,
                'message' => 'Thiếu nội dung cần đọc.',
            ], 400);
        }

        if (mb_strlen($text, 'UTF-8') > 500) {
            $text = mb_substr($text, 0, 500, 'UTF-8');
        }

        $cacheDir = storage_path('app/tts_cache');
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }

        $cacheKey = md5('vi_v1|' . $text);
        $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . $cacheKey . '.mp3';

        if (is_file($cacheFile) && filesize($cacheFile) > 512) {
            $audio = file_get_contents($cacheFile);
            if ($audio !== false && strlen($audio) > 512) {
                return response($audio, 200, [
                    'Content-Type' => 'audio/mpeg',
                    'Content-Length' => (string) strlen($audio),
                    'Cache-Control' => 'public, max-age=86400',
                    'Accept-Ranges' => 'bytes',
                ]);
            }
        }

        $chunks = $this->splitTextChunks($text, 160);
        $mergedAudio = '';

        foreach ($chunks as $chunk) {
            $bytes = $this->fetchGoogleTtsVi($chunk);
            if ($bytes === null || strlen($bytes) < 256) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể tạo âm thanh tiếng Việt lúc này.',
                ], 503);
            }
            $mergedAudio .= $bytes;
        }

        $existingFiles = glob($cacheDir . DIRECTORY_SEPARATOR . '*.mp3') ?: [];
        if (count($existingFiles) >= 500) {
            usort($existingFiles, fn ($a, $b) => filemtime($a) <=> filemtime($b));
            foreach (array_slice($existingFiles, 0, count($existingFiles) - 450) as $oldFile) {
                @unlink($oldFile);
            }
        }
        @file_put_contents($cacheFile, $mergedAudio);

        return response($mergedAudio, 200, [
            'Content-Type' => 'audio/mpeg',
            'Content-Length' => (string) strlen($mergedAudio),
            'Cache-Control' => 'public, max-age=86400',
            'Accept-Ranges' => 'bytes',
        ]);
    }

    /**
     * Chia đoạn văn bản tiếng Việt thành các đoạn <= $maxLen ký tự tại dấu câu hoặc khoảng trắng.
     */
    private function splitTextChunks(string $text, int $maxLen = 160): array
    {
        if (mb_strlen($text, 'UTF-8') <= $maxLen) {
            return [$text];
        }

        $chunks = [];
        $remaining = $text;

        while (mb_strlen($remaining, 'UTF-8') > $maxLen) {
            $slice = mb_substr($remaining, 0, $maxLen, 'UTF-8');
            $cutPos = null;

            foreach (['. ', '! ', '? ', '; ', ', ', ' '] as $delim) {
                $pos = mb_strrpos($slice, $delim, 0, 'UTF-8');
                if ($pos !== false && $pos >= (int) ($maxLen * 0.4)) {
                    $cutPos = $pos + mb_strlen($delim, 'UTF-8');
                    break;
                }
            }

            if ($cutPos === null) {
                $cutPos = $maxLen;
            }

            $part = trim(mb_substr($remaining, 0, $cutPos, 'UTF-8'));
            if ($part !== '') {
                $chunks[] = $part;
            }
            $remaining = trim(mb_substr($remaining, $cutPos, null, 'UTF-8'));
        }

        if ($remaining !== '') {
            $chunks[] = $remaining;
        }

        return $chunks;
    }

    private function fetchGoogleTtsVi(string $chunk): ?string
    {
        $url = 'https://translate.google.com/translate_tts';

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                'Referer' => 'https://translate.google.com/',
            ])->timeout(8)->get($url, [
                'ie' => 'UTF-8',
                'tl' => 'vi',
                'client' => 'tw-ob',
                'q' => $chunk,
            ]);

            if ($response->successful()) {
                return $response->body();
            }
        } catch (\Throwable $e) {
            // Fallback sang cURL thuần nếu Laravel Http client gặp lỗi SSL local trên Windows
        }

        $fullUrl = $url . '?' . http_build_query([
            'ie' => 'UTF-8',
            'tl' => 'vi',
            'client' => 'tw-ob',
            'q' => $chunk,
        ]);

        $ch = curl_init($fullUrl);
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER => [
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                'Referer: https://translate.google.com/',
            ],
        ]);

        $body = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300 && is_string($body) && strlen($body) >= 256) {
            return $body;
        }

        return null;
    }
}
