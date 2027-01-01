<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use OGame\Models\Auction;
use OGame\Models\Message;
use OGame\Models\Planet;
use OGame\Models\User;
use OGame\Models\UserItem;
use OGame\Services\AuctionService;
use OGame\Services\MerchantItemPoolService;
use Tests\IsolatedAccountTestCase;

/**
 * Feature tests for /merchant/auctioneer scheduling, bidding, obfuscation, and settlement.
 */
class MerchantAuctioneerTest extends IsolatedAccountTestCase
{
    protected function tearDown(): void
    {
        Date::setTestNow();
        parent::tearDown();
    }

    public function testAuctionWindowEndsBetween45And59AndHidesExactEndTimestamp(): void
    {
        Date::setTestNow(Date::create(2027, 1, 2, 12, 10, 0, MerchantItemPoolService::TIMEZONE));

        $response = $this->getJson('/merchant/auctioneer/state');
        $response->assertStatus(200);
        $response->assertJsonPath('isRunning', true);
        $response->assertJsonMissingPath('ends_at');
        $response->assertJsonMissingPath('endsAt');

        $auction = Auction::firstOrFail();
        $endLocal = Date::createFromTimestamp($auction->ends_at)->setTimezone(MerchantItemPoolService::TIMEZONE);
        $this->assertGreaterThanOrEqual(45, $endLocal->minute);
        $this->assertLessThanOrEqual(59, $endLocal->minute);
    }

    public function testOvernightHoursPauseAuctionUntilSixAm(): void
    {
        Date::setTestNow(Date::create(2027, 1, 2, 3, 15, 0, MerchantItemPoolService::TIMEZONE));

        $response = $this->getJson('/merchant/auctioneer/state');
        $response->assertStatus(200);
        $response->assertJsonPath('isRunning', false);
        $this->assertSame(0, Auction::where('status', Auction::STATUS_ACTIVE)->count());

        $service = app(AuctionService::class);
        $nextStart = $service->getNextAuctionStartTimestamp((int) Date::now()->timestamp);
        $nextLocal = Date::createFromTimestamp($nextStart)->setTimezone(MerchantItemPoolService::TIMEZONE);
        $this->assertSame(6, $nextLocal->hour);
        $this->assertSame(0, $nextLocal->minute);
    }

    public function testBiddingSelfRaiseOutbidDeficitAndSettlementMessages(): void
    {
        Date::setTestNow(Date::create(2027, 1, 2, 14, 10, 0, MerchantItemPoolService::TIMEZONE));

        $user1 = User::findOrFail($this->currentUserId);
        $planet1 = Planet::where('user_id', $user1->id)->firstOrFail();
        $planet1->metal = 50000;
        $planet1->crystal = 50000;
        $planet1->deuterium = 50000;
        $planet1->save();

        // First bid: 1000 Metal-eq via 500 Crystal (750) + 100 Deuterium (300) = 1050.
        $bid1 = $this->postJson('/merchant/auctioneer/bid', [
            'planets' => [
                $planet1->id => ['metal' => 0, 'crystal' => 500, 'deuterium' => 100],
            ],
        ]);
        $bid1->assertStatus(200);
        $bid1->assertJsonPath('error', false);
        $bid1->assertJsonPath('state.currentSum', 1050);
        $bid1->assertJsonPath('state.playerBid', 1050);

        // Self-raise below +1000 increment is rejected.
        $badRaise = $this->postJson('/merchant/auctioneer/bid', [
            'planets' => [
                $planet1->id => ['metal' => 500, 'crystal' => 0, 'deuterium' => 0],
            ],
        ]);
        $badRaise->assertStatus(422);

        // Self-raise by exactly +1000 Metal-eq succeeds.
        $goodRaise = $this->postJson('/merchant/auctioneer/bid', [
            'planets' => [
                $planet1->id => ['metal' => 1000, 'crystal' => 0, 'deuterium' => 0],
            ],
        ]);
        $goodRaise->assertStatus(200);
        $goodRaise->assertJsonPath('state.currentSum', 2050);

        // Second player outbids with 3050 Metal-eq -> user1 receives outbid message.
        $user2 = User::factory()->create();
        $planet2 = Planet::where('user_id', $user2->id)->first();
        if ($planet2 === null) {
            $planet2 = $planet1->replicate();
            $planet2->user_id = $user2->id;
            $planet2->system = $planet1->system + 1;
            $planet2->save();
        }
        $planet2->metal = 20000;
        $planet2->save();

        $this->actingAs($user2);
        $bid2 = $this->postJson('/merchant/auctioneer/bid', [
            'planets' => [
                $planet2->id => ['metal' => 3050, 'crystal' => 0, 'deuterium' => 0],
            ],
        ]);
        $bid2->assertStatus(200);
        $this->assertTrue(Message::where('user_id', $user1->id)->where('key', 'auction_outbid')->exists());

        // Settle auction after ends_at -> user2 wins item + AuctionWon message.
        $auction = Auction::firstOrFail();
        Date::setTestNow(Date::createFromTimestamp($auction->ends_at + 5));

        app(AuctionService::class)->settleAndEnsureCurrentAuction();
        $auction->refresh();
        $this->assertSame(Auction::STATUS_FINISHED, $auction->status);
        $this->assertSame($user2->id, $auction->winner_user_id);
        $this->assertSame(1, (int) UserItem::where('user_id', $user2->id)->where('item_ref', $auction->item_ref)->value('amount'));
        $this->assertTrue(Message::where('user_id', $user2->id)->where('key', 'auction_won')->exists());
    }

    public function testVacationModeBlocksBidding(): void
    {
        Date::setTestNow(Date::create(2027, 1, 2, 15, 5, 0, MerchantItemPoolService::TIMEZONE));

        $user = User::findOrFail($this->currentUserId);
        $user->vacation_mode = true;
        $user->save();

        $planet = Planet::where('user_id', $user->id)->firstOrFail();
        $planet->metal = 20000;
        $planet->save();

        $response = $this->postJson('/merchant/auctioneer/bid', [
            'planets' => [
                $planet->id => ['metal' => 2000, 'crystal' => 0, 'deuterium' => 0],
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('error', true);
    }

    public function testAuctioneerSupportsFullPagePartialAndMerchantFragmentModes(): void
    {
        Date::setTestNow(Date::create(2027, 1, 2, 12, 10, 0, MerchantItemPoolService::TIMEZONE));

        $full = $this->get('/merchant/auctioneer');
        $full->assertStatus(200);
        $full->assertSee('id="div_traderAuctioneer"', false);
        $full->assertSee('height: 250px;', false);

        $fragment = $this->withHeaders(['X-OGameX-Merchant-Fragment' => '1'])
            ->getJson('/merchant/auctioneer');
        $fragment->assertStatus(200);
        $fragment->assertJsonPath('section', 'auctioneer');
        $fragment->assertJsonPath('bgPosition', '-546px 0px');
        $fragment->assertJsonPath('backSide', 'left');
        $this->assertStringContainsString('id="div_traderAuctioneer"', (string) $fragment->json('html'));
        $this->assertStringNotContainsString('ends_at', (string) $fragment->json('html'));

        $partial = $this->withHeaders(['X-OGameX-Partial' => '1'])
            ->getJson('/merchant/auctioneer');
        $partial->assertStatus(200);
        $this->assertStringContainsString('id="traderOverview"', (string) $partial->json('html'));
    }
}
