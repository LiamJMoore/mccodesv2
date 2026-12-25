<?php
// Grew out of MCCodes v2 by Dabomstew & ColdBlooded, used under the MIT licence (see LICENSE).
declare(strict_types=1);
/**
 * LMCodes: finding people. The search is in the address, so it can be kept. The work is in engine/mods/Seek.php.
 * searchname.php and searchlocation.php are older addresses for it.
 */
global $db, $ir, $userid, $h;
require_once('globals.php');
$q = seek_asked($_GET);
$wanted = (int)($q['city'] ?? 0);
$cities = [];
foreach ($db->all('SELECT `cityid`, `cityname` FROM `cities` WHERE `cityminlevel` <= ? OR `cityid` IN (?, ?) ORDER BY `cityminlevel`, `cityid`', [(int)$ir['level'], (int)$ir['location'], $wanted]) as $c) {
    $cities[(int)$c['cityid']] = text_show($c['cityname']);
}
echo '<h3>Find somebody</h3>' . people_tabs('search.php') . seek_form($q, $cities);

if ($q === null) {
    echo '<h4>Or start from here</h4>' . seek_ready($ir);
    $seen = $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `u`.`user_level` FROM `contactlist` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`cl_ADDED` WHERE `c`.`cl_ADDER` = ? ORDER BY ' . real_first_sql('u') . ', `u`.`laston` DESC LIMIT 8', [$userid]);
    if ($seen) {
        people_prime(array_column($seen, 'userid'));
        echo "<h4>Your contacts</h4><ul class='people'>" . implode('', array_map(fn (array $r): string => people_row($r, "Level {$r['level']}", people_status($r)), $seen)) . '</ul>';
    }
    echo "<p class='quiet'>There is also <a href='userlist.php'>the whole list</a>, and <a href='usersonline.php'>who is online</a>.</p>";
    $h->endpage();
    exit;
}

$gangs = isset($q['gang']) ? seek_gangs($q['gang']) : [];
$town = $wanted > 0 ? ($cities[$wanted] ?? null) : null;
$ids = $wanted > 0 && $town === null ? [] : seek_ids($q, $userid, $gangs);
$more = count($ids) > MCC_SEEK_MOST;
$ids = array_slice($ids, 0, MCC_SEEK_MOST);
$n = count($ids);
// a name no player has: whoever of the residents has it is on the same page
$folk = $n === 0 && isset($q['name']) && !isset($q['folk']) && ($wanted === 0 || $town !== null) ? seek_ids(['folk' => 'residents'] + $q, $userid, $gangs) : [];
$pages = max(1, (int)ceil($n / MCC_SEEK_PAGE));
$page = min($pages, max(1, in_int('p', 1, $_GET)));
echo "<section class='seek-found' aria-label='Who was found'><header><h4>" . ($more ? 'More than ' . MCC_SEEK_MOST : ($n === 0 ? ($folk ? 'No player by that name' : 'Nobody') : number_format($n))) . ($n === 1 ? ' person' : ($n === 0 ? '' : ' people')) . '</h4><p>' . ($n > 1 ? (($q['folk'] ?? '') === 'all' ? 'players first, ' : '') . MCC_SEEK_SORTS[seek_sort($q)][2] : '') . '</p></header>'
    . seek_chips($q, $gangs, $town);
if ($n === 0) {
    echo match (true) {
        $wanted > 0 && $town === null => talk_empty('map', 'No such city', 'Pick one from the card.'),
        isset($q['gang']) && !$gangs => talk_empty('users', 'No gang by that name', "Try fewer letters, or look through <a href='gangcentral.php'>the gangs</a>."),
        $folk !== [] => '',
        isset($q['name']) => talk_empty('search', 'Nobody by that name', 'Try fewer letters. They may also have changed it.'),
        isset($q['seen'], $q['folk']) && $q['folk'] === 'residents' => talk_empty('users', 'They are not seen', "Nobody keeps a time for residents. Take that off, or look at <a href='usersonline.php'>who of them is up</a>."),
        default => talk_empty('search', 'Nobody fits that', 'Take something off and look again.'),
    };
    if ($folk) {
        $rows = seek_rows(array_slice($folk, 0, MCC_SEEK_FEW), $userid);
        people_prime(array_column($rows, 'userid'));
        $notes = notes_about($userid, array_column($rows, 'userid'));
        echo real_list($rows, fn (array $r): string => seek_row($r, $userid, $notes[(int)$r['userid']] ?? null))
            . (count($folk) > MCC_SEEK_FEW ? "<p class='seek-also'><a class='btn ghost' href='" . e(seek_url($q, ['folk' => 'residents'])) . "'>" . (count($folk) > MCC_SEEK_MOST ? 'More of them' : 'All ' . count($folk) . ' of them') . '</a></p>' : '');
    } elseif (!isset($q['folk']) && !isset($q['name'])) {
        echo "<p class='seek-also'><a class='btn ghost' href='" . e(seek_url($q, ['folk' => 'all'])) . "'>Look among the residents too</a></p>";
    }
} else {
    $rows = seek_rows(array_slice($ids, ($page - 1) * MCC_SEEK_PAGE, MCC_SEEK_PAGE), $userid);
    people_prime(array_column($rows, 'userid'));
    $notes = notes_about($userid, array_column($rows, 'userid'));
    $line = fn (array $r): string => seek_row($r, $userid, $notes[(int)$r['userid']] ?? null);
    echo (($q['folk'] ?? '') === 'all' ? real_list($rows, $line) : "<ul class='people'>" . implode('', array_map($line, $rows)) . '</ul>') . talk_pager($page, $pages, fn (int $p): string => seek_url($q, ['p' => $p]));
}
echo "<ul class='seek-small'>" . ($more ? '<li>Only the first ' . MCC_SEEK_MOST . ' are listed. Ask for something more exact to see the rest.</li>' : '')
    . (isset($q['city']) ? '<li>People who are travelling, lying low or have a price on their head are left out of a search by city. Nobody will say where they are.</li>' : '')
    . ($n > 0 ? "<li>To keep this search, bookmark <a href='" . e(seek_url($q)) . "'>its address</a>.</li>" : '') . '</ul></section>';
$h->endpage();
