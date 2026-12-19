<?php

namespace App\Actions\Files;

use App\Models\PortfolioItem;
use App\Models\StoredFile;
use App\Models\Tag;

/**
 * Troca as tags do arquivo (ou trabalho do portfólio) pelos nomes informados,
 * criando as que não existem no workspace.
 */
class SyncFileTags
{
    /**
     * @param  list<string>  $names
     */
    public function handle(StoredFile|PortfolioItem $file, array $names): void
    {
        $ids = [];
        foreach ($names as $name) {
            $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');
            $slug = Tag::slugFor($name);
            if ($slug === '') {
                continue;
            }
            $ids[] = Tag::query()->firstOrCreate(['slug' => $slug], ['name' => mb_substr($name, 0, 40)])->id;
        }

        $file->tags()->syncWithPivotValues(array_unique($ids), ['workspace_id' => $file->workspace_id]);
    }
}
