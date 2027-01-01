<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $auction_id
 * @property int $user_id
 * @property int $total_metal_eq
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Auction $auction
 * @property-read User $user
 * @method static Builder<static>|AuctionBid newModelQuery()
 * @method static Builder<static>|AuctionBid newQuery()
 * @method static Builder<static>|AuctionBid query()
 */
class AuctionBid extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'auction_id',
        'user_id',
        'total_metal_eq',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'auction_id' => 'integer',
            'user_id' => 'integer',
            'total_metal_eq' => 'integer',
        ];
    }

    /**
     * Get the auction this bid belongs to.
     *
     * @return BelongsTo<Auction, $this>
     */
    public function auction(): BelongsTo
    {
        return $this->belongsTo(Auction::class);
    }

    /**
     * Get the bidder user.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
