<?php

namespace App\Actions\Portfolio;

use App\Actions\Files\SyncFileTags;
use App\Models\PortfolioItem;
use App\Services\Billing\WorkspacePlan;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Cria ou edita um trabalho do portfólio, com imagens extras em ordem e tags.
 */
class SavePortfolioItem
{
    public function __construct(private SyncFileTags $tags, private WorkspacePlan $plan) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?PortfolioItem $item = null): PortfolioItem
    {
        return DB::transaction(function () use ($data, $item) {
            if ($item === null) {
                $this->plan->check('portfolio_items');
            }
            $item ??= new PortfolioItem;
            $item->fill(Arr::except($data, ['image_ids', 'tags']));
            if (! $item->exists) {
                // Novo trabalho entra no fim da galeria
                $item->position = (int) PortfolioItem::query()->max('position') + 1;
            }
            $item->save();

            if (array_key_exists('image_ids', $data)) {
                $images = [];
                foreach (array_values($data['image_ids']) as $position => $id) {
                    $images[$id] = ['position' => $position, 'workspace_id' => $item->workspace_id];
                }
                $item->images()->sync($images);
            }
            if (array_key_exists('tags', $data)) {
                $this->tags->handle($item, $data['tags']);
            }

            return $item;
        });
    }

    /**
     * Nova ordem da galeria (ids na ordem desejada).
     *
     * @param  list<string>  $ids
     */
    public function reorder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            foreach ($ids as $position => $id) {
                PortfolioItem::query()->whereKey($id)->update(['position' => $position]);
            }
        });
    }
}
