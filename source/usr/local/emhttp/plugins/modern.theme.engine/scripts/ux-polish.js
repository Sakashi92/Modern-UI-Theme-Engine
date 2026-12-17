/* Copyright 2026, Patrick / Community Contributors
 * Standalone UX Enhancements (MOD_UX):
 * - Smart Sticky Auto-Scroll inside Unraid Nchan update modals (pre#swaltext)
 * - Unified Dashboard tile header alignment including legacy 6.x plugin tiles (e.g. LXC)
 */
(function () {
    'use strict';

    var root = document.documentElement;
    if (!root.classList.contains('mte-active') || root.dataset.mteUx !== '1') {
        return;
    }

    var cfg = window.MTE_CFG || {};
    var T = cfg.i18n || {};
    var origJqScrollTop = null;

    function syncJumpButton(el) {
        var modal = el.closest ? el.closest('.sweet-alert') : null;
        if (!modal) {
            return;
        }
        var btn = modal.querySelector('.mte-swal-jump-bottom');
        if (!btn) {
            btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mte-swal-jump-bottom';
            btn.setAttribute('aria-label', T.jumpBottomAria || 'Scroll to bottom');
            var icon = document.createElement('i');
            icon.className = 'fa fa-arrow-down';
            var label = document.createElement('span');
            label.textContent = T.jumpBottomLabel || 'Bottom';
            btn.appendChild(icon);
            btn.appendChild(label);
            btn.addEventListener('click', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                el._mteStickyBottom = true;
                scrollElToBottom(el);
            });
            modal.appendChild(btn);
        }
        var shouldShow = (el._mteStickyBottom === false) && (el.scrollHeight > el.clientHeight + 40);
        btn.classList.toggle('is-visible', shouldShow);
    }

    function scrollElToBottom(el) {
        el._mteProgrammaticUntil = Date.now() + 120;
        if (typeof origJqScrollTop === 'function' && window.jQuery) {
            origJqScrollTop.call(window.jQuery(el), el.scrollHeight);
        } else {
            el.scrollTop = el.scrollHeight;
        }
        el._mteProgrammaticTop = el.scrollTop;
        syncJumpButton(el);
    }

    function ensureSwalScrollState(el) {
        if (!el || el.id !== 'swaltext' || el._mteScrollHooked) {
            return;
        }
        el._mteScrollHooked = true;
        el._mteStickyBottom = true;
        el._mteLastScrollTop = el.scrollTop || 0;
        el._mteProgrammaticUntil = 0;

        el.addEventListener('scroll', function () {
            var curTop = el.scrollTop;
            var nearBottom = (el.scrollHeight - curTop - el.clientHeight) <= 36;
            var now = Date.now();

            if (now <= (el._mteProgrammaticUntil || 0) && Math.abs(curTop - (el._mteProgrammaticTop || 0)) <= 2) {
                el._mteLastScrollTop = curTop;
                syncJumpButton(el);
                return;
            }

            if (curTop + 2 < (el._mteLastScrollTop || 0)) {
                el._mteStickyBottom = false;
            } else if (nearBottom) {
                el._mteStickyBottom = true;
            }
            el._mteLastScrollTop = curTop;
            syncJumpButton(el);
        }, { passive: true });

        var pauseIntent = function () {
            if ((el.scrollHeight - el.scrollTop - el.clientHeight) > 36) {
                el._mteStickyBottom = false;
                syncJumpButton(el);
            }
        };
        el.addEventListener('wheel', function (e) {
            if (e.deltaY < 0) {
                el._mteStickyBottom = false;
                syncJumpButton(el);
            }
        }, { passive: true });
        el.addEventListener('touchstart', pauseIntent, { passive: true });
    }

    function installSwalSmartAutoScroll() {
        var $ = window.jQuery;
        if (!$ || !$.fn) {
            return;
        }

        if (typeof $.fn.scrollTop === 'function' && !$.fn.scrollTop._mteSwalWrapped) {
            origJqScrollTop = $.fn.scrollTop;
            var wrappedScrollTop = function () {
                if (
                    arguments.length >= 1 &&
                    this.length === 1 &&
                    this[0] &&
                    this[0].id === 'swaltext'
                ) {
                    var el = this[0];
                    ensureSwalScrollState(el);
                    if (el._mteStickyBottom === false) {
                        syncJumpButton(el);
                        return this;
                    }
                    el._mteProgrammaticUntil = Date.now() + 120;
                    var res = origJqScrollTop.apply(this, arguments);
                    el._mteProgrammaticTop = el.scrollTop;
                    syncJumpButton(el);
                    return res;
                }
                return origJqScrollTop.apply(this, arguments);
            };
            wrappedScrollTop._mteSwalWrapped = true;
            $.fn.scrollTop = wrappedScrollTop;
        }

        if (typeof $.fn.html === 'function' && !$.fn.html._mteSwalWrapped) {
            var origJqHtml = $.fn.html;
            var wrappedHtml = function (value) {
                if (
                    arguments.length >= 1 &&
                    typeof value === 'string' &&
                    this.length === 1 &&
                    this[0] &&
                    this[0].id === 'swaltext'
                ) {
                    var el = this[0];
                    ensureSwalScrollState(el);
                    var keepPaused = (el._mteStickyBottom === false);
                    var savedTop = el.scrollTop;
                    if (keepPaused) {
                        el._mteProgrammaticUntil = Date.now() + 120;
                    }
                    var ret = origJqHtml.apply(this, arguments);
                    if (keepPaused) {
                        var maxScroll = Math.max(0, el.scrollHeight - el.clientHeight);
                        el._mteProgrammaticUntil = Date.now() + 120;
                        el.scrollTop = Math.min(savedTop, maxScroll);
                        el._mteProgrammaticTop = el.scrollTop;
                        syncJumpButton(el);
                    }
                    return ret;
                }
                return origJqHtml.apply(this, arguments);
            };
            wrappedHtml._mteSwalWrapped = true;
            $.fn.html = wrappedHtml;
        }
    }

    function alignDashboardTileControls() {
        var tbodies = document.querySelectorAll('table.dashboard tbody');
        if (!tbodies || tbodies.length === 0) {
            return;
        }
        var closeSelector = 'i.fa-close.control, i.fa-remove.control, i.fa-times.control';
        for (var i = 0; i < tbodies.length; i++) {
            var firstTr = tbodies[i].rows && tbodies[i].rows[0];
            var td = firstTr && firstTr.cells && firstTr.cells[0];
            if (!td) {
                continue;
            }
            var header = td.querySelector('.tile-header');
            var controls = td.querySelector('.tile-header-right-controls');

            if (!header && td.querySelector('div.section') && td.querySelector('.control')) {
                header = document.createElement('span');
                header.className = 'tile-header mte-legacy-tile-header';
                var leftWrap = document.createElement('span');
                leftWrap.className = 'tile-header-left';
                var rightWrap = document.createElement('span');
                rightWrap.className = 'tile-header-right';
                controls = document.createElement('span');
                controls.className = 'tile-header-right-controls';

                var nonClose = [];
                var closeCtrls = [];
                var children = Array.prototype.slice.call(td.childNodes);
                for (var n = 0; n < children.length; n++) {
                    var node = children[n];
                    if (node.nodeType === 3) {
                        if (node.nodeValue && node.nodeValue.trim()) {
                            leftWrap.appendChild(node);
                        } else if (node.parentNode) {
                            node.parentNode.removeChild(node);
                        }
                        continue;
                    }
                    if (node.nodeType !== 1) {
                        continue;
                    }
                    var isClose = node.matches && node.matches(closeSelector);
                    var isCtrl = (node.matches && node.matches('.control')) ||
                        (node.tagName === 'A' && node.querySelector && node.querySelector('.control') !== null);
                    if (isClose) {
                        closeCtrls.push(node);
                    } else if (isCtrl) {
                        nonClose.push(node);
                    } else {
                        leftWrap.appendChild(node);
                    }
                }
                for (var k = 0; k < nonClose.length; k++) {
                    controls.appendChild(nonClose[k]);
                }
                for (var m = 0; m < closeCtrls.length; m++) {
                    controls.appendChild(closeCtrls[m]);
                }
                rightWrap.appendChild(controls);
                header.appendChild(leftWrap);
                header.appendChild(rightWrap);
                td.appendChild(header);
                continue;
            }

            var closeIcons = td.querySelectorAll(closeSelector);
            if (!closeIcons || closeIcons.length === 0) {
                continue;
            }
            if (!controls && header) {
                var rWrap = header.querySelector('.tile-header-right');
                if (!rWrap) {
                    rWrap = document.createElement('span');
                    rWrap.className = 'tile-header-right';
                    header.appendChild(rWrap);
                }
                controls = document.createElement('span');
                controls.className = 'tile-header-right-controls';
                rWrap.appendChild(controls);
            }
            if (!controls) {
                continue;
            }
            for (var c = 0; c < closeIcons.length; c++) {
                var icon = closeIcons[c];
                if (icon.parentElement !== controls) {
                    controls.appendChild(icon);
                }
            }
        }
    }

    function observeDashboardTiles() {
        if (typeof MutationObserver !== 'function' || cfg.uxTileAlign === false) {
            return;
        }
        var host = document.querySelector('div.frame') || document.querySelector('div.grid');
        if (!host || host._mteTileObserver) {
            return;
        }
        var scheduled = false;
        var obs = new MutationObserver(function () {
            if (scheduled) {
                return;
            }
            scheduled = true;
            setTimeout(function () {
                scheduled = false;
                alignDashboardTileControls();
            }, 40);
        });
        obs.observe(host, { childList: true, subtree: true });
        host._mteTileObserver = obs;
    }

    if (cfg.uxSwalScroll !== false) {
        installSwalSmartAutoScroll();
    }
    if (cfg.uxTileAlign !== false) {
        alignDashboardTileControls();
        if (window.jQuery) {
            window.jQuery(function () {
                alignDashboardTileControls();
                observeDashboardTiles();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            if (cfg.uxSwalScroll !== false) installSwalSmartAutoScroll();
            if (cfg.uxTileAlign !== false) {
                alignDashboardTileControls();
                observeDashboardTiles();
                setTimeout(alignDashboardTileControls, 150);
                setTimeout(alignDashboardTileControls, 600);
            }
        });
    } else if (cfg.uxTileAlign !== false) {
        observeDashboardTiles();
        setTimeout(alignDashboardTileControls, 150);
        setTimeout(alignDashboardTileControls, 600);
    }
})();
