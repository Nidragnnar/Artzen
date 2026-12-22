<?php

namespace App\Jobs;

use App\Models\StoredFile;
use App\Services\Files\Thumbnailer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

// Gera a miniatura logo depois do envio; até lá, as telas usam o original
class MakeThumbnail implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(public string $fileId) {}

    public function handle(Thumbnailer $thumbnailer): void
    {
        $file = StoredFile::query()->withoutGlobalScopes()->find($this->fileId);
        // Apagado enquanto esperava na fila
        if ($file === null || $file->thumb_path !== null) {
            return;
        }
        $thumbnailer->make($file);
    }
}
