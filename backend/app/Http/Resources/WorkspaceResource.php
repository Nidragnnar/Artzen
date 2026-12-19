<?php

namespace App\Http\Resources;

use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Workspace
 */
class WorkspaceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $plan = (string) config('plans.default');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'default_currency' => $this->default_currency->value,
            'timezone' => $this->timezone,
            // Papel do usuário autenticado neste workspace
            'role' => $this->whenPivotLoadedAs('membership', 'workspace_members', fn () => $this->membership->role->value),
            'members_count' => $this->whenCounted('members'),
            'plan' => ['code' => $plan, 'name' => config("plans.names.$plan")],
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
