<?php

use App\Models\PortfolioItem;
use App\Models\PortfolioProfile;
use App\Models\StoredFile;
use App\Services\Billing\SubscriptionManager;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');
    [$this->ana, $this->wsAna] = artista('Ana');
    [$this->bruno, $this->wsBruno] = artista('Bruno');
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->wsAna->id);
});

function imagem($workspace, string $mime = 'image/png'): StoredFile
{
    $file = StoredFile::factory()->for($workspace)->create(['mime' => $mime, 'width' => 64, 'height' => 64]);
    Storage::disk('s3')->put($file->path, 'conteudo-'.$file->id);

    return $file;
}

function perfil(array $dados = [])
{
    return test()->putJson('/api/v1/portfolio', [
        'slug' => 'ana-pixel', 'display_name' => 'Ana Pixel', 'bio' => 'Pixel art de RPG.',
        'social_links' => [['label' => 'Instagram', 'url' => 'https://instagram.com/ana']],
        'is_published' => true, ...$dados,
    ]);
}

it('sugere endereço e salva o perfil público', function () {
    $this->getJson('/api/v1/portfolio')->assertOk()->assertJsonPath('data', null)->assertJsonPath('suggested_slug', 'estudio-ana');

    perfil(['slug' => '@Ana-Pixel '])->assertOk()
        ->assertJsonPath('data.slug', 'ana-pixel')
        ->assertJsonPath('data.public_url', '/@ana-pixel')
        ->assertJsonPath('data.is_published', true);

    expect(PortfolioProfile::count())->toBe(1);
    $this->assertDatabaseHas('activity_logs', ['event' => 'portfolio.published']);
});

it('recusa endereço reservado, inválido ou de outro estúdio', function () {
    PortfolioProfile::factory()->for($this->wsBruno)->create(['slug' => 'bruno']);

    perfil(['slug' => 'api'])->assertUnprocessable()->assertJsonValidationErrors('slug');
    perfil(['slug' => 'ana pixel!'])->assertUnprocessable()->assertJsonValidationErrors('slug');
    perfil(['slug' => 'bruno'])->assertUnprocessable()->assertJsonValidationErrors('slug');
    perfil(['social_links' => [['label' => 'X', 'url' => 'javascript:alert(1)']]])->assertUnprocessable()->assertJsonValidationErrors('social_links.0.url');
});

it('não aceita imagem de outro workspace nem arquivo que não é imagem', function () {
    $alheia = imagem($this->wsBruno);
    $psd = imagem($this->wsAna, 'image/vnd.adobe.photoshop');

    perfil(['avatar_file_id' => $alheia->id])->assertUnprocessable()->assertJsonValidationErrors('avatar_file_id');
    $this->postJson('/api/v1/portfolio/items', ['title' => 'Capa PSD', 'cover_file_id' => $psd->id])
        ->assertUnprocessable()->assertJsonValidationErrors('cover_file_id');
});

it('cria, ordena e apaga trabalhos com imagens e tags', function () {
    [$a, $b, $c] = [imagem($this->wsAna), imagem($this->wsAna), imagem($this->wsAna)];

    $um = $this->postJson('/api/v1/portfolio/items', [
        'title' => 'Herói', 'category' => 'Sprites', 'cover_file_id' => $a->id,
        'image_ids' => [$c->id, $b->id], 'tags' => ['RPG', '16x16'], 'is_featured' => true,
    ])->assertCreated()
        ->assertJsonPath('data.images.0.id', $c->id)
        ->assertJsonPath('data.tags', ['16x16', 'RPG'])
        ->json('data.id');
    $dois = $this->postJson('/api/v1/portfolio/items', ['title' => 'Vila', 'cover_file_id' => $b->id])->json('data.id');

    $this->getJson('/api/v1/portfolio/items')->assertJsonPath('data.0.id', $um)->assertJsonPath('data.1.id', $dois);
    $this->postJson('/api/v1/portfolio/items/reorder', ['ids' => [$dois, $um]])->assertNoContent();
    $this->getJson('/api/v1/portfolio/items')->assertJsonPath('data.0.id', $dois);

    $this->deleteJson("/api/v1/portfolio/items/{$um}")->assertNoContent();
    $this->getJson('/api/v1/portfolio/items')->assertJsonCount(1, 'data');
});

it('isola o portfólio entre workspaces', function () {
    $item = PortfolioItem::factory()->for($this->wsBruno)->create(['cover_file_id' => imagem($this->wsBruno)->id]);

    $this->getJson("/api/v1/portfolio/items/{$item->id}")->assertNotFound();
    $this->patchJson("/api/v1/portfolio/items/{$item->id}", ['title' => 'Roubado'])->assertNotFound();
    $this->deleteJson("/api/v1/portfolio/items/{$item->id}")->assertNotFound();
    $this->postJson('/api/v1/portfolio/items/reorder', ['ids' => [$item->id]])->assertUnprocessable();
    expect($item->refresh()->title)->not->toBe('Roubado');
});

it('página pública mostra só trabalhos públicos e tem prévia de link', function () {
    planoPro($this->wsAna); // banner é do Pro
    $capa = imagem($this->wsAna);
    $privada = imagem($this->wsAna);
    perfil(['banner_file_id' => $capa->id])->assertOk();
    $publico = PortfolioItem::factory()->for($this->wsAna)->create(['title' => 'Dragão', 'cover_file_id' => $capa->id, 'category' => 'Criaturas']);
    PortfolioItem::factory()->for($this->wsAna)->create(['title' => 'Segredo do cliente', 'cover_file_id' => $privada->id, 'is_public' => false]);

    $this->app['auth']->forgetGuards();
    $pagina = $this->flushHeaders()->get('/@ana-pixel')->assertOk()
        ->assertSee('Ana Pixel')
        ->assertSee('Dragão')
        ->assertDontSee('Segredo do cliente')
        ->assertSee('property="og:image"', false)
        ->assertHeader('Content-Security-Policy');
    expect($pagina->headers->get('Set-Cookie'))->toBeNull();

    $this->get("/@ana-pixel/trabalhos/{$publico->id}")->assertOk()->assertSee('Criaturas');
    $this->get('/@ana-pixel?categoria=Criaturas')->assertOk()->assertSee('Dragão');
    $this->get("/@ana-pixel/imagens/{$capa->id}")->assertOk()->assertHeader('Content-Type', 'image/png');
    // Imagem de trabalho privado ou que não está no portfólio: 404
    $this->get("/@ana-pixel/imagens/{$privada->id}")->assertNotFound();
    $this->get('/@ana-pixel/imagens/'.imagem($this->wsAna)->id)->assertNotFound();
});

it('portfólio não publicado ou endereço desconhecido responde 404', function () {
    perfil(['is_published' => false])->assertOk();
    $capa = imagem($this->wsAna);
    PortfolioItem::factory()->for($this->wsAna)->create(['cover_file_id' => $capa->id]);

    $this->app['auth']->forgetGuards();
    $this->flushHeaders()->get('/@ana-pixel')->assertNotFound();
    $this->get("/@ana-pixel/imagens/{$capa->id}")->assertNotFound();
    $this->get('/@ninguem')->assertNotFound();
});

it('ao apagar o arquivo, ele sai do portfólio', function () {
    $capa = imagem($this->wsAna);
    perfil(['avatar_file_id' => $capa->id])->assertOk();
    $item = PortfolioItem::factory()->for($this->wsAna)->create(['cover_file_id' => $capa->id]);

    $this->deleteJson("/api/v1/files/{$capa->id}")->assertNoContent();

    expect($item->refresh()->cover_file_id)->toBeNull()
        ->and(PortfolioProfile::first()->avatar_file_id)->toBeNull();
});

it('no Free o banner não sai na página pública e o rodapé mostra a marca', function () {
    $capa = imagem($this->wsAna);
    perfil(['banner_file_id' => $capa->id])->assertForbidden()->assertJsonPath('code', 'plan_feature');

    // Banner salvo no Pro continua guardado, mas some ao voltar para o Free
    planoPro($this->wsAna);
    perfil(['banner_file_id' => $capa->id])->assertOk();
    $html = $this->get('/@ana-pixel')->assertOk()->getContent();
    expect($html)->toContain('class="banner"')->not->toContain('Portfólio feito com');

    app(SubscriptionManager::class)->cancel($this->wsAna);
    $html = $this->get('/@ana-pixel')->assertOk()->getContent();
    expect($html)->not->toContain('class="banner"')->toContain('Portfólio feito com');
    $this->get("/@ana-pixel/imagens/{$capa->id}")->assertNotFound();
});
