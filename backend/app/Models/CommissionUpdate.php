<?php

namespace App\Models;

use App\Enums\CommissionStatus;
use App\Enums\CommissionUpdateType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property CommissionUpdateType $type
 * @property ?CommissionStatus $from_status
 * @property ?CommissionStatus $to_status
 */
#[Fillable(['type', 'body', 'progress_percent', 'visible_to_client', 'from_status', 'to_status', 'author_id'])]
class CommissionUpdate extends Model
{
    use BelongsToWorkspace, HasUuids;

    protected function casts(): array
    {
        return [
            'type' => CommissionUpdateType::class,
            'from_status' => CommissionStatus::class,
            'to_status' => CommissionStatus::class,
            'progress_percent' => 'integer',
            'visible_to_client' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Commission, $this>
     */
    public function commission(): BelongsTo
    {
        return $this->belongsTo(Commission::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
