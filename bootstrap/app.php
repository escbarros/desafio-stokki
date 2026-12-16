<?php

use App\Http\Middleware\RejectMalformedJson;
use App\Support\ApiResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->throttleApi();
        $middleware->api(append: [RejectMalformedJson::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request): ?JsonResponse {
            if (! $request->is('api/*') || $e instanceof HttpResponseException) {
                return null;
            }

            if ($e instanceof ValidationException) {
                return ApiResponse::error(422, __('api.errors.validation_error'), 'validation_error', $e->errors());
            }

            if (! $e instanceof HttpExceptionInterface) {
                return ApiResponse::error(500, __('api.errors.server_error'), 'server_error');
            }

            $type = match ($e->getStatusCode()) {
                400 => 'bad_request',
                404 => 'not_found',
                405 => 'method_not_allowed',
                429 => 'too_many_requests',
                500 => 'server_error',
                502 => 'upstream_error',
                default => 'http_error',
            };

            return ApiResponse::error($e->getStatusCode(), __("api.errors.{$type}"), $type, headers: $e->getHeaders());
        });
    })->create();
