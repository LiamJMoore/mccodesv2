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
header('Content-Type: image/svg+xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=2592000');
if (($_GET['k'] ?? '') === 'isle') {
    require __DIR__ . '/engine/mods/IslandView.php';
    echo island_beach($id, $phase);
    exit;
}
if (($_GET['k'] ?? '') === 'face') {
    echo art_face($id);
    exit;
}
$city = art_city($id, $phase, is_string($_GET['m'] ?? null) ? $_GET['m'] : '');
$mark = $_GET['w'] ?? '';                                   // the great works that stand there, as works_mark() writes them
if (is_string($mark) && preg_match('/^[a-z0-4-]{5,60}$/', $mark)) {
    require __DIR__ . '/engine/WorksArt.php';
    $city = str_replace('</svg>', works_skyline($mark, MCC_WORKS_TONE[$phase], MCC_ART_SKY[$phase][4], MCC_ART_SKY[$phase][5]) . '</svg>', $city);
}
echo $city;
