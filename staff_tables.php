<?php
declare(strict_types=1);
/**
 * LMCodes: staff, money that crossed the card tables from one account to another (engine/mods/Tables.php). Like the page of shared
 * accounts it gives its reasons and does nothing by itself.
 */
global $db, $userid, $h;
require_once('sglobals.php');
staff_need('manage_punishments');
$a = in_int('a', 0, $_GET);
$b = in_int('b', 0, $_GET);
$cards = fn (array $c): string => implode(' ', array_map(fn (int $x): string => MCC_BACK_RANKS[$x % 13] . ['s', 'h', 'd', 'c'][intdiv($x, 13)], $c));

if ($a > 0 && $b > 0) {
    $names = array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (?, ?)', [$a, $b]), 'username', 'userid');
    echo staff_page_head('Hands between two players', 'The last forty hands with both of them in, with every card. Only staff see this, and it is kept ' . MCC_TABLE_KEEP . ' days.')
        . '<p>' . staff_who($a, $names[$a] ?? null) . ' and ' . staff_who($b, $names[$b] ?? null) . ". <a href='staff_tables.php'>All pairs</a></p>";
    $rows = [];
    foreach ($db->all('SELECT `h`.* FROM `v4_table_hand_of` AS `x` INNER JOIN `v4_table_hand_of` AS `y` ON `y`.`hand` = `x`.`hand` AND `y`.`userid` = ? INNER JOIN `v4_table_hands` AS `h` ON `h`.`id` = `x`.`hand` WHERE `x`.`userid` = ? ORDER BY `h`.`id` DESC LIMIT 40', [$b, $a]) as $x) {
        $d = tables_unpack($x['data']);
        $who = $log = [];
        foreach ($d['who'] as $p) {
            $who[] = e($p[0]) . ($p[1] === 0 ? ' (computer)' : '') . ' ' . $cards($p[2]) . ', ' . ($p[4] >= 0 ? '+' : '&minus;') . ($x['room'] === 'call' ? number_format(abs((int)$p[4])) . ' chips' : money_formatter(abs((int)$p[4])));
        }
        $street = -1;
        foreach ($d['log'] as [$at, $name, $did, $n]) {
            $log[] = ($at !== $street ? '<b>' . (['Before the flop', 'Flop', 'Turn', 'River'][$at] ?? '') . '.</b> ' : '') . e($name) . ' ' . e((string)$did) . ((int)$n > 0 ? ' ' . number_format((int)$n) : '');
            $street = $at;
        }
        $rows[] = [date('j M H:i', (int)$x['at']) . '<br /><small>' . tables_title($x['room']) . '</small>', $cards($d['board']) ?: 'None', implode('<br />', $who), '<details><summary>' . count($log) . ' moves</summary>' . implode(', ', $log) . '</details>'];
    }
    echo staff_table(['When', 'Board', 'Who had what', 'How it went'], $rows, 'No hands kept with both of them in. Crosstown and dice are counted, but not kept here.');
    $rows = [];
    foreach ($db->all("SELECT `c`.`id`, `c`.`starts`, `c`.`host`, `c`.`fee`, `c`.`people`, `x`.`place` AS `a_place`, `x`.`prize` AS `a_prize`, `y`.`place` AS `b_place`, `y`.`prize` AS `b_prize` FROM `v4_table_guests` AS `x`
        INNER JOIN `v4_table_guests` AS `y` ON `y`.`game` = `x`.`game` AND `y`.`userid` = ? AND `y`.`paid` > 0 INNER JOIN `v4_table_calls` AS `c` ON `c`.`id` = `x`.`game` WHERE `x`.`userid` = ? AND `x`.`paid` > 0 AND `c`.`state` = 'done' ORDER BY `c`.`starts` DESC LIMIT 20", [$b, $a]) as $x) {
        $rows[] = [date('j M H:i', (int)$x['starts']), (int)$x['host'] === $a ? e($names[$a] ?? '') : ((int)$x['host'] === $b ? e($names[$b] ?? '') : 'Player ' . (int)$x['host']), money_formatter($x['fee']) . ' from ' . (int)$x['people'],
            e($names[$a] ?? '') . ' ' . (int)$x['a_place'] . ', ' . money_formatter($x['a_prize']) . '<br />' . e($names[$b] ?? '') . ' ' . (int)$x['b_place'] . ', ' . money_formatter($x['b_prize'])];
    }
    echo '<h4>Called games with both of them in</h4>' . staff_table(['When', 'Called by', 'Entry', 'Places and prizes'], $rows, 'None.');
    $h->endpage();
    exit;
}

echo staff_page_head('Money over the card tables', 'Pairs of players with most money gone one way in ' . MCC_TABLE_KEEP . ' days. Good players win from bad ones, so look at the hands before you decide anything.');
echo "<p class='quiet'>No pair can move more than " . MCC_TABLE_PAIR . '% of the lower player&#39;s daily limit in a day, and people who share a device or an address are not dealt in together. An odd fold is one made with a strong hand, or with nothing to call.</p>';
$rows = $db->all('SELECT LEAST(`a`, `b`) AS `x`, GREATEST(`a`, `b`) AS `y`, SUM(IF(`a` < `b`, `amount`, 0)) AS `down`, SUM(IF(`a` > `b`, `amount`, 0)) AS `up`, SUM(`hands`) AS `hands`, SUM(`odd`) AS `odd`, COUNT(DISTINCT `day`) AS `days`
                  FROM `v4_table_flow` WHERE `a` > 0 AND `b` > 0 AND `day` >= ? GROUP BY `x`, `y` ORDER BY ABS(CAST(SUM(IF(`a` < `b`, `amount`, 0)) AS SIGNED) - CAST(SUM(IF(`a` > `b`, `amount`, 0)) AS SIGNED)) DESC LIMIT 40', [date('Y-m-d', time() - MCC_TABLE_KEEP * 86400)]);
$ids = array_values(array_unique(array_merge(array_map('intval', array_column($rows, 'x')), array_map('intval', array_column($rows, 'y')))));
$names = $ids ? array_column($db->all('SELECT `userid`, `username` FROM `users` WHERE `userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', $ids), 'username', 'userid') : [];
$shared = accounts_shared($ids);
$out = [];
foreach ($rows as $r) {
    $net = (int)$r['down'] - (int)$r['up'];
    [$from, $to] = $net >= 0 ? [(int)$r['x'], (int)$r['y']] : [(int)$r['y'], (int)$r['x']];
    $all = (int)$r['down'] + (int)$r['up'];
    $one = $all > 0 ? (int)round(max((int)$r['down'], (int)$r['up']) / $all * 100) : 0;
    $why = [];
    if (isset($shared["{$r['x']}-{$r['y']}"])) {
        $why[] = 'Same ' . $shared["{$r['x']}-{$r['y']}"];
    }
    if ($one >= 85 && (int)$r['hands'] >= 5) {
        $why[] = 'Nearly all one way';
    }
    if ((int)$r['odd'] >= 3 && (int)$r['odd'] * 5 >= (int)$r['hands']) {
        $why[] = 'Many odd folds';
    }
    $out[] = [staff_who($from, $names[$from] ?? null) . ' to ' . staff_who($to, $names[$to] ?? null), money_formatter(abs($net)) . "<br /><small>{$one}% one way</small>", number_format((int)$r['hands']) . '<br /><small>over ' . (int)$r['days'] . ' days</small>', (string)(int)$r['odd'],
        $why ? '<b>' . implode('<br />', $why) . '</b>' : 'Nothing odd', "<a href='staff_tables.php?a={$r['x']}&amp;b={$r['y']}'>The hands</a>"];
}
echo staff_table(['Money went', 'How much', 'Hands', 'Odd folds', 'Worth a look', ''], $out, 'No money has gone between players at the tables.');
$rows = $db->all("SELECT `c`.*, `h`.`username` AS `host_name`, `w`.`username` AS `winner_name` FROM `v4_table_calls` AS `c` LEFT JOIN `users` AS `h` ON `h`.`userid` = `c`.`host` LEFT JOIN `users` AS `w` ON `w`.`userid` = `c`.`winner` WHERE `c`.`state` = 'done' AND `c`.`winner` > 0 ORDER BY `c`.`starts` DESC LIMIT 20");
echo '<h4>The last called games</h4>' . staff_table(['When', 'Called by', 'Entry', 'Won by'], array_map(fn (array $c): array => [date('j M H:i', (int)$c['starts']), staff_who((int)$c['host'], $c['host_name']), money_formatter($c['fee']) . ' from ' . (int)$c['people'], staff_who((int)$c['winner'], $c['winner_name']) . ', ' . money_formatter($c['won'])], $rows), 'None yet.');
$h->endpage();
