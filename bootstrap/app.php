<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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
        // JSON-only API: force Accept: application/json on every API
        // request so errors are JSON even when the client forgets it.
        $middleware->api(prepend: [
            \App\Http\Middleware\ForceJsonResponse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always answer API errors as JSON, never as an HTML page
        // (and never leak a stack trace to the client).
        $json = function (Request $request, int $status, string $message, array $extra = []) {
            return response()->json(array_merge([
                'success' => false,
                'message' => $message,
                'data'    => null,
            ], $extra), $status);
        };

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($json) {
            if ($request->is('api/*')) {
                return $json($request, 401, 'Unauthenticated.');
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($json) {
            if ($request->is('api/*')) {
                return $json($request, 404, 'Resource not found.');
            }
        });

        // Validation errors keep Laravel's standard shape
        // ({ message, errors }) but are forced to JSON here as well,
        // and carry the same envelope as every other API response
        // (AUDIT FIX: they used to lack `success` / `data`).
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'data'    => null,
                    'errors'  => $e->errors(),
                ], $e->status);
            }
        });

        // AUDIT FIX: wrong-method calls (e.g. PUT /api/categories)
        // used to fall through to Laravel's HTML error page.
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) use ($json) {
            if ($request->is('api/*')) {
                return $json($request, 405, 'Method not allowed for this route.');
            }
        });

        // AUDIT FIX: any other unhandled error on api/* also answers
        // JSON 500 — never an HTML page, never a stack trace to the
        // client (the real exception is still written to the log).
        // Registered last so the specific renderers above win.
        $exceptions->render(function (Throwable $e, Request $request) use ($json) {
            if ($request->is('api/*')) {
                return $json($request, 500, 'Internal server error.');
            }
        });
    })->create();
