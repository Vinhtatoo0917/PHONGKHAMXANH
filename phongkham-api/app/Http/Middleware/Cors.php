<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Cors
{
    public function handle(Request $request, Closure $next)
    {
        // Xử lý preflight request
        if ($request->isMethod('OPTIONS')) {
            return response('', 200)
                ->header('Access-Control-Allow-Origin', '*')
                ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
                ->header('Access-Control-Allow-Headers', 'Content-Type, Accept, Authorization, X-Requested-With, X-Client-Platform, ngrok-skip-browser-warning')
                ->header('Access-Control-Max-Age', '86400');
        }

        $response = $next($request);

        // Thêm CORS headers vào response (tương thích cả BinaryFileResponse / StreamedResponse)
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Accept, Authorization, X-Requested-With, X-Client-Platform, ngrok-skip-browser-warning');
        $response->headers->set('Access-Control-Max-Age', '86400');

        return $response;
    }
}
