<?php

namespace OGame\Services;

use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Enums\Officer;
use OGame\Models\User;

/**
 * Primary service for officer metadata, pricing, status checks, and atomic hiring.
 */
class OfficerService
{
    public const VALID_DURATIONS = [7, 90];

    public function __construct(
        private DarkMatterTransactionService $transactionService,
        private SettingsService $settingsService,
    ) {
    }

    /**
     * Scaled Dark Matter prices for an officer or Commanding Staff bundle.
     *
     * @return array{week: int, three_months: int}
     */
    public function getCosts(Officer $officer): array
    {
        if ($officer === Officer::COMMANDING_STAFF) {
            $baseWeek = (int) $this->settingsService->get('commanding_staff_cost_per_week', $officer->getBaseWeekCost());
            $baseThreeMonths = (int) $this->settingsService->get('commanding_staff_cost_per_3_months', $officer->getBaseThreeMonthCost());
        } else {
            $baseWeek = $officer->getBaseWeekCost();
            $baseThreeMonths = $officer->getBaseThreeMonthCost();
        }

        return [
            'week' => $this->settingsService->scaleDarkMatterPrice($baseWeek),
            'three_months' => $this->settingsService->scaleDarkMatterPrice($baseThreeMonths),
        ];
    }

    /**
     * Return the active expiration timestamp for an officer, or null if inactive.
     * For Commanding Staff, returns the earliest expiration across all five officers.
     */
    public function getExpiresAt(User $user, Officer $officer): Carbon|null
    {
        if ($officer === Officer::COMMANDING_STAFF) {
            $earliest = null;
            foreach (Officer::individualCases() as $individual) {
                $expiresAt = $this->getExpiresAt($user, $individual);
                if ($expiresAt === null) {
                    return null;
                }
                if ($earliest === null || $expiresAt->lt($earliest)) {
                    $earliest = $expiresAt;
                }
            }

            return $earliest;
        }

        $column = $officer->getExpiryColumn();
        if ($column === null) {
            return null;
        }

        $expiresAt = $user->{$column};
        if (!$expiresAt instanceof Carbon || !$expiresAt->isFuture()) {
            return null;
        }

        return $expiresAt;
    }

    /**
     * Check whether an officer (or full Commanding Staff) is currently active.
     */
    public function isActive(User $user, Officer $officer): bool
    {
        return $this->getExpiresAt($user, $officer) !== null;
    }

    /**
     * Count how many of the five individual officers are currently active.
     */
    public function getActiveCount(User $user): int
    {
        $count = 0;
        foreach (Officer::individualCases() as $officer) {
            if ($this->isActive($user, $officer)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Format the remaining active duration for display on tiles/detail headers.
     */
    public function formatExpiresAt(Carbon|null $expiresAt): string|null
    {
        if ($expiresAt === null) {
            return null;
        }

        return $expiresAt->format('d.m.Y H:i');
    }

    /**
     * Build status summary keyed by officer ID for frontend updates.
     *
     * @return array<int, array{active: bool, expires_at: string|null, expires_at_ts: int|null}>
     */
    public function getStatuses(User $user): array
    {
        $statuses = [];
        foreach (Officer::cases() as $officer) {
            $expiresAt = $this->getExpiresAt($user, $officer);
            $statuses[$officer->value] = [
                'active' => $expiresAt !== null,
                'expires_at' => $this->formatExpiresAt($expiresAt),
                'expires_at_ts' => $expiresAt?->timestamp,
            ];
        }

        return $statuses;
    }

    /**
     * Atomically debit Dark Matter and hire or extend an officer (or Commanding Staff).
     *
     * @return array{success: bool, message: string, darkMatter: int, activeCount: int, hasCommandingStaff: bool, officers: array<int, array{active: bool, expires_at: string|null, expires_at_ts: int|null}>}
     */
    public function hire(User $user, int $officerId, int $days): array
    {
        $officer = Officer::tryFrom($officerId);
        if ($officer === null) {
            throw new Exception(__('t_ingame.premium.invalid_officer'));
        }

        if (!in_array($days, self::VALID_DURATIONS, true)) {
            throw new Exception(__('t_ingame.premium.invalid_duration'));
        }

        $costs = $this->getCosts($officer);
        $cost = $days === 90 ? $costs['three_months'] : $costs['week'];
        $now = Date::now();

        /** @var User $updatedUser */
        $updatedUser = DB::transaction(function () use ($user, $officer, $days, $cost, $now): User {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            if ($lockedUser === null) {
                throw new Exception('User not found.');
            }

            if ($lockedUser->dark_matter < $cost) {
                throw new Exception(__('t_ingame.premium.insufficient_dark_matter', [
                    'required' => number_format($cost, 0, ',', '.'),
                    'available' => number_format($lockedUser->dark_matter, 0, ',', '.'),
                ]));
            }

            $lockedUser->dark_matter -= $cost;

            foreach ($officer->getAffectedExpiryColumns() as $column) {
                $currentExpiry = $lockedUser->{$column};
                $baseTime = ($currentExpiry instanceof Carbon && $currentExpiry->isFuture())
                    ? $currentExpiry->copy()
                    : $now->copy();
                $lockedUser->{$column} = $baseTime->addDays($days);
            }

            $lockedUser->save();

            $transactionType = $officer === Officer::COMMANDING_STAFF
                ? DarkMatterTransactionType::COMMANDING_STAFF->value
                : DarkMatterTransactionType::OFFICER->value;

            $this->transactionService->recordTransaction(
                $lockedUser,
                -$cost,
                $transactionType,
                sprintf('Hired %s for %d days', $officer->getTitle(), $days),
                $lockedUser->dark_matter
            );

            return $lockedUser;
        });

        // Keep the caller's User instance synchronized with persisted state.
        $user->setRawAttributes($updatedUser->getAttributes(), true);

        return [
            'success' => true,
            'message' => __('t_ingame.premium.hire_success', [
                'name' => $officer->getTitle(),
                'duration' => $days === 90 ? __('t_ingame.premium.duration_3_months') : __('t_ingame.premium.duration_1_week'),
            ]),
            'darkMatter' => (int) $updatedUser->dark_matter,
            'activeCount' => $this->getActiveCount($updatedUser),
            'hasCommandingStaff' => $this->isActive($updatedUser, Officer::COMMANDING_STAFF),
            'officers' => $this->getStatuses($updatedUser),
        ];
    }

    /**
     * Officer and Commanding Staff metadata keyed by detail panel ID.
     *
     * @return array<int, array{officer: Officer, image_class: string, title: string, description: string, week_cost: int, three_month_cost: int, benefits: array<int, array{label: string, tooltip: string}>}>
     */
    public function getDefinitions(): array
    {
        $definitions = [];

        foreach (Officer::cases() as $officer) {
            $costs = $this->getCosts($officer);
            $definitions[$officer->value] = [
                'officer' => $officer,
                'image_class' => $officer->getImageClass(),
                'title' => $officer->getTitle(),
                'description' => $this->getDescription($officer),
                'week_cost' => $costs['week'],
                'three_month_cost' => $costs['three_months'],
                'benefits' => $this->getBenefits($officer),
            ];
        }

        return $definitions;
    }

    private function getDescription(Officer $officer): string
    {
        return match ($officer) {
            Officer::COMMANDER => __('t_ingame.premium.commander_description'),
            Officer::ADMIRAL => __('t_ingame.premium.admiral_description'),
            Officer::ENGINEER => __('t_ingame.premium.engineer_description'),
            Officer::GEOLOGIST => __('t_ingame.premium.geologist_description'),
            Officer::TECHNOCRAT => __('t_ingame.premium.technocrat_description'),
            Officer::COMMANDING_STAFF => __('t_ingame.premium.commanding_staff_description'),
        };
    }

    /**
     * @return array<int, array{label: string, tooltip: string}>
     */
    private function getBenefits(Officer $officer): array
    {
        return match ($officer) {
            Officer::COMMANDER => [
                [
                    'label' => __('t_ingame.premium.commander_benefit_favorites'),
                    'tooltip' => __('t_ingame.premium.commander_benefit_favorites_title'),
                ],
                [
                    'label' => __('t_ingame.premium.commander_benefit_queue'),
                    'tooltip' => __('t_ingame.premium.commander_benefit_queue_title'),
                ],
                [
                    'label' => __('t_ingame.premium.commander_benefit_scanner'),
                    'tooltip' => __('t_ingame.premium.commander_benefit_scanner_title'),
                ],
            ],
            Officer::ADMIRAL => [
                [
                    'label' => __('t_ingame.premium.admiral_benefit_fleet_slots'),
                    'tooltip' => __('t_ingame.premium.benefit_fleet_slots_title'),
                ],
                [
                    'label' => __('t_ingame.premium.admiral_benefit_expeditions'),
                    'tooltip' => __('t_ingame.premium.admiral_benefit_expeditions_title'),
                ],
                [
                    'label' => __('t_ingame.premium.admiral_benefit_escape'),
                    'tooltip' => __('t_ingame.premium.admiral_benefit_escape_title'),
                ],
                [
                    'label' => __('t_ingame.premium.admiral_benefit_combat_sim'),
                    'tooltip' => __('t_ingame.premium.admiral_benefit_combat_sim_title'),
                ],
            ],
            Officer::ENGINEER => [
                [
                    'label' => __('t_ingame.premium.engineer_benefit_defense'),
                    'tooltip' => __('t_ingame.premium.engineer_benefit_defense_title'),
                ],
                [
                    'label' => __('t_ingame.premium.engineer_benefit_energy'),
                    'tooltip' => __('t_ingame.premium.engineer_benefit_energy_title'),
                ],
            ],
            Officer::GEOLOGIST => [
                [
                    'label' => __('t_ingame.premium.geologist_benefit_mines'),
                    'tooltip' => __('t_ingame.premium.geologist_benefit_mines_title'),
                ],
            ],
            Officer::TECHNOCRAT => [
                [
                    'label' => __('t_ingame.premium.technocrat_benefit_espionage'),
                    'tooltip' => __('t_ingame.premium.technocrat_benefit_espionage_title'),
                ],
                [
                    'label' => __('t_ingame.premium.technocrat_benefit_research'),
                    'tooltip' => __('t_ingame.premium.technocrat_benefit_research_title'),
                ],
                [
                    'label' => __('t_ingame.premium.technocrat_benefit_queue'),
                    'tooltip' => __('t_ingame.premium.technocrat_benefit_queue_title'),
                ],
            ],
            Officer::COMMANDING_STAFF => [
                [
                    'label' => __('t_ingame.premium.benefit_fleet_slots'),
                    'tooltip' => __('t_ingame.premium.benefit_fleet_slots_title'),
                ],
                [
                    'label' => __('t_ingame.premium.benefit_energy'),
                    'tooltip' => __('t_ingame.premium.benefit_energy_title'),
                ],
                [
                    'label' => __('t_ingame.premium.benefit_mines'),
                    'tooltip' => __('t_ingame.premium.benefit_mines_title'),
                ],
                [
                    'label' => __('t_ingame.premium.benefit_espionage'),
                    'tooltip' => __('t_ingame.premium.benefit_espionage_title'),
                ],
            ],
        };
    }
}
