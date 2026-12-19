<?php

namespace App\Http\Resources;

use App\Models\CommissionUpdate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CommissionUpdate
 */
class CommissionUpdateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'body' => $this->body,
            'progress_percent' => $this->progress_percent,
            'from_status' => $this->from_status?->value,
            'to_status' => $this->to_status?->value,
            'visible_to_client' => $this->visible_to_client,
            'author' => $this->whenLoaded('author', fn () => $this->author ? ['id' => $this->author->id, 'name' => $this->author->name] : null),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
