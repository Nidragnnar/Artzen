<?php

use App\Http\Middleware\ResolveWorkspace;
use App\Support\Api\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // SPA na mesma origem: cookie de sessão + CSRF do Sanctum (ADR 0005)
        $middleware->statefulApi();
        $middleware->throttleApi('api');

        $middleware->alias([
            'workspace' => ResolveWorkspace::class,
        ]);

        // O workspace precisa estar resolvido antes de carregar os registros da rota (escopo global)
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ResolveWorkspace::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Toda resposta de erro da API sai no formato padrão { message, code, errors? }
        $exceptions->render(fn (Throwable $e, $request) => ApiExceptionRenderer::render($e, $request));
    })->create();
