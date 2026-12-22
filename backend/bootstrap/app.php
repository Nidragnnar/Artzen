<?php

use App\Http\Middleware\RejectRevokedSession;
use App\Http\Middleware\ResolveWorkspace;
use App\Http\Middleware\SetLocale;
use App\Support\Api\ApiExceptionRenderer;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Portfólio público (/@slug): HTML do servidor, sem sessão
            Route::middleware(['throttle:public', SubstituteBindings::class])->group(base_path('routes/public.php'));
            // Página inicial e ajuda: HTML do servidor, com sessão só para saber se já está logado
            Route::middleware(['web', 'throttle:public'])->group(base_path('routes/site.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // SPA na mesma origem: cookie de sessão + CSRF do Sanctum (ADR 0005)
        $middleware->statefulApi();
        // O PHP só é alcançado pelo Nginx (e, em produção, pelo Caddy, que troca o X-Forwarded-* do visitante):
        // confiar no proxy faz o Laravel ver HTTPS, o domínio e o IP real (links assinados e limites por IP)
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->throttleApi('api');
        // Depois da sessão iniciada e antes da autenticação: sessão revogada no logout vira visitante
        // Idioma antes de tudo: até o 429 do limite de pedidos sai no idioma pedido
        $middleware->api(prepend: [SetLocale::class]);
        $middleware->api(append: [RejectRevokedSession::class]);

        // Sem sessão a API responde 401; nunca tenta redirecionar para uma rota "login" que não existe
        // (link de arquivo colado numa aba nova, por exemplo, chega sem Accept: application/json)
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/login');

        $middleware->alias([
            'workspace' => ResolveWorkspace::class,
        ]);

        // O workspace precisa estar resolvido antes de carregar os registros da rota (escopo global)
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ResolveWorkspace::class);
        // Precisa rodar depois de iniciar a sessão e antes de autenticar (a ordenação por prioridade moveria o auth à frente)
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: RejectRevokedSession::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Toda resposta de erro da API sai no formato padrão { message, code, errors? }
        $exceptions->render(fn (Throwable $e, $request) => ApiExceptionRenderer::render($e, $request));
    })->create();
