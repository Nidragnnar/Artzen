<?php

namespace App\Actions\Commissions;

use App\Enums\CommissionStatus;
use App\Models\Commission;
use App\Services\Activity\ActivityLogger;
use App\Services\Billing\WorkspacePlan;
use App\Services\Team\AssignmentNotifier;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Support\Facades\DB;

class CreateCommission
{
    public function __construct(private ActivityLogger $activity, private CurrentWorkspace $current, private WorkspacePlan $plan, private AssignmentNotifier $assignments) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Commission
    {
        return DB::transaction(function () use ($data) {
            $this->plan->check('active_commissions');
            $commission = new Commission(collect($data)->except('status')->all());
            // Sem moeda informada, vale a padrão do workspace
            $commission->currency ??= $this->current->workspace()->default_currency;
            $commission->status = CommissionStatus::from($data['status'] ?? CommissionStatus::Inquiry->value);
            $commission->status_changed_at = now();
            $commission->save();

            $this->activity->log('commission.created', $commission, [
                'title' => $commission->title,
                'status' => $commission->status->value,
            ]);
            $this->assignments->notify($commission);

            return $commission;
        });
    }
}
