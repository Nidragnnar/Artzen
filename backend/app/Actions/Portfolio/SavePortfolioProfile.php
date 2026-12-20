<?php

namespace App\Actions\Portfolio;

use App\Models\PortfolioProfile;
use App\Services\Activity\ActivityLogger;
use App\Services\Billing\WorkspacePlan;
use Illuminate\Support\Facades\DB;

/**
 * Cria ou atualiza o perfil público do workspace. Publicar e despublicar ficam no histórico.
 */
class SavePortfolioProfile
{
    public function __construct(private ActivityLogger $activity, private WorkspacePlan $plan) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): PortfolioProfile
    {
        return DB::transaction(function () use ($data) {
            $profile = PortfolioProfile::query()->firstOrNew();
            $wasPublished = $profile->exists && $profile->is_published;
            $profile->fill($data);
            if ($profile->isDirty('banner_file_id') && $profile->banner_file_id !== null) {
                $this->plan->requireCurrent('portfolio_custom');
            }
            $profile->save();

            if ($profile->is_published !== $wasPublished) {
                $this->activity->log($profile->is_published ? 'portfolio.published' : 'portfolio.unpublished', $profile, [
                    'slug' => $profile->slug,
                ]);
            }

            return $profile;
        });
    }
}
