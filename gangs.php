<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: one gang, seen from outside.
 *   gangs.php?action=view|userlist|apply&ID=ID       (userlist is the same page, at the members)
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const GANG_APPLY_MAX = 500;               // characters in an application
const GANG_MEMBERS_PAGE = 50;
$id = in_int('ID', 0, $_GET);
$g = $db->row('SELECT `gangID`, `gangNAME`, `gangPREF`, `gangDESC`, `gangRESPECT`, `gangCAPACITY`, `gangPRESIDENT`, `gangVICEPRES` FROM `gangs` WHERE `gangID` = ?', [$id]);
if ($g === null) {
    echo '<h3>Gangs</h3>' . talk_empty('users', 'No such gang', "It broke up, or it never was. <a href='gangcentral.php'>See the ones that are left</a>.");
    $h->endpage();
    exit;
}
$name = gang_show($g['gangNAME']);
$said = $text = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $text = text_clean(in_str('application', 20000, '', $_POST), true);
    if (!link_token_ok()) {
        $said = play_expired();
    } elseif ($text === '' || text_length($text) > GANG_APPLY_MAX) {
        $said = play_outcome('info', 'Not sent', $text === '' ? 'Give them a reason.' : 'Keep it under ' . GANG_APPLY_MAX . ' characters.');
    } else {
        $why = 'That did not go through.';
        $sent = $db->attempt(function () use ($db, $userid, $id, $text, &$why) {
            // the player's own row is the lock: sent from several logins at once, one application goes in
            $me = $db->row('SELECT `gang`, `username` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
            if ($me === null || (int)$me['gang'] > 0) {
                $why = 'You are in a gang already. Leave it first.';
                return false;
            }
            if ($db->value('SELECT 1 FROM `applications` WHERE `appUSER` = ? AND `appGANG` = ? LIMIT 1', [$userid, $id]) !== null) {
                $why = 'They have your application. Wait for an answer.';
                return false;
            }
            $db->insert('applications', ['appUSER' => $userid, 'appGANG' => $id, 'appTEXT' => $text]);
            $db->insert('gangevents', ['gevGANG' => $id, 'gevTIME' => time(), 'gevTEXT' => "<a href='viewuser.php?u={$userid}'>" . e((string)$me['username']) . '</a> sent an application to join this gang.']);
            return true;
        });
        $said = $sent ? play_outcome('win', 'Application sent', "{$name} will read it. You get an event when they decide.") : play_outcome('info', 'Not sent', $why);
        $text = $sent ? '' : $text;
    }
}
$count = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$id]);
$pages = max(1, (int)ceil($count / GANG_MEMBERS_PAGE));
$page = min($pages, max(1, in_int('p', 1, $_GET)));
$members = $db->all('SELECT `userid`, `username`, `level`, `daysingang`, `laston`, `hospital`, `jail` FROM `users` WHERE `gang` = ? ORDER BY `userid` = ? DESC, `userid` = ? DESC, `daysingang` DESC, `level` DESC, `userid` LIMIT ' . GANG_MEMBERS_PAGE . ' OFFSET ' . ($page - 1) * GANG_MEMBERS_PAGE,
    [$id, $g['gangPRESIDENT'], $g['gangVICEPRES']]);
$wars = $db->all('SELECT `g`.`gangID`, `g`.`gangNAME` FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = IF(`w`.`warDECLARER` = ?, `w`.`warDECLARED`, `w`.`warDECLARER`) WHERE `w`.`warDECLARER` = ? OR `w`.`warDECLARED` = ?', [$id, $id, $id]);
people_prime(array_column($members, 'userid'));
$about = text_from_html($g['gangDESC']);
echo "<h3>{$name}</h3>{$said}<div class='gang'><section class='gang-about'><p class='gang-n'><b>" . number_format((int)$g['gangRESPECT']) . '</b> respect</p><p class="gang-n"><b>' . number_format($count) . '</b> of ' . number_format((int)$g['gangCAPACITY']) . ' members</p>';
if ($wars) {
    echo "<p class='gang-war'><b>At war with</b> " . implode(', ', array_map(fn ($w) => "<a href='gangs.php?action=view&amp;ID={$w['gangID']}'>" . gang_show($w['gangNAME']) . '</a>', $wars)) . '</p>';
}
echo pact_record_line($id);
echo "<div class='gang-desc'>" . ($about !== '' ? nl2br(text_show($about)) : "<span class='quiet'>They have not said what they stand for.</span>") . '</div>';
if ((int)$ir['gang'] === $id) {
    echo "<p><a class='btn' href='yourgang.php'>Your gang</a> <a class='btn ghost' href='chat.php?room=gang'>Gang chat</a></p>";
} elseif ((int)$ir['gang'] > 0) {
    echo "<p class='quiet'>You already run with another gang, so you cannot apply to this one.</p>";
} elseif ($db->value('SELECT 1 FROM `applications` WHERE `appUSER` = ? AND `appGANG` = ? LIMIT 1', [$userid, $id]) !== null) {
    echo "<p class='quiet'>They have your application. Wait for an answer.</p>";
} else {
    echo talk_form("gangs.php?action=apply&ID={$id}", "<label for='gang-why'>Why should they take you?</label><textarea id='gang-why' name='application' rows='4' maxlength='" . GANG_APPLY_MAX . "' required>" . text_show($text) . "</textarea><button type='submit'>Apply</button>", [], 'gang-apply');
}
echo "</section><section><h4 id='members'>Members</h4>" . ($members ? "<ul class='people'>" : "<p class='quiet'>Nobody is left in it.</p>");
foreach ($members as $r) {
    $role = (int)$r['userid'] === (int)$g['gangPRESIDENT'] ? "<span class='tag gold'>President</span> " : ((int)$r['userid'] === (int)$g['gangVICEPRES'] ? "<span class='tag gold'>Vice-president</span> " : '');
    echo people_row($r, "{$role}Level {$r['level']}, " . number_format((int)$r['daysingang']) . ((int)$r['daysingang'] === 1 ? ' day' : ' days') . ' in', people_status($r), '', (int)$r['userid'] === $userid);
}
echo ($members ? '</ul>' : '') . talk_pager($page, $pages, fn (int $n): string => "gangs.php?action=userlist&ID={$id}&p={$n}") . '</section></div>';
$h->endpage();
