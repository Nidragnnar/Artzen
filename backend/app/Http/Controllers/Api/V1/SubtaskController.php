<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\SubtaskRequest;
use App\Http\Resources\SubtaskResource;
use App\Models\Task;
use App\Models\TaskSubtask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

// Checklist da tarefa; quem pode editar a tarefa edita as subtarefas
class SubtaskController extends Controller
{
    /**
     * Adiciona uma subtarefa no fim da lista.
     */
    public function store(SubtaskRequest $request, Task $task): JsonResponse
    {
        Gate::authorize('update', $task);

        $subtask = $task->subtasks()->create([
            ...$request->validated(),
            'position' => (int) $task->subtasks()->max('position') + 1,
        ]);

        return (new SubtaskResource($subtask))->response()->setStatusCode(201);
    }

    /**
     * Renomeia ou marca/desmarca.
     */
    public function update(SubtaskRequest $request, Task $task, TaskSubtask $subtask): SubtaskResource
    {
        Gate::authorize('update', $task);

        $subtask->update($request->validated());

        return new SubtaskResource($subtask);
    }

    /**
     * Remove a subtarefa.
     */
    public function destroy(Task $task, TaskSubtask $subtask): Response
    {
        Gate::authorize('update', $task);

        $subtask->delete();

        return response()->noContent();
    }
}
