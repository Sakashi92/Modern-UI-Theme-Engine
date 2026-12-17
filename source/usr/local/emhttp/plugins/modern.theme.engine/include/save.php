<?php
/* Copyright 2026, Patrick / Community Contributors
 * CSRF-protected settings save/reset/preset endpoint for Modern UI & Theme Engine.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

if (!function_exists('csrf_terminate')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'CSRF-Schutz nicht initialisiert.']);
    exit;
}

require_once __DIR__ . '/presets.php';

$action = (string)($_POST['action'] ?? 'save');

if ($action === 'save_custom_preset') {
    $cfg           = mte_load_config();
    $includeAssets = (($_POST['include_assets'] ?? '1') === '1');
    $res           = mte_save_custom_preset($cfg, (string)($_POST['preset_name'] ?? ''), $includeAssets);
    if (!$res['ok']) {
        http_response_code(400);
        echo json_encode($res);
        exit;
    }
    echo json_encode(['ok' => true, 'slug' => $res['slug'], 'assetCount' => $res['assetCount']]);
    exit;
}

if ($action === 'delete_custom_preset') {
    $ok = mte_delete_custom_preset((string)($_POST['slug'] ?? ''));
    echo json_encode(['ok' => $ok]);
    exit;
}

$colorKeys = ['COLOR_BG', 'COLOR_SURFACE', 'COLOR_PRIMARY', 'COLOR_SECONDARY', 'COLOR_LINK', 'COLOR_STATUS_OK'];

if ($action === 'reset') {
    $cfg = mte_default_config();
} elseif ($action === 'reset_colors') {
    $current = mte_load_config();
    $current['PRESET'] = $_POST['PRESET'] ?? $current['PRESET'];
    foreach ($colorKeys as $ck) {
        $current[$ck] = '';
    }
    $cfg = mte_sanitize_config($current);
} elseif ($action === 'apply_custom_preset') {
    $slug   = mte_sanitize_preset_slug((string)($_POST['slug'] ?? ''));
    $loaded = $slug !== '' ? mte_load_custom_preset($slug) : null;
    if ($loaded === null) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => mte_t('err_custom_not_found')]);
        exit;
    }
    $savedAssets = [];
    if (!empty($loaded['assets']) && is_array($loaded['assets'])) {
        $assetRes = mte_apply_preset_assets($loaded['assets']);
        if (!$assetRes['ok']) {
            http_response_code(400);
            echo json_encode($assetRes);
            exit;
        }
        $savedAssets = $assetRes['saved'];
    }
    $current = mte_load_config();
    $cfg     = mte_sanitize_config(array_merge($current, $loaded['patch']));
    $cfg['MOD_THEME'] = '1';
    if (in_array('banner_bg', $savedAssets, true) || in_array('banner_center', $savedAssets, true)) {
        $cfg['MOD_HEADER'] = '1';
    }
} else {
    $current         = mte_load_config();
    $presetChanged   = isset($_POST['PRESET']) && (string)$_POST['PRESET'] !== (string)$current['PRESET'];
    $hasPostedColors = false;
    foreach ($colorKeys as $ck) {
        if (array_key_exists($ck, $_POST)) {
            $hasPostedColors = true;
            break;
        }
    }

    $merged = $current;
    foreach (array_keys(mte_default_config()) as $key) {
        if (in_array($key, $colorKeys, true)) {
            continue;
        }
        if (array_key_exists($key, $_POST)) {
            $merged[$key] = $_POST[$key];
        }
    }

    foreach ($colorKeys as $ck) {
        if (array_key_exists($ck, $_POST)) {
            $merged[$ck] = $_POST[$ck];
        } elseif ($presetChanged && !$hasPostedColors) {
            $merged[$ck] = '';
        } else {
            $merged[$ck] = $current[$ck] ?? '';
        }
    }

    $cfg            = mte_sanitize_config($merged);
    $presetDefaults = mte_preset_default_colors($cfg['PRESET']);
    foreach ($colorKeys as $ck) {
        if ($cfg[$ck] !== '' && $cfg[$ck] === $presetDefaults[$ck]) {
            $cfg[$ck] = '';
        }
    }
}

if (!mte_save_config($cfg)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => mte_t('err_save_flash')]);
    exit;
}

$hook = mte_sync_login_hook($cfg);
if (!$hook['ok']) {
    $cfg['MOD_LOGIN'] = '0';
    mte_save_config($cfg);
    http_response_code(409);
    echo json_encode([
        'ok'     => false,
        'error'  => $hook['error'] ?? mte_t('err_login_sync'),
        'config' => $cfg,
    ]);
    exit;
}

echo json_encode([
    'ok'               => true,
    'config'           => $cfg,
    'loginHookChanged' => $hook['changed'],
]);
