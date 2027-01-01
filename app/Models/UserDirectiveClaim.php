<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $claim_type
 * @property int $target_id
 * @property Carbon $claimed_at
 * @property-read User $user
 * @method static Builder|UserDirectiveClaim newModelQuery()
 * @method static Builder|UserDirectiveClaim newQuery()
 * @method static Builder|UserDirectiveClaim query()
 * @mixin \Eloquent
 */
#[Fillable([
    'user_id',
    'claim_type',
    'target_id',
    'claimed_at',
])]
#[WithoutTimestamps]
class UserDirectiveClaim extends Model
{
    public const TYPE_TASK = 'task';
    public const TYPE_CHAPTER = 'chapter';

    /**
     * Get the user that owns the claim.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'claimed_at' => 'datetime',
        ];
    }
}
