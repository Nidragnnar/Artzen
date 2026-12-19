<?php

namespace App\Actions\Workspaces;

use App\Enums\Currency;
use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateWorkspace
{
    /**
     * Cria o workspace e registra o dono como membro "owner".
     */
    public function handle(
        User $owner,
        string $name,
        Currency $currency = Currency::BRL,
        string $timezone = 'America/Sao_Paulo',
    ): Workspace {
        return DB::transaction(function () use ($owner, $name, $currency, $timezone) {
            $workspace = new Workspace([
                'name' => $name,
                'default_currency' => $currency,
                'timezone' => $timezone,
            ]);
            $workspace->owner_id = $owner->getKey();
            $workspace->slug = $this->uniqueSlug($name);
            $workspace->save();

            $workspace->members()->attach($owner->getKey(), ['role' => WorkspaceRole::Owner->value]);

            return $workspace;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'workspace', 120, '');

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (Workspace::withTrashed()->where('slug', $slug)->exists());

        return $slug;
    }
}
