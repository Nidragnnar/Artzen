<?php

namespace App\Actions\Files;

use App\Models\Commission;
use App\Models\PortfolioItem;
use App\Models\PortfolioProfile;
use App\Models\StoredFile;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateFile
{
    public function __construct(private SyncFileTags $tags, private ActivityLogger $activity) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(StoredFile $file, array $data): StoredFile
    {
        return DB::transaction(function () use ($file, $data) {
            $file->fill(Arr::except($data, 'tags'));
            if ($file->isDirty('commission_id') && $file->commission_id) {
                $file->client_id = Commission::query()->findOrFail($file->commission_id)->client_id;
            }
            $file->save();

            if (array_key_exists('tags', $data)) {
                $this->tags->handle($file, $data['tags']);
            }
            if ($file->wasChanged()) {
                $this->activity->log('file.updated', $file, ['name' => $file->original_name, 'changes' => $this->activity->changes($file)]);
            }

            return $file;
        });
    }

    /**
     * Exclui de verdade o conteúdo do bucket; o registro fica como excluído para o histórico.
     */
    public function delete(StoredFile $file): void
    {
        DB::transaction(function () use ($file) {
            $file->tags()->detach();
            // Some do portfólio também (o registro fica, mas o conteúdo sai do bucket)
            PortfolioProfile::query()->where('avatar_file_id', $file->id)->update(['avatar_file_id' => null]);
            PortfolioProfile::query()->where('banner_file_id', $file->id)->update(['banner_file_id' => null]);
            PortfolioItem::query()->where('cover_file_id', $file->id)->update(['cover_file_id' => null]);
            DB::table('portfolio_item_files')->where('file_id', $file->id)->delete();
            $file->delete();
            $this->activity->log('file.deleted', $file, ['name' => $file->original_name]);
        });
        Storage::disk($file->disk)->delete(array_filter([$file->path, $file->thumb_path]));
    }
}
