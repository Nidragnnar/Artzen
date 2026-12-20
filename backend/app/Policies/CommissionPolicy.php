<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\Commission;
use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;

/**
 * Todo integrante do workspace gerencia os registros dele; nada de fora do workspace ativo.
 * O escopo global já impede achar registros de outro workspace; aqui é a segunda barreira.
 */
class CommissionPolicy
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

    public function view(User $user, Commission $commission): bool
    {
        return $this->owns($commission);
    }

    public function update(User $user, Commission $commission): bool
    {
        return $this->owns($commission);
    }

    public function delete(User $user, Commission $commission): bool
    {
        return $this->owns($commission) && $this->current->can(WorkspacePermission::Delete);
    }

    private function owns(Commission $commission): bool
    {
        return $this->current->has() && $commission->workspace_id === $this->current->id();
    }
}
