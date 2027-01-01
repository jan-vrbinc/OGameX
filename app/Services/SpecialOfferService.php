<?php

namespace OGame\Services;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Models\ShopSpecialOffer;
use OGame\Models\ShopSpecialOfferPurchase;
use OGame\Models\User;
use RuntimeException;

/**
 * Manages global daily shop Special Offers (resetting at 00:00 Europe/Ljubljana):
 * 1-9 distinct buyable items shared by all players, rarity-weighted identically to
 * Import / Export, with strictly decreasing weights for 10%-90% discounts (step 10).
 */
class SpecialOfferService
{
    public const MIN_ITEMS = 1;
    public const MAX_ITEMS = 9;

    /**
     * Weighted discount distribution (sums to 100): larger discounts are strictly rarer.
     *
     * @var array<int, int>
     */
    public const DISCOUNT_WEIGHTS = [
        10 => 25,
        20 => 20,
        30 => 16,
        40 => 12,
        50 => 9,
        60 => 7,
        70 => 5,
        80 => 4,
        90 => 2,
    ];

    /**
     * Extra percentage-point discount added on top of the rolled discount per rarity tier (capped at 90%).
     *
     * @var array<string, int>
     */
    public const RARITY_DISCOUNT_BONUS = [
        'common' => 20,   // Bronze
        'uncommon' => 10, // Silver
        'rare' => 0,      // Gold
        'epic' => 0,      // Platinum
    ];

    /**
     * Memoized pool of all buyable shop items grouped by rarity.
     *
     * @var array<string, list<array<string, mixed>>>|null
     */
    private array|null $buyablePoolByRarity = null;

    public function __construct(
        private ItemCatalogService $catalog,
        private MerchantItemPoolService $poolService,
    ) {
    }

    /**
     * Return today's Europe/Ljubljana date string (Y-m-d).
     */
    public function getTodayDateString(): string
    {
        return Date::now(MerchantItemPoolService::TIMEZONE)->toDateString();
    }

    /**
     * Return all buyable shop items grouped by rarity.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function getBuyablePoolByRarity(): array
    {
        if ($this->buyablePoolByRarity !== null) {
            return $this->buyablePoolByRarity;
        }

        $grouped = [
            'common' => [],
            'uncommon' => [],
            'rare' => [],
            'epic' => [],
        ];

        foreach ($this->catalog->all() as $definition) {
            if (!$definition['buyable'] || $definition['coming_soon']) {
                continue;
            }

            $rarity = (string) $definition['rarity'];
            if (!isset($grouped[$rarity])) {
                continue;
            }

            $grouped[$rarity][] = $definition;
        }

        $this->buyablePoolByRarity = $grouped;

        return $this->buyablePoolByRarity;
    }

    /**
     * Roll a weighted discount percentage (10-90, divisible by 10), adding the rarity bonus
     * (+20% for Bronze/common, +10% for Silver/uncommon) and capping at 90%.
     */
    public function pickDiscountPercent(string|null $rarity = null): int
    {
        $totalWeight = array_sum(self::DISCOUNT_WEIGHTS);
        $roll = random_int(1, $totalWeight);
        $cumulative = 0;
        $discount = 10;

        foreach (self::DISCOUNT_WEIGHTS as $candidate => $weight) {
            $cumulative += $weight;
            if ($roll <= $cumulative) {
                $discount = $candidate;
                break;
            }
        }

        $bonus = $rarity !== null ? (self::RARITY_DISCOUNT_BONUS[$rarity] ?? 0) : 0;

        return min(90, $discount + $bonus);
    }

    /**
     * Compute the discounted Dark Matter price (never rounds a positive price down to 0).
     */
    public function calculateDiscountedPrice(int $regularPrice, int $discountPercent): int
    {
        if ($regularPrice <= 0) {
            return 0;
        }

        $clampedDiscount = min(90, max(10, $discountPercent));

        return max(1, (int) round($regularPrice * (100 - $clampedDiscount) / 100));
    }

    /**
     * Return today's global Special Offers, generating them atomically once per day.
     *
     * @return Collection<int, ShopSpecialOffer>
     */
    public function getOrCreateTodayOffers(): Collection
    {
        $today = $this->getTodayDateString();
        $existing = ShopSpecialOffer::whereDate('offer_date', $today)
            ->orderBy('slot_order')
            ->get();

        if ($existing->isNotEmpty()) {
            return $existing;
        }

        $selections = $this->generateSelections();

        try {
            DB::transaction(function () use ($today, $selections): void {
                foreach ($selections as $slotOrder => $selection) {
                    ShopSpecialOffer::create([
                        'offer_date' => $today,
                        'slot_order' => $slotOrder,
                        'item_ref' => (string) $selection['item']['ref'],
                        'rarity' => (string) $selection['item']['rarity'],
                        'discount_percent' => (int) $selection['discount_percent'],
                    ]);
                }
            });
        } catch (QueryException) {
            // Concurrent request already generated today's offers; fall through to re-read.
        }

        return ShopSpecialOffer::whereDate('offer_date', $today)
            ->orderBy('slot_order')
            ->get();
    }

    /**
     * Find an active offer for today by its database ID.
     */
    public function findTodayOfferById(int $offerId): ShopSpecialOffer|null
    {
        if ($offerId <= 0) {
            return null;
        }

        return ShopSpecialOffer::where('id', $offerId)
            ->whereDate('offer_date', $this->getTodayDateString())
            ->first();
    }

    /**
     * Find an active offer for today by its synthetic client key ("so_<id>").
     */
    public function findTodayOfferByKey(string $key): ShopSpecialOffer|null
    {
        $prefix = ShopSpecialOffer::KEY_PREFIX;
        if (!str_starts_with($key, $prefix)) {
            return null;
        }

        $rawId = substr($key, strlen($prefix));
        if (!ctype_digit($rawId)) {
            return null;
        }

        return $this->findTodayOfferById((int) $rawId);
    }

    /**
     * Find today's active offer matching a real catalog item ref, if any.
     */
    public function findTodayOfferByItemRef(string $itemRef): ShopSpecialOffer|null
    {
        return ShopSpecialOffer::where('item_ref', $itemRef)
            ->whereDate('offer_date', $this->getTodayDateString())
            ->first();
    }

    /**
     * Return a map of special_offer_id => true for offers already purchased by the user.
     *
     * @param Collection<int, ShopSpecialOffer> $offers
     * @return array<int, bool>
     */
    public function getClaimedOfferIdsForUser(User $user, Collection $offers): array
    {
        if ($offers->isEmpty()) {
            return [];
        }

        $ids = $offers->pluck('id')->all();
        $claimed = [];

        foreach (ShopSpecialOfferPurchase::where('user_id', $user->id)
            ->whereIn('special_offer_id', $ids)
            ->pluck('special_offer_id') as $offerId) {
            $claimed[(int) $offerId] = true;
        }

        return $claimed;
    }

    /**
     * Check whether the user has already claimed a specific special offer.
     */
    public function hasUserClaimedOffer(User $user, int $offerId): bool
    {
        return ShopSpecialOfferPurchase::where('user_id', $user->id)
            ->where('special_offer_id', $offerId)
            ->exists();
    }

    /**
     * Record a user's one-time purchase of a daily special offer inside an active DB transaction.
     */
    public function recordPurchase(User $lockedUser, ShopSpecialOffer $offer, int $pricePaid): void
    {
        ShopSpecialOfferPurchase::create([
            'user_id' => $lockedUser->id,
            'special_offer_id' => $offer->id,
            'item_ref' => $offer->item_ref,
            'discount_percent' => $offer->discount_percent,
            'price_paid' => $pricePaid,
            'purchased_at' => (int) Date::now()->timestamp,
        ]);
    }

    /**
     * Select 1-9 distinct buyable items with rarity matching Import / Export and weighted discounts.
     *
     * @return list<array{item: array<string, mixed>, discount_percent: int}>
     */
    private function generateSelections(): array
    {
        $pool = $this->getBuyablePoolByRarity();
        $allBuyable = [];
        foreach ($pool as $items) {
            foreach ($items as $item) {
                $allBuyable[] = $item;
            }
        }

        if ($allBuyable === []) {
            throw new RuntimeException('No buyable shop items available for Special Offers.');
        }

        $count = min(count($allBuyable), random_int(self::MIN_ITEMS, self::MAX_ITEMS));
        $pickedRefs = [];
        $selections = [];

        for ($i = 0; $i < $count; $i++) {
            $item = $this->pickDistinctItem($pool, $allBuyable, $pickedRefs);
            $pickedRefs[(string) $item['ref']] = true;
            $selections[] = [
                'item' => $item,
                'discount_percent' => $this->pickDiscountPercent((string) $item['rarity']),
            ];
        }

        return $selections;
    }

    /**
     * Pick a random item not yet chosen today using Import / Export rarity probabilities.
     *
     * @param array<string, list<array<string, mixed>>> $poolByRarity
     * @param list<array<string, mixed>> $allBuyable
     * @param array<string, bool> $pickedRefs
     * @return array<string, mixed>
     */
    private function pickDistinctItem(array $poolByRarity, array $allBuyable, array $pickedRefs): array
    {
        $rarity = $this->poolService->rollRarity();
        $candidates = array_values(array_filter(
            $poolByRarity[$rarity] ?? [],
            fn (array $item): bool => !isset($pickedRefs[(string) $item['ref']])
        ));

        if ($candidates === []) {
            $candidates = array_values(array_filter(
                $allBuyable,
                fn (array $item): bool => !isset($pickedRefs[(string) $item['ref']])
            ));
        }

        return $candidates[random_int(0, count($candidates) - 1)];
    }
}
