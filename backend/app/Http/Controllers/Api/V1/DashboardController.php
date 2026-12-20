<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CommissionStatus;
use App\Enums\TaskColumn;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Enums\WorkspacePermission;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Http\Resources\ClientResource;
use App\Http\Resources\CommissionResource;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Task;
use App\Models\Transaction;
use App\Services\Finance\FinanceReport;
use App\Support\Workspace\CurrentWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

/**
 * Indicadores da Visão geral, sempre calculados do banco (nada fictício).
 * Totais em dinheiro ficam separados por moeda (sem conversão).
 */
class DashboardController extends Controller
{
    public function __invoke(CurrentWorkspace $current, FinanceReport $finance): JsonResponse
    {
        $today = $current->today();
        $timezone = $current->workspace()->timezone;
        $monthStart = CarbonImmutable::parse($today)->startOfMonth();
        $inTwoWeeks = now($current->workspace()->timezone)->addDays(14)->toDateString();
        $notArchived = fn () => Commission::query()->whereNull('archived_at');
        $canFinance = $current->can(WorkspacePermission::Finance);

        // Quantidade por status (comissões não arquivadas)
        $byStatus = $notArchived()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $upcoming = $notArchived()
            ->with('client')
            ->whereIn('status', CommissionStatus::activeValues())
            ->whereNot('status', CommissionStatus::Completed)
            ->whereBetween('due_date', [$today, $inTwoWeeks])
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        return response()->json(['data' => [
            'today' => $today,
            'active_commissions' => $notArchived()->active()->count(),
            'new_inquiries' => $notArchived()->where('status', CommissionStatus::Inquiry)->count(),
            'overdue_commissions' => $notArchived()->overdue($today)->count(),
            'overdue_tasks' => Task::query()->whereNot('column', TaskColumn::Done)->where('due_date', '<', $today)->count(),
            'open_tasks' => Task::query()->whereNot('column', TaskColumn::Done)->count(),
            'clients_count' => Client::query()->count(),
            'status_counts' => collect(CommissionStatus::cases())
                ->mapWithKeys(fn (CommissionStatus $s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)]),
            'upcoming_deadlines' => CommissionResource::collection($upcoming),
            'recent_clients' => ClientResource::collection(Client::query()->latest()->orderByDesc('id')->limit(5)->get()),
            // Financeiro do mês corrente e quanto falta receber (null para quem não vê o financeiro)
            'finance_month' => $canFinance ? (object) $finance->summary($monthStart->toDateString(), $monthStart->endOfMonth()->toDateString()) : null,
            'receivable' => $canFinance ? (object) $finance->receivable() : null,
            'monthly' => $this->monthly($monthStart->subMonths(5), $timezone, $canFinance),
            'recent_activity' => ActivityLogResource::collection(ActivityLog::query()->with('actor')->latest()->orderByDesc('id')->limit(10)->get()),
        ]]);
    }

    /**
     * Últimos 6 meses: receita recebida por moeda, comissões criadas e tarefas concluídas.
     *
     * @return list<array{month: string, income: array<string, int>, commissions_created: int, tasks_done: int}>
     */
    private function monthly(CarbonImmutable $from, string $timezone, bool $withIncome = true): array
    {
        $months = [];
        for ($i = 0; $i < 6; $i++) {
            $key = $from->addMonths($i)->format('Y-m');
            $months[$key] = ['month' => $key, 'income' => [], 'commissions_created' => 0, 'tasks_done' => 0];
        }
        $start = $from->toDateString();

        $income = ! $withIncome ? collect() : Transaction::query()->toBase()
            ->selectRaw("to_char(occurred_on, 'YYYY-MM') as month, currency, sum(amount) as total")
            ->where('type', TransactionType::Income->value)
            ->where('status', TransactionStatus::Paid->value)
            ->where('occurred_on', '>=', $start)
            ->groupByRaw('1, currency')
            ->get();
        foreach ($income as $row) {
            if (isset($months[$row->month])) {
                $months[$row->month]['income'][$row->currency] = (int) $row->total;
            }
        }

        // Datas de criação/conclusão convertidas para o fuso do workspace antes de agrupar
        $created = Commission::query()->toBase()
            ->selectRaw("to_char(created_at at time zone 'UTC' at time zone ?, 'YYYY-MM') as month, count(*) as total", [$timezone])
            ->whereNull('deleted_at')
            ->where('created_at', '>=', $from->subDay())
            ->groupByRaw('1')
            ->pluck('total', 'month');
        $done = Task::query()->toBase()
            ->selectRaw("to_char(completed_at at time zone 'UTC' at time zone ?, 'YYYY-MM') as month, count(*) as total", [$timezone])
            ->whereNull('deleted_at')
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', $from->subDay())
            ->groupByRaw('1')
            ->pluck('total', 'month');

        foreach ($months as $key => $month) {
            $months[$key]['commissions_created'] = (int) ($created[$key] ?? 0);
            $months[$key]['tasks_done'] = (int) ($done[$key] ?? 0);
        }

        return array_values($months);
    }
}
