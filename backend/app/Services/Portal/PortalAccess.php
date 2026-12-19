<?php

namespace App\Services\Portal;

use App\Models\Commission;
use App\Models\CommissionShareLink;
use App\Models\StoredFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Leitura do portal do cliente a partir do token do link, sem sessão nem workspace ativo.
 * Tudo é filtrado pela comissão do link: nada de outros pedidos ou clientes.
 */
class PortalAccess
{
    /**
     * Link encontrado (ativo ou não) ou null se o token não existe.
     */
    public function link(string $token): ?CommissionShareLink
    {
        return CommissionShareLink::query()
            ->withoutGlobalScope('workspace')
            ->where('token_hash', CommissionShareLink::hashToken($token))
            ->first();
    }

    public function commission(CommissionShareLink $link): ?Commission
    {
        return Commission::query()->withoutGlobalScope('workspace')
            ->where('workspace_id', $link->workspace_id)
            ->whereKey($link->commission_id)
            ->first();
    }

    /**
     * @return Collection<int, StoredFile>
     */
    public function files(Commission $commission): Collection
    {
        return $this->visibleFiles($commission)->orderByDesc('created_at')->limit(100)->get();
    }

    public function file(Commission $commission, string $fileId): ?StoredFile
    {
        return $this->visibleFiles($commission)->whereKey($fileId)->first();
    }

    public function touch(CommissionShareLink $link): void
    {
        CommissionShareLink::query()->withoutGlobalScope('workspace')->whereKey($link->id)->update([
            'last_accessed_at' => now(),
            'access_count' => $link->access_count + 1,
        ]);
    }

    /**
     * @return Builder<StoredFile>
     */
    private function visibleFiles(Commission $commission): Builder
    {
        return StoredFile::query()->withoutGlobalScope('workspace')
            ->where('workspace_id', $commission->workspace_id)
            ->where('commission_id', $commission->id)
            ->where('client_visible', true);
    }
}
