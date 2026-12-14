<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Laravel\Sanctum\Http\Middleware\CheckScopes;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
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
            'role.admin' => EnsureAdminRole::class,
            'role.user' => EnsureUserRole::class,
            'account.active' => EnsureAccountIsActive::class,
            // Alias bawaan Sanctum untuk cek ability token (admin/user).
            'ability' => CheckAbilities::class,
            'abilities' => CheckAbilities::class,
            'ability.any' => CheckForAnyAbility::class,
            'scope' => CheckScopes::class,
            'scopes' => CheckScopes::class,
        ]);

        $middleware->statefulApi();

        // Di belakang reverse proxy / tunnel HTTPS (Cloudflare, ngrok), header
        // X-Forwarded-* dipakai agar URL yang dihasilkan tetap https.
        $middleware->trustProxies(at: '*');

        // Header keamanan untuk semua respons (web admin, portal user, API).
        $middleware->append(SecurityHeaders::class);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua request /api/* selalu dibalas JSON, bukan HTML.
        $exceptions->shouldRenderJsonWhen(function (Request $request) {
            return $request->is('api/*') || $request->expectsJson();
        });

        // Format error JSON konsisten: { success, message, errors? }
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $status = match (true) {
                $e instanceof ValidationException => 422,
                $e instanceof AuthenticationException => 401,
                $e instanceof AuthorizationException => 403,
                $e instanceof ModelNotFoundException,
                $e instanceof NotFoundHttpException => 404,
                $e instanceof MethodNotAllowedHttpException => 405,
                $e instanceof ThrottleRequestsException => 429,
                $e instanceof HttpExceptionInterface => $e->getStatusCode(),
                default => 500,
            };

            $message = match ($status) {
                401 => 'Unauthenticated.',
                403 => 'Forbidden.',
                404 => 'Resource not found.',
                405 => 'Method not allowed.',
                422 => $e instanceof ValidationException ? $e->getMessage() : 'The given data was invalid.',
                429 => 'Too many requests.',
                500 => 'Internal server error.',
                default => $e->getMessage() ?: 'Request failed.',
            };

            $payload = [
                'success' => false,
                'message' => $message,
            ];

            if ($e instanceof ValidationException) {
                $payload['errors'] = $e->errors();
            }

            // Bantu debugging di mode local tanpa membocorkan stack trace ke produksi.
            if ($status === 500 && config('app.debug')) {
                $payload['debug'] = [
                    'exception' => get_class($e),
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ];
            }

            return response()->json($payload, $status);
        });
    })->create();
