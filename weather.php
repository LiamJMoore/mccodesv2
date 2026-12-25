<?php
declare(strict_types=1);
/**
 * LMCodes: the weather station. The forecast for every city, the daily call that earns a better one, and rare weather
 * while it lasts. The weather is in engine/mods/Weather.php, the rules here in engine/mods/WeatherStation.php, the
 * drawings in engine/mods/WeatherView.php.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$now = time();
$id = (int)$userid;
$isle = isset($GLOBALS['MCC_ISLE']);
$here = (int)$ir['location'];
if (weather_at($here)['off']) {
    page_stop('No weather', 'The station is locked and the instruments have been turned to the wall. Somebody in charge has stopped the weather.', 'cloud');
}
// what is owed to this player is settled when they look, if the hourly job has not been round
$calls = $db->all('SELECT * FROM `v4_weather_calls` WHERE `userid` = ? ORDER BY `day` DESC LIMIT 8', [$id]);
$owed = array_filter($calls, fn (array $c): bool => $c['state'] === 'open' && weather_call_at($c['day']) <= $now);
array_walk($owed, fn (array $c) => weather_call_settle($c));
$due = $db->all('SELECT * FROM `v4_weather_deeds` WHERE `userid` = ? AND `due` > 0 AND `due` <= ?', [$id, $now]);
array_walk($due, fn (array $d) => weather_deed_settle($d));

$said = '';
if (isset($_POST['do'])) {
    $do = in_choice('do', ['call', 'deed'], '', $_POST);
    if (!verify_csrf_code('weather', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'call') {
        $sky = in_str('sky', 12, '', $_POST);
        $why = weather_call($id, in_int('city', 0, $_POST), $sky, $now);
        $said = $why !== null ? play_outcome('info', 'Not in the book', $why) : play_outcome('win', 'It is in the book', MCC_WEATHER[$sky]['name'] . ' over ' . e(city_name(in_int('city', 0, $_POST))) . ' at three tomorrow. If you are right, Maud pays.');
    } elseif ($do === 'deed') {
        $r = weather_deed($id, in_str('event', 40, '', $_POST), in_str('way', 1, '', $_POST), $now);
        $said = $r['why'] !== '' ? play_outcome('info', 'Too late, or too soon', $r['why']) : play_outcome($r['tone'], $r['title'], $r['text'] . ($r['first'] ? ' Maud gives you a page of the almanac and ' . MCC_WEATHER_SIGHT . ' points.' : ''), $r['gains']);
    }
}
if (isset($_POST['do']) || $owed || $due) {
    player_refresh();
    $calls = $db->all('SELECT * FROM `v4_weather_calls` WHERE `userid` = ? ORDER BY `day` DESC LIMIT 8', [$id]);
}

$eye = weather_eye($id);
$cities = travel_cities(false);
$seen = in_int('c', in_int('city', $here, $_POST), $_GET);
$seen = isset($cities[$seen]) ? $seen : $here;
$ahead = in_int('h', 0, $_GET);
$ahead = in_array($ahead, [0, 6, 12, 24, 36], true) && $ahead <= $eye['chart'] ? $ahead : 0;
$token = request_csrf_code('weather');
$deeds = [];
foreach ($db->all('SELECT * FROM `v4_weather_deeds` WHERE `userid` = ? ORDER BY `at` LIMIT 300', [$id]) as $d) {
    $deeds[$d['event']] = $d;
}
$w = weather_at($here);
$left = fn (int $s): string => $s >= 5400 ? round($s / 3600) . ' hours' : max(1, (int)ceil($s / 60)) . ' minutes';

echo '<h3>The weather station</h3>' . $said;

// ---- rare weather: here, elsewhere, or on its way
$held = weather_held($now);
$rares = $held !== null ? array_filter([$w['rare']]) : array_filter(weather_rares($now, $eye['warned']), fn (array $r): bool => $r['to'] > $now);
foreach ($rares as $r) {
    $kind = MCC_WEATHER_RARE[$r['key']];
    $on = $r['from'] <= $now;
    $mine = $deeds[$r['id']] ?? null;
    echo "<section class='wonder'><div class='sight wx-{$r['key']} as-{$kind['as']}' style=\"background-image:url('" . art_city_url($r['city'], $on ? null : art_hour($r['from']), $r['key']) . "')\">" . weather_falling(['as' => $kind['as']]) . "</div>
    <div class='tale'><h4>{$kind['name']}</h4><p class='when'>" . e(city_name($r['city'])) . ', ' . ($on ? 'for another ' . $left($r['to'] - $now) : 'from ' . date('l H:i', $r['from']) . ' to ' . date('H:i', $r['to'])) . "</p><p>{$kind['line']}</p><p class='rules'>" . implode('. ', weather_rules($held !== null ? $w : weather_at($r['city'], max($now, $r['from'])))) . '.</p>';
    if ($mine !== null) {
        $deed = MCC_WEATHER_DEEDS[$r['key']][$mine['way']];
        echo "<p class='note'>You have been out in it: {$deed[0]}." . ((int)$mine['due'] > 0 ? ' You will hear on ' . date('l \a\t H:i', (int)$mine['due']) . '.' : '') . '</p>';
    } elseif (!$on) {
        echo "<p class='note'>" . ($r['city'] === $here ? 'You are in the right place for it.' : "<a href='monorail.php?to={$r['city']}#go'>Get there before it does</a>.") . '</p>';
    } elseif ($r['city'] !== $here || $isle) {
        echo "<p class='note'>There are things to do in it, for anybody who is there. <a href='monorail.php?to={$r['city']}#go'>See how long it takes</a>.</p>";
    } elseif ((int)$ir['jail'] > 0 || (int)$ir['hospital'] > 0) {
        echo "<p class='note'>You can see it from the window.</p>";
    } else {
        $say = MCC_WEATHER_DEEDS[$r['key']];
        $unit = streets_unit((int)$ir['level']);
        $cost = streets_price((int)$ir['level'], MCC_WEATHER_WAIT[0]);
        $odds = weather_deed_odds($r['key'], $ir);
        $form = fn (string $way, string $label, string $what, bool $can = true): string => "<li>" . play_form('weather.php', 'weather', "<button class='ghost'" . ($can ? '' : ' disabled') . ">{$label}</button>", ['do' => 'deed', 'event' => $r['id'], 'way' => $way], '', $token) . "<p>{$what}</p></li>";
        echo "<p>You can do one of these, once.</p><ul class='ways'>"
            . $form('a', $say['a'][0], 'A sure thing. About ' . money_formatter((int)round($unit * MCC_WEATHER_SURE)) . '.')
            . $form('b', $say['b'][0], "{$odds}% chance, by your " . ($say['b'][1] === 'IQ' ? 'IQ' : $say['b'][1]) . '. About ' . money_formatter((int)round($unit * MCC_WEATHER_RISK)) . ' and a gold piece, and some heat. If it goes wrong you lose ' . MCC_WEATHER_RISK_HP . '% of your health.')
            . $form('c', $say['c'][0], 'Costs ' . money_formatter($cost) . '. In two days you get about ' . money_formatter((int)round($unit * MCC_WEATHER_WANTS[$say['c'][1]][1])) . ' ' . MCC_WEATHER_WANTS[$say['c'][1]][0] . ', and ' . money_formatter((int)round($unit * MCC_WEATHER_MISS)) . ' if not.' . ((int)$ir['money'] < $cost ? ' You do not have it on you.' : ''), (int)$ir['money'] >= $cost)
            . '</ul><p class="quiet">Each player who has already been out in it adds ' . MCC_WEATHER_CROWD[0] . '% to all of these, up to ' . MCC_WEATHER_CROWD[1] . '%.</p>';
    }
    echo '</div></section>';
}

// ---- the board for one city, and the call
$city = e($cities[$seen]['name']);
$s = weather_at($seen);
$rules = weather_rules($s);
$until = weather_until($seen);
echo "<section class='city-sky' id='board'><h4>{$city}</h4>" . ($s['rare'] !== null && $rares ? '' : "<p>{$s['line']}</p>") . ($s['rare'] !== null && $rares ? '' : ($rules ? "<ul class='rules'><li>" . implode('</li><li>', $rules) . '</li></ul>' : "<p class='rules'>It changes nothing. Enjoy it.</p>"))
    . ($until - $now <= $eye['certain'] * 3600 ? "<p class='quiet'>Maud gives it until " . date('H:i', $until) . '.</p>' : '') . weather_board($seen, $eye, $now)
    . "<p class='quiet'>You see the next {$eye['certain']} hours for certain, unless something rare gets in the way. After that a guess is right {$eye['right']} times in 100.</p></section>";

$tomorrow = date('Y-m-d', strtotime('tomorrow', $now));
$made = array_values(array_filter($calls, fn (array $c): bool => $c['day'] === $tomorrow))[0] ?? null;
echo "<section class='call-it' id='call'><h4>Call tomorrow</h4>";
if ($made !== null) {
    echo "<p>You have called <b>" . strtolower(MCC_WEATHER[$made['sky']]['name']) . '</b> over <b>' . e($cities[(int)$made['city']]['name'] ?? '') . "</b> at three tomorrow, for {$made['points']} " . ((int)$made['points'] === 1 ? 'point' : 'points') . ' and ' . money_formatter((int)round(streets_unit((int)$ir['level']) * MCC_WEATHER_CALL_UNITS * (int)$made['points'])) . '. It is in ink.</p>';
} else {
    $lately = weather_lately($seen, $now);
    echo "<p>What will the sky be over {$city} at three tomorrow afternoon? One call a day. A sky that has been scarce is worth more.</p>";
    $pick = '';
    foreach (MCC_WEATHER as $key => $sky) {
        $points = weather_call_points($lately[$key]);
        $pick .= "<label><input type='radio' name='sky' value='{$key}' required /><span>" . ui_icon($sky['icon'], 26) . "<b>{$sky['name']}</b><small>" . ($lately[$key] === 0 ? 'Not in 30 days' : $lately[$key] . ' of 30 days') . "</small><em>{$points} " . ($points === 1 ? 'point' : 'points') . ', ' . money_formatter((int)round(streets_unit((int)$ir['level']) * MCC_WEATHER_CALL_UNITS * $points)) . '</em></span></label>';
    }
    echo play_form('weather.php', 'weather', "<fieldset class='skies'><legend>The sky</legend>{$pick}</fieldset><button class='big'>Put it in the book</button>", ['do' => 'call', 'city' => $seen], '', $token) . "<p class='quiet'>For another city, pick it on the chart.</p>";
}
$old = array_filter($calls, fn (array $c): bool => $c['state'] !== 'open');
if ($old) {
    echo "<ul class='past'>";
    foreach ($old as $c) {
        echo '<li><time>' . date('D j M', (int)strtotime($c['day'])) . '</time><span>' . e($cities[(int)$c['city']]['name'] ?? '') . ': you said ' . strtolower(MCC_WEATHER[$c['sky']]['name'] ?? '') . ($c['state'] === 'right' ? ', and it was' : ', it was ' . strtolower(MCC_WEATHER[$c['was']]['name'] ?? 'something else')) . '</span><b>' . ($c['state'] === 'right' ? money_formatter((int)$c['paid']) : 'Wrong') . '</b></li>';
    }
    echo '</ul>';
}
echo '</section>';

// ---- the chart
echo "<section class='map' id='chart'><h4>" . ($ahead === 0 ? 'The chart now' : 'The chart at ' . date('H:i \o\n l', $now + $ahead * 3600)) . '</h4>' . weather_chart($cities, $here, $seen, $now + $ahead * 3600, $eye, $now) . "<nav class='hours' aria-label='Hours ahead'>";
foreach ([0, 6, 12, 24, 36] as $n) {
    $can = $n <= $eye['chart'];
    echo $can ? "<a href='weather.php?c={$seen}&amp;h={$n}#chart'" . ($n === $ahead ? " class='on' aria-current='true'" : '') . '>' . ($n === 0 ? 'Now' : "In {$n} h") . '</a>' : "<span>In {$n} h</span>";
}
echo "</nav><ul class='key'><li class='f-rain'>Rain</li><li class='f-storm'>Storm</li><li class='f-bank'>Fog bank</li><li class='f-high'>Clear air</li><li class='f-cold'>Cold</li><li class='f-warm'>Warm</li></ul>"
    . ($eye['chart'] < 36 ? "<p class='quiet'>A better eye runs the chart further ahead.</p>" : '') . '</section>';

// ---- the eye and the almanac
$got = [];
foreach ($deeds as $d) {
    $got[$d['kind']] ??= ['city' => $d['city'], 'first' => $d['at']];
}
[$from] = MCC_WEATHER_EYES[$eye['rank']];
echo "<section class='eye' id='eye'><h4>Your eye</h4><p><b>{$eye['name']}</b>. {$eye['points']} " . ($eye['points'] === 1 ? 'point' : 'points') . ($eye['made'] > 0 ? ", {$eye['came_true']} right out of {$eye['made']}" : '') . '.</p><ol>';
foreach (MCC_WEATHER_EYES as $i => [$points, $name, $certain, $right, $warned, $chart]) {
    echo "<li" . ($i === $eye['rank'] ? " class='on' aria-current='true'" : ($i < $eye['rank'] ? " class='done'" : '')) . "><b>{$name}</b><small>{$points} points</small><p>{$certain} hours certain, guesses {$right}% right" . ($warned ? ", {$warned} hours' warning of rare weather, the chart {$chart} hours ahead" : '') . '</p></li>';
}
echo "</ol></section><section class='almanac' id='almanac'><h4>The almanac</h4><p>" . count($got) . ' of ' . count(MCC_WEATHER_RARE) . ' pages. One comes about four times a week, somewhere. Go out in it and Maud gives you the page.</p><ul>';
foreach (array_keys(MCC_WEATHER_RARE) as $key) {
    echo weather_stamp($key, $got[$key] ?? null);
}
echo '</ul></section>';
$h->endpage();
