<?php
declare(strict_types=1);
/**
 * Travel: the chart, every way out of town and every stop on the line; or the journey under way.
 * The rules are in engine/mods/Travel.php, the drawings in engine/mods/TravelView.php.
 */
global $db, $ir, $userid, $h, $MCC_ISLE;
require_once('globals.php');
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['go', 'decide'], 'go', $_POST);
    if (!verify_csrf_code('travel', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'decide') {
        $why = travel_decide($userid, in_str('choice', 10, '', $_POST));
        $said = $why === null ? '' : play_outcome('lose', 'Nothing done', e($why));
    } else {
        $why = travel_start($userid, in_int('to', -1, $_POST), null, in_choice('way', ['own', ...array_keys(MCC_TRAVEL_WAYS)], '', $_POST));
        $said = $why === null ? '' : play_outcome('lose', 'You are not going anywhere', e($why));
    }
}
$clock = fn (int $s): string => intdiv($s, 60) . ':' . str_pad((string)($s % 60), 2, '0', STR_PAD_LEFT);
$me = travel_me($userid);
$cities = travel_cities();
$trip = travel_of($userid);
$token = request_csrf_code('travel');
if ($trip !== null) {
    $from = $trip['origin'] >= 0 ? $trip['origin'] : $me['location'];
    $trip['origin'] = $from;
    $way = $trip['way'] !== '' ? $trip['way'] : ($me['vehicle'] ?? 'rail');      // a journey begun before ways were counted
    $trip['way'] = $way;
    $gone = (int)round(max(0, min(1, 1 - $trip['left'] / max(1, $trip['arrives'] - $trip['left_at']))) * 100);
    $sky = $way === 'boat' || $way === 'seat' || $way === 'charter' || vehicle_flies($way);
    $names = [travel_name($from, $me['isle']), travel_name($trip['dest'], $me['isle'])];
    echo $said . "<section class='journey' data-next='" . ($trip['dest'] === MCC_TRAVEL_ISLAND ? 'island.php' : 'monorail.php') . "' style='--gone:{$gone}%;--left:{$trip['left']}s'>
    <h3>On your way to " . e($names[1]) . '</h3>'
    . ($sky ? travel_crossing($trip, $cities, $me) : "<div class='crossing' aria-hidden='true'>
      <div class='end' style=\"background-image:url('" . art_city_url($from) . "')\"></div>
      <div class='end' style=\"background-image:url('" . art_city_url($trip['dest']) . "')\"></div>
      <div class='rail" . ($way === 'rail' ? '' : ' road') . "'><svg class='ride' viewBox='0 0 160 40' width='160' height='40'>" . vehicle_side($way === 'rail' ? null : $way) . '</svg></div>
    </div>')
    . "<div class='ends'><span>From<b>" . e($names[0]) . "</b></span><span class='eta'>Arriving in<time data-left='{$trip['left']}' data-reload>" . $clock($trip['left']) . '</time>at ' . date('H:i:s', $trip['arrives']) . '</span><span>To<b>' . e($names[1]) . '</b></span></div>';
    if ($trip['event'] !== '' && $trip['choice'] === '') {
        $pick = fn (string $choice, string $label, string $what, bool $can = true): string => '<li>' . play_form('monorail.php', 'travel', "<button class='ghost'" . ($can ? '' : ' disabled') . ">{$label}</button>", ['do' => 'decide', 'choice' => $choice], '', $token) . "<p>{$what}</p></li>";
        if ($trip['event'] === 'customs') {
            $bribe = customs_bribe($me['hot_paid']);
            echo "<div class='call'><h4>Customs want a word</h4><p>&ldquo;Anything to declare?&rdquo; You have {$me['hot']} " . ($me['hot'] === 1 ? 'crate' : 'crates') . " of contraband. As things stand there is a <b>{$trip['chance']}% chance</b> they search you when you arrive. If they do, they keep it and fine you up to " . money_formatter(intdiv($me['hot_paid'] * MCC_CUSTOMS_FINE, 100)) . ".</p><ul>"
                . $pick('talk', 'Talk your way past', "Costs nothing. The chance stays at {$trip['chance']}%.")
                . $pick('bribe', 'Pay ' . money_formatter($bribe), 'The chance falls to ' . max(1, intdiv($trip['chance'], 3)) . '%.', $me['money'] >= $bribe)
                . $pick('dump', 'Lose it over the side', 'The contraband is gone, and so is the risk.') . '</ul><p class="quiet">Say nothing and it is the same as talking.</p></div>';
        } else {
            $fee = travel_climb_price($trip);
            $save = $clock((int)round($trip['left'] * 0.2));
            echo "<div class='call'><h4>Weather ahead</h4><p>" . ($way === 'boat' ? 'The swell is getting up between you and the shore.' : 'There is a black wall of it across the route.') . '</p><ul>'
                . $pick('hold', 'Sit it out', 'You arrive when you said you would.')
                . $pick('climb', ($way === 'boat' ? 'Open her up, ' : 'Climb over it, ') . money_formatter($fee), "Extra fuel. You arrive about {$save} sooner.", $me['money'] >= $fee)
                . $pick('through', 'Go through', 'Three times in five it saves ' . $clock((int)round($trip['left'] * 0.4)) . '. The other two it costs as much, and a tenth of your health.') . '</ul></div>';
        }
    } elseif ($trip['note'] !== '') {
        echo "<p class='radio' role='status'>" . ui_icon('megaphone', 18) . '<span>' . e($trip['note']) . '</span></p>';
    }
    echo trade_hold(trade_cargo($userid), trade_room($me)) . "<blockquote class='talk' data-talk='" . e((string)json_encode(array_map(fn (string $t): string => html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $lines = travel_talk($userid, $trip)))) . "'><p aria-live='polite'>{$lines[0]}</p><button type='button' class='ghost' hidden>What else?</button></blockquote>";
    echo "<p>Nobody can touch you on the way, and the city waits until you get there. You can still <a href='trade.php?v=plan'>plan a run</a>, or read your <a href='mailbox.php'>mail</a>, your <a href='events.php'>events</a> and the <a href='forums.php'>forums</a>.</p>
    " . rush_button('travel', 0, $trip['left']) . "<a class='btn ghost' href='monorail.php'>Check again</a></section>";
    $h->endpage();
    exit;
}
$here = $me['location'];
$open = array_filter($cities, fn ($c, $id) => $c['level'] <= $me['level'] && ($me['there'] || $id !== $here), ARRAY_FILTER_USE_BOTH);
$last = travel_landed($userid);
$to = in_int('to', -1, $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET);
if (!isset($open[$to]) && !($to === MCC_TRAVEL_ISLAND && $me['isle'] !== null && !$me['there'])) {
    $back = (int)($last['origin'] ?? -1);                                     // where they came from is the likeliest way out
    $to = $me['there'] && isset($open[$here]) ? $here : (isset($open[$back]) ? $back : (array_key_first($open) ?? ($me['isle'] !== null && !$me['there'] ? MCC_TRAVEL_ISLAND : null)));
}
$stuck = (int)$ir['jail'] > 0 ? 'jail' : ((int)$ir['hospital'] > 0 ? 'hospital' : '');
if ($last !== null && $said === '' && (int)$last['landed'] > time() - 90 && (int)$last['city'] === ($me['there'] ? MCC_TRAVEL_ISLAND : $here)) {
    $said = play_outcome((int)$last['bad'] > 0 ? 'lose' : 'info', 'You are in ' . e(travel_name((int)$last['city'], $me['isle'])),
        trim(e($last['news']) . ((int)$last['city'] === MCC_TRAVEL_ISLAND ? " <a href='island.php'>Go ashore</a>" : ($me['crates'] > 0 ? " You are carrying {$me['crates']} " . ($me['crates'] === 1 ? 'crate' : 'crates') . ". <a href='trade.php'>Trading post</a>" : '') . " <a href='landmark.php'>" . landmark_of($here)['name'] . '</a>')))
        . ((int)$last['city'] === MCC_TRAVEL_ISLAND ? '' : echoes("train:{$here}", (int)$userid));
}
echo "{$said}<h3>Departures</h3><p class='lede'>" . ($me['there']
    ? 'You are on ' . e($me['isle']['name']) . ". The launch runs back to " . e(city_name($here)) . " in <time data-left='{$MCC_ISLE['left']}' data-reload>" . $clock($MCC_ISLE['left']) . '</time>, or leave when you like.'
    : 'Five minutes to anywhere by rail. The longer the hop, the longer a plane takes.') . " <a href='vehicles.php'>" . ($me['vehicle'] === null ? 'Buy something of your own' : 'Your ' . strtolower(e(MCC_VEHICLES[$me['vehicle']]['name']))) . '</a></p>';
$fare = MCC_TRAVEL_FARE;
if ($stuck !== '') {
    echo "<p><b>You cannot travel from {$stuck}.</b></p>";
} elseif ($me['vehicle'] === null && !$me['there'] && $me['money'] < $fare) {
    echo '<p><b>You are ' . money_formatter($fare - $me['money']) . ' short of a ticket.</b></p>';
}
echo travel_chart($cities, $me, $here, $to);
if ($to !== null) {
    $isle = $to === MCC_TRAVEL_ISLAND || $me['there'];
    $miles = travel_miles($me['place'], $to === MCC_TRAVEL_ISLAND ? $me['isle']['place'] : $cities[$to]['place']);
    $ways = $isle ? ['own', 'charter', 'boat'] : ['own', 'rail', 'seat', 'charter'];
    if ($me['vehicle'] === null) {
        array_shift($ways);
    }
    echo "<section class='go' id='go'><h4>To " . e(travel_name($to, $me['isle'])) . '</h4><p>' . number_format($miles) . ' miles. ' . ($me['crates'] > 0 ? "You have {$me['crates']} " . ($me['crates'] === 1 ? 'crate' : 'crates') . ' with you' . ($me['hot'] > 0 ? ", {$me['hot']} of them contraband" : '') . '.' : 'You are travelling light.') . '</p>' . ($to !== MCC_TRAVEL_ISLAND ? '<p>' . landmark_line($to) . '</p>' : '') . "<ul class='ways'>";
    $usual = travel_usual($me, $miles, $isle, $to);
    foreach ($ways as $way) {
        $q = travel_quote($me, $way, $miles, $isle, $to);
        $risk = $to !== MCC_TRAVEL_ISLAND && $me['hot'] > 0 ? customs_chance($me['hot'], $q['way'], $me['fitted'], $me['there'] ? MCC_ISLAND_GUARDS[$me['isle']['guards']] : 0) : 0;
        echo "<li" . ($q['why'] !== null ? " class='off'" : '') . '><b>' . ($way === 'own' ? 'Your ' . strtolower(e($q['name'])) : e($q['name'])) . '</b><span>' . travel_clock($q['seconds']) . '</span><span>' . ($q['cost'] > 0 ? money_formatter($q['cost']) : 'Free') . "</span><small>Takes {$q['room']} crates." . ($risk > 0 ? " {$risk}% chance of a search." : '')
            . ($q['why'] !== null ? ' <em>' . e($q['why']) . '</em>' : '') . '</small>'
            . play_form('monorail.php', 'travel', "<button class='" . ($way === $usual ? '' : 'ghost') . "'" . ($q['why'] !== null || $stuck !== '' ? ' disabled' : '') . ">Leave<span class='vh'> by " . e(strtolower($q['name'])) . '</span></button>', ['to' => $to, 'way' => $way], '', $token) . '</li>';
    }
    echo '</ul></section>';
}
// the line wanders: each stop has its own place across the track, and the track joins them up
$marks = landmark_mine($userid);                                                // what they have waiting at the landmarks along it
$today = today_lines($userid, $me['level']);                                    // what is on in each city: engine/mods/CityToday.php
echo "<h4>Every stop</h4><ol class='line'>";
$ids = array_keys($cities);
$x = array_map(fn ($id) => art_random($id * 41 + 3)(0, 1) === 1 ? 46 : 18, $ids);
foreach ($ids as $i => $id) {
    $c = $cities[$id];
    $mid = $x[$i];
    $up = $i > 0 ? intdiv($x[$i - 1] + $mid, 2) : $mid;
    $down = $i < count($ids) - 1 ? intdiv($x[$i + 1] + $mid, 2) : $mid;
    $path = ($i > 0 ? "M{$up} 0L{$mid} 22" : "M{$mid} 50") . ($i < count($ids) - 1 ? "V78L{$down} 100" : 'V50');
    $far = $c['level'] > $me['level'];
    $at_home = $id === $here && !$me['there'];
    if ($at_home) {
        $go = "<b class='you-are'>You are here</b><a class='btn ghost' href='explore.php'>Look around</a>";
    } elseif ($far) {
        $go = "<span class='locked'>" . ui_icon('lock', 18) . "Level too low</span><small>Opens at level {$c['level']}</small>";
    } else {
        $miles = travel_miles($me['place'], $c['place']);
        $q = travel_quote($me, travel_usual($me, $miles, $me['there'], $id), $miles, $me['there'], $id);
        $mins = $q['seconds'] < 90 ? "{$q['seconds']} sec" : round($q['seconds'] / 60) . ' min';
        $go = play_form('monorail.php', 'travel', '<button' . ($q['why'] !== null || $stuck !== '' ? ' disabled' : '') . ">Go<span class='vh'> to " . e($c['name']) . '</span></button>', ['to' => $id], '', $token) . '<small>' . ($q['cost'] > 0 ? money_formatter($q['cost']) . ', ' : '') . "{$mins}</small>";
    }
    echo "<li class='" . ($at_home ? 'here' : ($far ? 'far' : '')) . "'><div class='track' style='--x:{$mid}px'><svg viewBox='0 0 64 100' preserveAspectRatio='none' aria-hidden='true'><path d='{$path}'/></svg><i></i></div>
    <div class='stop-art' style=\"background-image:url('" . art_city_url($id) . "')\"></div>
    <div class='stop-what'><h4>" . e($c['name']) . '</h4>' . weather_word($id) . '<p>' . e($c['desc']) . "</p><p class='stop-mark'>" . landmark_line($id) . (isset($marks[$id]) && ($w = landmark_waiting($id, $marks[$id])) !== '' ? " <em>{$w}.</em>" : '') . '</p><small>' . ($c['people'] > 0 || $c['folk'] < 1 ? resident_count_word($c['people'], 'player') : '') . ($c['folk'] > 0 ? ($c['people'] > 0 ? ' and ' : '') . resident_count_word($c['folk'], 'resident') : '') . " there. Level {$c['level']} and up.</small></div>" . ($far || empty($today[$id]) ? '' : "<ul class='on-today' aria-label='On today'><li>" . implode('</li><li>', array_column($today[$id], 't')) . '</li></ul>') . "
    <div class='stop-go'>{$go}</div></li>";
}
echo '</ol>';
$h->endpage();
