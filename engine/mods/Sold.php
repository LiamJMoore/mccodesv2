<?php
declare(strict_types=1);

/**
 * LMCodes: what things really sell for. Every sale between two people for money is noted here in the same transaction as the
 * sale: the item market, the stalls, the auction house and buying orders. Out of it come a usual price, the two prices most
 * sales lie between, and a line of the last four weeks, shown beside selling, beside buying and on the item's own page.
 *
 * NOT MOVED BY ONE SILLY SALE. The usual price is the middle one, not the average: half the sales were dearer and half cheaper.
 * Two people count once a day for one thing, whichever of them sells, however much they push to and fro and however many they sell at once;
 * and two accounts that share a device or an address (accounts_shared) not at all, so that nobody makes a price with themselves.
 * Under MCC_SOLD_LEAST such sales in four weeks no usual price is named at all; the page says what the last one was and that it was one.
 * Deals of residents among themselves are not noted, nor are sales for gold.
 *
 * SIZE. v4_sold has a row for a thing, a day and a step of price of about a tenth, so a busy thing has a handful a day whatever is
 * sold. v4_sold_now keeps the answer for each thing until it is sold again or the day turns: a page asks one query for any
 * number of things, and one more when several have to be worked out again. Lines go after MCC_SOLD_KEEP days.
 */
const MCC_SOLD_DAYS = 28;                  // the weeks the usual price is made from, and the line shows
const MCC_SOLD_KEEP = 35;                  // days a line is kept
const MCC_SOLD_LEAST = 3;                  // sales (pairs of people, a day) before a price is called usual
const MCC_SOLD_POOL = 5;                   // each point of the line is the middle price of this many days
const MCC_SOLD_WILD = 11;                  // steps from the usual price (three times, or a third) past which a sale is left out of the line

/** Note a sale: $qty of a thing at $each, in money. Call it last inside the transaction of the sale. */
function sold_note(int $item, int $seller, int $buyer, int $qty, int $each): void
{
    global $db;
    if ($qty < 1 || $each < 1 || (int)$db->value('SELECT MAX(`user_level` <> 0) FROM `users` WHERE `userid` IN (?, ?)', [$seller, $buyer], 0) === 0 || accounts_shared([$seller, $buyer]) !== []) {
        return;
    }
    $day = date('Y-m-d');
    $new = $db->exec('INSERT IGNORE INTO `v4_sold_pairs` (`day`, `item`, `seller`, `buyer`) VALUES (?, ?, ?, ?)', [$day, $item, min($seller, $buyer), max($seller, $buyer)]) === 1 ? 1 : 0;
    $db->run('INSERT INTO `v4_sold` (`item`, `day`, `step`, `pairs`, `n`, `money`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `pairs` = `pairs` + VALUES(`pairs`), `n` = `n` + VALUES(`n`), `money` = `money` + VALUES(`money`)',
        [$item, $day, (int)floor(log($each) * 10), $new, $qty, $qty * $each]);
    $db->exec('UPDATE `v4_sold_now` SET `made` = 0 WHERE `item` = ?', [$item]);
    unset($GLOBALS['mcc_sold'][$item]);
}

/** The price at a share of the way through these rows, cheapest first, each weighing as many as its pairs. 0 when there are none. */
function sold_at(array $rows, float $share): int
{
    $by = [];
    foreach ($rows as $r) {
        if ((int)$r['pairs'] > 0) {
            $s = (int)$r['step'];
            $by[$s] = [($by[$s][0] ?? 0) + (int)$r['pairs'], ($by[$s][1] ?? 0) + (int)$r['n'], ($by[$s][2] ?? 0) + (int)$r['money']];
        }
    }
    ksort($by);
    $want = array_sum(array_column($by, 0)) * $share;
    $n = 0;
    foreach ($by as [$pairs, $things, $money]) {
        if (($n += $pairs) >= $want) {
            return max(1, (int)round($money / $things));
        }
    }
    return 0;
}

/** What one thing's rows of the last weeks say. $rows: day, step, pairs, n, money. */
function sold_sum(array $rows, ?int $now = null): array
{
    $now ??= time();
    $noon = (int)strtotime('noon', $now);
    $days = [];
    for ($i = MCC_SOLD_DAYS - 1; $i >= 0; $i--) {
        $days[] = date('Y-m-d', $noon - $i * 86400);
    }
    $rows = array_values(array_filter($rows, fn (array $r): bool => (string)$r['day'] >= $days[0] && (int)$r['n'] > 0));
    usort($rows, fn (array $a, array $b): int => $a['day'] <=> $b['day']);
    $out = ['each' => 0, 'low' => 0, 'high' => 0, 'sales' => (int)array_sum(array_column($rows, 'pairs')), 'n' => (int)array_sum(array_column($rows, 'n')), 'last' => 0, 'line' => [], 'bars' => []];
    if (!$rows) {
        return $out;
    }
    $end = end($rows);
    $out['last'] = max(1, (int)round((int)$end['money'] / (int)$end['n']));
    if ($out['sales'] < MCC_SOLD_LEAST) {
        return $out;
    }
    $out['each'] = sold_at($rows, 0.5);
    $out['low'] = min($out['each'], sold_at($rows, 0.2));
    $out['high'] = max($out['each'], sold_at($rows, 0.8));
    $mid = (int)floor(log($out['each']) * 10);
    $was = 0;
    foreach ($days as $i => $day) {
        $from = $days[max(0, $i - MCC_SOLD_POOL + 1)];
        $was = sold_at(array_filter($rows, fn (array $r): bool => $r['day'] >= $from && $r['day'] <= $day && abs((int)$r['step'] - $mid) <= MCC_SOLD_WILD), 0.5) ?: $was;
        $out['line'][] = $was;
        $out['bars'][] = (int)array_sum(array_column(array_filter($rows, fn (array $r): bool => $r['day'] === $day), 'n'));
    }
    return $out;
}

/**
 * What these things usually sell for: item => ['each' (0: too few sales to say), 'low', 'high', 'sales', 'n' => things sold, 'last', 'line' => a price for each of
 * the last 28 days (0 before the first sale), 'bars' => things sold on each]. One query for any number, and one more when some have to be worked out again.
 */
function sold_usual(array $items): array
{
    global $db;
    $have = &$GLOBALS['mcc_sold'];
    $have ??= [];
    $items = array_values(array_unique(array_filter(array_map('intval', $items))));
    $ask = array_values(array_diff($items, array_keys($have)));
    sort($ask);
    if ($ask) {
        $marks = fn (array $of): string => implode(', ', array_fill(0, count($of), '?'));
        // one question for both: the answer that was kept, or, for a thing without one from today, its sales of the last weeks
        $by = [];
        foreach ($db->all('SELECT `i`.`itmid`, `w`.`item` AS `kept`, `w`.`each_n`, `w`.`low`, `w`.`high`, `w`.`sales`, `w`.`n` AS `things`, `w`.`last`, `w`.`line`, `s`.`day`, `s`.`step`, `s`.`pairs`, `s`.`n`, `s`.`money` FROM `items` AS `i`
                LEFT JOIN `v4_sold_now` AS `w` ON `w`.`item` = `i`.`itmid` AND `w`.`made` >= ? LEFT JOIN `v4_sold` AS `s` ON `w`.`item` IS NULL AND `s`.`item` = `i`.`itmid` AND `s`.`day` > ? WHERE `i`.`itmid` IN (' . $marks($ask) . ')',
                [(int)strtotime('today'), date('Y-m-d', (int)strtotime('noon') - MCC_SOLD_DAYS * 86400), ...$ask]) as $r) {
            $item = (int)$r['itmid'];
            if ($r['kept'] !== null) {
                $l = json_decode((string)$r['line'], true) ?: [[], []];
                $have[$item] = ['each' => (int)$r['each_n'], 'low' => (int)$r['low'], 'high' => (int)$r['high'], 'sales' => (int)$r['sales'], 'n' => (int)$r['things'], 'last' => (int)$r['last'], 'line' => $l[0], 'bars' => $l[1]];
                continue;
            }
            $by[$item] ??= [];
            if ($r['day'] !== null) {
                $by[$item][] = $r;
            }
        }
        foreach (array_diff($ask, array_keys($have), array_keys($by)) as $gone) {
            $have[$gone] = sold_sum([]);                      // a thing that is no longer in the city
        }
        if ($by) {
            ksort($by);
            $v = [];
            foreach ($by as $item => $rows) {
                $s = $have[$item] = sold_sum($rows);
                array_push($v, $item, time(), $s['each'], $s['low'], $s['high'], $s['sales'], $s['n'], $s['last'], json_encode([$s['line'], $s['bars']]));
            }
            if (count($by) < 2) {
                return array_intersect_key($have, array_fill_keys($items, true));          // one is worked out as quickly as it is looked up
            }
            $db->run('INSERT INTO `v4_sold_now` (`item`, `made`, `each_n`, `low`, `high`, `sales`, `n`, `last`, `line`) VALUES ' . implode(', ', array_fill(0, count($by), '(?, ?, ?, ?, ?, ?, ?, ?, ?)'))
                . ' ON DUPLICATE KEY UPDATE `made` = VALUES(`made`), `each_n` = VALUES(`each_n`), `low` = VALUES(`low`), `high` = VALUES(`high`), `sales` = VALUES(`sales`), `n` = VALUES(`n`), `last` = VALUES(`last`), `line` = VALUES(`line`)', $v);
        }
    }
    return array_intersect_key($have, array_fill_keys($items, true));
}

/** The same for one thing. */
function sold_of(int $item): array
{
    return sold_usual([$item])[$item] ?? sold_sum([]);
}

/** "Usually $950", or what little is known, or ''. For the small print beside a price. */
function sold_small(array $s): string
{
    return $s['each'] > 0 ? 'Usually ' . money_formatter($s['each']) : ($s['sales'] > 0 ? 'Last sold for ' . money_formatter($s['last']) : '');
}

/** How a price stands to the usual one: "$150 under the usual $950". '' when there is no usual price. */
function sold_against(int $each, array $s): string
{
    if ($s['each'] < 1) {
        return sold_small($s);
    }
    $d = $each - $s['each'];
    return abs($d) * 20 <= $s['each'] ? 'About the usual price' : money_formatter(abs($d)) . ($d < 0 ? ' under' : ' over') . ' the usual ' . money_formatter($s['each']);
}

/** How it has moved over the line, in words, or '' when it has hardly moved or has not been sold long enough. */
function sold_moved(array $s): string
{
    $line = array_values(array_filter($s['line']));
    if (count($line) < 7) {
        return '';
    }
    $p = (int)round((end($line) / $line[0] - 1) * 100);
    $weeks = max(1, (int)round(count($line) / 7));
    return abs($p) < 4 ? 'Steady' : ($p > 0 ? 'Up ' : 'Down ') . abs($p) . '% in ' . ($weeks === 1 ? 'a week' : ['', '', 'two', 'three', 'four'][min(4, $weeks)] . ' weeks');
}

/** The line of the last weeks. $tall: with the things sold each day standing under it. '' when there is no usual price. */
function sold_line(array $s, bool $tall = false): string
{
    $line = $s['line'];
    $known = array_filter($line);
    if ($s['each'] < 1 || !$known) {
        return '';
    }
    [$lo, $hi] = [min($known), max($known)];
    $pad = max(1, ($hi - $lo) * 0.12, $hi * 0.04);
    [$lo, $hi] = [$lo - $pad, $hi + $pad];
    $y = fn (int $p): float => round(($hi - $p) / ($hi - $lo) * ($tall ? 72 : 100), 1);
    $last = count($line) - 1;
    $x = fn (int $i): float => round($i / $last * 100, 1);
    $d = '';
    foreach ($known as $i => $p) {
        $d .= ($d === '' ? 'M' : 'L') . $x($i) . ' ' . $y($p);
    }
    $first = array_key_first($known);
    $d = $first === $last ? 'M96.400 ' . $y($known[$last]) . 'H100' : $d;
    $bars = '';
    if ($tall) {
        $most = max(1, ...$s['bars']);
        foreach ($s['bars'] as $i => $n) {
            $h = $n > 0 ? max(2, round($n / $most * 20, 1)) : 0;
            $bars .= $n > 0 ? "<path class='n' d='M" . max(0, $x($i) - 1.2) . ' ' . (100 - $h) . "h2.4v{$h}h-2.4z'/>" : '';
        }
    }
    $words = 'The last four weeks: ' . money_formatter($known[$first]) . ' to begin with, ' . money_formatter($known[$last]) . ' now.';
    return "<span class='trail" . ($tall ? ' tall' : '') . "' role='img' aria-label='{$words}'><svg viewBox='0 0 100 100' preserveAspectRatio='none' aria-hidden='true'>{$bars}<path class='l' d='{$d}'/></svg><i style='top:" . $y($known[$last]) . "%'></i></span>";
}

/** For whoever is setting a price: the line, the usual price and what it rests on. '' when nothing has been sold. */
function sold_hint(array $s): string
{
    if ($s['sales'] < 1) {
        return '';
    }
    $n = number_format($s['n']) . ' sold in four weeks';
    return "<p class='usual'>" . sold_line($s) . '<span>' . ($s['each'] > 0 ? 'Usually sells for <b>' . money_formatter($s['each']) . "</b><small>{$n}" . (($m = sold_moved($s)) !== '' ? ', ' . lcfirst($m) : '') . '</small>'
        : 'The last one sold for <b>' . money_formatter($s['last']) . "</b><small>{$n}, too few to call it usual</small>") . '</span></p>';
}

/** Clear out what is too old to matter. */
function sold_tidy(): void
{
    global $db;
    $db->exec('DELETE FROM `v4_sold` WHERE `day` < ? LIMIT 2000', [date('Y-m-d', time() - MCC_SOLD_KEEP * 86400)]);
    $db->exec('DELETE FROM `v4_sold_pairs` WHERE `day` < ? LIMIT 5000', [date('Y-m-d')]);
}
