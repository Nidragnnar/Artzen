<?php

use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\SubscriptionManager;

// Criar outro estúdio (ADR 0019): no Free, 1 estúdio próprio por pessoa

// Assinatura vigente no estúdio: plano pago (ativado à mão) ou teste grátis
function assinar(Workspace $ws, bool $teste = false): void
{
    $teste
        ? app(SubscriptionManager::class)->startTrial($ws, null)
        : app(SubscriptionManager::class)->activate($ws, 'pro', null);
}

it('no Free, recusa o segundo estúdio próprio', function () {
    [$ana] = artista('Ana');
    $this->actingAs($ana)->postJson('/api/v1/workspaces', ['name' => 'Segundo'])
        ->assertForbidden()
        ->assertJsonPath('code', 'plan_limit')
        ->assertJsonPath('message', __('plans.limit.workspaces', ['limit' => 1]));
    expect(Workspace::query()->where('owner_id', $ana->id)->count())->toBe(1);
});

it('teste grátis não libera outro estúdio', function () {
    [$ana, $ws] = artista('Ana');
    assinar($ws, teste: true);
    $this->actingAs($ana)->postJson('/api/v1/workspaces', ['name' => 'Segundo'])->assertForbidden();
});

it('com plano pago, cria o estúdio no Free com a pessoa como dona', function () {
    [$ana, $ws] = artista('Ana');
    assinar($ws);

    $this->actingAs($ana)->postJson('/api/v1/workspaces', ['name' => '  Pixel Kids ', 'default_currency' => 'USD', 'timezone' => 'America/New_York'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Pixel Kids')
        ->assertJsonPath('data.role', 'owner')
        ->assertJsonPath('data.plan.code', 'free')
        ->assertJsonPath('data.default_currency', 'USD');

    $novo = Workspace::query()->where('name', 'Pixel Kids')->firstOrFail();
    expect($novo->owner_id)->toBe($ana->id)
        ->and($novo->timezone)->toBe('America/New_York');

    // O novo é Free: o terceiro precisa de outro plano pago
    $this->postJson('/api/v1/workspaces', ['name' => 'Terceiro'])->assertForbidden();
    // O novo aparece na lista e abre normalmente
    $this->getJson('/api/v1/workspaces')->assertJsonCount(2, 'data');
    $this->withHeader('X-Workspace-Id', $novo->id)->getJson('/api/v1/workspace')->assertOk()->assertJsonPath('data.name', 'Pixel Kids');
});

it('estúdio de outra pessoa não conta como próprio', function () {
    [$ana] = artista('Ana');
    [, $wsBia] = artista('Bia');
    // Ana também participa do estúdio da Bia: continua sem poder criar um segundo próprio
    naEquipe($wsBia, $ana, 'member', []);
    $this->actingAs($ana)->postJson('/api/v1/workspaces', ['name' => 'Segundo'])->assertForbidden();

    // Quem não tem estúdio próprio (só participa de outro) pode criar o seu
    $caio = User::factory()->create();
    naEquipe($wsBia, $caio, 'member', []);
    $this->actingAs($caio)->postJson('/api/v1/workspaces', ['name' => 'Do Caio'])->assertCreated();
});

it('valida nome, moeda e fuso', function () {
    [$ana, $ws] = artista('Ana');
    assinar($ws);
    $this->actingAs($ana)->postJson('/api/v1/workspaces', ['name' => '', 'default_currency' => 'EUR', 'timezone' => 'Lua/Base'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'default_currency', 'timezone']);
});
