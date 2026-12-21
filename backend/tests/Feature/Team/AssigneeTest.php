<?php

use App\Mail\AssignedMail;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    [$this->dona, $this->ws] = artista('Ana');
    planoStudio($this->ws);
    $this->bia = User::factory()->create(['name' => 'Bia']);
    naEquipe($this->ws, $this->bia);
    $this->cliente = Client::factory()->for($this->ws)->create();
    $this->actingAs($this->dona)->withHeader('X-Workspace-Id', $this->ws->id);
});

it('atribui uma tarefa a alguém da equipe e avisa por e-mail', function () {
    $id = $this->postJson('/api/v1/tasks', ['title' => 'Arte final', 'assignee_id' => $this->bia->id])
        ->assertCreated()
        ->assertJsonPath('data.assignee.name', 'Bia')
        ->json('data.id');

    Mail::assertSent(AssignedMail::class, fn ($m) => $m->hasTo($this->bia->email)
        && $m->kind === 'task'
        && $m->actor === 'Ana'
        && $m->envelope()->subject === 'Você é responsável pela tarefa "Arte final" ('.$this->ws->name.')'
        && str_contains($m->url, "/work-queue?task=$id&ws={$this->ws->id}"));
});

it('atribui uma comissão, troca e tira o responsável', function () {
    $id = $this->postJson('/api/v1/commissions', ['client_id' => $this->cliente->id, 'title' => 'Sprite', 'assignee_id' => $this->bia->id])
        ->assertCreated()
        ->assertJsonPath('data.assignee.id', $this->bia->id)
        ->json('data.id');
    Mail::assertSent(AssignedMail::class, fn ($m) => $m->kind === 'commission' && str_contains($m->url, "/commissions/$id?ws="));

    // Para si mesma: sem e-mail
    $this->patchJson("/api/v1/commissions/$id", ['assignee_id' => $this->dona->id])->assertOk()->assertJsonPath('data.assignee.name', 'Ana');
    Mail::assertSentCount(1);

    // Editar outro campo não avisa de novo
    $this->patchJson("/api/v1/commissions/$id", ['assignee_id' => $this->bia->id])->assertOk();
    $this->patchJson("/api/v1/commissions/$id", ['title' => 'Sprite v2'])->assertOk();
    Mail::assertSentCount(2);

    $this->patchJson("/api/v1/commissions/$id", ['assignee_id' => null])->assertOk()->assertJsonPath('data.assignee', null);
});

it('não atribui a quem não é da equipe deste estúdio', function () {
    $fora = User::factory()->create();
    [$outro] = artista('Outro');

    $this->postJson('/api/v1/tasks', ['title' => 'X', 'assignee_id' => $fora->id])
        ->assertUnprocessable()->assertJsonValidationErrors('assignee_id');
    $this->postJson('/api/v1/commissions', ['client_id' => $this->cliente->id, 'title' => 'X', 'assignee_id' => $outro->id])
        ->assertUnprocessable()->assertJsonValidationErrors('assignee_id');
    Mail::assertNothingSent();
});

it('filtra por responsável: comigo, sem responsável e por pessoa', function () {
    Task::factory()->for($this->ws)->create(['title' => 'Da Ana', 'assignee_id' => $this->dona->id]);
    Task::factory()->for($this->ws)->create(['title' => 'Da Bia', 'assignee_id' => $this->bia->id]);
    Task::factory()->for($this->ws)->create(['title' => 'Ninguém']);
    Commission::factory()->for($this->ws)->create(['client_id' => $this->cliente->id, 'title' => 'C Bia', 'assignee_id' => $this->bia->id]);
    Commission::factory()->for($this->ws)->create(['client_id' => $this->cliente->id, 'title' => 'C livre']);

    $titulos = fn (string $url) => collect($this->getJson($url)->assertOk()->json('data'))->pluck('title')->all();

    expect($titulos('/api/v1/tasks?assignee=me'))->toBe(['Da Ana'])
        ->and($titulos('/api/v1/tasks?assignee=none'))->toBe(['Ninguém'])
        ->and($titulos("/api/v1/tasks?assignee={$this->bia->id}"))->toBe(['Da Bia'])
        ->and($titulos("/api/v1/commissions?assignee={$this->bia->id}"))->toBe(['C Bia'])
        ->and($titulos('/api/v1/commissions?assignee=none'))->toBe(['C livre']);

    $this->getJson('/api/v1/tasks?assignee=qualquer')->assertUnprocessable();

    // A integrante vê as dela com "me"
    $this->actingAs($this->bia);
    expect($titulos('/api/v1/tasks?assignee=me'))->toBe(['Da Bia']);
});

it('quem sai ou é removido da equipe deixa de ser responsável; o trabalho fica', function () {
    $caio = User::factory()->create();
    naEquipe($this->ws, $caio);
    $tarefaBia = Task::factory()->for($this->ws)->create(['assignee_id' => $this->bia->id]);
    $comissaoBia = Commission::factory()->for($this->ws)->create(['client_id' => $this->cliente->id, 'assignee_id' => $this->bia->id]);
    $tarefaCaio = Task::factory()->for($this->ws)->create(['assignee_id' => $caio->id]);
    $tarefaAna = Task::factory()->for($this->ws)->create(['assignee_id' => $this->dona->id]);

    $this->deleteJson("/api/v1/team/members/{$this->bia->id}")->assertNoContent();
    $this->actingAs($caio)->postJson('/api/v1/team/leave')->assertNoContent();

    expect($tarefaBia->fresh()->assignee_id)->toBeNull()
        ->and($comissaoBia->fresh()->assignee_id)->toBeNull()
        ->and($tarefaCaio->fresh()->assignee_id)->toBeNull()
        ->and($tarefaAna->fresh()->assignee_id)->toBe($this->dona->id)
        ->and(Task::find($tarefaBia->id))->not->toBeNull();
});

it('conta excluída some como responsável', function () {
    $tarefa = Task::factory()->for($this->ws)->create(['assignee_id' => $this->bia->id]);

    $this->actingAs($this->bia)->deleteJson('/api/v1/account', ['password' => 'password'])->assertNoContent();

    expect(Task::withoutGlobalScopes()->find($tarefa->id)->assignee_id)->toBeNull();
});
