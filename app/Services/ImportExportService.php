<?php

namespace OGame\Services;

use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Models\Highscore;
use OGame\Models\ImportExportOffer;
use OGame\Models\User;
use RuntimeException;

/**
 * Manages per-player daily Import / Export containers (resetting at 00:00 Europe/Ljubljana),
 * score-scaled resource pricing up to classic OGame caps, +1 tier Dark Matter rerolls
 * (up to 2 times, disabled at Platinum/epic), and claiming items into inventory.
 */
class ImportExportService
{
    public const MAX_BARGAINS = 2;

    /**
     * Classic OGame Metal-equivalent container price caps by rarity.
     *
     * @var array<string, array{0: int, 1: int}>
     */
    public const PRICE_RANGES = [
        'common' => [35000, 60000],
        'uncommon' => [130000, 165000],
        'rare' => [360000, 450000],
        'epic' => [700000, 900000],
    ];

    /**
     * Base Dark Matter reroll costs (before SettingsService::scaleDarkMatterPrice()).
     * Platinum (epic) cannot be rerolled higher.
     *
     * @var array<string, int|null>
     */
    public const BARGAIN_BASE_COSTS = [
        'common' => 500,
        'uncommon' => 1500,
        'rare' => 4500,
        'epic' => null,
    ];

    public function __construct(
        private MerchantItemPoolService $poolService,
        private ShopItemService $shopItemService,
        private DarkMatterTransactionService $transactionService,
        private SettingsService $settingsService,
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
     * Auto-claim any unclaimed prior-day purchased offers and return today's offer.
     */
    public function getOrCreateTodayOffer(User $user): ImportExportOffer
    {
        $today = $this->getTodayDateString();
        $this->autoClaimStaleOffers($user, $today);

        $existing = ImportExportOffer::where('user_id', $user->id)
            ->whereDate('offer_date', $today)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $item = $this->poolService->pickRandomItem();
        $rarity = (string) $item['rarity'];
        $price = $this->calculatePrice($user, $rarity);

        try {
            return ImportExportOffer::create([
                'user_id' => $user->id,
                'offer_date' => $today,
                'rarity' => $rarity,
                'item_ref' => (string) $item['ref'],
                'price_metal_eq' => $price,
                'bargains_used' => 0,
                'status' => ImportExportOffer::STATUS_AVAILABLE,
            ]);
        } catch (QueryException) {
            // Concurrent request already created today's unique (user_id, offer_date) offer.
            return ImportExportOffer::where('user_id', $user->id)
                ->whereDate('offer_date', $today)
                ->firstOrFail();
        }
    }

    /**
     * Compute score-scaled Metal-equivalent container price capped at classic OGame tier ranges.
     */
    public function calculatePrice(User $user, string $rarity): int
    {
        $points = (int) (Highscore::where('player_id', $user->id)->value('general') ?? 0);
        $scale = min(1.0, max(0.05, max($points * 10, 2000) / 47500.0));

        [$min, $max] = self::PRICE_RANGES[$rarity] ?? self::PRICE_RANGES['common'];
        $baseRoll = random_int($min, $max);

        return max(100, (int) round($baseRoll * $scale));
    }

    /**
     * Return the scaled Dark Matter cost to upgrade/reroll the current rarity, or null if Platinum.
     */
    public function getBargainCost(string $rarity): int|null
    {
        $base = self::BARGAIN_BASE_COSTS[$rarity] ?? null;
        if ($base === null) {
            return null;
        }

        return $this->settingsService->scaleDarkMatterPrice($base);
    }

    /**
     * Build client payload for Import / Export.
     * While status is "available", item_ref/name/icon/tooltip are strictly withheld.
     *
     * @return array<string, mixed>
     */
    public function getViewPayload(PlayerService $player): array
    {
        $user = $player->getUser();
        $offer = $this->getOrCreateTodayOffer($user);
        $isAvailable = $offer->status === ImportExportOffer::STATUS_AVAILABLE;
        $isPurchased = $offer->status === ImportExportOffer::STATUS_PURCHASED;
        $isClaimed = $offer->status === ImportExportOffer::STATUS_CLAIMED;

        $rarityLabel = $this->getRarityLabel($offer->rarity);
        $nextRarity = $this->poolService->nextRarity($offer->rarity);
        $nextRarityLabel = $nextRarity !== null ? $this->getRarityLabel($nextRarity) : null;
        $bargainCost = $this->getBargainCost($offer->rarity);
        $bargainsLeft = max(0, self::MAX_BARGAINS - (int) $offer->bargains_used);
        $canBargain = $isPurchased && $bargainsLeft > 0 && $nextRarity !== null && $bargainCost !== null;

        $item = null;
        if (!$isAvailable) {
            $item = $this->shopItemService->buildMerchantItemSummary($offer->item_ref, $user);
        }

        $containerTooltip = __('t_merchant.container_tooltip', [
            'rarity' => $rarityLabel,
        ]);

        return [
            'offerId' => $offer->id,
            'status' => $offer->status,
            'rarity' => $offer->rarity,
            'rarityLabel' => $rarityLabel,
            'nextRarity' => $nextRarity,
            'nextRarityLabel' => $nextRarityLabel,
            'price' => (int) $offer->price_metal_eq,
            'containerImageUrl' => $this->poolService->getContainerImageUrl($offer->rarity),
            'containerTooltip' => $containerTooltip,
            'item' => $item,
            'bargainsUsed' => (int) $offer->bargains_used,
            'bargainsLeft' => $bargainsLeft,
            'maxBargains' => self::MAX_BARGAINS,
            'bargainCost' => $bargainCost,
            'canBargain' => $canBargain,
            'isAtMaxTier' => $nextRarity === null,
            'isClaimed' => $isClaimed,
            'isPurchased' => $isPurchased,
            'isAvailable' => $isAvailable,
            'isVacationMode' => (bool) $user->vacation_mode,
            'darkMatter' => (int) $user->dark_matter,
            'multipliers' => MerchantItemPoolService::MULTIPLIERS,
            'planetResources' => $this->poolService->buildPlanetsPayload($player),
        ];
    }

    /**
     * Purchase today's mystery container with resources from one or more planets/moons.
     *
     * @param array<int|string, mixed> $rawPlanets
     * @return array<string, mixed>
     */
    public function purchase(PlayerService $player, array $rawPlanets): array
    {
        $user = $player->getUser();
        if ($user->vacation_mode) {
            return [
                'error' => true,
                'message' => __('t_merchant.error.vacation_mode_blocked'),
                'state' => $this->getViewPayload($player),
            ];
        }

        $offer = $this->getOrCreateTodayOffer($user);

        try {
            $allocations = $this->poolService->parseAllocations($rawPlanets);
        } catch (InvalidArgumentException $e) {
            return [
                'error' => true,
                'message' => $e->getMessage(),
                'state' => $this->getViewPayload($player),
            ];
        }

        $paidMetalEq = $this->poolService->sumAllocationsMetalEquivalent($allocations);
        $now = (int) Date::now()->timestamp;

        try {
            DB::transaction(function () use ($user, $offer, $allocations, $paidMetalEq, $now): void {
                $lockedOffer = ImportExportOffer::where('id', $offer->id)->lockForUpdate()->first();
                if ($lockedOffer === null || $lockedOffer->status !== ImportExportOffer::STATUS_AVAILABLE) {
                    throw new RuntimeException(__('t_merchant.error.import.already_purchased'));
                }

                if ($paidMetalEq < (int) $lockedOffer->price_metal_eq) {
                    throw new RuntimeException(__('t_merchant.error.import.insufficient_payment', [
                        'price' => number_format((int) $lockedOffer->price_metal_eq),
                    ]));
                }

                $this->poolService->deductResourcesFromPlanets($user, $allocations);

                $lockedOffer->status = ImportExportOffer::STATUS_PURCHASED;
                $lockedOffer->purchased_at = $now;
                $lockedOffer->save();
            });
        } catch (Exception $e) {
            return [
                'error' => true,
                'message' => $e->getMessage(),
                'state' => $this->getViewPayload($player),
            ];
        }

        $player->load($user->id);

        return [
            'error' => false,
            'message' => __('t_merchant.success.container_purchased'),
            'state' => $this->getViewPayload($player),
        ];
    }

    /**
     * Spend Dark Matter to exchange the purchased item for a different random item,
     * with a 50% chance to upgrade one rarity tier higher.
     * Disabled when already at Platinum (epic) or after 2 rerolls.
     *
     * @return array<string, mixed>
     */
    public function bargain(PlayerService $player): array
    {
        $user = $player->getUser();
        $offer = $this->getOrCreateTodayOffer($user);
        $didUpgrade = false;
        $newRarityLabel = '';

        try {
            DB::transaction(function () use ($user, $offer, &$didUpgrade, &$newRarityLabel): void {
                $lockedOffer = ImportExportOffer::where('id', $offer->id)->lockForUpdate()->first();
                if ($lockedOffer === null || $lockedOffer->status !== ImportExportOffer::STATUS_PURCHASED) {
                    throw new RuntimeException(__('t_merchant.error.import.nothing_to_change'));
                }

                if ((int) $lockedOffer->bargains_used >= self::MAX_BARGAINS) {
                    throw new RuntimeException(__('t_merchant.error.import.no_changes_left'));
                }

                $nextRarity = $this->poolService->nextRarity($lockedOffer->rarity);
                $cost = $this->getBargainCost($lockedOffer->rarity);

                if ($nextRarity === null || $cost === null) {
                    throw new RuntimeException(__('t_merchant.error.import.max_tier_reached'));
                }

                $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                if ($lockedUser === null) {
                    throw new RuntimeException('User not found.');
                }

                if ((int) $lockedUser->dark_matter < $cost) {
                    throw new RuntimeException(__('t_merchant.not_enough_dark_matter'));
                }

                $didUpgrade = random_int(1, 100) <= 50;
                $targetRarity = $didUpgrade ? $nextRarity : $lockedOffer->rarity;
                $newRarityLabel = $this->getRarityLabel($targetRarity);
                $newItem = $this->pickReplacementItem($targetRarity, $lockedOffer->item_ref);

                $lockedUser->dark_matter -= $cost;
                $lockedUser->save();

                $itemSummary = $this->shopItemService->buildMerchantItemSummary((string) $newItem['ref']);
                $actionLabel = $didUpgrade ? 'upgrade reroll' : 'reroll';
                $this->transactionService->recordTransaction(
                    $lockedUser,
                    -$cost,
                    DarkMatterTransactionType::IMPORT_EXPORT->value,
                    "Import / Export {$actionLabel} to {$itemSummary['name']} ({$newItem['ref']})",
                    $lockedUser->dark_matter
                );

                $lockedOffer->rarity = $targetRarity;
                $lockedOffer->item_ref = (string) $newItem['ref'];
                $lockedOffer->bargains_used = (int) $lockedOffer->bargains_used + 1;
                $lockedOffer->save();
            });
        } catch (Exception $e) {
            return [
                'error' => true,
                'message' => $e->getMessage(),
                'state' => $this->getViewPayload($player),
            ];
        }

        $player->load($user->id);

        return [
            'error' => false,
            'message' => $didUpgrade
                ? __('t_merchant.success.item_upgraded', ['tier' => $newRarityLabel])
                : __('t_merchant.success.item_changed'),
            'state' => $this->getViewPayload($player),
        ];
    }

    /**
     * Pick a random item in the target rarity, excluding the current item when alternatives exist.
     *
     * @return array<string, mixed>
     */
    private function pickReplacementItem(string $targetRarity, string $excludeRef): array
    {
        $pool = $this->poolService->getPoolByRarity()[$targetRarity] ?? [];
        $candidates = array_values(array_filter(
            $pool,
            static fn (array $item): bool => (string) $item['ref'] !== $excludeRef
        ));

        if ($candidates === []) {
            return $this->poolService->pickRandomItem($targetRarity);
        }

        return $candidates[random_int(0, count($candidates) - 1)];
    }

    /**
     * Claim the purchased Import / Export item directly into the player's inventory.
     *
     * @return array<string, mixed>
     */
    public function takeItem(PlayerService $player): array
    {
        $user = $player->getUser();
        $offer = $this->getOrCreateTodayOffer($user);
        $now = (int) Date::now()->timestamp;
        $claimedItemName = '';

        try {
            DB::transaction(function () use ($user, $offer, $now, &$claimedItemName): void {
                $lockedOffer = ImportExportOffer::where('id', $offer->id)->lockForUpdate()->first();
                if ($lockedOffer === null || $lockedOffer->status !== ImportExportOffer::STATUS_PURCHASED) {
                    throw new RuntimeException(__('t_merchant.error.import.nothing_to_take'));
                }

                $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                if ($lockedUser === null) {
                    throw new RuntimeException('User not found.');
                }

                $this->shopItemService->grantItemToInventory($lockedUser, $lockedOffer->item_ref, 1);

                $lockedOffer->status = ImportExportOffer::STATUS_CLAIMED;
                $lockedOffer->claimed_at = $now;
                $lockedOffer->save();

                $claimedItemName = $this->shopItemService->buildMerchantItemSummary($lockedOffer->item_ref)['name'];
            });
        } catch (Exception $e) {
            return [
                'error' => true,
                'message' => $e->getMessage(),
                'state' => $this->getViewPayload($player),
            ];
        }

        return [
            'error' => false,
            'message' => __('t_merchant.success.item_taken', ['item' => $claimedItemName]),
            'state' => $this->getViewPayload($player),
        ];
    }

    /**
     * Automatically move any unclaimed purchased container from previous days into inventory
     * so players never lose an already-paid item across the midnight reset.
     */
    private function autoClaimStaleOffers(User $user, string $today): void
    {
        $staleIds = ImportExportOffer::where('user_id', $user->id)
            ->where('status', ImportExportOffer::STATUS_PURCHASED)
            ->whereDate('offer_date', '<', $today)
            ->pluck('id')
            ->all();

        if ($staleIds === []) {
            return;
        }

        $now = (int) Date::now()->timestamp;

        DB::transaction(function () use ($user, $staleIds, $now): void {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            if ($lockedUser === null) {
                return;
            }

            $lockedOffers = ImportExportOffer::whereIn('id', $staleIds)
                ->where('status', ImportExportOffer::STATUS_PURCHASED)
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            foreach ($lockedOffers as $offer) {
                $this->shopItemService->grantItemToInventory($lockedUser, $offer->item_ref, 1);
                $offer->status = ImportExportOffer::STATUS_CLAIMED;
                $offer->claimed_at = $now;
                $offer->save();
            }
        });
    }

    /**
     * Return translated tier name for a rarity slug.
     */
    private function getRarityLabel(string $rarity): string
    {
        return match ($rarity) {
            'common' => __('t_merchant.tier_bronze'),
            'uncommon' => __('t_merchant.tier_silver'),
            'rare' => __('t_merchant.tier_gold'),
            'epic' => __('t_merchant.tier_platinum'),
            default => ucfirst($rarity),
        };
    }
}
