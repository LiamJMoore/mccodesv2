<?php
declare(strict_types=1);

/**
 * LMCodes: four figures that say whether players' money is sound, on the staff dashboard. Worked out once a day, from days
 * that are over, by whoever opens the page first, and kept in a setting. Residents are in them only for what they paid players.
 */

/** The kinds of line in v4_resident_book that are money a player got from a resident. */
const MCC_RESIDENT_TO_PLAYERS = ['bought', 'bids', 'jobs', 'races', 'bounties', 'posts', 'rent', 'sides'];
const MCC_MONEY_WEEK = 7;                  // days the first two figures are over
const MCC_MONEY_SEEN = 14;                 // days within which a player has been about, for the third
const MCC_MONEY_SHARE = [3, 10, 15];       // percent of what players make that should come from residents: from, to, and too much
const MCC_MONEY_FULL = 90;                 // percent of a day's limit that counts as having reached it: the last thing hardly ever fits exactly

/** ['day', 'days' => how many had any money in them, 'made', 'spent', 'paid' => by residents, 'median' => in days of work, or null, 'seen', 'full', 'sold']. */
function city_money_facts(?int $now = null): array
{
    global $db, $set;
    $now ??= time();
    $today = date('Y-m-d', $now);
    $kept = json_decode((string)($set['engine_money_facts'] ?? ''), true);
    if (is_array($kept) && ($kept['day'] ?? '') === $today) {
        return $kept;
    }
    $days = array_slice(city_money(14, $now), -1 - MCC_MONEY_WEEK, MCC_MONEY_WEEK, true);        // not today, which is not over
    $yesterday = (string)array_key_last($days);
    $have = [];
    foreach ($db->all('SELECT `level`, GREATEST(0, `money`) + GREATEST(0, `bankmoney`) + GREATEST(0, `cybermoney`) AS `has` FROM `users` WHERE `user_level` <> 0 AND `laston` > ?' . cast_not_sql('`userid`'), [$now - MCC_MONEY_SEEN * 86400]) as $u) {
        $have[] = (float)$u['has'] / max(1.0, ordinary_day((int)$u['level']));
    }
    sort($have);
    $n = count($have);
    $sold = $db->all('SELECT `s`.`spent`, `u`.`level` FROM `v4_resident_sales` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`day` = ? AND `s`.`spent` > 0', [$yesterday]);
    $facts = ['day' => $today, 'days' => count(array_filter($days, fn (array $d): bool => $d['made'] + $d['spent'] > 0)), 'made' => array_sum(array_column($days, 'made')), 'spent' => array_sum(array_column($days, 'spent')),
        'paid' => (int)$db->value('SELECT COALESCE(SUM(`money`), 0) FROM `v4_resident_book` WHERE `day` BETWEEN ? AND ? AND `kind` IN (' . implode(', ', array_fill(0, count(MCC_RESIDENT_TO_PLAYERS), '?')) . ')', [(string)array_key_first($days), $yesterday, ...MCC_RESIDENT_TO_PLAYERS], 0),
        'median' => $n === 0 ? null : round(($have[intdiv($n - 1, 2)] + $have[intdiv($n, 2)]) / 2, 1), 'seen' => $n,
        'full' => count(array_filter($sold, fn (array $s): bool => (int)$s['spent'] * 100 >= resident_cap((int)$s['level']) * MCC_MONEY_FULL)), 'sold' => count($sold)];
    setting_put('engine_money_facts', (string)json_encode($facts));
    return $facts;
}

/** What residents paid, as a percentage of what players made. */
function city_money_share(array $f): float
{
    return round(min(100, max(0, $f['paid']) * 100 / max(1, $f['made'], $f['paid'])), 1);
}

/** The four of them, as a column of the dashboard. */
function city_money_panel(): string
{
    $f = city_money_facts();
    $line = fn (string $what, string $value, string $note): string => "<div><dt>{$what}</dt><dd>{$value} <small>{$note}</small></dd></div>";
    $share = city_money_share($f);
    [$from, $to, $most] = MCC_MONEY_SHARE;
    $none = $f['days'] === 0;
    return "<section class='db-money'><h4>Players&#39; money</h4><dl>"
        . $line('Made against spent', $none ? 'No day yet' : ($f['spent'] > 0 ? number_format($f['made'] / $f['spent'], 2) . ' to 1' : 'None spent'), $none ? 'the first is over at midnight' : '$' . dash_short($f['made']) . ' made and $' . dash_short($f['spent']) . ' spent for good, the last ' . MCC_MONEY_WEEK . ' days')
        . $line('Paid by residents', $none ? 'No day yet' : $share . '%' . ($share > $most ? " <span class='tag bad'>Too much</span>" : ''), "of what players made. {$from}% to {$to}% is about right, over {$most}% is living off them")
        . $line('Put by', $f['median'] === null ? 'Nobody' : number_format($f['median'], 1) . ' days of work', 'cash and banks of the player in the middle, of ' . number_format($f['seen']) . ' seen in ' . MCC_MONEY_SEEN . ' days')
        . $line('Sold out to residents', number_format($f['full']), 'at or near their limit yesterday, of ' . number_format($f['sold']) . ' who sold to them')
        . '</dl></section>';
}
