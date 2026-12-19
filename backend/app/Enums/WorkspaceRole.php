<?php

namespace App\Enums;

enum WorkspaceRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';

    // Dono e administrador podem alterar as configurações do workspace
    public function canManageWorkspace(): bool
    {
        return $this === self::Owner || $this === self::Admin;
    }
}
