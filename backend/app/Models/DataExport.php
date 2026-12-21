<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Exportação dos dados de uma conta (LGPD). Não pertence a um workspace: é do usuário.
 *
 * @property string $id
 * @property string $user_id
 * @property string $status pending, ready ou failed
 * @property ?string $disk
 * @property ?string $path
 * @property ?int $size_bytes
 * @property ?CarbonImmutable $completed_at
 * @property ?CarbonImmutable $expires_at
 * @property CarbonImmutable $created_at
 */
class DataExport extends Model
{
    use HasUuids;

    // Campos definidos só pelo sistema (forceFill)
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'completed_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function downloadable(): bool
    {
        return $this->status === 'ready' && $this->expires_at?->isFuture() === true;
    }
}
