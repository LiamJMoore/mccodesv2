<?php
declare(strict_types=1);
/**
 * LMCodes: cabs. The rank, the ride, the kerb at the other end, and a shift at the wheel. The work is in engine/mods/Cabs.php and CabShift.php.
 */
$macropage = 'taxi.php';
global $db, $ir, $userid, $h;
require_once('globals.php');
page_needs_freedom();
$id = (int)$userid;
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_code('taxi', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } else {
        $seq = in_int('seq', -1, $_POST);
        $why = match (in_str('do', 8, '', $_POST)) {
            'hail' => cab_hail($id, in_str('who', 10, '', $_POST), in_str('to', 10, '', $_POST), $seq),
            'say' => cab_answer($id, $seq, in_int('step', -1, $_POST), in_str('way', 4, '', $_POST)),
            'keys' => cabshift_start($id, $seq),
            'drive' => cabshift_answer($id, $seq, in_int('step', -1, $_POST), in_str('way', 4, '', $_POST)),
            default => 'Nobody heard that.',
        };
        $said = $why === null ? '' : play_outcome('info', 'Not now', e($why));
        player_refresh();
        $ir = array_merge($ir, $db->row('SELECT `money`, `hp`, `energy`, `jail`, `hospital` FROM `users` WHERE `userid` = ?', [$id]));
    }
}
$city = (int)$ir['location'];
$c = cab_row($id);
$known = cab_known($id);
$token = request_csrf_code('taxi');
$places = cab_districts();
$ride = cab_ride($c, $city);
$shift = cab_shift($c, $city);
$fresh = in_str('do', 8, '', $_GET) === 'rank' && $_SERVER['REQUEST_METHOD'] !== 'POST';

/** One button for each thing that can be said or done. */
$buttons = function (array $ways): string {
    $o = '';
    foreach ($ways as $key => $w) {
        $o .= "<button name='way' value='{$key}'" . (isset($w['odds']) ? '' : " class='plain'") . '><span><b>' . souls_e($w['label']) . '</b>' . (isset($w['under']) ? '<small>' . e($w['under']) . '</small>' : '') . '</span>' . (isset($w['odds']) ? "<em>{$w['odds']}%<i style='--v:{$w['odds']}%'></i></em>" : '') . '</button>';
    }
    return $o;
};
/** What came of the last thing said. */
$after = function (?array $did, string $more = ''): string {
    if ($did === null || ($did['text'] === '' && $more === '')) {
        return '';
    }
    return "<div class='cab-after'>" . (isset($did['said']) ? '<small>' . souls_e($did['said']) . '</small>' : '') . '<p>' . souls_e($did['text']) . "{$more}</p></div>";
};
$liked = fn (int $n): string => $n >= 3 ? " <i class='up'>They liked that.</i>" : ($n < 0 ? " <i class='down'>They did not like that.</i>" : '');

echo '<h3>' . ($shift !== null ? 'At the wheel' : 'Cabs') . "</h3><div class='cabs'>";
if ($shift !== null) {                                                       // ---- driving
    $me = $ir;
    $now = cabshift_now($shift, $me);
    $n = $shift['now'];
    $p = cabshift_who($n['who']);
    $look = $p['look'] ?? person_from((int)(crc32($n['who']) % 9000));
    $aboard = in_array($shift['stage'], ['way', 'talk'], true);
    $time = date('H:i', $shift['from'] + $shift['clock'] * 60);
    $left = max(0, MCC_CABSHIFT_LENGTH - $shift['clock']);
    echo "<div class='cab-view'>" . cab_inside(($aboard ? 'From behind the wheel, with somebody in the mirror' : 'From behind the wheel. ' . $p['text']), ['city' => $city, 'district' => $shift['stage'] === 'talk' ? $n['to'] : $shift['at'], 'mirror' => $aboard ? $look : null, 'waiting' => $shift['stage'] === 'kerb' ? $look : null,
            'going' => $shift['stage'] === 'talk', 'fare' => $shift['stage'] === 'kerb' ? 'FREE' : money_formatter(cabshift_fare($shift)), 'time' => $time]) . "<p class='cab-at'>" . $places[$shift['stage'] === 'talk' ? $n['to'] : $shift['at']] . '</p></div>'
        . "<div class='cab-day'><span><b>{$left}</b> minutes left</span><span class='run' aria-hidden='true'><i style='width:" . round(100 * min(1, $shift['clock'] / MCC_CABSHIFT_LENGTH)) . "%'></i></span><span><b>" . money_formatter($shift['take']) . '</b> in the tin</span></div>';
    $last = $shift['log'] ? $shift['log'][count($shift['log']) - 1] : null;
    echo $said . $after($last, isset($last['fare']) && ($last['fare'] > 0 || $last['tip'] !== 0) ? " <b class='up'>" . money_formatter($last['fare']) . ($last['tip'] > 0 ? ', and ' . money_formatter($last['tip']) . ' on top' : ($last['tip'] < 0 ? ', less ' . money_formatter(-$last['tip']) : '')) . '.</b>' : (($last['hurt'] ?? 0) > 0 ? " <b class='down'>{$last['hurt']} health.</b>" : ''));
    echo "<section class='happens'><h4 tabindex='-1' data-now>" . $now['title'] . '</h4><p>' . souls_e($now['text']) . '</p></section>';
    if ($shift['stage'] === 'way') {
        echo "<div class='cab-roads'>" . cab_map($city, $shift['at'], $n['to'], cabshift_ways($city, $shift['at'], $n['to'], cabshift_hour($shift), $shift['dug'], $shift['slow']), $shift['dug']) . '<p>' . $places[$shift['dug']] . ' is dug up today.' . ($shift['slow'] > 0 ? ' The weather makes everything slower.' : '') . '</p></div>';
    }
    echo play_form('taxi.php?do=drive', 'taxi', $buttons($now['ways']), ['do' => 'drive', 'seq' => $c['seq'], 'step' => count($shift['log'])], 'ways cab-' . $shift['stage'], $token);
    if ($shift['stage'] === 'kerb') {
        echo play_form('taxi.php?do=in', 'taxi', "<button class='ghost' name='way' value='keys'>Hand the keys in now</button>", ['do' => 'drive', 'seq' => $c['seq'], 'step' => count($shift['log'])], 'cab-keys', $token);
    }
    echo cab_notes();
} elseif ($ride !== null && !isset($ride['over'])) {                         // ---- being driven
    $d = cab_drivers()[$ride['who']];
    $k = $known[$ride['who']] ?? cab_known_row(null);
    $now = cab_now($ride, $ir, $c, $k);
    echo "<div class='cab-view'>" . cab_inside("From the back seat: {$d['name']} at the wheel, and in the mirror", ['city' => $city, 'district' => $ride['step'] < 1 ? $ride['from'] : $ride['to'], 'mirror' => cab_face($ride['who']), 'driver' => $d, 'skin' => cab_face($ride['who'])['skin'],
            'going' => $ride['step'] < 2, 'fare' => money_formatter($ride['fare'])]) . "<p class='cab-at'>To " . str_replace('The ', 'the ', $places[$ride['to']]) . '</p></div>';
    $last = $ride['log'] ? $ride['log'][count($ride['log']) - 1] : null;
    echo $said . $after($last, $last === null ? '' : $liked($last['liked']) . cab_came($last)) . "<section class='happens'>" . (isset($now['part']) ? "<p class='cab-part'>{$d['first']}&rsquo;s story, part {$now['part']} of " . count($d['parts']) . '</p>' : '') . "<h4 tabindex='-1' data-now>" . e($now['title']) . '</h4><p>' . souls_e($now['text']) . '</p></section>'
        . play_form('taxi.php?do=say', 'taxi', $buttons($now['ways']), ['do' => 'say', 'seq' => $c['seq'], 'step' => $ride['step']], 'ways', $token)
        . "<p class='cab-foot'>" . ($ride['step'] === 2 ? ($c['tips'] < MCC_CABS_TIPS ? 'The figure is the chance that they pass on something they have heard. ' : '') : '') . "{$d['name']}, cab {$d['plate']}. " . cab_terms($k) . '.</p>';
} elseif ($ride !== null && !$fresh && $ride['over']['at'] > max(time() - 900, (int)($c['shift']['over'] ?? 0))) {  // ---- there
    $d = cab_drivers()[$ride['who']];
    $k = $known[$ride['who']] ?? cab_known_row(null);
    $last = $ride['log'][count($ride['log']) - 1];
    echo "<div class='cab-view'>" . cab_outside('You on the pavement, and the cab going', $city, $ride['to'], [[$d['plate'], $d['back'][1]]], true, true) . "<p class='cab-at'>" . $places[$ride['to']] . "</p></div>{$said}" . $after($last, $liked($last['liked']));
    if (isset($ride['over']['tip'])) {
        $tip = array_map(fn (string $s): string => mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8'), $ride['over']['tip']);
        echo "<section class='cab-tip'><h4>What you heard</h4><p>" . souls_e($tip['start']) . '</p><blockquote>' . souls_e($tip['text']) . "</blockquote><p class='cab-face'>" . person_svg(cab_face($ride['who'])) . "<a class='btn' href='" . e($tip['page']) . "'>" . e($tip['link']) . '</a></p></section>';
    }
    if (isset($ride['over']['gift'])) {
        echo play_outcome('win', 'A good turn', e($d['gives']));
    }
    echo "<section class='cab-doors'><h4 tabindex='-1' data-now>" . $places[$ride['to']] . "</h4><ul>";
    foreach (array_filter(city_places($ir)[$ride['to']]['places']) as $href => $p) {
        echo "<li><a href='" . e($href) . "'>" . ui_icon($p['icon'], 20) . '<span><b>' . e($p['name']) . '</b><small>' . e($p['line']) . '</small></span></a></li>';
    }
    echo "</ul></section><p class='on'><a class='btn ghost' href='taxi.php?do=rank'>Find another cab</a></p>";
} else {                                                                     // ---- the rank
    $from = cab_place($c, $city);
    $rank = cab_rank($city);
    echo "<div class='cab-view'>" . cab_outside('Three cabs on the rank, and you', $city, $from, array_map(fn (string $w): array => [cab_drivers()[$w]['plate'], cab_drivers()[$w]['back'][1]], array_reverse($rank)), true) . "<p class='cab-at'>" . $places[$from] . "</p></div>{$said}";
    if ($c['shift'] && isset($c['shift']['over']) && $c['shift']['over'] > time() - 900 && !$fresh) {
        echo cab_slip($c['shift']);
    }
    $left = MCC_CABS_RIDES - $c['rides'];
    echo "<form action='taxi.php?do=hail' method='post' data-play class='play cab-hail'><input type='hidden' name='verf' value='{$token}' /><input type='hidden' name='do' value='hail' /><input type='hidden' name='seq' value='{$c['seq']}' /><fieldset><legend>Where to?</legend><div class='cab-where'>";
    $to = in_choice('to', array_keys($places), '', $_GET);
    $to = $to !== '' && $to !== $from ? $to : array_values(array_diff(array_keys($places), [$from]))[0];
    $far = [];
    foreach (cab_grid($city) as $d => [$x, $y]) {
        $far[$d] = cab_far($city, $from, $d);
        echo "<label style='grid-area:" . ($y + 1) . '/' . ($x + 1) . "'" . ($d === $from ? " class='here'" : '') . "><input type='radio' name='to' value='{$d}'" . ($d === $from ? ' disabled' : ($d === $to ? ' checked' : '')) . " data-far='{$far[$d]}' /><span>{$places[$d]}" . ($d === $from ? '<small>You are here</small>' : '') . '</span></label>';
    }
    echo "</div></fieldset><ul class='cab-rank-list'>";
    foreach ($rank as $w) {
        $d = cab_drivers()[$w];
        $k = $known[$w] ?? null;
        $heard = count($d['parts']);
        $fares = array_map(fn (int $n): string => money_formatter(cab_fare((int)$ir['level'], $n, $k)), array_combine(range(1, 4), range(1, 4)));
        echo '<li>' . person_svg(cab_face($w)) . '<div><h4>' . e($d['name']) . " <small>No. {$d['plate']}</small></h4><p>" . souls_e($d['is']) . "</p><p class='quiet'>" . cab_terms($k) . '. Hears about ' . cab_and(array_map(fn (string $x): string => MCC_CABS_HEARS[$x], $d['hears'])) . '.'
            . (($k['part'] ?? 0) >= $heard ? ' <b>Half fare.</b>' : (($k['part'] ?? 0) > 0 ? " Story: {$k['part']} of {$heard}." : '')) . (($k['liking'] ?? 0) <= MCC_CABS_GRUDGE ? " <b class='down'>Charges you half as much again.</b>" : '') . '</p></div>'
            . "<button name='who' value='{$w}'" . ($left < 1 ? ' disabled' : '') . ">Get in<small data-fares='" . e((string)json_encode($fares, JSON_HEX_APOS)) . "'>" . $fares[$far[$to]] . '</small></button></li>';
    }
    echo "</ul></form><p class='cab-foot'>" . ($left > 0 ? "<b>{$left}</b> " . ($left === 1 ? 'ride' : 'rides') . ' left today, and ' . max(0, MCC_CABS_TIPS - $c['tips']) . ' things still to be heard. The fare is by distance: ' . money_formatter(cab_fare((int)$ir['level'], 1, null)) . ' to ' . money_formatter(cab_fare((int)$ir['level'], 4, null)) . '. ' : 'You have been driven about enough for today. ')
        . 'Other cabs come on at ' . date('H:i', (intdiv(time(), MCC_CABS_RANK_HOURS * 3600) + 1) * MCC_CABS_RANK_HOURS * 3600) . '.</p>';
    $cost = cabshift_energy((int)$ir['maxenergy']);
    $shifts = MCC_CABSHIFT_DAY - $c['shifts'];
    echo "<section class='cab-own'><div><h4>Or drive one yourself</h4><p>Two and a half hours at the wheel. Pick your fares, pick your way, and find out what people are like from the front.</p>"
        . ($c['drives'] > 0 ? "<p class='quiet'>{$c['drives']} " . ($c['drives'] === 1 ? 'shift' : 'shifts') . ', the best of them ' . money_formatter($c['best']) . ($c['ways'] > 0 ? '. You found the quick way ' . round(100 * $c['rights'] / $c['ways']) . '% of the time' : '') . '.</p>' : '') . '</div>'
        . play_form('taxi.php?do=keys', 'taxi', "<button class='ghost'" . ($shifts < 1 || (int)$ir['energy'] < $cost ? ' disabled' : '') . '>' . ($shifts < 1 ? 'No more today' : 'Take the keys') . "<small>{$cost} energy</small></button>", ['do' => 'keys', 'seq' => $c['seq']], '', $token) . '</section>' . cab_notes();
    $met = array_filter($known, fn (array $k, string $w): bool => $k['rides'] > 0 && isset(cab_drivers()[$w]) && !in_array($w, $rank, true), ARRAY_FILTER_USE_BOTH);
    if ($met) {
        echo "<details class='cab-book'><summary>Drivers you know who are not here</summary><ul>";
        foreach ($met as $w => $k) {
            $d = cab_drivers()[$w];
            echo '<li><b>' . e($d['name']) . '</b>, ' . lcfirst(cab_terms($k)) . '. ' . ($k['part'] >= count($d['parts']) ? 'You know how it ended.' : "Story: {$k['part']} of " . count($d['parts']) . '.') . ' Works ' . cab_and(array_map(fn (string $x): string => ['dawn' => 'early mornings', 'day' => 'days', 'dusk' => 'evenings', 'night' => 'nights'][$x], $d['hours'])) . '.</li>';
        }
        echo '</ul></details>';
    }
}
echo '</div>';
$h->endpage();
