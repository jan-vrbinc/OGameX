<?php

namespace OGame\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OGame\Http\ViewComposers\IngameMainComposer;
use OGame\Services\ItemCatalogService;
use OGame\Services\PlayerService;
use OGame\Services\ShopItemService;

class ShopController extends OGameController
{
    public function __construct(
        private ItemCatalogService $catalog,
        private ShopItemService $shopItemService,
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
        $definition = $this->catalog->find($ref);
        if ($definition === null) {
            abort(404);
        }

        $planet = $player->planets->current();
        $item = $this->shopItemService->buildClientItemPayload($definition, $player->getUser(), $planet);

        return view('ingame.shop.detail', [
            'item' => $item,
        ]);
    }

    /**
     * Purchase an item with Dark Matter and place it into the player's inventory.
     */
    public function buy(PlayerService $player, string $ref): JsonResponse
    {
        $planet = $player->planets->current();
        $result = $this->shopItemService->buyItem($player->getUser(), $planet, $ref);

        return response()->json($result);
    }

    /**
     * Activate an item owned in the player's inventory.
     */
    public function activate(PlayerService $player, string $ref): JsonResponse
    {
        $planet = $player->planets->current();
        $result = $this->shopItemService->activateItem($player->getUser(), $planet, $ref);

        return response()->json($result);
    }

    /**
     * Atomically purchase and immediately activate an item.
     */
    public function buyAndActivate(PlayerService $player, string $ref): JsonResponse
    {
        $planet = $player->planets->current();
        $result = $this->shopItemService->buyAndActivateItem($player->getUser(), $planet, $ref);

        return response()->json($result);
    }

    /**
     * Return the current resource bar JSON payload for live Dark Matter and resource refreshes.
     */
    public function fetchResources(IngameMainComposer $composer): JsonResponse
    {
        return response()->json($composer->getResourcesBarPayload());
    }
}
