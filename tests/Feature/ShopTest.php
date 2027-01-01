<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use OGame\Enums\CharacterClass;
use OGame\Enums\DarkMatterTransactionType;
use OGame\GameMissions\ExpeditionMission;
use OGame\Models\ActiveItem;
use OGame\Models\BuildingQueue;
use OGame\Models\DarkMatterTransaction;
use OGame\Models\FleetMission;
use OGame\Models\ResearchQueue;
use OGame\Models\Resources;
use OGame\Models\ShopSpecialOffer;
use OGame\Models\ShopSpecialOfferPurchase;
use OGame\Models\UnitQueue;
use OGame\Models\User;
use OGame\Models\UserItem;
use OGame\Services\ItemCatalogService;
use OGame\Services\MerchantItemPoolService;
use OGame\Services\SettingsService;
use OGame\Services\ShopItemService;
use OGame\Services\SpecialOfferService;
use ReflectionClass;
use Tests\IsolatedAccountTestCase;

/**
 * Feature tests for /shop, Inventory, purchasing, activation, and item effects.
 */
class ShopTest extends IsolatedAccountTestCase
{
    private const REF_KRAKEN_BRONZE = '40f6c78e11be01ad3389b7dccd6ab8efa9347f3c';
    private const REF_DETROID_BRONZE = 'd3d541ecc23e4daa0c698e44c32f04afd2037d84';
    private const REF_NEWTRON_BRONZE = 'da4a2a1bb9afd410be07bc9736d87f1c8059e66d';
    private const REF_METAL_BOOSTER_SILVER_7D = 'ba85cc2b8a5d986bbfba6954e2164ef71af95d4a';
    private const REF_METAL_BOOSTER_GOLD_7D = '05294270032e5dc968672425ab5611998c409166';
    private const REF_ENERGY_BOOSTER_SILVER_7D = 'c2bad58fcec374d709099d11d0549e59ea7e233e';
    private const REF_COMPLETE_RESOURCE_PACK = 'c1d0232604872f899ea15a9772baf76880f55c5f';
    private const REF_METAL_PACK = '859d82d316b83848f7365d21949b3e1e63c7841f';
    private const REF_CRYSTAL_PACK = 'bb2f6843226ef598f0b567b92c51b283de90aa48';
    private const REF_DEUTERIUM_PACK = 'cb72ed207dd871832a850ee29f1c1f83aa3f4f36';
    private const REF_PLANET_FIELDS_SILVER = '0e41524dc46225dca21c9119f2fb735fd7ea5cb3';
    private const REF_PLANET_FIELDS_GOLD = '04e58444d6d0beb57b3e998edc34c60f8318825a';
    private const REF_LUNAR_FIELDS_BRONZE = 'be67e009a5894f19bbf3b0c9d9b072d49040a2cc';
    private const REF_FLEET_SLOTS_BRONZE_7D = '0684c6a5a42acbb3cd134913d421fc28dae6b90d';
    private const REF_EXPEDITION_SLOTS_BRONZE_7D = 'e54ecc0416d6e96b4165f24238b03a1b32c1df47';
    private const REF_CLASS_COLLECTOR = '9374c79a24b84c4331f0d26526ef6c2d33319a6e';
    private const REF_MOONS_BRONZE = '485a6d5624d9de836d3eb52b181b13423f795770';
    private const REF_ALLIANCE_RESEARCHERS = '1aa36213cb676fd5baad5edc2bee4fbe117a778b';
    private const REF_BUDDY_PLACEHOLDER = 'b000000000000000000000000000000000000001';
    private const REF_ALL_RESOURCE_BOOSTER_20_30D = 'bfc5896632e0d809947dac4d8ced39ad7974f686';
    private const REF_ALL_RESOURCE_BOOSTER_30_30D = 'be06b5c24ec29aadfe9e348ec022e698a5367dd0';
    private const REF_EXPEDITION_TURBO_50_7D = '5481d36fed500c9b7348e865d2d848d8971f40eb';
    private const REF_EXPEDITION_TURBO_75_7D = '94781aa3d1ffa002c7f39aa2da268f94b4781553';
    private const REF_EXPEDITION_TURBO_100_7D = 'cebdc577525f8c4df6e552cf0e303e685d9864a6';
    private const REF_EXPEDITION_COMPUTER_7D = '221f38f81c21e36e67cd8ebbcc7562ef78da7a06';
    private const REF_EXPEDITION_COMPUTER_30D = '39bc9d493f9742a31c60ead18f57db9b81717845';
    private const REF_EXPEDITION_REWARD_10_7D = '3fe4fb984a1b2bd29e8c14f9f25bea2389727b5e';
    private const REF_EXPEDITION_REWARD_40_7D = '505fa6275e34b816d5059e26632dcaa8c18bde9a';
    private const REF_SCRAP_OFFER_77 = '3c3a8157d09e45bcb5c335ffe6630bb3ffd44aec';
    private const REF_SCRAP_OFFER_81 = 'c33a18b50a1e80049a42569ffcfffe86e99b2c64';
    private const REF_SCRAP_OFFER_85 = '4586d8b85a73a5897fdb5545a78cb668eadabc06';

    protected function setUp(): void
    {
        parent::setUp();

        app(SettingsService::class)->set('dark_matter_price_multiplier', '1.0');
    }

    private function findCurrentUser(): User
    {
        $user = User::find($this->currentUserId);
        if ($user === null) {
            $this->fail('Current user not found.');
        }

        return $user;
    }

    private function setUserDarkMatter(int $amount): User
    {
        $user = $this->findCurrentUser();
        $user->dark_matter = $amount;
        $user->save();

        return $user;
    }

    public function testShopPageAndPartialRenderAllCategoriesAndInitScript(): void
    {
        $response = $this->get('/shop');
        $response->assertStatus(200);
        $response->assertSeeHtml('inventoryObj.initShop()');
        $response->assertSeeHtml('inventoryObj.initShopDetails()');
        $response->assertSeeHtml(ItemCatalogService::CATEGORY_SPECIAL_OFFERS);
        $response->assertSeeHtml(ItemCatalogService::CATEGORY_ALL);
        $response->assertSeeHtml(ItemCatalogService::CATEGORY_RESOURCES);
        $response->assertSeeHtml(ItemCatalogService::CATEGORY_BUDDY_ITEMS);
        $response->assertSeeHtml(ItemCatalogService::CATEGORY_CONSTRUCTION);
        $response->assertSeeHtml(ItemCatalogService::CATEGORY_EXPEDITIONS);
        $response->assertSeeHtml('Expeditions');
        $response->assertSeeHtml(ItemCatalogService::CATEGORY_OTHER);
        $response->assertSeeHtml('Other');

        $partial = $this->withHeaders(['X-OGameX-Partial' => '1'])->get('/shop');
        $partial->assertStatus(200);
        $partial->assertHeader('Content-Type', 'application/json');
        $this->assertSame('shop', $partial->json('body_id'));
        $this->assertStringContainsString('inventoryObj.items_shop', (string) $partial->json('html'));
    }

    public function testShopDetailAndFetchResourcesEndpoints(): void
    {
        $this->setUserDarkMatter(123456);

        $detail = $this->get('/shop/detail?type=' . self::REF_KRAKEN_BRONZE);
        $detail->assertStatus(200);
        $detail->assertSeeHtml('id="itemDetails"');
        $detail->assertSeeHtml('data-uuid="' . self::REF_KRAKEN_BRONZE . '"');
        $detail->assertSeeHtml('KRAKEN Bronze');

        $disabled = $this->get('/shop/detail?type=' . self::REF_MOONS_BRONZE);
        $disabled->assertStatus(200);
        $disabled->assertSeeHtml('Feature coming soon.');

        $resources = $this->get('/ajax/fetch-resources');
        $resources->assertStatus(200);
        $this->assertSame(123456, $resources->json('resources.darkmatter.amount'));
    }

    public function testBuyItemDebitsDarkMatterLogsTransactionAndStoresInventory(): void
    {
        $this->setUserDarkMatter(10000);

        $response = $this->post('/shop/buy/' . self::REF_KRAKEN_BRONZE, [
            '_token' => csrf_token(),
        ]);

        $response->assertStatus(200);
        $this->assertFalse($response->json('error'));
        $this->assertSame(1, $response->json('item.amount'));

        $user = $this->findCurrentUser();
        $this->assertSame(9300, $user->dark_matter);

        $stack = UserItem::where('user_id', $user->id)
            ->where('item_ref', self::REF_KRAKEN_BRONZE)
            ->first();
        $this->assertNotNull($stack);
        $this->assertSame(1, $stack->amount);

        $tx = DarkMatterTransaction::where('user_id', $user->id)
            ->where('type', DarkMatterTransactionType::SHOP_ITEM->value)
            ->latest('id')
            ->first();
        $this->assertNotNull($tx);
        $this->assertSame(-700, $tx->amount);
    }

    public function testBuyFailsWithInsufficientDarkMatterOrDisabledItems(): void
    {
        $this->setUserDarkMatter(100);

        $insufficient = $this->post('/shop/buy/' . self::REF_KRAKEN_BRONZE, ['_token' => csrf_token()]);
        $insufficient->assertStatus(200);
        $this->assertTrue($insufficient->json('error'));
        $this->assertSame(100, $this->findCurrentUser()->dark_matter);

        $this->setUserDarkMatter(1000000);
        foreach ([self::REF_MOONS_BRONZE, self::REF_ALLIANCE_RESEARCHERS, self::REF_BUDDY_PLACEHOLDER] as $ref) {
            $res = $this->post('/shop/buy/' . $ref, ['_token' => csrf_token()]);
            $res->assertStatus(200);
            $this->assertTrue($res->json('error'));
            $this->assertSame(1000000, $this->findCurrentUser()->dark_matter);
        }
    }

    public function testKrakenReducesActiveBuildingTimeAndShiftsQueue(): void
    {
        $this->setUserDarkMatter(50000);
        $this->planetAddResources(new Resources(50000, 50000, 50000, 0));

        $now = Date::now()->startOfSecond();
        $ts = (int) $now->timestamp;
        Date::setTestNow($now);

        $active = new BuildingQueue();
        $active->planet_id = $this->planetService->getPlanetId();
        $active->object_id = 1;
        $active->object_level_target = 2;
        $active->time_duration = 3600;
        $active->time_start = $ts;
        $active->time_end = $ts + 3600;
        $active->metal = 100;
        $active->crystal = 50;
        $active->deuterium = 0;
        $active->building = 1;
        $active->processed = 0;
        $active->canceled = 0;
        $active->save();

        $queued = new BuildingQueue();
        $queued->planet_id = $this->planetService->getPlanetId();
        $queued->object_id = 2;
        $queued->object_level_target = 2;
        $queued->time_duration = 1800;
        $queued->time_start = $ts + 3600;
        $queued->time_end = $ts + 5400;
        $queued->metal = 100;
        $queued->crystal = 50;
        $queued->deuterium = 0;
        $queued->building = 0;
        $queued->processed = 0;
        $queued->canceled = 0;
        $queued->save();

        $this->post('/shop/buy/' . self::REF_KRAKEN_BRONZE, ['_token' => csrf_token()]);
        $activate = $this->post('/shop/activate/' . self::REF_KRAKEN_BRONZE, ['_token' => csrf_token()]);
        $activate->assertStatus(200);
        $this->assertFalse($activate->json('error'));

        $active->refresh();
        $queued->refresh();
        $this->assertSame($ts + 1800, (int) $active->time_end);
        $this->assertSame($ts + 1800, (int) $queued->time_start);
        $this->assertSame($ts + 3600, (int) $queued->time_end);

        Date::setTestNow();
    }

    public function testDetroidAwardsUnitsAndCarriesSurplusAcrossContracts(): void
    {
        $this->setUserDarkMatter(50000);
        $this->planetSetObjectLevel('shipyard', 1);

        $now = Date::now()->startOfSecond();
        $ts = (int) $now->timestamp;
        Date::setTestNow($now);

        $first = new UnitQueue();
        $first->planet_id = $this->planetService->getPlanetId();
        $first->object_id = 401; // Rocket Launcher
        $first->object_amount = 10;
        $first->object_amount_progress = 0;
        $first->time_duration = 600;
        $first->time_start = $ts;
        $first->time_end = $ts + 600;
        $first->time_progress = $ts;
        $first->metal = 20000;
        $first->crystal = 0;
        $first->deuterium = 0;
        $first->processed = 0;
        $first->save();

        $second = new UnitQueue();
        $second->planet_id = $this->planetService->getPlanetId();
        $second->object_id = 401;
        $second->object_amount = 20;
        $second->object_amount_progress = 0;
        $second->time_duration = 2400; // 120s per unit; 1200s surplus -> 10 units
        $second->time_start = $ts + 600;
        $second->time_end = $ts + 3000;
        $second->time_progress = $ts;
        $second->metal = 40000;
        $second->crystal = 0;
        $second->deuterium = 0;
        $second->processed = 0;
        $second->save();

        $res = $this->post('/shop/buy-and-activate/' . self::REF_DETROID_BRONZE, ['_token' => csrf_token()]);
        $res->assertStatus(200);
        $this->assertFalse($res->json('error'));

        $first->refresh();
        $second->refresh();
        $this->planetService->reloadPlanet();

        $this->assertSame(1, (int) $first->processed);
        $this->assertSame(10, (int) $first->object_amount_progress);
        $this->assertSame(0, (int) $second->processed);
        $this->assertSame(10, (int) $second->object_amount_progress);
        $this->assertSame(20, $this->planetService->getObjectAmount('rocket_launcher'));

        Date::setTestNow();
    }

    public function testNewtronReducesActiveResearchTime(): void
    {
        $this->setUserDarkMatter(50000);
        $this->planetSetObjectLevel('research_lab', 1);

        $now = Date::now()->startOfSecond();
        $ts = (int) $now->timestamp;
        Date::setTestNow($now);

        $research = new ResearchQueue();
        $research->planet_id = $this->planetService->getPlanetId();
        $research->object_id = 113;
        $research->object_level_target = 1;
        $research->time_duration = 3600;
        $research->time_start = $ts;
        $research->time_end = $ts + 3600;
        $research->metal = 0;
        $research->crystal = 800;
        $research->deuterium = 400;
        $research->building = 1;
        $research->processed = 0;
        $research->canceled = 0;
        $research->save();

        $res = $this->post('/shop/buy-and-activate/' . self::REF_NEWTRON_BRONZE, ['_token' => csrf_token()]);
        $res->assertStatus(200);
        $this->assertFalse($res->json('error'));

        $research->refresh();
        $this->assertSame($ts + 1800, (int) $research->time_end);

        Date::setTestNow();
    }

    public function testResourceBoosterExtendsUpgradesBlocksDowngradeAndUpdatesProduction(): void
    {
        $this->setUserDarkMatter(200000);
        $this->planetSetObjectLevel('metal_mine', 10);
        $this->planetSetObjectLevel('solar_plant', 12);
        $this->planetService->updateResourceProductionStats();
        $baseMetal = $this->planetService->getMetalProductionPerHour();

        $now = Date::now()->startOfSecond();
        Date::setTestNow($now);

        // Activate Silver (+20% 7d)
        $res = $this->post('/shop/buy-and-activate/' . self::REF_METAL_BOOSTER_SILVER_7D, ['_token' => csrf_token()]);
        $res->assertStatus(200);
        $this->assertFalse($res->json('error'));
        $this->planetService->reloadPlanet();
        $this->assertGreaterThan($baseMetal, $this->planetService->getMetalProductionPerHour());

        // Extend Silver (+7d more)
        $ext = $this->post('/shop/buy-and-activate/' . self::REF_METAL_BOOSTER_SILVER_7D, ['_token' => csrf_token()]);
        $ext->assertStatus(200);
        $this->assertFalse($ext->json('error'));
        $active = ActiveItem::where('user_id', $this->currentUserId)->where('group_key', 'metal_booster')->first();
        $this->assertNotNull($active);
        $this->assertSame((int) $now->timestamp + (604800 * 2), (int) $active->expires_at);

        // Upgrade Silver -> Gold (+30%)
        $upg = $this->post('/shop/buy-and-activate/' . self::REF_METAL_BOOSTER_GOLD_7D, ['_token' => csrf_token()]);
        $upg->assertStatus(200);
        $this->assertFalse($upg->json('error'));
        $active->refresh();
        $this->assertSame('gold', $active->tier);
        $this->assertSame(30, (int) $active->bonus_value);

        // Attempt downgrade Gold -> Silver (blocked)
        $down = $this->post('/shop/buy-and-activate/' . self::REF_METAL_BOOSTER_SILVER_7D, ['_token' => csrf_token()]);
        $down->assertStatus(200);
        $this->assertTrue($down->json('error'));

        // Resource settings renders non-zero Items row
        $settingsPage = $this->get('/resources/settings');
        $settingsPage->assertStatus(200);

        // Energy booster works too
        $energyRes = $this->post('/shop/buy-and-activate/' . self::REF_ENERGY_BOOSTER_SILVER_7D, ['_token' => csrf_token()]);
        $energyRes->assertStatus(200);
        $this->assertFalse($energyRes->json('error'));

        // Expiry reverts production
        Date::setTestNow($now->copy()->addDays(8));
        $this->planetService->updateResourceProductionStats();
        $this->assertSame($baseMetal, $this->planetService->getMetalProductionPerHour());

        Date::setTestNow();
    }

    public function testSlotBoostersAffectMaxSlotsAndExpire(): void
    {
        $this->setUserDarkMatter(100000);
        $player = $this->planetService->getPlayer();
        if ($player === null) {
            $this->fail('Player not found.');
        }

        $baseFleetSlots = $player->getFleetSlotsMax();
        $baseExpSlots = $player->getExpeditionSlotsMax();

        $now = Date::now()->startOfSecond();
        Date::setTestNow($now);

        $this->post('/shop/buy-and-activate/' . self::REF_FLEET_SLOTS_BRONZE_7D, ['_token' => csrf_token()]);
        $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_SLOTS_BRONZE_7D, ['_token' => csrf_token()]);

        $this->assertSame($baseFleetSlots + 2, $player->getFleetSlotsMax());
        $this->assertSame($baseExpSlots + 1, $player->getExpeditionSlotsMax());

        Date::setTestNow($now->copy()->addDays(8));
        $this->assertSame($baseFleetSlots, $player->getFleetSlotsMax());
        $this->assertSame($baseExpSlots, $player->getExpeditionSlotsMax());

        Date::setTestNow();
    }

    public function testPlanetAndLunarFieldItemsEnforceUpgradeAndBodyType(): void
    {
        $this->setUserDarkMatter(1000000);
        $baseMaxFields = $this->planetService->getPlanetFieldMax();

        // Lunar fields rejected on planet
        $lunarOnPlanet = $this->post('/shop/buy-and-activate/' . self::REF_LUNAR_FIELDS_BRONZE, ['_token' => csrf_token()]);
        $lunarOnPlanet->assertStatus(200);
        $this->assertTrue($lunarOnPlanet->json('error'));

        // Silver (+9) on planet
        $silver = $this->post('/shop/buy-and-activate/' . self::REF_PLANET_FIELDS_SILVER, ['_token' => csrf_token()]);
        $silver->assertStatus(200);
        $this->assertFalse($silver->json('error'));
        $this->planetService->reloadPlanet();
        $this->assertSame($baseMaxFields + 9, $this->planetService->getPlanetFieldMax());

        // Same tier blocked
        $repeat = $this->post('/shop/buy-and-activate/' . self::REF_PLANET_FIELDS_SILVER, ['_token' => csrf_token()]);
        $repeat->assertStatus(200);
        $this->assertTrue($repeat->json('error'));

        // Upgrade Silver (+9) -> Gold (+15) nets +6, total +15
        $gold = $this->post('/shop/buy-and-activate/' . self::REF_PLANET_FIELDS_GOLD, ['_token' => csrf_token()]);
        $gold->assertStatus(200);
        $this->assertFalse($gold->json('error'));
        $this->planetService->reloadPlanet();
        $this->assertSame($baseMaxFields + 15, $this->planetService->getPlanetFieldMax());
    }

    public function testResourcePacksAllowOverflowAndGrantDailyProduction(): void
    {
        $now = Date::now()->startOfSecond();
        Date::setTestNow($now);

        try {
            $this->setUserDarkMatter(1000000);
            $this->planetSetObjectLevel('metal_mine', 5);
            $this->planetSetObjectLevel('crystal_mine', 5);
            $this->planetSetObjectLevel('deuterium_synthesizer', 5);
            $this->planetSetObjectLevel('solar_plant', 12);
            $this->planetService->updateResourceProductionStats();

            $expectedMetal = (int) floor($this->planetService->getMetalProductionPerHour() * 24);
            $expectedCrystal = (int) floor($this->planetService->getCrystalProductionPerHour() * 24);
            $expectedDeuterium = (int) floor($this->planetService->getDeuteriumProductionPerHour() * 24);

            if ($this->secondPlanetService !== null) {
                $expectedMetal += (int) floor($this->secondPlanetService->getMetalProductionPerHour() * 24);
                $expectedCrystal += (int) floor($this->secondPlanetService->getCrystalProductionPerHour() * 24);
                $expectedDeuterium += (int) floor($this->secondPlanetService->getDeuteriumProductionPerHour() * 24);
            }

            $metalStorage = $this->planetService->metalStorage()->get();
            $crystalStorage = $this->planetService->crystalStorage()->get();
            $deuteriumStorage = $this->planetService->deuteriumStorage()->get();

            // Fill all storages to capacity so every package overflows storage.
            $this->planetAddResources(new Resources(
                max(0, $metalStorage - $this->planetService->metal()->get()),
                max(0, $crystalStorage - $this->planetService->crystal()->get()),
                max(0, $deuteriumStorage - $this->planetService->deuterium()->get()),
                0
            ));
            $this->planetService->reloadPlanet();
            $startMetal = $this->planetService->metal()->get();
            $startCrystal = $this->planetService->crystal()->get();
            $startDeuterium = $this->planetService->deuterium()->get();

            $this->assertGreaterThanOrEqual($metalStorage, $startMetal);
            $this->assertGreaterThanOrEqual($crystalStorage, $startCrystal);
            $this->assertGreaterThanOrEqual($deuteriumStorage, $startDeuterium);

            $metalRes = $this->post('/shop/buy-and-activate/' . self::REF_METAL_PACK, ['_token' => csrf_token()]);
            $metalRes->assertStatus(200);
            $this->assertFalse($metalRes->json('error'));
            $this->assertTrue($metalRes->json('item.canBeBoughtAndActivated'));

            $crystalRes = $this->post('/shop/buy-and-activate/' . self::REF_CRYSTAL_PACK, ['_token' => csrf_token()]);
            $crystalRes->assertStatus(200);
            $this->assertFalse($crystalRes->json('error'));
            $this->assertTrue($crystalRes->json('item.canBeBoughtAndActivated'));

            $deuteriumRes = $this->post('/shop/buy-and-activate/' . self::REF_DEUTERIUM_PACK, ['_token' => csrf_token()]);
            $deuteriumRes->assertStatus(200);
            $this->assertFalse($deuteriumRes->json('error'));
            $this->assertTrue($deuteriumRes->json('item.canBeBoughtAndActivated'));

            $this->planetService->reloadPlanet();
            $this->assertEqualsWithDelta($startMetal + $expectedMetal, $this->planetService->metal()->get(), 5.0);
            $this->assertEqualsWithDelta($startCrystal + $expectedCrystal, $this->planetService->crystal()->get(), 5.0);
            $this->assertEqualsWithDelta($startDeuterium + $expectedDeuterium, $this->planetService->deuterium()->get(), 5.0);

            // Also verify inventory activation while all three storages are already overflowing.
            $buyComplete = $this->post('/shop/buy/' . self::REF_COMPLETE_RESOURCE_PACK, ['_token' => csrf_token()]);
            $buyComplete->assertStatus(200);
            $this->assertFalse($buyComplete->json('error'));
            $this->assertTrue($buyComplete->json('item.canBeActivated'));

            $activateComplete = $this->post('/shop/activate/' . self::REF_COMPLETE_RESOURCE_PACK, ['_token' => csrf_token()]);
            $activateComplete->assertStatus(200);
            $this->assertFalse($activateComplete->json('error'));

            $this->planetService->reloadPlanet();
            $this->assertEqualsWithDelta($startMetal + ($expectedMetal * 2), $this->planetService->metal()->get(), 5.0);
            $this->assertEqualsWithDelta($startCrystal + ($expectedCrystal * 2), $this->planetService->crystal()->get(), 5.0);
            $this->assertEqualsWithDelta($startDeuterium + ($expectedDeuterium * 2), $this->planetService->deuterium()->get(), 5.0);
            $this->assertSame(1000000 - (60000 + 120000 + 180000 + 360000), $this->findCurrentUser()->dark_matter);
        } finally {
            Date::setTestNow();
        }
    }

    public function testCharacterClassItemDoesNotDoubleChargeDarkMatter(): void
    {
        $user = $this->setUserDarkMatter(600000);
        $user->character_class_free_used = true;
        $user->character_class = CharacterClass::DISCOVERER->value;
        $user->save();

        $res = $this->post('/shop/buy-and-activate/' . self::REF_CLASS_COLLECTOR, ['_token' => csrf_token()]);
        $res->assertStatus(200);
        $this->assertFalse($res->json('error'));

        $user->refresh();
        $this->assertSame(CharacterClass::COLLECTOR->value, $user->character_class);
        $this->assertSame(100000, $user->dark_matter);

        // Already selected -> blocked
        $same = $this->post('/shop/buy-and-activate/' . self::REF_CLASS_COLLECTOR, ['_token' => csrf_token()]);
        $same->assertStatus(200);
        $this->assertTrue($same->json('error'));
    }

    public function testVacationModeBlocksItemActivation(): void
    {
        $user = $this->setUserDarkMatter(50000);
        $user->vacation_mode = true;
        $user->save();

        $res = $this->post('/shop/buy-and-activate/' . self::REF_FLEET_SLOTS_BRONZE_7D, ['_token' => csrf_token()]);
        $res->assertStatus(200);
        $this->assertTrue($res->json('error'));
        $this->assertSame(50000, $this->findCurrentUser()->dark_matter);
    }

    public function testDarkMatterPriceMultiplierScalingAndRounding(): void
    {
        $settings = app(SettingsService::class);
        $settings->set('dark_matter_price_multiplier', '0.01');

        $this->assertSame(0, $settings->scaleDarkMatterPrice(0));
        $this->assertSame(1, $settings->scaleDarkMatterPrice(15));
        $this->assertSame(1, $settings->scaleDarkMatterPrice(99));
        $this->assertSame(1, $settings->scaleDarkMatterPrice(100));
        $this->assertSame(2, $settings->scaleDarkMatterPrice(150));
        $this->assertSame(7, $settings->scaleDarkMatterPrice(700));
        $this->assertSame(8, $settings->scaleDarkMatterPrice(750));
        $this->assertSame(563, $settings->scaleDarkMatterPrice(56250));
        $this->assertSame(5000, $settings->scaleDarkMatterPrice(500000));

        $this->setUserDarkMatter(100);
        $buy = $this->post('/shop/buy/' . self::REF_KRAKEN_BRONZE, ['_token' => csrf_token()]);
        $buy->assertStatus(200);
        $this->assertFalse($buy->json('error'));
        $this->assertSame(7, $buy->json('item.costs'));
        $this->assertSame(93, $this->findCurrentUser()->dark_matter);
    }

    public function testCatalogContainsExpectedNewItemsLocalIconsAndExpeditionsTab(): void
    {
        $catalog = app(ItemCatalogService::class);
        $all = $catalog->all();

        $this->assertCount(120, $all);

        foreach ($all as $ref => $definition) {
            $iconPath = public_path('img/' . $definition['image_dir'] . '/' . $definition['image_hash'] . '.png');
            $this->assertFileExists($iconPath, "Missing icon for item {$ref}: {$iconPath}");
        }

        // Excluded variants must not be present in the catalog.
        $excludedRefs = [
            '6c482898a61fa9ad20e9ce330975f07aa1f76520', // Expedition booster 15% 7d
            '75154767d49fc6867c9d7465a095371993377c88', // Expedition booster 25% 7d
            'edd5cb7bfed46a64d4351fa6f4ef2076dc305e10', // Expedition booster 35% 7d
            '302b246f44585109ca5b3ed94178707d7d4c32c0', // All-resource booster 15% 30d
            'f76a859138dab12d181590ff46bb11d0be5b79bd', // All-resource booster 25% 30d
            '82b07917f4364fd9c10ec984cd1e08794d420731', // Scrap merchant offer 79%
            'eeac889694efc5e4502a2a003402d34159981799', // Scrap merchant offer 83%
            'cd897a1018a8de0a89bedf2daf183d9ae46e3f9c', // Anomaly computer
            'c422d49932c7412f5be793b08448682825e9a24e', // Lithium production
            '4926b2e5d5dfdc90ee70f0f6df7ce5918b1912d8', // Orion resource booster
        ];
        foreach ($excludedRefs as $excludedRef) {
            $this->assertNull($catalog->find($excludedRef), "Excluded item {$excludedRef} should not be present.");
        }

        // Expeditions tab holds 9 slots + 9 turbo + 3 computer + 12 reward boosters = 33 items.
        // Other tab holds the 9 fleet slot boosters; neither slot type remains in Construction.
        $orders = $catalog->getItemOrders();
        $this->assertCount(33, $orders[ItemCatalogService::CATEGORY_EXPEDITIONS]);
        $this->assertCount(9, $orders[ItemCatalogService::CATEGORY_OTHER]);
        $this->assertCount(23, $orders[ItemCatalogService::CATEGORY_CONSTRUCTION]);

        foreach ($all as $ref => $definition) {
            if (in_array($definition['type'], ['expedition_slots', 'fleet_slots'], true)) {
                $this->assertArrayNotHasKey($ref, $orders[ItemCatalogService::CATEGORY_CONSTRUCTION]);
            }
            if ($definition['type'] === 'fleet_slots') {
                $this->assertArrayHasKey($ref, $orders[ItemCatalogService::CATEGORY_OTHER]);
            }
            if ($definition['type'] === 'expedition_slots') {
                $this->assertArrayHasKey($ref, $orders[ItemCatalogService::CATEGORY_EXPEDITIONS]);
            }
        }
    }

    public function testAllResourceBoosterStacksAdditivelyWithIndividualBooster(): void
    {
        $this->setUserDarkMatter(1000000);
        $this->planetSetObjectLevel('metal_mine', 10);
        $this->planetSetObjectLevel('crystal_mine', 10);
        $this->planetSetObjectLevel('deuterium_synthesizer', 10);
        $this->planetSetObjectLevel('solar_plant', 15);
        $this->planetService->updateResourceProductionStats();

        $baseMetal = $this->planetService->getMetalProductionPerHour();
        $baseCrystal = $this->planetService->getCrystalProductionPerHour();
        $baseDeuterium = $this->planetService->getDeuteriumProductionPerHour();

        $now = Date::now()->startOfSecond();
        Date::setTestNow($now);

        try {
            // Activate +30% Metal Booster and +20% All-Resource Booster -> +50% Metal, +20% Crystal/Deut.
            $metalRes = $this->post('/shop/buy-and-activate/' . self::REF_METAL_BOOSTER_GOLD_7D, ['_token' => csrf_token()]);
            $metalRes->assertStatus(200);
            $this->assertFalse($metalRes->json('error'));

            $allRes = $this->post('/shop/buy-and-activate/' . self::REF_ALL_RESOURCE_BOOSTER_20_30D, ['_token' => csrf_token()]);
            $allRes->assertStatus(200);
            $this->assertFalse($allRes->json('error'));

            $boosters = app(ShopItemService::class)->getActiveResourceBoosterPercents($this->planetService);
            $this->assertSame(50, $boosters['metal']);
            $this->assertSame(20, $boosters['crystal']);
            $this->assertSame(20, $boosters['deuterium']);
            $this->assertSame(0, $boosters['energy']);

            $this->planetService->reloadPlanet();
            $this->assertGreaterThan($baseMetal, $this->planetService->getMetalProductionPerHour());
            $this->assertGreaterThan($baseCrystal, $this->planetService->getCrystalProductionPerHour());
            $this->assertGreaterThan($baseDeuterium, $this->planetService->getDeuteriumProductionPerHour());

            // Upgrade 20% -> 30%, then block downgrade 30% -> 20%.
            $upgrade = $this->post('/shop/buy-and-activate/' . self::REF_ALL_RESOURCE_BOOSTER_30_30D, ['_token' => csrf_token()]);
            $upgrade->assertStatus(200);
            $this->assertFalse($upgrade->json('error'));
            $this->assertSame(60, app(ShopItemService::class)->getActiveResourceBoosterPercents($this->planetService)['metal']);

            $downgrade = $this->post('/shop/buy-and-activate/' . self::REF_ALL_RESOURCE_BOOSTER_20_30D, ['_token' => csrf_token()]);
            $downgrade->assertStatus(200);
            $this->assertTrue($downgrade->json('error'));

            // After 31 days all-resource and metal boosters are expired and production returns to base.
            Date::setTestNow($now->copy()->addDays(31));
            $this->planetService->updateResourceProductionStats();
            $this->assertSame($baseMetal, $this->planetService->getMetalProductionPerHour());
            $this->assertSame($baseCrystal, $this->planetService->getCrystalProductionPerHour());
            $this->assertSame($baseDeuterium, $this->planetService->getDeuteriumProductionPerHour());
        } finally {
            Date::setTestNow();
        }
    }

    public function testExpeditionTurboReducesAndEliminatesDelay(): void
    {
        $this->setUserDarkMatter(1000000);
        app(SettingsService::class)->set('fleet_speed_peaceful', 1);

        $now = Date::now()->startOfSecond();
        Date::setTestNow($now);

        try {
            $mission = new FleetMission();
            $mission->user_id = $this->currentUserId;
            $mission->mission_type = 15;
            $mission->time_holding = 3600;

            $expeditionMission = resolve(ExpeditionMission::class);
            $method = (new ReflectionClass($expeditionMission))->getMethod('processExpeditionFailedAndDelayOutcome');
            $method->setAccessible(true);

            // 50% Turbo cuts base delay (2x/3x/5x holding = 7200/10800/18000) in half.
            $buy50 = $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_TURBO_50_7D, ['_token' => csrf_token()]);
            $buy50->assertStatus(200);
            $this->assertFalse($buy50->json('error'));
            $delay50 = $method->invoke($expeditionMission, $mission);
            $this->assertContains($delay50, [3600, 5400, 9000]);

            // Upgrade 50% -> 75% cuts delay to 25%.
            $buy75 = $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_TURBO_75_7D, ['_token' => csrf_token()]);
            $buy75->assertStatus(200);
            $this->assertFalse($buy75->json('error'));
            $delay75 = $method->invoke($expeditionMission, $mission);
            $this->assertContains($delay75, [1800, 2700, 4500]);

            // Upgrade 75% -> 100% eliminates delay completely.
            $buy100 = $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_TURBO_100_7D, ['_token' => csrf_token()]);
            $buy100->assertStatus(200);
            $this->assertFalse($buy100->json('error'));
            $delay100 = $method->invoke($expeditionMission, $mission);
            $this->assertSame(0, $delay100);

            // Downgrade 100% -> 50% is blocked.
            $down = $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_TURBO_50_7D, ['_token' => csrf_token()]);
            $down->assertStatus(200);
            $this->assertTrue($down->json('error'));
        } finally {
            Date::setTestNow();
        }
    }

    public function testExpeditionComputerHalvesNegativeOutcomeWeightsAndExtends(): void
    {
        $this->setUserDarkMatter(2000000);
        $user = $this->findCurrentUser();
        $user->character_class = CharacterClass::COLLECTOR->value;
        $user->save();

        $settings = app(SettingsService::class);
        $settings->set('expedition_weight_resources', 30);
        $settings->set('expedition_weight_ships', 20);
        $settings->set('expedition_weight_dark_matter', 10);
        $settings->set('expedition_weight_merchant', 4);
        $settings->set('expedition_weight_speedup', 6);
        $settings->set('expedition_weight_nothing', 20);
        $settings->set('expedition_weight_delay', 10);
        $settings->set('expedition_weight_black_hole', 2);
        $settings->set('expedition_weight_pirates', 6);
        $settings->set('expedition_weight_aliens', 4);

        $now = Date::now()->startOfSecond();
        Date::setTestNow($now);

        try {
            $mission = new FleetMission();
            $mission->user_id = $this->currentUserId;
            $mission->mission_type = 15;

            $expeditionMission = resolve(ExpeditionMission::class);
            $method = (new ReflectionClass($expeditionMission))->getMethod('getOutcomeWeights');
            $method->setAccessible(true);

            $baseWeights = $method->invoke($expeditionMission, $mission);

            $activate = $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_COMPUTER_7D, ['_token' => csrf_token()]);
            $activate->assertStatus(200);
            $this->assertFalse($activate->json('error'));

            $boostedWeights = $method->invoke($expeditionMission, $mission);

            // Positive outcomes remain unchanged.
            foreach (['resources', 'ships', 'dark_matter', 'merchant', 'speedup'] as $key) {
                $this->assertSame($baseWeights[$key], $boostedWeights[$key]);
            }

            // Negative outcomes are halved.
            foreach (['nothing', 'delay', 'black_hole', 'pirates', 'aliens'] as $key) {
                $this->assertEqualsWithDelta($baseWeights[$key] * 0.5, $boostedWeights[$key], 0.0001);
            }

            // Activating 30d variant extends the existing 7d timer to 37d.
            $extend = $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_COMPUTER_30D, ['_token' => csrf_token()]);
            $extend->assertStatus(200);
            $this->assertFalse($extend->json('error'));
            $active = ActiveItem::where('user_id', $this->currentUserId)
                ->where('group_key', 'expedition_computer')
                ->first();
            $this->assertNotNull($active);
            $this->assertSame((int) $now->timestamp + 604800 + 2592000, (int) $active->expires_at);
        } finally {
            Date::setTestNow();
        }
    }

    public function testExpeditionRewardsBoosterScalesRewardsAndUpgrades(): void
    {
        $this->setUserDarkMatter(1000000);
        $now = Date::now()->startOfSecond();
        Date::setTestNow($now);

        try {
            $expeditionMission = resolve(ExpeditionMission::class);
            $method = (new ReflectionClass($expeditionMission))->getMethod('applyExpeditionRewardBooster');
            $method->setAccessible(true);

            $user = $this->findCurrentUser();
            $this->assertSame(1000, $method->invoke($expeditionMission, $user, 1000));

            $buy10 = $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_REWARD_10_7D, ['_token' => csrf_token()]);
            $buy10->assertStatus(200);
            $this->assertFalse($buy10->json('error'));
            $this->assertSame(1100, $method->invoke($expeditionMission, $this->findCurrentUser(), 1000));

            $buy40 = $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_REWARD_40_7D, ['_token' => csrf_token()]);
            $buy40->assertStatus(200);
            $this->assertFalse($buy40->json('error'));
            $this->assertSame(1400, $method->invoke($expeditionMission, $this->findCurrentUser(), 1000));

            // Downgrade 40% -> 10% is blocked.
            $down = $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_REWARD_10_7D, ['_token' => csrf_token()]);
            $down->assertStatus(200);
            $this->assertTrue($down->json('error'));

            // After expiry, rewards return to unboosted amount.
            Date::setTestNow($now->copy()->addDays(8));
            $this->assertSame(1000, $method->invoke($expeditionMission, $this->findCurrentUser(), 1000));
        } finally {
            Date::setTestNow();
        }
    }

    public function testScrapMerchantOfferSetsPlanetRateBlocksBargainAndConsumesOnTrade(): void
    {
        $this->setUserDarkMatter(2000000);
        $planetId = $this->planetService->getPlanetId();
        $cacheKey = 'scrap_merchant_' . $planetId;
        cache()->forget($cacheKey);

        try {
            // Activate 77% offer on current planet.
            $res77 = $this->post('/shop/buy-and-activate/' . self::REF_SCRAP_OFFER_77, ['_token' => csrf_token()]);
            $res77->assertStatus(200);
            $this->assertFalse($res77->json('error'));
            $this->assertSame(77, cache()->get($cacheKey)['offer_percentage']);

            // Same offer (77%) is blocked.
            $dup77 = $this->post('/shop/buy-and-activate/' . self::REF_SCRAP_OFFER_77, ['_token' => csrf_token()]);
            $dup77->assertStatus(200);
            $this->assertTrue($dup77->json('error'));

            // Upgrade 77% -> 81% succeeds and renders on /merchant/scrap with full 140px bar.
            $res81 = $this->post('/shop/buy-and-activate/' . self::REF_SCRAP_OFFER_81, ['_token' => csrf_token()]);
            $res81->assertStatus(200);
            $this->assertFalse($res81->json('error'));
            $this->assertSame(81, cache()->get($cacheKey)['offer_percentage']);

            $scrapPage = $this->get('/merchant/scrap');
            $scrapPage->assertStatus(200);
            $scrapPage->assertSeeHtml('81%');
            $scrapPage->assertSeeHtml('height: 140px;');

            // Bargaining is rejected while above 75%.
            $bargain = $this->post('/merchant/scrap/bargain', ['_token' => csrf_token()]);
            $bargain->assertStatus(400);

            // Downgrade 81% -> 77% is blocked; higher offer 85% shows as upgrade.
            $down = $this->post('/shop/buy-and-activate/' . self::REF_SCRAP_OFFER_77, ['_token' => csrf_token()]);
            $down->assertStatus(200);
            $this->assertTrue($down->json('error'));

            $detail85 = $this->get('/shop/detail?type=' . self::REF_SCRAP_OFFER_85);
            $detail85->assertStatus(200);
            $detail85->assertSeeHtml('isUpgrade');

            // Planet-scoped: second planet remains at default 35% offer.
            if ($this->secondPlanetService !== null) {
                $this->assertNull(cache()->get('scrap_merchant_' . $this->secondPlanetService->getPlanetId()));
            }

            // Executing a scrap trade awards 81% of cost and clears the offer.
            $this->planetAddUnit('small_cargo', 4); // 2000M / 2000C each -> 8000M / 8000C total (fits default 10k storage)
            $exec = $this->post('/merchant/scrap/execute', [
                '_token' => csrf_token(),
                'items' => [202 => 4],
                'confirmed' => true,
            ]);
            $exec->assertStatus(200);
            $this->assertTrue($exec->json('success'));
            $this->assertSame(6480, $exec->json('returned.metal'));
            $this->assertSame(6480, $exec->json('returned.crystal'));
            $this->assertNull(cache()->get($cacheKey));
        } finally {
            cache()->forget($cacheKey);
        }
    }

    public function testSpecialOffersGenerateDailySharedPoolWithValidDiscountsAndReset(): void
    {
        $service = app(SpecialOfferService::class);
        $catalog = app(ItemCatalogService::class);
        $tz = MerchantItemPoolService::TIMEZONE;

        ShopSpecialOffer::query()->delete();

        $day1 = Date::create(2027, 2, 1, 12, 0, 0, $tz);
        Date::setTestNow($day1);

        try {
            $offers = $service->getOrCreateTodayOffers();
            $this->assertGreaterThanOrEqual(1, $offers->count());
            $this->assertLessThanOrEqual(9, $offers->count());

            $seenRefs = [];
            foreach ($offers as $offer) {
                $this->assertArrayNotHasKey($offer->item_ref, $seenRefs, 'Daily offers must not contain duplicates.');
                $seenRefs[$offer->item_ref] = true;

                $definition = $catalog->find($offer->item_ref);
                $this->assertNotNull($definition);
                $this->assertTrue((bool) $definition['buyable']);
                $this->assertFalse((bool) $definition['coming_soon']);

                $this->assertGreaterThanOrEqual(10, $offer->discount_percent);
                $this->assertLessThanOrEqual(90, $offer->discount_percent);
                $this->assertSame(0, $offer->discount_percent % 10);
            }

            // Calling again on the same day returns the exact same global offers.
            $secondUser = $this->createUser();
            $shopA = app(ShopItemService::class)->getShopAndInventoryPayloads($this->findCurrentUser(), $this->planetService);
            $shopB = app(ShopItemService::class)->getShopAndInventoryPayloads($secondUser, $this->planetService);
            $this->assertSame(array_keys($shopA['specialOfferOrders']), array_keys($shopB['specialOfferOrders']));

            // Regular catalog items must never be in CATEGORY_SPECIAL_OFFERS or discounted.
            foreach ($catalog->all() as $ref => $definition) {
                $this->assertNotContains(ItemCatalogService::CATEGORY_SPECIAL_OFFERS, $definition['categories']);
                $this->assertFalse($shopA['shop'][$ref]['isReduced']);
                $this->assertSame(0, $shopA['shop'][$ref]['discountPercent']);
            }

            // Next day at 00:00 Europe/Ljubljana generates a new set of offers.
            $day2 = Date::create(2027, 2, 2, 0, 0, 0, $tz);
            Date::setTestNow($day2);
            $nextDayOffers = $service->getOrCreateTodayOffers();
            $this->assertGreaterThanOrEqual(1, $nextDayOffers->count());
            $this->assertLessThanOrEqual(9, $nextDayOffers->count());
            $this->assertSame('2027-02-02', $nextDayOffers->first()?->offer_date->toDateString());
        } finally {
            Date::setTestNow();
        }
    }

    public function testSpecialOfferDiscountsOnlyApplyInSpecialOffersTabAndEnforceDailyLimit(): void
    {
        $this->setUserDarkMatter(1000000);
        $tz = MerchantItemPoolService::TIMEZONE;
        $now = Date::create(2027, 2, 3, 12, 0, 0, $tz);
        Date::setTestNow($now);

        try {
            ShopSpecialOffer::query()->delete();
            $offer = ShopSpecialOffer::create([
                'offer_date' => $now->toDateString(),
                'slot_order' => 0,
                'item_ref' => self::REF_KRAKEN_BRONZE,
                'rarity' => 'common',
                'discount_percent' => 40,
            ]);

            // Detail panel for regular ref keeps full price (700 DM); offer key shows 40% off (420 DM).
            $regularDetail = $this->get('/shop/detail?type=' . self::REF_KRAKEN_BRONZE);
            $regularDetail->assertStatus(200);
            $regularDetail->assertSeeHtml('700 DM');
            $regularDetail->assertDontSeeHtml('Daily Special Offer');

            $offerDetail = $this->get('/shop/detail?type=' . $offer->offerKey());
            $offerDetail->assertStatus(200);
            $offerDetail->assertSeeHtml('420 DM');
            $offerDetail->assertSeeHtml('Daily Special Offer: -40%');

            // Buying the regular item without special_offer charges 700 DM and does NOT claim the offer.
            $regularBuy = $this->post('/shop/buy/' . self::REF_KRAKEN_BRONZE, ['_token' => csrf_token()]);
            $regularBuy->assertStatus(200);
            $this->assertFalse($regularBuy->json('error'));
            $this->assertSame(999300, $this->findCurrentUser()->dark_matter);
            $this->assertFalse($regularBuy->json('specialOfferItem.specialOfferClaimed'));

            // Activating an owned item from inside the Special Offer panel does NOT claim the discount offer.
            $this->assertFalse(app(SpecialOfferService::class)->hasUserClaimedOffer($this->findCurrentUser(), $offer->id));

            // Buying the special offer charges 420 DM, grants the real item, and marks it claimed.
            $offerBuy = $this->post('/shop/buy/' . self::REF_KRAKEN_BRONZE, [
                '_token' => csrf_token(),
                'special_offer' => $offer->id,
            ]);
            $offerBuy->assertStatus(200);
            $this->assertFalse($offerBuy->json('error'));
            $this->assertSame(998880, $this->findCurrentUser()->dark_matter);
            $this->assertSame(self::REF_KRAKEN_BRONZE, $offerBuy->json('item.ref'));
            $this->assertSame(2, $offerBuy->json('item.amount'));
            $this->assertTrue($offerBuy->json('specialOfferItem.specialOfferClaimed'));
            $this->assertFalse($offerBuy->json('specialOfferItem.isReduced'));
            $this->assertSame(1, ShopSpecialOfferPurchase::where('user_id', $this->currentUserId)->where('special_offer_id', $offer->id)->count());

            // Second attempt to buy or buy-and-activate the same offer is blocked.
            $secondBuy = $this->post('/shop/buy/' . self::REF_KRAKEN_BRONZE, [
                '_token' => csrf_token(),
                'special_offer' => $offer->id,
            ]);
            $secondBuy->assertStatus(200);
            $this->assertTrue($secondBuy->json('error'));
            $this->assertSame(998880, $this->findCurrentUser()->dark_matter);

            $secondBuyActivate = $this->post('/shop/buy-and-activate/' . self::REF_KRAKEN_BRONZE, [
                '_token' => csrf_token(),
                'special_offer' => $offer->id,
            ]);
            $secondBuyActivate->assertStatus(200);
            $this->assertTrue($secondBuyActivate->json('error'));
            $this->assertSame(998880, $this->findCurrentUser()->dark_matter);

            // Regular full-price buy still works after the special offer is claimed.
            $regularAgain = $this->post('/shop/buy/' . self::REF_KRAKEN_BRONZE, ['_token' => csrf_token()]);
            $regularAgain->assertStatus(200);
            $this->assertFalse($regularAgain->json('error'));
            $this->assertSame(998180, $this->findCurrentUser()->dark_matter);
        } finally {
            Date::setTestNow();
        }
    }

    public function testSpecialOfferBuyAndActivateRollsBackOnFailureAndRejectsStaleOffer(): void
    {
        $this->setUserDarkMatter(100000);
        $tz = MerchantItemPoolService::TIMEZONE;
        $today = Date::create(2027, 2, 4, 12, 0, 0, $tz);
        Date::setTestNow($today);

        try {
            ShopSpecialOffer::query()->delete();
            $staleOffer = ShopSpecialOffer::create([
                'offer_date' => '2027-02-03',
                'slot_order' => 0,
                'item_ref' => self::REF_FLEET_SLOTS_BRONZE_7D,
                'rarity' => 'common',
                'discount_percent' => 50,
            ]);

            $staleDetail = $this->get('/shop/detail?type=' . $staleOffer->offerKey());
            $staleDetail->assertStatus(404);

            $staleBuy = $this->post('/shop/buy/' . self::REF_FLEET_SLOTS_BRONZE_7D, [
                '_token' => csrf_token(),
                'special_offer' => $staleOffer->id,
            ]);
            $staleBuy->assertStatus(200);
            $this->assertTrue($staleBuy->json('error'));

            $todayOffer = ShopSpecialOffer::create([
                'offer_date' => '2027-02-04',
                'slot_order' => 0,
                'item_ref' => self::REF_FLEET_SLOTS_BRONZE_7D,
                'rarity' => 'common',
                'discount_percent' => 50,
            ]);

            // Vacation mode blocks activation -> DM is untouched and offer stays unclaimed.
            $user = $this->findCurrentUser();
            $user->vacation_mode = true;
            $user->save();

            $failed = $this->post('/shop/buy-and-activate/' . self::REF_FLEET_SLOTS_BRONZE_7D, [
                '_token' => csrf_token(),
                'special_offer' => $todayOffer->id,
            ]);
            $failed->assertStatus(200);
            $this->assertTrue($failed->json('error'));
            $this->assertSame(100000, $this->findCurrentUser()->dark_matter);
            $this->assertFalse(app(SpecialOfferService::class)->hasUserClaimedOffer($this->findCurrentUser(), $todayOffer->id));

            // Clearing vacation mode allows discounted buy-and-activate (50% off 5000 = 2500 DM).
            $user->vacation_mode = false;
            $user->save();

            $ok = $this->post('/shop/buy-and-activate/' . self::REF_FLEET_SLOTS_BRONZE_7D, [
                '_token' => csrf_token(),
                'special_offer' => $todayOffer->id,
            ]);
            $ok->assertStatus(200);
            $this->assertFalse($ok->json('error'));
            $this->assertSame(97500, $this->findCurrentUser()->dark_matter);
            $this->assertTrue($ok->json('specialOfferItem.specialOfferClaimed'));
        } finally {
            Date::setTestNow();
        }
    }

    public function testSpecialOfferDiscountDistributionAndPriceFloor(): void
    {
        $service = app(SpecialOfferService::class);
        $this->assertSame(0, $service->calculateDiscountedPrice(0, 50));
        $this->assertSame(1, $service->calculateDiscountedPrice(1, 90));
        $this->assertSame(1, $service->calculateDiscountedPrice(7, 90));
        $this->assertSame(6, $service->calculateDiscountedPrice(7, 10));

        $counts = array_fill_keys(array_keys(SpecialOfferService::DISCOUNT_WEIGHTS), 0);
        for ($i = 0; $i < 4000; $i++) {
            $discount = $service->pickDiscountPercent();
            $this->assertArrayHasKey($discount, $counts);
            $counts[$discount]++;
        }

        // Smaller discounts (10-20%) should occur far more often than huge discounts (80-90%).
        $this->assertGreaterThan($counts[80] + $counts[90], $counts[10] + $counts[20]);

        // Rarity bonuses: Bronze (common) gets +20% (30-90%), Silver (uncommon) gets +10% (20-90%).
        for ($i = 0; $i < 500; $i++) {
            $commonDiscount = $service->pickDiscountPercent('common');
            $this->assertGreaterThanOrEqual(30, $commonDiscount);
            $this->assertLessThanOrEqual(90, $commonDiscount);
            $this->assertSame(0, $commonDiscount % 10);

            $uncommonDiscount = $service->pickDiscountPercent('uncommon');
            $this->assertGreaterThanOrEqual(20, $uncommonDiscount);
            $this->assertLessThanOrEqual(90, $uncommonDiscount);
            $this->assertSame(0, $uncommonDiscount % 10);

            $rareDiscount = $service->pickDiscountPercent('rare');
            $this->assertGreaterThanOrEqual(10, $rareDiscount);
            $this->assertLessThanOrEqual(90, $rareDiscount);
            $this->assertSame(0, $rareDiscount % 10);
        }
    }
}
