<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $planet_id
 * @property string $item_ref
 * @property string $group_key
 * @property string $tier
 * @property int $bonus_value
 * @property int|null $duration
 * @property int $started_at
 * @property int|null $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @method static Builder<static>|ActiveItem newModelQuery()
 * @method static Builder<static>|ActiveItem newQuery()
 * @method static Builder<static>|ActiveItem query()
 * @method static Builder<static>|ActiveItem active(int|null $timestamp = null)
 */
class ActiveItem extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'planet_id',
        'item_ref',
        'group_key',
        'tier',
        'bonus_value',
        'duration',
        'started_at',
        'expires_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'planet_id' => 'integer',
            'bonus_value' => 'integer',
            'duration' => 'integer',
            'started_at' => 'integer',
            'expires_at' => 'integer',
        ];
    }

    /**
     * Get the user that owns this active item.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the planet this item is active on (null for account-wide items).
     *
     * @return BelongsTo<Planet, $this>
     */
    public function planet(): BelongsTo
    {
        return $this->belongsTo(Planet::class);
    }

    /**
     * Scope query to currently active (permanent or unexpired) items.
     *
     * @param Builder<ActiveItem> $query
     * @param int|null $timestamp
     * @return Builder<ActiveItem>
     */
    public function scopeActive(Builder $query, int|null $timestamp = null): Builder
    {
        $now = $timestamp ?? (int) Date::now()->timestamp;

        return $query->where(function (Builder $q) use ($now) {
            $q->whereNull('expires_at')
                ->orWhere('expires_at', '>', $now);
        });
    }
}
