<?php

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    [$this->ana, $this->ws] = artista('Ana');
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->ws->id);
});

it('lista os planos publicamente, com preços em centavos', function () {
    auth()->guard('web')->logout();

    $this->getJson('/api/v1/plans')->assertOk()
        ->assertJsonPath('data.0.code', 'free')
        ->assertJsonPath('data.1.price.amount', 500)
        ->assertJsonPath('data.2.available', false);
});

it('mostra o plano Free, o uso e o teste grátis disponível', function () {
    $this->getJson('/api/v1/billing')->assertOk()
        ->assertJsonPath('data.plan.code', 'free')
        ->assertJsonPath('data.subscription', null)
        ->assertJsonPath('data.usage.clients', 0)
        ->assertJsonPath('data.trial.available', true)
        ->assertJsonPath('data.can_manage', true);
});

it('inicia o teste grátis do Pro só uma vez', function () {
    $this->postJson('/api/v1/billing/trial')->assertNoContent();

    $this->getJson('/api/v1/billing')
        ->assertJsonPath('data.plan.code', 'pro')
        ->assertJsonPath('data.subscription.status', 'trialing')
        ->assertJsonPath('data.trial.available', false);
    $this->getJson('/api/v1/workspace')->assertJsonPath('data.plan.code', 'pro');

    // Cancelar e tentar de novo: não ganha outro teste
    $this->postJson('/api/v1/billing/cancel')->assertNoContent();
    $this->postJson('/api/v1/billing/trial')->assertUnprocessable();
    $this->getJson('/api/v1/billing')->assertJsonPath('data.plan.code', 'free');
});

it('volta ao Free quando o teste acaba, sem apagar dados', function () {
    $this->postJson('/api/v1/billing/trial')->assertNoContent();
    $this->travel(15)->days();

    $this->getJson('/api/v1/billing')->assertJsonPath('data.plan.code', 'free')->assertJsonPath('data.subscription', null);
    expect(Subscription::query()->withoutGlobalScopes()->first()->status)->toBe('expired');
});

it('integrante comum não inicia teste nem cancela', function () {
    $carla = User::factory()->create();
    $this->ws->members()->attach($carla->id, ['role' => 'member']);
    $this->actingAs($carla);

    $this->postJson('/api/v1/billing/trial')->assertForbidden();
    $this->postJson('/api/v1/billing/cancel')->assertForbidden();
    $this->getJson('/api/v1/billing')->assertOk()->assertJsonPath('data.can_manage', false);
});

it('cancelar sem assinatura é recusado', function () {
    $this->postJson('/api/v1/billing/cancel')->assertUnprocessable();
});

it('ativa e encerra o plano pelo comando manual', function () {
    expect(Artisan::call('plans:set', ['workspace' => $this->ws->slug, 'plan' => 'pro', '--months' => 1, '--ref' => 'pix 123']))->toBe(0);
    $this->getJson('/api/v1/billing')
        ->assertJsonPath('data.plan.code', 'pro')
        ->assertJsonPath('data.subscription.provider', 'manual');
    expect(Subscription::query()->withoutGlobalScopes()->first()->provider_ref)->toBe('pix 123');

    expect(Artisan::call('plans:set', ['workspace' => $this->ws->id, 'plan' => 'free']))->toBe(0);
    $this->getJson('/api/v1/billing')->assertJsonPath('data.plan.code', 'free');

    expect(Artisan::call('plans:set', ['workspace' => 'nao-existe', 'plan' => 'pro']))->toBe(1);
});

it('registra as mudanças de plano no histórico', function () {
    $this->postJson('/api/v1/billing/trial')->assertNoContent();

    $this->assertDatabaseHas('activity_logs', ['workspace_id' => $this->ws->id, 'event' => 'plan.trial_started', 'subject_type' => 'subscription']);
});

it('não mostra o plano de um estúdio a outro', function () {
    [$bruno] = artista('Bruno');
    $this->actingAs($bruno);

    $this->getJson('/api/v1/billing')->assertNotFound();
});
