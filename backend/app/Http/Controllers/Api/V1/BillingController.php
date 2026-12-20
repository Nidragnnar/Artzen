<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Billing\PlanCatalog;
use App\Services\Billing\PlanHighlights;
use App\Services\Billing\SubscriptionManager;
use App\Services\Billing\WorkspacePlan;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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
    public function show(CurrentWorkspace $current, WorkspacePlan $plans, PlanCatalog $catalog): JsonResponse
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
            ] : null,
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
}
