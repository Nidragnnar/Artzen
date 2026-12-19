<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Clients\CreateClient;
use App\Actions\Clients\DeleteClient;
use App\Actions\Clients\UpdateClient;
use App\Enums\ContactPlatform;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clients\ClientRequest;
use App\Http\Resources\ActivityLogResource;
use App\Http\Resources\ClientResource;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    /**
     * Clientes do workspace, com busca, filtro por plataforma e ordenação.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Client::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', Rule::enum(ContactPlatform::class)],
            'sort' => ['nullable', Rule::in(['name', 'created_at', 'commissions_count'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? ($sort === 'name' ? 'asc' : 'desc');

        $clients = Client::query()
            ->withCount(['commissions', 'activeCommissions'])
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $like = Search::like($term);
                $query->where(fn (Builder $q) => $q
                    ->where('name', 'ilike', $like)
                    ->orWhere('email', 'ilike', $like)
                    ->orWhere('username', 'ilike', $like));
            })
            ->when($filters['platform'] ?? null, fn (Builder $q, string $platform) => $q->where('contact_platform', $platform))
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return ClientResource::collection($clients);
    }

    /**
     * Lista curta (id e nome) para campos de seleção.
     */
    public function options(): JsonResponse
    {
        Gate::authorize('viewAny', Client::class);

        $clients = Client::query()->orderBy('name')->limit(1000)->get(['id', 'name']);

        return response()->json(['data' => $clients->map(fn (Client $c) => ['id' => $c->id, 'name' => $c->name])]);
    }

    /**
     * Cadastra um cliente.
     */
    public function store(ClientRequest $request, CreateClient $create): JsonResponse
    {
        Gate::authorize('create', Client::class);

        $client = $create->handle($request->validated());

        return (new ClientResource($client->loadCount(['commissions', 'activeCommissions'])))->response()->setStatusCode(201);
    }

    /**
     * Detalhes do cliente.
     */
    public function show(Client $client): ClientResource
    {
        Gate::authorize('view', $client);

        return new ClientResource($client->loadCount(['commissions', 'activeCommissions']));
    }

    /**
     * Edita o cliente (PUT substitui, PATCH altera só os campos enviados).
     */
    public function update(ClientRequest $request, Client $client, UpdateClient $update): ClientResource
    {
        Gate::authorize('update', $client);

        $update->handle($client, $request->validated());

        return new ClientResource($client->loadCount(['commissions', 'activeCommissions']));
    }

    /**
     * Exclui o cliente (exclusão lógica). Recusa se houver comissão em andamento.
     */
    public function destroy(Client $client, DeleteClient $delete): Response
    {
        Gate::authorize('delete', $client);

        $delete->handle($client);

        return response()->noContent();
    }

    /**
     * Histórico do cliente e das comissões dele (mais recentes primeiro).
     */
    public function activity(Client $client): AnonymousResourceCollection
    {
        Gate::authorize('view', $client);

        $logs = ActivityLog::query()
            ->with('actor')
            ->where('client_id', $client->id)
            ->latest()
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return ActivityLogResource::collection($logs);
    }
}
