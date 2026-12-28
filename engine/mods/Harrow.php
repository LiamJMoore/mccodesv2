<?php
declare(strict_types=1);

/**
 * LMCodes: Old Man Harrow. Nobody in the city has ever seen him and everybody pays him: a share of what residents and their companies take in goes into a vault of his own.
 * An administrator has his chair (staff_harrow.php). He is made up, and nobody outside that room is ever told who sits in it, unless they choose to say so themselves (harrow_reveal(), HarrowTales.php).
 *
 *   Harrow.php        the row, the cut, who is loyal, the heat, and the step that goes round                    HarrowOrders.php  what he tells the Dons, and what they say
 *   HarrowVault.php   what he may do with the money: a gang, a company, somebody's rise                         HarrowPlots.php   those who have had enough: plots, open refusal, and how it mends
 *   HarrowPlans.php   what he may do with it to everybody at once, good and bad
 *   HarrowHcci.php    who finds out who is against him, and brings them in
 *   HarrowTales.php   what the city hears: rumours on the Wire, in the paper and from residents, and the name    HarrowView.php    what the room shows. It only reads
 *
 * PLAYERS NEVER PAY, and it is kept so by where the money comes from and not by a list of exceptions:
 *   street  what a resident spends on living because their pocket is full (resident_earns()). It was gone from the game anyway: what they carry is to the dollar what it would have been, so what they
 *           can pay a player for goods, jobs, races and rent is too (resident_cap(), resident_room() and resident_pocket() are not touched)
 *   hall    of that same money, what the city's tax makes of it. A city fund is never touched, in or out: it buys works that players use
 *   means   v4_resident_means: what a resident with drive has put by. No player, page, theft or gang can reach it
 *   firm    what an owner draws out of a company of theirs once wages, rent, repairs and the float are seen to (resident_firm_tend()). Never the till: no company is a dollar poorer for it
 *   chapel  the plate of a chapel that holds that everything is owed (FaithChapels.php): out of residents' savings, and no player sits near it
 *   gang    the kitty of a gang of residents, when it has grown, over what it takes before it asks nobody for dues (resident_gang_ample()): dues come out of the pockets players are paid from. Never the vault, which players can be paid from
 * A company with a player at a post, owed a wage or asking for one is left alone (string_firm_free()), and so is whoever owns it, whose savings may have to keep it open. So is a gang with a player in it (string_players_in()).
 * The vault is one number in v4_harrow. It is in no wallet, on no board, in no price and in no sum of anybody's worth, and nothing can move it to a player.
 *
 * THE CUT falls hardest on the most (MCC_HARROW_BANDS, MCC_HARROW_DRAWN), and never takes anybody under what a life like theirs needs (harrow_floor()).
 *
 * NO BILL FOR TIME NOBODY LIVED THROUGH. Street and hall are taken as they happen. What an owner draws is measured by the day it was made in, and one that covers more than two days is asked for one of them. A payer is seen once a day and asked for a day; whoever was last seen more than two days ago is only looked at (MCC_HARROW_GAP).
 *
 * LOYALTY (0 to 100) is a payer's own: temper, drive and clout, less how hard they are squeezed, and what he has done for or to them (`favour`, which wears off). HEAT (0 to 1000) is the city's, and follows the rate within a day or two, down faster than up.
 *
 * WHAT IT COSTS A HOST. One house step (harrow_step), MCC_HARROW_BATCH payers in one transaction at most, all by index. A resident's turn has two short statements more.
 * Locks: companies, people, gangs as the neighbours have them, then v4_harrow_payers by kind and number, then the plot, then v4_harrow_takes, then v4_harrow. The row of v4_harrow is always the last.
 */
const MCC_HARROW_NAME = 'Old Man Harrow';
const MCC_HARROW_RATES = [0, 30];          // percent he may ask...
const MCC_HARROW_RAISE = 5;                // ...so many more at a time at most...
const MCC_HARROW_REST = 12 * 3600;         // ...and so long between two raises. He may come down whenever he likes
const MCC_HARROW_FAIR = 10;                // what everybody is used to
const MCC_HARROW_EVERY = 60;               // seconds between two steps
const MCC_HARROW_BATCH = 40;               // payers in one of them
const MCC_HARROW_GANGS = 6;                // or gangs
const MCC_HARROW_GAP = 2 * 86400;          // whoever was last seen longer ago is not asked for the time between
const MCC_HARROW_BANDS = [[2000000, 1.0], [4000000, 3.0], [8000000, 6.0], [20000000, 9.0]];      // of what somebody has put by over the first, percent a day of the second, when the rate is MCC_HARROW_FAIR
const MCC_HARROW_DRAWN = [[0, 1.0], [500000, 2.0], [2000000, 3.0], [10000000, 4.0]];     // of what an owner draws in a day over the first, the rate so many times over
const MCC_HARROW_MOST = [20, 75];          // percent: of what somebody has put by in one day, and of what an owner draws
const MCC_HARROW_OWED = 7;                 // days a payer can be behind with. The rest is written off
const MCC_HARROW_KEEP = 60;                // days the lines are kept
const MCC_HARROW_STATES = ['pays' => 'Pays', 'behind' => 'Behind', 'hides' => 'Hides some of it', 'refuses' => 'Refuses', 'plots' => 'Plotting'];
const MCC_HARROW_KINDS = ['street' => 'The street', 'hall' => 'City halls', 'means' => 'People with money put by', 'firm' => 'Companies', 'gang' => 'Gangs', 'chapel' => 'Chapels'];
/** The heat, in words: from so much, [key, what it is like]. */
const MCC_HARROW_HEAT = [0 => ['quiet', 'Nobody says anything'], 300 => ['mutters', 'They mutter'], 450 => ['hides', 'They hide money'], 600 => ['plots', 'Somebody is counting heads'], 850 => ['strike', 'They have stopped being afraid']];
/** How a temper takes to paying somebody nobody has seen. */
const MCC_HARROW_TEMPERS = ['kind' => 66, 'nervy' => 74, 'cold' => 62, 'sly' => 54, 'hot' => 50, 'proud' => 44];

/* ---- the row ---- */

/** Him, as he stands: every column as a number. One query, kept for the request. */
function harrow(bool $fresh = false): array
{
    global $db;
    static $kept = null;
    if ($kept === null || $fresh) {
        $kept = array_map(intval(...), $db->row('SELECT * FROM `v4_harrow` WHERE `id` = 1') ?? ['id' => 1, 'rate' => 0, 'rate_was' => 0, 'rate_at' => 0, 'heat' => 0, 'heat_at' => 0, 'strike' => 0, 'cap' => 0, 'cap_until' => 0, 'vault' => 0, 'taken' => 0, 'spent' => 0, 'lost' => 0, 'day' => 0, 'day_spent' => 0, 'since' => 0, 'shown' => 0, 'shown_as' => 0, 'rock' => 0, 'cavern' => 0]);
    }
    return $kept;
}

/** The rate that is asked: his, or what they have made him agree to while that lasts. */
function harrow_rate(?int $now = null): int
{
    $h = harrow();
    return $h['cap_until'] > ($now ?? time()) ? min($h['rate'], $h['cap']) : $h['rate'];
}

function harrow_today(?int $now = null): int
{
    return intdiv($now ?? time(), 86400);
}

/** The stage the heat is at: quiet, mutters, hides, plots, strike. */
function harrow_mood(?int $heat = null): string
{
    $heat ??= harrow()['heat'];
    $at = 'quiet';
    foreach (MCC_HARROW_HEAT as $from => [$key]) {
        $at = $heat >= $from ? $key : $at;
    }
    return $at;
}

/** One line in his own book, which only his room shows. $more: money, who, gang, firm, city, staff. */
function harrow_note(string $kind, string $line, array $more = []): void
{
    global $db;
    $db->insert('v4_harrow_log', ['at' => time(), 'kind' => $kind, 'line' => substr($line, 0, 255)] + array_map(intval(...), array_intersect_key($more, array_flip(['money', 'who', 'gang', 'firm', 'city', 'staff']))));
}

/** Money for the vault, with its line for the day. $owed: what was asked and did not come. In the caller's transaction, after everything else it locks. */
function harrow_in(string $kind, int $city, int $money, int $n = 1, int $owed = 0): void
{
    global $db;
    if ($money <= 0 && $owed <= 0) {
        return;
    }
    $db->run('INSERT INTO `v4_harrow_takes` (`day`, `kind`, `city`, `n`, `money`, `owed`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `n` = `n` + VALUES(`n`), `money` = `money` + VALUES(`money`), `owed` = `owed` + VALUES(`owed`)', [harrow_today(), $kind, $city, $n, max(0, $money), max(0, $owed)]);
    $money > 0 && $db->exec('UPDATE `v4_harrow` SET `vault` = `vault` + ?, `taken` = `taken` + ? WHERE `id` = 1', [$money, $money]);
}

/** Set the rate. Why not, or null. The row is locked, so of two at once the second is told no. */
function harrow_set_rate(int $rate, int $staff): ?string
{
    global $db;
    [$least, $most] = MCC_HARROW_RATES;
    if ($rate < $least || $rate > $most) {
        return "The cut runs from {$least} to {$most} percent.";
    }
    return $db->transaction(function () use ($db, $rate, $staff): ?string {
        $h = array_map(intval(...), $db->row('SELECT `rate`, `rate_at`, `cap`, `cap_until` FROM `v4_harrow` WHERE `id` = 1 FOR UPDATE'));
        $now = time();
        if ($rate === $h['rate']) {
            return 'That is what they pay now.';
        }
        if ($rate > $h['rate']) {
            if ($rate > $h['rate'] + MCC_HARROW_RAISE) {
                return 'No more than ' . MCC_HARROW_RAISE . ' points at a time. They have to be able to tell their wives.';
            }
            if ($h['rate_at'] > $now - MCC_HARROW_REST) {
                return 'You changed it at ' . date('H:i', $h['rate_at']) . '. Not up again before ' . date('H:i', $h['rate_at'] + MCC_HARROW_REST) . '.';
            }
            if ($h['cap_until'] > $now && $rate > $h['cap']) {
                return "You gave your word: no more than {$h['cap']} percent until " . date('l j F, H:i', $h['cap_until']) . '.';
            }
        }
        $db->exec('UPDATE `v4_harrow` SET `rate_was` = `rate`, `rate` = ?, `rate_at` = ? WHERE `id` = 1', [$rate, $now]);
        harrow_note('rate', ($rate > $h['rate'] ? 'Up' : 'Down') . " from {$h['rate']} to {$rate} percent.", ['staff' => $staff]);
        function_exists('staff_log') && staff_log("Old Man Harrow: the cut from {$h['rate']} to {$rate} percent");
        harrow(true);
        return null;
    });
}

/* ---- what is asked ---- */

/** Percent of what is asked of the street that comes in, by the heat: all of it while it is quiet, and little enough when they have stopped being afraid. */
function harrow_street_pays(): int
{
    $h = harrow();
    return $h['strike'] > time() ? 25 : max(40, 100 - intdiv(max(0, $h['heat'] - 300), 10));
}

/**
 * The street, and the hall on top of it. $over is what a resident has just spent on living because it did not fit in their pocket (resident_earns()): it is gone from the game whether he has a part of it or not.
 * Of it he has his rate, and of what the city's own tax makes of it his rate again; what he has made a Don ask on top of their own (harrow_tax_own()) is all his. In the turn's transaction.
 */
function harrow_street(int $city, int $over): void
{
    $rate = harrow_rate();
    if ($rate < 1 || $over < 20) {
        return;
    }
    $pays = intdiv(harrow_street_pays() * nation_street($city), 100);
    harrow_in('street', $city, intdiv($over * $rate * $pays, 10000));
    $c = hall_state()[$city] ?? null;
    if ($c !== null && $c['tax'] > 0) {
        $own = min($c['tax'], (int)($c['own'] ?? $c['tax']));
        harrow_in('hall', $city, (int)($over * ($own * $rate / 100 + $c['tax'] - $own) * $pays / 10000));
    }
}

/** Percent of a payer's bill that comes in: all of it from the loyal, less and less from the others, nothing from whoever refuses. */
function harrow_part(int $loyal, string $state): int
{
    return match (true) { $state === 'refuses', $state === 'plots' => 0, $loyal >= 50 => 100, default => max(30, 100 - 2 * (50 - $loyal)) };
}

/** What is asked of an owner who draws $over out of a company of theirs. The more in a day, the more of it. */
function harrow_firm_bill(int $over, int $rate): int
{
    $sum = 0.0;
    foreach (MCC_HARROW_DRAWN as $i => [$from, $times]) {
        $to = MCC_HARROW_DRAWN[$i + 1][0] ?? PHP_INT_MAX;
        $sum += max(0, min($over, $to) - $from) * min(MCC_HARROW_MOST[1], $rate * $times) / 100;
    }
    return (int)$sum;
}

/** His part of what an owner of theirs has just drawn, taken off it before it reaches their savings. The company is locked, and has done without the money already. Returns what is left. */
function harrow_firm(array $f, int $over, int $days = 1): int
{
    global $db;
    $rate = harrow_rate();
    if ($rate < 1 || $over < 100 || $f['npc'] !== 1 || !string_firm_free($f['id']) || harrow_spared([(int)$f['owner']])) {        // nor when a player is in the other company of the same owner
        return $over;
    }
    $h = $db->row("SELECT `loyal`, `state`, `due` FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `id` = ? FOR UPDATE", [(int)$f['owner']]);
    $back = min($over, max(0, (int)($f['st']['lent'] ?? 0)));      // what they lent the company in a bad month is only coming home
    if ($h === null || $back === $over) {                          // or nobody has called on them yet
        return $over;
    }
    // each day by itself: a week's takings at once are not a rich man's day. And when the clock has stood still nobody can say which of the days were lived through
    $bill = harrow_firm_bill(intdiv($over - $back, max(1, $days)), $rate) * ($days * 86400 > MCC_HARROW_GAP ? 1 : max(1, $days));
    $pays = harrow()['strike'] > time() && (int)$h['loyal'] < 70 ? 0 : harrow_part((int)$h['loyal'], (string)$h['state']);
    $cut = intdiv($bill * $pays, 100);
    $db->exec("UPDATE `v4_harrow_payers` SET `last` = `last` + ?, `paid` = `paid` + ? WHERE `kind` = 'man' AND `id` = ?", [$cut, $cut, (int)$f['owner']]);
    harrow_in('firm', $f['city'], $cut, 1, $bill - $cut);
    return $over - $cut;
}

/** What nobody is taken under: a good part of what a life like theirs comes to anyway. */
function harrow_floor(int $id, int $level): int
{
    [$in, $out] = resident_means_day($id, $level);
    return (int)(0.4 * $in / $out);
}

/** A day's bill for somebody with money put by: his share of what a day brings them, and of a fortune a little every day, more the greater it is. */
function harrow_man_bill(int $id, int $level, int $saved, int $rate): int
{
    $sum = resident_means_day($id, $level)[0] * $rate / 100;
    foreach (MCC_HARROW_BANDS as $i => [$from, $percent]) {
        $to = MCC_HARROW_BANDS[$i + 1][0] ?? PHP_INT_MAX;
        $sum += max(0, min($saved, $to) - $from) * $percent * $rate / MCC_HARROW_FAIR / 100;
    }
    return (int)min($sum, $saved * MCC_HARROW_MOST[0] / 100, max(0, $saved - harrow_floor($id, $level)));
}

/* ---- who is loyal ---- */

/** Where somebody's loyalty is going: temper, how much they want power themselves and have, how hard they are squeezed, and what lies between the two of them. 0 to 100. No query. */
function harrow_leans(int $id, string $temper, int $clout, int $favour, int $rate): int
{
    $drive = resident_drive($id);
    $n = (MCC_HARROW_TEMPERS[$temper] ?? 55) + crc32("harrow/{$id}") % 21 - 10 - ($drive > 90 ? 6 : 0) - min(12, intdiv($clout, 40)) + max(-60, min(60, $favour));
    $n -= $rate > MCC_HARROW_FAIR ? (int)(2.6 * ($rate - MCC_HARROW_FAIR)) : -(MCC_HARROW_FAIR - $rate);
    return max(0, min(100, $n));
}

/** What a payer is, by their loyalty. Whoever plots goes on plotting until HarrowPlots.php says otherwise. */
function harrow_state(int $loyal, string $was, int $due, int $bill): string
{
    return match (true) { $was === 'plots' => 'plots', $loyal < 15, $was === 'refuses' && $loyal < 25 => 'refuses', $loyal < 35 => 'hides', $due > 2 * max(1, $bill) => 'behind', default => 'pays' };
}

/** He has done something for somebody, or to them: a favour above nothing, a grudge under it. It wears off by itself. Whoever is not on his list has no opinion. */
function harrow_favour(string $kind, int $id, int $by): void
{
    global $db;
    $db->exec('UPDATE `v4_harrow_payers` SET `favour` = LEAST(60, GREATEST(-60, `favour` + ?)), `loyal` = LEAST(100, GREATEST(0, CAST(`loyal` AS SIGNED) + ?)) WHERE `kind` = ? AND `id` = ?', [$by, intdiv($by, 2), $kind, $id]);
}

/** More or less of it at once, for something he has done. It goes back to where the rate has it by itself. */
function harrow_heat(int $by): void
{
    global $db;
    $db->exec('UPDATE `v4_harrow` SET `heat` = LEAST(1000, GREATEST(0, `heat` + ?)) WHERE `id` = 1', [$by]);
    harrow(true);
}

/** Where the rate takes the heat in the end. */
function harrow_heat_of(int $rate): int
{
    return max(0, min(1000, $rate <= MCC_HARROW_FAIR ? 8 * $rate : 80 + 50 * ($rate - MCC_HARROW_FAIR)));
}

/** An hour goes by. Up by a twentieth of the way, down by an eighth. However long nobody looked, it is one hour or two. */
function harrow_heat_step(int $now): void
{
    global $db;
    $h = harrow(true);
    if ($h['heat_at'] > $now - 3600) {
        return;
    }
    $to = harrow_heat_of(harrow_rate($now));
    $heat = $h['heat'];
    for ($i = min(2, $h['heat_at'] > 0 ? intdiv($now - $h['heat_at'], 3600) : 1); $i > 0; $i--) {
        $heat += $to > $heat ? max(1, intdiv($to - $heat, 20)) : -intdiv($heat - $to + 7, 8);
    }
    $db->exec('UPDATE `v4_harrow` SET `heat` = LEAST(1000, GREATEST(0, `heat` + ?)), `heat_at` = ? WHERE `id` = 1 AND `heat_at` = ?', [$heat - $h['heat'], $now, $h['heat_at']]);
    harrow(true);
}

/* ---- the round ---- */

/** Which of these residents own a company with a player in it: id => anything. Their savings may have to keep it open. One query. */
function harrow_spared(array $ids): array
{
    global $db;
    $in = implode(', ', array_map(intval(...), $ids)) ?: '0';
    $q = fn (string $t): string => "SELECT `f`.`owner` FROM `v4_firms` AS `f` INNER JOIN `{$t}` AS `s` ON `s`.`firm` = `f`.`id` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` <> 0 WHERE `f`.`owner` IN ({$in}) AND `f`.`state` <> 'closed'";
    return array_flip(array_map(intval(...), array_column($db->all(implode(' UNION ', array_map($q, ['v4_firm_staff', 'v4_firm_owed', 'v4_firm_asks']))), 'owner')));
}

/** The next residents who have put money by and are due: at most $n, in one transaction. How many it saw. */
function harrow_men(int $now, int $n = MCC_HARROW_BATCH): int
{
    global $db;
    $ids = array_map(intval(...), array_column($db->all("SELECT `id` FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `next` <= ? ORDER BY `next` LIMIT {$n}", [$now]), 'id'));
    if (!$ids) {
        return 0;
    }
    sort($ids);
    $rate = harrow_rate($now);
    $strike = harrow()['strike'] > $now;
    $in = implode(', ', $ids);
    $db->transaction(function () use ($db, $ids, $in, $rate, $strike, $now): void {
        $saved = array_map(intval(...), array_column($db->all("SELECT `userid`, `saved` FROM `v4_resident_means` WHERE `userid` IN ({$in}) ORDER BY `userid` FOR UPDATE"), 'saved', 'userid'));
        $spared = harrow_spared($ids);                                    // asked once their savings are held
        $who = array_column($db->all("SELECT `r`.`userid`, `r`.`temper`, `r`.`home`, `u`.`level`, COALESCE(`s`.`clout`, 0) AS `clout` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid` WHERE `r`.`userid` IN ({$in}) AND `r`.`state` = 1 AND `u`.`user_level` = 0"), null, 'userid');
        $payers = array_column($db->all("SELECT * FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `id` IN ({$in}) ORDER BY `id` FOR UPDATE"), null, 'id');
        [$take, $rows, $city, $gone] = [[], [], [], []];
        foreach ($ids as $id) {
            $p = $payers[$id] ?? null;
            $u = $who[$id] ?? null;
            if ($p === null || $u === null || !isset($saved[$id])) {
                $gone[] = $id;
                continue;
            }
            if ((int)$p['next'] > $now) {                                  // somebody else has seen them since the list was made
                continue;
            }
            $favour = (int)$p['favour'];
            $favour -= (int)round($favour / 8) ?: $favour <=> 0;
            $loyal = (int)$p['loyal'];
            $to = harrow_leans($id, (string)$u['temper'], (int)$u['clout'], $favour, $rate);
            $loyal += (int)round(($to - $loyal) / 3) ?: $to <=> $loyal;
            $asks = $rate > 0 && !isset($spared[$id]) && (int)$p['at'] > $now - MCC_HARROW_GAP;
            $bill = $asks ? harrow_man_bill($id, (int)$u['level'], $saved[$id], $rate) : 0;
            $state = harrow_state($loyal, (string)$p['state'], (int)$p['due'], $bill);
            $pays = $strike && $loyal < 70 ? 0 : harrow_part($loyal, $state);
            $paid = intdiv($bill * $pays, 100);
            $due = min(MCC_HARROW_OWED * $bill, (int)$p['due'] + $bill - $paid);
            if ($bill > 0 && $due > 0 && $pays === 100) {                  // and something towards what is owing
                $more = min($due, intdiv($bill, 4), max(0, $saved[$id] - $paid - harrow_floor($id, (int)$u['level'])));
                [$paid, $due] = [$paid + $more, $due - $more];
            }
            if ($paid > 0) {
                $take[$id] = $paid;
            }
            $c = (int)$u['home'];
            $city[$c] = [($city[$c][0] ?? 0) + $paid, ($city[$c][1] ?? 0) + ($paid > 0 ? 1 : 0), ($city[$c][2] ?? 0) + max(0, $bill - $paid)];
            array_push($rows, 'man', $id, $c, $loyal, $favour, $state, max(0, $due), $paid, (int)$p['paid'] + $paid, $now, $now + 86400 - 1800 + crc32("{$id}/" . harrow_today($now)) % 3600);
        }
        $case = implode(' ', array_map(fn (int $id, int $n): string => "WHEN {$id} THEN {$n}", array_keys($take), $take));
        $take && $db->exec("UPDATE `v4_resident_means` SET `saved` = GREATEST(0, `saved` - CASE `userid` {$case} ELSE 0 END), `worth` = GREATEST(0, `worth` - CASE `userid` {$case} ELSE 0 END) WHERE `userid` IN (" . implode(', ', array_keys($take)) . ')');
        harrow_payers_keep($rows);
        $gone && $db->exec("DELETE FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `id` IN (" . implode(', ', $gone) . ')');
        ksort($city);
        foreach ($city as $c => [$money, $n, $owed]) {
            harrow_in('means', $c, $money, $n, $owed);
        }
    });
    return count($ids);
}

/** Lines of eleven for v4_harrow_payers: kind, id, city, loyal, favour, state, due, last, paid, at, next. */
function harrow_payers_keep(array $rows): void
{
    global $db;
    $rows && $db->run('INSERT INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `favour`, `state`, `due`, `last`, `paid`, `at`, `next`) VALUES ' . implode(', ', array_fill(0, intdiv(count($rows), 11), '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'))
        . ' ON DUPLICATE KEY UPDATE `city` = VALUES(`city`), `loyal` = VALUES(`loyal`), `favour` = VALUES(`favour`), `state` = VALUES(`state`), `due` = VALUES(`due`), `last` = VALUES(`last`), `paid` = VALUES(`paid`), `at` = VALUES(`at`), `next` = VALUES(`next`)', $rows);
}

/** One gang of theirs that is due: his share of what its kitty has grown by since yesterday, over so many days' rent. A gang with a player in it, or in a war, is only looked at. */
function harrow_gang(int $gang, int $now): void
{
    global $db;
    $db->transaction(function () use ($db, $gang, $now): void {
        $x = $db->row('SELECT `x`.`gang`, `x`.`city`, `x`.`kitty`, `x`.`members`, `x`.`near`, `x`.`broke`, `g`.`gangPRESIDENT` AS `boss` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` = ? FOR UPDATE', [$gang]);
        $p = $db->row("SELECT * FROM `v4_harrow_payers` WHERE `kind` = 'gang' AND `id` = ? FOR UPDATE", [$gang]);
        if ($p === null || (int)$p['next'] > $now) {
            return;
        }
        if ($x === null) {
            $db->exec("DELETE FROM `v4_harrow_payers` WHERE `kind` = 'gang' AND `id` = ?", [$gang]);
            return;
        }
        $boss = $db->row('SELECT `r`.`userid`, `r`.`temper`, COALESCE(`s`.`clout`, 0) AS `clout` FROM `v4_residents` AS `r` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid` WHERE `r`.`userid` = ?', [(int)$x['boss']]);
        $rate = harrow_rate($now);
        $favour = (int)$p['favour'];
        $favour -= (int)round($favour / 8) ?: $favour <=> 0;
        $loyal = (int)$p['loyal'];
        $to = $boss === null ? 50 : harrow_leans((int)$boss['userid'], (string)$boss['temper'], (int)$boss['clout'], $favour, $rate);
        $loyal += (int)round(($to - $loyal) / 3) ?: $to <=> $loyal;
        $kitty = (int)$x['kitty'];
        $spare = $kitty - resident_gang_ample((int)$x['members'], (int)$x['near']) - 1;
        $asks = $rate > 0 && (int)$p['seen'] >= 0 && (int)$p['at'] > $now - MCC_HARROW_GAP && (int)$x['broke'] === 0 && !string_players_in([$gang]);        // whoever goes in locks the gang first, and we hold it
        $bill = $asks ? max(0, min($spare, intdiv(max(0, $kitty - (int)$p['seen']) * $rate, 100))) : 0;
        $state = harrow_state($loyal, (string)$p['state'], (int)$p['due'], $bill);
        $paid = harrow()['strike'] > $now && $loyal < 70 ? 0 : intdiv($bill * harrow_part($loyal, $state), 100);
        if ($paid > 0 && $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` - ? WHERE `gang` = ? AND `kitty` >= ?', [$paid, $gang, $paid]) !== 1) {
            $paid = 0;
        }
        harrow_payers_keep(['gang', $gang, (int)$x['city'], $loyal, $favour, $state, min(MCC_HARROW_OWED * $bill, (int)$p['due'] + $bill - $paid), $paid, (int)$p['paid'] + $paid, $now, $now + 86400 - 1800 + crc32("g{$gang}/" . harrow_today($now)) % 3600]);
        $db->exec("UPDATE `v4_harrow_payers` SET `seen` = ? WHERE `kind` = 'gang' AND `id` = ?", [$kitty - $paid, $gang]);
        harrow_in('gang', (int)$x['city'], $paid, 1, $bill - $paid);
    });
}

/** Whoever has come to money or put up a gang since is written down, a few hundred at a time. They are only looked at the first time (`at` is 0 until then), and asked for a day the day after. Returns how many. */
function harrow_find(array &$m, int $now): int
{
    global $db;
    $from = (int)($m['harrow_from'] ?? 0);
    $ids = array_map(intval(...), array_column($db->all('SELECT `p`.`userid` FROM `v4_resident_means` AS `p` WHERE `p`.`userid` > ? ORDER BY `p`.`userid` LIMIT 400', [$from]), 'userid'));
    $m['harrow_from'] = count($ids) < 400 ? 0 : (int)end($ids);
    $new = 0;
    if ($ids) {
        $new = $db->exec("INSERT IGNORE INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `at`, `next`) SELECT 'man', `r`.`userid`, `r`.`home`, 45 + CRC32(`r`.`userid`) % 21, 0, ? + CRC32(CONCAT(`r`.`userid`, '/harrow')) % 86400 FROM `v4_residents` AS `r` WHERE `r`.`userid` IN (" . implode(', ', $ids) . ') AND `r`.`state` = 1', [$now]);
    }
    if ($m['harrow_from'] === 0) {
        $new += $db->exec("INSERT IGNORE INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `at`, `next`) SELECT 'gang', `x`.`gang`, `x`.`city`, 45 + CRC32(`x`.`gang`) % 21, 0, ? + CRC32(CONCAT(`x`.`gang`, '/harrow')) % 86400 FROM `v4_resident_gangs` AS `x`", [$now]);
        $m['harrow_found'] = $now;
        $db->exec('DELETE FROM `v4_harrow_takes` WHERE `day` < ?', [harrow_today($now) - MCC_HARROW_KEEP]);
        $db->exec("DELETE FROM `v4_harrow_log` WHERE `at` < ? AND `kind` NOT IN ('spend', 'plan', 'hcci', 'rate', 'name') LIMIT 500", [$now - MCC_HARROW_KEEP * 86400]);
    }
    return $new;
}

/**
 * The step: one kind of work each time, whichever comes first of these: an answer that is due, the hour, the plot, whoever is new, the gangs, the people. Every one is short and a transaction of its own.
 * $m: the residents' marks. Ours begin with harrow_. Returns what it did, for the tests and the tools.
 */
function harrow_step(array &$m = [], ?int $now = null): string
{
    $now ??= time();
    harrow(true);
    if (function_exists('harrow_orders_step') && harrow_orders_step($now)) {
        return 'orders';
    }
    if (harrow()['heat_at'] <= $now - 3600) {
        harrow_heat_step($now);
        function_exists('harrow_plot_hour') && harrow_plot_hour($now);
        function_exists('harrow_tale_hour') && harrow_tale_hour($m, $now);
        return 'hour';
    }
    if ((int)($m['harrow_from'] ?? 0) > 0 || (int)($m['harrow_found'] ?? 0) <= $now - 6 * 3600) {
        harrow_find($m, $now);
        return 'found';
    }
    $m['harrow_turn'] = 1 - (int)($m['harrow_turn'] ?? 0);
    if ($m['harrow_turn'] === 1 && harrow_gangs($now) > 0) {
        return 'gangs';
    }
    return harrow_men($now) > 0 ? 'men' : (harrow_gangs($now) > 0 ? 'gangs' : '');
}

/** A few of the gangs that are due. One that somebody has hold of waits an hour. */
function harrow_gangs(int $now): int
{
    global $db;
    $n = 0;
    foreach ($db->all("SELECT `id` FROM `v4_harrow_payers` WHERE `kind` = 'gang' AND `next` <= ? ORDER BY `next` LIMIT " . MCC_HARROW_GANGS, [$now]) as $g) {
        try {
            harrow_gang((int)$g['id'], $now);
        } catch (Throwable $e) {
            if (!str_starts_with($e->getMessage(), '1205') && !str_starts_with($e->getMessage(), '1213')) {
                error_log('Residents: harrow: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
            }
            $db->exec("UPDATE `v4_harrow_payers` SET `next` = ? WHERE `kind` = 'gang' AND `id` = ?", [$now + 3600, (int)$g['id']]);
        }
        $n++;
    }
    return $n;
}
resident_house_step('harrow', MCC_HARROW_EVERY, function (array &$m): void {
    harrow_step($m);
});

/** Whoever leaves the city is off his list. */
resident_on_depart(function (int $id): void {
    global $db;
    $db->exec("DELETE FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `id` = ?", [$id]);
});

/* ---- who has what, honestly counted ---- */

/**
 * What residents have, all of it: in their pockets and banks, put by, and in their companies; and what the ten richest have of it. ['all', 'ten', 'share' => percent, 'saved', 'middle' => what the one in the middle of those with
 * money put by has]. It looks at everybody: for the tools and the hourly count, not for a page.
 */
function harrow_fortunes(): array
{
    global $db;
    $has = [];
    foreach ($db->all('SELECT `r`.`userid`, ' . MCC_POWER_MONEY . ' + COALESCE(`m`.`saved`, 0) AS `has`, COALESCE(`m`.`saved`, 0) AS `saved` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `r`.`userid` WHERE `r`.`state` = 1') as $r) {
        $has[(int)$r['userid']] = (int)$r['has'];
        $saved[] = (int)$r['saved'];
    }
    foreach ($db->all("SELECT `owner`, `kind`, `size`, `wa`, `wb`, `till` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open'") as $f) {
        if (isset($has[(int)$f['owner']])) {
            $has[(int)$f['owner']] += firm_worth($f) + (int)$f['till'];
        }
    }
    arsort($has);
    $by = array_values(array_filter($saved ?? [], fn (int $n): bool => $n > 0));
    sort($by);
    [$all, $ten] = [array_sum($has), array_sum(array_slice($has, 0, 10))];
    return ['all' => $all, 'ten' => $ten, 'share' => $all > 0 ? round($ten * 100 / $all, 1) : 0.0, 'saved' => array_sum($by), 'middle' => $by[intdiv(count($by), 2)] ?? 0];
}
