<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ocorrência do Stripe que pede atenção de quem opera o Artzen (contestação, reembolso, alerta de fraude).
 * Fora do escopo de workspace: não aparece para os estúdios.
 *
 * @property string $id
 * @property ?string $workspace_id
 * @property string $type
 * @property string $stripe_id
 * @property ?string $charge_id
 * @property ?string $customer_id
 * @property ?int $amount
 * @property ?string $currency
 * @property ?string $reason
 * @property CarbonImmutable $occurred_at
 */
class BillingIncident extends Model
{
    use HasUuids;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'occurred_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Workspace, $this> */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
