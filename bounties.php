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
    $do = in_choice('do', ['place', 'withdraw', 'ask', 'hide'], '', $_POST);
    if ($do === '' || !verify_csrf_code('bounty_' . $do, in_str('verf', 64, '', $_POST))) {
        $said = play_expired();
    } elseif ($do === 'place') {
        $typed = in_str('target', 60, '', $_POST);
        $target = bounty_target($typed);
        $amount = in_int('amount', 0, $_POST);
        $why = bounty_place($userid, $target, $amount, !empty($_POST['anonymous']));
        if ($why !== null) {
            $said = play_outcome('lose', 'Not placed', e($why));
        } else {
            $typed = '';
            $said = play_outcome('win', 'Bounty placed', money_formatter($amount) . ' is on their head. The fee was ' . money_formatter(bounty_fee($amount)) . '.', ['money' => -$amount - bounty_fee($amount)]);
            event_add($target, (empty($_POST['anonymous']) ? "<a href='viewuser.php?u={$userid}'>" . e($ir['username']) . '</a>' : 'Someone') . ' has put a bounty of ' . money_formatter($amount) . " on your head. <a href='bounties.php'>See the hitlist</a>");
        }
    } elseif ($do === 'ask') {
        $seen = hunt_trail_ask((int)$userid, in_int('id', 0, $_POST));
        $said = is_string($seen) ? play_outcome('lose', 'Nobody is talking', e($seen)) : ($seen ? play_outcome('info', 'Seen, or somebody like them', 'It is one of: <b>' . e(implode(', ', array_map('city_name', $seen))) . '</b>. Nobody will say which. Nobody ever does, and it is not always any of them.', ['money' => -hunt_trail_price((int)$ir['level'])])
            : play_outcome('info', 'Not seen', 'Nobody has seen them in any city, and people have been looking.', ['money' => -hunt_trail_price((int)$ir['level'])]));
    } elseif ($do === 'hide') {
        $what = in_choice('what', array_keys(MCC_HUNT_TRAIL_COVERS), 'trail', $_POST);
        $why = hunt_trail_hide((int)$userid, $what);
        $said = $why === null ? play_outcome('win', $what === 'trail' ? 'A false trail' : 'There are two of you', $what === 'trail' ? 'A porter, two waiters and a hotel register will swear to the wrong city.' : 'They have your hat, and your walk. They do not have your nose, but nobody looks at noses.', ['money' => -hunt_trail_cover_price($what, (int)$ir['level'])]) : play_outcome('lose', 'Not done', e($why));
    } else {
        $said = bounty_withdraw($userid, in_int('id', 0, $_POST)) ? play_outcome('info', 'Bounty withdrawn', 'The money is back in your pocket. The fee is not refunded.')
            : play_outcome('lose', 'Too late', 'That bounty cannot be withdrawn: it has been collected or withdrawn already.');
    }
}
$cash = my_money((int)$userid)['money'];
$list = bounty_hitlist();
hunt_cities((int)$ir['level'], (int)$ir['location']);       // the names of the cities, all at once
$here = (int)$ir['location'];
$free = fn (array $r): bool => (int)$r['hospital'] === 0 && (int)$r['jail'] === 0 && (int)$r['location'] === $here;
$me = null;
foreach ($list as $r) {
    $me = (int)$r['target'] === (int)$userid ? $r : $me;
}
// those you could go and find now come first; within that, the biggest
usort($list, fn (array $a, array $b): int => $free($b) <=> $free($a) ?: (int)$b['total'] <=> (int)$a['total']);
perks_of(0, array_column($list, 'target'));
// a licensed hunter can ask about anybody up there: engine/mods/Tracks.php
$hr = hunter_row((int)$userid);
$hunter = $list && $hr['rank'] > 0 && $hr['licence'] > time();
$asked = $hunter ? hunt_trail_today((int)$userid) : [];
$ask = $hunter ? request_csrf_code('bounty_ask') : '';
echo "<h3>The Hitlist</h3>{$said}<p class='lede'>Beat somebody on the board in a fight and <b>mug</b> or <b>hospitalise</b> them, and their price is yours. Letting them walk pays nothing. For people nobody here has met, <a href='hunter.php'>the agency upstairs</a> always wants hunters.</p>";
if ($me !== null) {
    echo "<p class='on-you'>There is <b>" . money_formatter((int)$me['total']) . '</b> on your own head. Sit with your back to the wall.</p>';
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
    echo "<ul class='board'>";
    foreach ($list as $i => $r) {
        $id = (int)$r['target'];
        $where = (int)$r['hospital'] > 0 ? 'In hospital' : ((int)$r['jail'] > 0 ? 'In jail' : ((int)$r['location'] === $here ? 'In your city' : 'Another city'));
        echo "<li style='--tilt:" . (crc32((string)$id) % 5 - 2) * .6 . "deg'><div class='poster'>" . art_face_img($id, 120) . "<b><a href='viewuser.php?u={$id}'>" . plate_or($id, perk_name($id, (string)$r['username'])) . '</a></b><strong>' . money_formatter((int)$r['total']) . "</strong><small>Level {$r['level']}" . ((int)$r['bounties'] > 1 ? ", {$r['bounties']} bounties" : '') . "<br />{$where}</small></div>"
            . ($id === (int)$userid ? "<span class='act'>You</span>" : ($free($r) ? "<a class='btn' href='attack.php?ID={$id}'>Attack</a>" : "<span class='act'>Out of reach</span>"))
            . (!$hunter || $id === (int)$userid || (int)$r['level'] < MCC_HUNT_TRAIL_LEVEL ? '' : (isset($asked[$id]) ? "<p class='seen'>" . ($asked[$id] ? 'Seen in ' . e(implode(', ', array_map('city_name', $asked[$id]))) : 'Not seen by anybody') . '</p>'
                : play_form('bounties.php', 'bounty_ask', "<button class='ghost'>Ask around, " . money_formatter(hunt_trail_price((int)$ir['level'])) . '</button>', ['do' => 'ask', 'id' => $id], '', $ask))) . '</li>';
    }
    echo '</ul>';
}
$who = in_int('target', 0, $_GET);
$typed = $typed !== '' ? $typed : ($who > 0 ? (string)$who : '');
echo "<div class='desk'><section><h4>Put a price on somebody</h4>" . play_form('bounties.php', 'bounty_place', "<div><label for='b-who'>Who</label><input type='text' id='b-who' name='target' maxlength='60' value='" . e($typed) . "' placeholder='Name or ID' /></div>"
    . amount_field('amount', MCC_BOUNTY_MIN, 'How much', ['$10,000' => 10000, '$100,000' => 100000]) . amount_sum('With the fee, {all} leaves your pocket.', MCC_BOUNTY_MIN, ['fee' => MCC_BOUNTY_FEE_PERCENT * 10])
    . "<label class='check'><input type='checkbox' name='anonymous' value='1' /> Do not tell them who placed it</label><button" . ($cash < MCC_BOUNTY_MIN + bounty_fee(MCC_BOUNTY_MIN) ? ' disabled' : '') . '>Place bounty</button>', ['do' => 'place'], 'contract')
    . "<p class='quiet'>You have " . money_formatter($cash) . '. The least anyone will get up for is ' . money_formatter(MCC_BOUNTY_MIN) . '. The ' . MCC_BOUNTY_FEE_PERCENT . '% fee is gone for good, even if you change your mind.</p></section><section>';
$mine = $db->all("SELECT `b`.`id`, `b`.`target`, `b`.`amount`, `b`.`placed`, `u`.`username` FROM `v3_bounties` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`target`
                  WHERE `b`.`placer` = ? AND `b`.`status` = 'open' ORDER BY `b`.`id` DESC", [$userid]);
if ($mine) {
    $token = request_csrf_code('bounty_withdraw');
    echo "<h4>Your open bounties</h4><ul class='slip'>";
    foreach ($mine as $b) {
        echo "<li><span><a href='viewuser.php?u={$b['target']}'>" . e((string)$b['username']) . '</a><small>' . money_formatter((int)$b['amount']) . ', ' . time_ago((int)$b['placed']) . '</small></span>'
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
} elseif (!$mine) {
    echo "<h4>Recently</h4><p class='quiet'>Nobody has been paid yet. The board is patient.</p>";
}
echo '</section></div>';
$h->endpage();
