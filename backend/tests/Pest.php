<?php

use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Testes de Feature usam o banco artzen_test (phpunit.xml), recriado a cada execução
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Cria um artista com o próprio workspace e devolve [usuário, workspace].
 *
 * @return array{0: User, 1: Workspace}
 */
function artista(string $nome = 'Ana'): array
{
    $user = User::factory()->create(['name' => $nome]);
    $workspace = Workspace::factory()->create(['owner_id' => $user->id, 'name' => "Estúdio $nome"]);

    return [$user, $workspace];
}

/**
 * Põe o workspace no plano Pro (assinatura manual, sem fim).
 */
function planoPro(Workspace $workspace): void
{
    app(SubscriptionManager::class)->activate($workspace, 'pro', null);
}

/**
 * Põe o workspace no plano Studio (equipe liberada).
 */
function planoStudio(Workspace $workspace): void
{
    app(SubscriptionManager::class)->activate($workspace, 'studio', null);
}

/**
 * Coloca o usuário na equipe do workspace com papel e permissões.
 *
 * @param  list<string>  $permissions
 */
function naEquipe(Workspace $workspace, User $user, string $role = 'member', array $permissions = []): void
{
    $workspace->members()->attach($user->id, ['role' => $role, 'permissions' => $permissions]);
}
