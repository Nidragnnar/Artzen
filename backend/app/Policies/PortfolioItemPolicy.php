<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\PortfolioItem;
use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;

/**
 * Todo integrante do workspace gerencia os registros dele; nada de fora do workspace ativo.
 * O escopo global já impede achar registros de outro workspace; aqui é a segunda barreira.
 */
class PortfolioItemPolicy
{
    public function __construct(private CurrentWorkspace $current) {}

    public function viewAny(User $user): bool
    {
        return $this->current->has();
    }

    public function create(User $user): bool
    {
        return $this->current->has() && $this->current->can(WorkspacePermission::Portfolio);
    }

    public function view(User $user, PortfolioItem $portfolioItem): bool
    {
        return $this->owns($portfolioItem);
    }

    public function update(User $user, PortfolioItem $portfolioItem): bool
    {
        return $this->owns($portfolioItem) && $this->current->can(WorkspacePermission::Portfolio);
    }

    public function delete(User $user, PortfolioItem $portfolioItem): bool
    {
        return $this->owns($portfolioItem) && $this->current->can(WorkspacePermission::Portfolio);
    }

    private function owns(PortfolioItem $portfolioItem): bool
    {
        return $this->current->has() && $portfolioItem->workspace_id === $this->current->id();
    }
}
