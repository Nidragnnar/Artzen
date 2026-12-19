<?php

namespace App\Http\Resources;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Client
 */
class ClientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'username' => $this->username,
            'contact_platform' => $this->contact_platform?->value,
            'phone' => $this->phone,
            'notes' => $this->notes,
            'commissions_count' => $this->whenCounted('commissions'),
            'active_commissions_count' => $this->whenCounted('activeCommissions'),
            'is_deleted' => $this->deleted_at !== null,
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
