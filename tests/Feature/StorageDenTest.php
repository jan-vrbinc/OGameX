<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Factories\PlanetServiceFactory;
use OGame\GameMissions\AttackMission;
use OGame\GameMissions\EspionageMission;
use OGame\GameObjects\Models\Units\UnitCollection;
use OGame\Models\BattleReport;
use OGame\Models\Enums\PlanetType;
use OGame\Models\EspionageReport;
use OGame\Models\Message;
use OGame\Models\Resources;
use OGame\Models\User;
use OGame\Services\FleetMissionService;
use OGame\Services\ObjectService;
use OGame\Services\PlanetService;
use OGame\Services\SettingsService;
use Tests\FleetDispatchTestCase;

class StorageDenTest extends FleetDispatchTestCase
{
    protected int $missionType = 1;
    protected string $missionName = 'Attack';

    protected function tearDown(): void
    {
        $settingsService = resolve(SettingsService::class);
        $settingsService->set('battle_engine', 'rust');
        $settingsService->set('basic_income_metal', 30);
        $settingsService->set('basic_income_crystal', 15);
        $settingsService->set('basic_income_deuterium', 0);
        parent::tearDown();
    }

    protected function basicSetup(): void
    {
        $settingsService = resolve(SettingsService::class);
        $settingsService->set('economy_speed', 8);
        $settingsService->set('fleet_speed_war', 1);
        $settingsService->set('fleet_speed_holding', 1);
        $settingsService->set('fleet_speed_peaceful', 1);
        $settingsService->set('attack_block_until', 0);
        $settingsService->set('basic_income_metal', 0);
        $settingsService->set('basic_income_crystal', 0);
        $settingsService->set('basic_income_deuterium', 0);

        $this->planetAddResources(new Resources(0, 0, 1000000, 0));
    }

    public function testTechtreeStorageAndMineInfoTablesShowProtectedValues(): void
    {
        $this->planetSetObjectLevel('metal_store', 5); // cap 255,000 -> 5% = 12,750
        $this->planetService->updateResourceStorageStats();

        // Storage techinfo shows Protected (Percent) capped at 10%.
        $storageResponse = $this->get('/ajax/techtree?tab=2&object_id=22');
        $storageResponse->assertStatus(200);
        $storageResponse->assertSee('<td class="protection" data-value="5">', false);
        $storageResponse->assertSee('5%', false);
        $storageResponse->assertSee('<td class="protection" data-value="10">', false);
        $storageResponse->assertSee('10%', false);
        $storageResponse->assertDontSee('<td class="protection" data-value="11">', false);

        // Mine techinfo shows the planet's protected metal capacity.
        $mineResponse = $this->get('/ajax/techtree?tab=2&object_id=1');
        $mineResponse->assertStatus(200);
        $mineResponse->assertSee('12.750', false);
        $mineResponse->assertDontSee('TODO: implement den capacity', false);
    }

    public function testResourceTooltipDisplaysDenCapacity(): void
    {
        $this->planetSetObjectLevel('metal_store', 5);     // cap 255,000 -> 5% = 12,750
        $this->planetSetObjectLevel('crystal_store', 10);  // cap 5,355,000 -> 10% = 535,500
        $this->planetSetObjectLevel('deuterium_store', 1); // cap 20,000 -> 1% = 200
        $this->planetService->updateResourceStorageStats();

        $response = $this->get('/overview');
        $response->assertStatus(200);
        $response->assertDontSee('overermark', false);
        $response->assertSee('Den Capacity:</th><td><span class=&quot;middlemark&quot;>12,750</span>', false);
        $response->assertSee('Den Capacity:</th><td><span class=&quot;middlemark&quot;>535,500</span>', false);
        $response->assertSee('Den Capacity:</th><td><span class=&quot;middlemark&quot;>200</span>', false);
        $response->assertSee('Den Capacity:<\/th><td><span class=\"middlemark\">12,750<\/span>', false);
    }

    public function testPhpBattleEngineLootRespectsStorageDenProtection(): void
    {
        $this->assertAttackLootRespectsStorageDens('php');
    }

    public function testRustBattleEngineLootRespectsStorageDenProtection(): void
    {
        $this->assertAttackLootRespectsStorageDens('rust');
    }

    public function testAttackLootWhenResourcesBelowDenCapacityIsZero(): void
    {
        $this->basicSetup();
        $this->planetAddUnit('large_cargo', 10);

        $targetPlanet = $this->createTargetPlanetWithStorageAndResources(
            storageLevels: ['metal_store' => 10, 'crystal_store' => 5, 'deuterium_store' => 2],
            resources: ['metal' => 500000, 'crystal' => 12750, 'deuterium' => 800],
            active: true,
        );

        $report = $this->executeAttackAndGetBattleReport($targetPlanet);
        $this->assertSame(0, $report->loot['metal']);
        $this->assertSame(0, $report->loot['crystal']);
        $this->assertSame(0, $report->loot['deuterium']);
    }

    public function testInactiveDefenderHasNoLootProtection(): void
    {
        $this->basicSetup();
        $this->planetAddUnit('large_cargo', 20);

        $targetPlanet = $this->createTargetPlanetWithStorageAndResources(
            storageLevels: ['metal_store' => 5, 'crystal_store' => 5, 'deuterium_store' => 5],
            resources: ['metal' => 100000, 'crystal' => 60000, 'deuterium' => 40000],
            active: false,
        );

        $report = $this->executeAttackAndGetBattleReport($targetPlanet);
        $this->assertSame(50000, $report->loot['metal']);
        $this->assertSame(30000, $report->loot['crystal']);
        $this->assertSame(20000, $report->loot['deuterium']);
    }

    public function testEspionageReportHidesProtectedResourcesOnlyForActivePlanets(): void
    {
        $this->basicSetup();
        $this->planetAddUnit('espionage_probe', 5);
        $this->missionType = 6;
        $this->missionName = 'Espionage';

        // Active planet: metal_store 5 (12,750 protected), crystal_store 2 (800 protected), deuterium_store 1 (200 protected).
        $activePlanet = $this->createTargetPlanetWithStorageAndResources(
            storageLevels: ['metal_store' => 5, 'crystal_store' => 2, 'deuterium_store' => 1],
            resources: ['metal' => 112750, 'crystal' => 500, 'deuterium' => 20200],
            active: true,
        );
        $activeReport = $this->executeEspionageAndGetReport($activePlanet);
        $this->assertSame(100000, $activeReport->resources['metal']);
        $this->assertSame(0, $activeReport->resources['crystal']);
        $this->assertSame(20000, $activeReport->resources['deuterium']);

        // Inactive planet: 0 protected -> full resources shown.
        $inactivePlanet = $this->createTargetPlanetWithStorageAndResources(
            storageLevels: ['metal_store' => 5, 'crystal_store' => 5, 'deuterium_store' => 5],
            resources: ['metal' => 100000, 'crystal' => 50000, 'deuterium' => 25000],
            active: false,
        );
        $inactiveReport = $this->executeEspionageAndGetReport($inactivePlanet);
        $this->assertSame(100000, $inactiveReport->resources['metal']);
        $this->assertSame(50000, $inactiveReport->resources['crystal']);
        $this->assertSame(25000, $inactiveReport->resources['deuterium']);

        // Active moon: 0 protected -> full resources shown.
        $foreignMoon = $this->createForeignMoon();
        $moonOwner = $foreignMoon->getPlayer();
        if ($moonOwner === null) {
            $this->fail('Moon has no owner.');
        }
        $moonOwner->getUser()->time = (string) Date::now()->timestamp;
        $moonOwner->getUser()->save();
        DB::table('planets')
            ->where('id', $foreignMoon->getPlanetId())
            ->update([
                'metal_store' => 10,
                'crystal_store' => 10,
                'deuterium_store' => 10,
                'metal' => 100000,
                'crystal' => 50000,
                'deuterium' => 25000,
                'time_last_update' => (int) Date::now()->timestamp,
            ]);
        $moonReport = $this->executeEspionageAndGetReport($foreignMoon);
        $this->assertSame(100000, $moonReport->resources['metal']);
        $this->assertSame(50000, $moonReport->resources['crystal']);
        $this->assertSame(25000, $moonReport->resources['deuterium']);
    }

    private function assertAttackLootRespectsStorageDens(string $engine): void
    {
        $this->basicSetup();
        resolve(SettingsService::class)->set('battle_engine', $engine);
        $this->planetAddUnit('large_cargo', 20);

        // metal_store 5 -> 12,750 protected; crystal_store 2 -> 800 protected; deuterium_store 1 -> 200 protected.
        $targetPlanet = $this->createTargetPlanetWithStorageAndResources(
            storageLevels: ['metal_store' => 5, 'crystal_store' => 2, 'deuterium_store' => 1],
            resources: ['metal' => 112750, 'crystal' => 500, 'deuterium' => 20200],
            active: true,
        );

        $report = $this->executeAttackAndGetBattleReport($targetPlanet);
        $this->assertSame(50000, $report->loot['metal']);
        $this->assertSame(0, $report->loot['crystal']);
        $this->assertSame(10000, $report->loot['deuterium']);

        $reloadedTarget = resolve(PlanetServiceFactory::class)->make($targetPlanet->getPlanetId(), true);
        if ($reloadedTarget === null) {
            $this->fail('Could not reload target planet.');
        }
        $this->assertSame(62750.0, $reloadedTarget->metal()->get());
        $this->assertSame(500.0, $reloadedTarget->crystal()->get());
        $this->assertSame(10200.0, $reloadedTarget->deuterium()->get());
    }

    /**
     * @param array<string, int> $storageLevels
     * @param array<string, int> $resources
     */
    private function createTargetPlanetWithStorageAndResources(array $storageLevels, array $resources, bool $active): PlanetService
    {
        $targetPlanet = $this->createForeignPlanet();
        $owner = $targetPlanet->getPlayer();
        if ($owner === null) {
            $this->fail('Target planet has no owner.');
        }

        User::where('id', $owner->getId())->update([
            'time' => (string) ($active ? Date::now()->timestamp : Date::now()->subDays(10)->timestamp),
        ]);

        DB::table('planets')
            ->where('id', $targetPlanet->getPlanetId())
            ->update([
                'metal_mine' => 0,
                'crystal_mine' => 0,
                'deuterium_synthesizer' => 0,
                'metal_store' => $storageLevels['metal_store'] ?? 0,
                'crystal_store' => $storageLevels['crystal_store'] ?? 0,
                'deuterium_store' => $storageLevels['deuterium_store'] ?? 0,
                'metal' => $resources['metal'] ?? 0,
                'crystal' => $resources['crystal'] ?? 0,
                'deuterium' => $resources['deuterium'] ?? 0,
                'metal_production' => 0,
                'crystal_production' => 0,
                'deuterium_production' => 0,
                'time_last_update' => (int) Date::now()->timestamp,
            ]);

        $reloaded = resolve(PlanetServiceFactory::class)->make($targetPlanet->getPlanetId(), true);
        if ($reloaded === null) {
            $this->fail('Could not reload created target planet.');
        }

        return $reloaded;
    }

    private function executeAttackAndGetBattleReport(PlanetService $targetPlanet): BattleReport
    {
        $this->missionType = 1;
        $this->missionName = 'Attack';

        $unitCollection = new UnitCollection();
        $unitCollection->addUnit(ObjectService::getUnitObjectByMachineName('large_cargo'), 10);

        $this->dispatchFleet($targetPlanet->getPlanetCoordinates(), $unitCollection, new Resources(0, 0, 0, 0), PlanetType::Planet);

        $fleetMissionService = resolve(FleetMissionService::class, ['player' => $this->planetService->getPlayer()]);
        $duration = $fleetMissionService->calculateFleetMissionDuration(
            $this->planetService,
            $targetPlanet->getPlanetCoordinates(),
            $unitCollection,
            resolve(AttackMission::class)
        );

        $this->travel($duration + 1)->seconds();
        $this->get('/overview')->assertStatus(200);

        $player = $this->planetService->getPlayer();
        if ($player === null) {
            $this->fail('Attacker planet has no player.');
        }

        $message = Message::where('user_id', $player->getId())
            ->where('key', 'battle_report')
            ->orderByDesc('id')
            ->first();
        $this->assertNotNull($message, 'Battle report message was not created.');

        $report = BattleReport::find($message->battle_report_id);
        $this->assertNotNull($report, 'Battle report record was not found.');

        return $report;
    }

    private function executeEspionageAndGetReport(PlanetService $targetPlanet): EspionageReport
    {
        $unitCollection = new UnitCollection();
        $unitCollection->addUnit(ObjectService::getUnitObjectByMachineName('espionage_probe'), 1);

        $this->dispatchFleet($targetPlanet->getPlanetCoordinates(), $unitCollection, new Resources(0, 0, 0, 0), $targetPlanet->getPlanetType());

        $fleetMissionService = resolve(FleetMissionService::class, ['player' => $this->planetService->getPlayer()]);
        $duration = $fleetMissionService->calculateFleetMissionDuration(
            $this->planetService,
            $targetPlanet->getPlanetCoordinates(),
            $unitCollection,
            resolve(EspionageMission::class)
        );

        $this->travel($duration + 1)->seconds();
        $this->get('/overview')->assertStatus(200);

        $player = $this->planetService->getPlayer();
        if ($player === null) {
            $this->fail('Espionage origin planet has no player.');
        }

        $message = Message::where('user_id', $player->getId())
            ->where('key', 'espionage_report')
            ->orderByDesc('id')
            ->first();
        $this->assertNotNull($message, 'Espionage report message was not created.');

        $report = EspionageReport::find($message->espionage_report_id);
        $this->assertNotNull($report, 'Espionage report record was not found.');

        return $report;
    }
}
