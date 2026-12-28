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
    $n = fn (string $q): int => (int)$db->value($q, [], 0);
    $own = 'COALESCE(SUM(GREATEST(0, `u`.`money`) + GREATEST(0, `u`.`bankmoney`) + GREATEST(0, `u`.`cybermoney`)), 0)';
    $them = cast_ids() === [] ? '0' : implode(',', cast_ids());
    $put = fn (string $not): int => $n("SELECT SUM(`i`.`amount`) FROM `v3_investments` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`userid` AND `u`.`user_level` <> 0 WHERE `i`.`userid` {$not} IN ({$them})");
    $out = [
        'residents' => $n("SELECT {$own} FROM `users` AS `u` WHERE `u`.`user_level` = 0") + $n('SELECT SUM(`m`.`saved`) FROM `v4_resident_means` AS `m` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`userid` AND `r`.`state` = 1'),
        'harrow' => $n('SELECT `vault` FROM `v4_harrow` LIMIT 1'),
        'twelve' => $n("SELECT {$own} FROM `users` AS `u` WHERE `u`.`userid` IN ({$them})") + $put(''),
        'players' => $n("SELECT {$own} FROM `users` AS `u` WHERE `u`.`user_level` <> 0 AND `u`.`userid` NOT IN ({$them})") + $put('NOT') + $n('SELECT SUM(`cash`) FROM `v4_estate`') + $n('SELECT SUM(`vault`) FROM `v4_islands`'),
        'firms' => $n("SELECT SUM(GREATEST(0, `till`)) FROM `v4_firms` WHERE `state` <> 'closed'"),
        'gangs' => $n('SELECT SUM(GREATEST(0, `gangMONEY`)) FROM `gangs`') + $n('SELECT SUM(GREATEST(0, `kitty`)) FROM `v4_resident_gangs`'),
        'halls' => $n('SELECT SUM(`balance`) FROM `v4_hall_fund`'),
    ];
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
    foreach ($who as $k => $n) {
        $o .= '<li><b>' . MCC_ECON_MONEY[$k][0] . '</b> ' . money_formatter($n) . ' <small>' . MCC_ECON_MONEY[$k][1] . ', ' . round(100 * $n / max(1, $m['all']), 1) . "%</small><span class='bar' style='--v:" . round(100 * $n / max(1, $m['all']), 1) . "%'><i></i></span></li>";
    }
    return $o . '</ul></section>';
}
