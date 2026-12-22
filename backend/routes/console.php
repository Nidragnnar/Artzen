<?php

use Illuminate\Support\Facades\Schedule;

// Comandos agendados e de console ficam aqui.

// LGPD: ZIPs de exportação vencidos saem do armazenamento (ADR 0014)
Schedule::command('account:prune-exports')->hourly();

// Cópia diária do banco para o bucket de backups (ADR 0020); desligada no desenvolvimento
if (config('backups.enabled')) {
    Schedule::command('artzen:backup')->dailyAt((string) config('backups.time'))->withoutOverlapping();
    // Todo dia 1º: prova que a cópia mais recente volta (banco temporário; avisa por e-mail se falhar)
    Schedule::command('artzen:backup --testar')->monthlyOn(1, '05:00')->withoutOverlapping();
}
