<?php
/* Copyright 2026, Patrick / Community Contributors
 * Authenticated JSON Schema v1 preset export endpoint (with optional base64 assets).
 */

require_once __DIR__ . '/presets.php';

$cfg           = mte_load_config();
$name          = trim((string)($_GET['name'] ?? ''));
$includeAssets = (($_GET['include_assets'] ?? '0') === '1');
$data          = mte_export_preset_array($cfg, $name, '', $includeAssets);

$slug = mte_sanitize_preset_slug($data['name']);
$file = ($slug !== '' ? $slug : 'mte-preset') . '.json';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Content-Disposition: attachment; filename="' . $file . '"');

echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
