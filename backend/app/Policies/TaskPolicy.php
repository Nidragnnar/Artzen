<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;

/**
 * Todo integrante do workspace gerencia os registros dele; nada de fora do workspace ativo.
 * O escopo global já impede achar registros de outro workspace; aqui é a segunda barreira.
 */
class TaskPolicy
{
    public function __construct(private CurrentWorkspace $current) {}

    public function viewAny(User $user): bool
    {
        return $this->current->has();
    }

    public function create(User $user): bool
    {
        return $this->current->has();
    }

    public function view(User $user, Task $task): bool
    {
        return $this->owns($task);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->owns($task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->owns($task);
    }

    private function owns(Task $task): bool
    {
        return $this->current->has() && $task->workspace_id === $this->current->id();
    }
}
