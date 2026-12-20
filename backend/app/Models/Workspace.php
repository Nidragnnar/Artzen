<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\WorkspaceRole;
use Carbon\CarbonImmutable;
use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property Currency $default_currency
 * @property ?CarbonImmutable $onboarding_dismissed_at
 * @property ?string $stripe_customer_id
 * @property-read WorkspaceMember $membership vínculo do usuário consultado (via User::workspaces)
 */
#[Fillable(['name', 'default_currency', 'timezone'])]
class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'default_currency' => Currency::class,
            'onboarding_dismissed_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsToMany<User, $this, WorkspaceMember, 'membership'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workspace_members')
            ->using(WorkspaceMember::class)
            ->as('membership')
            ->withPivot(['id', 'role', 'permissions', 'created_at'])
            ->withTimestamps();
    }

    public function roleOf(User $user): ?WorkspaceRole
    {
        $role = $this->members()->whereKey($user->getKey())->value('workspace_members.role');

        return $role === null ? null : WorkspaceRole::from($role);
    }
}
