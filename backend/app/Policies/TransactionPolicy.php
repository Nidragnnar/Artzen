<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;

/**
 * Todo integrante do workspace gerencia os registros dele; nada de fora do workspace ativo.
 * O escopo global já impede achar registros de outro workspace; aqui é a segunda barreira.
 */
class TransactionPolicy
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

    public function view(User $user, Transaction $transaction): bool
    {
        return $this->owns($transaction);
    }

    public function update(User $user, Transaction $transaction): bool
    {
        return $this->owns($transaction);
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $this->owns($transaction);
    }

    private function owns(Transaction $transaction): bool
    {
        return $this->current->has() && $transaction->workspace_id === $this->current->id();
    }
}
