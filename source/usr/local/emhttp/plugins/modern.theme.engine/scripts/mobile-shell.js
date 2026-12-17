/* Copyright 2026, Patrick / Community Contributors
 * Mobile AppBar, customizable 4-slot Bottom Nav, 'Mehr' drawer & settings filter.
 */
(function () {
    'use strict';

    var root = document.documentElement;
    if (!root.classList.contains('mte-active') || root.dataset.mteMobile !== '1') {
        return;
    }

    var cfg = window.MTE_CFG || {};
    var T = cfg.i18n || {};
    var M = window.MTE_MOBILE || {};
    var isMobileViewport = M.isMobileViewport || function () {
        return window.matchMedia ? window.matchMedia('(max-width: 767px)').matches : (window.innerWidth || root.clientWidth || 1024) <= 767;
    };
    var createEl = M.createEl || function (tag, className, attrs) {
        var el = document.createElement(tag);
        if (className) el.className = className;
        if (attrs) {
            Object.keys(attrs).forEach(function (k) {
                if (k === 'text') el.textContent = attrs[k];
                else el.setAttribute(k, attrs[k]);
            });
        }
        return el;
    };
    var annotateCardTables = M.annotateCardTables || function () {};
    var wrapWideTables = M.wrapWideTables || function () {};
    var enhanceMobileForms = M.enhanceMobileForms || function () {};
    var refreshMobileTables = M.refreshMobileTables || function () {};
    var closeAllContextMenus = M.closeAllContextMenus || function () {};
    var ensureContextSheetSupport = M.ensureContextSheetSupport || function () {};
    var enhanceTabsExtraControls = M.enhanceTabsExtraControls || function () {};
    var fitMobileStatsCharts = M.fitMobileStatsCharts || function () {};
    var replaceBackToTopScroll = M.replaceBackToTopScroll || function () {};
    var wrapDisplayDiskIo = M.wrapDisplayDiskIo || function () {};
    var installDisplayObserver = M.installDisplayObserver || function () {};

    var sheetEl = null;
    var backdropEl = null;
    var navEl = null;
    var mehrBtn = null;
    var filterInput = null;
    var searchResultsEl = null;
    var serverCardEl = null;
    var navProgressEl = null;
    var navProgressTimer = null;

    function iconForTab(href, label) {
        var p = String(href || '').toLowerCase();
        if (p.indexOf('/dashboard') === 0) return 'fa-dashboard';
        if (p.indexOf('/main') === 0 || p.indexOf('/browse') === 0) return 'fa-hdd-o';
        if (p.indexOf('/share') === 0) return 'fa-folder-open';
        if (p.indexOf('/user') === 0 && p.indexOf('userscript') === -1) return 'fa-users';
        if (p.indexOf('/setting') === 0) return 'fa-cog';
        if (p.indexOf('/plugin') === 0) return 'fa-plug';
        if (p.indexOf('/docker') === 0) return 'fa-cubes';
        if (p.indexOf('/compose') === 0) return 'fa-clone';
        if (p.indexOf('/lxc') === 0) return 'fa-server';
        if (p.indexOf('/vm') === 0) return 'fa-desktop';
        if (p.indexOf('/apps') === 0) return 'fa-th';
        if (p.indexOf('/tool') === 0) return 'fa-wrench';
        if (p.indexOf('/stat') === 0) return 'fa-bar-chart';
        if (p.indexOf('/favorite') === 0) return 'fa-star';
        if (p.indexOf('/userscript') === 0) return 'fa-file-code-o';
        if (p.indexOf('/snapshot') === 0) return 'fa-camera';

        var key = (p + ' ' + String(label || '')).toLowerCase();
        if (key.indexOf('dashboard') !== -1) return 'fa-dashboard';
        if (key.indexOf('/main') !== -1 || key.indexOf('main') !== -1) return 'fa-hdd-o';
        if (key.indexOf('share') !== -1 || key.indexOf('freigab') !== -1) return 'fa-folder-open';
        if (key.indexOf('user') !== -1 || key.indexOf('benutzer') !== -1) return 'fa-users';
        if (key.indexOf('setting') !== -1 || key.indexOf('einstell') !== -1) return 'fa-cog';
        if (key.indexOf('plugin') !== -1 || key.indexOf('erweiter') !== -1) return 'fa-plug';
        if (key.indexOf('docker') !== -1) return 'fa-cubes';
        if (key.indexOf('compose') !== -1) return 'fa-clone';
        if (key.indexOf('lxc') !== -1) return 'fa-server';
        if (key.indexOf('vm') !== -1) return 'fa-desktop';
        if (key.indexOf('apps') !== -1) return 'fa-th';
        if (key.indexOf('tool') !== -1 || key.indexOf('werkzeug') !== -1) return 'fa-wrench';
        if (key.indexOf('stat') !== -1) return 'fa-bar-chart';
        return 'fa-compass';
    }


    function openSheet(focusSearch) {
        if (!sheetEl || !backdropEl) {
            return;
        }
        syncServerStatus();
        var caClose = document.querySelector('.closeMenuButton.menuShowing');
        if (caClose) {
            caClose.click();
        }
        root.classList.add('mte-drawer-open');
        backdropEl.classList.add('is-open');
        sheetEl.classList.add('is-open');
        sheetEl.setAttribute('aria-hidden', 'false');
        if (mehrBtn) {
            mehrBtn.setAttribute('aria-expanded', 'true');
        }
        if (focusSearch && filterInput) {
            setTimeout(function () {
                filterInput.focus();
            }, 180);
        }
    }

    function closeSheet() {
        if (!sheetEl || !backdropEl) {
            return;
        }
        root.classList.remove('mte-drawer-open');
        backdropEl.classList.remove('is-open');
        sheetEl.classList.remove('is-open');
        sheetEl.setAttribute('aria-hidden', 'true');
        if (mehrBtn) {
            mehrBtn.setAttribute('aria-expanded', 'false');
        }
        if (filterInput && document.activeElement === filterInput) {
            filterInput.blur();
        }
    }

    function toggleSheet() {
        if (sheetEl && sheetEl.classList.contains('is-open')) {
            closeSheet();
        } else {
            openSheet(false);
        }
    }

    function postAction(url, bodyObj) {
        var params = new URLSearchParams();
        Object.keys(bodyObj).forEach(function (k) {
            params.set(k, bodyObj[k]);
        });
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-CSRF-TOKEN': cfg.csrf || ''
            },
            body: params.toString()
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data && data.ok) {
                window.location.reload();
            }
        })
        .catch(function () {
            window.location.href = cfg.settingsUrl || '/Settings/ModernThemeEngine';
        });
    }

    function renderSearchSuggestions(query) {
        if (!searchResultsEl) {
            return;
        }
        searchResultsEl.innerHTML = '';
        var q = (query || '').trim().toLowerCase();
        if (!q || !Array.isArray(window.guiSearchSuggestions) || window.guiSearchSuggestions.length === 0) {
            searchResultsEl.hidden = true;
            return;
        }

        var currentSeg = (window.location.pathname.split('/')[1] || 'Dashboard').replace('Browse', 'Main');
        var hits = [];
        for (var i = 0; i < window.guiSearchSuggestions.length && hits.length < 8; i++) {
            var raw = String(window.guiSearchSuggestions[i] || '');
            if (raw.toLowerCase().indexOf(q) !== -1) {
                var parts = raw.split('**');
                var page = parts[0] || '';
                var text = parts[1] || page;
                if (page) {
                    hits.push({ page: page, text: text });
                }
            }
        }

        if (hits.length === 0) {
            searchResultsEl.hidden = true;
            return;
        }

        hits.forEach(function (hit) {
            var targetBase = (currentSeg + '/Settings/Tools').replace(hit.page + '/', '');
            if (targetBase === 'Dashboard/Settings/Tools') {
                targetBase = 'Settings';
            }
            var url = '/' + targetBase + '/' + hit.page;
            var btn = createEl('a', 'mte-search-hit', { href: url });
            var icon = createEl('i', 'fa fa-arrow-right');
            var span = createEl('span', '', { text: hit.text + ' (' + hit.page + ')' });
            btn.appendChild(icon);
            btn.appendChild(span);
            btn.addEventListener('click', function () {
                closeSheet();
            });
            searchResultsEl.appendChild(btn);
        });
        searchResultsEl.hidden = false;
    }

    function applySheetFilter(query) {
        var q = (query || '').trim().toLowerCase();
        if (!sheetEl) {
            return;
        }
        var items = sheetEl.querySelectorAll('[data-mte-filter]');
        for (var i = 0; i < items.length; i++) {
            var txt = items[i].getAttribute('data-mte-filter') || '';
            items[i].hidden = (q !== '' && txt.indexOf(q) === -1);
        }
        renderSearchSuggestions(q);
    }

    function buildBottomNav() {
        var activeEl = document.querySelector('#menu .nav-tile:not(.right) .nav-item.active a');
        var activePath = activeEl ? (activeEl.getAttribute('href') || '') : window.location.pathname;
        var normPath = '/' + (activePath.split('/')[1] || 'Dashboard');
        if (normPath === '/') normPath = '/Dashboard';
        if (normPath === '/Browse') normPath = '/Main';

        var defaultPinned = [
            { label: 'Dashboard', href: '/Dashboard', icon: 'fa-dashboard' },
            { label: 'Main', href: '/Main', icon: 'fa-hdd-o' },
            { label: 'Docker', href: '/Docker', icon: 'fa-cubes' },
            { label: 'Shares', href: '/Shares', icon: 'fa-folder-open' }
        ];
        var pinned = (Array.isArray(cfg.navSlots) && cfg.navSlots.length > 0) ? cfg.navSlots : defaultPinned;

        navEl = createEl('nav', 'mte-mobile-nav', { id: 'mte-mobile-nav', 'aria-label': 'Mobile Navigation' });
        var matchedPinned = false;

        pinned.forEach(function (item) {
            var isMatch = (normPath.toLowerCase() === item.href.toLowerCase());
            if (isMatch) {
                matchedPinned = true;
            }
            var a = createEl('a', 'mte-mobile-nav-btn' + (isMatch ? ' is-active' : ''), { href: item.href });
            a.appendChild(createEl('i', 'fa ' + item.icon));
            a.appendChild(createEl('span', '', { text: item.label }));
            navEl.appendChild(a);
        });

        mehrBtn = createEl('button', 'mte-mobile-nav-btn' + (!matchedPinned ? ' is-active' : ''), {
            type: 'button',
            'aria-expanded': 'false',
            'aria-controls': 'mte-mobile-sheet'
        });
        mehrBtn.appendChild(createEl('i', 'fa fa-th-large'));
        mehrBtn.appendChild(createEl('span', '', { text: T.more || 'More' }));
        var serverNotice = getServerInfo().notice;
        if (serverNotice) {
            mehrBtn.appendChild(createEl('span', 'mte-nav-badge-dot', { 'aria-hidden': 'true' }));
        }
        mehrBtn.addEventListener('click', toggleSheet);
        navEl.appendChild(mehrBtn);

        document.body.appendChild(navEl);
    }

    function getServerInfo() {
        var osHost = document.querySelector('unraid-header-os-version')
            || document.querySelector('#UnraidHeader .uh-version')
            || document.querySelector('#header .unraid-header-boot-version');
        var versionText = '';
        var noticeText = '';
        var noticeHref = '';
        if (osHost) {
            var fullOs = (osHost.textContent || '').replace(/\s+/g, ' ').trim();
            var verMatch = fullOs.match(/\d+\.\d+\.\d+(?:-(?:rc|beta|alpha)[.\w]*)?/i);
            var verNum = verMatch ? verMatch[0] : '';
            versionText = verNum ? ('Unraid ' + verNum) : 'Unraid';

            var btns = osHost.querySelectorAll('button, a, [role="button"], .upgrade_notice');
            for (var i = 0; i < btns.length; i++) {
                var txt = (btns[i].textContent || '').replace(/\s+/g, ' ').trim();
                if (!txt || txt === verNum || txt.indexOf('Unraid') === 0) {
                    continue;
                }
                noticeText = txt;
                if (btns[i].tagName === 'A') {
                    noticeHref = btns[i].getAttribute('href') || '';
                } else {
                    var innerLink = btns[i].closest ? btns[i].closest('a[href]') : null;
                    if (innerLink) {
                        noticeHref = innerLink.getAttribute('href') || '';
                    }
                }
                break;
            }
        }
        var uptimeText = '';
        var profileMeta = document.querySelector('#UserProfile > div:first-child');
        if (profileMeta) {
            var spans = profileMeta.querySelectorAll('span');
            if (spans.length > 0) {
                uptimeText = (spans[0].textContent || '').replace(/\s+/g, ' ').trim();
            }
        }
        if (!uptimeText) {
            var metaHost = document.querySelector('#UnraidHeader .uh-server-status')
                || document.querySelector('#UnraidHeader .uh-meta-right');
            if (metaHost) {
                var metaSpans = metaHost.querySelectorAll('span');
                for (var s = 0; s < metaSpans.length; s++) {
                    var sTxt = (metaSpans[s].textContent || '').replace(/\s+/g, ' ').trim();
                    if (sTxt && sTxt !== '•') {
                        uptimeText = sTxt.split('•')[0].trim();
                        break;
                    }
                }
                if (!uptimeText) {
                    var rawMeta = (metaHost.textContent || '').replace(/\s+/g, ' ').trim();
                    if (rawMeta) {
                        uptimeText = rawMeta.split('•')[0].trim();
                    }
                }
            }
        }
        return {
            version: versionText,
            uptime: uptimeText,
            notice: noticeText,
            noticeHref: noticeHref
        };
    }

    function buildSheet() {
        backdropEl = createEl('div', 'mte-mobile-backdrop', { id: 'mte-mobile-backdrop' });
        backdropEl.addEventListener('click', closeSheet);

        sheetEl = createEl('aside', 'mte-mobile-sheet', {
            id: 'mte-mobile-sheet',
            role: 'dialog',
            'aria-modal': 'true',
            'aria-hidden': 'true',
            'aria-label': T.navTools || 'Navigation & Tools'
        });

        var handle = createEl('div', 'mte-sheet-handle');
        sheetEl.appendChild(handle);

        var head = createEl('div', 'mte-sheet-head');
        head.appendChild(createEl('div', 'mte-sheet-title', { text: T.navTools || 'Navigation & Tools' }));
        var closeBtn = createEl('button', 'mte-sheet-close', { type: 'button', 'aria-label': T.close || 'Close' });
        closeBtn.appendChild(createEl('i', 'fa fa-times'));
        closeBtn.addEventListener('click', closeSheet);
        head.appendChild(closeBtn);
        sheetEl.appendChild(head);

        // Live filter & GUI search
        var searchBox = createEl('div', 'mte-sheet-search-wrap');
        searchBox.appendChild(createEl('i', 'fa fa-search mte-sheet-search-icon'));
        filterInput = createEl('input', 'mte-sheet-search', {
            id: 'mte-mobile-filter',
            type: 'search',
            placeholder: T.searchPh || 'Search section or setting...',
            autocomplete: 'off'
        });
        filterInput.addEventListener('input', function () {
            applySheetFilter(filterInput.value);
        });
        searchBox.appendChild(filterInput);
        sheetEl.appendChild(searchBox);

        searchResultsEl = createEl('div', 'mte-search-results');
        searchResultsEl.hidden = true;
        sheetEl.appendChild(searchResultsEl);

        // Server Status Card (populated & refreshed once Vue mounts)
        serverCardEl = createEl('div', '', { id: 'mte-sheet-server-card' });
        sheetEl.appendChild(serverCardEl);
        syncServerStatus();
        setTimeout(syncServerStatus, 500);

        // Section 1: ALL SECTIONS
        sheetEl.appendChild(createEl('div', 'mte-sheet-section-label', { text: T.allSections || 'ALL SECTIONS' }));
        var grid = createEl('div', 'mte-sheet-grid');
        var tabLinks = document.querySelectorAll('#menu .nav-tile:not(.right) .nav-item');
        var seenHrefs = {};

        for (var i = 0; i < tabLinks.length; i++) {
            var navItem = tabLinks[i];
            if (navItem.style && navItem.style.display === 'none') {
                continue;
            }
            var link = navItem.querySelector('a');
            if (!link) {
                continue;
            }
            var href = link.getAttribute('href') || '#';
            var label = (link.textContent || '').trim();
            if (!label || seenHrefs[href]) {
                continue;
            }
            seenHrefs[href] = true;

            var tile = createEl('a', 'mte-sheet-tile' + (navItem.classList.contains('active') ? ' is-active' : ''), {
                href: href,
                'data-mte-filter': (label + ' ' + href).toLowerCase()
            });
            tile.appendChild(createEl('i', 'fa ' + iconForTab(href, label)));
            tile.appendChild(createEl('span', '', { text: label }));
            tile.addEventListener('click', closeSheet);
            grid.appendChild(tile);
        }
        sheetEl.appendChild(grid);

        // Section 2: SCHNELLAKTIONEN
        var utilItems = document.querySelectorAll('#menu .nav-tile.right .nav-item');
        var actionsWrap = createEl('div', 'mte-sheet-actions');
        var actionCount = 0;

        for (var j = 0; j < utilItems.length; j++) {
            var uItem = utilItems[j];
            if (uItem.classList.contains('ModernThemeBootstrap')) {
                continue;
            }
            if (uItem.style && uItem.style.display === 'none') {
                continue;
            }
            var uLink = uItem.querySelector('a');
            if (!uLink) {
                continue;
            }
            var spanEl = uLink.querySelector('span');
            var uLabel = (uLink.getAttribute('title') || (spanEl ? spanEl.textContent : '') || uLink.textContent || '').trim();
            if (!uLabel) {
                continue;
            }

            var bIcon = uLink.querySelector('b, i');
            var iconCls = 'fa fa-bolt';
            if (bIcon && bIcon.className) {
                iconCls = bIcon.className.replace(/\bsystem\b/g, '').trim();
            }

            var pill = createEl('button', 'mte-action-pill', {
                type: 'button',
                'data-mte-filter': uLabel.toLowerCase()
            });
            pill.appendChild(createEl('b', iconCls));
            pill.appendChild(createEl('span', '', { text: uLabel }));

            (function (origItem, origLink) {
                pill.addEventListener('click', function () {
                    if (origItem.classList.contains('gui_search')) {
                        if (filterInput) {
                            filterInput.focus();
                        }
                        return;
                    }
                    closeSheet();
                    origLink.click();
                });
            })(uItem, uLink);

            actionsWrap.appendChild(pill);
            actionCount++;
        }

        if (actionCount > 0) {
            sheetEl.appendChild(createEl('div', 'mte-sheet-section-label', { text: T.quickActions || 'QUICK ACTIONS' }));
            sheetEl.appendChild(actionsWrap);
        }

        // Section 3: MODERN THEME ENGINE CONTROLS
        sheetEl.appendChild(createEl('div', 'mte-sheet-section-label', { text: 'MODERN THEME ENGINE' }));
        var themeCard = createEl('div', 'mte-sheet-theme-card');

        var topRow = createEl('div', 'mte-sheet-theme-row');
        var toggleBtn = createEl('button', 'mte-theme-toggle-pill', { type: 'button' });
        toggleBtn.appendChild(createEl('i', 'fa fa-paint-brush'));
        toggleBtn.appendChild(createEl('span', '', { text: T.themeTurnOff || 'Theme: ON (Turn off)' }));
        toggleBtn.addEventListener('click', function () {
            toggleBtn.disabled = true;
            postAction('/plugins/modern.theme.engine/include/toggle.php', {
                csrf_token: cfg.csrf || ''
            });
        });

        var settingsLink = createEl('a', 'mte-theme-settings-link', { href: cfg.settingsUrl || '/Settings/ModernThemeEngine' });
        settingsLink.appendChild(createEl('i', 'fa fa-sliders'));
        settingsLink.appendChild(createEl('span', '', { text: T.settings || 'Settings' }));
        settingsLink.addEventListener('click', closeSheet);

        topRow.appendChild(toggleBtn);
        topRow.appendChild(settingsLink);
        themeCard.appendChild(topRow);

        var presetsRow = createEl('div', 'mte-sheet-preset-row');
        var presets = [
            { key: 'obsidian_crimson', label: 'Crimson' },
            { key: 'emerald_forge', label: 'Emerald' },
            { key: 'nord_steel', label: 'Nord' }
        ];
        presets.forEach(function (p) {
            var isCur = (cfg.preset || root.dataset.mtePreset) === p.key;
            var pBtn = createEl('button', 'mte-preset-chip' + (isCur ? ' is-active' : ''), {
                type: 'button',
                text: p.label
            });
            pBtn.addEventListener('click', function () {
                pBtn.disabled = true;
                postAction('/plugins/modern.theme.engine/include/save.php', {
                    csrf_token: cfg.csrf || '',
                    action: 'save',
                    ENABLED: '1',
                    PRESET: p.key
                });
            });
            presetsRow.appendChild(pBtn);
        });
        themeCard.appendChild(presetsRow);
        sheetEl.appendChild(themeCard);

        document.body.appendChild(backdropEl);
        document.body.appendChild(sheetEl);
        attachSheetSwipe();
    }

    function syncServerStatus() {
        var srv = getServerInfo();
        if (mehrBtn) {
            var existingDot = mehrBtn.querySelector('.mte-nav-badge-dot');
            if (srv.notice && !existingDot) {
                mehrBtn.appendChild(createEl('span', 'mte-nav-badge-dot', { 'aria-hidden': 'true' }));
            } else if (!srv.notice && existingDot && existingDot.parentNode) {
                existingDot.parentNode.removeChild(existingDot);
            }
        }
        if (!serverCardEl) {
            return;
        }
        serverCardEl.textContent = '';
        if (!srv.version && !srv.uptime && !srv.notice) {
            serverCardEl.hidden = true;
            return;
        }
        serverCardEl.hidden = false;
        var srvMeta = createEl('div', 'mte-server-card-meta');
        if (srv.version) {
            srvMeta.appendChild(createEl('strong', '', { text: srv.version }));
        }
        if (srv.uptime) {
            srvMeta.appendChild(createEl('span', '', { text: srv.uptime }));
        }
        serverCardEl.appendChild(srvMeta);
        if (srv.notice) {
            var nEl = srv.noticeHref
                ? createEl('a', 'mte-server-notice-pill', { href: srv.noticeHref })
                : createEl('span', 'mte-server-notice-pill');
            nEl.appendChild(createEl('i', 'fa fa-exclamation-triangle'));
            nEl.appendChild(createEl('span', '', { text: srv.notice }));
            serverCardEl.appendChild(nEl);
        }
    }

    function attachSheetSwipe() {
        if (!sheetEl) {
            return;
        }
        var startY = 0;
        var currentDy = 0;
        var tracking = false;

        sheetEl.addEventListener('touchstart', function (e) {
            if (!sheetEl.classList.contains('is-open') || !e.touches || e.touches.length !== 1) {
                tracking = false;
                return;
            }
            var target = e.target;
            var onHeader = target && target.closest && target.closest('.mte-sheet-handle, .mte-sheet-head');
            if (sheetEl.scrollTop <= 0 || onHeader) {
                startY = e.touches[0].clientY;
                currentDy = 0;
                tracking = true;
            } else {
                tracking = false;
            }
        }, { passive: true });

        sheetEl.addEventListener('touchmove', function (e) {
            if (!tracking || !e.touches || e.touches.length !== 1) {
                return;
            }
            var dy = e.touches[0].clientY - startY;
            if (dy > 0) {
                currentDy = dy;
                sheetEl.style.transition = 'none';
                sheetEl.style.transform = 'translate3d(0,' + dy + 'px,0)';
            } else {
                currentDy = 0;
                sheetEl.style.transform = '';
            }
        }, { passive: true });

        function endSwipe() {
            if (!tracking) {
                return;
            }
            tracking = false;
            sheetEl.style.transition = '';
            sheetEl.style.transform = '';
            if (currentDy > 80) {
                closeSheet();
            }
            currentDy = 0;
        }

        sheetEl.addEventListener('touchend', endSwipe, { passive: true });
        sheetEl.addEventListener('touchcancel', endSwipe, { passive: true });
    }

    function enhanceCommunityAppsMobile() {
        var showBtn = document.querySelector('.showMenuButton');
        var closeBtn = document.querySelector('.closeMenuButton');
        if (showBtn && !showBtn.querySelector('.mte-ca-menu-label')) {
            showBtn.appendChild(createEl('span', 'mte-ca-menu-label', { text: T.categories || 'Categories' }));
        }
        if (closeBtn && !closeBtn.querySelector('.mte-ca-menu-label')) {
            closeBtn.appendChild(createEl('span', 'mte-ca-menu-label', { text: T.close || 'Close' }));
        }
    }

    function injectHeaderSearchTrigger() {
        var header = document.getElementById('header');
        if (!header || header.querySelector('.mte-mobile-header-search')) {
            return;
        }
        var btn = createEl('button', 'mte-mobile-header-search', {
            type: 'button',
            'aria-label': T.openSearchAria || 'Open search and menu',
            title: T.openSearchTitle || 'Search & Menu'
        });
        btn.appendChild(createEl('i', 'fa fa-search'));
        btn.addEventListener('click', function () {
            openSheet(true);
        });

        var profile = header.querySelector('unraid-user-profile') || header.querySelector('unraid-header');
        if (profile && profile.parentElement === header) {
            header.insertBefore(btn, profile);
        } else {
            header.appendChild(btn);
        }
    }

    function buildAppTopBar() {
        var header = document.getElementById('header');
        if (!header || document.getElementById('mte-appbar-left')) {
            return;
        }
        var rawSegs = (window.location.pathname || '/').split('/').filter(Boolean);
        var isSubpage = rawSegs.length >= 2;
        var parentHref = isSubpage ? ('/' + rawSegs[0]) : '';

        var rootLabels = {
            dashboard: 'Dashboard',
            main: 'Main',
            docker: 'Docker',
            shares: T.lblShares || 'Shares',
            settings: T.lblSettings || 'Settings',
            tools: T.lblTools || 'Tools',
            apps: 'Apps',
            plugins: 'Plugins',
            vms: 'VMs',
            lxc: 'LXC',
            stats: 'Stats',
            favorites: 'Favorites',
            userscripts: 'User Scripts',
            snapshot: 'Snapshots',
            users: T.lblUsers || 'Users'
        };

        var titleText = '';
        if (isSubpage) {
            var lowerPath = (window.location.pathname || '').toLowerCase();
            var isDeviceOrBoot = lowerPath.indexOf('/main/device') === 0 || lowerPath.indexOf('/main/boot') === 0;
            var firstTabBtn = document.querySelector('#displaybox nav.tabs button[role="tab"]');
            var firstTitle = document.querySelector('#displaybox div.title');
            var titleInsideFormFlow = false;
            if (firstTitle && firstTabBtn) {
                var panel = firstTitle.closest('[role="tabpanel"]');
                if (panel && panel.querySelector('form, dl')) {
                    var firstForm = panel.querySelector('form, dl');
                    if (firstForm && (firstForm.compareDocumentPosition(firstTitle) & Node.DOCUMENT_POSITION_FOLLOWING)) {
                        titleInsideFormFlow = true;
                    }
                }
            }
            if (firstTabBtn && (isDeviceOrBoot || titleInsideFormFlow)) {
                var tabRaw = (firstTabBtn.textContent || '').replace(/\s+/g, ' ').trim();
                tabRaw = tabRaw.replace(/\s+(Einstellungen|Settings)$/i, '').trim();
                if (tabRaw) {
                    titleText = tabRaw;
                }
            }
            if (!titleText && isDeviceOrBoot) {
                try {
                    titleText = (new URLSearchParams(window.location.search).get('name') || '').trim();
                } catch (err) {}
            }
            if (!titleText && firstTitle) {
                var cloned = firstTitle.cloneNode(true);
                var rightSpan = cloned.querySelector('span.right, .right');
                if (rightSpan && rightSpan.parentNode) {
                    rightSpan.parentNode.removeChild(rightSpan);
                }
                titleText = (cloned.textContent || '').replace(/\s+/g, ' ').replace(/Status\s*:.*$/i, '').trim();
            }
            if (!titleText) {
                var docParts = (document.title || '').split('/');
                titleText = (docParts.length > 1 ? docParts.slice(1).join(' / ') : rawSegs[rawSegs.length - 1]).trim();
            }
        } else {
            var activeLink = document.querySelector('#menu .nav-tile:not(.right) .nav-item.active a');
            if (activeLink) {
                titleText = (activeLink.textContent || '').replace(/\s+/g, ' ').trim();
            }
            if (!titleText) {
                var segKey = (rawSegs[0] || 'dashboard').toLowerCase();
                titleText = rootLabels[segKey] || (rawSegs[0] || 'Unraid');
            }
        }

        var leftWrap = createEl('div', '', { id: 'mte-appbar-left' });
        if (isSubpage && parentHref) {
            var backLink = createEl('a', 'mte-appbar-back', {
                href: parentHref,
                'aria-label': T.back || 'Back',
                title: T.back || 'Back'
            });
            backLink.appendChild(createEl('i', 'fa fa-chevron-left'));
            leftWrap.appendChild(backLink);
        } else {
            var crest = createEl('span', 'mte-appbar-crest', { 'aria-hidden': 'true' });
            crest.appendChild(createEl('i', 'fa fa-th-large'));
            leftWrap.appendChild(crest);
        }
        leftWrap.appendChild(createEl('span', 'mte-appbar-title', { text: titleText || 'Unraid' }));
        header.insertBefore(leftWrap, header.firstChild);
    }

    function buildSettingsFilter() {
        var panels = document.querySelectorAll('#displaybox div.Panels div.Panel');
        if (panels.length < 6 || document.getElementById('mte-settings-filter')) {
            return;
        }
        var host = document.querySelector('#displaybox > .content') || document.getElementById('displaybox');
        if (!host) {
            return;
        }

        var wrap = createEl('div', '', { id: 'mte-settings-filter' });
        wrap.appendChild(createEl('i', 'fa fa-search'));
        var input = createEl('input', 'mte-settings-filter-input', {
            type: 'search',
            placeholder: T.filterPh || 'Filter settings or tools...',
            autocomplete: 'off',
            'aria-label': T.filterPh || 'Filter settings or tools'
        });
        var clearBtn = createEl('button', 'mte-settings-filter-clear', {
            type: 'button',
            'aria-label': T.clearFilter || 'Clear filter'
        });
        clearBtn.hidden = true;
        clearBtn.appendChild(createEl('i', 'fa fa-times'));

        function applyPanelFilter(val) {
            var q = (val || '').trim().toLowerCase();
            clearBtn.hidden = (q === '');
            var boxes = host.querySelectorAll('div.Panels');
            for (var b = 0; b < boxes.length; b++) {
                var box = boxes[b];
                var items = box.querySelectorAll('div.Panel');
                var anyVisible = false;
                for (var p = 0; p < items.length; p++) {
                    var panel = items[p];
                    var txt = ((panel.textContent || '') + ' ' + ((panel.querySelector('a') || {}).getAttribute ? (panel.querySelector('a').getAttribute('href') || '') : '')).toLowerCase();
                    var hide = (q !== '' && txt.indexOf(q) === -1);
                    panel.hidden = hide;
                    if (!hide) {
                        anyVisible = true;
                    }
                }
                box.hidden = !anyVisible;
                var prev = box.previousElementSibling;
                if (prev && prev.classList && prev.classList.contains('title')) {
                    prev.hidden = !anyVisible;
                }
            }
        }

        input.addEventListener('input', function () {
            applyPanelFilter(input.value);
        });
        clearBtn.addEventListener('click', function () {
            input.value = '';
            applyPanelFilter('');
            input.focus();
        });

        wrap.appendChild(input);
        wrap.appendChild(clearBtn);
        host.insertBefore(wrap, host.firstChild);
    }


    function showNavProgress() {
        if (!navProgressEl) {
            return;
        }
        if (navProgressTimer) {
            clearTimeout(navProgressTimer);
        }
        navProgressEl.classList.add('is-loading');
        navProgressTimer = setTimeout(function () {
            navProgressEl.classList.remove('is-loading');
        }, 6000);
    }

    function hideNavProgress() {
        if (navProgressTimer) {
            clearTimeout(navProgressTimer);
            navProgressTimer = null;
        }
        if (navProgressEl) {
            navProgressEl.classList.remove('is-loading');
        }
    }

    function installNavProgressBar() {
        if (document.getElementById('mte-nav-progress')) {
            return;
        }
        navProgressEl = createEl('div', '', { id: 'mte-nav-progress', 'aria-hidden': 'true' });
        document.body.appendChild(navProgressEl);

        document.addEventListener('click', function (e) {
            if (!isMobileViewport() || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                return;
            }
            var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
            if (!a) {
                return;
            }
            if ((a.target && a.target !== '_self') || a.hasAttribute('download')) {
                return;
            }
            var rawHref = (a.getAttribute('href') || '').trim();
            if (!rawHref || rawHref.charAt(0) === '#' || rawHref.toLowerCase().indexOf('javascript:') === 0) {
                return;
            }
            if (a.origin !== window.location.origin) {
                return;
            }
            if (a.pathname === window.location.pathname && a.search === window.location.search) {
                return;
            }
            showNavProgress();
        }, false);

        document.addEventListener('submit', function (e) {
            if (!isMobileViewport() || e.defaultPrevented) {
                return;
            }
            var form = e.target;
            if (!form || form.getAttribute('onsubmit') === 'return false;' || form.getAttribute('target') === 'progressFrame') {
                return;
            }
            showNavProgress();
        }, false);

        window.addEventListener('pageshow', hideNavProgress);
    }


    function init() {
        ensureContextSheetSupport();
        refreshMobileTables();
        buildAppTopBar();
        buildSettingsFilter();
        enhanceMobileForms();
        enhanceTabsExtraControls();
        installNavProgressBar();
        buildBottomNav();
        buildSheet();
        enhanceCommunityAppsMobile();

        if (isMobileViewport()) {
            var moveEnds = document.querySelectorAll('a.move_to_end, .move_to_end');
            for (var me = 0; me < moveEnds.length; me++) {
                if (moveEnds[me].parentNode) {
                    moveEnds[me].parentNode.removeChild(moveEnds[me]);
                }
            }
            replaceBackToTopScroll();
            wrapDisplayDiskIo();
            if (window.jQuery) {
                window.jQuery(enhanceTabsExtraControls);
            }
            setTimeout(function () {
                replaceBackToTopScroll();
                wrapDisplayDiskIo();
                enhanceTabsExtraControls();
                fitMobileStatsCharts();
            }, 150);
            setTimeout(function () {
                enhanceTabsExtraControls();
                annotateCardTables();
                wrapWideTables();
                fitMobileStatsCharts();
            }, 700);
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                if (sheetEl && sheetEl.classList.contains('is-open')) {
                    closeSheet();
                }
                closeAllContextMenus();
            }
        });

        installDisplayObserver();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
