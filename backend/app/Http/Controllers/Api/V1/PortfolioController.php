<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Portfolio\SavePortfolioItem;
use App\Actions\Portfolio\SavePortfolioProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portfolio\PortfolioItemRequest;
use App\Http\Requests\Portfolio\PortfolioProfileRequest;
use App\Http\Resources\PortfolioItemResource;
use App\Http\Resources\PortfolioProfileResource;
use App\Models\PortfolioItem;
use App\Models\PortfolioProfile;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Portfólio do workspace: perfil público (/@slug) e trabalhos da galeria.
 */
class PortfolioController extends Controller
{
    /**
     * Perfil (null se ainda não criado) e uma sugestão de endereço.
     */
    public function show(CurrentWorkspace $current): JsonResponse
    {
        Gate::authorize('viewAny', PortfolioItem::class);

        $profile = PortfolioProfile::query()->with(['avatar', 'banner'])->first();

        return response()->json([
            'data' => $profile ? new PortfolioProfileResource($profile) : null,
            'suggested_slug' => $profile ? null : $this->suggestSlug($current->workspace()->name),
        ]);
    }

    /**
     * Cria ou atualiza o perfil (PUT idempotente: sempre 200).
     */
    public function save(PortfolioProfileRequest $request, SavePortfolioProfile $save): JsonResponse
    {
        Gate::authorize('create', PortfolioItem::class);

        $profile = $save->handle($request->validated())->load(['avatar', 'banner']);

        return (new PortfolioProfileResource($profile))->response()->setStatusCode(200);
    }

    /**
     * Trabalhos na ordem da galeria (públicos e privados).
     */
    public function items(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', PortfolioItem::class);

        return PortfolioItemResource::collection(
            PortfolioItem::query()->with(['cover', 'images', 'tags'])->orderBy('position')->orderBy('created_at')->limit(500)->get(),
        );
    }

    public function storeItem(PortfolioItemRequest $request, SavePortfolioItem $save): JsonResponse
    {
        Gate::authorize('create', PortfolioItem::class);

        $item = $save->handle($request->validated());

        return (new PortfolioItemResource($item->load(['cover', 'images', 'tags'])))->response()->setStatusCode(201);
    }

    public function showItem(PortfolioItem $item): PortfolioItemResource
    {
        Gate::authorize('view', $item);

        return new PortfolioItemResource($item->load(['cover', 'images', 'tags']));
    }

    public function updateItem(PortfolioItemRequest $request, PortfolioItem $item, SavePortfolioItem $save): PortfolioItemResource
    {
        Gate::authorize('update', $item);

        return new PortfolioItemResource($save->handle($request->validated(), $item)->load(['cover', 'images', 'tags']));
    }

    public function destroyItem(PortfolioItem $item): Response
    {
        Gate::authorize('delete', $item);

        $item->tags()->detach();
        $item->delete();

        return response()->noContent();
    }

    /**
     * Nova ordem da galeria: lista completa de ids, na ordem desejada.
     */
    public function reorder(Request $request, SavePortfolioItem $save): Response
    {
        Gate::authorize('create', PortfolioItem::class);

        $data = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['uuid', 'distinct', Rule::exists('portfolio_items', 'id')->where('workspace_id', app(CurrentWorkspace::class)->id())->whereNull('deleted_at')],
        ]);
        $save->reorder($data['ids']);

        return response()->noContent();
    }

    private function suggestSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 26, '') ?: 'estudio';
        $slug = $base;
        for ($i = 2; PortfolioProfile::query()->withoutGlobalScope('workspace')->where('slug', $slug)->exists() || in_array($slug, PortfolioProfile::RESERVED, true); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
