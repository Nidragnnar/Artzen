<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CommissionStatus;
use App\Enums\TaskColumn;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Http\Resources\ClientResource;
use App\Http\Resources\CommissionResource;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Task;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Http\JsonResponse;

/**
 * Indicadores da Visão geral, sempre calculados do banco (nada fictício).
 * Indicadores financeiros entram na Fase 3, junto com as transações.
 */
class DashboardController extends Controller
{
    public function __invoke(CurrentWorkspace $current): JsonResponse
    {
        $today = $current->today();
        $inTwoWeeks = now($current->workspace()->timezone)->addDays(14)->toDateString();
        $notArchived = fn () => Commission::query()->whereNull('archived_at');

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
            'recent_activity' => ActivityLogResource::collection(ActivityLog::query()->with('actor')->latest()->orderByDesc('id')->limit(10)->get()),
        ]]);
    }
}
