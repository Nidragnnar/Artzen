<?php

namespace App\Support\Workspace;

use App\Enums\WorkspacePermission;
use App\Enums\WorkspaceRole;
use App\Models\Workspace;
use LogicException;

/**
 * Workspace ativo da requisição, definido pelo middleware ResolveWorkspace.
 * Registrado como "scoped": um por requisição/job.
 */
class CurrentWorkspace
{
    private ?Workspace $workspace = null;

    private ?WorkspaceRole $role = null;

    /** @var list<string> */
    private array $permissions = [];

    /**
     * @param  list<string>  $permissions
     */
    public function set(Workspace $workspace, WorkspaceRole $role, array $permissions = []): void
    {
        $this->workspace = $workspace;
        $this->role = $role;
        $this->permissions = $permissions;
    }

    // Permissão do usuário no workspace ativo (dono e administrador têm todas)
    public function can(WorkspacePermission $permission): bool
    {
        if ($this->role === null) {
            return false;
        }

        return $this->role->hasAllPermissions() || in_array($permission->value, $this->permissions, true);
    }

    /**
     * Permissões efetivas (para a interface esconder o que não pode usar).
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        return array_values(array_filter(WorkspacePermission::values(), fn (string $p) => $this->can(WorkspacePermission::from($p))));
    }

    public function has(): bool
    {
        return $this->workspace !== null;
    }

    public function workspace(): Workspace
    {
        return $this->workspace ?? throw new LogicException('Nenhum workspace resolvido nesta requisição.');
    }

    public function id(): string
    {
        return $this->workspace()->getKey();
    }

    public function role(): WorkspaceRole
    {
        return $this->role ?? throw new LogicException('Nenhum workspace resolvido nesta requisição.');
    }

    // Data de hoje no fuso do workspace (prazos são datas, não instantes: docs/00, 2.14)
    public function today(): string
    {
        return now($this->workspace()->timezone)->toDateString();
    }
}
