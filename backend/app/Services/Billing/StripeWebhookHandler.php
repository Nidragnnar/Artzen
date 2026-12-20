<?php

namespace App\Services\Billing;

use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Stripe\Event;

/**
 * Aplica os eventos do Stripe às assinaturas. O Stripe é a fonte da verdade do pagamento:
 * o estado da assinatura vem inteiro em cada evento, então reprocessar não estraga nada.
 */
class StripeWebhookHandler
{
    // Situações do Stripe em que o plano vale (past_due: o Stripe ainda está tentando cobrar)
    private const PAYING = ['active', 'trialing', 'past_due'];

    public function __construct(private SubscriptionManager $manager, private PlanCatalog $catalog) {}

    public function handle(Event $event): void
    {
        DB::transaction(function () use ($event) {
            // Mesmo evento reenviado: ignora
            $inserted = DB::table('stripe_events')->insertOrIgnore([
                'id' => $event->id,
                'type' => $event->type,
                'processed_at' => now(),
            ]);
            if ($inserted === 0) {
                return;
            }

            $object = $event->data->object;
            match ($event->type) {
                'checkout.session.completed' => $this->checkoutCompleted($object),
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted',
                'customer.subscription.paused',
                'customer.subscription.resumed' => $this->syncSubscription($object),
                default => null,
            };
        });
    }

    // Guarda o cliente do Stripe no workspace (a assinatura chega no evento customer.subscription.*)
    private function checkoutCompleted(object $session): void
    {
        if (($session->mode ?? null) !== 'subscription' || empty($session->customer)) {
            return;
        }
        $workspace = Workspace::query()->find($session->client_reference_id ?? ($session->metadata->workspace_id ?? null));
        if ($workspace !== null && $workspace->stripe_customer_id === null) {
            $workspace->forceFill(['stripe_customer_id' => $session->customer])->save();
        }
    }

    private function syncSubscription(object $sub): void
    {
        $workspace = $this->workspaceFor($sub);
        if ($workspace === null) {
            return;
        }

        $item = $sub->items->data[0] ?? null;
        $plan = $this->planForPrice($item?->price->id ?? null) ?? ($sub->metadata->plan ?? null);
        if ($plan === null || ! $this->catalog->exists($plan)) {
            return;
        }

        // Fim do período: na API atual fica no item da assinatura
        $end = $item->current_period_end ?? ($sub->current_period_end ?? null);
        $this->manager->syncStripe(
            $workspace,
            plan: $plan,
            ref: (string) $sub->id,
            paying: in_array($sub->status, self::PAYING, true),
            periodEnd: $end ? CarbonImmutable::createFromTimestamp((int) $end) : null,
            cancelAtPeriodEnd: (bool) ($sub->cancel_at_period_end ?? false) || ! empty($sub->cancel_at),
        );
    }

    private function workspaceFor(object $sub): ?Workspace
    {
        $id = $sub->metadata->workspace_id ?? null;
        $workspace = $id ? Workspace::query()->find($id) : null;
        $workspace ??= Workspace::query()->where('stripe_customer_id', $sub->customer)->first();

        // Primeiro evento pode chegar antes do checkout.session.completed
        if ($workspace !== null && $workspace->stripe_customer_id === null && is_string($sub->customer)) {
            $workspace->forceFill(['stripe_customer_id' => $sub->customer])->save();
        }

        return $workspace;
    }

    private function planForPrice(?string $priceId): ?string
    {
        if ($priceId === null) {
            return null;
        }
        foreach ($this->catalog->all() as $code => $plan) {
            if (($plan['stripe_price'] ?? null) === $priceId) {
                return $code;
            }
        }

        return null;
    }
}
