<?php

namespace OGame\Http\ViewComposers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use OGame\Facades\AppUtil;
use OGame\Models\Alliance;
use OGame\Models\AllianceMember;
use OGame\Models\BuddyRequest;
use OGame\Models\User;
use OGame\Models\WreckField;
use OGame\Services\BuddyService;
use OGame\Services\ChatService;
use OGame\Services\DirectiveService;
use OGame\Services\FleetMissionService;
use OGame\Services\HighscoreService;
use OGame\Services\MessageService;
use OGame\Services\PlanetService;
use OGame\Services\PlayerService;
use OGame\Services\SettingsService;
use OGame\Services\WreckFieldService;

/**
 * Class IngameMainComposer
 * @package OGame\Http\Composers
 *
 * Contains all preprocessor logic for parsing the ingame.layouts.main
 * blade theme file.
 */
class IngameMainComposer
{
    /**
     * IngameMainComposer constructor.
     *
     * Construct view composer and get all required data via dependency
     * injection.
     *
     * @param Request $request
     * @param PlayerService $player
     * @param MessageService $messageService
     * @param SettingsService $settingsService
     * @param FleetMissionService $fleetMissionService
     * @param HighscoreService $highscoreService
     * @param BuddyService $buddyService
     */
    public function __construct(private Request $request, private PlayerService $player, private MessageService $messageService, private SettingsService $settingsService, private FleetMissionService $fleetMissionService, private HighscoreService $highscoreService, private BuddyService $buddyService, private ChatService $chatService, private DirectiveService $directiveService)
    {
    }

    /**
     * Compose the view and pass any required variables.
     *
     * @param View $view
     */
    public function compose(View $view): void
    {
        $current_planet = $this->player->planets->current();
        $resources = $this->buildResourcesArray($current_planet);

        // Include body_id, which might have been set in the controller.
        $body_id = $this->request->attributes->get('body_id');

        // Get current locale
        $locale = App::getLocale();

        $currentPlayerIsAdmin = $this->player->isAdmin();
        $highscoreAdminVisible = $this->highscoreService->isAdminVisibleInHighscore();

        // Show "-" for admin rank if setting is disabled, otherwise show actual rank
        if ($currentPlayerIsAdmin && !$highscoreAdminVisible) {
            $highscoreRank = '-';
        } else {
            $highscoreRank = Cache::remember('player-highscore' . $this->player->getId(), now()->addMinutes(5), function () {
                return $this->highscoreService->getHighscorePlayerRank($this->player);
            });
        }

        $impersonateManager = app('impersonate');
        $isImpersonating = $impersonateManager->isImpersonating();
        $attackBlockUntil = $this->settingsService->attackBlockUntil();
        $attackBlockActive = $this->settingsService->attackBlockActive();
        [$playerWreckFields, $playerWreckFieldsByPlanetId] = $this->getPlayerWreckFields();

        $underAttack = $this->fleetMissionService->currentPlayerUnderAttack();
        $unreadMessagesCount = $this->messageService->getUnreadMessagesCount();
        $buddyRequestCount = $this->buddyService->getUnreadRequestsCount((int) auth()->id());
        $onlineBuddiesCount = $this->getOnlineContactsCount();
        $unreadChatCount = $this->chatService->getTotalUnreadMessageCount((int) auth()->id());
        $directivesUnclaimedCount = $this->directiveService->getUnclaimedCompletedCount($this->player);

        $viewData = [
            'underAttack' => $underAttack,
            'unreadMessagesCount' => $unreadMessagesCount,
            'buddyRequestCount' => $buddyRequestCount,
            'onlineBuddiesCount' => $onlineBuddiesCount,
            'unreadChatCount' => $unreadChatCount,
            'directivesUnclaimedCount' => $directivesUnclaimedCount,
            'playerWreckFields' => $playerWreckFields,
            'playerWreckFieldsByPlanetId' => $playerWreckFieldsByPlanetId,
            'resources' => $resources,
            'currentPlayer' => $this->player,
            'currentPlanet' => $current_planet,
            'planets' => $this->player->planets,
            'highscoreRank' => $highscoreRank,
            'settings' => $this->settingsService,
            'body_id' => $body_id,
            'locale' => $locale,
            'isImpersonating' => $isImpersonating,
            'impersonateLeaveUrl' => $isImpersonating ? route('impersonate.leave') : null,
            'attackBlockActive' => $attackBlockActive,
            'attackBlockUntil' => $attackBlockUntil,
            'attackBlockTooltip' => $attackBlockActive
                ? __('The attack block is active till :until. In that time only friendly fleets can be started.', [
                    'until' => Date::createFromTimestamp($attackBlockUntil)->format('d.m.Y H:i:s'),
                ])
                : '',
        ];

        $view->with($viewData);

        if ($this->request->attributes->get('ogamex_partial') === true) {
            $this->request->attributes->set('ogamex_chrome', [
                'body_id' => $body_id ?: 'ingamepage',
                'csrf_token' => csrf_token(),
                'server_time_ms' => (int) (microtime(true) * 1000),
                'planet' => [
                    'id' => $current_planet->getPlanetId(),
                    'name' => $current_planet->getPlanetName(),
                    'coordinates' => $current_planet->getPlanetCoordinates()->asString(),
                    'type' => $current_planet->isMoon() ? 'moon' : 'planet',
                ],
                'left_menu_jumpgate' => $current_planet->isMoon() && $current_planet->getObjectLevel('jump_gate') > 0,
                'planet_move_in_progress' => (bool) ($view->getFactory()->shared('planet_move_in_progress', false)),
                'badges' => [
                    'highscore_rank' => (string) $highscoreRank,
                    'buddy_requests' => $buddyRequestCount,
                    'unread_messages' => $unreadMessagesCount,
                    'unread_chat' => $unreadChatCount,
                    'online_contacts' => $onlineBuddiesCount,
                    'under_attack' => $underAttack,
                    'directives_unclaimed_count' => $directivesUnclaimedCount,
                ],
                'resources' => $this->buildResourcesBarPayload($resources),
                'attack_alert_html' => view('ingame.layouts.partials.attack-alert', [
                    'underAttack' => $underAttack,
                    'playerWreckFields' => $playerWreckFields,
                ])->render(),
                'planet_bar_html' => view('ingame.layouts.partials.planet-bar', [
                    'currentPlayer' => $this->player,
                    'currentPlanet' => $current_planet,
                    'planets' => $this->player->planets,
                    'playerWreckFieldsByPlanetId' => $playerWreckFieldsByPlanetId,
                ])->render(),
                'flash' => [
                    'success' => session()->get('success'),
                    'error' => session()->get('error'),
                    'success_logout' => session()->get('success_logout'),
                ],
            ]);
        }
    }

    /**
     * Build the resource bar payload for the current player and planet (used by AJAX resource refresh).
     *
     * @return array<string, mixed>
     */
    public function getResourcesBarPayload(): array
    {
        $current_planet = $this->player->planets->current();

        return $this->buildResourcesBarPayload($this->buildResourcesArray($current_planet));
    }

    /**
     * Build normalized resource metadata for the given planet.
     *
     * @param PlanetService $current_planet
     * @return array<string, array<string, mixed>>
     */
    private function buildResourcesArray(PlanetService $current_planet): array
    {
        $protected_resources = $current_planet->getProtectedResources();

        return [
            'metal' => [
                'amount' => $current_planet->metal()->get(),
                'amount_formatted' => $current_planet->metal()->getFormattedLong(),
                'production_hour' => $current_planet->getMetalProductionPerHour(),
                'production_hour_formatted' => AppUtil::formatNumber($current_planet->getMetalProductionPerHour()),
                'production_second' => $current_planet->getMetalProductionPerSecond(),
                'storage' => $current_planet->metalStorage()->get(),
                'storage_formatted' => $current_planet->metalStorage()->getFormattedLong(),
                'protected' => $protected_resources->metal->get(),
                'protected_formatted' => AppUtil::formatNumberLong($protected_resources->metal->get()),
                'storage_almost_full' => $current_planet->metal()->get() >= ($current_planet->metalStorage()->get() * 0.9) && $current_planet->metal()->get() < $current_planet->metalStorage()->get(),
            ],
            'crystal' => [
                'amount' => $current_planet->crystal()->get(),
                'amount_formatted' => $current_planet->crystal()->getFormattedLong(),
                'production_hour' => $current_planet->getCrystalProductionPerHour(),
                'production_hour_formatted' => AppUtil::formatNumber($current_planet->getCrystalProductionPerHour()),
                'production_second' => $current_planet->getCrystalProductionPerSecond(),
                'storage' => $current_planet->crystalStorage()->get(),
                'storage_formatted' => $current_planet->crystalStorage()->getFormattedLong(),
                'protected' => $protected_resources->crystal->get(),
                'protected_formatted' => AppUtil::formatNumberLong($protected_resources->crystal->get()),
                'storage_almost_full' => $current_planet->crystal()->get() >= ($current_planet->crystalStorage()->get() * 0.9) && $current_planet->crystal()->get() < $current_planet->crystalStorage()->get(),
            ],
            'deuterium' => [
                'amount' => $current_planet->deuterium()->get(),
                'amount_formatted' => $current_planet->deuterium()->getFormattedLong(),
                'production_hour' => $current_planet->getDeuteriumProductionPerHour(),
                'production_hour_formatted' => AppUtil::formatNumber($current_planet->getDeuteriumProductionPerHour()),
                'production_second' => $current_planet->getDeuteriumProductionPerSecond(),
                'storage' => $current_planet->deuteriumStorage()->get(),
                'storage_formatted' => $current_planet->deuteriumStorage()->getFormattedLong(),
                'protected' => $protected_resources->deuterium->get(),
                'protected_formatted' => AppUtil::formatNumberLong($protected_resources->deuterium->get()),
                'storage_almost_full' => $current_planet->deuterium()->get() >= ($current_planet->deuteriumStorage()->get() * 0.9) && $current_planet->deuterium()->get() < $current_planet->deuteriumStorage()->get(),
            ],
            'energy' => [
                'amount' => $current_planet->energy()->get(),
                'amount_formatted' => $current_planet->energy()->getFormattedLong(),
                'production' => $current_planet->energyProduction()->get(),
                'production_formatted' => $current_planet->energyProduction()->getFormattedLong(),
                'consumption' => $current_planet->energyConsumption()->get(),
                'consumption_formatted' => $current_planet->energyConsumption()->getFormattedLong(),
            ],
            'darkmatter' => [
                'amount' => $this->player->getDarkMatter(),
                'amount_formatted' => AppUtil::formatNumber($this->player->getDarkMatter()),
            ],
        ];
    }

    /**
     * Build the exact JSON structure expected by the client-side reloadResources() function.
     *
     * @param array<string, array<string, mixed>> $resources
     * @return array<string, mixed>
     */
    private function buildResourcesBarPayload(array $resources): array
    {
        $buildTooltipRow = static function (string $key, string $amountFormatted, string $storageFormatted, int|float $prodHour, string $prodHourFormatted, string $protectedFormatted): string {
            $prodClass = $prodHour <= 0 ? 'overmark' : 'undermark';
            $prodPrefix = $prodHour > 0 ? '+' : '';

            return __('t_ingame.layout.' . $key)
                . '|<table class="resourceTooltip">'
                . '<tr><th>' . __('t_ingame.layout.res_available') . ':</th><td><span class="">' . $amountFormatted . '</span></td></tr>'
                . '<tr><th>' . __('t_ingame.layout.res_storage_capacity') . '</th><td><span class="">' . $storageFormatted . '</span></td></tr>'
                . '<tr><th>' . __('t_ingame.layout.res_current_production') . ':</th><td><span class="' . $prodClass . '">' . $prodPrefix . $prodHourFormatted . '</span></td></tr>'
                . '<tr><th>' . __('t_ingame.layout.res_den_capacity') . ':</th><td><span class="middlemark">' . $protectedFormatted . '</span></td></tr>'
                . '</table>';
        };

        $energyProdClass = $resources['energy']['production'] > 0 ? 'undermark' : 'overmark';
        $energyProdPrefix = $resources['energy']['production'] > 0 ? '+' : '';
        $energyConsClass = $resources['energy']['consumption'] > 0 ? 'overmark' : '';
        $energyConsPrefix = $resources['energy']['consumption'] > 0 ? '-' : '';

        return [
            'resources' => [
                'metal' => [
                    'amount' => $resources['metal']['amount'],
                    'storage' => $resources['metal']['storage'],
                    'baseProduction' => 0,
                    'production' => $resources['metal']['production_second'],
                    'tooltip' => $buildTooltipRow(
                        'res_metal',
                        (string) $resources['metal']['amount_formatted'],
                        (string) $resources['metal']['storage_formatted'],
                        $resources['metal']['production_hour'],
                        (string) $resources['metal']['production_hour_formatted'],
                        (string) $resources['metal']['protected_formatted'],
                    ),
                    'classesListItem' => '',
                    'shopUrl' => '#TODO_category=d8d49c315fa620d9c7f1f19963970dea59a0e3be&item=859d82d316b83848f7365d21949b3e1e63c7841f&page=shop&panel1-1=',
                ],
                'crystal' => [
                    'amount' => $resources['crystal']['amount'],
                    'storage' => $resources['crystal']['storage'],
                    'baseProduction' => 0,
                    'production' => $resources['crystal']['production_second'],
                    'tooltip' => $buildTooltipRow(
                        'res_crystal',
                        (string) $resources['crystal']['amount_formatted'],
                        (string) $resources['crystal']['storage_formatted'],
                        $resources['crystal']['production_hour'],
                        (string) $resources['crystal']['production_hour_formatted'],
                        (string) $resources['crystal']['protected_formatted'],
                    ),
                    'classesListItem' => '',
                    'shopUrl' => '#TODO_page=shop#category=d8d49c315fa620d9c7f1f19963970dea59a0e3be&item=bb2f6843226ef598f0b567b92c51b283de90aa48&page=shop&panel1-1=',
                ],
                'deuterium' => [
                    'amount' => $resources['deuterium']['amount'],
                    'storage' => $resources['deuterium']['storage'],
                    'baseProduction' => 0,
                    'production' => $resources['deuterium']['production_second'],
                    'tooltip' => $buildTooltipRow(
                        'res_deuterium',
                        (string) $resources['deuterium']['amount_formatted'],
                        (string) $resources['deuterium']['storage_formatted'],
                        $resources['deuterium']['production_hour'],
                        (string) $resources['deuterium']['production_hour_formatted'],
                        (string) $resources['deuterium']['protected_formatted'],
                    ),
                    'classesListItem' => '',
                    'shopUrl' => '#TODO_shop#category=d8d49c315fa620d9c7f1f19963970dea59a0e3be&item=cb72ed207dd871832a850ee29f1c1f83aa3f4f36&page=shop&panel1-1=',
                ],
                'energy' => [
                    'amount' => $resources['energy']['amount'],
                    'tooltip' => __('t_ingame.layout.res_energy')
                        . '|<table class="resourceTooltip">'
                        . '<tr><th>' . __('t_ingame.layout.res_available') . ':</th><td><span class="">' . $resources['energy']['amount_formatted'] . '</span></td></tr>'
                        . '<tr><th>' . __('t_ingame.layout.res_current_production') . ':</th><td><span class="' . $energyProdClass . '">' . $energyProdPrefix . $resources['energy']['production_formatted'] . '</span></td></tr>'
                        . '<tr><th>' . __('t_ingame.layout.res_consumption') . '</th><td><span class="' . $energyConsClass . '">' . $energyConsPrefix . $resources['energy']['consumption_formatted'] . '</span></td></tr>'
                        . '</table>',
                    'classesListItem' => '',
                ],
                'darkmatter' => [
                    'amount' => $resources['darkmatter']['amount'],
                    'tooltip' => __('t_ingame.layout.res_dark_matter')
                        . '|<table class="resourceTooltip">'
                        . '<tr><th>' . __('t_ingame.layout.res_available') . ':</th><td><span class="">' . $resources['darkmatter']['amount_formatted'] . '</span></td></tr>'
                        . '</table>',
                    'classesListItem' => '',
                    'classes' => 'overlay',
                    'link' => '#TODO_page=payment',
                    'img' => '/img/icons/401d1a91ff40dc7c8acfa4377d3d65.gif',
                ],
            ],
            'techs' => (object) [],
            'honorScore' => 11,
        ];
    }

    /**
     * Load active or blocked wreck fields for all of the current player's planets in one query.
     *
     * @return array{0: array<int, array{planet: PlanetService, wreckField: WreckField, hasSpaceDock: bool}>, 1: array<int, WreckField>}
     */
    private function getPlayerWreckFields(): array
    {
        $allPlanets = $this->player->planets->allPlanets();
        $coordinates = [];
        foreach ($allPlanets as $planet) {
            $coordinates[] = $planet->getPlanetCoordinates();
        }

        $wreckFieldsByCoord = WreckFieldService::getActiveOrBlockedForCoordinatesList($coordinates);

        $playerWreckFields = [];
        $playerWreckFieldsByPlanetId = [];

        foreach ($allPlanets as $planet) {
            $coord = $planet->getPlanetCoordinates();
            $key = $coord->galaxy . ':' . $coord->system . ':' . $coord->position;
            $wreckField = $wreckFieldsByCoord[$key] ?? null;

            if ($wreckField !== null && $wreckField->getTotalShips() > 0) {
                $playerWreckFields[] = [
                    'planet' => $planet,
                    'wreckField' => $wreckField,
                    'hasSpaceDock' => $planet->getObjectLevel('space_dock') > 0,
                ];
                $playerWreckFieldsByPlanetId[$planet->getPlanetId()] = $wreckField;
            }
        }

        return [$playerWreckFields, $playerWreckFieldsByPlanetId];
    }

    /**
     * Get the total number of online contacts (buddies + alliance members) without hydrating User models.
     */
    private function getOnlineContactsCount(): int
    {
        $userId = (int) auth()->id();
        // Matches User::isOnline(): online when last activity timestamp is non-zero and within 15 minutes.
        $onlineThreshold = time() - 900;

        $buddyUserIds = BuddyRequest::where('status', BuddyRequest::STATUS_ACCEPTED)
            ->where(function ($query) use ($userId) {
                $query->where('sender_user_id', $userId)
                    ->orWhere('receiver_user_id', $userId);
            })
            ->select(['sender_user_id', 'receiver_user_id'])
            ->get()
            ->map(function (BuddyRequest $req) use ($userId): int {
                return $req->sender_user_id === $userId ? $req->receiver_user_id : $req->sender_user_id;
            })
            ->unique()
            ->values()
            ->all();

        $onlineBuddies = 0;
        if ($buddyUserIds !== []) {
            $onlineBuddies = User::whereIn('id', $buddyUserIds)
                ->whereNotNull('time')
                ->whereRaw('CAST(time AS UNSIGNED) > 0 AND CAST(time AS UNSIGNED) >= ?', [$onlineThreshold])
                ->count();
        }

        // Count online alliance members (excluding self and buddies)
        $onlineAllianceMembers = 0;
        $user = $this->player->getUser();
        if ($user->alliance_id) {
            $query = AllianceMember::where('alliance_members.alliance_id', $user->alliance_id)
                ->join('users', 'alliance_members.user_id', '=', 'users.id')
                ->where('alliance_members.user_id', '!=', $userId)
                ->whereNotNull('users.time')
                ->whereRaw('CAST(users.time AS UNSIGNED) > 0 AND CAST(users.time AS UNSIGNED) >= ?', [$onlineThreshold]);

            if ($buddyUserIds !== []) {
                $query->whereNotIn('alliance_members.user_id', $buddyUserIds);
            }

            $onlineAllianceMembers = $query->count();
        }

        return $onlineBuddies + $onlineAllianceMembers;
    }
}
