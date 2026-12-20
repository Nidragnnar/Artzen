<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;

/**
 * Financeiro só para quem tem a permissão "finance" (dono e administrador têm todas).
 * O escopo global já impede achar registros de outro workspace; aqui é a segunda barreira.
 */
class TransactionPolicy
{
    public function __construct(private CurrentWorkspace $current) {}

    public function viewAny(User $user): bool
    {
        return $this->current->has() && $this->current->can(WorkspacePermission::Finance);
    }

    public function create(User $user): bool
    {
        return $this->current->has() && $this->current->can(WorkspacePermission::Finance);
    }

    public function view(User $user, Transaction $transaction): bool
    {
        return $this->owns($transaction) && $this->current->can(WorkspacePermission::Finance);
    }

    public function update(User $user, Transaction $transaction): bool
    {
        return $this->owns($transaction) && $this->current->can(WorkspacePermission::Finance);
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $this->owns($transaction) && $this->current->can(WorkspacePermission::Finance) && $this->current->can(WorkspacePermission::Delete);
    }

    private function owns(Transaction $transaction): bool
    {
        return $this->current->has() && $transaction->workspace_id === $this->current->id();
    }
}
