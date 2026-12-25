<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: everybody in the game.
 */
global $db, $userid, $h;
require_once('globals.php');
const USERLIST_PAGE = 50;
$sorts = ['userid' => 'Longest here', 'username' => 'Name', 'level' => 'Level', 'money' => 'Cash', 'laston' => 'Last seen'];
$by = in_choice('by', array_keys($sorts), 'userid', $_GET);
$natural = in_array($by, ['userid', 'username'], true) ? 'asc' : 'desc';
$ord = strtolower(in_choice('ord', ['asc', 'desc', 'ASC', 'DESC'], $natural, $_GET));
$who = in_choice('who', ['all', 'players', 'residents'], 'all', $_GET);
// residents who have left town are nowhere, and are not listed
$count = $db->row('SELECT (SELECT COUNT(*) FROM `users` WHERE `user_level` <> 0) AS `players`, (SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1) AS `residents`');
$total = match ($who) { 'players' => (int)$count['players'], 'residents' => (int)$count['residents'], default => (int)$count['players'] + (int)$count['residents'] };
$where = ['players' => '`u`.`user_level` <> 0', 'residents' => '`r`.`userid` IS NOT NULL', 'all' => '(`u`.`user_level` <> 0 OR `r`.`userid` IS NOT NULL)'][$who];
$sort = $by === 'laston' ? 'COALESCE(`r`.`did_at`, `u`.`laston`)' : "`u`.`{$by}`";
$pages = max(1, (int)ceil($total / USERLIST_PAGE));
$page = min($pages, intdiv(in_int('st', 0, $_GET), USERLIST_PAGE) + 1);
$st = ($page - 1) * USERLIST_PAGE;
// $sort, $where and $ord are each one of the fixed answers above
$who_is = "SELECT `u`.`userid` FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 WHERE {$where} ORDER BY {$sort} {$ord}, `u`.`userid` LIMIT " . USERLIST_PAGE . " OFFSET {$st}";
if ($by === 'laston' && $who !== 'players') {
    // the last seen among the players and among the residents, each from a key of their own, and then the two lists as one
    $to = $st + USERLIST_PAGE;
    $folk = "SELECT `userid`, `did_at` AS `seen` FROM `v4_residents` WHERE `state` = 1 ORDER BY `did_at` {$ord}, `userid` LIMIT {$to}";
    $who_is = "SELECT `userid` FROM (" . ($who === 'all' ? "({$folk}) UNION ALL (SELECT `userid`, `laston` FROM `users` WHERE `user_level` <> 0 ORDER BY `laston` {$ord}, `userid` LIMIT {$to})" : $folk) . ") AS `both_of` ORDER BY `seen` {$ord}, `userid` LIMIT " . USERLIST_PAGE . " OFFSET {$st}";
}
$list = $db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`money`, `u`.`laston`, `u`.`donatordays`, `u`.`hospital`, `u`.`jail`, `g`.`gangPREF`, `g`.`gangID`, `g`.`gangNAME`, `r`.`starts`, `r`.`doing`, `r`.`trade`, `r`.`did_at` FROM `users` AS `u`
    LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1
    LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0 INNER JOIN ({$who_is}) AS `one` ON `one`.`userid` = `u`.`userid` ORDER BY {$sort} {$ord}, `u`.`userid`");
people_prime(array_column($list, 'userid'));
echo "<h3>Players</h3><p class='lede'>" . talk_count_people((int)$count['players'], (int)$count['residents'], fn (string $k): string => "userlist.php?who={$k}&amp;by={$by}&amp;ord={$ord}", $who) . " <a href='search.php'>Look for somebody</a> or <a href='usersonline.php'>see who is about</a>.</p><nav class='tabs' aria-label='Sort by'>";
foreach ($sorts as $k => $label) {
    $turn = $k === $by ? ($ord === 'asc' ? 'desc' : 'asc') : (in_array($k, ['userid', 'username'], true) ? 'asc' : 'desc');
    echo "<a href='userlist.php?who={$who}&amp;by={$k}&amp;ord={$turn}'" . ($k === $by ? " class='on' aria-current='true' title='Turn the order round'" : '') . ">{$label}" . ($k === $by ? ($ord === 'asc' ? ' &uarr;' : ' &darr;') : '') . '</a>';
}
echo "</nav><ol class='people' start='" . ($st + 1) . "'>";
foreach ($list as $r) {
    echo people_row($r, "Level {$r['level']}" . ($r['gangID'] !== null ? ", <a href='gangs.php?action=view&amp;ID={$r['gangID']}'>" . gang_show($r['gangNAME']) . '</a>' : '') . ", #{$r['userid']}", '<b>' . money_formatter((int)$r['money']) . '</b>' . ($r['starts'] === null ? people_status($r) : "<span class='st'>" . e(resident_doing($r)) . '</span>'), '', (int)$r['userid'] === $userid);
}
echo '</ol>' . talk_pager($page, $pages, fn (int $n): string => 'userlist.php?st=' . ($n - 1) * USERLIST_PAGE . "&who={$who}&by={$by}&ord={$ord}");
$h->endpage();
