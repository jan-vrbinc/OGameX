<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use OGame\Models\BuildingQueue;
use OGame\Models\ResearchQueue;
use OGame\Models\Resources;
use OGame\Models\UnitQueue;
use OGame\Services\ObjectService;
use Tests\MoonTestCase;

class ProductionQueueTest extends MoonTestCase
{
    public function testOverviewSideIconLinksToProductionQueue(): void
    {
        $response = $this->get('/overview');
        $response->assertStatus(200);
        $response->assertSee(route('productionqueue.index'), false);
        $response->assertSee('Production Overview', false);
    }

    public function testProductionQueueDisplaysPlanetsMoonsAndActiveQueues(): void
    {
        $this->switchToFirstPlanet();
        $secondPlanet = $this->secondPlanetService;
        if ($secondPlanet === null) {
            $this->fail('Second planet service is not initialized.');
        }

        $now = (int) Date::now()->timestamp;

        // Add active building + queued building on first planet.
        $metalMine = ObjectService::getObjectByMachineName('metal_mine');
        $crystalMine = ObjectService::getObjectByMachineName('crystal_mine');
        $activeBuild = new BuildingQueue();
        $activeBuild->planet_id = $this->planetService->getPlanetId();
        $activeBuild->object_id = $metalMine->id;
        $activeBuild->object_level_target = 2;
        $activeBuild->time_duration = 600;
        $activeBuild->time_start = $now - 60;
        $activeBuild->time_end = $now + 540;
        $activeBuild->building = 1;
        $activeBuild->processed = 0;
        $activeBuild->canceled = 0;
        $activeBuild->save();

        $queuedBuild = new BuildingQueue();
        $queuedBuild->planet_id = $this->planetService->getPlanetId();
        $queuedBuild->object_id = $crystalMine->id;
        $queuedBuild->object_level_target = 1;
        $queuedBuild->time_duration = 300;
        $queuedBuild->time_start = 0;
        $queuedBuild->time_end = 0;
        $queuedBuild->building = 0;
        $queuedBuild->processed = 0;
        $queuedBuild->canceled = 0;
        $queuedBuild->save();

        // Add active shipyard order on second planet.
        $smallCargo = ObjectService::getUnitObjectByMachineName('small_cargo');
        $unitOrder = new UnitQueue();
        $unitOrder->planet_id = $secondPlanet->getPlanetId();
        $unitOrder->object_id = $smallCargo->id;
        $unitOrder->object_amount = 5;
        $unitOrder->object_amount_progress = 1;
        $unitOrder->time_duration = 500;
        $unitOrder->time_start = $now - 100;
        $unitOrder->time_progress = $now - 100;
        $unitOrder->time_end = $now + 400;
        $unitOrder->processed = 0;
        $unitOrder->save();

        // Add active global research on first planet.
        $energyTech = ObjectService::getResearchObjectByMachineName('energy_technology');
        $researchOrder = new ResearchQueue();
        $researchOrder->planet_id = $this->planetService->getPlanetId();
        $researchOrder->object_id = $energyTech->id;
        $researchOrder->object_level_target = 1;
        $researchOrder->time_duration = 800;
        $researchOrder->time_start = $now - 50;
        $researchOrder->time_end = $now + 750;
        $researchOrder->building = 1;
        $researchOrder->processed = 0;
        $researchOrder->canceled = 0;
        $researchOrder->save();

        // Add active station build on moon.
        $robotFactory = ObjectService::getObjectByMachineName('robot_factory');
        $moonBuild = new BuildingQueue();
        $moonBuild->planet_id = $this->moonService->getPlanetId();
        $moonBuild->object_id = $robotFactory->id;
        $moonBuild->object_level_target = 1;
        $moonBuild->time_duration = 900;
        $moonBuild->time_start = $now - 30;
        $moonBuild->time_end = $now + 870;
        $moonBuild->building = 1;
        $moonBuild->processed = 0;
        $moonBuild->canceled = 0;
        $moonBuild->save();

        $this->planetService->addResources(new Resources(12345, 0, 0, 0));

        $response = $this->get('/productionqueue');
        $response->assertStatus(200);
        $response->assertSee('id="productionqueuecomponent"', false);
        $response->assertSee('Planets (2)', false);
        $response->assertSee('Moons (1)', false);
        $response->assertSee($this->planetService->getPlanetName(), false);
        $response->assertSee($secondPlanet->getPlanetName(), false);
        $response->assertSee($this->moonService->getPlanetName(), false);
        $response->assertSee($metalMine->title, false);
        $response->assertSee('(+1)', false);
        $response->assertSee($smallCargo->title, false);
        $response->assertSee('4 remaining', false);
        $response->assertSee($energyTech->title, false);
        $response->assertSee($robotFactory->title, false);
        $response->assertSee('Go to Facilities', false);
        $response->assertSee('pqBuildCountdown_' . $this->planetService->getPlanetId(), false);
        $response->assertSee('pqShipCountdown_' . $secondPlanet->getPlanetId(), false);
        $response->assertSee('pqResearchCountdown', false);
    }

    public function testProductionQueueSupportsPartialNavigation(): void
    {
        $response = $this->get('/productionqueue', ['X-OGameX-Partial' => '1']);
        $response->assertStatus(200);
        $response->assertJsonPath('path', 'productionqueue');
        $response->assertJsonPath('body_id', 'productionqueue');
    }

    public function testProductionQueueHandlesNoMoonsAndEmptyResearch(): void
    {
        $this->moonService->abandonPlanet();
        $this->switchToFirstPlanet();

        $response = $this->get('/productionqueue');
        $response->assertStatus(200);
        $response->assertSee('Moons (0)', false);
        $response->assertSee('You do not have any moons yet.', false);
        $response->assertSee('No research in progress.', false);
    }
}
