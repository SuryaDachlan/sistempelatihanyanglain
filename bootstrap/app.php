<?php

use App\Http\Middleware\ApiTokenAuth;
use App\Http\Middleware\EnsureNotReadOnly;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ResolveActiveAssignment;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'api.auth' => ApiTokenAuth::class,
            'role' => EnsureUserHasRole::class,
            'readonly' => EnsureNotReadOnly::class,
            'active-assignment' => ResolveActiveAssignment::class,
        ]);

        // Mode aktif divalidasi ulang sebelum route middleware/controller dijalankan.
        $middleware->web(append: [
            ResolveActiveAssignment::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Sesi/CSRF kedaluwarsa: jangan tampilkan "Page Expired" mentah,
        // arahkan kembali ke halaman login dengan pesan yang jelas.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi halaman sudah kedaluwarsa. Silakan muat ulang halaman.',
                ], 419);
            }

            return redirect()->route('login')
                ->with('error', 'Sesi halaman sudah kedaluwarsa. Silakan login kembali.');
        });
    })->create();
