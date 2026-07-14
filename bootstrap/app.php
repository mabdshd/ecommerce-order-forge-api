<?php

declare(strict_types=1);

use App\Exceptions\ApiException;
use App\Http\Middleware\AssignRequestId;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [AssignRequestId::class]);
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $response = static function (Request $request, string $code, string $message, int $status, array $details = []) {
            $requestId = $request->attributes->get('request_id');

            return response()->json([
                'error' => [
                    'code' => $code,
                    'message' => $message,
                    'details' => (object) $details,
                    'request_id' => $requestId,
                ],
            ], $status)->header('X-Request-Id', (string) $requestId);
        };

        $exceptions->render(function (ApiException $exception, Request $request) use ($response) {
            return $response(
                $request,
                $exception->errorCode,
                $exception->getMessage(),
                $exception->status,
                $exception->details,
            );
        });

        $exceptions->render(function (ValidationException $exception, Request $request) use ($response) {
            return $response($request, 'VALIDATION_FAILED', 'The request data is invalid.', 422, $exception->errors());
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) use ($response) {
            return $response($request, 'UNAUTHENTICATED', 'Authentication is required.', 401);
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) use ($response) {
            return $response($request, 'FORBIDDEN', 'You are not allowed to perform this action.', 403);
        });

        $exceptions->render(function (MissingAbilityException $exception, Request $request) use ($response) {
            return $response($request, 'TOKEN_ABILITY_REQUIRED', 'The API token does not have the required ability.', 403);
        });

        $exceptions->render(function (ModelNotFoundException $exception, Request $request) use ($response) {
            return $response($request, 'RESOURCE_NOT_FOUND', 'The requested resource was not found.', 404);
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) use ($response) {
            return $response(
                $request,
                'HTTP_'.$exception->getStatusCode(),
                $exception->getMessage() !== '' ? $exception->getMessage() : 'The request could not be completed.',
                $exception->getStatusCode(),
            );
        });
    })
    ->create();
