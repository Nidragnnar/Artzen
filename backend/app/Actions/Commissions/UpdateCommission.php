<?php

namespace App\Actions\Commissions;

use App\Models\Commission;
use App\Services\Activity\ActivityLogger;
use App\Services\Team\AssignmentNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateCommission
{
    public function __construct(private ActivityLogger $activity, private AssignmentNotifier $assignments) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Commission $commission, array $data): Commission
    {
        return DB::transaction(function () use ($commission, $data) {
            $commission->fill($data);
            // Pagamentos já registrados ficariam em outra moeda (não convertemos valores)
            if ($commission->isDirty('currency') && $commission->transactions()->exists()) {
                throw ValidationException::withMessages(['currency' => __('Esta comissão já tem pagamentos ou despesas; a moeda não pode mudar.')]);
            }
            if ($commission->isDirty('client_id') && $commission->transactions()->exists()) {
                throw ValidationException::withMessages(['client_id' => __('Esta comissão já tem pagamentos ou despesas; o cliente não pode mudar.')]);
            }
            $commission->save();
            if ($commission->wasChanged()) {
                $this->activity->log('commission.updated', $commission, ['title' => $commission->title, 'changes' => $this->activity->changes($commission)]);
            }
            $this->assignments->notify($commission);

            return $commission;
        });
    }
}
