<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GzipResponseMiddleware
{
    /**
     * Nén Gzip tự động cho các phản hồi JSON/HTML/text > 1KB nhằm giảm 80-93% dung lượng truyền qua 4G/Tunnel.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            $response instanceof BinaryFileResponse ||
            $response instanceof StreamedResponse ||
            !function_exists('gzencode') ||
            $response->headers->has('Content-Encoding')
        ) {
            return $response;
        }

        $acceptEncoding = strtolower((string) $request->header('Accept-Encoding', ''));
        if (!str_contains($acceptEncoding, 'gzip')) {
            return $response;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        $isCompressible = str_contains($contentType, 'application/json')
            || str_contains($contentType, 'text/html')
            || str_contains($contentType, 'text/plain')
            || str_contains($contentType, 'text/css')
            || str_contains($contentType, 'javascript');

        if (!$isCompressible) {
            return $response;
        }

        $content = $response->getContent();
        if (!is_string($content) || strlen($content) < 1024) {
            return $response;
        }

        $compressed = @gzencode($content, 6);
        if ($compressed === false || strlen($compressed) >= strlen($content)) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));
        $vary = (string) $response->headers->get('Vary', '');
        if (!str_contains(strtolower($vary), 'accept-encoding')) {
            $response->headers->set('Vary', $vary ? ($vary . ', Accept-Encoding') : 'Accept-Encoding');
        }

        return $response;
    }
}
