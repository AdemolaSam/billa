<?php

use App\Http\Middleware\ResolveTenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('api')
                ->prefix('api/v1')
                ->name('api.v1.')
                ->group(base_path('routes/api_v1.php'));

            Route::middleware('api')
                ->prefix('api/v2')
                ->name('api.v2.')
                ->group(base_path('routes/api_v2.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'tenant' => ResolveTenant::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $wantsJson = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($wantsJson);

        $error = fn (string $code, string $message, int $status, ?array $details = null) => response()->json([
            'success' => false,
            'error' => array_filter([
                'code' => $code,
                'message' => $message,
                'details' => $details,
            ]),
        ], $status);

        $exceptions->render(fn (ValidationException $e, Request $r) => $wantsJson($r) ? $error('VALIDATION_ERROR', 'The given data was invalid', 422, $e->errors()) : null);

        $exceptions->render(fn (AuthenticationException $e, Request $r) => $wantsJson($r) ? $error('UNAUTHENTICATED', 'Authentication required', 401) : null);

        $exceptions->render(fn (AuthorizationException $e, Request $r) => $wantsJson($r) ? $error('FORBIDDEN', 'You are not permitted to do this', 403) : null);

        $exceptions->render(fn (ModelNotFoundException|NotFoundHttpException $e, Request $r) => $wantsJson($r) ? $error('NOT_FOUND', 'Resource not found', 404, $e->errors()) : null);

        $exceptions->render(function (Throwable $e, Request $r) use ($wantsJson, $error) {
            if (! $wantsJson($r)) {
                return null;
            }

            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            $message = ($status < 500 || config('app.debug'))
                    ? $e->getMessage()
                    : 'Something went wrong from our end.';

            return $error('SERVER_ERROR', $message, $status);
        });

    })->create();
