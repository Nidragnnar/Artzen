<?php

namespace App\Actions\Commissions;

use App\Enums\CommissionStatus;
use App\Enums\CommissionUpdateType;
use App\Models\Commission;
use App\Services\Activity\ActivityLogger;
use App\Services\Billing\WorkspacePlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Muda o andamento da comissão respeitando as transições permitidas (CommissionStatus::transitions).
 * Pagamento não interfere aqui: comissão paga não vira concluída sozinha.
 */
class ChangeCommissionStatus
{
    public function __construct(private ActivityLogger $activity, private WorkspacePlan $plan) {}

    public function handle(Commission $commission, CommissionStatus $to, ?string $note = null): Commission
    {
        $from = $commission->status;

        if ($commission->archived_at !== null) {
            throw ValidationException::withMessages(['status' => __('Desarquive a comissão antes de mudar o status.')]);
        }

        if (! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => __('Não é possível mudar de ":from" para ":to".', [
                    'from' => __("status.{$from->value}"),
                    'to' => __("status.{$to->value}"),
                ]),
            ]);
        }

        return DB::transaction(function () use ($commission, $from, $to, $note) {
            // Reabrir uma encerrada volta a contar como ativa: respeita o limite do plano
            if ($from->isFinal() && $to->isActive()) {
                $this->plan->check('active_commissions');
            }
            $commission->status = $to;
            $commission->status_changed_at = now();
            $commission->save();

            $commission->updates()->create([
                'type' => CommissionUpdateType::StatusChange,
                'from_status' => $from,
                'to_status' => $to,
                'body' => $note,
                'author_id' => request()->user()?->getAuthIdentifier(),
            ]);

            $this->activity->log('commission.status_changed', $commission, ['from' => $from->value, 'to' => $to->value]);

            return $commission;
        });
    }
}
