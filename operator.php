<?php
declare(strict_types=1);
/** LMCodes: Margin, the machine that runs the grid, and the story the whole city has with it (engine/mods/Operator.php, OperatorView.php). */
global $db, $ir, $userid, $h;
require_once('globals.php');
$now = time();
$boss = check_access('administrator');
if (operator_shut() && !$boss) {
    page_stop('Nobody at the desk', 'The machine that runs the grid is not taking visitors just now. The lights are on, so somebody is.', 'bolt', 'explore.php', 'Back to the city');
}
$c = operator_row();
if (!operator_shut() && ($c === null || $c['state'] === 'over' || $now >= (int)($set['engine_operator_due'] ?? 0))) {
    operator_tick($now, $c === null || $c['state'] === 'over', operator_at($c));       // elsewhere this waits until the page has gone; here it is what the page is about
    $c = operator_row();
}

$said = '';
$do = in_str('do', 8, '', $_POST);
$season = in_int('season', 0, $_POST);
$chapter = in_int('chapter', 0, $_POST);
$token = fn (string $name): bool => verify_csrf_code($name, in_str('verf', 64, '', $_POST));
$no = fn (string $why): string => play_outcome('info', 'Not that', e($why));
if ($do === 'read') {
    if (!$token('operator_read')) {
        $said = play_expired();
    } else {
        $r = operator_read($userid, $season, in_int('day', 0, $_POST), in_str('row', 8, '', $_POST), $now);
        $said = $r['error'] !== '' ? $no($r['error'])
            : play_outcome($r['ok'] ? 'win' : 'lose', $r['ok'] ? ($r['answer'] === MCC_OP_SOUND ? 'A good sheet, and you knew it' : 'There it was') : 'It was not that', e($r['line']) . ' <b>' . e($r['why']) . '</b>', ['money' => $r['money'], 'energy' => -$r['energy']]);
    }
} elseif ($do === 'say') {
    $why = $token('operator_say') ? operator_vote($userid, $season, $chapter, in_str('pick', 2, '', $_POST)) : false;
    $said = $why === false ? play_expired() : ($why === null ? play_outcome('win', 'It is down', 'One voice, yours. You can change it until the page turns.') : $no($why));
} elseif ($do === 'list') {
    $why = $token('operator_list') ? operator_list($userid, $season, $chapter, in_str('first', 8, '', $_POST), in_str('last', 8, '', $_POST)) : false;
    $said = $why === false ? play_expired() : ($why === null ? play_outcome('win', 'On the list', 'Margin has read it back to itself, twice.') : $no($why));
} elseif ($do === 'line') {
    $why = $token('operator_line') ? operator_reply($userid, $season, $chapter, in_int('n', 9, $_POST)) : false;
    $said = $why === false ? play_expired() : ($why === null ? '' : $no($why));
} elseif ($do === 'take') {
    $gold = $token('operator_take') ? operator_take($userid, $season) : -1;
    $said = $gold < 0 ? play_expired() : ($gold > 0 ? play_outcome('win', 'It is yours', 'A strip of paper, still warm. Yours to keep.', ['crystals' => $gold]) : $no('There is nothing here for you to take, or you have it already.'));
} elseif ($do === 'lever' && $boss) {
    $lever = in_choice('lever', ['turn', 'stop', 'start'], '', $_POST);
    if (!$token('operator_lever')) {
        $said = play_expired();
    } elseif ($lever === 'turn' && ($c === null || in_str('at', 20, '', $_POST) !== operator_at($c))) {
        $said = $no('The page has turned already.');
    } elseif ($lever === 'start' && !operator_shut()) {
        $said = $no('It is running already.');
    } elseif ($lever !== '') {
        $lever === 'turn' ? operator_tick($now, true, operator_at($c)) : operator_stop($lever === 'stop');
        $lever === 'start' && operator_tick($now, true, operator_at($c));
        staff_log('Margin: ' . ['turn' => 'turned the page', 'stop' => 'stopped the story', 'start' => 'started the story'][$lever]);
        $said = play_outcome('info', 'Done', ['turn' => 'The page has turned.', 'stop' => 'It has stopped where it stood.', 'start' => operator_shut() ? 'It will begin when its page is opened again on the switchboard.' : 'It says good evening.'][$lever]);
    }
}
if ($do !== '') {
    $c = operator_row();
    $ir = array_merge($ir, $db->row('SELECT `energy`, `money`, `crystals` FROM `users` WHERE `userid` = ?', [$userid]));
}

echo "<div class='op'>";
if ($c === null || operator_shut()) {
    echo "<h3>Margin</h3><p class='lede'>The machine that runs the grid has been stopped.</p>{$said}";
} else {
    $on = $c['state'] === 'on';
    $mine = operator_mine($c['id'], $userid);
    $owed = operator_owed($userid);
    $order = $on ? operator_order($c) : null;
    echo "<header class='op-head'><h3>Margin</h3><p>" . ($on ? 'The machine that runs the city\'s electricity. It has the dials. What else it has is up to all of you.' : 'The machine that ran the city\'s electricity, and how that ended.') . '</p></header>'
        . operator_front($ir, $c, $mine, $order, in_str('ask', 5), $now) . $said;
    if ($on) {
        $voted = (string)$db->value('SELECT `pick` FROM `v4_operator_votes` WHERE `season` = ? AND `chapter` = ? AND `userid` = ?', [$c['id'], $c['chapter'], $userid], '');
        $own = $db->row('SELECT `first`, `last` FROM `v4_operator_lists` WHERE `season` = ? AND `userid` = ?', [$c['id'], $userid]);
        $check = $db->row('SELECT `pick`, `ok` FROM `v4_operator_checks` WHERE `userid` = ? AND `day` = ? AND `season` = ?', [$userid, living_day($now), $c['id']]);
        echo ($owed !== null ? operator_owed_html($owed) : '') . operator_story_html($c, $now) . operator_sheet_html($c, $ir, $check, $now) . operator_question_html($c, $mine, $voted)
            . operator_talk_html($c, $userid, $mine) . operator_list_html($c, $order, $mine, $own);
    } else {
        echo operator_end_html($c, $owed, $now);
    }
    echo "<div class='op-lower'>" . operator_log_html($c) . '<div>' . operator_so_far($c) . operator_past($on ? 0 : $c['id']) . '</div></div>';
}
echo ($boss ? operator_staff_html($c) : '') . '</div>';
$h->endpage();
