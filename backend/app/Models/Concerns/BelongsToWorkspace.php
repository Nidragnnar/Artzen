<?php

namespace App\Models\Concerns;

use App\Models\Workspace;
use App\Support\Workspace\CurrentWorkspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Escopo obrigatório de workspace (ADR 0005/0008).
 * Com um workspace ativo na requisição, toda consulta filtra por ele e todo registro novo
 * nasce nele. Busca por id de outro workspace (rota, filtro, vínculo) simplesmente não acha nada.
 *
 * @property string $workspace_id
 */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope('workspace', function (Builder $query) {
            $current = app(CurrentWorkspace::class);
            if ($current->has()) {
                $query->where($query->qualifyColumn('workspace_id'), $current->id());
            }
        });

        static::creating(function (self $model) {
            $current = app(CurrentWorkspace::class);
            if (empty($model->workspace_id) && $current->has()) {
                $model->workspace_id = $current->id();
            }
        });
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
