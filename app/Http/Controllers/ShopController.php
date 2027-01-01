<?php

namespace OGame\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Http\ViewComposers\IngameMainComposer;
use OGame\Services\ItemCatalogService;
use OGame\Services\PlayerService;
use OGame\Services\ShopItemService;
use OGame\Services\SpecialOfferService;

class ShopController extends OGameController
{
    public function __construct(
        private ItemCatalogService $catalog,
        private ShopItemService $shopItemService,
        private SpecialOfferService $specialOfferService,
    ) {
    }

    /**
     * Show the shop and inventory index page.
     */
    public function index(PlayerService $player): View
    {
        $this->setBodyId('shop');

        $planet = $player->planets->current();
        $user = $player->getUser();
        $payloads = $this->shopItemService->getShopAndInventoryPayloads($user, $planet);
        $categories = $this->catalog->getCategories();
        $itemOrders = $this->catalog->getItemOrders();
        $itemOrders[ItemCatalogService::CATEGORY_SPECIAL_OFFERS] = $payloads['specialOfferOrders'];

        $categoryCounts = [];
        foreach ($categories as $category) {
            $categoryCounts[$category['rel']] = count($itemOrders[$category['rel']] ?? []);
        }

        return view('ingame.shop.index', [
            'categories' => $categories,
            'categoryCounts' => $categoryCounts,
            'itemsShop' => $payloads['shop'],
            'itemsInventory' => $payloads['inventory'],
            'itemOrders' => $itemOrders,
            'initialCategory' => ItemCatalogService::CATEGORY_SPECIAL_OFFERS,
            'detailUrl' => route('shop.detail'),
        ]);
    }

    /**
     * Return HTML fragment for the #detail slide-in panel.
     */
    public function detail(Request $request, PlayerService $player): View
    {
        $ref = (string) $request->query('type', '');
        $specialOffer = $this->specialOfferService->findTodayOfferByKey($ref);

        if ($specialOffer !== null) {
            $definition = $this->catalog->find($specialOffer->item_ref);
        } else {
            $definition = $this->catalog->find($ref);
        }

        if ($definition === null) {
            abort(404);
        }

        $planet = $player->planets->current();
        $item = $this->shopItemService->buildClientItemPayload(
            $definition,
            $player->getUser(),
            $planet,
            null,
            null,
            null,
            $specialOffer,
        );

        return view('ingame.shop.detail', [
            'item' => $item,
        ]);
    }

    /**
     * Purchase an item with Dark Matter and place it into the player's inventory.
     */
    public function buy(Request $request, PlayerService $player, string $ref): JsonResponse
    {
        $planet = $player->planets->current();
        $result = $this->shopItemService->buyItem($player->getUser(), $planet, $ref, $this->parseSpecialOfferId($request));

        return response()->json($result);
    }

    /**
     * Activate an item owned in the player's inventory.
     */
    public function activate(Request $request, PlayerService $player, string $ref): JsonResponse
    {
        $planet = $player->planets->current();
        $result = $this->shopItemService->activateItem($player->getUser(), $planet, $ref, $this->parseSpecialOfferId($request));

        return response()->json($result);
    }

    /**
     * Atomically purchase and immediately activate an item.
     */
    public function buyAndActivate(Request $request, PlayerService $player, string $ref): JsonResponse
    {
        $planet = $player->planets->current();
        $result = $this->shopItemService->buyAndActivateItem($player->getUser(), $planet, $ref, $this->parseSpecialOfferId($request));

        return response()->json($result);
    }

    /**
     * Parse optional positive special_offer query/input parameter.
     */
    private function parseSpecialOfferId(Request $request): int|null
    {
        $raw = $request->input('special_offer');
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_int($raw) && $raw > 0) {
            return $raw;
        }

        if (is_string($raw) && ctype_digit($raw) && (int) $raw > 0) {
            return (int) $raw;
        }

        return null;
    }

    /**
     * Return the current resource bar JSON payload for live Dark Matter and resource refreshes.
     */
    public function fetchResources(IngameMainComposer $composer): JsonResponse
    {
        return response()->json($composer->getResourcesBarPayload());
    }
}
