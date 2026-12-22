<?php

namespace App\Console\Commands;

use App\Services\Backups\DatabaseBackup;
use Illuminate\Console\Command;
use Throwable;

// Volta o banco para uma cópia guardada. Apaga o que existe hoje. ADR 0020
class RestoreDatabase extends Command
{
    protected $signature = 'artzen:restore {copia? : Nome do arquivo (sem ele, mostra a lista para escolher)} {--force : Não pede confirmação}';

    protected $description = 'Restaura o banco a partir de uma cópia do bucket de backups';

    public function handle(DatabaseBackup $backups): int
    {
        $name = $this->argument('copia');

        if (! is_string($name) || $name === '') {
            $names = $backups->list()->pluck('name')->all();
            if ($names === []) {
                $this->components->error('Nenhuma cópia encontrada.');

                return self::FAILURE;
            }
            $name = (string) $this->choice('Qual cópia restaurar?', $names, 0);
        }

        if (! $this->option('force')
            && ! $this->confirm("Isso APAGA os dados atuais do banco e põe no lugar os da cópia $name. Continuar?")) {
            $this->components->info('Nada foi alterado.');

            return self::SUCCESS;
        }

        try {
            $backups->restore($name);
        } catch (Throwable $e) {
            $this->components->error('Restauração falhou: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Banco restaurado a partir de $name.");

        return self::SUCCESS;
    }
}
