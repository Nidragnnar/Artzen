<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkspaceResource;
use App\Models\User;
use App\Services\Team\TeamManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Página do convite: mostra de qual estúdio é (sem login) e aceita (com login).
 */
class InvitationController extends Controller
{
    public function __construct(private TeamManager $team) {}

    public function show(string $token): JsonResponse
    {
        $invitation = $this->team->findOpen($token);
        if ($invitation === null) {
            return response()->json(['message' => __('plans.team.invalid'), 'code' => 'invitation_invalid'], 404);
        }

        return response()->json(['data' => [
            'workspace' => $invitation->workspace->name,
            'invited_by' => $invitation->inviter?->name,
            'email' => $invitation->email,
            'role' => $invitation->role->value,
            'expires_at' => $invitation->expires_at->toIso8601ZuluString(),
        ]]);
    }

    public function accept(Request $request, string $token): WorkspaceResource
    {
        /** @var User $user */
        $user = $request->user();
        $workspace = $this->team->accept($token, $user);

        return new WorkspaceResource($user->workspaces()->where('workspaces.id', $workspace->id)->withCount('members')->firstOrFail());
    }
}
