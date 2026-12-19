<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Link de acompanhamento do cliente. O token em claro só existe na criação;
 * o banco guarda o SHA-256 (vazamento do banco não revela links válidos).
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $commission_id
 * @property string $token_hash
 * @property ?string $label
 * @property ?CarbonImmutable $expires_at
 * @property ?CarbonImmutable $revoked_at
 * @property ?CarbonImmutable $last_accessed_at
 * @property int $access_count
 */
class CommissionShareLink extends Model
{
    use BelongsToWorkspace, HasUuids;

    // Campos definidos só pelo sistema (forceFill)
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
            'last_accessed_at' => 'immutable_datetime',
            'access_count' => 'integer',
        ];
    }

    public static function newToken(): string
    {
        return Str::random(48);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /**
     * @return BelongsTo<Commission, $this>
     */
    public function commission(): BelongsTo
    {
        return $this->belongsTo(Commission::class);
    }
}
