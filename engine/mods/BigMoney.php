<?php
declare(strict_types=1);

/**
 * LMCodes: big money and big crime among the residents. Their gangs, their companies and the Hall pull at each other, and follow.php draws who pays whom.
 *
 *   a gang of theirs calls on a company of theirs, and from then on the company pays it a few percent of a day, every day (v4_big_covers)
 *   a gang means to rob a till, or another gang's vault. It is known the day before (BigMoneyJobs.php), and a player may take a side in it (BigMoneySide.php)
 *   a company that hears of it in time may pay that gang to stay away, which the gang it pays already takes badly
 *   the Hall gives out work: under a friendly policy to a company with the right friends, at a price; under a hard one straight, with the police round now and then (BigMoneyHall.php)
 *   and all of that makes trade in the city good or bad, for reasons that are listed (BigMoneyCity.php). Bad trade makes robberies, robberies make bad trade.
 *
 * A gang that has lost face has a war over it with the gang that did it, and with no other (v4_big_grudges): players' gangs see no more of residents' wars for any of this.
 *
 * WHO CAN LOSE BY IT. Only residents. Every company here has `npc` = 1 and is asked again under its lock. Every gang is in v4_resident_gangs. A company keeps
 * big_floor() in its till, so the wages of the players who work there are never part of it. A gang of theirs that has players in it keeps everything they
 * have put into the vault (big_spare()). No turf is given, no tender is touched, and nothing is taken from a city fund.
 *
 * WHO CAN GAIN BY IT. A player is paid for the right side of one robbery a day, out of resident_room(), which already bounds all that residents pay
 * one player in a day: three times over, as profit is. A price on a robber's head is an ordinary one of the residents' (resident_price_pays()).
 *
 * MONEY. What a company pays a gang moves from a till to a vault and is not new. One thing makes money: the Hall's price for a contract, which is under two days of
 * the company's own takings, once in MCC_BIG_WORK_REST for a city. A vault of theirs holds MCC_BIG_VAULT of it at most, and is trimmed each week besides. What a gang gets over that, and all of it while the
 * gang is behind with its rent, goes to its kitty (ResidentRise.php), which no player can reach: so a gang with a good round keeps its rooms, and one that has lost it may not.
 *
 * GANGS AND COMPANIES COME AND GO. One gang that goes in with another takes its round, its grudges and its plans across (big_gang_into()); people who walk out take a third of the round (big_gang_split()). When a gang
 * is broken, gives up or is left to players, all of it ends there and then (big_gang_gone()). A company that closes is forgotten when its envelope next comes up. One that is sold pays as before, and pays nothing while it is under notice:
 * the envelope goes with the premises. Nobody robs a company that pays them (big_own_plans()).
 *
 * It is one house step of the residents (big_step), a thing or a few small ones at a time, each a transaction of its own. Locks: a row of ours, companies by number, people by number, gangs by number.
 */
const MCC_BIG_EVERY = 45;                  // seconds between two steps
const MCC_BIG_MS = 25.0;                   // small things are done one after another for this long, and no longer
const MCC_BIG_MANY = 8;                    // ...or this many of them
const MCC_BIG_NEW = [300, 7200];           // seconds from one new piece of business to the next: the second shared among the cities with companies in them, or among so many dozen companies if that is more, and never under the first
const MCC_BIG_RATE = [4, 10];              // percent of an ordinary day's takings that a company pays: from, to
const MCC_BIG_ROUNDS = [6, 10, 20];        // companies on one gang's round: so many, and one more for each so many members, up to this
const MCC_BIG_TOWN = 8;                    // companies in an ordinary city. In one with more than that there is more going on, and each thing that happens is less to the city as a whole
const MCC_BIG_MISS = 4;                    // days without paying before the gang gives it up
const MCC_BIG_FREE = 30;                   // in a hundred companies that stop paying when the police go round
const MCC_BIG_FEAR = 30;                   // how frightened a company is that pays on time
const MCC_BIG_VAULT = 100000;              // the most a vault of theirs holds besides what players put in, with anything from here in it
const MCC_BIG_KEEP = 21;                   // days a line is kept
const MCC_BIG_LEAST = 50;                  // respect under which none of this takes any more from a gang: under 40 it folds

/** Money and fear between powers. $a and $b: ['hall', 0, name], ['gang', id, name] or ['firm', id, name]. $fear, 0 to 100, goes from $a to $b when no money moves, and from $b to $a when some does: whoever is paid is whoever is feared. In the caller's transaction. */
function big_flow(int $city, string $kind, array $a, array $b, int $money, int $fear, string $text): void
{
    global $db;
    $n = $db->insert('v4_big_flows', ['at' => time(), 'city' => $city, 'kind' => $kind, 'a' => $a[0], 'a_id' => $a[1], 'a_name' => substr($a[2], 0, 80), 'b' => $b[0], 'b_id' => $b[1], 'b_name' => substr($b[2], 0, 80),
        'money' => max(0, $money), 'fear' => max(0, min(100, $fear)), 'text' => substr($text, 0, 220)]);
    if ($n % 100 === 0) {
        $db->exec('DELETE FROM `v4_big_flows` WHERE `at` < ? LIMIT 2000', [time() - MCC_BIG_KEEP * 86400]);
    }
}

/** What the city's powers page (engine/mods/ResidentSway.php) is told, where there is one. */
function big_note(string $field, string $kind, string $line, array $more = []): void
{
    if (function_exists('power_note')) {
        power_note($field, $kind, $line, $more);
    }
}

function big_clout(int $id, int $n): void
{
    if (function_exists('sway_give')) {
        sway_give($id, $n);
    }
}

/** Whether the owner has shut this part from the switchboard. */
function big_shut(): bool
{
    return isset(city_shut()['bigmoney']);
}

/** What a company of theirs keeps whatever happens: four days of everybody's wages, the wages still owed, two days of rent and half a day's takings. */
function big_floor(array $f): int
{
    $gross = firm_gross($f);
    return 4 * firm_reserve($f['id']) + firm_owed_total($f['id']) + (int)($gross * (0.5 + 2 * MCC_FIRMS[$f['kind']]['fees'])) + (int)($f['st']['arrears'] ?? 0);
}

/** A company of theirs, locked, that is open and not closing down; or null. */
function big_firm(int $id): ?array
{
    $f = firm_get($id, true);
    return $f !== null && $f['npc'] === 1 && $f['state'] === 'open' && empty($f['st']['down']) ? $f : null;
}

/** The gangs of theirs among these, locked in order: id => row, with its `city`, and how many days it is behind with its rent (`broke`). */
function big_gangs(int ...$ids): array
{
    return $ids ? gang_lock('SELECT `g`.*, `x`.`city`, `x`.`broke`, `x`.`members` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` IN (%s) ORDER BY `g`.`gangID` FOR UPDATE', 'gangID', $ids) : [];
}

/** What there is in the vault of a gang of theirs over what players have put in: counted as resident_gang_vault_trim() does, without spending any of it. $g: its row. */
function big_spare(array $g): int
{
    global $db;
    $id = (int)$g['gangID'];
    // what is there now, and not what was there when the transaction began: money put in while this waited for the gang is in the row, and has to be in the sum
    $rolled = (string)$db->value('SELECT `rolled` FROM `v4_gang_house` WHERE `gang` = ? LOCK IN SHARE MODE', [$id], '');
    $put = [...$db->all("SELECT `userid`, `amount` FROM `v4_gang_tally` WHERE `gang` = ? AND `stat` = 'vault' LOCK IN SHARE MODE", [$id]),
        ...$db->all("SELECT `userid`, `amount` FROM `v4_gang_deeds` WHERE `gang` = ? AND `stat` = 'vault' AND `week` > ? LOCK IN SHARE MODE", [$id, $rolled])];
    $who = array_values(array_unique(array_map('intval', array_column($put, 'userid'))));
    $theirs = $who ? array_flip(array_column($db->all('SELECT `userid` FROM `users` WHERE `user_level` = 0 AND `userid` IN (' . implode(', ', $who) . ')'), 'userid')) : [];
    $players = 0;
    foreach ($put as $p) {
        $players += isset($theirs[$p['userid']]) ? 0 : (int)$p['amount'];
    }
    return max(0, (int)$g['gangMONEY'] - max(0, $players));
}

/** Money for a gang of theirs: into the vault, as much as it may hold, and the rest to the kitty. The rent comes first. $g: its row, locked, as big_gangs() reads it. */
function big_vault_in(array $g, int $money, string $why): void
{
    global $db;
    $in = (int)($g['broke'] ?? 0) > 0 ? 0 : max(0, min($money, MCC_BIG_VAULT - big_spare($g)));
    if ($in > 0) {
        vault_why($why);
        vault_give((int)$g['gangID'], $in);
    }
    if ($money > $in) {
        $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + ? WHERE `gang` = ?', [$money - $in, (int)$g['gangID']]);
    }
}

/** More or less respect for a gang of theirs. It never brings one down. */
function big_respect(int $gang, int $by): void
{
    global $db;
    $by >= 0 ? $db->exec('UPDATE `gangs` SET `gangRESPECT` = `gangRESPECT` + ? WHERE `gangID` = ?', [$by, $gang])
        : $db->exec('UPDATE `gangs` SET `gangRESPECT` = GREATEST(LEAST(`gangRESPECT`, ?), CAST(`gangRESPECT` AS SIGNED) - ?) WHERE `gangID` = ?', [MCC_BIG_LEAST, -$by, $gang]);
}

/** How a name is written here: without the mark, which the page has once for all of them. */
function big_name(?string $stored): string
{
    return resident_plain(gang_plain($stored));
}

/** Do one thing in a transaction of its own. A row somebody holds, or something that goes wrong, undoes that one thing, and $later puts it off. */
function big_try(callable $do, callable $later): bool
{
    global $db;
    try {
        $db->transaction($do);
        return true;
    } catch (Throwable $e) {
        $held = str_starts_with($e->getMessage(), '1205') || str_starts_with($e->getMessage(), '1213');
        if (!$held) {
            error_log('Residents: big money: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
        }
        $later(time() + ($held ? 90 : 3600));
        return false;
    }
}

/** The step: whatever is due, in this order, and something new when it is time for it. $m: the residents' marks; ours are under 'big'. */
function big_step(array &$m): void
{
    global $db;
    if (big_shut()) {
        return;
    }
    $began = hrtime(true);
    $now = time();
    $time = fn (): bool => (hrtime(true) - $began) / 1e6 < MCC_BIG_MS;
    $id = (int)$db->value("SELECT `id` FROM `v4_big_jobs` WHERE `state` = 'plan' AND `due` <= ? ORDER BY `due` LIMIT 1", [$now], 0);
    if ($id > 0) {
        big_try(fn () => big_job_end($id), fn (int $at) => $db->exec("UPDATE `v4_big_jobs` SET `due` = ? WHERE `id` = ? AND `state` = 'plan'", [$at, $id]));
        return;
    }
    $id = (int)$db->value("SELECT `id` FROM `v4_big_contracts` WHERE `state` = 'open' AND `due` <= ? ORDER BY `due` LIMIT 1", [$now], 0);
    if ($id > 0) {
        big_try(fn () => big_contract_end($id), fn (int $at) => $db->exec("UPDATE `v4_big_contracts` SET `due` = ? WHERE `id` = ? AND `state` = 'open'", [$at, $id]));
        return;
    }
    // every other step looks at trade first, and whatever is waiting besides, none of these can keep the others from their turn
    $m['big_turn'] = 1 - (int)($m['big_turn'] ?? 0);
    if ($m['big_turn'] === 1 && (big_pulse_step() || big_feed_step() || big_grudge_step())) {
        return;
    }
    // the small things: players who have something to hear, then the companies' days
    foreach ($db->all("SELECT `userid`, `day` FROM `v4_big_sides` WHERE `state` = 'owed' AND `next` <= ? ORDER BY `next` LIMIT " . MCC_BIG_MANY, [$now]) as $i => $s) {
        if ($i === 0 || (hrtime(true) - $began) / 1e6 < MCC_BIG_MS / 2) {
            big_try(fn () => big_side_pay((int)$s['userid'], (string)$s['day']), fn (int $at) => $db->exec('UPDATE `v4_big_sides` SET `next` = ? WHERE `userid` = ? AND `day` = ?', [$at, $s['userid'], $s['day']]));
        }
    }
    foreach ($db->all('SELECT `firm` FROM `v4_big_covers` WHERE `next` <= ? ORDER BY `next` LIMIT ' . MCC_BIG_MANY, [$now]) as $c) {
        if ($time()) {
            big_try(fn () => big_cover_day((int)$c['firm']), fn (int $at) => $db->exec('UPDATE `v4_big_covers` SET `next` = ? WHERE `firm` = ?', [$at, $c['firm']]));
        }
    }
    if (!$time()) {
        return;
    }
    if ((int)($m['big'] ?? 0) <= $now) {
        $cities = big_towns();
        $m['big'] = $now + max(MCC_BIG_NEW[0], intdiv(MCC_BIG_NEW[1], max(1, count($cities), intdiv(array_sum($cities), 12)))) + random_int(0, 120);
        if ($cities) {                                   // more often where there are more companies, though not in proportion: every city is to have something to look at
            $at = random_int(0, 999999) / 1000000 * array_sum($share = array_map(sqrt(...), $cities));
            foreach ($share as $city => $n) {
                $at -= $n;
                if ($at < 0) {
                    break;
                }
            }
            big_new((int)$city);
        }
    }
}
resident_house_step('big', MCC_BIG_EVERY, 'big_step');

/** How many companies of theirs are open in each city that has any: city => n. */
function big_towns(): array
{
    global $db;
    return array_map('intval', array_column($db->all("SELECT `city`, COUNT(*) AS `n` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` > 0 GROUP BY `city` ORDER BY `city`"), 'n', 'city'));
}

function big_cities(): array
{
    return array_keys(big_towns());
}

/** How many companies a gang of so many people can call on. */
function big_round(int $members): int
{
    [$least, $each, $most] = MCC_BIG_ROUNDS;
    return min($most, $least + intdiv($members, $each));
}

/** Something new in one city: tried in an order of its own each time, until one of them comes to something. Returns which, or ''. */
function big_new(int $city): string
{
    $ways = ['cover' => fn (): bool => big_cover_new($city), 'job' => fn (): bool => big_job_new($city), 'work' => fn (): bool => big_contract_new($city), 'crack' => fn (): bool => big_crackdown($city)];
    $keys = array_keys($ways);
    shuffle($keys);
    foreach ($keys as $k) {
        $did = false;
        big_try(function () use ($ways, $k, &$did): void {
            $did = $ways[$k]();
        }, fn () => null);
        if ($did) {
            return $k;
        }
    }
    return '';
}

/* ---- when a gang is not what it was ---- */

/** One gang of theirs goes in with another: its round, its grudges and what it had planned go too. In the transaction that does it, while both are there. */
function big_gang_into(int $gang, int $into): void
{
    global $db;
    $name = big_name($db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?', [$into]));
    $was = big_name($db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?', [$gang]));
    foreach ($db->all('SELECT `city`, COUNT(*) AS `n`, MIN(`firm`) AS `firm` FROM `v4_big_covers` WHERE `gang` = ? GROUP BY `city`', [$gang]) as $c) {
        $shop = big_name($db->value('SELECT `name` FROM `v4_firms` WHERE `id` = ?', [(int)$c['firm']]));
        $n = (int)$c['n'] - 1;
        big_flow((int)$c['city'], 'moved', ['gang', $into, $name], ['firm', (int)$c['firm'], $shop], 0, 30, $shop . ($n > 0 ? ' and ' . ($n === 1 ? 'another' : "{$n} more") . ' pay' : ' pays') . " {$name} now, who have taken in {$was}. The envelope is the same size.");
    }
    $db->exec('UPDATE `v4_big_covers` SET `gang` = ? WHERE `gang` = ?', [$into, $gang]);
    foreach ($db->all("SELECT `id` FROM `v4_big_jobs` WHERE `state` = 'plan' AND `kind` = 'vault' AND ((`gang` = ? AND `target` = ?) OR `target` = ?)", [$gang, $into, $gang]) as $j) {
        big_job_close($j, 'off', 0);                     // there is no such vault any more, or it is their own
    }
    $db->exec("UPDATE `v4_big_jobs` SET `gang` = ?, `gang_name` = ? WHERE `gang` = ? AND `state` = 'plan'", [$into, substr($name, 0, 80), $gang]);
    big_own_plans($into);
    // what companies paid is in the vault, and a vault closes with its gang: it goes across with the kitty
    $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + ? WHERE `gang` = ?', [resident_gang_vault_trim($gang)['took'][0], $into]);
    $db->exec('DELETE FROM `v4_big_grudges` WHERE (`gang` = ? AND `against` = ?) OR (`gang` = ? AND `against` = ?)', [$gang, $into, $into, $gang]);      // whatever was between the two is forgiven
    $db->exec('UPDATE IGNORE `v4_big_grudges` SET `gang` = ? WHERE `gang` = ?', [$into, $gang]);
    $db->exec('UPDATE `v4_big_grudges` SET `against` = ? WHERE `against` = ?', [$into, $gang]);
    $db->exec('DELETE FROM `v4_big_grudges` WHERE `gang` = ?', [$gang]);
}

/** A gang is no longer one of theirs: broken, given up, gone in with another, or left to players. What it had planned is off, and so is what was planned for its vault, and nobody pays it. In the transaction that does it. */
function big_gang_gone(int $gang): void
{
    global $db;
    foreach ($db->all("SELECT `id` FROM `v4_big_jobs` WHERE `state` = 'plan' AND (`gang` = ? OR (`kind` = 'vault' AND `target` = ?))", [$gang, $gang]) as $j) {
        big_job_close($j, 'off', 0);
    }
    $db->exec('DELETE FROM `v4_big_covers` WHERE `gang` = ?', [$gang]);
    $db->exec('DELETE FROM `v4_big_grudges` WHERE `gang` = ? OR `against` = ?', [$gang, $gang]);
}

/** Some of a gang have walked out and begun another: a third of the round goes with them, for they were the ones who called. In the transaction that does it. */
function big_gang_split(int $gang, int $new): void
{
    global $db;
    $all = $db->all('SELECT `firm`, `city` FROM `v4_big_covers` WHERE `gang` = ? ORDER BY `since` DESC, `firm`', [$gang]);
    $with = array_slice($all, 0, intdiv(count($all), 3));
    if (!$with) {
        return;
    }
    $db->exec('UPDATE `v4_big_covers` SET `gang` = ?, `fear` = LEAST(100, `fear` + 10) WHERE `firm` IN (' . implode(', ', array_map(fn (array $c): int => (int)$c['firm'], $with)) . ')', [$new]);
    [$name, $was] = [big_name($db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?', [$new])), big_name($db->value('SELECT `gangNAME` FROM `gangs` WHERE `gangID` = ?', [$gang]))];
    $shop = big_name($db->value('SELECT `name` FROM `v4_firms` WHERE `id` = ?', [(int)$with[0]['firm']]));
    big_flow((int)$with[0]['city'], 'moved', ['gang', $new, $name], ['firm', (int)$with[0]['firm'], $shop], 0, 45, "{$name} walked out of {$was} and took the address of {$shop} with them.");
}

/* ---- the envelope ---- */

/** The gang that would call on companies in this city: at home there, or else the one with the shortest round. 0 when all of them have enough to do. $not: one that is not to have it. */
function big_collector(int $city, int $not = 0): int
{
    global $db;
    $all = $db->all('SELECT `x`.`gang`, `x`.`city`, `x`.`members`, `g`.`gangRESPECT`, (SELECT COUNT(*) FROM `v4_big_covers` AS `c` WHERE `c`.`gang` = `x`.`gang`) AS `n` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`gang` <> ?', [$not]);
    $all = array_filter($all, fn (array $g): bool => (int)$g['n'] < big_round((int)$g['members']));
    usort($all, fn (array $a, array $b): int => [(int)$b['city'] === $city, (int)$a['n'], (int)$b['gangRESPECT']] <=> [(int)$a['city'] === $city, (int)$b['n'], (int)$a['gangRESPECT']]);
    return (int)($all[0]['gang'] ?? 0);
}

/** A gang calls on a company that pays nobody. In a transaction. */
function big_cover_new(int $city): bool
{
    global $db;
    $free = $db->all("SELECT `f`.`id` FROM `v4_firms` AS `f` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? AND NOT EXISTS (SELECT 1 FROM `v4_big_covers` AS `c` WHERE `c`.`firm` = `f`.`id`) ORDER BY `f`.`id`", [$city]);
    $gang = $free ? big_collector($city) : 0;
    if ($gang === 0 || (big_cracked($city) && !string_crack_spares($city, $gang))) {
        return false;
    }
    $f = big_firm((int)$free[random_int(0, count($free) - 1)]['id']);
    $g = big_gangs($gang)[$gang] ?? null;
    if ($f === null || $g === null) {
        return false;
    }
    big_cover_put($f, $g, random_int(MCC_BIG_RATE[0], MCC_BIG_RATE[0] + 3), MCC_BIG_FEAR);
    big_flow($city, 'call', ['gang', $gang, big_name($g['gangNAME'])], ['firm', $f['id'], big_name($f['name'])], 0, 40, big_name($g['gangNAME']) . ' called on ' . big_name($f['name']) . ' and admired the windows.');
    firm_note($f['id'], ['Two men admired the windows and said what a shame it would be.']);
    return true;
}

function big_cover_put(array $f, array $g, int $rate, int $fear): void
{
    global $db;
    $now = time();
    $db->run('INSERT INTO `v4_big_covers` (`firm`, `gang`, `city`, `rate`, `fear`, `since`, `next`) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `gang` = VALUES(`gang`), `rate` = VALUES(`rate`), `fear` = VALUES(`fear`), `missed` = 0, `paid` = 0, `since` = VALUES(`since`), `next` = VALUES(`next`)',
        [$f['id'], (int)$g['gangID'], $f['city'], max(MCC_BIG_RATE[0], min(MCC_BIG_RATE[1], $rate)), max(0, min(100, $fear)), $now, $now + random_int(3600, 43200)]);
    big_own_plans((int)$g['gangID']);
}

/** Nobody robs a company that pays them: what this gang had planned for one of its own is off. */
function big_own_plans(int $gang): void
{
    global $db;
    foreach ($db->all("SELECT `j`.`id` FROM `v4_big_jobs` AS `j` INNER JOIN `v4_big_covers` AS `c` ON `c`.`firm` = `j`.`target` AND `c`.`gang` = `j`.`gang` WHERE `j`.`state` = 'plan' AND `j`.`kind` = 'till' AND `j`.`gang` = ?", [$gang]) as $j) {
        big_job_close($j, 'off', 0);
    }
}

/** What a company pays today, by how trade stands in its city. */
function big_cover_sum(array $f, int $rate, string $trade): int
{
    return (int)(firm_gross($f) * $rate / 100 * (['boom' => 1.25, 'slump' => 0.8][$trade] ?? 1));
}

/** A company's day with the gang it pays. In a transaction. $dice: 1 to 100, whether it has had enough while the police are about; for tests. */
function big_cover_day(int $firm, ?int $dice = null): void
{
    global $db;
    $c = $db->row('SELECT * FROM `v4_big_covers` WHERE `firm` = ? FOR UPDATE', [$firm]);
    if ($c === null) {
        return;
    }
    $f = big_firm($firm);
    $g = big_gangs((int)$c['gang'])[(int)$c['gang']] ?? null;
    if ($f === null && $g !== null && ($under = firm_get($firm)) !== null && $under['npc'] === 1 && $under['state'] === 'open') {
        $db->exec('UPDATE `v4_big_covers` SET `next` = ? WHERE `firm` = ?', [time() + 86400, $firm]);       // under notice: whoever buys it has the windows, and the arrangement about them
        return;
    }
    if ($f === null || $g === null) {                    // one of the two is no more
        $db->exec('DELETE FROM `v4_big_covers` WHERE `firm` = ?', [$firm]);
        return;
    }
    [$gang, $city, $rate, $fear, $next] = [(int)$c['gang'], $f['city'], (int)$c['rate'], (int)$c['fear'], time() + 86400 + random_int(-3600, 3600)];
    [$them, $shop] = [big_name($g['gangNAME']), big_name($f['name'])];
    $pulse = big_pulse($city);
    // with the police in every doorway nobody comes for it, and some find that they can do without. Not when somebody sent for them, and the gang has a player in it
    if ($pulse['crack'] > time() && !string_crack_spares($city, $gang)) {
        if (($dice ?? random_int(1, 100)) <= MCC_BIG_FREE) {
            $db->exec('DELETE FROM `v4_big_covers` WHERE `firm` = ?', [$firm]);
            big_flow($city, 'drop', ['gang', $gang, $them], ['firm', $firm, $shop], 0, 5, "{$shop} pays nobody any more. {$them} would have a word about it, but there is a policeman in the doorway.");
            return;
        }
        $db->exec('UPDATE `v4_big_covers` SET `next` = ?, `fear` = GREATEST(0, CAST(`fear` AS SIGNED) - 10) WHERE `firm` = ?', [$next, $firm]);
        return;
    }
    $trade = (nation_slump($city) || econ_slump($city)) && string_players_in([$gang]) ? 'even' : $pulse['state'];       // a gang with a player in it gets what it would have had, whatever cities do to each other and whatever bread costs
    $sum = big_cover_sum($f, $rate, $trade);
    if ($f['till'] - big_floor($f) < $sum) {
        $missed = (int)$c['missed'] + 1;
        if ($missed >= MCC_BIG_MISS) {
            $db->exec('DELETE FROM `v4_big_covers` WHERE `firm` = ?', [$firm]);
            big_flow($city, 'drop', ['gang', $gang, $them], ['firm', $firm, $shop], 0, 20, "{$them} have given up on {$shop}: there is nothing in the till to frighten out of it.");
            return;
        }
        $db->exec('UPDATE `v4_big_covers` SET `next` = ?, `missed` = ?, `fear` = LEAST(100, `fear` + 15) WHERE `firm` = ?', [$next, $missed, $firm]);
        if ($missed === 2) {
            $f['cond'] = max(min($f['cond'], 300), $f['cond'] - 40);
            firm_note($firm, ['The front window went in during the night. Nobody on the street heard glass.']);
            firm_save($f);
        }
        big_flow($city, 'late', ['gang', $gang, $them], ['firm', $firm, $shop], 0, min(100, $fear + 15), $missed === 2 ? "{$shop} was late with the envelope again, and has lost a window." : "{$shop} was late with the envelope for {$them}.");
        return;
    }
    $f['till'] -= $sum;
    firm_book($firm, ['running' => $sum]);
    if ((int)$c['paid'] === 0) {
        firm_note($firm, ['The first envelope went out of the back door. It is ' . $rate . ' percent of an ordinary day, and there is no receipt.']);
    }
    firm_save($f);
    big_vault_in($g, $sum, 'cover');
    // dearer now and then, most of all in good times. In bad ones, and once it is dear, there is no sense in asking for more than there is
    $up = random_int(1, 10) === 1 ? ($trade === 'slump' || ($trade === 'even' && $rate > 6) ? -1 : 1) : 0;
    $up = max(MCC_BIG_RATE[0], min(MCC_BIG_RATE[1], $rate + $up)) - $rate;
    $db->exec('UPDATE `v4_big_covers` SET `next` = ?, `missed` = 0, `paid` = `paid` + ?, `rate` = `rate` + ?, `fear` = ? WHERE `firm` = ?', [$next, $sum, $up, (int)round(($fear + MCC_BIG_FEAR + 5 * max(0, $up)) / 2), $firm]);
    big_flow($city, 'cover', ['firm', $firm, $shop], ['gang', $gang, $them], $sum, $fear, "{$shop} paid {$them} " . money_formatter($sum) . ' to go on having windows.' . ($up > 0 ? ' From tomorrow it is dearer.' : ''));
}
