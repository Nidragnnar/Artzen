<?php

namespace App\Actions\Commissions;

use App\Models\Commission;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

// Exclusão lógica: some de tudo, mas fica recuperável até a política de retenção (docs/00, 2.11)
class DeleteCommission
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(Commission $commission): void
    {
        DB::transaction(function () use ($commission) {
            // Tarefas ligadas continuam no quadro, sem o vínculo
            $commission->tasks()->update(['commission_id' => null]);
            $commission->delete();
            $this->activity->log('commission.deleted', $commission, ['title' => $commission->title]);
        });
    }
}
