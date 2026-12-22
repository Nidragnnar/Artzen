<?php

use App\Enums\CommissionStatus;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Commission;
use App\Models\CommissionUpdate;
use App\Models\Task;

beforeEach(function () {
    [$this->ana, $this->wsAna] = artista('Ana');
    [$this->bruno, $this->wsBruno] = artista('Bruno');
    $this->cliente = Client::factory()->for($this->wsAna)->create(['name' => 'Carla']);
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->wsAna->id);
});

function comissao(array $attrs = []): Commission
{
    return Commission::factory()->for(test()->wsAna)->create(['client_id' => test()->cliente->id, ...$attrs]);
}

it('cria comissão como consulta, na moeda padrão do workspace', function () {
    $this->wsAna->update(['default_currency' => 'USD']);

    $this->postJson('/api/v1/commissions', [
        'client_id' => $this->cliente->id,
        'title' => 'Sprite sheet 32x32',
        'price_amount' => 15000,
        'due_date' => '2027-01-15',
        'priority' => 'high',
        'references' => [['url' => 'https://exemplo.com/ref.png', 'label' => 'Pose']],
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'inquiry')
        ->assertJsonPath('data.price', ['amount' => 15000, 'currency' => 'USD'])
        ->assertJsonPath('data.client.name', 'Carla')
        ->assertJsonPath('data.due_date', '2027-01-15')
        ->assertJsonPath('data.allowed_transitions', ['quotation', 'accepted', 'cancelled'])
        ->assertJsonPath('data.references.0.label', 'Pose');
});

it('aceita status inicial em andamento, mas nunca encerrado', function () {
    $this->postJson('/api/v1/commissions', ['client_id' => $this->cliente->id, 'title' => 'X', 'status' => 'accepted'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'accepted');

    $this->postJson('/api/v1/commissions', ['client_id' => $this->cliente->id, 'title' => 'X', 'status' => 'delivered'])
        ->assertJsonValidationErrors(['status']);
});

it('ignora status e arquivamento enviados na edição (só pelos endpoints próprios)', function () {
    $c = comissao();

    $this->patchJson("/api/v1/commissions/{$c->id}", ['title' => 'Novo', 'status' => 'delivered', 'archived_at' => now()])
        ->assertOk()
        ->assertJsonPath('data.title', 'Novo')
        ->assertJsonPath('data.status', 'inquiry')
        ->assertJsonPath('data.archived_at', null);
});

it('recusa cliente de outro workspace', function () {
    $clienteBruno = Client::factory()->for($this->wsBruno)->create();

    $this->postJson('/api/v1/commissions', ['client_id' => $clienteBruno->id, 'title' => 'X'])
        ->assertJsonValidationErrors(['client_id']);
});

it('recusa referência que não é link http(s)', function () {
    $this->postJson('/api/v1/commissions', [
        'client_id' => $this->cliente->id,
        'title' => 'X',
        'references' => [['url' => 'javascript:alert(1)']],
    ])->assertJsonValidationErrors(['references.0.url']);
});

it('muda o status por uma transição válida e registra na linha do tempo', function () {
    $c = comissao();

    $this->postJson("/api/v1/commissions/{$c->id}/status", ['status' => 'quotation', 'note' => 'Orçamento enviado'])
        ->assertOk()
        ->assertJsonPath('data.status', 'quotation');

    $update = CommissionUpdate::sole();
    expect($update->type->value)->toBe('status_change')
        ->and($update->from_status)->toBe(CommissionStatus::Inquiry)
        ->and($update->to_status)->toBe(CommissionStatus::Quotation)
        ->and($update->body)->toBe('Orçamento enviado')
        ->and(ActivityLog::where('event', 'commission.status_changed')->exists())->toBeTrue();
});

it('recusa transição inválida', function (CommissionStatus $de, string $para) {
    $c = comissao(['status' => $de]);

    $this->postJson("/api/v1/commissions/{$c->id}/status", ['status' => $para])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);

    expect($c->fresh()->status)->toBe($de);
})->with([
    'consulta direto para entregue' => [CommissionStatus::Inquiry, 'delivered'],
    'aceita direto para concluída' => [CommissionStatus::Accepted, 'completed'],
    'entregue só reabre para produção' => [CommissionStatus::Delivered, 'review'],
    'cancelada só reabre como consulta' => [CommissionStatus::Cancelled, 'in_progress'],
    'mesmo status' => [CommissionStatus::Review, 'review'],
]);

it('reabre comissão entregue, concluída ou cancelada, com histórico', function () {
    $entregue = comissao(['status' => CommissionStatus::Delivered]);
    $this->postJson("/api/v1/commissions/{$entregue->id}/status", ['status' => 'in_progress', 'note' => 'Cliente pediu ajuste'])
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress');
    expect($entregue->updates()->latest('id')->first()->from_status)->toBe(CommissionStatus::Delivered);

    $concluida = comissao(['status' => CommissionStatus::Completed]);
    $this->postJson("/api/v1/commissions/{$concluida->id}/status", ['status' => 'in_progress'])->assertOk();

    $cancelada = comissao(['status' => CommissionStatus::Cancelled]);
    $this->postJson("/api/v1/commissions/{$cancelada->id}/status", ['status' => 'inquiry'])->assertOk();
});

it('reabrir respeita o limite de comissões ativas do plano', function () {
    config(['plans.plans.free.limits.active_commissions' => 1]);
    comissao(['status' => CommissionStatus::InProgress]);
    $entregue = comissao(['status' => CommissionStatus::Delivered]);

    $this->postJson("/api/v1/commissions/{$entregue->id}/status", ['status' => 'in_progress'])
        ->assertForbidden()
        ->assertJsonPath('code', 'plan_limit');
    expect($entregue->fresh()->status)->toBe(CommissionStatus::Delivered);
});

it('permite idas e voltas entre produção e revisão', function () {
    $c = comissao(['status' => CommissionStatus::InProgress]);

    foreach (['review', 'in_progress', 'review', 'completed', 'delivered'] as $status) {
        $this->postJson("/api/v1/commissions/{$c->id}/status", ['status' => $status])->assertOk();
    }

    expect($c->fresh()->status)->toBe(CommissionStatus::Delivered);
});

it('duplica como novo pedido sem copiar andamento', function () {
    $c = comissao(['status' => CommissionStatus::Delivered, 'title' => 'Retrato', 'price_amount' => 9900, 'due_date' => '2026-01-01']);

    $this->postJson("/api/v1/commissions/{$c->id}/duplicate")
        ->assertCreated()
        ->assertJsonPath('data.title', 'Retrato (cópia)')
        ->assertJsonPath('data.status', 'inquiry')
        ->assertJsonPath('data.price.amount', 9900)
        ->assertJsonPath('data.due_date', null);
});

it('arquiva só comissões encerradas e desarquiva', function () {
    $ativa = comissao(['status' => CommissionStatus::InProgress]);
    $entregue = comissao(['status' => CommissionStatus::Delivered]);

    $this->postJson("/api/v1/commissions/{$ativa->id}/archive")->assertJsonValidationErrors(['status']);

    $this->postJson("/api/v1/commissions/{$entregue->id}/archive")->assertOk();
    $this->getJson('/api/v1/commissions')->assertJsonPath('data.*.id', [$ativa->id]);
    $this->getJson('/api/v1/commissions?archived=only')->assertJsonPath('data.*.id', [$entregue->id]);

    $this->deleteJson("/api/v1/commissions/{$entregue->id}/archive")->assertOk()->assertJsonPath('data.archived_at', null);
});

it('exclui a comissão e solta as tarefas ligadas', function () {
    $c = comissao();
    $task = Task::factory()->for($this->wsAna)->create(['commission_id' => $c->id]);

    $this->deleteJson("/api/v1/commissions/{$c->id}")->assertNoContent();

    $this->getJson("/api/v1/commissions/{$c->id}")->assertNotFound();
    expect($task->fresh()->commission_id)->toBeNull();
});

it('filtra por status, cliente, atraso e busca', function () {
    $outroCliente = Client::factory()->for($this->wsAna)->create(['name' => 'Diego']);
    $atrasada = comissao(['status' => CommissionStatus::InProgress, 'due_date' => '2020-01-01', 'title' => 'Tileset']);
    $consulta = comissao(['title' => 'Avatar']);
    $doDiego = Commission::factory()->for($this->wsAna)->create(['client_id' => $outroCliente->id, 'title' => 'Banner']);

    $this->getJson('/api/v1/commissions?status[]=inquiry&sort=title')->assertJsonPath('data.*.id', [$consulta->id, $doDiego->id]);
    $this->getJson("/api/v1/commissions?client_id={$outroCliente->id}")->assertJsonPath('data.*.id', [$doDiego->id]);
    $this->getJson('/api/v1/commissions?overdue=1')
        ->assertJsonPath('data.*.id', [$atrasada->id])
        ->assertJsonPath('data.0.is_overdue', true);
    $this->getJson('/api/v1/commissions?q=diego')->assertJsonPath('data.*.id', [$doDiego->id]);
});

it('registra notas e progresso e mostra o último progresso na comissão', function () {
    $c = comissao(['status' => CommissionStatus::InProgress]);

    $this->postJson("/api/v1/commissions/{$c->id}/updates", ['body' => 'Rascunho pronto', 'progress_percent' => 40])
        ->assertCreated()
        ->assertJsonPath('data.type', 'progress')
        ->assertJsonPath('data.author.name', 'Ana');
    $this->postJson("/api/v1/commissions/{$c->id}/updates", ['body' => 'Cliente pediu ajuste'])
        ->assertCreated()
        ->assertJsonPath('data.type', 'note');
    $this->postJson("/api/v1/commissions/{$c->id}/updates", [])->assertJsonValidationErrors(['body']);

    $this->getJson("/api/v1/commissions/{$c->id}")->assertJsonPath('data.progress_percent', 40);
    $this->getJson("/api/v1/commissions/{$c->id}/updates")->assertJsonCount(2, 'data');
});

it('não apaga mudança de status da linha do tempo', function () {
    $c = comissao();
    $this->postJson("/api/v1/commissions/{$c->id}/status", ['status' => 'quotation']);
    $update = CommissionUpdate::sole();

    $this->deleteJson("/api/v1/commissions/{$c->id}/updates/{$update->id}")->assertUnprocessable();
});

describe('isolamento', function () {
    beforeEach(function () {
        $this->comissaoBruno = Commission::factory()->for($this->wsBruno)->create(['title' => 'Do Bruno']);
    });

    it('não lista comissões de outro workspace', function () {
        $this->getJson('/api/v1/commissions')->assertJsonCount(0, 'data');
    });

    it('responde 404 em todas as ações sobre comissão alheia', function (string $method, string $sufixo, array $body) {
        $this->json($method, "/api/v1/commissions/{$this->comissaoBruno->id}$sufixo", $body)->assertNotFound();

        $fresh = $this->comissaoBruno->fresh();
        expect($fresh->title)->toBe('Do Bruno')
            ->and($fresh->status)->toBe(CommissionStatus::Inquiry)
            ->and($fresh->deleted_at)->toBeNull();
    })->with([
        'ver' => ['GET', '', []],
        'editar' => ['PATCH', '', ['title' => 'Invadido']],
        'excluir' => ['DELETE', '', []],
        'status' => ['POST', '/status', ['status' => 'quotation']],
        'duplicar' => ['POST', '/duplicate', []],
        'arquivar' => ['POST', '/archive', []],
        'atualizações' => ['GET', '/updates', []],
        'nova atualização' => ['POST', '/updates', ['body' => 'oi']],
        'histórico' => ['GET', '/activity', []],
    ]);

    it('não apaga atualização de outra comissão pela rota de uma comissão própria', function () {
        $minha = comissao();
        $updateBruno = CommissionUpdate::forceCreate([
            'workspace_id' => $this->wsBruno->id,
            'commission_id' => $this->comissaoBruno->id,
            'type' => 'note',
            'body' => 'segredo',
        ]);

        $this->deleteJson("/api/v1/commissions/{$minha->id}/updates/{$updateBruno->id}")->assertNotFound();
        expect(CommissionUpdate::withoutGlobalScopes()->whereKey($updateBruno->id)->exists())->toBeTrue();
    });
});
