<?php

namespace App\Actions\Tasks;

use App\Enums\TaskColumn;
use App\Models\Task;
use App\Services\Activity\ActivityLogger;
use App\Services\Tasks\TaskPositions;
use App\Services\Team\AssignmentNotifier;
use Illuminate\Support\Facades\DB;

class CreateTask
{
    public function __construct(private ActivityLogger $activity, private TaskPositions $positions, private AssignmentNotifier $assignments) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Task
    {
        return DB::transaction(function () use ($data) {
            $column = TaskColumn::from($data['column'] ?? TaskColumn::Backlog->value);

            $task = new Task(collect($data)->except('column')->all());
            $task->column = $column;
            // Entra no fim da coluna
            $task->position = $this->positions->end($column);
            $task->completed_at = $column === TaskColumn::Done ? now() : null;
            $task->save();

            $this->activity->log('task.created', $task, ['title' => $task->title, 'column' => $column->value]);
            $this->assignments->notify($task);

            return $task;
        });
    }
}
