<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: everybody in the game. It opens on the players, whoever was here last at the top. With the residents in it too, the players
 * still come first, in every order and either way round (engine/mods/RealFirst.php).
 */
global $db, $userid, $h;
require_once('globals.php');
const USERLIST_PAGE = 50;
$sorts = ['laston' => 'Last seen', 'level' => 'Level', 'money' => 'Cash', 'username' => 'Name', 'userid' => 'Longest here'];
$by = in_choice('by', array_keys($sorts), 'laston', $_GET);
$natural = in_array($by, ['userid', 'username'], true) ? 'asc' : 'desc';
$ord = strtolower(in_choice('ord', ['asc', 'desc', 'ASC', 'DESC'], $natural, $_GET));
$who = folk_asked();
// residents who have left town are nowhere, and are not listed
$count = ['players' => (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `user_level` <> 0' . cast_not_sql('`userid`')), 'residents' => resident_here_told()];
// the Twelve stand among the players, marked, and are not in the number of them
$shown = ['players' => $count['players'] + cast_here(), 'residents' => $count['residents']];
$total = $who === 'all' ? $shown['players'] + $shown['residents'] : $shown[$who];
$pages = max(1, (int)ceil($total / USERLIST_PAGE));
$page = min($pages, intdiv(in_int('st', 0, $_GET), USERLIST_PAGE) + 1);
$st = ($page - 1) * USERLIST_PAGE;
// The numbers first, each kind by a key of its own, and then the rows of those fifty. $by and $ord are each one of the fixed answers above.
$ids = $who === 'residents' ? [] : array_column($db->all("SELECT `u`.`userid` FROM `users` AS `u` WHERE `u`.`user_level` <> 0" . cast_gone_sql() . " ORDER BY `u`.`{$by}` {$ord}, `u`.`userid` LIMIT " . USERLIST_PAGE . " OFFSET {$st}"), 'userid');
$room = $who === 'players' ? 0 : USERLIST_PAGE - count($ids);
if ($room > 0) {
    $from = $who === 'all' ? max(0, $st - $shown['players']) : $st;
    $ids = [...$ids, ...array_column($db->all(match ($by) {
        'laston' => "SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 ORDER BY `r`.`did_at` {$ord}, `r`.`userid` {$ord}",
        'userid' => "SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 ORDER BY `r`.`userid` {$ord}",
        default => "SELECT `u`.`userid` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 WHERE `u`.`user_level` = 0 ORDER BY `u`.`{$by}` {$ord}, `u`.`userid`",
    } . " LIMIT {$room} OFFSET {$from}"), 'userid')];
}
$list = $ids ? $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`money`, `u`.`laston`, `u`.`donatordays`, `u`.`hospital`, `u`.`jail`, `u`.`user_level`, `g`.`gangID`, `g`.`gangNAME`, `r`.`starts`, `r`.`doing`, `r`.`trade`, `r`.`did_at` FROM `users` AS `u`
    LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` AND `u`.`gang` > 0 WHERE `u`.`userid` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) : [];
$at = array_flip($ids);
usort($list, fn (array $a, array $b): int => $at[$a['userid']] <=> $at[$b['userid']]);
people_prime($ids);
$url = fn (string $w, string $k, string $o): string => "userlist.php?who={$w}&amp;by={$k}&amp;ord={$o}";
echo '<h3>' . MCC_FOLK[$who] . "</h3><p class='lede'>" . ($who === 'players' ? '' : 'Residents are played by the computer, and marked. ') . "<a href='search.php'>Look for somebody</a> or <a href='usersonline.php'>see who is about</a>." . ($who === 'residents' ? '' : cast_say()) . '</p>'
    . folk_tabs($who, fn (string $w): string => $url($w, $by, $ord), $count) . "<nav class='ul-by' aria-label='Sort by'>";
foreach ($sorts as $k => $label) {
    $turn = $k === $by ? ($ord === 'asc' ? 'desc' : 'asc') : (in_array($k, ['userid', 'username'], true) ? 'asc' : 'desc');
    echo "<a href='" . $url($who, $k, $turn) . "'" . ($k === $by ? " class='on' aria-current='true' title='Turn the order round'" : '') . ">{$label}" . ($k === $by ? ($ord === 'asc' ? ' &uarr;' : ' &darr;') : '') . '</a>';
}
$about = function (array $r): string {
    if ($r['starts'] !== null) {
        return "<span class='st'>" . e(resident_doing($r)) . '</span>';
    }
    $quiet = (int)$r['hospital'] <= 0 && (int)$r['jail'] <= 0 && (int)$r['laston'] <= time() - MCC_ONLINE_SECONDS;
    return $quiet ? "<span class='st'>" . ((int)$r['laston'] > 0 ? talk_ago((int)$r['laston']) : 'Not seen yet') . '</span>' : people_status($r);
};
$line = fn (array $r): string => people_row($r, "Level {$r['level']}" . ($r['gangID'] !== null ? ", <a href='gangs.php?action=view&amp;ID={$r['gangID']}'>" . gang_show(resident_plain((string)$r['gangNAME'])) . '</a>' : '') . ", #{$r['userid']}", '<b>' . money_formatter((int)$r['money']) . '</b>' . $about($r), '', (int)$r['userid'] === $userid);
echo '</nav>' . ($who === 'all' ? real_list($list, $line, "<ol class='people'>") : "<ol class='people'>" . implode('', array_map($line, $list)) . '</ol>')
    . talk_pager($page, $pages, fn (int $n): string => 'userlist.php?st=' . ($n - 1) * USERLIST_PAGE . "&who={$who}&by={$by}&ord={$ord}");
$h->endpage();
