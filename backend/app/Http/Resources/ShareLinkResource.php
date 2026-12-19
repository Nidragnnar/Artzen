<?php

namespace App\Http\Resources;

use App\Models\CommissionShareLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * O token nunca sai daqui: só aparece na resposta de criação.
 *
 * @mixin CommissionShareLink
 */
class ShareLinkResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'active' => $this->isActive(),
            'expires_at' => $this->expires_at?->toIso8601ZuluString(),
            'revoked_at' => $this->revoked_at?->toIso8601ZuluString(),
            'last_accessed_at' => $this->last_accessed_at?->toIso8601ZuluString(),
            'access_count' => $this->access_count,
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
