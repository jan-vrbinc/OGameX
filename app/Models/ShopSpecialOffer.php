<?php

namespace OGame\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon $offer_date
 * @property int $slot_order
 * @property string $item_ref
 * @property string $rarity
 * @property int $discount_percent
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @method static Builder<static>|ShopSpecialOffer newModelQuery()
 * @method static Builder<static>|ShopSpecialOffer newQuery()
 * @method static Builder<static>|ShopSpecialOffer query()
 */
#[Fillable([
    'offer_date',
    'slot_order',
    'item_ref',
    'rarity',
    'discount_percent',
])]
class ShopSpecialOffer extends Model
{
    public const KEY_PREFIX = 'so_';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'offer_date' => 'date',
            'slot_order' => 'integer',
            'discount_percent' => 'integer',
        ];
    }

    /**
     * Return the synthetic client key used inside the Special offers tab.
     */
    public function offerKey(): string
    {
        return self::KEY_PREFIX . $this->id;
    }

    /**
     * Get per-user purchase claims for this offer.
     *
     * @return HasMany<ShopSpecialOfferPurchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(ShopSpecialOfferPurchase::class, 'special_offer_id');
    }
}
