<?php

namespace OGame\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use OGame\Factories\PlanetServiceFactory;
use OGame\Services\BuildingQueueService;
use OGame\Services\DarkMatterService;
use OGame\Services\FleetMissionService;
use OGame\Services\PlanetMoveService;
use OGame\Services\PlayerService;
use OGame\Services\ResearchQueueService;
use OGame\Services\SettingsService;
use OGame\Services\UnitQueueService;
use Throwable;

class GlobalGame
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @param string $mode 'full' runs queue/resource/fleet/move ticks; 'readonly' only binds PlayerService.
     * @return mixed
     * @throws Throwable
     */
    public function handle(Request $request, Closure $next, string $mode = 'full'): mixed
    {
        if (Auth::check()) {
            $user = $request->user();
            if ($user === null) {
                return $next($request);
            }

            // Load current player and make it available as a request singleton via PlayerService.
            $player = resolve(PlayerService::class, ['player_id' => $user->id]);

            /** @var PlayerService $player */
            app()->instance(PlayerService::class, $player);

            if ($mode === 'readonly') {
                return $next($request);
            }

            // Check if current planet change querystring parameter exists, if so, change current planet.
            if (!empty($request->query('cp'))) {
                $player->setCurrentPlanetId((int)$request->query('cp'));
            }

            // Check if any research is due before player->update() marks it processed, so the current
            // planet refreshes production stats even when time_last_update already equals the current second.
            $researchWasDue = !$player->isInVacationMode()
                && resolve(ResearchQueueService::class)->retrieveFinishedForUser($player)->isNotEmpty();

            // Update player.
            $player->update();

            // Update current planet of player when elapsed time, queues, or completed research require it.
            $currentPlanet = $player->planets->current();
            if ($researchWasDue || $currentPlanet->needsUpdate()) {
                $currentPlanet->update();
            }

            // Update all fleet missions of player that are associated with any of the player's planets.
            $player->updateFleetMissions();

            // Process any due planet moves for this player's planets (global moves are handled by the scheduler).
            $planetMoveService = resolve(PlanetMoveService::class);
            $planetMoveService->processDueMoves(
                resolve(PlanetServiceFactory::class),
                resolve(DarkMatterService::class),
                resolve(SettingsService::class),
                resolve(BuildingQueueService::class),
                resolve(ResearchQueueService::class),
                resolve(UnitQueueService::class),
                resolve(FleetMissionService::class),
                $player->planets->allIds(),
            );

            // Share planet_move_in_progress for all views.
            $activeMove = $planetMoveService->getActiveMoveForPlanet($player->planets->current());
            view()->share('planet_move_in_progress', $activeMove !== null);
        }

        return $next($request);
    }
}
