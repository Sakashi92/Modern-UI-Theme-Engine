<?php
/* Copyright 2026, Patrick / Community Contributors
 * Modern UI & Theme Engine (modern.theme.engine) for Unraid 7.3+
 * Core configuration, allowlist sanitization, color math, and opt-in login hook sync.
 */

const MTE_PLUGIN_NAME    = 'modern.theme.engine';
const MTE_PLUGIN_VERSION = '0.1.1';
const MTE_CFG_DIR        = '/boot/config/plugins/modern.theme.engine';
const MTE_CFG_FILE       = '/boot/config/plugins/modern.theme.engine/modern.theme.engine.cfg';
const MTE_ASSETS_DIR     = '/boot/config/plugins/modern.theme.engine/assets';
const MTE_PRESETS_DIR    = '/boot/config/plugins/modern.theme.engine/presets';
const MTE_LOGIN_INI      = '/etc/php.d/mte_login.ini';
const MTE_LOGIN_SCRIPT   = '/usr/local/emhttp/plugins/modern.theme.engine/include/login_theme.php';
const MTE_PHP_FPM_PID    = '/var/run/php-fpm.pid';

/**
 * Canonical slot keys for smartphone bottom navigation (< 768px).
 */
function mte_allowed_nav_slot_keys(): array
{
    return ['Dashboard', 'Main', 'Docker', 'VMs', 'LXC', 'Shares', 'Apps', 'Plugins', 'Settings'];
}

/**
 * Allowed bottom navigation slots on smartphones (< 768px).
 */
function mte_allowed_nav_slots(?string $lang = null): array
{
    return [
        'Dashboard' => ['label' => 'Dashboard', 'href' => '/Dashboard', 'icon' => 'fa-dashboard'],
        'Main'      => ['label' => 'Main',      'href' => '/Main',      'icon' => 'fa-hdd-o'],
        'Docker'    => ['label' => 'Docker',    'href' => '/Docker',    'icon' => 'fa-cubes'],
        'VMs'       => ['label' => 'VMs',       'href' => '/VMs',       'icon' => 'fa-desktop'],
        'LXC'       => ['label' => 'LXC',       'href' => '/LXC',       'icon' => 'fa-server'],
        'Shares'    => ['label' => mte_t('slot_shares', [], $lang),     'href' => '/Shares',   'icon' => 'fa-folder-open'],
        'Apps'      => ['label' => 'Apps',      'href' => '/Apps',      'icon' => 'fa-th'],
        'Plugins'   => ['label' => 'Plugins',   'href' => '/Plugins',   'icon' => 'fa-plug'],
        'Settings'  => ['label' => mte_t('slot_settings', [], $lang),   'href' => '/Settings', 'icon' => 'fa-cog'],
    ];
}

/**
 * Allowed semantic style enums.
 */
function mte_style_allowlists(): array
{
    return [
        'presets'     => ['obsidian_crimson', 'emerald_forge', 'nord_steel', 'oled_black', 'amber_carbon', 'clean_slate'],
        'radius'      => ['sharp', 'modern', 'soft'],
        'glow'        => ['off', 'subtle', 'medium'],
        'density'     => ['compact', 'standard'],
        'iconStyles'  => ['off', 'mono', 'accent'],
        'langs'       => ['auto', 'de', 'en'],
        'headerModes' => ['stock', 'gradient', 'image', 'split'],
        'logoTints'   => ['none', 'preset', 'crimson', 'emerald', 'cyan', 'amber'],
        'watermarks'  => ['off', 'geometric', 'custom'],
    ];
}

/**
 * Returns default plugin configuration (Opt-in login hook is disabled by default).
 */
function mte_default_config(): array
{
    return [
        'ENABLED'          => '1',
        'MOD_THEME'        => '1',
        'MOD_HEADER'       => '1',
        'MOD_MOBILE'       => '1',
        'MOD_UX'           => '1',
        'MOD_LOGIN'        => '0',
        'PRESET'           => 'obsidian_crimson',
        'COLOR_BG'         => '',
        'COLOR_SURFACE'    => '',
        'COLOR_PRIMARY'    => '',
        'COLOR_SECONDARY'  => '',
        'COLOR_LINK'       => '',
        'COLOR_STATUS_OK'  => '',
        'RADIUS'           => 'modern',
        'GLOW'             => 'subtle',
        'DENSITY'          => 'standard',
        'ICON_STYLE'       => 'off',
        'HEADER_MODE'      => 'gradient',
        'HEADER_HEIGHT'    => '90',
        'HEADER_OVERLAY'   => '45',
        'LOGO_TINT'        => 'preset',
        'WATERMARK'        => 'off',
        'MOBILE_NAV_SLOTS' => 'Dashboard,Main,Docker,Shares',
        'UX_SWAL_SCROLL'   => '1',
        'UX_TILE_ALIGN'    => '1',
        'SHOW_TOGGLE'      => '1',
        'UI_LANG'          => 'auto',
    ];
}

/**
 * Normalizes a #rrggbb hex string or returns empty string.
 */
function mte_sanitize_hex($value): string
{
    $v = strtolower(trim((string)$value));
    return preg_match('/^#[0-9a-f]{6}$/', $v) === 1 ? $v : '';
}

/**
 * Sanitizes a 4-item comma-separated mobile bottom bar slot list.
 */
function mte_sanitize_nav_slots($value): string
{
    $allowed = mte_allowed_nav_slot_keys();
    $raw = is_array($value) ? $value : explode(',', (string)$value);
    $picked = [];
    foreach ($raw as $item) {
        $key = trim((string)$item);
        if (in_array($key, $allowed, true) && !in_array($key, $picked, true)) {
            $picked[] = $key;
        }
        if (count($picked) === 4) {
            break;
        }
    }
    foreach (['Dashboard', 'Main', 'Docker', 'Shares'] as $fallback) {
        if (count($picked) >= 4) {
            break;
        }
        if (!in_array($fallback, $picked, true)) {
            $picked[] = $fallback;
        }
    }
    return implode(',', array_slice($picked, 0, 4));
}

/**
 * Validates and normalizes plugin configuration against strict allowlists.
 */
function mte_sanitize_config(array $input): array
{
    $defaults = mte_default_config();
    $lists    = mte_style_allowlists();

    $bool = static function ($val, string $fallback): string {
        if ($val === true || $val === 1 || $val === '1' || $val === 'on' || $val === 'true') {
            return '1';
        }
        if ($val === false || $val === 0 || $val === '0' || $val === 'off' || $val === 'false' || $val === '') {
            return '0';
        }
        return $fallback;
    };

    $enum = static function ($val, array $allowed, string $fallback): string {
        $str = (string)$val;
        return in_array($str, $allowed, true) ? $str : $fallback;
    };

    $clampInt = static function ($val, int $min, int $max, string $fallback): string {
        if (!is_numeric($val)) {
            return $fallback;
        }
        $n = (int)$val;
        return (string)max($min, min($max, $n));
    };

    return [
        'ENABLED'          => array_key_exists('ENABLED', $input) ? $bool($input['ENABLED'], $defaults['ENABLED']) : $defaults['ENABLED'],
        'MOD_THEME'        => array_key_exists('MOD_THEME', $input) ? $bool($input['MOD_THEME'], $defaults['MOD_THEME']) : $defaults['MOD_THEME'],
        'MOD_HEADER'       => array_key_exists('MOD_HEADER', $input) ? $bool($input['MOD_HEADER'], $defaults['MOD_HEADER']) : $defaults['MOD_HEADER'],
        'MOD_MOBILE'       => array_key_exists('MOD_MOBILE', $input) ? $bool($input['MOD_MOBILE'], $defaults['MOD_MOBILE']) : $defaults['MOD_MOBILE'],
        'MOD_UX'           => array_key_exists('MOD_UX', $input) ? $bool($input['MOD_UX'], $defaults['MOD_UX']) : $defaults['MOD_UX'],
        'MOD_LOGIN'        => array_key_exists('MOD_LOGIN', $input) ? $bool($input['MOD_LOGIN'], $defaults['MOD_LOGIN']) : $defaults['MOD_LOGIN'],
        'PRESET'           => array_key_exists('PRESET', $input) ? $enum($input['PRESET'], $lists['presets'], $defaults['PRESET']) : $defaults['PRESET'],
        'COLOR_BG'         => array_key_exists('COLOR_BG', $input) ? mte_sanitize_hex($input['COLOR_BG']) : '',
        'COLOR_SURFACE'    => array_key_exists('COLOR_SURFACE', $input) ? mte_sanitize_hex($input['COLOR_SURFACE']) : '',
        'COLOR_PRIMARY'    => array_key_exists('COLOR_PRIMARY', $input) ? mte_sanitize_hex($input['COLOR_PRIMARY']) : '',
        'COLOR_SECONDARY'  => array_key_exists('COLOR_SECONDARY', $input) ? mte_sanitize_hex($input['COLOR_SECONDARY']) : '',
        'COLOR_LINK'       => array_key_exists('COLOR_LINK', $input) ? mte_sanitize_hex($input['COLOR_LINK']) : '',
        'COLOR_STATUS_OK'  => array_key_exists('COLOR_STATUS_OK', $input) ? mte_sanitize_hex($input['COLOR_STATUS_OK']) : '',
        'RADIUS'           => array_key_exists('RADIUS', $input) ? $enum($input['RADIUS'], $lists['radius'], $defaults['RADIUS']) : $defaults['RADIUS'],
        'GLOW'             => array_key_exists('GLOW', $input) ? $enum($input['GLOW'], $lists['glow'], $defaults['GLOW']) : $defaults['GLOW'],
        'DENSITY'          => array_key_exists('DENSITY', $input) ? $enum($input['DENSITY'], $lists['density'], $defaults['DENSITY']) : $defaults['DENSITY'],
        'ICON_STYLE'       => array_key_exists('ICON_STYLE', $input) ? $enum($input['ICON_STYLE'], $lists['iconStyles'], $defaults['ICON_STYLE']) : $defaults['ICON_STYLE'],
        'HEADER_MODE'      => array_key_exists('HEADER_MODE', $input) ? $enum($input['HEADER_MODE'], $lists['headerModes'], $defaults['HEADER_MODE']) : $defaults['HEADER_MODE'],
        'HEADER_HEIGHT'    => array_key_exists('HEADER_HEIGHT', $input) ? $clampInt($input['HEADER_HEIGHT'], 60, 140, $defaults['HEADER_HEIGHT']) : $defaults['HEADER_HEIGHT'],
        'HEADER_OVERLAY'   => array_key_exists('HEADER_OVERLAY', $input) ? $clampInt($input['HEADER_OVERLAY'], 0, 80, $defaults['HEADER_OVERLAY']) : $defaults['HEADER_OVERLAY'],
        'LOGO_TINT'        => array_key_exists('LOGO_TINT', $input) ? $enum($input['LOGO_TINT'], $lists['logoTints'], $defaults['LOGO_TINT']) : $defaults['LOGO_TINT'],
        'WATERMARK'        => array_key_exists('WATERMARK', $input) ? $enum($input['WATERMARK'], $lists['watermarks'], $defaults['WATERMARK']) : $defaults['WATERMARK'],
        'MOBILE_NAV_SLOTS' => array_key_exists('MOBILE_NAV_SLOTS', $input) ? mte_sanitize_nav_slots($input['MOBILE_NAV_SLOTS']) : $defaults['MOBILE_NAV_SLOTS'],
        'UX_SWAL_SCROLL'   => array_key_exists('UX_SWAL_SCROLL', $input) ? $bool($input['UX_SWAL_SCROLL'], $defaults['UX_SWAL_SCROLL']) : $defaults['UX_SWAL_SCROLL'],
        'UX_TILE_ALIGN'    => array_key_exists('UX_TILE_ALIGN', $input) ? $bool($input['UX_TILE_ALIGN'], $defaults['UX_TILE_ALIGN']) : $defaults['UX_TILE_ALIGN'],
        'SHOW_TOGGLE'      => array_key_exists('SHOW_TOGGLE', $input) ? $bool($input['SHOW_TOGGLE'], $defaults['SHOW_TOGGLE']) : $defaults['SHOW_TOGGLE'],
        'UI_LANG'          => array_key_exists('UI_LANG', $input) ? $enum($input['UI_LANG'], $lists['langs'], $defaults['UI_LANG']) : $defaults['UI_LANG'],
    ];
}

/**
 * Loads current configuration from flash storage, merged with defaults.
 */
function mte_load_config(): array
{
    $defaults = mte_default_config();
    if (!is_file(MTE_CFG_FILE)) {
        return $defaults;
    }
    $parsed = @parse_ini_file(MTE_CFG_FILE, false, INI_SCANNER_RAW);
    if (!is_array($parsed)) {
        return $defaults;
    }
    return mte_sanitize_config(array_merge($defaults, $parsed));
}

/**
 * Atomically saves sanitized configuration to flash storage.
 */
function mte_save_config(array $cfg): bool
{
    $clean = mte_sanitize_config($cfg);

    if (!is_dir(MTE_CFG_DIR)) {
        if (!@mkdir(MTE_CFG_DIR, 0755, true) && !is_dir(MTE_CFG_DIR)) {
            return false;
        }
    }

    $lines = [];
    foreach ($clean as $key => $value) {
        $lines[] = sprintf('%s="%s"', $key, $value);
    }
    $content = implode("\n", $lines) . "\n";

    $tmpFile = MTE_CFG_FILE . '.tmp.' . getmypid();
    if (@file_put_contents($tmpFile, $content) === false) {
        @unlink($tmpFile);
        return false;
    }
    if (!@rename($tmpFile, MTE_CFG_FILE)) {
        @unlink($tmpFile);
        return false;
    }
    return true;
}

/**
 * Escapes text for safe HTML output.
 */
function mte_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Returns true if emergency ?notheme=1 bypass was requested.
 */
function mte_is_bypass_active(): bool
{
    return isset($_GET['notheme']) && (string)$_GET['notheme'] === '1';
}

/**
 * Returns default 6 semantic hex colors for a built-in preset.
 */
function mte_preset_default_colors(string $preset): array
{
    $map = [
        'obsidian_crimson' => [
            'COLOR_BG'        => '#0d0e11',
            'COLOR_SURFACE'   => '#14161a',
            'COLOR_PRIMARY'   => '#d93848',
            'COLOR_SECONDARY' => '#c8b48a',
            'COLOR_LINK'      => '#8ab4d8',
            'COLOR_STATUS_OK' => '#c8b48a',
        ],
        'emerald_forge' => [
            'COLOR_BG'        => '#0d0e11',
            'COLOR_SURFACE'   => '#14161a',
            'COLOR_PRIMARY'   => '#1ea86b',
            'COLOR_SECONDARY' => '#cfa54c',
            'COLOR_LINK'      => '#6ba8d6',
            'COLOR_STATUS_OK' => '#1ea86b',
        ],
        'nord_steel' => [
            'COLOR_BG'        => '#0e1116',
            'COLOR_SURFACE'   => '#151921',
            'COLOR_PRIMARY'   => '#3598cc',
            'COLOR_SECONDARY' => '#d4ac58',
            'COLOR_LINK'      => '#7fb3d9',
            'COLOR_STATUS_OK' => '#3598cc',
        ],
        'oled_black' => [
            'COLOR_BG'        => '#000000',
            'COLOR_SURFACE'   => '#0b0c0f',
            'COLOR_PRIMARY'   => '#3b82f6',
            'COLOR_SECONDARY' => '#a1a8b5',
            'COLOR_LINK'      => '#60a5fa',
            'COLOR_STATUS_OK' => '#22c55e',
        ],
        'amber_carbon' => [
            'COLOR_BG'        => '#0e0e10',
            'COLOR_SURFACE'   => '#16171a',
            'COLOR_PRIMARY'   => '#e07b28',
            'COLOR_SECONDARY' => '#d4b475',
            'COLOR_LINK'      => '#e69d53',
            'COLOR_STATUS_OK' => '#34c77b',
        ],
        'clean_slate' => [
            'COLOR_BG'        => '#111215',
            'COLOR_SURFACE'   => '#191b20',
            'COLOR_PRIMARY'   => '#6b8299',
            'COLOR_SECONDARY' => '#a5b0bc',
            'COLOR_LINK'      => '#8fb0d1',
            'COLOR_STATUS_OK' => '#38b87c',
        ],
    ];
    return $map[$preset] ?? $map['obsidian_crimson'];
}

/**
 * Returns true if any custom semantic color override is stored.
 */
function mte_has_custom_colors(array $cfg): bool
{
    foreach (['COLOR_BG', 'COLOR_SURFACE', 'COLOR_PRIMARY', 'COLOR_SECONDARY', 'COLOR_LINK', 'COLOR_STATUS_OK'] as $k) {
        if (!empty($cfg[$k])) {
            return true;
        }
    }
    return false;
}

/**
 * Converts #rrggbb hex string to [r, g, b].
 */
function mte_hex_to_rgb(string $hex): array
{
    $clean = ltrim($hex, '#');
    if (strlen($clean) !== 6 || !ctype_xdigit($clean)) {
        return [20, 22, 26];
    }
    return [
        hexdec(substr($clean, 0, 2)),
        hexdec(substr($clean, 2, 2)),
        hexdec(substr($clean, 4, 2)),
    ];
}

/**
 * Linearly blends color A and color B by ratioB (0.0..1.0).
 */
function mte_mix_hex(string $hexA, string $hexB, float $ratioB): string
{
    $ratioB = max(0.0, min(1.0, $ratioB));
    $ratioA = 1.0 - $ratioB;
    [$r1, $g1, $b1] = mte_hex_to_rgb($hexA);
    [$r2, $g2, $b2] = mte_hex_to_rgb($hexB);
    return sprintf(
        '#%02x%02x%02x',
        (int)round($r1 * $ratioA + $r2 * $ratioB),
        (int)round($g1 * $ratioA + $g2 * $ratioB),
        (int)round($b1 * $ratioA + $b2 * $ratioB)
    );
}

/**
 * Formats rgba(r, g, b, alpha) from #rrggbb.
 */
function mte_hex_rgba(string $hex, float $alpha): string
{
    [$r, $g, $b] = mte_hex_to_rgb($hex);
    $a = rtrim(rtrim(sprintf('%.3F', max(0.0, min(1.0, $alpha))), '0'), '.');
    return sprintf('rgba(%d, %d, %d, %s)', $r, $g, $b, $a === '' ? '0' : $a);
}

/**
 * Relative sRGB luminance for WCAG contrast checks.
 */
function mte_rel_luminance(string $hex): float
{
    $rgb = mte_hex_to_rgb($hex);
    $lin = [];
    foreach ($rgb as $ch) {
        $c = $ch / 255.0;
        $lin[] = ($c <= 0.03928) ? ($c / 12.92) : pow(($c + 0.055) / 1.055, 2.4);
    }
    return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
}

/**
 * Computes WCAG 2.1 contrast ratio (1.0 .. 21.0) between two hex colors.
 */
function mte_contrast_ratio(string $hexA, string $hexB): float
{
    $l1 = mte_rel_luminance($hexA);
    $l2 = mte_rel_luminance($hexB);
    return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
}

/**
 * Selects readable dark or white foreground text for a fill color.
 */
function mte_contrast_text(string $hex): string
{
    [$r, $g, $b] = mte_hex_to_rgb($hex);
    $lum = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255.0;
    return $lum >= 0.58 ? '#09100e' : '#ffffff';
}

/**
 * Converts #rrggbb into "H S% L%" triplet for Unraid .unapi Tailwind HSL tokens.
 */
function mte_hex_to_hsl_triplet(string $hex): string
{
    [$r, $g, $b] = mte_hex_to_rgb($hex);
    $rf  = $r / 255.0;
    $gf  = $g / 255.0;
    $bf  = $b / 255.0;
    $max = max($rf, $gf, $bf);
    $min = min($rf, $gf, $bf);
    $l   = ($max + $min) / 2.0;

    if ($max === $min) {
        $h = 0.0;
        $s = 0.0;
    } else {
        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2.0 - $max - $min) : $d / ($max + $min);
        if ($max === $rf) {
            $h = ($gf - $bf) / $d + ($gf < $bf ? 6.0 : 0.0);
        } elseif ($max === $gf) {
            $h = ($bf - $rf) / $d + 2.0;
        } else {
            $h = ($rf - $gf) / $d + 4.0;
        }
        $h /= 6.0;
    }
    return sprintf('%d %d%% %d%%', (int)round($h * 360.0), (int)round($s * 100.0), (int)round($l * 100.0));
}

/**
 * Resolves all derived runtime CSS tokens for the current configuration.
 */
function mte_effective_colors(array $cfg): array
{
    $preset   = $cfg['PRESET'] ?? 'obsidian_crimson';
    $defaults = mte_preset_default_colors($preset);

    $bg        = !empty($cfg['COLOR_BG'])        ? $cfg['COLOR_BG']        : $defaults['COLOR_BG'];
    $surface   = !empty($cfg['COLOR_SURFACE'])   ? $cfg['COLOR_SURFACE']   : $defaults['COLOR_SURFACE'];
    $primary   = !empty($cfg['COLOR_PRIMARY'])   ? $cfg['COLOR_PRIMARY']   : $defaults['COLOR_PRIMARY'];
    $secondary = !empty($cfg['COLOR_SECONDARY']) ? $cfg['COLOR_SECONDARY'] : $defaults['COLOR_SECONDARY'];
    $link      = !empty($cfg['COLOR_LINK'])      ? $cfg['COLOR_LINK']      : $defaults['COLOR_LINK'];
    $statusOk  = !empty($cfg['COLOR_STATUS_OK']) ? $cfg['COLOR_STATUS_OK'] : $defaults['COLOR_STATUS_OK'];

    $bgDeep        = mte_mix_hex($bg, '#000000', 0.35);
    $surfaceAlt    = mte_mix_hex($surface, '#ffffff', 0.06);
    $navBg         = mte_mix_hex($surface, '#000000', 0.20);
    $chartTrack    = mte_mix_hex($surface, '#ffffff', 0.10);
    $primaryStrong = mte_mix_hex($primary, '#000000', 0.16);
    $hoverText     = mte_contrast_text($primaryStrong);
    $borderBase    = (!empty($cfg['COLOR_PRIMARY']) || $preset === 'obsidian_crimson') ? $primary : $secondary;

    return [
        'bg'            => $bg,
        'bgDeep'        => $bgDeep,
        'surface'       => $surface,
        'surfaceAlt'    => $surfaceAlt,
        'headerBg'      => $bg,
        'navBg'         => $navBg,
        'chartTrack'    => $chartTrack,
        'primary'       => $primary,
        'primaryStrong' => $primaryStrong,
        'primaryDim'    => mte_hex_rgba($primary, 0.13),
        'primaryGlow'   => mte_hex_rgba($primary, 0.16),
        'borderStrong'  => mte_hex_rgba($borderBase, 0.48),
        'hoverText'     => $hoverText,
        'secondary'     => $secondary,
        'secondaryDim'  => mte_hex_rgba($secondary, 0.12),
        'secondaryGlow' => mte_hex_rgba($secondary, 0.14),
        'link'          => $link,
        'statusOk'      => $statusOk,
        'hslBg'         => mte_hex_to_hsl_triplet($bg),
        'hslSurface'    => mte_hex_to_hsl_triplet($surface),
        'hslElevated'   => mte_hex_to_hsl_triplet($surfaceAlt),
        'hslPrimary'    => mte_hex_to_hsl_triplet($primary),
        'hslPrimaryFg'  => $hoverText === '#ffffff' ? '0 0% 98%' : '220 20% 6%',
    ];
}

/**
 * Resolves header logo CSS filter for the configured tint mode.
 */
function mte_resolve_logo_filter(array $cfg): string
{
    $tint = $cfg['LOGO_TINT'] ?? 'preset';
    if ($tint === 'none') {
        return 'none';
    }
    if ($tint === 'preset') {
        $map = [
            'obsidian_crimson' => 'crimson',
            'emerald_forge'    => 'emerald',
            'nord_steel'       => 'cyan',
            'oled_black'       => 'cyan',
            'amber_carbon'     => 'amber',
            'clean_slate'      => 'none',
        ];
        $tint = $map[$cfg['PRESET'] ?? 'obsidian_crimson'] ?? 'none';
    }
    $filters = [
        'crimson' => 'hue-rotate(-26deg) saturate(1.15) brightness(0.95)',
        'emerald' => 'hue-rotate(115deg) saturate(0.95) brightness(1.05)',
        'cyan'    => 'hue-rotate(185deg) saturate(0.90) brightness(1.10)',
        'amber'   => 'saturate(1.05) brightness(1.00)',
    ];
    return $filters[$tint] ?? 'none';
}

/**
 * Finds the stored file path for an uploaded image slot (banner_bg, banner_center, watermark).
 */
function mte_find_asset_file(string $slot): ?string
{
    $allowedSlots = ['banner_bg', 'banner_center', 'watermark'];
    if (!in_array($slot, $allowedSlots, true)) {
        return null;
    }
    foreach (['png', 'jpg', 'webp'] as $ext) {
        $path = MTE_ASSETS_DIR . '/' . $slot . '.' . $ext;
        if (is_file($path) && is_readable($path)) {
            return $path;
        }
    }
    return null;
}

/**
 * Encodes an existing uploaded asset slot as a data URI (empty string if missing).
 */
function mte_asset_to_data_uri(string $slot): string
{
    $path = mte_find_asset_file($slot);
    if ($path === null) {
        return '';
    }
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') {
        return '';
    }
    $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $mime = $ext === 'png' ? 'image/png' : ($ext === 'webp' ? 'image/webp' : 'image/jpeg');
    return 'data:' . $mime . ';base64,' . base64_encode($raw);
}

/**
 * Strictly validates and atomically saves a base64 / data-URI image into an asset slot.
 */
function mte_save_asset_from_b64(string $slot, string $dataOrB64): array
{
    $allowedSlots = ['banner_bg', 'banner_center', 'watermark'];
    if (!in_array($slot, $allowedSlots, true)) {
        return ['ok' => false, 'error' => mte_t('err_invalid_slot')];
    }

    $b64 = trim($dataOrB64);
    if (strpos($b64, 'data:') === 0) {
        $commaPos = strpos($b64, ',');
        if ($commaPos !== false) {
            $b64 = substr($b64, $commaPos + 1);
        }
    }
    $b64 = preg_replace('/\s+/', '', $b64);
    if ($b64 === '' || strlen($b64) > 3200000) {
        return ['ok' => false, 'error' => mte_t('err_img_bounds')];
    }
    $decoded = base64_decode($b64, true);
    if ($decoded === false) {
        return ['ok' => false, 'error' => mte_t('err_invalid_b64')];
    }

    return mte_save_asset_binary($slot, $decoded);
}

/**
 * Validates raw image bytes (JPG/PNG/WebP max 2 MB; no SVG) and writes them atomically.
 */
function mte_save_asset_binary(string $slot, string $raw): array
{
    $allowedSlots = ['banner_bg', 'banner_center', 'watermark'];
    if (!in_array($slot, $allowedSlots, true)) {
        return ['ok' => false, 'error' => mte_t('err_invalid_slot')];
    }

    $rawLen = strlen($raw);
    if ($rawLen <= 0 || $rawLen > 2 * 1024 * 1024) {
        return ['ok' => false, 'error' => mte_t('err_img_bounds')];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = (string)@finfo_buffer($finfo, $raw);
            @finfo_close($finfo);
        }
    }
    $imgInfo = function_exists('getimagesizefromstring') ? @getimagesizefromstring($raw) : false;
    $imgMime = is_array($imgInfo) ? (string)($imgInfo['mime'] ?? '') : '';

    if ($imgMime === '' || !isset($allowedMimes[$imgMime]) || ($mime !== '' && $mime !== $imgMime)) {
        return ['ok' => false, 'error' => mte_t('err_invalid_img_type')];
    }

    $ext = $allowedMimes[$imgMime];

    if (!is_dir(MTE_ASSETS_DIR)) {
        if (!@mkdir(MTE_ASSETS_DIR, 0755, true) && !is_dir(MTE_ASSETS_DIR)) {
            return ['ok' => false, 'error' => mte_t('err_mkdir_assets')];
        }
    }

    $target  = MTE_ASSETS_DIR . '/' . $slot . '.' . $ext;
    $tmpDest = $target . '.tmp.' . getmypid();
    if (@file_put_contents($tmpDest, $raw) === false) {
        @unlink($tmpDest);
        return ['ok' => false, 'error' => mte_t('err_file_write')];
    }
    @chmod($tmpDest, 0644);
    if (!@rename($tmpDest, $target)) {
        @unlink($tmpDest);
        return ['ok' => false, 'error' => mte_t('err_file_rename')];
    }

    foreach (['png', 'jpg', 'webp'] as $otherExt) {
        if ($otherExt === $ext) {
            continue;
        }
        $old = MTE_ASSETS_DIR . '/' . $slot . '.' . $otherExt;
        if (is_file($old)) {
            @unlink($old);
        }
    }

    return [
        'ok'   => true,
        'slot' => $slot,
        'ext'  => $ext,
        'url'  => '/plugins/modern.theme.engine/include/asset.php?slot=' . $slot . '&v=' . (int)@filemtime($target),
    ];
}

/**
 * Detects whether another /etc/php.d/*.ini file sets auto_prepend_file.
 */
function mte_detect_prepend_conflict(): ?string
{
    $files = @glob('/etc/php.d/*.ini');
    if (!is_array($files)) {
        return null;
    }
    foreach ($files as $file) {
        $base = basename($file);
        if ($base === 'mte_login.ini' || !is_readable($file)) {
            continue;
        }
        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            continue;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === ';' || $trimmed[0] === '#') {
                continue;
            }
            if (preg_match('/^auto_prepend_file\s*=\s*(.+)$/i', $trimmed, $m) === 1) {
                $val = trim($m[1], " \t\r\n\"'");
                if ($val !== '' && strcasecmp($val, 'none') !== 0) {
                    return $base;
                }
            }
        }
    }
    return null;
}

/**
 * Schedules a graceful SIGUSR2 reload of php-fpm after the HTTP response finishes.
 */
function mte_schedule_php_fpm_reload(): void
{
    static $scheduled = false;
    if ($scheduled) {
        return;
    }
    $scheduled = true;

    register_shutdown_function(static function (): void {
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        }
        $rawPid = @file_get_contents(MTE_PHP_FPM_PID);
        if (!is_string($rawPid)) {
            return;
        }
        $rawPid = trim($rawPid);
        if ($rawPid === '' || !ctype_digit($rawPid)) {
            return;
        }
        $pid = (int)$rawPid;
        if ($pid <= 1) {
            return;
        }
        $comm = trim((string)@file_get_contents('/proc/' . $pid . '/comm'));
        if ($comm !== 'php-fpm') {
            return;
        }
        if (function_exists('posix_kill')) {
            @posix_kill($pid, defined('SIGUSR2') ? SIGUSR2 : 12);
        }
    });
}

/**
 * Dynamically creates or removes /etc/php.d/mte_login.ini for Opt-in login theming.
 */
function mte_sync_login_hook(array $cfg): array
{
    $wantActive = (($cfg['ENABLED'] ?? '0') === '1' && ($cfg['MOD_LOGIN'] ?? '0') === '1');

    if ($wantActive) {
        if (!is_file(MTE_LOGIN_SCRIPT)) {
            return ['ok' => false, 'changed' => false, 'error' => mte_t('err_login_missing')];
        }
        $conflict = mte_detect_prepend_conflict();
        if ($conflict !== null) {
            $removed = false;
            if (is_file(MTE_LOGIN_INI) && @unlink(MTE_LOGIN_INI)) {
                mte_schedule_php_fpm_reload();
                $removed = true;
            }
            return [
                'ok'      => false,
                'changed' => $removed,
                'error'   => mte_t('err_login_conflict', ['file' => $conflict]),
            ];
        }

        $desired = 'auto_prepend_file = "' . MTE_LOGIN_SCRIPT . '"' . "\n";
        $current = is_file(MTE_LOGIN_INI) ? @file_get_contents(MTE_LOGIN_INI) : false;
        if ($current !== $desired) {
            $tmpFile = MTE_LOGIN_INI . '.tmp.' . getmypid();
            if (@file_put_contents($tmpFile, $desired) === false) {
                @unlink($tmpFile);
                return ['ok' => false, 'changed' => false, 'error' => mte_t('err_login_write')];
            }
            @chmod($tmpFile, 0644);
            if (!@rename($tmpFile, MTE_LOGIN_INI)) {
                @unlink($tmpFile);
                return ['ok' => false, 'changed' => false, 'error' => mte_t('err_login_enable')];
            }
            mte_schedule_php_fpm_reload();
            return ['ok' => true, 'changed' => true, 'error' => null];
        }
        return ['ok' => true, 'changed' => false, 'error' => null];
    }

    if (is_file(MTE_LOGIN_INI)) {
        if (!@unlink(MTE_LOGIN_INI)) {
            return ['ok' => false, 'changed' => false, 'error' => mte_t('err_login_remove')];
        }
        mte_schedule_php_fpm_reload();
        return ['ok' => true, 'changed' => true, 'error' => null];
    }

    return ['ok' => true, 'changed' => false, 'error' => null];
}

require_once __DIR__ . '/i18n.php';
