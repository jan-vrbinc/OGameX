<?php

namespace Tests\Feature;

use OGame\Enums\CharacterClass;
use OGame\Enums\DarkMatterTransactionType;
use OGame\Factories\PlanetServiceFactory;
use OGame\Factories\PlayerServiceFactory;
use OGame\GameConstants\DirectiveCatalog;
use OGame\Models\DarkMatterTransaction;
use OGame\Models\Planet\Coordinate;
use OGame\Models\User;
use OGame\Models\UserDirectiveClaim;
use OGame\Services\AllianceService;
use OGame\Services\BuddyService;
use OGame\Services\DirectiveService;
use OGame\Services\MerchantService;
use OGame\Services\SettingsService;
use Tests\IsolatedAccountTestCase;

class DirectivesTest extends IsolatedAccountTestCase
{
    protected int $userPlanetAmount = 1;
    protected int $defaultComputerTechnologyLevel = 0;

    public function testCatalogImagesAndTranslationsAreComplete(): void
    {
        $chapters = DirectiveCatalog::getChapters();
        $this->assertCount(6, $chapters);
        $this->assertSame(['I', 'II', 'III', 'IV', 'V', 'VI'], array_column($chapters, 'roman'));

        foreach ($chapters as $chapterId => $chapter) {
            $chapterKey = 't_directives.chapters.' . $chapterId;
            $this->assertNotSame($chapterKey, __($chapterKey), "Missing translation for {$chapterKey}");

            foreach ($chapter['tasks'] as $taskId => $task) {
                $this->assertFileExists(public_path(ltrim($task['image'], '/')));

                $titleKey = 't_directives.tasks.' . $taskId . '.title';
                $descKey = 't_directives.tasks.' . $taskId . '.description';
                $this->assertNotSame($titleKey, __($titleKey), "Missing translation for {$titleKey}");
                $this->assertNotSame($descKey, __($descKey), "Missing translation for {$descKey}");

                foreach ($task['actions'] as $action) {
                    $actionKey = 't_directives.actions.' . $action['key'];
                    $this->assertNotSame($actionKey, __($actionKey), "Missing translation for {$actionKey}");
                }
            }
        }
    }

    public function testOverviewSidebarLinksToDirectivesOverlayAndShowsBadge(): void
    {
        $this->planetSetObjectLevel('metal_mine', 1);

        $response = $this->get('/overview');
        $response->assertStatus(200);
        $response->assertSee(route('directives.overlay'), false);
        $response->assertDontSee('#TODO_page=ajax&amp;component=ipioverview', false);
        $response->assertSee('<span class="ipiHintCollect">1</span>', false);
    }

    public function testOpeningOverlayCompletesWelcomeTaskAndOmitsSkippedChapters(): void
    {
        $response = $this->get(route('directives.overlay'));
        $response->assertStatus(200);
        $response->assertSee('Directive I - Resounding Economy');
        $response->assertSee('Welcome, cadet!');
        $response->assertDontSee('Orion');
        $response->assertDontSee('Lithium');
        $response->assertDontSee('Lifeform');
        $response->assertDontSee('Follow mission');

        $directiveService = resolve(DirectiveService::class);
        $player = resolve(PlayerServiceFactory::class)->make($this->currentUserId, true);
        $overview = $directiveService->getOverview($player, 4001);

        $tasks = array_column($overview['chapters'][4001]['tasks'], null, 'id');
        $this->assertSame('completed', $tasks[5001]['state']);
        $this->assertSame(5, $tasks[5001]['rewards']['dark_matter']);
        $this->assertSame(10, $overview['chapters'][4001]['rewards']['dark_matter']);
    }

    public function testClaimingWelcomeTaskGrantsScaledDarkMatterAndPreventsDoubleClaim(): void
    {
        $user = User::findOrFail($this->currentUserId);
        $initialDm = $user->dark_matter;

        $this->get(route('directives.overlay'))->assertStatus(200);

        $claim = $this->postJson(route('directives.collect-task'), ['taskId' => 5001]);
        $claim->assertStatus(200);
        $claim->assertJson([
            'success' => true,
            'unclaimedRewards' => 0,
            'totalUnclaimedRewards' => 0,
        ]);

        $user->refresh();
        $this->assertSame($initialDm + 5, $user->dark_matter);

        $this->assertDatabaseHas('dark_matter_transactions', [
            'user_id' => $this->currentUserId,
            'amount' => 5,
            'type' => DarkMatterTransactionType::DIRECTIVE->value,
        ]);

        // Double claim must be rejected and grant nothing extra.
        $duplicate = $this->postJson(route('directives.collect-task'), ['taskId' => 5001]);
        $duplicate->assertStatus(400);
        $duplicate->assertJson(['success' => false]);

        $user->refresh();
        $this->assertSame($initialDm + 5, $user->dark_matter);
    }

    public function testDarkMatterRewardRespectsSettingsMultiplier(): void
    {
        $settings = resolve(SettingsService::class);
        $settings->set('dark_matter_price_multiplier', '0.02');

        $directiveService = resolve(DirectiveService::class);
        $player = resolve(PlayerServiceFactory::class)->make($this->currentUserId, true);
        $overview = $directiveService->getOverview($player, 4001);

        $tasks = array_column($overview['chapters'][4001]['tasks'], null, 'id');
        $this->assertSame(10, $tasks[5001]['rewards']['dark_matter']);
        $this->assertSame(20, $overview['chapters'][4001]['rewards']['dark_matter']);
    }

    public function testClaimingResourceTaskAddsResourcesToCurrentPlanet(): void
    {
        $this->planetSetObjectLevel('metal_mine', 1);
        $this->planetService->reloadPlanet();
        $initialMetal = $this->planetService->metal()->get();

        $claim = $this->postJson(route('directives.collect-task'), ['taskId' => 5002]);
        $claim->assertStatus(200);
        $claim->assertJson(['success' => true]);

        $this->planetService->reloadPlanet();
        $this->assertGreaterThanOrEqual($initialMetal + 50, $this->planetService->metal()->get());
    }

    public function testClaimingUnfinishedTaskOrChapterFails(): void
    {
        $taskRes = $this->postJson(route('directives.collect-task'), ['taskId' => 5002]);
        $taskRes->assertStatus(400);
        $taskRes->assertJson(['success' => false]);

        $chapterRes = $this->postJson(route('directives.collect-chapter'), ['chapterId' => 4006]);
        $chapterRes->assertStatus(400);
        $chapterRes->assertJson(['success' => false]);
    }

    public function testClaimingChapterViCollectsUnclaimedTasksAndBonusAtomically(): void
    {
        $user = User::findOrFail($this->currentUserId);
        $user->character_class = CharacterClass::COLLECTOR->value;
        $user->save();

        // Retroactively satisfy recycler ownership and merchant call via DB transaction.
        $this->planetService->addUnit('recycler', 1);
        DirectiveService::recordEvent($this->currentUserId, 'debris_recycled');
        DarkMatterTransaction::create([
            'user_id' => $this->currentUserId,
            'amount' => -35,
            'type' => 'merchant_call',
            'description' => 'Called metal merchant',
            'balance_after' => $user->dark_matter,
            'created_at' => now(),
        ]);

        $this->planetService->reloadPlanet();
        $initialMetal = $this->planetService->metal()->get();
        $initialCrystal = $this->planetService->crystal()->get();
        $initialDeuterium = $this->planetService->deuterium()->get();
        $initialDm = $user->dark_matter;

        $res = $this->postJson(route('directives.collect-chapter'), ['chapterId' => 4006]);
        $res->assertStatus(200);
        $res->assertJson([
            'success' => true,
            'unclaimedRewards' => 0,
            'totalUnclaimedRewards' => 0,
        ]);

        // Task totals + chapter VI bonus:
        // Metal: 5000 + 10000 + 2500 + 5000 = 22500
        // Crystal: 2500 + 5000 + 1000 + 2500 = 11000
        // Deuterium: 1000 + 500 + 1500 = 3000
        // DM: 25 (task 5070) + 30 (chapter bonus) = 55
        $this->planetService->reloadPlanet();
        $this->assertGreaterThanOrEqual($initialMetal + 22500, $this->planetService->metal()->get());
        $this->assertGreaterThanOrEqual($initialCrystal + 11000, $this->planetService->crystal()->get());
        $this->assertGreaterThanOrEqual($initialDeuterium + 3000, $this->planetService->deuterium()->get());

        $user->refresh();
        $this->assertSame($initialDm + 55, $user->dark_matter);

        $this->assertSame(
            5,
            UserDirectiveClaim::where('user_id', $this->currentUserId)->count()
        );

        // Chapter double claim must fail.
        $dup = $this->postJson(route('directives.collect-chapter'), ['chapterId' => 4006]);
        $dup->assertStatus(400);
        $dup->assertJson(['success' => false]);
    }

    public function testColonyRewardGrantsColonyShip(): void
    {
        $player = resolve(PlayerServiceFactory::class)->make($this->currentUserId, true);
        $planetFactory = resolve(PlanetServiceFactory::class);
        $planetFactory->createAdditionalPlanetForPlayer($player, new Coordinate(1, 400, 7));

        $this->planetService->reloadPlanet();
        $beforeShips = $this->planetService->getObjectAmount('colony_ship');

        $res = $this->postJson(route('directives.collect-task'), ['taskId' => 5038]);
        $res->assertStatus(200);
        $res->assertJson(['success' => true]);

        $this->planetService->reloadPlanet();
        $this->assertSame($beforeShips + 1, $this->planetService->getObjectAmount('colony_ship'));
    }

    public function testRetroactiveStateAndActionEventsCompleteTasks(): void
    {
        // Techtree Small Cargo (object_id 202)
        $this->get('/ajax/techtree?object_id=202&tab=1')->assertStatus(200);

        // Resource settings 90% then 100% (stored as 0..10 in OGameX)
        $this->planetSetObjectLevel('metal_mine', 1);
        $this->post(route('resources.settingsUpdate'), ['last1' => 9])->assertRedirect();
        $this->post(route('resources.settingsUpdate'), ['last1' => 10])->assertRedirect();

        // Rename home planet (same name must not count before actual rename)
        $this->postJson(route('planetabandon.rename'), ['newPlanetName' => 'Homeworld'])->assertStatus(200);
        $playerBefore = resolve(PlayerServiceFactory::class)->make($this->currentUserId, true);
        $overviewBefore = resolve(DirectiveService::class)->getOverview($playerBefore, 4002);
        $tasksBefore = array_column($overviewBefore['chapters'][4002]['tasks'], null, 'id');
        $this->assertSame('none', $tasksBefore[5022]['state']);

        $this->postJson(route('planetabandon.rename'), ['newPlanetName' => 'NewTerra'])->assertStatus(200);

        // Buddy request & alliance & produced unit persistence
        $otherUser = User::factory()->create();
        resolve(BuddyService::class)->sendRequest($this->currentUserId, $otherUser->id);
        resolve(AllianceService::class)->createAlliance($this->currentUserId, 'DR' . substr(md5((string) $this->currentUserId), 0, 5), 'Directive Test ' . $this->currentUserId);
        DirectiveService::recordUnitProduced($this->currentUserId, 'small_cargo', 1);

        // Fusion reactor demolished keeps both 5025 and 5026 completed even at level 0
        DirectiveService::recordEvent($this->currentUserId, 'building_demolished_fusion_plant');

        // Merchant call via MerchantService + event
        $user = User::findOrFail($this->currentUserId);
        $user->dark_matter = 1000;
        $user->save();
        $merchantCall = MerchantService::callMerchant(resolve(PlayerServiceFactory::class)->make($this->currentUserId, true), 'metal');
        $this->assertTrue($merchantCall['success']);

        $player = resolve(PlayerServiceFactory::class)->make($this->currentUserId, true);
        $overview = resolve(DirectiveService::class)->getOverview($player, 4001);

        $ch1 = array_column($overview['chapters'][4001]['tasks'], null, 'id');
        $ch2 = array_column($overview['chapters'][4002]['tasks'], null, 'id');
        $ch3 = array_column($overview['chapters'][4003]['tasks'], null, 'id');
        $ch6 = array_column($overview['chapters'][4006]['tasks'], null, 'id');

        $this->assertSame('completed', $ch1[5005]['state']);
        $this->assertSame('completed', $ch1[5007]['state']);
        $this->assertSame('completed', $ch2[5014]['state']);
        $this->assertSame('completed', $ch2[5020]['state']);
        $this->assertSame('completed', $ch2[5021]['state']);
        $this->assertSame('completed', $ch2[5022]['state']);
        $this->assertSame('completed', $ch2[5023]['state']);
        $this->assertSame('completed', $ch3[5025]['state']);
        $this->assertSame('completed', $ch3[5026]['state']);
        $this->assertSame('completed', $ch6[5070]['state']);
    }
}
