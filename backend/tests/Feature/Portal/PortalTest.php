<?php

use App\Enums\CommissionStatus;
use App\Models\Client;
use App\Models\Commission;
use App\Models\CommissionShareLink;
use App\Models\StoredFile;
use App\Models\Transaction;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');
    [$this->ana, $this->wsAna] = artista('Ana');
    [$this->bruno, $this->wsBruno] = artista('Bruno');
    $this->cliente = Client::factory()->for($this->wsAna)->create(['name' => 'Carla']);
    $this->comissao = Commission::factory()->for($this->wsAna)->status(CommissionStatus::Accepted)->create([
        'client_id' => $this->cliente->id, 'title' => 'Sprite do herói', 'price_amount' => 50000,
        'internal_notes' => 'cliente chato, cobrar adiantado', 'delivery_info' => 'Entrega por e-mail em PNG.',
    ]);
    // Links de acompanhamento são do plano Pro
    planoPro($this->wsAna);
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->wsAna->id);
});

function novoLink(array $dados = []): array
{
    $r = test()->postJson('/api/v1/commissions/'.test()->comissao->id.'/share-links', $dados)->assertCreated();

    return [$r->json('data.id'), substr($r->json('url'), strlen('/portal/'))];
}

function arquivoDaComissao(bool $liberado, string $mime = 'image/png'): StoredFile
{
    $f = StoredFile::factory()->for(test()->wsAna)->create([
        'commission_id' => test()->comissao->id, 'client_id' => test()->cliente->id,
        'client_visible' => $liberado, 'mime' => $mime, 'original_name' => $liberado ? 'previa.png' : 'rascunho-secreto.png',
    ]);
    Storage::disk('s3')->put($f->path, 'bytes');

    return $f;
}

/** Visitante sem sessão nem cabeçalhos do artista */
function visitante()
{
    app('auth')->forgetGuards();

    return test()->flushHeaders();
}

it('cria link com token só na criação e guarda apenas o hash', function () {
    $r = $this->postJson("/api/v1/commissions/{$this->comissao->id}/share-links", ['label' => 'Carla', 'expires_in_days' => 30])
        ->assertCreated()->assertJsonPath('data.active', true);
    $token = substr($r->json('url'), strlen('/portal/'));

    expect(strlen($token))->toBe(48);
    $link = CommissionShareLink::firstOrFail();
    expect($link->token_hash)->toBe(hash('sha256', $token))
        ->and($link->expires_at->isFuture())->toBeTrue();
    $this->getJson("/api/v1/commissions/{$this->comissao->id}/share-links")
        ->assertOk()->assertJsonMissingPath('data.0.token')->assertJsonMissingPath('data.0.url');
    $this->assertDatabaseHas('activity_logs', ['event' => 'commission.share_link_created']);
});

it('portal mostra só o que foi liberado e nada financeiro ou interno', function () {
    [, $token] = novoLink();
    $this->postJson("/api/v1/commissions/{$this->comissao->id}/updates", ['body' => 'Rascunho pronto!', 'progress_percent' => 40, 'visible_to_client' => true]);
    $this->postJson("/api/v1/commissions/{$this->comissao->id}/updates", ['body' => 'Nota só minha', 'progress_percent' => 70]);
    $this->postJson("/api/v1/commissions/{$this->comissao->id}/status", ['status' => 'in_progress', 'note' => 'nota interna da mudança'])->assertOk();
    Transaction::factory()->for($this->wsAna)->create(['commission_id' => $this->comissao->id, 'client_id' => $this->cliente->id, 'amount' => 20000]);
    $liberado = arquivoDaComissao(true);
    arquivoDaComissao(false);

    $r = visitante()->getJson("/api/v1/portal/{$token}")->assertOk()
        ->assertJsonPath('data.commission.title', 'Sprite do herói')
        ->assertJsonPath('data.commission.status', 'in_progress')
        ->assertJsonPath('data.commission.progress_percent', 40)
        ->assertJsonPath('data.commission.delivery_info', 'Entrega por e-mail em PNG.')
        ->assertJsonPath('data.artist.name', 'Estúdio Ana')
        ->assertJsonCount(1, 'data.files')
        ->assertJsonPath('data.files.0.id', $liberado->id)
        ->assertHeader('Cache-Control', 'no-store, private');

    $corpo = $r->getContent();
    foreach (['50000', '20000', 'price', 'amount', 'payment', 'cliente chato', 'Nota só minha', 'nota interna da mudança', 'rascunho-secreto', 'Carla', $this->ana->email] as $proibido) {
        expect($corpo)->not->toContain($proibido);
    }
    // Mudança de status aparece, sem a nota
    expect(collect($r->json('data.updates'))->firstWhere('type', 'status_change'))
        ->toMatchArray(['to_status' => 'in_progress', 'body' => null]);
    expect(CommissionShareLink::first()->access_count)->toBe(1);
});

it('arquivo do portal: liberado abre, não liberado ou de outra comissão dá 404', function () {
    [, $token] = novoLink();
    $liberado = arquivoDaComissao(true);
    $preso = arquivoDaComissao(false);
    $outra = StoredFile::factory()->for($this->wsAna)->create(['client_visible' => true]);
    $doBruno = StoredFile::factory()->for($this->wsBruno)->create(['client_visible' => true]);

    visitante()->get("/api/v1/portal/{$token}/files/{$liberado->id}")->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get("/api/v1/portal/{$token}/files/{$liberado->id}?download=1")->assertOk()->assertDownload('previa.png');
    foreach ([$preso, $outra, $doBruno] as $f) {
        $this->get("/api/v1/portal/{$token}/files/{$f->id}")->assertNotFound();
    }
});

it('link revogado ou expirado para de funcionar; token inventado dá 404', function () {
    [$id, $token] = novoLink();
    [, $curto] = novoLink(['expires_in_days' => 7]);
    $liberado = arquivoDaComissao(true);

    $this->deleteJson("/api/v1/commissions/{$this->comissao->id}/share-links/{$id}")->assertOk()->assertJsonPath('data.active', false);
    $this->travel(8)->days();

    visitante()->getJson("/api/v1/portal/{$token}")->assertStatus(410)->assertJsonPath('code', 'gone');
    $this->getJson("/api/v1/portal/{$token}/files/{$liberado->id}")->assertStatus(410);
    $this->getJson("/api/v1/portal/{$curto}")->assertStatus(410);
    $this->getJson('/api/v1/portal/'.str_repeat('a', 48))->assertNotFound();
});

it('comissão apagada desativa o link', function () {
    [, $token] = novoLink();
    $this->comissao->delete();

    visitante()->getJson("/api/v1/portal/{$token}")->assertStatus(410);
});

it('artista de outro workspace não vê nem cria links da comissão', function () {
    [$id] = novoLink();
    $this->actingAs($this->bruno)->withHeader('X-Workspace-Id', $this->wsBruno->id);

    $this->getJson("/api/v1/commissions/{$this->comissao->id}/share-links")->assertNotFound();
    $this->postJson("/api/v1/commissions/{$this->comissao->id}/share-links")->assertNotFound();
    $this->deleteJson("/api/v1/commissions/{$this->comissao->id}/share-links/{$id}")->assertNotFound();
    expect(CommissionShareLink::withoutGlobalScope('workspace')->first()->revoked_at)->toBeNull();
});

it('artista controla visibilidade de atualizações e arquivos', function () {
    $u = $this->postJson("/api/v1/commissions/{$this->comissao->id}/updates", ['body' => 'Oi'])->json('data.id');
    $this->patchJson("/api/v1/commissions/{$this->comissao->id}/updates/{$u}", ['visible_to_client' => true])
        ->assertOk()->assertJsonPath('data.visible_to_client', true);

    $f = arquivoDaComissao(false);
    $this->patchJson("/api/v1/files/{$f->id}", ['client_visible' => true])->assertOk()->assertJsonPath('data.client_visible', true);
});
