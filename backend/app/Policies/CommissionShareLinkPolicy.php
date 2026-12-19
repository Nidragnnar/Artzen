<?php

namespace App\Policies;

use App\Models\CommissionShareLink;
use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;

/**
 * Todo integrante do workspace gerencia os registros dele; nada de fora do workspace ativo.
 * O escopo global já impede achar registros de outro workspace; aqui é a segunda barreira.
 */
class CommissionShareLinkPolicy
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

    public function view(User $user, CommissionShareLink $commissionShareLink): bool
    {
        return $this->owns($commissionShareLink);
    }

    public function update(User $user, CommissionShareLink $commissionShareLink): bool
    {
        return $this->owns($commissionShareLink);
    }

    public function delete(User $user, CommissionShareLink $commissionShareLink): bool
    {
        return $this->owns($commissionShareLink);
    }

    private function owns(CommissionShareLink $commissionShareLink): bool
    {
        return $this->current->has() && $commissionShareLink->workspace_id === $this->current->id();
    }
}
