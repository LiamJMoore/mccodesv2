<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * The city: every place there is, as a list. explore.php?see=map is the same city drawn as a map (engine/CityMap.php), for whoever asks for it.
 */

global $db, $ir, $userid, $h, $set, $domain;
require_once('globals.php');
page_needs_freedom();
$city = (int)$ir['location'];
$see = in_choice('see', ['map', 'all'], '', $_GET);
$map = $see === 'map';
$state = city_state($city);
$suggest = home_suggestions($ir);
$marks = home_marks($suggest);
foreach (['hospital.php' => (int)$set['hospital_count'], 'jail.php' => (int)$set['jail_count']] as $page => $in) {
    if ($in > 0) {
        $marks[$page] ??= ['text' => "{$in} in", 'hot' => false];
    }
}
$held = $state['gang'] === null
    ? "Nobody holds it. <a href='turf.php'>It could be yours</a>."
    : ($state['gang']['id'] === (int)$ir['gang'] ? "<b>Your gang</b> holds it." : "Held by <a href='gangs.php?action=view&amp;ID={$state['gang']['id']}'>{$state['gang']['name']}</a>.");
$places = city_places($ir) + ['power' => ['name' => 'Power and Machines', 'places' => MCC_POWER_PLACES]];
$all = places_all($ir);
$mine = menu_mine((int)$userid);
$marks = places_marks($ir, $mine, $marks, true);
$theirs = places_theirs($mine, $marks);
$named = places_named($mine);
$here = fn (array $d): array => array_values(array_filter(array_map('place_key', array_keys(array_filter($d['places']))), fn (string $k): bool => isset($all[$k]) && place_open($k, $ir, $theirs)));
$at = $map ? '' : in_choice('d', array_keys($places), '', $_GET);

if ($at !== '') {                                                // one district: the street, and what every door on it is for
    $town = streets_town($city)['places'];
    [$name, $line] = $town[$at] ?? MCC_PLACE_STREETS[$at];
    $plain = $places[$at]['name'];
    echo "<div class='street-view'>" . street_scene("The street in {$name}", ['city' => $city, 'district' => $at, 'weather' => weather_at($city)['key'], 'seed' => street_seed($city, $at)])
        . "<h3 class='street-name'>" . e($name) . ($name !== $plain ? '<small>' . e($plain) . '</small>' : '') . '</h3></div>';
    echo "<nav class='hub-tabs' aria-label='Districts'><a href='explore.php'>" . ui_icon('compass', 18) . '<span>The whole city</span></a>';
    foreach ($places as $id => $d) {
        echo "<a href='explore.php?d={$id}'" . ($id === $at ? " class='on' aria-current='page'" : '') . '><span>' . e($d['name']) . '</span></a>';
    }
    echo "</nav><div class='street-say'><p>" . e($line) . '</p>' . (!isset($town[$at]) ? '' : "<a class='btn' href='streets.php?at={$at}'>Walk these streets</a>") . "</div><ul class='places two'>";
    $late = [];
    foreach (array_keys(array_filter($places[$at]['places'])) as $href) {
        $key = place_key($href);
        if (isset($all[$key]) && place_open($key, $ir, $theirs)) {
            echo place_row($all[$key], $marks[$key] ?? null, $named[$key] ?? '');
        } elseif (isset($all[$key])) {
            $late[$all[$key]['level']][] = $all[$key]['name'];
        }
    }
    echo '</ul>';
    ksort($late);
    foreach ($late as $lv => $names) {
        echo ($lv === array_key_first($late) ? "<section class='ahead'><h4>Doors that open later</h4><ul>" : '') . "<li><b>Level {$lv}</b><span>" . e(implode(', ', $names)) . '</span></li>' . ($lv === array_key_last($late) ? '</ul></section>' : '');
    }
    echo resident_strip('street', $city);
    $h->endpage();
    exit;
}

echo "<header class='city-head'><h3>" . ($map ? 'Where to?' : ($see === 'all' ? 'Every address' : e(city_name($city)))) . "</h3><p><b>" . number_format($state['here']) . '</b> ' . ($state['folk'] === 0 ? ($state['here'] === 1 ? 'player is' : 'players are')
    : ($state['here'] === 1 ? 'player' : 'players') . " and <a href='" . e(seek_url(['city' => $city, 'folk' => 'residents'])) . "'>" . resident_count_word($state['folk'], 'resident') . '</a> are') . ' in ' . e(city_name($city))
    . ', <b>' . number_format($state['about']) . '</b> ' . ($state['folk'] === 0 ? '' : ($state['about'] === 1 ? 'player ' : 'players ')) . "about right now." . cast_not_in() . " {$held}</p></header>" . ($see === '' ? resident_today_line() . power_teaser() : '');
echo mugger_banner() . today_here((int)$userid, (int)$ir['level'], $city);
if ((int)$ir['level'] <= MCC_GUIDE_BEGIN && kin_is_new($ir)) {
    echo "<nav class='doors' aria-label='Places to start'>";
    foreach (['criminal.php' => ['mask', 'Crimes', 'Costs brave, pays cash'], 'job.php' => ['briefcase', 'Your Job', 'A wage, and what it teaches'], 'gym.php' => ['dumbbell', 'Gym', 'Costs energy, builds you'], 'shops.php' => ['bag', 'Shops', 'Weapons, armour, sandwiches']] as $href => [$icon, $name, $what]) {
        echo "<a href='{$href}'>" . ui_icon($icon, 22) . "<span><b>{$name}</b><small>{$what}</small></span></a>";
    }
    echo '</nav><p class="quiet">Four doors to start with. The rest of the city is below, and none of it is going anywhere.</p>';
}

echo "<nav class='tabs' aria-label='Ways to look at the city'>";
foreach (['' => 'The city', 'all' => 'Every address', 'map' => 'The map'] as $way => $said) {
    echo "<a href='explore.php" . ($way === '' ? '' : "?see={$way}") . "'" . ($way === $see ? " class='on' aria-current='page'" : '') . ">{$said}</a>";
}
echo '</nav>';
if ($map) {
    echo "<nav class='districts' aria-label='Districts'>";
    foreach ($places as $id => $d) {
        echo "<a href='#d-{$id}' data-district='{$id}'>" . e($d['name']) . '</a>';
    }
    foreach ($all as $key => $p) {
        if (!place_open($key, $ir, $theirs)) {
            $marks[$key] = ['text' => 'level ' . $p['level'], 'hot' => false];
        }
    }
    echo "</nav><div class='city-pan' tabindex='-1'>" . secret_on_map(city_map($ir, $marks)) . '</div>' . secret_door();
    $h->endpage();
    exit;
}

$now = [];
if ((int)$ir['level'] > MCC_GUIDE_BEGIN || !kin_is_new($ir)) {        // what there is to do in this city this minute, by what it costs or pays
    foreach ($suggest as $s) {
        $key = place_key($s['href']);
        if ($s['mark'] !== '' && count($now) < 6 && !isset($now[$key]) && isset($all[$key]) && !in_array($key, ['daily.php', 'missions.php', 'season.php'], true)) {
            $now[$key] = "<a href='" . e($s['href']) . "'" . ($s['weight'] >= 50 ? " class='hot'" : '') . '>' . ui_icon($s['icon'], 26) . '<b>' . e($all[$key]['name']) . '</b><em>' . e($s['mark']) . '</em></a>';
        }
    }
}
$out = implode('', $now);
echo $out === '' ? '' : "<section class='act'><h4>Right now</h4><nav aria-label='What you can do right now'>{$out}</nav></section>";

// the city by district, each with its street and its doors. A phone has room for the streets, and shows the doors one press in or under Every address
$sky = weather_at($city)['key'];
$town = streets_town($city)['places'];
echo "<div class='all-places" . ($see === '' ? ' pics' : '') . "'><div>";
foreach ($places as $id => $d) {
    $rows = '';
    $hot = 0;
    $keys = $here($d);
    foreach ($keys as $key) {
        $m = $marks[$key] ?? null;
        $hot += $m !== null && $m['hot'] ? 1 : 0;
        $rows .= "<li><a href='" . e($all[$key]['href']) . "'>" . ui_icon($all[$key]['icon'], 17) . '<span>' . e($all[$key]['name']) . '</span>' . ($m !== null ? "<em class='" . ($m['hot'] ? 'hot' : '') . "'>" . e($m['text']) . '</em>' : '') . '</a></li>';
    }
    if ($rows !== '') {
        $name = ($town[$id] ?? MCC_PLACE_STREETS[$id])[0];
        echo '<section><h5>' . ($see === '' ? "<a class='pic' href='explore.php?d={$id}'><img src='" . street_url($city, $id, $sky) . "' alt='' loading='lazy' width='480' height='160' /><span>" . e($name) . '<small>' . ($name !== $d['name'] ? e($d['name']) . ', ' : '') . count($keys) . (count($keys) === 1 ? ' door' : ' doors') . '</small></span>'
            . ($hot > 0 ? "<em>{$hot} waiting</em>" : '') . '</a>' : "<a href='explore.php?d={$id}'>" . e($d['name']) . '</a>') . "</h5><ul>{$rows}</ul></section>";
    }
}
if ($see === 'all') {                                            // and what is not on any street
    $on = array_merge(...array_map(fn (array $d): array => array_map('place_key', array_keys($d['places'])), array_values($places)));
    foreach (city_offices($ir) as $title => $links) {
        $rows = '';
        foreach ($links as [$href]) {
            $key = place_key($href);
            if (isset($all[$key]) && !in_array($key, $on, true) && place_open($key, $ir, $theirs)) {
                $m = $marks[$key] ?? null;
                $rows .= "<li><a href='" . e($href) . "'>" . ui_icon($all[$key]['icon'], 17) . '<span>' . e($all[$key]['name']) . '</span>' . ($m !== null ? "<em class='" . ($m['hot'] ? 'hot' : '') . "'>" . e($m['text']) . '</em>' : '') . '</a></li>';
            }
        }
        echo $rows === '' ? '' : '<section><h5>' . e($title) . "</h5><ul>{$rows}</ul></section>";
    }
}
echo '</div></div>' . places_ahead_note($ir, $theirs) . "<p class='mine-too'><a class='btn ghost' href='hub.php?at=mine'>What you have, and what you could begin</a></p>" . secret_door() . "
<section class='invite'><h4>Bring a friend</h4><p>There is something in it for both of you, once they have played a while. <a href='invite.php'>Your card, and how your friends are doing</a>.</p><code>" . ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http') . "://{$domain}/register.php?REF={$userid}</code></section>";
$h->endpage();
