<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\Client;
use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;

/**
 * Todo integrante do workspace gerencia os registros dele; nada de fora do workspace ativo.
 * O escopo global já impede achar registros de outro workspace; aqui é a segunda barreira.
 */
class ClientPolicy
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

    public function view(User $user, Client $client): bool
    {
        return $this->owns($client);
    }

    public function update(User $user, Client $client): bool
    {
        return $this->owns($client);
    }

    public function delete(User $user, Client $client): bool
    {
        return $this->owns($client) && $this->current->can(WorkspacePermission::Delete);
    }

    private function owns(Client $client): bool
    {
        return $this->current->has() && $client->workspace_id === $this->current->id();
    }
}
