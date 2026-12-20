<?php

namespace App\Actions\Commissions;

use App\Models\Commission;
use App\Services\Activity\ActivityLogger;
use App\Services\Billing\WorkspacePlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Arquivar tira a comissão das listas do dia a dia sem apagar nada (docs/00, 2.11).
 * Só comissões concluídas, entregues ou canceladas.
 */
class ArchiveCommission
{
    public function __construct(private ActivityLogger $activity, private WorkspacePlan $plan) {}

    public function archive(Commission $commission): Commission
    {
        if (! $commission->status->canBeArchived()) {
            throw ValidationException::withMessages([
                'status' => __('Só é possível arquivar comissões concluídas, entregues ou canceladas.'),
            ]);
        }

        return $this->set($commission, true);
    }

    public function unarchive(Commission $commission): Commission
    {
        return $this->set($commission, false);
    }

    private function set(Commission $commission, bool $archived): Commission
    {
        if (($commission->archived_at !== null) === $archived) {
            return $commission;
        }

        return DB::transaction(function () use ($commission, $archived) {
            // Desarquivar uma concluída volta a contar como ativa
            if (! $archived && $commission->status->isActive()) {
                $this->plan->check('active_commissions');
            }
            $commission->archived_at = $archived ? now() : null;
            $commission->save();
            $this->activity->log($archived ? 'commission.archived' : 'commission.unarchived', $commission, ['title' => $commission->title]);

            return $commission;
        });
    }
}
