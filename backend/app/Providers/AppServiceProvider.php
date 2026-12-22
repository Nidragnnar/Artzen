<?php

namespace App\Providers;

use App\Models\PortfolioItem;
use App\Models\StoredFile;
use App\Support\Workspace\CurrentWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Um workspace ativo por requisição (ou job)
        $this->app->scoped(CurrentWorkspace::class);
    }

    public function boot(): void
    {
        // Fora de produção, erros de uso do Eloquent viram exceção
        // (lazy loading, atributos descartados em mass assignment, atributos inexistentes)
        Model::shouldBeStrict(! $this->app->isProduction());

        Date::use(CarbonImmutable::class);

        // Nomes curtos e estáveis nas tabelas polimórficas (taggables)
        Relation::morphMap(['file' => StoredFile::class, 'portfolio_item' => PortfolioItem::class]);

        // Senha: mínimo 8, com letras e números; em produção, recusa senhas vazadas
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->letters()->numbers()->uncompromised()
            : Password::min(8)->letters()->numbers());

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(config('auth.api_per_minute'))
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        // Páginas públicas do portfólio e portal do cliente (sem login): por IP
        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(240)->by($request->ip()));
        RateLimiter::for('portal', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        RateLimiter::for('health', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        // Ações que pedem a senha (excluir a conta, passar o estúdio): poucas tentativas por pessoa
        RateLimiter::for('password', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        // Esqueci minha senha e reenvio da confirmação de e-mail (cada um manda e-mail)
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(config('auth.reset_per_minute'))->by($request->ip()));
        RateLimiter::for('verification', fn (Request $request) => Limit::perMinute(3)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(config('auth.register_per_minute'))->by($request->ip()));
    }
}
