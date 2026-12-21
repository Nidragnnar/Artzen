<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Commissions\ArchiveCommission;
use App\Actions\Commissions\ChangeCommissionStatus;
use App\Actions\Commissions\CreateCommission;
use App\Actions\Commissions\DeleteCommission;
use App\Actions\Commissions\DuplicateCommission;
use App\Actions\Commissions\UpdateCommission;
use App\Enums\CommissionStatus;
use App\Enums\Priority;
use App\Enums\TaskColumn;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Commissions\ChangeStatusRequest;
use App\Http\Requests\Commissions\CommissionRequest;
use App\Http\Resources\ActivityLogResource;
use App\Http\Resources\CommissionResource;
use App\Models\ActivityLog;
use App\Models\Commission;
use App\Models\CommissionUpdate;
use App\Support\Assignee;
use App\Support\Search;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CommissionController extends Controller
{
    /**
     * Comissões com filtros (status, cliente, prioridade, prazo, arquivadas), busca e ordenação.
     */
    public function index(Request $request, CurrentWorkspace $current): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Commission::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'array'],
            'status.*' => [Rule::enum(CommissionStatus::class)],
            'client_id' => ['nullable', 'uuid'],
            'priority' => ['nullable', Rule::enum(Priority::class)],
            'archived' => ['nullable', Rule::in(['exclude', 'only', 'include'])],
            'overdue' => ['nullable', 'boolean'],
            // me = comigo, none = sem responsável, ou o ID de alguém da equipe
            'assignee' => ['nullable', 'string', 'regex:/^(me|none|[0-9a-f-]{36})$/i'],
            'sort' => ['nullable', Rule::in(['created_at', 'due_date', 'price_amount', 'title', 'status_changed_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? ($sort === 'due_date' || $sort === 'title' ? 'asc' : 'desc');

        $commissions = $this->withListData(Commission::query())
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $like = Search::like($term);
                $query->where(fn (Builder $q) => $q
                    ->where('title', 'ilike', $like)
                    ->orWhere('category', 'ilike', $like)
                    ->orWhereHas('client', fn (Builder $c) => $c->where('name', 'ilike', $like)));
            })
            ->when($filters['status'] ?? null, fn (Builder $q, array $statuses) => $q->whereIn('status', $statuses))
            ->when($filters['client_id'] ?? null, fn (Builder $q, string $id) => $q->where('client_id', $id))
            ->when($filters['priority'] ?? null, fn (Builder $q, string $p) => $q->where('priority', $p))
            ->when($filters['assignee'] ?? null, fn (Builder $q, string $a) => Assignee::filter($q, $a, $request))
            ->when($request->boolean('overdue'), fn (Builder $q) => $q->overdue($current->today()))
            ->when(
                $filters['archived'] ?? 'exclude',
                fn (Builder $q, string $archived) => match ($archived) {
                    'only' => $q->whereNotNull('archived_at'),
                    'include' => $q,
                    default => $q->whereNull('archived_at'),
                },
            )
            // Sem prazo vai para o fim quando ordena por prazo
            ->when($sort === 'due_date', fn (Builder $q) => $q->orderByRaw("due_date $direction NULLS LAST"), fn (Builder $q) => $q->orderBy($sort, $direction))
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return CommissionResource::collection($commissions);
    }

    /**
     * Cria uma comissão (status inicial padrão: consulta).
     */
    public function store(CommissionRequest $request, CreateCommission $create): JsonResponse
    {
        Gate::authorize('create', Commission::class);

        $commission = $create->handle($request->validated());

        return (new CommissionResource($this->reload($commission)))->response()->setStatusCode(201);
    }

    /**
     * Detalhes da comissão.
     */
    public function show(Commission $commission): CommissionResource
    {
        Gate::authorize('view', $commission);

        return new CommissionResource($this->reload($commission));
    }

    /**
     * Edita os dados da comissão (não o status).
     */
    public function update(CommissionRequest $request, Commission $commission, UpdateCommission $update): CommissionResource
    {
        Gate::authorize('update', $commission);

        $update->handle($commission, $request->validated());

        return new CommissionResource($this->reload($commission));
    }

    /**
     * Exclui a comissão (exclusão lógica).
     */
    public function destroy(Commission $commission, DeleteCommission $delete): Response
    {
        Gate::authorize('delete', $commission);

        $delete->handle($commission);

        return response()->noContent();
    }

    /**
     * Muda o status, validando a transição.
     */
    public function changeStatus(ChangeStatusRequest $request, Commission $commission, ChangeCommissionStatus $change): CommissionResource
    {
        Gate::authorize('update', $commission);

        $change->handle($commission, CommissionStatus::from($request->string('status')->toString()), $request->input('note'));

        return new CommissionResource($this->reload($commission));
    }

    /**
     * Cria uma cópia como novo pedido.
     */
    public function duplicate(Commission $commission, DuplicateCommission $duplicate): JsonResponse
    {
        Gate::authorize('view', $commission);
        Gate::authorize('create', Commission::class);

        $copy = $duplicate->handle($commission);

        return (new CommissionResource($this->reload($copy)))->response()->setStatusCode(201);
    }

    /**
     * Arquiva (só concluídas, entregues ou canceladas).
     */
    public function archive(Commission $commission, ArchiveCommission $archive): CommissionResource
    {
        Gate::authorize('update', $commission);

        return new CommissionResource($this->reload($archive->archive($commission)));
    }

    /**
     * Desarquiva.
     */
    public function unarchive(Commission $commission, ArchiveCommission $archive): CommissionResource
    {
        Gate::authorize('update', $commission);

        return new CommissionResource($this->reload($archive->unarchive($commission)));
    }

    /**
     * Histórico da comissão (mais recentes primeiro).
     */
    public function activity(Commission $commission): AnonymousResourceCollection
    {
        Gate::authorize('view', $commission);

        $logs = ActivityLog::query()
            ->with('actor')
            ->where('subject_type', 'commission')
            ->where('subject_id', $commission->id)
            ->latest()
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return ActivityLogResource::collection($logs);
    }

    /**
     * Cliente, último progresso informado e contagem de tarefas.
     *
     * @param  Builder<Commission>  $query
     * @return Builder<Commission>
     */
    private function withListData(Builder $query): Builder
    {
        return $query
            ->with(['client', 'assignee'])
            ->withCount(['tasks', 'tasks as tasks_done_count' => fn (Builder $q) => $q->where('column', TaskColumn::Done)])
            // Situação de pagamento calculada das receitas ligadas (ADR 0009)
            ->withSum(['transactions as paid_amount' => fn (Builder $q) => $q->where('type', TransactionType::Income)->where('status', TransactionStatus::Paid)], 'amount')
            ->withSum(['transactions as pending_amount' => fn (Builder $q) => $q->where('type', TransactionType::Income)->where('status', TransactionStatus::Pending)], 'amount')
            ->addSelect(['progress_percent' => CommissionUpdate::query()
                ->select('progress_percent')
                ->whereColumn('commission_id', 'commissions.id')
                ->whereNotNull('progress_percent')
                ->latest()
                ->orderByDesc('id')
                ->limit(1),
            ]);
    }

    private function reload(Commission $commission): Commission
    {
        return $this->withListData(Commission::query())->whereKey($commission->id)->firstOrFail();
    }
}
