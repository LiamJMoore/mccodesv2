<?php
declare(strict_types=1);

/**
 * LMCodes: the Port, on paper. Finding out what is in a container, buying shares in one, sending your own goods, the
 * shed, and a word with customs. (engine/mods/Port.php has the ships; PortWork.php has the jobs done in the dark.)
 *
 * Nobody is told what is in a container. The paper names a trade good, and is right for a bit over half of them. A walk
 * along the quay shows two signs, a clerk says whether the paper is straight (and is wrong one time in seven), a diver
 * or a friend in customs knows. The page adds up what a player has with the same tables that place the signs
 * (port_guess), so its odds are the real ones.
 *
 * Everything here goes through port_do(): the player's row is locked first, then the call, the container, their share.
 */
const MCC_PORT_KNOW = ['signs' => 1, 'clerk' => 2, 'truth' => 4, 'list' => 8];         // bits of what a player knows about a container
const MCC_PORT_WALK = 4;                   // percent of full energy to walk along a ship and look
const MCC_PORT_CLERK = [0.35, 86];         // what the clerk wants, in loads, and how often in a hundred he is right
const MCC_PORT_DIVER = 0.9;                // loads, to be told what is in both of the containers below deck
const MCC_PORT_FRIEND = 3;                 // standing with customs before anybody there will talk to you, and it uses up...
const MCC_PORT_FRIEND_COST = 2;            // ...this much of it. Or Sergeant Quill's trust:
const MCC_PORT_FRIEND_QUILL = 6;
const MCC_PORT_SHARE = 1.5;                // loads, for a share
const MCC_PORT_SHARES_BOX = 4;             // one player, one container
const MCC_PORT_SHARES_DAY = 6;
const MCC_PORT_TIPS_DAY = 2;
const MCC_PORT_TIP_PAYS = 0.7;             // loads, for a word that turns out to be true
const MCC_PORT_TIP_FINE = 0.5;             // and for one that does not
const MCC_PORT_FENCE = 55;                 // percent of what a load is worth, from the fence on the quay
const MCC_PORT_CREW_PAYS = 70;             // from the crew that is buying today, for contraband only
const MCC_PORT_AGENT = 85;                 // from an agent at the other end, if it gets there
const MCC_PORT_FREIGHT = 8;                // percent of what the goods will fetch, to send them
const MCC_PORT_CAR_PAYS = [88, 118];       // percent of the fence's price for a cold car: anywhere, and where that body is wanted
const MCC_PORT_SHED = 40;                  // loads a shed holds in one harbour

/** A player's name down there. The counts are today's. Read without the lock it also says whether they are `busy` with a job. */
function port_me(int $userid, bool $lock = false): array
{
    global $db;
    $sql = $lock ? 'SELECT * FROM `v4_port_me` WHERE `userid` = ? FOR UPDATE'
        : "SELECT `m`.*, EXISTS (SELECT 1 FROM `v4_port_jobs` AS `j` WHERE `j`.`userid` = `m`.`userid` AND `j`.`state` = 'on') AS `busy` FROM `v4_port_me` AS `m` WHERE `m`.`userid` = ?";
    $m = $db->row($sql, [$userid]);
    if ($m === null) {
        $db->exec("INSERT IGNORE INTO `v4_port_me` (`userid`, `habits`) VALUES (?, '')", [$userid]);
        $m = $db->row($sql . ($lock ? '' : ' FOR UPDATE'), [$userid]);          // made this instant by another of their windows: only a locking read sees that
    }
    foreach ($m as $k => $v) {
        $m[$k] = in_array($k, ['habits', 'day'], true) ? $v : (int)$v;
    }
    $m['habits'] = json_decode((string)$m['habits'], true) ?: [];
    if ($m['day'] !== date('Y-m-d')) {
        $m['jobs'] = $m['tips'] = $m['shares'] = $m['pilots'] = 0;
    }
    return $m;
}

/**
 * One piece of business. The player is locked first, so their requests take turns. $work gets the user and their
 * port_me() row, and returns an array when it worked, or a sentence saying why not, in which case nothing it did is kept.
 */
function port_do(int $userid, callable $work): array|string
{
    global $db;
    $said = 'Nothing happened.';
    $db->attempt(function () use ($db, $userid, $work, &$said): bool {
        $u = $db->row('SELECT `userid`, `username`, `level`, `location`, `jail`, `hospital`, `money`, `maxenergy`, `maxbrave` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($u === null || (int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            $said = 'You are in no position to do that.';
            return false;
        }
        $said = $work(['level' => (int)$u['level'], 'location' => (int)$u['location'], 'maxenergy' => (int)$u['maxenergy'], 'maxbrave' => (int)$u['maxbrave']] + $u, port_me($userid, true));
        return is_array($said);
    });
    return $said;
}

/** Add one to one of today's counts, if it is under $most. For use inside port_do(). */
function port_count(int $userid, string $what, int $by, int $most): bool
{
    global $db;
    $day = date('Y-m-d');
    $db->exec('UPDATE `v4_port_me` SET `day` = ?, `jobs` = 0, `tips` = 0, `shares` = 0, `pilots` = 0 WHERE `userid` = ? AND `day` <> ?', [$day, $userid, $day]);
    return $db->exec("UPDATE `v4_port_me` SET `{$what}` = `{$what}` + ? WHERE `userid` = ? AND `{$what}` + ? <= ?", [$by, $userid, $by, $most]) === 1;       // $what is one of our own names
}

function port_customs(int $userid, int $by): void
{
    global $db;
    port_me($userid);
    $db->exec('UPDATE `v4_port_me` SET `customs` = GREATEST(-10, LEAST(10, `customs` + ?)) WHERE `userid` = ?', [$by, $userid]);
}

function port_earned(int $userid, int $money): void
{
    global $db;
    if ($money > 0) {
        port_me($userid);
        $db->exec('UPDATE `v4_port_me` SET `earned` = `earned` + ? WHERE `userid` = ?', [$money, $userid]);
    }
}

// ---------------------------------------------------------------- habits: customs notice what you always do

const MCC_PORT_HABIT = [5, 20, 20];        // points against you for each time, the most of them, and the hours it takes to forget one

/** How many times lately, by their count. */
function port_habit(array $me, string $key, ?int $now = null): int
{
    [$n, $at] = $me['habits'][$key] ?? [0, 0];
    return max(0, $n - intdiv(($now ?? time()) - $at, MCC_PORT_HABIT[2] * 3600));
}

function port_habit_points(array $me, string $key): int
{
    return -min(MCC_PORT_HABIT[1], MCC_PORT_HABIT[0] * port_habit($me, $key));
}

function port_habit_add(int $userid, array $me, string $key): void
{
    global $db;
    $all = array_filter($me['habits'], fn (array $h): bool => $h[1] > time() - 6 * 86400);
    $all[$key] = [min(6, port_habit($me, $key) + 1), time()];
    $db->exec('UPDATE `v4_port_me` SET `habits` = ? WHERE `userid` = ?', [json_encode($all), $userid]);
}

// ---------------------------------------------------------------- finding out

/** A call with its containers and what this player knows and holds: rows of v4_port_boxes with 'bits' and 'mine' added, by slot. */
function port_call(int $id, int $userid): ?array
{
    global $db;
    $c = $db->row('SELECT * FROM `v4_port_calls` WHERE `id` = ?', [$id]);
    if ($c === null || !isset(MCC_PORT_SHIPS[(int)$c['ship']])) {
        return null;
    }
    $c = array_map(fn ($v) => is_numeric($v) ? (int)$v : $v, $c);
    $c['boxes'] = array_column($db->all('SELECT `b`.*, COALESCE(`k`.`bits`, 0) AS `bits`, COALESCE(`s`.`n`, 0) AS `mine` FROM `v4_port_boxes` AS `b` LEFT JOIN `v4_port_known` AS `k` ON `k`.`box` = `b`.`id` AND `k`.`userid` = ?
        LEFT JOIN `v4_port_shares` AS `s` ON `s`.`box` = `b`.`id` AND `s`.`userid` = ? WHERE `b`.`call_id` = ? ORDER BY `b`.`slot`', [$userid, $userid, $id]), null, 'slot');
    return $c;
}

function port_in_hold(array $box): bool
{
    return (int)$box['slot'] > MCC_PORT_SLOTS - MCC_PORT_HOLD;
}

/** What the clerk tells this player about a container: true for "the paper is straight". He is sure of himself either way, and never changes his story. */
function port_clerk_says(array $box, int $userid): bool
{
    return ($box['kind'] === 'goods') === (port_random("clerk|{$box['id']}|{$userid}")(1, 100) <= MCC_PORT_CLERK[1]);
}

/** The odds on what is in a container, from what the player knows: ['goods', 'contra', 'odd'] in percent, adding up to 100. */
function port_guess(array $box, int $ship, int $userid): array
{
    $bits = (int)$box['bits'];
    if (($bits & MCC_PORT_KNOW['truth']) || (string)$box['state'] === 'seized') {
        return ['goods' => $box['kind'] === 'goods' ? 100 : 0, 'contra' => $box['kind'] === 'contra' ? 100 : 0, 'odd' => $box['kind'] === 'odd' ? 100 : 0];
    }
    [, , $contra, $odd] = MCC_PORT_TEMPERS[MCC_PORT_SHIPS[$ship][5]];
    $p = [100 - $contra - $odd, $contra, $odd];
    foreach ([0, 1, 2] as $i) {
        if ($bits & MCC_PORT_KNOW['signs']) {
            $p[$i] *= MCC_PORT_SIGNS['a'][$box['sign_a']][1][$i] * MCC_PORT_SIGNS['b'][$box['sign_b']][1][$i] / 100;
        }
        if ($bits & MCC_PORT_KNOW['clerk']) {
            $p[$i] *= port_clerk_says($box, $userid) === ($i === 0) ? MCC_PORT_CLERK[1] / 100 : 1 - MCC_PORT_CLERK[1] / 100;
        }
    }
    $sum = array_sum($p);
    $goods = (int)round(100 * $p[0] / $sum);
    $contra = min(100 - $goods, (int)round(100 * $p[1] / $sum));
    return ['goods' => $goods, 'contra' => $contra, 'odd' => 100 - $goods - $contra];
}

function port_learn(int $userid, array $boxes, int $bits): void
{
    global $db;
    foreach ($boxes as $id) {
        $db->run('INSERT INTO `v4_port_known` (`userid`, `box`, `bits`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `bits` = `bits` | VALUES(`bits`)', [$userid, $id, $bits]);
    }
}

/** A ship lying where the player is, locked, or a sentence. For use inside port_do(). */
function port_alongside(int $call, array $u): array|string
{
    global $db;
    $c = $db->row('SELECT * FROM `v4_port_calls` WHERE `id` = ? FOR UPDATE', [$call]);
    if ($c === null || !isset(MCC_PORT_SHIPS[(int)$c['ship']])) {
        return 'There is no such ship.';
    }
    $ship = 'The ' . MCC_PORT_SHIPS[(int)$c['ship']][0];
    if ((int)$c['city'] !== $u['location']) {
        return "{$ship} is not in this harbour, and you are not in hers.";
    }
    return $c['state'] !== 'in' || (int)$c['leaves'] <= time() ? ($c['state'] === 'due' ? "{$ship} is not in yet." : "{$ship} has sailed.") : $c;
}

/** Walk along a ship and look at the containers on her deck. */
function port_walk(int $userid, int $call): array|string
{
    global $db;
    return port_do($userid, function (array $u) use ($db, $userid, $call): array|string {
        $c = port_alongside($call, $u);
        if (is_string($c)) {
            return $c;
        }
        $ids = array_column($db->all('SELECT `b`.`id` FROM `v4_port_boxes` AS `b` LEFT JOIN `v4_port_known` AS `k` ON `k`.`box` = `b`.`id` AND `k`.`userid` = ? WHERE `b`.`call_id` = ? AND `b`.`slot` <= ? AND COALESCE(`k`.`bits`, 0) & 1 = 0',
            [$userid, $call, MCC_PORT_SLOTS - MCC_PORT_HOLD]), 'id');
        if (!$ids) {
            return 'You have had your look. Another would only be loitering.';
        }
        $cost = port_walk_cost($u['maxenergy']);
        if (!bar_spend($userid, 'energy', $cost)) {
            return "It is a long quay, and it takes {$cost} energy.";
        }
        port_learn($userid, $ids, MCC_PORT_KNOW['signs']);
        return ['energy' => -$cost];
    });
}

function port_walk_cost(int $maxenergy): int
{
    return max(1, (int)ceil($maxenergy * MCC_PORT_WALK / 100));
}

/** Ask the clerk, send a diver down, or have a word with somebody in customs. $box is 0 for the diver. */
function port_ask(int $userid, int $call, int $box, string $who): array|string
{
    global $db;
    $quill = $who === 'friend' ? (phone_contacts($userid)['quill']['trust'] ?? 0) : 0;
    $out = port_do($userid, function (array $u, array $me) use ($db, $userid, $call, $box, $who, $quill): array|string {
        $c = port_alongside($call, $u);
        if (is_string($c)) {
            return $c;
        }
        if ($who === 'diver') {
            $ids = $db->all("SELECT `b`.`id` FROM `v4_port_boxes` AS `b` LEFT JOIN `v4_port_known` AS `k` ON `k`.`box` = `b`.`id` AND `k`.`userid` = ? WHERE `b`.`call_id` = ? AND `b`.`slot` > ? AND COALESCE(`k`.`bits`, 0) & 4 = 0",
                [$userid, $call, MCC_PORT_SLOTS - MCC_PORT_HOLD]);
            if (!$ids) {
                return 'You know what is down there already.';
            }
            if (in_array(port_sea($u['location'])['key'], ['storm'], true)) {
                return 'Nobody is going under a hull in this.';
            }
            $cost = port_price($u['level'], MCC_PORT_DIVER);
            if (!wallet_take($userid, 'money', $cost)) {
                return 'The diver wants ' . money_formatter($cost) . ' before she gets wet.';
            }
            port_learn($userid, array_column($ids, 'id'), MCC_PORT_KNOW['truth']);
            return ['money' => -$cost];
        }
        $b = $db->row('SELECT `b`.*, COALESCE(`k`.`bits`, 0) AS `bits` FROM `v4_port_boxes` AS `b` LEFT JOIN `v4_port_known` AS `k` ON `k`.`box` = `b`.`id` AND `k`.`userid` = ? WHERE `b`.`id` = ? AND `b`.`call_id` = ?', [$userid, $box, $call]);
        $bit = MCC_PORT_KNOW[$who === 'clerk' ? 'clerk' : 'list'];
        if ($b === null || ((int)$b['bits'] & $bit)) {
            return 'You have asked that already.';
        }
        if ($who === 'clerk') {
            $cost = port_clerk_price($u['level'], (int)$c['ship']);
            if (!wallet_take($userid, 'money', $cost)) {
                return 'The clerk looks at your hand, then at the clock. He wants ' . money_formatter($cost) . '.';
            }
            port_learn($userid, [$box], $bit);
            return ['money' => -$cost, 'straight' => port_clerk_says($b, $userid)];
        }
        if ($me['customs'] >= MCC_PORT_FRIEND) {
            port_customs($userid, -MCC_PORT_FRIEND_COST);
        } elseif ($quill >= MCC_PORT_FRIEND_QUILL) {
            phone_trust($userid, 'quill', -1);
        } else {
            return 'You have no friend in customs. A tip that turns out to be true makes one.';
        }
        port_learn($userid, [$box], $bit | MCC_PORT_KNOW['truth']);
        return ['opens' => (int)$c['opens'] === (int)$b['slot'], 'searched' => (int)$c['opens'] === 0, 'what' => $b['what']];
    });
    if (is_array($out) && $who === 'clerk' && random_int(1, 100) <= 6) {
        heat_add($userid, 3, 'were seen counting money with a shipping clerk');
    }
    return $out;
}

/** Some captains' clerks come cheaper than others. */
function port_clerk_price(int $level, int $ship): int
{
    return port_price($level, MCC_PORT_CLERK[0] * (['bent' => 0.6, 'strict' => 1.6][MCC_PORT_SHIPS[$ship][5]] ?? 1));
}

// ---------------------------------------------------------------- shares

/** Buy shares in a container. They are taken in one statement, so twelve are twelve however many hands reach for the last. */
function port_buy(int $userid, int $call, int $box, int $n): array|string
{
    global $db;
    return port_do($userid, function (array $u, array $me) use ($db, $userid, $call, $box, $n): array|string {
        $c = port_alongside($call, $u);
        if (is_string($c)) {
            return $c;
        }
        if ($n < 1 || $n > MCC_PORT_SHARES_BOX) {
            return 'Between one and ' . MCC_PORT_SHARES_BOX . '. They like to spread it about.';
        }
        if ($db->exec("UPDATE `v4_port_boxes` SET `shares` = `shares` - ? WHERE `id` = ? AND `call_id` = ? AND `shares` >= ? AND `state` = 'aboard'", [$n, $box, $call, $n]) !== 1) {
            return 'There are not that many left. Somebody was quicker.';
        }
        $has = (int)$db->value('SELECT `n` FROM `v4_port_shares` WHERE `box` = ? AND `userid` = ? FOR UPDATE', [$box, $userid], 0);
        if ($has + $n > MCC_PORT_SHARES_BOX) {
            return 'Nobody holds more than ' . MCC_PORT_SHARES_BOX . " in one container, and you have {$has}.";
        }
        if (!port_count($userid, 'shares', $n, MCC_PORT_SHARES_DAY)) {
            return 'The broker takes ' . MCC_PORT_SHARES_DAY . " a day from one person, and you have bought {$me['shares']}.";
        }
        $cost = port_price($u['level'], MCC_PORT_SHARE) * $n;
        if (!wallet_take($userid, 'money', $cost)) {
            return 'That comes to ' . money_formatter($cost) . ', and you do not have it on you.';
        }
        $db->run('INSERT INTO `v4_port_shares` (`box`, `userid`, `n`, `cost`, `at`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `n` = `n` + VALUES(`n`), `cost` = `cost` + VALUES(`cost`)', [$box, $userid, $n, $cost, time()]);
        $b = $db->row('SELECT `slot`, `shares` FROM `v4_port_boxes` WHERE `id` = ?', [$box]);
        port_talk($u['location'], $userid, 0, "bought {$n} " . ($n === 1 ? 'share' : 'shares') . " in number {$b['slot']} on the " . MCC_PORT_SHIPS[(int)$c['ship']][0]);
        return ['money' => -$cost, 'full' => (int)$b['shares'] === 0, 'lands' => (int)$c['lands'], 'to' => (int)$c['next_city']];
    });
}

// ---------------------------------------------------------------- a word with customs

/** Tell customs about a container. $box 0: about whatever people have sent on the ship themselves, which is only looked at where she lands. */
function port_tip(int $userid, int $call, int $box): array|string
{
    global $db;
    return port_do($userid, function (array $u) use ($db, $userid, $call, $box): array|string {
        $c = port_alongside($call, $u);
        if (is_string($c)) {
            return $c;
        }
        $ship = MCC_PORT_SHIPS[(int)$c['ship']][0];
        if (!port_count($userid, 'tips', 1, MCC_PORT_TIPS_DAY)) {
            return 'Twice in one day is a coincidence. Three times is a job, and they are not hiring.';
        }
        if ($box === 0) {
            if ($db->exec('UPDATE `v4_port_calls` SET `tipster` = ? WHERE `id` = ? AND `tipster` = 0', [$userid, $call]) !== 1) {
                return "They have heard about the {$ship} already.";
            }
            return ['later' => true, 'to' => (int)$c['next_city']];
        }
        $b = $db->row('SELECT * FROM `v4_port_boxes` WHERE `id` = ? AND `call_id` = ? FOR UPDATE', [$box, $call]);
        if ($b === null || $b['state'] !== 'aboard') {
            return 'That one is out of their hands.';
        }
        if ($b['kind'] === 'contra' && port_seize($b + ['city' => $c['city']], "Somebody talked. Customs went straight to number {$b['slot']} on the {$ship}.")) {
            $pays = port_price($u['level'], MCC_PORT_TIP_PAYS);
            wallet_give($userid, 'money', $pays);
            port_earned($userid, $pays);
            port_customs($userid, 1);
            if (random_int(1, 100) <= 60) {
                port_grudge($userid, (int)$b['crew'], -3);
            }
            return ['money' => $pays, 'what' => $b['what'], 'crew' => (int)$b['crew']];
        }
        port_learn($userid, [$box], MCC_PORT_KNOW['truth']);
        port_customs($userid, -2);
        $fine = min((int)$u['money'], port_price($u['level'], MCC_PORT_TIP_FINE));
        wallet_take($userid, 'money', $fine);
        return ['money' => -$fine, 'what' => $b['what']];
    });
}

// ---------------------------------------------------------------- the crews remember

/** Better or worse terms with one of the harbour's crews, -10 to 10. When it gets bad, or good, something comes of it a few days later. */
function port_grudge(int $userid, int $crew, int $by): void
{
    global $db;
    if (!isset(MCC_PORT_CREWS[$crew])) {
        return;
    }
    $db->run('INSERT INTO `v4_port_grudges` (`userid`, `crew`, `score`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `score` = GREATEST(-10, LEAST(10, `score` + VALUES(`score`)))', [$userid, $crew, $by]);
    $db->exec('UPDATE `v4_port_grudges` SET `due` = ? WHERE `userid` = ? AND `crew` = ? AND `due` = 0 AND (`score` <= -3 OR `score` >= 4)', [time() + random_int(30, 80) * 3600, $userid, $crew]);
    $db->exec('UPDATE `v4_port_grudges` SET `due` = 0 WHERE `userid` = ? AND `crew` = ? AND `score` BETWEEN -2 AND 3', [$userid, $crew]);
}

function port_terms(int $userid): array
{
    global $db;
    return array_column($db->all('SELECT `crew`, `score`, `due` FROM `v4_port_grudges` WHERE `userid` = ?', [$userid]), null, 'crew');
}

/** Old scores, settled. Each is taken off the list in the step that settles it. */
function port_grudges(int $now): void
{
    global $db;
    foreach ($db->all('SELECT * FROM `v4_port_grudges` WHERE `due` > 0 AND `due` <= ? ORDER BY `due` LIMIT 20', [$now]) as $g) {
        $db->attempt(function () use ($db, $g): bool {
            [$id, $crew] = [(int)$g['userid'], (int)$g['crew']];
            $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$id]);
            $bad = (int)$g['score'] < 0;
            if ($db->exec('UPDATE `v4_port_grudges` SET `due` = 0, `score` = `score` + ? WHERE `userid` = ? AND `crew` = ? AND `due` = ?', [$bad ? 3 : -4, $id, $crew, $g['due']]) !== 1) {
                return false;
            }
            $name = ucfirst(MCC_PORT_CREWS[$crew][0]);
            $link = " <a href='port.php?at=yours'>The Port</a>";
            if (!$bad) {
                $what = array_keys(MCC_PORT_CONTRA)[random_int(0, count(MCC_PORT_CONTRA) - 1)];
                $city = (int)array_key_first(port_cities());
                port_shed_add($id, $city, $what, 1);
                event_add($id, e("{$name} have left a load of " . lcfirst(MCC_PORT_CONTRA[$what][0]) . ' in your shed at ' . port_name($city) . '. There is a note. It says: "You are all right."') . $link);
                return true;
            }
            $boat = $db->row('SELECT `name`, `hull` FROM `v4_port_boats` WHERE `userid` = ? FOR UPDATE', [$id]);
            $shed = $db->row('SELECT * FROM `v4_port_shed` WHERE `userid` = ? ORDER BY `worth` DESC LIMIT 1 FOR UPDATE', [$id]);
            if ($shed !== null && ($boat === null || random_int(0, 1) === 1)) {
                $n = min(3, (int)$shed['loads']);
                port_shed_take($id, (int)$shed['city'], (string)$shed['what'], $n);
                event_add($id, e("{$name} have been in your shed at " . port_name((int)$shed['city']) . ". {$n} " . ($n === 1 ? 'load' : 'loads') . ' of ' . lcfirst(port_thing($shed['what'])[0]) . ' gone, and the floor swept. They think you owed them.') . $link);
            } elseif ($boat !== null) {
                $db->exec('UPDATE `v4_port_boats` SET `hull` = GREATEST(10, CAST(`hull` AS SIGNED) - 25) WHERE `userid` = ?', [$id]);
                event_add($id, e("Somebody has been at the {$boat['name']} with a boathook. {$name} send their regards.") . $link);
            } else {
                port_customs($id, -2);
                event_add($id, e("{$name} have been telling customs about you. Some of it is even true.") . $link);
            }
            return true;
        });
    }
}

/** Buy a crew a drink, and have it forgotten. */
function port_peace(int $userid, int $crew): array|string
{
    global $db;
    return port_do($userid, function (array $u) use ($db, $userid, $crew): array|string {
        $score = (int)$db->value('SELECT `score` FROM `v4_port_grudges` WHERE `userid` = ? AND `crew` = ? FOR UPDATE', [$userid, $crew], 0);
        if ($score >= 0) {
            return 'They have nothing against you.';
        }
        $cost = port_peace_price($u['level'], $score);
        if (!wallet_take($userid, 'money', $cost)) {
            return 'They want ' . money_formatter($cost) . ' to forget it.';
        }
        $db->exec('UPDATE `v4_port_grudges` SET `score` = 0, `due` = 0 WHERE `userid` = ? AND `crew` = ?', [$userid, $crew]);
        return ['money' => -$cost];
    });
}

function port_peace_price(int $level, int $score): int
{
    return port_price($level, 0.6 * abs($score));
}

// ---------------------------------------------------------------- the shed

/** What is in a player's sheds: [city => [what => ['loads', 'worth' => of all of them together]]]. */
function port_shed(int $userid): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_port_shed` WHERE `userid` = ? AND `loads` > 0 ORDER BY `city`, `what`', [$userid]) as $r) {
        $out[(int)$r['city']][$r['what']] = ['loads' => (int)$r['loads'], 'worth' => (int)$r['worth']];
    }
    return $out;
}

/** Put loads in a player's shed. What they are worth is fixed now, by the player's level and what their name is good for. Returns that. */
function port_shed_add(int $userid, int $city, string $what, int $loads): int
{
    global $db;
    if ($loads < 1 || !isset(port_cities()[$city])) {
        return 0;
    }
    $level = (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $worth = (int)bonus_apply((int)round(port_load($level) * port_thing($what)[1] / 100 * $loads), $userid, 'crime_pay');
    $db->run('INSERT INTO `v4_port_shed` (`userid`, `city`, `what`, `loads`, `worth`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `loads` = `loads` + VALUES(`loads`), `worth` = `worth` + VALUES(`worth`)', [$userid, $city, $what, $loads, $worth]);
    return $worth;
}

/** Take loads out of a shed. Returns what they are worth between them, or null if they are not there. The caller holds the player's row. */
function port_shed_take(int $userid, int $city, string $what, int $loads): ?int
{
    global $db;
    $r = $db->row('SELECT `loads`, `worth` FROM `v4_port_shed` WHERE `userid` = ? AND `city` = ? AND `what` = ? FOR UPDATE', [$userid, $city, $what]);
    if ($r === null || $loads < 1 || (int)$r['loads'] < $loads) {
        return null;
    }
    $worth = intdiv((int)$r['worth'] * $loads, (int)$r['loads']);
    if ((int)$r['loads'] === $loads) {
        $db->exec('DELETE FROM `v4_port_shed` WHERE `userid` = ? AND `city` = ? AND `what` = ?', [$userid, $city, $what]);
    } else {
        $db->exec('UPDATE `v4_port_shed` SET `loads` = `loads` - ?, `worth` = `worth` - ? WHERE `userid` = ? AND `city` = ? AND `what` = ?', [$loads, $worth, $userid, $city, $what]);
    }
    return $worth;
}

/** The crew that is buying in a harbour today. */
function port_buyer(int $city, ?string $day = null): int
{
    return port_random('buyer|' . $city . '|' . ($day ?? date('Y-m-d')))(1, count(MCC_PORT_CREWS));
}

/** Sell loads on the quay, to the fence or ($to 'crew') to the crew that is buying. */
function port_sell(int $userid, string $what, int $loads, string $to): array|string
{
    return port_do($userid, function (array $u) use ($userid, $what, $loads, $to): array|string {
        if ($to === 'crew' && !isset(MCC_PORT_CONTRA[$what])) {
            return 'They only want what they should not have.';
        }
        $worth = port_shed_take($userid, $u['location'], $what, $loads);
        if ($worth === null) {
            return 'You do not have that many here.';
        }
        $pays = intdiv($worth * ($to === 'crew' ? MCC_PORT_CREW_PAYS : MCC_PORT_FENCE), 100);
        wallet_give($userid, 'money', $pays);
        port_earned($userid, $pays);
        $crew = port_buyer($u['location']);
        if ($to === 'crew' && $loads >= 2) {
            port_grudge($userid, $crew, 1);
        }
        return ['money' => $pays, 'crew' => $crew];
    });
}

// ---------------------------------------------------------------- sending your own

/** What a crate will fetch at the other end: the trading post's own price there, now. Null where they make it. */
function port_goods_price(string $good, int $to): ?int
{
    static $glut = null;
    $home = trade_homes()[$good] ?? 0;
    return $home === $to ? null : trade_sell_price($good, $home, $to, time(), ($glut ??= trade_glut())[$to][$good] ?? 0.0, econ_crate($good, $to));
}

/** Put trade goods you are carrying on a ship: an agent sells them where she lands. The freight is paid now. */
function port_send_goods(int $userid, int $call, string $good, int $qty): array|string
{
    global $db;
    return port_do($userid, function (array $u) use ($db, $userid, $call, $good, $qty): array|string {
        $c = port_alongside($call, $u);
        if (is_string($c)) {
            return $c;
        }
        if ($qty < 1 || !isset(MCC_TRADE_GOODS[$good])) {
            return 'Say what, and how many.';
        }
        $each = port_goods_price($good, (int)$c['next_city']);
        if ($each === null) {
            return 'They make that at ' . port_name((int)$c['next_city']) . '. You would be sending it home.';
        }
        if ($db->exec('UPDATE `v4_port_calls` SET `room` = `room` - ? WHERE `id` = ? AND `room` >= ?', [$qty, $call, $qty]) !== 1) {
            return 'She has no room for that many. There is space for ' . $c['room'] . '.';
        }
        $has = $db->row('SELECT `qty`, `paid` FROM `v3_trade_cargo` WHERE `userid` = ? AND `good` = ? FOR UPDATE', [$userid, $good]);
        if ($has === null || (int)$has['qty'] < $qty) {
            return 'You are not carrying that many.';
        }
        $cost = (int)round((int)$has['paid'] * $qty / (int)$has['qty']);
        $worth = $each * $qty;
        $freight = (int)ceil($worth * MCC_PORT_FREIGHT / 100);
        if (!wallet_take($userid, 'money', $freight)) {
            return 'The freight is ' . money_formatter($freight) . '.';
        }
        $db->exec('UPDATE `v3_trade_cargo` SET `qty` = `qty` - ?, `paid` = `paid` - ? WHERE `userid` = ? AND `good` = ?', [$qty, $cost, $userid, $good]);
        // sold ahead by wire, at today's price: it presses that price down for the next crate, as selling them there in person does
        $db->run('INSERT INTO `v4_trade_glut` (`city`, `good`, `crates`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `crates` = `crates` * POW(0.5, GREATEST(0, VALUES(`at`) - `at`) / ' . MCC_TRADE_GLUT_HALF . ') + VALUES(`crates`), `at` = VALUES(`at`)', [(int)$c['next_city'], $good, $qty, time()]);
        $db->insert('v4_port_sent', ['userid' => $userid, 'call_id' => $call, 'kind' => 'goods', 'what' => $good, 'qty' => $qty, 'cost' => $cost + $freight, 'worth' => $worth, 'at' => time()]);
        return ['money' => -$freight, 'worth' => $worth, 'to' => (int)$c['next_city'], 'lands' => (int)$c['lands']];
    });
}

/** Put loads from the shed on a ship. Customs at the other end may look, more so if you always use the same ship. */
function port_send_lot(int $userid, int $call, string $what, int $loads): array|string
{
    global $db;
    return port_do($userid, function (array $u, array $me) use ($db, $userid, $call, $what, $loads): array|string {
        $c = port_alongside($call, $u);
        if (is_string($c)) {
            return $c;
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_port_sent` WHERE `userid` = ? AND `call_id` = ? AND `kind` = 'lot'", [$userid, $call]) > 0) {
            return 'One consignment to a ship. Two gets you a name with the purser.';
        }
        $worth = $loads > 12 ? null : port_shed_take($userid, $u['location'], $what, $loads);
        if ($worth === null) {
            return $loads > 12 ? 'She will take twelve loads from you and no more.' : 'You do not have that many here.';
        }
        $pays = intdiv($worth * MCC_PORT_AGENT, 100);
        // what customs know of a player's ways comes off here, once and for all, as a worse price from a nervous agent
        $habit = -port_habit_points($me, 'ship' . $c['ship']);
        $pays = intdiv($pays * (100 - $habit), 100);
        $db->insert('v4_port_sent', ['userid' => $userid, 'call_id' => $call, 'kind' => 'lot', 'what' => $what, 'qty' => $loads, 'worth' => $pays, 'at' => time()]);
        port_habit_add($userid, $me, 'ship' . $c['ship']);
        return ['worth' => $pays, 'to' => (int)$c['next_city'], 'lands' => (int)$c['lands']];
    });
}

/** What a car would fetch where a ship is going. It has cold plates by the time it gets there. */
function port_car_price(array $car, int $to): int
{
    $wanted = in_array(MCC_MOTORS_MODELS[$car['model']][2], port_wants_cars($to), true);
    return intdiv(motors_price(['hot_until' => 0] + $car) * MCC_PORT_CAR_PAYS[$wanted ? 1 : 0], 100);
}

/** Drive a car out of the lock-up and on to a ship's deck. There is room for three, whoever they belong to. */
function port_send_car(int $userid, int $call, int $id): array|string
{
    global $db;
    $out = motors_do($userid, fn (array $g, array $locked): array|string => port_do($userid, function (array $u) use ($db, $userid, $call, $id): array|string {
        $c = port_alongside($call, $u);
        if (is_string($c)) {
            return $c;
        }
        $car = motors_car($userid, $id);
        if (is_string($car)) {
            return $car;
        }
        if (($why = showroom_ties($id)) !== null) {
            return $why;
        }
        if ($db->exec('UPDATE `v4_port_calls` SET `deck` = `deck` - 1 WHERE `id` = ? AND `deck` > 0', [$call]) !== 1) {
            return 'Her deck is full. Three cars, and somebody else has the third.';
        }
        $pays = port_car_price($car, (int)$c['next_city']);
        $db->exec('DELETE FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ?', [$id, $userid]);
        showroom_gone($id);
        $db->insert('v4_port_sent', ['userid' => $userid, 'call_id' => $call, 'kind' => 'car', 'what' => $car['model'], 'qty' => 1, 'worth' => $pays, 'at' => time()]);
        return ['car' => $car, 'worth' => $pays, 'to' => (int)$c['next_city'], 'lands' => (int)$c['lands']];
    }));
    return $out;
}

/** What a player has at sea or in a ship's hold: their shares, and what they have sent. Unpaid only. */
function port_afloat(int $userid): array
{
    global $db;
    return ['shares' => $db->all("SELECT `s`.`n`, `s`.`cost`, `b`.`slot`, `b`.`paper`, `b`.`state`, `b`.`shares`, `b`.`loads`, `c`.`id` AS `call`, `c`.`ship`, `c`.`next_city`, `c`.`lands`, `c`.`city` FROM `v4_port_shares` AS `s` INNER JOIN `v4_port_boxes` AS `b` ON `b`.`id` = `s`.`box`
        INNER JOIN `v4_port_calls` AS `c` ON `c`.`id` = `b`.`call_id` WHERE `s`.`userid` = ? AND `s`.`state` <> 'paid' ORDER BY `c`.`lands` LIMIT 20", [$userid]),
        'sent' => $db->all("SELECT `s`.*, `c`.`ship`, `c`.`next_city`, `c`.`lands` FROM `v4_port_sent` AS `s` INNER JOIN `v4_port_calls` AS `c` ON `c`.`id` = `s`.`call_id` WHERE `s`.`userid` = ? AND `s`.`state` <> 'paid' AND `s`.`what` <> 'word' ORDER BY `c`.`lands` LIMIT 20", [$userid])];
}
