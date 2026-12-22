<?php

use App\Models\StoredFile;
use App\Services\Files\Thumbnailer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Miniaturas WebP das imagens grandes (ADR 0019)

beforeEach(function () {
    Storage::fake('s3');
    [$this->ana, $this->wsAna] = artista('Ana');
    $this->actingAs($this->ana)->withHeader('X-Workspace-Id', $this->wsAna->id);
});

// PNG com ruído (não comprime): grande o bastante para ganhar miniatura
function pngGrande(int $w = 1200, int $h = 900): UploadedFile
{
    $img = imagecreatetruecolor($w, $h);
    mt_srand(7);
    for ($y = 0; $y < $h; $y += 2) {
        for ($x = 0; $x < $w; $x += 2) {
            imagefilledrectangle($img, $x, $y, $x + 1, $y + 1, mt_rand(0, 0xFFFFFF));
        }
    }
    ob_start();
    imagepng($img);

    return UploadedFile::fake()->createWithContent('ilustracao.png', (string) ob_get_clean());
}

it('gera miniatura WebP de até 640 px na fila, sem mexer no original', function () {
    $id = $this->post('/api/v1/files', ['file' => pngGrande()], ['Accept' => 'application/json'])
        ->assertCreated()->json('data.id');

    $file = StoredFile::query()->findOrFail($id);
    expect($file->thumb_path)->toEndWith('.thumb.webp');
    Storage::disk('s3')->assertExists([$file->path, $file->thumb_path]);

    [$w, $h, $type] = getimagesizefromstring(Storage::disk('s3')->get($file->thumb_path));
    expect([$w, $h, $type])->toBe([640, 480, IMAGETYPE_WEBP])
        ->and(Storage::disk('s3')->size($file->thumb_path))->toBeLessThan(Storage::disk('s3')->size($file->path));

    // Lista entrega o link da miniatura; o link entrega WebP
    $thumbUrl = $this->getJson("/api/v1/files/$id")->json('data.thumb_url');
    $this->get($thumbUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');
    // Download continua sendo o original
    $this->get($this->getJson("/api/v1/files/$id")->json('data.download_url'))->assertOk()
        ->assertHeader('Content-Type', 'application/octet-stream');

    // Excluir apaga os dois
    $this->deleteJson("/api/v1/files/$id")->assertNoContent();
    Storage::disk('s3')->assertMissing([$file->path, $file->thumb_path]);
});

it('imagem pequena e GIF ficam sem miniatura, e o link cai no original', function () {
    $pequena = StoredFile::factory()->for($this->wsAna)->create(['mime' => 'image/png', 'width' => 64, 'height' => 64, 'size_bytes' => 900]);
    $gif = StoredFile::factory()->for($this->wsAna)->create(['mime' => 'image/gif', 'width' => 1600, 'height' => 1200, 'size_bytes' => 3_000_000]);
    $t = app(Thumbnailer::class);
    expect($t->wanted($pequena))->toBeFalse()
        ->and($t->wanted($gif))->toBeFalse()
        ->and($t->make($gif))->toBeFalse();

    Storage::disk('s3')->put($pequena->path, 'conteudo');
    $this->get($this->getJson("/api/v1/files/{$pequena->id}")->json('data.thumb_url'))->assertOk()
        ->assertHeader('Content-Type', 'image/png');
});

it('comando gera as miniaturas que faltam', function () {
    $id = $this->post('/api/v1/files', ['file' => pngGrande()], ['Accept' => 'application/json'])->json('data.id');
    $file = StoredFile::query()->findOrFail($id);
    Storage::disk('s3')->delete($file->thumb_path);
    $file->forceFill(['thumb_path' => null])->save();

    $this->artisan('files:thumbnails')->expectsOutput('Miniaturas geradas: 1')->assertSuccessful();
    expect($file->fresh()->thumb_path)->not->toBeNull();
});
