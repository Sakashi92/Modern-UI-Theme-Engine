<?php
/* Copyright 2026, Patrick / Community Contributors
 * Built-in neutral presets + Community JSON Schema v1 validator & custom preset storage.
 */

require_once __DIR__ . '/config.php';

/**
 * Returns metadata and swatch previews for all 6 neutral built-in presets.
 */
function mte_builtin_presets_meta(?string $lang = null): array
{
    return [
        'obsidian_crimson' => [
            'title'  => 'Obsidian Crimson',
            'desc'   => mte_t('preset_desc_obsidian_crimson', [], $lang),
            'tint'   => 'crimson',
            'colors' => ['#14161a', '#d93848', '#c8b48a', '#8ab4d8'],
        ],
        'emerald_forge' => [
            'title'  => 'Emerald Forge',
            'desc'   => mte_t('preset_desc_emerald_forge', [], $lang),
            'tint'   => 'emerald',
            'colors' => ['#14161a', '#1ea86b', '#cfa54c', '#6ba8d6'],
        ],
        'nord_steel' => [
            'title'  => 'Nord Steel',
            'desc'   => mte_t('preset_desc_nord_steel', [], $lang),
            'tint'   => 'cyan',
            'colors' => ['#151921', '#3598cc', '#d4ac58', '#7fb3d9'],
        ],
        'oled_black' => [
            'title'  => 'OLED Pitch Black',
            'desc'   => mte_t('preset_desc_oled_black', [], $lang),
            'tint'   => 'cyan',
            'colors' => ['#0b0c0f', '#3b82f6', '#a1a8b5', '#60a5fa'],
        ],
        'amber_carbon' => [
            'title'  => 'Amber Carbon',
            'desc'   => mte_t('preset_desc_amber_carbon', [], $lang),
            'tint'   => 'amber',
            'colors' => ['#16171a', '#e07b28', '#d4b475', '#e69d53'],
        ],
        'clean_slate' => [
            'title'  => 'Clean Slate',
            'desc'   => mte_t('preset_desc_clean_slate', [], $lang),
            'tint'   => 'none',
            'colors' => ['#191b20', '#6b8299', '#a5b0bc', '#8fb0d1'],
        ],
    ];
}

/**
 * Exports active configuration into a clean JSON Schema v1 preset array.
 */
function mte_export_preset_array(array $cfg, string $name = '', string $author = '', bool $includeAssets = false): array
{
    $eff  = mte_effective_colors($cfg);
    $meta = mte_builtin_presets_meta();
    $pKey = $cfg['PRESET'] ?? 'obsidian_crimson';

    $out = [
        'schema' => 1,
        'name'   => $name !== '' ? mb_substr(trim($name), 0, 64) : ($meta[$pKey]['title'] ?? mte_t('preset_custom_default')),
        'author' => $author !== '' ? mb_substr(trim($author), 0, 64) : 'Modern UI User',
        'colors' => [
            'bg'        => $eff['bg'],
            'surface'   => $eff['surface'],
            'primary'   => $eff['primary'],
            'secondary' => $eff['secondary'],
            'link'      => $eff['link'],
            'status_ok' => $eff['statusOk'],
        ],
        'style' => [
            'radius'     => $cfg['RADIUS'] ?? 'modern',
            'glow'       => $cfg['GLOW'] ?? 'subtle',
            'density'    => $cfg['DENSITY'] ?? 'standard',
            'icon_style' => $cfg['ICON_STYLE'] ?? 'off',
        ],
        'header' => [
            'mode'            => $cfg['HEADER_MODE'] ?? 'gradient',
            'height'          => (int)($cfg['HEADER_HEIGHT'] ?? 90),
            'overlay_opacity' => (int)($cfg['HEADER_OVERLAY'] ?? 45),
            'logo_tint'       => $cfg['LOGO_TINT'] ?? 'preset',
            'watermark'       => $cfg['WATERMARK'] ?? 'off',
        ],
    ];

    if ($includeAssets) {
        $assets = [];
        foreach (['banner_bg', 'banner_center', 'watermark'] as $slot) {
            $uri = mte_asset_to_data_uri($slot);
            if ($uri !== '') {
                $assets[$slot] = $uri;
            }
        }
        if (!empty($assets)) {
            $out['assets'] = $assets;
        }
    }

    return $out;
}

/**
 * Strictly validates an untrusted JSON v1 preset payload and maps it onto config keys.
 */
function mte_validate_preset_json(string $rawJson, bool $allowAssets = false): array
{
    $maxBytes = $allowAssets ? (7 * 1024 * 1024) : 16384;
    if (strlen($rawJson) > $maxBytes) {
        $limitLabel = $allowAssets ? '7 MB' : '16 KB';
        return ['ok' => false, 'error' => mte_t('err_preset_limit', ['limit' => $limitLabel])];
    }

    try {
        $data = json_decode($rawJson, true, 16, JSON_THROW_ON_ERROR);
    } catch (\Throwable $e) {
        return ['ok' => false, 'error' => mte_t('err_invalid_json')];
    }

    if (!is_array($data) || (int)($data['schema'] ?? 0) !== 1) {
        return ['ok' => false, 'error' => mte_t('err_unsupported_schema')];
    }

    $colors = is_array($data['colors'] ?? null) ? $data['colors'] : [];
    $style  = is_array($data['style'] ?? null) ? $data['style'] : [];
    $header = is_array($data['header'] ?? null) ? $data['header'] : [];
    $lists  = mte_style_allowlists();

    $mappedColors = [
        'COLOR_BG'        => mte_sanitize_hex($colors['bg'] ?? ''),
        'COLOR_SURFACE'   => mte_sanitize_hex($colors['surface'] ?? ''),
        'COLOR_PRIMARY'   => mte_sanitize_hex($colors['primary'] ?? ''),
        'COLOR_SECONDARY' => mte_sanitize_hex($colors['secondary'] ?? ''),
        'COLOR_LINK'      => mte_sanitize_hex($colors['link'] ?? ''),
        'COLOR_STATUS_OK' => mte_sanitize_hex($colors['status_ok'] ?? ''),
    ];

    if ($mappedColors['COLOR_PRIMARY'] === '' || $mappedColors['COLOR_SURFACE'] === '') {
        return ['ok' => false, 'error' => mte_t('err_preset_colors_req')];
    }

    $patch = $mappedColors;
    if (isset($style['radius']) && in_array((string)$style['radius'], $lists['radius'], true)) {
        $patch['RADIUS'] = (string)$style['radius'];
    }
    if (isset($style['glow']) && in_array((string)$style['glow'], $lists['glow'], true)) {
        $patch['GLOW'] = (string)$style['glow'];
    }
    if (isset($style['density']) && in_array((string)$style['density'], $lists['density'], true)) {
        $patch['DENSITY'] = (string)$style['density'];
    }
    if (isset($style['icon_style']) && in_array((string)$style['icon_style'], $lists['iconStyles'], true)) {
        $patch['ICON_STYLE'] = (string)$style['icon_style'];
    }
    if (isset($header['mode']) && in_array((string)$header['mode'], $lists['headerModes'], true)) {
        $patch['HEADER_MODE'] = (string)$header['mode'];
    }
    if (isset($header['height']) && is_numeric($header['height'])) {
        $patch['HEADER_HEIGHT'] = (string)max(60, min(140, (int)$header['height']));
    }
    if (isset($header['overlay_opacity']) && is_numeric($header['overlay_opacity'])) {
        $patch['HEADER_OVERLAY'] = (string)max(0, min(80, (int)$header['overlay_opacity']));
    }
    if (isset($header['logo_tint']) && in_array((string)$header['logo_tint'], $lists['logoTints'], true)) {
        $patch['LOGO_TINT'] = (string)$header['logo_tint'];
    }
    if (isset($header['watermark']) && in_array((string)$header['watermark'], $lists['watermarks'], true)) {
        $patch['WATERMARK'] = (string)$header['watermark'];
    }

    $assets = [];
    if ($allowAssets && isset($data['assets']) && is_array($data['assets'])) {
        foreach (['banner_bg', 'banner_center', 'watermark'] as $slot) {
            if (!isset($data['assets'][$slot]) || !is_string($data['assets'][$slot])) {
                continue;
            }
            $val = trim($data['assets'][$slot]);
            if ($val === '' || strlen($val) > 3200000) {
                return ['ok' => false, 'error' => mte_t('err_embedded_img', ['slot' => $slot])];
            }
            $assets[$slot] = $val;
        }
    }

    $name = trim((string)($data['name'] ?? mte_t('preset_import_default')));
    $name = $name !== '' ? mb_substr($name, 0, 64) : mte_t('preset_import_default');

    return [
        'ok'     => true,
        'name'   => $name,
        'patch'  => $patch,
        'assets' => $assets,
    ];
}

/**
 * Normalizes a custom preset identifier slug safely.
 */
function mte_sanitize_preset_slug(string $name): string
{
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9_-]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-_');
    return substr($slug, 0, 48);
}

/**
 * Reads and validates a saved custom preset (including optional embedded Base64 assets).
 */
function mte_load_custom_preset(string $slug): ?array
{
    $clean = mte_sanitize_preset_slug($slug);
    if ($clean === '' || !is_dir(MTE_PRESETS_DIR)) {
        return null;
    }
    $path = MTE_PRESETS_DIR . '/' . $clean . '.json';
    if (!is_file($path) || !is_readable($path) || filesize($path) > 7 * 1024 * 1024) {
        return null;
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw)) {
        return null;
    }
    $val = mte_validate_preset_json($raw, true);
    return $val['ok'] ? $val : null;
}

/**
 * Validates and saves bundled preset assets and removes slots absent from the preset.
 */
function mte_apply_preset_assets(array $assets): array
{
    $allowedSlots = ['banner_bg', 'banner_center', 'watermark'];
    $savedSlots   = [];

    foreach ($assets as $slot => $dataUri) {
        if (!in_array((string)$slot, $allowedSlots, true) || !is_string($dataUri)) {
            continue;
        }
        $saveRes = mte_save_asset_from_b64((string)$slot, $dataUri);
        if (!$saveRes['ok']) {
            return ['ok' => false, 'error' => "{$slot}: " . $saveRes['error']];
        }
        $savedSlots[] = (string)$slot;
    }

    foreach ($allowedSlots as $slot) {
        if (in_array($slot, $savedSlots, true)) {
            continue;
        }
        foreach (['png', 'jpg', 'webp'] as $ext) {
            $old = MTE_ASSETS_DIR . '/' . $slot . '.' . $ext;
            if (is_file($old)) {
                @unlink($old);
            }
        }
    }

    return ['ok' => true, 'saved' => $savedSlots];
}

/**
 * Lists saved custom presets from /boot/config/plugins/modern.theme.engine/presets/.
 */
function mte_list_custom_presets(): array
{
    if (!is_dir(MTE_PRESETS_DIR)) {
        return [];
    }
    $files = @glob(MTE_PRESETS_DIR . '/*.json');
    if (!is_array($files)) {
        return [];
    }
    $out = [];
    foreach ($files as $file) {
        if (!is_readable($file) || filesize($file) > 7 * 1024 * 1024) {
            continue;
        }
        $raw = @file_get_contents($file);
        if (!is_string($raw)) {
            continue;
        }
        $val = mte_validate_preset_json($raw, true);
        if (!$val['ok']) {
            continue;
        }
        $slug = basename($file, '.json');
        $out[$slug] = [
            'slug'       => $slug,
            'title'      => $val['name'],
            'assetCount' => count($val['assets'] ?? []),
            'colors'     => [
                $val['patch']['COLOR_SURFACE'],
                $val['patch']['COLOR_PRIMARY'],
                $val['patch']['COLOR_SECONDARY'] ?: $val['patch']['COLOR_PRIMARY'],
                $val['patch']['COLOR_LINK'] ?: $val['patch']['COLOR_PRIMARY'],
            ],
            'patch'      => $val['patch'],
        ];
    }
    return $out;
}

/**
 * Saves active colors/style (and optional uploaded assets) as a reusable JSON v1 preset file.
 */
function mte_save_custom_preset(array $cfg, string $name, bool $includeAssets = true): array
{
    $slug = mte_sanitize_preset_slug($name);
    if ($slug === '') {
        return ['ok' => false, 'error' => mte_t('err_preset_name')];
    }
    if (!is_dir(MTE_PRESETS_DIR)) {
        if (!@mkdir(MTE_PRESETS_DIR, 0755, true) && !is_dir(MTE_PRESETS_DIR)) {
            return ['ok' => false, 'error' => mte_t('err_mkdir_presets')];
        }
    }
    $export  = mte_export_preset_array($cfg, $name, '', $includeAssets);
    $payload = json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    $target  = MTE_PRESETS_DIR . '/' . $slug . '.json';
    $tmp     = $target . '.tmp.' . getmypid();
    if (@file_put_contents($tmp, $payload) === false || !@rename($tmp, $target)) {
        @unlink($tmp);
        return ['ok' => false, 'error' => mte_t('err_save_custom')];
    }
    return [
        'ok'         => true,
        'slug'       => $slug,
        'assetCount' => count($export['assets'] ?? []),
    ];
}

/**
 * Deletes a saved custom preset by sanitized slug.
 */
function mte_delete_custom_preset(string $slug): bool
{
    $clean = mte_sanitize_preset_slug($slug);
    if ($clean === '') {
        return false;
    }
    $path = MTE_PRESETS_DIR . '/' . $clean . '.json';
    return is_file($path) ? @unlink($path) : false;
}
