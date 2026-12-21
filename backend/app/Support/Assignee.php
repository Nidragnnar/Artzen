<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

// Filtro "responsável" das listas de comissões e tarefas
class Assignee
{
    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function filter(Builder $query, string $value, Request $request): Builder
    {
        return match (strtolower($value)) {
            'me' => $query->where('assignee_id', $request->user()?->getAuthIdentifier()),
            'none' => $query->whereNull('assignee_id'),
            default => $query->where('assignee_id', $value),
        };
    }
}
