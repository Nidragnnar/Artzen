<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Finance\SaveTransaction;
use App\Enums\Currency;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\TransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    /**
     * Histórico financeiro com filtros (período, tipo, situação, moeda, comissão, cliente, busca).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Transaction::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(TransactionType::class)],
            'status' => ['nullable', Rule::enum(TransactionStatus::class)],
            'currency' => ['nullable', Rule::enum(Currency::class)],
            'commission_id' => ['nullable', 'uuid'],
            'client_id' => ['nullable', 'uuid'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', Rule::in(['occurred_on', 'amount', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $sort = $filters['sort'] ?? 'occurred_on';

        $transactions = Transaction::query()
            ->with(['commission', 'client'])
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $like = Search::like($term);
                $query->where(fn (Builder $q) => $q->where('description', 'ilike', $like)->orWhere('category', 'ilike', $like));
            })
            ->when($filters['type'] ?? null, fn (Builder $q, string $v) => $q->where('type', $v))
            ->when($filters['status'] ?? null, fn (Builder $q, string $v) => $q->where('status', $v))
            ->when($filters['currency'] ?? null, fn (Builder $q, string $v) => $q->where('currency', $v))
            ->when($filters['commission_id'] ?? null, fn (Builder $q, string $v) => $q->where('commission_id', $v))
            ->when($filters['client_id'] ?? null, fn (Builder $q, string $v) => $q->where('client_id', $v))
            ->when($filters['from'] ?? null, fn (Builder $q, string $v) => $q->where('occurred_on', '>=', $v))
            ->when($filters['to'] ?? null, fn (Builder $q, string $v) => $q->where('occurred_on', '<=', $v))
            ->orderBy($sort, $filters['direction'] ?? 'desc')
            ->orderByDesc('created_at')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return TransactionResource::collection($transactions);
    }

    /**
     * Registra receita ou despesa (pagamento de comissão = receita ligada a ela).
     */
    public function store(TransactionRequest $request, SaveTransaction $save): JsonResponse
    {
        Gate::authorize('create', Transaction::class);

        $transaction = $save->handle($request->validated());

        return (new TransactionResource($transaction->load(['commission', 'client'])))->response()->setStatusCode(201);
    }

    public function show(Transaction $transaction): TransactionResource
    {
        Gate::authorize('view', $transaction);

        return new TransactionResource($transaction->load(['commission', 'client']));
    }

    public function update(TransactionRequest $request, Transaction $transaction, SaveTransaction $save): TransactionResource
    {
        Gate::authorize('update', $transaction);

        $save->handle($request->validated(), $transaction);

        return new TransactionResource($transaction->load(['commission', 'client']));
    }

    public function destroy(Transaction $transaction, SaveTransaction $save): Response
    {
        Gate::authorize('delete', $transaction);

        $save->delete($transaction);

        return response()->noContent();
    }
}
