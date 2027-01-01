<?php

use OGame\Console\Commands\Scheduler\CleanupDestroyedPlanets;
use OGame\Console\Commands\Scheduler\CleanupWreckFields;
use OGame\Console\Commands\Scheduler\DarkMatterRegenerateCommand;
use OGame\Console\Commands\Scheduler\DeleteOldMessages;
use OGame\Console\Commands\Scheduler\GenerateAllianceHighscores;
use OGame\Console\Commands\Scheduler\GenerateHighscoreRanks;
use OGame\Console\Commands\Scheduler\GenerateHighscores;
use OGame\Console\Commands\Scheduler\ProcessAuctionsCommand;
use OGame\Console\Commands\Scheduler\ResetDebrisFields;
use OGame\Factories\PlanetServiceFactory;
use OGame\Services\BuildingQueueService;
use OGame\Services\DarkMatterService;
use OGame\Services\FleetMissionService;
use OGame\Services\PlanetMoveService;
use OGame\Services\ResearchQueueService;
use OGame\Services\SettingsService;
use OGame\Services\UnitQueueService;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Schedule::command(GenerateHighscores::class)->everyFiveMinutes();
// Alliance highscores should run after player highscores since they depend on them
Schedule::command(GenerateAllianceHighscores::class)->everyFiveMinutes();
// Generates ranks for both player and alliance highscores
Schedule::command(GenerateHighscoreRanks::class)->everyFiveMinutes();

// Reset empty debris fields weekly on Monday at 1:00 AM
Schedule::command(ResetDebrisFields::class)->weeklyOn(1, '1:00');

// Clean up wreck fields hourly
Schedule::command(CleanupWreckFields::class)->hourly()->withoutOverlapping();

// Delete messages once they have aged out of the seven-day retention window
Schedule::command(DeleteOldMessages::class)->hourly()->withoutOverlapping();

// Permanently delete destroyed planets/moons flagged for at least 24 hours (official 3:00 cycle)
Schedule::command(CleanupDestroyedPlanets::class)->dailyAt('03:00')->withoutOverlapping();

// Process Dark Matter regeneration every 5 minutes
Schedule::command(DarkMatterRegenerateCommand::class)->everyFiveMinutes()->withoutOverlapping();

// Settle finished auctions and open current hourly auction slot
Schedule::command(ProcessAuctionsCommand::class)->everyMinute()->withoutOverlapping();

// Process due planet relocations globally every minute (including for offline players)
Schedule::call(function (
    PlanetMoveService $planetMoveService,
    PlanetServiceFactory $planetServiceFactory,
    DarkMatterService $darkMatterService,
    SettingsService $settingsService,
    BuildingQueueService $buildingQueueService,
    ResearchQueueService $researchQueueService,
    UnitQueueService $unitQueueService,
    FleetMissionService $fleetMissionService,
): void {
    $planetMoveService->processDueMoves(
        $planetServiceFactory,
        $darkMatterService,
        $settingsService,
        $buildingQueueService,
        $researchQueueService,
        $unitQueueService,
        $fleetMissionService,
    );
})->name('process-due-planet-moves')->everyMinute()->withoutOverlapping();
