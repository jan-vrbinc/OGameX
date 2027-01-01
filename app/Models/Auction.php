<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $item_ref
 * @property string $item_rarity
 * @property int $starts_at
 * @property int $ends_at
 * @property int|null $settled_at
 * @property string $status
 * @property int $current_sum
 * @property int $bids_count
 * @property int|null $highest_bidder_id
 * @property int|null $winner_user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $highestBidder
 * @property-read User|null $winner
 * @property-read Collection<int, AuctionBid> $bids
 * @method static Builder<static>|Auction newModelQuery()
 * @method static Builder<static>|Auction newQuery()
 * @method static Builder<static>|Auction query()
 */
class Auction extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_FINISHED = 'finished';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'item_ref',
        'item_rarity',
        'starts_at',
        'ends_at',
        'settled_at',
        'status',
        'current_sum',
        'bids_count',
        'highest_bidder_id',
        'winner_user_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'integer',
            'ends_at' => 'integer',
            'settled_at' => 'integer',
            'current_sum' => 'integer',
            'bids_count' => 'integer',
            'highest_bidder_id' => 'integer',
            'winner_user_id' => 'integer',
        ];
    }

    /**
     * Get the current highest bidder.
     *
     * @return BelongsTo<User, $this>
     */
    public function highestBidder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'highest_bidder_id');
    }

    /**
     * Get the auction winner.
     *
     * @return BelongsTo<User, $this>
     */
    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_user_id');
    }

    /**
     * Get all bid tallies placed on this auction.
     *
     * @return HasMany<AuctionBid, $this>
     */
    public function bids(): HasMany
    {
        return $this->hasMany(AuctionBid::class);
    }
}
