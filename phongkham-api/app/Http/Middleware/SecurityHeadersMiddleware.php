<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    private const SENSITIVE_PREFIXES = [
        'login',
        'register',
        'refresh-token',
        'forgot-password',
        'reset-password',
        'change-password',
        'me',
        'portal/me',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(self), microphone=(self)');
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        $path = ltrim($request->path(), '/');
        $isSensitive = false;
        foreach (self::SENSITIVE_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
                $response->headers->set('Pragma', 'no-cache');
                $isSensitive = true;
                break;
            }
        }

        if (!$isSensitive && $request->isMethod('GET') && $response->getStatusCode() === 200) {
            if (str_starts_with($path, 'banners/file/')) {
                $response->headers->set('Cache-Control', 'public, max-age=3600');
            }
        }

        // Nén Gzip phản hồi JSON/HTML > 2KB khi client hỗ trợ (giảm 75-85% dung lượng mạng)
        if (
            function_exists('gzencode')
            && !$response->headers->has('Content-Encoding')
            && str_contains(strtolower((string) $request->header('Accept-Encoding', '')), 'gzip')
        ) {
            $ct = strtolower((string) $response->headers->get('Content-Type', ''));
            if (str_contains($ct, 'application/json') || str_contains($ct, 'text/html') || str_contains($ct, 'text/plain')) {
                $content = $response->getContent();
                if (is_string($content) && strlen($content) > 2048) {
                    $compressed = @gzencode($content, 6);
                    if ($compressed !== false && strlen($compressed) < strlen($content)) {
                        $response->setContent($compressed);
                        $response->headers->set('Content-Encoding', 'gzip');
                        $response->headers->set('Vary', 'Accept-Encoding');
                        $response->headers->set('Content-Length', (string) strlen($compressed));
                    }
                }
            }
        }

        return $response;
    }
}
