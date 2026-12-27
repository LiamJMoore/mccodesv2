<?php
declare(strict_types=1);

/**
 * LMCodes: the plans of Old Man Harrow: what his money can do to everybody at once, good and bad. HarrowVault.php is for one gang, one company or one person.
 *
 *   door    the same sum for every company, gang or resident, in one city or everywhere (MCC_HARROW_DOORS). The whole of it leaves the vault when it is ordered and lies in `pot`; a house step goes from door to door with it, in
 *           order of number, so nobody is called on twice, and what is left over goes back. It can be called off half way
 *   now     done at once, so much a head: beds, cells, broken windows, people behind doors. Two of them bring money in
 *   string  something from Strings.php, by its own rules, rests and refusals (string_bar()), and paid for in the same transaction
 *
 * PLAYERS. As in HarrowVault.php nothing here reaches one or takes anything from one. A company or a gang with a player in it is walked past, and that is asked again under its lock; so is whoever a player is counting on
 * (MCC_STRING_FREE) or fighting. What goes into a resident's pocket never makes it fuller than a full one (resident_pocket()): the rest is put by, or spent the same evening. So what they can pay a player is what it could always have been.
 *
 * THE FIFTH A DAY that holds for one person's present does not hold here: this may be the whole vault. It counts, though: after a big plan there may be nothing for presents until tomorrow.
 *
 * Locks: companies, people, gangs, savings, v4_harrow_payers, v4_harrow_plans, v4_harrow.
 */
const MCC_HARROW_PLANS = [                 // key => [name, what it does, good, how, what it asks for, price (percent of the vault for a string, dollars a head for the rest), heat, hours of rest]
    'firms' => ['Every company', 'The same into the till of every company the residents own. It goes on rent, stock and wages, and some of it goes home with the owner.', true, 'door', ['city', 'sum'], 0, -40, 20],
    'gangs' => ['Every gang', 'The same into the kitty of every gang of residents. They will pay their rent, buy chairs, and wonder about each other.', true, 'door', ['city', 'sum'], 0, -20, 20],
    'people' => ['Every resident', 'An envelope under every door. It fills their pockets first; what does not fit is put by, or spent that evening.', true, 'door', ['city', 'sum'], 0, -80, 20],
    'poor' => ['Those with nothing', 'The same, but only for residents whose pockets are three quarters empty.', true, 'door', ['city', 'sum'], 0, -60, 20],
    'pot' => ['A sweepstake', 'One resident, picked out of a hat, gets all of it. The whole city hears who.', true, 'now', ['sum'], 0, -10, 20],
    'wards' => ['Pay the hospital', 'Every resident in a bed goes home today, but for those a player put there.', true, 'now', ['city'], 500, -30, 20],
    'cells' => ['Open the cells', 'Bail for every resident who is inside. Not all of them are sorry.', true, 'now', ['city'], 2000, -10, 20],
    'boom' => ['Good times', 'Two days of good trade in one city.', true, 'string', ['city'], 3, -20, 0],
    'boys' => ['Send the boys round', 'One resident in ten in a city answers the door and wakes up in hospital, for half an hour to an hour and a half.', false, 'now', ['town'], 1000, 60, 20],
    'wreck' => ['Break every window', 'Every company of the residents in a city needs repairs in the morning. It costs them trade until they are done.', false, 'now', ['town'], 5000, 50, 72],
    'shake' => ['Shake down the gangs', 'A quarter of every kitty comes to you, but never the last ten days of rent. They will not forget it.', false, 'now', ['city'], 0, 60, 72],
    'soak' => ['Soak the rich', 'A sixth of what the fifty richest residents have put by comes to you. They will not forget it either.', false, 'now', [], 0, 40, 72],
    'war' => ['Buy a war', 'Two gangs of residents are each told what the other said. A week at most.', false, 'string', ['a', 'b'], 5, 20, 0],
    'crack' => ['Buy the police', 'A day and a half of policemen in the doorways of one city.', false, 'string', ['city'], 3, 15, 0],
    'slump' => ['Bad times', 'Orders are lost, lorries are late. Two days of bad trade in one city.', false, 'string', ['city'], 3, 25, 0],
    'scandal' => ['Buy a scandal', 'A newspaper gets some photographs. A Don who is a resident is out until Monday.', false, 'string', ['city'], 4, 10, 0],
    'hall' => ['Buy the government', 'Enough of the Dons get up from the table that there is no table. They have to start again.', false, 'string', [], 8, 20, 0],
    'sick' => ['Something in the water', 'It begins in one city and goes wherever people do. It burns out by itself.', false, 'string', ['city', 'strength'], 6, 40, 0],
    'flood' => ['Open the dam', 'One city goes under for a day, and every other city decides what to say to the people who come from there.', false, 'string', ['city'], 10, 60, 0],
];
const MCC_HARROW_STRUNG = ['boom' => ['trade', 1], 'slump' => ['trade', 2], 'war' => ['war', 0], 'crack' => ['crack', 0], 'scandal' => ['scandal', 0], 'hall' => ['hall', 0], 'sick' => ['sick', 0], 'flood' => ['flood', 0]];      // the string, and its strength where that is settled
/** key => [most for each, least for each, how many in one piece of work, one of them, more of them, favour] */
const MCC_HARROW_DOORS = ['firms' => [250000, 100, 15, 'company', 'companies', 12], 'gangs' => [250000, 100, 15, 'gang', 'gangs', 12], 'people' => [25000, 10, 150, 'resident', 'residents', 10], 'poor' => [25000, 10, 150, 'resident', 'residents', 14]];
const MCC_HARROW_PLAN_MS = 60.0;           // for so long in a minute he goes from door to door
const MCC_HARROW_PLAN_LEAST = 5000;        // no string is cheaper than this
const MCC_HARROW_PLAN_POT = 50000000;      // the most that comes out of one hat
const MCC_HARROW_BOYS = [10, 250, 30, 90]; // one in so many, so many at most, minutes from and to
const MCC_HARROW_WRECK = [220, 200];       // of 1000 of its upkeep each company loses, and what it is left with at least
const MCC_HARROW_SHAKE = [25, 10];         // percent of a kitty, and the days of rent that stay
const MCC_HARROW_SOAK = [50, 16];          // how many of the richest, and percent of what they have put by

/** Nobody is in the company but residents, and neither is anybody in another of its owner's. `f` is the company. */
const MCC_HARROW_FIRM_FREE = "`f`.`npc` = 1 AND `f`.`state` = 'open' AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = `f`.`id` AND `u`.`user_level` <> 0)
    AND NOT EXISTS (SELECT 1 FROM `v4_firm_owed` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = `f`.`id` AND `u`.`user_level` <> 0) AND NOT EXISTS (SELECT 1 FROM `v4_firm_asks` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = `f`.`id` AND `u`.`user_level` <> 0)";
const MCC_HARROW_GANG_FREE = 'EXISTS (SELECT 1 FROM `gangs` AS `g` INNER JOIN `v4_residents` AS `b` ON `b`.`userid` = `g`.`gangPRESIDENT` AND `b`.`state` = 1 WHERE `g`.`gangID` = `x`.`gang`) AND NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`gang` = `x`.`gang` AND `u`.`user_level` <> 0)';

/** No player put them in that bed: the reason has a link to whoever did (fight_win()). `p` is the one in it. */
const MCC_HARROW_BED_FREE = "NOT EXISTS (SELECT 1 FROM `users` AS `w` WHERE `w`.`userid` = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(`p`.`hospreason`, 'viewuser.php?u=', -1), '\\'', 1) AS UNSIGNED) AND `w`.`user_level` <> 0)";

/** Everybody a plan is for: [the table and what they have to be, the number they go by, the city]. */
function harrow_plan_from(string $kind): array
{
    $people = '`v4_residents` AS `r` INNER JOIN `users` AS `p` ON `p`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `p`.`user_level` = 0';
    return match ($kind) {
        'firms', 'wreck' => ['`v4_firms` AS `f` WHERE ' . MCC_HARROW_FIRM_FREE, '`f`.`id`', '`f`.`city`'],
        'gangs', 'shake' => ['`v4_resident_gangs` AS `x` WHERE ' . MCC_HARROW_GANG_FREE, '`x`.`gang`', '`x`.`city`'],
        'poor' => [$people . ' AND `p`.`money` * 4 < 2000 + 60 * `p`.`level` * `p`.`level`', '`r`.`userid`', '`r`.`home`'],       // resident_pocket()
        'wards' => [$people . ' AND `p`.`hospital` > 0 AND ' . MCC_HARROW_BED_FREE . ' AND ' . MCC_STRING_FREE, '`r`.`userid`', '`p`.`location`'],
        'cells' => [$people . ' AND `p`.`jail` > 0 AND ' . MCC_STRING_FREE, '`r`.`userid`', '`p`.`location`'],
        'boys' => [$people . ' AND `p`.`hospital` = 0 AND `p`.`jail` = 0 AND ' . MCC_STRING_FREE, '`r`.`userid`', '`p`.`location`'],
        default => [$people, '`r`.`userid`', '`r`.`home`'],
    };
}

/** How many that is, in one city or (0) everywhere. */
function harrow_plan_heads(string $kind, int $city = 0): int
{
    global $db;
    [$from, , $in] = harrow_plan_from($kind);
    return (int)$db->value("SELECT COUNT(*) FROM {$from}" . ($city > 0 ? " AND {$in} = {$city}" : ''), [], 0);
}

/** Those numbers, in order, after $last. */
function harrow_plan_who(string $kind, int $city, int $n, int $last = 0): array
{
    global $db;
    [$from, $id, $in] = harrow_plan_from($kind);
    return array_map(intval(...), array_column($db->all("SELECT {$id} AS `id` FROM {$from} AND {$id} > {$last}" . ($city > 0 ? " AND {$in} = {$city}" : '') . " ORDER BY {$id} LIMIT {$n}"), 'id'));
}

/** What a string costs him: a part of what is downstairs, so that it is always felt. */
function harrow_plan_price(string $kind): int
{
    return max(MCC_HARROW_PLAN_LEAST, intdiv(harrow()['vault'] * MCC_HARROW_PLANS[$kind][5], 100));
}

/** When there may be another of this kind there, or 0. Everywhere is there too. */
function harrow_plan_rest(string $kind, int $city): int
{
    global $db;
    $rest = MCC_HARROW_PLANS[$kind][7] * 3600;
    $at = $rest > 0 ? (int)$db->value('SELECT MAX(`at`) FROM `v4_harrow_plans` WHERE `kind` = ? AND `at` > ?' . ($city > 0 ? " AND `city` IN (0, {$city})" : ''), [$kind, time() - $rest], 0) : 0;
    return $at > 0 ? $at + $rest : 0;
}

/** Those that are on, oldest first. */
function harrow_plans_on(): array
{
    global $db;
    return array_map(fn (array $p): array => ['kind' => (string)$p['kind']] + array_map(intval(...), array_diff_key($p, ['kind' => 1, 'slot' => 1])), $db->all('SELECT * FROM `v4_harrow_plans` WHERE `ended` = 0 ORDER BY `id`'));
}

function harrow_plan_line(string $kind, string $seed, array $with = []): string
{
    static $words = null;
    $words ??= require dirname(__DIR__) . '/harrow/plans.php';
    $all = $words[$kind];
    return strtr($all[crc32($seed) % count($all)], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_values($with)));
}

/** The city hears of it. Never of whom. */
function harrow_plan_tell(string $kind, int $city, array $with = []): void
{
    string_tell($kind === 'pot' ? 'luck' : 'plan', harrow_plan_line($kind, $kind . harrow_today(), ['city' => city_name($city)] + $with), $city);
}

function harrow_plan_where(int $city): string
{
    return $city > 0 ? ' in ' . city_name($city) : '';
}

/** Carry one out, or set it going. $in: city, a, b, strength, sum. ['ok' => true, 'line'] or ['ok' => false, 'why']. */
function harrow_plan(string $kind, array $in, int $staff): array
{
    global $db;
    $no = fn (string $why): array => ['ok' => false, 'why' => $why];
    if (!isset(MCC_HARROW_PLANS[$kind])) {
        return $no('There is no such plan.');
    }
    [$name, , , $how, $asks, $price, $heat] = MCC_HARROW_PLANS[$kind];
    $s = resident_settings();
    if (!$s['ready'] || $s['paused']) {
        return $no('The residents are standing still. Set them going first.');
    }
    $sum = max(0, (int)($in['sum'] ?? 0));
    $in = string_args($in);
    $city = array_intersect(['city', 'town'], $asks) ? $in['city'] : 0;
    if (($city > 0 || $how === 'string' && in_array('city', $asks, true) || in_array('town', $asks, true)) && !isset(hall_state()[$city])) {
        return $no('There is no such city.');
    }
    if ($how === 'string') {
        harrow(true);
        [$string, $strength] = MCC_HARROW_STRUNG[$kind];
        $cost = harrow_plan_price($kind);
        if ($cost > harrow()['vault']) {
            return $no('There is not that much in the vault.');
        }
        $r = string_pull($string, ['strength' => $strength ?: $in['strength']] + $in, $staff, function (string $title) use ($cost, $name, $city, $staff, $heat): void {
            harrow_note('plan', "{$name}: {$title}. $" . number_format($cost) . '.', ['money' => $cost, 'city' => $city, 'staff' => $staff]);
            harrow_out($cost, time(), 100) || string_no('There is not that much in the vault.');
            harrow_heat($heat);
        });
        harrow(true);
        return $r['ok'] ? ['ok' => true, 'line' => $r['title'] . '. It cost $' . number_format($cost) . '.'] : $r;
    }
    return string_alone(function () use ($db, $kind, $how, $city, $sum, $staff, $name, $heat, $no): array {
        harrow(true);
        try {
            return $db->transaction(function () use ($db, $kind, $how, $city, $sum, $staff, $name, $heat): array {
                if (($rest = harrow_plan_rest($kind, $city)) > 0) {
                    string_no('They have only just had that. Not again before ' . date('l j F, H:i', $rest) . '.');
                }
                $line = $how === 'door' ? harrow_plan_set($kind, $city, $sum, $staff) : harrow_plan_now($kind, $city, $sum, $staff);
                harrow_heat($heat);
                function_exists('staff_log') && staff_log("Old Man Harrow: {$name}. {$line}");
                return ['ok' => true, 'line' => $line];
            });
        } catch (DomainException $why) {
            return $no($why->getMessage());
        } finally {
            harrow(true);
        }
    }, $no('The residents are busy. Try again in a moment.'));
}

/* ---- from door to door ---- */

/** Set the money aside and send somebody out with it. In a transaction. */
function harrow_plan_set(string $kind, int $city, int $sum, int $staff): string
{
    global $db;
    [$most, $least, , $one, $many] = MCC_HARROW_DOORS[$kind];
    if ($db->value('SELECT 1 FROM `v4_harrow_plans` WHERE `slot` = ?', [$kind]) !== null) {
        string_no('Somebody is still going round with the last one.');
    }
    if ($sum > harrow()['vault']) {
        string_no('There is not that much in the vault.');
    }
    $heads = harrow_plan_heads($kind, $city);
    if ($heads < 1) {
        string_no('There is nobody there to give it to.');
    }
    $each = min($most, intdiv($sum, $heads));
    if ($each < $least) {
        string_no("There are {$heads} of them, and that would be $" . number_format($each) . ' each. Nobody opens an envelope for less than $' . number_format($least) . ': it takes $' . number_format($least * $heads) . '.');
    }
    $pot = $each * $heads;
    $db->insert('v4_harrow_plans', ['slot' => $kind, 'kind' => $kind, 'city' => $city, 'each' => $each, 'heads' => $heads, 'pot' => $pot, 'at' => time(), 'staff' => $staff]);
    $line = '$' . number_format($each) . ' for ' . ($heads === 1 ? "one {$one}" : 'each of ' . number_format($heads) . " {$many}") . harrow_plan_where($city) . ', $' . number_format($pot) . ' in all.';
    harrow_note('plan', $line, ['money' => $pot, 'city' => $city, 'staff' => $staff]);
    harrow_plan_tell($kind, $city);
    harrow_out($pot, time(), 100) || string_no('There is not that much in the vault. It would take $' . number_format($pot) . '.');
    return $line . ($each === $most && $sum > $pot ? ' More than that would only be noticed, so the rest stayed downstairs.' : '') . ' Somebody is on their way round with it.';
}

/** The next few doors of one plan. How many he stood at, and 0 when he is home again. */
function harrow_plan_round(int $id): int
{
    global $db;
    return $db->transaction(function () use ($db, $id): int {
        $p = $db->row('SELECT * FROM `v4_harrow_plans` WHERE `id` = ? AND `ended` = 0', [$id]);          // whoever is here has the residents' lock, and so has whoever ends one
        if ($p === null) {
            return 0;
        }
        [$kind, $each] = [(string)$p['kind'], (int)$p['each']];
        $n = min(MCC_HARROW_DOORS[$kind][2], intdiv((int)$p['pot'] - (int)$p['paid'], $each));       // somebody may have moved in since they were counted: first come
        $ids = $n > 0 ? harrow_plan_who($kind, (int)$p['city'], $n, (int)$p['last']) : [];
        if (!$ids) {
            harrow_plan_end($p, true);
            return 0;
        }
        $had = match ($kind) {
            'firms' => harrow_plan_firms($ids, $each),
            'gangs' => harrow_plan_gangs($ids, $each),
            default => harrow_plan_people($ids, $each, MCC_HARROW_DOORS[$kind][5]),
        };
        $db->exec('UPDATE `v4_harrow_plans` SET `last` = ?, `n` = `n` + ?, `paid` = `paid` + ? WHERE `id` = ?', [end($ids), $had, $had * $each, $id]);
        return count($ids);
    });
}

/** It is over: what was not given goes back downstairs. In a transaction. */
function harrow_plan_end(array $p, bool $done): int
{
    global $db;
    $left = (int)$p['pot'] - (int)$p['paid'];
    if ($db->exec('UPDATE `v4_harrow_plans` SET `slot` = NULL, `ended` = ? WHERE `id` = ? AND `ended` = 0', [time(), (int)$p['id']]) !== 1) {
        return 0;
    }
    $many = MCC_HARROW_DOORS[$p['kind']][(int)$p['n'] === 1 ? 3 : 4];
    harrow_note('plan', ($done ? 'He is back. ' : 'You called him back. ') . number_format((int)$p['n']) . " {$many} had $" . number_format((int)$p['each']) . ' each' . ($left > 0 ? ', and $' . number_format($left) . ' came home again' : '') . '.', ['money' => (int)$p['paid'], 'city' => (int)$p['city'], 'staff' => (int)$p['staff']]);
    $left > 0 && $db->exec('UPDATE `v4_harrow` SET `vault` = `vault` + ?, `spent` = `spent` - ?, `day_spent` = IF(`day` = ?, GREATEST(0, `day_spent` - ?), `day_spent`) WHERE `id` = 1', [$left, $left, harrow_today((int)$p['at']), $left]);
    harrow(true);
    return $left;
}

/** Call him back. ['ok' => true, 'line'] or ['ok' => false, 'why']. */
function harrow_plan_stop(int $id): array
{
    global $db;
    return string_alone(fn (): array => $db->transaction(function () use ($db, $id): array {
        $p = $db->row('SELECT * FROM `v4_harrow_plans` WHERE `id` = ? AND `ended` = 0', [$id]);
        if ($p === null) {
            return ['ok' => false, 'why' => 'He is back already.'];
        }
        $left = harrow_plan_end($p, false);
        function_exists('staff_log') && staff_log("Old Man Harrow: called off {$p['kind']} (plan {$id})");
        return ['ok' => true, 'line' => '$' . number_format($left) . ' is downstairs again. Whoever has had theirs may keep it.'];
    }), ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']);
}

function harrow_plan_firms(array $ids, int $each): int
{
    $n = 0;
    foreach ($ids as $id) {
        $f = firm_get($id, true);
        if ($f === null || $f['npc'] !== 1 || $f['state'] !== 'open' || !empty($f['st']['down']) || !string_firm_free($id, true) || harrow_spared([(int)$f['owner']])) {
            continue;
        }
        $f['till'] += $each;
        $rent = min((int)($f['st']['arrears'] ?? 0), $f['till']);
        $f['till'] -= $rent;
        $f['st']['arrears'] = (int)($f['st']['arrears'] ?? 0) - $rent;
        firm_book($id, ['put' => $each, 'fees' => $rent]);
        firm_pay_owed($f);
        firm_note($id, ['There was an envelope in the till this morning. Everybody in the trade seems to have had one.']);
        firm_save($f);
        harrow_favour('man', (int)$f['owner'], MCC_HARROW_DOORS['firms'][5]);
        $n++;
    }
    return $n;
}

function harrow_plan_gangs(array $ids, int $each): int
{
    global $db;
    $n = 0;
    foreach ($ids as $id) {
        if (string_players_in([$id], true) || $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + ? WHERE `gang` = ?', [$each, $id]) !== 1) {
            continue;
        }
        harrow_favour('gang', $id, MCC_HARROW_DOORS['gangs'][5]);
        $db->exec("UPDATE `v4_harrow_payers` SET `seen` = `seen` + ? WHERE `kind` = 'gang' AND `id` = ? AND `seen` >= 0", [$each, $id]);      // he does not ask for a share of it back
        $n++;
    }
    return $n;
}

/** Into the pocket until it is full, then to what they have put by. Whoever puts nothing by has a good evening. What is put by pays for their living like the rest of it, from the day that was last looked at. */
function harrow_plan_people(array $ids, int $each, int $favour): int
{
    global $db;
    $in = implode(', ', $ids);
    $pocket = $by = [];
    $spent = 0;
    $all = $db->all("SELECT `userid`, `level`, `money` FROM `users` WHERE `userid` IN ({$in}) AND `user_level` = 0 ORDER BY `userid` FOR UPDATE");
    $means = array_flip(array_map(intval(...), array_column($db->all("SELECT `userid` FROM `v4_resident_means` WHERE `userid` IN ({$in})"), 'userid')));
    $spared = harrow_spared($ids);
    foreach ($all as $u) {
        $id = (int)$u['userid'];
        $fits = max(0, min($each, resident_pocket((int)$u['level']) - (int)$u['money']));
        $fits > 0 && $pocket[$id] = $fits;
        if ($each > $fits) {
            isset($means[$id]) && !isset($spared[$id]) ? $by[$id] = $each - $fits : $spent += $each - $fits;
        }
    }
    $case = fn (array $of): string => 'CASE `userid`' . implode('', array_map(fn (int $id, int $n): string => " WHEN {$id} THEN {$n}", array_keys($of), $of)) . ' ELSE 0 END';
    $pocket && $db->exec('UPDATE `users` SET `money` = `money` + ' . $case($pocket) . ' WHERE `userid` IN (' . implode(', ', array_keys($pocket)) . ')');
    if ($by) {                                                       // `worth` is read off its own row before `saved` is written, and a hand's savings (MCC_HANDS_NEVER) are not worth anything to anybody
        $db->exec('UPDATE `v4_resident_means` SET `worth` = `worth` + IF(`next` = ' . MCC_HANDS_NEVER . ', 0, ' . $case($by) . '), `saved` = `saved` + ' . $case($by) . ' WHERE `userid` IN (' . implode(', ', array_keys($by)) . ')');
    }
    $db->exec("UPDATE `v4_harrow_payers` SET `favour` = LEAST(60, `favour` + ?), `loyal` = LEAST(100, `loyal` + ?) WHERE `kind` = 'man' AND `id` IN ({$in})", [$favour, intdiv($favour, 2)]);
    resident_book('gift', count($all) * $each, count($all));
    $spent > 0 && resident_book('living', -$spent, 0);
    return count($all);
}

resident_house_step('harrowplans', 60, function (array &$m): void {
    $from = hrtime(true);
    $on = array_column(harrow_plans_on(), 'id');
    while ($on && (hrtime(true) - $from) / 1e6 < MCC_HARROW_PLAN_MS) {
        $on = array_filter($on, fn (int $id): bool => harrow_plan_round($id) > 0);      // a street for each in turn: ten thousand doors do not keep the shops waiting
    }
});

/* ---- at once ---- */

/** One that is done when it is said. In a transaction, while the residents stand still. The line for his book. */
function harrow_plan_now(string $kind, int $city, int $sum, int $staff): string
{
    global $db;
    $now = time();
    $head = MCC_HARROW_PLANS[$kind][5];
    $ids = in_array($kind, ['pot', 'soak'], true) ? [] : harrow_plan_who($kind, $city, 20000);
    if ($kind === 'boys') {
        $ids = array_values(array_diff($ids, array_keys(string_busy($ids))));
        shuffle($ids);
        $ids = array_slice($ids, 0, min(MCC_HARROW_BOYS[1], (int)ceil(count($ids) / MCC_HARROW_BOYS[0])));
        sort($ids);
    }
    $cost = $kind === 'pot' ? $sum : count($ids) * $head;
    if ($cost > harrow()['vault']) {
        string_no('There is not that much in the vault. It would take $' . number_format($cost) . '.');
    }
    [$n, $with] = [0, []];
    if ($kind === 'wards' || $kind === 'cells') {
        [$col, $why] = $kind === 'wards' ? ['hospital', 'hospreason'] : ['jail', 'jail_reason'];
        foreach (array_chunk($ids, 500) as $some) {
            $n += $db->exec("UPDATE `users` SET `{$col}` = 0, `{$why}` = '' WHERE `userid` IN (" . implode(', ', $some) . ") AND `user_level` = 0 AND `{$col}` > 0");
        }
        $line = number_format($n) . ($kind === 'wards' ? ' out of bed' : ' out of a cell') . harrow_plan_where($city);
    } elseif ($kind === 'boys') {
        foreach ($ids as $id) {
            $n += $db->exec("UPDATE `users` SET `hospital` = ?, `hospreason` = 'Answered the door' WHERE `userid` = ? AND `user_level` = 0 AND `hospital` = 0 AND `jail` = 0", [random_int(MCC_HARROW_BOYS[2], MCC_HARROW_BOYS[3]), $id]);
        }
        $line = number_format($n) . ' answered the door' . harrow_plan_where($city);
    } elseif ($kind === 'wreck') {
        foreach ($ids as $id) {
            $f = firm_get($id, true);
            if ($f !== null && $f['npc'] === 1 && $f['state'] === 'open' && string_firm_free($id, true) && $f['cond'] > MCC_HARROW_WRECK[1]) {
                $f['cond'] = max(MCC_HARROW_WRECK[1], $f['cond'] - MCC_HARROW_WRECK[0]);
                firm_note($id, ['Somebody came by in the night with a crowbar. They did the whole street, so it is nothing personal.']);
                firm_save($f);
                $n++;
            }
        }
        $line = number_format($n) . ($n === 1 ? ' company has' : ' companies have') . ' no windows' . harrow_plan_where($city);
    } elseif ($kind === 'shake') {
        $in = [];
        foreach ($ids as $id) {
            if (string_players_in([$id], true)) {
                continue;
            }
            $x = $db->row('SELECT `city`, `kitty`, `members`, `near` FROM `v4_resident_gangs` WHERE `gang` = ? FOR UPDATE', [$id]);
            $take = $x === null ? 0 : min(intdiv((int)$x['kitty'] * MCC_HARROW_SHAKE[0], 100), (int)$x['kitty'] - MCC_HARROW_SHAKE[1] * resident_gang_rent((int)$x['members'], (int)$x['near']));
            if ($take > 0) {
                $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` - ? WHERE `gang` = ?', [$take, $id]);
                harrow_favour('gang', $id, -25);
                $in[(int)$x['city']] = [($in[(int)$x['city']][0] ?? 0) + $take, ($in[(int)$x['city']][1] ?? 0) + 1];
                $n++;
            }
        }
        $line = number_format($n) . ($n === 1 ? ' gang has' : ' gangs have') . ' paid up' . harrow_plan_where($city);
    } elseif ($kind === 'soak') {
        $in = [];
        $who = array_map(intval(...), array_column($db->all('SELECT `m`.`userid` FROM `v4_resident_means` AS `m` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`userid` AND `r`.`state` = 1 WHERE `m`.`saved` > 0 ORDER BY `m`.`worth` DESC LIMIT ' . MCC_HARROW_SOAK[0]), 'userid'));
        sort($who);
        $spared = harrow_spared($who);
        foreach (array_filter($who, fn (int $id): bool => !isset($spared[$id])) as $id) {
            $m = $db->row('SELECT `m`.`saved`, `r`.`home`, `u`.`level` FROM `v4_resident_means` AS `m` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`userid` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`userid` = ? FOR UPDATE', [$id]);
            $take = min(intdiv((int)$m['saved'] * MCC_HARROW_SOAK[1], 100), (int)$m['saved'] - harrow_floor($id, (int)$m['level']));
            if ($take > 0) {
                $db->exec('UPDATE `v4_resident_means` SET `worth` = GREATEST(0, CAST(`worth` AS SIGNED) - ?), `saved` = `saved` - ? WHERE `userid` = ?', [$take, $take, $id]);
                harrow_favour('man', $id, -30);
                $in[(int)$m['home']] = [($in[(int)$m['home']][0] ?? 0) + $take, ($in[(int)$m['home']][1] ?? 0) + 1];
                $n++;
            }
        }
        $line = number_format($n) . ' of the richest have paid up';
    } else {
        if ($sum < MCC_HARROW_SPEND_LEAST || $sum > MCC_HARROW_PLAN_POT) {
            string_no('A prize is between $' . number_format(MCC_HARROW_SPEND_LEAST) . ' and $' . number_format(MCC_HARROW_PLAN_POT) . '.');
        }
        $who = $db->all('SELECT `r`.`userid`, `r`.`home`, `u`.`username`, `u`.`level` FROM `v4_resident_means` AS `m` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `m`.`userid` AND `r`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 ORDER BY RAND() LIMIT 8');
        $spared = harrow_spared(array_column($who, 'userid'));
        $u = array_values(array_filter($who, fn (array $u): bool => !isset($spared[(int)$u['userid']])))[0] ?? string_no('There is nobody in the hat.');
        $m = resident_means((int)$u['userid'], (int)$u['level']);
        $m['saved'] += $sum;
        $m['worth'] += $sum;
        resident_means_keep($m);
        harrow_favour('man', (int)$u['userid'], 60);
        [$n, $city] = [1, (int)$u['home']];
        $with = ['who' => resident_plain((string)$u['username'])];
        $line = "{$with['who']} won the sweepstake";
    }
    if ($n < 1) {
        string_no(match ($kind) { 'wards' => 'There is nobody in a bed.', 'cells' => 'There is nobody inside.', 'shake' => 'None of them has more than the rent.', 'soak' => 'Nobody has enough put by to be worth the walk.', default => 'There is nobody there to do it to.' });
    }
    $all = isset($in) ? array_sum(array_column($in, 0)) : 0;
    $cost = $kind === 'pot' ? $sum : $n * $head;
    $line .= $all > 0 ? ': $' . number_format($all) . ' came in.' : ': $' . number_format($cost) . '.';
    $db->insert('v4_harrow_plans', ['kind' => $kind, 'city' => $kind === 'pot' ? 0 : $city, 'each' => $kind === 'pot' ? $sum : $head, 'heads' => $n, 'pot' => $cost, 'paid' => $cost, 'n' => $n, 'at' => $now, 'ended' => $now, 'staff' => $staff]);
    harrow_note('plan', $line, ['money' => $cost ?: $all, 'city' => $city, 'staff' => $staff]);
    harrow_plan_tell($kind, $city, $with);
    foreach ($in ?? [] as $at => [$money, $heads]) {
        harrow_in($kind === 'shake' ? 'gang' : 'means', $at, $money, $heads);
    }
    $cost > 0 && (harrow_out($cost, $now, 100) || string_no('There is not that much in the vault.'));
    return $line;
}
