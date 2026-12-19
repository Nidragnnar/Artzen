<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\PortfolioProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Página pública do estúdio em /@slug.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $slug
 * @property string $display_name
 * @property ?string $bio
 * @property ?string $avatar_file_id
 * @property ?string $banner_file_id
 * @property list<array{label: string, url: string}> $social_links
 * @property bool $is_published
 */
#[Fillable(['slug', 'display_name', 'bio', 'avatar_file_id', 'banner_file_id', 'social_links', 'is_published'])]
class PortfolioProfile extends Model
{
    /** @use HasFactory<PortfolioProfileFactory> */
    use BelongsToWorkspace, HasFactory, HasUuids;

    // Caminhos que não podem virar @slug (rotas do app e palavras confusas)
    public const RESERVED = ['admin', 'api', 'app', 'artzen', 'login', 'register', 'settings', 'suporte', 'ajuda', 'vite', 'www'];

    protected $attributes = ['social_links' => '[]', 'is_published' => false];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<StoredFile, $this>
     */
    public function avatar(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'avatar_file_id');
    }

    /**
     * @return BelongsTo<StoredFile, $this>
     */
    public function banner(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'banner_file_id');
    }
}
