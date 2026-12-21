<?php

namespace App\Http\Resources;

use App\Enums\TaskColumn;
use App\Models\Task;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Task
 */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = app(CurrentWorkspace::class)->today();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'column' => $this->column->value,
            'position' => $this->position,
            'priority' => $this->priority->value,
            'due_date' => $this->due_date?->toDateString(),
            'is_overdue' => $this->due_date !== null && $this->column !== TaskColumn::Done && $this->due_date->toDateString() < $today,
            'completed_at' => $this->completed_at?->toIso8601ZuluString(),
            'commission' => $this->whenLoaded('commission', fn () => $this->commission ? [
                'id' => $this->commission->id,
                'title' => $this->commission->title,
                'status' => $this->commission->status->value,
                'client_name' => $this->commission->relationLoaded('client') ? $this->commission->client?->name : null,
            ] : null),
            'commission_id' => $this->commission_id,
            'assignee_id' => $this->assignee_id,
            'assignee' => $this->whenLoaded('assignee', fn () => $this->assignee ? ['id' => $this->assignee->id, 'name' => $this->assignee->name] : null),
            'subtasks_count' => $this->whenCounted('subtasks'),
            'subtasks_done_count' => $this->whenCounted('subtasks_done'),
            'subtasks' => SubtaskResource::collection($this->whenLoaded('subtasks')),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
