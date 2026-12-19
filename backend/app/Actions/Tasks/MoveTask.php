<?php

namespace App\Actions\Tasks;

use App\Enums\TaskColumn;
use App\Models\Task;
use App\Services\Activity\ActivityLogger;
use App\Services\Tasks\TaskPositions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Move o cartão para uma coluna, entre dois vizinhos. Os vizinhos precisam estar na coluna de destino
 * (e, pelo escopo de workspace, no mesmo workspace). Coluna "done" marca a data de conclusão.
 */
class MoveTask
{
    public function __construct(private ActivityLogger $activity, private TaskPositions $positions) {}

    public function handle(Task $task, TaskColumn $column, ?string $afterId, ?string $beforeId): Task
    {
        return DB::transaction(function () use ($task, $column, $afterId, $beforeId) {
            $after = $this->neighbor($afterId, $column, $task, 'after_id');
            $before = $this->neighbor($beforeId, $column, $task, 'before_id');
            $from = $task->column;

            $task->position = $this->positions->between($column, $after, $before, $task);
            $task->column = $column;
            if ($column === TaskColumn::Done) {
                $task->completed_at ??= now();
            } else {
                $task->completed_at = null;
            }
            $task->save();

            if ($from !== $column) {
                $this->activity->log('task.moved', $task, ['title' => $task->title, 'from' => $from->value, 'to' => $column->value]);
            }

            return $task;
        });
    }

    private function neighbor(?string $id, TaskColumn $column, Task $moving, string $field): ?Task
    {
        if ($id === null || $id === $moving->getKey()) {
            return null;
        }

        return Task::query()->whereKey($id)->where('column', $column)->first()
            ?? throw ValidationException::withMessages([$field => __('O cartão vizinho não está nesta coluna. Recarregue o quadro.')]);
    }
}
