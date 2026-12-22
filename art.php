<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: serves the game's drawn pictures (engine/Art.php). No login, no database, and kept by browsers.
 */
require __DIR__ . '/engine/Art.php';
$id = $_GET['id'] ?? '';
$phase = $_GET['p'] ?? 'night';
$id = is_string($id) && preg_match('/^\d{1,9}$/', $id) ? max(1, (int)$id) : 1;
$phase = is_string($phase) && isset(MCC_ART_SKY[$phase]) ? $phase : 'night';
$weather = $_GET['w'] ?? '';
$weather = is_string($weather) && isset(MCC_ART_WEATHER[$weather]) ? $weather : '';
header('Content-Type: image/svg+xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=2592000');
if (($_GET['k'] ?? '') === 'isle') {
    require __DIR__ . '/engine/mods/IslandView.php';
    echo island_beach($id, $phase);
    exit;
}
echo ($_GET['k'] ?? '') === 'face' ? art_face($id) : art_city($id, $phase, $weather, ($_GET['b'] ?? '') === '1', is_string($_GET['m'] ?? null) ? $_GET['m'] : '');
