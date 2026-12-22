<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: meet the staff. Who they are, whether they are on duty, and a vote for the member of the month.
 */
global $db, $h, $ir, $userid;
require_once('globals.php');

$said = '';
$month = date('Y-m');
if (staff_sent('staff_vote', $said)) {
    $for = in_int('for', 0, $_POST);
    $p = staff_member($for);
    $why = match (true) {
        !staff_opt('staff_month') => 'There is no vote.',
        $p === null || ($p['hidden'] && !$p['duty']) => 'They are not on the staff.',
        $for === (int)$userid => 'You cannot vote for yourself.',
        (int)$ir['level'] < MCC_STAFF_VOTE_LEVEL => 'You can vote from level ' . MCC_STAFF_VOTE_LEVEL . '.',
        default => null,
    };
    if ($why === null) {
        $db->exec('INSERT INTO `v4_staff_votes` (`month`, `voter`, `userid`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`)', [$month, $userid, $for]);
        $said = play_outcome('win', 'Your vote is in', 'One vote a month. You can change it until the month is over.');
    } else {
        $said = play_outcome('info', 'No vote', e($why));
    }
}
echo "<h3>Meet the staff</h3><p class='lede'>They keep the lights on and the cheats out. <a href='tickets.php'>A ticket</a> reaches all of them. <a href='preport.php'>A report</a> is for when somebody has gone too far.</p>{$said}";
$quiet = staff_opt('staff_hide_ok');
$people = array_filter(staff_people(), fn (array $p): bool => $p['staff'] && !($quiet && $p['hidden'] && !$p['duty']));
if (!staff_opt('staff_page') || !$people) {
    echo talk_empty('shield', $people ? 'They keep to themselves' : 'No staff', $people ? "For help, <a href='tickets.php'>open a ticket</a>." : 'Every city needs a law. This one is looking.');
    $h->endpage();
    exit;
}
uasort($people, fn (array $a, array $b): int => [$b['duty'], $b['seniority'], $a['id']] <=> [$a['duty'], $a['seniority'], $b['id']]);
$best = staff_of_month();
$mine = (int)$db->value('SELECT `userid` FROM `v4_staff_votes` WHERE `month` = ? AND `voter` = ?', [$month, $userid], 0);
$may = staff_opt('staff_month') && (int)$ir['level'] >= MCC_STAFF_VOTE_LEVEL;
$token = $may ? request_csrf_code('staff_vote') : '';
$on = count(array_filter($people, fn (array $p): bool => $p['duty']));
echo "<p class='ms-on'><i class='" . ($on ? 'lit' : '') . "'></i>" . ($on === 0 ? 'Nobody is on duty this minute. A ticket waits for the first who is.' : ($on === 1 ? 'One of them is on duty now.' : "{$on} of them are on duty now.")) . "</p><ul class='ms'>";
foreach ($people as $id => $p) {
    $star = $best !== null && (int)$best['userid'] === $id;
    echo "<li style='--rk:{$p['colour']}'" . ($p['duty'] ? " class='on'" : '') . "><a class='ms-pic' href='viewuser.php?u={$id}'>" . art_face_img($id, 96) . "</a><div class='ms-who'><a class='ms-name' href='viewuser.php?u={$id}'><span class='sn fx-{$p['effect']}' style='--sc:{$p['colour']};--sd:{$p['colour2']}'>" . e($p['username']) . '</span></a> ' . staff_tag($p)
        . '<p>' . e($p['name']) . ($p['since'] > 0 ? ', ' . staff_since($p['since']) . ' of service' : '') . ($star ? ". <b class='ms-star'>Member of the month</b>" : '') . '</p>' . ($p['motto'] !== '' ? "<p class='ms-say'>&ldquo;" . text_show($p['motto']) . '&rdquo;</p>' : ($p['about'] !== '' ? "<p class='ms-say'>" . text_show($p['about']) . '</p>' : '')) . "</div><div class='ms-do'><span class='ms-duty'>" . ($p['duty'] ? 'On duty' : 'Away') . '</span>'
        . ($id === (int)$userid ? '' : ($p['duty'] ? "<a class='btn' href='mailbox.php?action=compose&amp;ID={$id}'>Ask for help</a>" : "<a class='btn ghost' href='mailbox.php?action=compose&amp;ID={$id}'>Write</a>")
            . ($may ? ($mine === $id ? "<span class='ms-voted'>" . ui_icon('check', 16) . 'Your vote</span>' : "<form action='stafflist.php' method='post' data-play><input type='hidden' name='verf' value='{$token}' /><button name='for' value='{$id}' class='ghost'>Vote for the month</button></form>") : '')) . '</div></li>';
}
echo '</ul>' . (staff_opt('staff_apply_open') && staff_member((int)$userid) === null ? "<section class='ms-join'><h4>They are hiring</h4><p>Know the city, keep a cool head, and have an hour to spare?</p><a class='btn' href='apply.php'>Apply</a></section>" : '');
$h->endpage();
