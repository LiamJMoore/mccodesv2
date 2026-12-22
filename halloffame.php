<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: the hall of fame. What a player's stats are stays their own business: the stat boards show the order only.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
const HOF_PLACES = 20;
/** board => [its name, the SQL it is ordered by, whether the number may be shown]. $_GET only ever picks a key. */
const HOF_BOARDS = [
    'level' => ['Level', '`u`.`level`', true], 'money' => ['Cash', '`u`.`money`', true], 'crystals' => ['Crystals', '`u`.`crystals`', true], 'respect' => ['Gang respect', '', true],
    'total' => ['All stats', '(`s`.`strength` + `s`.`agility` + `s`.`guard` + `s`.`labour` + `s`.`IQ`)', false], 'strength' => ['Strength', '`s`.`strength`', false], 'agility' => ['Agility', '`s`.`agility`', false],
    'guard' => ['Guard', '`s`.`guard`', false], 'labour' => ['Labour', '`s`.`labour`', false], 'iq' => ['IQ', '`s`.`IQ`', false],
];
const HOF_WHO = ['all' => ['Everybody', ''], 'nodon' => ['Not members', 'AND `u`.`donatordays` = 0'], 'don' => ['Members', 'AND `u`.`donatordays` > 0']];
$board = in_choice('action', array_keys(HOF_BOARDS), 'level', $_GET);
$who = in_choice('filter', array_keys(HOF_WHO), 'all', $_GET);
[$title, $by, $open] = HOF_BOARDS[$board];
echo "<h3>Hall of fame</h3><nav class='tabs' aria-label='Board'>";
foreach (HOF_BOARDS as $k => [$label]) {
    echo "<a href='halloffame.php?action={$k}&amp;filter={$who}'" . ($k === $board ? " class='on' aria-current='page'" : '') . ">{$label}</a>";
}
echo '</nav>';
$show = fn (array $r): string => match ($board) {
    'money' => money_formatter((int)$r['score']), 'level' => 'Level ' . number_format((int)$r['score']), 'crystals' => number_format((int)$r['score']) . ' crystals', default => number_format((int)$r['score']) . ' respect',
};
if ($board === 'respect') {
    $list = $db->all('SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangRESPECT` AS `score`, `u`.`userid`, `u`.`username` FROM `gangs` AS `g` LEFT JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` WHERE `g`.`gangID` NOT IN (SELECT `gang` FROM `v4_resident_gangs`) ORDER BY `g`.`gangRESPECT` DESC, `g`.`gangID` LIMIT ' . HOF_PLACES);
    if (!$list) {
        echo talk_empty('users', 'No gangs', "The first one gets the wall to itself. <a href='creategang.php'>Start it</a>.");
        $h->endpage();
        exit;
    }
    people_prime(array_column($list, 'userid'));
    echo "<ol class='people hof'>";
    foreach ($list as $i => $r) {
        echo '<li' . ((int)$r['gangID'] === (int)$ir['gang'] ? " class='me'" : '') . "><b class='hof-n'>" . ($i + 1) . '</b>' . ($r['userid'] !== null ? art_face_img((int)$r['userid'], 44) : '') . "<div class='pp-who'><a href='gangs.php?action=view&amp;ID={$r['gangID']}'>" . gang_show($r['gangNAME']) . '</a><small>'
            . ($r['userid'] !== null ? 'Led by ' . people_name((int)$r['userid'], $r['username']) : 'Nobody leads it') . "</small></div><div class='pp-right'><b>" . number_format((int)$r['score']) . '</b><small>respect</small></div></li>';
    }
    echo '</ol>';
    $h->endpage();
    exit;
}
echo "<p class='hof-who'>";
foreach (HOF_WHO as $k => [$label]) {
    echo "<a href='halloffame.php?action={$board}&amp;filter={$k}'" . ($k === $who ? " aria-current='true'" : '') . ">{$label}</a>";
}
echo '</p>';
// $by and the filter are the fixed SQL above
$from = 'FROM `users` AS `u` ' . ($open ? '' : 'INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` ');
$where = 'WHERE `u`.`user_level` <> 0 ' . HOF_WHO[$who][1] . staff_off_boards('u');
$list = $db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `g`.`gangPREF`, {$by} AS `score` {$from} LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0 {$where} ORDER BY `score` DESC, `u`.`userid` LIMIT " . HOF_PLACES);
if (!$list) {
    echo talk_empty('trophy', 'Nobody qualifies', "Try <a href='halloffame.php?action={$board}'>everybody</a>.");
    $h->endpage();
    exit;
}
people_prime(array_column($list, 'userid'));
echo "<ol class='podium'>";
foreach (array_slice($list, 0, 3) as $i => $r) {
    echo "<li class='p" . ($i + 1) . ((int)$r['userid'] === $userid ? ' me' : '') . "'><a href='viewuser.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], $i === 0 ? 112 : 84) . '<b>' . people_name((int)$r['userid'], $r['username']) . '</b><small>' . ($open ? $show($r) : "Level {$r['level']}") . "</small></a><span class='step'>" . ($i + 1) . '</span></li>';
}
echo '</ol>';
if (count($list) > 3) {
    echo "<ol class='people hof' start='4'>";
    foreach (array_slice($list, 3) as $i => $r) {
        echo people_row($r, $board === 'level' ? e(profile_rank((int)$r['level'])) : "Level {$r['level']}", $open ? '<b>' . ($board === 'money' ? money_formatter((int)$r['score']) : number_format((int)$r['score'])) . '</b>' : '', "<b class='hof-n'>" . ($i + 4) . '</b>', (int)$r['userid'] === $userid);
    }
    echo '</ol>';
}
if (!in_array($userid, array_map('intval', array_column($list, 'userid')), true)) {
    $mine = $db->value("SELECT {$by} {$from} {$where} AND `u`.`userid` = ?", [$userid]);
    if ($mine !== null) {
        $place = 1 + (int)$db->value("SELECT COUNT(*) {$from} {$where} AND ({$by} > ? OR ({$by} = ? AND `u`.`userid` < ?))", [$mine, $mine, $userid]);
        echo "<p class='hof-you'>You are number <b>" . number_format($place) . '</b>. The wall has room for ' . HOF_PLACES . '.</p>';
    }
}
$h->endpage();
