<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Workspace\CurrentWorkspace;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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
                throw new NotFoundHttpException;
            }
            $query->where('workspaces.id', $requestedId);
        }

        $workspace = $query->first() ?? throw new NotFoundHttpException;

        $this->current->set($workspace, $workspace->membership->role);

        return $next($request);
    }
}
