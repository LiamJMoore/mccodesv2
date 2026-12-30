<?php
declare(strict_types=1);

/**
 * LMCodes: the group. An oil rig grown into a company that runs itself: a fleet of platforms, hundreds of people, a board that sees to all of it, and an owner who reads the figures.
 *
 * WHO WORKS THERE. Residents of the city, by name. The board is hired one by one (MCC_GROUP_SEATS): each wants a sum down, which goes to what that resident has put by, and a wage. The crews are ordinary
 *     hands (v4_resident_hands, see ResidentHands.php), so everybody has one job and one only. Where the city has nobody free an agency sends somebody, for twice the wage and a little less work.
 * WHO RUNS IT. The chief executive. With one in the chair the company never notices whether its owner looks in, and everything on the old rig is seen to as well: plots, drills, kicks, wrecks, repairs and
 *     whoever is at the door (group_mind(), every MCC_GROUP_LOOK seconds, from firm_sweep()). Somebody who leaves is replaced the same night. Without one a group makes half of what it could.
 * WHAT IT MAKES. group_sum() is all of it: so much a platform, by what has been built, who is on the board, the company's stars, the price of oil and the sky. All of it built and well run is about a billion a week.
 * STARS. One to ten. They come from what is put into the company and what it makes, never go down, and each is worth MCC_GROUP_STAR percent more of everything.
 * THE OWNER'S PART. So much of each day's profit goes to the owner's bank by itself (`split`). The rest is the board's to grow with (`kit`), and they do.
 *
 * WHERE IT IS KEPT. In the company's own row, `st`.`group`: n platforms, up [upgrade => level], xp, cost (all that was put in), seats [seat => id, name, skill, wage, since], split, kit, life, last (the last day), look.
 *     So it is sold with the company, and closing it brings back what closing brings back. No table of its own.
 *
 * THE MONEY MOVES IN: group_pay() (till, pocket, bank to the builders), group_seat_fill() (till to a resident), group_day() (what is made, what it costs, and the owner's part). Always with the company locked.
 */
const MCC_GROUP_PRICE = 25000000;          // to turn a rig into a group
const MCC_GROUP_FLOAT = 5000000;          // what stays in the till when something is bought, so that the old rig can go on
const MCC_GROUP_MOST = 20;                 // platforms
const MCC_GROUP_RIG = [60000000, 6000000]; // what the first costs, and how much more each one after it
const MCC_GROUP_MAKES = 2100000;           // what one brings on an ordinary day with nothing added
const MCC_GROUP_CREW = [20, 4];            // people on a platform, and how many more with every level of the quarters
const MCC_GROUP_WAGE = 3200;               // what each of them gets a day
const MCC_GROUP_AGENCY = [2.0, 0.85];      // somebody from an agency: how many wages, and how much of the work
const MCC_GROUP_COSTS = ['running' => 0.16, 'fees' => 0.11, 'upkeep' => 0.04];      // of what is sold
const MCC_GROUP_ALONE = 0.5;               // what is left of it with nobody in charge
const MCC_GROUP_STAR = 4;                  // percent more for every star after the first
const MCC_GROUP_STARS = [0, 15, 40, 80, 140, 220, 320, 450, 620, 850];                // one point for every ten million put in or made
const MCC_GROUP_POINT = 10000000;
const MCC_GROUP_LOOK = 600;                // seconds between two looks round by the chief executive
const MCC_GROUP_STEPS = [10000000, 20000000, 40000000, 70000000, 110000000];          // what the five levels of an upgrade cost
const MCC_GROUP_BAD = 4;                   // days in a hundred on which something goes wrong
const MCC_GROUP_SPLIT = [100, 75, 50, 25, 0];

/** What can be built: name, what it does, percent a level, and what that is of. 'made' is more of everything; the rest are read where they matter. */
const MCC_GROUP_UPS = [
    'drills' => ['Deep drills', 'Oil that nobody else can reach', 6, 'made'], 'pipe' => ['Pipeline to the shore', 'Oil that needs no ship', 5, 'made'], 'refine' => ['Refinery', 'Sell petrol, not mud', 8, 'made'],
    'desk' => ['Trading floor', 'Young people shouting at a telephone, at a profit', 4, 'made'], 'lab' => ['Research station', 'Better ways to do it, and stars come faster', 3, 'made'], 'quarters' => ['Crew quarters', 'Four more people on every platform', 4, 'made'],
    'ships' => ['Storm tankers', 'A storm costs you less', 18, 'storm'], 'robots' => ['Machines on deck', 'Lower wages for the crews', 8, 'wage'], 'power' => ['Wind and wave power', 'It costs less to run', 6, 'run'],
    'safe' => ['Safety systems', 'Less goes wrong, and it costs less when it does', 16, 'bad'], 'choppers' => ['Helicopters', 'Fewer hours lost getting there', 3, 'made'], 'tower' => ['Head office', 'A board that is worth more', 5, 'board'],
];
/** The board: title, what they see to, the stat that suits it, and what somebody perfect is worth. The first four are percent more of everything. */
const MCC_GROUP_SEATS = [
    'ceo' => ['Chief executive', 'Runs all of it, so that you do not have to', 'IQ', 15], 'coo' => ['Chief operating officer', 'Keeps every platform working', 'labour', 10], 'drill' => ['Director of drilling', 'More oil from the same sea', 'labour', 10],
    'sales' => ['Director of sales', 'A better price for every barrel', 'IQ', 10], 'cfo' => ['Finance director', 'Running costs down by a fifth', 'IQ', 20], 'people' => ['Director of people', 'Finds the crews, and keeps the wages sensible', 'labour', 15],
    'safety' => ['Director of safety', 'Half as much goes wrong', 'labour', 50],
];

/* ---- what it is ---- */

/** The group of a company, or null. $f: a company as firm_get() has it. */
function group_of(array $f): ?array
{
    $g = is_array($f['st'] ?? null) ? $f['st']['group'] ?? null : null;
    return is_array($g) ? $g : null;
}

function group_new(): array
{
    return ['n' => 0, 'up' => [], 'xp' => 0, 'cost' => 0, 'seats' => [], 'split' => 100, 'kit' => 0, 'life' => 0, 'last' => null, 'look' => 0];
}

/** Whether somebody is in charge. */
function group_led(array $f): bool
{
    return (int)(group_of($f)['seats']['ceo']['id'] ?? 0) > 0;
}

function group_stars(array $g): int
{
    return count(array_filter(MCC_GROUP_STARS, fn (int $n): bool => (int)$g['xp'] >= $n));
}

/** The people it takes. */
function group_crew(array $g): int
{
    return (int)$g['n'] * (MCC_GROUP_CREW[0] + MCC_GROUP_CREW[1] * (int)($g['up']['quarters'] ?? 0));
}

/** What the next platform costs, or null. */
function group_rig_price(int $n): ?int
{
    return $n >= MCC_GROUP_MOST ? null : MCC_GROUP_RIG[0] + $n * MCC_GROUP_RIG[1];
}

/** What the next level of an upgrade costs, or null. */
function group_up_price(array $g, string $key): ?int
{
    return MCC_GROUP_STEPS[(int)($g['up'][$key] ?? 0)] ?? null;
}

/** What everything that is left to build costs. */
function group_left(array $g): int
{
    $sum = 0;
    for ($n = (int)$g['n']; ($p = group_rig_price($n)) !== null; $n++) {
        $sum += $p;
    }
    foreach (MCC_GROUP_UPS as $key => $u) {
        $sum += array_sum(array_slice(MCC_GROUP_STEPS, (int)($g['up'][$key] ?? 0)));
    }
    return $sum;
}

/** What somebody on the board is worth, as a share of what a perfect one would be: 0 for an empty chair. */
function group_seat(array $g, string $seat): float
{
    return (int)($g['seats'][$seat]['id'] ?? 0) > 0 ? min(1.0, (int)$g['seats'][$seat]['skill'] / 100) : 0.0;
}

/**
 * A day of it. $own and $agency: how many residents and how many from an agency are at work. $oil: the price against the ordinary one. $bad: what went wrong, percent of the day before anything softens it.
 * Returns whole dollars: sales, hands, running, fees, upkeep, losses, and net. Nothing is thrown here, so the page can say what tomorrow will bring.
 */
function group_sum(array $g, int $own, int $agency, float $oil = 1.0, bool $storm = false, int $bad = 0): array
{
    $up = fn (string $key): float => (int)($g['up'][$key] ?? 0) * MCC_GROUP_UPS[$key][2] / 100;
    $need = max(1, group_crew($g));
    $more = array_sum(array_map(fn (string $k): float => MCC_GROUP_UPS[$k][3] === 'made' ? $up($k) : 0.0, array_keys(MCC_GROUP_UPS)));
    $board = array_sum(array_map(fn (string $s): float => group_seat($g, $s) * MCC_GROUP_SEATS[$s][3] / 100, ['ceo', 'coo', 'drill', 'sales'])) * (1 + $up('tower'));
    $sales = (int)$g['n'] * MCC_GROUP_MAKES * min(1.0, ($own + $agency * MCC_GROUP_AGENCY[1]) / $need) * (1 + $more) * (1 + $board) * (1 + (group_stars($g) - 1) * MCC_GROUP_STAR / 100)
        * max(0.75, min(1.3, $oil)) * ($storm ? 1 - 0.3 * max(0.0, 1 - $up('ships')) : 1) * (group_led(['st' => ['group' => $g]]) ? 1 : MCC_GROUP_ALONE);
    $wage = MCC_GROUP_WAGE * ($own + $agency * MCC_GROUP_AGENCY[0]) * (1 - $up('robots')) * (1 - group_seat($g, 'people') * MCC_GROUP_SEATS['people'][3] / 100);
    $r = ['sales' => (int)$sales, 'hands' => (int)$wage + array_sum(array_map(fn (array $s): int => (int)$s['wage'], array_filter($g['seats'], fn (array $s): bool => (int)$s['id'] > 0))),
        'running' => (int)($sales * MCC_GROUP_COSTS['running'] * (1 - $up('power')) * (1 - group_seat($g, 'cfo') * MCC_GROUP_SEATS['cfo'][3] / 100)), 'fees' => (int)($sales * MCC_GROUP_COSTS['fees']), 'upkeep' => (int)($sales * MCC_GROUP_COSTS['upkeep']),
        'losses' => (int)($sales * $bad / 100 * max(0.0, 1 - $up('safe')))];
    return $r + ['net' => $r['sales'] - $r['hands'] - $r['running'] - $r['fees'] - $r['upkeep'] - $r['losses']];
}

/* ---- people ---- */

/** Who could be hired: residents with no post, nothing to run and nowhere to rule. They may be an ordinary hand somewhere: a seat on a board is better. $more goes behind it. */
function group_who_sql(string $cols, string $more): string
{
    return "SELECT {$cols} FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` INNER JOIN `userstats` AS `s` ON `s`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `r`.`userid`
        WHERE `r`.`state` = 1 AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `p` WHERE `p`.`userid` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = `r`.`userid`)
        AND `r`.`userid` NOT IN (SELECT `gangPRESIDENT` FROM `gangs`) AND `r`.`userid` NOT IN (SELECT `userid` FROM `v4_hall_terms` WHERE `week` = '" . turf_week() . "' AND `ousted` = 0) {$more}";
}

/** How good somebody would be at a seat, 60 to 99: their level, the stat that suits it, and a little that is only them. */
function group_skill(array $u, string $seat): int
{
    $own = (crc32("group/{$u['userid']}/{$seat}") & 0x3fffffff) % 19 - 9;
    return (int)max(60, min(99, 52 + (int)$u['level'] * 0.25 + 4 * log(1 + max(0, (float)$u[MCC_GROUP_SEATS[$seat][2]]) / 100, 2) + $own));
}

/** What somebody of that skill wants: [down, a day]. */
function group_terms(int $skill): array
{
    return [(int)round(400000 * ($skill / 50) ** 4, -3), (int)round(2500 * ($skill / 50) ** 3, -2)];
}

/** Who is to be had for a seat today, the best first: five of them, others tomorrow. $but: those who sit on this board. */
function group_people(array $g, string $seat, int $many = 5, int $not = 0): array
{
    global $db;
    $but = array_filter(array_map(fn (array $s): int => (int)$s['id'], $g['seats']));
    $not > 0 && $but[] = $not;
    $day = firm_today();
    $rows = $db->all(group_who_sql('`r`.`userid`, `u`.`username`, `u`.`level`, `s`.`IQ`, `s`.`labour`', ($but ? 'AND `r`.`userid` NOT IN (' . implode(', ', $but) . ') ' : '')
        . "ORDER BY `u`.`level` + CRC32(CONCAT(`r`.`userid`, '/{$day}/{$seat}')) % 90 DESC, `r`.`userid` LIMIT " . ($many + 10)));
    $out = array_map(function (array $u) use ($seat): array {
        $skill = group_skill($u, $seat);
        [$fee, $wage] = group_terms($skill);
        return ['id' => (int)$u['userid'], 'name' => (string)$u['username'], 'level' => (int)$u['level'], 'skill' => $skill, 'fee' => $fee, 'wage' => $wage];
    }, $rows);
    usort($out, fn (array $a, array $b): int => [$b['skill'], $a['id']] <=> [$a['skill'], $b['id']]);
    return array_slice($out, 0, $many);
}

/** Put somebody in a seat. The sum down has been taken from the company; it goes to what they have put by. */
function group_seat_fill(array &$f, string $seat, array $p): void
{
    global $db;
    $now = time();
    $g = &$f['st']['group'];
    $was = (int)($g['seats'][$seat]['id'] ?? 0);
    $was > 0 && $db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` = ? AND `firm` = ?', [$was, $f['id']]);
    $db->exec('INSERT INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `firm` = VALUES(`firm`), `wage` = VALUES(`wage`), `since` = VALUES(`since`)', [$p['id'], $f['id'], $p['wage'], $now]);
    resident_purses([$p['id'] => $p['fee']], econ_living((int)$f['city']));
    $g['seats'][$seat] = ['id' => $p['id'], 'name' => resident_plain($p['name']), 'skill' => $p['skill'], 'wage' => $p['wage'], 'since' => $now];
    firm_note($f['id'], [$g['seats'][$seat]['name'] . ' is the new ' . strtolower(MCC_GROUP_SEATS[$seat][0]) . '.']);
    if ($seat === 'ceo') {                                               // the way anybody who knew the work would run it
        $f['upkeep'] = $f['train'] = $f['cover'] = 2;
        $f['st']['ask'] = $f['st']['floor'] = 0;
        $g['look'] = 0;
    }
}

/** Residents on the crews, without the board. */
function group_hands(array $f): int
{
    global $db;
    return max(0, (int)$db->value('SELECT COUNT(*) FROM `v4_resident_hands` WHERE `firm` = ?', [$f['id']], 0) - count(array_filter(group_of($f)['seats'] ?? [], fn (array $s): bool => (int)$s['id'] > 0)));
}

/** Take on whoever is missing from the crews. Nobody is taken from a company residents run: an agency fills what is left. Returns how many came. */
function group_recruit(array $f): int
{
    global $db;
    $n = group_crew(group_of($f)) - group_hands($f);
    $ids = $n > 0 ? resident_hands_find((int)$f['city'], $n) : [];
    if (!$ids) {
        return 0;
    }
    $now = time();
    $came = $db->exec('INSERT IGNORE INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES ' . implode(', ', array_map(fn (int $id): string => "({$id}, {$f['id']}, " . MCC_GROUP_WAGE . ", {$now})", $ids)));
    $came > 0 && resident_book('taken', 0, $came);
    return $came;
}

/** Whoever has left the board, for a gang, a company or for good, is replaced while there is money for it and somebody in charge, or it was the one in charge who left. */
function group_board_mend(array &$f): void
{
    global $db;
    $g = &$f['st']['group'];
    $ids = array_filter(array_map(fn (array $s): int => (int)$s['id'], $g['seats']));
    $here = $ids ? array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_resident_hands` WHERE `firm` = ? AND `userid` IN (' . implode(', ', $ids) . ')', [$f['id']]), 'userid')) : [];
    foreach ($g['seats'] as $seat => $s) {                                // whoever has just left is not asked again the same night
        if (in_array((int)$s['id'], $here, true)) {
            continue;
        }
        if ((int)$s['id'] > 0) {
            $g['seats'][$seat]['id'] = 0;
            firm_note($f['id'], ["{$s['name']}, the " . strtolower(MCC_GROUP_SEATS[$seat][0]) . ', has left.']);
        }
        $p = group_people($g, $seat, 1, (int)$s['id'])[0] ?? null;
        if ($p !== null && $f['till'] >= $p['fee']) {
            $f['till'] -= $p['fee'];
            firm_book($f['id'], ['running' => $p['fee']]);
            group_seat_fill($f, $seat, $p);
        }
    }
}

/* ---- buying ---- */

/** Take money for something that is built: out of the till first, then the owner's pocket, then the bank. null when it was taken, or why not. The company is locked. */
function group_pay(array &$f, int $cost, string $line = 'built'): ?string
{
    global $db;
    $owner = (int)$f['owner'];
    $has = $db->row('SELECT `money`, `bankmoney` FROM `users` WHERE `userid` = ? FOR UPDATE', [$owner]) ?? ['money' => 0, 'bankmoney' => 0];
    $free = firm_owed_total($f['id']) > 0 ? 0 : max(0, $f['till'] - firm_reserve($f['id']) - MCC_GROUP_FLOAT);
    [$till, $left] = [min($free, $cost), $cost - min($free, $cost)];
    $pocket = min($left, max(0, (int)$has['money']));
    $bank = $left - $pocket;
    if ($bank > max(0, (int)$has['bankmoney'])) {
        return 'That is ' . money_formatter($cost) . '. You have ' . money_formatter($free + max(0, (int)$has['money']) + max(0, (int)$has['bankmoney'])) . ' to spend: the till, your pocket and your bank together.';
    }
    if (!wallet_take($owner, 'money', $pocket) || !wallet_take($owner, 'bankmoney', $bank)) {
        return 'The money moved while you were looking. Try again.';
    }
    $f['till'] -= $till;
    $left > 0 && firm_book($f['id'], ['put' => $left]);
    firm_book($f['id'], [$line => $cost]);
    $f['st']['group']['kit'] = min((int)($f['st']['group']['kit'] ?? 0), $f['till']);
    return null;
}

/** What there is to spend: the till, the pocket and the bank. */
function group_means(array $f): int
{
    global $db;
    $u = $db->row('SELECT `money`, `bankmoney` FROM `users` WHERE `userid` = ?', [(int)$f['owner']]) ?? ['money' => 0, 'bankmoney' => 0];
    return (firm_owed_total($f['id']) > 0 ? 0 : max(0, $f['till'] - firm_reserve($f['id']) - MCC_GROUP_FLOAT)) + max(0, (int)$u['money']) + max(0, (int)$u['bankmoney']);
}

/** Something is there now: count it. */
function group_built(array &$g, string $what, int $cost): void
{
    $what === 'rig' ? $g['n']++ : $g['up'][$what] = (int)($g['up'][$what] ?? 0) + 1;
    $g['cost'] += $cost;
    $g['xp'] += (int)round($cost / MCC_GROUP_POINT);
}

/** What the board would build next: whatever is cheapest for what it brings. ['what', 'cost'] or null when it is all there. */
function group_next(array $g): ?array
{
    $all = ($p = group_rig_price((int)$g['n'])) !== null ? ['rig' => $p / 2] : [];       // a platform is worth more than a level of anything
    foreach ((int)$g['n'] > 0 ? array_keys(MCC_GROUP_UPS) : [] as $key) {
        if (($c = group_up_price($g, $key)) !== null) {
            $all[$key] = $c / (MCC_GROUP_UPS[$key][3] === 'made' ? MCC_GROUP_UPS[$key][2] / 5 : 0.8) * (4 / max(1, (int)$g['n']) + 0.6);
        }
    }
    if (!$all) {
        return null;
    }
    asort($all);
    $what = (string)array_key_first($all);
    return ['what' => $what, 'cost' => $what === 'rig' ? (int)$p : (int)group_up_price($g, $what)];
}

function group_found(array &$f): array|string
{
    if ($f['kind'] !== 'rig' || group_of($f) !== null) {
        return $f['kind'] !== 'rig' ? 'Only an oil rig can grow like that.' : 'It is one already.';
    }
    $f['st']['group'] = group_new();
    if (($no = group_pay($f, MCC_GROUP_PRICE)) !== null) {
        return $no;
    }
    $f['st']['group']['cost'] = MCC_GROUP_PRICE;
    $f['st']['group']['xp'] = 2;
    firm_note($f['id'], ['The papers are signed: this is a group now.']);
    return [];
}

/** So many platforms, or as many as the money goes round for. */
function group_rigs(array &$f, int $many): array|string
{
    $g = $f['st']['group'];
    [$cost, $n, $why] = [0, 0, 'There is no more sea to be had: ' . MCC_GROUP_MOST . ' platforms is all of it.'];
    for ($means = group_means($f); $n < max(1, $many) && ($p = group_rig_price((int)$g['n'])) !== null; $n++) {
        if ($cost + $p > $means) {
            $why = 'A platform costs ' . money_formatter($p) . '. The till, your pocket and your bank have ' . money_formatter($means) . ' between them.';
            break;
        }
        $cost += $p;
        group_built($g, 'rig', $p);
    }
    if ($n === 0) {
        return $why;
    }
    if (($no = group_pay($f, $cost)) !== null) {
        return $no;
    }
    $f['st']['group'] = ['kit' => $f['st']['group']['kit']] + $g;
    $came = group_recruit($f);
    firm_note($f['id'], [($n === 1 ? 'A new platform is' : "{$n} new platforms are") . ' in the water.']);
    return ['n' => $n, 'cost' => $cost, 'came' => $came];
}

/** So many levels of one upgrade. */
function group_up(array &$f, string $key, int $many): array|string
{
    $g = $f['st']['group'];
    if (!isset(MCC_GROUP_UPS[$key])) {
        return 'Nobody knows how to build that.';
    }
    for ($cost = $n = 0; $n < max(1, $many) && ($p = group_up_price($g, $key)) !== null; $n++) {
        $cost += $p;
        group_built($g, $key, $p);
    }
    if ($n === 0) {
        return 'That is as good as it gets.';
    }
    if (($no = group_pay($f, $cost)) !== null) {
        return $no;
    }
    $f['st']['group'] = ['kit' => $f['st']['group']['kit']] + $g;
    $key === 'quarters' && group_recruit($f);
    firm_note($f['id'], [MCC_GROUP_UPS[$key][0] . ': level ' . $g['up'][$key] . '.']);
    return ['name' => MCC_GROUP_UPS[$key][0], 'at' => $g['up'][$key], 'cost' => $cost];
}

/** Everything that is left, as far as the money goes. */
function group_all(array &$f): array|string
{
    $g = $f['st']['group'];
    $means = group_means($f);
    $cost = $n = 0;
    while (($next = group_next($g)) !== null && $cost + $next['cost'] <= $means) {
        $cost += $next['cost'];
        group_built($g, $next['what'], $next['cost']);
        $n++;
    }
    if ($n === 0) {
        return $next === null ? 'It is all built.' : 'The next thing costs ' . money_formatter($next['cost']) . ', and you have ' . money_formatter($means) . '.';
    }
    if (($no = group_pay($f, $cost)) !== null) {
        return $no;
    }
    $f['st']['group'] = ['kit' => $f['st']['group']['kit']] + $g;
    $came = group_recruit($f);
    firm_note($f['id'], ["{$n} things built in a day."]);
    return ['n' => $n, 'cost' => $cost, 'came' => $came, 'left' => group_left($g)];
}

/** Hire one of today's people for a seat. $fee is what the page said. */
function group_hire(array &$f, string $seat, int $who, int $fee): array|string
{
    $g = $f['st']['group'];
    if (!isset(MCC_GROUP_SEATS[$seat])) {
        return 'There is no such chair.';
    }
    $p = array_values(array_filter(group_people($g, $seat), fn (array $x): bool => $x['id'] === $who))[0] ?? null;
    if ($p === null || $p['fee'] !== $fee) {
        return 'They have taken something else. Look again: there are others.';
    }
    if (($no = group_pay($f, $p['fee'], 'running')) !== null) {
        return $no;
    }
    group_seat_fill($f, $seat, $p);
    return $p;
}

/** Fill every empty chair with the best there is today. */
function group_board(array &$f): array|string
{
    $took = [];
    $sum = 0;
    foreach (array_keys(MCC_GROUP_SEATS) as $seat) {
        if ((int)($f['st']['group']['seats'][$seat]['id'] ?? 0) > 0 || ($p = group_people($f['st']['group'], $seat, 1)[0] ?? null) === null) {
            continue;
        }
        if (($no = group_pay($f, $p['fee'], 'running')) !== null) {
            if (!$took) {
                return $no;
            }
            break;
        }
        group_seat_fill($f, $seat, $p);
        $took[] = resident_plain($p['name']);
        $sum += $p['fee'];
    }
    return $took ? ['names' => $took, 'cost' => $sum] : 'There is no empty chair, or nobody to put in it.';
}

function group_fire(array &$f, string $seat): array|string
{
    global $db;
    $s = $f['st']['group']['seats'][$seat] ?? null;
    if ($s === null || (int)$s['id'] < 1) {
        return 'Nobody sits there.';
    }
    $db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` = ? AND `firm` = ?', [(int)$s['id'], $f['id']]);
    unset($f['st']['group']['seats'][$seat]);                            // an owner who shows somebody out wants to choose: nobody is found for them
    firm_note($f['id'], ["{$s['name']} was shown out."]);
    return ['name' => $s['name']];
}

/** One posted form: business.php sends everything that begins with g- here. */
function group_do(int $id, int $userid, string $do, array $post): string
{
    $n = max(0, in_int('n', 0, $post));
    $x = max(0, in_int('x', 0, $post));
    $key = in_str('k', 12, '', $post);
    $go = fn (callable $work): array|string => firm_change($id, $userid, 'build', in_int('v', 0, $post), fn (array &$f): array|string => $do !== 'g-found' && group_of($f) === null ? 'There is no group yet.' : $work($f));
    $done = fn (string $title, string $html = '', string $tone = 'win'): string => play_outcome($tone, $title, $html, []);
    $came = fn (array $r): string => $r['came'] > 0 ? ' ' . number_format($r['came']) . ($r['came'] === 1 ? ' resident has' : ' residents have') . ' a job because of it.' : '';
    [$r, $say] = match ($do) {
        'g-found' => [$go(fn (&$f) => group_found($f)), fn ($r) => $done('This is a group now', 'Hire a board, buy a platform or two, and let them get on with it.', 'jackpot')],
        'g-rigs' => [$go(fn (&$f) => group_rigs($f, $n)), fn ($r) => $done($r['n'] === 1 ? 'A new platform' : "{$r['n']} new platforms", money_formatter($r['cost']) . ' paid.' . $came($r), 'jackpot')],
        'g-up' => [$go(fn (&$f) => group_up($f, $key, $n)), fn ($r) => $done("{$r['name']}, level {$r['at']}", money_formatter($r['cost']) . ' paid. It counts from tonight.')],
        'g-all' => [$go(fn (&$f) => group_all($f)), fn ($r) => $done($r['left'] === 0 ? 'All of it' : "{$r['n']} things built", money_formatter($r['cost']) . ' paid.' . ($r['left'] > 0 ? ' What is left costs ' . money_formatter($r['left']) . '.' : ' There is nothing left to add.') . $came($r), 'jackpot')],
        'g-hire' => [$go(fn (&$f) => group_hire($f, $key, $n, $x)), fn ($r) => $done(e(resident_plain($r['name'])) . ' starts now', money_formatter($r['fee']) . ' down, and ' . money_formatter($r['wage']) . ' a day.')],
        'g-board' => [$go(fn (&$f) => group_board($f)), fn ($r) => $done('You have a board', e(implode(', ', $r['names'])) . '. ' . money_formatter($r['cost']) . ' down for all of them.', 'jackpot')],
        'g-fire' => [$go(fn (&$f) => group_fire($f, $key)), fn ($r) => $done('Gone', e($r['name']) . ' took the plant from the desk. Nobody will be found for that chair until you say so.', 'info')],
        'g-split' => [$go(function (array &$f) use ($n): array|string {
            if (!in_array($n, MCC_GROUP_SPLIT, true)) {
                return 'Choose one of those.';
            }
            $f['st']['group']['split'] = $n;
            return [];
        }), fn ($r) => $done('Understood', $n === 100 ? 'All of the profit goes to your bank, every night.' : ($n === 0 ? 'All of it goes into growing.' : "{$n}% goes to your bank every night, and the board grows the company with the rest."))],
        default => ['Nobody here knows how to do that.', null],
    };
    if (is_string($r)) {
        return play_outcome('info', 'No', $r);
    }
    group_look($id);
    return $say($r);
}

/* ---- a day of it, and the hours between ---- */

/**
 * The group's part of a day that has just been worked out and is not written down yet: what it made goes into $r with the rest of the company's day, the crews and the board are paid, and the owner has their part.
 * In the transaction that closes the day, with the company locked, after firm_day(). $env: the day itself.
 */
function group_day(array &$f, array &$r, array $env, int $day): void
{
    global $db;
    $g = &$f['st']['group'];
    group_board_mend($f);
    $seats = array_filter(array_map(fn (array $s): int => (int)$s['id'], $g['seats']));
    $rows = array_column($db->all('SELECT `h`.`userid`, `h`.`wage` FROM `v4_resident_hands` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` AND `u`.`hospital` = 0 AND `u`.`jail` = 0 WHERE `h`.`firm` = ? ORDER BY `h`.`userid`', [$f['id']]), 'wage', 'userid');
    $crew = array_diff_key($rows, array_flip($seats));
    $need = group_crew($g);
    $own = min($need, count($crew));
    $bad = firm_chance(MCC_GROUP_BAD * (1 - group_seat($g, 'safety') * MCC_GROUP_SEATS['safety'][3] / 100)) ? random_int(10, 35) : 0;
    $s = group_sum($g, $own, $need - $own, (float)($env['price']['oil'] ?? MCC_FIRM_GOODS['oil']['base']) / MCC_FIRM_GOODS['oil']['base'], $env['sky'] === 'storm', $bad);
    foreach (['sales', 'hands', 'running', 'fees', 'upkeep', 'losses'] as $line) {
        $r[$line] += $s[$line];
    }
    // the bills are paid out of the day itself; the rest of them, on a day that made too little, as far as the till goes
    $f['till'] = max(0, $f['till'] + $s['net']);
    $each = $own > 0 ? (int)(($s['hands'] - array_sum(array_map(fn (array $x): int => (int)$x['id'] > 0 ? (int)$x['wage'] : 0, $g['seats']))) / ($own + ($need - $own) * MCC_GROUP_AGENCY[0])) : 0;
    $pay = array_fill_keys(array_slice(array_keys($crew), 0, $own), $each);
    foreach ($g['seats'] as $x) {
        (int)$x['id'] > 0 && $pay[(int)$x['id']] = (int)$x['wage'];
    }
    resident_purses($pay, econ_living((int)$f['city']));
    $was = group_stars($g);
    $g['xp'] += max(0, (int)round($s['net'] / MCC_GROUP_POINT * (1 + 0.1 * (int)($g['up']['lab'] ?? 0))));
    $g['life'] += $s['net'];
    if ($bad > 0 && $s['losses'] > 0) {
        $r['notes'][] = ['A pump room burned out on one of the platforms.', 'A tanker hit a leg in the dark.', 'A pipe burst, and the gulls complained.'][$day % 3] . ' It cost $' . number_format($s['losses']) . '.';
    }
    if (group_stars($g) > $was) {
        $r['notes'][] = 'A new star over the door: ' . group_stars($g) . ' of ' . count(MCC_GROUP_STARS) . '.';
        event_add((int)$f['owner'], e($f['name']) . ' is a ' . group_stars($g) . "-star company now. <a href='business.php?f={$f['id']}&amp;t=group'>See it</a>");
        wire_post('money', (int)$f['owner'], 'owns a ' . group_stars($g) . '-star company: ' . $f['name'], $f['city']);
    }
    // the owner's part, out of the whole company's day: never what somebody else is owed
    $net = firm_net($r);
    $free = $r['owed'] || (int)($f['st']['arrears'] ?? 0) > 0 || firm_owed_total($f['id']) > 0 ? 0 : max(0, $f['till'] - firm_reserve($f['id']) - MCC_COLLECT_LEAVES * firm_gross($f));
    $part = (int)$g['split'] === 100 || group_next($g) === null ? 100 : (int)$g['split'];
    $out = min(max(0, (int)($net * $part / 100)), $free);
    if ($out > 0) {
        $bank = (int)$db->value('SELECT `bankmoney` FROM `users` WHERE `userid` = ?', [(int)$f['owner']], -1) >= 0;
        if (wallet_give((int)$f['owner'], $bank ? 'bankmoney' : 'money', $out)) {
            $f['till'] -= $out;
            firm_book($f['id'], ['drawn' => $out], $day);
        } else {
            $out = 0;
        }
    }
    $g['kit'] = min($free - $out, (int)$g['kit'] + max(0, $net - $out));
    $grew = [];
    while ($part < 100 && group_led($f) && count($grew) < 5 && ($next = group_next($g)) !== null && $next['cost'] <= $g['kit']) {
        $f['till'] -= $next['cost'];
        $g['kit'] -= $next['cost'];
        firm_book($f['id'], ['built' => $next['cost']], $day);
        group_built($g, $next['what'], $next['cost']);
        $grew[] = $next['what'] === 'rig' ? 'a new platform' : strtolower(MCC_GROUP_UPS[$next['what']][0]);
    }
    if ($grew) {
        $r['notes'][] = 'The board built ' . implode(', ', $grew) . '.';
    }
    group_recruit($f);
    $g['last'] = ['day' => $day, 'net' => $s['net'], 'sales' => $s['sales'], 'paid' => $out, 'bank' => $bank ?? true, 'own' => $own, 'agency' => $need - $own, 'bad' => $s['losses'], 'grew' => $grew];
    if ($out > 0) {
        event_add((int)$f['owner'], (group_led($f) ? e($g['seats']['ceo']['name']) . ', your chief executive: ' : '') . e($f['name']) . ' made ' . money_formatter($net) . ' on ' . firm_date($day, 'l') . '. ' . money_formatter($out) . ' is in your ' . ($bank ? 'bank' : 'pocket') . ". <a href='business.php?f={$f['id']}&amp;t=group'>The figures</a>");
    }
}

/** The chief executive looks round one company, if it is time. Everything an owner of the old rig would have had to press. */
function group_look(int $id): bool
{
    global $db;
    $f = firm_get($id);
    if ($f === null || $f['state'] !== 'open' || !group_led($f) || (int)$f['st']['group']['look'] + MCC_GROUP_LOOK > time()) {
        return false;
    }
    $sky = firm_sky_now(firm_world()[firm_today()]['sky'], $f['city']);
    array_filter($f['st']['units'], fn (array $w): bool => $w['s'] === 'empty') && rig_chart($id);          // new plots are drawn up under a lock of their own, before the company is locked
    return $db->attempt(function () use ($id, $sky): bool {
        $f = firm_get($id, true);
        if ($f === null || $f['state'] !== 'open' || !group_led($f) || (int)$f['st']['group']['look'] + MCC_GROUP_LOOK > time()) {
            return false;
        }
        $f['st']['group']['look'] = time();
        group_mind($f, $sky);
        firm_save($f);
        return true;
    });
}

/** What they do about it. Never more than the till can stand: a tenth of an ordinary day stays in it. */
function group_mind(array &$f, string $sky): void
{
    global $db;
    $now = time();
    $id = $f['id'];
    $was = $f['till'];
    [$notes, $wire] = rig_due_all($f, $now, $sky, firm_crew($f, firm_staff($id, 'rig')));
    if ($notes) {
        firm_book($id, $f['till'] < $was ? ['running' => $was - $f['till']] : ['other' => $f['till'] - $was]);
        firm_note($id, $notes);
        rig_tell($f, $wire);
    }
    $spare = fn (): int => $f['till'] - firm_reserve($id) - intdiv(firm_gross($f), 10);
    foreach (array_keys($f['st']['units']) as $i) {
        $w = $f['st']['units'][$i];
        if ($w['s'] === 'kick') {
            rig_do($f, 'kick', $i, 'shut', 0);
        } elseif ($w['s'] === 'blown' && $spare() >= (int)$w['cost']) {
            rig_do($f, 'clear', $i, '', 0);
        } elseif ($w['s'] === 'dry' || ($w['s'] === 'flow' && $w['left'] < 100000)) {
            rig_do($f, 'plug', $i, '', 0);
        }
        if ($f['st']['units'][$i]['s'] === 'empty' && ($plot = group_plot($f, $spare)) > 0) {
            rig_do($f, 'spud', $i, '', $plot);
        }
        if ($f['st']['units'][$i]['s'] === 'drill' && (int)$f['st']['units'][$i]['ready'] === 0 && $spare() >= MCC_RIG_STAGE) {
            rig_do($f, 'drill', $i, 'steady', 1);
        }
    }
    if ($f['cond'] < 700 && firm_mend_price($f) <= $spare()) {
        firm_mend($f);
    }
    $ev = $f['st']['event'] ?? null;
    if ($ev !== null) {
        foreach (array_keys(MCC_FIRM_EVENTS[$ev['key']]['picks'] ?? []) as $n) {          // the first is the straight answer, and the dearest
            if (firm_event_most(MCC_FIRM_EVENTS[$ev['key']]['picks'][$n][1], firm_gross($f)) <= max(0, $spare())) {
                firm_answer($f, $ev['key'], $n);
                break;
            }
        }
    }
}

/** A plot to drill: one that is leased already, or the best on the chart after two readings of each of the three that sound best. 0 for none today. */
function group_plot(array &$f, callable $spare): int
{
    global $db;
    $id = $f['id'];
    $own = (int)$db->value("SELECT `id` FROM `v4_firm_plots` WHERE `state` = 'leased' AND `firm` = ? ORDER BY `id` LIMIT 1", [$id], 0);
    if ($own > 0) {
        return $own;
    }
    [$best, $worth] = [0, 150000];
    foreach ($db->all("SELECT `id`, `word` FROM `v4_firm_plots` WHERE `state` = 'open' AND `opens` = 0 ORDER BY `word` = 'good' DESC, `word` = 'fair' DESC, `id` LIMIT 3") as $p) {
        $price = (int)round(MCC_RIG_ASK[$p['word']] * MCC_RIG_NOW);
        $read = fn (): array => array_map('intval', $db->row('SELECT `reads`, `total` FROM `v4_firm_surveys` WHERE `firm` = ? AND `plot` = ?', [$id, (int)$p['id']]) ?? ['reads' => 0, 'total' => 0]);
        for ($r = $read(); $r['reads'] < 2 && $spare() >= MCC_RIG_SURVEY + $price && is_array(rig_survey($f, (int)$p['id'])); $r = $read()) {
        }
        $mean = $r['reads'] > 0 ? intdiv($r['total'], $r['reads']) : 0;
        if ($mean > $worth && $spare() >= $price) {
            [$best, $worth] = [(int)$p['id'], $mean];
        }
    }
    return $best > 0 && is_array(rig_lease($f, $best)) ? $best : 0;
}

/** From firm_sweep(): one company whose chief executive is due for a look round. One small query, by an index, and there is one rig a player at most. */
function group_sweep(): void
{
    global $db;
    foreach ($db->all("SELECT `id`, `st` FROM `v4_firms` WHERE `kind` = 'rig' AND `state` = 'open' AND `npc` = 0 AND `st` LIKE '%\"group\":%' ORDER BY `id` LIMIT 40") as $f) {
        $g = json_decode((string)$f['st'], true)['group'] ?? [];
        if ((int)($g['seats']['ceo']['id'] ?? 0) > 0 && (int)$g['look'] + MCC_GROUP_LOOK <= time()) {
            group_look((int)$f['id']);
            return;
        }
    }
}
