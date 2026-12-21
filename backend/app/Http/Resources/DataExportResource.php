<?php

namespace App\Http\Resources;

use App\Models\DataExport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DataExport
 */
class DataExportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Pronta mas vencida aparece como expirada
        $status = $this->status === 'ready' && ! $this->downloadable() ? 'expired' : $this->status;

        return [
            'id' => $this->id,
            'status' => $status,
            'size_bytes' => $this->size_bytes,
            'created_at' => $this->created_at->toIso8601ZuluString(),
            'completed_at' => $this->completed_at?->toIso8601ZuluString(),
            'expires_at' => $this->expires_at?->toIso8601ZuluString(),
        ];
    }
}
