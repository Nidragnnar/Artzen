<?php

namespace App\Actions\Commissions;

use App\Enums\CommissionStatus;
use App\Models\Commission;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

/**
 * Copia os dados do pedido (cliente, preço, descrição, referências) como um novo pedido.
 * Andamento, prazo, atualizações e tarefas não são copiados.
 */
class DuplicateCommission
{
    public function __construct(private ActivityLogger $activity) {}

    public function handle(Commission $original): Commission
    {
        return DB::transaction(function () use ($original) {
            $copy = $original->replicate(['status', 'status_changed_at', 'archived_at', 'due_date', 'deleted_at', 'delivery_info']);
            $copy->title = mb_substr(__(':title (cópia)', ['title' => $original->title]), 0, 160);
            $copy->status = CommissionStatus::Inquiry;
            $copy->status_changed_at = now();
            $copy->save();

            $this->activity->log('commission.duplicated', $copy, ['from_id' => $original->id, 'title' => $original->title]);

            return $copy;
        });
    }
}
