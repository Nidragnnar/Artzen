<?php

namespace App\Console\Commands;

use App\Models\DataExport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

// Apaga os ZIPs de exportação vencidos (retenção curta: ADR 0014)
class PruneDataExports extends Command
{
    protected $signature = 'account:prune-exports';

    protected $description = 'Apaga exportações de dados vencidas e as que travaram';

    public function handle(): int
    {
        $count = 0;
        DataExport::query()
            ->where(fn ($q) => $q->where('expires_at', '<', now())
                // Pedido que nunca terminou (fila parada) ou falhou: sai depois de um dia
                ->orWhere(fn ($q) => $q->whereIn('status', ['pending', 'failed'])->where('created_at', '<', now()->subDay())))
            ->each(function (DataExport $export) use (&$count) {
                if ($export->disk !== null && $export->path !== null) {
                    try {
                        Storage::disk($export->disk)->delete($export->path);
                    } catch (Throwable $e) {
                        $this->warn("Não apagou {$export->path}: {$e->getMessage()}");

                        return;
                    }
                }
                $export->delete();
                $count++;
            });

        $this->info("Exportações apagadas: $count");

        return self::SUCCESS;
    }
}
