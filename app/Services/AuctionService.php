<?php

namespace OGame\Services;

use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OGame\GameMessages\AuctionOutbid;
use OGame\GameMessages\AuctionWon;
use OGame\Models\Auction;
use OGame\Models\AuctionBid;
use OGame\Models\Planet;
use OGame\Models\User;
use RuntimeException;

/**
 * Manages shared multiplayer hourly auctions (06:00–23:00 Europe/Ljubljana,
 * ending randomly between :45:00 and :59:59) with obfuscated end timers,
 * non-refundable multi-planet resource bids, settlement, and notifications.
 */
class AuctionService
{
    public const FIRST_HOUR = 6;
    public const LAST_HOUR = 23;
    public const END_MINUTE_MIN = 45;
    public const END_MINUTE_MAX = 59;
    public const MIN_INCREMENT = 1000;
    public const HISTORY_LIMIT = 20;

    public function __construct(
        private MerchantItemPoolService $poolService,
        private ShopItemService $shopItemService,
    ) {
    }

    /**
     * Settle any expired active auctions and ensure the current hourly slot exists
     * when inside the 06:00–23:00 Europe/Ljubljana operating window.
     *
     * @return array{settled: int, created: bool}
     */
    public function settleAndEnsureCurrentAuction(): array
    {
        $now = (int) Date::now()->timestamp;
        $settled = 0;

        $overdueIds = Auction::where('status', Auction::STATUS_ACTIVE)
            ->where('ends_at', '<=', $now)
            ->orderBy('ends_at', 'asc')
            ->pluck('id')
            ->all();

        foreach ($overdueIds as $auctionId) {
            if ($this->settleAuctionById((int) $auctionId, $now)) {
                $settled++;
            }
        }

        $created = $this->ensureCurrentHourSlot($now);

        return [
            'settled' => $settled,
            'created' => $created,
        ];
    }

    /**
     * Return the current active auction, or the most recently finished auction if between slots.
     */
    public function getCurrentDisplayAuction(): Auction|null
    {
        $active = Auction::where('status', Auction::STATUS_ACTIVE)
            ->orderByDesc('starts_at')
            ->first();

        if ($active !== null) {
            return $active;
        }

        return Auction::where('status', Auction::STATUS_FINISHED)
            ->orderByDesc('starts_at')
            ->first();
    }

    /**
     * Return coarse obfuscated remaining time text without exposing the exact ends_at timestamp.
     */
    public function getObfuscatedTimeLabel(int $remainingSeconds): string
    {
        if ($remainingSeconds <= 300) {
            return '< 5m';
        }

        $minutes = (int) (ceil($remainingSeconds / 300) * 5);

        return 'approx. ' . $minutes . 'm';
    }

    /**
     * Return the next scheduled auction start timestamp (top of hour in 06:00–23:00 Europe/Ljubljana).
     */
    public function getNextAuctionStartTimestamp(int $now): int
    {
        $local = Date::createFromTimestamp($now)->setTimezone(MerchantItemPoolService::TIMEZONE);

        if ($local->hour < self::FIRST_HOUR) {
            return (int) $local->copy()->startOfDay()->setHour(self::FIRST_HOUR)->timestamp;
        }

        if ($local->hour >= self::LAST_HOUR) {
            return (int) $local->copy()->addDay()->startOfDay()->setHour(self::FIRST_HOUR)->timestamp;
        }

        return (int) $local->copy()->startOfHour()->addHour()->timestamp;
    }

    /**
     * Build public client state for the Auctioneer page and AJAX polling endpoint.
     * Exact ends_at timestamps are never included while an auction is active.
     *
     * @return array<string, mixed>
     */
    public function getStatePayload(PlayerService $player, bool $includePlanets = true): array
    {
        $this->settleAndEnsureCurrentAuction();

        $now = (int) Date::now()->timestamp;
        $user = $player->getUser();
        $auction = $this->getCurrentDisplayAuction();

        $isRunning = $auction !== null && $auction->status === Auction::STATUS_ACTIVE && $auction->ends_at > $now;
        $playerBid = 0;

        if ($auction !== null) {
            $playerBid = (int) (AuctionBid::where('auction_id', $auction->id)
                ->where('user_id', $user->id)
                ->value('total_metal_eq') ?? 0);
        }

        $currentSum = $auction !== null ? (int) $auction->current_sum : 0;
        $bidsCount = $auction !== null ? (int) $auction->bids_count : 0;
        $minNextBid = $isRunning ? ($currentSum === 0 ? self::MIN_INCREMENT : $currentSum + self::MIN_INCREMENT) : 0;
        $deficit = $isRunning ? max(0, $minNextBid - $playerBid) : 0;

        $highestBidder = null;
        if ($auction !== null && $auction->highest_bidder_id !== null) {
            $bidder = User::find($auction->highest_bidder_id);
            if ($bidder !== null) {
                $highestBidder = $this->buildPlayerLinkPayload($bidder);
            }
        }

        $item = null;
        if ($auction !== null) {
            $item = $this->shopItemService->buildMerchantItemSummary($auction->item_ref, $user);
        }

        $nextAuctionSeconds = $isRunning ? 0 : max(0, $this->getNextAuctionStartTimestamp($now) - $now);
        $timeLabel = $isRunning ? $this->getObfuscatedTimeLabel($auction->ends_at - $now) : null;
        $infoHtml = $isRunning
            ? __('t_merchant.auction_time_remaining', ['time' => e($timeLabel ?? '')])
            : __('t_merchant.next_auction_in') . '<br><span class="nextAuction">' . $this->formatCountdown($nextAuctionSeconds) . '</span>';

        $payload = [
            'auctionId' => $auction?->id,
            'isRunning' => $isRunning,
            'headerLabel' => $isRunning ? __('t_merchant.auction_running') : __('t_merchant.auction_finished'),
            'infoHtml' => $infoHtml,
            'timeLabel' => $timeLabel,
            'nextAuctionSeconds' => $nextAuctionSeconds,
            'item' => $item,
            'currentSum' => $currentSum,
            'bidsCount' => $bidsCount,
            'highestBidder' => $highestBidder,
            'playerBid' => $playerBid,
            'minNextBid' => $minNextBid,
            'deficit' => $deficit,
            'isOverbid' => $isRunning && $playerBid > 0 && $playerBid < $currentSum,
            'isVacationMode' => (bool) $user->vacation_mode,
            'history' => $this->buildHistoryPayload(),
            'multipliers' => MerchantItemPoolService::MULTIPLIERS,
        ];

        if ($includePlanets) {
            $payload['planetResources'] = $this->poolService->buildPlanetsPayload($player);
        }

        return $payload;
    }

    /**
     * Place a non-refundable multi-planet resource bid on the current active auction.
     *
     * @param array<int|string, mixed> $rawPlanets
     * @return array<string, mixed>
     */
    public function placeBid(PlayerService $player, array $rawPlanets): array
    {
        $this->settleAndEnsureCurrentAuction();

        $user = $player->getUser();
        if ($user->vacation_mode) {
            return [
                'error' => true,
                'message' => __('t_merchant.error.vacation_mode_blocked'),
                'state' => $this->getStatePayload($player),
            ];
        }

        try {
            $allocations = $this->poolService->parseAllocations($rawPlanets);
        } catch (InvalidArgumentException $e) {
            return [
                'error' => true,
                'message' => $e->getMessage(),
                'state' => $this->getStatePayload($player),
            ];
        }

        $addedMetalEq = $this->poolService->sumAllocationsMetalEquivalent($allocations);
        if ($addedMetalEq <= 0) {
            return [
                'error' => true,
                'message' => __('t_merchant.error.auction.invalid_bid_amount'),
                'state' => $this->getStatePayload($player),
            ];
        }

        $now = (int) Date::now()->timestamp;
        $previousLeaderId = null;
        $auctionItemRef = null;
        $newTotalBid = 0;

        try {
            DB::transaction(function () use (
                $user,
                $allocations,
                $addedMetalEq,
                $now,
                &$previousLeaderId,
                &$auctionItemRef,
                &$newTotalBid,
            ): void {
                $auction = Auction::where('status', Auction::STATUS_ACTIVE)
                    ->orderByDesc('starts_at')
                    ->lockForUpdate()
                    ->first();

                if ($auction === null || $auction->ends_at <= $now) {
                    throw new RuntimeException(__('t_merchant.error.auction.ended'));
                }

                $existingBid = AuctionBid::where('auction_id', $auction->id)
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                $existingTotal = $existingBid !== null ? (int) $existingBid->total_metal_eq : 0;
                $minRequired = $auction->current_sum === 0
                    ? self::MIN_INCREMENT
                    : ((int) $auction->current_sum + self::MIN_INCREMENT);
                $newTotalBid = $existingTotal + $addedMetalEq;

                if ($newTotalBid < $minRequired) {
                    $needed = max(0, $minRequired - $existingTotal);
                    throw new RuntimeException(__('t_merchant.error.auction.bid_too_low', [
                        'amount' => number_format($needed),
                    ]));
                }

                $this->poolService->deductResourcesFromPlanets($user, $allocations);

                if ($existingBid === null) {
                    AuctionBid::create([
                        'auction_id' => $auction->id,
                        'user_id' => $user->id,
                        'total_metal_eq' => $newTotalBid,
                    ]);
                } else {
                    $existingBid->total_metal_eq = $newTotalBid;
                    $existingBid->save();
                }

                $previousLeaderId = $auction->highest_bidder_id;
                $auctionItemRef = $auction->item_ref;

                $auction->current_sum = $newTotalBid;
                $auction->bids_count = (int) $auction->bids_count + 1;
                $auction->highest_bidder_id = $user->id;
                $auction->save();
            });
        } catch (Exception $e) {
            return [
                'error' => true,
                'message' => $e->getMessage(),
                'state' => $this->getStatePayload($player),
            ];
        }

        if ($previousLeaderId !== null && $previousLeaderId !== (int) $user->id && $auctionItemRef !== null) {
            $this->sendAuctionMessage($previousLeaderId, AuctionOutbid::class, $auctionItemRef, $newTotalBid);
        }

        $player->load($user->id);

        return [
            'error' => false,
            'message' => __('t_merchant.success.bid_placed'),
            'state' => $this->getStatePayload($player),
        ];
    }

    /**
     * Format seconds as HH:MM:SS or MMm SSs for the inter-auction countdown.
     */
    public function formatCountdown(int $seconds): string
    {
        $remaining = max(0, $seconds);
        $hours = intdiv($remaining, 3600);
        $minutes = intdiv($remaining % 3600, 60);
        $secs = $remaining % 60;

        if ($hours > 0) {
            return sprintf('%dh %02dm %02ds', $hours, $minutes, $secs);
        }

        return sprintf('%dm %02ds', $minutes, $secs);
    }

    /**
     * Settle one expired active auction atomically and grant the won item to the winner.
     */
    private function settleAuctionById(int $auctionId, int $now): bool
    {
        $winnerUserId = null;
        $itemRef = null;
        $winningBid = 0;

        $didSettle = DB::transaction(function () use (
            $auctionId,
            $now,
            &$winnerUserId,
            &$itemRef,
            &$winningBid,
        ): bool {
            $auction = Auction::where('id', $auctionId)
                ->where('status', Auction::STATUS_ACTIVE)
                ->where('ends_at', '<=', $now)
                ->lockForUpdate()
                ->first();

            if ($auction === null) {
                return false;
            }

            $auction->status = Auction::STATUS_FINISHED;
            $auction->settled_at = $now;
            $auction->winner_user_id = $auction->highest_bidder_id;
            $auction->save();

            $winnerUserId = $auction->winner_user_id;
            $itemRef = $auction->item_ref;
            $winningBid = (int) $auction->current_sum;

            if ($winnerUserId !== null) {
                $lockedWinner = User::where('id', $winnerUserId)->lockForUpdate()->first();
                if ($lockedWinner !== null) {
                    $this->shopItemService->grantItemToInventory($lockedWinner, $itemRef, 1);
                } else {
                    $winnerUserId = null;
                }
            }

            return true;
        });

        if ($didSettle && $winnerUserId !== null && $itemRef !== null) {
            $this->sendAuctionMessage($winnerUserId, AuctionWon::class, $itemRef, $winningBid);
        }

        return $didSettle;
    }

    /**
     * Ensure the current hour's auction slot exists if within 06:00–23:00 Europe/Ljubljana.
     */
    private function ensureCurrentHourSlot(int $now): bool
    {
        $local = Date::createFromTimestamp($now)->setTimezone(MerchantItemPoolService::TIMEZONE);
        if ($local->hour < self::FIRST_HOUR || $local->hour > self::LAST_HOUR) {
            return false;
        }

        $slotStart = $local->copy()->startOfHour();
        $startsAt = (int) $slotStart->timestamp;

        if (Auction::where('starts_at', $startsAt)->exists()) {
            return false;
        }

        $endMinute = random_int(self::END_MINUTE_MIN, self::END_MINUTE_MAX);
        $endSecond = random_int(0, 59);
        $endsAt = (int) $slotStart->copy()->addMinutes($endMinute)->addSeconds($endSecond)->timestamp;

        // If the slot is first initialized mid-window (e.g. after deployment), avoid creating an
        // already-expired auction as long as at least 60 seconds remain in the hour.
        if ($endsAt <= $now) {
            $hourLastSecond = (int) $slotStart->copy()->addMinutes(59)->addSeconds(59)->timestamp;
            if ($hourLastSecond - $now < 60) {
                return false;
            }
            $endsAt = random_int($now + 60, $hourLastSecond);
        }

        $item = $this->poolService->pickRandomItem();

        try {
            Auction::create([
                'item_ref' => (string) $item['ref'],
                'item_rarity' => (string) $item['rarity'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => Auction::STATUS_ACTIVE,
                'current_sum' => 0,
                'bids_count' => 0,
            ]);

            return true;
        } catch (QueryException) {
            // Concurrent request or scheduler already inserted this hour's unique starts_at slot.
            return false;
        }
    }

    /**
     * Build the last 20 finished auctions formatted for the Auction History list.
     *
     * @return list<array<string, mixed>>
     */
    private function buildHistoryPayload(): array
    {
        $rows = Auction::with('winner')
            ->where('status', Auction::STATUS_FINISHED)
            ->orderByDesc('starts_at')
            ->limit(self::HISTORY_LIMIT)
            ->get();

        $history = [];
        foreach ($rows as $row) {
            $item = $this->shopItemService->buildMerchantItemSummary($row->item_ref);
            $timeSource = $row->settled_at ?? $row->ends_at;
            $timeFormatted = Date::createFromTimestamp($timeSource)
                ->setTimezone(MerchantItemPoolService::TIMEZONE)
                ->format('H:i:s');

            $history[] = [
                'id' => $row->id,
                'item' => $item,
                'sum' => (int) $row->current_sum,
                'winner' => $row->winner !== null ? $this->buildPlayerLinkPayload($row->winner) : null,
                'time' => $timeFormatted,
            ];
        }

        return $history;
    }

    /**
     * Build display payload with optional galaxy link for a bidder/winner.
     *
     * @return array{id: int, name: string, link: string|null}
     */
    private function buildPlayerLinkPayload(User $user): array
    {
        $planet = Planet::where('user_id', $user->id)
            ->where('destroyed', 0)
            ->orderBy('id', 'asc')
            ->first();
        $link = $planet !== null
            ? route('galaxy.index', ['galaxy' => $planet->galaxy, 'system' => $planet->system])
            : null;

        return [
            'id' => (int) $user->id,
            'name' => $user->username,
            'link' => $link,
        ];
    }

    /**
     * Send an AuctionWon or AuctionOutbid message to a player's Economy inbox tab.
     *
     * @param class-string<AuctionWon|AuctionOutbid> $messageClass
     */
    private function sendAuctionMessage(int $userId, string $messageClass, string $itemRef, int $bidAmount): void
    {
        $recipient = new PlayerService($userId);
        $messageService = new MessageService($recipient);
        $itemSummary = $this->shopItemService->buildMerchantItemSummary($itemRef);

        $messageService->sendSystemMessageToPlayer($recipient, $messageClass, [
            'item_name' => $itemSummary['name'],
            'bid_amount' => number_format($bidAmount),
        ]);
    }
}
