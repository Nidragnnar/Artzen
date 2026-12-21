<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Billing\PlanCatalog;
use App\Services\Billing\PlanHighlights;
use App\Services\Billing\StripeGateway;
use App\Services\Billing\SubscriptionManager;
use App\Services\Billing\WorkspacePlan;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;

/**
 * Planos e assinatura do workspace ativo. Sem pagamento online na primeira versão (ADR 0011).
 */
class BillingController extends Controller
{
    /**
     * Catálogo público de planos (também usado pela página inicial).
     */
    public function plans(PlanCatalog $catalog): JsonResponse
    {
        return response()->json(['data' => $catalog->toArray()]);
    }

    /**
     * Plano em vigor, uso atual e opções de troca.
     */
    public function show(CurrentWorkspace $current, WorkspacePlan $plans, PlanCatalog $catalog, StripeGateway $stripe): JsonResponse
    {
        $workspace = $current->workspace();
        $code = $plans->code($workspace);
        $subscription = $plans->subscription($workspace);

        return response()->json(['data' => [
            'plan' => ['code' => $code, ...$catalog->get($code), 'highlights' => PlanHighlights::for($catalog->get($code))],
            'subscription' => $subscription ? [
                'id' => $subscription->id,
                'plan' => $subscription->plan,
                'status' => $subscription->status,
                'provider' => $subscription->provider,
                'started_at' => $subscription->started_at->toIso8601ZuluString(),
                'current_period_end' => $subscription->current_period_end?->toIso8601ZuluString(),
                'cancel_at_period_end' => $subscription->cancel_at_period_end,
                // Cartão recusado: o Stripe ainda tenta cobrar e o plano segue valendo por enquanto
                'payment_failed' => $subscription->payment_failed_at !== null,
            ] : null,
            // Pagamento online: planos que dá para assinar com cartão e se há portal para gerenciar
            'stripe' => [
                'plans' => $stripe->enabled() ? $this->payablePlans($catalog) : [],
                'portal' => $stripe->enabled() && $workspace->stripe_customer_id !== null,
            ],
            'usage' => $plans->usage($workspace),
            'trial' => [
                'available' => $plans->trialAvailable($workspace),
                'days' => (int) config('plans.trial_days'),
                'plan' => config('plans.trial_plan'),
            ],
            'contact' => config('plans.contact'),
            'can_manage' => Gate::allows('update', $workspace),
        ]]);
    }

    /**
     * Inicia o teste grátis do Pro (uma vez por workspace; dono ou administrador).
     */
    public function trial(Request $request, CurrentWorkspace $current, SubscriptionManager $manager): JsonResponse
    {
        $workspace = $current->workspace();
        Gate::authorize('update', $workspace);

        /** @var User $user */
        $user = $request->user();
        $manager->startTrial($workspace, $user);

        return response()->json(status: 204);
    }

    /**
     * Encerra a assinatura vigente: volta ao Free na hora, sem apagar dados.
     */
    public function cancel(Request $request, CurrentWorkspace $current, SubscriptionManager $manager): JsonResponse
    {
        $workspace = $current->workspace();
        Gate::authorize('update', $workspace);

        /** @var User $user */
        $user = $request->user();
        $manager->cancel($workspace, $user);

        return response()->json(status: 204);
    }

    /**
     * Abre o pagamento do Stripe para assinar um plano (dono ou administrador).
     */
    public function checkout(Request $request, CurrentWorkspace $current, WorkspacePlan $plans, PlanCatalog $catalog, StripeGateway $stripe): JsonResponse
    {
        $workspace = $current->workspace();
        Gate::authorize('update', $workspace);

        $payable = $stripe->enabled() ? $this->payablePlans($catalog) : [];
        $data = $request->validate(['plan' => ['required', 'string', Rule::in($payable)]]);

        // Já paga pelo Stripe: troca e cancelamento ficam no portal
        if ($plans->subscription($workspace)?->provider === 'stripe') {
            throw ValidationException::withMessages(['plan' => __('plans.already_subscribed')]);
        }

        /** @var User $user */
        $user = $request->user();
        $plan = $data['plan'];
        try {
            $url = $stripe->checkoutUrl($workspace, $plan, (string) $catalog->get($plan)['stripe_price'], $user, $this->returnUrl());
        } catch (ApiErrorException $e) {
            $this->stripeFailed($e);
        }

        return response()->json(['data' => ['url' => $url]]);
    }

    /**
     * Portal do Stripe: cartão, recibos, troca de plano e cancelamento (dono ou administrador).
     */
    public function portal(CurrentWorkspace $current, StripeGateway $stripe): JsonResponse
    {
        $workspace = $current->workspace();
        Gate::authorize('update', $workspace);

        if (! $stripe->enabled() || $workspace->stripe_customer_id === null) {
            throw ValidationException::withMessages(['plan' => __('plans.stripe_unavailable')]);
        }

        try {
            $url = $stripe->portalUrl($workspace->stripe_customer_id, $this->returnUrl());
        } catch (ApiErrorException $e) {
            $this->stripeFailed($e);
        }

        return response()->json(['data' => ['url' => $url]]);
    }

    /**
     * Planos disponíveis com preço cadastrado no Stripe.
     *
     * @return list<string>
     */
    private function payablePlans(PlanCatalog $catalog): array
    {
        return array_keys(array_filter(
            $catalog->all(),
            fn (array $plan) => $plan['available'] && filled($plan['stripe_price'] ?? null),
        ));
    }

    // Stripe recusou ou está fora do ar: registra o motivo e responde com mensagem clara
    private function stripeFailed(ApiErrorException $e): never
    {
        Log::warning('Stripe recusou a chamada', ['erro' => $e->getMessage(), 'codigo' => $e->getStripeCode()]);

        throw new HttpResponseException(response()->json([
            'message' => __('plans.stripe_unavailable'),
            'code' => 'payment_unavailable',
        ], 503));
    }

    private function returnUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/settings/plan';
    }
}
