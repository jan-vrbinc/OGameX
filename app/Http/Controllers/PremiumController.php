<?php

namespace OGame\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use OGame\Enums\Officer;
use OGame\Models\User;
use OGame\Services\OfficerService;
use OGame\Services\PlayerService;
use OGame\Services\SettingsService;

class PremiumController extends OGameController
{
    private const DARK_MATTER_ID = 1;

    /**
     * Valid detail panel IDs matching the tile refs on /premium.
     *
     * @var array<int, int>
     */
    private const VALID_DETAIL_IDS = [1, 2, 3, 4, 5, 6, 12];

    /**
     * Shows the premium/officers index page.
     */
    public function index(Request $request, SettingsService $settingsService, OfficerService $officerService): View
    {
        $this->setBodyId('premium');

        /** @var User $user */
        $user = Auth::user();
        $darkMatter = (int) $user->dark_matter;
        $requestedDetail = (int) $request->query('openDetail', self::DARK_MATTER_ID);
        $openDetail = in_array($requestedDetail, self::VALID_DETAIL_IDS, true)
            ? $requestedDetail
            : self::DARK_MATTER_ID;

        $initialDetailData = $this->buildDetailData($openDetail, $user, $settingsService, $officerService);
        $officerStatuses = $officerService->getStatuses($user);

        return view('ingame.premium.index', [
            'darkMatter' => $darkMatter,
            'detailUrl' => route('premium.detail'),
            'hireUrl' => route('premium.hire'),
            'openDetail' => $openDetail,
            'initialDetailData' => $initialDetailData,
            'officerStatuses' => $officerStatuses,
            'activeCount' => $officerService->getActiveCount($user),
            'hasCommandingStaff' => $officerStatuses[Officer::COMMANDING_STAFF->value]['active'],
        ]);
    }

    /**
     * Return HTML fragment for the #detail slide-in panel on /premium.
     */
    public function detail(Request $request, SettingsService $settingsService, OfficerService $officerService): View
    {
        $type = (int) $request->query('type', 0);
        /** @var User $user */
        $user = Auth::user();
        $data = $this->buildDetailData($type, $user, $settingsService, $officerService);

        if ($data === null) {
            abort(404);
        }

        return view('ingame.premium.detail', $data);
    }

    /**
     * Hire or extend an officer or the Commanding Staff bundle using Dark Matter.
     */
    public function hire(Request $request, PlayerService $player, OfficerService $officerService): JsonResponse
    {
        $officerId = (int) $request->input('officer_id', 0);
        $days = (int) $request->input('days', 0);

        try {
            $result = $officerService->hire($player->getUser(), $officerId, $days);

            return response()->json($result);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Build template data for a Dark Matter or officer detail panel.
     *
     * @return array<string, mixed>|null
     */
    private function buildDetailData(
        int $type,
        User $user,
        SettingsService $settingsService,
        OfficerService $officerService,
    ): array|null {
        $darkMatter = (int) $user->dark_matter;

        if ($type === self::DARK_MATTER_ID) {
            $regenEnabled = (bool) $settingsService->get('dark_matter_regen_enabled', 0);
            $regenAmount = (int) $settingsService->get('dark_matter_regen_amount', 150000);
            $regenPeriod = (int) $settingsService->get('dark_matter_regen_period', 604800);

            return [
                'type' => self::DARK_MATTER_ID,
                'isDarkMatter' => true,
                'imageClass' => 'darkMatter',
                'title' => __('t_ingame.premium.dark_matter_title'),
                'darkMatter' => $darkMatter,
                'description' => __('t_ingame.premium.dark_matter_description'),
                'regenEnabled' => $regenEnabled,
                'regenAmount' => $regenAmount,
                'regenPeriodFormatted' => $this->formatRegenPeriod($regenPeriod),
                'expeditionDmEnabled' => $settingsService->expeditionGainDarkMatterEnabled(),
                'benefitsText' => __('t_ingame.premium.dark_matter_benefits_text'),
                'benefits' => [],
                'benefitsTooltip' => '',
                'weekCost' => 0,
                'threeMonthCost' => 0,
                'isActive' => false,
                'expiresAtFormatted' => null,
                'canAffordWeek' => false,
                'canAffordThreeMonths' => false,
            ];
        }

        $definitions = $officerService->getDefinitions();
        if (!isset($definitions[$type])) {
            return null;
        }

        $definition = $definitions[$type];
        $officer = $definition['officer'];
        $expiresAt = $officerService->getExpiresAt($user, $officer);

        $tooltipParts = [];
        foreach ($definition['benefits'] as $benefit) {
            $tooltipParts[] = '<b>' . e($benefit['label']) . '</b><br>' . e($benefit['tooltip']);
        }

        return [
            'type' => $type,
            'isDarkMatter' => false,
            'imageClass' => $definition['image_class'],
            'title' => $definition['title'],
            'darkMatter' => $darkMatter,
            'description' => $definition['description'],
            'regenEnabled' => false,
            'regenAmount' => 0,
            'regenPeriodFormatted' => '',
            'expeditionDmEnabled' => false,
            'benefitsText' => '',
            'benefits' => $definition['benefits'],
            'benefitsTooltip' => __('t_ingame.premium.advantages') . '|' . implode('<br><br>', $tooltipParts),
            'weekCost' => $definition['week_cost'],
            'threeMonthCost' => $definition['three_month_cost'],
            'isActive' => $expiresAt !== null,
            'expiresAtFormatted' => $officerService->formatExpiresAt($expiresAt),
            'canAffordWeek' => $darkMatter >= $definition['week_cost'],
            'canAffordThreeMonths' => $darkMatter >= $definition['three_month_cost'],
        ];
    }

    /**
     * Format a Dark Matter regeneration period in seconds into a readable unit string.
     */
    private function formatRegenPeriod(int $seconds): string
    {
        $seconds = max(1, $seconds);

        if ($seconds % 86400 === 0) {
            $days = intdiv($seconds, 86400);

            return $days === 1
                ? __('t_ingame.premium.period_day', ['count' => $days])
                : __('t_ingame.premium.period_days', ['count' => $days]);
        }

        if ($seconds % 3600 === 0) {
            $hours = intdiv($seconds, 3600);

            return $hours === 1
                ? __('t_ingame.premium.period_hour', ['count' => $hours])
                : __('t_ingame.premium.period_hours', ['count' => $hours]);
        }

        if ($seconds % 60 === 0) {
            $minutes = intdiv($seconds, 60);

            return $minutes === 1
                ? __('t_ingame.premium.period_minute', ['count' => $minutes])
                : __('t_ingame.premium.period_minutes', ['count' => $minutes]);
        }

        return $seconds === 1
            ? __('t_ingame.premium.period_second', ['count' => $seconds])
            : __('t_ingame.premium.period_seconds', ['count' => $seconds]);
    }
}
