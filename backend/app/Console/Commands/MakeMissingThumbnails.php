<?php

namespace App\Console\Commands;

use App\Models\StoredFile;
use App\Services\Files\Thumbnailer;
use Illuminate\Console\Command;
use Throwable;

// Gera as miniaturas das imagens enviadas antes do recurso existir
class MakeMissingThumbnails extends Command
{
    protected $signature = 'files:thumbnails';

    protected $description = 'Gera miniaturas das imagens grandes que ainda não têm';

    public function handle(Thumbnailer $thumbnailer): int
    {
        $made = 0;
        StoredFile::query()->withoutGlobalScopes()->whereNull('thumb_path')->orderBy('id')
            ->each(function (StoredFile $file) use ($thumbnailer, &$made) {
                try {
                    $made += $thumbnailer->make($file) ? 1 : 0;
                } catch (Throwable $e) {
                    $this->warn("{$file->id}: {$e->getMessage()}");
                }
            });
        $this->info("Miniaturas geradas: $made");

        return self::SUCCESS;
    }
}
