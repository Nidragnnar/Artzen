<?php

use App\Mail\OwnershipTransferredMail;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    [$this->dona, $this->ws] = artista('Ana');
    planoStudio($this->ws);
    $this->bia = User::factory()->create(['name' => 'Bia']);
    $this->caio = User::factory()->create(['name' => 'Caio']);
    naEquipe($this->ws, $this->bia, 'member', ['finance']);
    naEquipe($this->ws, $this->caio, 'admin');
    $this->actingAs($this->dona)->withHeader('X-Workspace-Id', $this->ws->id);
});

function transferir(User $para, string $senha = 'password')
{
    return test()->postJson("/api/v1/team/members/{$para->id}/transfer", ['password' => $senha]);
}

it('passa o estúdio para outra pessoa; quem era dono vira administrador', function () {
    transferir($this->bia)->assertNoContent();

    $ws = $this->ws->fresh();
    expect($ws->owner_id)->toBe($this->bia->id)
        ->and($ws->roleOf($this->bia)->value)->toBe('owner')
        ->and($ws->roleOf($this->dona)->value)->toBe('admin')
        ->and($ws->members()->whereKey($this->bia->id)->first()->membership->permissions)->toBe([])
        ->and(ActivityLog::where('event', 'team.ownership_transferred')->exists())->toBeTrue();
    Mail::assertSent(OwnershipTransferredMail::class, fn ($m) => $m->hasTo($this->bia->email) && $m->previous->is($this->dona));

    // A antiga dona agora pode sair da equipe
    $this->postJson('/api/v1/team/leave')->assertNoContent();
    expect($ws->roleOf($this->dona))->toBeNull();
});

it('o novo dono assume o controle e o antigo não transfere mais', function () {
    transferir($this->bia)->assertNoContent();

    // Antiga dona (agora administradora) não consegue passar de novo
    transferir($this->caio)->assertForbidden();

    // Novo dono pode passar adiante, até de volta
    $this->actingAs($this->bia);
    transferir($this->dona)->assertNoContent();
    expect($this->ws->fresh()->owner_id)->toBe($this->dona->id);
});

it('pede a senha certa', function () {
    transferir($this->bia, 'errada')->assertUnprocessable()->assertJsonValidationErrors('password');
    $this->postJson("/api/v1/team/members/{$this->bia->id}/transfer")->assertUnprocessable()->assertJsonValidationErrors('password');

    expect($this->ws->fresh()->owner_id)->toBe($this->dona->id);
    Mail::assertNothingSent();
});

it('só o dono transfere', function () {
    $this->actingAs($this->caio);
    transferir($this->bia)->assertForbidden();

    $this->actingAs($this->bia);
    transferir($this->caio)->assertForbidden();

    expect($this->ws->fresh()->owner_id)->toBe($this->dona->id);
});

it('não transfere para si mesmo nem para quem é de fora da equipe', function () {
    transferir($this->dona)->assertUnprocessable();

    $fora = User::factory()->create();
    transferir($fora)->assertNotFound();

    // Pessoa de outro estúdio, mesmo sendo dona de lá
    [$outro, $wsOutro] = artista('Outro');
    transferir($outro)->assertNotFound();
    expect($wsOutro->fresh()->owner_id)->toBe($outro->id)
        ->and($this->ws->fresh()->owner_id)->toBe($this->dona->id);
});

it('funciona mesmo depois que o estúdio saiu do Studio', function () {
    app(SubscriptionManager::class)->cancel($this->ws);

    transferir($this->bia)->assertNoContent();
    expect($this->ws->fresh()->owner_id)->toBe($this->bia->id);
});

it('depois de passar o estúdio, a antiga dona pode excluir a conta', function () {
    $this->getJson('/api/v1/account/deletion')->assertJsonPath('data.blockers.0.name', 'Estúdio Ana');

    transferir($this->bia)->assertNoContent();
    $this->getJson('/api/v1/account/deletion')->assertJsonPath('data.blockers', [])->assertJsonPath('data.workspaces', []);

    $this->deleteJson('/api/v1/account', ['password' => 'password'])->assertNoContent();
    expect(Workspace::find($this->ws->id))->not->toBeNull()
        ->and(User::find($this->dona->id))->toBeNull();
});
