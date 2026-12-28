<?php
declare(strict_types=1);

/**
 * LMCodes: all the money there is, whoever has it: players, residents, the Twelve, companies, gangs, City Halls and Old Man Harrow. Counted at most every MCC_ECON_MONEY_EVERY seconds, by whoever looks,
 * and kept in the setting `econ_money`. Money only: houses, shares, gold and goods are worth what somebody pays for them.
 */
const MCC_ECON_MONEY_EVERY = 600;
const MCC_ECON_MONEY = [
    'residents' => ['Residents', 'in pockets and put by'], 'harrow' => ['Old Man Harrow', 'in the vault'], 'twelve' => ['The Twelve', 'in pockets, banks and investments'], 'players' => ['Players', 'in pockets, banks, investments and safes at home'],
    'firms' => ['Companies', 'in the till'], 'gangs' => ['Gangs', 'in vaults and kitties'], 'halls' => ['City Halls', 'in the city funds'],
];

/** [who => dollars], 'at' and 'was' (the total a day or so ago, or 0). */
function econ_money(?int $now = null): array
{
    global $db, $set;
    $now ??= time();
    $kept = json_decode((string)($set['econ_money'] ?? ''), true);
    if (is_array($kept) && $kept['at'] > $now - MCC_ECON_MONEY_EVERY && $kept['at'] <= $now) {
        return $kept;
    }
    $own = 'COALESCE(SUM(GREATEST(0, `u`.`money`) + GREATEST(0, `u`.`bankmoney`) + GREATEST(0, `u`.`cybermoney`)), 0)';
    $them = cast_ids() === [] ? '0' : implode(',', cast_ids());
    $put = fn (string $not): string => "(SELECT COALESCE(SUM(`i`.`amount`), 0) FROM `v3_investments` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`userid` AND `u`.`user_level` <> 0 WHERE `i`.`userid` {$not} IN ({$them}))";
    $sum = fn (string $what, string $from): string => "(SELECT COALESCE(SUM(GREATEST(0, {$what})), 0) FROM {$from})";
    // in one question: whoever opens the page waits for it once
    $ask = [
        'residents' => "(SELECT {$own} FROM `users` AS `u` WHERE `u`.`user_level` = 0) + " . $sum('`m`.`saved`', '`v4_resident_means` AS `m` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`userid` AND `r`.`state` = 1'),
        'harrow' => $sum('`vault`', '`v4_harrow`'),
        'twelve' => "(SELECT {$own} FROM `users` AS `u` WHERE `u`.`userid` IN ({$them})) + " . $put(''),
        'players' => "(SELECT {$own} FROM `users` AS `u` WHERE `u`.`user_level` <> 0 AND `u`.`userid` NOT IN ({$them})) + " . $put('NOT') . ' + ' . $sum('`cash`', '`v4_estate`') . ' + ' . $sum('`vault`', '`v4_islands`'),
        'firms' => $sum('`till`', "`v4_firms` WHERE `state` <> 'closed'"),
        'gangs' => $sum('`gangMONEY`', '`gangs`') . ' + ' . $sum('`kitty`', '`v4_resident_gangs`'),
        'halls' => $sum('`balance`', '`v4_hall_fund`'),
    ];
    $out = array_map(intval(...), $db->row('SELECT ' . implode(', ', array_map(fn (string $k, string $q): string => "{$q} AS `{$k}`", array_keys($ask), $ask))));
    $all = array_sum($out);
    // what it was at the last count of the day before, to say where it is going
    $day = intdiv($now, 86400);
    $same = is_array($kept) && intdiv((int)$kept['at'], 86400) === $day;
    $was = $same ? (int)($kept['was'] ?? 0) : (is_array($kept) ? (int)$kept['all'] : 0);
    $out += ['all' => $all, 'was' => $was, 'at' => $now];
    setting_put('econ_money', json_encode($out));
    return $out;
}

function econ_money_html(): string
{
    $m = econ_money();
    $who = array_intersect_key($m, MCC_ECON_MONEY);
    arsort($who);
    $o = "<section class='ec-all'><h4>All the money there is</h4><p class='h'><b>" . money_formatter($m['all']) . '</b></p><p>' . ($m['was'] > 0 && $m['was'] !== $m['all'] ? money_formatter(abs($m['all'] - $m['was'])) . ($m['all'] > $m['was'] ? ' more' : ' less') . ' than at the last count before today. ' : '')
        . 'Everybody together: players, residents and whoever has a vault. Houses, shares, gold and goods are not in it.</p><ul class="plain">';
    if (rock_safe((int)($GLOBALS['userid'] ?? 0)) && harrow()['cavern'] > 0) {          // for one pair of eyes: to everybody else it has gone, and nobody can say where
        $o = substr($o, 0, -strlen('<ul class="plain">')) . '<p>And ' . money_formatter(harrow()['cavern']) . ' under Blackfin Rock, which only you can see.</p><ul class="plain">';
    }
    foreach ($who as $k => $n) {
        $o .= '<li><b>' . MCC_ECON_MONEY[$k][0] . '</b> ' . money_formatter($n) . ' <small>' . MCC_ECON_MONEY[$k][1] . ', ' . round(100 * $n / max(1, $m['all']), 1) . "%</small><span class='bar' style='--v:" . round(100 * $n / max(1, $m['all']), 1) . "%'><i></i></span></li>";
    }
    return $o . '</ul></section>';
}
