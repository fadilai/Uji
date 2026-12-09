<?php

use App\Exceptions\TransisiStatusTidakValidException;
use App\Http\Middleware\PeranMiddleware;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'peran' => PeranMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($exception instanceof ValidationException) {
                return ApiResponse::error('Data yang diberikan tidak valid.', 422, $exception->errors());
            }

            if ($exception instanceof TransisiStatusTidakValidException) {
                return ApiResponse::error(
                    $exception->getMessage(),
                    422,
                    ['status' => [$exception->getMessage()]],
                );
            }

            if ($exception instanceof AuthenticationException
                || ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 401)) {
                return ApiResponse::error('Autentikasi diperlukan atau token tidak valid.', 401);
            }

            if ($exception instanceof AuthorizationException
                || $exception instanceof AccessDeniedHttpException
                || ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 403)) {
                return ApiResponse::error('Anda tidak memiliki izin untuk mengakses data ini.', 403);
            }

            if ($exception instanceof ModelNotFoundException
                || $exception instanceof NotFoundHttpException
                || ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 404)) {
                return ApiResponse::error('Data tidak ditemukan.', 404);
            }

            if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 429) {
                return ApiResponse::error('Terlalu banyak percobaan. Silakan coba kembali nanti.', 429);
            }

            return ApiResponse::error('Terjadi kesalahan internal. Silakan coba kembali.', 500);
        });
        $exceptions->render(function (TransisiStatusTidakValidException $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $exception->getMessage(),
                    'data' => null,
                    'errors' => ['status' => [$exception->getMessage()]],
                ], 422);
            }

            return back()
                ->withErrors(['status' => $exception->getMessage()])
                ->withInput();
        });
    })->create();
