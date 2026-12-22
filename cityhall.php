<?php
declare(strict_types=1);
/**
 * MCCodes engine v4: City Hall. The election for next week's Don, the office as it is run now, and the city's fund.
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
    $do = in_choice('do', ['vote', 'stand', 'give', 'build', 'decree', 'tax', 'recall'], '', $_POST);
    if (!verify_csrf_code('cityhall', in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'vote') {
        $why = hall_vote($userid, in_int('for', 0, $_POST));
        $said = $why === null ? play_outcome('win', 'Your vote is in the box', 'One vote, one week. Now you can see the count.') : play_outcome('info', 'No vote cast', $why);
    } elseif ($do === 'stand') {
        $policy = in_str('policy', 12, '', $_POST);
        $why = hall_stand($userid, in_str('pledge', MCC_HALL_PLEDGE_LENGTH, '', $_POST), $policy);
        $said = $why === null ? play_outcome('win', 'Your poster is up', 'You promised ' . e(MCC_HALL_POLICIES[$policy]['name']) . '. The count is on Monday.', ['money' => -MCC_HALL_DEPOSIT]) : play_outcome('info', 'No poster', $why);
    } elseif ($do === 'give') {
        $amount = in_int('amount', 0, $_POST);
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
    }
    $cities = hall_state(true);
}

$c = $cities[$city];
$t = $c['term'];
$now = time();
$next = hall_next_week($now);
$is_don = $c['don'] === $userid;
$tk = request_csrf_code('cityhall');
$to = 'cityhall.php?city=' . $city;
$form = fn (string $do, string $inner, array $more = [], string $class = ''): string => play_form($to, 'cityhall', $inner, ['do' => $do] + $more, $class, $tk);
$ballot = hall_ballot($city, $next);
$cast = array_sum(array_map(intval(...), array_column($ballot, 'votes')));
$my_vote = $db->row('SELECT `city`, `candidate` FROM `v4_hall_votes` WHERE `week` = ? AND `voter` = ?', [$next, $userid]);
$my_poster = $db->row('SELECT `city` FROM `v4_hall_candidates` WHERE `week` = ? AND `userid` = ?', [$next, $userid]);
$counted = $my_vote !== null && (int)$my_vote['city'] === $city;           // the count is for those who voted here
$bar = hall_vote_bar($ir);
$can_vote = $city === $here && $my_vote === null && $bar === null;
$open = hall_posters_open($now);
$left = turf_week_left($now);

echo "<h3>City Hall</h3>{$said}<nav class='tabs' aria-label='Cities'>";
foreach ($cities as $id => $x) {
    echo "<a href='cityhall.php?city={$id}'" . ($id === $city ? " class='on' aria-current='page'" : '') . '>' . e($x['name']) . ($id === $here ? ' <small>(you are here)</small>' : '') . '</a>';
}
echo "</nav><figure class='hall-front'>" . hall_building($city, $c['don'], $cast, in_array('lamps', $c['works'], true)) . "</figure><p class='quiet'>What the rich have put up for the city: <a href='works.php?city={$city}'>great works</a>.</p>";

// ---- who runs it
$policy = hall_policy($c['policy']);
$broke = $c['don'] > 0 && $t['policy'] !== $t['promise'];
echo "<section class='office'><div class='who-runs'>" . ($c['don'] > 0 ? art_face_img($c['don'], 72) : "<span class='no-don'>" . ui_icon('key', 34) . '</span>')
    . '<div><p>' . ($c['don'] > 0 ? 'Don of ' . e($c['name']) : e($c['name']) . ' this week') . '</p><h4>' . ($c['don'] > 0 ? "<a href='viewuser.php?u={$c['don']}'>" . e($c['don_name']) . '</a>' : 'The caretaker') . '</h4><p>'
    . ($c['don'] > 0 ? (int)$t['votes'] . ' of ' . (int)$t['turnout'] . ' votes' : ((int)($t['ousted'] ?? 0) > 0 ? 'The Don was thrown out.' : 'Nobody was elected.')) . "</p></div></div>
<div class='runs'><h4>" . e($policy['name']) . '</h4><p>' . e($policy['line']) . '</p>' . hall_effects_html($policy['does'])
    . ($broke ? "<p class='broke'>" . ui_icon('alert', 16) . ' The poster promised ' . e(hall_policy((string)$t['promise'])['name']) . '.</p>' : '') . "</div>
<div class='cut'><b>{$c['tax']}%</b><p>" . ($c['tax'] > 0 ? "off crime pay here. The city fund gets it." : 'No cut of street crime.') . '</p></div></section>';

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
        . ($broke ? "<div><b>The policy</b><small>You have changed it once. That is all a week allows.</small></div>"
            : $form('decree', "<label for='decree'>Change the policy</label><span class='row'><select id='decree' name='policy'>{$opts}</select><button class='ghost'>Break your word</button></span><small>Once, and it goes on your record.</small>"))
        . "</div><p class='quiet'>Public works are further down: only you can sign for them. Finish the week with at least one built and the city gives you " . MCC_HALL_STIPEND . ' crystals.</p></section>';
}

// ---- the election
$clock = [intdiv($left, 86400) => 'days', intdiv($left % 86400, 3600) . ' ' => 'hours', intdiv($left % 3600, 60) . '  ' => 'min', $left % 60 . '   ' => 'sec'];
echo "<section class='race'><header><div><h4>Next week's Don</h4><p>" . ($ballot ? $cast . ($cast === 1 ? ' vote' : ' votes') . ' in the box, ' . count($ballot) . (count($ballot) === 1 ? ' name' : ' names') . ' on the wall.' : 'Nobody is standing yet.')
    . ' ' . ($open ? 'New posters until Saturday midnight.' : 'No new posters today: last call to vote.') . "</p></div><div class='count' role='timer' aria-label='Time until the count' data-count='{$left}'>";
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
echo "<div class='wall'" . ($counted ? ' data-tally' : '') . '>';
$most = $ballot ? max(1, max(array_map(intval(...), array_column($ballot, 'votes')))) : 1;
foreach ($ballot as $p) {
    $id = (int)$p['userid'];
    $v = (int)$p['votes'];
    $mine = $counted && (int)$my_vote['candidate'] === $id;
    $def = hall_policy((string)$p['policy']);
    echo "<article class='poster'>" . art_face_img($id, 132, 'mug') . "<h5><a href='viewuser.php?u={$id}'>" . str_replace('_', '_<wbr>', e($p['username'])) . "</a></h5><blockquote>" . e($p['pledge']) . "</blockquote><div class='promise'><b>" . e($def['name']) . '</b>' . hall_effects_html($def['does']) . '</div>';
    if ($counted) {
        echo "<div class='tally'><span class='ink' style='--v:" . round($v / $most * 100) . "%'></span><b>{$v}</b> " . ($v === 1 ? 'vote' : 'votes') . ', ' . round($v / max(1, $cast) * 100) . '%</div>';
    } elseif ($can_vote) {
        echo $form('vote', '<button>Vote for ' . e($p['username']) . '</button>', ['for' => $id]);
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
    echo "<div class='poster blank'>" . ($why !== '' ? "<h5>Room for one more</h5><p>{$why}</p>" : '<h5>Your name here</h5>' . $form('stand', "<label for='pledge'>Your pledge</label><textarea id='pledge' name='pledge' rows='3' maxlength='" . MCC_HALL_PLEDGE_LENGTH . "' required></textarea>
<label for='policy'>The policy you promise</label><select id='policy' name='policy'>{$opts}</select><button>Stand for Don</button><small>" . money_formatter(MCC_HALL_DEPOSIT) . ' deposit. You get it back with ' . MCC_HALL_KEEP_PERCENT . '% of the votes; otherwise the city keeps it.</small>')) . '</div>';
} elseif (!$ballot) {
    echo "<p class='quiet'>" . ($open ? 'The wall is bare. A caretaker will run the city next week unless somebody here stands.' : 'Nobody stood. A caretaker runs the city next week.') . '</p>';
}
echo "</div><details id='policies' class='policies'><summary>What each policy does</summary><div>";
foreach (MCC_HALL_POLICIES as $p) {
    echo '<section><b>' . e($p['name']) . '</b><p>' . e($p['line']) . '</p>' . hall_effects_html($p['does']) . '</section>';
}
echo '</div><p>A policy works on everyone who is standing in the city, wherever they voted.</p></details></section>';

// ---- the fund and what it buys
$until = [];
foreach ($db->all('SELECT `work`, MAX(`until`) AS `until` FROM `v4_hall_works` WHERE `city` = ? AND `until` > ? GROUP BY `work`', [$city, $now]) as $w) {
    $until[$w['work']] = (int)$w['until'];
}
$gifts = $db->all('SELECT `g`.`userid`, `g`.`amount`, `u`.`username` FROM `v4_hall_gifts` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`userid` WHERE `g`.`week` = ? AND `g`.`city` = ? ORDER BY `g`.`amount` DESC, `g`.`userid` LIMIT 5', [turf_week(), $city]);
echo "<section class='purse'><div class='fund'><h4>The city fund</h4><b class='sum'>" . money_formatter($c['fund']) . "</b><p>It buys public works and nothing else. No Don can take a dollar home.</p>"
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
if ($c['don'] > 0) {
    $names = $db->row('SELECT COUNT(*) AS `n`, COALESCE(SUM(`voter` = ?), 0) AS `me` FROM `v4_hall_recall` WHERE `week` = ? AND `city` = ?', [$userid, turf_week(), $city]);
    $need = hall_recall_need((int)$t['votes']);
    echo "<section class='recall'><div><h4>No confidence</h4><p>{$names['n']} of {$need} names. " . "It takes one more name than voted for them, and at least " . MCC_HALL_RECALL_MIN . '. Then the caretaker has the office until Monday.</p>'
        . "<span class='bar' role='img' aria-label='{$names['n']} of {$need} names'><i style='--v:" . min(100, round((int)$names['n'] / $need * 100)) . "%'></i></span></div>"
        . ((int)$names['me'] > 0 ? "<span class='tag'>You signed</span>" : ($is_don || $city !== $here || $bar !== null ? '' : $form('recall', "<button class='danger'>Sign against " . e($c['don_name']) . '</button>'))) . '</section>';
}

// ---- the portraits on the stairs
$past = $db->all('SELECT `t`.*, `u`.`username` FROM `v4_hall_terms` AS `t` LEFT JOIN `users` AS `u` ON `u`.`userid` = `t`.`userid` WHERE `t`.`city` = ? AND `t`.`closed` = 1 AND `t`.`userid` > 0 ORDER BY `t`.`week` DESC LIMIT 12', [$city]);
echo "<section class='stairs'><h4>The portraits on the stairs</h4>";
if (!$past) {
    echo "<p class='quiet'>Empty frames. " . e($c['name']) . ' has not had a Don see out a week yet.</p>';
} else {
    echo '<ol>';
    foreach ($past as $p) {
        $kept = $p['policy'] === $p['promise'];
        echo "<li><span class='frame" . ((int)$p['ousted'] > 0 ? ' out' : '') . "'>" . art_face_img((int)$p['userid'], 92) . '</span><b>' . ($p['username'] !== null ? "<a href='viewuser.php?u={$p['userid']}'>" . e($p['username']) . '</a>' : 'Gone') . "</b><small>Week " . (int)substr((string)$p['week'], 6) . ', ' . substr((string)$p['week'], 0, 4) . '</small><small>'
            . (int)$p['votes'] . ' of ' . (int)$p['turnout'] . ' votes</small><small>Raised ' . money_formatter((int)$p['raised']) . ', built ' . (int)$p['works'] . '</small><em>' . ((int)$p['ousted'] > 0 ? 'Thrown out' : ($kept ? 'Kept their word' : 'Broke a promise')) . '</em></li>';
    }
    echo '</ol>';
}
echo '</section>';
if ($said !== '') {
    echo "<span hidden data-live-now='" . e((string)json_encode(array_diff_key((array)api_live($userid), ['notifications' => 1]))) . "'></span>";
}
$h->endpage();
