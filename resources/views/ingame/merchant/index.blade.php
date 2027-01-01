@extends('ingame.layouts.main')

@section('content')
@php
    $isDetail = $initialSection !== null;
    $planetStyle = $isDetail
        ? "background-position: {$initialBgPosition}; height: 250px;"
        : 'background-position: -273px 0px; height: 470px;';
@endphp

    <style>
        #traderOverview #planet {
            height: 470px;
            transition: height 500ms ease, background-position 500ms ease;
        }
        #traderOverview #merchantPanelHost {
            transition: opacity 180ms ease;
        }
        @media (prefers-reduced-motion: reduce) {
            #traderOverview #planet,
            #traderOverview #merchantPanelHost {
                transition: none;
            }
        }
    </style>

    <div id="eventboxContent" style="display: none">
        <img height="16" width="16" src="/img/icons/3f9884806436537bdec305aa26fc60.gif">
    </div>
    <div id="traderOverviewcomponent" class="maincontent">
        <div id="traderOverview">
            <div id="inhalt">
                <div id="planet" class="{{ $isDetail ? 'detail' : '' }}" style="{{ $planetStyle }}">
                    <div id="detail" class="detail_screen small">
                        <div id="techDetailLoading"></div>
                    </div>
                    <div id="loadingOverlay" class="" style="display: none;">
                        <img src="/img/icons/4161a64a933a5345d00cb9fdaa25c7.gif" alt="load...">
                    </div>
                    <div id="header_text" style="{{ $isDetail ? 'display: block;' : 'display: none;' }}">
                        <h2>{{ $isDetail ? $initialTitle : '' }}</h2>
                        <a class="back_to_overview js_backToOverview no-partial tooltip js_hideTipOnMobile {{ $initialBackSide }}" href="{{ route('merchant.index') }}" title="{{ __('t_merchant.back') }}" style="{{ $isDetail ? 'display: inline;' : 'display: none;' }}"></a>
                        <a class="small_back_to_overview js_backToOverview no-partial tooltip js_hideTipOnMobile" href="{{ route('merchant.index') }}" title="{{ __('t_merchant.back') }}"></a>
                    </div>
                    <div id="merchantSlotHost">{!! $initialSlotHtml ?? '' !!}</div>
                    <a href="{{ route('merchant.resource-market') }}" id="js_traderResources" data-section="resource-market" data-loader="resources" class="js_trader no-partial trader_link tooltipLeft js_hideTipOnMobile ipiHintable" data-ipi-hint="ipiTraderResources" title="{{ __('t_merchant.exchange_resources_desc') }}" style="{{ $isDetail ? 'display: none;' : '' }}">
                        <h2>{{ __('t_merchant.resource_market') }}</h2>
                    </a>
                    <a href="{{ route('merchant.auctioneer') }}" id="js_traderAuctioneer" data-section="auctioneer" data-loader="auctioneer" class="js_trader no-partial trader_link tooltipRight js_hideTipOnMobile ipiHintable" data-ipi-hint="ipiTraderAuctioneer" title="{{ __('t_merchant.auctioneer_desc') }}" style="{{ $isDetail ? 'display: none;' : '' }}">
                        <h2>{{ __('t_merchant.auctioneer') }}</h2>
                    </a>
                    <br>
                    <a href="{{ route('merchant.scrap') }}" id="js_traderScrap" data-section="scrap" data-loader="scrap" class="js_trader no-partial trader_link tooltipLeft js_hideTipOnMobile ipiHintable" data-ipi-hint="ipiTraderScrap" title="{{ __('t_merchant.scrap_merchant_desc') }}" style="{{ $isDetail ? 'display: none;' : '' }}">
                        <h2>{{ __('t_merchant.scrap_merchant') }}</h2>
                    </a>
                    <a href="{{ route('merchant.import-export') }}" id="js_traderImportExport" data-section="import-export" data-loader="importexport" class="js_trader no-partial trader_link tooltipRight js_hideTipOnMobile ipiHintable" data-ipi-hint="ipiTraderImportExport" title="{{ __('t_merchant.import_export_desc') }}" style="{{ $isDetail ? 'display: none;' : '' }}">
                        <h2>{{ __('t_merchant.import_export') }}</h2>
                    </a>
                </div>
                <div class="c-left {{ $isDetail ? 'c-small' : '' }}"></div>
                <div class="c-right {{ $isDetail ? 'c-small' : '' }}"></div>
                <div id="merchantPanelHost" style="{{ $isDetail ? 'opacity: 1;' : 'display: none; opacity: 0;' }}">{!! $initialHtml !!}</div>
            </div>
        </div>
    </div>

    <script type="text/javascript">
        (function() {
            var overviewUrl = @json(route('merchant.index'));
            var sectionUrls = {
                'resource-market': @json(route('merchant.resource-market')),
                'auctioneer': @json(route('merchant.auctioneer')),
                'scrap': @json(route('merchant.scrap')),
                'import-export': @json(route('merchant.import-export')),
            };
            var loaderClasses = {
                'resource-market': 'resources',
                'auctioneer': 'auctioneer',
                'scrap': 'scrap',
                'import-export': 'importexport',
            };
            var activeSection = @json($initialSection);
            var activeController = null;
            var animTimeout = null;
            var cleanupCallbacks = [];
            var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var ANIM_DURATION = reducedMotion ? 0 : 500;
            var MERCHANT_PATH_RE = /^\/merchant(?:\/(resource-market|auctioneer|scrap|import-export))?\/?$/;

            // Preload detail sprite so the first transition never flickers.
            var detailSprite = new Image();
            detailSprite.src = '/img/icons/5a3280d5a02889cfaa24fbdade2304.jpg';

            function runCleanup() {
                if (typeof Tipped !== 'undefined' && typeof Tipped.hideAll === 'function') {
                    Tipped.hideAll();
                }
                if (typeof removeTooltip === 'function') {
                    removeTooltip('#merchantPanelHost');
                }
                for (var i = 0; i < cleanupCallbacks.length; i++) {
                    try {
                        cleanupCallbacks[i]();
                    } catch (e) {
                        console.error('merchantRouter cleanup error:', e);
                    }
                }
                cleanupCallbacks.length = 0;
                $(document).off('.merchantPanel');
                $(window).off('.merchantPanel');
            }

            function abortPending() {
                if (activeController) {
                    activeController.abort();
                    activeController = null;
                }
                if (animTimeout) {
                    clearTimeout(animTimeout);
                    animTimeout = null;
                }
            }

            function setLoading(loaderClass) {
                var $overlay = $('#traderOverview #loadingOverlay');
                $overlay.removeClass('resources auctioneer scrap importexport');
                if (loaderClass) {
                    $overlay.addClass(loaderClass).show();
                } else {
                    $overlay.hide();
                }
            }

            function syncBrowserUrl(url, push) {
                if (push && window.history && typeof window.history.pushState === 'function') {
                    window.history.pushState({ merchantSection: activeSection }, '', url);
                }
                if (window.OGameXShell && typeof window.OGameXShell.syncUrl === 'function') {
                    window.OGameXShell.syncUrl(url);
                }
            }

            function parseSectionFromUrl(url) {
                try {
                    var parsed = new URL(url, window.location.href);
                    if (parsed.origin !== window.location.origin) {
                        return undefined;
                    }
                    var match = parsed.pathname.match(MERCHANT_PATH_RE);
                    if (!match) {
                        return undefined;
                    }
                    return match[1] || null;
                } catch (e) {
                    return undefined;
                }
            }

            function showPanel(data, push, skipAnimation) {
                var $planet = $('#traderOverview #planet');
                var $corners = $('#traderOverview').find('.c-left, .c-right');
                var $tiles = $('#traderOverview .js_trader');
                var $host = $('#merchantPanelHost');
                var $header = $('#traderOverview #header_text');
                var $back = $('#traderOverview .back_to_overview');
                var $slot = $('#merchantSlotHost');

                activeSection = data.section;
                $slot.html(data.slotHtml || '');
                $tiles.hide();
                $corners.hide();
                $header.hide();
                $host.stop(true, true).css({ opacity: 0, display: 'none' }).empty();

                var mountContent = function() {
                    $header.find('h2').text(data.title || '');
                    $back.removeClass('left right').addClass(data.backSide === 'left' ? 'left' : 'right').show();
                    $header.show();
                    $corners.addClass('c-small').show();

                    // Mount at opacity: 0 (not display: none) so widgets like AnythingSlider measure real widths.
                    $host.css({ display: 'block', opacity: 0 });
                    $host.html(data.html || '');
                    if (typeof initTooltips === 'function') {
                        initTooltips('#merchantPanelHost');
                        initTooltips('#merchantSlotHost');
                    }
                    $host.css({ opacity: 1 });
                    syncBrowserUrl(data.url || sectionUrls[data.section], push);
                };

                if (skipAnimation || ANIM_DURATION === 0) {
                    var prevTransition = $planet.css('transition');
                    $planet.css('transition', 'none');
                    $planet.addClass('detail').css({
                        height: '250px',
                        backgroundPosition: data.bgPosition
                    });
                    // Force reflow so transition stays disabled for instant snap.
                    void $planet[0].offsetHeight;
                    $planet.css('transition', prevTransition || '');
                    mountContent();
                    return;
                }

                $planet.addClass('detail').css({
                    height: '250px',
                    backgroundPosition: data.bgPosition
                });

                animTimeout = setTimeout(function() {
                    animTimeout = null;
                    mountContent();
                }, ANIM_DURATION);
            }

            function openSection(section, options) {
                options = options || {};
                var url = sectionUrls[section];
                if (!url) {
                    return;
                }

                var push = options.push !== false;
                var skipAnimation = !!options.skipAnimation;
                var loaderClass = loaderClasses[section] || '';

                abortPending();
                runCleanup();
                setLoading(skipAnimation ? '' : loaderClass);

                var controller = new AbortController();
                activeController = controller;

                fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'X-OGameX-Merchant-Fragment': '1',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    signal: controller.signal
                }).then(function(response) {
                    if (controller !== activeController) {
                        return null;
                    }
                    if (!response.ok || response.redirected) {
                        window.location.assign(response.redirected ? response.url : url);
                        return null;
                    }
                    return response.json();
                }).then(function(data) {
                    if (!data || controller !== activeController) {
                        return;
                    }
                    activeController = null;
                    setLoading('');
                    showPanel(data, push, skipAnimation);
                }).catch(function(err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                    activeController = null;
                    setLoading('');
                    if (typeof fadeBox === 'function') {
                        fadeBox(@json(__('t_merchant.error_retry')), true);
                    }
                });
            }

            function returnToOverview(options) {
                options = options || {};
                var push = options.push !== false;

                abortPending();
                runCleanup();
                setLoading('');

                if (activeSection === null) {
                    return;
                }

                activeSection = null;
                var $planet = $('#traderOverview #planet');
                var $corners = $('#traderOverview').find('.c-left, .c-right');
                var $tiles = $('#traderOverview .js_trader');
                var $host = $('#merchantPanelHost');
                var $header = $('#traderOverview #header_text');
                var $back = $('#traderOverview .back_to_overview');
                var $slot = $('#merchantSlotHost');

                $slot.empty();
                $header.hide();
                $back.hide();
                $corners.hide();
                $host.stop(true, true).css({ opacity: 0, display: 'none' }).empty();

                $planet.css({
                    height: '470px',
                    backgroundPosition: '-273px 0px'
                });

                var finishOverview = function() {
                    $planet.removeClass('detail');
                    $corners.removeClass('c-small').show();
                    $tiles.fadeIn(180);
                    syncBrowserUrl(overviewUrl, push);
                };

                if (ANIM_DURATION === 0) {
                    finishOverview();
                } else {
                    animTimeout = setTimeout(function() {
                        animTimeout = null;
                        finishOverview();
                    }, ANIM_DURATION);
                }
            }

            window.merchantRouter = {
                open: openSection,
                returnToOverview: returnToOverview,
                reloadCurrent: function() {
                    if (activeSection) {
                        openSection(activeSection, { push: false, skipAnimation: true });
                    } else {
                        window.location.reload();
                    }
                },
                registerCleanup: function(fn) {
                    if (typeof fn === 'function') {
                        cleanupCallbacks.push(fn);
                    }
                },
                canHandle: function(url) {
                    return parseSectionFromUrl(url) !== undefined;
                },
                handlePopState: function(url) {
                    var target = parseSectionFromUrl(url);
                    if (target === undefined) {
                        return false;
                    }
                    if (target === null) {
                        returnToOverview({ push: false });
                    } else {
                        openSection(target, { push: false, skipAnimation: false });
                    }
                    return true;
                }
            };

            if (window.OGameXShell && typeof window.OGameXShell.onLeave === 'function') {
                window.OGameXShell.onLeave(function() {
                    abortPending();
                    runCleanup();
                });
            }

            $(document).ready(function() {
                $('#js_traderResources').hover(
                    function() { $(this).addClass('resources_link_hover'); },
                    function() { $(this).removeClass('resources_link_hover'); }
                );
                $('#js_traderAuctioneer').hover(
                    function() { $(this).addClass('auctioneer_link_hover'); },
                    function() { $(this).removeClass('auctioneer_link_hover'); }
                );
                $('#js_traderScrap').hover(
                    function() { $(this).addClass('scrap_link_hover'); },
                    function() { $(this).removeClass('scrap_link_hover'); }
                );
                $('#js_traderImportExport').hover(
                    function() { $(this).addClass('importexport_link_hover'); },
                    function() { $(this).removeClass('importexport_link_hover'); }
                );

                $('#traderOverview').on('click', '.js_trader', function(e) {
                    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                        return;
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    var section = $(this).data('section');
                    if (section) {
                        openSection(section, { push: true });
                    }
                });

                $('#traderOverview').on('click', '.js_backToOverview', function(e) {
                    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                        return;
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    returnToOverview({ push: true });
                });

                initTooltips('#traderOverview');
            });
        })();
    </script>

@endsection
