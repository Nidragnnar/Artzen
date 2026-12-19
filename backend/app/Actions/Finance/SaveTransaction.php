<?php

namespace App\Actions\Finance;

use App\Models\Commission;
use App\Models\Transaction;
use App\Services\Activity\ActivityLogger;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Support\Facades\DB;

/**
 * Cria ou edita uma transação. Ligada a comissão, herda o cliente e a moeda dela.
 * Pagamento nunca muda o status de trabalho da comissão (são informações independentes).
 */
class SaveTransaction
{
    public function __construct(private ActivityLogger $activity, private CurrentWorkspace $current) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?Transaction $transaction = null): Transaction
    {
        return DB::transaction(function () use ($data, $transaction) {
            $creating = $transaction === null;
            $transaction ??= new Transaction;
            $transaction->fill($data);

            $commission = $transaction->commission_id ? Commission::query()->find($transaction->commission_id) : null;
            if ($commission !== null) {
                $transaction->client_id = $commission->client_id;
                $transaction->currency = $commission->currency;
            } elseif ($creating && ! isset($data['currency'])) {
                $transaction->currency = $this->current->workspace()->default_currency;
            }

            $transaction->save();

            if ($creating) {
                $this->activity->log('transaction.created', $transaction, $this->summary($transaction));
            } elseif ($changes = $this->activity->changes($transaction)) {
                $this->activity->log('transaction.updated', $transaction, [...$this->summary($transaction), 'changes' => $changes]);
            }

            return $transaction;
        });
    }

    public function delete(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction) {
            $transaction->delete();
            $this->activity->log('transaction.deleted', $transaction, $this->summary($transaction));
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Transaction $transaction): array
    {
        return [
            'description' => $transaction->description,
            'type' => $transaction->type->value,
            'amount' => $transaction->amount,
            'currency' => $transaction->currency->value,
            'commission_id' => $transaction->commission_id,
        ];
    }
}
