<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the daily paper. ?day=YYYY-MM-DD opens an old edition, ?see=back lists them, ?see=ads is the small ads, ?see=cuttings the reader's own front pages, ?see=desk is for staff.
 * What is in it is decided in engine/mods/Courier.php; the pages players write are press.php.
 */
global $db, $h, $ir, $userid;
require_once('globals.php');
$see = in_choice('see', ['back', 'ads', 'cuttings', 'desk'], '', $_GET);
$today = date('Y-m-d');
$said = '';
$draft = ['kind' => 'sell', 'text' => '', 'days' => 3];
$edition = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = in_choice('do', ['safe', 'ad', 'name', 'strike', 'aiset', 'ainow', 'aiundo'], in_choice('do', ['adback', 'adreport', 'adpull', 'unname', 'pin'], '', $_POST), $_GET);
    $id = in_int('id', 0, $_POST);
    $form = ['safe' => 'courier_safe', 'ad' => 'courier_ad', 'name' => 'courier_name', 'strike' => 'courier_strike', 'aiset' => 'courier_aiset', 'ainow' => 'courier_ainow', 'aiundo' => 'courier_aiundo'][$do] ?? null;
    if ($do === 'ad') {
        $draft = ['kind' => in_str('kind', 8, '', $_POST), 'text' => text_clean(in_str('text', 800, '', $_POST)), 'days' => in_int('days', 0, $_POST)];
    }
    if ($do === '' || !($form === null ? link_token_ok() : verify_csrf_code($form, in_str('verf', 100, '', $_POST)))) {
        $said = play_expired();
    } elseif ($do === 'safe') {
        $edition = courier_today();
        $said = $edition === null ? play_expired() : courier_safe_try($ir, $edition, in_str('code', 3, '', $_POST));
    } elseif ($do === 'ad') {
        $why = ads_place($ir, $draft['kind'], $draft['text'], $draft['days']);
        $said = $why === null ? play_outcome('win', 'It is in', 'Anybody who opens the paper can read it.', ['money' => -MCC_ADS_PRICES[$draft['days']]]) : play_outcome('info', 'Not placed', $why);
        $draft = $why === null ? ['text' => ''] + $draft : $draft;
    } elseif ($do === 'adback') {
        $said = ads_withdraw($userid, $id) ? play_outcome('info', 'Taken back', 'It has stopped running.') : play_outcome('info', 'Nothing changed', 'That one is not running, or it is not yours.');
    } elseif ($do === 'adreport') {
        $said = ads_report($userid, $id) ? play_outcome('info', 'Reported', 'Staff will read it. The writer is not told.') : play_outcome('info', 'Nothing sent', 'You have already reported that, or it has gone.');
    } elseif ($do === 'pin') {
        $day = in_str('day', 10, '', $_POST);
        $said = !cutting_pin($userid, $day) ? play_outcome('info', 'Nothing changed', 'You are not on that front page.') : play_outcome('info', $day === '' ? 'Taken down' : 'Pinned up', $day === '' ? 'Your profile is as it was.' : "Anybody who opens <a href='viewuser.php?u={$userid}'>your profile</a> can read it.");
    } elseif ($do === 'unname') {
        $out = in_int('out', 0, $_POST) === 1;
        courier_unname($userid, $out);
        $said = play_outcome('info', $out ? 'We will leave you out' : 'You are news again', $out ? 'From tomorrow&rsquo;s paper on, no story will name you. Old editions stay as they are, and so does the Wire.' : 'From tomorrow&rsquo;s paper on, if you do anything.');
    } elseif ($do === 'adpull' && paper_editor($ir)) {
        $said = ads_pull($userid, $id) ? play_outcome('info', 'Taken out', 'It is gone, from the back numbers too, and the writer has been told.') : play_outcome('info', 'Nothing changed', 'It is gone already.');
        stafflog_add("Took small ad {$id} out of the paper");
    } elseif (in_array($do, ['aiset', 'ainow', 'aiundo'], true) && is_staff() && check_access('administrator')) {
        $said = courier_ai_do($do);
    } elseif (in_array($do, ['name', 'strike'], true) && check_access($do === 'name' ? 'administrator' : 'edit_newspaper')) {
        if ($do === 'name') {
            $name = text_clean(strip_tags(in_str('name', 60, '', $_POST)));
            if ($name === '' || strlen($name) > 60 || text_length($name) > 40) {
                $said = play_outcome('info', 'Not changed', 'It needs a name of up to 40 characters.');
            } else {
                $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'paper_name'", [$name]);
                $set['paper_name'] = $GLOBALS['set']['paper_name'] = $name;
                stafflog_add('Changed the name of the paper to ' . e($name));
                $said = play_outcome('win', 'Changed', 'It is ' . text_show($name) . ' from now on.');
            }
        } else {
            $words = text_clean(in_str('words', 60, '', $_POST));
            $day = in_str('day', 10, '', $_POST);
            $n = courier_strike($day, $words);
            if ($n > 0) {
                stafflog_add('Took &quot;' . e($words) . '&quot; out of the paper of ' . e($day));
            }
            $said = play_outcome('info', $n > 0 ? 'Struck out' : 'Nothing to strike', $n > 0 ? 'It was there ' . ($n === 1 ? 'once' : "{$n} times") . '.' : 'Those words are not in that edition. Three letters or more.');
        }
    } else {
        $said = play_outcome('info', 'That is for staff', '');
    }
}
$desk = is_staff() && check_access('edit_newspaper');
$foot = $desk ? " &middot; <a href='newspaper.php?see=desk'>Staff</a>" : '';
if ($see === 'desk' && !$desk) {
    $see = '';
}
if ($see !== '') {
    echo "{$said}<div class='paper'>" . courier_mast(courier_name(), date('l, j F Y'), 'Price: whatever you can lift', ['back' => 'Everything we ever printed, and stand by', 'ads' => 'A line, a fee, a few days', 'cuttings' => 'Kept in an envelope', 'desk' => 'Not for sale'][$see], $see)
        . match ($see) { 'back' => courier_archive(in_str('month', 7, '', $_GET)), 'ads' => courier_ads_page($ir, $draft), 'cuttings' => cuttings_page($userid, in_int('p', 1, $_GET)), 'desk' => courier_desk($ir) } . '</div>';
    $h->endpage();
    exit;
}
$day = in_str('day', 10, $today, $_GET);
$old = $day !== $today && preg_match('/^\d{4}-\d\d-\d\d$/', $day) && $day < $today ? courier_open($day) : null;
if ($old === null && $day !== $today) {
    $said .= play_outcome('info', 'There is no paper for that day', "Here is today&rsquo;s. The <a href='newspaper.php?see=back'>back numbers</a> have a list.");
}
$e = $old ?? $edition ?? courier_today();
if ($e === null) {                                                             // it could not be made: staff have been told why
    echo "{$said}<div class='paper'>" . courier_mast(courier_name(), date('l, j F Y'), 'Price: whatever you can lift', 'The presses have stopped', '') . courier_staff((string)$db->value('SELECT `content` FROM `papercontent` LIMIT 1', [], ''))
        . "<section class='np-back'><h4>Late again</h4><p>Something has gone into the machine that was not paper. Try again in a while. <a href='newspaper.php?see=back'>The back numbers</a> are where they were.</p></section>" . secret_here('paper') . '</div>';
    $h->endpage();
    exit;
}
$from = (int)strtotime($e['day']);
$live = [];
if ($old === null) {
    $hush = courier_hush();
    $wire = wire_ours_first(wire_mixed(5, 2, array_filter(wire_lines(60), fn (array $w): bool => $w['kind'] !== 'arrival' && (int)$w['at'] >= $from && !isset($hush[(int)$w['userid']]) && !in_array($w['text'], array_column(DIRT_DEEDS, 6), true) && !array_filter($hush, fn (string $n): bool => $n !== '' && str_contains($w['text'], $n)))));
    $late = '';
    foreach ($wire as $w) {
        $late .= '<li' . (wire_npc($w) ? " class='npc'" : '') . '>' . ((int)$w['userid'] > 0 && $w['username'] !== null ? "<a href='viewuser.php?u={$w['userid']}'>" . e($w['username']) . '</a> ' : '') . text_show($w['text']) . (preg_match('/[.!?]\s*\z/', $w['text']) ? '' : '.') . ' <small>' . talk_ago((int)$w['at']) . '</small></li>';
    }
    $mugger = mugger_of_the_hour();
    $mugged = $mugger === null || isset($hush[(int)$mugger['userid']]) ? '' : "<p><b>Mugger of the hour:</b> <a href='viewuser.php?u={$mugger['userid']}'>" . e((string)$mugger['username']) . '</a>, with ' . money_formatter((int)$mugger['total']) . ' of other people&rsquo;s money.</p>';
    $wanted = '<h4>Wanted</h4>';
    $faces = bounty_hitlist(3);
    foreach ($faces as $w) {
        $wanted .= "<div class='np-face'>" . art_face_img((int)$w['target'], 72) . "<p><a href='viewuser.php?u={$w['target']}'>" . e((string)$w['username']) . '</a><b>' . money_formatter((int)$w['total']) . '</b><small>for whoever puts them down</small></p></div>';
    }
    $wanted .= $faces ? "<p><a href='bounties.php'>The full hitlist</a></p>" : "<p>Nobody has a price on their head tonight. <a href='bounties.php'>Change that</a>.</p>";
    $live = ['staff' => (string)$db->value('SELECT `content` FROM `papercontent` LIMIT 1', [], ''), 'crisis' => function_exists('crisis_paper') ? crisis_paper() : '', 'wanted' => $wanted, 'players' => paper_front(), 'secret' => secret_here('paper'), 'safe' => courier_safe_mine($today, $userid),
        'late' => "<section class='np-late'><h4>Stop press</h4>" . ($late !== '' ? "<ul>{$late}</ul>" : '<p>Nothing since we went to print. Our reporter blames the weather.</p>') . $mugged . "<p><a class='np-more' href='wire.php'>The Wire</a></p></section>"];
}
$ads = ads_running($old === null ? time() : $from, $old === null ? time() + 1 : (int)strtotime('+1 day', $from), 8);
$near = $db->row('SELECT (SELECT MAX(`day`) FROM `v4_courier` WHERE `day` < ?) AS `back`, (SELECT MIN(`day`) FROM `v4_courier` WHERE `day` > ?) AS `on`', [$e['day'], $e['day']]);
$turn = ($near['back'] !== null ? "<a rel='prev' href='newspaper.php?day={$near['back']}'>The day before</a>" : '') . ($near['on'] !== null ? "<a rel='next' href='newspaper.php" . ($near['on'] === $today ? '' : "?day={$near['on']}") . "'>The day after</a>" : '');
$shy = isset(perks_of($userid)['unnamed']);
echo "{$said}<div class='paper'>" . courier_mast($e['name'] !== '' && $old !== null ? $e['name'] : courier_name(), 'No. ' . number_format($e['no']) . ', ' . date('l, j F Y', $from), $old === null ? 'Price: whatever you can lift' : 'Back number', e($e['data']['ear']), $old === null ? '' : 'old')
    . cutting_strip($userid, $e['data']) . courier_sheet($e, $live, $ads)
    . "<nav class='np-turn' aria-label='Other editions'>{$turn}</nav><div class='np-foot'><p>Made up at midnight from what anybody could see the day before. Residents of the city who are nobody&rsquo;s account are marked.{$foot}</p>"
    . talk_form('newspaper.php', '<button>' . ($shy ? 'You can print my name again' : 'Keep my name out of the paper') . '</button>', ['do' => 'unname', 'out' => $shy ? 0 : 1]) . '</div></div>';
$h->endpage();
