<?php
declare(strict_types=1);

/**
 * LMCodes: what the Eye looks like (Eye.php), on staff_eye.php and world.php alike. The page draws everything here, once for the hour it shows and once for now if that is another:
 * the map with every layer on it, the same in words, and the list of what is worth looking at. js/page/world.js switches layers on and off, winds the clock by asking for
 * the pieces of another hour (eye_pieces()), and moves what moves. Without it the page still does all of it, by links and a form.
 *
 * A layer is never a colour alone: each has a picture and a number or a word of its own beside the city's name.
 */
const MCC_EYE_LAYERS = [
    'people' => ['People', 'users'], 'ways' => ['Journeys', 'plane'], 'fights' => ['Fights', 'swords'], 'war' => ['Wars', 'flag'], 'hall' => ['Who runs it', 'hall'],
    'money' => ['Money', 'gold'], 'trade' => ['Trade', 'chart'], 'ill' => ['Hospital and cells', 'heart'], 'sky' => ['Weather', 'cloud'],
];
const MCC_EYE_ON = ['people', 'ways', 'fights'];    // those that are on when somebody comes for the first time

function eye_n(int $n, string $one, string $many): string
{
    return number_format($n) . ' ' . ($n === 1 ? $one : $many);
}

/** Trade in one word, by the mood of a city. */
function eye_trade(int $mood): string
{
    return $mood >= 35 ? 'booming' : ($mood >= 12 ? 'good' : ($mood > -12 ? 'even' : ($mood > -35 ? 'poor' : 'in a slump')));
}

/** The weather over a city at the end of an hour, in a word. A hold that was put on it since (weather_held()) is not true of the hours before. */
function eye_sky(int $city, int $at): string
{
    if ($at > time() - 7200) {
        return weather_at($city, $at)['name'];
    }
    $key = weather_rare_at($city, $at)['key'] ?? weather_sky($city, intdiv($at, 3600))[0];
    return (MCC_WEATHER_RARE[$key] ?? MCC_WEATHER[$key])['name'];
}

/** What a layer says of a city, beside its name: [layer => [icon, short words]]. Plain text. $at: the moment it is of. */
function eye_marks(int $id, array $c, int $at): array
{
    $out = ['people' => ['users', number_format($c['folk'])]];
    if ($c['fights'] > 0) {
        $out['fights'] = ['swords', number_format($c['fights'])];
    }
    if ($c['wars'] > 0 || $c['hits'] > 0) {
        $out['war'] = ['flag', eye_n($c['wars'], 'war', 'wars') . ($c['hits'] > 0 ? ', ' . eye_n($c['hits'], 'blow', 'blows') : '')];
    }
    $out['hall'] = ['hall', $c['runs'] === '' ? 'No Don' : $c['runs']];
    if ($c['moved'] > 0) {
        $out['money'] = ['gold', worth_short($c['moved'])];
    }
    $out['trade'] = ['chart', eye_trade($c['mood'])];
    $out['ill'] = ['heart', number_format($c['ward']) . ' and ' . number_format($c['cells']) . (($c['sick'] ?? 0) > 0 ? ', sick ' . number_format($c['sick']) : '')];
    $out['sky'] = ['cloud', eye_sky($id, $at)];
    return $out;
}

/** The map of one hour. $page: where a city leads. $live: what is in the air now (eye_live()), or null. $train: eye_train(). */
function eye_map(array $world, array $cities, string $page, ?array $train = null): string
{
    [$w, $h] = MCC_CHART;
    $o = "<svg viewBox='0 0 {$w} {$h}' aria-hidden='true'>" . travel_ground($cities, null);
    $most = max(1, ...array_column($world['ways'], 2) ?: [1]);
    $o .= "<g class='l-ways'>";
    foreach ($world['ways'] as [$a, $b, $n]) {
        if (isset($cities[$a], $cities[$b])) {
            $o .= "<path class='ey-way' data-n='{$n}' d='" . travel_route($cities[$a]['place'], $cities[$b]['place']) . "' style='stroke-width:" . round(1.5 + 5 * sqrt($n / $most), 1) . "'/>";
        }
    }
    $o .= '</g>';
    $folk = max(1, ...array_column($world['cities'], 'folk') ?: [1]);
    $moved = max(1, ...array_column($world['cities'], 'moved') ?: [1]);
    $pins = '';
    foreach ($cities as $id => $c) {
        [$x, $y] = $c['place'];
        $is = $world['cities'][$id] ?? null;
        $marks = '';
        if ($is !== null) {
            $o .= "<circle class='l-people ey-folk' cx='{$x}' cy='{$y}' r='" . round(12 + 42 * sqrt($is['folk'] / $folk), 1) . "'/>";
            if ($is['moved'] > 0) {
                $o .= "<circle class='l-money ey-cash' cx='{$x}' cy='{$y}' r='" . round(14 + 34 * sqrt($is['moved'] / $moved), 1) . "'/>";
            }
            if ($is['fights'] > 0) {
                $o .= "<circle class='l-fights ey-blow' cx='{$x}' cy='{$y}' r='16' style='--s:" . round(max(0.6, 6 - sqrt($is['fights']) * 0.5), 1) . "s'/>";
            }
            if ($is['wars'] > 0 || $is['hits'] > 0) {
                $o .= "<path class='l-war ey-war' d='M" . ($x - 24) . ' ' . ($y - 24) . 'l48 48m0-48l-48 48' . "'/>";
            }
            foreach (eye_marks($id, $is, $world['until']) as $layer => [$icon, $words]) {
                $marks .= "<small class='l-{$layer}'>" . ui_icon($icon, 13) . "<span class='sr'>" . MCC_EYE_LAYERS[$layer][0] . ': </span>' . e($words) . '</small>';
            }
        }
        $pins .= "<a class='ey-pin" . ($x > 760 ? ' west' : '') . (($is['odd'] ?? 0) >= 60 ? ' odd' : '') . "' style='left:" . round($x / $w * 100, 2) . '%;top:' . round($y / $h * 100, 2) . "%' data-city='{$id}' href='{$page}?city={$id}#city'><i></i><span><b>" . e($c['name']) . (($is['odd'] ?? 0) >= 60 ? "<span class='sr'>, out of the ordinary</span>" : '') . "</b><em>{$marks}</em></span></a>";
    }
    if ($train !== null && $train['part'] < 1) {
        $o .= "<g class='ey-train in' data-d='{$train['d']}' data-part='{$train['part']}' data-wait='{$train['wait']}' data-left='{$train['left']}'><rect x='-13' y='-6' width='26' height='12' rx='3'/></g>";
    }
    return "<div class='ey-chart' tabindex='0' role='group' aria-label='Map of the cities'><div class='ey-in'>{$o}</svg>{$pins}</div></div>";
}

/** "13:00 to 14:00, Thursday 25 December". */
function eye_when(array $world): string
{
    return date('H:i', $world['until'] - 3600) . ' to ' . date('H:i', $world['until']) . ', ' . date('l j F', $world['until'] - 1);
}

/** The same as on the map, in words, a city at a time; beside each number what it is now, when $now is another hour. $standing: who stands for the next vote, now. */
function eye_words(array $world, array $cities, string $page, ?array $now = null, array $standing = []): string
{
    $o = '';
    foreach ($cities as $id => $c) {
        $is = $world['cities'][$id] ?? null;
        $then = $now === null ? null : ($now['cities'][$id] ?? null);
        $line = '';
        if ($is === null) {
            $line = "<li>Nobody had counted here yet.</li>";
        } else {
            $also = fn (string $k, ?callable $as = null): string => $then === null ? '' : ' <em>(now ' . ($as ?? number_format(...))($then[$k]) . ')</em>';
            $to = $from = [];
            foreach ($world['ways'] as [$a, $b, $n]) {
                if ($b === $id) {
                    $from[$a] = $n;
                } elseif ($a === $id) {
                    $to[$b] = $n;
                }
            }
            $best = fn (array $l): string => eye_n(array_sum($l), 'person', 'people') . (2 * max($l) > array_sum($l) && count($l) > 1 ? ', most of them ' : ' ');
            $names = fn (array $l): string => e($cities[array_keys($l, max($l))[0]]['name'] ?? 'nowhere') . (2 * max($l) > array_sum($l) ? '' : ' and elsewhere');
            $rows = [
                'people' => eye_n($is['folk'], 'resident', 'residents') . $also('folk') . (isset($is['players']) ? ' and ' . eye_n($is['players'], 'player', 'players') . $also('players') : ''),
                'ways' => ($from ? 'Came in: ' . $best($from) . 'from ' . $names($from) : 'Nobody came in') . ($to ? '. Went out: ' . $best($to) . 'to ' . $names($to) : '. Nobody went out'),
                'fights' => $is['fights'] === 0 ? 'No fights' . $also('fights') : eye_n($is['fights'], 'fight', 'fights') . $also('fights'),
                'war' => $is['wars'] === 0 && $is['hits'] === 0 ? 'No gang here is at war' . $also('wars') : eye_n($is['wars'], 'war', 'wars') . $also('wars') . ', ' . eye_n($is['hits'], 'blow', 'blows') . ' struck here',
                'hall' => ($is['runs'] === '' ? 'Nobody runs City Hall' : ($is['don'] > 0 ? "<a href='viewuser.php?u={$is['don']}'>" . e($is['runs']) . '</a>' : e($is['runs'])) . ' runs City Hall' . ($is['party'] !== '' ? ' for ' . e(lcfirst(hall_party($is['party'])['name'] ?? '')) : ''))
                    . ($then !== null && $then['runs'] !== $is['runs'] ? ' <em>(now ' . ($then['runs'] === '' ? 'nobody' : e($then['runs'])) . ')</em>' : '')
                    . ($is['gang'] > 0 ? '. ' . e(resident_plain($is['gang_name'])) . ($is['holds'] ? ' holds the streets' : ' is the biggest gang at home here') . ($then !== null && $then['gang'] !== $is['gang'] ? ' <em>(now ' . ($then['gang'] > 0 ? e(resident_plain($then['gang_name'])) : 'nobody') . ')</em>' : '') : '')
                    . (isset($standing[$id]) ? '. ' . eye_n($standing[$id], 'name is', 'names are') . ' on the posters for Monday' : ''),
                'money' => ($is['moved'] === 0 ? 'No money moved between gangs, companies and the Hall' : worth_short($is['moved']) . ' moved between gangs, companies and the Hall') . $also('moved', worth_short(...)),
                'trade' => 'Trade is ' . eye_trade($is['mood']) . $also('mood', eye_trade(...)) . ($is['opened'] > 0 ? ', ' . eye_n($is['opened'], 'company', 'companies') . ' opened' : '') . ($is['closed'] > 0 ? ', ' . eye_n($is['closed'], 'company', 'companies') . ' shut' : ''),
                'ill' => number_format($is['ward']) . $also('ward') . ' in hospital, ' . number_format($is['cells']) . $also('cells') . ' in the cells' . (($is['sick'] ?? 0) > 0 || ($then['sick'] ?? 0) > 0 ? ', ' . number_format($is['sick']) . $also('sick') . ' carrying a sickness' : ''),
                'sky' => e(eye_sky($id, $world['until'])),
            ];
            foreach ($rows as $layer => $text) {
                $line .= "<li class='l-{$layer}'>" . ui_icon(MCC_EYE_LAYERS[$layer][1], 15) . "<span>{$text}.</span></li>";
            }
        }
        $o .= "<li><h5><a href='{$page}?city={$id}#city'>" . e($c['name']) . "</a></h5><ul>{$line}</ul></li>";
    }
    return "<ul class='ey-words'>{$o}</ul>";
}

/** What is worth looking at, as a list. */
function eye_feed(array $world, array $cities, string $page): string
{
    if (!$world['feed']) {
        return "<p class='quiet'>Nothing out of the ordinary, which in this country is out of the ordinary. The list needs a day or so of counting before it knows what is usual.</p>";
    }
    $o = '';
    foreach ($world['feed'] as $f) {
        $say = e(mb_convert_encoding((string)$f['say'], 'Windows-1252', 'UTF-8'));
        $where = isset($cities[$f['city']]) ? "<a href='{$page}?city={$f['city']}#city' data-city='{$f['city']}'>" . e($cities[$f['city']]['name']) . '</a>' : 'All over';
        $o .= '<li>' . ui_icon(MCC_EYE_ICONS[$f['kind']] ?? 'eye', 20) . "<p>{$say}<small>{$where}, " . date('H:i', (int)$f['at']) . '</small></p></li>';
    }
    return "<ol class='ey-feed'>{$o}</ol>";
}

/** This minute, for administrators. */
function eye_live_html(array $live, ?array $train): string
{
    $o = '';
    foreach ([...$live['say'], ...($train !== null ? [['ticket', $train['say'], 'train.php']] : [])] as [$icon, $text, $to]) {
        $o .= '<li>' . ui_icon($icon, 18) . '<p>' . ($to !== '' ? "<a href='" . e($to) . "'>" . e($text) . '</a>' : e($text)) . '</p></li>';
    }
    return "<ul class='ey-live'>{$o}</ul>";
}

/** Everything on the page that belongs to one hour, for the page and for js/page/world.js: ['hour', 'when', 'then' => is it another hour than the last, 'map', 'words', 'feed', 'sum']. */
function eye_pieces(array $world, array $cities, string $page, ?array $now): array
{
    $standing = $now === null ? eye_standing() : [];
    return ['hour' => $world['hour'], 'when' => eye_when($world), 'then' => $now !== null, 'map' => eye_map($world, $cities, $page), 'words' => eye_words($world, $cities, $page, $now, $standing), 'feed' => eye_feed($world, $cities, $page), 'sum' => eye_sum($world)];
}

/** The hour in one line. */
function eye_sum(array $world): string
{
    $a = $world['all'];
    return eye_n($a['folk'], 'resident', 'residents') . ', ' . eye_n($a['fights'], 'fight', 'fights') . ', ' . eye_n($a['arrived'], 'journey', 'journeys') . ', ' . worth_short($a['moved']) . ' moved' . ($world['head'] !== '' ? '. ' . e(resident_plain($world['head'])) . ' led the government' : '') . '.';
}

/** The slider, with the fights of all those hours as a curve above it. It is a form, for a browser without scripts. */
function eye_slider(array $hours, string $page): string
{
    [$first, $last, $at] = $hours;
    if ($last <= $first) {
        return "<p class='quiet'>There is one hour in the book so far. Come back when there is something to wind back to.</p>";
    }
    $line = eye_line('fights', $first);
    $top = max(1, ...array_column($line, 1));
    $d = '';
    foreach ($line as $i => [$hour, $n]) {
        $d .= ($i ? 'L' : 'M') . round(($hour - $first) / ($last - $first) * 1000) . ' ' . round(58 - 52 * $n / $top);
    }
    return "<form class='ey-time' method='get' action='{$page}'><svg viewBox='0 0 1000 60' preserveAspectRatio='none' aria-hidden='true'><path d='{$d}'/></svg>
        <label for='ey-at' class='sr'>Hour, from " . date('j F', $first * 3600) . ' to ' . date('j F', $last * 3600) . "</label><input type='range' id='ey-at' name='at' min='{$first}' max='{$last}' value='{$at}' aria-valuetext='" . date('H:i, l j F', ($at + 1) * 3600) . "'>
        <p class='ey-ends'><span>" . date('j F', $first * 3600) . "</span><span>Fights, hour by hour</span><span>Now</span></p>
        <div class='ey-keys'><button type='button' class='ghost' data-step='-24' hidden>A day back</button><button type='button' class='ghost' data-step='-1' hidden>An hour back</button><button type='button' data-play hidden aria-pressed='false'>Play</button><button type='button' class='ghost' data-step='1' hidden>An hour on</button><button type='button' class='ghost' data-step='24' hidden>A day on</button><button class='ghost' data-go>Go to that hour</button>"
        . ($at < $last ? "<a href='{$page}' data-now>Back to now</a>" : "<a href='{$page}' data-now hidden>Back to now</a>") . '</div></form>';
}

/** The whole of it but the head of the page. $live and $train may be null; $city is what is below (EyeCity.php), or ''. */
function eye_page(array $hours, array $world, ?array $now, array $cities, string $page, ?array $live, ?array $train, string $city): string
{
    global $set;
    $staff = $page === 'staff_eye.php';
    $p = eye_pieces($world, $cities, $page, $now);
    $layers = '';
    foreach (MCC_EYE_LAYERS as $k => [$name, $icon]) {
        $layers .= "<label><input type='checkbox' value='{$k}'" . (in_array($k, MCC_EYE_ON, true) ? ' checked' : '') . '>' . ui_icon($icon, 16) . "{$name}</label>";
    }
    $first = $now ?? $world;
    return "<div class='ey" . ($now !== null ? ' two' : '') . ' ' . implode(' ', array_map(fn (string $k): string => "on-{$k}", MCC_EYE_ON)) . "' id='ey' data-live-key='eye' data-rev='" . (int)($set['engine_eye_rev'] ?? 0) . "' data-page='{$page}' data-last='{$hours[1]}'>
        <div class='ey-bar'><fieldset class='ey-layers' hidden><legend>On the map</legend>{$layers}</fieldset><button type='button' class='ghost' data-big hidden>" . ui_icon('eye', 16) . "Big screen</button></div>
        <div class='ey-maps'><section class='ey-then'" . ($now === null ? ' hidden' : '') . "><h4 data-is='when'>" . ($now === null ? '' : $p['when']) . "</h4><div data-is='map'>" . ($now === null ? '' : $p['map']) . "</div><p class='quiet' data-is='sum'>" . ($now === null ? '' : $p['sum']) . "</p></section>
            <section class='ey-now'><h4>The last hour counted <small data-is='nowwhen'>" . eye_when($first) . "</small></h4><div data-is='nowmap'>" . eye_map($first, $cities, $page, $train) . "</div><p class='quiet' data-is='nowsum'>" . eye_sum($first) . '</p>' . ($staff ? "<p class='quiet'>A gold diamond is a city with something out of the ordinary in it.</p>" : '') . '</section></div>
        ' . eye_slider($hours, $page) . "<p class='sr' role='status' data-is='said'></p>
        <div class='ey-lists'><section><h4>Worth a look <small data-is='feedwhen'>" . $p['when'] . "</small></h4><div data-is='feed'>{$p['feed']}</div></section>"
        . ($staff ? "<section class='ey-minute'><h4>This minute</h4><div data-is='live'>" . ($live === null ? "<p class='quiet'><a href='staff_eye.php?minute=1'>What goes on this minute</a></p>" : eye_live_html($live, $train)) . '</div></section>' : ($train !== null ? "<section class='ey-minute'><h4>On the line</h4><p>" . e($train['say']) . " <a href='train.php'>The station</a></p></section>" : '')) . "</div>
        {$city}
        <section class='ey-all'><h4>The same in words</h4><div data-is='words'>{$p['words']}</div></section></div>";
}
