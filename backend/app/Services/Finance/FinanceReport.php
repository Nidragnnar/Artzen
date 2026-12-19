<?php

namespace App\Services\Finance;

use App\Enums\CommissionStatus;
use App\Enums\Currency;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Commission;
use App\Models\Transaction;

/**
 * Totais financeiros calculados no banco, sempre separados por moeda (nunca somamos BRL com USD).
 * Valores em centavos.
 */
class FinanceReport
{
    /**
     * Resumo de um período: recebido, a receber, despesas e lucro estimado.
     *
     * @return array<string, array{income_paid: int, income_pending: int, expense_paid: int, expense_pending: int, profit: int}>
     */
    public function summary(string $from, string $to): array
    {
        $rows = Transaction::query()
            ->toBase()
            ->selectRaw('currency, type, status, sum(amount) as total')
            ->whereBetween('occurred_on', [$from, $to])
            ->where('status', '!=', TransactionStatus::Cancelled->value)
            ->groupBy('currency', 'type', 'status')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            $key = "{$row->type}_{$row->status}";
            $totals[$row->currency] ??= ['income_paid' => 0, 'income_pending' => 0, 'expense_paid' => 0, 'expense_pending' => 0, 'profit' => 0];
            $totals[$row->currency][$key] = (int) $row->total;
        }
        foreach ($totals as $currency => $t) {
            // Lucro estimado = recebido − despesas pagas no período
            $totals[$currency]['profit'] = $t['income_paid'] - $t['expense_paid'];
        }

        return $this->ordered($totals);
    }

    /**
     * Receitas recebidas e despesas pagas por mês do ano.
     *
     * @return list<array{month: int, totals: array<string, array{income: int, expense: int}>}>
     */
    public function monthly(int $year): array
    {
        $rows = Transaction::query()
            ->toBase()
            ->selectRaw('extract(month from occurred_on)::int as month, currency, type, sum(amount) as total')
            ->whereBetween('occurred_on', ["$year-01-01", "$year-12-31"])
            ->where('status', TransactionStatus::Paid->value)
            ->groupByRaw('1, currency, type')
            ->get();

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = ['month' => $m, 'totals' => []];
        }
        foreach ($rows as $row) {
            $months[$row->month]['totals'][$row->currency] ??= ['income' => 0, 'expense' => 0];
            $months[$row->month]['totals'][$row->currency][$row->type] = (int) $row->total;
        }

        return array_values($months);
    }

    /**
     * Quanto falta receber das comissões em andamento ou entregues (preço − recebido).
     * Consultas e orçamentos não entram (ainda não são trabalho fechado).
     *
     * @return array<string, int>
     */
    public function receivable(): array
    {
        $statuses = array_map(fn (CommissionStatus $s) => $s->value, [
            CommissionStatus::Accepted, CommissionStatus::InProgress, CommissionStatus::Review,
            CommissionStatus::Completed, CommissionStatus::Delivered,
        ]);

        $rows = Commission::query()
            ->toBase()
            ->whereIn('status', $statuses)
            ->whereNull('archived_at')
            ->selectRaw('currency, sum(greatest(price_amount - coalesce((
                select sum(t.amount) from transactions t
                where t.commission_id = commissions.id and t.type = ? and t.status = ? and t.deleted_at is null
            ), 0), 0)) as total', [TransactionType::Income->value, TransactionStatus::Paid->value])
            ->groupBy('currency')
            ->get();

        $totals = [];
        foreach ($rows as $row) {
            if ((int) $row->total > 0) {
                $totals[$row->currency] = (int) $row->total;
            }
        }

        return $this->ordered($totals);
    }

    /**
     * BRL antes de USD (ordem do enum), sempre na mesma ordem para a interface.
     *
     * @template T
     *
     * @param  array<string, T>  $totals
     * @return array<string, T>
     */
    private function ordered(array $totals): array
    {
        $ordered = [];
        foreach (Currency::cases() as $currency) {
            if (isset($totals[$currency->value])) {
                $ordered[$currency->value] = $totals[$currency->value];
            }
        }

        return $ordered;
    }
}
