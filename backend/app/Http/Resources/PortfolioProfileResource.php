<?php

namespace App\Http\Resources;

use App\Models\PortfolioProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PortfolioProfile
 */
class PortfolioProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'display_name' => $this->display_name,
            'bio' => $this->bio,
            'avatar_file_id' => $this->avatar_file_id,
            'banner_file_id' => $this->banner_file_id,
            'avatar' => $this->whenLoaded('avatar', fn () => $this->avatar ? new StoredFileResource($this->avatar) : null),
            'banner' => $this->whenLoaded('banner', fn () => $this->banner ? new StoredFileResource($this->banner) : null),
            'social_links' => $this->social_links,
            'is_published' => $this->is_published,
            'public_url' => '/@'.$this->slug,
            'updated_at' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
