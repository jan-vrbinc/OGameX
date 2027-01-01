<?php

namespace OGame\Services;

use InvalidArgumentException;
use OGame\Factories\PlanetServiceFactory;
use OGame\Models\Planet;
use OGame\Models\Resources;
use OGame\Models\User;
use RuntimeException;

/**
 * Shared item pool, rarity rolls, resource multipliers, and deadlock-free
 * multi-planet resource deduction for Merchant Auctioneer and Import / Export.
 */
class MerchantItemPoolService
{
    public const TIMEZONE = 'Europe/Ljubljana';

    /**
     * Metal-equivalent conversion multipliers matching official OGame.
     *
     * @var array<string, float>
     */
    public const MULTIPLIERS = [
        'metal' => 1.0,
        'crystal' => 1.5,
        'deuterium' => 3.0,
    ];

    /**
     * Ordered rarity tiers from lowest (Bronze) to highest (Platinum).
     *
     * @var list<string>
     */
    public const RARITY_ORDER = ['common', 'uncommon', 'rare', 'epic'];

    /**
     * Memoized eligible items grouped by rarity.
     *
     * @var array<string, list<array<string, mixed>>>|null
     */
    private array|null $poolByRarity = null;

    public function __construct(
        private ItemCatalogService $catalog,
        private PlanetServiceFactory $planetServiceFactory,
    ) {
    }

    /**
     * Return eligible merchant items grouped by rarity (27 items across Bronze/Silver/Gold/Platinum).
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function getPoolByRarity(): array
    {
        if ($this->poolByRarity !== null) {
            return $this->poolByRarity;
        }

        $grouped = [
            'common' => [],
            'uncommon' => [],
            'rare' => [],
            'epic' => [],
        ];

        $speedupTypes = ['kraken', 'detroid', 'newtron'];
        $sevenDayTypes = [
            'metal_booster',
            'crystal_booster',
            'deuterium_booster',
            'energy_booster',
            'fleet_slots',
            'expedition_slots',
        ];

        foreach ($this->catalog->all() as $definition) {
            if (!$definition['buyable'] || $definition['coming_soon']) {
                continue;
            }

            $type = (string) $definition['type'];
            $duration = (int) ($definition['duration'] ?? 0);
            $rarity = (string) $definition['rarity'];

            if (!isset($grouped[$rarity])) {
                continue;
            }

            $isSpeedup = in_array($type, $speedupTypes, true);
            $isSevenDayBooster = in_array($type, $sevenDayTypes, true) && $duration === 604800;

            if ($isSpeedup || $isSevenDayBooster) {
                $grouped[$rarity][] = $definition;
            }
        }

        $this->poolByRarity = $grouped;

        return $this->poolByRarity;
    }

    /**
     * Roll a rarity tier: Epic 3%, Gold 20%, Silver 38.5%, Bronze 38.5%.
     */
    public function rollRarity(): string
    {
        $roll = random_int(1, 1000);

        if ($roll <= 30) {
            return 'epic';
        }

        if ($roll <= 230) {
            return 'rare';
        }

        if ($roll <= 615) {
            return 'uncommon';
        }

        return 'common';
    }

    /**
     * Return the next higher rarity tier, or null if already at Platinum (epic).
     */
    public function nextRarity(string $rarity): string|null
    {
        return match ($rarity) {
            'common' => 'uncommon',
            'uncommon' => 'rare',
            'rare' => 'epic',
            default => null,
        };
    }

    /**
     * Pick a random eligible item from the specified rarity (or roll a rarity when null).
     *
     * @return array<string, mixed>
     */
    public function pickRandomItem(string|null $rarity = null): array
    {
        $targetRarity = $rarity ?? $this->rollRarity();
        $pool = $this->getPoolByRarity()[$targetRarity] ?? [];

        if ($pool === []) {
            throw new RuntimeException("No eligible merchant items configured for rarity: {$targetRarity}");
        }

        return $pool[random_int(0, count($pool) - 1)];
    }

    /**
     * Return local container mystery-box image URL when available, or null to render placeholder icon.
     */
    public function getContainerImageUrl(string $rarity): string|null
    {
        $relativePath = "img/merchant/container_{$rarity}.png";
        if (is_file(public_path($relativePath))) {
            return '/' . $relativePath;
        }

        return null;
    }

    /**
     * Calculate Metal-equivalent value for resource amounts using official OGame multipliers.
     */
    public function calculateMetalEquivalent(int $metal, int $crystal, int $deuterium): int
    {
        return (int) floor(
            ($metal * self::MULTIPLIERS['metal'])
            + ($crystal * self::MULTIPLIERS['crystal'])
            + ($deuterium * self::MULTIPLIERS['deuterium'])
        );
    }

    /**
     * Parse and strictly validate multi-planet resource allocations from request input.
     *
     * @param array<int|string, mixed> $rawPlanets
     * @return array<int, array{metal: int, crystal: int, deuterium: int}>
     * @throws InvalidArgumentException
     */
    public function parseAllocations(array $rawPlanets): array
    {
        $allocations = [];

        foreach ($rawPlanets as $planetId => $amounts) {
            if (!is_int($planetId) && !ctype_digit((string) $planetId)) {
                throw new InvalidArgumentException(__('t_merchant.error.invalid_resource_amount'));
            }

            if (!is_array($amounts)) {
                throw new InvalidArgumentException(__('t_merchant.error.invalid_resource_amount'));
            }

            $pid = (int) $planetId;
            if ($pid <= 0) {
                throw new InvalidArgumentException(__('t_merchant.error.invalid_resource_amount'));
            }

            $metal = $this->parseNonNegativeInt($amounts['metal'] ?? 0);
            $crystal = $this->parseNonNegativeInt($amounts['crystal'] ?? 0);
            $deuterium = $this->parseNonNegativeInt($amounts['deuterium'] ?? 0);

            if ($metal === 0 && $crystal === 0 && $deuterium === 0) {
                continue;
            }

            $allocations[$pid] = [
                'metal' => $metal,
                'crystal' => $crystal,
                'deuterium' => $deuterium,
            ];
        }

        return $allocations;
    }

    /**
     * Compute total Metal-equivalent value across all planet allocations.
     *
     * @param array<int, array{metal: int, crystal: int, deuterium: int}> $allocations
     */
    public function sumAllocationsMetalEquivalent(array $allocations): int
    {
        $metal = 0;
        $crystal = 0;
        $deuterium = 0;

        foreach ($allocations as $amounts) {
            $metal += $amounts['metal'];
            $crystal += $amounts['crystal'];
            $deuterium += $amounts['deuterium'];
        }

        return $this->calculateMetalEquivalent($metal, $crystal, $deuterium);
    }

    /**
     * Lock contributing planet/moon rows in ascending ID order inside an active DB transaction,
     * update resource production up to now, validate balances, deduct resources, and save.
     *
     * @param array<int, array{metal: int, crystal: int, deuterium: int}> $allocations
     * @throws RuntimeException
     */
    public function deductResourcesFromPlanets(User $user, array $allocations): void
    {
        if ($allocations === []) {
            return;
        }

        $planetIds = array_keys($allocations);
        sort($planetIds, SORT_NUMERIC);

        $lockedPlanets = Planet::whereIn('id', $planetIds)
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($lockedPlanets->count() !== count($planetIds)) {
            throw new RuntimeException(__('t_merchant.error.invalid_planet'));
        }

        $freshPlayer = new PlayerService($user->id);

        foreach ($planetIds as $planetId) {
            /** @var Planet $model */
            $model = $lockedPlanets->get($planetId);
            if ((int) $model->user_id !== (int) $user->id || (bool) $model->destroyed) {
                throw new RuntimeException(__('t_merchant.error.invalid_planet'));
            }

            $amounts = $allocations[$planetId];
            $planetService = $this->planetServiceFactory->makeFromModel($model, $freshPlayer);
            $planetService->updateResources(false);

            $cost = new Resources($amounts['metal'], $amounts['crystal'], $amounts['deuterium'], 0);
            if (!$planetService->hasResources($cost)) {
                throw new RuntimeException(__('t_merchant.error.insufficient_planet_resources', [
                    'planet' => $planetService->getPlanetName(),
                ]));
            }

            $planetService->deductResources($cost, false);
            $planetService->save();
        }
    }

    /**
     * Build planet/moon resource selector payload for the Auctioneer and Import/Export UI.
     *
     * @return array<string, array<string, mixed>>
     */
    public function buildPlanetsPayload(PlayerService $player): array
    {
        $allPlanets = $player->planets->allPlanets();
        $allMoons = $player->planets->allMoons();

        $moonByCoords = [];
        $planetByCoords = [];

        foreach ($allMoons as $moon) {
            $coords = $moon->getPlanetCoordinates()->asString();
            $moonByCoords[$coords] = $moon->getPlanetId();
        }

        foreach ($allPlanets as $planet) {
            $coords = $planet->getPlanetCoordinates()->asString();
            $planetByCoords[$coords] = $planet->getPlanetId();
        }

        $payload = [];

        foreach ($player->planets->all() as $body) {
            $body->updateResources(false);
            $coords = $body->getPlanetCoordinates()->asString();
            $isMoon = $body->isMoon();
            $imageType = $body->getPlanetImageType();

            $imageUrl = $isMoon
                ? '/img/moons/small/' . (((((int) $imageType) - 1) % 5) + 1) . '.png'
                : '/img/planets/small/' . $body->getPlanetBiomeType() . '_' . $imageType . '.png';

            $payload[(string) $body->getPlanetId()] = [
                'id' => $body->getPlanetId(),
                'name' => $body->getPlanetName(),
                'coords' => $coords,
                'isMoon' => $isMoon,
                'imageUrl' => $imageUrl,
                'otherPlanet' => $isMoon ? ($planetByCoords[$coords] ?? null) : ($moonByCoords[$coords] ?? null),
                'input' => [
                    'metal' => (int) floor($body->metal()->get()),
                    'crystal' => (int) floor($body->crystal()->get()),
                    'deuterium' => (int) floor($body->deuterium()->get()),
                ],
                'output' => [
                    'metal' => 0,
                    'crystal' => 0,
                    'deuterium' => 0,
                ],
            ];
        }

        return $payload;
    }

    /**
     * Parse a strictly non-negative integer value from request input.
     *
     * @throws InvalidArgumentException
     */
    private function parseNonNegativeInt(mixed $value): int
    {
        if (is_int($value)) {
            if ($value < 0) {
                throw new InvalidArgumentException(__('t_merchant.error.invalid_resource_amount'));
            }

            return $value;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return 0;
            }

            if (!ctype_digit($trimmed)) {
                throw new InvalidArgumentException(__('t_merchant.error.invalid_resource_amount'));
            }

            return (int) $trimmed;
        }

        throw new InvalidArgumentException(__('t_merchant.error.invalid_resource_amount'));
    }
}
