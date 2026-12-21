<?php

namespace App\Console\Commands;

use App\Models\BillingIncident;
use Illuminate\Console\Command;

/**
 * Lista contestações, reembolsos e alertas de fraude recebidos do Stripe, para conferir no painel dele.
 * Ex.: php artisan billing:incidents --days=30
 */
class BillingIncidents extends Command
{
    protected $signature = 'billing:incidents {--days=30 : Quantos dias para trás}';

    protected $description = 'Lista contestações, reembolsos e alertas de fraude vindos do Stripe';

    private const TYPES = ['dispute' => 'Contestação', 'refund' => 'Reembolso', 'early_fraud_warning' => 'Alerta de fraude'];

    public function handle(): int
    {
        $rows = BillingIncident::query()->with('workspace:id,name,slug')
            ->where('occurred_at', '>=', now()->subDays(max(1, (int) $this->option('days'))))
            ->orderByDesc('occurred_at')
            ->get();

        if ($rows->isEmpty()) {
            $this->info('Nenhuma ocorrência no período.');

            return self::SUCCESS;
        }

        $this->table(['Quando', 'Tipo', 'Estúdio', 'Valor', 'Motivo', 'Cobrança'], $rows->map(fn (BillingIncident $i) => [
            $i->occurred_at->format('d/m/Y H:i'),
            self::TYPES[$i->type] ?? $i->type,
            $i->workspace ? "{$i->workspace->name} ({$i->workspace->slug})" : '—',
            $i->amount !== null ? number_format($i->amount / 100, 2, ',', '.').' '.$i->currency : '—',
            $i->reason ?? '—',
            $i->charge_id ?? '—',
        ])->all());

        return self::SUCCESS;
    }
}
