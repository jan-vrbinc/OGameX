<?php

namespace OGame\Enums;

enum Officer: int
{
    case COMMANDER = 2;
    case ADMIRAL = 3;
    case ENGINEER = 4;
    case GEOLOGIST = 5;
    case TECHNOCRAT = 6;
    case COMMANDING_STAFF = 12;

    /**
     * Individual officer cases that compose Commanding Staff.
     *
     * @return list<self>
     */
    public static function individualCases(): array
    {
        return [
            self::COMMANDER,
            self::ADMIRAL,
            self::ENGINEER,
            self::GEOLOGIST,
            self::TECHNOCRAT,
        ];
    }

    /**
     * Sprite/CSS class name for this officer.
     */
    public function getImageClass(): string
    {
        return match ($this) {
            self::COMMANDER => 'commander',
            self::ADMIRAL => 'admiral',
            self::ENGINEER => 'engineer',
            self::GEOLOGIST => 'geologist',
            self::TECHNOCRAT => 'technocrat',
            self::COMMANDING_STAFF => 'allOfficers',
        };
    }

    /**
     * Corresponding users table expiration column, or null for the bundle.
     */
    public function getExpiryColumn(): string|null
    {
        return match ($this) {
            self::COMMANDER => 'commander_until',
            self::ADMIRAL => 'admiral_until',
            self::ENGINEER => 'engineer_until',
            self::GEOLOGIST => 'geologist_until',
            self::TECHNOCRAT => 'technocrat_until',
            self::COMMANDING_STAFF => null,
        };
    }

    /**
     * Users table expiration columns affected when hiring this officer or bundle.
     *
     * @return list<string>
     */
    public function getAffectedExpiryColumns(): array
    {
        if ($this === self::COMMANDING_STAFF) {
            return [
                'commander_until',
                'admiral_until',
                'engineer_until',
                'geologist_until',
                'technocrat_until',
            ];
        }

        $column = $this->getExpiryColumn();

        return $column !== null ? [$column] : [];
    }

    /**
     * Base 1-week Dark Matter cost before server price multiplier scaling.
     */
    public function getBaseWeekCost(): int
    {
        return match ($this) {
            self::COMMANDER => 1000,
            self::ADMIRAL => 500,
            self::ENGINEER => 500,
            self::GEOLOGIST => 1200,
            self::TECHNOCRAT => 1000,
            self::COMMANDING_STAFF => 4200,
        };
    }

    /**
     * Base 3-month (90-day) Dark Matter cost before server price multiplier scaling.
     */
    public function getBaseThreeMonthCost(): int
    {
        return match ($this) {
            self::COMMANDER => 10000,
            self::ADMIRAL => 5000,
            self::ENGINEER => 5000,
            self::GEOLOGIST => 12500,
            self::TECHNOCRAT => 10000,
            self::COMMANDING_STAFF => 42500,
        };
    }

    /**
     * Translation key for the officer's display title.
     */
    public function getTitleKey(): string
    {
        return match ($this) {
            self::COMMANDER => 't_ingame.premium.commander_title',
            self::ADMIRAL => 't_ingame.premium.admiral_title',
            self::ENGINEER => 't_ingame.premium.engineer_title',
            self::GEOLOGIST => 't_ingame.premium.geologist_title',
            self::TECHNOCRAT => 't_ingame.premium.technocrat_title',
            self::COMMANDING_STAFF => 't_ingame.premium.commanding_staff_title',
        };
    }

    /**
     * Display title in the active locale.
     */
    public function getTitle(): string
    {
        return __($this->getTitleKey());
    }
}
