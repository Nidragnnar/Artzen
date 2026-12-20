<?php

namespace App\Models;

use App\Enums\WorkspacePermission;
use App\Models\Concerns\BelongsToWorkspace;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro imutável de atividade/auditoria. Criado só pelo ActivityLogger.
 *
 * @property string $id
 * @property string $subject_type
 * @property string $subject_id
 * @property string $event
 * @property array<string, mixed> $properties
 */
class ActivityLog extends Model
{
    use BelongsToWorkspace, HasUuids;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // Sem a permissão de financeiro, lançamentos não aparecem no histórico
        static::addGlobalScope('finance', function (Builder $query) {
            $current = app(CurrentWorkspace::class);
            if ($current->has() && ! $current->can(WorkspacePermission::Finance)) {
                $query->where('subject_type', '!=', 'transaction');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
