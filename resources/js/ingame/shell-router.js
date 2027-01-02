/**
 * OGameX persistent-shell partial navigation router (Phase 1 allow-list).
 *
 * Intercepts clicks on vetted ingame tabs and planet-bar links, fetches a lean
 * JSON payload ({ url, path, title, body_id, html, chrome }) via X-OGameX-Partial: 1,
 * cleans up previous page timers/listeners/caches, updates chrome, and swaps
 * #ogamex-content without tearing down the JS/CSS runtime or Reverb WebSocket.
 */
(function () {
    'use strict';

    // Phase 1 + Phase 2 allow-list. Explicitly excludes /buddies, /planet-move, and /admin*.
    var PARTIAL_PATH_RE = /^\/(overview|productionqueue|resources(\/settings)?|facilities|merchant(\/(resource-market|auctioneer|scrap|import-export))?|research|shipyard|defense|highscore|rewards|premium|shop|fleet(\/movement)?|galaxy|messages|alliance(\/apply\/\d+)?|options|characterclass|chat)\/?$/;
    var CONTENT_SELECTOR = '#ogamex-content';
    var PLANET_BAR_SELECTOR = '#planetbarcomponent';
    var LOADING_DELAY_MS = 120;

    var activeController = null;
    var loadingTimer = null;
    var pageIntervals = [];
    var pageTimeouts = [];
    var onLeaveCallbacks = [];
    var wreckFieldTimerId = null;
    var currentPlanetId = 0;
    var currentPathSearch = window.location.pathname + window.location.search;

    function isEnabled() {
        return Boolean(
            window.OGameXConfig &&
            window.OGameXConfig.partialNavEnabled &&
            window.history &&
            typeof window.history.pushState === 'function' &&
            typeof window.fetch === 'function'
        );
    }

    function getContentElement() {
        return document.querySelector(CONTENT_SELECTOR);
    }

    function parseSameOriginUrl(url) {
        if (!url || typeof url !== 'string') {
            return null;
        }

        try {
            var parsed = new URL(url, window.location.href);
            if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
                return null;
            }
            if (parsed.origin !== window.location.origin) {
                return null;
            }
            return parsed;
        } catch (e) {
            return null;
        }
    }

    function canHandle(url) {
        if (!isEnabled()) {
            return false;
        }

        var parsed = parseSameOriginUrl(url);
        if (!parsed) {
            return false;
        }

        return PARTIAL_PATH_RE.test(parsed.pathname);
    }

    function trackInterval(id) {
        if (id !== null && typeof id !== 'undefined') {
            pageIntervals.push(id);
        }
        return id;
    }

    function trackTimeout(id) {
        if (id !== null && typeof id !== 'undefined') {
            pageTimeouts.push(id);
        }
        return id;
    }

    function onLeave(callback) {
        if (typeof callback === 'function') {
            onLeaveCallbacks.push(callback);
        }
    }

    function setLoadingState(loading) {
        if (loadingTimer) {
            clearTimeout(loadingTimer);
            loadingTimer = null;
        }

        var content = getContentElement();
        if (!content) {
            return;
        }

        if (loading) {
            loadingTimer = setTimeout(function () {
                content.style.opacity = '0.65';
                content.style.cursor = 'progress';
            }, LOADING_DELAY_MS);
        } else {
            content.style.opacity = '';
            content.style.cursor = '';
        }
    }

    function clearPageTimers() {
        var i;

        if (window.timerHandler && Array.isArray(window.__ogamexPageTimers)) {
            for (i = 0; i < window.__ogamexPageTimers.length; i++) {
                window.timerHandler.removeCallback(window.__ogamexPageTimers[i]);
            }
            window.__ogamexPageTimers.length = 0;
            window.timerHandler.pageReloadAlreadyTriggered = false;
        }

        for (i = 0; i < pageIntervals.length; i++) {
            clearInterval(pageIntervals[i]);
        }
        pageIntervals.length = 0;

        for (i = 0; i < pageTimeouts.length; i++) {
            clearTimeout(pageTimeouts[i]);
        }
        pageTimeouts.length = 0;
    }

    function resetPageGlobals() {
        if (typeof window.DOM_GET_ELEMENT_BY_ID_CACHE !== 'undefined') {
            window.DOM_GET_ELEMENT_BY_ID_CACHE = [];
        }

        window.lastBuildingSlot = {
            showWarning: false,
            exemptTechnologyIds: [33, 41],
            shouldWarnForTechnologyId: function () {
                return false;
            },
            slotWarning: ''
        };
        window.showLifeformBonusCapReached = false;
        window.planetMoveInProgress = false;
        window.scheduleBuildListEntryUrl = undefined;
        window.cancelBuildListEntryUrl = undefined;
        window.detailUrl = undefined;
        window.buildListActionCalled = false;
        window.speedingUpBuildListEntry = false;
        window.currentIndex = 0;
        window.currentChar = 0;
        window.linetwo = 0;
        window.fadingDivs = [];
        window.alliance = null;
        if (window.fleetDispatcher) {
            if (window.fleetDispatcher.timerTimes) {
                clearInterval(window.fleetDispatcher.timerTimes);
                window.fleetDispatcher.timerTimes = null;
            }
            if (window.fleetDispatcher.fetchTargetPlayerDataTimeout) {
                clearTimeout(window.fleetDispatcher.fetchTargetPlayerDataTimeout);
                window.fleetDispatcher.fetchTargetPlayerDataTimeout = null;
            }
            window.fleetDispatcher = null;
        }
    }

    function cleanup() {
        if (typeof window.hideTipsOnTabChange === 'function') {
            window.hideTipsOnTabChange();
        }
        if (typeof window.removeTooltip === 'function') {
            window.removeTooltip(CONTENT_SELECTOR);
            window.removeTooltip(PLANET_BAR_SELECTOR);
        }

        $('#wreckFieldDetailsOverlay').remove();

        for (var i = 0; i < onLeaveCallbacks.length; i++) {
            try {
                onLeaveCallbacks[i]();
            } catch (e) {
                console.error('OGameXShell onLeave error:', e);
            }
        }
        onLeaveCallbacks.length = 0;

        $(document).off('.technologyDetails .spaceDock .galaxy .requestsReady .standardFleet .shop .updateItemDetails .activateItem .changeHash .openDetails .merchantPanel');
        $(window).off('.shop .openBuffBar .merchantPanel');
        $(document.documentElement).off('.galaxy');
        $('body').off('.messagesInit');
        window.merchantRouter = null;

        if (window.inventoryObj) {
            window.inventoryObj.currentPage = null;
            window.inventoryObj.currentCategory = null;
            window.inventoryObj.currentItem = null;
            window.inventoryObj.currentItems = null;
            window.inventoryObj.inShop = false;
        }

        clearPageTimers();
        resetPageGlobals();
    }

    function updateMeta(name, value) {
        var el = document.querySelector('meta[name="' + name + '"]');
        if (el) {
            el.setAttribute('content', String(value));
        }
    }

    function updateLeftMenu(path, hasJumpGate) {
        var normalized = String(path || '').replace(/^\/+|\/+$/g, '');
        var isRoute = function (matcher) {
            if (matcher.slice(-1) === '*') {
                var prefix = matcher.slice(0, -1);
                return normalized === prefix.replace(/\/$/, '') || normalized.indexOf(prefix) === 0;
            }
            return normalized === matcher;
        };

        var rules = [
            { href: '/overview', icon: '.menuImage.overview', button: isRoute('overview'), iconHighlight: isRoute('productionqueue') || isRoute('overview') },
            { href: '/resources', icon: '.menuImage.resources', button: isRoute('resources*'), iconHighlight: isRoute('resources*') },
            { href: '/facilities', icon: null, button: isRoute('facilities'), iconHighlight: false },
            { href: '/merchant', icon: '.menuImage.traderOverview', button: isRoute('merchant*'), iconHighlight: isRoute('merchant*') },
            { href: '/research', icon: '.menuImage.research', button: isRoute('research'), iconHighlight: isRoute('research') },
            { href: '/shipyard', icon: '.menuImage.shipyard', button: isRoute('shipyard'), iconHighlight: isRoute('shipyard') },
            { href: '/defense', icon: '.menuImage.defense', button: isRoute('defense'), iconHighlight: isRoute('defense') },
            { href: '/fleet', icon: '.menuImage.fleet1', button: isRoute('fleet*'), iconHighlight: isRoute('fleet*') },
            { href: '/galaxy', icon: '.menuImage.galaxy', button: isRoute('galaxy'), iconHighlight: isRoute('galaxy') },
            { href: '/alliance', icon: '.menuImage.alliance', button: isRoute('alliance*'), iconHighlight: isRoute('alliance*') },
            { href: '/premium', icon: '.menuImage.premium', button: isRoute('premium'), iconHighlight: isRoute('premium') },
            { href: '/shop', icon: '.menuImage.shop', button: isRoute('shop'), iconHighlight: isRoute('shop') }
        ];

        var menu = document.getElementById('menuTable');
        if (menu) {
            for (var i = 0; i < rules.length; i++) {
                var rule = rules[i];
                var links = menu.querySelectorAll('a.menubutton');
                for (var j = 0; j < links.length; j++) {
                    var parsed = parseSameOriginUrl(links[j].getAttribute('href'));
                    if (parsed && parsed.pathname.replace(/\/+$/, '') === rule.href) {
                        links[j].classList.toggle('selected', rule.button);
                    }
                }
                if (rule.icon) {
                    var iconEl = menu.querySelector(rule.icon);
                    if (iconEl) {
                        iconEl.classList.toggle('highlighted', rule.iconHighlight);
                    }
                }
            }
        }

        var facilitiesIcon = document.getElementById('ogamex-facilities-menu-icon');
        if (facilitiesIcon && window.OGameXConfig) {
            if (typeof window.removeTooltip === 'function') {
                window.removeTooltip('#ogamex-facilities-menu-icon');
            }
            if (hasJumpGate) {
                var anchor = document.createElement('a');
                anchor.href = window.OGameXConfig.jumpGateUrl || '#';
                anchor.className = 'overlay tooltipRight js_hideTipOnMobile';
                anchor.setAttribute('target', '_self');
                anchor.setAttribute('data-overlay-title', window.OGameXConfig.jumpGateTitle || '');
                anchor.setAttribute('title', window.OGameXConfig.jumpGateTitle || '');
                var icon = document.createElement('div');
                icon.className = 'menuImage station highlighted ipiHintable';
                icon.setAttribute('data-ipi-hint', 'ipiToolbarJumpgate');
                anchor.appendChild(icon);
                facilitiesIcon.innerHTML = '';
                facilitiesIcon.appendChild(anchor);
                if (typeof window.initTooltips === 'function') {
                    window.initTooltips('#ogamex-facilities-menu-icon');
                }
            } else {
                facilitiesIcon.innerHTML = '<div class="menuImage station"></div>';
            }
        }
    }

    function updateBadges(badges) {
        if (!badges) {
            return;
        }

        var hs = document.getElementById('ogamex-highscore-rank');
        if (hs) {
            hs.textContent = String(badges.highscore_rank);
        }

        var buddyReq = document.getElementById('ogamex-buddy-requests');
        if (buddyReq) {
            buddyReq.innerHTML = badges.buddy_requests > 0
                ? ' <span style="color: white;">(' + badges.buddy_requests + ')</span>'
                : '';
        }

        var msgLink = document.querySelector('#message-wrapper a.comm_menu.messages');
        if (msgLink) {
            var msgCount = Number(badges.unread_messages) || 0;
            var msgSuffix = (window.OGameXConfig && window.OGameXConfig.unreadMessagesSuffix) || 'unread message(s)';
            msgLink.setAttribute('title', msgCount + ' ' + msgSuffix);
            var msgBadge = msgLink.querySelector('.new_msg_count.totalMessages');
            if (msgCount > 0) {
                if (!msgBadge) {
                    msgBadge = document.createElement('span');
                    msgBadge.className = 'new_msg_count totalMessages news';
                    msgLink.appendChild(msgBadge);
                }
                msgBadge.setAttribute('data-new-messages', String(msgCount));
                msgBadge.textContent = String(msgCount);
            } else if (msgBadge) {
                msgBadge.parentNode.removeChild(msgBadge);
            }
        }

        var chatLink = document.querySelector('#message-wrapper a.comm_menu.chat');
        if (chatLink) {
            var chatCount = Number(badges.unread_chat) || 0;
            chatLink.setAttribute('title', chatCount + ' unread message(s)');
            var chatBadge = chatLink.querySelector('.new_msg_count.totalChatMessages');
            if (chatBadge) {
                chatBadge.setAttribute('data-new-messages', String(chatCount));
                chatBadge.textContent = String(chatCount);
                chatBadge.classList.toggle('noMessage', chatCount === 0);
            }
        }

        var onlineEl = document.querySelector('#chatBar .onlineCount');
        if (onlineEl && window.OGameXConfig && window.OGameXConfig.contactsOnlineTemplate) {
            onlineEl.textContent = window.OGameXConfig.contactsOnlineTemplate.replace('__COUNT__', String(badges.online_contacts));
        }

        if (typeof badges.directives_unclaimed_count !== 'undefined') {
            var directivesHead = document.querySelector('#ipimenucomponent .ipiMenuHead');
            if (directivesHead) {
                var directivesCount = Number(badges.directives_unclaimed_count) || 0;
                var directivesBadge = directivesHead.querySelector('.ipiHintCollect');
                if (directivesCount > 0) {
                    if (!directivesBadge) {
                        directivesBadge = document.createElement('span');
                        directivesBadge.className = 'ipiHintCollect';
                        directivesHead.appendChild(directivesBadge);
                    }
                    directivesBadge.textContent = String(directivesCount);
                } else if (directivesBadge) {
                    directivesBadge.parentNode.removeChild(directivesBadge);
                }
            }
        }
    }

    function applyChrome(chrome, path) {
        if (!chrome) {
            return;
        }

        if (chrome.body_id) {
            document.body.id = chrome.body_id;
        }

        if (chrome.csrf_token) {
            window.token = chrome.csrf_token;
            updateMeta('csrf-token', chrome.csrf_token);
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': chrome.csrf_token
                }
            });
        }

        if (chrome.server_time_ms) {
            window.localTime = new Date();
            window.serverTime = new Date(Number(chrome.server_time_ms));
            window.timeDiff = window.serverTime - window.localTime;
        }

        var planetChanged = false;
        if (chrome.planet) {
            var nextPlanetId = Number(chrome.planet.id) || 0;
            planetChanged = currentPlanetId > 0 && nextPlanetId !== currentPlanetId;
            currentPlanetId = nextPlanetId;
            updateMeta('ogame-planet-id', chrome.planet.id);
            updateMeta('ogame-planet-name', chrome.planet.name);
            updateMeta('ogame-planet-coordinates', chrome.planet.coordinates);
            updateMeta('ogame-planet-type', chrome.planet.type);
        }

        updateLeftMenu(path, Boolean(chrome.left_menu_jumpgate));
        updateBadges(chrome.badges);

        if (typeof chrome.attack_alert_html === 'string') {
            if (typeof window.removeTooltip === 'function') {
                window.removeTooltip('#attack_alert');
            }
            if (wreckFieldTimerId !== null && window.timerHandler) {
                window.timerHandler.removeCallback(wreckFieldTimerId);
                wreckFieldTimerId = null;
            }
            var alertEl = document.getElementById('attack_alert');
            if (alertEl) {
                alertEl.outerHTML = chrome.attack_alert_html;
                var wreckEl = $('#wreckFieldCountDown');
                if (wreckEl.length && typeof window.simpleCountdown !== 'undefined') {
                    var prevFlag = window.__ogamexInShellInit;
                    window.__ogamexInShellInit = true;
                    try {
                        var cd = new window.simpleCountdown(wreckEl, wreckEl.data('duration'), null);
                        if (cd && typeof cd.timer !== 'undefined') {
                            wreckFieldTimerId = cd.timer;
                        }
                    } finally {
                        window.__ogamexInShellInit = prevFlag;
                    }
                }
                if (typeof window.initTooltips === 'function') {
                    window.initTooltips('#attack_alert');
                }
            }
        }

        if (typeof chrome.planet_bar_html === 'string') {
            var planetBar = document.querySelector(PLANET_BAR_SELECTOR);
            if (planetBar) {
                planetBar.innerHTML = chrome.planet_bar_html;
                if (typeof window.initTooltips === 'function') {
                    window.initTooltips(PLANET_BAR_SELECTOR);
                }
            }
        }

        if (chrome.resources && typeof window.reloadResources === 'function') {
            window.reloadResources(chrome.resources);
        }

        if (chrome.flash) {
            if (chrome.flash.success && typeof window.fadeBox === 'function') {
                window.fadeBox(chrome.flash.success, 0);
            }
            if (chrome.flash.error && typeof window.fadeBox === 'function') {
                window.fadeBox(chrome.flash.error, 1);
            }
            if (chrome.flash.success_logout && typeof window.errorBoxNotify === 'function') {
                window.errorBoxNotify('Ok', chrome.flash.success_logout, 'Ok', window.redirectLogout);
            }
        }

        if (planetChanged && typeof window.getAjaxEventbox === 'function') {
            window.getAjaxEventbox();
        }
    }

    function isExecutableScript(scriptEl) {
        var type = (scriptEl.getAttribute('type') || '').trim().toLowerCase();
        var lang = (scriptEl.getAttribute('language') || '').trim().toLowerCase();
        if (type && type !== 'text/javascript' && type !== 'application/javascript' && type !== 'module') {
            return false;
        }
        if (lang && lang !== 'javascript') {
            return false;
        }
        return true;
    }

    function swapContent(html) {
        var container = getContentElement();
        if (!container) {
            throw new Error('Missing ' + CONTENT_SELECTOR + ' container');
        }

        var template = document.createElement('template');
        template.innerHTML = html;

        var scripts = Array.prototype.slice.call(template.content.querySelectorAll('script'));
        var inlineScripts = [];
        for (var i = 0; i < scripts.length; i++) {
            var s = scripts[i];
            if (isExecutableScript(s) && !s.getAttribute('src')) {
                var code = (s.textContent || '').trim();
                if (code) {
                    inlineScripts.push(code);
                }
            }
            if (s.parentNode) {
                s.parentNode.removeChild(s);
            }
        }

        container.innerHTML = '';
        container.appendChild(template.content);

        for (var j = 0; j < inlineScripts.length; j++) {
            $.globalEval(inlineScripts[j]);
        }
    }

    function reinitContentWidgets() {
        if (typeof window.initTooltips === 'function') {
            window.initTooltips(CONTENT_SELECTOR);
        }
        if (typeof $.fn.ogameDropDown === 'function') {
            $(CONTENT_SELECTOR + ' select').ogameDropDown();
        }
    }

    function applyPartialResponse(data, fallbackUrl, options) {
        var opts = options || {};
        var push = opts.push !== false;
        var preserveScroll = Boolean(opts.preserveScroll);
        var parsed = parseSameOriginUrl(fallbackUrl || window.location.href);
        var targetUrl = (data && data.url) || (parsed ? parsed.href : window.location.href);
        if (parsed && parsed.hash && targetUrl.indexOf('#') === -1) {
            targetUrl += parsed.hash;
        }

        if (!data || typeof data.html !== 'string' || !data.chrome) {
            window.location.assign(targetUrl);
            return false;
        }

        try {
            cleanup();
            applyChrome(data.chrome, data.path || (parsed ? parsed.pathname : window.location.pathname));
            if (data.title) {
                document.title = data.title;
            }
            if (push) {
                window.history.pushState({ ogamexPartial: true }, '', targetUrl);
            }
            var targetParsed = parseSameOriginUrl(targetUrl);
            if (targetParsed) {
                currentPathSearch = targetParsed.pathname + targetParsed.search;
            }
            swapContent(data.html);
            reinitContentWidgets();
            if (!preserveScroll) {
                window.scrollTo(0, 0);
            }
            return true;
        } catch (err) {
            console.error('OGameXShell swap failed, falling back to full load:', err);
            window.location.assign(targetUrl);
            return false;
        }
    }

    function navigate(url, options) {
        var opts = options || {};
        var push = opts.push !== false;
        var preserveScroll = Boolean(opts.preserveScroll);

        var parsed = parseSameOriginUrl(url);
        if (!parsed || !canHandle(parsed.href)) {
            window.location.assign(url);
            return Promise.resolve(false);
        }

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();
        var controller = activeController;

        setLoadingState(true);

        return window.fetch(parsed.href, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-OGameX-Partial': '1',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            signal: controller.signal
        }).then(function (response) {
            if (controller !== activeController) {
                return false;
            }

            if (!response.ok || response.redirected) {
                window.location.assign(response.redirected ? response.url : parsed.href);
                return false;
            }

            var contentType = (response.headers.get('Content-Type') || '').toLowerCase();
            if (contentType.indexOf('application/json') === -1) {
                window.location.assign(parsed.href);
                return false;
            }

            return response.json().then(function (data) {
                if (controller !== activeController) {
                    return false;
                }

                return applyPartialResponse(data, parsed.href, {
                    push: push,
                    preserveScroll: preserveScroll
                });
            });
        }).catch(function (err) {
            if (err && err.name === 'AbortError') {
                return false;
            }
            console.error('OGameXShell navigation failed, falling back to full load:', err);
            window.location.assign(parsed.href);
            return false;
        }).finally(function () {
            if (controller === activeController) {
                activeController = null;
                setLoadingState(false);
            }
        });
    }

    function syncUrl(url) {
        var parsed = parseSameOriginUrl(url);
        if (parsed) {
            currentPathSearch = parsed.pathname + parsed.search;
        }
    }

    function softRefreshOrReload() {
        if (canHandle(window.location.href)) {
            navigate(window.location.href, { push: false, preserveScroll: true });
            return true;
        }
        window.location.reload();
        return false;
    }

    function shouldInterceptClick(event, anchor) {
        if (!anchor || event.defaultPrevented) {
            return false;
        }
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return false;
        }
        if (anchor.hasAttribute('download')) {
            return false;
        }

        var target = (anchor.getAttribute('target') || '').trim().toLowerCase();
        if (target && target !== '_self') {
            return false;
        }

        if (anchor.classList.contains('overlay') || anchor.classList.contains('no-partial') || anchor.classList.contains('build-faster')) {
            return false;
        }

        var rawHref = (anchor.getAttribute('href') || '').trim();
        if (!rawHref || rawHref.charAt(0) === '#' || rawHref.toLowerCase().indexOf('javascript:') === 0 || rawHref.toLowerCase().indexOf('mailto:') === 0) {
            return false;
        }

        var parsed = parseSameOriginUrl(anchor.href);
        if (parsed && parsed.hash && parsed.pathname === window.location.pathname && parsed.search === window.location.search) {
            return false;
        }

        return canHandle(anchor.href);
    }

    document.addEventListener('click', function (event) {
        if (!isEnabled()) {
            return;
        }
        var anchor = event.target && event.target.closest ? event.target.closest('a[href]') : null;
        if (!shouldInterceptClick(event, anchor)) {
            return;
        }

        event.preventDefault();
        navigate(anchor.href, { push: true });
    });

    window.addEventListener('popstate', function () {
        if (!isEnabled()) {
            return;
        }
        var nextPathSearch = window.location.pathname + window.location.search;
        if (nextPathSearch === currentPathSearch) {
            return;
        }
        currentPathSearch = nextPathSearch;
        if (window.merchantRouter && document.getElementById('traderOverview') && window.merchantRouter.canHandle(window.location.href)) {
            if (window.merchantRouter.handlePopState(window.location.href)) {
                return;
            }
        }
        if (canHandle(window.location.href)) {
            navigate(window.location.href, { push: false });
        } else {
            window.location.reload();
        }
    });

    var planetMeta = document.querySelector('meta[name="ogame-planet-id"]');
    if (planetMeta) {
        currentPlanetId = Number(planetMeta.getAttribute('content')) || 0;
    }

    window.OGameXShell = {
        canHandle: canHandle,
        applyPartialResponse: applyPartialResponse,
        navigate: navigate,
        softRefreshOrReload: softRefreshOrReload,
        syncUrl: syncUrl,
        trackInterval: trackInterval,
        trackTimeout: trackTimeout,
        onLeave: onLeave,
        cleanup: cleanup
    };
})();
