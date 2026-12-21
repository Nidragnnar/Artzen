<?php

// Conta do usuário: exportação e exclusão de dados (LGPD, ADR 0014)
return [
    'exports' => [
        'disk' => env('ACCOUNT_EXPORTS_DISK', env('FILES_DISK', 's3')),
        // Por quantos dias o ZIP fica disponível para baixar
        'days' => (int) env('ACCOUNT_EXPORT_DAYS', 7),
        // Intervalo mínimo entre dois pedidos de exportação
        'cooldown_minutes' => (int) env('ACCOUNT_EXPORT_COOLDOWN', 60),
    ],
];
