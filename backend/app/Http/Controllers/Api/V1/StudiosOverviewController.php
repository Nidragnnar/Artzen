<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CommissionStatus;
use App\Enums\TaskColumn;
use App\Enums\WorkspacePermission;
use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\WorkspacePlan;
use App\Services\Finance\FinanceReport;
use App\Support\Workspace\CurrentWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Visão consolidada (ADR 0016): todos os estúdios de que a pessoa participa, lado a lado.
 * Cada estúdio é lido com o mesmo escopo e as mesmas permissões que teria se estivesse ativo:
 * o estúdio atual troca a cada volta, nunca há consulta sem filtro de estúdio.
 */
class StudiosOverviewController extends Controller
{
    // Prazos até daqui a 14 dias (e os atrasados)
    private const DAYS_AHEAD = 14;

    private const MAX_DEADLINES = 40;

    public function __invoke(Request $request, CurrentWorkspace $current, FinanceReport $finance, WorkspacePlan $plans): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $mine = $request->boolean('mine');

        $studios = [];
        $deadlines = [];
        $received = [];

        foreach ($user->workspaces()->orderBy('workspaces.name')->get() as $workspace) {
            /** @var Workspace $workspace */
            $current->set($workspace, $workspace->membership->role, $workspace->membership->permissions ?? []);
            $today = $current->today();
            $limit = CarbonImmutable::parse($today)->addDays(self::DAYS_AHEAD)->toDateString();
            $canFinance = $current->can(WorkspacePermission::Finance);
            $ref = ['id' => $workspace->id, 'name' => $workspace->name];

            $commissions = fn () => Commission::query()->whereNull('archived_at');
            $openTasks = fn () => Task::query()->whereNot('column', TaskColumn::Done);

            // Recebido no mês (só para quem vê o financeiro deste estúdio)
            $month = null;
            if ($canFinance) {
                $start = CarbonImmutable::parse($today)->startOfMonth();
                $month = [];
                foreach ($finance->summary($start->toDateString(), $start->endOfMonth()->toDateString()) as $currency => $totals) {
                    $month[$currency] = $totals['income_paid'];
                    $received[$currency] = ($received[$currency] ?? 0) + $totals['income_paid'];
                }
            }

            $studios[] = $ref + [
                'role' => $workspace->membership->role->value,
                'plan' => $plans->code($workspace),
                'members' => $workspace->members()->count(),
                'active_commissions' => $commissions()->active()->count(),
                'overdue_commissions' => $commissions()->overdue($today)->count(),
                'open_tasks' => $openTasks()->count(),
                'overdue_tasks' => $openTasks()->where('due_date', '<', $today)->count(),
                'my_commissions' => $commissions()->active()->where('assignee_id', $user->id)->count(),
                'my_tasks' => $openTasks()->where('assignee_id', $user->id)->count(),
                'received_month' => $month,
            ];

            // Prazos: comissões em andamento e tarefas abertas, deste estúdio
            $dueCommissions = $commissions()
                ->with(['client', 'assignee'])
                ->whereIn('status', CommissionStatus::activeValues())
                ->whereNot('status', CommissionStatus::Completed)
                ->whereNotNull('due_date')
                ->where('due_date', '<=', $limit)
                ->when($mine, fn ($q) => $q->where('assignee_id', $user->id))
                ->orderBy('due_date')
                ->limit(self::MAX_DEADLINES)
                ->get();
            foreach ($dueCommissions as $c) {
                $deadlines[] = [
                    'type' => 'commission',
                    'id' => $c->id,
                    'title' => $c->title,
                    'due_date' => $c->due_date?->toDateString(),
                    'is_overdue' => $c->due_date !== null && $c->due_date->toDateString() < $today,
                    'status' => $c->status->value,
                    'client_name' => $c->client?->name,
                    'assignee' => $c->assignee ? ['id' => $c->assignee->id, 'name' => $c->assignee->name] : null,
                    'workspace' => $ref,
                ];
            }

            $dueTasks = $openTasks()
                ->with('assignee')
                ->whereNotNull('due_date')
                ->where('due_date', '<=', $limit)
                ->when($mine, fn ($q) => $q->where('assignee_id', $user->id))
                ->orderBy('due_date')
                ->limit(self::MAX_DEADLINES)
                ->get();
            foreach ($dueTasks as $t) {
                $deadlines[] = [
                    'type' => 'task',
                    'id' => $t->id,
                    'title' => $t->title,
                    'due_date' => $t->due_date?->toDateString(),
                    'is_overdue' => $t->due_date !== null && $t->due_date->toDateString() < $today,
                    'column' => $t->column->value,
                    'assignee' => $t->assignee ? ['id' => $t->assignee->id, 'name' => $t->assignee->name] : null,
                    'workspace' => $ref,
                ];
            }
        }

        usort($deadlines, fn (array $a, array $b) => [$a['due_date'], $a['title']] <=> [$b['due_date'], $b['title']]);
        ksort($received);

        return response()->json(['data' => [
            'studios' => $studios,
            'totals' => [
                'active_commissions' => array_sum(array_column($studios, 'active_commissions')),
                'overdue_commissions' => array_sum(array_column($studios, 'overdue_commissions')),
                'open_tasks' => array_sum(array_column($studios, 'open_tasks')),
                'my_tasks' => array_sum(array_column($studios, 'my_tasks')),
                // Soma por moeda só dos estúdios em que a pessoa vê o financeiro (sem conversão)
                'received_month' => (object) $received,
            ],
            'deadlines' => array_slice($deadlines, 0, self::MAX_DEADLINES),
            'days_ahead' => self::DAYS_AHEAD,
        ]]);
    }
}
