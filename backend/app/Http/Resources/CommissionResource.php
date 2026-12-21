<?php

namespace App\Http\Resources;

use App\Enums\CommissionStatus;
use App\Enums\PaymentStatus;
use App\Enums\WorkspacePermission;
use App\Models\Commission;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Commission
 */
class CommissionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = app(CurrentWorkspace::class)->today();

        return [
            'id' => $this->id,
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'name' => $this->client->name,
                'is_deleted' => $this->client->deleted_at !== null,
            ]),
            'client_id' => $this->client_id,
            'assignee_id' => $this->assignee_id,
            'assignee' => $this->whenLoaded('assignee', fn () => $this->assignee ? ['id' => $this->assignee->id, 'name' => $this->assignee->name] : null),
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'price' => ['amount' => $this->price_amount, 'currency' => $this->currency->value],
            'due_date' => $this->due_date?->toDateString(),
            'priority' => $this->priority->value,
            'status' => $this->status->value,
            // Próximos status possíveis (a interface só oferece estes)
            'allowed_transitions' => $this->archived_at === null
                ? array_map(fn (CommissionStatus $s) => $s->value, $this->status->transitions())
                : [],
            'can_archive' => $this->status->canBeArchived(),
            'internal_notes' => $this->internal_notes,
            'delivery_info' => $this->delivery_info,
            'references' => $this->references,
            'is_overdue' => $this->isOverdue($today),
            'progress_percent' => $this->when(array_key_exists('progress_percent', $this->getAttributes()), fn () => $this->getAttribute('progress_percent') === null ? null : (int) $this->getAttribute('progress_percent')),
            // Situação de pagamento só para quem vê o financeiro
            'payment' => $this->when(array_key_exists('paid_amount', $this->getAttributes()) && app(CurrentWorkspace::class)->can(WorkspacePermission::Finance), fn () => $this->payment()),
            'tasks_count' => $this->whenCounted('tasks'),
            'tasks_done_count' => $this->whenCounted('tasks_done'),
            'status_changed_at' => $this->status_changed_at?->toIso8601ZuluString(),
            'archived_at' => $this->archived_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }

    /**
     * Recebido, a receber registrado, quanto falta e situação. Pagamento não mexe no status de trabalho.
     *
     * @return array{paid: int, pending: int, remaining: int, status: ?string}
     */
    private function payment(): array
    {
        $paid = (int) $this->getAttribute('paid_amount');

        return [
            'paid' => $paid,
            'pending' => (int) $this->getAttribute('pending_amount'),
            'remaining' => max($this->price_amount - $paid, 0),
            'status' => PaymentStatus::for($this->price_amount, $paid)?->value,
        ];
    }
}
