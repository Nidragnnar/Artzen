<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Assinatura de um plano. Vigente = trialing ou active e dentro do período.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $plan
 * @property string $status
 * @property string $provider
 * @property ?string $provider_ref
 * @property int $price_amount
 * @property string $currency
 * @property CarbonImmutable $started_at
 * @property ?CarbonImmutable $current_period_end
 * @property ?CarbonImmutable $ended_at
 * @property bool $cancel_at_period_end
 * @property ?CarbonImmutable $payment_failed_at
 */
class Subscription extends Model
{
    use BelongsToWorkspace, HasUuids;

    public const CURRENT = ['trialing', 'active'];

    // Campos definidos só pelo sistema (forceFill)
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'price_amount' => 'integer',
            'cancel_at_period_end' => 'boolean',
            'started_at' => 'immutable_datetime',
            'current_period_end' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'payment_failed_at' => 'immutable_datetime',
        ];
    }

    public function isCurrent(): bool
    {
        if (! in_array($this->status, self::CURRENT, true)) {
            return false;
        }
        if ($this->current_period_end === null) {
            return true;
        }
        // Stripe renovando: alguns dias de tolerância até o webhook da renovação chegar
        // (quem cancelou não renova, então perde o plano no fim do período)
        $grace = $this->provider === 'stripe' && ! $this->cancel_at_period_end ? (int) config('plans.grace_days') : 0;

        return $this->current_period_end->addDays($grace)->isFuture();
    }
}
