<?php
declare(strict_types=1);
/**
 * LMCodes: staff, the Eye (engine/mods/Eye.php): the whole world on one map, now and at any hour that has been kept, with what goes on this very minute. An administrator's page.
 * ?at= an hour, ?city= one city from the inside. ?live=1 gives the pieces of an hour to js/page/world.js, ?live=now this minute to js/page/staff_eye.js. It only reads.
 */
global $db, $userid, $h, $set;
if (isset($_GET['live'])) {
    $nohdr = true;
}
require_once('sglobals.php');
if (isset($_GET['live'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (!staff_can('administrator')) {
        http_response_code(403);
        exit('{}');
    }
} else {
    staff_need('administrator');
}
$cities = travel_cities(false);
$now = time();
if (($_GET['live'] ?? '') === 'now') {
    $live = eye_live($cities, $now);
    $train = eye_train($cities, $now);
    exit(eye_json(['live' => eye_live_html($live, $train), 'ways' => array_map(fn (array $w): array => [travel_route($cities[$w[0]]['place'], $cities[$w[1]]['place']), $w[2]], $live['ways'])]));
}
$hours = eye_hours(in_int('at', 0, $_GET), true);
$both = $hours[2] > 0 ? eye_ats([$hours[2], $hours[1]], true) : [];
$world = $both[$hours[2]] ?? null;
$last = $hours[2] < $hours[1] ? $both[$hours[1]] ?? null : null;
if (isset($_GET['live'])) {
    exit($world === null ? '{}' : eye_json(eye_pieces($world, $cities, 'staff_eye.php', $last) + ['last' => $hours[1]]));
}
echo staff_page_head('The Eye', 'Every city, this minute or any hour of the last two months. Nobody down there knows it is open. Players have a smaller one of their own, with less in it.');
if ($world === null) {
    echo "<p class='quiet'>Nothing has been counted yet. It is done once an hour while the residents are about, so give it one.</p>";
    $h->endpage();
    exit;
}
// the script and the looks are the public page's, and this one adds to them
echo "<link href='" . ui_file('css/page/world.css') . "' rel='stylesheet'><script src='" . ui_file('js/page/world.js') . "' defer></script>";
$city = in_int('city', 0, $_GET);
$one = isset($cities[$city]);
// with a city open there is enough on the page: this minute is asked for when it stands
echo eye_page($hours, $world, $last, $cities, 'staff_eye.php', $one || $last !== null ? null : eye_live($cities, $now), eye_train($cities, $now),
    $one ? eye_city_html($city, in_choice('in', array_keys(MCC_EYE_IN), 'blocks', $_GET), ($last ?? $world)['cities'][$city] ?? null, true, (int)$userid, 'staff_eye.php') : '');
$h->endpage();
