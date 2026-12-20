<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use App\Services\Billing\SubscriptionManager;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Ativação manual de plano (pagamento recebido fora do app, enquanto não há gateway).
 * Ex.: php artisan plans:set estudio-da-ana pro --months=1 --ref="pix 2026-12-20"
 */
class SetPlan extends Command
{
    protected $signature = 'plans:set
        {workspace : ID ou slug do workspace}
        {plan : pro, studio ou free (free encerra a assinatura)}
        {--months= : Duração em meses (sem a opção, vale até cancelar)}
        {--ref= : Referência do pagamento, para conferência}';

    protected $description = 'Ativa ou encerra manualmente o plano de um workspace';

    public function handle(SubscriptionManager $manager): int
    {
        $key = (string) $this->argument('workspace');
        $workspace = Workspace::query()->where('slug', $key)
            ->when(preg_match('/^[0-9a-f-]{36}$/i', $key) === 1, fn ($q) => $q->orWhere('id', $key))
            ->first();

        if ($workspace === null) {
            $this->error('Workspace não encontrado.');

            return self::FAILURE;
        }

        $plan = (string) $this->argument('plan');
        if ($plan === config('plans.default')) {
            $manager->cancel($workspace);
            $this->info("{$workspace->name}: assinatura encerrada, plano Free.");

            return self::SUCCESS;
        }

        if (! array_key_exists($plan, config('plans.plans'))) {
            $this->error("Plano desconhecido: $plan");

            return self::FAILURE;
        }

        $months = $this->option('months');
        $until = $months !== null ? CarbonImmutable::now()->addMonthsNoOverflow((int) $months) : null;
        $manager->activate($workspace, $plan, $until, 'manual', $this->option('ref'));

        $this->info("{$workspace->name}: plano $plan ativo".($until ? ' até '.$until->format('d/m/Y') : ' até cancelar').'.');

        return self::SUCCESS;
    }
}
