<?php

namespace App\Services\Onboarding;

use App\Models\Client;
use App\Models\Commission;
use App\Models\PortfolioProfile;
use App\Models\StoredFile;
use App\Models\Transaction;
use App\Models\Workspace;

/**
 * Primeiros passos do estúdio, calculados a partir dos dados reais (nada é marcado à mão).
 */
class OnboardingChecklist
{
    /**
     * @return array{dismissed: bool, completed: bool, steps: list<array{key: string, done: bool}>}
     */
    public function for(Workspace $workspace): array
    {
        $ws = fn ($query) => $query->withoutGlobalScope('workspace')->where('workspace_id', $workspace->id);

        $steps = [
            ['key' => 'client', 'done' => $ws(Client::query())->exists()],
            ['key' => 'commission', 'done' => $ws(Commission::query())->exists()],
            ['key' => 'payment', 'done' => $ws(Transaction::query())->exists()],
            ['key' => 'file', 'done' => $ws(StoredFile::query())->exists()],
            ['key' => 'portfolio', 'done' => $ws(PortfolioProfile::query())->where('is_published', true)->exists()],
        ];

        return [
            'dismissed' => $workspace->onboarding_dismissed_at !== null,
            'completed' => collect($steps)->every(fn ($s) => $s['done']),
            'steps' => $steps,
        ];
    }
}
