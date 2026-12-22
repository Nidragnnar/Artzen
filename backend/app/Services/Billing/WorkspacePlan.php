<?php

namespace App\Services\Billing;

use App\Exceptions\PlanLimitException;
use App\Models\Client;
use App\Models\Commission;
use App\Models\PortfolioItem;
use App\Models\StoredFile;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Services\Activity\ActivityLogger;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Support\Facades\DB;

/**
 * Plano em vigor do workspace, uso atual e verificação de limites.
 * A expiração é verificada na leitura (não depende de tarefa agendada).
 */
class WorkspacePlan
{
    public function __construct(private PlanCatalog $catalog) {}

    public function subscription(Workspace $workspace): ?Subscription
    {
        $current = Subscription::query()
            ->withoutGlobalScope('workspace')
            ->where('workspace_id', $workspace->id)
            ->whereIn('status', Subscription::CURRENT)
            ->first();

        if ($current && ! $current->isCurrent()) {
            // Período acabou: volta ao plano padrão, dados ficam
            $current->forceFill(['status' => 'expired', 'ended_at' => $current->current_period_end])->save();
            app(ActivityLogger::class)->log('plan.expired', $current, ['plan' => $current->plan]);

            return null;
        }

        return $current;
    }

    public function code(Workspace $workspace): string
    {
        $plan = $this->subscription($workspace)?->plan;

        return $plan !== null && $this->catalog->exists($plan) ? $plan : $this->catalog->default();
    }

    public function has(Workspace $workspace, string $feature): bool
    {
        return $this->catalog->has($this->code($workspace), $feature);
    }

    public function requireFeature(Workspace $workspace, string $feature): void
    {
        if (! $this->has($workspace, $feature)) {
            throw PlanLimitException::feature($feature);
        }
    }

    /**
     * Garante espaço para mais $adding unidades do limite (storage_mb conta em bytes).
     */
    public function ensure(Workspace $workspace, string $key, int $adding = 1): void
    {
        $limit = $this->catalog->limit($this->code($workspace), $key);
        if ($limit === null) {
            return;
        }

        // Dentro de transação: trava o workspace para dois pedidos simultâneos não passarem do limite
        DB::table('workspaces')->where('id', $workspace->id)->lockForUpdate()->first();
        $used = $this->used($workspace, $key);
        $max = $key === 'storage_mb' ? $limit * 1024 * 1024 : $limit;
        if ($used + $adding > $max) {
            throw PlanLimitException::limit($key, $limit);
        }
    }

    /**
     * A pessoa pode criar mais um estúdio? Ele nasce no Free, e no Free cada pessoa tem só
     * :free_owned_workspaces estúdio próprio; teste grátis não conta como plano pago (ADR 0019).
     */
    public function ensureCanCreateWorkspace(User $user): void
    {
        // Trava a pessoa: dois pedidos ao mesmo tempo não criam dois estúdios
        DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
        $owned = Workspace::query()->where('owner_id', $user->id)->get();

        $max = (int) config('plans.max_owned_workspaces');
        if ($owned->count() >= $max) {
            throw PlanLimitException::limit('owned_workspaces', $max);
        }

        $free = $owned->filter(function (Workspace $workspace) {
            $subscription = $this->subscription($workspace);

            return $subscription === null || $subscription->provider === 'trial';
        })->count();
        $freeLimit = (int) config('plans.free_owned_workspaces');
        if ($free + 1 > $freeLimit) {
            throw PlanLimitException::limit('workspaces', $freeLimit);
        }
    }

    // Atalhos para o workspace ativo (usados pelas Actions)
    public function check(string $key, int $adding = 1): void
    {
        $this->ensure(app(CurrentWorkspace::class)->workspace(), $key, $adding);
    }

    public function requireCurrent(string $feature): void
    {
        $this->requireFeature(app(CurrentWorkspace::class)->workspace(), $feature);
    }

    /**
     * @return array<string, int>
     */
    public function usage(Workspace $workspace): array
    {
        return [
            'active_commissions' => $this->used($workspace, 'active_commissions'),
            'clients' => $this->used($workspace, 'clients'),
            'storage_mb' => $this->used($workspace, 'storage_mb'),
            'portfolio_items' => $this->used($workspace, 'portfolio_items'),
            'members' => $this->used($workspace, 'members'),
        ];
    }

    public function trialAvailable(Workspace $workspace): bool
    {
        return (int) config('plans.trial_days') > 0
            && $this->code($workspace) === $this->catalog->default()
            && ! Subscription::query()->withoutGlobalScope('workspace')
                ->where('workspace_id', $workspace->id)
                ->where('provider', 'trial')
                ->exists();
    }

    // Uso em unidades do limite; armazenamento em bytes
    private function used(Workspace $workspace, string $key): int
    {
        $ws = fn ($query) => $query->withoutGlobalScope('workspace')->where('workspace_id', $workspace->id);

        return match ($key) {
            'active_commissions' => $ws(Commission::query())->active()->whereNull('archived_at')->count(),
            'clients' => $ws(Client::query())->count(),
            'storage_mb' => (int) $ws(StoredFile::query())->sum('size_bytes'),
            'portfolio_items' => $ws(PortfolioItem::query())->count(),
            // Convites em aberto reservam a vaga
            'members' => $workspace->members()->count() + WorkspaceInvitation::query()
                ->where('workspace_id', $workspace->id)
                ->whereNull('accepted_at')->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->count(),
            default => 0,
        };
    }
}
