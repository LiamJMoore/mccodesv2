<?php
declare(strict_types=1);
/**
 * LMCodes: serves the game's drawn pictures (engine/Art.php, Person.php, Figure.php). No login, and kept by browsers.
 *
 *   k=city|isle  worked out from a number, no database
 *   k=street     a district of a city, for the cards on explore.php; no database either
 *   k=face       a player's portrait: one short query for what they chose. The address changes when the face does (art_face_url())
 *   k=figure     the same person at full length
 *   k=photo      a picture from the photo booth, as it was taken
 *   k=try        somebody who is not saved anywhere, from a code in the address: the mirror in the studio
 */
if (is_file(__DIR__ . '/engine/gate.lock')) {
    require_once __DIR__ . '/engine/Gate.php';          // new files may be on their way in
    gate_pass(1.0);
}
require __DIR__ . '/engine/Art.php';
$k = $_GET['k'] ?? '';
$id = $_GET['id'] ?? '';
$phase = $_GET['p'] ?? 'night';
$id = is_string($id) && preg_match('/^\d{1,9}$/', $id) ? max(1, (int)$id) : 1;
$phase = is_string($phase) && isset(MCC_ART_SKY[$phase]) ? $phase : 'night';
$one = fn (string $name): string => is_string($_GET[$name] ?? null) ? $_GET[$name] : '';
$weather = isset(MCC_ART_WEATHER[$one('x')]) ? $one('x') : '';
header('Content-Type: image/svg+xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=2592000');
if ($k === 'isle') {
    require __DIR__ . '/engine/mods/IslandView.php';
    echo island_beach($id, $phase);
    exit;
}
if ($k === 'street') {
    require __DIR__ . '/engine/helpers.php';
    require __DIR__ . '/engine/mods/StreetsArt.php';
    $of = in_choice('d', ['docks', 'downtown', 'market', 'strip', 'yard', 'back', 'old', 'square', 'fields', 'power'], 'docks', $_GET);
    $id = min($id, 99);
    echo str_replace('<svg ', "<svg xmlns='http://www.w3.org/2000/svg' ", street_scene('', ['city' => $id, 'district' => $of, 'phase' => $phase, 'weather' => $weather, 'seed' => street_seed($id, $of), 'bare' => true]));
    exit;
}
if ($k === 'try') {
    $look = person_decode($one('c'));
    if ($one('f') === '1') {
        require __DIR__ . '/engine/Figure.php';
        echo figure_svg($look, $one('pose'), $one('place'));
    } else {
        echo person_svg($look);
    }
    exit;
}
if (!in_array($k, ['face', 'figure', 'photo'], true)) {
    $city = art_city($id, $phase, $weather, $one('b') === '1', $one('m'));
    $mark = $one('w');                                   // the great works that stand there, as works_mark() writes them
    if (preg_match('/^[a-z0-4-]{5,60}$/', $mark)) {
        require __DIR__ . '/engine/WorksArt.php';
        $city = str_replace('</svg>', works_skyline($mark, MCC_WORKS_TONE[$phase] ?? MCC_WORKS_TONE['night'], art_sky($phase, $weather)[4], MCC_ART_SKY[$phase][5]) . '</svg>', $city);
    }
    echo $city;
    exit;
}

/** One query, without the rest of the game: its answer as a row, null for none, or false if there is no database to ask. */
function art_ask(string $sql, array $values): array|null|false
{
    $_CONFIG = [];
    if (!is_file(__DIR__ . '/config.php')) {
        return false;
    }
    include __DIR__ . '/config.php';
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $db = mysqli_connect($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
        mysqli_set_charset($db, 'latin1');                     // as class/class_db_mysqli.php
        return mysqli_fetch_assoc(mysqli_execute_query($db, $sql, $values)) ?: null;
    } catch (mysqli_sql_exception) {
        return false;
    }
}

if ($k === 'photo') {
    require __DIR__ . '/engine/Figure.php';
    $r = art_ask('SELECT `people`, `place`, `print` FROM `v4_photos` WHERE `id` = ? AND `taken` > 0', [$id]);
    if (!$r) {
        http_response_code(404);
        header('Cache-Control: no-store');
        exit("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 480 360'><path d='M0 0h480v360H0z' fill='#1D1D21'/></svg>");
    }
    echo photo_svg(json_decode($r['people'], true) ?: [], $r['place'], $r['print']);
    exit;
}
$now = time();
$r = art_ask("SELECT `l`.`look`, `l`.`wear`, `l`.`pose`, `l`.`place`, (SELECT GROUP_CONCAT(`mark`) FROM `v4_look_marks` WHERE `userid` = `me`.`id` AND `starts` <= ? AND `ends` > ?) AS `marks`, " . MCC_PERSON_SEX_SQL . "
              FROM (SELECT ? AS `id`) AS `me` LEFT JOIN `v4_looks` AS `l` ON `l`.`userid` = `me`.`id`", [$now, $now, $id]);
header('Cache-Control: ' . ($r === false ? 'no-store' : 'public, max-age=' . MCC_PERSON_KEEP));
$look = person_row($id, $r ?: null);
if ($k === 'figure') {
    require __DIR__ . '/engine/Figure.php';
    echo figure_svg($look, (string)($r['pose'] ?? '') ?: 'easy', (string)($r['place'] ?? '') ?: array_keys(MCC_PLACES)[$id % 11], isset($_GET['bare']));
    exit;
}
echo person_svg($look);
