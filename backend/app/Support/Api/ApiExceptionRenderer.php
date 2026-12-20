<?php

namespace App\Support\Api;

use App\Exceptions\PlanLimitException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Converte exceções em respostas JSON padronizadas para rotas /api.
 * Formato: { "message": string, "code": string, "errors"?: { campo: [mensagens] } }
 */
class ApiExceptionRenderer
{
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        // Limite do plano: mensagem própria e qual limite foi atingido (o app oferece ver os planos)
        if ($e instanceof PlanLimitException) {
            return new JsonResponse([
                'message' => $e->getMessage(),
                'code' => $e->kind === 'limit' ? 'plan_limit' : 'plan_feature',
                'plan' => ['key' => $e->key, 'limit' => $e->limit],
            ], 403);
        }

        [$status, $code] = self::classify($e);
        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        $body = [
            'message' => __("api.errors.$code"),
            'code' => $code,
        ];

        if ($e instanceof ValidationException) {
            $body['errors'] = $e->errors();
        }

        return new JsonResponse($body, $status, $headers);
    }

    /**
     * @return array{0: int, 1: string}
     */
    private static function classify(Throwable $e): array
    {
        return match (true) {
            $e instanceof ValidationException => [422, 'validation_failed'],
            $e instanceof AuthenticationException => [401, 'unauthenticated'],
            $e instanceof AuthorizationException,
            $e instanceof AccessDeniedHttpException => [403, 'forbidden'],
            $e instanceof ModelNotFoundException,
            $e instanceof NotFoundHttpException => [404, 'not_found'],
            $e instanceof MethodNotAllowedHttpException => [405, 'method_not_allowed'],
            $e instanceof TokenMismatchException => [419, 'csrf_token_mismatch'],
            $e instanceof ThrottleRequestsException => [429, 'too_many_requests'],
            $e instanceof HttpExceptionInterface && $e->getStatusCode() === 419 => [419, 'csrf_token_mismatch'],
            $e instanceof HttpExceptionInterface && $e->getStatusCode() === 410 => [410, 'gone'],
            $e instanceof HttpExceptionInterface && $e->getStatusCode() < 500 => [$e->getStatusCode(), 'http_error'],
            $e instanceof HttpExceptionInterface && $e->getStatusCode() === 503 => [503, 'service_unavailable'],
            default => [500, 'server_error'],
        };
    }
}
