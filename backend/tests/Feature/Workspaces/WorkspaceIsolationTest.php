<?php

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;

// Dois artistas, cada um com seu workspace: nenhum enxerga ou altera o do outro
beforeEach(function () {
    $this->ana = User::factory()->create();
    $this->wsAna = Workspace::factory()->create(['owner_id' => $this->ana->id, 'name' => 'Estúdio Ana']);

    $this->bruno = User::factory()->create();
    $this->wsBruno = Workspace::factory()->create(['owner_id' => $this->bruno->id, 'name' => 'Estúdio Bruno']);
});

it('lista só os workspaces dos quais o usuário participa', function () {
    $this->actingAs($this->ana)
        ->getJson('/api/v1/workspaces')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $this->wsAna->id);
});

it('usa o primeiro workspace do usuário quando não há cabeçalho', function () {
    $this->actingAs($this->ana)
        ->getJson('/api/v1/workspace')
        ->assertOk()
        ->assertJsonPath('data.id', $this->wsAna->id)
        ->assertJsonPath('data.role', 'owner')
        ->assertJsonPath('data.members_count', 1);
});

it('responde 404 ao pedir o workspace de outro usuário', function () {
    $this->actingAs($this->ana)
        ->withHeader('X-Workspace-Id', $this->wsBruno->id)
        ->getJson('/api/v1/workspace')
        ->assertNotFound()
        ->assertJsonPath('code', 'workspace_unavailable');
});

it('responde 404 para identificador inválido ou inexistente', function (string $id) {
    $this->actingAs($this->ana)
        ->withHeader('X-Workspace-Id', $id)
        ->getJson('/api/v1/workspace')
        ->assertNotFound();
})->with([
    'não é UUID' => ['1 OR 1=1'],
    'UUID que não existe' => ['0195f3a4-0000-7000-8000-000000000000'],
]);

it('não altera o workspace de outro usuário', function () {
    $this->actingAs($this->ana)
        ->withHeader('X-Workspace-Id', $this->wsBruno->id)
        ->patchJson('/api/v1/workspace', ['name' => 'Invadido'])
        ->assertNotFound();

    expect($this->wsBruno->fresh()->name)->toBe('Estúdio Bruno');
});

it('permite ao dono alterar nome, moeda e fuso', function () {
    $this->actingAs($this->ana)
        ->withHeader('X-Workspace-Id', $this->wsAna->id)
        ->patchJson('/api/v1/workspace', [
            'name' => 'Pixel Ana',
            'default_currency' => 'USD',
            'timezone' => 'America/New_York',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Pixel Ana')
        ->assertJsonPath('data.default_currency', 'USD');

    expect($this->wsAna->fresh())
        ->name->toBe('Pixel Ana')
        ->timezone->toBe('America/New_York');
});

it('não permite que um membro comum altere o workspace', function () {
    $carla = User::factory()->create();
    $this->wsAna->members()->attach($carla->id, ['role' => WorkspaceRole::Member->value]);

    $this->actingAs($carla)
        ->withHeader('X-Workspace-Id', $this->wsAna->id)
        ->patchJson('/api/v1/workspace', ['name' => 'Tentativa'])
        ->assertForbidden();

    // Mas consegue ver o workspace do qual participa
    $this->actingAs($carla)
        ->withHeader('X-Workspace-Id', $this->wsAna->id)
        ->getJson('/api/v1/workspace')
        ->assertOk()
        ->assertJsonPath('data.role', 'member');
});

it('ignora campos que não podem ser alterados', function () {
    $this->actingAs($this->ana)
        ->patchJson('/api/v1/workspace', ['owner_id' => $this->bruno->id, 'slug' => 'roubado'])
        ->assertOk();

    expect($this->wsAna->fresh())
        ->owner_id->toBe($this->ana->id)
        ->slug->not->toBe('roubado');
});

it('valida moeda e fuso horário', function () {
    $this->actingAs($this->ana)
        ->patchJson('/api/v1/workspace', ['default_currency' => 'EUR', 'timezone' => 'Lua/Base'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['default_currency', 'timezone']);
});

it('exige login para acessar o workspace', function () {
    $this->getJson('/api/v1/workspace')->assertUnauthorized();
    $this->getJson('/api/v1/workspaces')->assertUnauthorized();
});
