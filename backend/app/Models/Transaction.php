<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonImmutable;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Receita ou despesa registrada à mão (sem gateway de pagamento na primeira versão).
 *
 * @property string $id
 * @property ?string $commission_id
 * @property ?string $client_id
 * @property TransactionType $type
 * @property TransactionStatus $status
 * @property string $description
 * @property int $amount
 * @property Currency $currency
 * @property CarbonImmutable $occurred_on
 */
#[Fillable(['commission_id', 'client_id', 'type', 'status', 'description', 'amount', 'currency', 'occurred_on', 'category', 'notes'])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use BelongsToWorkspace, HasFactory, HasUuids, SoftDeletes;

    protected $attributes = [
        'status' => 'paid',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'status' => TransactionStatus::class,
            'currency' => Currency::class,
            'amount' => 'integer',
            'occurred_on' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<Commission, $this>
     */
    public function commission(): BelongsTo
    {
        return $this->belongsTo(Commission::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }
}
