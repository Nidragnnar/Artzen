<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\PortfolioItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Trabalho do portfólio. Privado (is_public = false) não aparece na página pública.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $title
 * @property ?string $description
 * @property ?string $category
 * @property bool $is_featured
 * @property bool $is_public
 * @property int $position
 * @property ?string $cover_file_id
 */
#[Fillable(['title', 'description', 'category', 'is_featured', 'is_public', 'cover_file_id'])]
class PortfolioItem extends Model
{
    /** @use HasFactory<PortfolioItemFactory> */
    use BelongsToWorkspace, HasFactory, HasUuids, SoftDeletes;

    protected $attributes = ['is_featured' => false, 'is_public' => true, 'position' => 0];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_public' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<StoredFile, $this>
     */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'cover_file_id');
    }

    /**
     * Imagens extras, em ordem.
     *
     * @return BelongsToMany<StoredFile, $this>
     */
    public function images(): BelongsToMany
    {
        return $this->belongsToMany(StoredFile::class, 'portfolio_item_files', 'portfolio_item_id', 'file_id')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    /**
     * @return MorphToMany<Tag, $this>
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->orderBy('name');
    }
}
