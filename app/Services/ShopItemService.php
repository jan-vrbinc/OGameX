<?php

namespace OGame\Services;

use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Enums\CharacterClass;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Models\ActiveItem;
use OGame\Models\BuildingQueue;
use OGame\Models\FleetMission;
use OGame\Models\Planet;
use OGame\Models\ResearchQueue;
use OGame\Models\Resources;
use OGame\Models\ShopSpecialOffer;
use OGame\Models\UnitQueue;
use OGame\Models\User;
use OGame\Models\UserItem;

/**
 * Manages shop inventory purchases, activations, extensions, upgrades,
 * active item queries, and client payload serialization.
 */
class ShopItemService
{
    /**
     * Per-request memoized active items keyed by user ID.
     * Always filtered against current timestamp on read so Carbon::travel() works cleanly.
     *
     * @var array<int, Collection<int, ActiveItem>>
     */
    private array $activeItemsCache = [];

    public function __construct(
        private ItemCatalogService $catalog,
        private DarkMatterTransactionService $transactionService,
        private BuildingQueueService $buildingQueueService,
        private ResearchQueueService $researchQueueService,
        private CharacterClassService $characterClassService,
        private SettingsService $settingsService,
        private SpecialOfferService $specialOfferService,
    ) {
    }

    /**
     * Return the scaled Dark Matter price for a catalog item definition.
     *
     * @param array<string, mixed> $definition
     */
    private function getItemPrice(array $definition): int
    {
        return $this->settingsService->scaleDarkMatterPrice((int) $definition['price']);
    }

    /**
     * Clear memoized active items cache for a user (or all users when null).
     */
    public function forgetCache(int|null $userId = null): void
    {
        if ($userId === null) {
            $this->activeItemsCache = [];
            return;
        }

        unset($this->activeItemsCache[$userId]);
    }

    /**
     * Return owned inventory counts keyed by item_ref.
     *
     * @return array<string, int>
     */
    public function getInventoryCounts(User $user): array
    {
        /** @var array<string, int> $counts */
        $counts = UserItem::where('user_id', $user->id)
            ->where('amount', '>', 0)
            ->pluck('amount', 'item_ref')
            ->map(fn ($amount): int => (int) $amount)
            ->all();

        return $counts;
    }

    /**
     * Return currently active (permanent or unexpired) items for a user,
     * optionally scoped to a specific planet context (includes account-wide items).
     *
     * @return Collection<int, ActiveItem>
     */
    public function getActiveItems(User $user, int|null $planetId = null): Collection
    {
        $userId = (int) $user->id;
        $now = (int) Date::now()->timestamp;

        if (!isset($this->activeItemsCache[$userId])) {
            $this->activeItemsCache[$userId] = ActiveItem::where('user_id', $userId)
                ->active($now)
                ->get();
        }

        $items = $this->activeItemsCache[$userId]->filter(
            fn (ActiveItem $item): bool => $item->expires_at === null || $item->expires_at > $now
        );

        if ($planetId !== null) {
            $items = $items->filter(
                fn (ActiveItem $item): bool => $item->planet_id === null || $item->planet_id === $planetId
            );
        }

        return new Collection($items->values()->all());
    }

    /**
     * Return active resource and energy booster percentages for a planet.
     *
     * @return array{metal: int, crystal: int, deuterium: int, energy: int}
     */
    public function getActiveResourceBoosterPercents(PlanetService $planet): array
    {
        $player = $planet->getPlayer();
        if ($player === null || $planet->isMoon()) {
            return ['metal' => 0, 'crystal' => 0, 'deuterium' => 0, 'energy' => 0];
        }

        $active = $this->getActiveItems($player->getUser(), $planet->getPlanetId());
        $result = ['metal' => 0, 'crystal' => 0, 'deuterium' => 0, 'energy' => 0];

        foreach ($active as $item) {
            if ($item->group_key === 'all_resource_booster') {
                $bonus = (int) $item->bonus_value;
                $result['metal'] += $bonus;
                $result['crystal'] += $bonus;
                $result['deuterium'] += $bonus;
                continue;
            }

            match ($item->group_key) {
                'metal_booster' => $result['metal'] += (int) $item->bonus_value,
                'crystal_booster' => $result['crystal'] += (int) $item->bonus_value,
                'deuterium_booster' => $result['deuterium'] += (int) $item->bonus_value,
                'energy_booster' => $result['energy'] += (int) $item->bonus_value,
                default => null,
            };
        }

        return $result;
    }

    /**
     * Return active fleet slot bonus from account-wide boosters.
     */
    public function getActiveFleetSlotBonus(User $user): int
    {
        $active = $this->getActiveItems($user);
        $item = $active->firstWhere('group_key', 'fleet_slots');

        return $item instanceof ActiveItem ? (int) $item->bonus_value : 0;
    }

    /**
     * Return active expedition slot bonus from account-wide boosters.
     */
    public function getActiveExpeditionSlotBonus(User $user): int
    {
        $active = $this->getActiveItems($user);
        $item = $active->firstWhere('group_key', 'expedition_slots');

        return $item instanceof ActiveItem ? (int) $item->bonus_value : 0;
    }

    /**
     * Return active expedition delay reduction percentage (0-100) from Expedition Turbo.
     */
    public function getActiveExpeditionDelayReductionPercent(User $user): int
    {
        $active = $this->getActiveItems($user);
        $item = $active->firstWhere('group_key', 'expedition_turbo');

        return $item instanceof ActiveItem ? min(100, max(0, (int) $item->bonus_value)) : 0;
    }

    /**
     * Return negative expedition outcome weight reduction percentage (0-100) from Expedition Computer.
     */
    public function getActiveExpeditionComputerReductionPercent(User $user): int
    {
        $active = $this->getActiveItems($user);
        $item = $active->firstWhere('group_key', 'expedition_computer');

        return $item instanceof ActiveItem ? min(100, max(0, (int) $item->bonus_value)) : 0;
    }

    /**
     * Return active expedition rewards bonus percentage from account-wide boosters.
     */
    public function getActiveExpeditionRewardBonusPercent(User $user): int
    {
        $active = $this->getActiveItems($user);
        $item = $active->firstWhere('group_key', 'expedition_reward_booster');

        return $item instanceof ActiveItem ? max(0, (int) $item->bonus_value) : 0;
    }

    /**
     * Return active permanent field item for a planet or moon, if any.
     */
    public function getActiveFieldItem(PlanetService $planet): ActiveItem|null
    {
        $player = $planet->getPlayer();
        if ($player === null) {
            return null;
        }

        $groupKey = $planet->isMoon() ? 'lunar_fields' : 'planet_fields';
        $item = $this->getActiveItems($player->getUser(), $planet->getPlanetId())
            ->first(fn (ActiveItem $a): bool => $a->group_key === $groupKey && $a->planet_id === $planet->getPlanetId());

        return $item instanceof ActiveItem ? $item : null;
    }

    /**
     * Return formatted item data arrays for the Shop and Inventory tabs.
     *
     * @return array{shop: array<string, array<string, mixed>>, inventory: array<string, array<string, mixed>>, specialOfferOrders: array<string, int>}
     */
    public function getShopAndInventoryPayloads(User $user, PlanetService $planet): array
    {
        $counts = $this->getInventoryCounts($user);
        $activeItems = $this->getActiveItems($user, $planet->getPlanetId());
        $activeByRef = [];
        $activeByGroup = [];

        foreach ($activeItems as $active) {
            $activeByRef[$active->item_ref] = $active;
            $activeByGroup[$active->group_key] = $active;
        }

        $shop = [];
        $inventory = [];

        foreach ($this->catalog->all() as $ref => $definition) {
            $amount = $counts[$ref] ?? 0;
            $payload = $this->buildClientItemPayload($definition, $user, $planet, $amount, $activeByRef, $activeByGroup);
            $shop[$ref] = $payload;

            if ($amount > 0) {
                $inventory[$ref] = $payload;
            }
        }

        $todayOffers = $this->specialOfferService->getOrCreateTodayOffers();
        $claimedIds = $this->specialOfferService->getClaimedOfferIdsForUser($user, $todayOffers);
        $specialOfferOrders = [];
        $orderIndex = 0;

        foreach ($todayOffers as $offer) {
            $definition = $this->catalog->find($offer->item_ref);
            if ($definition === null) {
                continue;
            }

            $offerKey = $offer->offerKey();
            $amount = $counts[$offer->item_ref] ?? 0;
            $shop[$offerKey] = $this->buildClientItemPayload(
                $definition,
                $user,
                $planet,
                $amount,
                $activeByRef,
                $activeByGroup,
                $offer,
                isset($claimedIds[$offer->id]),
            );
            $specialOfferOrders[$offerKey] = $orderIndex;
            $orderIndex++;
        }

        return [
            'shop' => $shop,
            'inventory' => $inventory,
            'specialOfferOrders' => $specialOfferOrders,
        ];
    }

    /**
     * Build a single item payload formatted for inventoryObj and the detail view.
     *
     * @param array<string, mixed> $definition
     * @param array<string, ActiveItem>|null $activeByRef
     * @param array<string, ActiveItem>|null $activeByGroup
     * @return array<string, mixed>
     */
    public function buildClientItemPayload(
        array $definition,
        User $user,
        PlanetService $planet,
        int|null $amount = null,
        array|null $activeByRef = null,
        array|null $activeByGroup = null,
        ShopSpecialOffer|null $specialOffer = null,
        bool|null $specialOfferClaimed = null,
    ): array {
        $baseRef = (string) $definition['ref'];
        $payloadRef = $specialOffer !== null ? $specialOffer->offerKey() : $baseRef;

        if ($amount === null) {
            $amount = (int) (UserItem::where('user_id', $user->id)->where('item_ref', $baseRef)->value('amount') ?? 0);
        }

        if ($activeByRef === null || $activeByGroup === null) {
            $activeItems = $this->getActiveItems($user, $planet->getPlanetId());
            $activeByRef = [];
            $activeByGroup = [];
            foreach ($activeItems as $active) {
                $activeByRef[$active->item_ref] = $active;
                $activeByGroup[$active->group_key] = $active;
            }
        }

        $name = $this->getItemName($definition);
        $description = $this->getItemDescription($definition);
        $durationText = __('t_ingame.shop.' . $definition['duration_label_key']);
        $currency = (string) $definition['currency'];
        $regularPrice = $this->getItemPrice($definition);
        $discountPercent = 0;
        $originalCosts = null;
        $price = $regularPrice;
        $claimed = false;
        $categories = $definition['categories'];
        $isReduced = false;

        if ($specialOffer !== null) {
            $discountPercent = (int) $specialOffer->discount_percent;
            $originalCosts = $regularPrice;
            $price = $this->specialOfferService->calculateDiscountedPrice($regularPrice, $discountPercent);
            $claimed = $specialOfferClaimed ?? $this->specialOfferService->hasUserClaimedOffer($user, (int) $specialOffer->id);
            $categories = [ItemCatalogService::CATEGORY_SPECIAL_OFFERS];
            $isReduced = !$claimed;
        }

        $comingSoon = (bool) $definition['coming_soon'];
        $buyable = (bool) $definition['buyable'] && !$claimed;
        $hasEnoughCurrency = $buyable && $currency === 'dm' && $user->dark_matter >= $price;

        $activeSameRef = $activeByRef[$baseRef] ?? null;
        $groupKey = $definition['group_key'];
        $activeGroup = is_string($groupKey) ? ($activeByGroup[$groupKey] ?? null) : null;

        // Treat same-group & same-tier timed boosters as active/extendable regardless of duration variant (7d/30d/90d).
        $matchingActive = $activeSameRef;
        if ($matchingActive === null && $activeGroup !== null && $activeGroup->tier === $definition['tier_key'] && $definition['extendable']) {
            $matchingActive = $activeGroup;
        }

        $now = (int) Date::now()->timestamp;
        $timeLeft = null;
        $totalTime = null;
        $status = null;

        if ($matchingActive !== null) {
            $status = 'effecting';
            if ($matchingActive->expires_at !== null) {
                $timeLeft = max(0, $matchingActive->expires_at - $now);
                $totalTime = $matchingActive->duration ?? $definition['duration'];
            }
        }

        $validation = $this->evaluateActivation($definition, $user, $planet, $activeByGroup);
        $canBeActivated = $amount > 0 && $validation['ok'];
        $canBeBoughtAndActivated = $buyable && $hasEnoughCurrency && $validation['ok'];

        if ($comingSoon) {
            $buyTitle = __('t_ingame.shop.feature_coming_soon');
        } elseif ($claimed) {
            $buyTitle = __('t_ingame.shop.special_offer_claimed_tooltip');
        } elseif (!$buyable) {
            $buyTitle = __('t_ingame.shop.msg_not_buyable');
        } elseif (!$hasEnoughCurrency) {
            $buyTitle = __('t_ingame.shop.tooltip_not_enough_dm');
        } else {
            $buyTitle = __('t_ingame.shop.btn_buy_for') . ' ' . number_format($price, 0, '', '.') . ' ' . __('t_ingame.shop.dm_abbreviation');
        }

        $activationTitle = $validation['ok']
            ? ($validation['is_extend'] ? __('t_ingame.shop.loca_extend') : __('t_ingame.shop.loca_activate'))
            : $validation['reason'];

        $tooltipParts = [];
        if ($specialOffer !== null) {
            if ($claimed) {
                $tooltipParts[] = '<span style="color:#aaa;display:block;">' . __('t_ingame.shop.special_offer_claimed_tooltip') . '</span>';
            } else {
                $tooltipParts[] = '<span style="color:#f5a623;font-weight:bold;display:block;">' . __('t_ingame.shop.special_offer_discount_tooltip', [
                    'percent' => $discountPercent,
                    'price' => number_format($regularPrice, 0, '', '.'),
                ]) . '</span>';
            }
        }
        if ($timeLeft !== null) {
            $tooltipParts[] = '<span class="restTime" style="display:block;">' . __('t_ingame.shop.tooltip_remaining_time') . ': ' . $this->formatDuration($timeLeft) . '</span>';
            $tooltipParts[] = '<span class="effecting" style="display:block;">' . __('t_ingame.shop.tooltip_active_phase') . '</span>';
        }
        $tooltipParts[] = $description;
        $tooltipParts[] = __('t_ingame.shop.item_duration') . ': ' . $durationText;
        if ($currency === 'buddypoints') {
            $tooltipParts[] = __('t_ingame.shop.item_price') . ': ' . __('t_ingame.shop.feature_coming_soon');
        } else {
            $tooltipParts[] = __('t_ingame.shop.item_price') . ': ' . number_format($price, 0, '', '.') . ' ' . __('t_ingame.shop.dark_matter');
        }
        $tooltipParts[] = __('t_ingame.shop.item_in_inventory') . ': ' . $amount;

        $tooltip = $name . '|' . implode('<br /><br />', $tooltipParts);
        $imageUrl = '/img/' . $definition['image_dir'] . '/' . $definition['image_hash'] . '.png';

        $rulesKey = $definition['rules_key'];
        $rulesTooltip = is_string($rulesKey) ? __('t_ingame.shop.' . $rulesKey) : null;

        $routeParams = ['ref' => $baseRef];
        if ($specialOffer !== null) {
            $routeParams['special_offer'] = $specialOffer->id;
        }

        return [
            'ref' => $payloadRef,
            'baseRef' => $baseRef,
            'name' => $name,
            'effect' => $description,
            'title' => $tooltip,
            'toolTip' => $tooltip,
            'imageUrl' => $imageUrl,
            'imageLarge' => $definition['image_hash'],
            'rarity' => $definition['rarity'],
            'amount' => $amount,
            'category' => $categories,
            'currency' => $currency,
            'costs' => $price,
            'originalCosts' => $originalCosts,
            'discountPercent' => $discountPercent,
            'specialOfferId' => $specialOffer?->id,
            'specialOfferClaimed' => $claimed,
            'isReduced' => $isReduced,
            'buyable' => $buyable,
            'comingSoon' => $comingSoon,
            'canBeActivated' => $canBeActivated,
            'canBeBoughtAndActivated' => $canBeBoughtAndActivated,
            'hasEnoughCurrency' => $hasEnoughCurrency,
            'isAnUpgrade' => $validation['is_upgrade'],
            'isCharacterClassItem' => (bool) $definition['is_character_class'],
            'isAllianceClassItem' => (bool) $definition['is_alliance_class'],
            'duration' => $definition['duration'] === 0 ? false : $definition['duration'],
            'durationText' => $durationText,
            'durationExtension' => null,
            'totalTime' => $totalTime,
            'timeLeft' => $timeLeft,
            'timeLeftFormatted' => $timeLeft !== null ? $this->formatDuration($timeLeft) : null,
            'status' => $status,
            'extendable' => (bool) $definition['extendable'],
            'firstStatus' => 'effecting',
            'activationTitle' => $activationTitle,
            'buyTitle' => $buyTitle,
            'moonOnlyItem' => (bool) $definition['moon_only'],
            'rulesTooltip' => $rulesTooltip,
            'buyUrl' => route('shop.buy', $routeParams),
            'activateUrl' => route('shop.activate', $routeParams),
            'buyAndActivateUrl' => route('shop.buyAndActivate', $routeParams),
        ];
    }

    /**
     * Purchase an item with Dark Matter and store it in the player's inventory.
     *
     * @return array<string, mixed>
     */
    public function buyItem(User $user, PlanetService $planet, string $ref, int|null $specialOfferId = null): array
    {
        $definition = $this->catalog->find($ref);
        if ($definition === null) {
            return $this->failureResponse(__('t_ingame.shop.msg_item_not_found'));
        }

        $specialOffer = null;
        if ($specialOfferId !== null) {
            $specialOffer = $this->specialOfferService->findTodayOfferById($specialOfferId);
            if ($specialOffer === null || $specialOffer->item_ref !== $ref) {
                return $this->failureResponse(__('t_ingame.shop.msg_special_offer_unavailable'));
            }
        }

        if (!$definition['buyable']) {
            $message = $definition['coming_soon']
                ? __('t_ingame.shop.feature_coming_soon')
                : __('t_ingame.shop.msg_not_buyable');

            return $this->failureResponse(
                $message,
                $this->buildClientItemPayload($definition, $user, $planet),
                $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
            );
        }

        $regularPrice = $this->getItemPrice($definition);
        $price = $specialOffer !== null
            ? $this->specialOfferService->calculateDiscountedPrice($regularPrice, (int) $specialOffer->discount_percent)
            : $regularPrice;
        $itemName = $this->getItemName($definition);

        try {
            DB::transaction(function () use ($user, $ref, $price, $itemName, $specialOffer): void {
                $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                if ($lockedUser === null) {
                    throw new Exception('User not found.');
                }

                if ($specialOffer !== null && $this->specialOfferService->hasUserClaimedOffer($lockedUser, (int) $specialOffer->id)) {
                    throw new Exception(__('t_ingame.shop.msg_special_offer_already_claimed'));
                }

                if ($lockedUser->dark_matter < $price) {
                    throw new Exception(__('t_ingame.shop.tooltip_not_enough_dm'));
                }

                $lockedUser->dark_matter -= $price;
                $lockedUser->save();

                $txDescription = $specialOffer !== null
                    ? "Purchased special offer item (-{$specialOffer->discount_percent}%): {$itemName} ({$ref}, offer #{$specialOffer->id})"
                    : "Purchased shop item: {$itemName} ({$ref})";

                $this->transactionService->recordTransaction(
                    $lockedUser,
                    -$price,
                    DarkMatterTransactionType::SHOP_ITEM->value,
                    $txDescription,
                    $lockedUser->dark_matter
                );

                $this->grantItemToInventory($lockedUser, $ref, 1);

                if ($specialOffer !== null) {
                    $this->specialOfferService->recordPurchase($lockedUser, $specialOffer, $price);
                }
            });
        } catch (QueryException) {
            $user->refresh();

            return $this->failureResponse(
                __('t_ingame.shop.msg_special_offer_already_claimed'),
                $this->buildClientItemPayload($definition, $user, $planet),
                $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
            );
        } catch (Exception $e) {
            $user->refresh();

            return $this->failureResponse(
                $e->getMessage(),
                $this->buildClientItemPayload($definition, $user, $planet),
                $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
            );
        }

        $user->refresh();
        $this->forgetCache($user->id);

        return [
            'error' => false,
            'status' => 'success',
            'message' => __('t_ingame.shop.msg_bought', ['item' => $itemName]),
            'newAjaxToken' => csrf_token(),
            'item' => $this->buildClientItemPayload($definition, $user, $planet),
            'specialOfferItem' => $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
        ];
    }

    /**
     * Activate an item currently owned in the player's inventory.
     *
     * @return array<string, mixed>
     */
    public function activateItem(User $user, PlanetService $planet, string $ref, int|null $specialOfferId = null): array
    {
        $definition = $this->catalog->find($ref);
        if ($definition === null) {
            return $this->failureResponse(__('t_ingame.shop.msg_item_not_found'));
        }

        $specialOffer = $specialOfferId !== null
            ? $this->specialOfferService->findTodayOfferById($specialOfferId)
            : null;
        if ($specialOffer !== null && $specialOffer->item_ref !== $ref) {
            $specialOffer = null;
        }

        if ($definition['coming_soon']) {
            return $this->failureResponse(
                __('t_ingame.shop.feature_coming_soon'),
                $this->buildClientItemPayload($definition, $user, $planet),
                $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
            );
        }

        $itemName = $this->getItemName($definition);
        $message = '';

        try {
            DB::transaction(function () use ($user, $planet, $definition, $ref, $itemName, &$message): void {
                $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                if ($lockedUser === null) {
                    throw new Exception('User not found.');
                }

                $userItem = UserItem::where('user_id', $lockedUser->id)
                    ->where('item_ref', $ref)
                    ->lockForUpdate()
                    ->first();

                if ($userItem === null || $userItem->amount < 1) {
                    throw new Exception(__('t_ingame.shop.msg_not_in_inventory'));
                }

                $this->forgetCache($lockedUser->id);
                $message = $this->applyItemEffect($lockedUser, $planet, $definition, $itemName);

                $userItem->amount -= 1;
                if ($userItem->amount <= 0) {
                    $userItem->delete();
                } else {
                    $userItem->save();
                }
            });
        } catch (Exception $e) {
            $user->refresh();
            $this->forgetCache($user->id);

            return $this->failureResponse(
                $e->getMessage(),
                $this->buildClientItemPayload($definition, $user, $planet),
                $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
            );
        }

        $user->refresh();
        $this->forgetCache($user->id);
        $this->refreshPlanetAfterEffect($definition, $planet);

        return [
            'error' => false,
            'status' => 'success',
            'reload' => false,
            'message' => $message,
            'newAjaxToken' => csrf_token(),
            'item' => $this->buildClientItemPayload($definition, $user, $planet),
            'specialOfferItem' => $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
        ];
    }

    /**
     * Atomically buy an item with Dark Matter and immediately activate it.
     *
     * @return array<string, mixed>
     */
    public function buyAndActivateItem(User $user, PlanetService $planet, string $ref, int|null $specialOfferId = null): array
    {
        $definition = $this->catalog->find($ref);
        if ($definition === null) {
            return $this->failureResponse(__('t_ingame.shop.msg_item_not_found'));
        }

        $specialOffer = null;
        if ($specialOfferId !== null) {
            $specialOffer = $this->specialOfferService->findTodayOfferById($specialOfferId);
            if ($specialOffer === null || $specialOffer->item_ref !== $ref) {
                return $this->failureResponse(__('t_ingame.shop.msg_special_offer_unavailable'));
            }
        }

        if (!$definition['buyable']) {
            $message = $definition['coming_soon']
                ? __('t_ingame.shop.feature_coming_soon')
                : __('t_ingame.shop.msg_not_buyable');

            return $this->failureResponse(
                $message,
                $this->buildClientItemPayload($definition, $user, $planet),
                $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
            );
        }

        $regularPrice = $this->getItemPrice($definition);
        $price = $specialOffer !== null
            ? $this->specialOfferService->calculateDiscountedPrice($regularPrice, (int) $specialOffer->discount_percent)
            : $regularPrice;
        $itemName = $this->getItemName($definition);
        $message = '';

        try {
            DB::transaction(function () use ($user, $planet, $definition, $ref, $price, $itemName, $specialOffer, &$message): void {
                $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                if ($lockedUser === null) {
                    throw new Exception('User not found.');
                }

                if ($specialOffer !== null && $this->specialOfferService->hasUserClaimedOffer($lockedUser, (int) $specialOffer->id)) {
                    throw new Exception(__('t_ingame.shop.msg_special_offer_already_claimed'));
                }

                if ($lockedUser->dark_matter < $price) {
                    throw new Exception(__('t_ingame.shop.tooltip_not_enough_dm'));
                }

                $this->forgetCache($lockedUser->id);
                $message = $this->applyItemEffect($lockedUser, $planet, $definition, $itemName);

                $lockedUser->dark_matter -= $price;
                $lockedUser->save();

                $txDescription = $specialOffer !== null
                    ? "Bought and activated special offer item (-{$specialOffer->discount_percent}%): {$itemName} ({$ref}, offer #{$specialOffer->id})"
                    : "Bought and activated shop item: {$itemName} ({$ref})";

                $this->transactionService->recordTransaction(
                    $lockedUser,
                    -$price,
                    DarkMatterTransactionType::SHOP_ITEM->value,
                    $txDescription,
                    $lockedUser->dark_matter
                );

                if ($specialOffer !== null) {
                    $this->specialOfferService->recordPurchase($lockedUser, $specialOffer, $price);
                }
            });
        } catch (QueryException) {
            $user->refresh();
            $this->forgetCache($user->id);

            return $this->failureResponse(
                __('t_ingame.shop.msg_special_offer_already_claimed'),
                $this->buildClientItemPayload($definition, $user, $planet),
                $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
            );
        } catch (Exception $e) {
            $user->refresh();
            $this->forgetCache($user->id);

            return $this->failureResponse(
                $e->getMessage(),
                $this->buildClientItemPayload($definition, $user, $planet),
                $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
            );
        }

        $user->refresh();
        $this->forgetCache($user->id);
        $this->refreshPlanetAfterEffect($definition, $planet);

        return [
            'error' => false,
            'status' => 'success',
            'reload' => false,
            'message' => $message,
            'newAjaxToken' => csrf_token(),
            'item' => $this->buildClientItemPayload($definition, $user, $planet),
            'specialOfferItem' => $this->buildRelatedSpecialOfferPayload($definition, $user, $planet, $specialOffer),
        ];
    }

    /**
     * Atomically add items to a user's inventory inside an active DB transaction.
     */
    public function grantItemToInventory(User $lockedUser, string $itemRef, int $amount = 1): int
    {
        $userItem = UserItem::where('user_id', $lockedUser->id)
            ->where('item_ref', $itemRef)
            ->lockForUpdate()
            ->first();

        if ($userItem === null) {
            UserItem::create([
                'user_id' => $lockedUser->id,
                'item_ref' => $itemRef,
                'amount' => $amount,
            ]);

            return $amount;
        }

        $userItem->amount += $amount;
        $userItem->save();

        return (int) $userItem->amount;
    }

    /**
     * Build merchant display metadata (name, icon, rarity, tooltip, owned count) for an item.
     *
     * @return array{ref: string, name: string, rarity: string, imageUrl: string, tooltip: string, amount: int}
     */
    public function buildMerchantItemSummary(string $ref, User|null $user = null): array
    {
        $definition = $this->catalog->find($ref);
        if ($definition === null) {
            return [
                'ref' => $ref,
                'name' => __('t_merchant.unknown_item'),
                'rarity' => 'common',
                'imageUrl' => '',
                'tooltip' => __('t_merchant.unknown_item'),
                'amount' => 0,
            ];
        }

        $name = $this->getItemName($definition);
        $description = $this->getItemDescription($definition);
        $durationText = __('t_ingame.shop.' . $definition['duration_label_key']);
        $amount = $user !== null
            ? (int) (UserItem::where('user_id', $user->id)->where('item_ref', $ref)->value('amount') ?? 0)
            : 0;

        $tooltip = $name . '|' . $description . '<br /><br />' . __('t_ingame.shop.item_duration') . ': ' . $durationText;

        return [
            'ref' => $ref,
            'name' => $name,
            'rarity' => (string) $definition['rarity'],
            'imageUrl' => '/img/' . $definition['image_dir'] . '/' . $definition['image_hash'] . '.png',
            'tooltip' => $tooltip,
            'amount' => $amount,
        ];
    }

    /**
     * Format seconds as a concise OGame-style duration string (e.g. "6d 2h 23m").
     */
    public function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0s';
        }

        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = $days . 'd';
        }
        if ($hours > 0) {
            $parts[] = $hours . 'h';
        }
        if ($minutes > 0 && count($parts) < 3) {
            $parts[] = $minutes . 'm';
        }
        if ($parts === [] || ($secs > 0 && $days === 0 && count($parts) < 3)) {
            $parts[] = $secs . 's';
        }

        return implode(' ', $parts);
    }

    /**
     * @param array<string, mixed> $definition
     */
    public function getItemName(array $definition): string
    {
        $title = __('t_resources.' . $definition['name_key'] . '.title');
        $tierKey = $definition['tier_key'];
        $hideTierInName = (bool) ($definition['hide_tier_in_name'] ?? false);
        if (!$hideTierInName && is_string($tierKey) && $tierKey !== '') {
            $title .= ' ' . __('t_ingame.shop.tier_' . $tierKey);
        }

        $nameSuffix = $definition['name_suffix'] ?? null;
        if (is_string($nameSuffix) && $nameSuffix !== '') {
            $title .= $nameSuffix;
        }

        return $title;
    }

    /**
     * @param array<string, mixed> $definition
     */
    private function getItemDescription(array $definition): string
    {
        $param = $definition['duration_param'];
        $replace = [];

        if (is_string($param)) {
            $replace['duration'] = $param;
            $replace['amount'] = $param;
            $replace['percent'] = $param;
        }

        return __('t_resources.' . $definition['desc_key'] . '.description', $replace);
    }

    /**
     * Validate whether an item can currently be activated on the given planet context.
     *
     * @param array<string, mixed> $definition
     * @param array<string, ActiveItem> $activeByGroup
     * @return array{ok: bool, reason: string, is_upgrade: bool, is_extend: bool}
     */
    private function evaluateActivation(array $definition, User $user, PlanetService $planet, array $activeByGroup): array
    {
        if ($definition['coming_soon']) {
            return $this->invalid(__('t_ingame.shop.feature_coming_soon'));
        }

        if ($user->vacation_mode) {
            return $this->invalid(__('t_ingame.shop.tooltip_vacation_mode'));
        }

        if ($definition['planet_only'] && $planet->isMoon()) {
            return $this->invalid(__('t_ingame.shop.tooltip_planet_only'));
        }

        if ($definition['moon_only'] && !$planet->isMoon()) {
            return $this->invalid(__('t_ingame.shop.tooltip_moon_only'));
        }

        $type = (string) $definition['type'];
        $now = (int) Date::now()->timestamp;

        if ($type === 'kraken') {
            $hasActive = BuildingQueue::where('planet_id', $planet->getPlanetId())
                ->where('building', 1)
                ->where('processed', 0)
                ->where('canceled', 0)
                ->where('time_end', '>', $now)
                ->exists();

            return $hasActive ? $this->valid() : $this->invalid(__('t_ingame.shop.tooltip_no_active_queue'));
        }

        if ($type === 'detroid') {
            $hasActive = UnitQueue::where('planet_id', $planet->getPlanetId())
                ->where('processed', 0)
                ->where('time_end', '>', $now)
                ->exists();

            return $hasActive ? $this->valid() : $this->invalid(__('t_ingame.shop.tooltip_no_active_queue'));
        }

        if ($type === 'newtron') {
            $hasActive = ResearchQueue::query()
                ->join('planets', 'research_queues.planet_id', '=', 'planets.id')
                ->where('planets.user_id', $user->id)
                ->where('research_queues.building', 1)
                ->where('research_queues.processed', 0)
                ->where('research_queues.canceled', 0)
                ->where('research_queues.time_end', '>', $now)
                ->exists();

            return $hasActive ? $this->valid() : $this->invalid(__('t_ingame.shop.tooltip_no_active_queue'));
        }

        if ($type === 'resource_pack') {
            $grant = $this->calculateResourcePackGrant($user, $planet, (string) $definition['resource']);
            if ($grant['total'] <= 0) {
                return $this->invalid(__('t_ingame.shop.tooltip_no_production'));
            }

            return $this->valid();
        }

        if ($type === 'character_class') {
            $classId = (int) $definition['bonus_value'];
            if ($user->character_class === $classId) {
                return $this->invalid(__('t_ingame.shop.tooltip_class_already_selected'));
            }

            $hasActiveFleet = FleetMission::where('user_id', $user->id)
                ->where('processed', 0)
                ->exists();

            if ($hasActiveFleet) {
                return $this->invalid(__('t_ingame.shop.tooltip_fleet_active'));
            }

            return $this->valid();
        }

        if ($type === 'scrap_merchant_offer') {
            $scrapSession = cache()->get('scrap_merchant_' . $planet->getPlanetId(), [
                'offer_percentage' => 35,
                'bargain_count' => 0,
            ]);
            $currentOffer = (int) ($scrapSession['offer_percentage'] ?? 35);
            $newOffer = (int) $definition['bonus_value'];

            if ($currentOffer >= $newOffer) {
                return $this->invalid(__('t_ingame.shop.tooltip_scrap_offer_higher_or_equal'));
            }

            return $this->valid(isUpgrade: $currentOffer > 35);
        }

        $groupKey = $definition['group_key'];
        if (is_string($groupKey) && isset($activeByGroup[$groupKey])) {
            $existing = $activeByGroup[$groupKey];
            $existingRank = $this->catalog->getTierRank($existing->tier);
            $newRank = $this->catalog->getTierRank((string) $definition['tier_key']);

            if ($newRank < $existingRank) {
                return $this->invalid(__('t_ingame.shop.tooltip_higher_tier_active'));
            }

            if ($newRank === $existingRank) {
                if ($definition['extendable']) {
                    return $this->valid(isExtend: true);
                }

                return $this->invalid(__('t_ingame.shop.tooltip_higher_tier_active'));
            }

            return $this->valid(isUpgrade: true);
        }

        return $this->valid();
    }

    /**
     * Apply the gameplay effect of an item inside an open DB transaction.
     *
     * @param array<string, mixed> $definition
     * @throws Exception
     */
    private function applyItemEffect(User $lockedUser, PlanetService $planet, array $definition, string $itemName): string
    {
        $activeItems = $this->getActiveItems($lockedUser, $planet->getPlanetId());
        $activeByGroup = [];
        foreach ($activeItems as $active) {
            $activeByGroup[$active->group_key] = $active;
        }

        $validation = $this->evaluateActivation($definition, $lockedUser, $planet, $activeByGroup);
        if (!$validation['ok']) {
            throw new Exception($validation['reason']);
        }

        $type = (string) $definition['type'];

        return match ($type) {
            'kraken' => $this->applyKraken($planet, (int) $definition['bonus_value'], $itemName),
            'detroid' => $this->applyDetroid($planet, (int) $definition['bonus_value'], $itemName),
            'newtron' => $this->applyNewtron($lockedUser, (int) $definition['bonus_value'], $itemName),
            'resource_pack' => $this->applyResourcePack($lockedUser, $planet, (string) $definition['resource'], $itemName),
            'planet_fields', 'lunar_fields' => $this->applyFieldItem($lockedUser, $planet, $definition, $itemName, $validation['is_upgrade']),
            'character_class' => $this->applyCharacterClass($lockedUser, (int) $definition['bonus_value'], $itemName),
            'scrap_merchant_offer' => $this->applyScrapMerchantOffer($planet, $definition, $itemName, $validation['is_upgrade']),
            'metal_booster', 'crystal_booster', 'deuterium_booster', 'energy_booster', 'all_resource_booster', 'fleet_slots', 'expedition_slots', 'expedition_turbo', 'expedition_computer', 'expedition_reward_booster' => $this->applyTimedBooster($lockedUser, $planet, $definition, $itemName),
            default => throw new Exception(__('t_ingame.shop.feature_coming_soon')),
        };
    }

    /**
     * Reduce the active building construction time and shift queued buildings forward.
     *
     * @throws Exception
     */
    private function applyKraken(PlanetService $planet, int $reductionSeconds, string $itemName): string
    {
        $now = (int) Date::now()->timestamp;
        $active = BuildingQueue::where('planet_id', $planet->getPlanetId())
            ->where('building', 1)
            ->where('processed', 0)
            ->where('canceled', 0)
            ->lockForUpdate()
            ->first();

        if ($active === null || (int) $active->time_end <= $now) {
            throw new Exception(__('t_ingame.shop.tooltip_no_active_queue'));
        }

        $oldTimeEnd = (int) $active->time_end;
        $remaining = $oldTimeEnd - $now;
        $actualReduction = min($reductionSeconds, $remaining);
        $newTimeEnd = max($now, $oldTimeEnd - $actualReduction);

        $active->time_end = $newTimeEnd;
        if ((int) $active->time_start > $now) {
            $active->time_start = $now;
        }
        $active->save();

        if ($actualReduction > 0) {
            BuildingQueue::where('planet_id', $planet->getPlanetId())
                ->where('processed', 0)
                ->where('canceled', 0)
                ->where('id', '!=', $active->id)
                ->where('time_start', '>=', $oldTimeEnd)
                ->update([
                    'time_start' => DB::raw("time_start - {$actualReduction}"),
                    'time_end' => DB::raw("time_end - {$actualReduction}"),
                ]);
        }

        $this->buildingQueueService->forgetCache($planet->getPlanetId());

        return __('t_ingame.shop.msg_activated', ['item' => $itemName]);
    }

    /**
     * Reduce active shipyard contracts, immediately awarding completed units and carrying surplus forward.
     *
     * @throws Exception
     */
    private function applyDetroid(PlanetService $planet, int $reductionSeconds, string $itemName): string
    {
        $now = (int) Date::now()->timestamp;
        $queueItems = UnitQueue::where('planet_id', $planet->getPlanetId())
            ->where('processed', 0)
            ->orderBy('time_start', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        if ($queueItems->isEmpty()) {
            throw new Exception(__('t_ingame.shop.tooltip_no_active_queue'));
        }

        $remainingBudget = $reductionSeconds;
        $totalShifted = 0;
        $appliedAny = false;

        foreach ($queueItems as $queueItem) {
            if ($totalShifted > 0) {
                $queueItem->time_start = (int) $queueItem->time_start - $totalShifted;
                $queueItem->time_end = (int) $queueItem->time_end - $totalShifted;
            }

            if ($remainingBudget <= 0 || (int) $queueItem->time_end <= $now) {
                if ($totalShifted > 0) {
                    $queueItem->save();
                }
                continue;
            }

            $appliedAny = true;
            $itemRemaining = (int) $queueItem->time_end - $now;
            $object = ObjectService::getUnitObjectById($queueItem->object_id);
            $objectAmount = (int) $queueItem->object_amount;
            $currentProgress = (int) $queueItem->object_amount_progress;
            $unitsRemaining = max(0, $objectAmount - $currentProgress);
            $timePerUnit = $objectAmount > 0 ? ((int) $queueItem->time_duration / $objectAmount) : 0.0;

            if ($remainingBudget >= $itemRemaining) {
                if ($unitsRemaining > 0) {
                    $planet->addUnit($object->machine_name, $unitsRemaining);
                }
                $queueItem->object_amount_progress = $objectAmount;
                $queueItem->time_progress = $now;
                $queueItem->time_start = (int) $queueItem->time_start - $itemRemaining;
                $queueItem->time_end = $now;
                $queueItem->processed = 1;
                $queueItem->save();

                $totalShifted += $itemRemaining;
                $remainingBudget -= $itemRemaining;
            } else {
                $unitsToAward = $timePerUnit > 0 ? (int) floor($remainingBudget / $timePerUnit) : 0;
                $unitsToAward = min($unitsToAward, $unitsRemaining);

                if ($unitsToAward > 0) {
                    $planet->addUnit($object->machine_name, $unitsToAward);
                }

                $queueItem->time_start = (int) $queueItem->time_start - $remainingBudget;
                $queueItem->time_end = (int) $queueItem->time_end - $remainingBudget;
                $queueItem->object_amount_progress = $currentProgress + $unitsToAward;
                $queueItem->time_progress = $now;

                if ($queueItem->object_amount_progress >= $objectAmount) {
                    $queueItem->processed = 1;
                    $queueItem->time_end = $now;
                }

                $queueItem->save();

                $totalShifted += $remainingBudget;
                $remainingBudget = 0;
            }
        }

        if (!$appliedAny) {
            throw new Exception(__('t_ingame.shop.tooltip_no_active_queue'));
        }

        return __('t_ingame.shop.msg_activated', ['item' => $itemName]);
    }

    /**
     * Reduce active research queue time and shift subsequent queued research forward.
     *
     * @throws Exception
     */
    private function applyNewtron(User $lockedUser, int $reductionSeconds, string $itemName): string
    {
        $now = (int) Date::now()->timestamp;
        $active = ResearchQueue::query()
            ->join('planets', 'research_queues.planet_id', '=', 'planets.id')
            ->where('planets.user_id', $lockedUser->id)
            ->where('research_queues.building', 1)
            ->where('research_queues.processed', 0)
            ->where('research_queues.canceled', 0)
            ->select('research_queues.*')
            ->lockForUpdate()
            ->first();

        if ($active === null || (int) $active->time_end <= $now) {
            throw new Exception(__('t_ingame.shop.tooltip_no_active_queue'));
        }

        $oldTimeEnd = (int) $active->time_end;
        $remaining = $oldTimeEnd - $now;
        $actualReduction = min($reductionSeconds, $remaining);
        $newTimeEnd = max($now, $oldTimeEnd - $actualReduction);

        $queueModel = ResearchQueue::where('id', $active->id)->lockForUpdate()->first();
        if ($queueModel !== null) {
            $queueModel->time_end = $newTimeEnd;
            if ((int) $queueModel->time_start > $now) {
                $queueModel->time_start = $now;
            }
            $queueModel->save();
        }

        if ($actualReduction > 0) {
            $userPlanetIds = Planet::where('user_id', $lockedUser->id)->pluck('id')->all();
            if ($userPlanetIds !== []) {
                ResearchQueue::whereIn('planet_id', $userPlanetIds)
                    ->where('processed', 0)
                    ->where('canceled', 0)
                    ->where('id', '!=', $active->id)
                    ->where('time_start', '>=', $oldTimeEnd)
                    ->update([
                        'time_start' => DB::raw("time_start - {$actualReduction}"),
                        'time_end' => DB::raw("time_end - {$actualReduction}"),
                    ]);
            }
        }

        $this->researchQueueService->forgetCache($lockedUser->id);

        return __('t_ingame.shop.msg_activated', ['item' => $itemName]);
    }

    /**
     * Activate, extend, or upgrade a timed planet-scoped or account-wide booster.
     *
     * @param array<string, mixed> $definition
     * @throws Exception
     */
    private function applyTimedBooster(User $lockedUser, PlanetService $planet, array $definition, string $itemName): string
    {
        $now = (int) Date::now()->timestamp;
        $groupKey = (string) $definition['group_key'];
        $tier = (string) $definition['tier_key'];
        $duration = (int) $definition['duration'];
        $planetId = $definition['account_wide'] ? null : $planet->getPlanetId();

        $query = ActiveItem::where('user_id', $lockedUser->id)
            ->where('group_key', $groupKey)
            ->active($now)
            ->lockForUpdate();

        if ($planetId === null) {
            $query->whereNull('planet_id');
        } else {
            $query->where('planet_id', $planetId);
        }

        $existing = $query->first();

        if ($existing !== null) {
            $existingRank = $this->catalog->getTierRank($existing->tier);
            $newRank = $this->catalog->getTierRank($tier);

            if ($newRank < $existingRank) {
                throw new Exception(__('t_ingame.shop.tooltip_higher_tier_active'));
            }

            if ($newRank === $existingRank) {
                $existing->expires_at = (int) $existing->expires_at + $duration;
                $existing->duration = (int) ($existing->duration ?? 0) + $duration;
                $existing->save();

                return __('t_ingame.shop.msg_extended', ['item' => $itemName]);
            }

            // Higher tier replaces lower tier immediately.
            $existing->item_ref = (string) $definition['ref'];
            $existing->tier = $tier;
            $existing->bonus_value = (int) $definition['bonus_value'];
            $existing->duration = $duration;
            $existing->started_at = $now;
            $existing->expires_at = $now + $duration;
            $existing->save();

            return __('t_ingame.shop.msg_upgraded', ['item' => $itemName]);
        }

        ActiveItem::create([
            'user_id' => $lockedUser->id,
            'planet_id' => $planetId,
            'item_ref' => (string) $definition['ref'],
            'group_key' => $groupKey,
            'tier' => $tier,
            'bonus_value' => (int) $definition['bonus_value'],
            'duration' => $duration,
            'started_at' => $now,
            'expires_at' => $now + $duration,
        ]);

        return __('t_ingame.shop.msg_activated', ['item' => $itemName]);
    }

    /**
     * Activate or upgrade a permanent Planet Fields / Lunar Fields item.
     *
     * @param array<string, mixed> $definition
     * @throws Exception
     */
    private function applyFieldItem(User $lockedUser, PlanetService $planet, array $definition, string $itemName, bool $isUpgrade): string
    {
        $now = (int) Date::now()->timestamp;
        $groupKey = (string) $definition['group_key'];
        $tier = (string) $definition['tier_key'];
        $bonusFields = (int) $definition['bonus_value'];

        $lockedPlanet = Planet::where('id', $planet->getPlanetId())->lockForUpdate()->first();
        if ($lockedPlanet === null) {
            throw new Exception('Planet not found.');
        }

        $existing = ActiveItem::where('user_id', $lockedUser->id)
            ->where('planet_id', $lockedPlanet->id)
            ->where('group_key', $groupKey)
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            $existingRank = $this->catalog->getTierRank($existing->tier);
            $newRank = $this->catalog->getTierRank($tier);

            if ($newRank <= $existingRank) {
                throw new Exception(__('t_ingame.shop.tooltip_higher_tier_active'));
            }

            $existing->item_ref = (string) $definition['ref'];
            $existing->tier = $tier;
            $existing->bonus_value = $bonusFields;
            $existing->started_at = $now;
            $existing->expires_at = null;
            $existing->save();
        } else {
            ActiveItem::create([
                'user_id' => $lockedUser->id,
                'planet_id' => $lockedPlanet->id,
                'item_ref' => (string) $definition['ref'],
                'group_key' => $groupKey,
                'tier' => $tier,
                'bonus_value' => $bonusFields,
                'duration' => null,
                'started_at' => $now,
                'expires_at' => null,
            ]);
        }

        $lockedPlanet->field_bonus = $bonusFields;
        $lockedPlanet->save();
        $planet->reloadPlanet();

        return $isUpgrade
            ? __('t_ingame.shop.msg_upgraded', ['item' => $itemName])
            : __('t_ingame.shop.msg_activated', ['item' => $itemName]);
    }

    /**
     * Grant one full day (24h) of empire resource production, allowing storage overflow.
     *
     * @throws Exception
     */
    private function applyResourcePack(User $lockedUser, PlanetService $planet, string $resource, string $itemName): string
    {
        $lockedPlanet = Planet::where('id', $planet->getPlanetId())->lockForUpdate()->first();
        if ($lockedPlanet === null) {
            throw new Exception('Planet not found.');
        }

        $grant = $this->calculateResourcePackGrant($lockedUser, $planet, $resource);
        if ($grant['total'] <= 0) {
            throw new Exception(__('t_ingame.shop.tooltip_no_production'));
        }

        $planet->addResources(new Resources($grant['metal'], $grant['crystal'], $grant['deuterium'], 0));

        return __('t_ingame.shop.msg_activated', ['item' => $itemName]);
    }

    /**
     * Activate a Character Class item without charging the 500k DM class change fee again.
     *
     * @throws Exception
     */
    private function applyCharacterClass(User $lockedUser, int $classId, string $itemName): string
    {
        $newClass = CharacterClass::from($classId);
        $this->characterClassService->selectClass($lockedUser, $newClass, false);

        return __('t_ingame.shop.msg_activated', ['item' => $itemName]);
    }

    /**
     * Set the current planet/moon's Scrap Merchant payout percentage until its next trade.
     *
     * @param array<string, mixed> $definition
     * @throws Exception
     */
    private function applyScrapMerchantOffer(PlanetService $planet, array $definition, string $itemName, bool $isUpgrade): string
    {
        $cacheKey = 'scrap_merchant_' . $planet->getPlanetId();
        $scrapSession = cache()->get($cacheKey, [
            'offer_percentage' => 35,
            'bargain_count' => 0,
        ]);
        $currentOffer = (int) ($scrapSession['offer_percentage'] ?? 35);
        $newOffer = (int) $definition['bonus_value'];

        if ($currentOffer >= $newOffer) {
            throw new Exception(__('t_ingame.shop.tooltip_scrap_offer_higher_or_equal'));
        }

        cache()->forever($cacheKey, [
            'offer_percentage' => $newOffer,
            'bargain_count' => (int) ($scrapSession['bargain_count'] ?? 0),
        ]);

        return $isUpgrade
            ? __('t_ingame.shop.msg_upgraded', ['item' => $itemName])
            : __('t_ingame.shop.msg_activated', ['item' => $itemName]);
    }

    /**
     * Calculate 24h empire-wide production for a resource pack.
     *
     * @return array{metal: int, crystal: int, deuterium: int, total: int}
     */
    private function calculateResourcePackGrant(User $user, PlanetService $planet, string $resource): array
    {
        $player = $planet->getPlayer();
        $planets = $player !== null ? $player->planets->allPlanets() : [$planet];

        $metalPerHour = 0.0;
        $crystalPerHour = 0.0;
        $deuteriumPerHour = 0.0;

        foreach ($planets as $p) {
            if ($p->isDestroyed() || $p->isMoon()) {
                continue;
            }
            $metalPerHour += $p->getMetalProductionPerHour();
            $crystalPerHour += $p->getCrystalProductionPerHour();
            $deuteriumPerHour += $p->getDeuteriumProductionPerHour();
        }

        $metal = in_array($resource, ['all', 'metal'], true) ? max(0, (int) floor($metalPerHour * 24)) : 0;
        $crystal = in_array($resource, ['all', 'crystal'], true) ? max(0, (int) floor($crystalPerHour * 24)) : 0;
        $deuterium = in_array($resource, ['all', 'deuterium'], true) ? max(0, (int) floor($deuteriumPerHour * 24)) : 0;

        return [
            'metal' => $metal,
            'crystal' => $crystal,
            'deuterium' => $deuterium,
            'total' => $metal + $crystal + $deuterium,
        ];
    }

    /**
     * Recompute persisted planet production stats when a resource/energy booster or class changes.
     *
     * @param array<string, mixed> $definition
     */
    private function refreshPlanetAfterEffect(array $definition, PlanetService $planet): void
    {
        $type = (string) $definition['type'];
        if (in_array($type, ['metal_booster', 'crystal_booster', 'deuterium_booster', 'energy_booster', 'all_resource_booster'], true)) {
            $planet->updateResourceProductionStats();
        } elseif ($type === 'character_class') {
            $player = $planet->getPlayer();
            if ($player !== null) {
                $player->refreshUser();
                foreach ($player->planets->allPlanets() as $p) {
                    if (!$p->isMoon()) {
                        $p->updateResourceProductionStats();
                    }
                }
            }
        }
    }

    /**
     * @return array{ok: bool, reason: string, is_upgrade: bool, is_extend: bool}
     */
    private function valid(bool $isUpgrade = false, bool $isExtend = false): array
    {
        return [
            'ok' => true,
            'reason' => '',
            'is_upgrade' => $isUpgrade,
            'is_extend' => $isExtend,
        ];
    }

    /**
     * @return array{ok: bool, reason: string, is_upgrade: bool, is_extend: bool}
     */
    private function invalid(string $reason): array
    {
        return [
            'ok' => false,
            'reason' => $reason,
            'is_upgrade' => false,
            'is_extend' => false,
        ];
    }

    /**
     * Build the synced Special Offers payload for a catalog item, if it is on offer today.
     *
     * @param array<string, mixed> $definition
     * @return array<string, mixed>|null
     */
    private function buildRelatedSpecialOfferPayload(
        array $definition,
        User $user,
        PlanetService $planet,
        ShopSpecialOffer|null $specialOffer = null,
    ): array|null {
        $offer = $specialOffer ?? $this->specialOfferService->findTodayOfferByItemRef((string) $definition['ref']);
        if ($offer === null) {
            return null;
        }

        return $this->buildClientItemPayload($definition, $user, $planet, null, null, null, $offer);
    }

    /**
     * @param array<string, mixed>|null $item
     * @param array<string, mixed>|null $specialOfferItem
     * @return array<string, mixed>
     */
    private function failureResponse(string $message, array|null $item = null, array|null $specialOfferItem = null): array
    {
        return [
            'error' => true,
            'status' => 'failure',
            'reload' => false,
            'message' => $message,
            'newAjaxToken' => csrf_token(),
            'item' => $item,
            'specialOfferItem' => $specialOfferItem,
        ];
    }
}
