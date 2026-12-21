<?php

namespace App\Services\Billing;

use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Activity\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Inicia, ativa e encerra assinaturas. Sem gateway na primeira versão:
 * teste grátis pelo app e ativação manual pelo comando plans:set.
 * Um provedor de cobrança futuro (ex.: Stripe) chama activate() e cancel() pelo webhook.
 */
class SubscriptionManager
{
    public function __construct(
        private PlanCatalog $catalog,
        private WorkspacePlan $plans,
        private ActivityLogger $activity,
    ) {}

    public function startTrial(Workspace $workspace, ?User $by): Subscription
    {
        return DB::transaction(function () use ($workspace, $by) {
            DB::table('workspaces')->where('id', $workspace->id)->lockForUpdate()->first();
            if (! $this->plans->trialAvailable($workspace)) {
                throw ValidationException::withMessages(['plan' => __('plans.trial_unavailable')]);
            }

            $plan = (string) config('plans.trial_plan');
            $now = CarbonImmutable::now();

            return $this->create($workspace, $plan, 'trialing', 'trial', null, $now, $now->addDays((int) config('plans.trial_days')), $by, 0);
        });
    }

    /**
     * Assinatura paga: encerra a vigente e abre a nova. Sem fim = até cancelar.
     */
    public function activate(Workspace $workspace, string $plan, ?CarbonImmutable $until, string $provider = 'manual', ?string $ref = null, ?User $by = null): Subscription
    {
        if (! $this->catalog->exists($plan) || $plan === $this->catalog->default()) {
            throw new \InvalidArgumentException("Plano inválido para assinatura: $plan");
        }

        return DB::transaction(function () use ($workspace, $plan, $until, $provider, $ref, $by) {
            DB::table('workspaces')->where('id', $workspace->id)->lockForUpdate()->first();
            $this->endCurrent($workspace, 'canceled');

            return $this->create($workspace, $plan, 'active', $provider, $ref, CarbonImmutable::now(), $until, $by);
        });
    }

    /**
     * Estado vindo do Stripe (webhook). Atualiza a assinatura daquele id ou abre uma nova.
     */
    public function syncStripe(Workspace $workspace, string $plan, string $ref, bool $paying, ?CarbonImmutable $periodEnd, bool $cancelAtPeriodEnd, bool $pastDue = false): void
    {
        DB::transaction(function () use ($workspace, $plan, $ref, $paying, $periodEnd, $cancelAtPeriodEnd, $pastDue) {
            DB::table('workspaces')->where('id', $workspace->id)->lockForUpdate()->first();
            $row = Subscription::query()->withoutGlobalScope('workspace')
                ->where('workspace_id', $workspace->id)
                ->where('provider', 'stripe')
                ->where('provider_ref', $ref)
                ->whereIn('status', Subscription::CURRENT)
                ->first();

            if (! $paying) {
                // Cancelada ou sem pagamento: volta ao Free na hora (dados ficam)
                if ($row !== null) {
                    $row->forceFill(['status' => 'canceled', 'ended_at' => now()])->save();
                    $this->activity->log('plan.canceled', $row, ['plan' => $row->plan]);
                }

                return;
            }

            if ($row === null) {
                $row = $this->activate($workspace, $plan, $periodEnd, 'stripe', $ref);
            } elseif ($row->plan !== $plan) {
                // Troca de plano pelo portal do Stripe
                $row->forceFill(['plan' => $plan, 'price_amount' => $this->catalog->get($plan)['price']['amount']]);
                $this->activity->log('plan.activated', $row, ['plan' => $plan, 'until' => $periodEnd?->toIso8601ZuluString()]);
            }

            $row->forceFill([
                'current_period_end' => $periodEnd,
                'cancel_at_period_end' => $cancelAtPeriodEnd,
                // Em atraso: guarda desde quando; voltou a pagar: limpa
                'payment_failed_at' => $pastDue ? ($row->payment_failed_at ?? now()) : null,
            ])->save();
        });
    }

    /**
     * Cancela a vigente: o workspace volta ao plano padrão na hora (dados ficam).
     * Assinatura do Stripe se cancela no portal do Stripe (senão ele continuaria cobrando).
     */
    public function cancel(Workspace $workspace, ?User $by = null): void
    {
        DB::transaction(function () use ($workspace) {
            DB::table('workspaces')->where('id', $workspace->id)->lockForUpdate()->first();
            if ($this->plans->subscription($workspace)?->provider === 'stripe') {
                throw ValidationException::withMessages(['plan' => __('plans.manage_in_stripe')]);
            }
            if (! $this->endCurrent($workspace, 'canceled')) {
                throw ValidationException::withMessages(['plan' => __('plans.nothing_to_cancel')]);
            }
        });
    }

    private function endCurrent(Workspace $workspace, string $status): bool
    {
        $current = $this->plans->subscription($workspace);
        if ($current === null) {
            return false;
        }

        $current->forceFill(['status' => $status, 'ended_at' => now()])->save();
        $this->activity->log('plan.canceled', $current, ['plan' => $current->plan]);

        return true;
    }

    private function create(Workspace $workspace, string $plan, string $status, string $provider, ?string $ref, CarbonImmutable $start, ?CarbonImmutable $end, ?User $by, ?int $price = null): Subscription
    {
        $catalog = $this->catalog->get($plan);
        $subscription = new Subscription;
        $subscription->forceFill([
            'workspace_id' => $workspace->id,
            'plan' => $plan,
            'status' => $status,
            'provider' => $provider,
            'provider_ref' => $ref,
            // Preço da época, para histórico; teste grátis não cobra
            'price_amount' => $price ?? $catalog['price']['amount'],
            'currency' => $catalog['price']['currency'],
            'started_at' => $start,
            'current_period_end' => $end,
            'created_by' => $by?->id,
        ])->save();

        $this->activity->log($status === 'trialing' ? 'plan.trial_started' : 'plan.activated', $subscription, [
            'plan' => $plan,
            'until' => $end?->toIso8601ZuluString(),
        ]);

        return $subscription;
    }
}
