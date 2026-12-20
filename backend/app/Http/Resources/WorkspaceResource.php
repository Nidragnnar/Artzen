<?php

namespace App\Http\Resources;

use App\Models\Workspace;
use App\Services\Billing\PlanCatalog;
use App\Services\Billing\WorkspacePlan;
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
        $plan = app(WorkspacePlan::class)->code($this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'default_currency' => $this->default_currency->value,
            'timezone' => $this->timezone,
            // Papel do usuário autenticado neste workspace
            'role' => $this->whenPivotLoadedAs('membership', 'workspace_members', fn () => $this->membership->role->value),
            'members_count' => $this->whenCounted('members'),
            'plan' => ['code' => $plan, 'name' => app(PlanCatalog::class)->get($plan)['name']],
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
