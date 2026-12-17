/* Copyright 2026, Patrick / Community Contributors
 * Mobile table cards, Nchan scroll guard, live tbody patcher & action sheet triggers.
 */
(function () {
    'use strict';

    var root = document.documentElement;
    if (!root.classList.contains('mte-active') || root.dataset.mteMobile !== '1') {
        return;
    }

    var cfg = window.MTE_CFG || {};
    var T = cfg.i18n || {};
    var CARD_TABLE_SELECTOR = [
        'table#docker_containers',
        'table#kvm_table',
        'table#vmstats',
        'table#plugin_table',
        'table#lxc_table',
        'table#snapshot_table',
        'table.disk_status',
        'table.share_status',
        'table.usb_mounts',
        'table.samba_mounts',
        'table.usb_absent',
        'table.plugins'
    ].join(', ');

    var TABLE_SELECTOR = [
        'table.tablesorter',
        'table.disk_status',
        'table.share_status',
        'table.usb_mounts',
        'table.samba_mounts',
        'table.usb_absent',
        'table.unraid',
        'table.kvmlist',
        'table.docker_readmore',
        'table#docker_containers',
        'table#kvm_table',
        'table#vmstats',
        'table.indexer',
        'table.t1'
    ].join(', ');

    var wrapping = false;
    var displayObserver = null;
    var ctxBackdropEl = null;
    var customSheetEl = null;
    var activeCtxTitle = '';
    var ctxSyncTimer = null;

    var DEFERRABLE_NCHAN_RE = /^\/sub\/(devices|update1|update2|update3|dockerload|vm_usage|vm_dashusage|apcups|temperature|wireguard|paritymonitor|arraymonitor|mymonitor|wlan0)\b/;
    var touchActive = false;
    var touchFailsafeTimer = null;
    var touchCooldownUntil = 0;
    var scrollActive = false;
    var scrollSettleTimer = null;
    var flushTimer = null;
    var pendingNchan = [];
    var pendingTbodyHtml = [];
    var pausedCharts = false;
    var bttReplaced = false;

    function isMobileViewport() {
        if (window.matchMedia) {
            return window.matchMedia('(max-width: 767px)').matches;
        }
        return (window.innerWidth || root.clientWidth || 1024) <= 767;
    }

    function isUserScrolling() {
        return touchActive || scrollActive || (Date.now() < touchCooldownUntil);
    }

    function createEl(tag, className, attrs) {
        var el = document.createElement(tag);
        if (className) {
            el.className = className;
        }
        if (attrs) {
            Object.keys(attrs).forEach(function (k) {
                if (k === 'text') {
                    el.textContent = attrs[k];
                } else {
                    el.setAttribute(k, attrs[k]);
                }
            });
        }
        return el;
    }


    function getTableHeaders(table) {
        var headers = table._mteHeaders;
        if (!headers || headers.length === 0) {
            headers = [];
            var headRow = (table.tHead && table.tHead.rows && table.tHead.rows.length > 0) ? table.tHead.rows[0] : null;
            if (headRow && headRow.cells) {
                for (var h = 0; h < headRow.cells.length; h++) {
                    headers.push((headRow.cells[h].textContent || '').replace(/\s+/g, ' ').trim());
                }
            }
            if (headers.length > 0) {
                table._mteHeaders = headers;
            }
        }
        return headers;
    }

    function updateCellMeta(td, label, colPos) {
        var colStr = String(colPos + 1);
        if (td.getAttribute('data-mte-col') !== colStr) {
            td.setAttribute('data-mte-col', colStr);
        }
        if (td.getAttribute('data-mte-label') !== label) {
            td.setAttribute('data-mte-label', label);
        }
        var textEmpty = !(td.textContent || '').replace(/\s+/g, '');
        var hasWidget = td.querySelector('input, button, select, textarea, a, img, svg, i, .usage-disk, .usage-bar, .switch-button-background') !== null;
        if (colPos > 0 && textEmpty && !hasWidget) {
            if (td.getAttribute('data-mte-empty') !== '1') {
                td.setAttribute('data-mte-empty', '1');
            }
        } else if (td.hasAttribute('data-mte-empty')) {
            td.removeAttribute('data-mte-empty');
        }
    }

    function annotateCardTable(table) {
        if (!table || table.classList.contains('dashboard') || table.closest('.sidenav') || (table.parentElement && table.parentElement.closest('table'))) {
            return;
        }
        if (!table.classList.contains('mte-mobile-cards')) {
            table.classList.add('mte-mobile-cards');
        }

        var headers = getTableHeaders(table);

        var bodies = table.tBodies;
        for (var b = 0; b < bodies.length; b++) {
            var rows = bodies[b].rows;
            for (var r = 0; r < rows.length; r++) {
                var tr = rows[r];
                if (tr.classList.contains('tr_last') && !tr.classList.contains('mte-card-summary')) {
                    tr.classList.add('mte-card-summary');
                }
                var cells = tr.cells;
                if (!cells || cells.length === 0) {
                    continue;
                }
                var rowHasContent = false;
                for (var rc = 0; rc < cells.length; rc++) {
                    var cCell = cells[rc];
                    if ((cCell.textContent || '').replace(/\s+/g, '').length > 0 ||
                        cCell.querySelector('input, button, select, textarea, a, img, svg, i, .usage-disk, .usage-bar, .switch-button-background') !== null) {
                        rowHasContent = true;
                        break;
                    }
                }
                if (!rowHasContent) {
                    if (!tr.classList.contains('mte-card-empty-row')) {
                        tr.classList.add('mte-card-empty-row');
                    }
                    continue;
                } else if (tr.classList.contains('mte-card-empty-row')) {
                    tr.classList.remove('mte-card-empty-row');
                }
                if (cells.length === 1 && cells[0].colSpan > 1) {
                    if (!tr.classList.contains('mte-card-fullrow')) {
                        tr.classList.add('mte-card-fullrow');
                    }
                    if (cells[0].hasAttribute('data-mte-label')) {
                        cells[0].removeAttribute('data-mte-label');
                    }
                    if (cells[0].hasAttribute('data-mte-empty')) {
                        cells[0].removeAttribute('data-mte-empty');
                    }
                    if (cells[0].hasAttribute('data-mte-col')) {
                        cells[0].removeAttribute('data-mte-col');
                    }
                    continue;
                }
                if (tr.classList.contains('mte-card-fullrow')) {
                    tr.classList.remove('mte-card-fullrow');
                }

                var colPos = 0;
                for (var c = 0; c < cells.length; c++) {
                    var td = cells[c];
                    updateCellMeta(td, headers[colPos] || '', colPos);
                    colPos += (td.colSpan && td.colSpan > 1) ? td.colSpan : 1;
                }
                enhanceCardActionTrigger(tr, table);
            }
        }
    }

    function detectExtraCardTables(container) {
        var tables = container.querySelectorAll('table');
        for (var i = 0; i < tables.length; i++) {
            var t = tables[i];
            if (t.classList.contains('dashboard') || t.closest('.sidenav') || (t.parentElement && t.parentElement.closest('table'))) {
                continue;
            }
            if (!t.id && t.classList.contains('tablesorter') && t.classList.contains('shift')) {
                var headTxt = (t.tHead ? t.tHead.textContent : '') || '';
                if (headTxt.indexOf('Stack') !== -1 || t.querySelector('.combo-btn-group')) {
                    if (!t.classList.contains('mte-compose-table')) {
                        t.classList.add('mte-compose-table');
                    }
                    annotateCardTable(t);
                    continue;
                }
            }
            if (!t.id && !t.classList.contains('mte-mobile-cards') && t.querySelector('.ca_nameEdit, select.schedule')) {
                t.classList.add('mte-userscripts-table');
                t._mteHeaders = Array.isArray(T.usHeaders) ? T.usHeaders : ['Script', 'Run', 'Background', 'Schedule', 'Cron', 'Log', 'Status'];
                annotateCardTable(t);
                continue;
            }
            if (t.querySelector('#disk_attributes')) {
                if (!t.classList.contains('mte-smart-table')) {
                    t.classList.add('mte-smart-table', 'mte-smart-attrs-table');
                }
                annotateCardTable(t);
                continue;
            }
            if (t.querySelector('#disk_identify')) {
                if (!t.classList.contains('mte-smart-table')) {
                    t.classList.add('mte-smart-table', 'mte-smart-kv-table');
                }
                annotateCardTable(t);
                continue;
            }
            if (t.id === 'disk_capabilities_table') {
                if (!t.classList.contains('mte-smart-table')) {
                    t.classList.add('mte-smart-table', 'mte-smart-cap-table');
                }
                annotateCardTable(t);
            }
        }
    }

    function annotateCardTables() {
        if (wrapping) {
            return;
        }
        wrapping = true;
        try {
            var container = document.getElementById('displaybox') || document.body;
            if (!container) {
                return;
            }
            detectExtraCardTables(container);
            var tables = container.querySelectorAll(CARD_TABLE_SELECTOR);
            for (var i = 0; i < tables.length; i++) {
                annotateCardTable(tables[i]);
            }
        } finally {
            if (displayObserver) {
                displayObserver.takeRecords();
            }
            wrapping = false;
        }
    }

    function wrapWideTables() {
        if (wrapping) {
            return;
        }
        wrapping = true;
        try {
            var container = document.getElementById('displaybox') || document.body;
            if (!container) {
                return;
            }
            var tables = container.querySelectorAll(TABLE_SELECTOR);
            for (var i = 0; i < tables.length; i++) {
                var table = tables[i];
                if (table.classList.contains('mte-mobile-cards') || (table.matches && table.matches(CARD_TABLE_SELECTOR))) {
                    continue;
                }
                if (table.classList.contains('dashboard') || table.classList.contains('array_status') || table.classList.contains('ArrayOperation-Table') || table.classList.contains('popupTable') || table.classList.contains('repoTable') || table.closest('.sidenav')) {
                    continue;
                }
                if (table.parentElement && table.parentElement.closest('table')) {
                    continue;
                }
                var parent = table.parentElement;
                if (!parent || parent.classList.contains('mte-table-scroll')) {
                    continue;
                }
                var ox = window.getComputedStyle ? window.getComputedStyle(parent).overflowX : '';
                if (ox === 'auto' || ox === 'scroll') {
                    continue;
                }
                var wrapper = document.createElement('div');
                wrapper.className = 'mte-table-scroll';
                parent.insertBefore(wrapper, table);
                wrapper.appendChild(table);
            }
        } finally {
            if (displayObserver) {
                displayObserver.takeRecords();
            }
            wrapping = false;
        }
    }

    function enhanceMobileForms() {
        var dls = document.querySelectorAll('#displaybox dl');
        for (var i = 0; i < dls.length; i++) {
            var dl = dls[i];
            var dt = dl.querySelector(':scope > dt');
            var dd = dl.querySelector(':scope > dd');
            if (!dt) {
                continue;
            }
            var dtClean = (dt.textContent || '').replace(/\u00a0/g, ' ').trim();
            var dtHasWidget = dt.querySelector('input, button, select, img, svg') !== null;
            var dtEmpty = (!dtClean && !dtHasWidget);
            if (dtEmpty) {
                dt.classList.add('mte-dt-empty');
            }
            if (dtEmpty && dd) {
                var hasActionBtn = dd.querySelector('input[type="submit"], input[type="button"], button') !== null;
                var hasDataInput = dd.querySelector('input[type="text"], input[type="password"], input[type="number"], input[type="email"], input[type="url"], input[type="search"], select, textarea') !== null;
                if (hasActionBtn && !hasDataInput) {
                    dl.classList.add('mte-form-actions-dl');
                }
            }
        }
    }


    function refreshMobileTables() {
        annotateCardTables();
        wrapWideTables();
    }

    function pauseDashboardCharts() {
        if (pausedCharts || !isMobileViewport()) {
            return;
        }
        var didPause = false;
        if (window.cpuchart && typeof window.cpuchart.stop === 'function' && typeof window.cpuchart.start === 'function') {
            try { window.cpuchart.stop(); didPause = true; } catch (e) {}
        }
        if (window.netchart && typeof window.netchart.stop === 'function' && typeof window.netchart.start === 'function') {
            try { window.netchart.stop(); didPause = true; } catch (e) {}
        }
        if (didPause) {
            pausedCharts = true;
        }
    }

    function resumeDashboardCharts() {
        if (!pausedCharts) {
            return;
        }
        pausedCharts = false;
        if (window.cpuchart && typeof window.cpuchart.start === 'function') {
            try { window.cpuchart.start(); } catch (e) {}
        }
        if (window.netchart && typeof window.netchart.start === 'function') {
            try { window.netchart.start(); } catch (e) {}
        }
    }

    function installPassiveTouchDefault() {
        if (typeof EventTarget === 'undefined' || !EventTarget.prototype || typeof EventTarget.prototype.addEventListener !== 'function') {
            return;
        }
        var origAdd = EventTarget.prototype.addEventListener;
        if (origAdd._mteWrapped) {
            return;
        }
        var wrappedAdd = function (type, listener, options) {
            if (
                (type === 'touchstart' || type === 'touchmove') &&
                isMobileViewport() &&
                (this === window || this === document || this === document.documentElement || (document.body && this === document.body))
            ) {
                if (options === undefined || typeof options === 'boolean') {
                    options = { capture: Boolean(options), passive: true };
                } else if (options && typeof options === 'object' && options.passive === undefined) {
                    var cloned = { passive: true };
                    if (options.capture !== undefined) cloned.capture = Boolean(options.capture);
                    if (options.once !== undefined) cloned.once = Boolean(options.once);
                    if (options.signal !== undefined) cloned.signal = options.signal;
                    options = cloned;
                }
            }
            return origAdd.call(this, type, listener, options);
        };
        wrappedAdd._mteWrapped = true;
        EventTarget.prototype.addEventListener = wrappedAdd;
    }

    function installMobileIntervalGuard() {
        if (typeof window.setInterval !== 'function' || window.setInterval._mteWrapped) {
            return;
        }
        var origSetInterval = window.setInterval;
        var wrappedSetInterval = function (fn, delay) {
            if (
                isMobileViewport() &&
                delay === 250 &&
                typeof fn === 'function' &&
                String(fn).indexOf('move_to_end') !== -1
            ) {
                return 0;
            }
            return origSetInterval.apply(this, arguments);
        };
        wrappedSetInterval._mteWrapped = true;
        window.setInterval = wrappedSetInterval;
    }

    function scheduleFlush(delayMs) {
        if (flushTimer) {
            clearTimeout(flushTimer);
        }
        flushTimer = setTimeout(function () {
            flushTimer = null;
            if (isUserScrolling()) {
                scheduleFlush(150);
                return;
            }
            flushPendingUpdates();
        }, typeof delayMs === 'number' ? delayMs : 360);
    }

    function installScrollTracker() {
        function resetTouchState(ev, isCancel) {
            if (ev && ev.touches && ev.touches.length > 0) {
                return;
            }
            if (touchFailsafeTimer) {
                clearTimeout(touchFailsafeTimer);
                touchFailsafeTimer = null;
            }
            touchActive = false;
            var cool = isCancel ? 750 : 400;
            touchCooldownUntil = Math.max(touchCooldownUntil, Date.now() + cool);
            scheduleFlush(cool + 10);
        }

        function markTouchActive() {
            touchActive = true;
            pauseDashboardCharts();
            if (touchFailsafeTimer) {
                clearTimeout(touchFailsafeTimer);
            }
            touchFailsafeTimer = setTimeout(function () {
                touchFailsafeTimer = null;
                touchActive = false;
                touchCooldownUntil = 0;
                scheduleFlush(50);
            }, 4000);
        }

        window.addEventListener('touchstart', markTouchActive, { passive: true, capture: true });
        window.addEventListener('touchmove', markTouchActive, { passive: true, capture: true });
        window.addEventListener('touchend', function (ev) { resetTouchState(ev, false); }, { passive: true, capture: true });
        window.addEventListener('touchcancel', function (ev) { resetTouchState(ev, true); }, { passive: true, capture: true });

        window.addEventListener('scroll', function () {
            scrollActive = true;
            pauseDashboardCharts();
            if (scrollSettleTimer) {
                clearTimeout(scrollSettleTimer);
            }
            scrollSettleTimer = setTimeout(function () {
                scrollSettleTimer = null;
                scrollActive = false;
                scheduleFlush(40);
            }, 450);
        }, { passive: true, capture: true });

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                touchActive = false;
                scrollActive = false;
                touchCooldownUntil = 0;
                scheduleFlush(50);
            }
        });
    }

    function installNchanScrollGuard() {
        if (typeof window.NchanSubscriber !== 'function' || !window.NchanSubscriber.prototype) {
            return;
        }
        var proto = window.NchanSubscriber.prototype;
        if (typeof proto.emit !== 'function' || proto.emit._mteWrapped) {
            return;
        }
        var origEmit = proto.emit;
        proto.emit._mteOrig = origEmit;

        var wrappedEmit = function (eventName) {
            if (
                eventName === 'message' &&
                isMobileViewport() &&
                typeof this.url === 'string' &&
                DEFERRABLE_NCHAN_RE.test(this.url) &&
                isUserScrolling()
            ) {
                var meta = arguments[2];
                var chan = (meta && meta.id) ? (typeof meta.id.channel === 'function' ? String(meta.id.channel()) : String(meta.id)) : '0';
                var argsCopy = Array.prototype.slice.call(arguments);
                var updated = false;
                for (var i = 0; i < pendingNchan.length; i++) {
                    if (pendingNchan[i].sub === this && pendingNchan[i].chan === chan) {
                        pendingNchan[i].args = argsCopy;
                        updated = true;
                        break;
                    }
                }
                if (!updated) {
                    pendingNchan.push({ sub: this, chan: chan, args: argsCopy });
                }
                scheduleFlush(360);
                return this;
            }
            return origEmit.apply(this, arguments);
        };
        wrappedEmit._mteWrapped = true;
        wrappedEmit._mteOrig = origEmit;
        proto.emit = wrappedEmit;
    }

    function isLiveCardTbody(el) {
        if (!el || el.nodeType !== 1 || el.tagName !== 'TBODY') {
            return false;
        }
        var table = el.parentNode;
        if (!table || table.tagName !== 'TABLE') {
            return false;
        }
        if (table.classList.contains('dashboard') || table.closest('.sidenav')) {
            return false;
        }
        return table.classList.contains('mte-mobile-cards') || (table.matches && table.matches(CARD_TABLE_SELECTOR));
    }

    function hasPopulatedRows(tbody) {
        if (!tbody || !tbody.rows || tbody.rows.length === 0) {
            return false;
        }
        for (var i = 0; i < tbody.rows.length; i++) {
            var row = tbody.rows[i];
            if (!row.cells || row.cells.length === 0) {
                continue;
            }
            if (!(row.cells.length === 1 && row.cells[0].colSpan > 1 && !(row.cells[0].textContent || '').trim())) {
                return true;
            }
        }
        return false;
    }

    function canPatchInPlace(curTbody, newTbody) {
        if (!hasPopulatedRows(curTbody) || curTbody.rows.length !== newTbody.rows.length) {
            return false;
        }
        for (var r = 0; r < curTbody.rows.length; r++) {
            var cr = curTbody.rows[r];
            var nr = newTbody.rows[r];
            if (!cr.cells || !nr.cells || cr.cells.length === 0 || cr.cells.length !== nr.cells.length) {
                return false;
            }
            for (var c = 0; c < cr.cells.length; c++) {
                if (cr.cells[c].tagName !== nr.cells[c].tagName || cr.cells[c].colSpan !== nr.cells[c].colSpan) {
                    return false;
                }
            }
        }
        return true;
    }

    function syncElementAttrs(curEl, newEl, skipNames, preserveDisplay) {
        var skipMap = {};
        if (skipNames) {
            for (var s = 0; s < skipNames.length; s++) {
                skipMap[skipNames[s]] = true;
            }
        }
        var oldAttrs = curEl.attributes;
        for (var i = oldAttrs.length - 1; i >= 0; i--) {
            var name = oldAttrs[i].name;
            if (skipMap[name] || (preserveDisplay && name === 'style')) {
                continue;
            }
            if (!newEl.hasAttribute(name)) {
                curEl.removeAttribute(name);
            }
        }
        var newAttrs = newEl.attributes;
        for (var j = 0; j < newAttrs.length; j++) {
            var attr = newAttrs[j];
            if (skipMap[attr.name]) {
                continue;
            }
            if (attr.name === 'class') {
                var targetCls = attr.value;
                if (curEl.classList.contains('mte-card-summary') && targetCls.indexOf('mte-card-summary') === -1) {
                    targetCls = (targetCls ? targetCls + ' ' : '') + 'mte-card-summary';
                }
                if (curEl.classList.contains('mte-card-fullrow') && targetCls.indexOf('mte-card-fullrow') === -1) {
                    targetCls = (targetCls ? targetCls + ' ' : '') + 'mte-card-fullrow';
                }
                if (curEl.classList.contains('mte-has-action-btn') && targetCls.indexOf('mte-has-action-btn') === -1) {
                    targetCls = (targetCls ? targetCls + ' ' : '') + 'mte-has-action-btn';
                }
                if (curEl.className !== targetCls) {
                    curEl.className = targetCls;
                }
                continue;
            }
            if (preserveDisplay && attr.name === 'style') {
                continue;
            }
            if (curEl.getAttribute(attr.name) !== attr.value) {
                curEl.setAttribute(attr.name, attr.value);
            }
        }
    }

    function applyDiskIoDisplay(container, showDiskIo) {
        var spans = container.querySelectorAll('span.diskio, span.number');
        for (var i = 0; i < spans.length; i++) {
            var sp = spans[i];
            var target = sp.classList.contains('diskio')
                ? (showDiskIo ? 'inline' : 'none')
                : (showDiskIo ? 'none' : 'inline');
            if (sp.style.display !== target) {
                sp.style.display = target;
            }
        }
    }

    function patchCellContent(curTd, newTd, showDiskIo) {
        var rawHtml = newTd.innerHTML;
        var hasDiskIoToggle = newTd.querySelector('span.diskio, span.number') !== null;
        if (curTd._mteRawHtml === rawHtml) {
            if (hasDiskIoToggle) {
                applyDiskIoDisplay(curTd, showDiskIo);
            }
            return;
        }
        if (hasDiskIoToggle) {
            applyDiskIoDisplay(newTd, showDiskIo);
        }

        if (
            curTd.childNodes.length === 1 &&
            curTd.firstChild.nodeType === 3 &&
            newTd.childNodes.length === 1 &&
            newTd.firstChild.nodeType === 3
        ) {
            if (curTd.firstChild.nodeValue !== newTd.firstChild.nodeValue) {
                curTd.firstChild.nodeValue = newTd.firstChild.nodeValue;
            }
            curTd._mteRawHtml = rawHtml;
            return;
        }

        var flatMatch = (curTd.childNodes.length === newTd.childNodes.length && curTd.childNodes.length > 0);
        if (flatMatch) {
            for (var ci = 0; ci < curTd.childNodes.length; ci++) {
                var cn = curTd.childNodes[ci];
                var nn = newTd.childNodes[ci];
                if (cn.nodeType !== nn.nodeType) {
                    flatMatch = false;
                    break;
                }
                if (cn.nodeType === 1) {
                    if (
                        cn.tagName !== nn.tagName ||
                        cn.className !== nn.className ||
                        cn.children.length > 0 ||
                        nn.children.length > 0 ||
                        cn.childNodes.length > 1 ||
                        nn.childNodes.length > 1
                    ) {
                        flatMatch = false;
                        break;
                    }
                    if ((cn.firstChild && cn.firstChild.nodeType !== 3) || (nn.firstChild && nn.firstChild.nodeType !== 3)) {
                        flatMatch = false;
                        break;
                    }
                } else if (cn.nodeType !== 3) {
                    flatMatch = false;
                    break;
                }
            }
        }

        if (flatMatch) {
            for (var k = 0; k < curTd.childNodes.length; k++) {
                var cNode = curTd.childNodes[k];
                var nNode = newTd.childNodes[k];
                if (cNode.nodeType === 3) {
                    if (cNode.nodeValue !== nNode.nodeValue) {
                        cNode.nodeValue = nNode.nodeValue;
                    }
                } else {
                    syncElementAttrs(cNode, nNode, [], false);
                    if (cNode.textContent !== nNode.textContent) {
                        cNode.textContent = nNode.textContent;
                    }
                }
            }
            curTd._mteRawHtml = rawHtml;
            return;
        }

        curTd.innerHTML = newTd.innerHTML;
        curTd._mteRawHtml = rawHtml;
    }

    var origJqHtml = null;

    function applyTbodyHtml(tbody, htmlString, fromDeferred) {
        if (!tbody || !tbody.parentNode || !origJqHtml) {
            return;
        }
        if (tbody._mteLastHtml === htmlString && hasPopulatedRows(tbody)) {
            return;
        }
        var $tbody = window.jQuery(tbody);
        var table = tbody.parentNode;

        if (/<script[\s>]/i.test(htmlString)) {
            origJqHtml.call($tbody, htmlString);
            wrapping = true;
            try {
                annotateCardTable(table);
            } finally {
                if (displayObserver) {
                    displayObserver.takeRecords();
                }
                wrapping = false;
            }
            tbody._mteLastHtml = htmlString;
            return;
        }

        var openToggleNames = [];
        var existingToggles = tbody.querySelectorAll('tr.toggle-parts');
        for (var t = 0; t < existingToggles.length; t++) {
            var tog = existingToggles[t];
            var tName = tog.getAttribute('name');
            if (tName && tog.style && tog.style.display && tog.style.display !== 'none') {
                openToggleNames.push(tName);
            }
        }

        var tmpTable = document.createElement('table');
        var tmpTbody = document.createElement('tbody');
        tmpTable.appendChild(tmpTbody);
        tmpTbody.innerHTML = htmlString;

        var showDiskIo = (window.jQuery && typeof window.jQuery.cookie === 'function')
            ? (window.jQuery.cookie('diskio') === undefined)
            : true;

        wrapping = true;
        try {
            if (canPatchInPlace(tbody, tmpTbody)) {
                if (!table.classList.contains('mte-mobile-cards')) {
                    table.classList.add('mte-mobile-cards');
                }
                var headers = getTableHeaders(table);
                for (var r = 0; r < tbody.rows.length; r++) {
                    var curTr = tbody.rows[r];
                    var newTr = tmpTbody.rows[r];
                    var togName = curTr.classList.contains('toggle-parts') ? curTr.getAttribute('name') : null;
                    var keepTogVisible = Boolean(togName && openToggleNames.indexOf(togName) !== -1);
                    syncElementAttrs(curTr, newTr, [], keepTogVisible);

                    if (curTr.classList.contains('tr_last')) {
                        curTr.classList.add('mte-card-summary');
                    } else {
                        curTr.classList.remove('mte-card-summary');
                    }

                    var curCells = curTr.cells;
                    var newCells = newTr.cells;
                    if (curCells.length === 1 && curCells[0].colSpan > 1) {
                        curTr.classList.add('mte-card-fullrow');
                        syncElementAttrs(curCells[0], newCells[0], ['data-mte-label', 'data-mte-empty', 'data-mte-col'], false);
                        curCells[0].removeAttribute('data-mte-label');
                        curCells[0].removeAttribute('data-mte-empty');
                        curCells[0].removeAttribute('data-mte-col');
                        patchCellContent(curCells[0], newCells[0], showDiskIo);
                    } else {
                        curTr.classList.remove('mte-card-fullrow');
                        var colPos = 0;
                        for (var c = 0; c < curCells.length; c++) {
                            var curTd = curCells[c];
                            var newTd = newCells[c];
                            syncElementAttrs(curTd, newTd, ['data-mte-label', 'data-mte-empty', 'data-mte-col'], false);
                            patchCellContent(curTd, newTd, showDiskIo);
                            updateCellMeta(curTd, headers[colPos] || '', colPos);
                            colPos += (curTd.colSpan && curTd.colSpan > 1) ? curTd.colSpan : 1;
                        }
                        enhanceCardActionTrigger(curTr, table);
                    }
                }
            } else {
                origJqHtml.call($tbody, htmlString);
                annotateCardTable(table);
                if (tbody.rows.length === tmpTbody.rows.length) {
                    for (var sr = 0; sr < tbody.rows.length; sr++) {
                        var sCurRow = tbody.rows[sr];
                        var sNewRow = tmpTbody.rows[sr];
                        if (sCurRow.cells && sNewRow.cells && sCurRow.cells.length === sNewRow.cells.length) {
                            for (var sc = 0; sc < sCurRow.cells.length; sc++) {
                                sCurRow.cells[sc]._mteRawHtml = sNewRow.cells[sc].innerHTML;
                            }
                        }
                    }
                }
            }
        } finally {
            if (displayObserver) {
                displayObserver.takeRecords();
            }
            wrapping = false;
        }
        tbody._mteLastHtml = htmlString;

        if (fromDeferred && openToggleNames.length > 0) {
            for (var ot = 0; ot < openToggleNames.length; ot++) {
                var restored = tbody.querySelectorAll('tr.toggle-parts[name="' + openToggleNames[ot].replace(/"/g, '\\"') + '"]');
                for (var rr = 0; rr < restored.length; rr++) {
                    restored[rr].style.display = 'table-row';
                }
            }
        }
        if (fromDeferred && typeof window.display_diskio === 'function' && table.classList.contains('disk_status')) {
            window.display_diskio();
        }
    }

    function installLiveTbodyPatcher() {
        var $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.html !== 'function' || $.fn.html._mteWrapped) {
            return;
        }
        origJqHtml = $.fn.html;
        var wrappedHtml = function (value) {
            if (
                arguments.length >= 1 &&
                typeof value === 'string' &&
                this.length === 1 &&
                isMobileViewport() &&
                isLiveCardTbody(this[0])
            ) {
                var tbody = this[0];
                if (isUserScrolling() && hasPopulatedRows(tbody)) {
                    var updated = false;
                    for (var i = 0; i < pendingTbodyHtml.length; i++) {
                        if (pendingTbodyHtml[i].el === tbody) {
                            pendingTbodyHtml[i].html = value;
                            updated = true;
                            break;
                        }
                    }
                    if (!updated) {
                        pendingTbodyHtml.push({ el: tbody, html: value });
                    }
                    scheduleFlush(360);
                    return this;
                }
                applyTbodyHtml(tbody, value, false);
                return this;
            }
            return origJqHtml.apply(this, arguments);
        };
        wrappedHtml._mteWrapped = true;
        $.fn.html = wrappedHtml;

        if (typeof $.fn.hover === 'function' && !$.fn.hover._mteWrapped) {
            var origHover = $.fn.hover;
            var wrappedHover = function () {
                if (
                    isMobileViewport() &&
                    this.length > 0 &&
                    this[0] &&
                    this[0].tagName === 'TD' &&
                    this[0].classList &&
                    this[0].classList.contains('desc')
                ) {
                    return this;
                }
                return origHover.apply(this, arguments);
            };
            wrappedHover._mteWrapped = true;
            $.fn.hover = wrappedHover;
        }
    }

    function flushPendingUpdates() {
        resumeDashboardCharts();
        var nchanQueue = pendingNchan.splice(0, pendingNchan.length);
        for (var i = 0; i < nchanQueue.length; i++) {
            var item = nchanQueue[i];
            var emitFn = item.sub && item.sub.emit;
            var orig = emitFn && emitFn._mteOrig ? emitFn._mteOrig : emitFn;
            if (typeof orig === 'function') {
                try {
                    orig.apply(item.sub, item.args);
                } catch (err) {
                    /* ignore transient live-update error */
                }
            }
        }

        var tbodyQueue = pendingTbodyHtml.splice(0, pendingTbodyHtml.length);
        for (var j = 0; j < tbodyQueue.length; j++) {
            var tItem = tbodyQueue[j];
            if (tItem.el && tItem.el.isConnected) {
                applyTbodyHtml(tItem.el, tItem.html, true);
            }
        }
    }

    function replaceBackToTopScroll() {
        if (!isMobileViewport() || bttReplaced) {
            return;
        }
        var $ = window.jQuery;
        var unbound = false;
        if ($ && typeof $._data === 'function') {
            var events = $._data(window, 'events');
            if (events && Array.isArray(events.scroll)) {
                var toRemove = [];
                for (var i = 0; i < events.scroll.length; i++) {
                    var h = events.scroll[i];
                    if (h && typeof h.handler === 'function' && String(h.handler).indexOf('back_to_top') !== -1) {
                        toRemove.push(h.handler);
                    }
                }
                for (var r = 0; r < toRemove.length; r++) {
                    $(window).off('scroll', toRemove[r]);
                    unbound = true;
                }
            }
        }
        if (!unbound) {
            return;
        }
        bttReplaced = true;

        var bttTicking = false;
        var lastVisible = null;
        function syncBtt() {
            bttTicking = false;
            var vis = (window.scrollY || window.pageYOffset || 0) > 240;
            if (vis === lastVisible) {
                return;
            }
            lastVisible = vis;
            var btns = document.querySelectorAll('a.back_to_top, .back_to_top');
            for (var i = 0; i < btns.length; i++) {
                btns[i].classList.toggle('mte-btt-visible', vis);
            }
        }
        syncBtt();
        window.addEventListener('scroll', function () {
            if (!bttTicking) {
                bttTicking = true;
                requestAnimationFrame(syncBtt);
            }
        }, { passive: true });
    }

    function wrapDisplayDiskIo() {
        if (typeof window.display_diskio !== 'function' || window.display_diskio._mteWrapped) {
            return;
        }
        var origDisplayDiskIo = window.display_diskio;
        var wrappedDisplayDiskIo = function () {
            if (isMobileViewport()) {
                var showDiskIo = (window.jQuery && typeof window.jQuery.cookie === 'function')
                    ? (window.jQuery.cookie('diskio') === undefined)
                    : true;
                applyDiskIoDisplay(document.getElementById('displaybox') || document.body, showDiskIo);
                return;
            }
            return origDisplayDiskIo.apply(this, arguments);
        };
        wrappedDisplayDiskIo._mteWrapped = true;
        window.display_diskio = wrappedDisplayDiskIo;
    }

    installPassiveTouchDefault();
    installMobileIntervalGuard();
    installScrollTracker();
    installNchanScrollGuard();
    installLiveTbodyPatcher();

    function closeAllContextMenus() {
        var menus = document.querySelectorAll('ul.dropdown-menu.dropdown-context, ul.dropdown-context');
        for (var i = 0; i < menus.length; i++) {
            var m = menus[i];
            if (m.classList.contains('show_lxc')) {
                m.classList.remove('show_lxc');
            }
            if (m.style && m.style.display && m.style.display !== 'none') {
                m.style.display = 'none';
            }
        }
        root.classList.remove('mte-ctx-open');
        if (ctxBackdropEl) {
            ctxBackdropEl.classList.remove('is-open');
        }
    }

    function deriveCtxTitle(ul) {
        if (activeCtxTitle) {
            return activeCtxTitle;
        }
        var rawId = (ul && ul.id) ? ul.id : '';
        rawId = rawId.replace(/^dropdown[-_]vm[-_]/i, '').replace(/^dropdown[-_]/i, '');
        if (!rawId || /^[0-9a-f-]{10,}$/i.test(rawId)) {
            return T.actions || 'Actions';
        }
        return rawId;
    }

    function syncOpenContextMenus() {
        if (!ctxBackdropEl) {
            return;
        }
        if (!isMobileViewport()) {
            root.classList.remove('mte-ctx-open');
            ctxBackdropEl.classList.remove('is-open');
            return;
        }
        var menus = document.querySelectorAll('ul.dropdown-menu.dropdown-context, ul.dropdown-context');
        var openMenu = null;
        for (var i = 0; i < menus.length; i++) {
            var m = menus[i];
            if (m.classList.contains('dropdown-context-sub')) {
                continue;
            }
            var vis = m.classList.contains('show_lxc') ||
                (m.style && m.style.display && m.style.display !== 'none') ||
                (window.getComputedStyle && window.getComputedStyle(m).display !== 'none');
            if (vis) {
                openMenu = m;
                break;
            }
        }
        if (!openMenu) {
            root.classList.remove('mte-ctx-open');
            ctxBackdropEl.classList.remove('is-open');
            return;
        }
        var head = openMenu.querySelector(':scope > li.mte-ctx-sheet-head');
        if (!head) {
            head = createEl('li', 'mte-ctx-sheet-head');
            head.appendChild(createEl('span', 'mte-ctx-handle', { 'aria-hidden': 'true' }));
            var row = createEl('div', 'mte-ctx-head-row');
            row.appendChild(createEl('span', 'mte-ctx-title', { text: deriveCtxTitle(openMenu) }));
            var clsBtn = createEl('button', 'mte-ctx-close', {
                type: 'button',
                'aria-label': T.close || 'Close'
            });
            clsBtn.appendChild(createEl('i', 'fa fa-times'));
            clsBtn.addEventListener('click', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                closeAllContextMenus();
            });
            row.appendChild(clsBtn);
            head.appendChild(row);
            openMenu.insertBefore(head, openMenu.firstChild);
        } else {
            var titleEl = head.querySelector('.mte-ctx-title');
            if (titleEl) {
                titleEl.textContent = deriveCtxTitle(openMenu);
            }
        }
        if (!openMenu.dataset.shCtxBound) {
            openMenu.dataset.shCtxBound = '1';
            openMenu.addEventListener('click', function (ev) {
                var a = ev.target && ev.target.closest ? ev.target.closest('a') : null;
                if (!a || ev.target.closest('.mte-ctx-sheet-head')) {
                    return;
                }
                if (a.parentElement && a.parentElement.classList.contains('dropdown-submenu')) {
                    return;
                }
                setTimeout(closeAllContextMenus, 80);
            }, false);
        }
        openMenu.scrollTop = 0;
        root.classList.add('mte-ctx-open');
        ctxBackdropEl.classList.add('is-open');
    }

    function scheduleSyncContextMenus(delayMs) {
        if (ctxSyncTimer) {
            clearTimeout(ctxSyncTimer);
        }
        ctxSyncTimer = setTimeout(function () {
            ctxSyncTimer = null;
            syncOpenContextMenus();
        }, typeof delayMs === 'number' ? delayMs : 20);
    }

    function ensureContextSheetSupport() {
        if (!ctxBackdropEl) {
            ctxBackdropEl = createEl('div', 'mte-ctx-backdrop', { id: 'mte-ctx-backdrop', 'aria-hidden': 'true' });
            ctxBackdropEl.addEventListener('click', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                closeAllContextMenus();
            });
            document.body.appendChild(ctxBackdropEl);
        }
        if (!document.body.dataset.shCtxObs && typeof MutationObserver === 'function') {
            document.body.dataset.shCtxObs = '1';
            var ctxObs = new MutationObserver(function (mutations) {
                if (!isMobileViewport()) {
                    return;
                }
                for (var i = 0; i < mutations.length; i++) {
                    var tgt = mutations[i].target;
                    if (tgt && tgt.nodeType === 1 && tgt.matches && tgt.matches('ul.dropdown-context, ul.dropdown-menu')) {
                        scheduleSyncContextMenus(16);
                        return;
                    }
                    if (mutations[i].addedNodes && mutations[i].addedNodes.length > 0) {
                        for (var n = 0; n < mutations[i].addedNodes.length; n++) {
                            var nd = mutations[i].addedNodes[n];
                            if (nd && nd.nodeType === 1 && nd.matches && nd.matches('ul.dropdown-context')) {
                                scheduleSyncContextMenus(16);
                                return;
                            }
                        }
                    }
                }
            });
            ctxObs.observe(document.body, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['style', 'class']
            });
        }
    }

    function cleanNodeTitle(node) {
        if (!node) {
            return '';
        }
        var clone = node.cloneNode(true);
        var junk = clone.querySelectorAll('a.info > span, ul.dropdown-menu, .mte-card-action-btn, script, style');
        for (var i = 0; i < junk.length; i++) {
            if (junk[i].parentNode) {
                junk[i].parentNode.removeChild(junk[i]);
            }
        }
        return (clone.textContent || '').replace(/\s+/g, ' ').trim();
    }

    function openCustomActionSheet(title, actions) {
        if (!actions || actions.length === 0) {
            return;
        }
        ensureContextSheetSupport();
        closeAllContextMenus();
        if (!customSheetEl) {
            customSheetEl = createEl('ul', 'dropdown-menu dropdown-context fa-ul', {
                id: 'mte-custom-action-sheet',
                style: 'display:none;'
            });
            document.body.appendChild(customSheetEl);
        }
        customSheetEl.textContent = '';
        activeCtxTitle = title || (T.actions || 'Actions');
        for (var i = 0; i < actions.length; i++) {
            var act = actions[i];
            if (!act) {
                continue;
            }
            if (act.divider) {
                customSheetEl.appendChild(createEl('li', 'divider'));
                continue;
            }
            var li = createEl('li');
            var aAttrs = { tabindex: '-1', href: act.href || '#' };
            if (act.external) {
                aAttrs.target = '_blank';
                aAttrs.rel = 'noopener noreferrer';
            }
            var a = createEl('a', '', aAttrs);
            a.appendChild(createEl('i', 'fa fa-fw ' + (act.icon || 'fa-cog') + ' fa-lg'));
            var lbl = createEl('span', '', { text: act.label || '' });
            a.appendChild(document.createTextNode(' '));
            a.appendChild(lbl);
            if (typeof act.onClick === 'function') {
                (function (fn) {
                    a.addEventListener('click', function (ev) {
                        ev.preventDefault();
                        ev.stopPropagation();
                        closeAllContextMenus();
                        fn();
                    });
                })(act.onClick);
            }
            li.appendChild(a);
            customSheetEl.appendChild(li);
        }
        customSheetEl.style.display = 'block';
        syncOpenContextMenus();
    }

    function collectRowActions(tr, table) {
        if (!tr || !table || tr.classList.contains('mte-card-fullrow') || tr.classList.contains('mte-card-summary') || tr.classList.contains('mte-card-empty-row') || tr.classList.contains('tr_last')) {
            return null;
        }
        var td0 = tr.cells && tr.cells[0];
        if (!td0) {
            return null;
        }
        var actions = [];
        var title = '';

        // 1. /Main Disks, Pools, Boot(Flash)
        if (table.classList.contains('disk_status') && !table.classList.contains('snapshot')) {
            var devLink = td0.querySelector('a[href*="/Main/Device?"], a[href*="/Main/Boot?"]') || tr.querySelector('a[href*="/Tools/Wizards/"]');
            var poolLink = tr.querySelector('a[href*="#poolsummary"]');
            var browseLink = td0.querySelector('a.view[href]');
            var logLink = tr.querySelector('a[onclick*="openTerminal"]');
            var spinOrb = td0.querySelector('i[onclick*="toggle_state"]');

            title = cleanNodeTitle(devLink) || cleanNodeTitle(td0) || (T.disk || 'Disk');
            if (devLink) {
                var devHref = devLink.getAttribute('href');
                actions.push({
                    icon: 'fa-cog',
                    label: T.openSettings || 'Open settings',
                    href: devHref,
                    onClick: function () {
                        var live = tr.querySelector('a[href*="/Main/Device?"], a[href*="/Main/Boot?"], a[href*="/Tools/Wizards/"]');
                        if (live) live.click(); else window.location.href = devHref;
                    }
                });
            }
            if (poolLink) {
                var pHref = poolLink.getAttribute('href');
                actions.push({
                    icon: 'fa-info-circle',
                    label: T.poolDetails || 'Pool Details',
                    href: pHref,
                    onClick: function () {
                        var live = tr.querySelector('a[href*="#poolsummary"]');
                        if (live) live.click(); else window.location.href = pHref;
                    }
                });
            }
            if (browseLink) {
                var bHref = browseLink.getAttribute('href');
                actions.push({
                    icon: 'fa-folder-open-o',
                    label: T.browseFiles || 'Browse files',
                    href: bHref
                });
            }
            if (logLink) {
                actions.push({
                    icon: 'fa-file-text-o',
                    label: T.diskLog || 'Disk Log',
                    onClick: function () {
                        var live = tr.querySelector('a[onclick*="openTerminal"]');
                        if (live) live.click();
                    }
                });
            }
            if (spinOrb) {
                var isDown = (spinOrb.getAttribute('onclick') || '').indexOf("'down'") !== -1;
                actions.push({ divider: true });
                actions.push({
                    icon: 'fa-power-off',
                    label: isDown ? (T.spinDown || 'Spin Down') : (T.spinUp || 'Spin Up'),
                    onClick: function () {
                        var live = tr.querySelector('i[onclick*="toggle_state"]');
                        if (live) live.click();
                    }
                });
            }
            return actions.length > 0 ? { title: title, actions: actions } : null;
        }

        // 2. Unassigned Devices (Active, SMB/NFS/ISO, Historical)
        if (table.classList.contains('usb_mounts') || table.classList.contains('samba_mounts') || table.classList.contains('usb_absent')) {
            var udSettings = tr.querySelector('a[href*="DeviceSettings"], a[href*="UDSettings"]');
            var udBrowse = tr.querySelector('a.view[href], a[href*="Browse?"]');
            var udRemove = tr.querySelector('a[onclick*="remove_disk_config"]');
            var udMount = tr.querySelector('input[type="button"][onclick*="mount"], button[onclick*="mount"], a[onclick*="mount"]');

            var t0 = cleanNodeTitle(td0);
            var t1 = tr.cells[1] ? cleanNodeTitle(tr.cells[1]) : '';
            title = (t0 && t0.length > 6) ? t0 : (t1 || t0 || (T.disk || 'Disk'));

            if (udSettings) {
                actions.push({
                    icon: 'fa-cog',
                    label: T.devSettings || 'Device Settings',
                    href: udSettings.getAttribute('href')
                });
            }
            if (udBrowse) {
                actions.push({
                    icon: 'fa-folder-open-o',
                    label: T.browseFiles || 'Browse files',
                    href: udBrowse.getAttribute('href')
                });
            }
            if (udMount) {
                actions.push({
                    icon: 'fa-hdd-o',
                    label: udMount.value || cleanNodeTitle(udMount) || 'Mount / Unmount',
                    onClick: function () { udMount.click(); }
                });
            }
            if (udRemove) {
                if (actions.length > 0) actions.push({ divider: true });
                actions.push({
                    icon: 'fa-trash-o',
                    label: T.removeCfg || 'Remove Config',
                    onClick: function () { udRemove.click(); }
                });
            }
            return actions.length > 0 ? { title: title, actions: actions } : null;
        }

        // 3. /Shares
        if (table.classList.contains('share_status')) {
            var shSettings = td0.querySelector('a[href*="/Shares/Share?"], a[href*="/Shares/Disk?"]');
            var shBrowse = td0.querySelector('a.view[href]');
            var shCompute = tr.querySelector('a[onclick*="computeShare"]');

            title = cleanNodeTitle(shSettings) || cleanNodeTitle(td0) || (T.share || 'Share');
            if (shSettings) {
                var shHref = shSettings.getAttribute('href');
                actions.push({
                    icon: 'fa-cog',
                    label: T.shareSettings || 'Share Settings',
                    href: shHref,
                    onClick: function () {
                        var live = td0.querySelector('a[href*="/Shares/Share?"], a[href*="/Shares/Disk?"]');
                        if (live) live.click(); else window.location.href = shHref;
                    }
                });
            }
            if (shBrowse) {
                actions.push({
                    icon: 'fa-folder-open-o',
                    label: T.browseFiles || 'Browse files',
                    href: shBrowse.getAttribute('href')
                });
            }
            if (shCompute) {
                actions.push({
                    icon: 'fa-calculator',
                    label: T.computeSize || 'Compute Size',
                    onClick: function () {
                        var live = tr.querySelector('a[onclick*="computeShare"]');
                        if (live) live.click();
                    }
                });
            }
            return actions.length > 0 ? { title: title, actions: actions } : null;
        }

        // 4. /Plugins
        if (table.id === 'plugin_table' || table.classList.contains('plugins')) {
            var plSettings = td0.querySelector('a[href]');
            var plSupport = tr.cells[1] ? tr.cells[1].querySelector('a[href^="http"]') : null;
            var plUpdate = tr.querySelector('input[type="button"][onclick*="openPlugin"], input[type="button"][onclick*="update"], input[type="button"].update, input[type="button"][value*="Update"], input[type="button"][value*="Aktualis"]');
            var plDeleteErr = tr.querySelector('input.delete[onclick*="plugin_rm"]');

            var nameEl = tr.cells[1] ? tr.cells[1].querySelector('b, strong') : null;
            title = cleanNodeTitle(nameEl) || cleanNodeTitle(td0) || 'Plugin';
            if (!nameEl && tr.cells[1]) {
                var lines = (tr.cells[1].innerText || tr.cells[1].textContent || '').split('\n').map(function (s) { return s.trim(); }).filter(Boolean);
                if (lines.length > 0) {
                    title = lines[0].slice(0, 48);
                }
            }

            if (plSettings) {
                actions.push({
                    icon: 'fa-cog',
                    label: T.pluginSettings || 'Plugin Settings',
                    href: plSettings.getAttribute('href')
                });
            }
            if (plUpdate) {
                actions.push({
                    icon: 'fa-download',
                    label: plUpdate.value || (T.update || 'Update'),
                    onClick: function () { plUpdate.click(); }
                });
            }
            if (plSupport) {
                actions.push({
                    icon: 'fa-question-circle',
                    label: cleanNodeTitle(plSupport) || (T.helpSupport || 'Support Forum'),
                    href: plSupport.getAttribute('href'),
                    external: true
                });
            }
            if (plDeleteErr) {
                actions.push({
                    icon: 'fa-trash-o',
                    label: plDeleteErr.value || (T.remove || 'Remove'),
                    onClick: function () { plDeleteErr.click(); }
                });
            }
            return actions.length > 0 ? { title: title, actions: actions } : null;
        }

        // 5. Snapshots (/Tools/Snapshots & /LXC #snapshot_table)
        if (table.classList.contains('snapshot') || table.id === 'snapshot_table') {
            var snSet = tr.querySelector('a[href*="SnapshotEditSettings"], a[href*="Settings"]');
            var snCreate = tr.querySelector('button[onclick*="create_subvolume"], a.button[href*="LXCRestore"]');
            var snBrowse = tr.querySelector('a[href*="Browse?"]');
            var snDel = tr.querySelector('a.deleteBACKUP, a.deleteSNAP, button[onclick*="delete"]');

            title = cleanNodeTitle(td0) || 'Snapshots';
            if (snSet) {
                actions.push({ icon: 'fa-cog', label: T.snapSettings || 'Snapshot Settings', href: snSet.getAttribute('href') });
            }
            if (snCreate) {
                actions.push({
                    icon: 'fa-plus-circle',
                    label: cleanNodeTitle(snCreate) || (T.createRestore || 'Create / Restore'),
                    href: snCreate.tagName === 'A' ? snCreate.getAttribute('href') : '#',
                    onClick: snCreate.tagName === 'A' ? null : function () { snCreate.click(); }
                });
            }
            if (snBrowse) {
                actions.push({ icon: 'fa-folder-open-o', label: T.browse || 'Browse', href: snBrowse.getAttribute('href') });
            }
            if (snDel) {
                if (actions.length > 0) actions.push({ divider: true });
                actions.push({
                    icon: 'fa-trash-o',
                    label: cleanNodeTitle(snDel) || (T.del || 'Delete'),
                    onClick: function () { snDel.click(); }
                });
            }
            return actions.length > 0 ? { title: title, actions: actions } : null;
        }

        return null;
    }

    function extractCardTitle(td0) {
        var fontEl = td0.querySelector('span.inner font, .inner a, .appname');
        var raw = fontEl ? (fontEl.textContent || '') : '';
        if (!raw) {
            var inner = td0.querySelector('span.inner');
            if (inner) {
                var clone = inner.cloneNode(true);
                var drop = clone.querySelector('ul.dropdown-menu');
                if (drop && drop.parentNode) {
                    drop.parentNode.removeChild(drop);
                }
                raw = clone.textContent || '';
            }
        }
        raw = raw.replace(/\s+/g, ' ').trim();
        var pipeIdx = raw.indexOf('|');
        if (pipeIdx > 0) {
            raw = raw.slice(0, pipeIdx).trim();
        }
        return raw || (T.actions || 'Actions');
    }

    function enhanceCardActionTrigger(tr, table) {
        if (!tr || !table || table.classList.contains('mte-smart-table') || tr.classList.contains('mte-card-fullrow') || tr.classList.contains('mte-card-summary') || tr.classList.contains('mte-card-empty-row') || tr.classList.contains('tr_last')) {
            return;
        }
        var td0 = tr.cells && tr.cells[0];
        if (!td0 || td0.querySelector('.mte-card-action-btn')) {
            return;
        }
        var tid = table.id || '';
        var nativeTrigger = null;
        var cardTitle = '';
        var useCustomSheet = false;

        if (tid === 'lxc_table') {
            nativeTrigger = td0.querySelector('img[onclick*="showDropdown"]');
            cardTitle = extractCardTitle(td0);
        } else if (tid === 'kvm_table') {
            nativeTrigger = td0.querySelector('span.hand[id^="vm-"], span.hand[onclick*="addVMContext"]');
            cardTitle = extractCardTitle(td0);
        } else if (tid === 'docker_containers') {
            nativeTrigger = td0.querySelector('span.hand[onclick*="addDockerContainerContext"], span.hand[id]');
            cardTitle = extractCardTitle(td0);
        } else if (table.classList.contains('mte-compose-table') || table.classList.contains('mte-userscripts-table')) {
            nativeTrigger = td0.querySelector('.ca_nameEdit');
            var nameEl = td0.querySelector('b span, b');
            cardTitle = cleanNodeTitle(nameEl) || cleanNodeTitle(td0) || (T.actions || 'Actions');
        } else {
            var collected = collectRowActions(tr, table);
            if (!collected) {
                return;
            }
            useCustomSheet = true;
            cardTitle = collected.title;
        }

        if (!nativeTrigger && !useCustomSheet) {
            return;
        }

        if (nativeTrigger) {
            var handEl = td0.querySelector('span.hand');
            if (handEl && !handEl.dataset.shTitleHooked) {
                handEl.dataset.shTitleHooked = '1';
                handEl.addEventListener('click', function () {
                    activeCtxTitle = cardTitle;
                    setTimeout(syncOpenContextMenus, 30);
                    setTimeout(syncOpenContextMenus, 140);
                }, true);
            }
        }

        td0.classList.add('mte-has-action-btn');
        var ariaTpl = T.actionsFor || 'Open actions for {title}';
        var btn = createEl('button', 'mte-card-action-btn', {
            type: 'button',
            'aria-label': ariaTpl.replace('{title}', cardTitle),
            title: T.actions || 'Actions'
        });
        btn.appendChild(createEl('i', 'fa fa-ellipsis-v'));
        btn.addEventListener('click', function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            if (useCustomSheet) {
                var fresh = collectRowActions(tr, table);
                if (fresh) {
                    openCustomActionSheet(fresh.title, fresh.actions);
                }
                return;
            }
            closeAllContextMenus();
            activeCtxTitle = cardTitle;
            nativeTrigger.click();
            if (tid === 'lxc_table' || tid === 'kvm_table' || tid === 'docker_containers') {
                setTimeout(syncOpenContextMenus, 30);
                setTimeout(syncOpenContextMenus, 140);
            }
        });
        td0.appendChild(btn);
    }

    function formatDeviceNavButtonLabel(anchor, isPrev) {
        var btn = anchor ? anchor.querySelector('button') : null;
        if (!btn || btn.querySelector('.mte-nav-btn-label')) {
            return;
        }
        var targetName = '';
        var href = anchor.getAttribute('href') || '';
        var qIdx = href.indexOf('?');
        if (qIdx !== -1) {
            try {
                targetName = (new URLSearchParams(href.slice(qIdx + 1)).get('name') || '').trim();
            } catch (err) {}
        }
        if (!targetName) {
            targetName = (anchor.getAttribute('title') || (isPrev ? (T.prev || 'Previous') : (T.next || 'Next'))).trim();
        }
        var labelSpan = createEl('span', 'mte-nav-btn-label', { text: targetName });
        if (isPrev) {
            btn.appendChild(labelSpan);
        } else {
            btn.insertBefore(labelSpan, btn.firstChild);
        }
    }

    function enhanceTabsExtraControls() {
        if (!isMobileViewport()) {
            return;
        }
        var tabsNav = document.querySelector('#displaybox nav.tabs');
        var tabsContainer = tabsNav ? tabsNav.querySelector('.tabs-container') : null;
        if (!tabsNav || !tabsContainer) {
            return;
        }
        if (!tabsContainer._mteTabScrollBound) {
            tabsContainer._mteTabScrollBound = true;
            tabsContainer.addEventListener('click', function (ev) {
                var tabBtn = ev.target && ev.target.closest ? ev.target.closest('button[role="tab"]') : null;
                if (!tabBtn) {
                    return;
                }
                if (typeof tabBtn.scrollIntoView === 'function') {
                    try {
                        tabBtn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                    } catch (err) {
                        tabBtn.scrollIntoView();
                    }
                }
                setTimeout(refreshMobileTables, 120);
                setTimeout(refreshMobileTables, 400);
            });
        }
        var toolbar = document.getElementById('mte-tabs-toolbar');
        var extras = [];
        var extraSel = '#checkall, #updateall, #removeall, span.status, .status, .menuNavButtonsTabbed, span.inline-flex';
        var containers = [tabsContainer, tabsNav];
        for (var c = 0; c < containers.length; c++) {
            var children = containers[c].children;
            for (var i = 0; i < children.length; i++) {
                var ch = children[i];
                if (ch === tabsContainer || (ch.getAttribute && ch.getAttribute('role') === 'tab')) {
                    continue;
                }
                if (ch.matches && ch.matches(extraSel) && extras.indexOf(ch) === -1) {
                    extras.push(ch);
                }
            }
        }
        if (extras.length > 0) {
            if (!toolbar) {
                toolbar = createEl('div', 'mte-tabs-toolbar', { id: 'mte-tabs-toolbar' });
                tabsNav.parentNode.insertBefore(toolbar, tabsNav.nextSibling);
            }
            for (var j = 0; j < extras.length; j++) {
                var ex = extras[j];
                if (ex.classList && (ex.classList.contains('menuNavButtonsTabbed') || ex.querySelector('a[href*="?name="] button'))) {
                    ex.classList.add('mte-device-nav');
                    toolbar.classList.add('mte-has-device-nav');
                    var navLinks = ex.querySelectorAll('a');
                    for (var nl = 0; nl < navLinks.length; nl++) {
                        formatDeviceNavButtonLabel(navLinks[nl], nl === 0);
                    }
                }
                if (ex.parentNode !== toolbar) {
                    toolbar.appendChild(ex);
                }
            }
        }
    }

    function fitMobileStatsCharts() {
        if (!isMobileViewport() || !window.Highcharts || !Array.isArray(window.Highcharts.charts)) {
            return;
        }
        for (var i = 0; i < window.Highcharts.charts.length; i++) {
            var ch = window.Highcharts.charts[i];
            if (!ch || !ch.container || !ch.container.parentElement) {
                continue;
            }
            var host = ch.container.parentElement;
            var targetW = Math.floor(host.getBoundingClientRect().width || host.clientWidth || 0);
            if (targetW > 180 && Math.abs((ch.chartWidth || 0) - targetW) > 6 && typeof ch.setSize === 'function') {
                try {
                    ch.setSize(targetW, undefined, false);
                } catch (e) {}
            }
        }
    }


    function installDisplayObserver() {
            var container = document.getElementById('displaybox');
            if (!container || typeof MutationObserver !== 'function') {
                return;
            }

            var wrapTimer = null;
            displayObserver = new MutationObserver(function (mutations) {
                if (wrapping) {
                    return;
                }
                var touched = [];
                var needWrap = false;
                var needTabsSync = false;
                var needSmartDetect = false;
                for (var i = 0; i < mutations.length; i++) {
                    var m = mutations[i];
                    var tgt = m.target;
                    if (tgt && tgt.nodeType === 1 && tgt.closest) {
                        if (tgt.closest('nav.tabs')) {
                            needTabsSync = true;
                        }
                        if (tgt.id === 'disk_attributes' || tgt.id === 'disk_identify' || tgt.id === 'disk_capabilities_div') {
                            needSmartDetect = true;
                        }
                        var tbl = tgt.closest(CARD_TABLE_SELECTOR);
                        if (tbl && touched.indexOf(tbl) === -1) {
                            touched.push(tbl);
                        }
                    }
                    if (m.addedNodes && m.addedNodes.length > 0) {
                        for (var n = 0; n < m.addedNodes.length; n++) {
                            var node = m.addedNodes[n];
                            if (!node || node.nodeType !== 1) {
                                continue;
                            }
                            if (node.matches && node.matches(CARD_TABLE_SELECTOR)) {
                                if (touched.indexOf(node) === -1) {
                                    touched.push(node);
                                }
                            } else if (node.querySelectorAll) {
                                var found = node.querySelectorAll(CARD_TABLE_SELECTOR);
                                for (var k = 0; k < found.length; k++) {
                                    if (touched.indexOf(found[k]) === -1) {
                                        touched.push(found[k]);
                                    }
                                }
                                if (node.tagName === 'TABLE' || node.querySelector('table')) {
                                    needWrap = true;
                                    needSmartDetect = true;
                                }
                            }
                        }
                    }
                }
                if (needTabsSync) {
                    enhanceTabsExtraControls();
                }
                if (needSmartDetect) {
                    annotateCardTables();
                }
                if (touched.length > 0) {
                    wrapping = true;
                    try {
                        for (var t = 0; t < touched.length; t++) {
                            annotateCardTable(touched[t]);
                        }
                    } finally {
                        if (displayObserver) {
                            displayObserver.takeRecords();
                        }
                        wrapping = false;
                    }
                }
                if (needWrap) {
                    if (wrapTimer) {
                        clearTimeout(wrapTimer);
                    }
                    wrapTimer = setTimeout(wrapWideTables, 150);
                }
            });
            displayObserver.observe(container, { childList: true, subtree: true });
    }

    window.MTE_MOBILE = {
        isMobileViewport: isMobileViewport,
        isUserScrolling: isUserScrolling,
        createEl: createEl,
        annotateCardTable: annotateCardTable,
        annotateCardTables: annotateCardTables,
        wrapWideTables: wrapWideTables,
        enhanceMobileForms: enhanceMobileForms,
        refreshMobileTables: refreshMobileTables,
        closeAllContextMenus: closeAllContextMenus,
        ensureContextSheetSupport: ensureContextSheetSupport,
        enhanceTabsExtraControls: enhanceTabsExtraControls,
        fitMobileStatsCharts: fitMobileStatsCharts,
        replaceBackToTopScroll: replaceBackToTopScroll,
        wrapDisplayDiskIo: wrapDisplayDiskIo,
        installDisplayObserver: installDisplayObserver
    };
})();
