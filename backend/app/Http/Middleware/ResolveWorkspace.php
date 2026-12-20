<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Define o workspace ativo a partir do cabeçalho X-Workspace-Id.
 * Só aceita workspaces dos quais o usuário é membro; qualquer outro responde 404
 * (não confirma que o workspace existe). Sem cabeçalho, usa o primeiro do usuário.
 */
class ResolveWorkspace
{
    public const HEADER = 'X-Workspace-Id';

    public function __construct(private CurrentWorkspace $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User $user */
        $user = $request->user();
        $requestedId = $request->header(self::HEADER);

        $query = $user->workspaces();

        if ($requestedId !== null && $requestedId !== '') {
            if (! Str::isUuid($requestedId)) {
                return $this->unavailable();
            }
            $query->where('workspaces.id', $requestedId);
        }

        $workspace = $query->first();
        if ($workspace === null) {
            return $this->unavailable();
        }

        $this->current->set($workspace, $workspace->membership->role, $workspace->membership->permissions ?? []);

        return $next($request);
    }

    // Mesmo 404 para "não existe" e "não é seu"; o código próprio faz a interface trocar de workspace
    private function unavailable(): JsonResponse
    {
        return response()->json([
            'message' => __('Workspace não encontrado.'),
            'code' => 'workspace_unavailable',
        ], 404);
    }
}
