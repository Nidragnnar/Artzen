<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\Billing\WorkspacePlan;
use App\Services\Finance\FinanceReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Relatórios do Financeiro: mensal (period=month) e anual (period=year).
 */
class FinanceController extends Controller
{
    public function report(Request $request, FinanceReport $report, WorkspacePlan $plans): JsonResponse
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

        return response()->json(['data' => [
            'period' => $data['period'],
            'from' => $from,
            'to' => $to,
            'summary' => (object) $report->summary($from, $to),
            'receivable' => (object) $report->receivable(),
            'months' => $data['period'] === 'year' ? $report->monthly($year) : null,
        ]]);
    }
}
