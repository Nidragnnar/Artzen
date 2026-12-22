<?php

namespace App\Http\Resources;

use App\Models\StoredFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * Links de conteúdo são assinados e expiram (nenhuma URL pública permanente).
 *
 * @mixin StoredFile
 */
class StoredFileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $expires = now()->addMinutes((int) config('files.link_minutes'));

        return [
            'id' => $this->id,
            'name' => $this->original_name,
            'extension' => $this->extension,
            'mime' => $this->mime,
            'size' => $this->size_bytes,
            'width' => $this->width,
            'height' => $this->height,
            'is_image' => $this->isImage(),
            'commission_id' => $this->commission_id,
            'client_id' => $this->client_id,
            'client_visible' => $this->client_visible,
            'commission' => $this->whenLoaded('commission', fn () => $this->commission === null ? null : ['id' => $this->commission->id, 'title' => $this->commission->title]),
            'client' => $this->whenLoaded('client', fn () => $this->client === null ? null : ['id' => $this->client->id, 'name' => $this->client->name]),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->pluck('name')->all()),
            'uploaded_by' => $this->whenLoaded('uploader', fn () => $this->uploader?->name),
            'preview_url' => $this->isImage() ? URL::temporarySignedRoute('files.content', $expires, ['file' => $this->id], absolute: false) : null,
            // Miniatura para listas (ADR 0019); o servidor cai no original se ainda não existir
            'thumb_url' => $this->isImage() ? URL::temporarySignedRoute('files.content', $expires, ['file' => $this->id, 'thumb' => 1], absolute: false) : null,
            'download_url' => URL::temporarySignedRoute('files.content', $expires, ['file' => $this->id, 'download' => 1], absolute: false),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
