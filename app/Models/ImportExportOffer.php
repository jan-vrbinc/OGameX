<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property Carbon $offer_date
 * @property string $rarity
 * @property string $item_ref
 * @property int $price_metal_eq
 * @property int $bargains_used
 * @property string $status
 * @property int|null $purchased_at
 * @property int|null $claimed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @method static Builder<static>|ImportExportOffer newModelQuery()
 * @method static Builder<static>|ImportExportOffer newQuery()
 * @method static Builder<static>|ImportExportOffer query()
 */
class ImportExportOffer extends Model
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_PURCHASED = 'purchased';
    public const STATUS_CLAIMED = 'claimed';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'offer_date',
        'rarity',
        'item_ref',
        'price_metal_eq',
        'bargains_used',
        'status',
        'purchased_at',
        'claimed_at',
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
            'offer_date' => 'date',
            'price_metal_eq' => 'integer',
            'bargains_used' => 'integer',
            'purchased_at' => 'integer',
            'claimed_at' => 'integer',
        ];
    }

    /**
     * Get the user who owns this daily offer.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
