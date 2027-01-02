<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;
use OGame\GameObjects\Models\Enums\GameObjectType;
use OGame\Services\BuildingQueueService;
use OGame\Services\PlanetService;
use OGame\Services\PlayerService;
use OGame\Services\ResearchQueueService;
use OGame\Services\UnitQueueService;
use Throwable;

class ProductionQueueController extends OGameController
{
    /**
     * Shows the empire-wide production queue overview page.
     *
     * @throws Exception
     * @throws Throwable
     */
    public function index(
        PlayerService $player,
        BuildingQueueService $buildingQueueService,
        ResearchQueueService $researchQueueService,
        UnitQueueService $unitQueueService,
    ): View {
        $this->setBodyId('productionqueue');

        $currentPlanet = $player->planets->current();

        // Sync all non-current colonies/moons whose queues or resources are stale so cards
        // never display expired 0s timers or outdated resources/fields.
        $allPlanets = $player->planets->allPlanets();
        $allMoons = $player->planets->allMoons();
        foreach (array_merge($allPlanets, $allMoons) as $spaceObject) {
            if ($spaceObject->needsUpdate()) {
                $spaceObject->update();
            }
        }

        $now = (int) Date::now()->timestamp;

        // Global research queue (shared across the player's empire).
        $researchFullQueue = $researchQueueService->retrieveQueue($currentPlanet);
        $researchActive = $researchFullQueue->getCurrentlyBuildingFromQueue();
        $researchQueued = $researchFullQueue->getQueuedFromQueue();

        $researchSummary = null;
        $researchTargetUrl = route('research.index');
        if ($researchActive !== null) {
            $researchOriginPlanet = $researchActive->planet;
            $researchTargetUrl = route('research.index', ['cp' => $researchOriginPlanet->getPlanetId()]);
            $researchQueuedSummary = [];
            foreach ($researchQueued as $item) {
                $researchQueuedSummary[] = $item->object->title . ' (' . __('t_ingame.productionqueue.level_short', ['level' => $item->level_target]) . ')';
            }

            $researchSummary = [
                'title' => $researchActive->object->title,
                'img_url' => asset('img/objects/research/' . $researchActive->object->assets->imgSmall),
                'level_target' => $researchActive->level_target,
                'planet_name' => $researchOriginPlanet->getPlanetName(),
                'planet_coordinates' => $researchOriginPlanet->getPlanetCoordinates()->asString(),
                'time_countdown' => max(0, $researchActive->time_countdown),
                'queued_count' => count($researchQueued),
                'queued_summary' => implode('<br>', array_map('e', $researchQueuedSummary)),
                'target_url' => $researchTargetUrl,
            ];
        }

        $planetRows = [];
        foreach ($allPlanets as $planet) {
            $planetRows[] = $this->buildSpaceObjectRow($planet, $buildingQueueService, $unitQueueService, $now);
        }

        $moonRows = [];
        foreach ($allMoons as $moon) {
            $moonRows[] = $this->buildSpaceObjectRow($moon, $buildingQueueService, $unitQueueService, $now);
        }

        return view('ingame.productionqueue.index')->with([
            'header_filename' => $currentPlanet->isMoon()
                ? 'moon/' . $currentPlanet->getPlanetImageType()
                : $currentPlanet->getPlanetBiomeType(),
            'research_summary' => $researchSummary,
            'research_target_url' => $researchTargetUrl,
            'planet_rows' => $planetRows,
            'moon_rows' => $moonRows,
        ]);
    }

    /**
     * Build the normalized queue and resource summary for a single planet or moon.
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    private function buildSpaceObjectRow(
        PlanetService $spaceObject,
        BuildingQueueService $buildingQueueService,
        UnitQueueService $unitQueueService,
        int $now,
    ): array {
        $planetId = $spaceObject->getPlanetId();
        $isMoon = $spaceObject->isMoon();

        // Buildings queue (resources + facilities share BuildingQueueService).
        $buildFullQueue = $buildingQueueService->retrieveQueue($spaceObject);
        $buildActive = $buildFullQueue->getCurrentlyBuildingFromQueue();
        $buildQueued = $buildFullQueue->getQueuedFromQueue();

        $buildQueuedSummary = [];
        foreach ($buildQueued as $item) {
            $buildQueuedSummary[] = $item->object->title . ' (' . __('t_ingame.productionqueue.level_short', ['level' => $item->level_target]) . ')';
        }

        if ($buildActive !== null) {
            $isStation = $buildActive->object->type === GameObjectType::Station;
            $buildingData = [
                'active' => true,
                'title' => $buildActive->object->title,
                'img_url' => asset('img/objects/buildings/' . $buildActive->object->assets->imgSmall),
                'level_target' => $buildActive->level_target,
                'is_downgrade' => (bool) $buildActive->is_downgrade,
                'time_countdown' => max(0, $buildActive->time_countdown),
                'queued_count' => count($buildQueued),
                'queued_summary' => implode('<br>', array_map('e', $buildQueuedSummary)),
                'target_url' => $isStation
                    ? route('facilities.index', ['cp' => $planetId])
                    : route('resources.index', ['cp' => $planetId]),
                'link_label' => $isStation
                    ? __('t_ingame.productionqueue.go_to_facilities')
                    : __('t_ingame.productionqueue.go_to_resources'),
            ];
        } else {
            $buildingData = [
                'active' => false,
                'target_url' => $isMoon
                    ? route('facilities.index', ['cp' => $planetId])
                    : route('resources.index', ['cp' => $planetId]),
                'link_label' => $isMoon
                    ? __('t_ingame.productionqueue.go_to_facilities')
                    : __('t_ingame.productionqueue.go_to_resources'),
            ];
        }

        // Shipyard queue (ships + defense share UnitQueueService).
        $unitFullQueue = $unitQueueService->retrieveQueue($spaceObject);
        $unitActive = $unitFullQueue->getCurrentlyBuildingFromQueue();
        $unitQueued = $unitFullQueue->getQueuedFromQueue();
        $unitQueueTimeEnd = $unitQueueService->retrieveQueueTimeEnd($spaceObject);
        $unitTotalCountdown = $unitQueueTimeEnd > 0 ? max(0, $unitQueueTimeEnd - $now) : 0;

        $unitQueuedSummary = [];
        foreach ($unitQueued as $item) {
            $unitQueuedSummary[] = number_format($item->object_amount) . 'x ' . $item->object->title;
        }

        if ($unitActive !== null) {
            $isDefense = $unitActive->object->type === GameObjectType::Defense;
            $shipyardData = [
                'active' => true,
                'title' => $unitActive->object->title,
                'img_url' => asset('img/objects/units/' . $unitActive->object->assets->imgSmall),
                'amount_remaining' => $unitActive->object_amount_remaining,
                'time_countdown' => $unitTotalCountdown,
                'queued_count' => count($unitQueued),
                'queued_summary' => implode('<br>', array_map('e', $unitQueuedSummary)),
                'target_url' => $isDefense
                    ? route('defense.index', ['cp' => $planetId])
                    : route('shipyard.index', ['cp' => $planetId]),
                'link_label' => $isDefense
                    ? __('t_ingame.productionqueue.go_to_defense')
                    : __('t_ingame.productionqueue.go_to_shipyard'),
            ];
        } else {
            $shipyardData = [
                'active' => false,
                'target_url' => route('shipyard.index', ['cp' => $planetId]),
                'link_label' => __('t_ingame.productionqueue.go_to_shipyard'),
            ];
        }

        $metal = $spaceObject->metal();
        $crystal = $spaceObject->crystal();
        $deuterium = $spaceObject->deuterium();
        $energy = $spaceObject->energy();

        $metalStorage = $spaceObject->metalStorage();
        $crystalStorage = $spaceObject->crystalStorage();
        $deuteriumStorage = $spaceObject->deuteriumStorage();

        $storageClass = static function (float $amount, float $storage): string {
            if ($storage <= 0) {
                return '';
            }
            if ($amount >= $storage) {
                return 'overmark';
            }
            if ($amount >= ($storage * 0.9)) {
                return 'middlemark';
            }

            return '';
        };

        $iconUrl = $isMoon
            ? asset('img/moons/small/' . $spaceObject->getPlanetImageType() . '.png')
            : asset('img/planets/small/' . $spaceObject->getPlanetBiomeType() . '_' . $spaceObject->getPlanetImageType() . '.png');

        return [
            'id' => $planetId,
            'name' => $spaceObject->getPlanetName(),
            'coordinates' => $spaceObject->getPlanetCoordinates()->asString(),
            'is_moon' => $isMoon,
            'icon_url' => $iconUrl,
            'overview_url' => route('overview.index', ['cp' => $planetId]),
            'building' => $buildingData,
            'shipyard' => $shipyardData,
            'resources' => [
                'metal' => [
                    'formatted' => $metal->getFormattedLong(),
                    'full' => $metal->getFormattedFull(),
                    'storage_formatted' => $metalStorage->getFormattedLong(),
                    'class' => $storageClass($metal->get(), $metalStorage->get()),
                ],
                'crystal' => [
                    'formatted' => $crystal->getFormattedLong(),
                    'full' => $crystal->getFormattedFull(),
                    'storage_formatted' => $crystalStorage->getFormattedLong(),
                    'class' => $storageClass($crystal->get(), $crystalStorage->get()),
                ],
                'deuterium' => [
                    'formatted' => $deuterium->getFormattedLong(),
                    'full' => $deuterium->getFormattedFull(),
                    'storage_formatted' => $deuteriumStorage->getFormattedLong(),
                    'class' => $storageClass($deuterium->get(), $deuteriumStorage->get()),
                ],
                'energy' => [
                    'formatted' => $energy->getFormattedLong(),
                    'class' => $energy->get() < 0 ? 'overmark' : '',
                ],
                'fields_used' => $spaceObject->getBuildingCount(),
                'fields_max' => $spaceObject->getPlanetFieldMax(),
                'target_url' => route('resources.index', ['cp' => $planetId]),
            ],
        ];
    }
}
