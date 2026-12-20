<?php

use App\Models\Client;
use App\Models\User;

beforeEach(function () {
    [$this->ana, $this->ws] = artista('Ana');
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->ws->id);
});

it('calcula os primeiros passos pelos dados reais', function () {
    $this->getJson('/api/v1/onboarding')->assertOk()
        ->assertJsonPath('data.dismissed', false)
        ->assertJsonPath('data.completed', false)
        ->assertJsonPath('data.steps.0', ['key' => 'client', 'done' => false]);

    Client::factory()->for($this->ws)->create();

    $this->getJson('/api/v1/onboarding')->assertJsonPath('data.steps.0.done', true)->assertJsonPath('data.steps.1.done', false);
});

it('dados de outro estúdio não contam', function () {
    [, $wsBruno] = artista('Bruno');
    Client::factory()->for($wsBruno)->create();

    $this->getJson('/api/v1/onboarding')->assertJsonPath('data.steps.0.done', false);
});

it('esconde a lista (dono) e integrante comum não pode', function () {
    $carla = User::factory()->create();
    $this->ws->members()->attach($carla->id, ['role' => 'member']);

    $this->actingAs($carla)->postJson('/api/v1/onboarding/dismiss')->assertForbidden();
    $this->actingAs($this->ana)->postJson('/api/v1/onboarding/dismiss')->assertNoContent();
    $this->getJson('/api/v1/onboarding')->assertJsonPath('data.dismissed', true);
});
