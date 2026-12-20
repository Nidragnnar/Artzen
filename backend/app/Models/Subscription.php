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
            'started_at' => 'immutable_datetime',
            'current_period_end' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
        ];
    }

    public function isCurrent(): bool
    {
        return in_array($this->status, self::CURRENT, true)
            && ($this->current_period_end === null || $this->current_period_end->isFuture());
    }
}
