<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Tin cậy Reverse Proxy HTTPS (Render / Cloudflare) để tạo đúng https:// returnUrl cho PayOS & VNPay
        $middleware->trustProxies(at: '*');

        // Thêm CORS, Security Headers & Gzip nén phản hồi
        $middleware->prepend(\App\Http\Middleware\Cors::class);
        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);
        $middleware->append(\App\Http\Middleware\GzipResponseMiddleware::class);

        $middleware->alias([
            'auth.token' => \App\Http\Middleware\AuthTokenMiddleware::class,
        ]);

        // Tắt CSRF cho các route API
        $middleware->validateCsrfTokens(except: [
            '/login',
            '/register',
            '/register/*',
            '/refresh-token',
            '/logout',
            '/me',
            '/portal/me/*',
            '/benhnhan/*',
            '/forgot-password',
            '/reset-password',
            '/change-password',
            '/lich-kham/*',
            '/admin/*',
            '/nhan-vien/*',
            '/profile/*',
            '/bacsi/*',
            '/cashier/*',
            '/yta/*',
            '/duoc/*',
            '/can-lam-sang/*',
            '/noi-tru/*',
            '/bhyt/*',
            '/thong-bao/*',
            '/device-tokens',
            '/device-tokens/*',
            '/cap-cuu/*',
            '/so-kham-benh/*',
            '/vnpay/*',
            '/payos/*',
            '/tu-van/*',
            '/le-tan/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, \Illuminate\Http\Request $request) {
            return response()->json([
                'success' => false,
                'code' => 'TOO_MANY_REQUESTS',
                'message' => 'Bạn thao tác quá nhanh, vui lòng thử lại sau ít phút.',
            ], 429);
        });

        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            if (
                $request->expectsJson() &&
                !config('app.debug') &&
                !($e instanceof \Illuminate\Validation\ValidationException) &&
                !($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface)
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Đã xảy ra lỗi hệ thống, vui lòng thử lại sau',
                ], 500);
            }
        });
    })->create();
