<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Portal\CreateShareLink;
use App\Http\Controllers\Controller;
use App\Http\Resources\ShareLinkResource;
use App\Models\Commission;
use App\Models\CommissionShareLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Links de acompanhamento da comissão (portal do cliente).
 */
class ShareLinkController extends Controller
{
    public function index(Commission $commission): AnonymousResourceCollection
    {
        Gate::authorize('view', $commission);

        return ShareLinkResource::collection($commission->shareLinks()->latest()->orderByDesc('id')->limit(50)->get());
    }

    /**
     * Cria o link; a resposta traz o endereço completo uma única vez.
     */
    public function store(Request $request, Commission $commission, CreateShareLink $create): JsonResponse
    {
        Gate::authorize('update', $commission);
        abort_if($commission->trashed(), 404);

        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'expires_in_days' => ['nullable', 'integer', Rule::in([7, 30, 90, 365])],
        ]);
        [$link, $token] = $create->handle($commission, $data['label'] ?? null, $data['expires_in_days'] ?? null);

        return (new ShareLinkResource($link))->additional(['url' => '/portal/'.$token])->response()->setStatusCode(201);
    }

    /**
     * Revoga (o link para de funcionar na hora, mas fica na lista).
     */
    public function destroy(Commission $commission, CommissionShareLink $shareLink, CreateShareLink $create): ShareLinkResource
    {
        Gate::authorize('update', $commission);

        $create->revoke($shareLink);

        return new ShareLinkResource($shareLink->refresh());
    }
}
