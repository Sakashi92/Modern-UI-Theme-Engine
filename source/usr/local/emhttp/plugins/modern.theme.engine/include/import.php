<?php
/* Copyright 2026, Patrick / Community Contributors
 * CSRF-protected JSON Schema v1 preset import endpoint (supports embedded base64 assets).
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

$maxBytes = 7 * 1024 * 1024;
$rawJson  = '';
if (isset($_FILES['preset_file']['tmp_name']) && is_uploaded_file($_FILES['preset_file']['tmp_name'])) {
    if ((int)($_FILES['preset_file']['size'] ?? 0) > $maxBytes) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => mte_t('err_preset_limit', ['limit' => '7 MB'])]);
        exit;
    }
    $rawJson = (string)@file_get_contents($_FILES['preset_file']['tmp_name']);
} elseif (isset($_POST['json'])) {
    $rawJson = (string)$_POST['json'];
}

if (trim($rawJson) === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => mte_t('err_no_preset_json')]);
    exit;
}

$parsed = mte_validate_preset_json($rawJson, true);
if (!$parsed['ok']) {
    http_response_code(400);
    echo json_encode($parsed);
    exit;
}

$savedAssets = [];
if (!empty($parsed['assets']) && is_array($parsed['assets'])) {
    $assetRes = mte_apply_preset_assets($parsed['assets']);
    if (!$assetRes['ok']) {
        http_response_code(400);
        echo json_encode($assetRes);
        exit;
    }
    $savedAssets = $assetRes['saved'];
}

$current = mte_load_config();
$cfg     = mte_sanitize_config(array_merge($current, $parsed['patch']));
$cfg['MOD_THEME'] = '1';
if (in_array('banner_bg', $savedAssets, true) || in_array('banner_center', $savedAssets, true)) {
    $cfg['MOD_HEADER'] = '1';
}

if (!mte_save_config($cfg)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => mte_t('err_save_generic')]);
    exit;
}

$hook = mte_sync_login_hook($cfg);
if (!$hook['ok']) {
    $cfg['MOD_LOGIN'] = '0';
    mte_save_config($cfg);
}

echo json_encode([
    'ok'              => true,
    'name'            => $parsed['name'],
    'assets_imported' => count($savedAssets),
    'config'          => $cfg,
]);
