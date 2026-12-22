<?php

namespace App\Actions\Files;

use App\Jobs\MakeThumbnail;
use App\Models\Commission;
use App\Models\StoredFile;
use App\Services\Activity\ActivityLogger;
use App\Services\Billing\WorkspacePlan;
use App\Services\Files\FileInspector;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Guarda o arquivo no bucket privado com nome gerado (o nome original só fica no banco).
 */
class UploadFile
{
    public function __construct(
        private FileInspector $inspector,
        private SyncFileTags $tags,
        private ActivityLogger $activity,
        private CurrentWorkspace $current,
        private WorkspacePlan $plan,
    ) {}

    /**
     * @param  array{commission_id?: ?string, client_id?: ?string, tags?: list<string>}  $data
     */
    public function handle(UploadedFile $upload, array $data): StoredFile
    {
        $info = $this->inspector->inspect($upload);
        if ($info === null) {
            throw ValidationException::withMessages(['file' => __('O conteúdo do arquivo não corresponde a um formato aceito.')]);
        }

        // Antes de enviar ao armazenamento: não gasta espaço com o que vai ser recusado
        DB::transaction(fn () => $this->plan->check('storage_mb', (int) $upload->getSize()));

        $id = (string) Str::uuid7();
        $disk = config('files.disk');
        $path = "workspaces/{$this->current->id()}/files/$id.{$info['extension']}";

        if (! Storage::disk($disk)->putFileAs(dirname($path), $upload, basename($path))) {
            throw ValidationException::withMessages(['file' => __('Não foi possível guardar o arquivo. Tente de novo.')]);
        }

        try {
            return DB::transaction(function () use ($upload, $data, $info, $id, $disk, $path) {
                // De novo, com a trava: dois envios ao mesmo tempo não passam do limite
                $this->plan->check('storage_mb', (int) $upload->getSize());
                $commissionId = $data['commission_id'] ?? null;
                $file = new StoredFile([
                    'original_name' => mb_substr($upload->getClientOriginalName(), 0, 200),
                    'commission_id' => $commissionId,
                    // Arquivo da comissão fica também com o cliente dela
                    'client_id' => $commissionId ? Commission::query()->findOrFail($commissionId)->client_id : ($data['client_id'] ?? null),
                ]);
                $file->forceFill([
                    'id' => $id,
                    'uploaded_by' => request()->user()?->getAuthIdentifier(),
                    'disk' => $disk,
                    'path' => $path,
                    'mime' => $info['mime'],
                    'extension' => $info['extension'],
                    'size_bytes' => $upload->getSize(),
                    'checksum_sha256' => hash_file('sha256', $upload->getRealPath()),
                    'width' => $info['width'],
                    'height' => $info['height'],
                ])->save();

                $this->tags->handle($file, $data['tags'] ?? []);
                // Miniatura na fila, depois do commit (ADR 0019)
                MakeThumbnail::dispatch($file->id)->afterCommit();
                $this->activity->log('file.uploaded', $file, ['name' => $file->original_name, 'size' => $file->size_bytes, 'commission_id' => $file->commission_id]);

                return $file;
            });
        } catch (Throwable $e) {
            // Banco falhou: não deixa conteúdo órfão no bucket
            Storage::disk($disk)->delete($path);
            throw $e;
        }
    }
}
