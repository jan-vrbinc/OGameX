@extends('ingame.layouts.main')

@section('content')
@php
    $currentPlanetId = (string) ($currentPlanetId ?? ($state['planetResources'] !== [] ? array_key_first($state['planetResources']) : ''));
    $item = $state['item'];
    $history = $state['history'] ?? [];
@endphp

<style>
    #traderOverview #div_traderAuctioneer .left_content .auction_info {
        text-align: left;
        font-size: 15px;
        line-height: 15px;
        color: #848484;
        height: auto;
        min-height: 45px;
        padding: 0 5px 15px;
    }
    #traderOverview #div_traderAuctioneer .left_content .auction_info b {
        color: #848484;
        font-weight: bold;
    }
    #traderOverview #div_traderAuctioneer .right_content {
        min-height: 360px;
        padding-bottom: 58px;
    }
    #traderOverview #div_traderAuctioneer .auction_detail {
        font-size: 12px;
        font-weight: 400;
        color: #848484;
        line-height: 17px;
    }
    #traderOverview #div_traderAuctioneer .detail_value {
        font-size: 12px;
        font-weight: 400;
        color: #fff;
        line-height: 12px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    #traderOverview #div_traderAuctioneer .left_content {
        padding-bottom: 12px;
    }
    #traderOverview #div_traderAuctioneer .detail_value a {
        color: #fff;
        font-weight: 400;
        text-decoration: none;
    }
    #traderOverview #div_traderAuctioneer .detail_value a:hover {
        text-decoration: underline;
    }
    #traderOverview #div_traderAuctioneer .auction_history .history_header {
        line-height: 32px;
        height: 32px;
    }
    #traderOverview #div_traderAuctioneer .auction_history .history_header h2 {
        margin: 0;
        line-height: 32px;
    }
    #traderOverview #div_traderAuctioneer .auction_history .detail.player a {
        color: #848484;
        text-decoration: underline;
    }
    #traderOverview #div_traderAuctioneer .auction_history .more {
        color: #6f9fc8;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        padding: 4px 0;
    }
    #traderOverview #div_traderAuctioneer .noAuctionOverlay {
        top: 0;
        left: 0;
    }
    #traderOverview #div_traderAuctioneer .right_box .overbid_text {
        bottom: 10px;
        width: 220px;
        font-size: 11px;
    }
    #traderOverview #div_traderAuctioneer .right_box .pay {
        bottom: 8px;
    }
    #traderOverview #div_traderAuctioneer .table_ressources_sum {
        bottom: 58px;
    }
    #traderOverview #div_traderAuctioneer .table_ressources {
        margin-top: 44px;
    }
    #traderOverview #div_traderAuctioneer .right_box .right_content .selectWrapper {
        top: 8px;
    }
    #traderOverview #div_traderAuctioneer .vacation_hint {
        color: #d43635;
        text-align: center;
        font-size: 11px;
        padding: 4px 12px 0;
    }
</style>

<div id="eventboxContent" style="display: none">
    <img height="16" width="16" src="/img/icons/3f9884806436537bdec305aa26fc60.gif">
</div>

<div id="traderOverviewcomponent" class="maincontent">
    <div id="traderOverview">
        <div id="inhalt">
            <div id="planet" style="background-position: -546px 0px; height: 250px;" class="detail">
                <div id="detail" class="detail_screen small">
                    <div id="techDetailLoading"></div>
                </div>
                <div id="loadingOverlay" style="display: none;">
                    <img src="/img/icons/4161a64a933a5345d00cb9fdaa25c7.gif" alt="load...">
                </div>
                <div id="header_text" style="display: block;">
                    <h2>{{ __('t_merchant.auctioneer') }}</h2>
                    <a class="back_to_overview js_backToOverview tooltip js_hideTipOnMobile left" href="{{ route('merchant.index') }}" title="{{ __('t_merchant.back') }}" style="display: inline;"></a>
                    <a class="small_back_to_overview js_backToOverview tooltip js_hideTipOnMobile" href="{{ route('merchant.index') }}" title="{{ __('t_merchant.back') }}"></a>
                </div>
            </div>
            <div class="c-left c-small"></div>
            <div class="c-right c-small"></div>

            <div id="div_traderAuctioneer" class="div_trader">
                <div class="header">
                    <h2>{{ __('t_merchant.auctioneer') }}</h2>
                </div>
                <div class="content">
                    <p class="stimulus clearfix">
                        <a href="javascript:void(0);" class="tooltipHTML help rules" title="{{ __('t_merchant.auctioneer_rules') }}"></a>
                        {{ __('t_merchant.auctioneer_desc') }}<br>
                        {{ __('t_merchant.auctioneer_outbid_hint') }}
                        <strong class="undermark">{{ __('t_merchant.auctioneer_no_refund') }}</strong>
                    </p>

                    <div class="left_box">
                        <div class="left_header">
                            <h2 id="js_auctionHeader">{{ $state['headerLabel'] }}</h2>
                        </div>
                        <div class="left_content">
                            <div class="overlay" id="js_auctionFlashOverlay"></div>
                            <div class="image_140px">
                                @if($item)
                                    <img id="js_auctionItemImg"
                                         src="{{ $item['imageUrl'] }}"
                                         alt="{{ $item['name'] }}"
                                         height="136" width="136" style="margin: 2px;">
                                    <a id="js_auctionItemFrame"
                                       class="detail_button tooltipHTML js_hideTipOnMobile r_{{ $item['rarity'] }}_140px"
                                       href="javascript:void(0);"
                                       title="{{ $item['tooltip'] }}">
                                        <span class="ecke">
                                            <span id="js_auctionItemAmount" class="level amount">{{ number_format($item['amount']) }}</span>
                                        </span>
                                    </a>
                                @else
                                    <div style="width:136px;height:136px;margin:2px;background:#0d1218;"></div>
                                @endif
                            </div>

                            <div class="auction_info" id="js_auctionInfo">{!! $state['infoHtml'] !!}</div>

                            <div class="auction_detail odd info_label">{{ __('t_merchant.current_bid') }}</div>
                            <div class="detail_value odd currentSum" id="js_currentSum">{{ number_format($state['currentSum']) }}</div>

                            <div class="auction_detail even info_label">{{ __('t_merchant.number_of_bids') }}</div>
                            <div class="detail_value even numberOfBids" id="js_numberOfBids">{{ number_format($state['bidsCount']) }}</div>

                            <div class="auction_detail odd info_label">{{ __('t_merchant.highest_bidder') }}</div>
                            <div class="detail_value odd currentPlayer" id="js_currentPlayer">
                                @if($state['highestBidder'])
                                    @if($state['highestBidder']['link'])
                                        <a href="{{ $state['highestBidder']['link'] }}">{{ $state['highestBidder']['name'] }}</a>
                                    @else
                                        {{ $state['highestBidder']['name'] }}
                                    @endif
                                @else
                                    -
                                @endif
                            </div>
                            <br class="clearfloat">
                        </div>
                        <div class="left_footer"></div>
                    </div>

                    <div class="right_box">
                        <div class="right_header">
                            <h2>{{ __('t_merchant.place_bid') }}</h2>
                        </div>
                        <div class="right_content">
                            <div class="noAuctionOverlay" id="js_noAuctionOverlay" style="{{ $state['isRunning'] ? 'display:none;' : '' }}"></div>

                            @if($state['isVacationMode'])
                                <div class="vacation_hint">{{ __('t_merchant.error.vacation_mode_blocked') }}</div>
                            @endif

                            @include('ingame.merchant.partials.resource-payment-panel', [
                                'panelKey' => 'Auctioneer',
                                'planets' => $state['planetResources'],
                                'preferredPlanetId' => $currentPlanetId,
                                'inputsDisabled' => !$state['isRunning'] || $state['isVacationMode'],
                            ])

                            <table class="table_ressources_sum" cellspacing="0" cellpadding="0">
                                <tbody>
                                    <tr class="even">
                                        <td class="auctionInfo tooltip" title="{{ __('t_merchant.bid_increase_tooltip') }}">{{ __('t_merchant.bid_increased_by') }}</td>
                                        <td class="auctionInfo sum js_auctioneerSum green_text"></td>
                                    </tr>
                                    <tr class="odd">
                                        <td width="48%" class="auctionInfo tooltip" title="{{ __('t_merchant.your_bid_tooltip') }}">{{ __('t_merchant.your_bid') }}</td>
                                        <td width="52%" class="auctionInfo js_alreadyBidden">{{ number_format($state['playerBid']) }}</td>
                                    </tr>
                                    <tr class="odd">
                                        <td class="auctionInfo tooltip" title="{{ __('t_merchant.min_bid_tooltip') }}">{{ __('t_merchant.min_bid') }}</td>
                                        <td class="auctionInfo js_price">{{ number_format($state['minNextBid']) }}</td>
                                    </tr>
                                    <tr class="even">
                                        <td class="auctionInfo tooltip" title="{{ __('t_merchant.deficit_tooltip') }}">{{ __('t_merchant.deficit') }}</td>
                                        <td class="auctionInfo js_deficit">{{ number_format($state['deficit']) }}</td>
                                    </tr>
                                </tbody>
                            </table>

                            <div class="overbid_text" id="js_overbidText" style="{{ $state['isOverbid'] ? '' : 'display:none;' }}">
                                {{ __('t_merchant.you_were_outbid') }}
                            </div>

                            <a href="javascript:void(0);" id="js_submitBid" class="pay disabled">{{ __('t_merchant.submit_bid') }}</a>
                        </div>
                        <div class="right_footer"></div>
                    </div>
                    <br class="clearfloat">

                    <div class="auction_history">
                        <div class="history_header">
                            <h2>{{ __('t_merchant.past_auctions') }}</h2>
                        </div>
                        <div class="history_content">
                            <ul id="js_historyList">
                                @forelse($history as $idx => $entry)
                                    <li class="{{ $idx % 2 === 0 ? 'odd' : 'even' }} {{ $idx >= 3 ? 'more_auctions_li' : '' }}">
                                        <a href="javascript:void(0);">
                                            <img height="30" width="30"
                                                 src="{{ $entry['item']['imageUrl'] }}"
                                                 alt="{{ $entry['item']['name'] }}"
                                                 title="{{ $entry['item']['tooltip'] }}"
                                                 class="item_img tooltipHTML tooltipLeft r_{{ $entry['item']['rarity'] }}">
                                        </a>
                                        <span class="detail sum">{{ number_format($entry['sum']) }}</span>
                                        <span class="detail player">
                                            @if($entry['winner'])
                                                @if($entry['winner']['link'])
                                                    <a href="{{ $entry['winner']['link'] }}">{{ $entry['winner']['name'] }}</a>
                                                @else
                                                    {{ $entry['winner']['name'] }}
                                                @endif
                                            @else
                                                {{ __('t_merchant.auction_not_sold') }}
                                            @endif
                                        </span>
                                        <span class="detail date_time">{{ $entry['time'] }}</span>
                                    </li>
                                @empty
                                    <li class="odd" style="text-align:center;line-height:33px;">{{ __('t_merchant.no_past_auctions') }}</li>
                                @endforelse
                            </ul>
                            <a href="javascript:void(0);"
                               id="js_historyMore"
                               class="more"
                               style="{{ count($history) > 3 ? '' : 'display:none;' }}">
                                [{{ __('t_merchant.show_more') }}]
                            </a>
                            <br class="clearfloat">
                        </div>
                        <div class="history_footer"></div>
                    </div>
                </div>
                <div class="footer"></div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    var state = @json($state);
    var currentPlanetId = @json($currentPlanetId);
    var multipliers = state.multipliers || { metal: 1, crystal: 1.5, deuterium: 3 };
    var historyShown = false;
    var countdownInterval = null;
    var remainingNextSeconds = state.nextAuctionSeconds || 0;
    var isSubmitting = false;
    var isPolling = false;
    var pollTimer = null;

    var locaStrings = {
        showMore: @json('[' . __('t_merchant.show_more') . ']'),
        showLess: @json('[' . __('t_merchant.show_less') . ']'),
        notSold: @json(__('t_merchant.auction_not_sold')),
        noPast: @json(__('t_merchant.no_past_auctions')),
        errorGeneric: @json(__('t_merchant.error_occurred')),
    };

    function formatNum(val) {
        return Math.max(0, Math.floor(Number(val) || 0)).toLocaleString('en-US');
    }

    function parseNum(str) {
        var cleaned = String(str || '').replace(/[^0-9]/g, '');
        return cleaned === '' ? 0 : parseInt(cleaned, 10);
    }

    function formatCountdown(secs) {
        var rem = Math.max(0, Math.floor(secs));
        var h = Math.floor(rem / 3600);
        var m = Math.floor((rem % 3600) / 60);
        var s = rem % 60;
        var pad = function(n) { return n < 10 ? '0' + n : '' + n; };
        if (h > 0) {
            return h + 'h ' + pad(m) + 'm ' + pad(s) + 's';
        }
        return m + 'm ' + pad(s) + 's';
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getOutputTotal() {
        var metal = 0, crystal = 0, deuterium = 0;
        $.each(state.planetResources || {}, function(_, p) {
            metal += parseInt(p.output.metal, 10) || 0;
            crystal += parseInt(p.output.crystal, 10) || 0;
            deuterium += parseInt(p.output.deuterium, 10) || 0;
        });
        return Math.floor(metal * multipliers.metal + crystal * multipliers.crystal + deuterium * multipliers.deuterium);
    }

    function ensurePlanetOutputs(oldPlanets, newPlanets) {
        $.each(newPlanets || {}, function(pid, p) {
            if (oldPlanets && oldPlanets[pid] && oldPlanets[pid].output) {
                p.output = {
                    metal: Math.min(p.input.metal, parseInt(oldPlanets[pid].output.metal, 10) || 0),
                    crystal: Math.min(p.input.crystal, parseInt(oldPlanets[pid].output.crystal, 10) || 0),
                    deuterium: Math.min(p.input.deuterium, parseInt(oldPlanets[pid].output.deuterium, 10) || 0),
                };
            } else {
                p.output = { metal: 0, crystal: 0, deuterium: 0 };
            }
        });
    }

    function resetOutputs() {
        $.each(state.planetResources || {}, function(_, p) {
            p.output = { metal: 0, crystal: 0, deuterium: 0 };
        });
        $('#div_traderAuctioneer .js_resInput').val('0');
    }

    function refreshSourceUI() {
        var p = state.planetResources && state.planetResources[currentPlanetId];
        if (!p) return;

        var imgHtml = '<img alt="' + escapeHtml(p.name) + '" src="' + escapeHtml(p.imageUrl) + '" width="18" height="18"> '
            + '<span class="option_source" title="' + escapeHtml(p.name) + '">' + escapeHtml(p.name) + ' [' + escapeHtml(p.coords) + ']</span>';
        $('#js_toggleLinkAuctioneer').html(imgHtml);

        $('#div_traderAuctioneer .max_planet_metal').text(formatNum(p.input.metal));
        $('#div_traderAuctioneer .max_planet_crystal').text(formatNum(p.input.crystal));
        $('#div_traderAuctioneer .max_planet_deuterium').text(formatNum(p.input.deuterium));

        $('#div_traderAuctioneer .js_resInput').each(function() {
            var res = $(this).data('resource');
            $(this).val(formatNum(p.output[res] || 0));
        });
    }

    function updateSummary() {
        var added = getOutputTotal();
        var minNext = state.isRunning ? (state.minNextBid || 0) : 0;
        var baseDeficit = state.isRunning ? Math.max(0, minNext - (state.playerBid || 0)) : 0;
        var remainingDeficit = Math.max(0, baseDeficit - added);

        $('.js_auctioneerSum').text(added > 0 ? '+ ' + formatNum(added) : '');
        $('.js_alreadyBidden').text(formatNum((state.playerBid || 0) + added));
        $('.js_price').text(formatNum(minNext));
        $('.js_deficit').text(formatNum(remainingDeficit));

        var canSubmit = state.isRunning && !state.isVacationMode && !isSubmitting && added > 0 && remainingDeficit <= 0;
        if (canSubmit) {
            $('#js_submitBid').removeClass('disabled');
        } else {
            $('#js_submitBid').addClass('disabled');
        }

        if (state.isOverbid && ((state.playerBid || 0) + added) < (state.currentSum || 0)) {
            $('#js_overbidText').show();
        } else {
            $('#js_overbidText').hide();
        }
    }

    function startCountdownIfNeeded() {
        if (countdownInterval) {
            clearInterval(countdownInterval);
            countdownInterval = null;
        }
        if (!state.isRunning && remainingNextSeconds > 0) {
            countdownInterval = setInterval(function() {
                remainingNextSeconds = Math.max(0, remainingNextSeconds - 1);
                $('#js_auctionInfo .nextAuction').text(formatCountdown(remainingNextSeconds));
                if (remainingNextSeconds === 0) {
                    clearInterval(countdownInterval);
                    countdownInterval = null;
                    pollState();
                }
            }, 1000);
        }
    }

    function renderHistory(history) {
        var $list = $('#js_historyList').empty();
        if (!history || history.length === 0) {
            $list.append('<li class="odd" style="text-align:center;line-height:33px;">' + escapeHtml(locaStrings.noPast) + '</li>');
            $('#js_historyMore').hide();
            return;
        }

        $.each(history, function(idx, entry) {
            var cls = (idx % 2 === 0 ? 'odd' : 'even') + (idx >= 3 ? ' more_auctions_li' : '');
            var styleAttr = (idx >= 3 && historyShown) ? ' style="display:list-item;"' : '';
            var winnerHtml = escapeHtml(locaStrings.notSold);
            if (entry.winner) {
                if (entry.winner.link) {
                    winnerHtml = '<a href="' + escapeHtml(entry.winner.link) + '">' + escapeHtml(entry.winner.name) + '</a>';
                } else {
                    winnerHtml = escapeHtml(entry.winner.name);
                }
            }

            var html = '<li class="' + cls + '"' + styleAttr + '>'
                + '<a href="javascript:void(0);">'
                + '<img height="30" width="30" src="' + escapeHtml(entry.item.imageUrl) + '" alt="' + escapeHtml(entry.item.name) + '"'
                + ' title="' + escapeHtml(entry.item.tooltip) + '"'
                + ' class="item_img tooltipHTML tooltipLeft r_' + escapeHtml(entry.item.rarity) + '">'
                + '</a>'
                + '<span class="detail sum">' + formatNum(entry.sum) + '</span>'
                + '<span class="detail player">' + winnerHtml + '</span>'
                + '<span class="detail date_time">' + escapeHtml(entry.time) + '</span>'
                + '</li>';
            $list.append(html);
        });

        if (history.length > 3) {
            $('#js_historyMore').text(historyShown ? locaStrings.showLess : locaStrings.showMore).show();
        } else {
            $('#js_historyMore').hide();
        }

        initTooltips($('#js_historyList'));
    }

    function applyState(newState, resetInputs) {
        var prevAuctionId = state.auctionId;
        var prevSum = state.currentSum;
        var prevPlanets = state.planetResources;

        state = newState;
        if (!resetInputs && prevAuctionId === state.auctionId) {
            ensurePlanetOutputs(prevPlanets, state.planetResources);
        }

        if (!state.planetResources[currentPlanetId]) {
            currentPlanetId = Object.keys(state.planetResources || {})[0] || '';
        }

        $('#js_auctionHeader').text(state.headerLabel);
        $('#js_auctionInfo').html(state.infoHtml);
        remainingNextSeconds = state.nextAuctionSeconds || 0;
        startCountdownIfNeeded();

        if (state.item) {
            $('#js_auctionItemImg').attr('src', state.item.imageUrl).attr('alt', state.item.name);
            var $frame = $('#js_auctionItemFrame');
            $frame.removeClass('r_common_140px r_uncommon_140px r_rare_140px r_epic_140px')
                .addClass('r_' + state.item.rarity + '_140px');
            $('#js_auctionItemAmount').text(formatNum(state.item.amount));
            changeTooltip($frame, state.item.tooltip);
        }

        $('#js_currentSum').text(formatNum(state.currentSum));
        $('#js_numberOfBids').text(formatNum(state.bidsCount));

        if (state.highestBidder) {
            if (state.highestBidder.link) {
                $('#js_currentPlayer').html('<a href="' + escapeHtml(state.highestBidder.link) + '">' + escapeHtml(state.highestBidder.name) + '</a>');
            } else {
                $('#js_currentPlayer').text(state.highestBidder.name);
            }
        } else {
            $('#js_currentPlayer').text('-');
        }

        if (state.isRunning) {
            $('#js_noAuctionOverlay').hide();
        } else {
            $('#js_noAuctionOverlay').show();
        }

        var disabled = !state.isRunning || state.isVacationMode;
        $('#div_traderAuctioneer .js_resInput').prop('disabled', disabled);

        if (resetInputs || prevAuctionId !== state.auctionId) {
            resetOutputs();
        }

        if (prevAuctionId === state.auctionId && prevSum !== state.currentSum) {
            $('#js_auctionFlashOverlay').stop(true, true).fadeIn('normal', function() {
                $(this).fadeOut('normal');
            });
        }

        refreshSourceUI();
        updateSummary();
        renderHistory(state.history);
    }

    function pollState() {
        if (isPolling || isSubmitting) return;
        isPolling = true;
        $.ajax({
            url: '{{ route('merchant.auctioneer.state') }}',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                applyState(data, false);
            },
            complete: function() {
                isPolling = false;
            }
        });
    }

    // Planet/Moon selector interactions
    $('#js_toggleLinkAuctioneer').on('click', function(e) {
        e.preventDefault();
        var $panel = $('#js_togglePanelAuctioneer');
        if ($panel.find('ul.active li').length > 0) {
            $panel.toggle();
        }
    });

    $('#div_traderAuctioneer .js_sourceType').on('click', function(e) {
        e.preventDefault();
        if ($(this).hasClass('disabled') || $(this).hasClass('selected')) return;
        var type = $(this).data('source-type');
        $('#div_traderAuctioneer .js_sourceType').removeClass('selected');
        $(this).addClass('selected');
        var $panel = $('#js_togglePanelAuctioneer');
        $panel.find('ul').hide().removeClass('active');
        $panel.find('ul.' + type).show().addClass('active');
        var firstLi = $panel.find('ul.' + type + ' li:first');
        if (firstLi.length) {
            currentPlanetId = String(firstLi.data('planet-id'));
            refreshSourceUI();
        }
    });

    $('#div_traderAuctioneer .js_sourceOption').on('click', function(e) {
        e.preventDefault();
        currentPlanetId = String($(this).data('planet-id'));
        $('#js_togglePanelAuctioneer').hide();
        refreshSourceUI();
    });

    $(document).on('click', function(e) {
        if ($(e.target).closest('#div_traderAuctioneer .selectWrapper').length === 0) {
            $('#js_togglePanelAuctioneer').hide();
        }
    });

    // Resource inputs, +1000, >> max/needed
    $('#div_traderAuctioneer .js_resInput').on('keyup change input', function() {
        var p = state.planetResources && state.planetResources[currentPlanetId];
        if (!p) return;
        var res = $(this).data('resource');
        var val = Math.min(parseNum($(this).val()), p.input[res]);
        p.output[res] = val;
        $(this).val(formatNum(val));
        updateSummary();
    });

    $('#div_traderAuctioneer .js_resMore').on('click', function(e) {
        e.preventDefault();
        if (!state.isRunning || state.isVacationMode) return;
        var p = state.planetResources && state.planetResources[currentPlanetId];
        if (!p) return;
        var res = $(this).data('resource');
        var next = Math.min(p.input[res], (p.output[res] || 0) + 1000);
        p.output[res] = next;
        $('#div_traderAuctioneer .js_resInput[data-resource="' + res + '"]').val(formatNum(next));
        updateSummary();
    });

    $('#div_traderAuctioneer .js_resMax').on('click', function(e) {
        e.preventDefault();
        if (!state.isRunning || state.isVacationMode) return;
        var p = state.planetResources && state.planetResources[currentPlanetId];
        if (!p) return;
        var res = $(this).data('resource');
        var added = getOutputTotal();
        var needed = Math.max(0, (state.minNextBid || 0) - (state.playerBid || 0) - added);
        var addUnits = Math.ceil(needed / multipliers[res]);
        var next = Math.min(p.input[res], (p.output[res] || 0) + addUnits);
        p.output[res] = next;
        $('#div_traderAuctioneer .js_resInput[data-resource="' + res + '"]').val(formatNum(next));
        updateSummary();
    });

    // Submit bid
    $('#js_submitBid').on('click', function(e) {
        e.preventDefault();
        if ($(this).hasClass('disabled') || isSubmitting) return;

        var planets = {};
        $.each(state.planetResources || {}, function(pid, p) {
            if (p.output.metal > 0 || p.output.crystal > 0 || p.output.deuterium > 0) {
                planets[pid] = {
                    metal: p.output.metal,
                    crystal: p.output.crystal,
                    deuterium: p.output.deuterium,
                };
            }
        });

        isSubmitting = true;
        $('#js_submitBid').addClass('disabled');

        $.ajax({
            url: '{{ route('merchant.auctioneer.bid') }}',
            type: 'POST',
            dataType: 'json',
            data: {
                _token: '{{ csrf_token() }}',
                planets: planets,
            },
            success: function(res) {
                fadeBox(res.message, !!res.error);
                if (res.state) {
                    applyState(res.state, !res.error);
                }
                if (!res.error && typeof getAjaxResourcebox === 'function') {
                    getAjaxResourcebox();
                }
            },
            error: function(xhr) {
                var res = xhr.responseJSON;
                fadeBox((res && res.message) ? res.message : locaStrings.errorGeneric, true);
                if (res && res.state) {
                    applyState(res.state, false);
                }
            },
            complete: function() {
                isSubmitting = false;
                updateSummary();
            }
        });
    });

    // History expand/collapse
    $('#js_historyMore').on('click', function(e) {
        e.preventDefault();
        historyShown = !historyShown;
        $(this).text(historyShown ? locaStrings.showLess : locaStrings.showMore);
        $('#js_historyList .more_auctions_li').slideToggle('fast');
    });

    refreshSourceUI();
    updateSummary();
    startCountdownIfNeeded();
    initTooltips();

    pollTimer = setInterval(pollState, 12000);
    $(window).on('beforeunload', function() {
        if (pollTimer) clearInterval(pollTimer);
        if (countdownInterval) clearInterval(countdownInterval);
    });
});
</script>
@endsection
