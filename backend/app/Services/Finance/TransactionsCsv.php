<?php

namespace App\Services\Finance;

use App\Models\Transaction;
use Illuminate\Support\Collection;

/**
 * Planilha (CSV) dos lançamentos de um período (ADR 0019).
 * Formato do Excel em português: separador ";", vírgula decimal e BOM UTF-8 para os acentos.
 */
class TransactionsCsv
{
    /**
     * @param  Collection<int, Transaction>  $transactions
     */
    public function build(Collection $transactions): string
    {
        $out = fopen('php://temp', 'r+');
        assert($out !== false);
        fwrite($out, "\xEF\xBB\xBF");

        $this->row($out, [
            __('Data'), __('Tipo'), __('Descrição'), __('Categoria'), __('Situação'),
            __('Moeda'), __('Valor'), __('Comissão'), __('Cliente'),
        ]);

        foreach ($transactions as $t) {
            $this->row($out, [
                $t->occurred_on->format('d/m/Y'),
                __("finance.type.{$t->type->value}"),
                $t->description,
                (string) $t->category,
                __("finance.status.{$t->status->value}"),
                $t->currency->value,
                // Centavos → "1234,56" (despesa sai negativa, para somar direto na planilha)
                ($t->type->value === 'expense' ? '-' : '').number_format($t->amount / 100, 2, ',', ''),
                (string) $t->commission?->title,
                (string) $t->client?->name,
            ]);
        }

        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    /**
     * @param  resource  $out
     * @param  list<string>  $cells
     */
    private function row($out, array $cells): void
    {
        fputcsv($out, array_map($this->safe(...), $cells), ';', '"', '');
    }

    // Texto que começa com = + - @ vira fórmula no Excel: prefixa com apóstrofo (valores numéricos ficam como estão)
    private function safe(string $cell): string
    {
        if (preg_match('/^-?\d+,\d{2}$/', $cell)) {
            return $cell;
        }

        return preg_match('/^[=+\-@\t\r]/', $cell) ? "'".$cell : $cell;
    }
}
