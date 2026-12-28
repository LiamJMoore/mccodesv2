<?php
declare(strict_types=1);
/**
 * LMCodes: City Hall. The election for next week's Don, the office as it is run now, and the city's fund.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$here = (int)$ir['location'];
$cities = hall_state();
$city = in_int('city', $here, $_GET);
if (!isset($cities[$city])) {
    $city = $here;
}
if (!isset($cities[$city])) {
    page_stop('No City Hall here', 'You are somewhere the map does not show.', 'hall');
}
$said = '';
if (isset($_POST['verf'])) {
    $do = in_choice('do', ['vote', 'stand', 'give', 'build', 'decree', 'tax', 'recall', 'say', 'gate', 'project', 'bent', 'put', 'ask'], '', $_POST);
    if (!verify_csrf_code('cityhall', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif (in_array($do, ['vote', 'stand'], true) && !in_array(in_str('ballot', 12, '', $_POST), ['', hall_ahead($here)], true)) {       // the page is from before an election was called, or from before it was over
        $said = play_outcome('info', 'That was the other election', 'One has been called or counted since you opened this page. Nothing has been taken from you. This is the one that is on now.');
    } elseif ($do === 'vote') {
        $folk = in_str('folk', 12, '', $_POST);
        $why = $folk !== '' ? hall_vote_folk($userid, $folk) : hall_vote($userid, in_int('for', 0, $_POST));
        $said = $why === null ? play_outcome('win', 'Your vote is in the box', (hall_snap($here) !== null ? 'One election, one vote.' : 'One vote, one week.') . ' Now you can see the count.') : play_outcome('info', 'No vote cast', $why);
    } elseif ($do === 'stand') {
        $policy = in_str('policy', 12, '', $_POST);
        $why = hall_stand($userid, in_str('pledge', MCC_HALL_PLEDGE_LENGTH, '', $_POST), $policy);
        $said = $why === null ? play_outcome('win', 'Your poster is up', 'You promised ' . e(MCC_HALL_POLICIES[$policy]['name']) . '. ' . (($on = hall_snap($here)) !== null ? 'The count is at ' . date('H:i', $on['ends']) . '.' : 'The count is on Monday.'), ['money' => -MCC_HALL_DEPOSIT]) : play_outcome('info', 'No poster', $why);
    } elseif ($do === 'give') {
        $amount = str_starts_with(in_str('amount', 20, '', $_POST), '-') ? 0 : in_int('amount', 0, $_POST);     // in_int() would read -500 as 500
        $why = hall_give($userid, $city, $amount);
        $said = $why === null ? play_outcome('win', 'In the city fund', 'The clerk writes your name in the book.', ['money' => -$amount]) : play_outcome('info', 'Nothing given', $why);
    } elseif ($do === 'build') {
        $work = in_str('work', 12, '', $_POST);
        $why = hall_build($userid, $city, $work);
        $said = $why === null ? play_outcome('win', e(MCC_HALL_WORKS[$work]['name']) . ': signed and paid for', $work === 'feast' ? 'Everyone in the city eats tonight.' : 'It serves everyone in the city for ' . MCC_HALL_WORKS[$work]['hours'] . ' hours.') : play_outcome('info', 'Not signed', $why);
    } elseif ($do === 'decree') {
        $policy = in_str('policy', 12, '', $_POST);
        $why = hall_decree($userid, $city, $policy);
        $said = $why === null ? play_outcome('lose', 'You went back on your word', 'The city now runs ' . e(MCC_HALL_POLICIES[$policy]['name']) . '. People will remember.') : play_outcome('info', 'No change', $why);
    } elseif ($do === 'tax') {
        $tax = in_int('tax', 99, $_POST);
        $why = hall_set_tax($userid, $city, $tax);
        $said = $why === null ? play_outcome('info', "The cut is {$tax}%", 'It applies to every crime in the city from now on.') : play_outcome('info', 'No change', $why);
    } elseif ($do === 'recall') {
        $r = hall_recall($userid, $city);
        $said = $r['why'] !== null ? play_outcome('info', 'Not signed', $r['why']) : ($r['out'] ? play_outcome('jackpot', 'The Don is out', 'Yours was the last name needed. The caretaker has the keys.') : play_outcome('win', 'You signed', 'Your name is on the paper.'));
    } elseif ($do === 'say') {
        $why = dons_say($userid, $city, in_str('party', 12, '', $_POST), in_str('stance', 12, '', $_POST));
        $said = $why === null ? play_outcome('win', 'The others have been told', 'You can say something else tomorrow.') : play_outcome('info', 'Nothing said', $why);
    } elseif ($do === 'project') {
        $kind = in_str('kind', 12, '', $_POST);
        $why = city_project_sign($userid, $city, $kind);
        $p = MCC_CITY_PROJECTS[$kind] ?? null;
        $said = $why === null ? play_outcome('jackpot', e($p['name']) . ': signed and paid for', $p['build'] > 0 ? 'The first carts are there already. It opens in ' . city_span($p['build'] * 3600) . '.' : 'It is going from door to door now.') : play_outcome('info', 'Not signed', $why);
    } elseif ($do === 'bent') {
        $why = city_bent_take($userid, $city, in_str('size', 12, '', $_POST));
        $said = $why === null ? play_outcome('win', 'It fits under a coat', 'It is in your pocket. Nobody has counted it yet.') : play_outcome('info', 'Not today', $why);
    } elseif ($do === 'put') {
        $amount = str_starts_with(in_str('amount', 20, '', $_POST), '-') ? 0 : in_int('amount', 0, $_POST);
        $why = city_put($userid, $city, $amount);
        $said = $why === null ? play_outcome('win', 'In the city fund', money_formatter($amount) . ' of your own. The clerk stood up to write it down.') : play_outcome('info', 'Nothing put in', $why);
    } elseif ($do === 'ask') {
        $amount = str_starts_with(in_str('amount', 20, '', $_POST), '-') ? 0 : in_int('amount', 0, $_POST);
        $why = city_ask($userid, in_str('for', 8, '', $_POST), $amount, in_str('line', 160, '', $_POST));
        $said = $why === null ? play_outcome('win', 'It is under his door', 'He answers when he answers.') : play_outcome('info', 'Not sent', $why);
    } elseif ($do === 'gate') {
        $says = in_choice('says', ['in', 'half', 'shut'], '', $_POST);
        $why = string_gate_player($userid, $city, $says);
        $said = $why === null ? play_outcome('info', ['in' => 'The gates are open', 'half' => 'There is a list', 'shut' => 'The gates are shut'][$says], 'The gatekeeper has been told. It costs you nothing, and nobody holds it against you.') : play_outcome('info', 'No change at the gate', $why);
    }
    $cities = hall_state(true);
}

$c = $cities[$city];
$t = $c['term'];
$now = time();
$snap = hall_snap($city, $now);                                             // an election called for today comes before next week's, which waits
$next = $snap['key'] ?? hall_next_week($now);
$is_don = $c['don'] === $userid;
$tk = request_csrf_code('cityhall');
$to = 'cityhall.php?city=' . $city;
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form($to, 'cityhall', $inner, ['do' => $do] + $more, $class, $tk);
$new = hall_is_new($next);                                                  // an election begun before the city's own could stand is finished as it began
$race = $new ? hall_race($city, $userid) : null;
$ballot = $new ? $race['posters'] : hall_ballot($city, $next);
$cast = $new ? $race['voters'] : array_sum(array_map(intval(...), array_column($ballot, 'votes')));
// their vote, whether they are standing, and the paper against the Don
$my = $db->row('SELECT `v`.`city`, `v`.`candidate`, `c`.`city` AS `stands`, (SELECT COUNT(*) FROM `v4_hall_recall` WHERE `week` = `x`.`now` AND `city` = `x`.`here`) AS `signed`, (SELECT COUNT(*) FROM `v4_hall_recall` WHERE `week` = `x`.`now` AND `city` = `x`.`here` AND `voter` = `x`.`me`) AS `i_signed`
    FROM (SELECT ? AS `me`, ? AS `next`, ? AS `now`, ? AS `here`) AS `x` LEFT JOIN `v4_hall_votes` AS `v` ON `v`.`week` = `x`.`next` AND `v`.`voter` = `x`.`me` LEFT JOIN `v4_hall_candidates` AS `c` ON `c`.`week` = `x`.`next` AND `c`.`userid` = `x`.`me`', [$userid, $next, turf_week($now), $city]);
$my_vote = $my['city'] === null ? null : $my;
$my_poster = $my['stands'];
$counted = $my_vote !== null && (int)$my_vote['city'] === $city;           // the count is for those who voted here
$bar = hall_vote_bar($ir);
$can_vote = $city === $here && $my_vote === null && $bar === null;
$open = hall_posters_open($now, $city);
$left = $snap !== null ? $snap['ends'] - $now : turf_week_left($now);

echo "<h3>City Hall</h3>{$said}<nav class='tabs' aria-label='Cities'>";
foreach ($cities as $id => $x) {
    echo "<a href='cityhall.php?city={$id}'" . ($id === $city ? " class='on' aria-current='page'" : '') . '>' . e($x['name']) . ($id === $here ? ' <small>(you are here)</small>' : '') . '</a>';
}
echo "</nav><figure class='hall-front'>" . hall_building($city, $c['don'], $cast, in_array('lamps', $c['works'], true), null, $c['soul']) . "</figure><p class='quiet'>What the city is building to last: <a href='works.php?city={$city}'>great works</a>. How it gets on with the others: <a href='nations.php?city={$city}'>foreign affairs</a>.</p>";

// ---- who runs it
$policy = hall_policy($c['own_policy']);                                   // the one players go by
$changed = $c['don'] > 0 && $t['policy'] !== $t['promise'];                  // once is all a week allows
$broke = $changed && $c['own_policy'] !== $t['promise'];                  // what they were told to change is said below, and not held against them
echo "<section class='office'><div class='who-runs'>" . ($c['don'] > 0 ? art_face_img($c['don'], 72) : ($c['soul'] !== '' ? souls_face($c['soul'], 72) : "<span class='no-don'>" . ui_icon('key', 34) . '</span>'))
    . '<div><p>' . ($c['runs'] !== '' ? 'Don of ' . e($c['name']) : e($c['name']) . ' this week') . '</p><h4>' . ($c['don'] > 0 ? "<a href='viewuser.php?u={$c['don']}'>" . e($c['don_name']) . '</a>' : ($c['soul'] !== '' ? e($c['runs']) : 'The caretaker')) . '</h4><p>'
    . ($c['soul'] !== '' ? "<span class='own'>" . e(hall_folk($c['soul'])['trade']) . '</span>' : '')
    . ($c['runs'] !== '' ? ((int)$t['outof'] > 0 ? (int)$t['score'] . ' of ' . (int)$t['outof'] . ' at the count' : ((int)$t['votes'] + (int)$t['turnout'] > 0 ? (int)$t['votes'] . ' of ' . (int)$t['turnout'] . ' votes' : 'Not one vote was counted.')) : ((int)($t['ousted'] ?? 0) > 0 ? 'The Don was thrown out.' : 'Nobody was elected.')) . "</p></div></div>
<div class='runs'><h4>" . e($policy['name']) . '</h4><p>' . e($policy['line']) . '</p>' . hall_effects_html($policy['does'])
    . ($broke ? "<p class='broke'>" . ui_icon('alert', 16) . ' The poster promised ' . e(hall_policy((string)$t['promise'])['name']) . '.</p>' : '')
    . ($c['policy'] !== $c['own_policy'] ? '<p>For residents it is ' . e(hall_policy($c['policy'])['name']) . ' now. Nobody will say why.</p>' : '') . "</div>
<div class='cut'><b>{$c['own']}%</b><p>" . ($c['own'] > 0 ? "off crime pay here. The city fund gets it." : 'No cut of street crime.') . ($c['tax'] > $c['own'] ? " Residents are asked for {$c['tax']}%, and nobody will say why." : '') . '</p></div></section>';

// ---- the Don's desk
if ($is_don) {
    $opts = '';
    foreach (MCC_HALL_POLICIES as $k => $p) {
        $opts .= $k === $c['policy'] ? '' : "<option value='{$k}'>" . e($p['name']) . '</option>';
    }
    $cuts = '';
    for ($i = 0; $i <= MCC_HALL_TAX_MAX; $i++) {
        $cuts .= "<option value='{$i}'" . ($i === $c['tax'] ? ' selected' : '') . ">{$i}%</option>";
    }
    $wait = (int)$t['tax_at'] + MCC_HALL_TAX_WAIT - $now;
    echo "<section class='desk'><h4>Your desk</h4><div>" . $form('tax', "<label for='cut'>The cut of street crime</label><span class='row'><select id='cut' name='tax'>{$cuts}</select><button class='ghost'" . ($wait > 0 ? ' disabled' : '') . '>Set it</button></span><small>'
        . ($wait > 0 ? 'You can change it again in ' . max(1, (int)ceil($wait / 3600)) . ' h.' : 'Once a day. It feeds the fund, up to ' . money_formatter(MCC_HALL_TAX_WEEK_CAP) . ' a week, and nobody will thank you.') . '</small>')
        . ($changed ? "<div><b>The policy</b><small>You have changed it once. That is all a week allows.</small></div>"
            : $form('decree', "<label for='decree'>Change the policy</label><span class='row'><select id='decree' name='policy'>{$opts}</select><button class='ghost'>Break your word</button></span><small>Once, and it goes on your record.</small>"))
        . "</div><p class='quiet'>Public works are further down: only you can sign for them. Finish the week with at least one built and the city gives you " . MCC_HALL_STIPEND . ' gold.</p></section>';
}

// ---- a city is under water, and its people are at the gate (engine/mods/StringsFlood.php)
$gate = $is_don ? string_gate_for($userid, $city) : null;
if ($gate !== null) {
    $g = $gate['gate'];
    $n = $g['let'] + $g['smuggled'] + $g['climbed'];
    $from = e(city_name($gate['from']));
    $does = "<div class='row'>";
    foreach (['in' => ['Let them in', 'open'], 'half' => ['A fair share', 'quota'], 'shut' => ['Shut the gate', 'shut']] as $k => [$word, $is]) {
        $does .= "<button name='says' value='{$k}' class='" . ($g['answer'] === $is ? '' : 'ghost') . "'" . ($g['answer'] === $is ? " aria-pressed='true'" : '') . ">{$word}</button>";
    }
    echo "<section class='desk'><h4>People from {$from} are at the gate</h4><p>There is water in their streets. " . ($n === 0 ? 'None are in yet' : number_format($n) . ($n === 1 ? ' is in' : ' are in')) . ', and there is room for ' . number_format($g['cap']) . '. ' . ($g['player'] === 2 ? 'The gate does what you told it to.' : 'You have said nothing, so the clerks are letting in a fair share.') . '</p>'
        . $form('gate', $does . '</div><small>They are residents, and come to live here for a while. Whatever you say costs you nothing. You can change it once an hour.</small>') . '</section>';
}

// ---- what the city builds with millions (engine/mods/CityProjects.php)
echo city_projects_html($c, $city, $is_don, $form, $userid, (int)$ir['user_level'] === 2, $now);
if (cast_is($userid)) {
    echo "<section class='projects'>" . city_asks_html($ir, $city, $is_don, $form, $now) . '</section>';
}

// ---- the government of all the cities
$say = '';
if ($is_don) {
    $parties = "<option value=''>No party</option>";
    foreach (hall_parties() as $k => $p) {
        $parties .= "<option value='{$k}'" . ($k === $t['party'] ? ' selected' : '') . '>' . e($p['name']) . '</option>';
    }
    $stances = '';
    foreach (MCC_DONS_STANCES as $k => $line) {
        $stances .= "<option value='{$k}'" . ($k === $t['stance'] ? ' selected' : '') . '>' . e($line) . '</option>';
    }
    $wait = (int)$t['stance_at'] + MCC_DONS_SAY_WAIT - $now;
    $say = "<div class='desk'>" . $form('say', "<div><span><label for='party'>You sit with</label><select id='party' name='party'>{$parties}</select></span><span><label for='stance'>And you will</label><select id='stance' name='stance'>{$stances}</select></span></div><button class='ghost'" . ($wait > 0 ? ' disabled' : '') . '>Tell the others</button><small>'
        . ($wait > 0 ? 'You can say something else in ' . max(1, (int)ceil($wait / 3600)) . ' h.' : 'Once a day. If the government hangs on your chair and you get up, it falls.') . '</small>') . '</div>';
}
echo hall_government_html(hall_government(), $city, $say);

// ---- the election
$clock = [intdiv($left, 86400) => 'days', intdiv($left % 86400, 3600) . ' ' => 'hours', intdiv($left % 3600, 60) . '  ' => 'min', $left % 60 . '   ' => 'sec'];
echo "<section class='race'><header><div><h4>" . ($snap !== null ? "Today's election" : "Next week's Don") . '</h4><p>' . ($ballot ? $cast . ($cast === 1 ? ' vote' : ' votes') . ' in the box' . ($new ? ', ' . count(array_filter($race['crowds'], fn (array $x): bool => $x['size'] > 0 && $x['to'] !== '')) . ' crowds with a mind of their own' : '') . ($new && $race['polls'] > 0 ? ', ' . number_format($race['polls']) . ' residents who have made up theirs' : '') . ', ' . count($ballot) . (count($ballot) === 1 ? ' name' : ' names') . ' on the wall.' : 'Nobody is standing yet.')
    . ' ' . ($snap !== null ? ($open ? 'New posters until ' . date('H:i', $snap['posters']) . '.' : 'No more posters: last call to vote.') . ' Whoever wins is Don until Monday. Next week&rsquo;s election goes on when this one is over.'
        : ($open ? 'New posters until Saturday midnight.' : 'No new posters today: last call to vote.')) . "</p></div><div class='count' role='timer' aria-label='Time until the count' data-count='{$left}'>";
foreach ($clock as $n => $word) {
    echo '<span><b>' . str_pad(trim((string)$n), 2, '0', STR_PAD_LEFT) . "</b><small>{$word}</small></span>";
}
echo '</div></header>';
if ($counted) {
    echo "<p class='state'>" . ui_icon('check', 18) . ' You have voted. This is the count as it stands.</p>';
} elseif ($my_vote !== null) {
    echo "<p class='state'>" . ui_icon('lock', 18) . ' You voted in ' . e($cities[(int)$my_vote['city']]['name'] ?? 'another city') . ' this week, so the count here is closed to you.</p>';
} elseif ($bar !== null) {
    echo "<p class='state'>" . ui_icon('lock', 18) . " {$bar}</p>";
} elseif ($city !== $here) {
    echo "<p class='state'>" . ui_icon('map', 18) . " You can only vote in the city you are in. <a href='monorail.php'>Travel</a></p>";
} elseif ($ballot) {
    echo "<p class='state'>" . ui_icon('lock', 18) . ' One vote a week, and this is the city you are in. You see the count once you have voted.</p>';
}
if ($new) {
    echo hall_crowds_html($race, $userid, $city === $here, $open);
}
echo "<div class='wall'" . ($counted ? ' data-tally' : '') . '>';
$most = $ballot ? max(1, max(array_map(intval(...), array_column($ballot, $new ? 'score' : 'votes')))) : 1;
$sum = max(1, $new ? $race['total'] : $cast);
$been = $new ? hall_folk_past($city, array_column($ballot, 'soul')) : [];
if ($new && !$counted) {                                                    // the order would give the count away
    uasort($ballot, fn (array $a, array $b): int => [$a['soul'] !== '', $a['resident'], (int)$a['at'], $a['key']] <=> [$b['soul'] !== '', $b['resident'], (int)$b['at'], $b['key']]);
}
foreach ($ballot as $p) {
    $id = (int)$p['userid'];
    $soul = $p['soul'] ?? '';
    $v = (int)$p[$new ? 'score' : 'votes'];
    $mine = $counted && (int)$my_vote['candidate'] === ($soul !== '' ? -hall_folk($soul)['n'] : $id);
    $def = hall_policy((string)$p['policy']);
    echo "<article class='poster" . ($soul !== '' ? ' folk' : '') . "'>" . ($soul !== '' ? souls_face($soul, 132) . '<h5>' . e($p['username']) . "</h5><p class='own'>" . e(hall_folk($soul)['trade']) . '. One of the city&rsquo;s own, not a player.</p>'
        : art_face_img($id, 132, 'mug') . "<h5><a href='viewuser.php?u={$id}'>" . str_replace('_', '_<wbr>', e($p['username'])) . '</a></h5>' . (($p['party'] ?? '') !== '' ? "<p class='own'>" . e(hall_party((string)$p['party'])['name']) . '</p>' : '')
            . (cast_named($p['username']) ? "<p class='own'>Played by an AI. Steps aside when a player stands.</p>" : ''))
        . '<blockquote>' . e($p['pledge']) . '</blockquote>' . ($soul !== '' ? "<p class='past'>" . e(hall_folk($soul)['past']) . ($been[$soul] ?? '') . '</p>' : '') . "<div class='promise'><b>" . e($def['name']) . '</b>' . hall_effects_html($def['does']) . '</div>';
    if ($counted) {
        echo "<div class='tally'><span class='ink' style='--v:" . round($v / $most * 100) . "%'></span><b>{$v}</b> " . ($new ? 'at the count, ' : ($v === 1 ? 'vote, ' : 'votes, ')) . round($v / $sum * 100) . '%' . ($new ? '<small>' . ucfirst(hall_backers($p['votes'], count($p['crowds']), $p['polled'])) . '</small>' : '') . '</div>';
    } elseif ($can_vote) {
        echo $form('vote', '<button>Vote for ' . e($soul !== '' ? hall_folk($soul)['short'] : $p['username']) . '</button>', ['ballot' => $next] + ($soul !== '' ? ['folk' => $soul] : ['for' => $id]));
    }
    echo ($mine ? "<span class='stamp'>Your vote</span>" : '') . '</article>';
}
if ($my_poster === null && $open && $city === $here) {
    $why = (int)$ir['level'] < MCC_HALL_STAND_LEVEL ? 'You need to be level ' . MCC_HALL_STAND_LEVEL . ' to stand.'
        : ((int)$ir['signedup'] > $now - MCC_HALL_STAND_DAYS * 86400 ? 'You can stand ' . MCC_HALL_STAND_DAYS . ' days after signing up.' : '');
    $opts = '';
    foreach (MCC_HALL_POLICIES as $k => $p) {
        $opts .= "<option value='{$k}'>" . e($p['name']) . '</option>';
    }
    $ai = array_filter(array_column($ballot, 'username'), cast_named(...));
    echo "<div class='poster blank'>" . ($why !== '' ? "<h5>Room for one more</h5><p>{$why}</p>" : '<h5>Your name here</h5>' . $form('stand', "<input type='hidden' name='ballot' value='{$next}' /><label for='pledge'>Your pledge</label><textarea id='pledge' name='pledge' rows='3' maxlength='" . MCC_HALL_PLEDGE_LENGTH . "' required></textarea>
<label for='policy'>The policy you promise</label><select id='policy' name='policy'>{$opts}</select><button>Stand for Don</button><small>" . money_formatter(MCC_HALL_DEPOSIT) . ' deposit. You get it back with ' . MCC_HALL_KEEP_PERCENT . '% of ' . ($new ? 'the count' : 'the votes') . '; otherwise the city keeps it.' . ($ai ? ' If you stand, ' . e(implode(' and ', $ai)) . ' steps aside.' : '') . '</small>')) . '</div>';
} elseif (!$ballot) {
    echo "<p class='quiet'>" . ($open ? 'The wall is bare. A caretaker will run the city next week unless somebody here stands.' : 'Nobody stood. A caretaker runs the city next week.') . '</p>';
}
if ($new && $race['back']) {
    $gone = array_map(fn (string $who): string => e(hall_folk($who)['name']), $race['back']);
    echo "<p class='gone'>" . implode(' and ', $gone) . (count($gone) > 1 ? ' have' : ' has') . ' stepped back' . (count(array_filter(array_column($ballot, 'soul'))) === 1 ? ', now that there is somebody to stand against ' . e(hall_folk(current(array_filter(array_column($ballot, 'soul'))))['short']) . ', and told their people to go the same way.' : ': enough people are standing.') . '</p>';
}
echo "</div><details id='policies' class='policies'><summary>What each policy does</summary><div>";
foreach (MCC_HALL_POLICIES as $p) {
    echo '<section><b>' . e($p['name']) . '</b><p>' . e($p['line']) . '</p>' . hall_effects_html($p['does']) . '</section>';
}
echo '</div><p>A policy works on everyone who is standing in the city, wherever they voted.</p></details>';
if ($new) {
    echo "<details class='policies'><summary>How the count works</summary><p>A player&rsquo;s vote counts " . MCC_HALL_VOTE . '. A crowd counts ' . MCC_HALL_CROWD[0][1] . ' while fewer than ' . MCC_HALL_CROWD[0][0] . ' people have voted here, ' . MCC_HALL_CROWD[1][1] . ' until ' . MCC_HALL_CROWD[1][0] . ' have, and nothing after that.</p>
<p>A crowd goes to whoever has done most for it in this city since ' . ($snap !== null ? 'the election was called' : 'Monday') . ', up to ' . MCC_HALL_FAVOUR_DAY . ' points a day from one player. If nobody has done anything, it stays at home. Whoever wins needs two behind them, voters or crowds, so nobody gets in on their own vote. If the first has not, it is the next who has.</p>
<p>The city&rsquo;s own people stand when players do not. One steps back when a player stands, and the other when three are standing and ' . MCC_HALL_FOLK_BOW . ' people have voted. They take no cut of street crime.</p>
<p>Residents stand by the same rules and vote for their own reasons, but all of them in a city together count ' . MCC_HALL_BLOC . ', as much as one player, shared out as they voted. Where no player stands or votes it is their own affair, and they count ' . MCC_HALL_BLOC_ALONE . '. A tie goes to whoever more players voted for, and then to a player.</p>
<p>One of <a href="thetwelve.php">the Twelve</a>, who are played by an AI, may stand where no player does. They do not vote, and theirs comes down when a player&rsquo;s goes up.</p></details>';
} else {
    echo "<p class='quiet'>From the next election on, two of the city&rsquo;s own people stand as well, and the crowds of the city have a say. This one finishes by the rules it began with.</p>";
}
echo '</section>';

// ---- the fund and what it buys
$until = [];
foreach ($db->all('SELECT `work`, MAX(`until`) AS `until` FROM `v4_hall_works` WHERE `city` = ? AND `until` > ? GROUP BY `work`', [$city, $now]) as $w) {
    $until[$w['work']] = (int)$w['until'];
}
$gifts = $db->all('SELECT `g`.`userid`, `g`.`amount`, `u`.`username` FROM `v4_hall_gifts` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`userid` WHERE `g`.`week` = ? AND `g`.`city` = ? ORDER BY `g`.`amount` DESC, `g`.`userid` LIMIT 5', [turf_week(), $city]);
echo "<section class='purse'><div class='fund'><h4>The city fund</h4><b class='sum'>" . money_formatter($c['fund']) . "</b><p>It buys public works and <a href='#projects'>city projects</a>. No player can take a dollar of it home. A resident might try.</p>"
    . $form('give', "<label for='amount'>Pay in</label><span class='row'><input type='number' id='amount' name='amount' min='" . MCC_HALL_GIFT_MIN . "' inputmode='numeric' placeholder='5000' required /><button class='ghost'>Give</button></span>")
    . "<dl><div><dt>From the cut this week</dt><dd>" . money_formatter((int)$t['taxed']) . '</dd></div><div><dt>Gifts</dt><dd>' . money_formatter((int)$t['gifts']) . '</dd></div><div><dt>Spent</dt><dd>' . money_formatter((int)$t['spent']) . '</dd></div></dl>';
if ($gifts) {
    echo "<h5>In the gift book this week</h5><ol class='givers'>";
    foreach ($gifts as $g) {
        echo '<li>' . art_face_img((int)$g['userid'], 28) . "<a href='viewuser.php?u={$g['userid']}'>" . e($g['username']) . '</a><b>' . money_formatter((int)$g['amount']) . '</b></li>';
    }
    echo '</ol>';
}
echo "</div><div class='works'><h4>Public works</h4><ul>";
foreach (MCC_HALL_WORKS as $k => $w) {
    $on = isset($until[$k]);
    $fx = implode(', ', array_column(hall_effects($w['does']), 1));
    echo "<li" . ($on ? " class='on'" : '') . '><div><b>' . e($w['name']) . '</b><p>' . e($w['line']) . ($fx !== '' ? " <em>{$fx}</em>" : '') . "</p></div><div class='act'>"
        . ($on ? "<span class='tag good'>" . ui_icon('check', 14) . ' ' . max(1, (int)ceil(($until[$k] - $now) / 3600)) . ' h left</span>'
            : ($is_don ? $form('build', "<button class='" . ($c['fund'] >= $w['cost'] ? '' : 'ghost') . "'" . ($c['fund'] >= $w['cost'] && count($until) < MCC_HALL_WORKS_AT_ONCE ? '' : ' disabled') . '>' . money_formatter($w['cost']) . '</button>', ['work' => $k]) : '<span>' . money_formatter($w['cost']) . '</span>')) . '</div></li>';
}
echo '</ul><p class="quiet">' . ($is_don ? 'Three can run at once.' : 'The Don signs for these. Everyone in the city gets the good of them.') . '</p></div></section>';

// ---- no confidence
if ($c['runs'] !== '') {
    $need = hall_recall_need((int)$t['votes']);
    echo "<section class='recall'><div><h4>No confidence</h4><p>{$my['signed']} of {$need} names. " . "It takes one more name than voted for them, and at least " . MCC_HALL_RECALL_MIN . '. Then the caretaker has the office until Monday.</p>'
        . "<span class='bar' role='img' aria-label='{$my['signed']} of {$need} names'><i style='--v:" . min(100, round((int)$my['signed'] / $need * 100)) . "%'></i></span></div>"
        . ((int)$my['i_signed'] > 0 ? "<span class='tag'>You signed</span>" : ($is_don || $city !== $here || $bar !== null ? '' : $form('recall', "<button class='danger'>Sign against " . e($c['runs']) . '</button>'))) . '</section>';
}

// ---- the portraits on the stairs, players and the city's own
$past = $db->all('SELECT `t`.*, `u`.`username` FROM `v4_hall_terms` AS `t` LEFT JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` WHERE `t`.`city` = ? AND `t`.`closed` = 1 AND (`t`.`userid` > 0 OR `t`.`soul` <> \'\') ORDER BY `t`.`week` DESC LIMIT 12', [$city]);
echo "<section class='stairs'><h4>The portraits on the stairs</h4>";
if (!$past) {
    echo "<p class='quiet'>Empty frames. " . e($c['name']) . ' has not had a Don see out a week yet.</p>';
} else {
    echo '<ol>';
    foreach ($past as $p) {
        $kept = $p['policy'] === $p['promise'];
        $folk = (int)$p['userid'] > 0 ? null : hall_folk((string)$p['soul']);
        echo "<li><span class='frame" . ((int)$p['ousted'] > 0 ? ' out' : '') . "'>" . ($folk !== null ? souls_face($folk['id'], 92) : art_face_img((int)$p['userid'], 92)) . '</span><b>' . ($folk !== null ? e($folk['name']) : '') . ($folk !== null ? '' : ($p['username'] !== null ? "<a href='viewuser.php?u={$p['userid']}'>" . e($p['username']) . '</a>' : 'Gone')) . "</b><small>Week " . (int)substr((string)$p['week'], 6) . ', ' . substr((string)$p['week'], 0, 4) . '</small><small>'
            . ((int)$p['outof'] > 0 ? (int)$p['score'] . ' of ' . (int)$p['outof'] . ' at the count' : (int)$p['votes'] . ' of ' . (int)$p['turnout'] . ' votes') . '</small><small>Raised ' . money_formatter((int)$p['raised']) . ', built ' . (int)$p['works'] . '</small><em>' . ((int)$p['ousted'] > 0 ? 'Thrown out' : ($kept ? 'Kept their word' : 'Broke a promise')) . '</em></li>';
    }
    echo '</ol>';
}
echo '</section>';
if ($said !== '') {
    echo "<span hidden data-live-now='" . e((string)json_encode(array_diff_key((array)api_live($userid), ['notifications' => 1]))) . "'></span>";
}
$h->endpage();
