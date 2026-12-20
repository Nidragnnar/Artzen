<?php

namespace App\Policies;

use App\Enums\WorkspacePermission;
use App\Models\StoredFile;
use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;

/**
 * Todo integrante do workspace gerencia os registros dele; nada de fora do workspace ativo.
 * O escopo global já impede achar registros de outro workspace; aqui é a segunda barreira.
 */
class StoredFilePolicy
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

    public function view(User $user, StoredFile $file): bool
    {
        return $this->owns($file);
    }

    public function update(User $user, StoredFile $file): bool
    {
        return $this->owns($file);
    }

    public function delete(User $user, StoredFile $file): bool
    {
        return $this->owns($file) && $this->current->can(WorkspacePermission::Delete);
    }

    private function owns(StoredFile $file): bool
    {
        return $this->current->has() && $file->workspace_id === $this->current->id();
    }
}
