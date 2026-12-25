<?php
declare(strict_types=1);
/**
 * The hitlist: a board with faces pinned to it. The work is in engine/mods/Bounties.php; the money is paid at the end of a fight.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$said = '';
$typed = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['place', 'withdraw', 'ask', 'hide', 'off', 'dare'], '', $_POST);
    if ($do === '' || !verify_csrf_code('bounty_' . $do, in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'place') {
        $typed = in_str('target', 60, '', $_POST);
        $target = bounty_target($typed);
        $amount = in_int('amount', 0, $_POST);
        $why = bounty_place($userid, $target, $amount, !empty($_POST['anonymous']), in_choice('reason', MCC_BOUNTY_REASONS, '', $_POST));
        if ($why !== null) {
            $said = play_outcome('lose', 'Not placed', e($why));
        } else {
            $typed = '';
            $said = play_outcome('win', 'Bounty placed', money_formatter($amount) . ' is on their head. The fee was ' . money_formatter(bounty_fee($amount)) . '.', ['money' => -$amount - bounty_fee($amount)]);
            event_add($target, (empty($_POST['anonymous']) ? "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . '</a>' : 'Someone') . ' has put a bounty of ' . money_formatter($amount) . " on your head. <a href='bounties.php'>What you can do about it</a>");
        }
    } elseif ($do === 'ask') {
        $seen = hunt_trail_ask((int)$userid, in_int('id', 0, $_POST));
        $said = is_string($seen) ? play_outcome('lose', 'Nobody is talking', e($seen)) : ($seen ? play_outcome('info', 'Seen, or somebody like them', 'It is one of: <b>' . e(implode(', ', array_map('city_name', $seen))) . '</b>. Nobody will say which. Nobody ever does, and it is not always any of them.', ['money' => -hunt_trail_price((int)$ir['level'])])
            : play_outcome('info', 'Not seen', 'Nobody has seen them in any city, and people have been looking.', ['money' => -hunt_trail_price((int)$ir['level'])]));
    } elseif ($do === 'hide') {
        $what = in_choice('what', array_keys(MCC_HUNT_TRAIL_COVERS), 'trail', $_POST);
        $why = hunt_trail_hide((int)$userid, $what);
        $said = $why === null ? play_outcome('win', $what === 'trail' ? 'A false trail' : 'There are two of you', $what === 'trail' ? 'A porter, two waiters and a hotel register will swear to the wrong city.' : 'They have your hat, and your walk. They do not have your nose, but nobody looks at noses.', ['money' => -hunt_trail_cover_price($what, (int)$ir['level'])]) : play_outcome('lose', 'Not done', e($why));
    } elseif ($do === 'off') {
        $why = bounty_buy_off((int)$userid, in_int('id', 0, $_POST));
        $said = $why === null ? play_outcome('win', 'Taken down', 'Somebody goes out with a ladder. Whoever put it up has their money back, and cannot put up another for ' . MCC_BOUNTY_AGAIN . ' days.') : play_outcome('lose', 'Not done', e($why));
    } elseif ($do === 'dare') {
        $why = bounty_dare((int)$userid);
        $said = $why === null ? play_outcome('win', 'You have said it', 'The board says where you are. ' . MCC_BOUNTY_SEEN[1] . ' of them now, and it comes down.') : play_outcome('lose', 'Not now', e($why));
    } else {
        $said = bounty_withdraw($userid, in_int('id', 0, $_POST)) ? play_outcome('info', 'Bounty withdrawn', 'The money is back in your pocket. The fee is not refunded.')
            : play_outcome('lose', 'Too late', 'That bounty cannot be withdrawn: it has been collected or withdrawn already.');
    }
}
$cash = $_SERVER['REQUEST_METHOD'] === 'POST' ? my_money((int)$userid)['money'] : (int)$ir['money'];
$list = bounty_hitlist();
if (count($list) >= 50 && !in_array((int)$userid, array_map('intval', array_column($list, 'target')), true)) {
    $list = array_merge($list, bounty_hitlist(1, (int)$userid));      // however small it is, they can do something about their own
}
hunt_cities((int)$ir['level'], (int)$ir['location']);       // the names of the cities, all at once
$here = (int)$ir['location'];
$notes = fair_many(array_map(fn (array $r): array => ['price' => (int)$r['total']], array_column($list, null, 'target')));      // who is new, resting or daring: engine/mods/Fair.php
$open = bounty_open(array_column($list, 'target'));
// what the board does not say of them: whose gang they are in, and whether they are in any city at all
$stand = array_column($db->all('SELECT `u`.`userid`, `u`.`gang`, ' . seek_away_sql('u', time()) . ' AS `away`, COALESCE(`f`.`broke`, 0) AS `broke` FROM `users` AS `u` LEFT JOIN `v4_fair` AS `f` ON `f`.`userid` = `u`.`userid` WHERE `u`.`userid` IN ('
    . implode(', ', [(int)$userid, ...array_map('intval', array_column($list, 'target'))]) . ')'), null, 'userid');
$new = fair_new_until($ir, 0, time()) > 0 && (int)$stand[$userid]['broke'] === 0;      // whoever still has that to lose is told so
$ours = fn (array $r): bool => (int)$ir['gang'] > 0 && (int)$stand[$r['target']]['gang'] === (int)$ir['gang'];
$away = fn (array $r): bool => (int)$stand[$r['target']]['away'] === 1;
$free = fn (array $r): bool => !$ours($r) && !$away($r) && (int)$r['hp'] >= 5 && ($notes[(int)$r['target']]['say'] ?? '') === '' && (int)$r['hospital'] === 0 && (int)$r['jail'] === 0 && (int)$r['location'] === $here;
$me = null;
foreach ($list as $r) {
    $me = (int)$r['target'] === (int)$userid ? $r : $me;
}
$pays = resident_price_most((int)$userid, (int)$ir['level'], array_merge(...array_values($open)));      // engine/mods/ResidentCrime.php
// what players have put up comes first, on players and then on residents, and what residents pay for has a board of its own; on each, those you could go and find now, and the biggest
usort($list, fn (array $a, array $b): int => (int)$b['wanted'] <=> (int)$a['wanted'] ?: ((int)$b['wanted'] ? real_person($b) <=> real_person($a) : 0) ?: $free($b) <=> $free($a) ?: (int)$b['total'] <=> (int)$a['total']);
perks_of(0, array_column($list, 'target'));
// a licensed hunter can ask about anybody up there: engine/mods/Tracks.php
$hr = hunter_row((int)$userid);
$hunter = $list && $hr['rank'] > 0 && $hr['licence'] > time();
$asked = $hunter ? hunt_trail_today((int)$userid) : [];
$ask = $hunter ? request_csrf_code('bounty_ask') : '';
echo "<h3>The Hitlist</h3>{$said}<p class='lede'>Beat somebody on the board in a fight and <b>mug</b> or <b>hospitalise</b> them, and their price is yours. Letting them walk pays nothing. Come and lose, and part of the fee is theirs. For people nobody here has met, <a href='hunter.php'>the agency upstairs</a> always wants hunters.</p>";
if ($me !== null) {
    $mine = $open[(int)$userid] ?? [];
    $dare = $notes[(int)$userid]['dare'] ?? 0;
    $need = $dare > 0 ? MCC_BOUNTY_SEEN[1] : MCC_BOUNTY_SEEN[0];
    $off = request_csrf_code('bounty_off');
    echo "<section class='on-you'><header><h4><b>" . money_formatter((int)$me['total']) . '</b> on your own head</h4><p>Sit with your back to the wall. Or do something about it.</p></header><ul>';
    foreach ($mine as $b) {
        $n = min((int)$b['seen_off'], $need);
        echo "<li><div><strong>" . money_formatter((int)$b['amount']) . '</strong> ' . ((int)$b['anonymous'] === 1 ? 'from somebody who will not give a name' : ($b['username'] === null ? 'from somebody who has left town' : "from <a href='viewuser.php?u={$b['placer']}'>" . e((string)$b['username']) . '</a>')) . '<q' . ($b['reason'] === '' ? " class='none'" : '') . '>' . e(bounty_says((string)$b['reason'], (int)$b['reason_n'], (int)$b['anonymous'] === 1)) . '</q>'
            . "<span class='tally' role='img' aria-label='{$n} of {$need} hunters seen off'>" . str_repeat('<i class="hit"></i>', $n) . str_repeat('<i></i>', $need - $n) . "</span><small>{$n} of {$need} seen off" . ((int)$b['purse'] > 0 ? ', ' . money_formatter(min((int)$b['purse'], intdiv((int)$b['purse_all'], $need))) . ' to you for the next' : '')
            . ((int)$b['ends'] > time() ? '. Comes down in ' . fair_left((int)$b['ends'] - time()) : '') . '.' . ((int)$b['anonymous'] === 1 || $b['username'] === null ? '' : " <a href='bounties.php?target={$b['placer']}&amp;amount=" . (int)$b['amount'] . "#put'>Put the same on them</a>") . '</small></div>'
            . play_form('bounties.php', 'bounty_off', "<button class='ghost'" . ($cash < bounty_off_price($b) ? ' disabled' : '') . '>Pay it off, ' . money_formatter(bounty_off_price($b)) . '</button>', ['do' => 'off', 'id' => (int)$b['id']], '', $off) . '</li>';
    }
    echo "</ul><div class='answer'><div><b>See them off</b><p>A hunter who comes for you and loses counts once, if they are near enough your level. After " . MCC_BOUNTY_SEEN[0] . ' it comes down, and part of the fee is yours along the way.</p></div><div><b>Pay it off</b><p>' . MCC_BOUNTY_OFF[1] . '% of a price with a reason, ' . MCC_BOUNTY_OFF[0] . "% of one without. Whoever placed it sees none of that.</p></div><div class='dare'><b>Dare them</b><p>"
        . ($dare > 0 ? 'The board says where you are, for another ' . fair_left($dare - time()) . '. ' . MCC_BOUNTY_SEEN[1] . ' seen off and it comes down.</p>'
            : 'For ' . MCC_BOUNTY_DARE . ' hours the board says which city you are in, and nobody lets you rest' . ($new ? ', new in town or not' : '') . '. But ' . MCC_BOUNTY_SEEN[1] . ' seen off is enough, and each pays more.</p>' . play_form('bounties.php', 'bounty_dare', '<button>Come and get it</button>', ['do' => 'dare'])) . '</div></div></section>';
    $cover = hunt_trail_cover((int)$userid);
    $left = fn (int $until): string => 'Working, for another ' . max(1, (int)ceil(($until - time()) / 3600)) . ' hours';
    $token = request_csrf_code('bounty_hide');
    echo "<section id='cover' class='cover'><h4>If hunters ask about you</h4><p>They are told " . MCC_HUNT_TRAIL_CITIES . ' cities, and yours is one of them. They are never told which, or when you are about, and you hear about it the first time each day.</p><ul>';
    foreach (['trail' => ['Lay a false trail', 'For a day, yours is not one of them. They are not told that.'], 'double' => ['Hire a double', 'For two days they are told ' . MCC_HUNT_TRAIL_DOUBLED . ' cities, and you are told who asked.']] as $k => [$title, $text]) {
        echo "<li><span><b>{$title}</b><small>{$text}</small></span>" . ($cover["{$k}_until"] > time() ? '<em>' . $left($cover["{$k}_until"]) . '</em>'
            : play_form('bounties.php', 'bounty_hide', "<button class='ghost'" . ($cash < hunt_trail_cover_price($k, (int)$ir['level']) ? ' disabled' : '') . '>' . money_formatter(hunt_trail_cover_price($k, (int)$ir['level'])) . '</button>', ['do' => 'hide', 'what' => $k], '', $token)) . '</li>';
    }
    echo "<li><span><b>Lie low</b><small>While you do, nobody has seen you at all.</small></span><a class='btn ghost' href='heat.php'>Your heat</a></li></ul></section>";
}
if (!$list) {
    echo "<div class='board none'><p>Nobody has a price on their head. Yet.</p></div>";
} else {
    $far = max((int)$ir['level'] + 5, intdiv((int)$ir['level'] * 3, 2));         // from here on up nobody is told to try
    $on = null;
    foreach ($list as $r) {
        $id = (int)$r['target'];
        if ($on !== (int)$r['wanted']) {
            echo ($on === null ? '' : '</ul>') . '<h4>' . ((int)$r['wanted'] ? 'Put up by players' : 'Put up by residents') . "</h4><ul class='board'>";
            $on = (int)$r['wanted'];
        }
        $about = $notes[$id] ?? ['dare' => 0, 'say' => ''];
        $top = $open[$id][0] ?? null;
        $poor = $id !== (int)$userid && array_filter($open[$id] ?? [], fn (array $b): bool => (int)$b['amount'] > $pays && resident_named($b['username']));
        $where = $about['dare'] > 0 && !$away($r) && (int)$r['hospital'] === 0 && (int)$r['jail'] === 0 ? 'In ' . e(city_name((int)$r['location'])) : ((int)$r['hospital'] > 0 ? 'In hospital' : ((int)$r['jail'] > 0 ? 'In jail' : ($away($r) ? 'Out of town' : ((int)$r['location'] === $here ? 'In your city' : 'Another city'))));
        echo "<li style='--tilt:" . (crc32((string)$id) % 5 - 2) * .6 . "deg'" . (real_person($r) ? " class='" . folk_kind($r) . "'" : '') . "><div class='poster'>" . art_face_img($id, 120) . "<b><a href='viewuser.php?u={$id}'>" . plate_or($id, perk_name($id, (string)$r['username'])) . '</a></b><strong>' . money_formatter((int)$r['total']) . "</strong><small>Level {$r['level']}" . ((int)$r['bounties'] > 1 ? ", {$r['bounties']} bounties" : '') . "<br />{$where}</small>" . ($top !== null && ($top['reason'] !== '' || ((int)$top['anonymous'] !== 1 && $top['username'] !== null)) ? '<q>' . bounty_quote($top) . '</q>' : '') 
            . ($poor ? "<span class='lost'>More than residents will pay you today</span>" : '') . ((int)$r['seen_off'] > 0 ? "<span class='lost'>" . ((int)$r['seen_off'] === 1 ? 'One came and lost' : "{$r['seen_off']} came and lost") . '</span>' : '') . ($about['dare'] > 0 ? "<span class='dared'>Come and get it</span>" : '') . '</div>'
            . ($id === (int)$userid ? "<span class='act'>You</span>" : ($free($r) ? "<a class='btn" . ($poor || (int)$r['level'] >= $far ? ' ghost' : '') . "' href='attack.php?ID={$id}'>Attack</a>" : "<span class='act'>" . ($ours($r) ? 'In your gang' : ($about['say'] !== '' ? $about['say'] : 'Out of reach')) . '</span>'))
            . (!$hunter || $id === (int)$userid || (int)$r['level'] < MCC_HUNT_TRAIL_LEVEL ? '' : (isset($asked[$id]) ? "<p class='seen'>" . ($asked[$id] ? 'Seen in ' . e(implode(', ', array_map('city_name', $asked[$id]))) : 'Not seen by anybody') . '</p>'
                : play_form('bounties.php', 'bounty_ask', "<button class='ghost'>Ask around, " . money_formatter(hunt_trail_price((int)$ir['level'])) . '</button>', ['do' => 'ask', 'id' => $id], '', $ask))) . '</li>';
    }
    echo '</ul>';
}
$who = in_int('target', 0, $_GET);
$typed = $typed !== '' ? $typed : ($who > 0 ? (string)$who : '');
$whom = $typed !== '' ? bounty_target($typed) : 0;
$why = '';
if ($whom > 0 && $whom !== (int)$userid) {
    // what the records say they did, for the poster
    $reasons = bounty_reasons((int)$userid, $whom);
    if ($reasons) {
        $why = "<fieldset class='why'><legend>What the poster says</legend>";
        $first = array_key_first($reasons);
        foreach ($reasons as $code => $x) {
            $why .= "<label class='check'><input type='radio' name='reason' value='{$code}'" . ($code === $first ? ' checked' : '') . ' /> ' . e($x['say']) . '</label>';
        }
        $why .= "<label class='check'><input type='radio' name='reason' value='' /> No reason</label><p class='quiet'>With a reason it stays up " . MCC_BOUNTY_DAYS[1] . ' days and not ' . MCC_BOUNTY_DAYS[0] . ', and costs them twice as much to pay off.</p></fieldset>';
    }
}
echo "<div class='desk'><section id='put'><h4>Put a price on somebody</h4>" . play_form('bounties.php', 'bounty_place', "<div><label for='b-who'>Who</label><input type='text' id='b-who' name='target' maxlength='60' value='" . e($typed) . "' placeholder='Name or ID' /></div>"
    . amount_field('amount', max(MCC_BOUNTY_MIN, min(MCC_BOUNTY_MAX, in_int('amount', MCC_BOUNTY_MIN, $_GET))), 'How much', ['$10,000' => 10000, '$100,000' => 100000]) . amount_sum('With the fee, {all} leaves your pocket.', MCC_BOUNTY_MIN, ['fee' => MCC_BOUNTY_FEE_PERCENT * 10])
    . $why . "<label class='check'><input type='checkbox' name='anonymous' value='1' /> Do not tell them who placed it" . ($why !== '' ? '. The poster then only says that they know what they did' : '') . "</label><button" . ($cash < MCC_BOUNTY_MIN + bounty_fee(MCC_BOUNTY_MIN) ? ' disabled' : '') . '>Place bounty</button>', ['do' => 'place'], 'contract')
    . "<p class='quiet'>You have " . money_formatter($cash) . '. The least anyone will get up for is ' . money_formatter(MCC_BOUNTY_MIN) . '. The ' . MCC_BOUNTY_FEE_PERCENT . '% fee is gone for good, even if you change your mind.' . ($new ? ' <b>You are new in town and nobody can start on you. Put a price on another player and that is over for good.</b>' : '') . '</p></section><section>';
$owed = $whom > 0 ? [] : bounty_owed((int)$userid);
if ($owed) {
    echo "<h4>Who has it coming</h4><ul class='slip'>";
    foreach ($owed as $r) {
        echo "<li><span><a href='viewuser.php?u={$r['userid']}'>" . e((string)$r['username']) . '</a><small>Beat you ' . bounty_times((int)$r['times']) . ' in ' . MCC_BOUNTY_LOOK . ' days' . ((int)$r['took'] > 0 ? ' and took ' . money_formatter((int)$r['took']) : '') . "</small></span><a class='btn ghost' href='bounties.php?target={$r['userid']}#put'>Say so</a></li>";
    }
    echo '</ul>';
}
if (count($list) < 50) {                    // the board has everybody on it, so theirs have been read already
    $names = array_column($list, 'username', 'target');
    $mine = array_filter(array_merge(...array_values($open)), fn (array $b): bool => (int)$b['placer'] === (int)$userid);
    $mine = array_map(fn (array $b): array => ['username' => $names[(int)$b['target']]] + $b, $mine);
    usort($mine, fn (array $a, array $b): int => (int)$b['id'] <=> (int)$a['id']);
} else {
    $mine = $db->all("SELECT `b`.`id`, `b`.`target`, `b`.`amount`, `b`.`placed`, `b`.`reason`, `b`.`reason_n`, `b`.`seen_off`, `b`.`ends`, `u`.`username` FROM `v3_bounties` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`target`
                      WHERE `b`.`placer` = ? AND `b`.`status` = 'open' ORDER BY `b`.`id` DESC", [$userid]);
}
if ($mine) {
    $token = request_csrf_code('bounty_withdraw');
    echo "<h4>Your open bounties</h4><ul class='slip'>";
    foreach ($mine as $b) {
        echo "<li><span><a href='viewuser.php?u={$b['target']}'>" . e((string)$b['username']) . '</a><small>' . money_formatter((int)$b['amount']) . ', ' . time_ago((int)$b['placed']) . '. ' . e(bounty_says((string)$b['reason'], (int)$b['reason_n'])) . ((int)$b['seen_off'] > 0 ? " {$b['seen_off']} came and lost." : '') . ((int)$b['ends'] > time() ? ' Comes down in ' . fair_left((int)$b['ends'] - time()) . '.' : '') . '</small></span>'
            . play_form('bounties.php', 'bounty_withdraw', "<input type='submit' class='ghost' value='Withdraw' />", ['do' => 'withdraw', 'id' => (int)$b['id']], '', $token) . '</li>';
    }
    echo '</ul>';
}
$recent = $db->all("SELECT `b`.`amount`, `b`.`closed`, `b`.`target`, `b`.`collector`, `t`.`username` AS `tname`, `c`.`username` AS `cname`
                    FROM `v3_bounties` AS `b` LEFT JOIN `users` AS `t` ON `t`.`userid` = `b`.`target` LEFT JOIN `users` AS `c` ON `c`.`userid` = `b`.`collector`
                    WHERE `b`.`status` = 'collected' ORDER BY `b`.`closed` DESC, `b`.`id` DESC LIMIT 10");
if ($recent) {
    echo "<h4>Recently collected</h4><ul class='slip'>";
    foreach ($recent as $b) {
        echo "<li><span><a href='viewuser.php?u={$b['collector']}'>" . e((string)$b['cname']) . "</a> found <a href='viewuser.php?u={$b['target']}'>" . e((string)$b['tname']) . '</a><small>' . time_ago((int)$b['closed']) . '</small></span><b>' . money_formatter((int)$b['amount']) . '</b></li>';
    }
    echo '</ul>';
}
$out = $db->all("SELECT `b`.`amount`, `b`.`closed`, `b`.`target`, `b`.`status`, `b`.`seen_off`, `t`.`username` FROM `v3_bounties` AS `b` INNER JOIN `users` AS `t` ON `t`.`userid` = `b`.`target` WHERE `b`.`status` IN ('outlived', 'bought', 'expired') AND NOT EXISTS (SELECT 1 FROM `v4_residents` AS `p` WHERE `p`.`userid` = `b`.`placer`) ORDER BY `b`.`closed` DESC, `b`.`id` DESC LIMIT 6");
if ($out) {
    echo "<h4>Still walking</h4><ul class='slip'>";
    foreach ($out as $b) {
        echo "<li><span><a href='viewuser.php?u={$b['target']}'>" . e((string)$b['username']) . '</a> ' . ['outlived' => "saw off {$b['seen_off']} hunters", 'bought' => 'paid their way off', 'expired' => 'was never collected'][$b['status']] . '<small>' . time_ago((int)$b['closed']) . "</small></span><b class='" . ($b['status'] === 'outlived' ? 'won' : 'quiet') . "'>" . money_formatter((int)$b['amount']) . '</b></li>';
    }
    echo '</ul>';
} elseif (!$recent && !$mine && !$owed) {
    echo "<h4>Recently</h4><p class='quiet'>Nobody has been paid yet. The board is patient.</p>";
}
echo '</section></div>';
$h->endpage();
