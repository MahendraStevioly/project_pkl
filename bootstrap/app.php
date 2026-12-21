<?php

use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    // Konfigurasi routing aplikasi (web, perintah artisan, dan endpoint cek status /up)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Konfigurasi middleware global dan alias untuk route
    ->withMiddleware(function (Middleware $middleware): void {
        // Tambahan: percayai header X-Forwarded-* dari reverse proxy Railway
        // agar skema HTTPS, cookie/CSRF, dan IP asli pengunjung di RateLimiter terbaca akurat
        $middleware->trustProxies(at: '*');

        // Alias middleware hak akses dan verifikasi email (tetap sama seperti semula)
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'email.verified' => EnsureEmailIsVerified::class,
        ]);

        // Middleware global untuk menambahkan header keamanan HTTP (tetap sama seperti semula)
        $middleware->append(SecurityHeaders::class);
    })
    // Format respons error: JSON untuk endpoint API/AJAX, HTML untuk halaman biasa
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();