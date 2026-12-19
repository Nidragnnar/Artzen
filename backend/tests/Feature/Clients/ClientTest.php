<?php

use App\Enums\CommissionStatus;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Commission;

beforeEach(function () {
    [$this->ana, $this->wsAna] = artista('Ana');
    [$this->bruno, $this->wsBruno] = artista('Bruno');
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->wsAna->id);
});

it('cadastra um cliente no workspace ativo e registra no histórico', function () {
    $this->postJson('/api/v1/clients', [
        'name' => 'Carla Mendes',
        'email' => 'CARLA@Exemplo.com',
        'username' => 'carlinha',
        'contact_platform' => 'discord',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Carla Mendes')
        ->assertJsonPath('data.email', 'carla@exemplo.com')
        ->assertJsonPath('data.commissions_count', 0);

    $client = Client::sole();
    expect($client->workspace_id)->toBe($this->wsAna->id)
        ->and(ActivityLog::where('event', 'client.created')->where('client_id', $client->id)->exists())->toBeTrue();
});

it('ignora workspace_id enviado no corpo (mass assignment)', function () {
    $this->postJson('/api/v1/clients', ['name' => 'Carla', 'workspace_id' => $this->wsBruno->id])->assertCreated();

    expect(Client::sole()->workspace_id)->toBe($this->wsAna->id);
});

it('valida os campos', function () {
    $this->postJson('/api/v1/clients', ['email' => 'nao-e-email', 'contact_platform' => 'orkut'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'contact_platform']);
});

it('lista com busca, filtro de plataforma e ordenação', function () {
    Client::factory()->for($this->wsAna)->create(['name' => 'Zeca', 'contact_platform' => 'x']);
    Client::factory()->for($this->wsAna)->create(['name' => 'Amanda', 'username' => 'pixel_mand', 'contact_platform' => 'discord']);
    Client::factory()->for($this->wsAna)->create(['name' => 'Beto 100%', 'contact_platform' => 'discord']);

    $this->getJson('/api/v1/clients?sort=name')
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Amanda', 'Beto 100%', 'Zeca']);

    $this->getJson('/api/v1/clients?q=PIXEL')->assertJsonPath('data.*.name', ['Amanda']);
    // % digitado é literal, não curinga
    $this->getJson('/api/v1/clients?q=100%25')->assertJsonPath('data.*.name', ['Beto 100%']);
    $this->getJson('/api/v1/clients?platform=discord&sort=name')->assertJsonPath('data.*.name', ['Amanda', 'Beto 100%']);
});

it('edita o cliente e registra o que mudou', function () {
    $client = Client::factory()->for($this->wsAna)->create(['name' => 'Carla']);

    $this->patchJson("/api/v1/clients/{$client->id}", ['name' => 'Carla M.', 'notes' => 'Paga em dia'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Carla M.')
        ->assertJsonPath('data.notes', 'Paga em dia');

    $log = ActivityLog::where('event', 'client.updated')->sole();
    // jsonb reordena as chaves
    expect($log->properties['changes']['name'])->toEqual(['from' => 'Carla', 'to' => 'Carla M.'])
        // Texto privado não vai para o histórico, só a indicação de que mudou
        ->and($log->properties['changes']['notes'])->toEqual(['from' => null, 'to' => null]);
});

it('não exclui cliente com comissão em andamento', function () {
    $client = Client::factory()->for($this->wsAna)->create();
    Commission::factory()->for($this->wsAna)->create(['client_id' => $client->id, 'status' => CommissionStatus::InProgress]);

    $this->deleteJson("/api/v1/clients/{$client->id}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['client']);

    expect($client->fresh()->trashed())->toBeFalse();
});

it('exclui cliente sem comissões ativas e mantém o nome nas comissões antigas', function () {
    $client = Client::factory()->for($this->wsAna)->create(['name' => 'Carla']);
    $commission = Commission::factory()->for($this->wsAna)->create(['client_id' => $client->id, 'status' => CommissionStatus::Delivered]);

    $this->deleteJson("/api/v1/clients/{$client->id}")->assertNoContent();

    $this->getJson('/api/v1/clients')->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/commissions/{$commission->id}")
        ->assertJsonPath('data.client.name', 'Carla')
        ->assertJsonPath('data.client.is_deleted', true);
});

it('mostra o histórico do cliente com as comissões dele', function () {
    $client = Client::factory()->for($this->wsAna)->create();
    $this->postJson('/api/v1/commissions', ['client_id' => $client->id, 'title' => 'Sprite de herói'])->assertCreated();

    $this->getJson("/api/v1/clients/{$client->id}/activity")
        ->assertOk()
        ->assertJsonPath('data.0.event', 'commission.created')
        ->assertJsonPath('data.0.actor.name', 'Ana');
});

describe('isolamento', function () {
    beforeEach(function () {
        $this->clienteBruno = Client::factory()->for($this->wsBruno)->create(['name' => 'Cliente do Bruno']);
    });

    it('não lista clientes de outro workspace', function () {
        $this->getJson('/api/v1/clients')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/clients/options')->assertJsonCount(0, 'data');
    });

    it('responde 404 ao acessar cliente de outro workspace', function (string $method, string $sufixo) {
        $this->json($method, "/api/v1/clients/{$this->clienteBruno->id}$sufixo", ['name' => 'Invadido'])
            ->assertNotFound();

        expect($this->clienteBruno->fresh())->name->toBe('Cliente do Bruno')->deleted_at->toBeNull();
    })->with([
        'ver' => ['GET', ''],
        'editar' => ['PUT', ''],
        'excluir' => ['DELETE', ''],
        'histórico' => ['GET', '/activity'],
    ]);

    it('não deixa trocar o workspace pelo cabeçalho para um alheio', function () {
        $this->withHeader('X-Workspace-Id', $this->wsBruno->id)
            ->getJson('/api/v1/clients')
            ->assertNotFound();
    });
});
