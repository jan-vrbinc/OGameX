<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use OGame\Enums\CharacterClass;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Models\ActiveItem;
use OGame\Models\BuildingQueue;
use OGame\Models\DarkMatterTransaction;
use OGame\Models\ResearchQueue;
use OGame\Models\Resources;
use OGame\Models\UnitQueue;
use OGame\Models\User;
use OGame\Models\UserItem;
use OGame\Services\ItemCatalogService;
use OGame\Services\SettingsService;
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
        $response->assertSee('inventoryObj.initShop()', false);
        $response->assertSee('inventoryObj.initShopDetails()', false);
        $response->assertSee(ItemCatalogService::CATEGORY_SPECIAL_OFFERS, false);
        $response->assertSee(ItemCatalogService::CATEGORY_ALL, false);
        $response->assertSee(ItemCatalogService::CATEGORY_RESOURCES, false);
        $response->assertSee(ItemCatalogService::CATEGORY_BUDDY_ITEMS, false);
        $response->assertSee(ItemCatalogService::CATEGORY_CONSTRUCTION, false);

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
        $detail->assertSee('id="itemDetails"', false);
        $detail->assertSee('data-uuid="' . self::REF_KRAKEN_BRONZE . '"', false);
        $detail->assertSee('KRAKEN Bronze', false);

        $disabled = $this->get('/shop/detail?type=' . self::REF_MOONS_BRONZE);
        $disabled->assertStatus(200);
        $disabled->assertSee('Feature coming soon.', false);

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
        Date::setTestNow($now);

        $active = BuildingQueue::create([
            'planet_id' => $this->planetService->getPlanetId(),
            'object_id' => 1,
            'object_level_target' => 2,
            'time_duration' => 3600,
            'time_start' => $now->timestamp,
            'time_end' => $now->timestamp + 3600,
            'metal' => 100,
            'crystal' => 50,
            'deuterium' => 0,
            'building' => 1,
            'processed' => 0,
            'canceled' => 0,
        ]);

        $queued = BuildingQueue::create([
            'planet_id' => $this->planetService->getPlanetId(),
            'object_id' => 2,
            'object_level_target' => 2,
            'time_duration' => 1800,
            'time_start' => $now->timestamp + 3600,
            'time_end' => $now->timestamp + 5400,
            'metal' => 100,
            'crystal' => 50,
            'deuterium' => 0,
            'building' => 0,
            'processed' => 0,
            'canceled' => 0,
        ]);

        $this->post('/shop/buy/' . self::REF_KRAKEN_BRONZE, ['_token' => csrf_token()]);
        $activate = $this->post('/shop/activate/' . self::REF_KRAKEN_BRONZE, ['_token' => csrf_token()]);
        $activate->assertStatus(200);
        $this->assertFalse($activate->json('error'));

        $active->refresh();
        $queued->refresh();
        $this->assertSame($now->timestamp + 1800, (int) $active->time_end);
        $this->assertSame($now->timestamp + 1800, (int) $queued->time_start);
        $this->assertSame($now->timestamp + 3600, (int) $queued->time_end);

        Date::setTestNow();
    }

    public function testDetroidAwardsUnitsAndCarriesSurplusAcrossContracts(): void
    {
        $this->setUserDarkMatter(50000);
        $this->planetSetObjectLevel('shipyard', 1);

        $now = Date::now()->startOfSecond();
        Date::setTestNow($now);

        $first = UnitQueue::create([
            'planet_id' => $this->planetService->getPlanetId(),
            'object_id' => 401, // Rocket Launcher
            'object_amount' => 10,
            'object_amount_progress' => 0,
            'time_duration' => 600,
            'time_start' => $now->timestamp,
            'time_end' => $now->timestamp + 600,
            'time_progress' => $now->timestamp,
            'metal' => 20000,
            'crystal' => 0,
            'deuterium' => 0,
            'processed' => 0,
        ]);

        $second = UnitQueue::create([
            'planet_id' => $this->planetService->getPlanetId(),
            'object_id' => 401,
            'object_amount' => 20,
            'object_amount_progress' => 0,
            'time_duration' => 2400, // 120s per unit; 1200s surplus -> 10 units
            'time_start' => $now->timestamp + 600,
            'time_end' => $now->timestamp + 3000,
            'time_progress' => $now->timestamp,
            'metal' => 40000,
            'crystal' => 0,
            'deuterium' => 0,
            'processed' => 0,
        ]);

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
        Date::setTestNow($now);

        $research = ResearchQueue::create([
            'planet_id' => $this->planetService->getPlanetId(),
            'object_id' => 113,
            'object_level_target' => 1,
            'time_duration' => 3600,
            'time_start' => $now->timestamp,
            'time_end' => $now->timestamp + 3600,
            'metal' => 0,
            'crystal' => 800,
            'deuterium' => 400,
            'building' => 1,
            'processed' => 0,
            'canceled' => 0,
        ]);

        $res = $this->post('/shop/buy-and-activate/' . self::REF_NEWTRON_BRONZE, ['_token' => csrf_token()]);
        $res->assertStatus(200);
        $this->assertFalse($res->json('error'));

        $research->refresh();
        $this->assertSame($now->timestamp + 1800, (int) $research->time_end);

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
        $this->assertSame($now->timestamp + (604800 * 2), (int) $active->expires_at);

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
        $baseFleetSlots = $this->playerService->getFleetSlotsMax();
        $baseExpSlots = $this->playerService->getExpeditionSlotsMax();

        $now = Date::now()->startOfSecond();
        Date::setTestNow($now);

        $this->post('/shop/buy-and-activate/' . self::REF_FLEET_SLOTS_BRONZE_7D, ['_token' => csrf_token()]);
        $this->post('/shop/buy-and-activate/' . self::REF_EXPEDITION_SLOTS_BRONZE_7D, ['_token' => csrf_token()]);

        $this->assertSame($baseFleetSlots + 2, $this->playerService->getFleetSlotsMax());
        $this->assertSame($baseExpSlots + 1, $this->playerService->getExpeditionSlotsMax());

        Date::setTestNow($now->copy()->addDays(8));
        $this->assertSame($baseFleetSlots, $this->playerService->getFleetSlotsMax());
        $this->assertSame($baseExpSlots, $this->playerService->getExpeditionSlotsMax());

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
}
