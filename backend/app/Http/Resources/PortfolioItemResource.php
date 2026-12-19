<?php

namespace App\Http\Resources;

use App\Models\PortfolioItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PortfolioItem
 */
class PortfolioItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'is_featured' => $this->is_featured,
            'is_public' => $this->is_public,
            'position' => $this->position,
            'cover_file_id' => $this->cover_file_id,
            'cover' => $this->whenLoaded('cover', fn () => $this->cover ? new StoredFileResource($this->cover) : null),
            'images' => StoredFileResource::collection($this->whenLoaded('images')),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->pluck('name')->all()),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
