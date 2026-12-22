<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\StoredFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Arquivo da biblioteca (tabela files). O nome evita confusão com a facade File do Laravel.
 * Caminho, disco, tipo e tamanho são definidos pelo upload, nunca pelo formulário.
 *
 * @property string $id
 * @property ?string $commission_id
 * @property ?string $client_id
 * @property string $disk
 * @property string $path
 * @property ?string $thumb_path
 * @property string $original_name
 * @property string $mime
 * @property string $extension
 * @property int $size_bytes
 * @property ?int $width
 * @property ?int $height
 * @property bool $client_visible
 */
#[Fillable(['original_name', 'commission_id', 'client_id', 'client_visible'])]
class StoredFile extends Model
{
    /** @use HasFactory<StoredFileFactory> */
    use BelongsToWorkspace, HasFactory, HasUuids, SoftDeletes;

    // Tipos com prévia no navegador
    public const PREVIEWABLE = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];

    protected $table = 'files';

    protected $attributes = ['thumb_path' => null];

    /**
     * Caminho para listas e galerias: a miniatura quando existe, senão o original.
     */
    public function displayPath(bool $thumb): string
    {
        return $thumb && $this->thumb_path !== null ? $this->thumb_path : $this->path;
    }

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'client_visible' => 'boolean',
        ];
    }

    /**
     * Imagem que o navegador consegue mostrar (PSD é imagem, mas não tem prévia).
     */
    public function isImage(): bool
    {
        return in_array($this->mime, self::PREVIEWABLE, true);
    }

    /**
     * @return BelongsTo<Commission, $this>
     */
    public function commission(): BelongsTo
    {
        return $this->belongsTo(Commission::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return MorphToMany<Tag, $this>
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->orderBy('name');
    }
}
