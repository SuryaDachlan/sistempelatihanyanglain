<?php

use App\Http\Middleware\ApiTokenAuth;
use App\Http\Middleware\EnsureApiAbility;
use App\Http\Middleware\EnsureNotReadOnly;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ResolveActiveAssignment;
use App\Http\Middleware\ResolveApiActiveAssignment;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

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
            'api.ability' => EnsureApiAbility::class,
            'role' => EnsureUserHasRole::class,
            'readonly' => EnsureNotReadOnly::class,
            'active-assignment' => ResolveActiveAssignment::class,
            'api.active-assignment' => ResolveApiActiveAssignment::class,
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

        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Data yang dikirim tidak valid.',
                'errors' => $e->errors(),
            ], 422);
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Akses ditolak.',
            ], 403);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan.'], 404);
        });

        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak permintaan. Coba lagi nanti.',
            ], 429, $e->getHeaders());
        });

        // Sesi/CSRF kedaluwarsa: jangan tampilkan "Page Expired" mentah,
        // arahkan kembali ke halaman login dengan pesan yang jelas.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi halaman sudah kedaluwarsa. Silakan muat ulang halaman.',
                ], 419);
            }

            return redirect()->route('login')
                ->with('error', 'Sesi halaman sudah kedaluwarsa. Silakan login kembali.');
        });
    })->create();
