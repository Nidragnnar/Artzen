<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Commissions\AddCommissionUpdate;
use App\Enums\CommissionUpdateType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Commissions\StoreCommissionUpdateRequest;
use App\Http\Resources\CommissionUpdateResource;
use App\Models\Commission;
use App\Models\CommissionUpdate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Atualizações da comissão: notas, progresso e mudanças de status (estas criadas automaticamente).
 */
class CommissionUpdateController extends Controller
{
    /**
     * Linha do tempo da comissão (mais recentes primeiro).
     */
    public function index(Commission $commission): AnonymousResourceCollection
    {
        Gate::authorize('view', $commission);

        return CommissionUpdateResource::collection(
            $commission->updates()->with('author')->latest()->orderByDesc('id')->limit(200)->get(),
        );
    }

    /**
     * Adiciona uma nota ou atualização de progresso.
     */
    public function store(StoreCommissionUpdateRequest $request, Commission $commission, AddCommissionUpdate $add): JsonResponse
    {
        Gate::authorize('update', $commission);

        /** @var array{body?: string|null, progress_percent?: int|null, visible_to_client?: bool} $data */
        $data = $request->validated();
        $update = $add->handle($commission, $data);

        return (new CommissionUpdateResource($update->load('author')))->response()->setStatusCode(201);
    }

    /**
     * Mostra ou esconde a atualização no portal do cliente.
     */
    public function update(Request $request, Commission $commission, CommissionUpdate $update): CommissionUpdateResource
    {
        Gate::authorize('update', $commission);

        $data = $request->validate(['visible_to_client' => ['required', 'boolean']]);
        $update->forceFill($data)->save();

        return new CommissionUpdateResource($update->load('author'));
    }

    /**
     * Remove uma nota ou progresso. Mudanças de status ficam no histórico.
     */
    public function destroy(Commission $commission, CommissionUpdate $update): Response
    {
        Gate::authorize('update', $commission);

        if ($update->type === CommissionUpdateType::StatusChange) {
            throw ValidationException::withMessages(['update' => __('Mudanças de status não podem ser apagadas.')]);
        }

        $update->delete();

        return response()->noContent();
    }
}
