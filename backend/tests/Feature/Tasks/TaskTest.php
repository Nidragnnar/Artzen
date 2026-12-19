<?php

use App\Models\Commission;
use App\Models\Task;
use App\Models\TaskSubtask;

beforeEach(function () {
    [$this->ana, $this->wsAna] = artista('Ana');
    [$this->bruno, $this->wsBruno] = artista('Bruno');
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->wsAna->id);
});

function tarefa(string $column, float $position, array $attrs = []): Task
{
    return Task::factory()->for(test()->wsAna)->create(['column' => $column, 'position' => $position, ...$attrs]);
}

it('cria tarefa no fim da coluna escolhida', function () {
    tarefa('todo', 1000);
    tarefa('todo', 2000);

    $this->postJson('/api/v1/tasks', ['title' => 'Colorir', 'column' => 'todo', 'priority' => 'high'])
        ->assertCreated()
        ->assertJsonPath('data.column', 'todo')
        ->assertJsonPath('data.position', 3000)
        ->assertJsonPath('data.subtasks', []);
});

it('liga a tarefa a uma comissão do workspace, nunca de outro', function () {
    $minha = Commission::factory()->for($this->wsAna)->create(['title' => 'Retrato']);
    $alheia = Commission::factory()->for($this->wsBruno)->create();

    $this->postJson('/api/v1/tasks', ['title' => 'Esboço', 'commission_id' => $minha->id])
        ->assertCreated()
        ->assertJsonPath('data.commission.title', 'Retrato');

    $this->postJson('/api/v1/tasks', ['title' => 'Esboço', 'commission_id' => $alheia->id])
        ->assertJsonValidationErrors(['commission_id']);
});

it('lista na ordem do quadro', function () {
    $c = tarefa('done', 1000);
    $b = tarefa('todo', 2000);
    $a = tarefa('todo', 1000);
    $d = tarefa('backlog', 5000);

    $this->getJson('/api/v1/tasks')->assertJsonPath('data.*.id', [$d->id, $a->id, $b->id, $c->id]);
});

it('move entre dois cartões usando o ponto médio', function () {
    $a = tarefa('in_progress', 1000);
    $b = tarefa('in_progress', 2000);
    $movida = tarefa('todo', 1000);

    $this->postJson("/api/v1/tasks/{$movida->id}/move", ['column' => 'in_progress', 'after_id' => $a->id, 'before_id' => $b->id])
        ->assertOk()
        ->assertJsonPath('data.column', 'in_progress')
        ->assertJsonPath('data.position', 1500);
});

it('move para o topo e para o fim da coluna', function () {
    $a = tarefa('todo', 1000);
    $movida = tarefa('backlog', 1000);

    $this->postJson("/api/v1/tasks/{$movida->id}/move", ['column' => 'todo', 'before_id' => $a->id])->assertJsonPath('data.position', 0);
    $this->postJson("/api/v1/tasks/{$movida->id}/move", ['column' => 'todo', 'after_id' => $a->id])->assertJsonPath('data.position', 2000);
});

it('renumera a coluna quando o espaço entre cartões acaba', function () {
    $a = tarefa('todo', 1000);
    $b = tarefa('todo', 1000.00001);
    $movida = tarefa('backlog', 1000);

    $this->postJson("/api/v1/tasks/{$movida->id}/move", ['column' => 'todo', 'after_id' => $a->id, 'before_id' => $b->id])->assertOk();

    expect([$a->fresh()->position, $movida->fresh()->position, $b->fresh()->position])->toBe([1000.0, 1500.0, 2000.0]);
});

it('marca conclusão ao mover para Done e desmarca ao sair', function () {
    $t = tarefa('review', 1000);

    $this->postJson("/api/v1/tasks/{$t->id}/move", ['column' => 'done'])->assertJsonPath('data.column', 'done');
    expect($t->fresh()->completed_at)->not->toBeNull();

    $this->postJson("/api/v1/tasks/{$t->id}/move", ['column' => 'review']);
    expect($t->fresh()->completed_at)->toBeNull();
});

it('recusa vizinho que não está na coluna de destino', function () {
    $outraColuna = tarefa('backlog', 1000);
    $t = tarefa('todo', 1000);

    $this->postJson("/api/v1/tasks/{$t->id}/move", ['column' => 'review', 'after_id' => $outraColuna->id])
        ->assertJsonValidationErrors(['after_id']);
});

it('gerencia subtarefas e conta o progresso', function () {
    $t = tarefa('todo', 1000);

    $s1 = $this->postJson("/api/v1/tasks/{$t->id}/subtasks", ['title' => 'Linhas'])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/tasks/{$t->id}/subtasks", ['title' => 'Cores'])->assertCreated();
    $this->patchJson("/api/v1/tasks/{$t->id}/subtasks/$s1", ['is_done' => true])->assertJsonPath('data.is_done', true);

    $this->getJson("/api/v1/tasks/{$t->id}")
        ->assertJsonPath('data.subtasks_count', 2)
        ->assertJsonPath('data.subtasks_done_count', 1)
        ->assertJsonPath('data.subtasks.*.title', ['Linhas', 'Cores']);
});

describe('isolamento', function () {
    beforeEach(function () {
        $this->tarefaBruno = Task::factory()->for($this->wsBruno)->create(['title' => 'Do Bruno', 'column' => 'todo']);
    });

    it('não lista tarefas de outro workspace', function () {
        $this->getJson('/api/v1/tasks')->assertJsonCount(0, 'data');
    });

    it('responde 404 em ações sobre tarefa alheia', function (string $method, string $sufixo, array $body) {
        $this->json($method, "/api/v1/tasks/{$this->tarefaBruno->id}$sufixo", $body)->assertNotFound();

        $fresh = $this->tarefaBruno->fresh();
        expect($fresh->title)->toBe('Do Bruno')->and($fresh->column->value)->toBe('todo')->and($fresh->deleted_at)->toBeNull();
    })->with([
        'ver' => ['GET', '', []],
        'editar' => ['PATCH', '', ['title' => 'Invadido']],
        'excluir' => ['DELETE', '', []],
        'mover' => ['POST', '/move', ['column' => 'done']],
        'subtarefa' => ['POST', '/subtasks', ['title' => 'x']],
    ]);

    it('não usa cartão de outro workspace como vizinho', function () {
        $minha = tarefa('backlog', 1000);

        $this->postJson("/api/v1/tasks/{$minha->id}/move", ['column' => 'todo', 'after_id' => $this->tarefaBruno->id])
            ->assertJsonValidationErrors(['after_id']);
    });

    it('não altera subtarefa de outra tarefa pela rota de uma tarefa própria', function () {
        $minha = tarefa('todo', 1000);
        $subBruno = TaskSubtask::forceCreate(['workspace_id' => $this->wsBruno->id, 'task_id' => $this->tarefaBruno->id, 'title' => 'segredo']);

        $this->patchJson("/api/v1/tasks/{$minha->id}/subtasks/{$subBruno->id}", ['is_done' => true])->assertNotFound();
    });
});
