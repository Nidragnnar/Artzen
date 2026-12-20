<?php

namespace App\Services\Portfolio;

use App\Models\PortfolioItem;
use App\Models\PortfolioProfile;
use App\Models\StoredFile;
use App\Models\Workspace;
use App\Services\Billing\WorkspacePlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Leitura do portfólio público, sem sessão nem workspace ativo.
 * Só perfis publicados, só trabalhos públicos, só imagens usadas neles.
 */
class PublicPortfolio
{
    public function __construct(private WorkspacePlan $plans) {}

    public function profile(string $slug): ?PortfolioProfile
    {
        $profile = PortfolioProfile::query()
            ->withoutGlobalScope('workspace')
            ->where('slug', mb_strtolower($slug))
            ->where('is_published', true)
            ->first();

        // Banner é do plano Pro: fora dele, some da página (o dado fica guardado)
        if ($profile !== null && ! $this->isCustom($profile)) {
            $profile->banner_file_id = null;
        }

        return $profile;
    }

    // Portfólio personalizado (banner e sem a marca Artzen no rodapé)
    public function isCustom(PortfolioProfile $profile): bool
    {
        $workspace = Workspace::query()->find($profile->workspace_id);

        return $workspace !== null && $this->plans->has($workspace, 'portfolio_custom');
    }

    /**
     * @return Collection<int, PortfolioItem>
     */
    public function items(PortfolioProfile $profile): Collection
    {
        return $this->publicItems($profile)
            ->with(['tags' => fn ($q) => $q->withoutGlobalScope('workspace')])
            ->orderBy('position')
            ->orderBy('created_at')
            ->limit(500)
            ->get();
    }

    public function item(PortfolioProfile $profile, string $id): ?PortfolioItem
    {
        return $this->publicItems($profile)
            ->with([
                'images' => fn ($q) => $q->withoutGlobalScope('workspace')->whereIn('mime', StoredFile::PREVIEWABLE),
                'tags' => fn ($q) => $q->withoutGlobalScope('workspace'),
            ])
            ->whereKey($id)
            ->first();
    }

    /**
     * Imagem que pode sair na página pública: avatar, banner, capa ou imagem extra de trabalho público.
     */
    public function publicImage(PortfolioProfile $profile, string $fileId): ?StoredFile
    {
        $used = in_array($fileId, [$profile->avatar_file_id, $profile->banner_file_id], true)
            || $this->publicItems($profile)->where('cover_file_id', $fileId)->exists()
            || $this->publicItems($profile)->whereHas('images', fn ($q) => $q->withoutGlobalScope('workspace')->whereKey($fileId))->exists();

        if (! $used) {
            return null;
        }

        return StoredFile::query()
            ->withoutGlobalScope('workspace')
            ->where('workspace_id', $profile->workspace_id)
            ->whereIn('mime', StoredFile::PREVIEWABLE)
            ->whereKey($fileId)
            ->first();
    }

    /**
     * @return Builder<PortfolioItem>
     */
    private function publicItems(PortfolioProfile $profile)
    {
        return PortfolioItem::query()
            ->withoutGlobalScope('workspace')
            ->where('workspace_id', $profile->workspace_id)
            ->where('is_public', true)
            ->whereNotNull('cover_file_id');
    }
}
