<?php
declare(strict_types=1);
/**
 * Trench Wars, engine v4: apply to join the staff. The questions and what is asked of an applicant are the owner's (staff_benefits.php).
 */
global $db, $h, $ir, $userid;
require_once('globals.php');

$said = '';
$typed = is_array($_POST['a'] ?? null) ? $_POST['a'] : [];
if (staff_sent('apply', $said)) {
    $why = staff_apply($ir, $typed);
    $said = $why === null ? play_outcome('win', 'Your application is in', 'The staff will read it and vote. You will hear either way.') : play_outcome('info', 'Not sent', e($why));
}
$last = $db->row('SELECT * FROM `v4_staff_apps` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 1', [$userid]);
echo '<h3>Join the staff</h3>' . $said;
if (staff_member((int)$userid) !== null) {
    echo talk_empty('shield', 'You are on the staff', "<a href='staff.php'>Your desk</a> is that way.");
} elseif ($last !== null && $last['state'] === 'waiting') {
    echo "<p class='lede'>You applied " . talk_when((int)$last['at']) . '. It is being read. You will hear either way.</p>';
    foreach (staff_app_answers($last) as [$q, $a]) {
        echo '<h4>' . text_show($q) . "</h4><p class='ap-said'>" . text_show($a) . '</p>';
    }
} elseif (!staff_opt('staff_apply_open')) {
    echo talk_empty('lock', 'Not hiring', "Applications are closed for now. <a href='stafflist.php'>Meet the staff</a> you have.");
} else {
    if ($last !== null && $last['state'] === 'no') {
        echo "<p class='lede'>Last time the answer was no." . ((string)$last['reply'] !== '' ? ' ' . text_show((string)$last['reply']) : '') . '</p>';
    }
    $needs = staff_apply_needs($ir);
    $ok = true;
    echo "<p class='lede'>Staff answer questions, keep the peace and see the game from behind the desk. It makes you no stronger in a fight and no higher on any board. You start on trial.</p>" . ($needs ? "<ul class='ap-needs'>" : '');
    foreach ($needs as [$words, $met]) {
        $ok = $ok && $met;
        echo "<li class='" . ($met ? 'met' : 'not') . "'>" . ui_icon($met ? 'check' : 'lock', 18) . "{$words}<span>" . ($met ? 'You have it' : 'Not yet') . '</span></li>';
    }
    echo $needs ? '</ul>' : '';
    if ($ok) {
        $form = '';
        foreach (staff_questions() as $i => $q) {
            $form .= "<div class='sf sf-wide'><label for='q{$i}'>" . e($q) . "</label><textarea id='q{$i}' name='a[{$i}]' rows='4' maxlength='1500' required>" . (is_string($typed[$i] ?? null) ? e($typed[$i]) : '') . '</textarea></div>';
        }
        echo play_form('apply.php', 'apply', $form . '<button>Send it</button>', [], 'ap-form');
    }
}
$h->endpage();
