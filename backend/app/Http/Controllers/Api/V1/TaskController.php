<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Tasks\CreateTask;
use App\Actions\Tasks\DeleteTask;
use App\Actions\Tasks\MoveTask;
use App\Actions\Tasks\UpdateTask;
use App\Enums\Priority;
use App\Enums\TaskColumn;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\MoveTaskRequest;
use App\Http\Requests\Tasks\TaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Support\Assignee;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    // O quadro carrega tudo de uma vez; acima disso, filtre
    private const MAX_TASKS = 1000;

    /**
     * Tarefas da Work Queue na ordem do quadro (coluna, posição), com filtros.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Task::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'column' => ['nullable', Rule::enum(TaskColumn::class)],
            'commission_id' => ['nullable', 'uuid'],
            'priority' => ['nullable', Rule::enum(Priority::class)],
            'due_from' => ['nullable', 'date_format:Y-m-d'],
            'due_to' => ['nullable', 'date_format:Y-m-d'],
            // me = comigo, none = sem responsável, ou o ID de alguém da equipe
            'assignee' => ['nullable', 'string', 'regex:/^(me|none|[0-9a-f-]{36})$/i'],
        ]);

        $columnOrder = implode(',', array_map(fn (TaskColumn $c) => "'$c->value'", TaskColumn::cases()));

        $tasks = $this->withListData(Task::query())
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where('title', 'ilike', Search::like($term)))
            ->when($filters['column'] ?? null, fn (Builder $q, string $c) => $q->where('column', $c))
            ->when($filters['commission_id'] ?? null, fn (Builder $q, string $id) => $q->where('commission_id', $id))
            ->when($filters['priority'] ?? null, fn (Builder $q, string $p) => $q->where('priority', $p))
            ->when($filters['due_from'] ?? null, fn (Builder $q, string $d) => $q->where('due_date', '>=', $d))
            ->when($filters['due_to'] ?? null, fn (Builder $q, string $d) => $q->where('due_date', '<=', $d))
            ->when($filters['assignee'] ?? null, fn (Builder $q, string $a) => Assignee::filter($q, $a, $request))
            ->orderByRaw("array_position(ARRAY[$columnOrder]::varchar[], \"column\"::varchar)")
            ->orderBy('position')
            ->limit(self::MAX_TASKS)
            ->get();

        return TaskResource::collection($tasks);
    }

    /**
     * Cria uma tarefa no fim da coluna (padrão: backlog).
     */
    public function store(TaskRequest $request, CreateTask $create): JsonResponse
    {
        Gate::authorize('create', Task::class);

        $task = $create->handle($request->validated());

        return (new TaskResource($this->reload($task)))->response()->setStatusCode(201);
    }

    /**
     * Detalhes da tarefa com subtarefas.
     */
    public function show(Task $task): TaskResource
    {
        Gate::authorize('view', $task);

        return new TaskResource($this->reload($task));
    }

    /**
     * Edita título, descrição, prioridade, prazo ou comissão.
     */
    public function update(TaskRequest $request, Task $task, UpdateTask $update): TaskResource
    {
        Gate::authorize('update', $task);

        $update->handle($task, $request->validated());

        return new TaskResource($this->reload($task));
    }

    /**
     * Move o cartão para outra coluna e/ou posição.
     */
    public function move(MoveTaskRequest $request, Task $task, MoveTask $move): TaskResource
    {
        Gate::authorize('update', $task);

        $move->handle(
            $task,
            TaskColumn::from($request->string('column')->toString()),
            $request->input('after_id'),
            $request->input('before_id'),
        );

        return new TaskResource($this->reload($task));
    }

    /**
     * Exclui a tarefa (exclusão lógica).
     */
    public function destroy(Task $task, DeleteTask $delete): Response
    {
        Gate::authorize('delete', $task);

        $delete->handle($task);

        return response()->noContent();
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    private function withListData(Builder $query): Builder
    {
        return $query
            ->with(['commission.client', 'assignee'])
            ->withCount(['subtasks', 'subtasks as subtasks_done_count' => fn (Builder $q) => $q->where('is_done', true)]);
    }

    private function reload(Task $task): Task
    {
        return $this->withListData(Task::query())->with('subtasks')->whereKey($task->id)->firstOrFail();
    }
}
