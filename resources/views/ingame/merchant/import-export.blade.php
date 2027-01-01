@extends('ingame.layouts.main')

@section('content')
@php
    $currentPlanetId = (string) ($currentPlanetId ?? ($state['planetResources'] !== [] ? array_key_first($state['planetResources']) : ''));
    $item = $state['item'];
@endphp

<style>
    #traderOverview #div_traderImportExport .right_content {
        min-height: 315px;
        padding-bottom: 58px;
    }
    #traderOverview #div_traderImportExport .right_content .selectWrapper {
        top: 8px;
    }
    #traderOverview #div_traderImportExport .table_ressources {
        margin-top: 44px;
    }
    #traderOverview #div_traderImportExport .right_box .pay {
        bottom: 8px;
    }
    #traderOverview #div_traderImportExport .bargain_overlay {
        top: 0;
        left: 0;
        margin-left: 8px;
        min-height: 295px;
        height: calc(100% - 20px);
        box-sizing: border-box;
    }
    #traderOverview #div_traderImportExport .bargain_actions {
        margin-top: 44px;
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        padding: 0 20px;
    }
    #traderOverview #div_traderImportExport .import_bargain {
        float: none;
        margin: 0;
    }
    #traderOverview #div_traderImportExport .bargain_cost_line {
        display: block;
        width: 100%;
        padding: 8px 20px 0;
        font-size: 11px;
        color: #848484;
    }
    #traderOverview #div_traderImportExport .container_placeholder {
        width: 136px;
        height: 136px;
        margin: 2px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        box-sizing: border-box;
        font-weight: bold;
        letter-spacing: 1px;
        text-shadow: 0 1px 4px #000;
    }
    #traderOverview #div_traderImportExport .container_placeholder .mystery_symbol {
        font-size: 56px;
        line-height: 58px;
    }
    #traderOverview #div_traderImportExport .container_placeholder .mystery_tier {
        font-size: 11px;
        text-transform: uppercase;
        margin-top: 6px;
    }
    #traderOverview #div_traderImportExport .container_placeholder.tier_common {
        background: radial-gradient(circle at 50% 35%, #6e4522 0%, #24180d 75%, #0d1014 100%);
        color: #d99b66;
    }
    #traderOverview #div_traderImportExport .container_placeholder.tier_uncommon {
        background: radial-gradient(circle at 50% 35%, #5b6a78 0%, #1c242c 75%, #0d1014 100%);
        color: #d2dee8;
    }
    #traderOverview #div_traderImportExport .container_placeholder.tier_rare {
        background: radial-gradient(circle at 50% 35%, #8a6c16 0%, #2a2107 75%, #0d1014 100%);
        color: #ffd76a;
    }
    #traderOverview #div_traderImportExport .container_placeholder.tier_epic {
        background: radial-gradient(circle at 50% 35%, #2a6e8d 0%, #0e2430 75%, #0d1014 100%);
        color: #8ee0ff;
    }
    #traderOverview #div_traderImportExport .vacation_hint {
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
            <div id="planet" style="background-position: -546px -220px; height: 250px;" class="detail">
                <div id="detail" class="detail_screen small">
                    <div id="techDetailLoading"></div>
                </div>
                <div id="loadingOverlay" style="display: none;">
                    <img src="/img/icons/4161a64a933a5345d00cb9fdaa25c7.gif" alt="load...">
                </div>
                <div id="header_text" style="display: block;">
                    <h2>{{ __('t_merchant.import_export') }}</h2>
                    <a class="back_to_overview js_backToOverview tooltip js_hideTipOnMobile left" href="{{ route('merchant.index') }}" title="{{ __('t_merchant.back') }}" style="display: inline;"></a>
                    <a class="small_back_to_overview js_backToOverview tooltip js_hideTipOnMobile" href="{{ route('merchant.index') }}" title="{{ __('t_merchant.back') }}"></a>
                </div>
            </div>
            <div class="c-left c-small"></div>
            <div class="c-right c-small"></div>

            <div id="div_traderImportExport" class="div_trader">
                <div class="header">
                    <h2>{{ __('t_merchant.import_export') }}</h2>
                </div>
                <div class="content">
                    <p class="stimulus clearfix">
                        <a href="javascript:void(0);" class="tooltipHTML help rules" title="{{ __('t_merchant.import_export_rules') }}"></a>
                        {{ __('t_merchant.import_export_desc') }}
                    </p>

                    <div class="left_box">
                        <div class="left_header">
                            <h2>{{ __('t_merchant.offer_of_the_day') }}</h2>
                        </div>
                        <div class="left_content">
                            <div class="image_140px" id="js_importImageBox">
                                @if($state['isAvailable'])
                                    @if($state['containerImageUrl'])
                                        <img src="{{ $state['containerImageUrl'] }}" alt="{{ __('t_merchant.offer_of_the_day') }}" height="136" width="136" style="margin: 2px;">
                                    @else
                                        <div class="container_placeholder tier_{{ $state['rarity'] }}">
                                            <span class="mystery_symbol">?</span>
                                            <span class="mystery_tier">{{ $state['rarityLabel'] }}</span>
                                        </div>
                                    @endif
                                    <a id="js_importItemFrame"
                                       class="detail_button tooltipHTML js_hideTipOnMobile r_{{ $state['rarity'] }}_140px"
                                       href="javascript:void(0);"
                                       title="{{ $state['containerTooltip'] }}">
                                        <span class="ecke">
                                            <span id="js_importItemAmount" class="level amount">?</span>
                                        </span>
                                    </a>
                                @elseif($item)
                                    <img src="{{ $item['imageUrl'] }}" alt="{{ $item['name'] }}" height="136" width="136" style="margin: 2px;">
                                    <a id="js_importItemFrame"
                                       class="detail_button tooltipHTML js_hideTipOnMobile r_{{ $item['rarity'] }}_140px"
                                       href="javascript:void(0);"
                                       title="{{ $item['tooltip'] }}">
                                        <span class="ecke">
                                            <span id="js_importItemAmount" class="level amount">{{ number_format($item['amount']) }}</span>
                                        </span>
                                    </a>
                                @endif
                            </div>

                            <label class="import_price">{{ __('t_merchant.price_label') }}</label>
                            <div class="price js_import_price">{{ number_format($state['price']) }}</div>
                            <label class="import_price">{{ __('t_merchant.total_label') }}</label>
                            <div class="price js_sum_price">0</div>
                            <br class="clearfloat">
                        </div>
                        <div class="left_footer"></div>
                    </div>

                    <div class="right_box">
                        <div class="right_header">
                            <h2>{{ __('t_merchant.trade_heading') }}</h2>
                        </div>
                        <div class="right_content">
                            <div id="js_paymentSection" style="{{ $state['isAvailable'] ? '' : 'display:none;' }}">
                                @if($state['isVacationMode'])
                                    <div class="vacation_hint">{{ __('t_merchant.error.vacation_mode_blocked') }}</div>
                                @endif

                                @include('ingame.merchant.partials.resource-payment-panel', [
                                    'panelKey' => 'ImportExport',
                                    'planets' => $state['planetResources'],
                                    'preferredPlanetId' => $currentPlanetId,
                                    'inputsDisabled' => $state['isVacationMode'],
                                ])

                                <a href="javascript:void(0);" id="js_importPay" class="pay disabled">{{ __('t_merchant.pay') }}</a>
                            </div>

                            <div class="bargain_overlay" id="js_bargainOverlay" style="{{ $state['isAvailable'] ? 'display:none;' : 'display:block;' }}">
                                <p class="got_item_text" id="js_gotItemText">
                                    @if($item)
                                        {{ __('t_merchant.you_bought_item', ['item' => $item['name']]) }}
                                    @endif
                                </p>
                                <p class="bargain_text" id="js_bargainText">
                                    @if($state['isClaimed'])
                                        {{ __('t_merchant.no_more_offers_today') }}
                                    @elseif($state['isAtMaxTier'])
                                        {{ __('t_merchant.import_max_tier_hint') }}
                                    @elseif($state['bargainsLeft'] <= 0)
                                        {{ __('t_merchant.import_no_changes_left') }}
                                    @else
                                        {{ __('t_merchant.import_upgrade_hint', ['tier' => $state['nextRarityLabel'], 'left' => $state['bargainsLeft']]) }}
                                    @endif
                                </p>
                                <div class="bargain_actions" id="js_bargainActions" style="{{ $state['isClaimed'] ? 'display:none;' : '' }}">
                                    <a href="javascript:void(0);"
                                       id="js_importChange"
                                       class="bargain import_bargain change {{ !$state['canBargain'] || ($state['bargainCost'] !== null && $state['darkMatter'] < $state['bargainCost']) ? 'disabled' : '' }}">
                                        {{ __('t_merchant.change') }}
                                    </a>
                                    <a href="javascript:void(0);"
                                       id="js_importTake"
                                       class="bargain import_bargain take">
                                        {{ __('t_merchant.take_item') }}
                                    </a>
                                </div>
                                <span class="bargain_cost_line" id="js_bargainCostLine" style="{{ $state['isClaimed'] ? 'display:none;' : '' }}">
                                    @if($state['isAtMaxTier'])
                                        {{ __('t_merchant.import_max_tier_badge') }}
                                    @elseif($state['bargainsLeft'] <= 0)
                                        {{ __('t_merchant.import_no_changes_left') }}
                                    @elseif($state['bargainCost'] !== null)
                                        {{ __('t_merchant.costs') }} {{ number_format($state['bargainCost']) }} {{ __('t_merchant.dark_matter') }} ({{ __('t_merchant.upgrade_to_tier', ['tier' => $state['nextRarityLabel']]) }})
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="right_footer"></div>
                    </div>
                    <br class="clearfloat">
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
    var isBusy = false;

    var locaStrings = {
        youBought: @json(__('t_merchant.you_bought_item', ['item' => ':item'])),
        noMoreToday: @json(__('t_merchant.no_more_offers_today')),
        maxTierHint: @json(__('t_merchant.import_max_tier_hint')),
        maxTierBadge: @json(__('t_merchant.import_max_tier_badge')),
        noChangesLeft: @json(__('t_merchant.import_no_changes_left')),
        upgradeHint: @json(__('t_merchant.import_upgrade_hint', ['tier' => ':tier', 'left' => ':left'])),
        costsUpgrade: @json(__('t_merchant.costs') . ' :cost ' . __('t_merchant.dark_matter') . ' (' . __('t_merchant.upgrade_to_tier', ['tier' => ':tier']) . ')'),
        notEnoughDM: @json(__('t_merchant.not_enough_dark_matter')),
        errorGeneric: @json(__('t_merchant.error_occurred')),
    };

    function formatNum(val) {
        return Math.max(0, Math.floor(Number(val) || 0)).toLocaleString('en-US');
    }

    function parseNum(str) {
        var cleaned = String(str || '').replace(/[^0-9]/g, '');
        return cleaned === '' ? 0 : parseInt(cleaned, 10);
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

    function getOtherOutputTotal(excludePid, excludeRes) {
        var total = 0;
        $.each(state.planetResources || {}, function(pid, p) {
            $.each(['metal', 'crystal', 'deuterium'], function(_, res) {
                if (pid === excludePid && res === excludeRes) return;
                total += (parseInt(p.output[res], 10) || 0) * multipliers[res];
            });
        });
        return total;
    }

    function refreshSourceUI() {
        var p = state.planetResources && state.planetResources[currentPlanetId];
        if (!p) return;

        var imgHtml = '<img alt="' + escapeHtml(p.name) + '" src="' + escapeHtml(p.imageUrl) + '" width="18" height="18"> '
            + '<span class="option_source" title="' + escapeHtml(p.name) + '">' + escapeHtml(p.name) + ' [' + escapeHtml(p.coords) + ']</span>';
        $('#js_toggleLinkImportExport').html(imgHtml);

        $('#div_traderImportExport .max_planet_metal').text(formatNum(p.input.metal));
        $('#div_traderImportExport .max_planet_crystal').text(formatNum(p.input.crystal));
        $('#div_traderImportExport .max_planet_deuterium').text(formatNum(p.input.deuterium));

        $('#div_traderImportExport .js_resInput').each(function() {
            var res = $(this).data('resource');
            $(this).val(formatNum(p.output[res] || 0));
        });
    }

    function updateSummary() {
        var total = getOutputTotal();
        var price = state.price || 0;
        var cappedTotal = Math.min(total, price);

        $('.js_sum_price').text(formatNum(cappedTotal));
        if (total >= price && price > 0) {
            $('.js_import_price').addClass('green_text');
        } else {
            $('.js_import_price').removeClass('green_text');
        }

        var canPay = state.isAvailable && !state.isVacationMode && !isBusy && total >= price && price > 0;
        if (canPay) {
            $('#js_importPay').removeClass('disabled');
        } else {
            $('#js_importPay').addClass('disabled');
        }
    }

    function applyState(newState) {
        state = newState;
        if (!state.planetResources[currentPlanetId]) {
            currentPlanetId = Object.keys(state.planetResources || {})[0] || '';
        }

        $('.js_import_price').text(formatNum(state.price));

        var $imgBox = $('#js_importImageBox').empty();
        if (state.isAvailable) {
            if (state.containerImageUrl) {
                $imgBox.append('<img src="' + escapeHtml(state.containerImageUrl) + '" alt="" height="136" width="136" style="margin:2px;">');
            } else {
                $imgBox.append(
                    '<div class="container_placeholder tier_' + escapeHtml(state.rarity) + '">'
                    + '<span class="mystery_symbol">?</span>'
                    + '<span class="mystery_tier">' + escapeHtml(state.rarityLabel) + '</span>'
                    + '</div>'
                );
            }
            $imgBox.append(
                '<a id="js_importItemFrame" class="detail_button tooltipHTML js_hideTipOnMobile r_' + escapeHtml(state.rarity) + '_140px"'
                + ' href="javascript:void(0);" title="' + escapeHtml(state.containerTooltip) + '">'
                + '<span class="ecke"><span id="js_importItemAmount" class="level amount">?</span></span></a>'
            );
            $('#js_paymentSection').show();
            $('#js_bargainOverlay').hide();
        } else if (state.item) {
            $imgBox.append('<img src="' + escapeHtml(state.item.imageUrl) + '" alt="' + escapeHtml(state.item.name) + '" height="136" width="136" style="margin:2px;">');
            $imgBox.append(
                '<a id="js_importItemFrame" class="detail_button tooltipHTML js_hideTipOnMobile r_' + escapeHtml(state.item.rarity) + '_140px"'
                + ' href="javascript:void(0);" title="' + escapeHtml(state.item.tooltip) + '">'
                + '<span class="ecke"><span id="js_importItemAmount" class="level amount">' + formatNum(state.item.amount) + '</span></span></a>'
            );
            $('#js_paymentSection').hide();
            $('#js_bargainOverlay').show();
            $('#js_gotItemText').text(locaStrings.youBought.replace(':item', state.item.name));

            if (state.isClaimed) {
                $('#js_bargainText').text(locaStrings.noMoreToday);
                $('#js_bargainActions').hide();
                $('#js_bargainCostLine').hide();
            } else {
                $('#js_bargainActions').show();
                $('#js_bargainCostLine').show();
                if (state.isAtMaxTier) {
                    $('#js_bargainText').text(locaStrings.maxTierHint);
                    $('#js_bargainCostLine').text(locaStrings.maxTierBadge);
                } else if (state.bargainsLeft <= 0) {
                    $('#js_bargainText').text(locaStrings.noChangesLeft);
                    $('#js_bargainCostLine').text(locaStrings.noChangesLeft);
                } else {
                    $('#js_bargainText').text(
                        locaStrings.upgradeHint
                            .replace(':tier', state.nextRarityLabel)
                            .replace(':left', state.bargainsLeft)
                    );
                    $('#js_bargainCostLine').text(
                        locaStrings.costsUpgrade
                            .replace(':cost', formatNum(state.bargainCost))
                            .replace(':tier', state.nextRarityLabel)
                    );
                }

                var canChange = state.canBargain && state.bargainCost !== null && state.darkMatter >= state.bargainCost;
                if (canChange) {
                    $('#js_importChange').removeClass('disabled');
                } else {
                    $('#js_importChange').addClass('disabled');
                }
            }
        }

        initTooltips($imgBox);
        refreshSourceUI();
        updateSummary();
    }

    // Planet/Moon selector interactions
    $('#js_toggleLinkImportExport').on('click', function(e) {
        e.preventDefault();
        var $panel = $('#js_togglePanelImportExport');
        if ($panel.find('ul.active li').length > 0) {
            $panel.toggle();
        }
    });

    $('#div_traderImportExport .js_sourceType').on('click', function(e) {
        e.preventDefault();
        if ($(this).hasClass('disabled') || $(this).hasClass('selected')) return;
        var type = $(this).data('source-type');
        $('#div_traderImportExport .js_sourceType').removeClass('selected');
        $(this).addClass('selected');
        var $panel = $('#js_togglePanelImportExport');
        $panel.find('ul').hide().removeClass('active');
        $panel.find('ul.' + type).show().addClass('active');
        var firstLi = $panel.find('ul.' + type + ' li:first');
        if (firstLi.length) {
            currentPlanetId = String(firstLi.data('planet-id'));
            refreshSourceUI();
        }
    });

    $('#div_traderImportExport .js_sourceOption').on('click', function(e) {
        e.preventDefault();
        currentPlanetId = String($(this).data('planet-id'));
        $('#js_togglePanelImportExport').hide();
        refreshSourceUI();
    });

    $(document).on('click', function(e) {
        if ($(e.target).closest('#div_traderImportExport .selectWrapper').length === 0) {
            $('#js_togglePanelImportExport').hide();
        }
    });

    // Inputs, +1000, >> max/needed
    $('#div_traderImportExport .js_resInput').on('keyup change input', function() {
        var p = state.planetResources && state.planetResources[currentPlanetId];
        if (!p) return;
        var res = $(this).data('resource');
        var otherTotal = getOtherOutputTotal(currentPlanetId, res);
        var maxNeeded = Math.max(0, Math.ceil((state.price - otherTotal) / multipliers[res]));
        var val = Math.min(parseNum($(this).val()), p.input[res], maxNeeded);
        p.output[res] = val;
        $(this).val(formatNum(val));
        updateSummary();
    });

    $('#div_traderImportExport .js_resMore').on('click', function(e) {
        e.preventDefault();
        if (!state.isAvailable || state.isVacationMode) return;
        var p = state.planetResources && state.planetResources[currentPlanetId];
        if (!p) return;
        var res = $(this).data('resource');
        var otherTotal = getOtherOutputTotal(currentPlanetId, res);
        var maxNeeded = Math.max(0, Math.ceil((state.price - otherTotal) / multipliers[res]));
        var next = Math.min(p.input[res], maxNeeded, (p.output[res] || 0) + 1000);
        p.output[res] = next;
        $('#div_traderImportExport .js_resInput[data-resource="' + res + '"]').val(formatNum(next));
        updateSummary();
    });

    $('#div_traderImportExport .js_resMax').on('click', function(e) {
        e.preventDefault();
        if (!state.isAvailable || state.isVacationMode) return;
        var p = state.planetResources && state.planetResources[currentPlanetId];
        if (!p) return;
        var res = $(this).data('resource');
        var otherTotal = getOtherOutputTotal(currentPlanetId, res);
        var maxNeeded = Math.max(0, Math.ceil((state.price - otherTotal) / multipliers[res]));
        var next = Math.min(p.input[res], maxNeeded);
        p.output[res] = next;
        $('#div_traderImportExport .js_resInput[data-resource="' + res + '"]').val(formatNum(next));
        updateSummary();
    });

    // Purchase container
    $('#js_importPay').on('click', function(e) {
        e.preventDefault();
        if ($(this).hasClass('disabled') || isBusy) return;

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

        isBusy = true;
        $('#js_importPay').addClass('disabled');

        $.ajax({
            url: '{{ route('merchant.import-export.trade') }}',
            type: 'POST',
            dataType: 'json',
            data: {
                _token: '{{ csrf_token() }}',
                planets: planets,
            },
            success: function(res) {
                fadeBox(res.message, !!res.error);
                if (res.state) applyState(res.state);
                if (!res.error && typeof getAjaxResourcebox === 'function') getAjaxResourcebox();
            },
            error: function(xhr) {
                var res = xhr.responseJSON;
                fadeBox((res && res.message) ? res.message : locaStrings.errorGeneric, true);
                if (res && res.state) applyState(res.state);
            },
            complete: function() {
                isBusy = false;
                updateSummary();
            }
        });
    });

    // Change (DM +1 tier upgrade reroll)
    $('#js_importChange').on('click', function(e) {
        e.preventDefault();
        if (isBusy) return;
        if ($(this).hasClass('disabled')) {
            if (state.canBargain && state.bargainCost !== null && state.darkMatter < state.bargainCost) {
                fadeBox(locaStrings.notEnoughDM, true);
            }
            return;
        }

        isBusy = true;
        $('#js_importChange').addClass('disabled');

        $.ajax({
            url: '{{ route('merchant.import-export.bargain') }}',
            type: 'POST',
            dataType: 'json',
            data: { _token: '{{ csrf_token() }}' },
            success: function(res) {
                fadeBox(res.message, !!res.error);
                if (res.state) applyState(res.state);
                if (!res.error && typeof getAjaxResourcebox === 'function') getAjaxResourcebox();
            },
            error: function(xhr) {
                var res = xhr.responseJSON;
                fadeBox((res && res.message) ? res.message : locaStrings.errorGeneric, true);
                if (res && res.state) applyState(res.state);
            },
            complete: function() {
                isBusy = false;
            }
        });
    });

    // Take item into inventory
    $('#js_importTake').on('click', function(e) {
        e.preventDefault();
        if (isBusy || !state.isPurchased) return;

        isBusy = true;
        $('#js_importTake, #js_importChange').addClass('disabled');

        $.ajax({
            url: '{{ route('merchant.import-export.take') }}',
            type: 'POST',
            dataType: 'json',
            data: { _token: '{{ csrf_token() }}' },
            success: function(res) {
                fadeBox(res.message, !!res.error);
                if (res.state) applyState(res.state);
            },
            error: function(xhr) {
                var res = xhr.responseJSON;
                fadeBox((res && res.message) ? res.message : locaStrings.errorGeneric, true);
                if (res && res.state) applyState(res.state);
            },
            complete: function() {
                isBusy = false;
            }
        });
    });

    refreshSourceUI();
    updateSummary();
    initTooltips();
});
</script>
@endsection
