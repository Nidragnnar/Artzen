<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\TaskColumn;
use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonImmutable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Coluna e posição só mudam por MoveTask (ordem no quadro).
 *
 * @property string $id
 * @property ?string $assignee_id responsável (alguém da equipe)
 * @property ?string $commission_id
 * @property TaskColumn $column
 * @property float $position
 * @property Priority $priority
 * @property ?CarbonImmutable $due_date
 * @property ?CarbonImmutable $completed_at
 */
#[Fillable(['commission_id', 'assignee_id', 'title', 'description', 'priority', 'due_date'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use BelongsToWorkspace, HasFactory, HasUuids, SoftDeletes;

    protected $attributes = [
        'column' => 'backlog',
        'priority' => 'normal',
    ];

    protected function casts(): array
    {
        return [
            'column' => TaskColumn::class,
            'priority' => Priority::class,
            'position' => 'float',
            'due_date' => 'immutable_date',
            'completed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Commission, $this>
     */
    public function commission(): BelongsTo
    {
        return $this->belongsTo(Commission::class);
    }

    /**
     * @return HasMany<TaskSubtask, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(TaskSubtask::class)->orderBy('position')->orderBy('created_at');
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
