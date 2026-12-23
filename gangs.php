<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: one gang, seen from outside.
 *   gangs.php?action=view|userlist|apply|report|strike&ID=ID       (userlist is the same page, at the members)
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const GANG_MEMBERS_PAGE = 50;
$id = in_int('ID', 0, $_GET);
$act = in_str('action', 10, 'view', $_GET);
$staff = is_staff() && staff_can('manage_gangs');
$said = $text = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
    $text = in_str('application', 20000, '', $_POST);
    if (!link_token_ok()) {
        $said = play_expired();
    } elseif ($act === 'report') {
        $why = crew_report($id, $userid);
        $said = $why === null ? play_outcome('info', 'Reported', 'Staff will read the card. The gang is not told.') : play_outcome('info', 'Not sent', e($why));
    } elseif ($act === 'strike') {
        $said = $staff && crew_strike($id) ? play_outcome('info', 'Taken down', 'The card is gone, and whoever wrote it knows.') : play_outcome('info', 'Nothing done', 'There is no card there, or it is not yours to take down.');
    } else {
        $r = crew_ask($userid, $id, $text);
        $said = $r['ok'] ? play_outcome('win', 'Application sent', '<b>' . e($r['name']) . "</b> will read it. You get an event when they decide. <a href='gangcentral.php?view=letters'>Your letters</a>") : play_outcome('info', 'Not sent', e($r['why']));
        $text = $r['ok'] ? '' : text_clean($text, true);
    }
}
$g = crew_gangs(['id' => $id], (int)$ir['level'])[0][0] ?? null;
if ($id <= 0) {
    $g = null;
}
if ($g === null) {
    echo '<h3>Gangs</h3>' . talk_empty('users', 'No such gang', "It broke up, or it never was. <a href='gangcentral.php'>See the ones that are left</a>.");
    $h->endpage();
    exit;
}
$count = (int)$g['members'];
$pages = max(1, (int)ceil($count / GANG_MEMBERS_PAGE));
$page = min($pages, max(1, in_int('p', 1, $_GET)));
$members = $db->all('SELECT `userid`, `username`, `level`, `daysingang`, `laston`, `hospital`, `jail` FROM `users` WHERE `gang` = ? ORDER BY `userid` = ? DESC, `userid` = ? DESC, `daysingang` DESC, `level` DESC, `userid` LIMIT ' . GANG_MEMBERS_PAGE . ' OFFSET ' . ($page - 1) * GANG_MEMBERS_PAGE,
    [$id, $g['gangPRESIDENT'], $g['gangVICEPRES']]);
$wars = $db->all('SELECT `g`.`gangID`, `g`.`gangNAME` FROM `gangwars` AS `w` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = IF(`w`.`warDECLARER` = ?, `w`.`warDECLARED`, `w`.`warDECLARER`) WHERE `w`.`warDECLARER` = ? OR `w`.`warDECLARED` = ?', [$id, $id, $id]);
$mine = (int)$ir['gang'];
$free = $mine === 0;
$open = $free && crew_door($g) === 'open';
$letters = $free ? crew_letters($userid) : null;
$me = ['userid' => $userid, 'level' => (int)$ir['level'], 'gang' => $mine, 'powers' => $mine === $id ? gang_powers($g, $userid) : null, 'apps' => array_column($letters['asks'] ?? [], null, 'appGANG'), 'bids' => array_column($letters['bids'] ?? [], null, 'gangID'),
    'left' => $open ? array_column($db->all('SELECT `gang`, `at` FROM `v4_gang_left` WHERE `userid` = ? AND `gang` = ?', [$userid, $id]), 'at', 'gang') : [], 'walked' => $open ? (int)$db->value("SELECT COUNT(*) FROM `v4_gang_letters` WHERE `userid` = ? AND `kind` = 'walk' AND `at` > ?", [$userid, time() - 86400]) : 0];
people_prime([(int)$g['gangPRESIDENT'], ...array_column($members, 'userid')]);
$about = text_from_html($g['gangDESC']);
$door = crew_door($g);
$ask = $free && $door !== 'shut' && !isset($me['apps'][$id]) && !isset($me['bids'][$id]) && $me['level'] >= (int)$g['level'];
$foot = crew_action($g, $me, '', true);
if ($mine === $id) {
    $foot .= "<a class='btn ghost' href='chat.php?room=gang'>Gang chat</a>";
} elseif ($mine > 0) {
    $foot = '<p>You already run with another gang, so you cannot join this one.</p>';
} elseif ($door === 'shut') {
    $foot = "<p>They are not taking anybody.</p><a class='btn ghost' href='gangcentral.php?taking=1'>Who is</a>";
}
echo "<p class='gang-back'><a href='gangcentral.php'>Every gang</a></p>{$said}<div class='gang'><div class='gang-side'>" . crew_defs() . crew_front($g, crew_known([$g])[$id], $foot, '', true);
if ($ask) {
    echo talk_form("gangs.php?action=apply&ID={$id}", "<h4 id='ask'>" . ($door === 'open' ? 'Or ask first' : 'Ask to join') . "</h4><label for='gang-why'>Why should they take you?</label><textarea id='gang-why' name='application' rows='4' maxlength='" . MCC_CREW_ASK_MAX . "' required>" . text_show($text) . "</textarea><button type='submit'" . ($door === 'open' ? " class='ghost'" : '') . '>Send it</button><p class="quiet">They see your level, the money you carry and what you write. Yes or no, you are told.</p>', [], 'gang-apply');
}
if ($g['charter'] === null && $door !== '' && (string)$g['pitch'] !== '' && $mine !== $id) {
    echo "<div class='gang-report' id='report'>" . talk_form("gangs.php?action=report&ID={$id}", "<button class='ghost'>Report the card</button>") . ($staff ? talk_form("gangs.php?action=strike&ID={$id}", "<button class='danger'>Take the card down</button>") : '') . '</div>';
}
echo "</div><div><section class='gang-about'><h4>What they say</h4><div class='gang-desc'>" . ($about !== '' ? nl2br(text_show($about)) : "<span class='quiet'>They have not said what they stand for.</span>") . '</div>';
if ($wars) {
    echo "<p class='gang-war'><b>At war with</b> " . implode(', ', array_map(fn ($w) => "<a href='gangs.php?action=view&amp;ID={$w['gangID']}'>" . gang_show($w['gangNAME']) . '</a>', $wars)) . '</p>';
}
echo pact_record_line($id) . "</section><section><h4 id='members'>Members</h4>" . ($members ? "<ul class='people'>" : "<p class='quiet'>Nobody is left in it.</p>");
foreach ($members as $r) {
    $role = (int)$r['userid'] === (int)$g['gangPRESIDENT'] ? "<span class='tag gold'>President</span> " : ((int)$r['userid'] === (int)$g['gangVICEPRES'] ? "<span class='tag gold'>Vice-president</span> " : '');
    echo people_row($r, "{$role}Level {$r['level']}, " . number_format((int)$r['daysingang']) . ((int)$r['daysingang'] === 1 ? ' day' : ' days') . ' in', people_status($r), '', (int)$r['userid'] === $userid);
}
echo ($members ? '</ul>' : '') . talk_pager($page, $pages, fn (int $n): string => "gangs.php?action=userlist&ID={$id}&p={$n}") . '</section></div></div>';
$h->endpage();
