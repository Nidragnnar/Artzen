<?php

namespace App\Enums;

// Permissões que o dono ou administrador libera para cada integrante
enum WorkspacePermission: string
{
    // Lançamentos, relatórios e valores recebidos
    case Finance = 'finance';
    // Editar o portfólio público
    case Portfolio = 'portfolio';
    // Excluir clientes, comissões, arquivos e lançamentos
    case Delete = 'delete';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $p) => $p->value, self::cases());
    }
}
