<?php
declare(strict_types=1);

/**
 * Operations: what a gang plans over days and does in one night. They took the place of the old gang jobs, where one
 * person picked a line from a list and a cron tossed a coin a day later.
 *
 *   crew    Whoever starts jobs picks a plan and says how much of the pot the vault keeps. Members look at the places, see how
 *           they would fit, and take one. It begins when the places are full, or when it is told to with hired hands in the
 *           ones left over, or by itself after two days.
 *   prep    Everybody in it puts in turns at the tools, the scouting and the getaway, a few hours apart.
 *   night   Three moments, one after the other. The crew sees each one drawn, with the chance of every way through it, and
 *           votes. It goes on when everybody has spoken, or when time is up.
 *   after   clean, rough, thin or bust. The pot is shared as was agreed at the start.
 *
 * Nobody can hold the others up. Places close by themselves, the night comes whether the turns were done or not, a vote ends
 * without whoever is missing, and somebody who does nothing, leaves or is thrown out has their place taken by a resident for
 * a fee. No turn and no vote is no share.
 *
 * What it pays. The pot is the crew's: for each place and day, syn_pay(), a small share of that member's own day that grows
 * with their level. The vault keeps between a fifth and seven tenths of it, whoever starts it says which, and it cannot be changed after.
 * The house money is the vault's alone: MCC_SYN_HOUSE a day for each person who has been about lately and done something for the gang (up to 20, syn_about()), times the plan.
 * On average a night brings about three quarters of both. With costs paid, three players of level 5 make about $3,600 a day for the
 * vault, three of level 30 about $20,000, and a gang of twenty with the biggest plan about $100,000. The jobs it replaces brought
 * a gang of three about $7,500 and one of twenty about $775,000, whatever their level.
 * tools/dev/income.php has the crew's side of it.
 *
 * Every order goes through gang_act(): the crew first, then the gang, then the operation, always in that order.
 */
const MCC_SYN_PLACES_OPEN = 2 * 86400;     // how long a crew has to come together
const MCC_SYN_TURN_WAIT = 6 * 3600;        // between two turns of the same person
const MCC_SYN_TURN_ENERGY = 5;
const MCC_SYN_FIRST_VOTE = 3 * 3600;       // the first moment waits longer: people have to see the news
const MCC_SYN_VOTE = 2 * 3600;
const MCC_SYN_CUT = [20, 70, 40];          // least, most and usual percent the vault keeps of the pot
const MCC_SYN_HOUSE = 2000;
const MCC_SYN_HOUSE_MOST = 20;
const MCC_SYN_COST = 400;                  // for each place and day, times the plan
const MCC_SYN_WAYS = [['Careful', 10, 92], ['As planned', 0, 100], ['Bold', -16, 115]];        // [word, on the chance, percent of the pot]
const MCC_SYN_WENT = ['ok' => [0, 100], 'near' => [1, 80], 'bad' => [2, 50]];                 // trouble, percent of the pot left
const MCC_SYN_ENDS = ['clean' => ['Clean', 100], 'rough' => ['Rough, but home', 70], 'thin' => ['Barely', 40], 'bust' => ['A disaster', 10], 'off' => ['Called off', 0]];         // word, percent of the experience
const MCC_SYN_HIRED = ['Quiet Ferris', 'Mrs Oakes', 'Two-Coat Lyle', 'The Dane', 'Cousin Bartholomew', 'Peg Harrow', 'Slow Eddie Marsh', 'Nan Tibbet', 'The Accountant', 'Halfpenny Joe', 'Ada Crane', 'Young Morrow'];

/* ---- the plans ---- */

/** A plan by its key, or null. Jobs that staff wrote are 'oc' and their number. */
function syn_plan(string $key): ?array
{
    global $db;
    if (isset(MCC_SYN_PLANS[$key])) {
        return ['key' => $key, 'needs' => 0] + MCC_SYN_PLANS[$key];
    }
    if (!preg_match('/^oc(\d{1,9})$/', $key, $m)) {
        return null;
    }
    $oc = once("syn_{$key}", fn (): ?array => $db->row('SELECT * FROM `orgcrimes` WHERE `ocID` = ?', [(int)$m[1]]));
    return $oc === null ? null : syn_written($oc);
}

/** A job from the staff panel, as a plan. It pays the vault what staff said, needs as many members as they said, and takes a day. */
function syn_written(array $oc): array
{
    $n = max(1, (int)$oc['ocUSERS']);
    $plain = fn (?string $s): string => trim(str_replace('{muny}', 'plenty', gang_plain($s)));
    return ['key' => "oc{$oc['ocID']}", 'needs' => $n, 'name' => gang_plain($oc['ocNAME']), 'level' => 1, 'hours' => 24, 'par' => min(15000, 20 * $n * $n), 'mult' => 1.0, 'respect' => 2 + intdiv($n, 3), 'xp' => 60, 'jail' => min(36, 8 + $n), 'loot' => 1000 * $n,
        'crew' => array_slice(['front', 'hands', 'wheels', 'eyes', 'arms', 'brains'], 0, max(2, min(6, $n))), 'art' => 'plain', 'about' => $plain($oc['ocSTARTTEXT'] ?? '') ?: 'Nobody wrote much down about this one.', 'beats' => MCC_SYN_PLAIN,
        'money' => [min((int)$oc['ocMINMONEY'], (int)$oc['ocMAXMONEY']), max((int)$oc['ocMINMONEY'], (int)$oc['ocMAXMONEY'])], 'works' => $plain($oc['ocSUCCTEXT'] ?? ''), 'fails' => $plain($oc['ocFAILTEXT'] ?? '')];
}

/** Every plan a gang can look at: the eight, and what staff of this game have written. */
function syn_plans(): array
{
    global $db;
    $out = [];
    foreach (MCC_SYN_PLANS as $key => $p) {
        $out[$key] = ['key' => $key, 'needs' => 0] + $p;
    }
    foreach ($db->all('SELECT * FROM `orgcrimes` ORDER BY `ocUSERS`, `ocID` LIMIT 40') as $oc) {
        if (!in_array(gang_plain($oc['ocNAME']), MCC_SYN_OLD, true)) {
            $p = syn_written($oc);
            $out[$p['key']] = $p;
        }
    }
    return $out;
}

/** How many of the places have to be members. The rest can be hired. */
function syn_least(array $plan): int
{
    return count($plan['crew']) - intdiv(count($plan['crew']), 2);
}

/** What the plan takes from the vault to begin with. */
function syn_cost(array $plan): int
{
    return (int)round(count($plan['crew']) * $plan['hours'] / 24 * MCC_SYN_COST * $plan['mult'], -2);
}

/** What one place adds to the pot in a day, for a member of this level. */
function syn_pay(int $level): int
{
    return (int)max(300, days_work($level) * min(9, 0.3 * $level) / 100);
}

/** What a member's share comes to on an ordinary day of it, with the vault keeping as little as it can. For tools/dev/income.php. */
function syn_day(int $level): float
{
    return syn_pay($level) * 0.8 * (100 - MCC_SYN_CUT[0]) / 100;
}

/** What a hired hand asks for this many days, given what the places are worth. */
function syn_fee(float $days, int $each): int
{
    return (int)round($days * (600 + $each * 0.4), -1);
}

/* ---- the people ---- */

/** How somebody fits a place, in points on the chance: their stat against what the plan asks, and what they have practised. */
function syn_fit(float $stat, int $par, int $practice): int
{
    return heist_skill($stat, $par) + min(4, (int)floor(log(1 + $practice, 2) / 2));
}

function syn_fit_word(int $fit): string
{
    return $fit >= 12 ? 'born for it' : ($fit >= 5 ? 'good at it' : ($fit >= -2 ? 'can do it' : ($fit >= -8 ? 'out of practice' : 'out of their depth')));
}

/** What these players bring to every role of a plan: userid => role => points. */
function syn_fits(array $ids, int $par): array
{
    global $db;
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $in = implode(', ', array_fill(0, count($ids), '?'));
    $did = $rows = $out = [];
    $stats = implode("', '", array_unique(array_column(MCC_SYN_ROLES, 2)));
    foreach ($db->all("SELECT `s`.*, `p`.`stat`, `p`.`amount` FROM `userstats` AS `s` LEFT JOIN `v3_progress` AS `p` ON `p`.`userid` = `s`.`userid` AND `p`.`stat` IN ('{$stats}') WHERE `s`.`userid` IN ({$in})", $ids) as $r) {
        $rows[(int)$r['userid']] = $r;
        $did[(int)$r['userid']][(string)$r['stat']] = (int)$r['amount'];
    }
    foreach ($rows as $s) {
        foreach (MCC_SYN_ROLES as $role => [, $stat, $counter]) {
            $out[(int)$s['userid']][$role] = syn_fit((float)$s[$stat], $par, $did[(int)$s['userid']][$counter] ?? 0);
        }
    }
    return $out;
}

/** The crew by place: every row with its role, the member's name and level, and their fit. Somebody hired neither helps nor hurts. */
function syn_crew(array $op, array $plan): array
{
    global $db;
    $rows = $db->all('SELECT `c`.*, `u`.`username`, `u`.`level`, `u`.`laston` FROM `v4_op_crew` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` AND `c`.`userid` > 0 WHERE `c`.`op` = ? ORDER BY `c`.`seat`', [(int)$op['id']]);
    $fits = syn_fits(array_column($rows, 'userid'), $plan['par']);
    $out = [];
    foreach ($rows as $r) {
        $role = $plan['crew'][(int)$r['seat']] ?? 'arms';
        foreach (['seat', 'userid', 'since', 'turns', 'last', 'votes', 'weak'] as $k) {
            $r[$k] = (int)$r[$k];
        }
        $out[$r['seat']] = ['role' => $role, 'fit' => $r['userid'] > 0 ? $fits[$r['userid']][$role] ?? 0 : ($r['weak'] ? -8 : 0), 'who' => $r['userid'] > 0 ? (string)$r['username'] : $r['name']] + $r;
    }
    return $out;
}

/** The members in a crew: their numbers. */
function syn_members(array $crew): array
{
    return array_values(array_filter(array_map(fn (array $c): int => $c['userid'], $crew)));
}

/** What the crew's pot is worth if nothing goes wrong. A hired hand's place is worth what the members' are on average, and that share is the vault's. */
function syn_pot(array $plan, array $crew): int
{
    $levels = array_map(fn (array $c): int => syn_pay((int)$c['level']), array_filter($crew, fn (array $c): bool => $c['userid'] > 0 && $c['level'] !== null));
    return $levels ? (int)round(array_sum($levels) / count($levels) * count($plan['crew']) * $plan['hours'] / 24) : 0;
}

/**
 * How many people the house money is for: members seen in the last three days who have done something for the gang this week or last (taking a
 * daily reward is not that), each person once whatever they call themselves. Residents who are members count when they are about, as ever.
 */
function syn_about(int $gang): int
{
    global $db;
    $ids = array_column($db->all("SELECT `u`.`userid` FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`gang` = ? AND `u`.`laston` > ?
        AND (`r`.`userid` IS NOT NULL OR EXISTS (SELECT 1 FROM `v4_gang_deeds` AS `d` WHERE `d`.`gang` = `u`.`gang` AND `d`.`week` IN (?, ?) AND `d`.`userid` = `u`.`userid` AND `d`.`stat` <> 'daily'))",
        [$gang, time() - 3 * 86400, turf_week(), turf_week(time() - 7 * 86400)]), 'userid');
    return min(MCC_SYN_HOUSE_MOST, max(1, count(array_unique(accounts_hands($ids)))));
}

/** What the vault makes of it besides, if nothing goes wrong: from and to. */
function syn_house(int $gang, array $plan): array
{
    if (isset($plan['money'])) {
        return $plan['money'];
    }
    $sum = (int)round(MCC_SYN_HOUSE * syn_about($gang) * $plan['hours'] / 24 * $plan['mult'], -2);
    return [$sum, $sum];
}

/* ---- the preparation ---- */

/** Tenths of a turn that a strand wants: two turns a day from everybody, some of them at what they are good at. */
function syn_need(array $plan): int
{
    return max(20, (int)ceil(count($plan['crew']) * $plan['hours'] / 24 * 2 / 3 * 13));
}

/** How far each strand has got, 0 to 100. Hired hands put in a turn every twelve hours at whatever is furthest behind. */
function syn_strands(array $op, array $plan, array $crew, ?int $now = null): array
{
    $now ??= time();
    $has = ['tools' => (int)$op['tools'], 'scout' => (int)$op['scout'], 'away' => (int)$op['away']];
    if ($op['state'] === 'crew') {
        return array_map(fn (): int => 0, $has);
    }
    $end = $op['state'] === 'prep' ? min($now, (int)$op['at']) : (int)$op['began'] + $plan['hours'] * 3600;
    foreach ($crew as $c) {
        for ($i = $c['userid'] > 0 ? 0 : intdiv(max(0, $end - max($c['since'], (int)$op['began'])), 43200); $i > 0; $i--) {
            $has[array_search(min($has), $has, true)] += 10;
        }
    }
    $need = syn_need($plan);
    return array_map(fn (int $n): int => min(100, (int)floor(100 * $n / $need)), $has);
}

/** Points on the chance for a strand this far along. Nothing done is worse than it sounds. */
function syn_strand_points(int $percent): int
{
    return (int)round(22 * $percent / 100) - 12;
}

/** The chance, in percent, that a moment goes well done this way. The page shows exactly this. */
function syn_chance(array $op, array $plan, array $crew, array $strands, int $beat, int $way): int
{
    [, , $strand, $roles] = $plan['beats'][$beat];
    $fits = array_map(fn (array $c): int => $c['fit'], array_filter($crew, fn (array $c): bool => in_array($c['role'], $roles, true)));
    $help = $fits ? array_sum($fits) / count($fits) : 0;
    return (int)max(8, min(94, round(55 + $help + syn_strand_points($strands[$strand]) + MCC_SYN_WAYS[$way][1] - 5 * (int)$op['trouble'])));
}

/* ---- orders ---- */

/** The operation that is on, or null. */
function syn_now(int $gang, bool $lock = false): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_gang_ops` WHERE `gang` = ? AND `live` = 1' . ($lock ? ' FOR UPDATE' : ''), [$gang]);
}

function syn_book(int $at): void
{
    global $db, $set;
    if ($at < (int)($set['engine_syn_due'] ?? 0)) {
        $set['engine_syn_due'] = (string)$at;
    }
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_syn_due' AND CAST(`conf_value` AS UNSIGNED) > ?", [(string)$at, $at]);
}

/** Say why the next change to a vault happens, for its book (vault_note()). */
function vault_why(string $kind, int $userid = 0, int $other = 0): void
{
    $GLOBALS['mcc_vault_why'] = [$kind, $userid, $other];
}

/**
 * An order about the operation that is on: gang_act(), with its crew locked as well, and handed $op, $plan and $crew as they
 * are at that moment. Who is in the crew is read first and checked again under the lock.
 */
function syn_act(int $gang, int $by, string $need, callable $do): array
{
    global $db;
    $op = syn_now($gang);
    $ids = $op === null ? [] : array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_op_crew` WHERE `op` = ? AND `userid` > 0', [(int)$op['id']]), 'userid'));
    return gang_act($gang, $by, $need, function (array $g, array $people) use ($gang, $do) {
        $op = syn_now($gang, true) ?? gang_refuse('There is nothing planned any more.');
        $plan = syn_plan($op['plan']) ?? gang_refuse('Nobody remembers what the plan was. Call it off.');
        return $do($g, $op, $plan, syn_crew($op, $plan), $people);
    }, $ids);
}

/** Put a plan on the table. $cut is what the vault keeps of the pot, in percent. */
function syn_start(int $gang, int $by, string $key, int $cut): array
{
    global $db;
    $plan = syn_plan($key);
    return gang_act($gang, $by, 'jobs', function (array $g, array $people) use ($db, $gang, $by, $plan, $cut) {
        if ($plan === null) {
            gang_refuse('There is no such job.');
        }
        if ((int)$g['gangCRIME'] !== 0) {
            gang_refuse('There is a job on from before. It finishes first.');
        }
        if (syn_now($gang, true) !== null) {
            gang_refuse('Your gang is planning something already.');
        }
        if ($cut < MCC_SYN_CUT[0] || $cut > MCC_SYN_CUT[1]) {
            gang_refuse('The vault keeps between ' . MCC_SYN_CUT[0] . '% and ' . MCC_SYN_CUT[1] . '%.');
        }
        $level = gang_level((int)$db->value('SELECT `xp` FROM `v4_gang` WHERE `gang` = ?', [$gang], 0) + gang_week_points($gang))[0];
        if ($level < $plan['level']) {
            gang_refuse("That one is for a gang of level {$plan['level']}.");
        }
        $n = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang], 0);
        $needs = max($plan['needs'], syn_least($plan));
        if ($n < $needs) {
            gang_refuse("That job takes {$needs} people. You do not have them.");
        }
        $cost = syn_cost($plan);
        vault_why('op', $by);
        if (!vault_take($gang, $cost)) {
            gang_refuse('It takes ' . money_formatter($cost) . ' to begin with, and the vault holds ' . money_formatter((int)$g['gangMONEY']) . '.');
        }
        $at = time() + MCC_SYN_PLACES_OPEN;
        $id = $db->insert('v4_gang_ops', ['gang' => $gang, 'plan' => $plan['key'], 'name' => substr($plan['name'], 0, 120), 'cut' => $cut, 'by' => $by, 'made' => time(), 'at' => $at, 'cost' => $cost, 'log' => '[]']);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' put a plan on the table: ' . e($plan['name']) . ". <a href='yourgang.php?action=crimes'>There are places in it</a>.");
        chat_notice("g{$gang}", "{$people[$by]['username']} is looking for people: " . text_from_html($plan['name']) . '. There are places in it.', 'jobs');
        syn_book($at);
        return ['name' => $plan['name'], 'id' => $id, 'cost' => $cost];
    });
}

/** Take a place. The last one filled begins the preparation. */
function syn_join(int $gang, int $me, int $seat): array
{
    global $db;
    return syn_act($gang, $me, 'member', function (array $g, array $op, array $plan, array $crew, array $people) use ($db, $gang, $me, $seat) {
        if ($op['state'] !== 'crew') {
            gang_refuse('They have started without you.');
        }
        if (!isset($plan['crew'][$seat]) || isset($crew[$seat])) {
            gang_refuse(isset($crew[$seat]) ? 'Somebody has that place.' : 'There is no such place.');
        }
        if (in_array($me, syn_members($crew), true)) {
            gang_refuse('You are in it already. Step out first if you want another place.');
        }
        if ($db->value('SELECT 1 FROM `v4_op_crew` WHERE `userid` = ? AND `live` = 1', [$me]) !== null) {
            gang_refuse('You are in the middle of something with somebody else.');
        }
        $db->insert('v4_op_crew', ['op' => (int)$op['id'], 'seat' => $seat, 'userid' => $me, 'since' => time()]);
        $role = MCC_SYN_ROLES[$plan['crew'][$seat]][0];
        gang_log($gang, gang_player_link($me, $people[$me]['username']) . ' is in on ' . e($op['name']) . ', as the ' . lcfirst($role) . '.');
        $full = count($crew) + 1 === count($plan['crew']);
        if ($full) {
            syn_begin($g, $op, $plan, syn_crew($op, $plan), $me);
        }
        return ['role' => $role, 'full' => $full, 'name' => $op['name']];
    });
}

/** Step out again, while the crew is still coming together. */
function syn_step_out(int $gang, int $me): array
{
    global $db;
    return syn_act($gang, $me, 'member', function (array $g, array $op, array $plan, array $crew, array $people) use ($db, $gang, $me) {
        if ($op['state'] !== 'crew') {
            gang_refuse('It has begun. They are counting on you.');
        }
        if ($db->exec('DELETE FROM `v4_op_crew` WHERE `op` = ? AND `userid` = ?', [(int)$op['id'], $me]) !== 1) {
            gang_refuse('You are not in it.');
        }
        gang_log($gang, gang_player_link($me, $people[$me]['username']) . ' stepped out of ' . e($op['name']) . '.');
        return ['name' => $op['name']];
    });
}

/** What it costs to hire for the places nobody took. */
function syn_hire_cost(array $plan, array $crew): int
{
    $each = (int)(syn_pot($plan, $crew) / count($plan['crew']) / ($plan['hours'] / 24));
    return (count($plan['crew']) - count($crew)) * syn_fee($plan['hours'] / 24, $each);
}

/** Begin with whoever there is, and hired hands in the places left over. */
function syn_go(int $gang, int $by): array
{
    return syn_act($gang, $by, 'jobs', function (array $g, array $op, array $plan, array $crew, array $people) use ($gang, $by) {
        if ($op['state'] !== 'crew') {
            gang_refuse('It has begun already.');
        }
        if (count(syn_members($crew)) < syn_least($plan)) {
            gang_refuse('At least ' . syn_least($plan) . ' of the places have to be your own people.');
        }
        $fee = syn_hire_cost($plan, $crew);
        if ((int)$g['gangMONEY'] < $fee) {
            gang_refuse('The others want ' . money_formatter($fee) . ' in advance, and the vault holds ' . money_formatter((int)$g['gangMONEY']) . '.');
        }
        syn_begin($g, $op, $plan, $crew, $by);
        return ['name' => $op['name'], 'fee' => $fee];
    });
}

/** Fill what is empty and start the clock. Call with everything locked and the fee known to be in the vault. */
function syn_begin(array $g, array $op, array $plan, array $crew, int $by = 0): void
{
    global $db;
    [$gang, $id, $now] = [(int)$g['gangID'], (int)$op['id'], time()];
    $fee = syn_hire_cost($plan, $crew);
    if ($fee > 0) {
        vault_why('hire', $by);
        if (!vault_take($gang, $fee)) {
            gang_refuse('The vault does not hold that much.');
        }
    }
    foreach (array_keys($plan['crew']) as $seat) {
        if (!isset($crew[$seat])) {
            $db->insert('v4_op_crew', ['op' => $id, 'seat' => $seat, 'userid' => 0, 'live' => null, 'name' => MCC_SYN_HIRED[($id * 5 + $seat) % count(MCC_SYN_HIRED)], 'since' => $now]);
        }
    }
    $at = $now + $plan['hours'] * 3600;
    $db->exec("UPDATE `v4_gang_ops` SET `state` = 'prep', `began` = ?, `at` = ? WHERE `id` = ?", [$now, $at, $id]);
    gang_log($gang, 'The crew for ' . e($op['name']) . ' is complete.' . ($fee > 0 ? ' ' . money_formatter($fee) . ' went to people hired for it.' : ''));
    syn_tell($crew, 'You are getting ready for ' . e($op['name']) . '. It happens ' . date('l, H:i', $at) . ". <a href='yourgang.php?action=crimes'>There is work to do before then</a>.", $by);
    syn_book($at);
}

function syn_tell(array $crew, string $html, int $not = 0): void
{
    foreach (syn_members($crew) as $id) {
        if ($id !== $not) {
            event_add($id, $html);
        }
    }
}

/** Put in a turn at the tools, the scouting or the getaway. */
function syn_turn(int $gang, int $me, string $strand): array
{
    global $db;
    return syn_act($gang, $me, 'member', function (array $g, array $op, array $plan, array $crew) use ($db, $gang, $me, $strand) {
        $mine = array_values(array_filter($crew, fn (array $c): bool => $c['userid'] === $me))[0] ?? gang_refuse('You are not in this one.');
        if ($op['state'] !== 'prep') {
            gang_refuse($op['state'] === 'crew' ? 'Not everybody is here yet.' : 'It is too late for that. It is happening.');
        }
        if (!isset(MCC_SYN_PREP[$strand])) {
            gang_refuse('That is not one of the things to do.');
        }
        if (syn_strands($op, $plan, $crew)[$strand] >= 100) {
            gang_refuse('There is nothing left to do there. Try one of the others.');
        }
        if ($mine['last'] + MCC_SYN_TURN_WAIT > time()) {
            gang_refuse('Give it a rest. People would notice. You can go again at ' . date('H:i', $mine['last'] + MCC_SYN_TURN_WAIT) . '.');
        }
        if (!bar_spend($me, 'energy', MCC_SYN_TURN_ENERGY)) {
            gang_refuse('You need ' . MCC_SYN_TURN_ENERGY . ' energy.');
        }
        $good = MCC_SYN_ROLES[$mine['role']][4] === $strand;
        $db->exec("UPDATE `v4_gang_ops` SET `{$strand}` = `{$strand}` + ? WHERE `id` = ?", [$good ? 20 : 10, (int)$op['id']]);
        $db->exec('UPDATE `v4_op_crew` SET `turns` = `turns` + 1, `last` = ? WHERE `op` = ? AND `seat` = ?', [time(), (int)$op['id'], $mine['seat']]);
        gang_deed($gang, $me, 'shift', 1);
        $op[$strand] += $good ? 20 : 10;
        return ['good' => $good, 'now' => syn_strands($op, $plan, $crew)[$strand]];
    });
}

/** How long somebody has to have done nothing before their place can be given away. */
function syn_idle(array $plan): int
{
    return min(86400, intdiv($plan['hours'] * 3600, 3));
}

/** Give away the place of somebody who has not been seen: while the crew is forming, it is empty again; later a hired hand has it. */
function syn_drop(int $gang, int $by, int $seat): array
{
    global $db;
    return syn_act($gang, $by, 'jobs', function (array $g, array $op, array $plan, array $crew, array $people) use ($db, $gang, $by, $seat) {
        $c = $crew[$seat] ?? null;
        if ($c === null || $c['userid'] === 0) {
            gang_refuse('There is nobody of yours in that place.');
        }
        $forming = $op['state'] === 'crew';
        if (!$forming && $op['state'] !== 'prep') {
            gang_refuse('Not now. It goes on without whoever is missing.');
        }
        if (!$forming && max($c['last'], $c['since'], (int)$op['began']) + syn_idle($plan) > time()) {
            gang_refuse('They have not been away long enough for that.');
        }
        $fee = $forming ? 0 : syn_swap($g, $op, $plan, $crew, $seat, $by);
        if ($forming) {
            $db->exec('DELETE FROM `v4_op_crew` WHERE `op` = ? AND `seat` = ?', [(int)$op['id'], $seat]);
        }
        event_add($c['userid'], 'You are not in on ' . e($op['name']) . ' any more. ' . gang_player_link($by, $people[$by]['username']) . ' gave your place away.');
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' gave away the place ' . gang_player_link($c['userid'], $c['who']) . ' had in ' . e($op['name']) . '.');
        return ['who' => $c['who'], 'fee' => $fee];
    });
}

/** Put a hired hand in somebody's place, for what is left of the job. If the vault cannot pay for a good one, it is whoever could be found. */
function syn_swap(array $g, array $op, array $plan, array $crew, int $seat, int $by = 0): int
{
    global $db;
    $days = max(0.25, ((int)$op['at'] - time()) / 86400);
    $fee = $op['state'] === 'prep' ? syn_fee(min($days, $plan['hours'] / 24), (int)(syn_pot($plan, $crew) / count($plan['crew']) / ($plan['hours'] / 24))) : 0;
    vault_why('hire', $by);
    $paid = vault_take((int)$g['gangID'], $fee);
    $db->exec('UPDATE `v4_op_crew` SET `userid` = 0, `live` = NULL, `name` = ?, `weak` = ?, `since` = ? WHERE `op` = ? AND `seat` = ?', [$paid ? MCC_SYN_HIRED[((int)$op['id'] * 5 + $seat) % count(MCC_SYN_HIRED)] : 'A cousin of somebody', $paid ? 0 : 1, time(), (int)$op['id'], $seat]);
    return $paid ? $fee : 0;
}

/** Somebody has left the gang, or been thrown out. Called by gang_remove() with them and the gang locked. */
function syn_gone(array $g, int $who): void
{
    global $db;
    $seat = $db->row('SELECT `c`.`seat`, `c`.`op` FROM `v4_op_crew` AS `c` WHERE `c`.`userid` = ? AND `c`.`live` = 1', [$who]);
    $op = $seat === null ? null : syn_now((int)$g['gangID'], true);
    if ($op === null || (int)$op['id'] !== (int)$seat['op']) {
        return;
    }
    $plan = syn_plan($op['plan']);
    if ($op['state'] === 'crew' || $plan === null) {
        $db->exec('DELETE FROM `v4_op_crew` WHERE `op` = ? AND `seat` = ?', [(int)$op['id'], (int)$seat['seat']]);
        return;
    }
    syn_swap($g, $op, $plan, syn_crew($op, $plan), (int)$seat['seat']);
}

/** Call it off: everything back before it has begun, half once people have been paid and things bought. Not on the night. */
function syn_off(int $gang, int $by): array
{
    global $db;
    return gang_act($gang, $by, 'jobs', function (array $g, array $people) use ($db, $gang, $by) {
        $op = syn_now($gang, true) ?? gang_refuse('There is nothing planned.');
        if ($op['state'] === 'night') {
            gang_refuse('They are in there now. It is too late to call it off.');
        }
        $back = syn_end_off($g, $op, $by);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' called off ' . e($op['name']) . '.' . ($back > 0 ? ' ' . money_formatter($back) . ' went back in the vault.' : ''));
        return ['name' => $op['name'], 'back' => $back];
    });
}

function syn_end_off(array $g, array $op, int $by = 0): int
{
    global $db;
    $back = $op['state'] === 'crew' ? (int)$op['cost'] : ($op['state'] === 'prep' ? intdiv((int)$op['cost'], 2) : 0);
    vault_why('op', $by);
    vault_give((int)$g['gangID'], $back);
    foreach ($db->all('SELECT `userid` FROM `v4_op_crew` WHERE `op` = ? AND `userid` > 0 AND `userid` <> ?', [(int)$op['id'], $by]) as $c) {
        event_add((int)$c['userid'], e($op['name']) . ' is off.');
    }
    $db->exec("UPDATE `v4_gang_ops` SET `state` = 'off', `live` = NULL, `ended` = ? WHERE `id` = ?", [time(), (int)$op['id']]);
    $db->exec('UPDATE `v4_op_crew` SET `live` = NULL WHERE `op` = ?', [(int)$op['id']]);
    armoury_kit_over((int)$g['gangID'], 'op');
    return $back;
}

/* ---- the night ---- */

/** Say how the moment should go. $beat is the one the page showed: a vote that comes too late does not count for the next. */
function syn_vote(int $gang, int $me, int $beat, int $way): array
{
    global $db;
    return syn_act($gang, $me, 'member', function (array $g, array $op, array $plan, array $crew) use ($db, $me, $beat, $way) {
        $mine = array_values(array_filter($crew, fn (array $c): bool => $c['userid'] === $me))[0] ?? gang_refuse('You are not in this one.');
        if ($op['state'] !== 'night' || (int)$op['beat'] !== $beat) {
            gang_refuse('That moment has passed.');
        }
        if (!isset(MCC_SYN_WAYS[$way])) {
            gang_refuse('That is not one of the ways.');
        }
        $id = (int)$op['id'];
        if ($db->value('SELECT 1 FROM `v4_op_votes` WHERE `op` = ? AND `beat` = ? AND `userid` = ?', [$id, $beat, $me]) === null) {
            $db->insert('v4_op_votes', ['op' => $id, 'beat' => $beat, 'userid' => $me, 'way' => $way]);
            $db->exec('UPDATE `v4_op_crew` SET `votes` = `votes` + 1 WHERE `op` = ? AND `seat` = ?', [$id, $mine['seat']]);
        } else {
            $db->exec('UPDATE `v4_op_votes` SET `way` = ? WHERE `op` = ? AND `beat` = ? AND `userid` = ?', [$way, $id, $beat, $me]);
        }
        $spoken = (int)$db->value('SELECT COUNT(*) FROM `v4_op_votes` AS `v` INNER JOIN `v4_op_crew` AS `c` ON `c`.`op` = `v`.`op` AND `c`.`userid` = `v`.`userid` WHERE `v`.`op` = ? AND `v`.`beat` = ?', [$id, $beat], 0);
        $all = count(syn_members($crew));
        return ['way' => $plan['beats'][$beat][5][$way], 'waiting' => $all - $spoken, 'went' => $spoken >= $all ? syn_moment($g, $op, $plan, syn_crew($op, $plan), $me) : null];
    });
}

/** The way the crew chose: most votes, the planner's if it is level, and the careful way if there is no planner or nobody spoke. */
function syn_choice(array $votes, int $planner): int
{
    $n = array_count_values($votes);
    if (!$n) {
        return 0;
    }
    $top = array_keys($n, max($n), true);
    return count($top) === 1 ? $top[0] : (in_array($votes[$planner] ?? -1, $top, true) ? $votes[$planner] : min($top));
}

/** The moment happens. Call with everything locked. Returns its line of the log. */
function syn_moment(array $g, array $op, array $plan, array $crew, int $by = 0): array
{
    global $db;
    [$id, $beat] = [(int)$op['id'], (int)$op['beat']];
    $votes = array_map('intval', array_column($db->all('SELECT `userid`, `way` FROM `v4_op_votes` WHERE `op` = ? AND `beat` = ?', [$id, $beat]), 'way', 'userid'));
    $in = array_flip(syn_members($crew));
    $votes = array_intersect_key($votes, $in);
    $planner = array_values(array_filter($crew, fn (array $c): bool => $c['role'] === 'brains'))[0]['userid'] ?? 0;
    $way = syn_choice($votes, $planner);
    $chance = syn_chance($op, $plan, $crew, syn_strands($op, $plan, $crew), $beat, $way);
    $n = random_int(1, 100);
    $went = $n <= $chance ? 'ok' : ($n > 100 - (100 - $chance) * 0.4 ? 'bad' : 'near');
    $op['part'] = (int)round($op['part'] * MCC_SYN_WAYS[$way][2] / 100 * MCC_SYN_WENT[$went][1] / 100);
    $op['trouble'] += MCC_SYN_WENT[$went][0];
    $log = json_decode((string)$op['log'], true) ?: [];
    $line = ['way' => $way, 'chance' => $chance, 'went' => $went, 'votes' => array_values(array_replace([0, 0, 0], array_count_values($votes))), 'at' => time()];
    $log[] = $line;
    $op['log'] = json_encode($log);
    $op['beat'] = $beat + 1;
    if ($op['beat'] >= count($plan['beats'])) {
        return $line + ['end' => syn_finish($g, $op, $plan, $crew, $by)];
    }
    $at = time() + MCC_SYN_VOTE;
    $db->exec('UPDATE `v4_gang_ops` SET `beat` = ?, `part` = ?, `trouble` = ?, `log` = ?, `at` = ? WHERE `id` = ?', [$op['beat'], $op['part'], $op['trouble'], $op['log'], $at, $id]);
    syn_tell($crew, e($op['name']) . ': ' . ['ok' => 'so far, so good', 'near' => 'that was close', 'bad' => 'that went badly'][$went] . ". <a href='yourgang.php?action=crimes'>What next?</a> The crew decides by " . date('H:i', $at) . '.', $by);
    syn_book($at);
    return $line;
}

/** The end of the night: who gets what. Call with the crew, the gang and the operation locked. Returns the state it ended in. */
function syn_finish(array $g, array $op, array $plan, array $crew, int $by = 0): string
{
    global $db;
    [$gang, $id, $trouble] = [(int)$g['gangID'], (int)$op['id'], (int)$op['trouble']];
    $end = $trouble === 0 ? 'clean' : ($trouble <= 2 ? 'rough' : ($trouble === 3 ? 'thin' : 'bust'));
    $part = $end === 'bust' ? 0 : $op['part'] / 10000;
    $pot = (int)floor(syn_pot($plan, $crew) * $part);
    [$low, $high] = syn_house($gang, $plan);
    $house = (int)floor(random_int($low, max($low, $high)) * $part);
    $share = intdiv($pot * (100 - (int)$op['cut']), 100 * count($plan['crew']));
    $did = ['pot' => $pot, 'house' => $house, 'share' => $share, 'crew' => []];
    $caught = [];
    if ($end === 'bust') {
        foreach (syn_members($crew) as $uid) {
            if (random_int(0, 1) === 1) {
                $caught[] = $uid;
            }
        }
        $caught = $caught ?: array_slice(syn_members($crew), 0, 1);         // a disaster always costs somebody
    }
    $out = 0;
    $link = "<a href='yourgang.php?action=crimes&amp;op={$id}'>How it went</a>";
    $now = $db->all('SELECT `userid`, `money` FROM `users` WHERE `userid` IN (' . implode(', ', array_fill(0, max(1, count(syn_members($crew))), '?')) . ')', syn_members($crew) ?: [0]);
    $now = array_column($now, 'money', 'userid');
    foreach ($crew as $c) {
        $uid = $c['userid'];
        $was = ['seat' => $c['seat'], 'userid' => $uid, 'who' => $c['who'], 'role' => $c['role'], 'fit' => $c['fit'], 'turns' => $c['turns'], 'votes' => $c['votes'], 'pay' => 0, 'exp' => 0, 'jail' => 0];
        if ($uid > 0) {
            $there = $c['turns'] + $c['votes'] > 0;
            $was['pay'] = $there ? min($share, max(0, MCC_GANG_MAX - (int)($now[$uid] ?? 0))) : 0;
            $was['exp'] = $there ? (int)bonus_apply((int)round((int)$c['level'] ** 2 * 3 * $plan['hours'] / 24 * MCC_SYN_ENDS[$end][1] / 100), $uid, 'exp_gain') : 0;
            $was['jail'] = in_array($uid, $caught, true) ? arrest_minutes($plan['jail'], $uid) : 0;
            $GLOBALS['mcc_ledger_page'] = 'operation';
            wallet_give($uid, 'money', $was['pay']);
            unset($GLOBALS['mcc_ledger_page']);
            $db->exec('UPDATE `users` SET `exp` = `exp` + ?' . ($was['jail'] > 0 ? ', `jail` = GREATEST(`jail`, ?), `jail_reason` = ?' : '') . ' WHERE `userid` = ?', [$was['exp'], ...($was['jail'] > 0 ? [$was['jail'], 'Caught in ' . $op['name']] : []), $uid]);
            event_add($uid, e($op['name']) . ' is over. ' . ['clean' => 'It went like a dream. ', 'rough' => 'It was not pretty, but you are home. ', 'thin' => 'You got out with what you could carry. ', 'bust' => 'It was a disaster. '][$end]
                . (!$there ? 'You did nothing for it, so there is no share. ' : ($was['pay'] > 0 ? 'Your share is ' . money_formatter($was['pay']) . '. ' : '')) . ($was['jail'] > 0 ? "You are in jail for {$was['jail']} minutes. " : '') . $link);
        }
        $out += $was['pay'];
        $did['crew'][] = $was;
    }
    $did['vault'] = $pot - $out + $house;
    $did['thing'] = '';
    if ($end === 'clean' && random_int(1, 100) <= 40) {
        [$did['thing'], $sold] = syn_loot($gang, $plan);
        $did['vault'] += $sold;
    }
    vault_why('take', 0);
    vault_give($gang, $did['vault']);
    $did['xp'] = (int)round($plan['xp'] * ['clean' => 100, 'rough' => 75, 'thin' => 50, 'bust' => 25][$end] / 100);
    $did['respect'] = ['clean' => $plan['respect'], 'rough' => intdiv($plan['respect'], 2), 'thin' => 0, 'bust' => -min(intdiv($plan['respect'], 2), max(0, (int)$g['gangRESPECT'] - 20))][$end];
    $db->exec('UPDATE `gangs` SET `gangRESPECT` = `gangRESPECT` + ? WHERE `gangID` = ?', [$did['respect'], $gang]);
    $db->run('INSERT INTO `v4_gang` (`gang`, `xp`, `week`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `xp` = `xp` + VALUES(`xp`)', [$gang, $did['xp'], turf_week()]);
    $log = ['beats' => json_decode((string)$op['log'], true) ?: [], 'did' => $did];
    $db->exec('UPDATE `v4_gang_ops` SET `state` = ?, `live` = NULL, `beat` = ?, `part` = ?, `trouble` = ?, `log` = ?, `ended` = ? WHERE `id` = ?', [$end, (int)$op['beat'], (int)$op['part'], $trouble, json_encode($log, JSON_INVALID_UTF8_SUBSTITUTE), time(), $id]);
    $db->exec('UPDATE `v4_op_crew` SET `live` = NULL WHERE `op` = ?', [$id]);
    $db->exec('DELETE FROM `v4_op_votes` WHERE `op` = ?', [$id]);
    armoury_kit_over($gang, 'op');
    gang_log($gang, e($op['name']) . ': ' . ['clean' => 'clean, start to finish.', 'rough' => 'rough, but everybody came home.', 'thin' => 'they got out with very little.', 'bust' => 'a disaster.'][$end] . ($did['vault'] > 0 ? ' ' . money_formatter($did['vault']) . ' went in the vault.' : '') . " {$link}");
    if ($end === 'clean' || $end === 'bust') {
        wire_post('gang', (int)$g['gangPRESIDENT'], $end === 'clean' ? 'has a gang that pulled off ' . $op['name'] . ' without a scratch' : 'has a gang that tried ' . $op['name'] . '. It went badly');
    }
    return $end;
}

/** Something that came home with them: on the armoury's books if there is a place for it, or else sold. [its name, what it was sold for]. */
function syn_loot(int $gang, array $plan): array
{
    global $db;
    $i = $db->row('SELECT `itmid`, `itmname`, `itmsellprice` FROM `items` WHERE (`weapon` > 0 OR `armor` > 0) AND `itmbuyable` = 1 AND `itmsellprice` BETWEEN ? AND ? ORDER BY RAND() LIMIT 1', [intdiv($plan['loot'], 5), $plan['loot']]);
    if ($i === null) {
        return ['', 0];
    }
    $name = gang_plain($i['itmname']);
    if (armoury_count($gang) >= armoury_room(hq_rooms($gang)['armoury'])) {
        return ["{$name}, sold", (int)$i['itmsellprice']];
    }
    $db->run('INSERT INTO `v4_gang_stock` (`gang`, `item`, `giver`, `qty`) VALUES (?, ?, 0, 1) ON DUPLICATE KEY UPDATE `qty` = `qty` + 1', [$gang, (int)$i['itmid']]);
    armoury_write($gang, 0, 'loot', (int)$i['itmid']);
    armoury_next($gang, (int)$i['itmid']);
    return [$name, 0];
}

/* ---- time passing ---- */

/** Called with the player's row on every page (it hangs on the skyline's list, and says nothing there). Costs nothing until something is due. */
function syn_watch(array $ir): string
{
    global $set;
    if ((int)($set['engine_syn_due'] ?? PHP_INT_MAX) <= time()) {
        syn_tick();
    }
    return '';
}
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'syn_watch');

/** Everything that has come due, one operation and one debt at a time. Whoever moves the setting on does the work. */
function syn_tick(): bool
{
    global $db, $set;
    $now = time();
    $due = (string)($set['engine_syn_due'] ?? '');
    if ($due === '' || (int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_syn_due' AND `conf_value` = ?", [(string)($now + 30), $due]) !== 1) {
        return false;
    }
    $asked = $db->num_queries;
    foreach ($db->all('SELECT `id`, `gang` FROM `v4_gang_ops` WHERE `live` = 1 AND `at` <= ? ORDER BY `at` LIMIT 15', [$now]) as $o) {
        backstage(fn () => syn_due((int)$o['gang'], (int)$o['id']));
    }
    foreach ($db->all("SELECT `id` FROM `v4_gang_debts` WHERE `live` = 1 AND `state` = 'owed' AND `next` <= ? ORDER BY `next` LIMIT 25", [$now]) as $d) {
        backstage(fn () => debt_due((int)$d['id']));
    }
    if (random_int(1, 20) === 1) {
        // what players put into a residents' vault in gold is written down nowhere else, and is theirs for as long as the gang stands (resident_gang_vault_trim())
        $db->exec("DELETE FROM `v4_gang_book` WHERE `at` < ? AND NOT (`kind` = 'in' AND `crystals` > 0 AND `gang` IN (SELECT `gang` FROM `v4_resident_gangs`)) LIMIT 500", [$now - MCC_VAULT_BOOK_DAYS * 86400]);
        $db->exec('DELETE FROM `v4_gang_wants` WHERE `held` > 0 AND `held` < ? LIMIT 100', [$now - 86400]);
    }
    $next = min((int)$db->value('SELECT COALESCE(MIN(`at`), ?) FROM `v4_gang_ops` WHERE `live` = 1', [$now + 3600]), (int)$db->value("SELECT COALESCE(MIN(`next`), ?) FROM `v4_gang_debts` WHERE `live` = 1 AND `state` = 'owed'", [$now + 3600]), $now + 3600);
    $set['engine_syn_due'] = (string)max($now + 5, $next);                  // what would not go is tried again in a moment, and not on every page until it does
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_syn_due' AND `conf_value` = ?", [$set['engine_syn_due'], (string)($now + 30)]);
    $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $db->num_queries - $asked;         // the city's work, not the page's (header.php)
    return true;
}

/** An operation whose moment has come: a crew that has waited long enough, a night that begins, a vote that closes. */
function syn_due(int $gang, int $id): bool
{
    global $db;
    $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_op_crew` WHERE `op` = ? AND `userid` > 0', [$id]), 'userid'));
    return (bool)$db->transaction(function () use ($db, $gang, $id, $ids): bool {
        gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $ids ?: [0]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        $op = syn_now($gang, true);
        if ($g === null || $op === null || (int)$op['id'] !== $id || (int)$op['at'] > time()) {
            return false;
        }
        $plan = syn_plan($op['plan']);
        if ($plan === null) {                                                // staff have thrown the job away since
            syn_end_off($g, $op);
            gang_log($gang, e($op['name']) . ' came to nothing.');
            return true;
        }
        $crew = syn_crew($op, $plan);
        if ($op['state'] === 'crew') {
            if (count(syn_members($crew)) >= syn_least($plan) && (int)$g['gangMONEY'] >= syn_hire_cost($plan, $crew)) {
                syn_begin($g, $op, $plan, $crew);
            } else {
                $back = syn_end_off($g, $op);
                gang_log($gang, 'Not enough people came forward for ' . e($op['name']) . '. ' . money_formatter($back) . ' went back in the vault.');
            }
        } elseif ($op['state'] === 'prep') {
            $at = time() + MCC_SYN_FIRST_VOTE;
            $db->exec("UPDATE `v4_gang_ops` SET `state` = 'night', `at` = ? WHERE `id` = ?", [$at, $id]);
            gang_log($gang, 'It is tonight: ' . e($op['name']) . '.');
            syn_tell($crew, 'It is happening: ' . e($op['name']) . ". <a href='yourgang.php?action=crimes'>Say how it should go</a>. The crew decides by " . date('H:i', $at) . '.');
        } else {
            syn_moment($g, $op, $plan, $crew);
        }
        return true;
    });
}

/* ---- the end of a gang, and staff ---- */

/** The gang is closing: nothing goes on without it, and nobody owes it anything. Returns money that belongs with the vault's. Called by gang_close(). */
function syn_fold(array $g): int
{
    global $db;
    $gang = (int)$g['gangID'];
    $op = syn_now($gang, true);
    $back = $op !== null && $op['state'] === 'crew' ? (int)$op['cost'] : 0;
    foreach ($db->all('SELECT `userid`, `state` FROM `v4_gang_debts` WHERE `gang` = ? AND `live` = 1', [$gang]) as $d) {
        event_add((int)$d['userid'], "{$g['gangNAME']} is no more. " . ($d['state'] === 'owed' ? 'Nobody is left to pay, so you owe nothing.' : 'So much for that loan.'));
    }
    $db->exec("UPDATE `v4_gang_debts` SET `live` = NULL, `state` = IF(`state` = 'owed', 'gone', 'no'), `ended` = ? WHERE `gang` = ? AND `live` = 1", [time(), $gang]);
    foreach (['v4_op_crew', 'v4_op_votes'] as $t) {
        $db->exec("DELETE `t` FROM `{$t}` AS `t` INNER JOIN `v4_gang_ops` AS `o` ON `o`.`id` = `t`.`op` WHERE `o`.`gang` = ?", [$gang]);
    }
    return $back;
}

/** Staff move the moment of whatever is due next. False if it is over. */
function syn_staff_move(int $id, int $at): bool
{
    global $db;
    if ($db->exec('UPDATE `v4_gang_ops` SET `at` = ? WHERE `id` = ? AND `live` = 1', [$at, $id]) !== 1) {
        return false;
    }
    syn_book($at);
    return true;
}

/** Staff call an operation off, whatever state it is in. What it cost goes back. */
function syn_staff_off(int $id): bool
{
    global $db;
    $gang = (int)$db->value('SELECT `gang` FROM `v4_gang_ops` WHERE `id` = ? AND `live` = 1', [$id], 0);
    $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_op_crew` WHERE `op` = ? AND `userid` > 0', [$id]), 'userid'));
    return $gang > 0 && $db->transaction(function () use ($db, $gang, $id, $ids): bool {
        gang_lock('SELECT `userid` FROM `users` WHERE `userid` IN (%s) ORDER BY `userid` FOR UPDATE', 'userid', $ids ?: [0]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]);
        $op = syn_now($gang, true);
        if ($g === null || $op === null || (int)$op['id'] !== $id) {
            return false;
        }
        syn_end_off($g, ['state' => 'crew'] + $op);
        gang_log($gang, 'Staff called off ' . e($op['name']) . '. What it cost went back in the vault.');
        return true;
    });
}
