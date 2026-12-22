<?php

// Cópias de segurança do banco (ADR 0020): pg_dump diário enviado a outro bucket
return [
    'enabled' => (bool) env('BACKUP_ENABLED', false),
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),
    'time' => env('BACKUP_TIME', '03:30'),
    // Recebe um aviso quando a cópia falha (vazio: só fica no log)
    'alert_email' => env('BACKUP_ALERT_EMAIL'),
    'disk' => 'backups',
    'folder' => 'banco',
];
