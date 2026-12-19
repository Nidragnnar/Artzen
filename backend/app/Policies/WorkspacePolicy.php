<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        return $workspace->roleOf($user) !== null;
    }

    // Só dono e administrador alteram as configurações
    public function update(User $user, Workspace $workspace): bool
    {
        return $workspace->roleOf($user)?->canManageWorkspace() ?? false;
    }
}
