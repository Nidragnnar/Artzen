<?php

use App\Mail\TeamInvitationMail;
use App\Models\Client;
use App\Models\Commission;
use App\Models\PortfolioItem;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    [$this->dona, $this->ws] = artista('Ana');
    planoStudio($this->ws);
    $this->actingAs($this->dona)->withHeader('X-Workspace-Id', $this->ws->id);
});

// Convida e devolve o token do link
function convidar(string $email, string $role = 'member', array $permissions = []): string
{
    $res = test()->postJson('/api/v1/team/invitations', compact('email', 'role', 'permissions'))->assertCreated();

    return basename($res->json('data.url'));
}

it('convida por e-mail e a pessoa aceita com a mesma conta', function () {
    $token = convidar('Bia@Exemplo.com', 'member', ['finance']);
    Mail::assertSent(TeamInvitationMail::class, fn ($m) => $m->hasTo('bia@exemplo.com'));
    expect(WorkspaceInvitation::query()->first()->token_hash)->not->toBe($token);

    $bia = User::factory()->create(['email' => 'bia@exemplo.com', 'name' => 'Bia']);
    $this->actingAs($bia)->postJson("/api/v1/invitations/$token/accept")->assertOk()
        ->assertJsonPath('data.id', $this->ws->id)
        ->assertJsonPath('data.role', 'member')
        ->assertJsonPath('data.permissions', ['finance']);

    // Link usado não vale de novo
    $this->getJson("/api/v1/invitations/$token")->assertNotFound();
    $this->actingAs($bia)->withHeader('X-Workspace-Id', $this->ws->id)->getJson('/api/v1/clients')->assertOk();
});

it('a página do convite é pública, mas aceitar pede login', function () {
    $token = convidar('bia@exemplo.com', 'admin');
    $this->app['auth']->forgetGuards();

    $this->getJson("/api/v1/invitations/$token")->assertOk()
        ->assertJsonPath('data.workspace', 'Estúdio Ana')
        ->assertJsonPath('data.invited_by', 'Ana')
        ->assertJsonPath('data.role', 'admin')
        ->assertJsonPath('data.email', 'bia@exemplo.com');
    $this->getJson('/api/v1/invitations/'.str_repeat('a', 48))->assertNotFound();
    $this->postJson("/api/v1/invitations/$token/accept")->assertUnauthorized();
});

it('convite de outro e-mail não pode ser aceito por terceiros', function () {
    $token = convidar('bia@exemplo.com');
    $intrusa = User::factory()->create(['email' => 'outra@exemplo.com']);

    $this->actingAs($intrusa)->postJson("/api/v1/invitations/$token/accept")->assertForbidden();
    $this->actingAs($intrusa)->withHeader('X-Workspace-Id', $this->ws->id)->getJson('/api/v1/clients')->assertNotFound();
});

it('convite vencido ou revogado não vale', function () {
    $token = convidar('bia@exemplo.com');
    $bia = User::factory()->create(['email' => 'bia@exemplo.com']);

    $this->travel(8)->days();
    $this->actingAs($bia)->postJson("/api/v1/invitations/$token/accept")->assertUnprocessable();

    // Vencido libera a vaga e um novo convite para o mesmo e-mail
    $this->actingAs($this->dona);
    $token2 = convidar('bia@exemplo.com');
    $id = WorkspaceInvitation::query()->whereNull('revoked_at')->value('id');
    $this->deleteJson("/api/v1/team/invitations/$id")->assertNoContent();
    $this->actingAs($bia)->postJson("/api/v1/invitations/$token2/accept")->assertUnprocessable();
});

it('equipe é do plano Studio e respeita o limite de integrantes', function () {
    [$bruno, $wsPro] = artista('Bruno');
    planoPro($wsPro);
    $this->actingAs($bruno)->withHeader('X-Workspace-Id', $wsPro->id)
        ->postJson('/api/v1/team/invitations', ['email' => 'x@exemplo.com', 'role' => 'member'])
        ->assertForbidden()->assertJsonPath('code', 'plan_feature');

    // Studio: 5 vagas = dona + 4 convites em aberto
    $this->actingAs($this->dona)->withHeader('X-Workspace-Id', $this->ws->id);
    foreach (range(1, 4) as $i) {
        convidar("p$i@exemplo.com");
    }
    $this->postJson('/api/v1/team/invitations', ['email' => 'p5@exemplo.com', 'role' => 'member'])
        ->assertForbidden()->assertJsonPath('code', 'plan_limit');
});

it('não repete convite nem convida quem já está na equipe', function () {
    convidar('bia@exemplo.com');
    $this->postJson('/api/v1/team/invitations', ['email' => 'BIA@exemplo.com', 'role' => 'member'])->assertUnprocessable();
    $this->postJson('/api/v1/team/invitations', ['email' => $this->dona->email, 'role' => 'member'])->assertUnprocessable();
});

it('integrante sem permissões não vê o financeiro nem exclui', function () {
    $bia = User::factory()->create();
    naEquipe($this->ws, $bia);
    $client = Client::factory()->for($this->ws)->create();
    $commission = Commission::factory()->for($this->ws)->for($client)->create(['price_amount' => 10000]);
    Transaction::factory()->for($this->ws)->create(['commission_id' => $commission->id, 'client_id' => $client->id]);
    $this->actingAs($bia);

    // Trabalho do dia a dia: pode
    $this->getJson('/api/v1/clients')->assertOk();
    $this->postJson('/api/v1/clients', ['name' => 'Nova'])->assertCreated();
    $this->getJson("/api/v1/commissions/{$commission->id}")->assertOk()->assertJsonMissingPath('data.payment');

    // Financeiro: não
    $this->getJson('/api/v1/transactions')->assertForbidden();
    $this->postJson('/api/v1/transactions', ['type' => 'income', 'description' => 'X', 'amount' => 100, 'occurred_on' => '2026-12-01'])->assertForbidden();
    $this->getJson('/api/v1/finance/report?period=month')->assertForbidden();
    $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.finance_month', null)->assertJsonPath('data.receivable', null);
    expect(collect($this->getJson("/api/v1/clients/{$client->id}/activity")->json('data'))->pluck('subject_type'))->not->toContain('transaction');

    // Excluir e portfólio: não
    $this->deleteJson("/api/v1/clients/{$client->id}")->assertForbidden();
    $this->deleteJson("/api/v1/commissions/{$commission->id}")->assertForbidden();
    $this->putJson('/api/v1/portfolio', ['display_name' => 'X'])->assertForbidden();

    // Equipe: só olha
    $this->getJson('/api/v1/team')->assertOk()->assertJsonPath('data.can_manage', false)->assertJsonPath('data.invitations', []);
    $this->postJson('/api/v1/team/invitations', ['email' => 'y@exemplo.com', 'role' => 'member'])->assertForbidden();
});

it('permissões liberadas passam a valer na hora', function () {
    $bia = User::factory()->create();
    naEquipe($this->ws, $bia);
    $client = Client::factory()->for($this->ws)->create();

    $this->patchJson("/api/v1/team/members/{$bia->id}", ['permissions' => ['inventada']])->assertUnprocessable();
    $this->patchJson("/api/v1/team/members/{$bia->id}", ['permissions' => ['delete', 'finance', 'portfolio', 'finance']])
        ->assertOk()->assertJsonPath('data.permissions', ['finance', 'portfolio', 'delete']);

    $this->actingAs($bia);
    $this->getJson('/api/v1/transactions')->assertOk();
    $this->getJson('/api/v1/dashboard')->assertJsonPath('data.receivable', fn ($v) => $v !== null);
    $this->deleteJson("/api/v1/clients/{$client->id}")->assertNoContent();
    expect(PortfolioItem::query()->count())->toBe(0);
});

it('administrador cuida de integrantes, mas administradores são com a dona', function () {
    $adm = User::factory()->create();
    $outroAdm = User::factory()->create();
    $bia = User::factory()->create();
    naEquipe($this->ws, $adm, 'admin');
    naEquipe($this->ws, $outroAdm, 'admin');
    naEquipe($this->ws, $bia);
    $this->actingAs($adm);

    $this->patchJson("/api/v1/team/members/{$bia->id}", ['permissions' => ['finance']])->assertOk();
    $this->postJson('/api/v1/team/invitations', ['email' => 'novo@exemplo.com', 'role' => 'member'])->assertCreated();

    $this->postJson('/api/v1/team/invitations', ['email' => 'chefe@exemplo.com', 'role' => 'admin'])->assertForbidden();
    $this->patchJson("/api/v1/team/members/{$bia->id}", ['role' => 'admin'])->assertForbidden();
    $this->deleteJson("/api/v1/team/members/{$outroAdm->id}")->assertForbidden();
    $this->deleteJson("/api/v1/team/members/{$this->dona->id}")->assertUnprocessable();
    $this->patchJson("/api/v1/team/members/{$adm->id}", ['permissions' => []])->assertUnprocessable();

    // Dona promove e remove
    $this->actingAs($this->dona);
    $this->patchJson("/api/v1/team/members/{$bia->id}", ['role' => 'admin'])->assertOk()->assertJsonPath('data.permissions', []);
    $this->deleteJson("/api/v1/team/members/{$outroAdm->id}")->assertNoContent();
    $this->actingAs($outroAdm)->getJson('/api/v1/clients')->assertNotFound();
});

it('integrante sai da equipe; a dona não pode sair', function () {
    $bia = User::factory()->create();
    naEquipe($this->ws, $bia);

    $this->postJson('/api/v1/team/leave')->assertUnprocessable();
    $this->actingAs($bia)->postJson('/api/v1/team/leave')->assertNoContent();
    $this->actingAs($bia)->getJson('/api/v1/clients')->assertNotFound();
});

it('não mexe na equipe de outro estúdio', function () {
    [$bruno, $wsBruno] = artista('Bruno');
    planoStudio($wsBruno);
    $carla = User::factory()->create();
    naEquipe($wsBruno, $carla);

    $this->patchJson("/api/v1/team/members/{$carla->id}", ['permissions' => ['finance']])->assertNotFound();
    $this->deleteJson("/api/v1/team/members/{$carla->id}")->assertNotFound();
    $this->getJson('/api/v1/team')->assertJsonCount(1, 'data.members');
});

it('convite aceito depois que o estúdio saiu do Studio é recusado', function () {
    $token = convidar('bia@exemplo.com');
    app(SubscriptionManager::class)->cancel($this->ws);
    $bia = User::factory()->create(['email' => 'bia@exemplo.com']);

    $this->actingAs($bia)->postJson("/api/v1/invitations/$token/accept")->assertForbidden()->assertJsonPath('code', 'plan_feature');
});
