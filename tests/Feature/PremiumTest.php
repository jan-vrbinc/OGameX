<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use OGame\Enums\CharacterClass;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Enums\Officer;
use OGame\Models\DarkMatterTransaction;
use OGame\Models\User;
use OGame\Services\ObjectService;
use OGame\Services\PlayerService;
use OGame\Services\SettingsService;
use Tests\IsolatedAccountTestCase;

/**
 * Feature tests for /premium, officer hiring, pricing, and officer bonuses.
 */
class PremiumTest extends IsolatedAccountTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $settings = app(SettingsService::class);
        $settings->set('dark_matter_price_multiplier', '1.0');
        $settings->set('dark_matter_regen_enabled', 1);
        $settings->set('dark_matter_regen_amount', 500);
        $settings->set('dark_matter_regen_period', 604800);
        $settings->set('expedition_gain_dark_matter', 1);
        $settings->set('commanding_staff_cost_per_week', 4200);
        $settings->set('commanding_staff_cost_per_3_months', 42500);
    }

    private function findCurrentUser(): User
    {
        $user = User::find($this->currentUserId);
        $this->assertNotNull($user);

        return $user;
    }

    public function testPremiumIndexRendersDarkMatterDetailByDefaultWithoutBuyButton(): void
    {
        $user = $this->findCurrentUser();
        $user->dark_matter = 8500;
        $user->save();

        $response = $this->get('/premium');
        $response->assertStatus(200);
        $response->assertSee('window.detailUrl = ' . json_encode(route('premium.detail')), false);
        $response->assertSee('data-officer-id="1"', false);
        $response->assertSee('8.500 Dark Matter', false);
        $response->assertSee('You receive 500 Dark Matter for free every 7 days.', false);
        $response->assertSee('Dark Matter can also be obtained from expeditions.', false);
        $response->assertDontSee('Buy Dark Matter', false);
        $response->assertDontSee('Purchase Dark Matter', false);
        $response->assertSee(route('premium.index', ['openDetail' => 2]), false);

        $partial = $this->withHeaders(['X-OGameX-Partial' => '1'])->get('/premium');
        $partial->assertStatus(200);
        $partial->assertJsonPath('body_id', 'premium');
        $this->assertStringContainsString('window.detailUrl', (string) $partial->json('html'));
    }

    public function testPremiumIndexRespectsOpenDetailQueryAndFallsBackOnInvalid(): void
    {
        $response = $this->get('/premium?openDetail=2');
        $response->assertStatus(200);
        $response->assertSee('data-officer-id="2"', false);
        $response->assertSee('Commander', false);
        $response->assertDontSee('Advertisement-free', false);

        $invalidResponse = $this->get('/premium?openDetail=999');
        $invalidResponse->assertStatus(200);
        $invalidResponse->assertSee('data-officer-id="1"', false);
        $invalidResponse->assertSee('Dark Matter', false);
    }

    public function testDarkMatterDetailHidesRegenWhenDisabledAndFormatsPeriodUnits(): void
    {
        $settings = app(SettingsService::class);
        $settings->set('dark_matter_regen_enabled', 0);
        $settings->set('expedition_gain_dark_matter', 0);

        $disabled = $this->get('/premium/detail?type=1');
        $disabled->assertStatus(200);
        $disabled->assertDontSee('for free every', false);
        $disabled->assertDontSee('obtained from expeditions', false);
        $disabled->assertDontSee('Buy Dark Matter', false);

        $settings->set('dark_matter_regen_enabled', 1);
        $settings->set('dark_matter_regen_amount', 1200);
        $settings->set('dark_matter_regen_period', 3600);
        $settings->set('expedition_gain_dark_matter', 1);

        $hourly = $this->get('/premium/detail?type=1');
        $hourly->assertStatus(200);
        $hourly->assertSee('You receive 1.200 Dark Matter for free every 1 hour.', false);
        $hourly->assertSee('Dark Matter can also be obtained from expeditions.', false);
    }

    public function testOfficerDetailsRenderRevampedScaledPricesAndUpdatedBenefits(): void
    {
        $settings = app(SettingsService::class);
        $settings->set('dark_matter_price_multiplier', '0.01');

        $expected = [
            2 => ['Commander', '10', '100'],
            3 => ['Admiral', '5', '50'],
            4 => ['Engineer', '5', '50'],
            5 => ['Geologist', '12', '125'],
            6 => ['Technocrat', '10', '100'],
            12 => ['Commanding Staff', '42', '425'],
        ];

        foreach ($expected as $id => [$title, $weekCost, $threeMonthCost]) {
            $response = $this->get('/premium/detail?type=' . $id);
            $response->assertStatus(200);
            $response->assertSee('data-officer-id="' . $id . '"', false);
            $response->assertSee($title, false);
            $response->assertSee('inactive', false);
            $response->assertSee('1 week for<br>' . $weekCost . '<br>Dark Matter', false);
            $response->assertSee('3 months for<br>' . $threeMonthCost . '<br>Dark Matter', false);
        }

        $this->get('/premium/detail?type=2')->assertDontSee('Advertisement-free', false);
        $this->get('/premium/detail?type=4')->assertSee('+15% energy production', false);
        $this->get('/premium/detail?type=6')->assertSee('Research queue', false);
        $this->get('/premium/detail?type=12')
            ->assertSee('+5% energy production', false)
            ->assertSee('+5% mine production', false);
        $this->get('/premium/detail?type=999')->assertStatus(404);
    }

    public function testHiringAndExtendingOfficersAndCommandingStaff(): void
    {
        Date::setTestNow('2027-01-01 12:00:00');
        $settings = app(SettingsService::class);
        $settings->set('dark_matter_price_multiplier', '0.01');

        $user = $this->findCurrentUser();
        $user->dark_matter = 600;
        $user->save();

        // Hire Commander for 1 week (10 DM).
        $hire1 = $this->postJson('/premium/hire', [
            'officer_id' => Officer::COMMANDER->value,
            'days' => 7,
        ]);
        $hire1->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('darkMatter', 590)
            ->assertJsonPath('activeCount', 1)
            ->assertJsonPath('hasCommandingStaff', false);

        // Extend Commander for 3 months (100 DM -> 97 days total from now).
        $hire2 = $this->postJson('/premium/hire', [
            'officer_id' => Officer::COMMANDER->value,
            'days' => 90,
        ]);
        $hire2->assertStatus(200)
            ->assertJsonPath('darkMatter', 490);

        $user->refresh();
        $this->assertNotNull($user->commander_until);
        $this->assertSame(Date::now()->addDays(97)->timestamp, $user->commander_until->timestamp);

        $this->assertDatabaseHas((new DarkMatterTransaction())->getTable(), [
            'user_id' => $user->id,
            'type' => DarkMatterTransactionType::OFFICER->value,
            'amount' => -10,
        ]);

        // Hire Commanding Staff for 3 months (425 DM -> extends all 5 officers).
        $hireCs = $this->postJson('/premium/hire', [
            'officer_id' => Officer::COMMANDING_STAFF->value,
            'days' => 90,
        ]);
        $hireCs->assertStatus(200)
            ->assertJsonPath('darkMatter', 65)
            ->assertJsonPath('activeCount', 5)
            ->assertJsonPath('hasCommandingStaff', true);

        $user->refresh();
        $this->assertSame(Date::now()->addDays(187)->timestamp, $user->commander_until?->timestamp);
        $this->assertSame(Date::now()->addDays(90)->timestamp, $user->admiral_until?->timestamp);
        $this->assertSame(Date::now()->addDays(90)->timestamp, $user->engineer_until?->timestamp);
        $this->assertSame(Date::now()->addDays(90)->timestamp, $user->geologist_until?->timestamp);
        $this->assertSame(Date::now()->addDays(90)->timestamp, $user->technocrat_until?->timestamp);

        $this->assertDatabaseHas((new DarkMatterTransaction())->getTable(), [
            'user_id' => $user->id,
            'type' => DarkMatterTransactionType::COMMANDING_STAFF->value,
            'amount' => -425,
        ]);

        // Insufficient DM fails cleanly.
        $this->postJson('/premium/hire', [
            'officer_id' => Officer::COMMANDING_STAFF->value,
            'days' => 90,
        ])->assertStatus(400)->assertJsonPath('success', false);
    }

    public function testOfficerGameplayBonuses(): void
    {
        Date::setTestNow('2027-01-01 12:00:00');
        $player = app(PlayerService::class);
        $user = $this->findCurrentUser();
        $planet = $player->planets->current();

        // Baseline without officers.
        $this->assertSame(2, $player->getMaxBuildingQueueItems());
        $this->assertSame(2, $player->getMaxResearchQueueItems());
        $baseFleetSlots = $player->getFleetSlotsMax();
        $baseExpeditionSlots = $player->getExpeditionSlotsMax();
        $baseEspionage = $player->getEffectiveEspionageLevel();
        $baseResearchTime = $planet->getTechnologyResearchTime('energy_technology');

        // Activate Commander + Technocrat + Admiral.
        $user->commander_until = Date::now()->addDays(7);
        $user->technocrat_until = Date::now()->addDays(7);
        $user->admiral_until = Date::now()->addDays(7);
        $user->save();
        $player->getUser()->setRawAttributes($user->getAttributes(), true);

        $this->assertSame(5, $player->getMaxBuildingQueueItems());
        $this->assertSame(5, $player->getMaxResearchQueueItems());
        $this->assertSame($baseFleetSlots + 2, $player->getFleetSlotsMax());
        $this->assertSame($baseExpeditionSlots + 1, $player->getExpeditionSlotsMax());
        $this->assertSame($baseEspionage + 2, $player->getEffectiveEspionageLevel());
        $this->assertSame((int) ($baseResearchTime * 0.75), (int) $planet->getTechnologyResearchTime('energy_technology'));

        // Stack Discoverer (-25%) multiplicatively with Technocrat (-25%).
        $user->character_class = CharacterClass::DISCOVERER->value;
        $user->save();
        $player->getUser()->setRawAttributes($user->getAttributes(), true);
        $this->assertSame((int) ($baseResearchTime * 0.75 * 0.75), (int) $planet->getTechnologyResearchTime('energy_technology'));

        // Activate remaining officers to trigger Commanding Staff (+1 fleet slot, +1 espionage, +5% mines/energy).
        $user->engineer_until = Date::now()->addDays(7);
        $user->geologist_until = Date::now()->addDays(7);
        $user->save();
        $player->getUser()->setRawAttributes($user->getAttributes(), true);

        $this->assertTrue($player->hasCommandingStaff());
        $this->assertSame($baseFleetSlots + 3, $player->getFleetSlotsMax());
        $this->assertSame($baseEspionage + 3, $player->getEffectiveEspionageLevel());

        $this->planetSetObjectLevel('metal_mine', 10);
        $this->planetSetObjectLevel('solar_plant', 10);
        $metalIndex = $planet->getObjectProductionIndex(ObjectService::getBuildingObjectByMachineName('metal_mine'));
        $solarIndex = $planet->getObjectProductionIndex(ObjectService::getBuildingObjectByMachineName('solar_plant'));
        $this->assertSame(
            (int) floor(($metalIndex->mine->metal->get() + $metalIndex->planet_slot->metal->get()) * 0.05),
            (int) $metalIndex->commanding_staff->metal->get()
        );
        $this->assertSame(
            (int) floor($solarIndex->mine->energy->get() * 0.05),
            (int) $solarIndex->commanding_staff->energy->get()
        );
        $this->assertSame(
            (int) floor($solarIndex->mine->energy->get() * 0.15),
            (int) $solarIndex->engineer->energy->get()
        );

        // Clean up test clock.
        Date::setTestNow();
    }
}
