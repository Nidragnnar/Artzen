<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

class UpdateTask
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Task $task, array $data): Task
    {
        return DB::transaction(function () use ($task, $data) {
            $task->update($data);
            if ($task->wasChanged()) {
                $this->activity->log('task.updated', $task, ['title' => $task->title, 'changes' => $this->activity->changes($task)]);
            }

            return $task;
        });
    }
}
