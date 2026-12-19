<?php

namespace App\Support\Workspace;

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

    public function set(Workspace $workspace, WorkspaceRole $role): void
    {
        $this->workspace = $workspace;
        $this->role = $role;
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
