<?php
declare(strict_types=1);
/**
 * LMCodes: staff, people who cannot get in (engine/mods/Door.php). What somebody wrote stands beside what the game knows about
 * the account, and a member of staff decides. They never see a password or an address, and door_may() says whose door they may open.
 */
global $db, $userid, $h;
require_once('sglobals.php');
staff_need('manage_users');

$id   = in_int('id', 0, $_GET);
$ask  = $id > 0 ? $db->row('SELECT * FROM `v4_door_asks` WHERE `id` = ?', [$id]) : null;
$said = '';
$link = '';
if ($ask !== null && staff_sent('staff_door', $said)) {
    $do = in_choice('do', ['slip', 'link', 'refuse'], '', $_POST);
    if ($do === 'refuse') {
        $why  = door_refuse($id, in_str('say', 2000, '', $_POST));
        $said = $why === '' ? staff_done('Refused. They read your words on their slip.') : staff_error($why);
    } elseif ($do !== '') {
        $r    = door_give($id, in_int('of', 0, $_POST), $do === 'link');
        $said = $r['why'] !== '' ? staff_error($r['why']) : ($do === 'slip' ? staff_done('They can choose a new password now, from the slip they hold. It waits three days for them.') : '');
        $link = $r['key'];
    } else {
        $said = staff_error('Choose what to do.');
    }
    $ask = $db->row('SELECT * FROM `v4_door_asks` WHERE `id` = ?', [$id]);
}
if ($ask === null) {
    staff_door_list($id > 0 ? staff_error('That request is not here. They are kept for a month.') : '');
} else {
    staff_door_one($ask, $said, $link);
}
$h->endpage();

/** The request and the account, side by side. */
function staff_door_one(array $ask, string $said, string $link): void
{
    global $db, $userid;
    $id     = (int)$ask['id'];
    $open   = $ask['state'] === 'waiting';
    $target = $open && isset($_GET['u']) ? in_int('u', 0, $_GET) : (int)$ask['userid'];
    $told   = json_decode((string)$ask['told'], true) ?: [];
    $why    = $target > 0 ? door_may((int)$userid, $target) : '';
    $real   = $target > 0 && $why !== 'There is no such player.';
    // what an account holds is shown to somebody who may let its owner in, and to nobody else
    $c      = $real && $why === '' ? door_compare($ask, $target) : null;
    $who    = $real ? $db->row('SELECT `userid`, `username` FROM `users` WHERE `userid` = ?', [$target]) : null;
    echo "<nav class='staff-crumb'><a href='staff_door.php'>Everybody who is locked out</a></nav>" . staff_page_head($open ? 'Is it them?' : 'Request ' . $id) . $said;
    if ($link !== '') {
        $url = door_here() . "/recover.php?k={$link}";
        echo "<section class='sd-link'><h4>Pass this on to " . e((string)$who['username']) . "</h4><p>Give it to them and to nobody else. It works once, until " . date('H:i', time() + MCC_DOOR_LINK) . ', and you cannot read it again after this page. What you did is in the staff log.</p>'
            . "<label for='sd-url'>The link</label><input type='text' id='sd-url' readonly value='" . e($url) . "' /></section>";
    }
    echo "<div class='sd'><header class='sd-who'>" . ($who !== null ? art_face_img($target, 72) : ui_icon('lock', 44)) . "<div><small>They typed</small><b>" . text_show($ask['name']) . '</b></div><div><small>' . ($who !== null ? 'The account' : 'The game') . '</small>'
        . ($who !== null ? '<b>' . staff_who($target, $who['username']) . "</b>" : '<b>Nobody has that name</b>') . '</div><div><small>Written</small><b>' . talk_when((int)$ask['at']) . '</b></div></header>';
    if ($why !== '' && $open) {
        echo "<p class='sd-no'>" . ui_icon('lock', 20) . '<span>' . e($why) . '</span></p>';
    }
    if ($c !== null) {
        echo "<ul class='sd-signs' aria-label='What the game can tell'>";
        foreach ($c['signs'] as [$tone, $words]) {
            echo "<li class='" . ($tone ?: 'so') . "'>" . ui_icon(['good' => 'check', 'bad' => 'alert'][$tone] ?? 'eye', 20) . '<span>' . ($tone === '' ? '' : "<b class='sr'>" . ($tone === 'good' ? 'For: ' : 'Against: ') . '</b>') . "{$words}</span></li>";
        }
        echo '</ul>';
    }
    echo "<div class='sd-two'><div class='sd-row sd-top'><b>What they wrote</b><b>What the game knows</b></div>";
    foreach (MCC_DOOR_ASKS as $k => [$question]) {
        $t = trim((string)($told[$k] ?? ''));
        echo "<div class='sd-row'><div class='sd-said'><h4>{$question}</h4>" . ($t === '' ? '<i>Nothing.</i>' : nl2br(text_show($t))) . "</div><div class='sd-knows'>" . ($c === null ? '<i>' . ($real ? 'Not for you to read.' : 'Pick an account first.') . '</i>' : $c['facts'][$k][0] . "<small>{$c['facts'][$k][1]}</small>") . '</div></div>';
    }
    echo '</div>';
    if (!$open) {
        $by = (int)$ask['by'] > 0 ? staff_who((int)$ask['by'], $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [(int)$ask['by']])) : 'Nobody';
        echo '<p>' . match ((string)$ask['state']) {
            'given' => "{$by} said yes, " . talk_when((int)$ask['decided']) . '. The new password has not been chosen yet.', 'used' => "{$by} said yes, " . talk_when((int)$ask['decided']) . ', and they are back in.',
            'refused' => "{$by} said no, " . talk_when((int)$ask['decided']) . ': &ldquo;' . text_show($ask['say']) . '&rdquo;', default => 'The password of that account was changed another way before anybody answered, so there is nothing left to do.'
        } . '</p></div>';
        return;
    }
    $token = request_csrf_code('staff_door');
    $here  = "staff_door.php?id={$id}" . ($target !== (int)$ask['userid'] ? "&u={$target}" : '');
    $near  = '';
    foreach ($who === null ? door_near(text_from_html((string)$ask['name'])) : [] as $n) {
        $near .= "<li><a href='staff_door.php?id={$id}&amp;u={$n['userid']}'>" . e((string)$n['username']) . "</a> [{$n['userid']}], level " . number_format((int)$n['level']) . ', last here ' . talk_when((int)$n['laston']) . '</li>';
    }
    echo $near !== '' ? "<section class='sd-near'><h4>Somebody like that?</h4><ul>{$near}</ul></section>" : '';
    echo "<div class='sd-do'>";
    if ($c !== null) {
        echo "<section><h4>It is them</h4><p>Whoever holds the slip chooses a new password. Everybody logged in to the account is put out, and the account is told.</p>" . staff_form($here, 'staff_door', '', 'Let them in', ['do' => 'slip', 'of' => $target], 'sd-yes', $token)
            . "<details><summary>They have lost the slip</summary><p>If you are talking to them somewhere else, make a link to pass on. You will have held a key to their account, and the log says so.</p>" . staff_form($here, 'staff_door', '', 'Make a link', ['do' => 'link', 'of' => $target], 'sd-key', $token) . '</details></section>';
    }
    echo "<section><h4>It is not, or you cannot tell</h4>" . staff_form($here, 'staff_door', staff_field('What you tell them', 'say', '', 'textarea', 'They read it on their slip. Do not say what was wrong: it helps whoever is guessing.'), 'Refuse', ['do' => 'refuse'], 'sd-no-go', $token) . '</section></div>';
    echo "<form class='sd-other' action='staff_door.php' method='get'><input type='hidden' name='id' value='{$id}' /><label for='sd-u'>Compare with another account, by number</label><input type='number' min='1' id='sd-u' name='u' inputmode='numeric' required /><button class='ghost'>Compare</button></form></div>";
}

/** Everybody waiting, then what was decided lately. */
function staff_door_list(string $said): void
{
    global $db;
    $rows = $db->all("SELECT `a`.`id`, `a`.`name`, `a`.`userid`, `a`.`at`, `a`.`state`, `a`.`decided`, `a`.`denied`, `u`.`username`, `b`.`userid` AS `bid`, `b`.`username` AS `bname` FROM `v4_door_asks` AS `a` LEFT JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` LEFT JOIN `users` AS `b` ON `b`.`userid` = `a`.`by`
        ORDER BY `a`.`state` = 'waiting' DESC, IF(`a`.`state` = 'waiting', `a`.`at`, -`a`.`id`) LIMIT 80");
    $wait = $done = [];
    foreach ($rows as $r) {
        $name = "<a class='tk-open' href='staff_door.php?id={$r['id']}'>&ldquo;" . text_show($r['name']) . '&rdquo;</a>';
        $of   = $r['username'] === null ? "<span class='quiet'>No such name</span>" : staff_who($r['userid'], $r['username']);
        if ($r['state'] === 'waiting') {
            $wait[] = [$name, $of . ((int)$r['denied'] > 0 ? " <span class='tag bad'>Denied</span>" : ''), talk_when((int)$r['at'])];
        } elseif (count($done) < 30) {
            $done[] = [$name, $of, ['given' => 'Yes, not used yet', 'used' => 'Yes, they are in', 'refused' => 'No'][$r['state']] ?? 'Got in another way', (int)$r['bid'] > 0 ? staff_who($r['bid'], $r['bname']) : '', talk_when((int)$r['decided'] ?: (int)$r['at'])];
        }
    }
    echo staff_page_head('Locked out', 'People who cannot get into their account and have written to you from the login page.') . $said
        . staff_table(['They typed', 'The account', 'Written'], $wait, 'Nobody is waiting outside.') . ($done ? '<h4>Answered this month</h4>' . staff_table(['They typed', 'The account', 'Answer', 'By', 'When'], $done) : '')
        . "<p class='quiet'>You cannot open the owner's account, your own, or one that stands level with you or above. The owner's way back in is the recovery code.</p>";
}
