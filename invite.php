<?php
declare(strict_types=1);
/**
 * LMCodes: bring a friend. Your ticket to give away, what comes of it, and how the ones who came are getting on. The rules are in engine/mods/Invites.php.
 */
global $h, $ir, $userid, $db;
require_once('globals.php');
$id = (int)$userid;
$said = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['card', 'end'], '', $_POST);
    if ($do === '' || !link_token_ok()) {
        $said = play_expired();
    } elseif ($do === 'card') {
        invite_code($id);
        $db->exec('UPDATE `v4_invite_codes` SET `words` = ? WHERE `userid` = ?', [max(0, min(count(MCC_INVITE_WORDS) - 1, in_int('words', 0, $_POST))) + (in_int('quiet', 0, $_POST) === 1 ? 100 : 0), $id]);
        $said = play_outcome('info', 'Printed', 'That is what your friend will see.');
    } else {
        $said = $db->exec('UPDATE `v4_invites` SET `closed` = ? WHERE `friend` = ? AND `closed` = 0', [time(), $id]) === 1 ? play_outcome('info', 'You came on your own', 'They no longer see how you are doing here, and neither of you is paid for it from now on.') : play_outcome('info', 'Nothing to end', 'Nobody brought you, as far as the city knows.');
    }
}
$paid_me = invite_check($id);                                        // whatever was waiting for either side of me
if (invite_settle($id) + $paid_me > 0) {
    player_refresh();
}
$me = invite_code($id);
$url = invite_link($me['code']);
$each = 20;
$sum = $db->row('SELECT COUNT(*) AS `n` FROM `v4_invites` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`friend` WHERE `i`.`by` = ? AND `i`.`closed` = 0 AND `u`.`fedjail` = 0', [$id]);
$many = (int)$sum['n'];
$page = max(1, min((int)ceil(max(1, $many) / $each), in_int('p', 1, $_GET)));
$friends = $many === 0 ? [] : invite_friends($id, $page, $each);
$paid = array_column($db->all('SELECT `step`, COUNT(*) AS `n`, SUM(`week` = ?) AS `now` FROM `v4_invite_steps` WHERE `by` = ? AND `paid` = 1 GROUP BY `step`', [turf_week(), $id]), null, 'step');
$who = $db->row('SELECT `i`.*, `u`.`username`, `u`.`user_level`, `u`.`gang`, `u`.`level`, (SELECT MAX(`step`) FROM `v4_invite_steps` WHERE `friend` = `i`.`friend`) AS `had` FROM `v4_invites` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`by` WHERE `i`.`friend` = ? AND `i`.`closed` = 0 AND `u`.`fedjail` = 0', [$id]);
$week = array_sum(array_map('intval', array_column($paid, 'now')));
$game = e((string)$GLOBALS['set']['game_name']);

echo "<h3>Bring a friend</h3>{$said}<div class='iv'><section class='iv-card'>" . invite_card($id, (string)$ir['username'], $me['code'], $me['words'], $me['quiet'])
    . "<div class='iv-send'><label for='iv-link'>Your link</label><input id='iv-link' type='text' readonly value='" . e($url) . "' /><div class='iv-do'><button type='button' class='big' data-share='iv-link' data-title='{$game}' data-text='" . e(MCC_INVITE_WORDS[$me['words']]) . "' hidden>Share it</button><button type='button' class='big ghost' data-copy='iv-link' hidden>Copy the link</button></div>
<p>Or they type <b>{$me['code']}</b> when they sign up. Whoever opens it sees this card" . ($me['quiet'] ? ', without your name.' : ', with your name and your face.') . "</p></div>
<details><summary>Change the card</summary>" . talk_form('invite.php', implode('', array_map(fn (int $k, string $w): string => "<label class='pick'><input type='radio' name='words' value='{$k}'" . ($k === $me['words'] ? ' checked' : '') . ' /> <span>' . e($w) . '</span></label>', array_keys(MCC_INVITE_WORDS), MCC_INVITE_WORDS))
    . "<label class='pick'><input type='checkbox' name='quiet' value='1'" . ($me['quiet'] ? ' checked' : '') . " /> <span>Leave my name and face off it</span></label><button>Print it</button>", ['do' => 'card']) . "</details></section>
<section class='iv-table'><h4>What it pays</h4><table><thead><tr><th scope='col'>When they reach</th><th scope='col'>For them</th><th scope='col'>For you</th></tr></thead><tbody>";
foreach (MCC_INVITE_STEPS as $step => [$days, $theirs, $yours]) {
    echo "<tr><th scope='row'><b>Level {$step}</b><small>and {$days} days of play</small></th><td>" . invite_sum($theirs, true) . '</td><td>' . invite_sum($yours, false) . '</td></tr>';
}
echo '</tbody></table><p>Nothing for signing up. A day of play is one with ' . MCC_INVITE_DEEDS . ' things done in it. You are paid for ' . MCC_INVITE_WEEK . ' of these a week; any more wait for Monday, and none is lost.</p>
<p>It is for people, not for spare accounts. Accounts that share a phone, a computer or a home address with yours or with each other are not paid for, and staff can put that right for a real household. We do not say who, or why.</p></section></div>';

if ($who !== null) {
    $had = (int)$who['had'];
    $next = null;
    foreach (MCC_INVITE_STEPS as $step => $s) {
        $next ??= $step > $had ? $step : null;
    }
    echo "<section class='iv-by'><h4>Who brought you</h4><p><a href='viewuser.php?u={$who['by']}'>" . people_name((int)$who['by'], (string)$who['username']) . '</a>. ' . ($next === null ? 'You have both had all there is to have from it, except the company.' : 'You have played on ' . (int)$who['days'] . ((int)$who['days'] === 1 ? ' day' : ' days') . ' since. At level ' . $next . ', with ' . MCC_INVITE_STEPS[$next][0] . ' of them, there is ' . invite_sum(MCC_INVITE_STEPS[$next][1], true) . ' in it for you.')
        . "</p><details><summary>That is nobody's business</summary><p>They will not see you in their list any more, and neither of you is paid for it again. It cannot be undone.</p>" . talk_form('invite.php', "<button class='ghost'>End it</button>", ['do' => 'end']) . '</details></section>';
}
echo "<section class='iv-line'><h4>" . ($many === 0 ? 'Nobody has come yet' : (['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten'][$many] ?? number_format($many)) . ' came') . '</h4>';
if ($many === 0) {
    echo "<p>When somebody signs up with your link they have a line here, and you can see how far down it they are. New here yourself? <a href='mentors.php'>A mentor</a> costs nothing.</p>";
} else {
    $money = $gold = 0;
    foreach ($paid as $step => $p) {
        $money += MCC_INVITE_STEPS[$step][2][0] * (int)$p['n'];
        $gold += MCC_INVITE_STEPS[$step][2][1] * (int)$p['n'];
    }
    echo '<p>' . ($money > 0 ? 'They have brought you ' . gang_sum($money, $gold) . ' so far. ' : '') . ($week >= MCC_INVITE_WEEK ? 'That is all for this week. Anything else waits for Monday.' : '') . '</p>';
    people_prime(array_column($friends, 'userid'));
    $near = $friends;
    usort($near, fn (array $a, array $b): int => $b['laston'] <=> $a['laston']);
    if ((int)$near[0]['laston'] > time() - 7 * 86400) {
        [$icon, $do] = invite_together($ir, $near[0]);
        $together = "<p class='iv-now'>" . ui_icon($icon, 26) . '<span>' . e((string)$near[0]['username']) . " is about. {$do}</span></p>";
    }
    echo ($together ?? '') . '<ul>';
    foreach ($friends as $f) {
        $lv = (int)$f['level'];
        $at = min(100, $lv <= 5 ? ($lv - 1) * 5 : ($lv <= 10 ? 20 + ($lv - 5) * 6 : 50 + ($lv - 10) * 50 / 15));            // 1, 5, 10 and 25 stand at 0, 20, 50 and 100
        $seen = time() - (int)$f['laston'];
        echo "<li><a class='pp-face' href='viewuser.php?u={$f['userid']}' tabindex='-1' aria-hidden='true'>" . art_face_img((int)$f['userid'], 52) . "</a><div class='iv-who'><a href='viewuser.php?u={$f['userid']}'>" . people_name((int)$f['userid'], (string)$f['username']) . '</a><span>Level ' . $lv . ', ' . ($seen < 86400 ? 'about today' : ($seen < 7 * 86400 ? 'about this week' : 'not seen lately')) . "</span></div>
<div class='rail' style='--at:" . round($at, 1) . "%' role='img' aria-label='Level {$lv}. The stops are level 5, 10 and 25.'>";
        foreach ([5 => 20, 10 => 50, 25 => 100] as $stop => $x) {
            echo "<i class='" . ($lv >= $stop ? 'past' : '') . "' style='left:{$x}%'><small>{$stop}</small></i>";
        }
        echo '<b></b></div></li>';
    }
    echo '</ul>' . talk_pager($page, (int)ceil($many / $each), fn (int $n): string => "invite.php?p={$n}");
}
echo '</section>';
$h->endpage();
