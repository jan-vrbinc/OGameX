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
 * @property int $special_offer_id
 * @property string $item_ref
 * @property int $discount_percent
 * @property int $price_paid
 * @property int $purchased_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read ShopSpecialOffer $offer
 * @method static Builder<static>|ShopSpecialOfferPurchase newModelQuery()
 * @method static Builder<static>|ShopSpecialOfferPurchase newQuery()
 * @method static Builder<static>|ShopSpecialOfferPurchase query()
 */
#[Fillable([
    'user_id',
    'special_offer_id',
    'item_ref',
    'discount_percent',
    'price_paid',
    'purchased_at',
])]
class ShopSpecialOfferPurchase extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'special_offer_id' => 'integer',
            'discount_percent' => 'integer',
            'price_paid' => 'integer',
            'purchased_at' => 'integer',
        ];
    }

    /**
     * Get the user who claimed this offer.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the special offer that was claimed.
     *
     * @return BelongsTo<ShopSpecialOffer, $this>
     */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(ShopSpecialOffer::class, 'special_offer_id');
    }
}
