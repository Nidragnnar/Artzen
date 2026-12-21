<?php

use Illuminate\Support\Facades\Schedule;

// Comandos agendados e de console ficam aqui.

// LGPD: ZIPs de exportação vencidos saem do armazenamento (ADR 0014)
Schedule::command('account:prune-exports')->hourly();
