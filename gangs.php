<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: one gang, seen from outside.
 *   gangs.php?action=view|userlist|apply|report|strike|motto|unmotto&ID=ID       (userlist is the same page, at the members)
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
    } elseif ($act === 'motto') {
        $why = banner_report($id, $userid);
        $said = $why === null ? play_outcome('info', 'Reported', 'Staff will read the motto. The gang is not told.') : play_outcome('info', 'Not sent', e($why));
    } elseif ($act === 'unmotto') {
        $said = $staff && banner_strike($id) ? play_outcome('info', 'Taken down', 'The motto is gone, and whoever wrote it knows.') : play_outcome('info', 'Nothing done', 'There is no motto there, or it is not yours to take down.');
    } else {
        $r = crew_ask($userid, $id, $text);
        $said = $r['ok'] ? play_outcome('win', 'Application sent', '<b>' . e($r['name']) . "</b> " . ($r['residents'] ? 'answer their post within the half hour, day or night.' : 'will read it.') . " You get an event when they decide. <a href='gangcentral.php?view=letters'>Your letters</a>") : play_outcome('info', 'Not sent', e($r['why']));
        $text = $r['ok'] ? '' : text_clean($text, true);
    }
}
$wars = $id > 0 ? gang_wars($id) : [];
if (array_filter($wars, fn (array $w): bool => $w['ends'] > 0 && $w['ends'] <= time())) {
    gang_wars_settle([$id]);
    $wars = gang_wars($id);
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
$mine = (int)$ir['gang'];
$free = $mine === 0;
$best = face_best($wars);
$fighters = [0];
foreach ($best as $b) {
    array_push($fighters, ...array_keys($b['us'] + $b['them']));
}
// in one question: this page of members, the names of who else is fighting its wars, when the reader last walked out of it, promises kept and broken, and what residents in it think of the reader
$rows = ['member' => [], 'fighter' => [], 'left' => [], 'word' => [], 'likes' => [], 'follow' => []];
$cols = '`userid`, `username`, `level`, `daysingang`, `laston`, `hospital`, `jail`, `user_level`';
foreach ($db->all("(SELECT 'member' AS `what`, {$cols} FROM `users` WHERE `gang` = ? ORDER BY `userid` = ? DESC, `userid` = ? DESC, " . real_first_sql('users') . ", `daysingang` DESC, `level` DESC, `userid` LIMIT " . GANG_MEMBERS_PAGE . ' OFFSET ' . ($page - 1) * GANG_MEMBERS_PAGE . ")
    UNION ALL (SELECT 'fighter', {$cols} FROM `users` WHERE `userid` IN (" . implode(', ', $fighters) . "))
    UNION ALL (SELECT 'left', `userid`, '', 0, 0, `at`, 0, 0, 0 FROM `v4_gang_left` WHERE `userid` = ? AND `gang` = ?)
    UNION ALL (SELECT 'follow', 1, '', 0, 0, 0, 0, 0, 0 FROM `v4_follow` WHERE `userid` = ? AND `kind` = 'g' AND `target` = ?)
    UNION ALL (SELECT 'word', COALESCE(SUM(`kept` = 1), 0), '', COALESCE(SUM(`kept` = 0), 0), 0, 0, 0, 0, 0 FROM `v4_pact_book` WHERE `gang` = ?)
    UNION ALL (SELECT 'likes', COALESCE(SUM(`b`.`standing`), 0), '', 0, 0, 0, 0, 0, 0 FROM `v4_resident_bonds` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`resident` WHERE `b`.`userid` = ? AND `u`.`gang` = ?)", [$id, $g['gangPRESIDENT'], $g['gangVICEPRES'], $userid, $id, $userid, $id, $id, $userid, $id]) as $r) {
    $rows[$r['what']][] = $r;
}
$members = $rows['member'];
usort($members, fn (array $a, array $b): int => [(int)$b['userid'] === (int)$g['gangPRESIDENT'], (int)$b['userid'] === (int)$g['gangVICEPRES'], real_person($b), (int)$b['daysingang'], (int)$b['level'], (int)$a['userid']]
    <=> [(int)$a['userid'] === (int)$g['gangPRESIDENT'], (int)$a['userid'] === (int)$g['gangVICEPRES'], real_person($a), (int)$a['daysingang'], (int)$a['level'], (int)$b['userid']]);        // a UNION does not promise to keep the order
$g['grade'] = gang_grade_turn($id, [(int)$g['gangRESPECT'], (int)$g['won'], (int)$g['grade']]);
$rank = gang_grade_words((int)$g['grade'], (int)$g['gangRESPECT'], (int)$g['won']);
$open = $free && crew_door($g) === 'open';
$letters = $free ? crew_letters($userid, false) : null;
$me = ['userid' => $userid, 'level' => (int)$ir['level'], 'gang' => $mine, 'powers' => $mine === $id ? gang_powers($g, $userid) : null, 'apps' => array_column($letters['asks'] ?? [], null, 'appGANG'), 'bids' => array_column($letters['bids'] ?? [], null, 'gangID'),
    'left' => $open && $rows['left'] ? [$id => $rows['left'][0]['laston']] : [], 'walked' => $letters['walked'] ?? 0];
people_prime([(int)$g['gangPRESIDENT'], ...array_column($members, 'userid'), ...array_filter($fighters)]);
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
echo "<p class='gang-back'><a href='gangcentral.php'>Every gang</a></p>{$said}" . gang_banner($g, '<p>' . gang_grade_show((int)$g['grade']) . " <span class='quiet'>{$rank['says']}." . ((int)$g['grade_best'] > (int)$g['grade'] ? ' They have been called ' . MCC_GANG_GRADES[(int)$g['grade_best']][0] . '.' : '') . "</span></p>") . "<div class='gang'><div class='gang-side'>" . crew_defs() . crew_front($g, crew_known([$g])[$id], $foot, '', true);
echo $mine === $id && !$rows['follow'] ? '' : follow_button('g', $id, $rows['follow'] !== [], $rows['follow'] ? 'Stop following them' : 'Follow this gang');
if ($ask) {
    // some of the residents' gangs want to know somebody first. Better heard here than from a no three days before they can ask again
    $short = $g['charter'] !== null && (int)($rows['likes'][0]['userid'] ?? 0) < (int)(resident_charter($g['charter'])[5] ?? 0);
    echo talk_form("gangs.php?action=apply&ID={$id}", "<h4 id='ask'>" . ($door === 'open' ? 'Or ask first' : 'Ask to join') . "</h4><label for='gang-why'>Why should they take you?</label><textarea id='gang-why' name='application' rows='4' maxlength='" . MCC_CREW_ASK_MAX . "' required>" . text_show($text) . "</textarea><button type='submit'" . ($door === 'open' ? " class='ghost'" : '') . '>Send it</button><p class="quiet">They see your level, the money you carry and what you write. Yes or no, you are told.</p>' . ($short ? "<p class='quiet'>As things stand they would say no. <a href='residents.php'>Do one of them a good turn</a> first: a job they need done, or a way out of a cell.</p>" : ''), [], 'gang-apply');
}
if ($g['charter'] === null && $door !== '' && (string)$g['pitch'] !== '' && $mine !== $id) {
    echo "<div class='gang-report' id='report'>" . talk_form("gangs.php?action=report&ID={$id}", "<button class='ghost'>Report the card</button>") . ($staff ? talk_form("gangs.php?action=strike&ID={$id}", "<button class='danger'>Take the card down</button>") : '') . '</div>';
}
if ((string)$g['motto'] !== '' && $mine !== $id) {
    echo "<div class='gang-report' id='motto'>" . talk_form("gangs.php?action=motto&ID={$id}", "<button class='ghost'>Report the motto</button>") . ($staff ? talk_form("gangs.php?action=unmotto&ID={$id}", "<button class='danger'>Take the motto down</button>") : '') . '</div>';
}
echo '</div><div>' . face_wars($g, $wars, $best, array_column($rows['fighter'], 'username', 'userid')) . face_roll(...gang_roll_seen($id)) . "<section class='gang-about'><h4>What they say</h4><div class='gang-desc'>" . ($about !== '' ? nl2br(text_show($about)) : "<span class='quiet'>They have not said what they stand for.</span>") . '</div>';
echo pact_record_line($id, ['kept' => (int)$rows['word'][0]['userid'], 'broken' => (int)$rows['word'][0]['level']]) . '</section>' . face_old_wars(gang_old_wars($id, 5)) . "<section><h4 id='members'>Members</h4>" . ($g['charter'] !== null && $count > 0 ? "<p class='quiet'>{$count} of them, " . ((int)$g['players'] === 0 ? 'and no player yet' : ((int)$g['players'] === 1 ? 'one a player' : "{$g['players']} of them players")) . '.</p>' : '') . ($members ? "<ul class='people'>" : "<p class='quiet'>Nobody is left in it.</p>");
$apart = real_apart("<ul class='people'>");
foreach ($members as $r) {
    $role = (int)$r['userid'] === (int)$g['gangPRESIDENT'] ? "<span class='tag gold'>President</span> " : ((int)$r['userid'] === (int)$g['gangVICEPRES'] ? "<span class='tag gold'>Vice-president</span> " : '');
    echo $apart($r) . people_row($r, "{$role}Level {$r['level']}, " . number_format((int)$r['daysingang']) . ((int)$r['daysingang'] === 1 ? ' day' : ' days') . ' in', people_state($r), '', (int)$r['userid'] === $userid);
}
echo ($members ? '</ul>' : '') . talk_pager($page, $pages, fn (int $n): string => "gangs.php?action=userlist&ID={$id}&p={$n}") . '</section></div></div>';
$h->endpage();
