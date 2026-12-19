<?php

namespace App\Http\Resources;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Transaction
 */
class TransactionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'description' => $this->description,
            'amount' => ['amount' => $this->amount, 'currency' => $this->currency->value],
            'occurred_on' => $this->occurred_on->toDateString(),
            'category' => $this->category,
            'notes' => $this->notes,
            'commission_id' => $this->commission_id,
            'client_id' => $this->client_id,
            'commission' => $this->whenLoaded('commission', fn () => $this->commission === null ? null : [
                'id' => $this->commission->id,
                'title' => $this->commission->title,
            ]),
            'client' => $this->whenLoaded('client', fn () => $this->client === null ? null : [
                'id' => $this->client->id,
                'name' => $this->client->name,
            ]),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
