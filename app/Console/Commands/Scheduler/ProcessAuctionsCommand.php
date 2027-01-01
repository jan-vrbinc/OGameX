<?php

namespace OGame\Console\Commands\Scheduler;

use Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use OGame\Services\AuctionService;

#[Description('Settle finished auctions and open the current hourly auction slot')]
#[Signature('ogamex:process-auctions')]
class ProcessAuctionsCommand extends Command
{
    public function __construct(
        private AuctionService $auctionService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        try {
            $result = $this->auctionService->settleAndEnsureCurrentAuction();
            if ($result['settled'] > 0 || $result['created']) {
                $this->info("Settled {$result['settled']} auction(s); created new slot: " . ($result['created'] ? 'yes' : 'no') . '.');
            }

            return Command::SUCCESS;
        } catch (Exception $e) {
            $this->error('Failed to process auctions: ' . $e->getMessage());

            return Command::FAILURE;
        }
    }
}
