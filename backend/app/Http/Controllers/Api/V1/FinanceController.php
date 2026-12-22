<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\Billing\WorkspacePlan;
use App\Services\Finance\FinanceReport;
use App\Services\Finance\TransactionsCsv;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Relatórios do Financeiro: mensal (period=month) e anual (period=year).
 */
class FinanceController extends Controller
{
    public function report(Request $request, FinanceReport $report, WorkspacePlan $plans): JsonResponse
    {
        ['period' => $period, 'year' => $year, 'from' => $from, 'to' => $to] = $this->period($request, $plans);

        return response()->json(['data' => [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'summary' => (object) $report->summary($from, $to),
            'receivable' => (object) $report->receivable(),
            'months' => $period === 'year' ? $report->monthly($year) : null,
        ]]);
    }

    /**
     * Planilha (CSV) com os lançamentos do mesmo período do relatório (ADR 0019).
     */
    public function export(Request $request, WorkspacePlan $plans, TransactionsCsv $csv): Response
    {
        ['period' => $period, 'from' => $from, 'to' => $to] = $this->period($request, $plans);

        $transactions = Transaction::query()
            ->with(['commission', 'client'])
            ->whereBetween('occurred_on', [$from, $to])
            ->orderBy('occurred_on')
            ->orderBy('created_at')
            ->get();

        $label = $period === 'year' ? substr($from, 0, 4) : substr($from, 0, 7);

        return response($csv->build($transactions), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.__('finance.filename', ['period' => $label]).'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Período pedido (mês ou ano). O anual é do plano Pro.
     *
     * @return array{period: string, year: int, from: string, to: string}
     */
    private function period(Request $request, WorkspacePlan $plans): array
    {
        Gate::authorize('viewAny', Transaction::class);

        $data = $request->validate([
            'period' => ['required', 'in:month,year'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required_if:period,month', 'integer', 'min:1', 'max:12'],
        ]);

        if ($data['period'] === 'year') {
            $plans->requireCurrent('finance_annual');
        }

        $year = (int) $data['year'];
        if ($data['period'] === 'month') {
            $start = CarbonImmutable::create($year, (int) $data['month'], 1);
            [$from, $to] = [$start->toDateString(), $start->endOfMonth()->toDateString()];
        } else {
            [$from, $to] = ["$year-01-01", "$year-12-31"];
        }

        return ['period' => $data['period'], 'year' => $year, 'from' => $from, 'to' => $to];
    }
}
