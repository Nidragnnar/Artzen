<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

class DeleteTask
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(Task $task): void
    {
        DB::transaction(function () use ($task) {
            $task->delete();
            $this->activity->log('task.deleted', $task, ['title' => $task->title]);
        });
    }
}
