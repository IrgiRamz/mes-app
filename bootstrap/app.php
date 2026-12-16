<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [HandleInertiaRequests::class]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'active' => EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->dontReport(BusinessRuleException::class);
        $exceptions->render(fn (BusinessRuleException $e) => back()->withInput()->with('error', $e->getMessage()));

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return match (true) {
                $e instanceof ValidationException => ApiResponse::error('Validasi gagal.', 422, $e->errors()),
                $e instanceof AuthenticationException => ApiResponse::error('Tidak terautentikasi.', 401),
                $e instanceof HttpExceptionInterface => ApiResponse::error(match ($e->getStatusCode()) {
                    403 => 'Akses ditolak.',
                    404 => 'Data tidak ditemukan.',
                    405 => 'Metode tidak diizinkan.',
                    429 => 'Terlalu banyak percobaan. Coba lagi nanti.',
                    default => 'Permintaan gagal.',
                }, $e->getStatusCode(), null, $e->getHeaders()),
                default => ApiResponse::error(config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan pada server.', 500),
            };
        });
    })->create();
