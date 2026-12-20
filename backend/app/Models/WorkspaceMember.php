<?php

namespace App\Models;

use App\Enums\WorkspaceRole;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Vínculo usuário ↔ workspace, com o papel do usuário.
 *
 * @property WorkspaceRole $role
 * @property list<string> $permissions
 * @property string $workspace_id
 * @property string $user_id
 */
class WorkspaceMember extends Pivot
{
    use HasUuids;

    protected $table = 'workspace_members';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'role' => WorkspaceRole::class,
            'permissions' => 'array',
        ];
    }
}
