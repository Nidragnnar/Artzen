<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sessão encerrada no logout não volta a valer.
 *
 * Uma requisição que já estava em andamento no logout termina depois, grava a sessão antiga
 * de volta (Redis) e devolve o cookie antigo ao navegador, "ressuscitando" o login.
 * O logout marca o ID antigo como revogado; aqui ele é tratado como deslogado.
 */
class RejectRevokedSession
{
    public static function key(string $sessionId): string
    {
        return 'session-revoked:'.hash('sha256', $sessionId);
    }

    public static function revoke(string $sessionId): void
    {
        Cache::put(self::key($sessionId), true, now()->addMinutes((int) config('session.lifetime')));
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && Cache::has(self::key($request->session()->getId()))) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            // Descarta guards já resolvidos (o do Sanctum guarda o usuário lido antes)
            Auth::forgetGuards();
        }

        return $next($request);
    }
}
