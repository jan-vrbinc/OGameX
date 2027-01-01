<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $event_key
 * @property int $count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @method static Builder|UserDirectiveEvent newModelQuery()
 * @method static Builder|UserDirectiveEvent newQuery()
 * @method static Builder|UserDirectiveEvent query()
 * @mixin \Eloquent
 */
#[Fillable([
    'user_id',
    'event_key',
    'count',
])]
class UserDirectiveEvent extends Model
{
    /**
     * Get the user that owns the event.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
