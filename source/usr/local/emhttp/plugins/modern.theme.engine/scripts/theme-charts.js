/* Copyright 2026, Patrick / Community Contributors
 * Harmonizes Unraid Dashboard donut charts (window.colors), RAM legend dots,
 * and percentage text colors (window.fontColor) with the active theme tokens.
 */
(function () {
    'use strict';

    var root = document.documentElement;
    if (!root.classList.contains('mte-active') || root.dataset.mteTheme !== '1') {
        return;
    }

    var cfg = window.MTE_CFG || {};
    var cc = cfg.customColors || {};
    var preset = root.dataset.mtePreset || 'obsidian_crimson';

    var PALETTES = {
        obsidian_crimson: {
            colors: ['#b92334', '#22252c', '#c8b48a', '#6d94b8', '#d93848', '#9aa5b4', '#a89060', '#8f1d2a', '#567896', '#d6c6a5', '#c44552', '#475569'],
            fontNormal: '#c8b48a',
            fontWarn: '#d98a5f',
            fontCrit: '#e03e4f',
            blue: '#8ab4d8'
        },
        emerald_forge: {
            colors: ['#158a57', '#22252c', '#cfa54c', '#5b9bd5', '#1ea86b', '#dfc074', '#7db3e0', '#116e45', '#b08a38', '#457fb3', '#4cc990', '#64748b'],
            fontNormal: '#22b573',
            fontWarn: '#cfa54c',
            fontCrit: '#d94654',
            blue: '#6ba8d6'
        },
        nord_steel: {
            colors: ['#247ba8', '#22252c', '#d4ac58', '#689cc4', '#3598cc', '#e2c27a', '#5280a6', '#1c6085', '#b38d3f', '#8db8d9', '#5cb3db', '#64748b'],
            fontNormal: '#7fb3d9',
            fontWarn: '#d4ac58',
            fontCrit: '#d94c5c',
            blue: '#7fb3d9'
        },
        oled_black: {
            colors: ['#2563eb', '#181b22', '#a1a8b5', '#60a5fa', '#3b82f6', '#cbd5e1', '#94a3b8', '#1d4ed8', '#475569', '#93c5fd', '#22c55e', '#334155'],
            fontNormal: '#22c55e',
            fontWarn: '#eab308',
            fontCrit: '#ef4444',
            blue: '#60a5fa'
        },
        amber_carbon: {
            colors: ['#bd6117', '#22252c', '#d4b475', '#e69d53', '#e07b28', '#cbd5e1', '#b38d4a', '#994c10', '#64748b', '#f2bd7e', '#34c77b', '#475569'],
            fontNormal: '#34c77b',
            fontWarn: '#e07b28',
            fontCrit: '#ef4444',
            blue: '#e69d53'
        },
        clean_slate: {
            colors: ['#52677c', '#22252c', '#a5b0bc', '#8fb0d1', '#6b8299', '#cbd5e1', '#94a3b8', '#3e4f61', '#64748b', '#b8cde0', '#38b87c', '#475569'],
            fontNormal: '#38b87c',
            fontWarn: '#d4ac58',
            fontCrit: '#d94c5c',
            blue: '#8fb0d1'
        }
    };

    var basePal = PALETTES[preset] || PALETTES.obsidian_crimson;
    var pal = {
        colors: basePal.colors.slice(),
        fontNormal: basePal.fontNormal,
        fontWarn: basePal.fontWarn,
        fontCrit: basePal.fontCrit,
        blue: basePal.blue
    };

    if (cc.primaryStrong && cc.chartTrack && cc.secondary && cc.link && cc.primary) {
        pal.colors = [
            cc.primaryStrong, cc.chartTrack, cc.secondary, cc.link,
            cc.primary, basePal.colors[5], basePal.colors[6], basePal.colors[7],
            basePal.colors[8], basePal.colors[9], basePal.colors[10], basePal.colors[11]
        ];
        pal.blue = cc.link;
        pal.fontNormal = cc.statusOk || cc.primary;
        if (preset !== 'obsidian_crimson') {
            pal.fontWarn = cc.secondary;
        }
    }

    function applyPalette() {
        if (Array.isArray(window.colors)) {
            var args = [0, window.colors.length].concat(pal.colors);
            Array.prototype.splice.apply(window.colors, args);
        } else {
            window.colors = pal.colors.slice();
        }
        window.blue = pal.blue;

        window.fontColor = function (l, t1, t2) {
            if (t1 > 0 && l >= t1) return pal.fontCrit;
            if (t2 > 0 && l >= t2) return pal.fontWarn;
            return pal.fontNormal;
        };

        var pies = document.querySelectorAll('.sys0, .sys1, .sys2, .sys3');
        for (var i = 0; i < pies.length; i++) {
            var c = (pies[i].style.color || '').toLowerCase().replace(/\s+/g, '');
            if (!c || c === '#4f8a10' || c === 'rgb(79,138,16)') {
                pies[i].style.color = pal.fontNormal;
            } else if (c === '#e68a00' || c === 'rgb(230,138,0)') {
                pies[i].style.color = pal.fontWarn;
            }
        }
    }

    applyPalette();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            applyPalette();
            setTimeout(applyPalette, 150);
        });
    } else {
        setTimeout(applyPalette, 150);
    }
})();
