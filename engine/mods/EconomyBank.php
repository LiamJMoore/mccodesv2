<?php
declare(strict_types=1);

/**
 * LMCodes: the Reserve and the savings houses (staff_bank.php; what everybody sees of it is on economy.php). Economy.php says whose economy it is: the residents'.
 *
 * SEVEN LEVERS (MCC_ECON_LEVERS). Pulling one writes a line in v4_econ_acts and nothing else. The work is done by the day's work (econ_bank_piece()), a dose a day for some days, and every lever has a bill:
 *
 *   rate      half a point a day to where it was asked to go
 *   print     new money into what residents have put by, over five days: half of it so much a head, and half by what they have. A tenth of it goes on the books of the savings houses instead and never reaches a soul
 *   burn      the other way, over five days, from those with savings, and never more than MCC_RESERVE_BURN_MOST of what anybody has in a day
 *   cap       no more than so much for a good. What it would have cost meanwhile is waiting on the day it ends
 *   bailout   a savings house, or the companies of one city that cannot pay their way, over three days, with new money
 *   holiday   half dues for residents' companies, and then more than the usual for as many days
 *   fail      a savings house is let go: two days of queues, three of losses, and two weeks in which nobody lends
 *
 * WHOSE MONEY. v4_resident_means (what residents have put by, which no player can reach) and the tills of residents' companies with no player in them. Never a pocket, a gang, or anything of a player's. Whoever owns a
 * company with a player in it loses nothing by a burn or a failure either (those savings may have to keep it open), nor does anybody a player counts on (string_free()).
 *
 * ONCE ONLY. The people are gone through in stretches by number. How far it has got (`st`: d the day, at the last number) is written in the transaction that moves the money, so a piece that is asked for twice, or breaks
 * off, does nothing twice. v4_econ.printed and burnt go up in the same transaction by what was really given and taken, to the dollar: what a failed house loses counts as burnt. A day nobody lived through is not made up for.
 *
 * v4_econ.day is the last day the Reserve has finished with. The savings houses live a life of their own (econ_houses_day(), which asks no database): a house that is weak for days has a run by itself.
 *
 * In v4_econ_acts: `amount` is money for print, burn and bailout, tenths of a percent for rate, thousandths of the usual for cap, a percentage for holiday and fail. `done` is money, wherever there is any. `staff` 0: it came about by itself.
 * Locks: a company, purses by number, the act, the houses, v4_econ.
 */
const MCC_RESERVE_STRETCH = 400;           // purses in one transaction
const MCC_RESERVE_COUNT = 2500;            // purses counted at once, which holds nothing up
const MCC_RESERVE_OVER = ['print' => 5, 'burn' => 5, 'bailout' => 3];       // days a sum is spread over
const MCC_RESERVE_STEP = 5;                // tenths of a percent the rate moves in a day
const MCC_RESERVE_BURN_MOST = 25000;       // millionths of what somebody has that a day of burning takes at most
const MCC_RESERVE_WEEK = [7, 500];         // nobody is left with less than so many days of what a day brings them; and that is no less than so much
const MCC_RESERVE_HOUSES_PART = 10;        // percent of what is printed that mends the savings houses' books
const MCC_RESERVE_RESCUE = [3, 10, 21, 40];       // a house is saved with so many percent of its deposits, and stronger by so much on each of the days; it is careless for so many days after; and it is not worth it over that health
const MCC_RESERVE_FIRMS_OVER = 150;        // percent of what companies need today that is set aside for them: some more will be in trouble by the third day
const MCC_RESERVE_LAZY = [-4, 7];          // what being saved does to a company's trade, in percent, and for how many days
const MCC_RESERVE_DUES = [500, 750, 1150]; // dues in a holiday, on its first day, and afterwards, in thousandths
const MCC_RESERVE_RUN = 2;                 // days people queue outside a house
const MCC_RESERVE_LOSING = 3;              // days over which its savers lose what they lose
const MCC_RESERVE_THIN = 14;               // days nobody lends as they did, after it
const MCC_RESERVE_LOSE = [15, 35];         // percent they lose when a house is let go: more, the weaker it was
const MCC_RESERVE_LOSE_SMALL = [5, 12];    // and when it falls over by itself
const MCC_RESERVE_SHAKEN = 16;             // what that takes off the health of the house next to it
const MCC_RESERVE_PENT = 4;                // days a price needs, or so, to catch up when a cap is gone (MCC_ECON_LOOSE says how fast it may go)
const MCC_RESERVE_CALM = [70, 5, 78, 8];   // people's trust in money when prices behave; what each percent of inflation over two a week takes off that; what it comes to when prices hardly move at all; and what presses running take off it
const MCC_RESERVE_HOUSE = [82, 74, 66, 71, 58];       // the health each house has when all is ordinary. Gantry & Daughters lend to anybody with a hat
const MCC_RESERVE_WEAK = [40, 46, 4, 12];  // shaky under this, sound again from this; and after so many days of it a run begins, one day in so many percent
const MCC_RESERVE_RESTS = ['rate' => 2, 'print' => 10, 'burn' => 10, 'cap' => 3, 'bailout' => 14, 'holiday' => 7, 'fail' => 28];       // days between two pulls of the same one
const MCC_RESERVE_AT_ONCE = ['cap' => 3, 'holiday' => 3, 'bailout' => 2];       // how many of a kind may be on
const MCC_RESERVE_LEAST_MONEY = 100000;    // residents with less than this between them have no economy to speak of
/** lever => name, icon, one line, whether it is asked twice, and what it wants to know: name => [label, kind, lowest, highest, to begin with]. Kinds: int, city (0 is all of them where the lowest is 0), good, house, whom. */
const MCC_ECON_LEVERS = [
    'rate' => ['name' => 'Set the rate', 'icon' => 'bank', 'line' => 'What money costs. It moves half a point a day.', 'heavy' => false,
        'args' => ['rate' => ['The rate, in tenths of a percent', 'int', MCC_ECON_RATE[0], MCC_ECON_RATE[1], MCC_ECON_RATE[2]]]],
    'print' => ['name' => 'Print money', 'icon' => 'news', 'line' => 'New money for everybody with something put by, over five days.', 'heavy' => true,
        'args' => ['percent' => ['How much, as a percentage of all the money residents have', 'int', 1, 15, 3]]],
    'burn' => ['name' => 'Burn money', 'icon' => 'bolt', 'line' => 'Money is called in from savings and not given back, over five days.', 'heavy' => true,
        'args' => ['percent' => ['How much, as a percentage of all the money residents have', 'int', 1, 10, 3]]],
    'cap' => ['name' => 'Cap a price', 'icon' => 'shield', 'line' => 'Nobody may ask more than this for it. It gets harder to find.', 'heavy' => false,
        'args' => ['good' => ['Of what', 'good', 0, 0, 'bread'], 'city' => ['Where', 'city', 0, 0, 0], 'max' => ['The most, as a percentage of the usual price', 'int', 75, 150, 105], 'days' => ['For how many days', 'int', 3, 21, 7]]],
    'bailout' => ['name' => 'Bail somebody out', 'icon' => 'heart', 'line' => 'A savings house, or one city\'s companies that cannot pay their way. With new money.', 'heavy' => true,
        'args' => ['whom' => ['Whom', 'whom', 0, 0, 'firms'], 'bank' => ['Which house', 'house', 0, 0, 0], 'city' => ['Which city\'s companies', 'city', 1, 0, 1]]],
    'holiday' => ['name' => 'Declare a tax holiday', 'icon' => 'gift', 'line' => 'Residents\' companies pay the city half. Afterwards they pay more than they did.', 'heavy' => false,
        'args' => ['city' => ['Where', 'city', 0, 0, 0], 'days' => ['For how many days', 'int', 3, 21, 7]]],
    'fail' => ['name' => 'Let a savings house fail', 'icon' => 'alert', 'line' => 'It goes under, and takes some of what people kept there with it.', 'heavy' => true,
        'args' => ['bank' => ['Which house', 'house', 0, 0, 4]]],
];

/* ---- how it stands ---- */

/** The Reserve itself: the row of v4_econ. */
function econ_bank(): array
{
    global $db;
    return array_map(intval(...), $db->row('SELECT * FROM `v4_econ` WHERE `id` = 1') ?? ['id' => 1, 'rate' => MCC_ECON_RATE[2], 'want' => MCC_ECON_RATE[2], 'want_at' => 0, 'calm' => 70, 'anchor' => 0, 'printed' => 0, 'burnt' => 0, 'day' => 0]);
}

/** A row of v4_econ_acts with its numbers as numbers and `st` unpacked, or null. $lock: held until the transaction is over. */
function econ_act(int $id, bool $lock = false): ?array
{
    global $db;
    $a = $db->row('SELECT * FROM `v4_econ_acts` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''), [$id]);
    return $a === null ? null : econ_act_unpack($a);
}

function econ_act_unpack(array $a): array
{
    foreach (['id', 'city', 'amount', 'done', 'from', 'until', 'last', 'at', 'staff'] as $k) {
        $a[$k] = (int)$a[$k];
    }
    $a['st'] = (array)json_decode((string)$a['st'], true);
    return $a;
}

/** What has been done, newest first: $state 'on' for what is not over yet, 'off' and 'stopped' for what is, null for all of it (the last hundred). `title` says what it is, `stage` how far it has got. Staff only. */
function econ_acts(?string $state = 'on'): array
{
    global $db;
    $rows = $db->all('SELECT * FROM `v4_econ_acts`' . ($state === null ? '' : ' WHERE `state` = ?') . ' ORDER BY `id` DESC LIMIT 100', $state === null ? [] : [$state]);
    return array_map(function (array $a): array {
        $a = econ_act_unpack($a);
        return $a + ['title' => econ_act_title($a), 'stage' => econ_act_stage($a)];
    }, $rows);
}

/** The savings houses, id => row and `name`. */
function econ_banks(): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_econ_banks` ORDER BY `id`') as $b) {
        if (isset(MCC_ECON_BANKS[(int)$b['id']])) {
            $state = (string)$b['state'];
            $out[(int)$b['id']] = ['state' => $state, 'name' => MCC_ECON_BANKS[(int)$b['id']]] + array_map(intval(...), $b);
        }
    }
    return $out;
}

/** What a lever was pulled for, in a few words. */
function econ_act_title(array $a): string
{
    $city = $a['city'] > 0 ? city_name($a['city']) : 'every city';
    $house = MCC_ECON_BANKS[(int)($a['st']['bank'] ?? 0)] ?? 'a savings house';
    return match ($a['lever']) {
        'rate' => 'The rate to ' . econ_percent($a['amount']),
        'print' => 'Print ' . worth_short($a['amount']),
        'burn' => 'Burn ' . worth_short($a['amount']),
        'cap' => (MCC_ECON_NAMES[$a['what']] ?? 'Something') . ' at ' . intdiv($a['amount'], 10) . "% of the usual at most, in {$city}",
        'bailout' => $a['what'] === 'house' ? "Bail out {$house}" : "Bail out companies in {$city}",
        'holiday' => "A tax holiday in {$city}",
        'fail' => ($a['staff'] > 0 ? 'Let ' . $house . ' fail' : "{$house} went under by itself"),
        default => $a['lever'],
    };
}

/** How far it has got, in a few words. */
function econ_act_stage(array $a, ?int $day = null): string
{
    $day ??= econ_day();
    $n = (int)($a['st']['n'] ?? 0);
    $left = fn (int $to): string => ($d = max(0, $to - $day)) === 0 ? 'the last day' : ($d === 1 ? 'a day left' : "{$d} days left");
    if ($a['state'] !== 'on') {
        return $a['state'] === 'stopped' ? 'stopped' : 'over';
    }
    return match ($a['lever']) {
        'rate' => 'on its way',
        'print', 'burn', 'bailout' => ($n + 1 > (MCC_RESERVE_OVER[$a['lever']] ?? 1) ? 'nearly over' : 'day ' . ($n + 1) . ' of ' . MCC_RESERVE_OVER[$a['lever']]) . ', ' . worth_short($a['done']) . ' so far',
        'cap' => $day <= $a['until'] ? $left($a['until']) : 'over, and the price is catching up',
        'holiday' => $day <= $a['until'] ? $left($a['until']) : 'paying for it, ' . $left((int)($a['st']['back'] ?? 0)),
        'fail' => $n < 1 ? 'the queue begins with the next reckoning' : ($n < MCC_RESERVE_RUN ? 'people are queueing' : ($n < MCC_RESERVE_RUN + MCC_RESERVE_LOSING ? 'savers are losing money, ' . worth_short($a['done']) . ' so far' : 'nobody lends as they did, ' . $left($a['until']))),
        default => '',
    };
}

/** Tenths of a percent as people write them: 5%, 5.5%. */
function econ_percent(int $tenths): string
{
    return intdiv($tenths, 10) . ($tenths % 10 ? '.' . $tenths % 10 : '') . '%';
}

/**
 * What the levers and the savings houses mean for a day's reckoning (econ_model()). Three queries. When nothing is going on: the ordinary rate, and nothing else.
 *   rate    tenths of a percent, as it stands
 *   caps    city => [good => the most, in thousandths]
 *   fees    city => what part of their dues companies pay, in thousandths. Only cities where it is not the usual 1000
 *   credit  how easily money is lent, 1.0 as usual, less when houses are weak or one has gone under
 *   after   [['city' =>, 'good' =>, 'by' => thousandths], ...]: what a cap that is over had held back, and how much of it is still to come. For whoever wants to say so: econ_model() knows by itself what each price would be
 */
function econ_effects(?int $day = null): array
{
    global $db;
    $day ??= econ_day();
    $out = ['rate' => econ_bank()['rate'], 'caps' => [], 'fees' => [], 'credit' => 1.0, 'after' => []];
    foreach (array_reverse(econ_acts('on')) as $a) {
        $where = $a['city'] > 0 ? [$a['city']] : array_keys(city_names());
        if ($a['from'] > $day) {
            continue;
        }
        if ($a['lever'] === 'cap' && $day <= $a['until']) {
            foreach ($where as $c) {
                $out['caps'][$c][$a['what']] = min($a['amount'], $out['caps'][$c][$a['what']] ?? PHP_INT_MAX);
            }
        } elseif ($a['lever'] === 'cap') {
            $part = max(0, 1 - ($day - $a['until'] - 1) / MCC_RESERVE_PENT);
            foreach ($a['st']['by'] ?? [] as $c => $by) {
                ($by = (int)round($by * $part)) > 0 && $out['after'][] = ['city' => (int)$c, 'good' => $a['what'], 'by' => $by];
            }
        } elseif ($a['lever'] === 'holiday') {
            $now = $day > $a['until'] ? ($day <= (int)$a['st']['back'] ? MCC_RESERVE_DUES[2] : 1000) : MCC_RESERVE_DUES[$day === $a['from'] ? 1 : 0];
            foreach ($now === 1000 ? [] : $where as $c) {
                $out['fees'][$c] = min($now, $out['fees'][$c] ?? PHP_INT_MAX);
            }
        } elseif ($a['lever'] === 'fail' && ($gone = (int)($a['st']['fell'] ?? 0)) > 0) {
            $out['credit'] = min($out['credit'], 1 - 0.5 * min(1, $a['amount'] / 25) * max(0, 1 - ($day - $gone) / MCC_RESERVE_THIN));
        }
    }
    $open = array_filter(econ_banks(), fn (array $b): bool => $b['state'] !== 'failed');
    $health = $open ? array_sum(array_column($open, 'health')) / count($open) : 60;
    $out['credit'] = round(max(0.3, $out['credit'] * ($health >= 55 ? 1 : 1 - (55 - $health) / 80)), 3);
    return $out;
}

/* ---- the day ---- */

/** One piece of the Reserve's day. True when the day is done, however often it is asked after that. $p: how far this has got; without it, it begins again and does nothing twice. */
function econ_bank_piece(int $day, array &$p): bool
{
    global $db;
    if (econ_bank()['day'] >= $day) {
        $p = [];
        return true;
    }
    if (($p['d'] ?? 0) !== $day) {
        $p = ['d' => $day, 'at' => 0, 'n' => array_fill(0, count(MCC_ECON_BANKS), 0), 's' => array_fill(0, count(MCC_ECON_BANKS), 0)];
    }
    if ($p['at'] >= 0) {                                               // first what they all have with the houses
        $n = MCC_RESERVE_COUNT;
        $k = count(MCC_ECON_BANKS);
        [$rows, $to] = [0, 0];
        foreach ($db->all("SELECT `t`.`userid` % {$k} AS `bank`, COUNT(*) AS `rows`, COALESCE(SUM(`r`.`userid` IS NOT NULL), 0) AS `n`, COALESCE(SUM(IF(`r`.`userid` IS NULL, 0, `t`.`saved`)), 0) AS `sum`, MAX(`t`.`userid`) AS `to` FROM (SELECT `userid`, `saved` FROM `v4_resident_means` WHERE `userid` > ? ORDER BY `userid` LIMIT {$n}) AS `t`
            LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `t`.`userid` AND `r`.`state` = 1 GROUP BY `t`.`userid` % {$k}", [$p['at']]) as $r) {
            $p['n'][(int)$r['bank']] += (int)$r['n'];
            $p['s'][(int)$r['bank']] += (int)$r['sum'];
            $rows += (int)$r['rows'];
            $to = max($to, (int)$r['to']);
        }
        if ($rows === $n) {
            $p['at'] = $to;
            return false;
        }
        $db->transaction(function () use ($db, $p): void {
            foreach ($p['n'] as $id => $n) {
                $db->exec('UPDATE `v4_econ_banks` SET `savers` = ?, `deposits` = ? WHERE `id` = ?', [$n, $p['s'][$id], $id]);
            }
        });
        $p = ['d' => $day, 'at' => -1];
        return false;
    }
    foreach ($db->all("SELECT * FROM `v4_econ_acts` WHERE `state` = 'on' AND `last` < ? AND `from` <= ? AND `lever` IN ('print', 'burn', 'bailout', 'fail') ORDER BY `id`", [$day, $day]) as $a) {
        $a = econ_act_unpack($a);
        if ($a['lever'] === 'fail' && (int)($a['st']['n'] ?? 0) >= MCC_RESERVE_RUN + MCC_RESERVE_LOSING) {
            continue;                                                  // it has happened, and only the two weeks are left of it
        }
        $a['lever'] === 'bailout' && $a['what'] === 'firms' ? econ_bank_firm($a, $day) : econ_bank_stretch($a, $day);
        return false;
    }
    econ_bank_close($day);
    $p = [];
    return true;
}

/** What today's dose is made of: ['d' => day, 'at' => 0, 'ppm' => millionths of what they have, 'head' => and so much each, 'most' => all of it together]. */
function econ_bank_dose(array $a, int $day): array
{
    global $db;
    $n = (int)($a['st']['n'] ?? 0);
    $only = isset($a['st']['bank']) ? ' WHERE `id` = ' . (int)$a['st']['bank'] : '';
    ['n' => $savers, 's' => $sum] = array_map(intval(...), $db->row("SELECT COALESCE(SUM(`savers`), 0) AS `n`, COALESCE(SUM(`deposits`), 0) AS `s` FROM `v4_econ_banks`{$only}"));
    $dose = ['d' => $day, 'at' => 0, 'ppm' => 0, 'head' => 0, 'most' => 0];
    if ($a['lever'] === 'fail') {
        $j = $n - MCC_RESERVE_RUN;
        if ($j >= 0 && $j < MCC_RESERVE_LOSING) {                         // a third of the whole each day, of what is left by then
            $part = $a['amount'] / 100 / MCC_RESERVE_LOSING;
            $dose = ['ppm' => (int)(1e6 * $part / (1 - $part * $j)), 'most' => $sum] + $dose;
        }
        return $dose;
    }
    $pot = intdiv(max(0, $a['amount'] - $a['done']), max(1, MCC_RESERVE_OVER[$a['lever']] - $n));
    if ($savers < 1 || $pot < 1) {
        return $dose;
    }
    if ($a['lever'] === 'burn') {
        return ['ppm' => $sum > 0 ? min(MCC_RESERVE_BURN_MOST, (int)($pot / $sum * 1e6)) : 0, 'most' => $pot] + $dose;
    }
    $half = $sum > 0 ? intdiv($pot, 2) : 0;
    return ['ppm' => $sum > 0 ? (int)min(1e9, $half / $sum * 1e6) : 0, 'head' => intdiv($pot - $half, $savers), 'most' => $pot] + $dose;
}

/** The next few hundred purses of today's dose, in one transaction with the mark that says so. When there are no more of them, the day is over for this lever. */
function econ_bank_stretch(array $a, int $day): void
{
    global $db;
    $db->transaction(function () use ($db, $a, $day): void {
        $st = ($a['st']['d'] ?? 0) === $day ? $a['st'] : ($a['lever'] === 'fail' && ($a['st']['at'] ?? 0) > 0 ? ['d' => $day] + $a['st'] : econ_bank_dose($a, $day) + $a['st']);      // a day of losses that midnight cut off goes on where it was, or the first of them would lose the same part twice
        $gives = $a['lever'] !== 'burn' && $a['lever'] !== 'fail';
        $n = MCC_RESERVE_STRETCH;
        $rows = [];
        if ($st['ppm'] > 0 || $st['head'] > 0) {
            $only = '';
            if (isset($st['bank'])) {
                $n = intdiv($n, 2);
                $only = ' AND `userid` % ' . count(MCC_ECON_BANKS) . ' = ' . (int)$st['bank'];
            }
            $rows = $db->all("SELECT `userid`, `saved`, `next` FROM `v4_resident_means` FORCE INDEX (PRIMARY) WHERE `userid` > ?{$only} ORDER BY `userid` LIMIT {$n} FOR UPDATE", [$st['at']]);
        }
        $by = $rows ? ($gives ? econ_bank_gives($rows, $st) : econ_bank_takes($rows, $st)) : [];
        $is = econ_act($a['id'], true);
        if ($is === null || $is['state'] !== 'on' || $is['last'] >= $day || $is['st'] !== $a['st']) {
            return;                                                    // stopped, or somebody has been here since. Nothing is written yet
        }
        $sum = array_sum($by);
        if ($sum > $st['most']) {                                      // they have more than when it was counted
            $by = array_map(fn (int $x): int => (int)floor($x * ($st['most'] / $sum)), $by);
            $sum = array_sum($by);
        }
        econ_bank_purses($by, $gives ? 1 : -1);
        $st['at'] = $rows ? (int)end($rows)['userid'] : $st['at'];
        $st['most'] -= $sum;
        $over = count($rows) < $n || ($st['most'] <= 0 && $a['lever'] !== 'fail');
        $a = ['done' => $a['done'] + $sum, 'st' => $st] + $a;
        $calm = $over ? econ_bank_dosed($a, $day) : 0;
        $db->exec('UPDATE `v4_econ_acts` SET `done` = ?, `last` = ?, `until` = ?, `state` = ?, `st` = ? WHERE `id` = ?', [$a['done'], $a['last'], $a['until'], $a['state'], json_encode($a['st']), $a['id']]);
        if ($sum > 0 || $calm > 0) {
            $db->exec('UPDATE `v4_econ` SET `' . ($gives ? 'printed' : 'burnt') . '` = `' . ($gives ? 'printed' : 'burnt') . '` + ?, `calm` = GREATEST(0, CAST(`calm` AS SIGNED) - ?) WHERE `id` = 1', [$sum, $calm]);
        }
    });
}

/** Which of these are residents who are here: id => ['level' => for whoever drives themselves, 'wage' => for a hand]. $means: whether those two are wanted, or only who they are. */
function econ_bank_folk(array $rows, bool $means): array
{
    global $db;
    $in = fn (array $rows): string => implode(', ', array_map(fn (array $m): int => (int)$m['userid'], $rows)) ?: '0';
    if (!$means) {
        return array_flip(array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `userid` IN (' . $in($rows) . ') AND `state` = 1'), 'userid'));
    }
    $hands = array_filter($rows, fn (array $m): bool => (int)$m['next'] === MCC_HANDS_NEVER);
    $own = array_diff_key($rows, $hands);
    return array_column([
        ...($hands ? $db->all('SELECT `r`.`userid`, 1 AS `level`, COALESCE(`h`.`wage`, 0) AS `wage` FROM `v4_residents` AS `r` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `r`.`userid` WHERE `r`.`userid` IN (' . $in($hands) . ') AND `r`.`state` = 1') : []),
        ...($own ? $db->all('SELECT STRAIGHT_JOIN `r`.`userid`, `u`.`level`, 0 AS `wage` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` IN (' . $in($own) . ') AND `r`.`state` = 1') : []),
    ], null, 'userid');
}

/** What each of them gets: id => dollars. */
function econ_bank_gives(array $rows, array $st): array
{
    $folk = econ_bank_folk($rows, false);
    $by = [];
    foreach ($rows as $m) {
        $x = isset($folk[$m['userid']]) ? $st['head'] + (int)((int)$m['saved'] * $st['ppm'] / 1e6) : 0;
        $x > 0 && $by[(int)$m['userid']] = $x;
    }
    return $by;
}

/** What each of them loses: id => dollars. Nobody is left with less than a week's living, and nobody whose savings may have to pay a player's wage loses anything. */
function econ_bank_takes(array $rows, array $st): array
{
    $folk = econ_bank_folk($rows, true);
    $ids = array_column($rows, 'userid');
    $spared = harrow_spared($ids) + array_diff_key(array_flip(array_map(intval(...), $ids)), string_free($ids));            // asked once their savings are held: whoever has a player's company to keep open, or is counted on by one (MCC_STRING_FREE)
    $by = [];
    foreach ($rows as $m) {
        $id = (int)$m['userid'];
        if (!isset($folk[$id]) || isset($spared[$id])) {
            continue;
        }
        $x = min((int)((int)$m['saved'] * $st['ppm'] / 1e6), (int)$m['saved'] - econ_bank_week($id, (int)$folk[$id]['level'], (int)$folk[$id]['wage'], (int)$m['next'] === MCC_HANDS_NEVER));
        $x > 0 && $by[$id] = $x;
    }
    return $by;
}

/** A week's living, which nothing here takes from anybody: a week of what a day brings them, out of a wage or out of whatever people with drive live by. */
function econ_bank_week(int $id, int $level, int $wage, bool $hand): int
{
    return (int)(MCC_RESERVE_WEEK[0] * max(MCC_RESERVE_WEEK[1], $hand ? $wage : resident_means_day($id, $level)[0]));
}

/** Into the purses ($sign 1) or out of them (-1): savings and worth together, in one statement. All of the rows are there and are held by us. */
function econ_bank_purses(array $by, int $sign): void
{
    global $db;
    if (!$by) {
        return;
    }
    $rows = [];
    foreach ($by as $id => $x) {
        $rows[] = '(' . (int)$id . ', ' . $sign * (int)$x . ', ' . $sign * (int)$x . ')';
    }
    $db->exec('INSERT INTO `v4_resident_means` (`userid`, `saved`, `worth`) VALUES ' . implode(', ', $rows) . ' ON DUPLICATE KEY UPDATE `saved` = GREATEST(0, `saved` + VALUES(`saved`)), `worth` = GREATEST(0, `worth` + VALUES(`worth`))');
}

/** A lever's day is over: the count goes on, and whatever comes of it. $a is changed and not written. Returns how much of people's trust in money it costs. Its caller holds the act; the houses come after it. */
function econ_bank_dosed(array &$a, int $day): int
{
    global $db;
    $n = $a['st']['n'] = (int)($a['st']['n'] ?? 0) + 1;
    $a['last'] = $day;
    foreach (['d', 'at', 'ppm', 'head', 'most'] as $k) {
        unset($a['st'][$k]);
    }
    if ($a['lever'] === 'fail') {
        return econ_bank_falls($a, $day, $n);
    }
    if ($a['lever'] === 'print' && !empty($a['st']['health'])) {       // a tenth of it, on the houses' books
        $db->exec("UPDATE `v4_econ_banks` SET `health` = GREATEST(`health`, LEAST(95, `health` + ?)) WHERE `state` <> 'failed'", [(int)$a['st']['health']]);
    }
    if ($a['lever'] === 'bailout' && $a['what'] === 'house') {
        $db->exec("UPDATE `v4_econ_banks` SET `health` = LEAST(90, `health` + ?), `rescued` = `rescued` + ?, `state` = IF(`state` = 'run' OR `health` >= ?, 'open', `state`) WHERE `id` = ? AND `state` <> 'failed'", [MCC_RESERVE_RESCUE[1], $n === 1 ? 1 : 0, MCC_RESERVE_WEAK[1], (int)$a['st']['bank']]);
    }
    if ($n >= MCC_RESERVE_OVER[$a['lever']]) {
        $a['state'] = 'off';
        $a['until'] = $day;
        econ_note($a['lever'], match ($a['lever']) {
            'print' => 'The Reserve has stopped its presses. ' . worth_short($a['done']) . ' more is about than there was, and it wants spending.',
            'burn' => 'The Reserve has finished calling money in. There is ' . worth_short($a['done']) . ' less of it about.',
            default => $a['what'] === 'house' ? MCC_ECON_BANKS[(int)$a['st']['bank']] . ' is on its feet again, on the Reserve\'s money.' : 'The Reserve has paid what companies in ' . city_name($a['city']) . ' could not: ' . worth_short($a['done']) . ' of it.',
        }, $a['city']);
    }
    return 0;
}

/** A day of a house going under. Nobody is told why: it happens. */
function econ_bank_falls(array &$a, int $day, int $n): int
{
    global $db;
    $id = (int)$a['st']['bank'];
    $name = MCC_ECON_BANKS[$id];
    if ($n <= MCC_RESERVE_RUN) {
        $db->exec("UPDATE `v4_econ_banks` SET `state` = 'run', `since` = ?, `health` = LEAST(`health`, ?) WHERE `id` = ?", [$n === 1 ? $day : (int)($a['st']['run'] ?? $day), 24 - 8 * $n, $id]);
        $a['st']['run'] ??= $day;
        $n === 1 && econ_note('house', "There is a queue outside {$name}. Nobody in it will say what for.", 0, 2);       // the same as when it comes about by itself, and no more
        return 3;
    }
    $lost = $n - MCC_RESERVE_RUN;
    $rest = max(0, MCC_RESERVE_LOSING - $lost);
    $db->exec("UPDATE `v4_econ_banks` SET `state` = 'failed', `since` = ?, `health` = 0, `cut` = ?, `lost` = `lost` + ? WHERE `id` = ?", [(int)($a['st']['fell'] ?? $day), intdiv(10 * $a['amount'] * $rest, MCC_RESERVE_LOSING), $a['done'] - (int)($a['st']['told'] ?? 0), $id]);
    $a['st']['told'] = $a['done'];
    if ($lost === 1) {
        $a['st']['fell'] = $day;
        $a['until'] = $day + MCC_RESERVE_THIN;
        $next = ($id + 1) % count(MCC_ECON_BANKS);
        $db->exec("UPDATE `v4_econ_banks` SET `health` = GREATEST(5, CAST(`health` AS SIGNED) - ?) WHERE `id` = ? AND `state` <> 'failed'", [intdiv(MCC_RESERVE_SHAKEN * min(25, $a['amount']), 25), $next]);
        econ_note('house', "{$name} did not open its doors this morning. Next door, at " . MCC_ECON_BANKS[$next] . ', they are counting twice.', 0, 3);
        return 10;
    }
    if ($rest === 0) {
        econ_note('house', "The books of {$name} are closed. Its savers are " . worth_short($a['done']) . ' the poorer, and nobody is in a hurry to lend.', 0, 2);
    }
    return 2;
}

/** The next company of the city that may need saving today: its rent and wages are paid and a float is left, as Old Man Harrow does it (harrow_spend_firm()). One company, one transaction, and the mark with it. */
function econ_bank_firm(array $a, int $day): void
{
    global $db;
    $st = ($a['st']['d'] ?? 0) === $day ? $a['st'] : ['d' => $day, 'at' => 0] + $a['st'];
    $over = MCC_RESERVE_OVER['bailout'];
    $left = $a['amount'] - $a['done'];
    $id = $left < 1 ? 0 : (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `city` = ? AND `npc` = 1 AND `state` = 'open' AND `id` > ? AND `id` % {$over} = ? ORDER BY `id` LIMIT 1", [$a['city'], $st['at'], (int)($st['n'] ?? 0) % $over], 0);
    $db->transaction(function () use ($db, $a, $day, $st, $id, $left): void {
        $f = $id > 0 ? big_firm($id) : null;
        $is = econ_act($a['id'], true);
        if ($is === null || $is['state'] !== 'on' || $is['last'] >= $day || $is['st'] !== $a['st']) {
            return;                                                    // stopped, or somebody has been here since. Nothing is written yet
        }
        $most = 0;
        if ($f !== null && $f['city'] === $a['city'] && string_firm_free($id, true) && ($needs = harrow_firm_needs($f)) !== null) {
            $most = min($left, $needs['most']);
        }
        if ($most > 0) {
            $f['till'] += $most;
            $rent = min((int)($f['st']['arrears'] ?? 0), $f['till']);
            $f['till'] -= $rent;
            $f['st']['arrears'] = (int)($f['st']['arrears'] ?? 0) - $rent;
            $f['st']['boost'][] = MCC_RESERVE_LAZY;
            firm_book($id, ['put' => $most, 'fees' => $rent]);
            firm_pay_owed($f);
            firm_note($id, ['The Reserve has seen to what was owing. Everybody is pleased, and nobody has asked how it came to that.']);
            firm_save($f);
        }
        $a = ['done' => $a['done'] + $most, 'st' => ['at' => $id, 'n' => (int)($st['n'] ?? 0), 'firms' => (int)($st['firms'] ?? 0) + ($most > 0 ? 1 : 0)] + $st] + $a;
        $id === 0 && econ_bank_dosed($a, $day);
        $db->exec('UPDATE `v4_econ_acts` SET `done` = ?, `last` = ?, `until` = ?, `state` = ?, `st` = ? WHERE `id` = ?', [$a['done'], $a['last'], $a['until'], $a['state'], json_encode($a['st']), $a['id']]);
        $most > 0 && $db->exec('UPDATE `v4_econ` SET `printed` = `printed` + ? WHERE `id` = 1', [$most]);
    });
}

/** The end of the Reserve's day, all in one: caps and holidays that are over, the houses, the rate, and the mark that it is done. */
function econ_bank_close(int $day): void
{
    global $db;
    $db->transaction(function () use ($db, $day): void {
        $acts = array_map(econ_act_unpack(...), $db->all("SELECT * FROM `v4_econ_acts` WHERE `state` = 'on' ORDER BY `id` FOR UPDATE"));
        $days = array_column($db->all('SELECT * FROM `v4_econ_days` WHERE `day` = ?', [$day]), null, 'city');
        $rescued = $busy = [];
        $printing = false;
        foreach ($acts as $a) {
            $was = $a;
            if ($a['lever'] === 'cap') {
                econ_bank_cap_day($a, $day, $days);
            } elseif ($a['lever'] === 'holiday') {
                if ($day === $a['until'] + 1) {
                    econ_bank_over($a);
                }
                $a['state'] = $day >= (int)$a['st']['back'] ? 'off' : 'on';
            } elseif ($a['lever'] === 'fail') {
                $busy[(int)$a['st']['bank']] = true;
                if (!empty($a['st']['fell']) && $day >= $a['until']) {
                    $a['state'] = 'off';
                    $db->exec("UPDATE `v4_econ_banks` SET `state` = 'open', `since` = ?, `health` = 50, `cut` = 0 WHERE `id` = ?", [$day, (int)$a['st']['bank']]);
                    econ_note('house', MCC_ECON_BANKS[(int)$a['st']['bank']] . ' is open again, with new paint and the same clock.');
                }
            } elseif ($a['lever'] === 'bailout' && $a['what'] === 'house') {
                $busy[(int)$a['st']['bank']] = true;
            }
            $printing = $printing || $a['lever'] === 'print';
            if ($a !== $was) {
                $db->exec('UPDATE `v4_econ_acts` SET `state` = ?, `last` = ?, `st` = ? WHERE `id` = ?', [$a['state'], $day, json_encode($a['st']), $a['id']]);
            }
        }
        foreach ($db->all("SELECT `st`, `until` FROM `v4_econ_acts` WHERE `lever` = 'bailout' AND `what` = 'house' AND `state` <> 'on' AND `until` > ?", [$day - MCC_RESERVE_RESCUE[2]]) as $a) {
            $rescued[(int)(json_decode((string)$a['st'], true)['bank'] ?? 0)] = true;
        }
        $all = $days[0] ?? null;
        $rate = econ_bank()['rate'];
        [$houses, $does] = econ_houses_day(econ_banks(), ['day' => $day, 'rate' => $rate, 'trade' => (int)($all['trade'] ?? 1000), 'strikes' => (int)($all['strikes'] ?? 0), 'rescued' => $rescued, 'busy' => $busy]);
        $calm = econ_calm_to(econ_bank()['calm'], function_exists('econ_inflation') ? econ_inflation() : null, $printing) - econ_bank()['calm'];
        foreach ($houses as $id => $b) {
            isset($busy[$id]) || $db->exec('UPDATE `v4_econ_banks` SET `health` = ?, `state` = ?, `since` = ? WHERE `id` = ?', [$b['health'], $b['state'], $b['since'], $id]);
        }
        foreach ($does as [$id, $what, $percent]) {
            $name = MCC_ECON_BANKS[$id];
            $calm -= ['shaky' => 0, 'run' => 3, 'held' => 0, 'falls' => 3][$what];
            if ($what === 'falls') {
                $db->insert('v4_econ_acts', ['lever' => 'fail', 'what' => 'house', 'amount' => $percent, 'from' => $day + 1, 'until' => $day + 1 + MCC_RESERVE_LOSING + MCC_RESERVE_THIN, 'last' => $day, 'at' => time(), 'bill' => 'It came about by itself.', 'st' => json_encode(['bank' => $id, 'n' => MCC_RESERVE_RUN, 'run' => $houses[$id]['since']])]);
            } else {
                econ_note('house', match ($what) {
                    'shaky' => "People are saying things about {$name}. The manager says it is the damp.",
                    'run' => "There is a queue outside {$name}. Nobody in it will say what for.",
                    default => "{$name} paid everybody who asked, and by the afternoon nobody did.",
                }, 0, $what === 'run' ? 2 : 1);
            }
        }
        $r = array_map(intval(...), $db->row('SELECT `rate`, `want` FROM `v4_econ` WHERE `id` = 1 FOR UPDATE'));
        $to = $r['rate'] + max(-MCC_RESERVE_STEP, min(MCC_RESERVE_STEP, $r['want'] - $r['rate']));
        if ($to === $r['want']) {
            $db->exec("UPDATE `v4_econ_acts` SET `state` = 'off', `until` = ?, `last` = ? WHERE `state` = 'on' AND `lever` = 'rate'", [$day, $day]);
            $to !== $r['rate'] && econ_note('rate', 'The Reserve\'s rate is ' . econ_percent($to) . ', which is where it was going.');
        }
        $db->exec('UPDATE `v4_econ` SET `rate` = ?, `day` = ?, `calm` = LEAST(100, GREATEST(0, CAST(`calm` AS SIGNED) + ?)) WHERE `id` = 1', [$to, $day, $calm]);
    });
}

/** A day of a cap. While it is on: how far it holds each price under what it would be (`by`, city => thousandths), as the day's sum has it. When it has ended it is kept for some days more, until the price has caught up. */
function econ_bank_cap_day(array &$a, int $day, array $days): void
{
    if ($day > $a['until']) {
        if ($day === $a['until'] + 1) {
            econ_bank_over($a);
        }
        $a['state'] = $day >= $a['until'] + MCC_RESERVE_PENT ? 'off' : 'on';
        return;
    }
    $by = [];
    foreach ($a['city'] > 0 ? [$a['city']] : array_keys($days) as $c) {
        $st = $c > 0 ? (array)json_decode((string)($days[$c]['st'] ?? ''), true) : [];
        $by[$c] = max(0, (int)round(1000 * (exp((float)($st['f'][$a['what']] ?? 0)) - exp((float)($st['p'][$a['what']] ?? 0)))));
    }
    $a['st']['by'] = array_filter($by, fn (int $x): bool => $x > 2);
}

/** Where trust in money is tomorrow: a little of the way to what prices deserve. $inflation: percent a week, or null when nobody knows. */
function econ_calm_to(int $calm, ?float $inflation, bool $printing): int
{
    [$usual, $each, $best, $presses] = MCC_RESERVE_CALM;
    $to = ($inflation === null ? $usual : (abs($inflation) < 1 ? $best : max(25, $usual - $each * max(0, abs($inflation) - 2)))) - ($printing ? $presses : 0);
    $by = max(-4, min(2, ($to - $calm) / 8));
    return $calm + (int)($by < 0 ? floor($by) : ceil($by));
}

/** What so much more money (or less: -0.05 is five in the hundred gone) does to the price of living, by the day's own sum (econ_model()) and nothing else going on: [percent at its height, days until then, days until half of it]. */
function econ_bank_foresees(float $more, int $over = 5): array
{
    $price = array_fill_keys(array_keys(MCC_ECON_GOODS), 0.0);
    [$level, $anchor, $peak, $when, $path] = [0.0, 0.0, 0.0, 0, []];
    for ($day = 1; $day <= 40; $day++) {
        $is = log(max(0.1, 1 + $more * min(1, ($day - 1) / $over)));   // what is given today is counted tomorrow
        $gap = max(-MCC_ECON_HOARD, min(MCC_ECON_HOARD, $is - $anchor));
        $anchor += MCC_ECON_CREEP * $gap;
        $level += (MCC_ECON_PASS * $gap - $level) / MCC_ECON_LAG;
        $sum = 0.0;
        foreach (MCC_ECON_GOODS as $good => $part) {
            $price[$good] += MCC_ECON_GO[$good] * ($level - $price[$good]);
            $sum += $part / 100 * exp($price[$good]);
        }
        $path[$day] = abs($sum - 1);
        if (abs($sum - 1) > abs($peak)) {
            [$peak, $when] = [$sum - 1, $day];
        }
    }
    return [round(100 * $peak, 1), $when, (int)array_key_first(array_filter($path, fn (float $x): bool => 2 * $x >= abs($peak) && $x > 0))];
}

/**
 * A day in the life of the savings houses. No database, and no chance that is not in the numbers: asked twice it says the same.
 * $in: day, rate, trade (thousandths), strikes, rescued [id => true] (saved lately), busy [id => true] (somebody else is seeing to it). Returns [houses, [[id, 'shaky' | 'run' | 'held' | 'falls', percent lost], ...]].
 */
function econ_houses_day(array $houses, array $in): array
{
    [$low, $sound, $wait, $odds] = MCC_RESERVE_WEAK;
    $does = [];
    $taken = $in['busy'] !== [] || in_array('run', array_column($houses, 'state'), true);                  // one queue at a time is enough
    foreach ($houses as $id => &$b) {
        if ($b['state'] === 'failed' || isset($in['busy'][$id])) {
            continue;
        }
        $dice = fn (string $for): int => crc32("econ/{$for}/{$id}/{$in['day']}") % 100;
        $to = MCC_RESERVE_HOUSE[$id] + min(10, ($in['trade'] - 1000) / 6) - min(10, 1.5 * $in['strikes']) - (isset($in['rescued'][$id]) ? 8 : 0) + crc32("econ/weather/{$id}/" . intdiv($in['day'], 5)) % 15 - 7;
        $to -= $in['rate'] > 60 ? ($in['rate'] - 60) * 0.25 : max(0, 40 - $in['rate']) * 0.6;              // dear money: those who borrowed fall behind. Cheap money: it was lent to anybody
        $by = max(-4, min(3, ($to - $b['health']) / 6));
        $b['health'] = max(0, min(100, $b['health'] + (int)($by < 0 ? floor($by) : ceil($by))));
        if ($b['state'] === 'run') {
            if ($in['day'] - $b['since'] < MCC_RESERVE_RUN) {
                continue;
            }
            $holds = $b['health'] >= 25 ? 90 : ($b['health'] >= 15 ? 75 : 50);
            if ($dice('holds') < $holds) {
                $b = ['state' => 'open', 'since' => $in['day'], 'health' => max($b['health'], $sound + 8)] + $b;
                $does[] = [$id, 'held', 0];
            } else {
                $does[] = [$id, 'falls', MCC_RESERVE_LOSE_SMALL[0] + $dice('loses') % (MCC_RESERVE_LOSE_SMALL[1] - MCC_RESERVE_LOSE_SMALL[0] + 1)];
            }
        } elseif ($b['state'] === 'shaky' && $b['health'] >= $sound) {
            $b = ['state' => 'open', 'since' => $in['day']] + $b;
        } elseif ($b['state'] === 'shaky' && !$taken && $in['day'] - $b['since'] >= $wait && $dice('run') < $odds) {
            $b = ['state' => 'run', 'since' => $in['day']] + $b;
            $taken = true;
            $does[] = [$id, 'run', 0];
        } elseif ($b['state'] === 'open' && $b['health'] < $low) {
            $b = ['state' => 'shaky', 'since' => $in['day']] + $b;
            $does[] = [$id, 'shaky', 0];
        }
    }
    unset($b);
    return [$houses, $does];
}

/* ---- pulling one ---- */

/** Only what the lever asks for, as it should be: whole numbers, and words that are known. What was not said is '' or null, and is refused later. */
function econ_bank_args(string $lever, array $args): array
{
    $out = [];
    foreach (MCC_ECON_LEVERS[$lever]['args'] ?? [] as $k => [, $kind]) {
        $v = is_scalar($args[$k] ?? null) ? trim((string)$args[$k]) : '';
        $out[$k] = match ($kind) {
            'good' => isset(MCC_ECON_GOODS[$v]) ? $v : '',
            'whom' => in_array($v, ['house', 'firms'], true) ? $v : '',
            default => ctype_digit($v) && strlen($v) < 10 ? (int)$v : null,
        };
    }
    return $out;
}

/** Why a lever cannot be pulled, or null. Asked for the form and again under the locks. */
function econ_bank_bar(string $lever, array $args): ?string
{
    global $db;
    if (!isset(MCC_ECON_LEVERS[$lever])) {
        return 'There is no such lever.';
    }
    $s = resident_settings();
    if (!$s['ready'] || $s['paused'] || $s['target'] < 1) {
        return 'The residents are standing still. Set them going first.';
    }
    foreach (MCC_ECON_LEVERS[$lever]['args'] as $k => [$label, $kind, $low, $high]) {
        if (($lever === 'bailout' && $k === ($args['whom'] === 'house' ? 'city' : 'bank'))) {
            continue;                                                  // the one that was not asked about
        }
        $v = $args[$k] ?? null;
        $bad = match ($kind) {
            'int' => $v === null || $v < $low || $v > $high,
            'city' => $v === null || ($v === 0 ? $low > 0 : !isset(city_names()[$v])),
            'house' => $v === null || !isset(MCC_ECON_BANKS[$v]),
            default => $v === '' || $v === null,
        };
        if ($bad) {
            return $kind === 'int' ? "{$label}: from {$low} to {$high}." : "{$label}? Pick one.";
        }
    }
    $now = time();
    $acts = array_map(econ_act_unpack(...), $db->all("SELECT * FROM `v4_econ_acts` WHERE `state` = 'on' OR `at` > ? ORDER BY `id` DESC", [$now - 60 * 86400]));
    $on = array_filter($acts, fn (array $a): bool => $a['state'] === 'on');
    $kin = fn (array $a): bool => $a['lever'] === $lever && $a['staff'] > 0 && match ($lever) {
        'cap' => $a['what'] === $args['good'] && ($a['city'] === $args['city'] || $a['city'] === 0 || $args['city'] === 0),
        'holiday' => $a['city'] === $args['city'] || $a['city'] === 0 || $args['city'] === 0,
        'bailout' => $a['what'] === $args['whom'] && ($args['whom'] === 'house' ? (int)$a['st']['bank'] === $args['bank'] : $a['city'] === $args['city']),
        default => true,
    };
    foreach (array_filter($acts, $kin) as $a) {
        if ($a['state'] === 'on' && $lever !== 'rate') {
            return econ_act_title($a) . ': that is not over yet.';
        }
        $since = in_array($lever, ['cap', 'holiday'], true) ? max($a['at'], 86400 * ($lever === 'cap' ? $a['until'] : (int)($a['st']['back'] ?? $a['until']))) : $a['at'];
        if (($again = $since + MCC_RESERVE_RESTS[$lever] * 86400) > $now) {
            return 'It has been done lately. Not again before ' . date('l j F, H:i', $again) . '.';
        }
    }
    $most = MCC_RESERVE_AT_ONCE[$lever] ?? 0;
    if ($most > 0 && count(array_filter($on, fn (array $a): bool => $a['lever'] === $lever)) >= $most) {
        return "There are {$most} of those on already. Let one of them run out.";
    }
    if (in_array($lever, ['print', 'burn'], true)) {
        foreach ($on as $a) {
            if (in_array($a['lever'], ['print', 'burn'], true)) {
                return 'The Reserve cannot print and burn at once. It tried, and got soot on the notes.';
            }
        }
        $m = econ_bank_money();
        if ($m['money'] < MCC_RESERVE_LEAST_MONEY || $m['savers'] < 1 || $m['saved'] < 1) {
            return 'Residents have next to nothing put by. There is no economy to steer yet.';
        }
    }
    if ($lever === 'rate' && $args['rate'] === econ_bank()['want']) {
        return 'It is there already, or on its way.';
    }
    if ($lever === 'fail' || ($lever === 'bailout' && $args['whom'] === 'house')) {
        $b = econ_banks()[$args['bank']] ?? null;
        if ($b === null || $b['state'] === 'failed') {
            return 'That house has shut its doors. It is too late for it either way.';
        }
        foreach ($on as $a) {
            if (in_array($a['lever'], ['fail', 'bailout'], true) && ($a['what'] === 'house') && ($lever === 'fail' || (int)$a['st']['bank'] === $args['bank'])) {
                return econ_act_title($a) . ': that is not over yet.';
            }
        }
        if ($lever === 'bailout' && $b['state'] === 'open' && $b['health'] >= MCC_RESERVE_RESCUE[3] + 10) {
            return "{$b['name']} is in no trouble. It would only buy a bigger clock.";
        }
        if ($b['savers'] < 1 && econ_bank_money($args['bank'])['savers'] < 1) {
            return 'Nobody keeps anything there yet.';
        }
    }
    if ($lever === 'bailout' && $args['whom'] === 'firms' && !($GLOBALS['mcc_econ_down'][$args['city']] = econ_bank_firms_down($args['city']))) {
        return 'No company of residents there is behind with anything, apart from those with a player in them, which are left alone.';
    }
    if ($lever === 'holiday' && $db->value("SELECT 1 FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open'" . ($args['city'] > 0 ? ' AND `city` = ' . (int)$args['city'] : '') . ' LIMIT 1') === null) {
        return 'Residents have no company open there. Nobody would notice.';
    }
    return null;
}

/** What residents have, as it stands: money (with their pockets, tills and gangs, at the last count), saved, and how many have anything. $bank: only with that house. Two or three queries. */
function econ_bank_money(?int $bank = null): array
{
    global $db;
    $only = $bank === null ? '' : ' AND `m`.`userid` % ' . count(MCC_ECON_BANKS) . " = {$bank}";
    $m = array_map(intval(...), $db->row("SELECT COUNT(*) AS `savers`, COALESCE(SUM(`m`.`saved`), 0) AS `saved` FROM `v4_resident_means` AS `m` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`userid` AND `r`.`state` = 1 WHERE 1 = 1{$only}"));
    if ($bank !== null) {
        return $m + ['money' => $m['saved']];
    }
    $c = string_eco_at()[1][0] ?? null;
    return $m + ['money' => $c === null ? $m['saved'] + (int)$db->value("SELECT COALESCE(SUM(`till`), 0) FROM `v4_firms` WHERE `npc` = 1 AND `state` <> 'closed'", [], 0) : $m['saved'] + $c['res_money'] + $c['tills'] + $c['vaults']];
}

/** Residents' companies in a city that cannot pay their way, with nobody but residents in them: id => what each needs. Four queries, however many there are. */
function econ_bank_firms_down(int $city): array
{
    global $db;
    $firms = array_map(firm_unpack(...), $db->all("SELECT * FROM `v4_firms` WHERE `city` = ? AND `npc` = 1 AND `state` = 'open' ORDER BY `id`", [$city]));
    if (!$firms) {
        return [];
    }
    $in = implode(', ', array_column($firms, 'id'));
    $wages = array_column($db->all("SELECT `firm`, SUM(`wage`) AS `n` FROM `v4_firm_staff` WHERE `firm` IN ({$in}) GROUP BY `firm`"), 'n', 'firm');
    $owed = array_column($db->all("SELECT `firm`, SUM(`amount`) AS `n` FROM `v4_firm_owed` WHERE `firm` IN ({$in}) GROUP BY `firm`"), 'n', 'firm');
    $with = array_flip(array_column($db->all(implode(' UNION ', array_map(fn (string $t): string => "SELECT `s`.`firm` FROM `{$t}` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` <> 0 WHERE `s`.`firm` IN ({$in})", ['v4_firm_staff', 'v4_firm_owed', 'v4_firm_asks']))), 'firm'));
    $out = [];
    foreach ($firms as $f) {
        if (isset(MCC_FIRMS[$f['kind']]) && empty($f['st']['down']) && !isset($with[$f['id']]) && ($n = harrow_firm_needs($f, (int)($wages[$f['id']] ?? 0), (int)($owed[$f['id']] ?? 0))) !== null && $n['most'] > 0) {
            $out[$f['id']] = $n['most'];
        }
    }
    return $out;
}

/** What a lever would do, before anybody pulls it: ['why' => why not, or null, 'title', 'does' => lines, 'bill' => lines, 'when']. Plain text, with today's numbers. */
function econ_bank_plan(string $lever, array $args): array
{
    $args = econ_bank_args($lever, $args);
    $why = econ_bank_bar($lever, $args);
    $x = $why === null ? econ_bank_reckons($lever, $args) : [];
    return ['why' => $why, 'title' => $why === null ? econ_act_title(['lever' => $lever, 'staff' => 1] + $x['row']) : '', 'does' => $x['does'] ?? [], 'bill' => $x['bill'] ?? [], 'when' => $x['when'] ?? ''];
}

/** The row a lever writes, and the words that go with it. The same for the form and for the deed, so what was promised is what is done. */
function econ_bank_reckons(string $lever, array $args): array
{
    global $db;
    $today = econ_day();
    $bank = econ_bank();
    $from = $today + ($bank['day'] >= $today ? 1 : 0);                 // today's work may be done already
    $row = ['lever' => $lever, 'city' => (int)($args['city'] ?? 0), 'what' => '', 'amount' => 0, 'from' => $from, 'until' => $from, 'st' => []];
    $soon = $from === $today ? 'It begins with today\'s reckoning' : 'It begins with tomorrow\'s reckoning';
    $where = $row['city'] > 0 ? city_name($row['city']) : 'every city';
    $n = fn (int|float $x): string => number_format($x);
    [$does, $bill] = [[], []];
    switch ($lever) {
        case 'rate':
            $to = $args['rate'];
            $days = (int)ceil(abs($to - $bank['rate']) / MCC_RESERVE_STEP);
            $row = ['amount' => $to, 'until' => $from + max(0, $days - 1)] + $row;
            $up = $to > $bank['rate'];
            $weak = array_filter(econ_banks(), fn (array $b): bool => $b['state'] !== 'failed' && MCC_RESERVE_HOUSE[$b['id']] - 7 - ($to > 60 ? ($to - 60) * 0.25 : max(0, 40 - $to) * 0.6) < MCC_RESERVE_WEAK[0]);
            $safe = $weak ? 'If it stays there, ' . implode(' and ', array_column($weak, 'name')) . ' will be weak enough for a run.' : 'None of the savings houses should break under that, if trade holds.';
            if ($to === $bank['rate']) {                                   // it was on its way somewhere, and is to stop here
                $does = ['It stays at ' . econ_percent($to) . ' and goes no further towards ' . econ_percent($bank['want']) . '.'];
                $bill = ['What the way to ' . econ_percent($bank['want']) . ' would have done to prices and to work does not come.', $safe];
                $when = 'At once.';
                break;
            }
            $does = [$up ? 'From ' . econ_percent($bank['rate']) . ' up to ' . econ_percent($to) . '. People keep more of what they have and prices cool.' : 'From ' . econ_percent($bank['rate']) . ' down to ' . econ_percent($to) . '. People spend more and more companies open.'];
            $goes = fn (int $r): float => 100 * (exp(MCC_ECON_PASS * ($r > MCC_ECON_RATE[2] ? -0.05 : -0.07) * ($r - MCC_ECON_RATE[2]) / 50) - 1);       // as econ_model() has it
            $by = round($goes($to) - $goes($bank['rate']), 1);
            $does[] = 'In the end living costs about ' . abs($by) . '% ' . ($by < 0 ? 'less' : 'more') . ' than it would have.';
            $bill = [$up ? 'Fewer companies open, there is less work, and those who borrowed from the savings houses fall behind.' : 'Prices warm up, and the savings houses lend to people they should not.',
                $safe];
            $when = "{$soon} and takes " . ($days === 1 ? 'a day' : "{$days} days") . ' at half a point a day. Prices and wages follow in the week or two after.';
            break;
        case 'print':
        case 'burn':
            $m = econ_bank_money();
            $all = intdiv($m['money'] * $args['percent'], 100);
            $days = MCC_RESERVE_OVER[$lever];
            if ($lever === 'print') {
                $houses = intdiv($all * MCC_RESERVE_HOUSES_PART, 100);
                $row = ['amount' => $all - $houses, 'until' => $from + $days - 1, 'st' => ['percent' => $args['percent'], 'health' => max(1, (int)round($args['percent'] * 2 / $days))]] + $row;
                $does = [worth_short($all - $houses) . ' of new money goes to the ' . $n($m['savers']) . ' residents with something put by: half of it shared out by head, about ' . worth_short(intdiv($all - $houses, 2 * max(1, $m['savers']))) . ' each, and half by what they have.',
                    'Another ' . worth_short($houses) . ' goes on the books of the savings houses, which are the sounder for it. Nobody gets to spend that.', 'It is not much to a rich resident and a good deal to a poor one.'];
                [$peak, $at, $half] = econ_bank_foresees(($all - $houses) / max(1, $m['money']), $days);
                $bill = ['Residents have ' . worth_short($m['money']) . ' now. There will be ' . round(($all - $houses) / max(1, $m['money']) * 100, 1) . "% more of it for the same bread, so living costs about {$peak}% more by about day {$at}, half of that within {$half} days, and it goes away slowly.", 'Wages come after prices, not before them, and people trust money less while the presses run.'];
            } else {
                $can = (int)min($all, $m['saved'] * MCC_RESERVE_BURN_MOST / 1e6 * $days);
                $row = ['amount' => $can, 'until' => $from + $days - 1, 'st' => ['percent' => $args['percent']]] + $row;
                $does = ['At most ' . worth_short($can) . ' comes off what ' . $n($m['savers']) . ' residents have put by, about ' . round($can / $days / max(1, $m['saved']) * 100, 2) . '% of it a day.' . ($can < $all ? ' That is as fast as it goes: ' . worth_short($all) . ' would be too much at once.' : ''),
                    'Nobody is left with less than a week\'s living. Whoever a player counts on is passed over, so it may come to less.'];
                [$peak, $at, $half] = econ_bank_foresees(-$can / max(1, $m['money']), $days);
                $bill = ['There is less to spend: trade slows, fewer companies open and some let people go.', 'Living costs about ' . abs($peak) . "% less by about day {$at}, half of that within {$half} days. Wages take longer to come down, and somebody will mind."];
            }
            $when = "{$soon}, for {$days} days. Prices begin to move in the week after, and are half way in two.";
            break;
        case 'cap':
            $good = $args['good'];
            $is = econ_bank_prices($good, $row['city']);
            $over = array_filter($is, fn (int $p): bool => $p > 10 * $args['max']);
            $row = ['what' => $good, 'amount' => 10 * $args['max'], 'until' => $from + $args['days'] - 1, 'st' => []] + $row;
            $does = ['Nobody ' . ($row['city'] > 0 ? 'in ' . $where : 'anywhere') . " may ask more than {$args['max']}% of the usual for " . strtolower(MCC_ECON_NAMES[$good]) . ". What players pay is not touched."];
            $does[] = !$is ? 'There are no prices to go by yet.' : ($row['city'] > 0 ? 'It is ' . round(reset($is) / 10) . '% there now' . ($over ? '.' : ', so for the moment nobody will notice.') : 'It is over that in ' . count($over) . ' of ' . count($is) . ' cities now' . ($over ? ', the dearest at ' . round(max($over) / 10) . '%.' : ', so for the moment nobody will notice.'));
            $bill = ['Where it holds a price down the shelves empty: it is cheap, and there is none. Some of it is sold round the back for what it is worth.', 'What it holds back is not gone. When it ends the price jumps, up to ' . round(100 * (exp(MCC_ECON_LOOSE) - 1)) . '% in a day, and goes past where it began until the shelves are full again.'];
            $when = "{$soon} and lasts {$args['days']} days.";
            break;
        case 'bailout':
            $days = MCC_RESERVE_OVER['bailout'];
            if ($args['whom'] === 'house') {
                $b = econ_banks()[$args['bank']];
                $m = econ_bank_money($args['bank']);
                $cost = max(1, intdiv($m['saved'] * MCC_RESERVE_RESCUE[0], 100));
                $row = ['city' => 0, 'what' => 'house', 'amount' => $cost, 'until' => $from + $days - 1, 'st' => ['bank' => $args['bank']]] + $row;
                $does = ["{$b['name']} has " . $n($m['savers']) . ' savers with ' . worth_short($m['saved']) . ', and its health is ' . $b['health'] . ' out of 100. It gets about ' . worth_short($cost) . ' of new money and pays out what it owes them.', 'Its health goes up by ' . MCC_RESERVE_RESCUE[1] . ' a day, and a run ends with the first of them.'];
                $bill = ['It has learnt that somebody pays. For ' . MCC_RESERVE_RESCUE[2] . ' days after it lends more carelessly than it did' . ($b['rescued'] > 0 ? ', and it has been saved before.' : '.'), 'The ' . worth_short($cost) . ' is new, so it is in the prices next week.'];
            } else {
                $down = $GLOBALS['mcc_econ_down'][$args['city']] ?? econ_bank_firms_down($args['city']);       // econ_bank_bar() has just looked, and asks afresh every time
                $sum = array_sum($down);
                $row = ['what' => 'firms', 'amount' => intdiv($sum * MCC_RESERVE_FIRMS_OVER, 100), 'until' => $from + $days - 1] + $row;
                $does = [(count($down) === 1 ? "One company in {$where} cannot pay its way. It needs about " : $n(count($down)) . " companies in {$where} cannot pay their way. They need about ") . worth_short($sum) . ' today: rent and wages that are owing, and a float for the till. It never comes to more than ' . worth_short($row['amount']) . '.', 'A company with a player in it is left alone.'];
                $bill = ['Whoever is saved stops trying so hard: ' . -MCC_RESERVE_LAZY[0] . '% less trade for ' . MCC_RESERVE_LAZY[1] . ' days.', 'It is all new money, so it is in the prices next week.'];
            }
            $when = "{$soon}, a third of them a day.";
            $args['whom'] === 'house' && $when = "{$soon} and takes {$days} days.";
            break;
        case 'holiday':
            $row = ['amount' => 100 - intdiv(MCC_RESERVE_DUES[0], 10), 'until' => $from + $args['days'] - 1, 'st' => ['back' => $from + 2 * $args['days'] - 1, 'days' => $args['days']]] + $row;
            $f = array_map(intval(...), $db->row("SELECT COUNT(DISTINCT `f`.`id`) AS `n`, COALESCE(SUM(`b`.`fees`), 0) AS `fees`, COUNT(DISTINCT `b`.`day`) AS `days` FROM `v4_firms` AS `f` LEFT JOIN `v4_firm_books` AS `b` ON `b`.`firm` = `f`.`id` AND `b`.`day` BETWEEN ? AND ? WHERE `f`.`npc` = 1 AND `f`.`state` = 'open'" . ($row['city'] > 0 ? ' AND `f`.`city` = ' . $row['city'] : ''), [firm_today() - 7, firm_today() - 1]));
            $fees = intdiv($f['fees'], max(1, $f['days']));
            $does = ['The ' . $n($f['n']) . " companies of residents in {$where} pay half their dues, after a first day at three quarters. They have been paying about " . worth_short($fees) . ' a day, so it leaves them about ' . worth_short($fees * (1000 - MCC_RESERVE_DUES[0]) / 1000) . ' a day.', 'What players pay, in company dues or in tax, stays as it is.'];
            $bill = ['Afterwards they pay ' . (MCC_RESERVE_DUES[2] - 1000) / 10 . "% more than the usual for {$args['days']} days, about " . worth_short($fees * (MCC_RESERVE_DUES[2] - 1000) / 1000) . ' a day. Those who spent the holiday on a bigger sign will feel it.'];
            $when = "{$soon}, lasts {$args['days']} days, and is paid for in the {$args['days']} after that.";
            break;
        default:
            $b = econ_banks()[$args['bank']];
            $m = econ_bank_money($args['bank']);
            $percent = max(MCC_RESERVE_LOSE[0], min(MCC_RESERVE_LOSE[1], 38 - intdiv($b['health'], 4)));
            $next = MCC_ECON_BANKS[($args['bank'] + 1) % count(MCC_ECON_BANKS)];
            $end = $from + MCC_RESERVE_RUN + MCC_RESERVE_THIN;
            $row = ['what' => 'house', 'amount' => $percent, 'until' => $end, 'st' => ['bank' => $args['bank'], 'n' => 0]] + $row;
            $does = ["{$b['name']} has " . $n($m['savers']) . ' savers with ' . worth_short($m['saved']) . ". Two days of queues, and then they lose about {$percent}% of it over three: " . worth_short($m['saved'] * $percent / 100) . ' at the most.', 'Nobody is left with less than a week\'s living, and whoever a player counts on loses nothing. Players do not bank there.'];
            $bill = ['For ' . MCC_RESERVE_THIN . ' days nobody lends as they did, so fewer companies open and fewer grow.', "{$next} is shaken by it, and people trust money less.", 'The losses are not made good by anybody.'];
            $when = "{$soon}. It takes five days to happen and two weeks to get over.";
    }
    return ['row' => $row, 'does' => $does, 'bill' => $bill, 'when' => $when];
}

/** What a good costs in a city, or in all of them, by the last day that is worked out: city => thousandths. */
function econ_bank_prices(string $good, int $city): array
{
    global $db;
    $day = (int)$db->value('SELECT MAX(`day`) FROM `v4_econ_days` WHERE `city` = 0', [], 0);
    return $day === 0 || !isset(MCC_ECON_GOODS[$good]) ? [] : array_map(intval(...), array_column($db->all("SELECT `city`, `{$good}` AS `n` FROM `v4_econ_days` WHERE `day` = ? AND " . ($city > 0 ? '`city` = ' . $city : '`city` > 0') . ' ORDER BY `city`', [$day]), 'n', 'city'));
}

/** Pull it. ['ok', 'why', 'title', 'id']. Everything is asked again while the residents stand still, so that of two presses one is refused. */
function econ_bank_pull(string $lever, array $args, int $staff): array
{
    global $db;
    $args = econ_bank_args($lever, $args);
    $no = fn (string $why): array => ['ok' => false, 'why' => $why, 'title' => '', 'id' => 0];
    if (($why = econ_bank_bar($lever, $args)) !== null) {
        return $no($why);
    }
    return string_alone(function () use ($db, $lever, $args, $staff, $no): array {
        try {
            return $db->transaction(function () use ($db, $lever, $args, $staff): array {
                if (($why = econ_bank_bar($lever, $args)) !== null) {
                    string_no($why);
                }
                ['row' => $row, 'bill' => $bill] = econ_bank_reckons($lever, $args);
                if ($lever === 'rate') {                               // the last word counts
                    $db->exec("UPDATE `v4_econ_acts` SET `state` = 'off', `until` = ? WHERE `lever` = 'rate' AND `state` = 'on'", [econ_day()]);
                }
                $title = econ_act_title(['staff' => max(1, $staff)] + $row);
                $id = $db->insert('v4_econ_acts', ['staff' => max(1, $staff), 'at' => time(), 'bill' => substr(implode(' ', $bill), 0, 255), 'st' => json_encode($row['st'])] + $row);
                econ_bank_says($lever, $row);
                function_exists('staff_log') && staff_log("The Reserve: {$title}");
                if ($lever === 'rate') {
                    $db->exec('UPDATE `v4_econ` SET `want` = ?, `want_at` = ? WHERE `id` = 1', [$args['rate'], time()]);
                }
                return ['ok' => true, 'why' => '', 'title' => $title, 'id' => $id];
            });
        } catch (DomainException $e) {
            return $no($e->getMessage());
        }
    }, $no('The residents are busy. Try again in a moment.'));
}

/** What the public hears on the day. Of a house that is to go under, nothing: that is what the queue is for. */
function econ_bank_says(string $lever, array $row): void
{
    $in = $row['city'] > 0 ? 'in ' . city_name($row['city']) : 'everywhere';
    $good = strtolower(MCC_ECON_NAMES[$row['what']] ?? '');
    $line = match ($lever) {
        'rate' => $row['amount'] === econ_bank()['rate'] ? 'The Reserve is leaving its rate at ' . econ_percent($row['amount']) . '.' : 'The Reserve means to have its rate at ' . econ_percent($row['amount']) . '. It will take its time.',
        'print' => 'The Reserve\'s presses are running. Residents with something put by will find more of it in the morning.',
        'burn' => 'The Reserve is calling money in. It asks for the old notes first and does not send new ones.',
        'cap' => "The Reserve has set a limit on what {$good} may cost {$in}: " . intdiv($row['amount'], 10) . '% of the usual.',
        'bailout' => $row['what'] === 'house' ? 'The Reserve is standing behind ' . MCC_ECON_BANKS[(int)$row['st']['bank']] . ', with its chequebook out.' : "The Reserve is paying the debts of residents' companies {$in} that cannot.",
        'holiday' => "Residents' companies {$in} are let off half their dues for {$row['st']['days']} days. The other half is only sleeping.",
        default => '',
    };
    $line !== '' && econ_note($lever, $line, $row['city'], 2);
}

/** The line for a cap or a holiday that is over. $bill: whether there is something to pay for it. */
function econ_bank_over(array $a, bool $bill = true): void
{
    if ($a['lever'] === 'cap') {
        $by = $a['st']['by'] ?? [];
        econ_note('cap', MCC_ECON_NAMES[$a['what']] . ' may cost what it likes again' . ($a['city'] ? ' in ' . city_name($a['city']) : '') . ($by && max($by) >= 30 ? ', and it has been thinking about it.' : '.'), $a['city']);
        return;
    }
    econ_note('holiday', 'The tax holiday for residents\' companies ' . ($a['city'] ? 'in ' . city_name($a['city']) : 'everywhere') . ' is over.' . ($bill ? ' The city would like its money now, and a little more.' : ''), $a['city']);
}

/** End one early. Why not, or null. What is done stays done, and so does the bill for it: a cap still jumps, a holiday is still paid for, for as many days as it lasted. */
function econ_bank_stop(int $act, int $staff): ?string
{
    global $db;
    return string_alone(function () use ($db, $act): ?string {
        try {
            $db->transaction(function () use ($db, $act): void {
                $a = econ_act($act, true);
                if ($a === null || $a['state'] !== 'on') {
                    string_no('That is over already.');
                }
                $day = econ_day();
                $n = (int)($a['st']['n'] ?? 0);
                $to = ['state' => 'stopped', 'until' => $day, 'st' => $a['st']];
                if ($a['lever'] === 'cap' || $a['lever'] === 'holiday') {
                    if ($day > $a['until']) {
                        string_no($a['lever'] === 'cap' ? 'It is off already. What is left is the price catching up.' : 'The holiday is over. This is the bill, and that cannot be stopped.');
                    }
                    if ($a['from'] <= $day) {                          // it has been felt, so there is something to pay for
                        $to = ['state' => 'on', 'until' => $day - 1] + $to;
                        $a['lever'] === 'holiday' && $to['st']['back'] = $day - 1 + $day - $a['from'];
                        if ($a['lever'] === 'holiday' && $day === $a['from']) {
                            $to = ['state' => 'stopped', 'until' => $day] + $to;
                        }
                    }
                } elseif ($a['lever'] === 'fail') {
                    $done = MCC_RESERVE_RUN + MCC_RESERVE_LOSING;
                    if ($n >= $done) {
                        string_no('It has happened. People will lend again when they feel like it.');
                    }
                    $house = (int)$a['st']['bank'];
                    if (empty($a['st']['fell']) && $a['done'] > 0) {
                        string_no('Its savers are losing money this very minute. Try again when the day is counted.');
                    }
                    if (empty($a['st']['fell'])) {
                        $n > 0 && $db->exec("UPDATE `v4_econ_banks` SET `state` = 'open', `since` = ?, `health` = GREATEST(`health`, ?), `cut` = 0 WHERE `id` = ?", [$day, MCC_RESERVE_WEAK[1], $house]);       // before that nobody has asked it for anything
                        $n > 0 && econ_note('house', MCC_ECON_BANKS[$house] . ' paid everybody who asked, and by the afternoon nobody did.');
                    } else {                                           // the rest of the losses are let off. It stays shut, and nobody lends
                        $to = ['state' => 'on', 'until' => $a['until']] + $to;
                        $to['st'] = ['n' => $done] + array_diff_key($a['st'], array_flip(['d', 'at', 'ppm', 'head', 'most']));
                        $db->exec('UPDATE `v4_econ_banks` SET `cut` = 0, `lost` = `lost` + ? WHERE `id` = ?', [$a['done'] - (int)($a['st']['told'] ?? 0), $house]);
                    }
                }
                $db->exec('UPDATE `v4_econ_acts` SET `state` = ?, `until` = ?, `st` = ? WHERE `id` = ?', [$to['state'], $to['until'], json_encode($to['st']), $act]);
                if ($a['from'] > $day && in_array($a['lever'], ['rate', 'print', 'cap', 'holiday'], true)) {        // it was given out already
                    econ_note($a['lever'], 'The Reserve has thought better of it.', (int)$a['city']);
                }
                if ($a['from'] <= $day && in_array($a['lever'], ['cap', 'holiday'], true) && ($to['state'] === 'stopped' || econ_bank()['day'] >= $day)) {        // the day's reckoning would have said so, and it has been
                    econ_bank_over($a, $to['state'] !== 'stopped');
                }
                function_exists('staff_log') && staff_log('The Reserve, stopped: ' . econ_act_title($a));
                if ($a['lever'] === 'rate') {                          // it stays where it has got to
                    $db->exec('UPDATE `v4_econ` SET `want` = `rate`, `want_at` = ? WHERE `id` = 1', [time()]);
                }
            });
            return null;
        } catch (DomainException $e) {
            return $e->getMessage();
        }
    }, 'The residents are busy. Try again in a moment.');
}
