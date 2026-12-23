<?php
declare(strict_types=1);

/**
 * LMCodes: the hunter's trade. An agency that finds people: folders on a desk, a trail to work out, and somebody at
 * the end of it to talk to, run down or let go. How a case is made and why it can always be solved is in
 * engine/mods/HunterCase.php; what happens when they are found is in engine/mods/HunterMeet.php.
 *
 * The fugitives really move. Their trains are fixed when the folder is opened, by the timetable and the clock, and
 * leave whether or not anybody is looking. While they are in a city their leads are there; when their train goes, the
 * next leg of the trail opens behind them. The player goes after them on the game's own travel, and asks for what they
 * know where it was seen (energy), or has it sent from elsewhere (money).
 *
 * What is wrong costs noise, never luck: a city they never came to, a door with nobody behind it. Too much and they
 * hear about it, and that is the end of the case. Nothing that is proved from the leads can go wrong here.
 *
 * MONEY (tests/v4/hunter_cases.php sums works it out again, and tests/v4/hunter.py fails if it goes over a tenth). Pay is a
 * share of an ordinary day, phone_day(). Two evenings a day and one long contract at a time, nothing lost, with the rank
 * people have by then: $1,700 a day at level 8, $5,200 at 20 and $26,000 at 50, which is 7%, 6% and 4% of what an active
 * player makes (tools/dev/economy.php). Somebody who loses some and does not play every evening makes about a third of
 * that. Fares are given back when somebody is brought in.
 * Out: the licence, the office, wires, hired men, rooms for people in hiding.
 * Any dollars quoted above were measured before the pay below level 25 came down (ordinary_day() in Payday.php): there it is less
 * now, by up to two fifths. tools/dev/income.php adds up the whole game.
 */
const MCC_HUNT_LEVEL = 8;                            // the level at which there are three cities to look in
const MCC_HUNT_PAY = ['evening' => 2.4, 'nights' => 7.0, 'legend' => 20.0];          // percent of an ordinary day
const MCC_HUNT_EXP = ['evening' => 1.5, 'nights' => 5.0, 'legend' => 15.0];          // percent of the EXP for the next level
const MCC_HUNT_CRYSTALS = ['evening' => 0, 'nights' => 2, 'legend' => 8];
const MCC_HUNT_STAND = ['evening' => 10, 'nights' => 30, 'legend' => 90];            // standing with the agency, for bringing somebody in
const MCC_HUNT_FALL = ['lost' => 4, 'let' => 14, 'hid' => 6, 'told' => 12, 'drop' => 2];                  // and what takes it away
const MCC_HUNT_EVENINGS = 2;                         // a day
const MCC_HUNT_GAP = ['nights' => 3, 'legend' => 7]; // days from the start of a long one to the start of the next
const MCC_HUNT_RANKS = [                             // standing needed, name
    [0, 'Runner'], [30, 'Hunter'], [100, 'Field Agent'], [260, 'Senior Agent'], [550, 'Chief of the Floor'], [1000, 'Name on the Door']];
const MCC_HUNT_RANK_PAY = 5;                         // percent more for each rank
const MCC_HUNT_LICENCE = [500, 30];                  // times the level, for this many days
const MCC_HUNT_LEGS = 24;                            // leads in a full bar of energy
const MCC_HUNT_WIRE = 0.12;                          // percent of an ordinary day, to have one sent
const MCC_HUNT_ANSWER = [240, 660];                  // seconds before a wire or a call is answered
const MCC_HUNT_HOT = 4;                              // at this heat the agency does not hand you anybody else's file
const MCC_HUNT_PRICE = 125;                          // percent of the pay, that they will give you to look away
const MCC_HUNT_ROOM = 20;                            // percent of the pay, for a room to hide them in; nothing if your own home has one to spare
const MCC_HUNT_SPARE = 320;                          // the will of a home with a spare room
const MCC_HUNT_THANKS = 170;                         // percent of the pay, that comes in a biscuit tin from somebody you hid...
const MCC_HUNT_LATER = ['cells' => [3, 9], 'paid' => [2, 4], 'hidden' => [2, 6], 'away' => [1, 4]];       // days until something comes of it
const MCC_HUNT_FATES = [                             // ...if this is what comes, in percent
    'cells' => ['back' => 45, 'straight' => 55], 'paid' => ['tip' => 45, 'told' => 30, 'back' => 25], 'hidden' => ['money' => 50, 'tip' => 35, 'found' => 15], 'away' => ['back' => 100]];
const MCC_HUNT_MARKS = 700;                          // words remembered as used, newest first, so that the next cases keep off them
const MCC_HUNT_FARE = 1000;                          // given back for each city they were followed to
/** What can be bought for the office: name, times the level, what it does. */
const MCC_HUNT_WORKS = [
    'phone' => ['A telephone of your own', 900, 'Wires cost half, from anywhere.'],
    'files' => ['A filing cabinet', 1800, 'Every folder comes with one lead already asked for.'],
    'map' => ['A map of the lines, framed', 2600, 'Your partner will tell you what they make of it as often as you like.'],
    'couch' => ['A leather couch', 4000, 'Somebody who has to hide can sleep here. No room to pay for, and nobody finds them.'],
    'sign' => ['A sign in the window', 7500, 'EYES, in green, all night. It does nothing at all. It can be seen from the bridge.'],
];

// ---- the hunter

function hunter_row(int $userid, bool $lock = false): array
{
    global $db;
    if ($lock) {
        $db->run("INSERT IGNORE INTO `v4_hunters` (`userid`, `used`) VALUES (?, '[]')", [$userid]);
    }
    $r = $db->row('SELECT * FROM `v4_hunters` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid])
        ?? ['userid' => $userid, 'standing' => 0, 'licence' => 0, 'partner' => 'otti', 'works' => '', 'tips' => 0, 'day' => '', 'today' => 0, 'took' => 0, 'long_at' => 0, 'long_next' => 0, 'brought' => 0, 'let_go' => 0, 'hid' => 0, 'lost' => 0, 'legends' => 0, 'used' => '[]'];
    foreach ($r as $k => $v) {
        $r[$k] = in_array($k, ['partner', 'works', 'day', 'used'], true) ? (string)$v : (int)$v;
    }
    $r['works'] = array_filter(explode(',', $r['works']));
    $r['used'] = json_decode($r['used'], true) ?: [];
    $r['today'] = $r['day'] === date('Y-m-d') ? $r['today'] : 0;
    $r['rank'] = hunter_rank_at($r['standing']);
    return $r;
}

function hunter_rank_at(int $standing): int
{
    return count(array_filter(MCC_HUNT_RANKS, fn (array $r): bool => $standing >= $r[0])) - 1;
}

/** For other parts of the game: 0 (a runner, or nobody) to 5 (their name is on the door). One query. */
function hunter_rank(int $userid): int
{
    global $db;
    return hunter_rank_at((int)$db->value('SELECT `standing` FROM `v4_hunters` WHERE `userid` = ?', [$userid], 0));
}

function hunt_pay(string $kind, int $level, int $rank): int
{
    return (int)round(phone_day($level) * MCC_HUNT_PAY[$kind] / 100 * (100 + MCC_HUNT_RANK_PAY * $rank) / 100 / 10) * 10;
}

function hunt_wire_price(int $level, array $works): int
{
    return max(10, (int)round(phone_day($level) * MCC_HUNT_WIRE / 100 / (in_array('phone', $works, true) ? 2 : 1) / 5) * 5);
}

function hunt_energy(int $maxenergy): int
{
    return max(1, (int)ceil($maxenergy / MCC_HUNT_LEGS));
}

/** The cities this player's papers are good for, the one they are in first. */
function hunt_cities(int $level, int $here): array
{
    $all = once('hunt_cities', fn (): array => $GLOBALS['db']->all('SELECT `cityid`, `cityname`, `cityminlevel` FROM `cities` ORDER BY `cityid`'));
    foreach ($all as $c) {
        once('city_name_' . (int)$c['cityid'], fn (): string => (string)$c['cityname']);         // so that city_name() need not ask for each
    }
    $open = array_map('intval', array_column(array_filter($all, fn (array $c): bool => (int)$c['cityminlevel'] <= $level), 'cityid'));
    return [$here, ...array_values(array_diff($open, [$here]))];
}

// ---- the desk

/**
 * The folders on the desk today. Each is worked out from the player, the day and how many they have taken, so nothing
 * is stored until one is opened, and loading the page again changes nothing.
 * [slot => ['kind', 'seed', 'avoid', 'who' => person, 'pay', 'why' => null or what stops it, 'old' => a row of v4_hunt_people or null]]
 */
function hunt_offers(array $hr, array $me, array $on, ?array $back): array
{
    global $set;
    $now = time();
    $cities = count(hunt_cities((int)$me['level'], (int)$me['location']));
    $kinds = ['evening', 'evening'];
    foreach (['nights', 'legend'] as $k) {
        if ($cities >= MCC_HUNT_KINDS[$k]['need'] + ($k === 'nights' ? 1 : 0)) {
            $kinds[] = $k;
        }
    }
    $out = [];
    $avoid = $hr['used'];                            // no two folders on one desk tell the same story
    foreach ($kinds as $slot => $kind) {
        $long = $kind !== 'evening';
        $old = $slot === 0 ? $back : null;
        $seed = ($set['engine_hunt_key'] ?? '') . "|{$hr['userid']}|" . date('Y-m-d', $now) . "|{$slot}|{$hr['took']}";
        $why = match (true) {
            $cities < MCC_HUNT_KINDS['evening']['need'] => 'Nobody can run far when there are only ' . $cities . ' cities they could be in',
            $kind === 'nights' && $hr['rank'] < 1 => 'For a ' . MCC_HUNT_RANKS[1][1] . ' and up',
            $kind === 'legend' && $hr['rank'] < 3 => 'For a ' . MCC_HUNT_RANKS[3][1] . ' and up',
            $long && $hr['licence'] <= $now => 'You need a licence',
            $long && $hr['long_next'] > $now => 'The next long one is yours from ' . date('l j F, H:i', $hr['long_next']),
            !$long && $hr['today'] >= MCC_HUNT_EVENINGS => 'That was your ' . ['', 'only one', 'second', 'third'][MCC_HUNT_EVENINGS] . ' today. Tomorrow',
            (bool)array_filter($on, fn (array $h): bool => ($h['kind'] !== 'evening') === $long) => $long ? 'You have a long one open' : 'Finish the evening you have open',
            default => null };
        $out[$slot] = ['kind' => $kind, 'seed' => $seed, 'avoid' => $avoid, 'who' => hunt_person($deck = new HuntDeck($seed, $avoid), $old === null ? null : ['times' => (int)$old['times']] + (json_decode((string)$old['who'], true) ?: [])), 'pay' => hunt_pay($kind, (int)$me['level'], $hr['rank']), 'why' => $why, 'old' => $old];
        $avoid = [...$deck->used, ...$avoid];
    }
    return $out;
}

/** What has been used, newest first, each mark once. Passers-by, public houses and streets may come round as they like: a city has the same ones every week. */
function hunt_marks(array $new, array $old): array
{
    return array_slice(array_values(array_unique([...array_filter(array_reverse($new), fn (string $m): bool => !preg_match('/^[WPS]\d/', $m)), ...$old])), 0, MCC_HUNT_MARKS);
}

/** Somebody who can be hunted again, if there is one: the longest waiting. */
function hunt_back(int $userid, bool $lock = false): ?array
{
    global $db;
    return $db->row("SELECT * FROM `v4_hunt_people` WHERE `userid` = ? AND `state` = 'back' ORDER BY `at`, `id` LIMIT 1" . ($lock ? ' FOR UPDATE' : ''), [$userid]);
}

/** Open a folder. The number of the contract, or why not. $took is how many had been taken when the page was drawn: a second press finds it changed. */
function hunt_take(int $userid, int $slot, int $took): int|string
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $slot, $took): int|string {
        $me = streets_player($userid, true);
        $hr = hunter_row($userid, true);
        if ($hr['took'] !== $took) {
            return 'That folder has gone from the desk.';
        }
        if ((int)$me['level'] < MCC_HUNT_LEVEL) {
            return 'Come back at level ' . MCC_HUNT_LEVEL . '.';
        }
        if (heat_facts($userid)['level'] >= MCC_HUNT_HOT) {
            return 'The clerk looks at you, then at the wall behind you, where your own picture is. Come back when you have cooled down.';
        }
        $offers = hunt_offers($hr, $me, hunts_open($userid, true), hunt_back($userid, true));
        $o = $offers[$slot] ?? null;
        if ($o === null || $o['why'] !== null) {
            return $o === null ? 'There is no such folder.' : $o['why'] . '.';
        }
        $now = time();
        $long = $o['kind'] !== 'evening';
        $case = hunt_make($o['kind'], hunt_cities((int)$me['level'], (int)$me['location']), $now, $o['seed'], $o['avoid'], $o['old'] === null ? null : ['times' => (int)$o['old']['times']] + (json_decode((string)$o['old']['who'], true) ?: []));
        $play = ['known' => 0, 'noise' => 0, 'read' => [], 'cold' => [], 'burned' => 0, 'tried' => [], 'think' => [], 'ahead' => 0, 'face' => 0, 'met' => null];
        // a lead already asked for: from the cabinet, and from anybody who owes you one
        $have = (in_array('files', $hr['works'], true) ? 1 : 0) + ($hr['tips'] > 0 ? 1 : 0);
        foreach (array_slice(array_keys($case['stops'][1]['leg']), 0, $have) as $i) {
            $play['read']["leg-1-{$i}"] = $now;
        }
        $used = hunt_marks($case['used'], $hr['used']);
        unset($case['used']);
        $db->exec("DELETE FROM `v4_hunts` WHERE `userid` = ? AND `state` <> 'on' AND `closed` < ?", [$userid, $now - 14 * 86400]);         // closed files are thrown out after a fortnight; the cards stay
        $id = $db->insert('v4_hunts', ['userid' => $userid, 'kind' => $o['kind'], 'level' => (int)$me['level'], 'pay' => $o['pay'], 'person' => (int)($o['old']['id'] ?? 0), 'opened' => $now, 'until' => $case['until'], 'data' => json_encode($case, JSON_THROW_ON_ERROR), 'play' => json_encode($play), 'board' => '{}']);
        if ($o['old'] !== null) {
            $db->exec("UPDATE `v4_hunt_people` SET `state` = 'hunted' WHERE `id` = ?", [(int)$o['old']['id']]);
        }
        $db->exec('UPDATE `v4_hunters` SET `took` = `took` + 1, `day` = ?, `today` = ?, `long_at` = ?, `long_next` = ?, `tips` = ?, `used` = ? WHERE `userid` = ?',
            [date('Y-m-d', $now), $hr['today'] + ($long ? 0 : 1), $long ? $now : $hr['long_at'], $long ? $now + MCC_HUNT_GAP[$o['kind']] * 86400 : $hr['long_next'], max(0, $hr['tips'] - 1), json_encode($used), $userid]);
        return $id;
    });
}

// ---- a contract

function hunt_unpack(array $h): array
{
    foreach (['id', 'userid', 'level', 'pay', 'person', 'opened', 'until', 'closed'] as $k) {
        $h[$k] = (int)$h[$k];
    }
    foreach (['data', 'play', 'board'] as $k) {
        $h[$k] = json_decode((string)$h[$k], true) ?: [];
    }
    return $h;
}

/** The contracts a player has open, oldest first. */
function hunts_open(int $userid, bool $lock = false): array
{
    global $db;
    return array_map('hunt_unpack', $db->all("SELECT * FROM `v4_hunts` WHERE `userid` = ? AND `state` = 'on' ORDER BY `id`" . ($lock ? ' FOR UPDATE' : ''), [$userid]));
}

/**
 * Where a contract has got to at $now: ['q' => 'leg' or 'den', 'i' => which stop the question is about, 'at' => the city
 * the answers to it are in, 'stop' => the stop, 'gone' => they have left it, 'due' => their train is not in yet].
 */
function hunt_where(array $h, int $now): array
{
    $n = $h['play']['known'];
    $s = $h['data']['stops'][$n];
    $left = isset($h['data']['stops'][$n + 1]) && $now >= $s['dep'];
    return $left ? ['q' => 'leg', 'i' => $n + 1, 'at' => $s['city'], 'stop' => $h['data']['stops'][$n + 1], 'gone' => true, 'due' => false]
        : ['q' => 'den', 'i' => $n, 'at' => $s['city'], 'stop' => $s, 'gone' => false, 'due' => $now < $s['arr']];
}

/** The leads the player can see: [key => lead + 'state' (shut, later, asked, open), 'at' => city, 'now' => belongs to the question in hand, 'ready']. */
function hunt_leads(array $h, int $now): array
{
    $w = hunt_where($h, $now);
    $out = [];
    foreach ($h['data']['stops'] as $i => $s) {
        foreach (['leg', 'den'] as $q) {
            if ($i === 0 || ($q === 'leg' ? $i > ($w['q'] === 'leg' ? $w['i'] : $h['play']['known']) : $i > $h['play']['known'] || $now < $s['arr'])) {
                continue;
            }
            foreach ($s[$q] as $n => $lead) {
                $key = "{$q}-{$i}-{$n}";
                $ready = $h['play']['read'][$key] ?? null;
                $mine = $w['q'] === $q && $w['i'] === $i;
                if ($ready === null && !$mine && !isset($lead['fact'])) {
                    continue;                        // a question that has been answered: nobody needs the rest of it
                }
                $out[$key] = $lead + ['state' => $ready !== null ? ($ready <= $now ? 'open' : 'asked') : (($lead['from'] ?? 0) > $now ? 'later' : 'shut'), 'at' => $q === 'leg' ? $h['data']['stops'][$i - 1]['city'] : $s['city'], 'now' => $mine, 'ready' => (int)$ready];
            }
        }
    }
    return $out;
}

/** The trains on the board for a leg: those that have gone. Nobody is on one that has not. */
function hunt_board(array $stop, int $now): array
{
    return array_values(array_filter($stop['board'], fn (array $t): bool => $t['dep'] <= $now));
}

/** What the leads that have been read allow: ['trains' => [...]] for a leg or ['pairs' => [...]] for a den. */
function hunt_think(array $h, int $now): array
{
    $w = hunt_where($h, $now);
    $facts = array_column(array_filter(hunt_leads($h, $now), fn (array $l): bool => $l['now'] && $l['state'] === 'open' && isset($l['c'])), 'c');
    return $w['q'] === 'leg' ? ['trains' => hunt_left_trains($facts, hunt_board($w['stop'], $now), $w['at'])] : ['pairs' => hunt_left_pairs($facts, $h['data']['who']['vice'])];
}

/**
 * Do something to a contract. The player, the hunter and the contract are locked, in that order; $work gets all three
 * and may change $h['play'], which is then kept. It returns what the page is to say, or a string: why not.
 */
function hunt_do(int $userid, int $id, callable $work): array|string
{
    global $db;
    $out = $db->transaction(function () use ($db, $userid, $id, $work): array|string {
        $me = streets_player($userid, true);
        $hr = hunter_row($userid, true);
        $h = $db->row("SELECT * FROM `v4_hunts` WHERE `id` = ? AND `userid` = ? AND `state` = 'on' FOR UPDATE", [$id, $userid]);
        if ($h === null) {
            return 'That file is closed.';
        }
        $h = hunt_unpack($h);
        $now = time();
        if ($me['jail'] > 0 || $me['hospital'] > 0 || ($GLOBALS['MCC_TRIP'] ?? null) !== null) {
            return $me['jail'] > 0 ? 'Not from a cell.' : ($me['hospital'] > 0 ? 'Not from a hospital bed.' : 'Not from a train. You can read, and think.');
        }
        if ($h['until'] <= $now && ($h['play']['met']['step'] ?? '') !== 'theirs') {
            return 'Time has run out on this one.';
        }
        $out = $work($h, $me, $hr, $now);
        if (is_array($out)) {
            $db->exec('UPDATE `v4_hunts` SET `play` = ? WHERE `id` = ?', [json_encode($h['play'], JSON_THROW_ON_ERROR), $id]);
        }
        return $out;
    });
    heat_forget($userid);
    return $out;
}

/** Ask for a lead: on foot where it is, by wire from anywhere else. */
function hunt_ask(int $userid, int $id, string $key): array|string
{
    return hunt_do($userid, $id, function (array &$h, array $me, array $hr, int $now) use ($userid, $key): array|string {
        $l = hunt_leads($h, $now)[$key] ?? null;
        if ($l === null || $h['play']['met'] !== null) {
            return 'There is nobody there to ask.';
        }
        if ($l['state'] !== 'shut') {
            return $l['state'] === 'later' ? 'They are not there yet. Later.' : 'You have asked already.';
        }
        $r = ['lead' => $l, 'energy' => 0, 'money' => 0];
        if ((int)$me['location'] === $l['at']) {
            $r['energy'] = -hunt_energy((int)$me['maxenergy']);
            if (!bar_spend($userid, 'energy', -$r['energy'])) {
                return 'You are out on your feet. It takes ' . -$r['energy'] . ' energy to go and ask.';
            }
        } else {
            $r['money'] = -hunt_wire_price((int)$me['level'], $hr['works']);
            if (!wallet_take($userid, 'money', -$r['money'])) {
                return 'A wire is ' . money_formatter(-$r['money']) . ', and you have not got it on you.';
            }
        }
        // a wire has to be answered, and so has a telephone; not for somebody who worked the exchange, or knows Dot who does
        $slow = $l['how'] === 'wire' || $l['how'] === 'box' || $r['money'] < 0;
        $r['ready'] = $slow && $hr['partner'] !== 'otti' && !($l['how'] === 'box' && phone_knows($userid, 'dot')) ? $now + random_int(...MCC_HUNT_ANSWER) : $now;
        $h['play']['read'][$key] = $r['ready'];
        return $r;
    });
}

/** Ask at the station of the city the player is in, whether they came here. */
function hunt_station(int $userid, int $id): array|string
{
    return hunt_do($userid, $id, function (array &$h, array $me, array $hr, int $now) use ($userid): array|string {
        $w = hunt_where($h, $now);
        $here = (int)$me['location'];
        if ($h['play']['met'] !== null || $w['q'] !== 'leg') {
            return 'You know that they are in ' . city_name($w['at']) . '.';
        }
        if ($here === $w['at'] || !in_array($here, $h['data']['cities'], true)) {
            return $here === $w['at'] ? 'This is where they left from.' : 'Your papers for this one are no good here.';
        }
        if (in_array("{$w['i']}:{$here}", $h['play']['cold'], true)) {
            return 'You have asked here. Nobody got off.';
        }
        $energy = hunt_energy((int)$me['maxenergy']);
        if (!bar_spend($userid, 'energy', $energy)) {
            return "It takes {$energy} energy to work a station.";
        }
        for ($i = count($h['data']['stops']) - 1; $i > $h['play']['known']; $i--) {          // the furthest they have got, if you have jumped ahead of the trail
            $s = $h['data']['stops'][$i];
            if ($s['city'] === $here && $h['data']['stops'][$i - 1]['dep'] <= $now) {
                $h['play']['known'] = $i;
                $h['play']['ahead'] = $s['arr'] > $now ? $i : 0;
                return ['found' => true, 'energy' => -$energy, 'arr' => $s['arr'], 'gone' => hunt_where($h, $now)['q'] === 'leg'];
            }
        }
        $h['play']['cold'][] = "{$w['i']}:{$here}";
        return hunt_noise($h, $me, $hr, $now, ['found' => false, 'energy' => -$energy]);
    });
}

/** Something that will be heard about. At the limit they are gone. */
function hunt_noise(array &$h, array $me, array $hr, int $now, array $r): array
{
    $h['play']['noise']++;
    if ($h['play']['noise'] >= MCC_HUNT_KINDS[$h['kind']]['noise']) {
        hunt_close($h, $hr, 'lost', $now);
        return $r + ['over' => true];
    }
    return $r;
}

/** Knock on a door in one part of town, now. */
function hunt_knock(int $userid, int $id, string $place): array|string
{
    return hunt_do($userid, $id, function (array &$h, array $me, array $hr, int $now) use ($userid, $place): array|string {
        $w = hunt_where($h, $now);
        if (!in_array($place, MCC_HUNT_RING, true)) {
            return 'There is no such part of town.';
        }
        if ($h['play']['met'] !== null || $w['q'] !== 'den' || $w['i'] === 0 || (int)$me['location'] !== $w['at']) {
            return 'They are not in this city.';
        }
        if ($w['due']) {
            return 'Their train is not in yet.';
        }
        if ($h['play']['burned'] === $w['i']) {
            return 'They have gone to ground here, and will not come up until their train. Be on the trail of that.';
        }
        $part = hunt_part($now);
        if (in_array("{$w['i']}:{$part}:{$place}", $h['play']['tried'], true)) {
            return 'You have knocked there. ' . ($part === 'day' ? 'Not by day.' : 'Not after dark.');
        }
        $energy = hunt_energy((int)$me['maxenergy']);
        if (!bar_spend($userid, 'energy', $energy)) {
            return "It takes {$energy} energy to turn a place over.";
        }
        if ($w['stop'][$part] === $place) {
            meet_start($h, $w['stop']['scene'][$part], $place, $now);
            return ['found' => true, 'energy' => -$energy];
        }
        $h['play']['tried'][] = "{$w['i']}:{$part}:{$place}";
        return hunt_noise($h, $me, $hr, $now, ['found' => false, 'energy' => -$energy]);
    });
}

const MCC_HUNT_PLATFORM = 1800;                      // seconds after their train gets in that they can be met off it

/** Got there before their train did: be on the platform when it comes. */
function hunt_platform(int $userid, int $id): array|string
{
    return hunt_do($userid, $id, function (array &$h, array $me, array $hr, int $now): array|string {
        $w = hunt_where($h, $now);
        if ($h['play']['met'] !== null || $w['q'] !== 'den' || $h['play']['ahead'] !== $w['i'] || (int)$me['location'] !== $w['at'] || $w['due'] || $now > $w['stop']['arr'] + MCC_HUNT_PLATFORM) {
            return 'There is no train of theirs to meet.';
        }
        meet_start($h, 'The barrier, and the steam coming off the engine. Six people are walking towards you with their collars up.', 'platform', $now);
        return ['found' => true, 'energy' => 0];
    });
}

/** The partner looks at what has been read. Once for each question, or as often as you like with a map on the wall. */
function hunt_partner(int $userid, int $id): array|string
{
    return hunt_do($userid, $id, function (array &$h, array $me, array $hr, int $now): array|string {
        $w = hunt_where($h, $now);
        $q = "{$w['q']}-{$w['i']}";
        if ($w['i'] === 0 || $w['due'] || $h['play']['met'] !== null) {
            return 'There is nothing to think about yet.';
        }
        if (in_array($q, $h['play']['think'], true) && !in_array('map', $hr['works'], true)) {
            return 'You have had one opinion about this. A map of the lines on the office wall, and you could have more.';
        }
        if (!array_filter(hunt_leads($h, $now), fn (array $l): bool => $l['now'] && $l['state'] === 'open' && isset($l['c']))) {
            return 'Ask somebody something first. There is nothing to go on.';
        }
        $h['play']['think'][] = $q;
        $h['play']['think'] = array_values(array_unique($h['play']['think']));
        // they do their crossing out on your board
        $left = hunt_think($h, $now);
        $out = [];
        if ($w['q'] === 'leg') {
            foreach (hunt_board($w['stop'], $now) as $n => $t) {
                $out[] = in_array($t, $left['trains'], true) ? '' : "t{$w['i']}-{$n}";
            }
        } else {
            foreach (['day', 'night'] as $part) {
                foreach (MCC_HUNT_RING as $p) {
                    $out[] = in_array($p, array_column($left['pairs'], $part), true) ? '' : "d{$w['i']}-{$part}-{$p}";
                }
            }
        }
        $h['board']['out'] = array_slice(array_values(array_unique([...array_filter($out), ...($h['board']['out'] ?? [])])), 0, 160);
        $GLOBALS['db']->exec('UPDATE `v4_hunts` SET `board` = ? WHERE `id` = ?', [json_encode($h['board']), $h['id']]);
        return ['think' => $left];
    });
}

/** Give a folder back. */
function hunt_drop(int $userid, int $id): array|string
{
    return hunt_do($userid, $id, function (array &$h, array $me, array $hr, int $now): array|string {
        if ($h['play']['met'] !== null) {
            return 'They are standing in front of you.';
        }
        hunt_close($h, $hr, 'drop', $now);
        return ['dropped' => true];
    });
}

/** Keep how the player has pinned the board: cards, string and what they have crossed out. Nothing in it is trusted, or read by anything but the page. */
function hunt_pin(int $userid, int $id, string $json): bool
{
    global $db;
    $in = strlen($json) > 6000 ? null : json_decode($json, true, 5);
    if (!is_array($in)) {
        return false;
    }
    $out = ['at' => [], 'tie' => [], 'out' => []];
    $card = fn ($k): bool => is_string($k) && preg_match('/^(leg|den)-\d-\d{1,2}$|^file$/', $k) === 1;
    foreach (array_slice(is_array($in['at'] ?? null) ? $in['at'] : [], 0, 90, true) as $k => $v) {
        if ($card($k) && is_array($v) && is_numeric($v[0] ?? null) && is_numeric($v[1] ?? null)) {
            $out['at'][$k] = [max(0, min(1000, (int)$v[0])), max(0, min(4000, (int)$v[1]))];
        }
    }
    foreach (array_slice(is_array($in['tie'] ?? null) ? $in['tie'] : [], 0, 60) as $v) {
        if (is_array($v) && $card($v[0] ?? null) && $card($v[1] ?? null) && $v[0] !== $v[1]) {
            $out['tie'][] = [$v[0], $v[1]];
        }
    }
    foreach (array_slice(is_array($in['out'] ?? null) ? $in['out'] : [], 0, 160) as $v) {
        if (is_string($v) && preg_match('/^[a-z0-9-]{1,24}$/', $v)) {
            $out['out'][] = $v;
        }
    }
    $db->exec("UPDATE `v4_hunts` SET `board` = ? WHERE `id` = ? AND `userid` = ? AND `state` = 'on'", [json_encode($out), $id, $userid]);
    return true;
}

// ---- how it ends

/**
 * Close a contract, once: the caller holds the lock and the row is still 'on'. $how: brought, let, hid, lost (they got
 * away), late (their plan came off) or drop. Returns what it paid: ['money', 'exp', 'crystals', 'standing', 'fares'].
 */
function hunt_close(array &$h, array $hr, string $how, int $now): array
{
    global $db;
    $userid = $h['userid'];
    $kind = $h['kind'];
    $who = $h['data']['who'];
    $name = "{$who['first']} {$who['last']}";
    $db->exec("UPDATE `v4_hunts` SET `state` = ?, `closed` = ? WHERE `id` = ? AND `state` = 'on'", [$how, $now, $h['id']]);
    $r = ['money' => 0, 'exp' => 0, 'crystals' => 0, 'standing' => 0, 'fares' => 0];
    $state = 'away';
    if ($how === 'brought') {
        $r['fares'] = MCC_HUNT_FARE * $h['play']['known'];
        $r['money'] = $h['pay'] + $r['fares'];
        $level = $h['level'];
        $r['exp'] = (int)bonus_apply(max(1, (int)round(($level + 1) ** 3 * 2.2 * MCC_HUNT_EXP[$kind] / 100)), $userid, 'exp_gain');
        $r['crystals'] = MCC_HUNT_CRYSTALS[$kind];
        // sooner is better: found with most of the time still to go
        $r['standing'] = MCC_HUNT_STAND[$kind] + ($now < $h['opened'] + ($h['until'] - $h['opened']) / 2 ? intdiv(MCC_HUNT_STAND[$kind], 5) : 0);
        $state = 'cells';
    } elseif ($how === 'let') {
        $r['money'] = intdiv($h['pay'] * MCC_HUNT_PRICE, 100);
        $r['standing'] = -MCC_HUNT_FALL['let'];
        $state = 'paid';
    } elseif ($how === 'hid') {
        $r['standing'] = -MCC_HUNT_FALL['hid'];
        $state = 'hidden';
    } else {
        $r['standing'] = -MCC_HUNT_FALL[$how === 'drop' ? 'drop' : 'lost'];
    }
    if ($r['money'] > 0) {
        wallet_give($userid, 'money', $r['money']);
    }
    if ($r['crystals'] > 0) {
        wallet_give($userid, 'crystals', $r['crystals']);
    }
    if ($r['exp'] > 0) {
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$r['exp'], $userid]);
    }
    $column = ['brought' => 'brought', 'let' => 'let_go', 'hid' => 'hid'][$how] ?? 'lost';
    $db->exec("UPDATE `v4_hunters` SET `standing` = GREATEST(0, CAST(`standing` AS SIGNED) + ?), `{$column}` = `{$column}` + 1, `legends` = `legends` + ? WHERE `userid` = ?", [$r['standing'], $how === 'brought' && $kind === 'legend' ? 1 : 0, $userid]);
    // they remember, and something comes of it
    $due = 0;
    if ($how === 'late' || $how === 'drop') {
        $state = 'over';
    } else {
        [$a, $b] = MCC_HUNT_LATER[$state];
        $due = $now + random_int($a * 86400, $b * 86400);
        hunt_due($due);
    }
    $row = ['name' => substr($name, 0, 60), 'state' => $state, 'times' => min(200, $who['before'] + 1), 'sum' => $h['pay'], 'at' => $now, 'due' => $due,
        'who' => json_encode(array_intersect_key($who, ['first' => 1, 'last' => 1, 'sex' => 1, 'face' => 1, 'look' => 1, 'temper' => 1, 'vice' => 1])), 'story' => substr(hunt_story($how, $h, $now), 0, 400)];
    if ($h['person'] > 0) {
        $db->exec('UPDATE `v4_hunt_people` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($row))) . ' WHERE `id` = ? AND `userid` = ?', [...array_values($row), $h['person'], $userid]);
    } else {
        $db->insert('v4_hunt_people', ['userid' => $userid] + $row);
    }
    if ($how === 'brought') {
        progress_add($userid, 'hunts');
        if ($kind === 'legend' || $who['before'] >= 3) {
            wire_post('crime', $userid, "brought in {$name}, " . ($kind === 'legend' ? 'who had not been seen in one place twice for a week' : 'again'), $h['data']['stops'][$h['play']['known']]['city']);
        }
    } elseif ($how === 'late' && $kind === 'legend') {
        wire_post('event', 0, ucfirst(hunt_say("{$name} " . $who['plan'][1], $who)) . '.');
    }
    return $r;
}

/** One line for the card index. */
function hunt_story(string $how, array $h, int $now): string
{
    $who = $h['data']['who'];
    $city = city_name($h['data']['stops'][$h['play']['known']]['city']);
    return hunt_say(match ($how) {
        'brought' => "Brought in from {$city}.", 'let' => "Found in {$city}, and paid you not to have been there.", 'hid' => "Found in {$city}. You gave {her} a key.",
        'late' => "Not found in time. {She} " . $who['plan'][1] . '.', 'drop' => 'You gave the folder back.', default => "Last seen near {$city}, from behind." }, $who);
}

/** A contract whose time is up. Called by the page for whatever is open; returns true if it closed it. */
function hunt_lapse(int $userid, array $h): bool
{
    global $db;
    if ($h['until'] > time() || ($h['play']['met']['step'] ?? '') === 'theirs') {
        return false;
    }
    return $db->transaction(function () use ($db, $userid, $h): bool {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $hr = hunter_row($userid, true);
        $row = $db->row("SELECT * FROM `v4_hunts` WHERE `id` = ? AND `state` = 'on' FOR UPDATE", [$h['id']]);
        if ($row === null) {
            return false;
        }
        $h = hunt_unpack($row);
        hunt_close($h, $hr, 'late', time());
        return true;
    });
}

/** A contract by its number, open or closed, if it is this player's. */
function hunt_get(int $userid, int $id): ?array
{
    global $db;
    $h = $db->row('SELECT * FROM `v4_hunts` WHERE `id` = ? AND `userid` = ?', [$id, $userid]);
    return $h === null ? null : hunt_unpack($h);
}

// ---- the office

/** Pay for a licence, something for the office, or change partner. Null, or why not. */
function hunter_buy(int $userid, string $what): ?string
{
    global $db;
    $why = 'You have not got it on you.';
    $db->attempt(function () use ($db, $userid, $what, &$why): bool {
        $me = streets_player($userid, true);
        $hr = hunter_row($userid, true);
        $now = time();
        if ((int)$me['level'] < MCC_HUNT_LEVEL) {
            $why = 'Come back at level ' . MCC_HUNT_LEVEL . '.';
            return false;
        }
        if ($what === 'licence') {
            if ($hr['rank'] < 1 || $hr['licence'] > $now + 5 * 86400) {
                $why = $hr['rank'] < 1 ? 'The agency will not put its name to you yet. Bring in a few people first.' : 'Yours is good for a while yet.';
                return false;
            }
            if (!wallet_take($userid, 'money', MCC_HUNT_LICENCE[0] * min(100, (int)$me['level']))) {
                return false;
            }
            $db->exec('UPDATE `v4_hunters` SET `licence` = ? WHERE `userid` = ?', [max($now, $hr['licence']) + MCC_HUNT_LICENCE[1] * 86400, $userid]);
        } elseif (isset(MCC_HUNT_WORKS[$what])) {
            if ($hr['rank'] < 2 || in_array($what, $hr['works'], true)) {
                $why = $hr['rank'] < 2 ? 'You have a desk in the corridor. A ' . MCC_HUNT_RANKS[2][1] . ' gets a room to put things in.' : 'You have one.';
                return false;
            }
            if (!wallet_take($userid, 'money', MCC_HUNT_WORKS[$what][1] * min(100, (int)$me['level']))) {
                return false;
            }
            $db->exec('UPDATE `v4_hunters` SET `works` = ? WHERE `userid` = ?', [implode(',', [...$hr['works'], $what]), $userid]);
        } else {
            $why = 'Nobody sells that.';
            return false;
        }
        $why = null;
        return true;
    });
    return $why;
}

function hunter_partner(int $userid, string $who): ?string
{
    global $db;
    if (!isset(MCC_HUNT_PARTNERS[$who])) {
        return 'There is nobody of that name on the floor.';
    }
    return $db->transaction(function () use ($db, $userid, $who): ?string {
        $db->value('SELECT 1 FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        hunter_row($userid, true);
        foreach (hunts_open($userid, true) as $h) {
            if ($h['play']['met'] !== null) {
                return 'Not in the middle of this.';
            }
        }
        $db->exec('UPDATE `v4_hunters` SET `partner` = ? WHERE `userid` = ?', [$who, $userid]);
        return null;
    });
}

/** A line from the partner, the same all day for the same moment in a case. */
function hunter_says(string $partner, string $when, int $seed, array $more = []): string
{
    $list = MCC_HUNT_PARTNERS[$partner]['say'][$when];
    return strtr($list[$seed % count($list)], $more);
}

// ---- days later

/** Something is due at $at: make sure that somebody looks. */
function hunt_due(int $at): void
{
    global $db, $set;
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_hunt_due' AND CAST(`conf_value` AS UNSIGNED) > ?", [(string)$at, $at]);
    $set['engine_hunt_due'] = min($at, (int)($set['engine_hunt_due'] ?? $at));
}

/**
 * Runs as each page draws its skyline: one comparison, until something is due for somebody. Then the people that
 * hunters have dealt with have their say, whether or not the hunter is about. Each row is taken from one state to the
 * next by one statement, so what it brings, it brings once.
 */
function hunt_tick(array $ir, ?int $now = null): string
{
    global $db, $set;
    $now ??= time();
    if ((int)($set['engine_hunt_due'] ?? PHP_INT_MAX) > $now) {
        return '';
    }
    // one request takes the job, and books another look in a minute in case it is cut short
    if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_hunt_due' AND CAST(`conf_value` AS UNSIGNED) <= ?", [(string)($now + 60), $now]) !== 1) {
        return '';
    }
    foreach ($db->all("SELECT `id`, `userid` FROM `v4_hunt_people` WHERE `due` > 0 AND `due` <= ? ORDER BY `due` LIMIT 40", [$now]) as $r) {
        hunt_fate((int)$r['id'], (int)$r['userid'], $now);
    }
    $next = (int)$db->value('SELECT MIN(`due`) FROM `v4_hunt_people` WHERE `due` > 0', [], 0);
    $next = $next > 0 ? max($next, $now + 1) : 4000000000;
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_hunt_due'", [(string)$next]);
    $set['engine_hunt_due'] = $next;
    return '';
}

/** What comes of one of them. */
function hunt_fate(int $id, int $userid, int $now): void
{
    global $db;
    $db->transaction(function () use ($db, $id, $userid, $now): void {
        $alive = $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $p = $db->row('SELECT * FROM `v4_hunt_people` WHERE `id` = ? AND `due` > 0 AND `due` <= ? FOR UPDATE', [$id, $now]);
        if ($p === null) {
            return;
        }
        $was = (string)$p['state'];
        if ($alive === null || !isset(MCC_HUNT_FATES[$was])) {
            $db->exec('UPDATE `v4_hunt_people` SET `due` = 0 WHERE `id` = ?', [$id]);
            return;
        }
        $hr = hunter_row($userid, true);
        $n = random_int(1, 100);
        $fate = '';
        foreach (MCC_HUNT_FATES[$was] as $f => $share) {
            $fate = $f;
            if (($n -= $share) <= 0) {
                break;
            }
        }
        if ($fate === 'found' && in_array('couch', $hr['works'], true)) {
            $fate = 'money';
        }
        $who = json_decode((string)$p['who'], true);
        $list = MCC_HUNT_LATER_TEXT[$was][$fate];
        $text = hunt_say($list[random_int(0, count($list) - 1)], $who);
        $db->exec('UPDATE `v4_hunt_people` SET `state` = ?, `due` = 0, `at` = ?, `story` = ? WHERE `id` = ?', [$fate === 'back' ? 'back' : 'over', $now, substr($text, 0, 400), $id]);
        if ($fate === 'tip') {
            $db->exec('UPDATE `v4_hunters` SET `tips` = LEAST(9, `tips` + ?) WHERE `userid` = ?', [$was === 'hidden' ? 2 : 1, $userid]);
        } elseif ($fate === 'told') {
            $db->exec('UPDATE `v4_hunters` SET `standing` = GREATEST(0, CAST(`standing` AS SIGNED) - ?) WHERE `userid` = ?', [MCC_HUNT_FALL['told'], $userid]);
        } elseif ($fate === 'money') {
            wallet_give($userid, 'money', intdiv((int)$p['sum'] * MCC_HUNT_THANKS, 100));
            $text .= ' There was ' . money_formatter(intdiv((int)$p['sum'] * MCC_HUNT_THANKS, 100)) . ' in it.';
        } elseif ($fate === 'found') {
            heat_add($userid, 24, 'paid the rent on a room for somebody who was wanted');
        }
        event_add($userid, e($text) . " <a href='hunter.php?v=people'>The card index</a>");
    });
}

/** A hunter of some rank is known at the desk: a little less time in the cells. */
function hunter_bonus(int $userid, string $kind): int
{
    return $kind === 'jail_time' ? 2 * hunter_rank($userid) : 0;
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'hunt_tick');
bonus_provide('hunter_bonus', 'Your name as a hunter', 'hunter.php');
