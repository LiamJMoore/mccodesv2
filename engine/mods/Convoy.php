<?php
declare(strict_types=1);

/**
 * LMCodes: the night roads. Gangs, and people with a van, buy a load in one town and drive it to another in the dark; others get wind
 * of it and wait by the road. It takes hours, nobody has to be there, and what was decided beforehand is what counts.
 *
 *   THE RUN     A yard (a gang's, or one's own) has lorries and drivers with names, tempers and a past. Somebody chooses the load, the
 *               way, who drives what, what is stones and what is goods, and what everybody is to do if it goes wrong. Things happen on
 *               the way, and whoever is aboard is asked; after MCC_CONVOY_ASK the standing orders answer.
 *   THE WAIT    Every run is on the board from the hour it is loaded, with what it carries and the town it leaves from. Up to three true
 *               things about it can be found out. Then a party picks a stretch, and is right or wrong. If right, there is a hold-up.
 *   ALWAYS      Six hauliers send a run every ninety minutes, and six characters wait by the roads, whether or not anybody plays.
 *
 * The map is ConvoyRoads.php, a hold-up is ConvoyFight.php, money and events are ConvoyRun.php; none of those touch the database. The
 * words are in engine/convoy/, the pieces of page in ConvoyView.php, the drawings in ConvoyArt.php.
 *
 * WHAT CANNOT BE DONE. Nobody can lose more than they put in. A robbery between two accounts leaves the two of them poorer
 * (ConvoyRun.php, proved by tools/dev/convoy_sim.php). People of one gang, of gangs with a treaty, or who share a device or an address
 * cannot be on opposite sides. A first run, and any run for two days after players have robbed you, is not on the board. Nobody can wait for
 * people much below their own level. One night on the road in MCC_CONVOY_REST, on either side of it.
 *
 * ORDER OF LOCKS: the run, then players by number, then lorries and drivers, then the gang.
 */
const MCC_CONVOY_EPOCH = 1767225600;                 // 1 January 2026
const MCC_CONVOY_SLOT = 5400;                        // a haulier's run every ninety minutes
const MCC_CONVOY_LEVEL = 5;
const MCC_CONVOY_REST = 72000;                       // twenty hours from one night to the next
const MCC_CONVOY_ENERGY = 15;                        // percent of the bar: a run
const MCC_CONVOY_BRAVE = 20;                         // a wait
const MCC_CONVOY_LOOK = 5;                           // percent of energy: watching a stretch
const MCC_CONVOY_TELL = 3;                           // percent of a haul: something said at Bette's
const MCC_CONVOY_SIGNS = 3;                          // things to find out about one run
const MCC_CONVOY_WAITS = [900 => 'In a quarter of an hour', 3600 => 'In an hour', 10800 => 'In three hours', 28800 => 'In eight hours'];
const MCC_CONVOY_ASK = 900;                          // seconds to answer something that happens
const MCC_CONVOY_FIRST = 240;                        // and for the first moment of a hold-up...
const MCC_CONVOY_THINK = 90;                         // ...and each one after it
const MCC_CONVOY_PICKUP = 300;                       // picking things up afterwards
const MCC_CONVOY_QUIET = 172800;                     // two days off the board after players have robbed you
const MCC_CONVOY_REACH = 2.5;                        // nobody waits for people whose level is this many times below their own
const MCC_CONVOY_YARD = ['gang' => [6, 7], 'own' => [3, 3]];          // lorries and drivers, at most
const MCC_CONVOY_GRUDGE = 864000;                    // ten days in which a haulier may send somebody after you
const MCC_CONVOY_AGAIN = 300;                        // seconds until a run whose books would not close is tried again
const MCC_CONVOY_SIGN = [                            // what can be found out: what to ask, and where
    'to' => ['Where it is going', 'said'], 'many' => ['How many lorries, and what sort', 'said'], 'stones' => ['Whether one of them is only for show', 'said'], 'man' => ['Whether anybody rides in the back', 'said'], 'told' => ['What the drivers have been told to do', 'said'],
];

function convoy_json(mixed $v): string
{
    return (string)json_encode($v, JSON_INVALID_UTF8_IGNORE | JSON_UNESCAPED_SLASHES);
}

/** Numbers that stay the same for a label but cannot be worked out by a player who has read this file. */
function convoy_random(string $label): Closure
{
    global $_CONFIG;
    return art_random((int)hexdec(substr(hash_hmac('sha256', 'convoy|' . $label, (string)($_CONFIG['code'] ?? '')), 0, 7)));
}

/** Which cities the six places on the map are: 1 to 6 => ['id', 'name']. The oldest six, whatever the game calls them. */
function convoy_towns(): array
{
    return once('convoy_towns', function (): array {
        global $db;
        $out = [];
        foreach ($db->all('SELECT `cityid`, `cityname` FROM `cities` ORDER BY `cityid` LIMIT ' . count(MCC_CONVOY_TOWNS)) as $i => $c) {
            $out[$i + 1] = ['id' => (int)$c['cityid'], 'name' => (string)$c['cityname']];
        }
        return $out;
    });
}

function convoy_town(int $n): string
{
    return convoy_towns()[$n]['name'] ?? 'nowhere';
}

/** Whether there are towns enough for roads between them. A game with fewer cities has no night roads. */
function convoy_any(): bool
{
    return count(convoy_towns()) === count(MCC_CONVOY_TOWNS);
}

function convoy_place(string $road): string
{
    return MCC_CONVOY_ROADS[$road]['name'];
}

// ---------------------------------------------------------------- the hauliers' runs, which are there without anybody writing them down

/** The number of the slot a moment is in. */
function convoy_slot(?int $now = null): int
{
    return max(1, intdiv(($now ?? time()) - MCC_CONVOY_EPOCH, MCC_CONVOY_SLOT));
}

/** One haulier's run, as a row of v4_convoy_runs would have it, with id 0. Always the same for the same number. */
function convoy_haulage(int $n): array
{
    static $kept = [];
    if (isset($kept[$n])) {
        return $kept[$n];
    }
    $r = convoy_random("run|{$n}");
    $r(0, 9);
    $who = array_keys(convoy_words()['hauliers'])[$r(0, 5)];
    $from = $r(1, 6);
    $to = ($from + $r(0, 4)) % 6 + 1;
    $goods = array_keys(convoy_words()['goods']);
    $leaves = MCC_CONVOY_EPOCH + $n * MCC_CONVOY_SLOT + $r(0, 50) * 60;
    return $kept[$n] = convoy_row(['id' => 0, 'slot' => $n, 'haulier' => $who, 'origin' => $from, 'dest' => $to, 'good' => $goods[$r(0, count($goods) - 1)], 'plan' => convoy_json(convoy_haulier_plan($who, $from, $to, $r) + ['ask' => 0]), 'leaves' => $leaves, 'due' => $leaves]);
}

/** Seconds the whole of a way takes, if nothing happens. */
function convoy_length(array $r): int
{
    return array_sum(array_map(fn (string $road): int => convoy_seconds($road, $r['plan']['cars']), $r['plan']['way']));
}

// ---------------------------------------------------------------- reading

/** A row of v4_convoy_runs with its numbers as numbers and its lists as lists. Whatever is missing is as it is for a new one. */
function convoy_row(array $x): array
{
    $x += ['slot' => null, 'haulier' => '', 'leader' => 0, 'gang' => 0, 'share' => 'none', 'margin' => 0, 'luck' => '', 'listed' => 1, 'state' => 'plan', 'leg' => 0, 'part0' => 0, 'time0' => 0, 'mid' => 0, 'due' => 0, 'ev' => '', 'fight' => '', 'c_move' => '', 'r_move' => '', 'c_miss' => 0, 'r_miss' => 0, 'wait' => 0, 'story' => '', 'result' => '', 'ended' => 0];
    foreach (['id', 'leader', 'gang', 'origin', 'dest', 'margin', 'listed', 'leaves', 'leg', 'part0', 'time0', 'mid', 'due', 'c_miss', 'r_miss', 'wait', 'ended'] as $k) {
        $x[$k] = (int)$x[$k];
    }
    $x['slot'] = $x['slot'] === null ? null : (int)$x['slot'];
    foreach (['plan', 'luck', 'ev', 'fight', 'story', 'result'] as $k) {
        $x[$k] = is_array($x[$k]) ? $x[$k] : (json_decode((string)$x[$k], true) ?: []);
    }
    $x['luck'] += convoy_fresh();
    return $x + ['crew' => [], 'waits' => []];
}

/** What a run is called in an address and in a form. */
function convoy_key(array $r): string
{
    return $r['slot'] !== null ? 'h' . $r['slot'] : (string)$r['id'];
}

/**
 * Runs with who is aboard ('crew': userid => row) and who waits ('waits': id => row with its own 'crew'). Three queries for any number.
 * $where is a condition on v4_convoy_runs with ? for each of $args.
 */
function convoy_runs(string $where, array $args, bool $lock = false): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `r`.*, (SELECT `gangNAME` FROM `gangs` WHERE `gangID` = `r`.`gang`) AS `gang_name` FROM `v4_convoy_runs` AS `r` WHERE {$where} ORDER BY `leaves`, `id` LIMIT 60" . ($lock ? ' FOR UPDATE' : ''), $args) as $x) {
        $out[(int)$x['id']] = convoy_row($x);
    }
    if (!$out) {
        return [];
    }
    $in = implode(', ', array_fill(0, count($out), '?'));
    $ids = array_keys($out);
    foreach ($db->all("SELECT * FROM `v4_convoy_waits` WHERE `run` IN ({$in}) AND `state` <> 'off' ORDER BY `id`", $ids) as $w) {
        foreach (['id', 'run', 'leader', 'gang', 'named', 'ended'] as $k) {
            $w[$k] = (int)$w[$k];
        }
        $w['plan'] = json_decode((string)$w['plan'], true) ?: [];
        $w['result'] = json_decode((string)$w['result'], true) ?: [];
        $out[$w['run']]['waits'][$w['id']] = $w + ['crew' => []];
    }
    foreach ($db->all("SELECT `c`.*, `u`.`username`, `u`.`gang` AS `gang_now` FROM `v4_convoy_crew` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`run` IN ({$in}) ORDER BY `c`.`joined`, `c`.`userid`", $ids) as $c) {
        foreach (['run', 'userid', 'wait', 'level', 'put', 'costs', 'bar', 'paid', 'gang_now'] as $k) {
            $c[$k] = (int)$c[$k];
        }
        if ($c['wait'] === 0) {
            $out[$c['run']]['crew'][$c['userid']] = $c;
        } elseif (isset($out[$c['run']]['waits'][$c['wait']])) {
            $out[$c['run']]['waits'][$c['wait']]['crew'][$c['userid']] = $c;
        }
    }
    foreach ($out as $id => $r) {                          // an account that led and has been deleted: the next one leads
        if ($r['leader'] > 0 && $r['crew'] && !isset($r['crew'][$r['leader']])) {
            $out[$id]['leader'] = (int)array_key_first($r['crew']);
        }
        foreach ($r['waits'] as $w => $x) {
            if ($x['leader'] > 0 && $x['crew'] && !isset($x['crew'][$x['leader']])) {
                $out[$id]['waits'][$w]['leader'] = (int)array_key_first($x['crew']);
            }
        }
    }
    return $out;
}

/** The run an address means, or null. A haulier's run is there even if nobody has touched it. */
function convoy_find(string $key): ?array
{
    if (preg_match('/^h(\d{1,8})$/D', $key, $m) === 1) {
        $n = (int)$m[1];
        if (abs($n - convoy_slot()) > 200) {
            return null;
        }
        return array_values(convoy_runs('`slot` = ?', [$n]))[0] ?? convoy_haulage($n);
    }
    return preg_match('/^\d{1,9}$/D', $key) === 1 ? (convoy_runs('`id` = ? AND `slot` IS NULL', [(int)$key])[(int)$key] ?? null) : null;
}

/** What a player is to the roads. Whoever has never been on them has no row. */
function convoy_me(int $userid): array
{
    global $db;
    $x = $db->row('SELECT * FROM `v4_convoy_players` WHERE `userid` = ?', [$userid]) ?? [];
    $x += ['run' => 0, 'wait' => 0, 'free_at' => 0, 'quiet_until' => 0, 'runs' => 0, 'clean' => 0, 'beat' => 0, 'robbed' => 0, 'hired' => 0, 'known' => '', 'seen' => ''];
    foreach (['run', 'wait', 'free_at', 'quiet_until', 'runs', 'clean', 'beat', 'robbed', 'hired'] as $k) {
        $x[$k] = (int)$x[$k];
    }
    $x['known'] = json_decode((string)$x['known'], true) ?: [];
    return $x;
}

/** What somebody has to do with a run: ['c', null], ['r', their wait] or ['', null]. */
function convoy_side(array $r, int $userid): array
{
    if (isset($r['crew'][$userid])) {
        return ['c', null];
    }
    foreach ($r['waits'] as $w) {
        if (isset($w['crew'][$userid])) {
            return ['r', $w];
        }
    }
    return ['', null];
}

/** What to call whoever sends a run, plain text. */
function convoy_sender(array $r): string
{
    if ($r['slot'] !== null) {
        return convoy_words()['hauliers'][$r['haulier']][0] ?? 'Somebody';
    }
    $gang = gang_plain((string)($r['gang_name'] ?? ''));
    return $gang !== '' ? $gang : (string)($r['crew'][$r['leader']]['username'] ?? 'Somebody');
}

/** "your run from Saltgate to Vesper", for ledgers and letters. */
function convoy_called(array $r): string
{
    return convoy_town($r['origin']) . ' to ' . convoy_town($r['dest']);
}

/** How much of a line of roads is behind a lorry that is so far (0 to 1) along one of them. By length, as it is drawn. */
function convoy_pos(array $way, int $from, int $leg, float $part): float
{
    $len = [];
    foreach ($way as $road) {
        $l = 0.0;
        $line = convoy_line($road);
        for ($i = 1, $n = count($line); $i < $n; $i++) {
            $l += hypot($line[$i][0] - $line[$i - 1][0], $line[$i][1] - $line[$i - 1][1]);
        }
        $len[] = $l;
    }
    return max(0.0, min(1.0, (array_sum(array_slice($len, 0, $leg)) + ($len[$leg] ?? 0) * $part) / max(1.0, array_sum($len))));
}

/** Where a run is: ['leg', 'road', 'part' => 0 to 1 of the stretch, 'pos' => 0 to 1 of the way, 'rolls' => whether it is moving, 'rate' => how much of the way it does in an hour, 'left' => seconds until it is there]. */
function convoy_where(array $r, int $now): array
{
    $way = $r['plan']['way'];
    if ($r['state'] === 'plan' || $r['state'] === 'off') {
        return ['leg' => 0, 'road' => $way[0], 'part' => 0.0, 'pos' => 0.0, 'rolls' => false, 'rate' => 0.0, 'left' => max(0, $r['leaves'] - $now) + convoy_length($r)];
    }
    if ($r['state'] === 'done') {
        return ['leg' => count($way) - 1, 'road' => $way[count($way) - 1], 'part' => 1.0, 'pos' => 1.0, 'rolls' => false, 'rate' => 0.0, 'left' => 0];
    }
    $secs = convoy_seconds($way[$r['leg']], $r['plan']['cars']);
    $part = min(1.0, $r['part0'] / 1000 + ($r['state'] === 'road' ? max(0, $now - $r['time0']) / $secs : 0));
    $pos = convoy_pos($way, $r['origin'], $r['leg'], $part);
    $rolls = $r['state'] === 'road' && $now >= $r['time0'];
    $rest = 0;
    foreach (array_slice($way, $r['leg'] + 1) as $road) {
        $rest += convoy_seconds($road, $r['plan']['cars']);
    }
    return ['leg' => $r['leg'], 'road' => $way[$r['leg']], 'part' => $part, 'pos' => $pos, 'rolls' => $rolls, 'rate' => $rolls ? (convoy_pos($way, $r['origin'], $r['leg'], 1.0) - convoy_pos($way, $r['origin'], $r['leg'], 0.0)) * 3600 / $secs : 0.0,
        'left' => (int)((1 - $part) * $secs) + $rest + max(0, $r['time0'] - $now)];
}

/** Which characters are out now. */
function convoy_tonight(?int $now = null): array
{
    $watch = convoy_watch_of($now ?? time());
    return convoy_out($watch, convoy_random("out|{$watch}"));
}

// ---------------------------------------------------------------- the yard

/** Whose yard: [gang, owner]. */
function convoy_yard_of(string $yard, int $gang, int $userid): array
{
    return $yard === 'gang' ? [$gang, 0] : [0, $userid];
}

/** Lorries and drivers of a yard: ['lorries' => id => row, 'drivers' => id => row]. */
function convoy_yard(int $gang, int $owner, bool $lock = false): array
{
    global $db;
    $out = [];
    foreach (['lorries', 'drivers'] as $what) {
        $out[$what] = [];
        foreach ($db->all("SELECT * FROM `v4_convoy_{$what}` WHERE `gang` = ? AND `owner` = ? ORDER BY `slot`" . ($lock ? ' FOR UPDATE' : ''), [$gang, $owner]) as $x) {
            foreach (['id', 'slot', 'sound', 'miles', 'runs', 'stopped', 'out_until', 'run', 'road', 'nerve', 'since'] as $k) {
                if (isset($x[$k])) {
                    $x[$k] = (int)$x[$k];
                }
            }
            $x['tale'] = json_decode((string)$x['tale'], true) ?: [];
            $out[$what][$x['id']] = $x;
        }
    }
    return $out;
}

/** The first time anybody looks into a yard there are lorries in it already: a gang has two and their drivers, somebody alone has a van. */
function convoy_yard_open(int $gang, int $owner): array
{
    global $db;
    $yard = convoy_yard($gang, $owner);
    if ($yard['lorries']) {
        return $yard;
    }
    foreach ($gang > 0 ? ['lorry', 'van'] : ['van'] as $i => $sort) {
        $r = convoy_random("yard|{$gang}|{$owner}|{$i}");
        $r(0, 9);
        $names = convoy_words()['lorries'];
        $db->exec("INSERT IGNORE INTO `v4_convoy_lorries` (`gang`, `owner`, `slot`, `sort`, `name`, `sound`, `miles`, `tale`) VALUES (?, ?, ?, ?, ?, ?, ?, '[]')", [$gang, $owner, $i + 1, $sort, $names[($r(0, 9) * 3 + $i) % count($names)], $r(78, 92), $r(8, 60) * 1000]);
        $d = convoy_somebody("yard|{$gang}|{$owner}|{$i}|d");
        $db->exec("INSERT IGNORE INTO `v4_convoy_drivers` (`gang`, `owner`, `slot`, `name`, `temper`, `road`, `nerve`, `tale`, `since`) VALUES (?, ?, ?, ?, ?, ?, ?, '[]', ?)", [$gang, $owner, $i + 1, $d['name'], $d['temper'], $d['road'], $d['nerve'], time()]);
    }
    return convoy_yard($gang, $owner);
}

/** Somebody who drives. The same for the same label. */
function convoy_somebody(string $label): array
{
    $r = convoy_random($label);
    $r(0, 9);
    $w = convoy_words();
    $temper = array_keys($w['tempers'])[$r(0, count($w['tempers']) - 1)];
    return ['name' => $w['first'][$r(0, count($w['first']) - 1)] . ' ' . $w['last'][$r(0, count($w['last']) - 1)], 'temper' => $temper, 'road' => max(1, min(5, $r(1, 2) + $w['tempers'][$temper][3])), 'nerve' => max(1, min(5, $r(2, 3) + $w['tempers'][$temper][4]))];
}

/** Three who would drive for this yard, today. */
function convoy_asking(int $gang, int $owner, ?int $now = null): array
{
    $day = date('Ymd', $now ?? time());
    return [1 => convoy_somebody("ask|{$day}|{$gang}|{$owner}|1"), convoy_somebody("ask|{$day}|{$gang}|{$owner}|2"), convoy_somebody("ask|{$day}|{$gang}|{$owner}|3")];
}

/** One more line in the story of a lorry or a driver. The last eight are kept. */
function convoy_tale(string $what, int $id, string $line, int $at): void
{
    global $db;
    $tale = json_decode((string)$db->value("SELECT `tale` FROM `v4_convoy_{$what}` WHERE `id` = ?", [$id], ''), true) ?: [];
    array_unshift($tale, [$at, substr($line, 0, 160)]);
    $db->exec("UPDATE `v4_convoy_{$what}` SET `tale` = ? WHERE `id` = ?", [convoy_json(array_slice($tale, 0, 8)), $id]);
}

/** What it costs to put a lorry right. */
function convoy_mend_cost(array $lorry): int
{
    return intdiv((100 - min(100, $lorry['sound'])) * (MCC_CONVOY_SORTS[$lorry['sort']][2] ?? 9000), MCC_CONVOY_REPAIR);
}

/** Do $work with a yard held, if this player may give orders in it: null, or why not. $need: what a gang asks for, a key of MCC_GANG_CAN or 'member'. */
function convoy_yard_do(int $userid, string $yard, string $need, callable $work): ?string
{
    global $db;
    $why = null;
    $gang = (int)$db->value('SELECT `gang` FROM `users` WHERE `userid` = ?', [$userid], 0);
    if ($yard === 'gang') {
        if ($gang === 0) {
            return 'You have no gang, and so no share in a yard.';
        }
        $did = gang_act($gang, $userid, $need, function (array $g, array $people) use ($work, $gang): array {
            $no = $work($gang, 0, convoy_yard($gang, 0, true));
            $no === null || gang_refuse($no);
            return [];
        });
        return $did['ok'] ? null : $did['why'];
    }
    $db->attempt(function () use ($db, $userid, $work, &$why): bool {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $why = $work(0, $userid, convoy_yard(0, $userid, true));
        return $why === null;
    });
    return $why;
}

function convoy_free_slot(array $rows, int $most): int
{
    $slots = array_diff(range(1, $most), array_column($rows, 'slot'));
    return $slots ? min($slots) : 0;
}

function convoy_buy(int $userid, string $yard, string $sort): ?string
{
    if (!isset(MCC_CONVOY_SORTS[$sort])) {
        return 'Nobody sells one of those.';
    }
    return convoy_yard_do($userid, $yard, 'vault', function (int $gang, int $owner, array $have) use ($userid, $yard, $sort): ?string {
        global $db;
        $slot = convoy_free_slot($have['lorries'], MCC_CONVOY_YARD[$yard][0]);
        if ($slot === 0) {
            return 'There is no room in the yard for another.';
        }
        [$name, , $price] = MCC_CONVOY_SORTS[$sort];
        $names = array_values(array_diff(convoy_words()['lorries'], array_column($have['lorries'], 'name')));
        $called = $names[random_int(0, count($names) - 1)];
        if ($gang > 0) {
            vault_why('other', $userid);
            if (!vault_take($gang, $price)) {
                return 'The vault does not hold ' . money_formatter($price) . '.';
            }
            gang_log($gang, gang_player_link($userid, (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], '')) . ' bought a ' . strtolower($name) . ' for the yard, called ' . e($called) . ", for " . money_formatter($price) . ". <a href='convoy.php?see=yard'>The yard</a>");
        } elseif (!convoy_pay($userid, -$price, 'a ' . strtolower($name) . ' called ' . $called)) {
            return 'You do not have ' . money_formatter($price) . ' on you.';
        }
        $db->insert('v4_convoy_lorries', ['gang' => $gang, 'owner' => $owner, 'slot' => $slot, 'sort' => $sort, 'name' => $called, 'sound' => 100, 'miles' => random_int(1, 9) * 1000, 'tale' => convoy_json([[time(), 'Bought. Nobody asked who had it before.']])]);
        return null;
    });
}

function convoy_mend(int $userid, string $yard, int $id): ?string
{
    return convoy_yard_do($userid, $yard, 'member', function (int $gang, int $owner, array $have) use ($userid, $id): ?string {
        global $db;
        $l = $have['lorries'][$id] ?? null;
        if ($l === null || $l['run'] > 0 || $l['out_until'] > time()) {
            return $l === null ? 'That one is not in this yard.' : 'It is not here to be mended.';
        }
        if ($l['sound'] >= 100) {
            return 'There is nothing wrong with it.';
        }
        if (!convoy_pay($userid, -convoy_mend_cost($l), 'putting ' . $l['name'] . ' right')) {
            return 'It would take ' . money_formatter(convoy_mend_cost($l)) . ', and you do not have it on you.';
        }
        $db->exec('UPDATE `v4_convoy_lorries` SET `sound` = 100 WHERE `id` = ?', [$id]);
        return null;
    });
}

function convoy_hire(int $userid, string $yard, int $which): ?string
{
    return convoy_yard_do($userid, $yard, $yard === 'gang' ? 'jobs' : 'member', function (int $gang, int $owner, array $have) use ($userid, $yard, $which): ?string {
        global $db;
        $d = convoy_asking($gang, $owner)[$which] ?? null;
        if ($d === null || in_array($d['name'], array_column($have['drivers'], 'name'), true)) {
            return 'They have found something else.';
        }
        $slot = convoy_free_slot($have['drivers'], MCC_CONVOY_YARD[$yard][1]);
        if ($slot === 0) {
            return 'There are enough of them around the stove already. Let somebody go first.';
        }
        $db->insert('v4_convoy_drivers', ['gang' => $gang, 'owner' => $owner, 'slot' => $slot, 'tale' => convoy_json([[time(), 'Taken on at Bette\'s.']]), 'since' => time()] + $d);
        return null;
    });
}

function convoy_sack(int $userid, string $yard, int $id): ?string
{
    return convoy_yard_do($userid, $yard, $yard === 'gang' ? 'jobs' : 'member', function (int $gang, int $owner, array $have) use ($id): ?string {
        global $db;
        $d = $have['drivers'][$id] ?? null;
        if ($d === null || $d['run'] > 0 || count($have['drivers']) < 2) {
            return $d === null ? 'Nobody of that name drives for you.' : ($d['run'] > 0 ? 'They are on the road.' : 'Somebody has to drive.');
        }
        $db->exec('DELETE FROM `v4_convoy_drivers` WHERE `id` = ? AND `run` = 0', [$id]);
        return null;
    });
}

// ---------------------------------------------------------------- changing a run. Each of these returns null when it was done, or a plain sentence saying why not.

function convoy_pay(int $userid, int $amount, string $note): bool
{
    $was = $GLOBALS['mcc_ledger_page'] ?? null;
    $GLOBALS['mcc_ledger_page'] = 'convoy.php';                // whoever's page it was that found it due
    $ok = heist_money($userid, $amount, $note);
    $GLOBALS['mcc_ledger_page'] = $was;
    return $ok;
}

/** Tell the pages that are watching, and book the next thing that has to happen. */
function convoy_touch(int $due = 0): void
{
    global $db, $set;
    $db->exec("UPDATE `settings` SET `conf_value` = `conf_value` + 1 WHERE `conf_name` = 'engine_convoy_rev'");
    if ($due > 0) {
        $db->exec("UPDATE `settings` SET `conf_value` = LEAST(CAST(`conf_value` AS UNSIGNED), ?) WHERE `conf_name` = 'engine_convoy_due'", [$due]);
        $set['engine_convoy_due'] = min((int)($set['engine_convoy_due'] ?? 0), $due);
    }
}

/** Do $work on a run with its row held and brought up to this minute, making the row if it is a haulier's that nobody has touched. $work gets it by reference. */
function convoy_locked(string $key, callable $work): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $key, $work, &$why): bool {
        $why = 'There is no such run.';
        if (preg_match('/^h(\d{1,8})$/D', $key, $m) === 1) {
            $n = (int)$m[1];
            if (abs($n - convoy_slot()) > 200) {
                return false;
            }
            $x = convoy_haulage($n);
            $db->exec("INSERT INTO `v4_convoy_runs` (`slot`, `haulier`, `origin`, `dest`, `good`, `plan`, `luck`, `leaves`, `due`, `ev`, `fight`, `story`, `result`) VALUES (?, ?, ?, ?, ?, ?, '', ?, ?, '', '', '', '') ON DUPLICATE KEY UPDATE `slot` = `slot`",
                [$n, $x['haulier'], $x['origin'], $x['dest'], $x['good'], convoy_json($x['plan']), $x['leaves'], $x['leaves']]);
            $r = convoy_runs('`slot` = ?', [$n], true);
        } else {
            $r = preg_match('/^\d{1,9}$/D', $key) === 1 ? convoy_runs('`id` = ?', [(int)$key], true) : [];
        }
        $r = array_values($r)[0] ?? null;
        if ($r === null) {
            return false;
        }
        convoy_catch_up($r, time());
        $why = $work($r);
        if ($why === null) {
            convoy_save($r);
        }
        return true;                                       // what has come due has happened, whether or not the rest was allowed
    });
    return $why;
}

function convoy_save(array $r): void
{
    global $db;
    $db->exec('UPDATE `v4_convoy_runs` SET `plan` = ?, `luck` = ?, `listed` = ?, `state` = ?, `leg` = ?, `part0` = ?, `time0` = ?, `mid` = ?, `due` = ?, `ev` = ?, `fight` = ?, `c_move` = ?, `r_move` = ?, `c_miss` = ?, `r_miss` = ?, `wait` = ?, `story` = ?, `result` = ?, `ended` = ? WHERE `id` = ?',
        [convoy_json($r['plan']), convoy_json($r['luck']), $r['listed'], $r['state'], $r['leg'], $r['part0'], $r['time0'], $r['mid'], $r['due'], $r['ev'] ? convoy_json($r['ev']) : '', $r['fight'] ? convoy_json($r['fight']) : '', $r['c_move'], $r['r_move'], min(9, $r['c_miss']), min(9, $r['r_miss']), $r['wait'], convoy_json($r['story']), $r['result'] ? convoy_json($r['result']) : '', $r['ended'], $r['id']]);
}

/** Whether a player can have a night on the road, with their row held: their row and 'me', or a sentence saying why not. */
function convoy_fit(int $userid): array|string
{
    global $db;
    $u = $db->row('SELECT `userid`, `username`, `level`, `jail`, `hospital`, `gang`, `maxbrave`, `maxenergy`, `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    if ($u === null || (int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
        return 'You are in no state for a night on the road.';
    }
    if ((int)$u['level'] < MCC_CONVOY_LEVEL) {
        return 'Come back at level ' . MCC_CONVOY_LEVEL . '. Until then you can have an egg and listen.';
    }
    $db->exec("INSERT IGNORE INTO `v4_convoy_players` (`userid`, `known`) VALUES (?, '')", [$userid]);
    $me = convoy_me($userid);
    return match (true) {
        $me['run'] > 0 => 'You have a load on the road already.',
        $me['wait'] > 0 => 'You are lying behind a hedge already.',
        $me['free_at'] > time() => 'One night on the road is enough. You are fit for another ' . (date('Y-m-d', $me['free_at']) === date('Y-m-d') ? 'at ' : 'tomorrow, at ') . date('H:i', $me['free_at']) . '.',
        default => $u + ['me' => $me],
    };
}

/** Whether somebody may be on one side of a run, given who is on the other. */
function convoy_sides(array $them, array $others): ?string
{
    foreach ($others as $o) {
        if ($o['userid'] === (int)$them['userid']) {
            return 'You have an interest in that run already.';
        }
        if ((int)$them['gang'] > 0 && (int)$them['gang'] === $o['gang_now']) {
            return 'Those are your own people. Find somebody else\'s.';
        }
    }
    foreach (array_unique(array_column($others, 'gang_now')) as $g) {
        if ((int)$them['gang'] > 0 && $g > 0 && pact_between((int)$them['gang'], $g) !== null) {
            return 'Your gang has a treaty with theirs. It would be noticed.';
        }
    }
    foreach ($others ? array_keys(accounts_shared([(int)$them['userid'], ...array_column($others, 'userid')])) : [] as $pair) {
        if (in_array((string)$them['userid'], explode('-', (string)$pair), true)) {
            return 'Something about that one does not feel right. Leave it. There will be others.';
        }
    }
    return null;
}

/** What a good stands at in one of the towns. $sold: where the load is going, and a town that is short of it pays a little over (econ_freight()). Never asked of the town it comes from, where it would cost the driver. */
function convoy_price(string $good, int $town, bool $sold = false): float
{
    $city = (int)(convoy_towns()[$town]['id'] ?? 1);
    return market_index($good, $city) * ($sold ? econ_freight($good, $city) : 1.0);
}

/**
 * Load up and book the hour. $f: 'yard', 'from', 'to', 'good', 'size', 'way' and 'decoy' (stretches), 'cars' => 1 to 3 => [lorry, driver, goods or not], 'man' => which
 * one he is in, 'ahead', 'insured', 'orders', 'ask', 'delay', 'share'. $got gets the number of the run.
 */
function convoy_send(int $userid, array $f, ?int &$got = null): ?string
{
    global $db;
    if (!convoy_any() || !isset(MCC_CONVOY_PUT[$f['size']], MCC_CONVOY_WAITS[$f['delay']], convoy_words()['goods'][$f['good']])) {
        return 'Those papers do not make sense.';
    }
    $why = null;
    $db->attempt(function () use ($db, $userid, $f, &$got, &$why): bool {
        $why = (function () use ($db, $userid, $f, &$got): ?string {
            $u = convoy_fit($userid);
            if (is_string($u)) {
                return $u;
            }
            if ($f['yard'] === 'gang' && (int)$u['gang'] === 0) {
                return 'You have no gang, and so no share in a yard.';
            }
            [$gang, $owner] = convoy_yard_of($f['yard'], (int)$u['gang'], $userid);
            $have = convoy_yard($gang, $owner, true);
            $cars = [];
            $now = time();
            foreach ([1, 2, 3] as $i) {
                [$l, $d, $goods] = $f['cars'][$i] ?? [0, 0, 0];
                if ($l === 0) {
                    continue;
                }
                $lorry = $have['lorries'][$l] ?? null;
                $driver = $have['drivers'][$d] ?? null;
                if ($lorry === null || $driver === null) {
                    return $lorry === null ? 'That lorry is not in the yard.' : 'Say who drives ' . $lorry['name'] . '.';
                }
                if ($lorry['run'] > 0 || $lorry['out_until'] > $now || $lorry['sound'] < MCC_CONVOY_WORN) {
                    return $lorry['name'] . ($lorry['sound'] < MCC_CONVOY_WORN && $lorry['run'] === 0 ? ' will not start. Have it mended.' : ' is out.');
                }
                if ($driver['run'] > 0 || $driver['out_until'] > $now) {
                    return $driver['name'] . ($driver['run'] > 0 ? ' is on the road.' : ' is in bed, and is not getting up for this.');
                }
                $cars[count($cars) + 1] = ['lorry' => $l, 'driver' => $d, 'name' => $lorry['name'], 'who' => $driver['name'], 'sort' => $lorry['sort'], 'temper' => $driver['temper'], 'load' => $goods ? 1 : 0, 'man' => $f['man'] === $i ? 1 : 0, 'road' => $driver['road'], 'nerve' => $driver['nerve'], 'wear' => 0, 'was' => $lorry['sound']];
            }
            $plan = ['way' => $f['way'], 'decoy' => $f['decoy'], 'cars' => $cars, 'ahead' => $f['ahead'] ? 1 : 0, 'insured' => $f['insured'] ? 1 : 0, 'orders' => $f['orders'], 'ask' => $f['ask'] ? 1 : 0, 'size' => $f['size'], 'yard' => $f['yard']];
            if (($no = convoy_plan_wrong($f['from'], $f['to'], $plan)) !== null) {
                return $no;
            }
            $plan['cars'] = convoy_stow($plan['cars']);
            $put = convoy_put((int)$u['level'], $f['size']);
            $costs = intdiv($put * convoy_costs($plan), 100);
            $energy = max(1, intdiv((int)$u['maxenergy'] * MCC_CONVOY_ENERGY, 100));
            if (!bar_spend($userid, 'energy', $energy)) {
                return "It takes {$energy} energy to load it and see it off.";
            }
            $leaves = $now + $f['delay'];
            $margin = convoy_margin($f['from'], $f['to'], convoy_price($f['good'], $f['from']), convoy_price($f['good'], $f['to'], true));
            if (!convoy_pay($userid, -$put - $costs, 'a load, ' . convoy_town($f['from']) . ' to ' . convoy_town($f['to']))) {
                return 'It takes ' . money_formatter($put + $costs) . ' in your hand.';
            }
            $got = $db->insert('v4_convoy_runs', ['leader' => $userid, 'gang' => $gang, 'share' => $gang > 0 && $f['share'] === 'gang' ? 'gang' : 'none', 'origin' => $f['from'], 'dest' => $f['to'], 'good' => $f['good'], 'margin' => $margin, 'plan' => convoy_json($plan), 'luck' => '',
                'listed' => $u['me']['runs'] > 0 && $u['me']['quiet_until'] <= $now ? 1 : 0, 'leaves' => $leaves, 'due' => $leaves, 'ev' => '', 'fight' => '', 'story' => '', 'result' => '']);
            $db->insert('v4_convoy_crew', ['run' => $got, 'userid' => $userid, 'level' => (int)$u['level'], 'put' => $put, 'costs' => $costs, 'bar' => $energy, 'joined' => $now]);
            foreach ($plan['cars'] as $c) {
                $db->exec('UPDATE `v4_convoy_lorries` SET `run` = ? WHERE `id` = ?', [$got, $c['lorry']]);
                $db->exec('UPDATE `v4_convoy_drivers` SET `run` = ? WHERE `id` = ?', [$got, $c['driver']]);
            }
            $db->exec("UPDATE `v4_convoy_players` SET `run` = ?, `free_at` = ?, `seen` = '' WHERE `userid` = ?", [$got, $leaves + MCC_CONVOY_REST, $userid]);
            convoy_touch($leaves);
            if ($gang > 0 && $f['share'] === 'gang') {
                chat_notice("g{$gang}", "{$u['username']} has a load leaving " . convoy_town($f['from']) . ' for ' . convoy_town($f['to']) . ' at ' . date('H:i', $leaves) . ', and there is room for the gang in it.', 'convoy');
            }
            return null;
        })();
        return $why === null;
    });
    return $why;
}

/** Put one's own money on somebody else's lorries, before they leave. */
function convoy_join(int $userid, string $key): ?string
{
    return convoy_locked($key, function (array &$r) use ($userid, $key): ?string {
        global $db;
        if ($r['state'] !== 'plan' || $r['share'] !== 'gang') {
            return 'They have gone, or never wanted company.';
        }
        $u = convoy_fit($userid);
        if (is_string($u)) {
            return $u;
        }
        if ($r['gang'] === 0 || (int)$u['gang'] !== $r['gang']) {
            return 'They have gone, or never wanted company.';
        }
        if (count($r['crew']) >= convoy_room_for($r['plan']['cars'])) {
            return 'Every inch of it is somebody\'s already.';
        }
        if (($no = convoy_sides(['gang' => 0] + $u, array_merge([], ...array_map(fn (array $w): array => array_values($w['crew']), array_values($r['waits']))))) !== null) {
            return $no;
        }
        $put = convoy_put((int)$u['level'], $r['plan']['size'] ?? 'full');
        $costs = intdiv($put * convoy_costs($r['plan']), 100);
        $energy = max(1, intdiv((int)$u['maxenergy'] * MCC_CONVOY_ENERGY, 100));
        if ((int)$u['money'] < $put + $costs) {
            return 'It takes ' . money_formatter($put + $costs) . ' in your hand.';
        }
        if (!bar_spend($userid, 'energy', $energy)) {
            return "It takes {$energy} energy to load it and see it off.";
        }
        if (!convoy_pay($userid, -$put - $costs, 'a share of a load, ' . convoy_called($r))) {
            throw new RuntimeException('The money was there a moment ago.');
        }
        $db->insert('v4_convoy_crew', ['run' => $r['id'], 'userid' => $userid, 'level' => (int)$u['level'], 'put' => $put, 'costs' => $costs, 'bar' => $energy, 'joined' => time()]);
        $db->exec("UPDATE `v4_convoy_players` SET `run` = ?, `free_at` = ?, `seen` = '' WHERE `userid` = ?", [$r['id'], $r['leaves'] + MCC_CONVOY_REST, $userid]);
        if ($u['me']['runs'] === 0 || $u['me']['quiet_until'] > time()) {
            $r['listed'] = 0;
        }
        event_add($r['leader'], e($u['username']) . " has put money on your lorries. <a href='convoy.php'>The run</a>");
        convoy_touch();
        return null;
    });
}

/** Whether a run with these people in it is on the board: not with anybody on a first run, or robbed not long before they put their money on it. */
function convoy_heard_of(array $crew): int
{
    foreach ($crew as $uid => $c) {
        $me = convoy_me($uid);
        if ($me['runs'] === 0 || $me['quiet_until'] > (int)$c['joined']) {
            return 0;
        }
    }
    return 1;
}

/** Take one's money off again before it leaves. Without whoever sends it there is no run. */
function convoy_unload(int $userid, string $key): ?string
{
    return convoy_locked($key, function (array &$r) use ($userid): ?string {
        global $db;
        if (!isset($r['crew'][$userid]) || $r['state'] !== 'plan') {
            return isset($r['crew'][$userid]) ? 'It has gone. You can see the lamp from here.' : 'You have nothing on that run.';
        }
        $all = $userid === $r['leader'];
        foreach ($all ? $r['waits'] : [] as $w) {                // nothing will come by, and nobody is to lie there for it
            convoy_go_home($r, $w, $w['crew'], 'off', time());
        }
        $out = $all ? $r['crew'] : [$userid => $r['crew'][$userid]];
        ksort($out);
        foreach ($out as $uid => $c) {
            convoy_pay($uid, $c['put'] + $c['costs'], 'a load taken off again, ' . convoy_called($r));
            $db->exec('UPDATE `users` SET `energy` = LEAST(`maxenergy`, `energy` + ?) WHERE `userid` = ?', [intdiv($c['bar'], 2), $uid]);
            $db->exec('UPDATE `v4_convoy_players` SET `run` = 0, `free_at` = 0 WHERE `userid` = ? AND `run` = ?', [$uid, $r['id']]);
            $db->exec('DELETE FROM `v4_convoy_crew` WHERE `run` = ? AND `userid` = ?', [$r['id'], $uid]);
            if ($uid !== $userid) {
                event_add($uid, 'The run from ' . e(convoy_called($r)) . ' has been called off. You have your money back.');
            }
            unset($r['crew'][$uid]);
        }
        if (!$all) {
            $r['listed'] = convoy_heard_of($r['crew']);         // whoever kept it off the board may have gone
        } else {
            convoy_release($r, time(), false);
            $r = ['state' => 'off', 'due' => 0, 'ended' => time()] + $r;
        }
        convoy_touch();
        return null;
    });
}

/** Change what everybody is to do if nobody answers. Whoever sends it can, at any time before the end. */
function convoy_reorder(int $userid, string $key, array $orders, bool $ask): ?string
{
    return convoy_locked($key, function (array &$r) use ($userid, $orders, $ask): ?string {
        if ($r['leader'] !== $userid || !in_array($r['state'], ['plan', 'road', 'ask'], true)) {
            return $r['leader'] !== $userid ? 'Only whoever sends it decides that.' : 'It is a little late for orders.';
        }
        $plan = ['orders' => $orders, 'ask' => $ask ? 1 : 0] + $r['plan'];
        if (($no = convoy_plan_wrong($r['origin'], $r['dest'], ['cars' => array_map(fn (array $c): array => ['load' => 1] + $c, $plan['cars'])] + $plan)) !== null) {
            return $no;
        }
        $r['plan'] = $plan;
        return null;
    });
}

/** Say what is to be done about something on the road. */
function convoy_answer(int $userid, string $key, string $ev, string $way): ?string
{
    return convoy_locked($key, function (array &$r) use ($userid, $ev, $way): ?string {
        if (!isset($r['crew'][$userid])) {
            return 'That is somebody else\'s lorry.';
        }
        if ($r['state'] !== 'ask' || ($r['ev']['key'] ?? '') !== $ev) {
            return 'Somebody has answered that already, or the orders have.';
        }
        if (!isset(convoy_happenings()[$ev]['ways'][$way])) {
            return 'That is not something you can do about it.';
        }
        convoy_decide($r, $way, time(), $r['crew'][$userid]['username']);
        convoy_touch($r['due']);
        return null;
    });
}

// ---------------------------------------------------------------- waiting for one

/** Everything a player and whoever waits with them has found out about a run: what => words. */
function convoy_signs(array $r, int $userid): array
{
    global $db;
    [$side, $w] = convoy_side($r, $userid);
    $ids = $side === 'r' ? array_keys($w['crew']) : [$userid];
    $in = implode(', ', array_fill(0, count($ids), '?'));
    return $r['id'] === 0 ? [] : array_column($db->all("SELECT `what`, `said` FROM `v4_convoy_signs` WHERE `run` = ? AND `userid` IN ({$in}) ORDER BY `at`, `what`", [$r['id'], ...$ids]), 'said', 'what');
}

/** What is true about a run, in words, for one question. */
function convoy_truth(array $r, string $what): string
{
    $p = $r['plan'];
    $n = count($p['cars']);
    if (str_starts_with($what, 'watch_')) {
        $road = substr($what, 6);
        return in_array($road, [...$p['way'], ...$p['decoy']], true) ? 'Yes. One of theirs has driven it by daylight, slowly, looking at the hedges: ' . convoy_place($road) . '.' : 'Nobody of theirs has any business with ' . convoy_place($road) . '.';
    }
    if ($what === 'spy') {
        $road = $p['way'][random_int(0, count($p['way']) - 1)];
        return 'You have seen it chalked on the wall of the yard: ' . convoy_place($road) . ', and then ' . convoy_town($r['dest']) . '.';
    }
    if ($what === 'to') {
        return 'It is meant for ' . convoy_town($r['dest']) . '.';
    }
    if ($what === 'many') {
        $sorts = array_count_values(array_map(fn (array $c): string => strtolower(MCC_CONVOY_SORTS[$c['sort']][0]), $p['cars']));
        $words = [1 => 'one', 'two', 'three'];
        return ($n === 1 ? 'One, by itself: a ' . array_key_first($sorts) : ucfirst($words[$n]) . ': ' . implode(' and ', array_map(fn (string $s, int $k): string => $words[$k] . " {$s}" . ($k > 1 ? (str_ends_with($s, 'y') ? '' : 's') : ''), array_keys($sorts), $sorts))) . ($p['decoy'] ? ', and another somewhere by itself.' : '.');
    }
    if ($what === 'stones') {
        $empty = array_keys(array_filter($p['cars'], fn (array $c): bool => $c['load'] < 1));
        return $empty ? 'They have been asking for stones. The ' . convoy_nth($empty[random_int(0, count($empty) - 1)]) . ' is one of those with stones in it.' : 'No stones. Whatever leaves that yard has something in it.';
    }
    if ($what === 'man') {
        $man = array_keys(array_filter($p['cars'], fn (array $c): bool => $c['man'] === 1));
        return $man ? 'Somebody has been given a blanket, a flask and a gun, and told to lie down in the ' . convoy_nth($man[0]) . '.' : 'Nobody rides in the back.' . ($p['ahead'] ? ' But somebody has been filling up a motorcycle.' : '');
    }
    return ['brake' => 'They are to pull up, close together, and wait to see what it is.', 'gun' => 'They are not to stop for anything. "Not for the King."', 'back' => 'The last one is to turn round at the first sign of trouble.'][$p['orders']['stop']] ?? 'Nobody has told them anything.';
}

/** Find something out about a run. $what: a key of MCC_CONVOY_SIGN, 'watch_' and a stretch, or 'spy'. */
function convoy_ask(int $userid, string $key, string $what): ?string
{
    $road = str_starts_with($what, 'watch_') ? substr($what, 6) : '';
    if (!isset(MCC_CONVOY_SIGN[$what]) && !isset(MCC_CONVOY_ROADS[$road]) && $what !== 'spy') {
        return 'Nobody here knows anything about that.';
    }
    return convoy_locked($key, function (array &$r) use ($userid, $what, $road): ?string {
        global $db;
        $u = $db->row('SELECT `userid`, `level`, `gang`, `maxenergy` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        [$side] = convoy_side($r, $userid);
        if ($u === null || $side === 'c' || !in_array($r['state'], ['plan', 'road', 'ask'], true) || (!$r['listed'] && $what !== 'spy')) {
            return 'There is nothing to find out about that one.';
        }
        if ((int)$u['level'] < MCC_CONVOY_LEVEL) {
            return 'They stop talking when you come in. Come back at level ' . MCC_CONVOY_LEVEL . '.';
        }
        if ($r['gang'] > 0 && $r['gang'] === (int)$u['gang'] && $what !== 'spy') {
            return 'Those are your own people. Ask them yourself.';
        }
        $have = convoy_signs($r, $userid);
        if (isset($have[$what])) {
            return 'You know that already.';
        }
        if ($what === 'spy') {
            $m = $r['gang'] > 0 ? spy_live($userid, true) : null;
            if ($m === null || (int)$m['target'] !== $r['gang']) {
                return 'You have no business in that yard.';
            }
            spy_trace($m, 'plan', time());                     // somebody will find the chalk smudged
        } elseif (count(array_diff_key($have, ['spy' => 1])) >= MCC_CONVOY_SIGNS) {
            return 'You have asked about it ' . MCC_CONVOY_SIGNS . ' times. Once more and they will hear that somebody is asking.';
        } elseif ($road !== '') {
            $energy = max(1, intdiv((int)$u['maxenergy'] * MCC_CONVOY_LOOK, 100));
            if (!bar_spend($userid, 'energy', $energy)) {
                return "It takes {$energy} energy to sit in a ditch all afternoon.";
            }
        } elseif (!convoy_pay($userid, -max(10, intdiv(convoy_haul((int)$u['level']) * MCC_CONVOY_TELL, 100)), 'a word at Bette\'s')) {
            return 'Nobody at Bette\'s talks for nothing.';
        }
        $db->insert('v4_convoy_signs', ['run' => $r['id'], 'userid' => $userid, 'what' => $what, 'said' => convoy_truth($r, $what), 'at' => time()]);
        return null;
    });
}

/** Whether a lorry has gone by the middle of a stretch already, so that waiting there would be foolish. */
function convoy_gone_by(array $r, string $road): bool
{
    $i = array_search($road, $r['plan']['way'], true);
    return $i !== false && $r['state'] !== 'plan' && ($r['leg'] > $i || ($r['leg'] === $i && $r['mid'] === 1));
}

/** Lie down beside a road and wait for a run. $plan: 'trick', 'post', 'cut', 'read', 'end'. */
function convoy_wait(int $userid, string $key, string $road, array $plan, string $share): ?string
{
    if (!isset(MCC_CONVOY_ROADS[$road])) {
        return 'Say where you will be.';
    }
    if (($no = convoy_party_wrong($plan)) !== null) {
        return $no;
    }
    return convoy_locked($key, function (array &$r) use ($userid, $road, $plan, $share): ?string {
        global $db;
        if (!in_array($r['state'], ['plan', 'road', 'ask'], true) || !$r['listed']) {
            return $r['state'] === 'hold' ? 'Somebody has stopped it already. You can hear them arguing.' : 'It is too late for that one.';
        }
        $asked = convoy_signs($r, $userid);
        if (convoy_gone_by($r, $road) && (isset($asked["watch_{$road}"]) || count(array_diff_key($asked, ['spy' => 1])) < MCC_CONVOY_SIGNS)) {
            // tracks are a sign like any other, and count as one: whoever has asked their fill lies down there all the same, and gets wet
            isset($asked["watch_{$road}"]) || $db->insert('v4_convoy_signs', ['run' => $r['id'], 'userid' => $userid, 'what' => "watch_{$road}", 'said' => 'Yes. Fresh tracks at ' . convoy_place($road) . ': it has been by.', 'at' => time()]);
            return 'There are fresh tracks at ' . convoy_place($road) . '. It has been by.';
        }
        if ($r['luck']['hit'] ?? 0) {
            return 'It has been stopped once tonight. There is nothing left worth getting wet for.';
        }
        if (in_array($road, array_column($r['waits'], 'spot'), true)) {
            return 'There is somebody behind that hedge already. They ask you, quietly, to go away.';
        }
        $u = convoy_fit($userid);
        if (is_string($u)) {
            return $u;
        }
        if ($share === 'gang' && (int)$u['gang'] === 0) {
            $share = 'none';
        }
        $most = $r['crew'] ? max(array_column($r['crew'], 'level')) : 0;
        if ($most > 0 && (int)$u['level'] > $most * MCC_CONVOY_REACH) {
            return 'That is somebody\'s rent, and you know it. Pick on people nearer your own size.';
        }
        $others = array_values($r['crew']);
        foreach ($r['waits'] as $w) {                          // one gang, or one household, waits in one place and not in three
            $others = [...$others, ...array_values($w['crew'])];
        }
        if (($no = convoy_sides($u, $others)) !== null) {
            return $no;
        }
        $brave = max(1, intdiv((int)$u['maxbrave'] * MCC_CONVOY_BRAVE, 100));
        if (!bar_spend($userid, 'brave', $brave)) {
            return "It takes {$brave} brave to lie in the dark and think about it.";
        }
        $id = $db->insert('v4_convoy_waits', ['run' => $r['id'], 'spot' => $road, 'road' => $road, 'leader' => $userid, 'gang' => (int)$u['gang'], 'share' => $share === 'gang' ? 'gang' : 'none', 'plan' => convoy_json($plan), 'result' => '']);
        convoy_lie_down($u, $r['id'], $id, $brave);
        convoy_touch($r['due']);
        $share === 'gang' && chat_notice("g{$u['gang']}", "{$u['username']} is lying in wait at " . convoy_place($road) . ', and there is room for the gang beside them.', 'convoy');
        return null;
    });
}

function convoy_lie_down(array $u, int $run, int $wait, int $brave): void
{
    global $db;
    $db->insert('v4_convoy_crew', ['run' => $run, 'userid' => (int)$u['userid'], 'wait' => $wait, 'level' => (int)$u['level'], 'bar' => $brave, 'joined' => time()]);
    $db->exec('UPDATE `v4_convoy_players` SET `wait` = ?, `free_at` = ? WHERE `userid` = ?', [$wait, time() + MCC_CONVOY_REST, (int)$u['userid']]);
}

function convoy_wait_join(int $userid, string $key, int $wait): ?string
{
    return convoy_locked($key, function (array &$r) use ($userid, $wait): ?string {
        $w = $r['waits'][$wait] ?? null;
        if ($w === null || $w['state'] !== 'wait' || $w['share'] !== 'gang' || !in_array($r['state'], ['plan', 'road', 'ask'], true) || convoy_gone_by($r, $w['road'])) {
            return 'They have gone, or never wanted company.';
        }
        if (count($w['crew']) >= MCC_CONVOY_PARTY) {
            return 'There is no more room behind that hedge.';
        }
        $u = convoy_fit($userid);
        if (is_string($u)) {
            return $u;
        }
        if ($w['gang'] === 0 || $w['gang'] !== (int)$u['gang']) {
            return 'They have gone, or never wanted company.';
        }
        $most = $r['crew'] ? max(array_column($r['crew'], 'level')) : 0;
        if ($most > 0 && (int)$u['level'] > $most * MCC_CONVOY_REACH) {
            return 'That is somebody\'s rent, and you know it. Pick on people nearer your own size.';
        }
        if (($no = convoy_sides($u, array_values($r['crew']))) !== null) {
            return $no;
        }
        $brave = max(1, intdiv((int)$u['maxbrave'] * MCC_CONVOY_BRAVE, 100));
        if (!bar_spend($userid, 'brave', $brave)) {
            return "It takes {$brave} brave to lie in the dark and think about it.";
        }
        convoy_lie_down($u, $r['id'], $wait, $brave);
        event_add($w['leader'], e($u['username']) . ' has crawled in beside you at ' . e(convoy_place($w['road'])) . ". <a href='convoy.php'>The plan</a>");
        convoy_touch();
        return null;
    });
}

/** Change the plan, but not the hedge. */
function convoy_wait_plan(int $userid, string $key, array $plan): ?string
{
    if (($no = convoy_party_wrong($plan)) !== null) {
        return $no;
    }
    return convoy_locked($key, function (array &$r) use ($userid, $plan): ?string {
        global $db;
        [$side, $w] = convoy_side($r, $userid);
        if ($side !== 'r' || $w['leader'] !== $userid || $w['state'] !== 'wait') {
            return $side === 'r' && $w['leader'] !== $userid ? 'Only whoever leads decides that.' : 'It is too late for that.';
        }
        $db->exec('UPDATE `v4_convoy_waits` SET `plan` = ? WHERE `id` = ?', [convoy_json($plan), $w['id']]);
        return null;
    });
}

/** Get up and go home. Half of the brave comes back. */
function convoy_wait_leave(int $userid, string $key): ?string
{
    return convoy_locked($key, function (array &$r) use ($userid): ?string {
        [$side, $w] = convoy_side($r, $userid);
        if ($side !== 'r' || $w['state'] !== 'wait') {
            return $side === 'r' ? 'It is too late to be somewhere else.' : 'You are not waiting for anything.';
        }
        convoy_go_home($r, $w, $userid === $w['leader'] ? $w['crew'] : [$userid => $w['crew'][$userid]], 'left', time(), $userid);
        convoy_touch();
        return null;
    });
}

/** People who waited for nothing get up again. $why: 'left', 'off' (the run was called off), 'vain' or 'decoy'. $by: who needs no letter about it. */
function convoy_go_home(array &$r, array $w, array $who, string $why, int $at, int $by = 0): void
{
    global $db;
    $never = in_array($why, ['left', 'off'], true);            // it was no night at all, and they may have another at once
    ksort($who);
    foreach ($who as $uid => $c) {
        $db->exec('UPDATE `users` SET `brave` = LEAST(`maxbrave`, `brave` + ?) WHERE `userid` = ?', [intdiv($c['bar'], 2), $uid]);
        $db->exec('UPDATE `v4_convoy_players` SET `wait` = 0, `free_at` = ? WHERE `userid` = ? AND `wait` = ?', [$at + ($never ? 0 : 7200), $uid, $w['id']]);
        if ($never) {
            $db->exec('DELETE FROM `v4_convoy_crew` WHERE `run` = ? AND `userid` = ?', [$r['id'], $uid]);
        }
        if ($uid !== $by) {
            event_add($uid, match ($why) {
                'left' => 'Nobody is waiting at ' . e(convoy_place($w['road'])) . ' any more. You have gone home, and are drying out.',
                'off' => 'Nothing will be coming by ' . e(convoy_place($w['road'])) . '. The run has been called off, and you have gone home.',
                'decoy' => 'A lorry came by ' . e(convoy_place($w['road'])) . ' by itself, and you stopped it. It was empty. The driver had been told to thank you.',
                default => 'It got light at ' . e(convoy_place($w['road'])) . ', and nothing had come by but a milk float. They went another way.',
            } . " <a href='convoy.php?r=" . convoy_key($r) . "'>The run</a>");
        }
    }
    if (count($who) >= count($w['crew'])) {
        $db->exec('UPDATE `v4_convoy_waits` SET `state` = ?, `spot` = NULL, `result` = ?, `ended` = ? WHERE `id` = ?', [$never ? 'off' : 'done', convoy_json(['over' => $why]), $at, $w['id']]);
        unset($r['waits'][$w['id']]);
    }
}

// ---------------------------------------------------------------- what happens by itself

/** A line in the story of a run. */
function convoy_tell(array &$r, int $at, string $kind, string $text): void
{
    $r['story'][] = [$at, $kind, $text];
}

/** Fill in names. $car: which lorry it is about. */
function convoy_fill(string $text, array $r, int $car = 1): string
{
    $c = $r['plan']['cars'][$car] ?? $r['plan']['cars'][1];
    return strtr($text, ['{driver}' => explode(' ', $c['who'])[0], '{lorry}' => $c['name']]);
}

/** Everything that has come due on one run, in the order it happens. */
function convoy_catch_up(array &$r, int $now): void
{
    for ($i = 0; $i < 60 && in_array($r['state'], ['plan', 'road', 'ask', 'hold'], true) && $r['due'] <= $now; $i++) {
        $at = $r['due'];
        match ($r['state']) {
            'plan' => convoy_depart($r, $at),
            'ask' => convoy_decide($r, $r['plan']['orders'][convoy_happenings()[$r['ev']['key']]['order'] ?? ''] ?? '', $at, ''),
            'hold' => convoy_moment($r, $at),
            default => convoy_reach($r, $at),
        };
        convoy_save($r);
    }
}

function convoy_depart(array &$r, int $at): void
{
    global $db;
    $r = ['state' => 'road', 'leg' => 0] + $r;
    if ($r['leader'] > 0) {
        convoy_tell($r, $at, 'road', ['Out of the yard at', 'The gate is shut behind it at'][$r['id'] % 2] . ' ' . date('H:i', $at) . ', lamps low, in the direction of ' . convoy_place($r['plan']['way'][0]) . '.');
        $known = convoy_me($r['leader'])['known'];
        foreach (array_intersect_key($known, convoy_words()['hauliers']) as $k => $v) {       // somebody who has been robbed remembers it
            if (($v[1] ?? 0) > $at - MCC_CONVOY_GRUDGE && random_int(1, 100) <= 25) {
                $r['luck']['sent'] = [random_int(0, count($r['plan']['way']) - 1), array_rand(convoy_words()['waiters']), $k];
                $known[$k][1] = 0;
                $db->exec('UPDATE `v4_convoy_players` SET `known` = ? WHERE `userid` = ?', [convoy_json($known), $r['leader']]);
                break;
            }
        }
    }
    convoy_enter($r, $at);
}

/** On to the next stretch. */
function convoy_enter(array &$r, int $at): void
{
    $r = ['part0' => 0, 'time0' => $at, 'mid' => 0, 'ev' => [], 'state' => 'road'] + $r;
    if ($r['leader'] > 0) {
        $road = $r['plan']['way'][$r['leg']];
        $r['ev'] = convoy_happens($road, $r['luck'], $r['plan']['cars'], $road === 'crossing' && convoy_mail_about($at)) ?? [];
    }
    convoy_next($r);
}

/** Whether the Night Mail is running, and not standing at a platform: then the gates come down for a train, and otherwise for somebody else. */
function convoy_mail_about(int $at): bool
{
    $t = rail_now($at);
    return $at >= $t['dep'] && $at < $t['arr'];
}

/** Book the next place on this stretch where something has to be looked at: where something happens, the middle, or the end. */
function convoy_next(array &$r): void
{
    $stops = [1000];
    if (!$r['mid']) {
        $stops[] = 500;
    }
    if ($r['ev']) {
        $stops[] = (int)$r['ev']['part'];
    }
    $r['due'] = $r['time0'] + (int)ceil(max(0, min($stops) - $r['part0']) * convoy_seconds($r['plan']['way'][$r['leg']], $r['plan']['cars']) / 1000);
}

/** The lorries have come to one of those places. */
function convoy_reach(array &$r, int $at): void
{
    $part = min([1000, ...($r['mid'] ? [] : [500]), ...($r['ev'] ? [(int)$r['ev']['part']] : [])]);
    $r['part0'] = $part;
    $r['time0'] = $at;
    if ($r['ev'] && $part === (int)$r['ev']['part']) {
        $h = convoy_happenings()[$r['ev']['key']];
        convoy_tell($r, $at, 'ask', convoy_fill($h['title'] . '. ' . $h['say'] . ' ' . $h[$r['ev']['v']]['tell'][$r['ev']['tell']], $r, $r['ev']['car']));
        if (!$r['plan']['ask'] || !$r['crew']) {
            convoy_decide($r, $r['plan']['orders'][$h['order']], $at, '');
            return;
        }
        $r['state'] = 'ask';
        $r['due'] = $at + MCC_CONVOY_ASK;
        foreach (array_keys($r['crew']) as $uid) {
            event_add($uid, e(convoy_fill($h['title'], $r, $r['ev']['car'])) . ', near ' . e(convoy_place($r['plan']['way'][$r['leg']])) . ". They want to know what to do, and will do as they were told in a quarter of an hour. <a href='convoy.php'>Tell them</a>");
        }
        convoy_touch();
        return;
    }
    if ($part === 500 && !$r['mid']) {
        $r['mid'] = 1;
        convoy_next($r);
        convoy_meets($r, $at);
        return;
    }
    if ($r['leg'] + 1 < count($r['plan']['way'])) {
        $town = $r['origin'];
        foreach (array_slice($r['plan']['way'], 0, $r['leg'] + 1) as $road) {
            $town = convoy_far($road, $town);
        }
        if ($r['leader'] > 0) {
            convoy_tell($r, $at, 'road', 'Through ' . convoy_town($town) . ' at ' . date('H:i', $at) . ' without stopping, and out on the other side.');
        }
        $r['leg']++;
        convoy_enter($r, $at);
        return;
    }
    convoy_arrive($r, $at);
}

/** Do what was said about it, and drive on. $by: who said it, or '' for the standing orders. */
function convoy_decide(array &$r, string $way, int $at, string $by): void
{
    $ev = $r['ev'];
    $h = convoy_happenings()[$ev['key']] ?? null;
    if ($h !== null) {
        $way = isset($h['ways'][$way]) ? $way : (string)array_key_first($h['ways']);
        $was = $r['luck']['leak'];
        [$words, $late, $lost] = convoy_choose($r['plan']['cars'], $r['luck'], $ev, $way);
        convoy_tell($r, $at, 'did', ($by !== '' ? "{$by} said: " : 'As they were told: ') . lcfirst($h['ways'][$way]) . '. ' . convoy_fill($words, $r, $ev['car']) . ($lost > 0 ? " That is {$lost}% of it gone." : ''));
        if (!$was && $r['luck']['leak']) {
            $r['luck']['leak'] = 1 + $r['leg'];                // the board says where it was seen
        }
        if ($h['order'] === 'law' && $way === 'run') {
            foreach (array_keys($r['crew']) as $uid) {
                heat_add($uid, 4, 'had a lorry that would not stop for a policeman');
            }
        }
        $at += 60 * $late;
    }
    $r = ['state' => 'road', 'ev' => [], 'time0' => $at] + $r;
    convoy_next($r);
}

/** The middle of a stretch: whoever is waiting there steps out. */
function convoy_meets(array &$r, int $at): void
{
    global $db;
    if ($r['luck']['hit'] ?? 0) {
        return;
    }
    $road = $r['plan']['way'][$r['leg']];
    foreach ($r['waits'] as $w) {
        if ($w['state'] === 'wait' && $w['road'] === $road && $w['crew']) {
            convoy_hold($r, $w, $at);
            return;
        }
    }
    if ($r['leader'] === 0) {
        return;
    }
    $sent = $r['luck']['sent'] ?? null;
    $who = $sent !== null && $sent[0] === $r['leg'] ? $sent[1] : '';
    if ($who === '') {
        $new = !$r['crew'] || convoy_me($r['leader'])['runs'] === 0;
        foreach (convoy_tonight($at) as $k => $x) {
            if ($x['road'] === $road && random_int(1, 100) <= ($new ? 35 : MCC_CONVOY_MEET)) {
                $who = $k;
                break;
            }
        }
    }
    if ($who === '' || in_array($road, array_column($r['waits'], 'spot'), true)) {
        return;
    }
    $name = convoy_words()['waiters'][$who][0];
    if ($r['plan']['ahead'] && random_int(1, 100) <= MCC_CONVOY_SPIED) {
        convoy_tell($r, $at, 'did', "Your rider came back with the lamp out. {$name} was on the road at " . convoy_place($road) . '. You all sat behind a barn for ' . MCC_CONVOY_HEDGE . ' minutes, until it rained enough.');
        $r['luck']['late'] += MCC_CONVOY_HEDGE;
        $r['time0'] = $at + 60 * MCC_CONVOY_HEDGE;
        convoy_next($r);
        return;
    }
    $known = $r['crew'] ? convoy_me($r['leader'])['known'][$who] ?? [] : [];
    $plan = convoy_waiter_plan($who, $known);
    $id = $db->insert('v4_convoy_waits', ['run' => $r['id'], 'spot' => $road, 'road' => $road, 'leader' => 0, 'waiter' => $who, 'plan' => convoy_json($plan), 'result' => '']);
    $w = ['id' => $id, 'run' => $r['id'], 'spot' => $road, 'road' => $road, 'leader' => 0, 'waiter' => $who, 'gang' => 0, 'share' => 'none', 'plan' => $plan, 'state' => 'wait', 'named' => 1, 'result' => [], 'ended' => 0, 'crew' => []];
    $r['waits'][$id] = $w;
    $line = convoy_words()['waiters'][$who][($known[0] ?? 0) === 0 ? 11 : (($known[1] ?? 0) > ($known[2] ?? 0) ? 13 : (($known[2] ?? 0) > 0 ? 14 : 12))] ?? '';
    convoy_tell($r, $at, 'met', $line . ($sent !== null && $sent[1] === $who && $sent[0] === $r['leg'] ? ' "' . convoy_words()['hauliers'][$sent[2]][0] . ' sent us," somebody says. "You will know why."' : ''));
    convoy_hold($r, $w, $at);
}

/** Two plans meet. */
function convoy_hold(array &$r, array $w, int $at): void
{
    global $db;
    $p = $r['plan'];
    $road = $w['road'];
    $city = convoy_towns()[MCC_CONVOY_ROADS[$road]['ends'][0]]['id'] ?? 1;
    $fight = convoy_fight(convoy_line_up($p['cars']), $w['plan'], ['road' => $road, 'ahead' => $p['ahead'] || $r['luck']['warn'], 'lie' => $p['orders']['lie'], 'cn' => $r['luck']['nerve'], 'rn' => ($w['plan']['nerve'] ?? 0) + (count($w['crew']) > 1 ? 1 : 0),
        'dark' => in_array(art_phase($at), ['night', 'dusk'], true), 'fog' => weather_at($city, $at)['as'] === 'fog' || ($road === 'moor' && random_int(1, 3) === 1)]);
    $r = ['state' => 'hold', 'fight' => $fight, 'wait' => $w['id'], 'c_move' => '', 'r_move' => '', 'c_miss' => $r['crew'] && $p['ask'] ? 0 : 1, 'r_miss' => $w['crew'] ? 0 : 1, 'due' => $at + MCC_CONVOY_FIRST] + $r;
    if ($r['c_miss'] && $r['r_miss']) {
        $r['due'] = $at;
    }
    $db->exec("UPDATE `v4_convoy_waits` SET `state` = 'hold' WHERE `id` = ?", [$w['id']]);
    $r['waits'][$w['id']]['state'] = 'hold';
    $r['luck'] = ['warn' => 0, 'nerve' => 0, 'hit' => 1] + $r['luck'];
    foreach (array_keys($r['crew']) as $uid) {
        event_add($uid, 'Your lorries have been stopped at ' . e(convoy_place($road)) . '. ' . ($p['ask'] ? 'You have ' . intdiv(MCC_CONVOY_FIRST, 60) . " minutes before they do as they were told. " : '') . "<a href='convoy.php'>Go to them</a>");
    }
    foreach (array_keys($w['crew']) as $uid) {
        event_add($uid, 'They are coming. It is them, at ' . e(convoy_place($road)) . '. You have ' . intdiv(MCC_CONVOY_FIRST, 60) . " minutes before it goes the way you planned it. <a href='convoy.php'>Now</a>");
    }
    convoy_touch();
}

/** One moment of it, when both have chosen or the time is up. */
function convoy_moment(array &$r, int $at): void
{
    $w = $r['waits'][$r['wait']] ?? null;
    if ($w === null) {
        $r = ['state' => 'road', 'time0' => $at, 'fight' => []] + $r;
        convoy_next($r);
        return;
    }
    $s = $r['fight'];
    $c = $r['c_move'];
    $x = $r['r_move'];
    $r['c_miss'] = $c !== '' ? 0 : $r['c_miss'] + 1;
    $r['r_miss'] = $x !== '' ? 0 : $r['r_miss'] + 1;
    convoy_turn($s, $x !== '' ? $x : convoy_think_r($s, $w['plan']), $c !== '' ? $c : convoy_think_c($s, $r['plan']['orders']));
    $r = ['fight' => $s, 'c_move' => '', 'r_move' => ''] + $r;
    if ($s['over'] !== '') {
        convoy_parted($r, $w, $at);
        return;
    }
    $r['due'] = $r['c_miss'] && $r['r_miss'] ? $at : $at + MCC_CONVOY_THINK;
    convoy_touch();
}

/** Say what to do at this moment of a hold-up. $turn: which moment it was meant for. */
function convoy_press(int $userid, string $key, int $turn, string $move): ?string
{
    return convoy_locked($key, function (array &$r) use ($userid, $turn, $move): ?string {
        [$side, $w] = convoy_side($r, $userid);
        if ($r['state'] !== 'hold' || $side === '' || ($side === 'r' && $w['id'] !== $r['wait'])) {
            return $side === '' ? 'Nobody asked you.' : 'It is over.';
        }
        if ($turn !== $r['fight']['turn']) {
            return 'That moment has gone. This is another one.';
        }
        if (!isset(($side === 'c' ? convoy_moves_c($r['fight']) : convoy_moves_r($r['fight']))[$move])) {
            return 'You cannot do that now.';
        }
        $mine = $side . '_move';
        if ($r[$mine] !== '') {
            return 'It has been said. Now you wait for them.';
        }
        $r[$mine] = $move;
        $other = $side === 'c' ? 'r' : 'c';
        if ($r["{$other}_move"] !== '' || $r["{$other}_miss"] > 0) {
            convoy_moment($r, time());
            convoy_catch_up($r, time());
        }
        convoy_touch($r['due']);
        return null;
    });
}

/** What a line of a hold-up says to one side: 'c' or 'r'. */
function convoy_told(array $line, string $side, array $r): string
{
    [, $what, $car, $n, $v] = $line;
    $say = convoy_words()['log'][$what][$side] ?? [];
    $text = $say ? $say[$v % count($say)] : '';
    return convoy_fill(strtr($text, ['{n}' => $car > 0 ? convoy_nth($car) : 'last', '{to}' => convoy_nth(max(1, $n)), '{pct}' => (string)$n, '{place}' => convoy_place($r['fight']['road'])]), $r, max(1, $car));
}

/** It is over, one way or another: share out what they got, and see who is hurt. The wait's state says that this happens once. */
function convoy_parted(array &$r, array $w, int $at): void
{
    global $db;
    $s = $r['fight'];
    $haul = convoy_after($r['plan']['cars'], $s);
    $place = convoy_place($w['road']);
    $names = convoy_words();
    $crew = $w['crew'];
    ksort($crew);
    $named = $w['leader'] === 0 || random_int(1, 100) <= 12 + 22 * $s['sat'] + ($s['over'] === 'law' ? 25 : 0) ? 1 : 0;
    $who = $w['leader'] === 0 ? $names['waiters'][$w['waiter']][0] : ($named && $crew ? $crew[$w['leader']]['username'] . (count($crew) > 1 ? ' and others' : '') : 'persons unknown');
    $pays = [];
    if ($crew) {
        $puts = array_column($r['crew'], 'put');
        $cap = $r['crew'] ? max(array_column($r['crew'], 'level')) : 0;
        $again = $r['leader'] > 0 && $db->value("SELECT 1 FROM `v4_convoy_waits` AS `w` INNER JOIN `v4_convoy_runs` AS `r` ON `r`.`id` = `w`.`run` WHERE `w`.`leader` = ? AND `w`.`ended` > ? AND `r`.`leader` = ? AND `w`.`id` <> ? AND `w`.`state` = 'done' AND `w`.`spot` IS NOT NULL LIMIT 1", [$w['leader'], $at - 7 * 86400, $r['leader'], $w['id']]) !== null;
        $pays = $r['slot'] === null && !$puts ? array_fill_keys(array_keys($crew), 0) : array_combine(array_keys($crew), convoy_loot(array_column($crew, 'level'), $haul, $puts, $cap, $again));
    }
    foreach ($crew as $uid => $c) {
        $pay = $pays[$uid];
        $exp = (int)bonus_apply(max(2, intdiv($pay, 8)), $uid, 'exp_gain');
        convoy_pay($uid, $pay, 'something off a lorry, at ' . $place);
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $uid]);
        $me = convoy_me($uid);
        $known = $me['known'];
        if ($r['slot'] !== null && $haul > 0) {
            $known[$r['haulier']] = [($known[$r['haulier']][0] ?? 0) + 1, $at];
        }
        $db->exec('UPDATE `v4_convoy_players` SET `wait` = 0, `robbed` = `robbed` + ?, `known` = ? WHERE `userid` = ?', [$haul > 0 ? 1 : 0, convoy_json($known), $uid]);
        $db->exec('UPDATE `v4_convoy_crew` SET `paid` = ? WHERE `run` = ? AND `userid` = ?', [$pay, $r['id'], $uid]);
        if ($haul > 0) {
            progress_add($uid, 'heists');
            progress_add($uid, 'heist_money', $pay);
        }
        heat_add($uid, $named ? 20 : 9, 'stopped some lorries at ' . $place);
        event_add($uid, ($haul > 0 ? "You came away from {$place} with {$haul}% of a load, worth " . money_formatter($pay) . ' to you.' : 'You came away from ' . e($place) . ' with nothing.') . ($named ? ' Somebody knew your face.' : '') . " <a href='convoy.php?r=" . convoy_key($r) . "'>How it went</a>");
    }
    $result = ['over' => $s['over'], 'pct' => $haul, 'pay' => $pays];
    $db->exec("UPDATE `v4_convoy_waits` SET `state` = 'done', `named` = ?, `result` = ?, `ended` = ? WHERE `id` = ?", [$named, convoy_json($result), $at, $w['id']]);
    $r['waits'][$w['id']] = ['state' => 'done', 'named' => $named, 'result' => $result] + $r['waits'][$w['id']];
    // the drivers, who were there
    $beat = in_array($s['over'], ['through', 'beaten', 'fooled'], true);
    $yard = $r['leader'] > 0 ? $r['plan']['cars'] : [];
    foreach ($yard as $i => $c) {
        $line = match (true) {
            $s['hurt'] === $i => "Went for {$who} at {$place}, and was some days in bed.",
            $s['cars'][$i]['st'] === 'taken' => "Stood at {$place} and watched {$c['name']} being driven away.",
            $s['over'] === 'through' => "Drove straight through {$who} at {$place}.",
            $beat => "Saw {$who} off at {$place}.",
            $s['cars'][$i]['st'] === 'gone' => "Got away at {$place} while they were busy.",
            default => "Was stopped by {$who} at {$place}.",
        };
        convoy_tale('drivers', $c['driver'], $line, $at);
        $nerve = $s['hurt'] === $i ? (random_int(1, 100) <= 30 ? 1 : -1) : ($beat && random_int(1, 100) <= 40 ? 1 : ($s['nc'] <= 0 && random_int(1, 100) <= 40 ? -1 : 0));
        $db->exec('UPDATE `v4_convoy_drivers` SET `nerve` = GREATEST(1, LEAST(5, CAST(`nerve` AS SIGNED) + ?)), `out_until` = GREATEST(`out_until`, ?) WHERE `id` = ?', [$nerve, $s['hurt'] === $i ? $at + 129600 : 0, $c['driver']]);
        if ($s['broke'] === $i || $s['cars'][$i]['st'] === 'taken') {
            convoy_tale('lorries', $c['lorry'], $s['cars'][$i]['st'] === 'taken' ? "Taken at {$place}. Found the next day in a field, with the seat pushed back." : 'Came home from ' . $place . ' with ' . $names['scars'][random_int(0, count($names['scars']) - 1)] . '.', $at);
        }
        $db->exec('UPDATE `v4_convoy_lorries` SET `stopped` = `stopped` + 1, `out_until` = GREATEST(`out_until`, ?) WHERE `id` = ?', [$s['cars'][$i]['st'] === 'taken' ? $at + 43200 : 0, $c['lorry']]);
    }
    foreach (array_keys($r['crew']) as $uid) {
        if ($w['leader'] === 0) {                              // the characters remember
            $known = convoy_me($uid)['known'];
            $k = $known[$w['waiter']] ?? [0, 0, 0];
            $known[$w['waiter']] = [$k[0] + 1, $k[1] + ($haul === 0 ? 1 : 0), $k[2] + ($haul > 0 ? 1 : 0)];
            $db->exec('UPDATE `v4_convoy_players` SET `known` = ?, `beat` = `beat` + ? WHERE `userid` = ?', [convoy_json($known), $haul === 0 ? 1 : 0, $uid]);
        } else {
            $db->exec('UPDATE `v4_convoy_players` SET `quiet_until` = GREATEST(`quiet_until`, ?), `beat` = `beat` + ? WHERE `userid` = ?', [$haul > 0 ? $at + MCC_CONVOY_QUIET : 0, $haul === 0 ? 1 : 0, $uid]);
        }
    }
    convoy_tell($r, $at, 'hold', match (true) {
        $haul > 0 => ucfirst($who) . " had {$haul}% of it at {$place}.",
        $s['over'] === 'through' => ucfirst($who) . " tried to stop it at {$place}, and jumped into a ditch.",
        default => ucfirst($who) . " tried it at {$place}, and went home with nothing.",
    });
    $city = convoy_towns()[MCC_CONVOY_ROADS[$w['road']]['ends'][0]]['id'] ?? 0;
    $them = $r['slot'] !== null ? $names['hauliers'][$r['haulier']][0] : 'some lorries nobody will own to';
    $lead = $crew[$w['leader']]['userid'] ?? 0;
    if ($crew && $haul >= 30) {
        wire_post('heist', $named ? $lead : 0, ($named ? '' : 'Persons unknown ') . "stopped {$them} at {$place} and did not go home with empty hands", $city);
    } elseif ($crew && $haul === 0 && $named) {
        wire_post('heist', $lead, "lay all night in the wet at {$place} for {$them}, and got nothing", $city);
    }
    if ($lead > 0 && $r['leader'] > 0 && $haul >= MCC_WAR_LORRY) {                             // in a war between their gangs it scores (GangWar.php)
        gang_war_side('lorry', (int)$crew[$w['leader']]['gang_now'], (int)($r['crew'][$r['leader']]['gang_now'] ?? 0), $w['leader'], $r['leader'], $city);
    }
    $r = ['state' => 'road', 'time0' => $at + MCC_CONVOY_PICKUP, 'c_move' => '', 'r_move' => ''] + $r;
    convoy_next($r);
    convoy_touch();
}

/** Give the lorries and drivers of a run back to their yard. */
function convoy_release(array $r, int $at, bool $drove): void
{
    global $db;
    if ($r['leader'] === 0) {
        return;
    }
    $minutes = convoy_minutes($r['plan']['way']);
    foreach ($r['plan']['cars'] as $c) {
        $t = convoy_words()['tempers'][$c['temper']];
        $wear = $drove ? max(1, 2 * count($r['plan']['way']) + ($c['wear'] ?? 0) + ($t[5] < 0 ? 2 : ($t[5] > 3 ? -1 : 0))) : 0;
        $db->exec('UPDATE `v4_convoy_lorries` SET `run` = 0, `sound` = GREATEST(5, CAST(`sound` AS SIGNED) - ?), `miles` = `miles` + ?, `runs` = `runs` + ? WHERE `id` = ? AND `run` = ?', [$wear, $drove ? intdiv($minutes, 2) : 0, $drove ? 1 : 0, $c['lorry'], $r['id']]);
        $db->exec('UPDATE `v4_convoy_drivers` SET `run` = 0, `runs` = `runs` + ? WHERE `id` = ? AND `run` = ?', [$drove ? 1 : 0, $c['driver'], $r['id']]);
        if (!$drove) {
            continue;
        }
        $d = $db->row('SELECT `runs`, `road` FROM `v4_convoy_drivers` WHERE `id` = ?', [$c['driver']]);
        if ($d !== null && in_array((int)$d['runs'], [2, 6, 13, 24], true) && (int)$d['road'] < 5) {
            $db->exec('UPDATE `v4_convoy_drivers` SET `road` = `road` + 1 WHERE `id` = ?', [$c['driver']]);
            convoy_tale('drivers', $c['driver'], 'Knows the roads better than last month.', $at);
        }
    }
}

/** The other end. Everybody is paid for what is still on it. */
function convoy_arrive(array &$r, int $at): void
{
    global $db;
    $kept = max(0, min(100, array_sum(array_column($r['plan']['cars'], 'load'))));
    foreach ($r['waits'] as $w) {                              // whoever is still lying somewhere
        if ($w['state'] === 'wait') {
            convoy_go_home($r, $w, $w['crew'], in_array($w['road'], $r['plan']['decoy'], true) ? 'decoy' : 'vain', $at);
        }
    }
    $r = ['state' => 'done', 'due' => 0, 'ended' => $at, 'ev' => []] + $r;
    $r['result'] = ['kept' => $kept, 'late' => $r['luck']['late'], 'players' => []];
    if ($r['leader'] === 0) {
        convoy_touch();
        return;
    }
    $crew = $r['crew'];
    ksort($crew);
    $where = convoy_towns()[$r['dest']]['id'] ?? 0;
    $vault = 0;
    foreach ($crew as $uid => $c) {
        $g = $r['gang'] > 0 && $c['gang_now'] === $r['gang'];
        $p = convoy_wage($c['put'], $c['costs'], $r['margin'], $kept, $r['luck']['late'], (float)$r['luck']['cash'], (bool)$r['plan']['insured'], $g);
        $exp = (int)bonus_apply(max(2, intdiv(max(0, $p['won']), 8)), $uid, 'exp_gain');
        convoy_pay($uid, $p['home'], 'a load delivered, ' . convoy_called($r));
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $uid]);
        $db->exec('UPDATE `v4_convoy_players` SET `run` = 0, `runs` = `runs` + 1, `clean` = `clean` + ? WHERE `userid` = ?', [$kept === 100 ? 1 : 0, $uid]);
        $db->exec('UPDATE `v4_convoy_crew` SET `paid` = ? WHERE `run` = ? AND `userid` = ?', [$p['won'], $r['id'], $uid]);
        $vault += $p['vault'];
        living_deed($uid, 'ship', 1, convoy_town($r['dest']));
        $kept < 1 || progress_add($uid, 'roads');
        if ($g) {
            turf_add($where, $r['gang'], MCC_TURF_ALSO['load'], null, (int)$uid);
        }
        $r['result']['players'][$uid] = $p + ['exp' => $exp];
        event_add($uid, 'Your lorries are in ' . e(convoy_town($r['dest'])) . ", with {$kept}% of the load. " . ($p['won'] >= 0 ? 'You are ' . money_formatter($p['won']) . ' up on it.' : 'You are ' . money_formatter(-$p['won']) . ' down on it.') . " <a href='convoy.php?r={$r['id']}'>The whole night</a>");
    }
    convoy_release($r, $at, true);
    if ($vault > 0) {
        vault_why('take', $r['leader']);
        if (vault_give($r['gang'], $vault)) {
            gang_log($r['gang'], 'The lorries came in from ' . e(convoy_town($r['origin'])) . " with {$kept}% of their load. " . money_formatter($vault) . ' went to the vault for the use of the yard.');
        }
    }
    if ($kept > 0 && $crew) {
        market_push($r['good'], $where, -0.01);
        market_push($r['good'], convoy_towns()[$r['origin']]['id'] ?? 0, 0.01);
    }
    convoy_tell($r, $at, 'end', $kept === 100 ? 'In at ' . date('H:i', $at) . ', with all of it, and time for breakfast.' : ($kept > 0 ? 'In at ' . date('H:i', $at) . ", with {$kept}% of it." : 'In at ' . date('H:i', $at) . ', very light.'));
    convoy_touch();
}

/** Called with the player's row on every page (it hangs on the skyline's list, and says nothing there). Costs nothing until something is due. */
function convoy_watch(array $ir): string
{
    global $set;
    if ((int)($set['engine_convoy_due'] ?? PHP_INT_MAX) <= time()) {
        convoy_tick();
    }
    return '';
}

/** Everything that has come due on the roads, one run at a time. */
function convoy_tick(?int $now = null): bool
{
    global $db, $set;
    $now ??= time();
    $due = $set['engine_convoy_due'] ?? null;
    if ($due === null || (int)$due > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_convoy_due' AND `conf_value` = ?", [(string)($now + 20), (string)$due]) !== 1) {
        return false;
    }
    $asked = $db->num_queries;
    $later = $now + 3600;
    foreach ($db->all("SELECT `id` FROM `v4_convoy_runs` WHERE `state` IN ('plan', 'road', 'ask', 'hold') AND `due` <= ? ORDER BY `due` LIMIT 12", [$now]) as $x) {
        $wait = convoy_quietly((int)$x['id'], fn (): ?string => convoy_locked((string)$x['id'], fn (array &$r): ?string => null));
        if ($wait > 0) {                                       // it would not go: leave it alone for a while, and the others do not wait for it
            $later = min($later, $now + $wait);
            $wait < 60 || $db->exec('UPDATE `v4_convoy_runs` SET `due` = ? WHERE `id` = ?', [$now + $wait, (int)$x['id']]);
        }
    }
    random_int(1, 20) > 1 || $db->exec("DELETE FROM `v4_convoy_signs` WHERE `at` < ? LIMIT 200", [$now - 7 * 86400]);
    $next = (int)$db->value("SELECT MIN(`due`) FROM `v4_convoy_runs` WHERE `state` IN ('plan', 'road', 'ask', 'hold')", [], 0);
    $set['engine_convoy_due'] = max($now + 1, min($later, $next > 0 ? $next : $later));
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_convoy_due'", [(string)$set['engine_convoy_due']]);
    $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $db->num_queries - $asked;     // the roads' work, not the page's (header.php)
    return true;
}

/** Do the work on one run without its trouble becoming the page's or another run's. Returns the seconds to leave it alone: 0 when all went well. */
function convoy_quietly(int $id, callable $do): int
{
    $was = $GLOBALS['mcc_db_throw'] ?? false;
    $GLOBALS['mcc_db_throw'] = true;
    try {
        $do();
        return 0;
    } catch (Throwable $e) {
        if (str_starts_with($e->getMessage(), '1205') || str_starts_with($e->getMessage(), '1213')) {
            return 2;                                          // somebody else had hold of it. That is ordinary
        }
        error_note("The night roads, run {$id}: " . $e->getMessage(), 'Line executed: ' . $e->getFile() . ':' . $e->getLine(), error_trace($e->getTrace()));
        return MCC_CONVOY_AGAIN;
    } finally {
        $GLOBALS['mcc_db_throw'] = $was;
    }
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'convoy_watch');
