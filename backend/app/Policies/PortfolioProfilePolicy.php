<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\PortfolioProfile;
use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;

/**
 * Todo integrante do workspace gerencia os registros dele; nada de fora do workspace ativo.
 * O escopo global já impede achar registros de outro workspace; aqui é a segunda barreira.
 */
class PortfolioProfilePolicy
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

    public function view(User $user, PortfolioProfile $portfolioProfile): bool
    {
        return $this->owns($portfolioProfile);
    }

    public function update(User $user, PortfolioProfile $portfolioProfile): bool
    {
        return $this->owns($portfolioProfile) && $this->current->can(WorkspacePermission::Portfolio);
    }

    public function delete(User $user, PortfolioProfile $portfolioProfile): bool
    {
        return $this->owns($portfolioProfile) && $this->current->can(WorkspacePermission::Portfolio);
    }

    private function owns(PortfolioProfile $portfolioProfile): bool
    {
        return $this->current->has() && $portfolioProfile->workspace_id === $this->current->id();
    }
}
