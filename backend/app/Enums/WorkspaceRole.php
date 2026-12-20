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

    // Dono e administrador têm todas as permissões; integrante só as liberadas
    public function hasAllPermissions(): bool
    {
        return $this->canManageWorkspace();
    }
}
