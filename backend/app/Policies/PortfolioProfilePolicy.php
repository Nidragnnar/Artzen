<?php

namespace App\Policies;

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
        return $this->current->has();
    }

    public function view(User $user, PortfolioProfile $portfolioProfile): bool
    {
        return $this->owns($portfolioProfile);
    }

    public function update(User $user, PortfolioProfile $portfolioProfile): bool
    {
        return $this->owns($portfolioProfile);
    }

    public function delete(User $user, PortfolioProfile $portfolioProfile): bool
    {
        return $this->owns($portfolioProfile);
    }

    private function owns(PortfolioProfile $portfolioProfile): bool
    {
        return $this->current->has() && $portfolioProfile->workspace_id === $this->current->id();
    }
}
