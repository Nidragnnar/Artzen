<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mensagens da API no idioma escolhido no app (cabeçalho X-Locale; ADR 0019).
 * Não usa Accept-Language: o idioma do navegador não é a escolha da pessoa.
 * Só pt_BR e en; qualquer outro fica no padrão (APP_LOCALE).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = match ($request->header('X-Locale')) {
            'en' => 'en',
            'pt-BR', 'pt_BR' => 'pt_BR',
            default => (string) config('app.default_locale'),
        };
        App::setLocale($locale);

        return $next($request);
    }
}
