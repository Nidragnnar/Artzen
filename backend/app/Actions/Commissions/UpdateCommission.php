<?php

namespace App\Actions\Commissions;

use App\Models\Commission;
use App\Services\Activity\ActivityLogger;
use Illuminate\Support\Facades\DB;

class UpdateCommission
{
    public function __construct(private ActivityLogger $activity) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Commission $commission, array $data): Commission
    {
        return DB::transaction(function () use ($commission, $data) {
            $commission->update($data);
            if ($commission->wasChanged()) {
                $this->activity->log('commission.updated', $commission, ['changes' => $this->activity->changes($commission)]);
            }

            return $commission;
        });
    }
}
