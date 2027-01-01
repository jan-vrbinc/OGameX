<?php

namespace OGame\GameMessages;

use OGame\GameMessages\Abstracts\GameMessage;

class AuctionOutbid extends GameMessage
{
    protected function initialize(): void
    {
        $this->key = 'auction_outbid';
        $this->params = ['item_name', 'bid_amount'];
        $this->tab = 'economy';
        $this->subtab = 'economy';
    }
}
