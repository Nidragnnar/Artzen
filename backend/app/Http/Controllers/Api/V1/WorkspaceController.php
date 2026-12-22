<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Workspaces\CreateWorkspace;
use App\Enums\Currency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspaces\StoreWorkspaceRequest;
use App\Http\Requests\Workspaces\UpdateWorkspaceRequest;
use App\Http\Resources\WorkspaceResource;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Billing\WorkspacePlan;
use App\Services\Onboarding\OnboardingChecklist;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class WorkspaceController extends Controller
{
    /**
     * Workspaces dos quais o usuário participa.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return WorkspaceResource::collection($user->workspaces()->get());
    }

    /**
     * Cria outro estúdio, com a pessoa como dona. Nasce no plano Free (ADR 0019).
     */
    public function store(StoreWorkspaceRequest $request, CreateWorkspace $create, WorkspacePlan $plans): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{name: string, default_currency?: string, timezone?: string} $data */
        $data = $request->validated();

        $workspace = DB::transaction(function () use ($user, $data, $create, $plans) {
            $plans->ensureCanCreateWorkspace($user);

            return $create->handle(
                $user,
                trim($data['name']),
                isset($data['default_currency']) ? Currency::from($data['default_currency']) : Currency::BRL,
                $data['timezone'] ?? 'America/Sao_Paulo',
            );
        });

        $created = $user->workspaces()->whereKey($workspace->id)->firstOrFail();

        return (new WorkspaceResource($created))->response()->setStatusCode(201);
    }

    /**
     * Workspace ativo (cabeçalho X-Workspace-Id ou o primeiro do usuário).
     */
    public function show(CurrentWorkspace $current): WorkspaceResource
    {
        return new WorkspaceResource($this->loadForResponse($current));
    }

    /**
     * Altera nome, moeda padrão ou fuso do workspace ativo (dono ou administrador).
     */
    public function update(UpdateWorkspaceRequest $request, CurrentWorkspace $current): WorkspaceResource
    {
        $current->workspace()->update($request->validated());

        return new WorkspaceResource($this->loadForResponse($current));
    }

    /**
     * Primeiros passos do estúdio (calculados dos dados reais).
     */
    public function onboarding(CurrentWorkspace $current, OnboardingChecklist $checklist): JsonResponse
    {
        return response()->json(['data' => $checklist->for($current->workspace())]);
    }

    /**
     * Esconde a lista de primeiros passos (dono ou administrador).
     */
    public function dismissOnboarding(CurrentWorkspace $current): JsonResponse
    {
        $workspace = $current->workspace();
        Gate::authorize('update', $workspace);
        $workspace->forceFill(['onboarding_dismissed_at' => now()])->save();

        return response()->json(status: 204);
    }

    // Recarrega com o vínculo do usuário (papel) e a contagem de membros
    private function loadForResponse(CurrentWorkspace $current): Workspace
    {
        /** @var User $user */
        $user = request()->user();

        return $user->workspaces()
            ->where('workspaces.id', $current->id())
            ->withCount('members')
            ->firstOrFail();
    }
}
