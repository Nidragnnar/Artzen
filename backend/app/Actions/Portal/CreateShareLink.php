<?php

namespace App\Actions\Portal;

use App\Models\Commission;
use App\Models\CommissionShareLink;
use App\Services\Activity\ActivityLogger;
use App\Services\Billing\WorkspacePlan;
use Illuminate\Support\Facades\DB;

/**
 * Cria um link de acompanhamento. Devolve o token em claro uma única vez.
 */
class CreateShareLink
{
    public function __construct(private ActivityLogger $activity, private WorkspacePlan $plan) {}

    /**
     * @return array{0: CommissionShareLink, 1: string}
     */
    public function handle(Commission $commission, ?string $label, ?int $days): array
    {
        $this->plan->requireCurrent('client_portal');
        $token = CommissionShareLink::newToken();

        $link = DB::transaction(function () use ($commission, $label, $days, $token) {
            $link = (new CommissionShareLink)->forceFill([
                'workspace_id' => $commission->workspace_id,
                'commission_id' => $commission->id,
                'created_by' => request()->user()?->getAuthIdentifier(),
                'token_hash' => CommissionShareLink::hashToken($token),
                'label' => $label,
                'expires_at' => $days ? now()->addDays($days) : null,
            ]);
            $link->save();
            $this->activity->log('commission.share_link_created', $commission, ['title' => $commission->title, 'label' => $label]);

            return $link;
        });

        return [$link, $token];
    }

    public function revoke(CommissionShareLink $link): void
    {
        if ($link->revoked_at !== null) {
            return;
        }

        DB::transaction(function () use ($link) {
            $link->forceFill(['revoked_at' => now()])->save();
            $commission = $link->commission;
            $this->activity->log('commission.share_link_revoked', $commission, ['title' => $commission->title, 'label' => $link->label]);
        });
    }
}
