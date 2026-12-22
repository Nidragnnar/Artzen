<?php

namespace App\Console\Commands;

use App\Mail\BackupFailedMail;
use App\Services\Backups\DatabaseBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Number;
use Throwable;

// Cópia do banco agora (o agendador roda todo dia) ou lista das cópias guardadas. ADR 0020
class BackupDatabase extends Command
{
    protected $signature = 'artzen:backup
        {--list : Só lista as cópias guardadas}
        {--testar : Restaura a cópia mais recente num banco temporário e confere (não mexe no banco do app)}';

    protected $description = 'Faz uma cópia do banco no bucket de backups e apaga as mais velhas que o prazo';

    public function handle(DatabaseBackup $backups): int
    {
        if ($this->option('list')) {
            $rows = $backups->list()->map(fn (array $b) => [
                $b['name'], Number::fileSize($b['bytes'], 1), $b['at']->toDateTimeString(),
            ]);
            $this->table(['Cópia', 'Tamanho', 'Data (UTC)'], $rows->all());

            return self::SUCCESS;
        }

        if ($this->option('testar')) {
            return $this->verify($backups);
        }

        try {
            $made = $backups->create();
            $pruned = $backups->prune((int) config('backups.keep_days'));
        } catch (Throwable $e) {
            return $this->reportFailure('Cópia do banco falhou', $e);
        }

        $this->components->info("Cópia criada: {$made['name']} (".Number::fileSize($made['bytes'], 1)."). Antigas removidas: $pruned.");

        return self::SUCCESS;
    }

    private function verify(DatabaseBackup $backups): int
    {
        try {
            $r = $backups->verifyLatest();
        } catch (Throwable $e) {
            return $this->reportFailure('Teste da cópia do banco falhou', $e);
        }

        $this->components->info("Cópia {$r['name']} restaurada num banco de teste: {$r['users']} contas e {$r['workspaces']} estúdios. Banco de teste apagado.");

        return self::SUCCESS;
    }

    private function reportFailure(string $what, Throwable $e): int
    {
        Log::error($what, ['erro' => $e->getMessage()]);
        $this->components->error("$what: ".$e->getMessage());

        $to = config('backups.alert_email');
        if (is_string($to) && $to !== '') {
            Mail::to($to)->send(new BackupFailedMail("$what: ".$e->getMessage()));
        }

        return self::FAILURE;
    }
}
