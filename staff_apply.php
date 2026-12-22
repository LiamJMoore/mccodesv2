<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: staff, applications. Everybody on the staff reads, votes and comments; whoever may manage staff decides.
 */
global $db, $h, $userid;
require_once('sglobals.php');

$id = in_int('id', 0, $_GET);
$said = '';
if (staff_sent('staff_apply', $said)) {
    $a = $db->row('SELECT * FROM `v4_staff_apps` WHERE `id` = ?', [$id]);
    $vote = in_choice('vote', ['1', '0'], '', $_POST);
    $answer = in_choice('answer', ['yes', 'no'], '', $_POST);
    if ($a === null || $a['state'] !== 'waiting') {
        $said = staff_error('That one has been answered.');
    } elseif ($vote !== '') {
        $db->exec('INSERT INTO `v4_staff_app_votes` (`app`, `by`, `vote`, `text`, `at`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `vote` = VALUES(`vote`), `text` = VALUES(`text`), `at` = VALUES(`at`)', [$id, $userid, (int)$vote, text_cut(text_clean(in_str('text', 2000, '', $_POST)), 400), time()]);
        $said = staff_done('Your vote is in. You can change it until somebody decides.');
    } elseif ($answer !== '') {
        if (!check_access('manage_staff')) {
            $said = staff_error('Your role does not cover that.');
        } else {
            $role = in_int('role', 0, $_POST);
            $why = $answer === 'yes' && $role < 1 ? 'Choose a rank for them.' : staff_app_answer($id, $answer === 'yes' ? $role : 0, in_int('trial', 0, $_POST), in_str('reply', 2000, '', $_POST));
            $said = $why === null ? staff_done($answer === 'yes' ? 'They are on the staff, and have been told.' : 'Answered, kindly.') : staff_error($why);
        }
    }
}
$a = $id > 0 ? $db->row('SELECT `a`.*, `u`.`username`, `u`.`level`, `u`.`signedup`, `u`.`laston`, `d`.`username` AS `who` FROM `v4_staff_apps` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` LEFT JOIN `users` AS `d` ON `d`.`userid` = `a`.`by` WHERE `a`.`id` = ?', [$id]) : null;
if ($a === null) {
    $list = staff_apps_open();
    echo staff_page_head('Applications', staff_opt('staff_apply_open') ? 'Open to players.' : 'Closed to players.') . $said . ($list ? "<ul class='who-list'>" : staff_desk_clear('Nobody has applied.'));
    foreach ($list as $r) {
        echo "<li><a href='staff_apply.php?id={$r['id']}'>" . art_face_img((int)$r['userid'], 52) . '<span><b>' . e((string)$r['username']) . "</b><small>Level {$r['level']}, here for " . staff_since((int)$r['signedup']) . "</small></span><span class='who-end'><small>{$r['yes']} for, {$r['no']} against<br />" . talk_when((int)$r['at']) . '</small></span></a></li>';
    }
    echo $list ? '</ul>' : '';
    echo staff_can('administrator') ? "<p><a class='btn ghost' href='staff_benefits.php#set-staff_apply_open'>" . (staff_opt('staff_apply_open') ? 'Close applications or change the questions' : 'Open applications') . '</a></p>' : '';
    $rows = [];
    foreach ($db->all("SELECT `a`.`id`, `a`.`state`, `a`.`decided`, `u`.`userid`, `u`.`username` FROM `v4_staff_apps` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`userid` WHERE `a`.`state` <> 'waiting' ORDER BY `a`.`id` DESC LIMIT 20") as $r) {
        $rows[] = ["<a href='staff_apply.php?id={$r['id']}'>" . e((string)$r['username']) . '</a>', $r['state'] === 'yes' ? 'Taken on' : 'Turned down', talk_when((int)$r['decided'])];
    }
    echo $rows ? '<h4>Answered</h4>' . staff_table(['Who', 'Answer', 'When'], $rows) : '';
} else {
    $token = request_csrf_code('staff_apply');
    $before = $db->all("SELECT `kind`, `amount`, `reason`, `at` FROM `v4_staff_acts` WHERE `target` = ? AND `undone` = 0 AND `kind` IN ('warn', 'mute', 'mail', 'forum', 'fed') ORDER BY `id` DESC LIMIT 5", [(int)$a['userid']]);
    echo $said . "<article class='letter'><header>" . "<div class='case-pic'>" . art_face_img((int)$a['userid'], 98) . '</div><div><h3>' . e((string)$a['username']) . '</h3><p>Level ' . number_format((int)$a['level']) . ', here for ' . staff_since((int)$a['signedup']) . '. ' . ($before ? 'Punished: ' . e(implode(', ', array_map(fn (array $x): string => strtolower(MCC_STAFF_DID[$x['kind']]) . ' ' . date('M Y', (int)$x['at']), $before))) . '.' : 'Never in trouble.') . "</p><p><a href='staff_player.php?u={$a['userid']}'>Open their file</a></p></div></header>";
    foreach (staff_app_answers($a) as [$q, $t]) {
        echo '<h4>' . text_show($q) . '</h4><p>' . text_show($t) . '</p>';
    }
    echo '<footer>Sent ' . date('j F Y', (int)$a['at']) . '</footer></article>';
    $votes = $db->all('SELECT `v`.*, `u`.`username` FROM `v4_staff_app_votes` AS `v` LEFT JOIN `users` AS `u` ON `u`.`userid` = `v`.`by` WHERE `v`.`app` = ? ORDER BY `v`.`at`', [$id]);
    $mine = array_column($votes, null, 'by')[(int)$userid] ?? null;
    echo "<div class='two'><section><h4>What the staff think</h4>" . ($votes ? '' : "<p class='quiet'>No votes yet.</p>");
    foreach ($votes as $v) {
        echo "<blockquote class='note'><b>" . ((int)$v['vote'] === 1 ? 'Yes' : 'No') . '</b><p>' . text_show((string)$v['text']) . '</p><small>' . e((string)($v['username'] ?? 'Somebody who has left')) . '</small></blockquote>';
    }
    if ($a['state'] === 'waiting') {
        echo "<form class='staff-form' action='staff_apply.php?id={$id}' method='post' data-play><input type='hidden' name='verf' value='{$token}' /><div class='sf-grid'>" . staff_field('Why', 'text', $mine === null ? '' : typed_back((string)$mine['text']), 'text', 'The applicant never sees this') . "</div><div class='sf-go'><button name='vote' value='1'>I say yes</button> <button name='vote' value='0' class='ghost'>I say no</button></div></form></section><section>";
        if (staff_can('manage_staff')) {
            $roles = [];
            foreach (array_reverse(staff_ranks(), true) as $r => $rank) {
                if (staff_role_reach(array_fill_keys($rank['may'], 1), $rank['seniority'], $rank) && !$rank['admin']) {
                    $roles[$r] = $rank['name'];
                }
            }
            echo "<h4>Decide</h4><form class='staff-form' action='staff_apply.php?id={$id}' method='post' data-play><input type='hidden' name='verf' value='{$token}' /><div class='sf-grid'>" . staff_select('Take them on as', 'role', $roles ?: ['' => 'No rank below yours']) . staff_select('On trial', 'trial', array_map(fn (string $w): string => "For {$w}", MCC_STAFF_TRIAL) + [0 => 'No, straight in'])
                . staff_field('What you tell them', 'reply', '', 'textarea', 'They get a decent answer even if you leave this empty') . "</div><div class='sf-go'><button name='answer' value='yes'>Take them on</button> <button name='answer' value='no' class='ghost'>Not this time</button></div></form>";
        }
        echo '</section></div>';
    } else {
        echo '</section><section><h4>' . ($a['state'] === 'yes' ? 'Taken on' : 'Turned down') . '</h4><p>By ' . e((string)($a['who'] ?? 'somebody who has left')) . ', ' . talk_when((int)$a['decided']) . '. ' . text_show((string)$a['reply']) . '</p></section></div>';
    }
}
$h->endpage();
