<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, the team: who is on it, your own card, and for administrators how each of them is doing.
 */
global $db, $h, $userid;
require_once('sglobals.php');

$me = staff_member((int)$userid);
$said = '';
if (staff_sent('staff_team', $said)) {
    if (isset($_POST['card'])) {
        $motto = text_cut(text_clean(strip_tags(in_str('motto', 500, '', $_POST))), 100);
        $hide = staff_opt('staff_hide_ok') && !empty($_POST['hidden']) ? 1 : 0;
        $db->exec('INSERT INTO `v4_staff_people` (`userid`, `motto`, `hidden`, `since`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `motto` = VALUES(`motto`), `hidden` = VALUES(`hidden`)', [$userid, $motto, $hide, time()]);
        staff_people(true);
        $said = staff_done('Your card is saved.');
    } elseif (isset($_POST['leave'])) {
        $why = in_str('sure', 8, '', $_POST) !== 'yes' ? 'Tick the box first.' : staff_step_down((int)$userid);
        if ($why === null) {
            page_stop('Thank you', 'You have stepped down. The city remembers who kept it standing.', 'medal', 'index.php', 'Back to the streets');
        }
        $said = staff_error($why);
    } elseif (isset($_POST['pass']) || isset($_POST['forget'])) {
        $who = in_int(isset($_POST['pass']) ? 'pass' : 'forget', 0, $_POST);
        $p = staff_people()[$who] ?? null;
        if ($p === null || !check_access(isset($_POST['pass']) ? 'manage_staff' : 'administrator') || (isset($_POST['pass']) && ($who === (int)$userid || !staff_may_touch($who)))) {
            $said = staff_error('That is not yours to do.');
        } elseif (isset($_POST['pass'])) {
            if ($db->exec('UPDATE `v4_staff_people` SET `trial` = 0 WHERE `userid` = ? AND `trial` > ?', [$who, time()]) === 1) {
                event_add($who, 'Your trial is over, and you passed. You are <b>' . e($p['name']) . '</b> in full now.');
                staff_log("Ended the trial of {$p['username']} [{$who}]");
                $said = staff_done("{$p['username']} has passed the trial.");
            } else {
                $said = staff_error('They are not on trial.');
            }
        } else {
            $db->exec('UPDATE `v4_staff_people` SET `former` = 0 WHERE `userid` = ? AND `former` > 0', [$who]) === 1 && $said = staff_done('The mark is gone.');
            staff_log("Took the former staff mark off {$p['username']} [{$who}]");
        }
        staff_people(true);
    }
    $me = staff_member((int)$userid);
}
$token = request_csrf_code('staff_team');
$admin = staff_can('administrator');
$mine = $db->row('SELECT `motto`, `hidden` FROM `v4_staff_people` WHERE `userid` = ?', [$userid]) ?? ['motto' => '', 'hidden' => 0];
echo staff_page_head('The team') . $said . "<ul class='team'>";
$people = array_filter(staff_people(), fn (array $p): bool => $p['staff']);
uasort($people, fn (array $a, array $b): int => [$b['seniority'], $a['id']] <=> [$a['seniority'], $b['id']]);
$from = time() - 30 * 86400;
$tally = $admin ? staff_tally($from) : [];
$acts = $admin ? array_column($db->all("SELECT `a`.`by`, COUNT(*) AS `n`, SUM(`a`.`kind` IN ('warn', 'mute', 'mail', 'forum', 'fed')) AS `against`, SUM(`p`.`state` = 'won') AS `won`, AVG(NULLIF(`a`.`took`, 0)) AS `took` FROM `v4_staff_acts` AS `a` LEFT JOIN `v4_staff_appeals` AS `p` ON `p`.`act` = `a`.`id` WHERE `a`.`at` >= ? GROUP BY `a`.`by`", [$from]), null, 'by') : [];
foreach ($people as $id => $p) {
    echo "<li style='--rk:{$p['colour']}'><a class='por' href='staff_player.php?u={$id}'>" . art_face_img($id, 64) . '</a><div><b>' . e($p['username']) . '</b> ' . staff_tag($p) . '<p>' . e($p['name']) . ($p['since'] > 0 ? ', ' . staff_since($p['since']) : '') . '. ' . ($p['duty'] ? 'On duty' : ($p['seen'] > 0 ? 'Off duty' : 'Never been on duty')) . ($admin && $p['hidden'] ? '. Playing quietly' : '') . '.</p>'
        . ($p['trial'] > time() ? "<p class='team-trial'>On trial until " . date('j F', $p['trial']) . '.' . (staff_can('manage_staff') && $id !== (int)$userid ? " <button form='team-pass' name='pass' value='{$id}' class='ghost'>They passed</button>" : '') . '</p>' : '') . '</div>';
    if ($admin) {
        $w = $tally[$id] ?? ['cases' => 0, 'tickets' => 0, 'seconds' => 0];
        $a = $acts[$id] ?? ['against' => 0, 'won' => 0, 'took' => null];
        echo '<dl><div><dt>Cases</dt><dd>' . number_format($w['cases']) . '</dd></div><div><dt>Tickets</dt><dd>' . number_format($w['tickets']) . '</dd></div><div><dt>Hours</dt><dd>' . number_format(intdiv($w['seconds'], 3600)) . '</dd></div><div><dt>Punished</dt><dd>' . number_format((int)$a['against']) . '</dd></div><div><dt>Overturned</dt><dd>' . number_format((int)$a['won']) . '</dd></div><div><dt>Answers in</dt><dd>'
            . ($a['took'] === null ? 'No data' : staff_minutes(max(1, (int)round((float)$a['took'] / 60)))) . "</dd></div></dl><a class='team-did' href='staff_logs.php?action=stafflogs&amp;who={$id}'>What they did</a>";
    }
    echo '</li>';
}
echo '</ul>' . ($admin ? "<p class='quiet'>The figures are for the last 30 days.</p>" : '') . "<form id='team-pass' action='staff_team.php' method='post' data-play><input type='hidden' name='verf' value='{$token}' /></form>";
if ($me !== null) {
    echo "<div class='two'><section><h4>Your card</h4>" . staff_form('staff_team.php', 'staff_team', staff_field('A line about you', 'motto', typed_back((string)$mine['motto']), 'text', 'On your profile and the staff page') . (staff_opt('staff_hide_ok') ? staff_field('Play quietly while I am off duty', 'hidden', (int)$mine['hidden'] === 1, 'checkbox', 'No tag, no colour. Wherever you act as staff you still show as staff, and the owner always knows.') : ''), 'Save my card', ['card' => 1], '', $token)
        . "<p><a href='viewuser.php?u={$userid}'>See your profile</a></p></section><section><h4>Step down</h4><p>You leave with thanks" . (staff_opt('staff_former') ? ', and a small mark that says you served' : '') . '. The owner can bring you back.</p>' . staff_form('staff_team.php', 'staff_team', "<div class='sf sf-check'><label><input type='checkbox' name='sure' value='yes' />Yes, take all my ranks away</label></div>", 'Step down', ['leave' => 1], 'quiet-go', $token) . '</section></div>';
}
$former = array_filter(staff_people(), fn (array $p): bool => !$p['staff'] && $p['former'] > 0);
if ($former) {
    $rows = [];
    foreach ($former as $id => $p) {
        $rows[] = [staff_who($id, $p['username']), e($p['was']), date('j F Y', $p['former']), $admin ? staff_button('staff_team.php', 'staff_team', 'Take the mark off', ['forget' => $id], 'ghost', $token) : ''];
    }
    echo '<h4>Those who served</h4>' . staff_table(['Who', 'As', 'Left', ''], $rows);
}
$h->endpage();
