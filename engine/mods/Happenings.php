<?php
declare(strict_types=1);

/**
 * Happenings: things that come over the whole city for a few hours and change the rules for everybody at once.
 *
 * Two a day, worked out from the date alone: nothing is stored, no cron is needed, and every page agrees on what is
 * running. One falls in the first half of the day and one in the second, at a different hour each day, so no time
 * zone always misses out. All of them come round before any is repeated. The bonuses go through bonus_provide(), so
 * the pages that pay know nothing about it. What there is to go and do while one is on is in Tonight.php.
 *
 * To add one, add a line. 'bonus' uses the kinds in engine/Bonus.php. A bonus total never goes below zero, so the
 * one drawback that can be promised honestly is that something stops working: MCC_HAPPENING_NONE cancels every
 * other bonus of that kind while it lasts.
 */
const MCC_HAPPENING_HOURS = 3;
const MCC_HAPPENING_FROM = [[0, 8], [12, 20]];     // the earliest and latest hour each of the day's two can start
const MCC_HAPPENING_NONE = -1000;
const MCC_HAPPENINGS = [
    'blackout' => ['name' => 'Blackout', 'icon' => 'bolt', 'text' => 'The lights are out from the river to the hill, and so are the alarms.', 'rules' => ['Crimes: +8 points on your chance'], 'bonus' => ['crime_success' => 8]],
    'docks' => ['name' => 'Payday at the docks', 'icon' => 'crate', 'text' => 'Three ships came in at once and everybody is spending.', 'rules' => ['Jobs pay 40% more', 'Crimes pay 20% more'], 'bonus' => ['job_pay' => 40, 'crime_pay' => 20]],
    'fightnight' => ['name' => 'Fight night', 'icon' => 'dumbbell', 'text' => 'The gyms are open late and the old champions are holding the pads.', 'rules' => ['Gym gains: +30%'], 'bonus' => ['gym_gain' => 30]],
    'sweep' => ['name' => 'Police sweep', 'icon' => 'alert', 'text' => 'Sirens on every corner. What is worth taking is worth more.', 'rules' => ['Crimes pay 40% more', 'Nothing shortens a jail sentence'], 'bonus' => ['crime_pay' => 40, 'jail_time' => MCC_HAPPENING_NONE]],
    'convoy' => ['name' => 'Money on the move', 'icon' => 'vault', 'text' => 'The banks are shifting cash across town in vans that have seen better days.', 'rules' => ['Heists pay 35% more', 'Heists: +5 points on your chance'], 'bonus' => ['heist_pay' => 35, 'heist_success' => 5]],
    'fog' => ['name' => 'Fog off the river', 'icon' => 'mask', 'text' => 'You cannot see your own hand. Neither can the witnesses.', 'rules' => ['Crimes: +5 points on your chance', 'Jail sentences 25% shorter'], 'bonus' => ['crime_success' => 5, 'jail_time' => 25]],
    'gala' => ['name' => 'Charity gala', 'icon' => 'gem', 'text' => 'Fur coats, full wallets, and not enough taxis.', 'rules' => ['Muggings pay 35% more'], 'bonus' => ['mug_pay' => 35]],
    'surgeon' => ['name' => 'The good surgeon', 'icon' => 'cross', 'text' => 'Somebody sober is on shift at the hospital.', 'rules' => ['Hospital stays 40% shorter', 'Defence in fights: +10%'], 'bonus' => ['hospital_time' => 40, 'fight_guard' => 10]],
    'badblood' => ['name' => 'Bad blood', 'icon' => 'swords', 'text' => 'Somebody said something about somebody&#39;s mother. It has spread.', 'rules' => ['Damage in fights and on the Most Wanted: +15%', 'EXP: +10%'], 'bonus' => ['fight_damage' => 15, 'exp_gain' => 10]],
    'oldhands' => ['name' => 'Old hands talking', 'icon' => 'cap', 'text' => 'The retired crooks are out on their steps, and for once they are giving it away.', 'rules' => ['EXP: +25%'], 'bonus' => ['exp_gain' => 25]],
];

/** The two happenings of the day that $now falls in: [['key', 'from', 'to'], ...]. */
function happenings_of_day(int $now): array
{
    $date = date('Y-m-d', $now);
    $day = intdiv((int)strtotime($date . ' 00:00:00 UTC'), 86400);
    $out = [];
    foreach (MCC_HAPPENING_FROM as $half => [$lo, $hi]) {
        $r = art_random($day * 2 + $half + 77);
        $r(0, 1);
        $from = (int)strtotime(sprintf('%s %02d:%02d:00', $date, $r($lo, $hi - 1), $r(0, 3) * 15));
        $out[] = ['key' => happening_key($day * 2 + $half), 'from' => $from, 'to' => $from + MCC_HAPPENING_HOURS * 3600];
    }
    return $out;
}

/**
 * Which happening the $n-th window has. Every one comes up once in each round. The first half of the list always
 * goes before the second and each half is shuffled afresh, so the same one is never back within a couple of days.
 */
function happening_key(int $n): string
{
    $size = count(MCC_HAPPENINGS);
    $keys = array_keys(MCC_HAPPENINGS);
    $half = intdiv($size, 2);
    $r = art_random(intdiv($n, $size) * 31 + 9);
    foreach ([[0, $half - 1], [$half, $size - 1]] as [$lo, $hi]) {
        for ($i = $hi; $i > $lo; $i--) {
            $j = $r($lo, $i);
            [$keys[$i], $keys[$j]] = [$keys[$j], $keys[$i]];
        }
    }
    return $keys[$n % $size];
}

/** The next $count happenings that have not finished, the running one first if there is one. */
function happenings_ahead(int $count = 4, ?int $now = null): array
{
    $now ??= time();
    $out = [];
    for ($d = 0; count($out) < $count && $d < 30; $d++) {
        foreach (happenings_of_day((int)strtotime(date('Y-m-d', $now) . " +{$d} days")) as $h) {
            if ($h['to'] > $now && count($out) < $count) {
                $out[] = $h + MCC_HAPPENINGS[$h['key']];
            }
        }
    }
    return $out;
}

/** What is on in the city now: ['key', 'name', 'icon', 'text', 'rules', 'bonus', 'from', 'to'], or null. No query, so it can be asked anywhere. */
function happening_now(?int $now = null): ?array
{
    global $set;
    static $kept = [];
    $now ??= time();
    $switch = (string)($set['engine_happening'] ?? '');
    if ($switch !== '') {                                  // staff have stopped them, or are running one themselves
        [$key, $to] = explode(':', $switch . ':0');
        if ($key === 'off' || (int)$to > $now) {           // one that has run out hands the city back to the timetable
            return !isset(MCC_HAPPENINGS[$key]) || (int)$to <= $now ? null : ['key' => $key, 'from' => (int)$to - MCC_HAPPENING_HOURS * 3600, 'to' => (int)$to] + MCC_HAPPENINGS[$key];
        }
    }
    $slot = intdiv($now, 900);                             // windows start and end on the quarter, so an answer holds for one
    if (!array_key_exists($slot, $kept)) {
        $kept[$slot] = null;
        foreach (happenings_of_day($now) as $h) {
            if ($h['from'] <= $now && $now < $h['to']) {
                $kept[$slot] = $h + MCC_HAPPENINGS[$h['key']];
            }
        }
    }
    return $kept[$slot];
}

/** The next one to start. Null only when staff have taken over from the timetable. */
function happening_next(?int $now = null): ?array
{
    global $set;
    $now ??= time();
    [$key, $to] = explode(':', ($set['engine_happening'] ?? '') . ':0');
    if ($key === 'off' || (int)$to > $now) {
        return null;
    }
    foreach (happenings_ahead(2, $now) as $h) {
        if ($h['from'] > $now) {
            return $h;
        }
    }
    return null;
}

function happening_bonus(int $userid, string $kind): int
{
    return happening_now()['bonus'][$kind] ?? 0;
}

/** Seconds as a clock that js/play.js counts down. $reload refreshes the page when it reaches zero. */
function city_clock(int $left, bool $reload = false): string
{
    $left = max(0, $left);
    $h = intdiv($left, 3600);
    return "<time data-left='{$left}'" . ($reload ? ' data-reload' : '') . '>' . ($h > 0 ? $h . ':' . sprintf('%02d', intdiv($left % 3600, 60)) : intdiv($left, 60)) . ':' . sprintf('%02d', $left % 60) . '</time>';
}

/** The strip that shows what is on and what is next, for the Wire and the dashboard. '' when there is nothing to say. */
function happening_html(?int $now = null): string
{
    $now ??= time();
    $on = happening_now($now);
    $next = happening_next($now);
    if ($on === null && $next === null) {
        return '';
    }
    $rules = fn (array $h): string => "<ul class='hap-rules'><li>" . implode('</li><li>', $h['rules']) . '</li></ul>';
    $out = "<section class='hap" . ($on ? ' on' : '') . "' aria-label='In the city'>";
    if ($on !== null) {
        $out .= "<div class='hap-now'>" . ui_icon($on['icon'], 34) . "<div><h4>{$on['name']}</h4><p>{$on['text']}</p>{$rules($on)}" . tonight_strip($on) . '</div>'
            . "<p class='hap-clock'><b>" . city_clock($on['to'] - $now, true) . '</b><small>left</small></p></div>';
    }
    if ($next !== null) {
        $out .= "<div class='hap-next'>" . ui_icon($next['icon'], 20) . "<p><b>" . ($on ? 'Next: ' : 'Coming up: ') . "{$next['name']}</b> <small>" . implode('. ', $next['rules']) . '.</small></p>'
            . "<p class='hap-clock'><small>in</small> " . city_clock($next['from'] - $now, true) . '</p></div>';
    }
    return $out . '</section>';
}

/** The line on the skyline while something is on. */
function happening_scene(array $ir): string
{
    $on = happening_now();
    return $on === null ? '' : "<a href='wire.php?go=1'>{$on['name']}</a>. {$on['rules'][0]}";
}

/**
 * Whatever is due in the city: a happening to announce, a target that has run out of time, a new face to put up.
 * engine/boot.php calls this when the moment in the 'engine_city_due' setting has passed. One request takes the job.
 * It books a second try a minute later before starting, so a job that is cut short is picked up again.
 */
function city_tick(?int $now = null): bool
{
    global $db, $set;
    $now ??= time();
    $due = (int)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_city_due'", [], 0);
    if ($due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_city_due' AND `conf_value` = ?", [(string)($now + 60), (string)$due]) !== 1) {
        return false;
    }
    $on = happening_now($now);
    if ($on !== null) {
        $mark = $on['key'] . $on['to'];
        if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_happening_said' AND `conf_value` <> ?", [$mark, $mark]) === 1) {
            wire_post('event', 0, "{$on['name']}. " . implode('. ', $on['rules']) . '.');
        }
    }
    $tonight = (int)backstage(fn () => tonight_tick($now), 0);             // it begins, turns half way, and is told when it is over (engine/mods/Tonight.php)
    if (function_exists('score_tick')) {
        backstage(fn () => score_tick($now));                              // what comes of a big score, days later (engine/mods/Score.php)
    }
    if (function_exists('want_settle')) {
        $closed = (int)backstage(fn () => want_settle($now), 0);           // buying orders whose days are up (engine/mods/Want.php)
        $wants = (int)backstage(fn () => want_next($closed, $now), 0);
        backstage(sold_tidy(...));
    }
    $times = [(int)backstage(fn () => wanted_tick($now), 0), (int)backstage(fn () => weather_tick($now), 0), $tonight, $on['to'] ?? 0, happening_next($now)['from'] ?? 0, $wants ?? 0, $now + 3600];
    $due = min(array_filter($times, fn (int $t): bool => $t > $now));
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_city_due'", [(string)$due]);
    $set['engine_city_due'] = $due;
    return true;
}

bonus_provide('happening_bonus', 'What is happening in town', 'wire.php');
$GLOBALS['mcc_scene_notes'][] = 'happening_scene';
