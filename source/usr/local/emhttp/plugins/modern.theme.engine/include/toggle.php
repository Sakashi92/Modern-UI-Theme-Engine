<?php
/* Copyright 2026, Patrick / Community Contributors
 * CSRF-protected 1-click toggle endpoint for Modern UI & Theme Engine.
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

require_once __DIR__ . '/config.php';

$cfg = mte_load_config();
$cfg['ENABLED'] = ($cfg['ENABLED'] === '1') ? '0' : '1';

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
    'ok'      => true,
    'enabled' => $cfg['ENABLED'],
    'preset'  => $cfg['PRESET'],
]);
