<?php

namespace Tests\Unit;

use OGame\GameMissions\BattleEngine\Services\LootService;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Services\ObjectService;
use OGame\Services\PlanetService;
use Tests\UnitTestCase;

class StorageDenTest extends UnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->playerService->getUser()->time = (string) now()->timestamp;
    }

    public function testCalculateStorageProtectionPercent(): void
    {
        $this->assertSame(0, PlanetService::calculateStorageProtectionPercent(-3));
        $this->assertSame(0, PlanetService::calculateStorageProtectionPercent(0));
        $this->assertSame(1, PlanetService::calculateStorageProtectionPercent(1));
        $this->assertSame(5, PlanetService::calculateStorageProtectionPercent(5));
        $this->assertSame(10, PlanetService::calculateStorageProtectionPercent(10));
        $this->assertSame(10, PlanetService::calculateStorageProtectionPercent(11));
        $this->assertSame(10, PlanetService::calculateStorageProtectionPercent(25));
    }

    public function testProtectedResourcesMatchPercentageOfStorageCapacity(): void
    {
        $this->createAndSetPlanetModel([
            'metal_store' => 1,      // cap 20,000 -> 1% = 200
            'crystal_store' => 5,    // cap 255,000 -> 5% = 12,750
            'deuterium_store' => 10, // cap 5,355,000 -> 10% = 535,500
            'metal' => 50000,
            'crystal' => 10000,
            'deuterium' => 600000,
        ]);

        // Even without calling updateResourceStorageStats(), protected amounts reflect storage levels.
        $protected = $this->planetService->getProtectedResources();
        $this->assertSame(200.0, $protected->metal->get());
        $this->assertSame(12750.0, $protected->crystal->get());
        $this->assertSame(535500.0, $protected->deuterium->get());
        $this->assertSame(0.0, $protected->energy->get());

        $unprotected = $this->planetService->getUnprotectedResources();
        $this->assertSame(49800.0, $unprotected->metal->get());
        $this->assertSame(0.0, $unprotected->crystal->get());
        $this->assertSame(64500.0, $unprotected->deuterium->get());
        $this->assertSame($this->planetService->energy()->get(), $unprotected->energy->get());
    }

    public function testProtectionCapsAtTenPercentBeyondLevelTen(): void
    {
        $this->createAndSetPlanetModel([
            'metal_store' => 12,
            'crystal_store' => 0,
            'deuterium_store' => 15,
        ]);

        $expectedMetal = floor(($this->planetService->getBuildingMaxStorage('metal_store', 12)->metal->get() * 10) / 100);
        $expectedDeut = floor(($this->planetService->getBuildingMaxStorage('deuterium_store', 15)->deuterium->get() * 10) / 100);

        $protected = $this->planetService->getProtectedResources();
        $this->assertSame($expectedMetal, $protected->metal->get());
        $this->assertSame(0.0, $protected->crystal->get());
        $this->assertSame($expectedDeut, $protected->deuterium->get());
    }

    public function testMoonProtectsNoResources(): void
    {
        $this->createAndSetPlanetModel([
            'planet_type' => 3, // Moon
            'metal_store' => 10,
            'crystal_store' => 10,
            'deuterium_store' => 10,
            'metal' => 100000,
            'crystal' => 100000,
            'deuterium' => 100000,
        ]);

        $protected = $this->planetService->getProtectedResources();
        $this->assertSame(0.0, $protected->metal->get());
        $this->assertSame(0.0, $protected->crystal->get());
        $this->assertSame(0.0, $protected->deuterium->get());
    }

    public function testInactivePlayerProtectsNoResources(): void
    {
        $this->playerService->getUser()->time = (string) now()->subDays(7)->timestamp;

        $this->createAndSetPlanetModel([
            'metal_store' => 10,
            'crystal_store' => 10,
            'deuterium_store' => 10,
            'metal' => 100000,
            'crystal' => 100000,
            'deuterium' => 100000,
        ]);

        $protected = $this->planetService->getProtectedResources();
        $this->assertSame(0.0, $protected->metal->get());
        $this->assertSame(0.0, $protected->crystal->get());
        $this->assertSame(0.0, $protected->deuterium->get());
    }

    public function testLootServiceExcludesProtectedResources(): void
    {
        $this->createAndSetPlanetModel([
            'metal_store' => 5,      // cap 255,000 -> 5% = 12,750
            'crystal_store' => 2,    // cap 40,000 -> 2% = 800
            'deuterium_store' => 1,  // cap 20,000 -> 1% = 200
            'metal' => 112750,       // unprotected = 100,000 -> 50% = 50,000
            'crystal' => 500,        // unprotected = 0 -> 50% = 0
            'deuterium' => 20200,    // unprotected = 20,000 -> 50% = 10,000
        ]);

        $attackerFleet = new UnitCollection();
        $attackerFleet->addUnit(ObjectService::getUnitObjectByMachineName('large_cargo'), 10);

        $lootService = new LootService($attackerFleet, $this->playerService, $this->planetService, 50);
        $loot = $lootService->calculateLootCapacityConstrained();

        $this->assertSame(50000.0, $loot->metal->get());
        $this->assertSame(0.0, $loot->crystal->get());
        $this->assertSame(10000.0, $loot->deuterium->get());
    }
}
