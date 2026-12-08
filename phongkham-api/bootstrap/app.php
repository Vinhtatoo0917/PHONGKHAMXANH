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
        // Thêm CORS middleware ở đầu tiên
        $middleware->prepend(\App\Http\Middleware\Cors::class);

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
            '/cap-cuu/*',
            '/so-kham-benh/*',
            '/vnpay/*',
            '/tu-van/*',
            '/le-tan/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
