<?php
declare(strict_types=1);
/**
 * LMCodes: the pictures of a player's kit. No login; browsers keep them, and an address changes when its picture does.
 *
 *   k=me       somebody with things on them (engine/KitArt.php). Everything is in the address, no database.
 *   k=sheet    every item in the game once, for the bag to point at: one short query, and one file for however many a player has.
 */
if (is_file(__DIR__ . '/engine/gate.lock')) {
    require_once __DIR__ . '/engine/Gate.php';          // new files may be on their way in
    gate_pass(1.0);
}
require __DIR__ . '/engine/KitArt.php';
$one = fn (string $name): string => is_string($_GET[$name] ?? null) ? $_GET[$name] : '';
header('Content-Type: image/svg+xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=2592000');
if ($one('k') === 'me') {
    $look = person_decode(substr($one('c'), 0, 80));
    $look['signs'] = preg_match('/^[a-z_.]{1,120}$/', $one('g')) ? explode('.', $one('g')) : [];
    echo kit_figure($look, kit_code($one('p')), kit_code($one('s')), kit_code($one('a')));
    exit;
}
if ($one('k') === 'room') {
    echo kit_room();
    exit;
}
if ($one('k') !== 'sheet') {
    http_response_code(404);
    exit("<svg xmlns='http://www.w3.org/2000/svg'/>");
}
$_CONFIG = [];
$defs = '';
try {
    if (!is_file(__DIR__ . '/config.php')) {
        throw new RuntimeException('Not installed.');
    }
    include __DIR__ . '/config.php';
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = mysqli_connect($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
    mysqli_set_charset($db, 'latin1');                         // as class/class_db_mysqli.php
    foreach (mysqli_query($db, 'SELECT i.*, t.`itmtypename` FROM `items` AS i LEFT JOIN `itemtypes` AS t ON t.`itmtypeid` = i.`itmtype`') as $i) {
        // item_art() draws a picture in full the first time and points to it after that. Only the drawing is wanted here
        $defs .= preg_match('~<g id=.*</g>~s', item_art($i), $m) ? $m[0] : '';
    }
} catch (mysqli_sql_exception | RuntimeException) {
    header('Cache-Control: no-store');
}
$svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><defs>{$defs}</defs></svg>";
header('Vary: Accept-Encoding');
if (str_contains((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip') && !ini_get('zlib.output_compression') && function_exists('gzencode')) {
    header('Content-Encoding: gzip');
    $svg = (string)gzencode($svg, 6);
}
echo $svg;
