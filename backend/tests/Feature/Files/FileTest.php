<?php

use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Commission;
use App\Models\StoredFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// PNG 1x1 de verdade
const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

beforeEach(function () {
    Storage::fake('s3');
    [$this->ana, $this->wsAna] = artista('Ana');
    [$this->bruno, $this->wsBruno] = artista('Bruno');
    $this->cliente = Client::factory()->for($this->wsAna)->create(['name' => 'Carla']);
    $this->comissao = Commission::factory()->for($this->wsAna)->create(['client_id' => $this->cliente->id]);
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->wsAna->id);
});

function png(string $nome = 'sprite.png'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($nome, base64_decode(PNG_1X1));
}

function enviar(UploadedFile $arquivo, array $dados = [])
{
    return test()->post('/api/v1/files', ['file' => $arquivo, ...$dados], ['Accept' => 'application/json']);
}

it('envia imagem para o bucket privado com nome gerado e lê dimensões', function () {
    $resposta = enviar(png(), ['commission_id' => $this->comissao->id, 'tags' => ['Final', 'sprite ']])
        ->assertCreated()
        ->assertJsonPath('data.name', 'sprite.png')
        ->assertJsonPath('data.mime', 'image/png')
        ->assertJsonPath('data.width', 1)
        ->assertJsonPath('data.is_image', true)
        ->assertJsonPath('data.client.name', 'Carla')
        ->assertJsonPath('data.tags', ['Final', 'sprite']);

    $file = StoredFile::findOrFail($resposta->json('data.id'));
    expect($file->path)->toStartWith("workspaces/{$this->wsAna->id}/files/")
        ->and($file->path)->not->toContain('sprite')
        ->and($file->checksum_sha256)->toBe(hash('sha256', base64_decode(PNG_1X1)));
    Storage::disk('s3')->assertExists($file->path);
    expect(ActivityLog::where('event', 'file.uploaded')->where('client_id', $this->cliente->id)->exists())->toBeTrue();
});

it('recusa arquivo cujo conteúdo não bate com a extensão', function () {
    $falso = UploadedFile::fake()->createWithContent('virus.png', "MZ\x90\x00 executável disfarçado");

    enviar($falso)->assertUnprocessable()->assertJsonValidationErrors('file');
    expect(Storage::disk('s3')->allFiles())->toBe([]);
});

it('recusa extensão não autorizada e arquivo acima do limite', function () {
    enviar(UploadedFile::fake()->createWithContent('script.php', '<?php echo 1;'))
        ->assertUnprocessable()->assertJsonValidationErrors('file');

    config(['files.max_upload_mb' => 1]);
    enviar(UploadedFile::fake()->create('grande.png', 2048))
        ->assertUnprocessable()->assertJsonValidationErrors('file');
});

it('aceita PSD pela assinatura, sem prévia no navegador', function () {
    enviar(UploadedFile::fake()->createWithContent('arte.psd', '8BPS'.str_repeat("\x00", 40)))
        ->assertCreated()
        ->assertJsonPath('data.mime', 'image/vnd.adobe.photoshop')
        ->assertJsonPath('data.is_image', false)
        ->assertJsonPath('data.preview_url', null);
});

it('entrega o conteúdo só por link assinado e para quem é do workspace', function () {
    $dados = enviar(png())->json('data');

    $this->get($dados['preview_url'])->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($this->get($dados['download_url'])->headers->get('Content-Disposition'))->toContain('attachment');

    // Sem assinatura ou com assinatura adulterada
    $this->get("/api/v1/files/{$dados['id']}/content")->assertForbidden();
    $this->get($dados['preview_url'].'x')->assertForbidden();

    // Link válido nas mãos de outra conta não abre
    $this->actingAs($this->bruno)->get($dados['preview_url'])->assertNotFound();
});

it('link expira', function () {
    $url = enviar(png())->json('data.preview_url');

    $this->travel(config('files.link_minutes') + 1)->minutes();
    $this->get($url)->assertForbidden();
});

it('organiza: renomeia, liga à comissão e troca tags', function () {
    $id = enviar(png())->json('data.id');

    $this->patchJson("/api/v1/files/$id", ['original_name' => 'final.png', 'commission_id' => $this->comissao->id, 'tags' => ['entrega']])
        ->assertOk()
        ->assertJsonPath('data.name', 'final.png')
        ->assertJsonPath('data.client_id', $this->cliente->id)
        ->assertJsonPath('data.tags', ['entrega']);

    $this->patchJson("/api/v1/files/$id", ['original_name' => '../../etc/passwd'])->assertUnprocessable();
});

it('busca e filtra por comissão, tipo e tag', function () {
    enviar(png('cavaleiro.png'), ['commission_id' => $this->comissao->id, 'tags' => ['wip']]);
    enviar(png('mago.png'));
    enviar(UploadedFile::fake()->createWithContent('pacote.zip', "PK\x03\x04resto"));

    $this->getJson('/api/v1/files')->assertJsonCount(3, 'data')->assertJsonPath('usage.files', 3);
    $this->getJson('/api/v1/files?q=mago')->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/files?commission_id={$this->comissao->id}")->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/files?kind=other')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'pacote.zip');
    $this->getJson('/api/v1/files?tag=WIP')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'cavaleiro.png');
    $this->getJson('/api/v1/files/tags')->assertJsonPath('data', ['wip']);
});

it('exclui e apaga o conteúdo do bucket', function () {
    $id = enviar(png())->json('data.id');
    $path = StoredFile::findOrFail($id)->path;

    $this->deleteJson("/api/v1/files/$id")->assertNoContent();

    Storage::disk('s3')->assertMissing($path);
    $this->getJson("/api/v1/files/$id")->assertNotFound();
});

describe('isolamento entre workspaces', function () {
    it('não lista, abre, edita nem exclui arquivo de outro workspace', function () {
        $deBruno = StoredFile::factory()->for($this->wsBruno)->create();

        $this->getJson('/api/v1/files')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/files/{$deBruno->id}")->assertNotFound();
        $this->patchJson("/api/v1/files/{$deBruno->id}", ['original_name' => 'x.png'])->assertNotFound();
        $this->deleteJson("/api/v1/files/{$deBruno->id}")->assertNotFound();
    });

    it('não liga arquivo a comissão de outro workspace', function () {
        $comissaoBruno = Commission::factory()->for($this->wsBruno)->create();

        enviar(png(), ['commission_id' => $comissaoBruno->id])->assertUnprocessable()->assertJsonValidationErrors('commission_id');
    });
});

it('link aberto sem sessão responde 401, não erro interno', function () {
    $url = enviar(png())->json('data.preview_url');

    $this->app['auth']->forgetGuards();
    $this->flushHeaders()->get($url, ['Accept' => 'text/html'])->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
    $this->get('/api/v1/clients', ['Accept' => 'text/html'])->assertUnauthorized();
});
