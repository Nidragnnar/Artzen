<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CommissionUpdateType;
use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\CommissionShareLink;
use App\Models\CommissionUpdate;
use App\Models\PortfolioProfile;
use App\Models\StoredFile;
use App\Models\Workspace;
use App\Services\Portal\PortalAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Portal do cliente (sem login). Só sai o que o artista liberou: nada de preço, pagamentos,
 * observações internas ou dados de outros clientes.
 */
class PortalController extends Controller
{
    public function __construct(private PortalAccess $portal) {}

    public function show(string $token): JsonResponse
    {
        [$link, $commission] = $this->resolve($token);
        $this->portal->touch($link);

        $updates = $commission->updates()
            ->withoutGlobalScope('workspace')
            ->where(fn ($q) => $q->where('visible_to_client', true)->orWhere('type', CommissionUpdateType::StatusChange))
            ->latest()->orderByDesc('id')->limit(100)->get();

        // Progresso: o mais recente entre as atualizações liberadas
        $progress = $updates->first(fn (CommissionUpdate $u) => $u->visible_to_client && $u->getAttribute('progress_percent') !== null);

        $workspace = Workspace::query()->find($commission->workspace_id);
        $artist = PortfolioProfile::query()->withoutGlobalScope('workspace')->where('workspace_id', $commission->workspace_id)->first();

        return $this->noStore(response()->json(['data' => [
            'artist' => [
                'name' => $artist->display_name ?? $workspace?->name,
                'portfolio_url' => $artist?->is_published ? '/@'.$artist->slug : null,
            ],
            'commission' => [
                'title' => $commission->title,
                'status' => $commission->status->value,
                'due_date' => $commission->due_date?->toDateString(),
                'progress_percent' => $progress?->getAttribute('progress_percent'),
                'delivery_info' => $commission->getAttribute('delivery_info'),
                'updated_at' => $commission->updated_at?->toIso8601ZuluString(),
            ],
            'updates' => $updates->map(fn (CommissionUpdate $u) => [
                'id' => $u->id,
                'type' => $u->type->value,
                // Nota de mudança de status só aparece se o artista liberou
                'body' => $u->visible_to_client ? $u->getAttribute('body') : null,
                'progress_percent' => $u->visible_to_client ? $u->getAttribute('progress_percent') : null,
                'from_status' => $u->from_status?->value,
                'to_status' => $u->to_status?->value,
                'created_at' => $u->created_at?->toIso8601ZuluString(),
            ])->values(),
            'files' => $this->portal->files($commission)->map(fn (StoredFile $f) => [
                'id' => $f->id,
                'name' => $f->original_name,
                'size' => $f->size_bytes,
                'is_image' => $f->isImage(),
                'width' => $f->width,
                'height' => $f->height,
                'preview_url' => $f->isImage() ? "/api/v1/portal/{$token}/files/{$f->id}" : null,
                'thumb_url' => $f->isImage() ? "/api/v1/portal/{$token}/files/{$f->id}?thumb=1" : null,
                'download_url' => "/api/v1/portal/{$token}/files/{$f->id}?download=1",
                'created_at' => $f->created_at?->toIso8601ZuluString(),
            ])->values(),
            'link' => ['expires_at' => $link->expires_at?->toIso8601ZuluString()],
        ]]));
    }

    public function file(Request $request, string $token, string $file): StreamedResponse
    {
        [, $commission] = $this->resolve($token);
        $stored = $this->portal->file($commission, $file) ?? abort(404);

        $download = $request->boolean('download') || ! $stored->isImage();
        $thumb = ! $download && $request->boolean('thumb') && $stored->thumb_path !== null;

        return Storage::disk($stored->disk)->response($stored->displayPath($thumb), $stored->original_name, [
            'Content-Type' => $download ? 'application/octet-stream' : ($thumb ? 'image/webp' : $stored->mime),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "default-src 'none'",
        ], $download ? 'attachment' : 'inline');
    }

    /**
     * Token desconhecido: 404. Revogado, expirado ou comissão apagada: 410, para o cliente saber que precisa de outro link.
     *
     * @return array{0: CommissionShareLink, 1: Commission}
     */
    private function resolve(string $token): array
    {
        $link = $this->portal->link($token) ?? abort(404, __('Link de acompanhamento não encontrado.'));
        $commission = $link->isActive() ? $this->portal->commission($link) : null;
        abort_if($commission === null, 410, __('Este link de acompanhamento não está mais ativo. Peça um novo ao artista.'));

        return [$link, $commission];
    }

    private function noStore(JsonResponse $response): JsonResponse
    {
        return $response->withHeaders(['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
    }
}
