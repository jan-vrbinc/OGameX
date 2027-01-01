<?php

namespace OGame\Services;

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Facades\AppUtil;
use OGame\GameConstants\DirectiveCatalog;
use OGame\Models\BuddyRequest;
use OGame\Models\DarkMatterTransaction;
use OGame\Models\FleetMission;
use OGame\Models\Resources;
use OGame\Models\User;
use OGame\Models\UserDirectiveClaim;
use OGame\Models\UserDirectiveEvent;
use RuntimeException;

class DirectiveService
{
    public function __construct(
        private SettingsService $settingsService,
        private DarkMatterService $darkMatterService
    ) {
    }

    /**
     * Record a one-time directive event for a user.
     */
    public static function recordEvent(int $userId, string $eventKey): void
    {
        if ($userId <= 0) {
            return;
        }

        $now = Date::now();
        DB::table('user_directive_events')->insertOrIgnore([
            'user_id' => $userId,
            'event_key' => $eventKey,
            'count' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Record produced units for a tracked ship or defense machine name.
     */
    public static function recordUnitProduced(int $userId, string $machineName, int $amount): void
    {
        if ($userId <= 0 || $amount <= 0) {
            return;
        }

        if (!in_array($machineName, DirectiveCatalog::TRACKED_PRODUCED_UNITS, true)) {
            return;
        }

        $eventKey = 'unit_produced:' . $machineName;
        $now = Date::now();

        DB::table('user_directive_events')->upsert(
            [
                [
                    'user_id' => $userId,
                    'event_key' => $eventKey,
                    'count' => $amount,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ],
            ['user_id', 'event_key'],
            [
                'count' => DB::raw('count + ' . $amount),
                'updated_at' => $now,
            ]
        );
    }

    /**
     * Build the full evaluated state of all directive chapters for a player.
     *
     * @return array{
     *     chapters: array<int, array<string, mixed>>,
     *     activeChapterId: int,
     *     unclaimedCount: int
     * }
     */
    public function getOverview(PlayerService $player, int|null $requestedChapterId = null): array
    {
        $catalog = DirectiveCatalog::getChapters();
        $snapshot = $this->buildSnapshot($player);
        $chapters = [];
        $unclaimedTotal = 0;
        $firstUnclaimedChapterId = null;

        foreach ($catalog as $chapterId => $chapterDef) {
            $tasks = [];
            $chapterUnclaimed = 0;
            $allTasksCompleted = true;

            foreach ($chapterDef['tasks'] as $taskId => $taskDef) {
                $isClaimed = isset($snapshot['claimedTasks'][$taskId]);
                $evaluatedActions = [];
                $completedActions = 0;

                foreach ($taskDef['actions'] as $action) {
                    $done = $isClaimed || $this->evaluateAction($action, $snapshot);
                    if ($done) {
                        $completedActions++;
                    }
                    $evaluatedActions[] = [
                        'key' => $action['key'],
                        'completed' => $done,
                    ];
                }

                $totalActions = count($taskDef['actions']);
                $isCompleted = $isClaimed || ($completedActions >= $totalActions);

                if (!$isCompleted) {
                    $allTasksCompleted = false;
                }

                $state = 'none';
                if ($isClaimed) {
                    $state = 'collected';
                } elseif ($isCompleted) {
                    $state = 'completed';
                    $chapterUnclaimed++;
                }

                $tasks[] = [
                    'id' => $taskId,
                    'image' => $taskDef['image'],
                    'state' => $state,
                    'progress' => $isClaimed ? $totalActions : $completedActions,
                    'total' => $totalActions,
                    'actions' => $evaluatedActions,
                    'rewards' => $this->resolveRewards($taskDef['rewards']),
                ];
            }

            $isChapterClaimed = isset($snapshot['claimedChapters'][$chapterId]);
            if (!$isChapterClaimed && $firstUnclaimedChapterId === null) {
                $firstUnclaimedChapterId = $chapterId;
            }

            $unclaimedTotal += $chapterUnclaimed;

            $chapters[$chapterId] = [
                'id' => $chapterId,
                'roman' => $chapterDef['roman'],
                'claimed' => $isChapterClaimed,
                'completed' => $isChapterClaimed || $allTasksCompleted,
                'unclaimedCount' => $chapterUnclaimed,
                'rewards' => $this->resolveRewards($chapterDef['rewards']),
                'tasks' => $tasks,
            ];
        }

        $chapterIds = array_keys($catalog);
        $defaultChapterId = $firstUnclaimedChapterId ?? $chapterIds[0];
        $activeChapterId = ($requestedChapterId !== null && isset($chapters[$requestedChapterId]))
            ? $requestedChapterId
            : $defaultChapterId;

        return [
            'chapters' => $chapters,
            'activeChapterId' => $activeChapterId,
            'unclaimedCount' => $unclaimedTotal,
        ];
    }

    /**
     * Get the total count of completed but unclaimed directive tasks for the player.
     */
    public function getUnclaimedCompletedCount(PlayerService $player): int
    {
        return $this->getOverview($player)['unclaimedCount'];
    }

    /**
     * Claim a single completed directive task reward atomically.
     *
     * @return array{
     *     success: bool,
     *     error?: string,
     *     claimedRewardsRendered?: string,
     *     unclaimedRewards?: int,
     *     totalUnclaimedRewards?: int
     * }
     */
    public function claimTask(PlayerService $player, int $taskId): array
    {
        $found = DirectiveCatalog::findTask($taskId);
        if ($found === null) {
            return [
                'success' => false,
                'error' => __('t_directives.errors.invalid_task'),
            ];
        }

        $chapterId = $found['chapterId'];
        $taskDef = $found['task'];
        $userId = $player->getId();
        $planet = $player->planets->current();

        $grantedRewards = null;

        try {
            $error = DB::transaction(function () use ($player, $planet, $userId, $taskId, $taskDef, &$grantedRewards): string|null {
                $lockedUser = User::where('id', $userId)->lockForUpdate()->first();
                if ($lockedUser === null) {
                    return __('t_directives.errors.invalid_task');
                }

                $alreadyClaimed = UserDirectiveClaim::where('user_id', $userId)
                    ->where('claim_type', UserDirectiveClaim::TYPE_TASK)
                    ->where('target_id', $taskId)
                    ->exists();
                if ($alreadyClaimed) {
                    return __('t_directives.errors.already_claimed');
                }

                $snapshot = $this->buildSnapshot($player);
                foreach ($taskDef['actions'] as $action) {
                    if (!$this->evaluateAction($action, $snapshot)) {
                        return __('t_directives.errors.task_not_completed');
                    }
                }

                $inserted = DB::table('user_directive_claims')->insertOrIgnore([
                    'user_id' => $userId,
                    'claim_type' => UserDirectiveClaim::TYPE_TASK,
                    'target_id' => $taskId,
                    'claimed_at' => Date::now(),
                ]);
                if ($inserted === 0) {
                    return __('t_directives.errors.already_claimed');
                }

                $resolved = $this->resolveRewards($taskDef['rewards']);
                $this->grantRewards($lockedUser, $planet, $resolved, "Directive task {$taskId} reward");
                $grantedRewards = $resolved;

                return null;
            });
        } catch (RuntimeException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }

        if ($error !== null) {
            return [
                'success' => false,
                'error' => $error,
            ];
        }

        $overview = $this->getOverview($player, $chapterId);

        return [
            'success' => true,
            'claimedRewardsRendered' => $this->formatClaimedRewardsMessage($grantedRewards ?? []),
            'unclaimedRewards' => $overview['chapters'][$chapterId]['unclaimedCount'],
            'totalUnclaimedRewards' => $overview['unclaimedCount'],
        ];
    }

    /**
     * Claim all unclaimed tasks and the chapter completion bonus for a chapter atomically.
     *
     * @return array{
     *     success: bool,
     *     error?: string,
     *     claimedRewardsRendered?: string,
     *     unclaimedRewards?: int,
     *     totalUnclaimedRewards?: int
     * }
     */
    public function claimChapter(PlayerService $player, int $chapterId): array
    {
        $chapterDef = DirectiveCatalog::getChapter($chapterId);
        if ($chapterDef === null) {
            return [
                'success' => false,
                'error' => __('t_directives.errors.invalid_chapter'),
            ];
        }

        $userId = $player->getId();
        $planet = $player->planets->current();
        $combinedRewards = null;

        try {
            $error = DB::transaction(function () use ($player, $planet, $userId, $chapterId, $chapterDef, &$combinedRewards): string|null {
                $lockedUser = User::where('id', $userId)->lockForUpdate()->first();
                if ($lockedUser === null) {
                    return __('t_directives.errors.invalid_chapter');
                }

                $alreadyClaimed = UserDirectiveClaim::where('user_id', $userId)
                    ->where('claim_type', UserDirectiveClaim::TYPE_CHAPTER)
                    ->where('target_id', $chapterId)
                    ->exists();
                if ($alreadyClaimed) {
                    return __('t_directives.errors.chapter_already_claimed');
                }

                $snapshot = $this->buildSnapshot($player);
                $unclaimedTaskDefs = [];

                foreach ($chapterDef['tasks'] as $taskId => $taskDef) {
                    if (isset($snapshot['claimedTasks'][$taskId])) {
                        continue;
                    }

                    foreach ($taskDef['actions'] as $action) {
                        if (!$this->evaluateAction($action, $snapshot)) {
                            return __('t_directives.errors.chapter_not_completed');
                        }
                    }

                    $unclaimedTaskDefs[$taskId] = $taskDef;
                }

                $now = Date::now();
                $insertedChapter = DB::table('user_directive_claims')->insertOrIgnore([
                    'user_id' => $userId,
                    'claim_type' => UserDirectiveClaim::TYPE_CHAPTER,
                    'target_id' => $chapterId,
                    'claimed_at' => $now,
                ]);
                if ($insertedChapter === 0) {
                    return __('t_directives.errors.chapter_already_claimed');
                }

                $totals = [
                    'metal' => 0,
                    'crystal' => 0,
                    'deuterium' => 0,
                    'dark_matter' => 0,
                    'units' => [],
                ];

                $chapterRewards = $this->resolveRewards($chapterDef['rewards']);
                $this->mergeRewards($totals, $chapterRewards);

                foreach ($unclaimedTaskDefs as $taskId => $taskDef) {
                    $insertedTask = DB::table('user_directive_claims')->insertOrIgnore([
                        'user_id' => $userId,
                        'claim_type' => UserDirectiveClaim::TYPE_TASK,
                        'target_id' => $taskId,
                        'claimed_at' => $now,
                    ]);
                    if ($insertedTask > 0) {
                        $this->mergeRewards($totals, $this->resolveRewards($taskDef['rewards']));
                    }
                }

                $this->grantRewards($lockedUser, $planet, $totals, "Directive chapter {$chapterDef['roman']} reward");
                $combinedRewards = $totals;

                return null;
            });
        } catch (RuntimeException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }

        if ($error !== null) {
            return [
                'success' => false,
                'error' => $error,
            ];
        }

        $overview = $this->getOverview($player, $chapterId);

        return [
            'success' => true,
            'claimedRewardsRendered' => $this->formatClaimedRewardsMessage($combinedRewards ?? []),
            'unclaimedRewards' => $overview['chapters'][$chapterId]['unclaimedCount'],
            'totalUnclaimedRewards' => $overview['unclaimedCount'],
        ];
    }

    /**
     * Gather the player's current state, claims, and recorded events once per evaluation.
     *
     * @return array{
     *     claimedTasks: array<int, true>,
     *     claimedChapters: array<int, true>,
     *     events: array<string, int>,
     *     maxBuildings: array<string, int>,
     *     maxColonyBuildings: array<string, int>,
     *     unitTotals: array<string, int>,
     *     hasPositiveEnergy: bool,
     *     hasMetalMine90: bool,
     *     hasMetalMine100: bool,
     *     hasAlliance: bool,
     *     homePlanetRenamed: bool,
     *     hasColony: bool,
     *     colonyPlanetRenamed: bool,
     *     hasCharacterClass: bool,
     *     hasBuddyRequest: bool,
     *     hasMerchantCall: bool,
     *     player: PlayerService
     * }
     */
    private function buildSnapshot(PlayerService $player): array
    {
        $user = $player->getUser();
        $userId = $user->id;

        $claims = UserDirectiveClaim::where('user_id', $userId)->get(['claim_type', 'target_id']);
        $claimedTasks = [];
        $claimedChapters = [];
        foreach ($claims as $claim) {
            if ($claim->claim_type === UserDirectiveClaim::TYPE_TASK) {
                $claimedTasks[(int) $claim->target_id] = true;
            } elseif ($claim->claim_type === UserDirectiveClaim::TYPE_CHAPTER) {
                $claimedChapters[(int) $claim->target_id] = true;
            }
        }

        /** @var array<string, int> $events */
        $events = UserDirectiveEvent::where('user_id', $userId)
            ->pluck('count', 'event_key')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();

        $allPlanets = $player->planets->allPlanets();
        $homePlanet = $player->planets->first();
        $homePlanetId = $homePlanet?->getPlanetId();

        $maxBuildings = [];
        $maxColonyBuildings = [];
        $unitTotals = [];
        $hasPositiveEnergy = false;
        $hasMetalMine90 = false;
        $hasMetalMine100 = false;
        $homePlanetRenamed = false;
        $hasColony = false;
        $colonyPlanetRenamed = false;

        $buildingKeys = [
            'metal_mine',
            'crystal_mine',
            'deuterium_synthesizer',
            'solar_plant',
            'fusion_plant',
            'metal_store',
            'crystal_store',
            'deuterium_store',
            'research_lab',
            'robot_factory',
            'shipyard',
        ];

        foreach ($allPlanets as $planet) {
            $isHome = $homePlanetId !== null && $planet->getPlanetId() === $homePlanetId;
            if (!$isHome) {
                $hasColony = true;
                if ($planet->getPlanetName() !== 'Colony') {
                    $colonyPlanetRenamed = true;
                }
            } elseif ($planet->getPlanetName() !== 'Homeworld') {
                $homePlanetRenamed = true;
            }

            if ($planet->energy()->get() >= 0 && $planet->getObjectLevel('solar_plant') >= 1) {
                $hasPositiveEnergy = true;
            }

            $metalMineLevel = $planet->getObjectLevel('metal_mine');
            $metalMinePercent = $planet->getBuildingPercent('metal_mine');
            if ($metalMineLevel >= 1 && $metalMinePercent === 9) {
                $hasMetalMine90 = true;
            }
            if ($metalMineLevel >= 2 && $metalMinePercent === 10) {
                $hasMetalMine100 = true;
            }

            foreach ($buildingKeys as $key) {
                $level = $planet->getObjectLevel($key);
                if (!isset($maxBuildings[$key]) || $level > $maxBuildings[$key]) {
                    $maxBuildings[$key] = $level;
                }
                if (!$isHome && (!isset($maxColonyBuildings[$key]) || $level > $maxColonyBuildings[$key])) {
                    $maxColonyBuildings[$key] = $level;
                }
            }

            foreach (DirectiveCatalog::TRACKED_PRODUCED_UNITS as $unitKey) {
                $unitTotals[$unitKey] = ($unitTotals[$unitKey] ?? 0) + $planet->getObjectAmount($unitKey);
            }
        }

        // Also include ships currently in flight on active/returning fleet missions.
        $needsFleetUnits = false;
        foreach (DirectiveCatalog::TRACKED_PRODUCED_UNITS as $unitKey) {
            if (($unitTotals[$unitKey] ?? 0) === 0 && ($events['unit_produced:' . $unitKey] ?? 0) === 0) {
                $needsFleetUnits = true;
                break;
            }
        }

        if ($needsFleetUnits) {
            $shipColumns = [
                'small_cargo',
                'espionage_probe',
                'colony_ship',
                'heavy_fighter',
                'recycler',
            ];
            $activeMissions = FleetMission::where('user_id', $userId)
                ->where('processed', 0)
                ->get($shipColumns);

            foreach ($activeMissions as $mission) {
                foreach ($shipColumns as $col) {
                    $unitTotals[$col] = ($unitTotals[$col] ?? 0) + (int) $mission->{$col};
                }
            }
        }

        $hasBuddyRequest = isset($events['buddy_request_sent'])
            || isset($claimedTasks[5023])
            || BuddyRequest::where('sender_user_id', $userId)->exists();

        $hasMerchantCall = isset($events['merchant_called'])
            || isset($claimedTasks[5070])
            || DarkMatterTransaction::where('user_id', $userId)->where('type', 'merchant_call')->exists();

        return [
            'claimedTasks' => $claimedTasks,
            'claimedChapters' => $claimedChapters,
            'events' => $events,
            'maxBuildings' => $maxBuildings,
            'maxColonyBuildings' => $maxColonyBuildings,
            'unitTotals' => $unitTotals,
            'hasPositiveEnergy' => $hasPositiveEnergy,
            'hasMetalMine90' => $hasMetalMine90,
            'hasMetalMine100' => $hasMetalMine100,
            'hasAlliance' => $user->alliance_id !== null || isset($events['alliance_joined']),
            'homePlanetRenamed' => $homePlanetRenamed || isset($events['planet_renamed_home']),
            'hasColony' => $hasColony || isset($events['planet_colonized']),
            'colonyPlanetRenamed' => $colonyPlanetRenamed || isset($events['planet_renamed_colony']),
            'hasCharacterClass' => $user->character_class !== null || isset($events['character_class_selected']),
            'hasBuddyRequest' => $hasBuddyRequest,
            'hasMerchantCall' => $hasMerchantCall,
            'player' => $player,
        ];
    }

    /**
     * Evaluate whether a single task action requirement is currently met.
     *
     * @param array{key: string, type: string, target?: string, value?: int} $action
     * @param array<string, mixed> $snapshot
     */
    private function evaluateAction(array $action, array $snapshot): bool
    {
        $target = $action['target'] ?? '';
        $value = (int) ($action['value'] ?? 1);

        return match ($action['type']) {
            'event' => ($snapshot['events'][$target] ?? 0) >= 1,
            'building' => ($snapshot['maxBuildings'][$target] ?? 0) >= $value,
            'colony_building' => ($snapshot['maxColonyBuildings'][$target] ?? 0) >= $value,
            'research' => $snapshot['player']->getResearchLevel($target) >= $value,
            'unit' => max(
                $snapshot['unitTotals'][$target] ?? 0,
                $snapshot['events']['unit_produced:' . $target] ?? 0
            ) >= $value,
            'positive_energy' => (bool) $snapshot['hasPositiveEnergy'],
            'metal_mine_percent_90' => (bool) $snapshot['hasMetalMine90'] || ($snapshot['events']['metal_mine_percent_90'] ?? 0) >= 1,
            'metal_mine_percent_100' => (bool) $snapshot['hasMetalMine100'] || ($snapshot['events']['metal_mine_percent_100'] ?? 0) >= 1,
            'alliance_member' => (bool) $snapshot['hasAlliance'],
            'home_planet_renamed' => (bool) $snapshot['homePlanetRenamed'],
            'buddy_request_sent' => (bool) $snapshot['hasBuddyRequest'],
            'fusion_plant_built' => ($snapshot['maxBuildings']['fusion_plant'] ?? 0) >= 1
                || ($snapshot['events']['building_demolished_fusion_plant'] ?? 0) >= 1,
            'colony_established' => (bool) $snapshot['hasColony'],
            'colony_planet_renamed' => (bool) $snapshot['colonyPlanetRenamed'],
            'character_class_selected' => (bool) $snapshot['hasCharacterClass'],
            'merchant_called' => (bool) $snapshot['hasMerchantCall'],
            default => false,
        };
    }

    /**
     * Convert raw catalog reward definitions into scaled runtime reward values.
     *
     * @param array{metal?: int, crystal?: int, deuterium?: int, dark_matter_base?: int, units?: array<string, int>} $raw
     * @return array{metal: int, crystal: int, deuterium: int, dark_matter: int, units: array<string, int>}
     */
    private function resolveRewards(array $raw): array
    {
        $darkMatterBase = (int) ($raw['dark_matter_base'] ?? 0);

        return [
            'metal' => (int) ($raw['metal'] ?? 0),
            'crystal' => (int) ($raw['crystal'] ?? 0),
            'deuterium' => (int) ($raw['deuterium'] ?? 0),
            'dark_matter' => $darkMatterBase > 0 ? $this->settingsService->scaleDarkMatterPrice($darkMatterBase) : 0,
            'units' => $raw['units'] ?? [],
        ];
    }

    /**
     * Merge resolved reward totals into an accumulator array.
     *
     * @param array{metal: int, crystal: int, deuterium: int, dark_matter: int, units: array<string, int>} $totals
     * @param array{metal: int, crystal: int, deuterium: int, dark_matter: int, units: array<string, int>} $add
     */
    private function mergeRewards(array &$totals, array $add): void
    {
        $totals['metal'] += $add['metal'];
        $totals['crystal'] += $add['crystal'];
        $totals['deuterium'] += $add['deuterium'];
        $totals['dark_matter'] += $add['dark_matter'];
        foreach ($add['units'] as $machineName => $amount) {
            $totals['units'][$machineName] = ($totals['units'][$machineName] ?? 0) + $amount;
        }
    }

    /**
     * Grant resources, ships, and Dark Matter rewards to the player.
     *
     * @param array{metal: int, crystal: int, deuterium: int, dark_matter: int, units: array<string, int>} $rewards
     */
    private function grantRewards(User $user, PlanetService $planet, array $rewards, string $description): void
    {
        $resources = new Resources($rewards['metal'], $rewards['crystal'], $rewards['deuterium'], 0);
        if ($resources->any() || $rewards['units'] !== []) {
            DB::table('planets')->where('id', $planet->getPlanetId())->lockForUpdate()->first();
            $planet->reloadPlanet();
        }

        if ($resources->any()) {
            $planet->addResources($resources);
        }

        if ($rewards['units'] !== []) {
            foreach ($rewards['units'] as $machineName => $amount) {
                if ($amount > 0) {
                    $planet->addUnit($machineName, $amount);
                }
            }
        }

        if ($rewards['dark_matter'] > 0) {
            $this->darkMatterService->credit(
                $user,
                $rewards['dark_matter'],
                DarkMatterTransactionType::DIRECTIVE->value,
                $description
            );
        }
    }

    /**
     * Format a human-readable fadeBox summary of granted rewards.
     *
     * @param array{metal: int, crystal: int, deuterium: int, dark_matter: int, units: array<string, int>} $rewards
     */
    private function formatClaimedRewardsMessage(array $rewards): string
    {
        $parts = [];
        if (($rewards['metal'] ?? 0) > 0) {
            $parts[] = __('t_ingame.layout.res_metal') . ': ' . AppUtil::formatNumber($rewards['metal']);
        }
        if (($rewards['crystal'] ?? 0) > 0) {
            $parts[] = __('t_ingame.layout.res_crystal') . ': ' . AppUtil::formatNumber($rewards['crystal']);
        }
        if (($rewards['deuterium'] ?? 0) > 0) {
            $parts[] = __('t_ingame.layout.res_deuterium') . ': ' . AppUtil::formatNumber($rewards['deuterium']);
        }
        if (($rewards['dark_matter'] ?? 0) > 0) {
            $parts[] = __('t_ingame.layout.res_dark_matter') . ': ' . AppUtil::formatNumber($rewards['dark_matter']);
        }
        foreach ($rewards['units'] ?? [] as $machineName => $amount) {
            if ($amount > 0) {
                $object = ObjectService::getUnitObjectByMachineName($machineName);
                $parts[] = $amount . 'x ' . $object->title;
            }
        }

        return __('t_directives.rewards_claimed', ['rewards' => implode(', ', $parts)]);
    }
}
