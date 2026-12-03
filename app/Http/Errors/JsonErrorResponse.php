<?php

declare(strict_types=1);

namespace App\Http\Errors;

use App\Shared\CorrelationId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class JsonErrorResponse
{
    public static function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if ((! $request->is('api/*') && ! $request->expectsJson()) || $exception instanceof HttpResponseException) {
            return null;
        }

        $status = match (true) {
            $exception instanceof ValidationException => 422,
            $exception instanceof AuthenticationException => 401,
            $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
            default => 500,
        };
        if ($status < 400 || $status > 599) {
            return null;
        }
        [$code, $message] = match ($status) {
            400 => ['BAD_REQUEST', 'The request is invalid.'],
            401 => ['UNAUTHENTICATED', 'Authentication is required.'],
            403 => ['FORBIDDEN', 'Access is denied.'],
            404 => ['NOT_FOUND', 'The requested resource was not found.'],
            405 => ['METHOD_NOT_ALLOWED', 'This request method is not allowed.'],
            409 => ['CONFLICT', 'The request conflicts with the current state.'],
            419 => ['SESSION_EXPIRED', 'The session has expired.'],
            422 => ['VALIDATION_FAILED', 'The submitted data is invalid.'],
            429 => ['RATE_LIMITED', 'Too many requests.'],
            503 => ['UNAVAILABLE', 'The service is temporarily unavailable.'],
            default => $status >= 500
                ? ['INTERNAL_ERROR', 'An unexpected error occurred.']
                : ['REQUEST_FAILED', 'The request could not be completed.'],
        };
        $id = $request->attributes->get(CorrelationId::class);
        if (! $id instanceof CorrelationId) {
            $id = CorrelationId::generate();
            $request->attributes->set(CorrelationId::class, $id);
        }

        $response = new JsonResponse([
            'error' => ['code' => $code, 'message' => $message, 'correlation_id' => $id->value],
        ], $status, ['X-Correlation-ID' => $id->value, 'Cache-Control' => 'no-store']);
        if ($exception instanceof HttpExceptionInterface) {
            foreach ($exception->getHeaders() as $name => $value) {
                if (in_array(strtolower($name), ['allow', 'retry-after', 'www-authenticate'], true)) {
                    $response->headers->set($name, $value);
                }
            }
        }

        return $response;
    }
}
