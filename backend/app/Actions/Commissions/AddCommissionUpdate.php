<?php

namespace App\Actions\Commissions;

use App\Enums\CommissionUpdateType;
use App\Models\Commission;
use App\Models\CommissionUpdate;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

// Nota ou progresso; com porcentagem vira atualização de progresso
class AddCommissionUpdate
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  array{body?: string|null, progress_percent?: int|null, visible_to_client?: bool}  $data
     */
    public function handle(Commission $commission, array $data): CommissionUpdate
    {
        return DB::transaction(function () use ($commission, $data) {
            $progress = $data['progress_percent'] ?? null;

            $update = $commission->updates()->create([
                'type' => $progress === null ? CommissionUpdateType::Note : CommissionUpdateType::Progress,
                'body' => $data['body'] ?? null,
                'progress_percent' => $progress,
                'visible_to_client' => $data['visible_to_client'] ?? false,
                'author_id' => request()->user()?->getAuthIdentifier(),
            ]);

            $this->activity->log('commission.update_added', $commission, array_filter([
                'type' => $update->type->value,
                'progress_percent' => $progress,
            ], fn ($v) => $v !== null));

            return $update;
        });
    }
}
