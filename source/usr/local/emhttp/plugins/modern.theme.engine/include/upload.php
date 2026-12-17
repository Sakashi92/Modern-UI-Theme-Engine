<?php
/* Copyright 2026, Patrick / Community Contributors
 * CSRF-protected secure asset upload/delete endpoint (JPG/PNG/WebP only; SVG blocked).
 * Accepts base64 payload via application/x-www-form-urlencoded (data_b64) so Unraid
 * Nginx auth_request handles requests without multipart/form-data stalls, plus $_FILES fallback.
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

$slot = (string)($_POST['slot'] ?? '');
$allowedSlots = ['banner_bg', 'banner_center', 'watermark'];
if (!in_array($slot, $allowedSlots, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => mte_t('err_invalid_slot')]);
    exit;
}

$action = (string)($_POST['action'] ?? 'upload');

if ($action === 'delete') {
    foreach (['png', 'jpg', 'webp'] as $ext) {
        $existing = MTE_ASSETS_DIR . '/' . $slot . '.' . $ext;
        if (is_file($existing)) {
            @unlink($existing);
        }
    }
    echo json_encode(['ok' => true, 'slot' => $slot, 'deleted' => true]);
    exit;
}

if (isset($_POST['data_b64']) && is_string($_POST['data_b64'])) {
    $res = mte_save_asset_from_b64($slot, $_POST['data_b64']);
} elseif (isset($_FILES['file']) && is_array($_FILES['file'])) {
    $uploadErr = (int)($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadErr !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => mte_t('err_upload_code', ['code' => $uploadErr])]);
        exit;
    }
    $tmpPath = (string)($_FILES['file']['tmp_name'] ?? '');
    $size    = (int)($_FILES['file']['size'] ?? 0);
    if ($tmpPath === '' || !is_uploaded_file($tmpPath) || $size <= 0 || $size > 2 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => mte_t('err_img_bounds')]);
        exit;
    }
    $raw = (string)@file_get_contents($tmpPath);
    $res = mte_save_asset_binary($slot, $raw);
} else {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => mte_t('err_no_img')]);
    exit;
}

if (!$res['ok']) {
    http_response_code(400);
    echo json_encode($res);
    exit;
}

echo json_encode($res);
