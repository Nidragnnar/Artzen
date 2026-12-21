<?php

namespace App\Services\Billing;

use App\Mail\PaymentFailedMail;
use App\Models\BillingIncident;
use App\Models\Subscription;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\Event;
use Throwable;

/**
 * Aplica os eventos do Stripe às assinaturas. O Stripe é a fonte da verdade do pagamento:
 * o estado da assinatura vem inteiro em cada evento, então reprocessar não estraga nada.
 */
class StripeWebhookHandler
{
    // Situações do Stripe em que o plano vale (past_due: o Stripe ainda está tentando cobrar)
    private const PAYING = ['active', 'trialing', 'past_due'];

    public function __construct(private SubscriptionManager $manager, private PlanCatalog $catalog, private StripeGateway $stripe) {}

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
                'invoice.payment_failed' => $this->invoicePaymentFailed($object),
                'invoice.paid' => $this->invoicePaid($object),
                'charge.dispute.created' => $this->incident('dispute', $object, (int) $event->created),
                'charge.refunded' => $this->incident('refund', $object, (int) $event->created),
                'radar.early_fraud_warning.created' => $this->incident('early_fraud_warning', $object, (int) $event->created),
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
            pastDue: $sub->status === 'past_due',
        );
    }

    private function workspaceFor(object $sub): ?Workspace
    {
        // Pelo cliente do Stripe primeiro; o metadata só vale se o cliente ainda não foi ligado ao estúdio
        $workspace = is_string($sub->customer) ? Workspace::query()->where('stripe_customer_id', $sub->customer)->first() : null;
        $id = $sub->metadata->workspace_id ?? null;
        $workspace ??= $id ? Workspace::query()->whereNull('stripe_customer_id')->find($id) : null;

        // Primeiro evento pode chegar antes do checkout.session.completed
        if ($workspace !== null && $workspace->stripe_customer_id === null && is_string($sub->customer)) {
            $workspace->forceFill(['stripe_customer_id' => $sub->customer])->save();
        }

        return $workspace;
    }

    // Cartão recusado na renovação: marca a assinatura e avisa o dono (uma vez por sequência de falhas)
    private function invoicePaymentFailed(object $invoice): void
    {
        $row = $this->subscriptionForInvoice($invoice);
        if ($row === null) {
            return;
        }
        $first = $row->payment_failed_at === null;
        $row->forceFill(['payment_failed_at' => $row->payment_failed_at ?? now()])->save();

        if ($first) {
            $workspace = Workspace::query()->with('owner')->find($row->workspace_id);
            $plan = $this->catalog->get($row->plan)['name'];
            DB::afterCommit(fn () => $this->mailOwner($workspace, $plan));
        }
    }

    private function invoicePaid(object $invoice): void
    {
        $this->subscriptionForInvoice($invoice)?->forceFill(['payment_failed_at' => null])->save();
    }

    // Fatura → assinatura do Stripe (na API atual fica em parent.subscription_details) → assinatura vigente do estúdio
    private function subscriptionForInvoice(object $invoice): ?Subscription
    {
        $ref = $invoice->parent->subscription_details->subscription ?? ($invoice->subscription ?? null);
        $ref = is_object($ref) ? ($ref->id ?? null) : $ref;
        if (! is_string($ref) || ! is_string($invoice->customer ?? null)) {
            return null;
        }
        $workspace = Workspace::query()->where('stripe_customer_id', $invoice->customer)->first();

        return $workspace === null ? null : Subscription::query()->withoutGlobalScope('workspace')
            ->where('workspace_id', $workspace->id)
            ->where('provider', 'stripe')
            ->where('provider_ref', $ref)
            ->whereIn('status', Subscription::CURRENT)
            ->first();
    }

    private function mailOwner(?Workspace $workspace, string $plan): void
    {
        if ($workspace?->owner === null) {
            return;
        }
        try {
            Mail::to($workspace->owner->email)->send(new PaymentFailedMail($workspace, $plan, rtrim((string) config('app.url'), '/').'/settings/plan'));
        } catch (Throwable $e) {
            Log::warning('Falha ao avisar pagamento recusado', ['workspace' => $workspace->id, 'erro' => $e->getMessage()]);
        }
    }

    /**
     * Contestação, reembolso ou alerta de fraude: registra para quem opera o Artzen agir no painel do Stripe.
     * Nada é cancelado sozinho: reembolso pode ser parcial ou de cortesia, e o alerta pode ser falso.
     */
    private function incident(string $type, object $object, int $created): void
    {
        // O reembolso já traz a cobrança; contestação e alerta trazem só o id dela
        $charge = $type === 'refund' ? $object : $object->charge;
        if (is_string($charge)) {
            $charge = $this->stripe->charge($charge);
        }

        $customer = is_string($charge->customer ?? null) ? $charge->customer : ($charge->customer->id ?? null);
        $amount = match ($type) {
            'dispute' => $object->amount ?? null,
            'refund' => $charge->amount_refunded ?? null,
            default => $charge->amount ?? null,
        };

        $incident = BillingIncident::query()->where('type', $type)->where('stripe_id', (string) $object->id)->first() ?? new BillingIncident;
        $incident->forceFill([
            'type' => $type,
            'stripe_id' => (string) $object->id,
            'workspace_id' => $customer ? Workspace::query()->where('stripe_customer_id', $customer)->value('id') : null,
            'charge_id' => $charge->id ?? null,
            'customer_id' => $customer,
            'amount' => $amount,
            'currency' => isset($charge->currency) ? strtoupper((string) $charge->currency) : null,
            'reason' => $object->reason ?? ($object->fraud_type ?? null),
            'occurred_at' => CarbonImmutable::createFromTimestamp($created),
        ])->save();

        Log::warning('Ocorrência do Stripe para revisar', ['tipo' => $type, 'id' => $object->id, 'workspace' => $incident->workspace_id]);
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
