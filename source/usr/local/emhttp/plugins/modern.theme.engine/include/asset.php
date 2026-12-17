<?php
/* Copyright 2026, Patrick / Community Contributors
 * Safe allowlisted asset streamer for custom banner & watermark images.
 */

require_once __DIR__ . '/config.php';

$slot = (string)($_GET['slot'] ?? '');
$path = mte_find_asset_file($slot);
if ($path === null) {
    http_response_code(404);
    exit;
}

$ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = [
    'jpg'  => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
][$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');
header('Content-Length: ' . (string)filesize($path));

readfile($path);
