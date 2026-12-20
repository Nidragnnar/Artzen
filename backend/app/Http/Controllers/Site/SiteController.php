<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Billing\PlanCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Páginas públicas do produto (HTML do servidor, boas para busca e prévia de link).
 */
class SiteController extends Controller
{
    /**
     * Página inicial. Quem já está logado vai direto para o painel.
     */
    public function home(PlanCatalog $catalog): Response|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect('/dashboard');
        }

        return $this->page('site.home', ['plans' => $catalog->toArray(), 'trialDays' => (int) config('plans.trial_days')]);
    }

    /**
     * Guia de uso para artistas (documentação pública).
     */
    public function help(PlanCatalog $catalog): Response
    {
        return $this->page('site.help', ['plans' => $catalog->toArray(), 'trialDays' => (int) config('plans.trial_days')]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $view, array $data): Response
    {
        return response()->view($view, $data)->withHeaders([
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
        ]);
    }
}
