<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Date;
use OGame\Models\ImportExportOffer;
use OGame\Models\Planet;
use OGame\Models\User;
use OGame\Models\UserItem;
use OGame\Services\MerchantItemPoolService;
use OGame\Services\SettingsService;
use Tests\IsolatedAccountTestCase;

/**
 * Feature tests for /merchant/import-export daily offers, score scaling, +1 tier DM reroll, and claiming.
 */
class MerchantImportExportTest extends IsolatedAccountTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $settings = app(SettingsService::class);
        $settings->set('dark_matter_price_multiplier', '1.0');
    }

    protected function tearDown(): void
    {
        Date::setTestNow();
        parent::tearDown();
    }

    public function testUnpurchasedOfferHidesItemAndPurchasesUpgradeRerollAndClaims(): void
    {
        Date::setTestNow(Date::create(2027, 1, 2, 12, 0, 0, MerchantItemPoolService::TIMEZONE));

        $user = User::findOrFail($this->currentUserId);
        $user->dark_matter = 10000;
        $user->save();

        $planet = Planet::where('user_id', $user->id)->firstOrFail();
        $planet->metal = 1000000;
        $planet->save();

        // Visiting page creates today's offer without exposing item_ref before purchase.
        $page = $this->get('/merchant/import-export');
        $page->assertStatus(200);

        $offer = ImportExportOffer::where('user_id', $user->id)->firstOrFail();
        $page->assertDontSee($offer->item_ref, false);

        // Force Bronze so we can test Bronze -> Silver -> Gold -> Platinum cap deterministically.
        $bronzeItem = app(MerchantItemPoolService::class)->pickRandomItem('common');
        $offer->rarity = 'common';
        $offer->item_ref = (string) $bronzeItem['ref'];
        $offer->price_metal_eq = 5000;
        $offer->save();

        // Purchase container.
        $buy = $this->postJson('/merchant/import-export/trade', [
            'planets' => [
                $planet->id => ['metal' => 5000, 'crystal' => 0, 'deuterium' => 0],
            ],
        ]);
        $buy->assertStatus(200);
        $buy->assertJsonPath('state.status', ImportExportOffer::STATUS_PURCHASED);
        $buy->assertJsonPath('state.rarity', 'common');

        // First reroll: Bronze stays Bronze or upgrades to Silver (-500 DM) with a different item.
        $initialRef = $offer->item_ref;
        $reroll1 = $this->postJson('/merchant/import-export/bargain');
        $reroll1->assertStatus(200);
        $this->assertContains($reroll1->json('state.rarity'), ['common', 'uncommon']);
        $this->assertNotSame($initialRef, $reroll1->json('state.item.ref'));
        $reroll1->assertJsonPath('state.bargainsLeft', 1);
        $dmAfter1 = (int) $user->fresh()->dark_matter;
        $this->assertSame(9500, $dmAfter1);

        // Second reroll charges based on the current tier (500 if Bronze, 1500 if Silver) and ends at same or +1 tier.
        $tierBefore2 = (string) $reroll1->json('state.rarity');
        $expectedCost2 = $tierBefore2 === 'common' ? 500 : 1500;
        $allowedAfter2 = $tierBefore2 === 'common' ? ['common', 'uncommon'] : ['uncommon', 'rare'];
        $reroll2 = $this->postJson('/merchant/import-export/bargain');
        $reroll2->assertStatus(200);
        $this->assertContains($reroll2->json('state.rarity'), $allowedAfter2);
        $reroll2->assertJsonPath('state.bargainsLeft', 0);
        $reroll2->assertJsonPath('state.canBargain', false);
        $this->assertSame($dmAfter1 - $expectedCost2, (int) $user->fresh()->dark_matter);

        // Third reroll rejected (max 2).
        $reroll3 = $this->postJson('/merchant/import-export/bargain');
        $reroll3->assertStatus(422);

        // Take item adds to inventory and locks today's offer.
        $take = $this->postJson('/merchant/import-export/take');
        $take->assertStatus(200);
        $take->assertJsonPath('state.status', ImportExportOffer::STATUS_CLAIMED);

        $offer->refresh();
        $this->assertSame(1, (int) UserItem::where('user_id', $user->id)->where('item_ref', $offer->item_ref)->value('amount'));
    }

    public function testPlatinumTierDisablesRerollAndAutoClaimsPriorDayOffer(): void
    {
        Date::setTestNow(Date::create(2027, 1, 2, 12, 0, 0, MerchantItemPoolService::TIMEZONE));

        $user = User::findOrFail($this->currentUserId);
        $user->dark_matter = 10000;
        $user->save();

        $epicItem = app(MerchantItemPoolService::class)->pickRandomItem('epic');
        ImportExportOffer::create([
            'user_id' => $user->id,
            'offer_date' => '2027-01-02',
            'rarity' => 'epic',
            'item_ref' => (string) $epicItem['ref'],
            'price_metal_eq' => 50000,
            'bargains_used' => 0,
            'status' => ImportExportOffer::STATUS_PURCHASED,
            'purchased_at' => (int) Date::now()->timestamp,
        ]);

        // Platinum reroll must be rejected.
        $reroll = $this->postJson('/merchant/import-export/bargain');
        $reroll->assertStatus(422);

        // Advance to next day -> visiting page auto-claims prior day's purchased Platinum item.
        Date::setTestNow(Date::create(2027, 1, 3, 0, 5, 0, MerchantItemPoolService::TIMEZONE));
        $this->get('/merchant/import-export')->assertStatus(200);

        $this->assertSame(1, (int) UserItem::where('user_id', $user->id)->where('item_ref', $epicItem['ref'])->value('amount'));
    }

    public function testImportExportFragmentHidesItemRefPrePurchase(): void
    {
        Date::setTestNow(Date::create(2027, 1, 2, 12, 0, 0, MerchantItemPoolService::TIMEZONE));

        $user = User::findOrFail($this->currentUserId);
        $fragment = $this->withHeaders(['X-OGameX-Merchant-Fragment' => '1'])
            ->getJson('/merchant/import-export');
        $fragment->assertStatus(200);
        $fragment->assertJsonPath('section', 'import-export');
        $fragment->assertJsonPath('bgPosition', '-546px -220px');
        $fragment->assertJsonPath('backSide', 'left');

        $offer = ImportExportOffer::where('user_id', $user->id)->firstOrFail();
        $this->assertStringNotContainsString($offer->item_ref, (string) $fragment->json('html'));
    }
}
