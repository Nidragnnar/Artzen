<?php

namespace App\Models;

use App\Enums\CommissionStatus;
use App\Enums\Currency;
use App\Enums\Priority;
use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonImmutable;
use Database\Factories\CommissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Status e arquivamento só mudam pelas Actions (ChangeCommissionStatus, ArchiveCommission),
 * por isso ficam fora do $fillable.
 *
 * @property string $id
 * @property ?string $assignee_id responsável (alguém da equipe)
 * @property string $client_id
 * @property string $title
 * @property CommissionStatus $status
 * @property Priority $priority
 * @property Currency $currency
 * @property int $price_amount
 * @property ?CarbonImmutable $due_date
 * @property ?CarbonImmutable $archived_at
 * @property ?CarbonImmutable $status_changed_at
 * @property list<array{url: string, label?: string|null}> $references
 */
#[Fillable(['client_id', 'assignee_id', 'title', 'description', 'category', 'price_amount', 'currency', 'due_date', 'priority', 'internal_notes', 'references', 'delivery_info'])]
class Commission extends Model
{
    /** @use HasFactory<CommissionFactory> */
    use BelongsToWorkspace, HasFactory, HasUuids, SoftDeletes;

    protected $attributes = [
        'status' => 'inquiry',
        'priority' => 'normal',
        'references' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'status' => CommissionStatus::class,
            'priority' => Priority::class,
            'currency' => Currency::class,
            'price_amount' => 'integer',
            'due_date' => 'immutable_date',
            'references' => 'array',
            'status_changed_at' => 'immutable_datetime',
            'archived_at' => 'immutable_datetime',
        ];
    }

    /**
     * Inclui cliente excluído, para a comissão continuar mostrando de quem era.
     *
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    /**
     * @return HasMany<CommissionUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(CommissionUpdate::class);
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Pagamentos e despesas ligados à comissão.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * @return HasMany<StoredFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(StoredFile::class);
    }

    /**
     * Links de acompanhamento do cliente.
     *
     * @return HasMany<CommissionShareLink, $this>
     */
    public function shareLinks(): HasMany
    {
        return $this->hasMany(CommissionShareLink::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', CommissionStatus::activeValues());
    }

    /**
     * Prazo vencido e ainda não concluída/entregue/cancelada.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOverdue(Builder $query, string $today): void
    {
        $query->whereNotNull('due_date')
            ->where('due_date', '<', $today)
            ->whereNotIn('status', [CommissionStatus::Completed->value, CommissionStatus::Delivered->value, CommissionStatus::Cancelled->value]);
    }

    public function isOverdue(string $today): bool
    {
        return $this->due_date !== null
            && $this->due_date->toDateString() < $today
            && ! in_array($this->status, [CommissionStatus::Completed, CommissionStatus::Delivered, CommissionStatus::Cancelled], true);
    }

    /**
     * Responsável (alguém da equipe do estúdio).
     *
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
