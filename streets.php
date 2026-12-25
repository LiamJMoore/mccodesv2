<?php
declare(strict_types=1);
/**
 * Hit the streets: pick a district, walk, and deal with whoever is there. The work is in engine/mods/Streets.php.
 */
$macropage = 'streets.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$id = (int)$userid;
$said = '';
$after = null;
$walked = false;
if (isset($_POST['do'])) {
    if (!verify_csrf_code('streets', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($_POST['do'] === 'walk') {
        $why = streets_walk($id, in_str('at', 10, '', $_POST));
        $walked = $why === null;
        $said = $why === null ? '' : play_outcome('info', 'Not now', e($why));
    } elseif ($_POST['do'] === 'choose') {
        $after = streets_choose($id, in_int('seq', 0, $_POST), in_str('way', 1, '', $_POST));
        if ($after['why'] !== '') {
            $said = play_outcome('info', 'Not now', e($after['why']));
            $after = null;
        }
    }
    player_refresh();
}
$me = streets_player($id);
$s = streets_state($id);
$city = $me['location'];
$name = e(city_name($city));
$on = $s['enc'] !== '' && $s['city'] === $city ? streets_book()[$s['enc']] : null;
$at = $on !== null || $after !== null ? $s['district'] : in_choice('at', array_keys(MCC_STREETS_DISTRICTS), isset(MCC_STREETS_DISTRICTS[$s['district']]) ? $s['district'] : 'market');
$town = streets_town($city);
[$place, $line] = $town['places'][$at];
$cost = streets_cost($me['maxenergy']);
$walks = intdiv($me['energy'], $cost);
$most = (int)(streets_unit($me['level']) * MCC_STREETS_DAY);
$token = request_csrf_code('streets');
$art = ['city' => $city, 'district' => $at, 'weather' => weather_at($city)['key'], 'seed' => $city * 7 + array_search($at, array_keys(MCC_STREETS_DISTRICTS), true)];

if ($after !== null) {                               // what came of it
    $enc = streets_book()[$after['enc']];
    $g = $after['gains'];
    if ($after['cost'] > 0) {
        $g['money'] = ($g['money'] ?? 0) - $after['cost'];
    }
    $text = streets_say($after['text'], $city);
    if ($after['full']) {
        $text .= ' <small>That is all the money these streets have for you today.</small>';
    }
    if ($after['met'] !== '') {
        $text .= ' <b>' . e(phone_book()[$after['met']]['name']) . ' has your number.</b>';
    }
    $faces = $town['faces'] ? streets_met($id, $city) : [];
    if ($after['face'] !== '') {
        $text .= ' <b>You know ' . e($town['faces'][$after['face']]['name']) . ' now.</b>' . (count($faces) === count($town['faces']) ? ' That is everybody worth knowing on these streets.' : '');
    }
    $said .= play_outcome($after['ok'] ? 'win' : 'lose', e($enc['title']), $text, $g);
    $links = array_map(fn (string $p): string => "<a href='{$p}'>" . MCC_STREETS_GO[$p] . '</a>', $after['go']);
    if ($after['met'] !== '') {
        $links[] = "<a href='phone.php?who={$after['met']}'>Pick up the phone</a>";
    }
    $said .= $links ? "<p class='tips'>" . implode('', $links) . '</p>' : '';
}

$jailed = (int)$ir['jail'] > 0;
echo "<h3>Hit the Streets</h3><div class='roam'>";
$fig = $on !== null ? (string)($on['fig'] ?? '') : '';
$says = $on !== null ? "{$place}: you, and what is in front of you" : ($after !== null ? "{$place}, a minute later" : "You, on the pavement in {$place}");
echo "<div class='street-view'>" . street_scene($says, $art + ['figure' => $fig, 'face' => $on['face'] ?? '', 'walk' => $walked]) . "<p class='street-name'>" . e($place) . ($place !== MCC_STREETS_DISTRICTS[$at][0] ? '<small>' . MCC_STREETS_DISTRICTS[$at][0] . '</small>' : '') . '</p></div>';
if ($on !== null) {
    $about = streets_about($me, $s);
    echo "<section class='happens'><h4 tabindex='-1' data-now>" . e($on['title']) . '</h4><p>' . streets_say($on['text'], $city) . "</p></section>";
    echo $said . play_form('streets.php', 'streets', street_ways($on['ways'], fn (array $w): array => streets_odds($w, $me, $about)), ['do' => 'choose', 'seq' => $s['seq']], 'ways', $token);
} else {
    echo $said;
    if ($jailed) {
        echo "<p class='on'><a class='btn' href='jail.php'>To the cells</a></p>";
    } else {
        echo "<nav class='parts' aria-label='Districts'>";
        foreach (MCC_STREETS_DISTRICTS as $k => [$n, $l]) {
            echo "<a href='streets.php?at={$k}'" . ($k === $at ? " aria-current='true'" : '') . '>' . $n . '</a>';
        }
        echo '</nav>';
        echo souls_street($id, $city, $at) . echoes_street($id, $city, $at) . (among_trouble_street($id, $city, $at) ?: among_name_street($id, $city, $at, (string)$ir['username'])) . secret_here('streets', $at);
        echo "<div class='go'><p>" . e($line) . '</p>' . ($walks > 0
            ? play_form('streets.php', 'streets', "<button class='gold'>" . ($after !== null ? 'Walk on' : 'Go for a walk') . "<small>{$cost} energy</small></button>", ['do' => 'walk', 'at' => $at], '', $token)
            : "<p class='tired'>Your feet have had enough. A walk costs {$cost} energy, and it comes back every five minutes.</p>") . '</div>';
    }
}
$left = max(0, $most - $s['took']);
echo "<dl class='purse'><div><dt>Walks left in you</dt><dd>{$walks}</dd></div><div><dt>Made out here today</dt><dd>" . money_formatter($s['took']) . '</dd></div><div><dt>' . ($left > 0 ? 'Still out there today' : 'Nothing more today') . '</dt><dd>' . money_formatter($left) . '</dd></div>'
    . ($s['steps'] > 0 ? "<div><dt>Walks taken, ever</dt><dd>" . number_format($s['steps']) . '</dd></div>' : '') . '</dl>';
if ($on === null && $town['faces']) {                // the city's own people, and which of them know you
    $faces ??= streets_met($id, $city);
    $more = streets_waiting($s['memory'])[$city] ?? [];
    $known = count(array_intersect_key($town['faces'], $faces));
    echo "<section class='faces'><h4>Faces of {$name}</h4><p>" . ($known === 0 ? 'Nobody out here knows you yet. They keep to their own streets.' : ($known === count($town['faces']) ? 'You know all of them, and they know you.' : "You know {$known} of " . count($town['faces']) . '.')) . '</p><ul>';
    foreach ($town['faces'] as $k => $f) {
        $met = isset($faces[$k]);
        $where = implode(' or ', array_map(fn (string $d): string => $town['places'][$d][0], array_slice($f['at'], 0, 2)));
        echo "<li class='" . ($met ? 'met' : 'not') . "'><svg viewBox='-62 -122 124 126' width='92' height='93' aria-hidden='true'>" . street_face($city, $k, $f['fig']) . '</svg><div>'
            . ($met ? '<b>' . e($f['name']) . '</b><small>' . e($f['is']) . '</small>' . (in_array($k, $more, true) ? '<em>Has more to say to you</em>' : '') : '<b>Not met</b><small>Try ' . e($where) . '</small>') . '</div></li>';
    }
    echo '</ul></section>';
}
echo '</div>';
echo resident_strip('street', (int)$ir['location']);
$h->endpage();
