<?php

namespace App\Models;

use App\Enums\CommissionStatus;
use App\Enums\ContactPlatform;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $name
 * @property ?ContactPlatform $contact_platform
 */
#[Fillable(['name', 'email', 'username', 'contact_platform', 'phone', 'notes'])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use BelongsToWorkspace, HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'contact_platform' => ContactPlatform::class,
        ];
    }

    /**
     * @return HasMany<Commission, $this>
     */
    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }

    /**
     * @return HasMany<Commission, $this>
     */
    public function activeCommissions(): HasMany
    {
        return $this->commissions()->whereIn('status', CommissionStatus::activeValues());
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * @return HasMany<StoredFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(StoredFile::class);
    }
}
