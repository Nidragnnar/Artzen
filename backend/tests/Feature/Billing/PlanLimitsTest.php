<?php

use App\Enums\CommissionStatus;
use App\Models\Client;
use App\Models\Commission;
use App\Models\PortfolioItem;
use App\Models\StoredFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');
    [$this->ana, $this->ws] = artista('Ana');
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->ws->id);
});

it('bloqueia o 11º cliente no Free com erro claro', function () {
    Client::factory()->for($this->ws)->count(10)->create();

    $this->postJson('/api/v1/clients', ['name' => 'Onze'])
        ->assertForbidden()
        ->assertJsonPath('code', 'plan_limit')
        ->assertJsonPath('plan.key', 'clients')
        ->assertJsonPath('plan.limit', 10);

    expect(Client::query()->count())->toBe(10);
});

it('conta só comissões ativas: entregues e canceladas liberam vaga', function () {
    $cliente = Client::factory()->for($this->ws)->create();
    Commission::factory()->for($this->ws)->count(5)->status(CommissionStatus::InProgress)->create(['client_id' => $cliente->id]);
    Commission::factory()->for($this->ws)->count(3)->status(CommissionStatus::Delivered)->create(['client_id' => $cliente->id]);

    $nova = ['client_id' => $cliente->id, 'title' => 'Sexta', 'price_amount' => 1000];
    $this->postJson('/api/v1/commissions', $nova)->assertForbidden()->assertJsonPath('plan.key', 'active_commissions');

    // Duplicar também cria uma ativa
    $uma = Commission::query()->where('status', 'in_progress')->first();
    $this->postJson("/api/v1/commissions/{$uma->id}/duplicate")->assertForbidden();

    // Cancelar uma libera a vaga
    $this->postJson("/api/v1/commissions/{$uma->id}/status", ['status' => 'cancelled'])->assertOk();
    $this->postJson('/api/v1/commissions', $nova)->assertCreated();
});

it('impede desarquivar uma concluída quando as ativas estão no limite', function () {
    $cliente = Client::factory()->for($this->ws)->create();
    $arquivada = Commission::factory()->for($this->ws)->status(CommissionStatus::Completed)->create(['client_id' => $cliente->id, 'archived_at' => now()]);
    Commission::factory()->for($this->ws)->count(5)->status(CommissionStatus::Accepted)->create(['client_id' => $cliente->id]);

    $this->deleteJson("/api/v1/commissions/{$arquivada->id}/archive")->assertForbidden()->assertJsonPath('code', 'plan_limit');
});

it('recusa arquivo que passa do armazenamento do plano e não guarda nada', function () {
    config(['plans.plans.free.limits.storage_mb' => 1]);
    StoredFile::factory()->for($this->ws)->create(['size_bytes' => 1024 * 1024 - 10]);

    $png = UploadedFile::fake()->image('grande.png', 40, 40);
    $this->post('/api/v1/files', ['file' => $png], ['Accept' => 'application/json'])
        ->assertForbidden()->assertJsonPath('plan.key', 'storage_mb');

    expect(Storage::disk('s3')->allFiles())->toBeEmpty();
});

it('limita trabalhos do portfólio no Free, mas editar continua valendo', function () {
    config(['plans.plans.free.limits.portfolio_items' => 1]);
    $capa = StoredFile::factory()->for($this->ws)->create(['mime' => 'image/png']);
    $item = PortfolioItem::factory()->for($this->ws)->create(['cover_file_id' => $capa->id]);

    $this->postJson('/api/v1/portfolio/items', ['title' => 'Segundo', 'cover_file_id' => $capa->id])
        ->assertForbidden()->assertJsonPath('plan.key', 'portfolio_items');
    $this->patchJson("/api/v1/portfolio/items/{$item->id}", ['title' => 'Novo nome'])->assertOk();
});

it('recursos do Pro respondem plan_feature no Free e funcionam no Pro', function () {
    $cliente = Client::factory()->for($this->ws)->create();
    $comissao = Commission::factory()->for($this->ws)->status(CommissionStatus::Accepted)->create(['client_id' => $cliente->id]);

    $this->postJson("/api/v1/commissions/{$comissao->id}/share-links")->assertForbidden()->assertJsonPath('code', 'plan_feature');
    $this->getJson('/api/v1/finance/report?period=year&year=2026')->assertForbidden()->assertJsonPath('plan.key', 'finance_annual');
    $this->getJson('/api/v1/finance/report?period=month&year=2026&month=12')->assertOk();

    planoPro($this->ws);

    $this->postJson("/api/v1/commissions/{$comissao->id}/share-links")->assertCreated();
    $this->getJson('/api/v1/finance/report?period=year&year=2026')->assertOk();
    $this->postJson('/api/v1/clients', ['name' => 'Sem limite'])->assertCreated();
});

it('no Pro não há limite de clientes', function () {
    planoPro($this->ws);
    Client::factory()->for($this->ws)->count(10)->create();

    $this->postJson('/api/v1/clients', ['name' => 'Onze'])->assertCreated();
});

it('o limite de um estúdio não afeta o outro', function () {
    [, $wsBruno] = artista('Bruno');
    Client::factory()->for($wsBruno)->count(10)->create();

    $this->postJson('/api/v1/clients', ['name' => 'Da Ana'])->assertCreated();
});
