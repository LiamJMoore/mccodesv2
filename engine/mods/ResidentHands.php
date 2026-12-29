<?php
declare(strict_types=1);

/**
 * LMCodes: ordinary hands. The people on the payroll of a company residents run (npc = 1), beyond the posts of MCC_FIRMS that players can have: porters, stokers, the
 * boy who sweeps up. Residents only, one company each, one small row each (v4_resident_hands).
 *
 * WHAT A COMPANY WANTS. There is work for so many at size 1 (MCC_HANDS), and for more with every size. What they bring in goes by the trade there is, and each one more brings
 *     less than the last (resident_hands_bring()), so an owner takes on as many as pay for themselves, as well as that owner can judge. They are let go when trade falls or a week was bad.
 * WHAT THEY GET. A day's wage out of the till when the day is closed, after the players, the bills and the rent. A company that does well has to pay more, or a rival does. Two days
 *     without pay and half of them walk. Of a good day's profit they have a share (MCC_HANDS_SHARE), once the bad days before it are made good, which is how the money of a few owners gets about. Nothing is owed to them afterwards, so a city that stood still for a week has no bill waiting for it: each day pays its own.
 * WHERE THE MONEY GOES. Into what they have put by (v4_resident_means, resident_purses()), less what living costs. It is in no pocket and in no bank. No player can mug it, win it, sell to it or
 *     charge it rent, so what a player can get out of residents is what it was before anybody here had a wage. Residents at a post are paid the same way.
 * WHO THEY ARE. Never an owner, somebody at a post, the boss of a gang or whoever runs a city. In bed or in a cell when the day is closed they bring nothing and are paid nothing. Being
 *     left a company, opening one, a post, leaving the city or being washed out of it ends it, and resident_hands_tidy() looks once a day for anybody that was missed.
 *
 * WHAT IT COSTS. Two statements for a company when its day is closed, and a handful when its owner looks in, however many there are. Nothing by the minute, and nothing for each of them.
 *
 * WHAT A CITY IS LIKE TO LIVE IN (Economy.php) is in all of it: what living costs, what a day's work fetches there, what it brings, and whether they are out on strike. Everything as usual is 1.0, and changes nothing.
 *
 * THE MONEY MOVES IN: resident_hands_day() (till to purses, and what they bring to the till), resident_purses() (into the purses). Nowhere else.
 */
/** How many hands a company of size 1 has work for, and what each is paid a day when nothing is out of the ordinary. */
const MCC_HANDS = ['stand' => [2, 450], 'cart' => [2, 480], 'garage' => [5, 700], 'laundry' => [7, 750], 'press' => [10, 850], 'brewery' => [13, 1000], 'club' => [18, 1150], 'trucks' => [24, 1350], 'studio' => [26, 1450], 'ships' => [36, 1700],
    'mine' => [42, 1850], 'airline' => [50, 2000], 'casino' => [44, 1900], 'rig' => [52, 2100]];
const MCC_HANDS_BRING = 2.2;               // what the first of them brings on an ordinary day, in wages. See resident_hands_bring()
const MCC_HANDS_PAY = [85, 160];           // percent of that wage: the least anybody pays, and the most
const MCC_HANDS_SHARE = 45;                // percent of what a good day has left, over and above an ordinary one, that is theirs. The more a company makes, the more of it goes to those who made it
const MCC_HANDS_BEHIND = 5;                // ordinary days' takings: the most that bad days can leave to be made good before there is a share again
const MCC_HANDS_RAMP = 5;                  // days an owner takes to fill a payroll at the least, so that there is time to see what the first of them bring
const MCC_HANDS_LOOK = 1000;               // people looked over in one step of resident_hands_tidy()
const MCC_HANDS_UNPAID = 2;                // days without all of the wage before half of them walk out
const MCC_HANDS_LIVING = 3;                // percent of what they have put by that a day costs them
const MCC_HANDS_NEWS = 12;                 // so many taken on or let go at once is worth a line now and then
const MCC_HANDS_NEVER = 4294967295;        // v4_resident_means.next of somebody who is not looking for a company

/** How many a company of this size has work for. */
function resident_hands_full(string $kind, int $size): int
{
    return (int)round(MCC_HANDS[$kind][0] * firm_scale($size));
}

/** What $n of them bring in on a day with so much trade, 1 being all a company of this size could wish for. The first ones do the most good. */
function resident_hands_bring(string $kind, int $size, int $n, float $trade): float
{
    $full = max(1, resident_hands_full($kind, $size));
    $x = min(1.0, $n / $full);
    return MCC_HANDS[$kind][1] * $full * MCC_HANDS_BRING * $trade * ($x - $x * $x / 3);
}

/** The trade a company has, 1 being all that one of its size could wish for: its own pull, and what the others leave of the custom. */
function resident_hands_trade(array $f, float $crowd): float
{
    return min(1.4, $f['pull'] / 100 / firm_scale($f['size']) * $crowd);
}

/** The number on the payroll and what a day of them costs: [n, wages]. */
function resident_hands_of(int $firm): array
{
    global $db;
    return array_map('intval', array_values($db->row('SELECT COUNT(*) AS `n`, COALESCE(SUM(`wage`), 0) AS `wages` FROM `v4_resident_hands` WHERE `firm` = ?', [$firm])));
}

/** Wages put by, userid => dollars, for residents only: on top of what living has left of the rest. One write for all of them. Whoever saves for a company of their own (resident_means()) has their living reckoned there. $living: how dear that is in the city that pays them (econ_living()). */
function resident_purses(array $paid, float $living = 1.0): void
{
    global $db;
    $paid = array_filter($paid, fn (int $n): bool => $n > 0);
    if (!$paid) {
        return;
    }
    ksort($paid);
    $now = time();
    $rows = [];
    foreach ($paid as $id => $n) {
        $rows[] = '(' . (int)$id . ", {$n}, {$n}, {$now}, " . MCC_HANDS_NEVER . ')';
    }
    $m = '`v4_resident_means`';
    $only = "{$m}.`next` = " . MCC_HANDS_NEVER;
    $db->exec("INSERT INTO {$m} (`userid`, `saved`, `worth`, `at`, `next`) VALUES " . implode(', ', $rows) . " ON DUPLICATE KEY UPDATE
        `saved` = IF({$only}, FLOOR({$m}.`saved` * EXP(-" . MCC_HANDS_LIVING / 100 * $living . " * GREATEST(0, {$now} - CAST({$m}.`at` AS SIGNED)) / 86400)), {$m}.`saved`) + VALUES(`saved`),
        `worth` = IF({$only}, {$m}.`saved`, {$m}.`worth` + VALUES(`worth`)), `at` = IF({$only}, {$now}, {$m}.`at`)");
}

/**
 * The hands' part of a day that has just been worked out and is not written down yet: what they brought, and their pay. $f and $r are what firm_day() returned, $crowd what is left of the trade, $end the midnight
 * it ended at. Whoever came after it began is not in it. In the transaction that closes the day, with the company locked. $dear: what things fetch in this city, 1.0 as usual (econ_cost()). $out: they were on strike,
 * so they brought nothing and are owed nothing; that is not a day without pay, and nobody leaves over it.
 */
function resident_hands_day(array &$f, array &$r, float $crowd, int $end, bool $open, float $dear = 1.0, bool $out = false): void
{
    global $db;
    $trade = resident_hands_trade($f, $crowd);
    $roll = $f['st']['roll'] ?? ['trade' => $trade, 'pay' => 100, 'short' => 0];
    if ($open) {
        $roll['trade'] = round(0.8 * $roll['trade'] + 0.2 * $trade, 3);
    }
    $there = $db->all('SELECT `h`.`userid`, `h`.`wage` FROM `v4_resident_hands` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` AND `u`.`hospital` = 0 AND `u`.`jail` = 0 WHERE `h`.`firm` = ? AND `h`.`since` <= ?', [$f['id'], $end - 86400]);
    if ($there && $out) {
        resident_book('strike', 0, count($there));
        $r['notes'][] = 'The hands were out. It was quiet, and it paid like it.';
    } elseif ($there) {
        $wages = array_map('intval', array_column($there, 'wage', 'userid'));
        $made = $open ? (int)(resident_hands_bring($f['kind'], $f['size'], count($there), $trade) * $dear * random_int(85, 115) / 100) : 0;
        $f['till'] += $made;
        $r['sales'] += $made;
        $part = $open ? 1.0 : 0.5;                                       // nobody is needed behind a locked door, and nobody can live on nothing
        $bill = (int)(array_sum($wages) * $part);
        // a day for the players and the landlord stays where it is: hands never cost a player their wage
        $can = max(0, min($bill, $f['till'] - $r['keep'] - (int)(firm_gross($f) * MCC_FIRMS[$f['kind']]['fees'])));
        $part *= $bill > 0 ? $can / $bill : 0;
        $left = $r['sales'] + $r['other'] - $r['goods'] - $r['wages'] - $r['hands'] - $r['running'] - $r['fees'] - $r['upkeep'] - $r['losses'] - $can;
        // some trades have nine lean days and a fat one: what the lean ones cost comes off first, or the owner would pay for those alone and share the rest
        $over = $left - MCC_RESIDENT_FIRM_GAIN * firm_gross($f) + (int)($roll['behind'] ?? 0);
        $roll['behind'] = (int)max(-MCC_HANDS_BEHIND * firm_gross($f), min(0, $over));
        $extra = $can < $bill ? 0 : (int)max(0, min($over * MCC_HANDS_SHARE / 100, $f['till'] - $r['keep'] - $can));
        $paid = array_map(fn (int $w): int => (int)($w * $part + $extra * $w / array_sum($wages)), $wages);
        $sum = array_sum($paid);
        $f['till'] -= $sum;
        $r['wages'] += $sum;
        resident_purses($paid, econ_living($f['city']));
        resident_book('hands', 0, count($there));
        $roll['short'] = $can < $bill * 0.95 ? (int)$roll['short'] + 1 : 0;
        if ($roll['short'] >= MCC_HANDS_UNPAID) {
            $gone = resident_hands_off($f['id'], (int)ceil(count($there) / 2));
            $r['notes'][] = ($gone === 1 ? 'One of the hands has' : "{$gone} of the hands have") . ' stopped coming in. It was the wages, or rather it was not.';
        }
    } else {
        $roll['short'] = 0;
    }
    $f['st']['roll'] = $roll;
}

/** So many go, those who came last first. Returns how many did. */
function resident_hands_off(int $firm, int $n): int
{
    global $db;
    $gone = $n < 1 ? 0 : $db->exec('DELETE FROM `v4_resident_hands` WHERE `firm` = ? ORDER BY `since` DESC, `userid` DESC LIMIT ' . $n, [$firm]);
    $gone > 0 && resident_book('letgo', 0, $gone);
    return $gone;
}

/** These have something else to do from now on, whoever they worked for. */
function resident_hands_leave(int ...$ids): void
{
    global $db;
    $ids && $db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` IN (' . implode(', ', $ids) . ')');
}

/** Somebody has a new home, and a company in any other city has to do without them. */
function resident_hands_moved(int $id): void
{
    global $db;
    // looked up first: a DELETE that joined them would hold the company as well, and whoever calls this has people locked already
    if ($db->value('SELECT 1 FROM `v4_resident_hands` AS `h` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `h`.`userid` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `h`.`firm` WHERE `h`.`userid` = ? AND `f`.`city` <> `r`.`home`', [$id]) !== null) {
        resident_hands_leave($id);
    }
}

/** Up to $n residents with no company, no post and nothing to run: those of this city who are in no gang first, then of any city, then anybody. Found from a number thrown at random onwards. */
function resident_hands_find(int $city, int $n): array
{
    global $db;
    $ends = $db->row('SELECT MIN(`userid`) AS `a`, MAX(`userid`) AS `b` FROM `v4_residents`');
    $from = random_int((int)$ends['a'], max((int)$ends['a'], (int)$ends['b']));
    $got = [];
    foreach ([[$city, $from, 0], [$city, 0, 0], [0, $from, 0], [0, 0, 0], [0, 0, 1]] as [$home, $at, $gangs]) {
        if (count($got) >= $n) {
            break;
        }
        foreach ($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND ' . ($gangs ? '' : '`u`.`gang` = 0 AND ') . ($home > 0 ? '`r`.`home` = ? AND ' : '') . '`r`.`userid` >= ? AND NOT EXISTS (SELECT 1 FROM `v4_resident_hands` AS `h` WHERE `h`.`userid` = `r`.`userid`)
            AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` WHERE `s`.`userid` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = `r`.`userid`) AND `r`.`userid` NOT IN (SELECT `gangPRESIDENT` FROM `gangs`)
            AND `r`.`userid` NOT IN (SELECT `userid` FROM `v4_hall_terms` WHERE `week` = ? AND `ousted` = 0) ORDER BY `r`.`userid` LIMIT ' . ($n + 0), $home > 0 ? [$home, $at, turf_week()] : [$at, turf_week()]) as $r) {
            count($got) < $n && $got[(int)$r['userid']] = true;
        }
    }
    return array_keys($got);
}

/** Take on $n at this wage: whoever is free, and a few from a rival in the same city who pays a good deal less. Returns how many came. The company is locked. */
function resident_hands_hire(array $f, int $n, int $wage): int
{
    global $db;
    $ids = resident_hands_find($f['city'], $n);
    $came = 0;
    if ($ids) {
        $now = time();
        $came = $db->exec('INSERT IGNORE INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES ' . implode(', ', array_map(fn (int $id): string => "({$id}, {$f['id']}, {$wage}, {$now})", $ids)));
        $came > 0 && resident_book('taken', 0, $came);
    }
    if ($came < $n || random_int(1, 6) === 1) {
        $less = intdiv($wage * 8, 10);
        $rivals = $db->all("SELECT `f`.`id`, `f`.`name` FROM `v4_firms` AS `f` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? AND `f`.`id` <> ? AND EXISTS (SELECT 1 FROM `v4_resident_hands` AS `h` WHERE `h`.`firm` = `f`.`id` AND `h`.`wage` < ?)", [$f['city'], $f['id'], $less]);
        if ($rivals) {
            $from = $rivals[random_int(0, count($rivals) - 1)];
            $over = $db->exec('UPDATE `v4_resident_hands` SET `firm` = ?, `wage` = ?, `since` = ? WHERE `firm` = ? AND `wage` < ? ORDER BY `userid` LIMIT ' . (1 + intdiv($n, 5)), [$f['id'], $wage, time(), (int)$from['id'], $less]);
            if ($over > 0) {
                firm_note((int)$from['id'], [($over === 1 ? 'One of the hands has' : "{$over} of the hands have") . ' gone to ' . resident_plain($f['name']) . ', who pay more.']);
                $came += $over;
            }
        }
    }
    return $came;
}

/** What an ordinary week has left: ['days' => closed days in the last fourteen, 'net' => profit a day, 'take' => takings a day], from the books. Asked once for a company in hand. */
function resident_firm_results(array &$f): array
{
    global $db;
    if (!isset($f['results'])) {
        $b = $db->row('SELECT COUNT(*) AS `days`, COALESCE(SUM(`sales` + `other`), 0) AS `take`, COALESCE(SUM(`sales` + `other` - `goods` - `wages` - `hands` - `running` - `fees` - `upkeep` - `losses`), 0) AS `net` FROM `v4_firm_books` WHERE `firm` = ? AND `day` BETWEEN ? AND ?',
            [$f['id'], max(firm_today() - 14, intdiv($f['opened'], 86400) + 1), firm_today() - 1]);
        $n = max(1, (int)$b['days']);
        $f['results'] = ['days' => (int)$b['days'], 'net' => (int)((int)$b['net'] / $n), 'take' => (int)((int)$b['take'] / $n)];
    }
    return $f['results'];
}

/** What this owner would pay, in percent of the ordinary wage: a share of a good week is what keeps people, and a slack owner has not noticed what others pay. */
function resident_hands_pay(array $f, array $results): int
{
    $over = $results['days'] < 5 ? 0 : 200 * ($results['net'] / max(1, firm_gross($f)) - 0.08);
    return (int)max(MCC_HANDS_PAY[0], min(MCC_HANDS_PAY[1], 100 + $over - (empty($f['st']['slack']) ? 0 : 10)));
}

/** How many this owner thinks are worth their wage: until one more would not bring it in. Where wages have gone up as much as prices have, it comes to the same; it is the difference that costs people their work. A poor head for business is out by up to a third either way, and somebody with drive takes a few on for the look of it. */
function resident_hands_want(array $f, int $pay): int
{
    $trade = max(0.05, (float)($f['st']['roll']['trade'] ?? 0.8));
    $wrong = (100 - resident_firm_head($f)) / 100 * ((crc32("hands/{$f['id']}/" . intdiv(firm_today(), 7)) & 0x3fffffff) % 67 - 33) / 100;
    $x = 1.5 * (1 - $pay * econ_wage((int)$f['city']) / econ_cost((int)$f['city']) / 100 / MCC_HANDS_BRING / $trade) + $wrong + (resident_drive((int)$f['owner']) >= 90 ? 0.15 : 0);
    return max($trade >= 0.5 ? 1 : 0, (int)round(resident_hands_full($f['kind'], $f['size']) * max(0.0, min(1.0, $x))));
}

/** The owner looks at the payroll, once a day: what is paid, who is taken on, who is let go. The company is locked; the caller saves it. */
function resident_hands_look(array &$f): void
{
    global $db;
    if (econ_out($f)) {
        return;                                                          // nobody is taken on or let go across a picket line
    }
    $won = resident_firm_results($f);
    // one that has just opened hopes for the best. One that was here before anybody had hands knows what trade it has
    $f['st']['roll'] ??= ['trade' => time() - $f['opened'] < 2 * 86400 ? 0.8 : round(resident_hands_trade($f, resident_firm_crowd($f['kind'])), 3), 'pay' => 100, 'short' => 0];
    $was = (int)$f['st']['roll']['pay'];
    $pay = $was + max(-10, min(10, resident_hands_pay($f, $won) - $was));
    $f['st']['roll']['pay'] = $pay;
    $wage = econ_hand_wage($f, $pay);
    $fetch = (int)round(econ_wage($f['city']) * 1000);                    // what a day's work fetches in this city, and what it did when they were last given a rise for it
    $dearer = $fetch > (int)($f['st']['roll']['fetch'] ?? 1000);
    [$before, $now] = [max(1000, (int)($f['st']['roll']['fetch'] ?? 1000)), max(1000, $fetch)];
    if ($now < $before && !string_firm_free($f['id'])) {                 // a player works there: what dear times put on its wages goes again when they do
        $db->exec('UPDATE `v4_resident_hands` SET `wage` = LEAST(`wage`, GREATEST(?, CEIL(`wage` * ? / ?))) WHERE `firm` = ?', [$wage, $now, $before, $f['id']]);
    }
    if ($fetch !== (int)($f['st']['roll']['fetch'] ?? 1000)) {
        $f['st']['roll']['fetch'] = $fetch;
    }
    [$n, $bill] = resident_hands_of($f['id']);
    if (($pay > $was || $dearer) && $n > 0) {                            // what somebody was promised stays; more is for everybody
        $db->exec('UPDATE `v4_resident_hands` SET `wage` = ? WHERE `firm` = ? AND `wage` < ?', [$wage, $f['id'], $wage]);
        $bill = max($bill, $n * $wage);
    }
    $full = resident_hands_full($f['kind'], $f['size']);
    $want = resident_hands_want($f, $pay);
    $day = firm_reserve($f['id']) + $bill;
    if ($n > 0 && ($f['till'] < 2 * $day || ($won['days'] >= 5 && $won['net'] < 0 && $f['till'] < 3 * $day + firm_gross($f)))) {
        $want = min($want, $n - max(1, intdiv($n, 4)));                  // a bad week, and nothing to sit it out on
    }
    if ($want < $n - intdiv($full, 10)) {
        $gone = resident_hands_off($f['id'], $n - $want);
        firm_note($f['id'], [$gone === 1 ? 'One of the hands was let go.' : "{$gone} of the hands were let go."]);
        resident_hands_said($f, $gone, 'has let %d people go at ');
    } elseif ($want > $n) {
        $more = min($want - $n, max(2, (int)ceil($full / MCC_HANDS_RAMP)), intdiv(max(0, intdiv($f['till'], 3) - $day), $wage));       // three days of all of them in the till, or they are not asked in
        $came = $more > 0 ? resident_hands_hire($f, $more, $wage) : 0;
        if ($came > 0) {
            firm_note($f['id'], [$came === 1 ? 'Took on another hand.' : "Took on {$came} hands."]);
            resident_hands_said($f, $came, 'has taken on %d people at ');
        }
    }
}

/** A line for the story book when many come or go at once, now and then. */
function resident_hands_said(array $f, int $n, string $what): void
{
    if ($n >= MCC_HANDS_NEWS && random_int(1, 3) === 1) {
        resident_news('firm', (int)$f['owner'], sprintf($what, $n) . resident_plain($f['name']), $f['city'], 2);
    }
}

/**
 * Once a day, whoever was missed: hands of a company that is not there any more, those who are not hands any more, and whoever has a gang or a city to run by now. So many people at a time (MCC_HANDS_LOOK),
 * $m['hands'] being where it has got to, 0 when it is through. They are looked up without holding anybody up, and only what has to change is written. Returns how many went.
 */
function resident_hands_tidy(array &$m): int
{
    global $db;
    $from = max(1, (int)($m['hands'] ?? 1));
    $to = $from + MCC_HANDS_LOOK - 1;
    $m['hands'] = $to < (int)$db->value('SELECT GREATEST((SELECT COALESCE(MAX(`userid`), 0) FROM `v4_resident_hands`), (SELECT COALESCE(MAX(`userid`), 0) FROM `v4_resident_means`))') ? $to + 1 : 0;
    // whoever has had no wage for a week has gone on living all the same
    $idle = array_column($db->all('SELECT `userid` FROM `v4_resident_means` WHERE `userid` BETWEEN ? AND ? AND `next` = ' . MCC_HANDS_NEVER . ' AND `at` < ?', [$from, $to, time() - 7 * 86400]), 'userid');
    if ($idle) {
        $by = [];                                                        // who lives where living costs the same: one lot, while everything is as usual
        $homes = econ_now() === [] ? [] : array_column($db->all('SELECT `userid`, `home` FROM `v4_residents` WHERE `userid` IN (' . implode(', ', $idle) . ')'), 'home', 'userid');
        foreach ($idle as $id) {
            $by[(string)(isset($homes[$id]) ? econ_living((int)$homes[$id]) : 1.0)][] = $id;
        }
        foreach ($by as $living => $ids) {
            $db->exec('UPDATE `v4_resident_means` SET `saved` = FLOOR(`saved` * EXP(-' . MCC_HANDS_LIVING / 100 * (float)$living . ' * GREATEST(0, ? - CAST(`at` AS SIGNED)) / 86400)), `worth` = `saved`, `at` = ? WHERE `userid` IN (' . implode(', ', $ids) . ') AND `next` = ' . MCC_HANDS_NEVER, [time(), time()]);
        }
    }
    $gone = array_map('intval', array_column($db->all("SELECT `h`.`userid` FROM `v4_resident_hands` AS `h` LEFT JOIN `v4_firms` AS `f` ON `f`.`id` = `h`.`firm` AND (`f`.`npc` = 1 OR `f`.`st` LIKE '%\"group\":%') AND `f`.`state` = 'open' LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `h`.`userid` AND `r`.`state` = 1
        LEFT JOIN `v4_firm_staff` AS `s` ON `s`.`userid` = `h`.`userid` WHERE `h`.`userid` BETWEEN ? AND ? AND (`f`.`id` IS NULL OR `r`.`userid` IS NULL OR `s`.`userid` IS NOT NULL OR EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = `h`.`userid`)
        OR `h`.`userid` IN (SELECT `gangPRESIDENT` FROM `gangs`) OR `h`.`userid` IN (SELECT `userid` FROM `v4_hall_terms` WHERE `week` = ? AND `ousted` = 0))", [$from, $to, turf_week()]), 'userid'));
    resident_hands_leave(...$gone);
    return count($gone);
}

/* ---- what is shown ---- */

/** The payroll on a company's page: how many, what they get, and a few faces. One query. */
function resident_hands_html(array $f): string
{
    global $db;
    $rows = $db->all('SELECT `h`.`userid`, `u`.`username`, `x`.`n`, `x`.`wage` FROM (SELECT `userid`, `since` FROM `v4_resident_hands` WHERE `firm` = ? ORDER BY `since`, `userid` LIMIT 6) AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid`
        CROSS JOIN (SELECT COUNT(*) AS `n`, COALESCE(AVG(`wage`), 0) AS `wage` FROM `v4_resident_hands` WHERE `firm` = ?) AS `x` ORDER BY `h`.`since`, `h`.`userid`', [$f['id'], $f['id']]);
    if (!$rows) {
        return "<h4>On the payroll</h4><p class='quiet'>Nobody beyond the posts, for now.</p>";
    }
    $n = (int)$rows[0]['n'];
    $out = '<h4>On the payroll</h4><p class="quiet">' . ($n === 1 ? 'One resident works here as an ordinary hand' : number_format($n) . ' residents work here as ordinary hands') . ', for ' . ($n === 1 ? '' : 'about ') . money_formatter((int)$rows[0]['wage']) . " a day. They come and go with the trade, and take no post from a player.</p><p class='faces'>";
    foreach ($rows as $r) {
        $out .= "<a href='viewuser.php?u={$r['userid']}'>" . art_face_img((int)$r['userid'], 32) . e(resident_plain((string)$r['username'])) . '</a>';
    }
    return $out . '</p>' . ($n > 6 ? "<p class='quiet'>And " . number_format($n - 6) . ' more.</p>' : '');
}

/** Where a resident works, for their profile, out of the row resident_panel() has read: `w_firm`, `w_name`, `w_kind`, `w_post` ('' for a hand), `w_wage`. '' for nowhere. */
function resident_works_html(array $r): string
{
    if (($r['w_name'] ?? null) === null || !isset(MCC_FIRMS[$r['w_kind']])) {
        return '';
    }
    $what = $r['w_post'] === null ? ($r['w_kind'] === 'rig' && (int)$r['w_wage'] > MCC_GROUP_WAGE ? 'On the board' : 'Hand') : MCC_FIRMS[$r['w_kind']]['posts'][$r['w_post']][0] ?? 'A post';
    return "<div><dt>Works at</dt><dd><a href='firms.php?f={$r['w_firm']}'>" . e(resident_plain((string)$r['w_name'])) . "</a><small>{$what}, " . money_formatter((int)$r['w_wage']) . ' a day</small></dd></div>';
}
