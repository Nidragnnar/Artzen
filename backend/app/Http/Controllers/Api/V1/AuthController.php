<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\RegisterUser;
use App\Http\Controllers\Controller;
use App\Http\Middleware\RejectRevokedSession;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\User;
use App\Services\Account\EmailVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Autenticação do SPA por sessão (cookie HttpOnly + CSRF do Sanctum).
 */
class AuthController extends Controller
{
    /**
     * Cria a conta e o primeiro workspace, e já entra na sessão.
     *
     * @unauthenticated
     */
    public function register(RegisterRequest $request, RegisterUser $registerUser, EmailVerifier $verifier): JsonResponse
    {
        /** @var array{name: string, email: string, password: string, workspace_name?: string|null} $data */
        $data = $request->validated();
        $user = $registerUser->handle($data);
        // Link para confirmar o e-mail (a conta já funciona; ADR 0018)
        $verifier->send($user);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return $this->session($user)->setStatusCode(201);
    }

    /**
     * Entra na conta.
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::guard('web')->user();

        return $this->session($user);
    }

    /**
     * Sai da conta e invalida a sessão.
     */
    public function logout(Request $request): Response
    {
        // Revoga o ID antigo: requisição atrasada não pode reviver o login (RejectRevokedSession)
        RejectRevokedSession::revoke($request->session()->getId());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    /**
     * Usuário autenticado e seus workspaces.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->session($user);
    }

    private function session(User $user): JsonResponse
    {
        return response()->json([
            'data' => [
                'user' => new UserResource($user),
                'workspaces' => WorkspaceResource::collection($user->workspaces()->get()),
            ],
        ]);
    }
}
