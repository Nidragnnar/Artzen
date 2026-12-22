<?php

use App\Models\Client;
use App\Models\Commission;
use App\Models\Task;
use App\Models\Transaction;

beforeEach(function () {
    // Ana tem o próprio estúdio e é integrante (sem financeiro) no estúdio da Bia
    [$this->ana, $this->meu] = artista('Ana');
    [$this->bia, $this->daBia] = artista('Bia');
    naEquipe($this->daBia, $this->ana);
    // Estúdio de fora: nada dele pode aparecer
    [, $this->fora] = artista('Caio');
});

function comissaoEm($ws, array $dados = []): Commission
{
    $cliente = Client::factory()->for($ws)->create();

    return Commission::factory()->for($ws)->create(['client_id' => $cliente->id, 'status' => 'in_progress'] + $dados);
}

it('mostra todos os estúdios da pessoa, sem os de fora', function () {
    comissaoEm($this->meu, ['title' => 'Minha arte', 'due_date' => now()->addDays(2)->toDateString()]);
    comissaoEm($this->daBia, ['title' => 'Arte da Bia', 'due_date' => now()->subDays(2)->toDateString()]);
    comissaoEm($this->fora, ['title' => 'Segredo do Caio', 'due_date' => now()->addDay()->toDateString()]);
    Task::factory()->for($this->fora)->create(['title' => 'Tarefa do Caio', 'due_date' => now()->toDateString()]);

    $data = $this->actingAs($this->ana)->getJson('/api/v1/studios/overview')->assertOk()->json('data');

    expect(collect($data['studios'])->pluck('name')->all())->toBe(['Estúdio Ana', 'Estúdio Bia'])
        ->and(collect($data['studios'])->pluck('role')->all())->toBe(['owner', 'member'])
        ->and($data['totals']['active_commissions'])->toBe(2)
        ->and($data['totals']['overdue_commissions'])->toBe(1)
        // Atrasada primeiro, com o estúdio de cada uma
        ->and(collect($data['deadlines'])->pluck('title')->all())->toBe(['Arte da Bia', 'Minha arte'])
        ->and($data['deadlines'][0]['is_overdue'])->toBeTrue()
        ->and($data['deadlines'][0]['workspace']['name'])->toBe('Estúdio Bia');

    expect(json_encode($data))->not->toContain('Caio');
});

it('mostra o recebido só dos estúdios em que a pessoa vê o financeiro', function () {
    Transaction::factory()->for($this->meu)->create(['amount' => 10000, 'currency' => 'BRL']);
    Transaction::factory()->for($this->meu)->create(['amount' => 500, 'currency' => 'USD']);
    Transaction::factory()->for($this->daBia)->create(['amount' => 99999, 'currency' => 'BRL']);

    $data = $this->actingAs($this->ana)->getJson('/api/v1/studios/overview')->json('data');

    expect($data['studios'][0]['received_month'])->toBe(['BRL' => 10000, 'USD' => 500])
        ->and($data['studios'][1]['received_month'])->toBeNull()
        ->and($data['totals']['received_month'])->toBe(['BRL' => 10000, 'USD' => 500]);

    // Com a permissão, entra na soma (mesma moeda; nada é convertido)
    $this->daBia->members()->updateExistingPivot($this->ana->id, ['permissions' => ['finance']]);
    $data = $this->actingAs($this->ana)->getJson('/api/v1/studios/overview')->json('data');
    expect($data['totals']['received_month'])->toBe(['BRL' => 109999, 'USD' => 500]);
});

it('filtra só o que é da pessoa', function () {
    comissaoEm($this->daBia, ['title' => 'Da Ana na Bia', 'assignee_id' => $this->ana->id, 'due_date' => now()->addDay()->toDateString()]);
    comissaoEm($this->daBia, ['title' => 'Da Bia', 'assignee_id' => $this->bia->id, 'due_date' => now()->addDay()->toDateString()]);
    Task::factory()->for($this->meu)->create(['title' => 'Tarefa minha', 'assignee_id' => $this->ana->id, 'due_date' => now()->addDays(3)->toDateString()]);
    Task::factory()->for($this->meu)->create(['title' => 'Tarefa livre', 'due_date' => now()->addDays(3)->toDateString()]);
    // Longe demais e concluída não entram
    Task::factory()->for($this->meu)->create(['title' => 'Daqui a um mês', 'assignee_id' => $this->ana->id, 'due_date' => now()->addMonth()->toDateString()]);
    Task::factory()->for($this->meu)->create(['title' => 'Feita', 'column' => 'done', 'assignee_id' => $this->ana->id, 'due_date' => now()->toDateString()]);

    $titulos = fn (string $url) => collect($this->actingAs($this->ana)->getJson($url)->json('data.deadlines'))->pluck('title')->all();

    expect($titulos('/api/v1/studios/overview?mine=1'))->toBe(['Da Ana na Bia', 'Tarefa minha'])
        ->and($titulos('/api/v1/studios/overview'))->toBe(['Da Ana na Bia', 'Da Bia', 'Tarefa livre', 'Tarefa minha']);

    $data = $this->actingAs($this->ana)->getJson('/api/v1/studios/overview')->json('data');
    expect($data['studios'][0]['my_tasks'])->toBe(2)
        ->and($data['studios'][1]['my_commissions'])->toBe(1);
});

it('pede login', function () {
    $this->getJson('/api/v1/studios/overview')->assertUnauthorized();
});
