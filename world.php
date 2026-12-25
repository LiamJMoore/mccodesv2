<?php
declare(strict_types=1);
/**
 * LMCodes: the whole country on one map, for everybody: where the residents are and where they go, fights, wars, money, trade, who runs what, hour by hour for the last two weeks.
 * What it reads and what it leaves out is in engine/mods/Eye.php. ?at= an hour, ?city= one city from the inside. ?live=1 gives the pieces of an hour to js/page/world.js.
 */
global $db, $ir, $userid, $h, $set;
if (isset($_GET['live'])) {
    $nohdr = true;
}
require_once('globals.php');
$hours = eye_hours(in_int('at', 0, $_GET), false);
$both = $hours[2] > 0 ? eye_ats([$hours[2], $hours[1]], false) : [];
$world = $both[$hours[2]] ?? null;
$now = $hours[2] < $hours[1] ? $both[$hours[1]] ?? null : null;
$cities = travel_cities(false);
if (isset($_GET['live'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    exit($world === null ? '{}' : eye_json(eye_pieces($world, $cities, 'world.php', $now) + ['last' => $hours[1]]));
}
echo "<h3>The World</h3><p class='lede'>Every city there is, and what the people in it are doing about it. It is counted once an hour, by somebody who would rather not say how.</p>";
$city = in_int('city', 0, $_GET);
if ($world === null) {
    echo "<p class='quiet'>Nothing has been counted yet. The first hour will be along within the hour.</p>";
    $h->endpage();
    exit;
}
echo eye_page($hours, $world, $now, $cities, 'world.php', null, eye_train($cities, time()),
    isset($cities[$city]) ? eye_city_html($city, in_choice('in', array_keys(MCC_EYE_IN), 'blocks', $_GET), ($now ?? $world)['cities'][$city] ?? null, false, (int)$userid, 'world.php') : '');
$h->endpage();
