<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\WorkspacePermission;
use App\Enums\WorkspaceRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Services\Billing\PlanCatalog;
use App\Services\Billing\WorkspacePlan;
use App\Services\Team\TeamManager;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Equipe do workspace ativo. Qualquer integrante vê quem está na equipe;
 * convites e mudanças ficam com dono e administrador (regras no TeamManager).
 */
class TeamController extends Controller
{
    public function __construct(private TeamManager $team, private CurrentWorkspace $current) {}

    public function index(Request $request, WorkspacePlan $plans): JsonResponse
    {
        $workspace = $this->current->workspace();
        /** @var User $user */
        $user = $request->user();
        $manage = Gate::allows('update', $workspace);

        $members = $workspace->members()->orderBy('workspace_members.created_at')->get()->map(fn (User $m) => [
            'id' => $m->id,
            'name' => $m->name,
            'email' => $m->email,
            'role' => $m->membership->role->value,
            'permissions' => $m->membership->permissions ?? [],
            'joined_at' => $m->membership->created_at?->toIso8601ZuluString(),
            'is_me' => $m->is($user),
        ]);

        $invitations = $manage ? $this->team->openInvitations($workspace)->with('inviter')->latest()->get()->map(fn (WorkspaceInvitation $i) => $this->invitation($i)) : [];

        return response()->json(['data' => [
            'members' => $members,
            'invitations' => $invitations,
            'can_manage' => $manage,
            'my_role' => $this->current->role()->value,
            'feature' => $plans->has($workspace, 'team'),
            'limit' => app(PlanCatalog::class)->limit($plans->code($workspace), 'members'),
        ]]);
    }

    public function invite(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'role' => ['required', Rule::in([WorkspaceRole::Admin->value, WorkspaceRole::Member->value])],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in(WorkspacePermission::values())],
        ], [], ['email' => __('e-mail'), 'role' => __('papel')]);

        /** @var User $user */
        $user = $request->user();
        [$invitation, $url, $sent] = $this->team->invite(
            $this->current->workspace(), $user, $this->current->role(),
            $data['email'], WorkspaceRole::from($data['role']), $data['permissions'] ?? [],
        );
        $invitation->load('inviter');

        // Link completo só nesta resposta (o banco guarda o hash)
        return response()->json(['data' => [...$this->invitation($invitation), 'url' => $url, 'email_sent' => $sent]], 201);
    }

    public function revoke(string $invitation): JsonResponse
    {
        $row = $this->team->openInvitations($this->current->workspace())->whereKey($invitation)->firstOrFail();
        $this->team->revoke($row, $this->current->role());

        return response()->json(status: 204);
    }

    public function update(Request $request, User $member): JsonResponse
    {
        $data = $request->validate([
            'role' => ['sometimes', Rule::in([WorkspaceRole::Admin->value, WorkspaceRole::Member->value])],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::in(WorkspacePermission::values())],
        ]);
        /** @var User $user */
        $user = $request->user();
        $row = $this->team->update(
            $this->current->workspace(), $user, $this->current->role(), $member,
            isset($data['role']) ? WorkspaceRole::from($data['role']) : null,
            $data['permissions'] ?? null,
        );

        return response()->json(['data' => ['id' => $member->id, 'role' => $row->role->value, 'permissions' => $row->permissions]]);
    }

    public function remove(Request $request, User $member): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->team->remove($this->current->workspace(), $user, $this->current->role(), $member);

        return response()->json(status: 204);
    }

    /**
     * Passa o estúdio para outra pessoa da equipe (só o dono, com a senha).
     */
    public function transfer(Request $request, User $member): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        /** @var User $user */
        $user = $request->user();
        if (! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => __('account.wrong_password')]);
        }
        $this->team->transfer($this->current->workspace(), $user, $this->current->role(), $member);

        return response()->json(status: 204);
    }

    public function leave(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->team->leave($this->current->workspace(), $user);

        return response()->json(status: 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function invitation(WorkspaceInvitation $i): array
    {
        return [
            'id' => $i->id,
            'email' => $i->email,
            'role' => $i->role->value,
            'permissions' => $i->permissions,
            'invited_by' => $i->inviter?->name,
            'expires_at' => $i->expires_at->toIso8601ZuluString(),
            'created_at' => $i->created_at->toIso8601ZuluString(),
        ];
    }
}
