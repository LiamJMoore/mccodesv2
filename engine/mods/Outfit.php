<?php
declare(strict_types=1);

/**
 * Your Outfit: a few named people who work for you. Each has a trade, one strength and one flaw, wants a day's wage,
 * and gets better with work. Three are looking for work in each city each day, and they are different tomorrow.
 *
 * They go out on errands of 1, 4 or 8 hours and bring back money, things, word from the street, or nothing because
 * they are in a cell. What an errand should bring and the chance of trouble are both shown before anyone is sent.
 * The jobs of the day, the word they send half way, and hearing and sending them all at once are in OutfitDay.php.
 * One of them can stand at your right hand instead: they run no errands, and lend you a few percent of their trade.
 * (Crews for a heist are players, and live in heist.php. These are not that.)
 *
 * What it should earn after wages, for a player who gets a full day's work out of everyone:
 *   level 5, 2 people: about $2,100 a day.   Level 20, 3 people: about $10,000.   Level 50, 5 people: about $47,000.
 * The caps are the number of people, the hours one person can work in a day, and the wages.
 * Any dollars quoted above were measured before the pay below level 25 came down (ordinary_day() in Payday.php): there it is less
 * now, by up to two fifths. tools/dev/income.php adds up the whole game.
 */
require_once __DIR__ . '/Payday.php';
require_once __DIR__ . '/OutfitDay.php';
const MCC_OUTFIT_LEVEL = 2;                // to hire anyone
const MCC_OUTFIT_PLACES = [2 => 2, 10 => 3, 25 => 4, 40 => 5];         // player level => people
const MCC_OUTFIT_LEVEL_CAP = 50;           // pay and wages stop growing with the player's level here
const MCC_OUTFIT_TRADES = [                // what a right hand of each trade lends: kind => [at level 1, at level 10], in percent (points for success)
    'lookout' => ['name' => 'Lookout', 'icon' => 'eye', 'gives' => ['crime_success', 1, 3], 'what' => 'to the chance of a crime coming off'],
    'driver' => ['name' => 'Driver', 'icon' => 'car', 'gives' => ['heist_pay', 1, 5], 'what' => 'more from a heist'],
    'bruiser' => ['name' => 'Bruiser', 'icon' => 'fist', 'gives' => ['fight_damage', 1, 4], 'what' => 'more damage in a fight'],
    'fixer' => ['name' => 'Fixer', 'icon' => 'key', 'gives' => ['jail_time', 2, 8], 'what' => 'less time in jail'],
    'bookkeeper' => ['name' => 'Bookkeeper', 'icon' => 'book', 'gives' => ['crime_pay', 1, 5], 'what' => 'more money from crimes'],
];
const MCC_OUTFIT_STRENGTHS = [
    'steady' => ['Steady', 'Half as likely to be picked up'],
    'quick' => ['Quick study', 'Learns half as fast again'],
    'loyal' => ['Old-fashioned', 'Loses loyalty half as fast'],
    'fingers' => ['Light fingers', 'Twice as likely to bring something back'],
    'earner' => ['Earner', 'Brings in 12% more'],
];
const MCC_OUTFIT_FLAWS = [
    'loud' => ['Loud', 'Trouble finds them: 5 points more chance of a cell'],
    'greedy' => ['Greedy', 'Wants 25% more'],
    'proud' => ['Proud', 'Takes the wrong errand twice as badly'],
    'sticky' => ['Sticky palms', 'A tenth of the money never reaches you'],
    'homebody' => ['Homebody', 'Brings back a fifth less from an 8 hour errand'],
];
/** pay: percent of the going rate; best and ok: trades; risk: points of chance of a cell, plus so many for each hour. */
const MCC_OUTFIT_ERRANDS = [
    'collect' => ['name' => 'Collect what is owed', 'what' => 'Good money, bad tempers', 'pay' => 115, 'best' => 'bruiser', 'ok' => ['fixer'], 'risk' => [5, 1.0]],
    'run' => ['name' => 'Run a parcel', 'what' => 'Things fall off the back', 'pay' => 90, 'best' => 'driver', 'ok' => ['lookout'], 'risk' => [4, 0.8]],
    'watch' => ['name' => 'Watch a corner', 'what' => 'May bring you word, worth EXP', 'pay' => 60, 'best' => 'lookout', 'ok' => ['driver', 'bruiser'], 'risk' => [1, 0.3]],
    'palms' => ['name' => 'Grease palms', 'what' => 'Takes attention off your cellar', 'pay' => 50, 'best' => 'fixer', 'ok' => ['bookkeeper'], 'risk' => [2, 0.4]],
    'books' => ['name' => 'Cook some books', 'what' => 'Dull, and safe', 'pay' => 85, 'best' => 'bookkeeper', 'ok' => ['fixer'], 'risk' => [1, 0.5]],
];
const MCC_OUTFIT_HOURS = [1 => 110, 4 => 100, 8 => 85];                 // length => percent of the rate: being about pays
const MCC_OUTFIT_FIT = ['best' => 100, 'ok' => 75, 'poor' => 45];
const MCC_OUTFIT_FIT_RISK = ['best' => 0, 'ok' => 2, 'poor' => 5];
const MCC_OUTFIT_RATE = [57, 13.3];         // the going rate for an hour: this, plus this for each level the player has
const MCC_OUTFIT_SPREAD = 20;              // give or take this percent
const MCC_OUTFIT_WAGE = [150, 40];         // a day's wage, the same way
const MCC_OUTFIT_MEMBER_PAY = 8;           // percent more brought in for each level of theirs above 1...
const MCC_OUTFIT_MEMBER_WAGE = 10;         // ...and more wanted
const MCC_OUTFIT_MAX = 10;                 // their highest level
const MCC_OUTFIT_XP = 8;                   // hours of work that suits them for level 2; twice that again for level 3, and so on
const MCC_OUTFIT_DAY_HOURS = 16;           // hours one person can work in a day
const MCC_OUTFIT_POOL = 3;                 // looking for work in a city each day
const MCC_OUTFIT_HIRE_DAYS = 3;            // the price of hiring is this many days' wages; the first day is included
const MCC_OUTFIT_PAY_AHEAD = 7;            // days
const MCC_OUTFIT_LOYALTY = ['start' => 60, 'best' => 2, 'poor' => -6, 'cells' => -6, 'bail' => 8, 'unpaid' => -3, 'round' => 6];     // unpaid: for every 6 hours
const MCC_OUTFIT_SHAKY = 30;               // under this loyalty...
const MCC_OUTFIT_SHAKY_CHANCE = 20;        // ...the money goes missing this often, in percent
const MCC_OUTFIT_CELLS = [4, 10];          // hours in a cell
const MCC_OUTFIT_ITEM = 3;                 // percent for each hour of running parcels
const MCC_OUTFIT_WORD = 10;                // percent for each hour of watching a corner
const MCC_OUTFIT_COOL = 1.5;               // points of attention for each hour of greasing palms

const MCC_OUTFIT_FACES = 500000000;        // their faces are drawn from numbers no player will have
const MCC_OUTFIT_FIRST = ['Dutch', 'Marlowe', 'Birdie', 'Sal', 'Frankie', 'Teddy', 'Lou', 'Cricket', 'Mickey', 'Vesper', 'Augie', 'Bo', 'Cass', 'Denny', 'Esme', 'Fitz', 'Georgie', 'Hattie', 'Ivo', 'Jo', 'Kit', 'Lefty', 'Mags', 'Nico', 'Odell',
    'Pearl', 'Quill', 'Ro', 'Stitch', 'Toots', 'Una', 'Vince', 'Wren', 'Ziggy', 'Early', 'Smokes'];
const MCC_OUTFIT_LAST = ['Malloy', 'Bracco', 'Quade', 'Finch', 'Delacroix', 'Voss', 'Tully', 'Marchetti', 'Pike', 'Orlov', 'Sweeney', 'Lamb', 'Castellan', 'Drum', 'Hollis', 'Yates', 'Moreau', 'Kowal', 'Bell', 'Rusk', 'Santoro', 'Crane', 'Winter',
    'Doyle', 'Flood', 'Garrity', 'Novak', 'Penny', 'Shade', 'Tarrant'];

function outfit_scale(array $n, int $level): int
{
    return (int)round($n[0] + $n[1] * pay_level($level, MCC_OUTFIT_LEVEL_CAP));
}

/** How many people a player of this level can keep. */
function outfit_places(int $level): int
{
    $n = 0;
    foreach (MCC_OUTFIT_PLACES as $at => $places) {
        $n = $level >= $at ? $places : $n;
    }
    return $n;
}

/** A day's wage for somebody ('level', 'flaw') who works for a player of $level. */
function outfit_wage(array $m, int $level): int
{
    return 10 * (int)round(outfit_scale(MCC_OUTFIT_WAGE, $level) * (100 + MCC_OUTFIT_MEMBER_WAGE * ((int)$m['level'] - 1)) * ($m['flaw'] === 'greedy' ? 1.25 : 1) / 1000);
}

function outfit_hire_price(array $m, int $level): int
{
    return outfit_wage($m, $level) * MCC_OUTFIT_HIRE_DAYS;
}

/** Hours of work needed to go from this level to the next. */
function outfit_xp_needed(int $level): int
{
    return MCC_OUTFIT_XP * $level;
}

function outfit_fit(string $trade, string $errand): string
{
    $e = MCC_OUTFIT_ERRANDS[$errand];
    return $e['best'] === $trade ? 'best' : (in_array($trade, $e['ok'], true) ? 'ok' : 'poor');
}

/** What an errand should bring: ['lo', 'hi' => money, 'risk' => percent chance of a cell, 'fit' => ]. What a job of the day or an answer changed is in $m. */
function outfit_odds(array $m, string $errand, int $hours, int $level): array
{
    $e = MCC_OUTFIT_ERRANDS[$errand];
    $fit = outfit_fit($m['trade'], $errand);
    $pay = outfit_scale(MCC_OUTFIT_RATE, $level) * $hours * $e['pay'] / 100 * MCC_OUTFIT_HOURS[$hours] / 100 * MCC_OUTFIT_FIT[$fit] / 100
        * (100 + MCC_OUTFIT_MEMBER_PAY * ((int)$m['level'] - 1)) / 100 * (70 + (int)$m['loyalty'] * 0.4) / 100
        * ($m['strength'] === 'earner' ? 1.12 : 1) * ($m['flaw'] === 'sticky' ? 0.9 : 1) * ($m['flaw'] === 'homebody' && $hours === 8 ? 0.8 : 1)
        * (100 + (int)($m['job_pay'] ?? 0)) / 100;
    $risk = $e['risk'][0] + $e['risk'][1] * $hours + MCC_OUTFIT_FIT_RISK[$fit] + ($m['flaw'] === 'loud' ? 5 : 0) - 0.4 * ((int)$m['level'] - 1);
    $risk += (int)($m['job_risk'] ?? 0);
    $risk = $m['strength'] === 'steady' ? $risk / 2 : $risk;
    return ['lo' => (int)round($pay * (100 - MCC_OUTFIT_SPREAD) / 100), 'hi' => (int)round($pay * (100 + MCC_OUTFIT_SPREAD) / 100), 'risk' => max(1, (int)round($risk)), 'fit' => $fit];
}

/** Who is looking for work in a city on a day. Worked out from the player, the city and the date, so reloading changes nobody. */
function outfit_recruits(int $userid, int $city, ?string $day = null): array
{
    $day ??= date('Y-m-d');
    $out = [];
    $trades = array_keys(MCC_OUTFIT_TRADES);
    $from = hexdec(substr(hash('sha256', "outfit|{$userid}|{$city}|{$day}"), 0, 6));
    for ($i = 0; $i < MCC_OUTFIT_POOL; $i++) {
        $h = hash('sha256', "outfit|{$userid}|{$city}|{$day}|{$i}");
        $n = fn (int $at, int $of): int => hexdec(substr($h, $at * 6, 6)) % $of;
        $out[$i] = ['hired_from' => "{$day}:{$city}:{$i}", 'face' => MCC_OUTFIT_FACES + $n(0, 90000000), 'name' => MCC_OUTFIT_FIRST[$n(1, count(MCC_OUTFIT_FIRST))] . ' ' . MCC_OUTFIT_LAST[$n(2, count(MCC_OUTFIT_LAST))],
            'trade' => $trades[($from + $i * 2) % count($trades)], 'strength' => array_keys(MCC_OUTFIT_STRENGTHS)[$n(3, count(MCC_OUTFIT_STRENGTHS))], 'flaw' => array_keys(MCC_OUTFIT_FLAWS)[$n(4, count(MCC_OUTFIT_FLAWS))],
            'level' => 1 + ($n(5, 5) === 0 ? 1 : 0), 'loyalty' => MCC_OUTFIT_LOYALTY['start']];
    }
    return $out;
}

/** Where somebody is: 'back' (from an errand, with something to say), 'out', 'cells', 'post' (on a block), 'right' or 'free'. */
function outfit_state(array $m, int $now): string
{
    return match (true) {
        $m['errand'] !== '' => (int)$m['ends'] <= $now ? 'back' : 'out',
        (int)$m['cells_until'] > $now => 'cells',
        (int)($m['posted'] ?? 0) > 0 => 'post',              // on a corner of yours: engine/mods/Rackets.php
        (int)$m['right_hand'] === 1 => 'right',
        default => 'free',
    };
}

function outfit_members(int $userid): array
{
    global $db;
    return $db->all('SELECT * FROM `v4_outfit` WHERE `userid` = ? ORDER BY `id`', [$userid]);
}

/** Loyalty after a change. The old-fashioned lose it half as fast. */
function outfit_loyalty(array $m, int $by): int
{
    return max(0, min(100, (int)$m['loyalty'] + ($by < 0 && $m['strength'] === 'loyal' ? -intdiv(1 - $by, 2) : $by)));
}

/** Hours somebody has worked today. */
function outfit_worked(array $m, int $now): int
{
    return $m['day'] === date('Y-m-d', $now) ? (int)$m['day_hours'] : 0;
}

/**
 * Those whose wages have run out think less of the player every six hours, and leave when there is nothing left.
 * Worked out on a visit. Returns the names of those who have gone.
 */
function outfit_settle(int $userid, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $late = fn (array $m): int => intdiv($now - max((int)$m['paid_until'], (int)$m['docked']), 21600);
    if (!array_filter(outfit_members($userid), fn (array $m): bool => $late($m) > 0)) {
        return [];
    }
    return $db->transaction(function () use ($db, $userid, $late) {
        $gone = [];
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        foreach ($db->all('SELECT * FROM `v4_outfit` WHERE `userid` = ? FOR UPDATE', [$userid]) as $m) {
            $n = $late($m);
            if ($n < 1) {
                continue;
            }
            $left = outfit_loyalty($m, MCC_OUTFIT_LOYALTY['unpaid'] * min(200, $n));
            if ($left > 0) {
                $db->exec('UPDATE `v4_outfit` SET `loyalty` = ?, `docked` = ? WHERE `id` = ?', [$left, max((int)$m['paid_until'], (int)$m['docked']) + $n * 21600, (int)$m['id']]);
                continue;
            }
            $db->exec('DELETE FROM `v4_outfit` WHERE `id` = ?', [(int)$m['id']]);
            event_add($userid, e($m['name']) . " got tired of waiting to be paid, and left. <a href='outfit.php'>Your Outfit</a>");
            $gone[] = $m['name'];
        }
        return $gone;
    });
}

/**
 * One piece of business with the outfit. The player's row is locked first, so requests from several devices take
 * turns. $work gets the player and the people (id => row) and returns what happened, or a sentence saying why not,
 * in which case nothing has changed.
 */
function outfit_do(int $userid, callable $work, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    return $db->transaction(function () use ($db, $userid, $work, $now) {
        $u = $db->row('SELECT `userid`, `level`, `location`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $people = array_column($db->all('SELECT * FROM `v4_outfit` WHERE `userid` = ? ORDER BY `id` FOR UPDATE', [$userid]), null, 'id');
        return $u === null ? 'Nobody knows you.' : $work($u, $people, $now);
    });
}

function outfit_hire(int $userid, int $place, ?int $now = null): array|string
{
    global $db;
    return outfit_do($userid, function (array $u, array $people, int $now) use ($db, $userid, $place) {
        $r = outfit_recruits($userid, (int)$u['location'], date('Y-m-d', $now))[$place] ?? null;
        if ($r === null) {
            return 'There is nobody there.';
        }
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            return 'You cannot hire anyone from in here.';
        }
        if (count($people) >= outfit_places((int)$u['level']) + (outfit_places((int)$u['level']) > 0 ? patron_extra($userid, 'place') : 0)) {
            return $people ? 'You cannot keep more than ' . count($people) . ' at your level.' : 'Nobody will work for you before level ' . MCC_OUTFIT_LEVEL . '.';
        }
        // whoever has been hired today is remembered even if they have since left, so nobody is hired twice
        $db->run('INSERT IGNORE INTO `v3_perk_uses` (`userid`, `day`, `perk`, `uses`) VALUES (?, ?, ?, 0)', [$userid, date('Y-m-d', $now), "outfit_{$u['location']}_{$place}"]);
        $price = outfit_hire_price($r, (int)$u['level']);
        if (!$db->attempt(fn () => $db->exec('UPDATE `v3_perk_uses` SET `uses` = 1 WHERE `userid` = ? AND `day` = ? AND `perk` = ? AND `uses` = 0', [$userid, date('Y-m-d', $now), "outfit_{$u['location']}_{$place}"]) === 1 && wallet_take($userid, 'money', $price))) {
            return isset(outfit_hired_today($userid, (int)$u['location'], $now)[$place]) ? e($r['name']) . ' is spoken for.' : e($r['name']) . ' wants ' . money_formatter($price) . ' up front.';
        }
        $id = $db->insert('v4_outfit', $r + ['userid' => $userid, 'hired' => $now, 'paid_until' => $now + 86400]);
        return ['money' => -$price, 'id' => $id, 'name' => $r['name']];
    }, $now);
}

/** Which of today's recruits in a city the player has already hired: [place => true]. */
function outfit_hired_today(int $userid, int $city, ?int $now = null): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `perk` FROM `v3_perk_uses` WHERE `userid` = ? AND `day` = ? AND `perk` IN (' . implode(', ', array_fill(0, MCC_OUTFIT_POOL, '?')) . ') AND `uses` > 0',
        [$userid, date('Y-m-d', $now ?? time()), ...array_map(fn (int $i): string => "outfit_{$city}_{$i}", range(0, MCC_OUTFIT_POOL - 1))]) as $r) {
        $out[(int)substr($r['perk'], strrpos($r['perk'], '_') + 1)] = true;
    }
    return $out;
}

function outfit_send(int $userid, int $id, string $errand, int $hours, ?int $now = null): array|string
{
    if (!isset(MCC_OUTFIT_ERRANDS[$errand], MCC_OUTFIT_HOURS[$hours])) {
        return 'Say what they should do, and for how long.';
    }
    return outfit_do($userid, fn (array $u, array $people, int $now): array|string => outfit_cannot($people[$id] ?? null, $hours, $now) ?? outfit_away($people[$id], $errand, $hours, $now), $now);
}

/**
 * Hear what somebody back from an errand has to say. The errand is taken off them in the same locked step as the pay,
 * so it pays once. Returns what outfit_hear() does.
 */
function outfit_collect(int $userid, int $id, ?int $now = null): array|string
{
    $out = outfit_do($userid, function (array $u, array $people, int $now) use ($id) {
        $m = $people[$id] ?? null;
        if ($m === null) {
            return 'They do not work for you.';
        }
        return outfit_state($m, $now) === 'back' ? outfit_hear($u, $m, $now) : e($m['name']) . ' has nothing to tell you yet.';
    }, $now);
    if (is_array($out) && !$out['caught']) {
        progress_add($userid, 'errands');
    }
    return $out;
}

/**
 * What one person has to say, paid and written down. Only under outfit_do(), and only for somebody who is back.
 * Returns ['name', 'tone', 'text' (plain), 'gains' => for play_outcome(), 'caught'].
 */
function outfit_hear(array $u, array $m, int $now): array
{
    global $db;
    [$userid, $id] = [(int)$u['userid'], (int)$m['id']];
    [$errand, $hours, $level] = [$m['errand'], (int)$m['hours'], (int)$u['level']];
    $odds = outfit_odds($m, $errand, $hours, $level);
    $caught = random_int(1, 100) <= $odds['risk'];
    $xp = (int)round($hours * ($caught ? 0.5 : 1) * ($odds['fit'] === 'poor' ? 0.5 : 1) * ($m['strength'] === 'quick' ? 1.5 : 1));
    $by = $caught ? MCC_OUTFIT_LOYALTY['cells'] : (MCC_OUTFIT_LOYALTY[$odds['fit']] ?? 0) * ($odds['fit'] === 'poor' && $m['flaw'] === 'proud' ? 2 : 1);
    $loyalty = outfit_loyalty($m, $by);
    [$cells, $gains, $tone, $say] = [0, [], 'win', array_filter([outfit_ask_told($m)])];
    if ($caught) {
        $stay = random_int(MCC_OUTFIT_CELLS[0], MCC_OUTFIT_CELLS[1]);
        $cells = $now + $stay * 3600;
        $tone = 'lose';
        $say[] = "Picked up on the way home. The money is gone, and there are {$stay} hours to do in the cells.";
    } elseif ((int)$m['loyalty'] < MCC_OUTFIT_SHAKY && random_int(1, 100) <= MCC_OUTFIT_SHAKY_CHANCE) {
        $tone = 'lose';
        $say[] = 'Came back with empty hands and a story. You do not believe it.';
    } else {
        $money = random_int($odds['lo'], $odds['hi']);
        wallet_give($userid, 'money', $money);
        $gains['money'] = $money;
        $job = outfit_job((string)($m['job'] ?? ''));
        $say[] = $job !== null ? "{$job['name']}: seen to." : ['collect' => 'Most of them paid.', 'run' => 'The parcel got where it was going.', 'watch' => 'A long time under a lamp post.', 'palms' => 'The right hands were shaken.', 'books' => 'The sums say what you want them to.'][$errand];
        if ($errand === 'run' && random_int(1, 100) <= MCC_OUTFIT_ITEM * $hours * ($m['strength'] === 'fingers' ? 2 : 1)) {
            $item = outfit_find($level);
            if ($item !== null) {
                item_add($userid, (int)$item['itmid'], 1);
                $gains['item'] = $item['itmname'];
                $say[] = 'Something fell off the back.';
            }
        }
        if ($errand === 'watch' && random_int(1, 100) <= MCC_OUTFIT_WORD * $hours) {
            $exp = max(1, (int)round(($level + 1) ** 2 * 0.022 * $hours));
            $exp = (int)bonus_apply($exp, $userid, 'exp_gain');
            $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
            $gains['exp'] = $exp;
            $word = outfit_word($userid, $level);
            $say[] = $word ?? 'You know the streets a little better.';
        }
        if ($errand === 'palms' && function_exists('still_cool')) {
            $off = still_cool($userid, (int)ceil(MCC_OUTFIT_COOL * $hours * MCC_OUTFIT_FIT[$odds['fit']] / 100), $now);
            if ($off > 0) {
                $say[] = "Attention on your cellar is down by {$off}.";
            }
        }
    }
    [$at, $up] = [(int)$m['level'], false];
    $xp += (int)$m['xp'];
    while ($at < MCC_OUTFIT_MAX && $xp >= outfit_xp_needed($at)) {
        $xp -= outfit_xp_needed($at++);
        $up = true;
    }
    if ($up) {
        $say[] = "Better at it, too: level {$at} now.";
    }
    $text = implode(' ', $say);
    $kept = strlen($text) <= 200 ? $text : substr($text, 0, (strrpos(substr($text, 0, 200), '. ') ?: 199) + 1);        // whole sentences, as many as there is room for
    $db->exec("UPDATE `v4_outfit` SET `errand` = '', `hours` = 0, `ends` = 0, `was` = ?, `was_hours` = ?, `job` = '', `job_pay` = 0, `job_risk` = 0, `ask` = '', `ask_at` = 0, `answer` = 0, `cells_until` = ?, `level` = ?, `xp` = ?, `loyalty` = ?, `last` = ? WHERE `id` = ?", [$errand, $hours, $cells, $at, $at >= MCC_OUTFIT_MAX ? 0 : $xp, $loyalty, $kept, $id]);
    return ['name' => $m['name'], 'tone' => $tone, 'text' => $text, 'gains' => $gains, 'caught' => $caught];
}

/** Something a shop sells that a player of this level might be brought. */
function outfit_find(int $level): ?array
{
    global $db;
    $all = $db->all('SELECT `itmid`, `itmname` FROM `items` WHERE `itmbuyable` = 1 AND `itmbuyprice` BETWEEN 1 AND ? ORDER BY `itmbuyprice` DESC LIMIT 12', [400 + 150 * min(MCC_OUTFIT_LEVEL_CAP, $level)]);
    return $all ? $all[random_int(0, count($all) - 1)] : null;
}

/** Word from the street: somebody near the player's level, in the same city, who is carrying more than they should. Null when there is nobody. */
function outfit_word(int $userid, int $level): ?string
{
    global $db;
    $all = $db->all('SELECT `u`.`username`, `u`.`money`, `c`.`cityname` FROM `users` AS `me` INNER JOIN `users` AS `u` ON `u`.`location` = `me`.`location` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location`
        WHERE `me`.`userid` = ? AND `u`.`userid` <> `me`.`userid` AND `u`.`user_level` = 1 AND `u`.`level` BETWEEN ? AND ? AND `u`.`jail` = 0 AND `u`.`hospital` = 0 AND `u`.`money` >= ? AND `u`.`laston` > ? ORDER BY `u`.`money` DESC LIMIT 5',
        [$userid, max(1, $level - 5), $level + 5, 2000 * $level, time() - 86400]);
    if (!$all) {
        return null;
    }
    $t = $all[random_int(0, count($all) - 1)];
    $round = 10 ** (strlen((string)$t['money']) - 1);
    return "Word is that {$t['username']} is walking round {$t['cityname']} with over $" . number_format(intdiv((int)$t['money'], $round) * $round) . ' in their coat.';
}

/** Pay a day's wage to one person, or ($id 0) to everyone who is due one. */
function outfit_pay(int $userid, int $id, ?int $now = null): array|string
{
    global $db;
    return outfit_do($userid, function (array $u, array $people, int $now) use ($db, $userid, $id) {
        if ($id > 0 && !isset($people[$id])) {
            return 'They do not work for you.';
        }
        $due = outfit_due($id > 0 ? [$people[$id]] : $people, $now, $id > 0 ? MCC_OUTFIT_PAY_AHEAD - 1 : 1);
        if (!$due) {
            return $id > 0 ? 'A week ahead is enough for anyone.' : 'Everyone is paid up.';
        }
        $sum = array_sum(array_map(fn (array $m): int => outfit_wage($m, (int)$u['level']), $due));
        if (!wallet_take($userid, 'money', $sum)) {
            return 'That is ' . money_formatter($sum) . ', and you do not have it on you.';
        }
        foreach ($due as $m) {
            $db->exec('UPDATE `v4_outfit` SET `paid_until` = ? WHERE `id` = ?', [max($now, (int)$m['paid_until']) + 86400, (int)$m['id']]);
        }
        return ['money' => -$sum, 'count' => count($due), 'name' => $due[0]['name']];
    }, $now);
}

/** Those with less than $days days paid ahead. */
function outfit_due(array $people, int $now, int $days = 1): array
{
    return array_values(array_filter($people, fn (array $m): bool => (int)$m['paid_until'] <= $now + $days * 86400));
}

function outfit_bail_price(array $m, int $level): int
{
    return intdiv(outfit_wage($m, $level) * 3, 2);
}

function outfit_bail(int $userid, int $id, ?int $now = null): array|string
{
    global $db;
    return outfit_do($userid, function (array $u, array $people, int $now) use ($db, $userid, $id) {
        $m = $people[$id] ?? null;
        if ($m === null || outfit_state($m, $now) !== 'cells') {
            return 'They are not in a cell.';
        }
        $price = outfit_bail_price($m, (int)$u['level']);
        if (!wallet_take($userid, 'money', $price)) {
            return 'The desk sergeant wants ' . money_formatter($price) . '.';
        }
        $db->exec('UPDATE `v4_outfit` SET `cells_until` = 0, `loyalty` = ? WHERE `id` = ?', [outfit_loyalty($m, MCC_OUTFIT_LOYALTY['bail']), $id]);
        return ['money' => -$price, 'name' => $m['name']];
    }, $now);
}

function outfit_round_price(array $people, int $level): int
{
    return intdiv(array_sum(array_map(fn (array $m): int => outfit_wage($m, $level), $people)) * 3, 4);
}

/** Drinks for everyone, once a day: it buys a little loyalty. */
function outfit_round(int $userid, ?int $now = null): array|string
{
    global $db;
    return outfit_do($userid, function (array $u, array $people, int $now) use ($db, $userid) {
        if (!$people) {
            return 'You would be drinking alone.';
        }
        $price = outfit_round_price($people, (int)$u['level']);
        $why = 'The bill is ' . money_formatter($price) . ', and you do not have it on you.';
        $ok = $db->attempt(function () use ($db, $userid, $people, $now, $price, &$why) {
            $day = date('Y-m-d', $now);
            $db->run("INSERT IGNORE INTO `v3_perk_uses` (`userid`, `day`, `perk`, `uses`) VALUES (?, ?, 'outfit_round', 0)", [$userid, $day]);
            if ($db->exec("UPDATE `v3_perk_uses` SET `uses` = 1 WHERE `userid` = ? AND `day` = ? AND `perk` = 'outfit_round' AND `uses` = 0", [$userid, $day]) !== 1) {
                $why = 'One round a day. They have work to do.';
                return false;
            }
            foreach ($people as $m) {
                $db->exec('UPDATE `v4_outfit` SET `loyalty` = ? WHERE `id` = ?', [outfit_loyalty($m, MCC_OUTFIT_LOYALTY['round']), (int)$m['id']]);
            }
            return wallet_take($userid, 'money', $price);
        });
        return $ok ? ['money' => -$price] : $why;
    }, $now);
}

/** Put somebody at the player's right hand, or (if they are there) send them back to work. */
function outfit_right_hand(int $userid, int $id, bool $on, ?int $now = null): array|string
{
    global $db;
    return outfit_do($userid, function (array $u, array $people, int $now) use ($db, $userid, $id, $on) {
        $m = $people[$id] ?? null;
        if ($m === null) {
            return 'They do not work for you.';
        }
        if ($on && outfit_state($m, $now) !== 'free') {
            return e($m['name']) . ((int)$m['right_hand'] ? ' already is.' : ' is busy.');
        }
        $db->exec('UPDATE `v4_outfit` SET `right_hand` = IF(`id` = ?, ?, IF(? = 1, 0, `right_hand`)) WHERE `userid` = ?', [$id, (int)$on, (int)$on, $userid]);
        return ['name' => $m['name']];
    }, $now);
}

function outfit_let_go(int $userid, int $id, ?int $now = null): array|string
{
    global $db;
    return outfit_do($userid, function (array $u, array $people, int $now) use ($db, $userid, $id) {
        $m = $people[$id] ?? null;
        if ($m === null) {
            return 'They do not work for you.';
        }
        if ($m['errand'] !== '') {
            return 'Wait until ' . e($m['name']) . ' is back and has told you how it went.';
        }
        $db->exec('DELETE FROM `v4_outfit` WHERE `id` = ? AND `userid` = ?', [$id, $userid]);
        return ['name' => $m['name']];
    }, $now);
}

/** What somebody lends as a right hand: [kind, percent]. */
function outfit_gift(array $m): array
{
    [$kind, $lo, $hi] = MCC_OUTFIT_TRADES[$m['trade']]['gives'];
    return [$kind, $lo + intdiv(($hi - $lo) * ((int)$m['level'] - 1), MCC_OUTFIT_MAX - 1)];
}

/** What a player's bonuses are made of, asked for together, once a page for each player: their right hand, `door` (what the fighter on their door is good for) and `skills` ('fingers:2,nerve:1'). */
function outfit_beside(int $userid): array
{
    if (!isset($GLOBALS['mcc_beside'][$userid])) {
        beside_row('outfit', $userid);
    }
    return $GLOBALS['mcc_beside'][$userid];
}
beside('outfit', "`ou`.`trade`, `ou`.`level`, `ou`.`paid_until`, COALESCE((SELECT 1 + (`od`.`power` + `od`.`heart`) DIV 600 FROM `v4_corner_fighters` AS `od` WHERE `od`.`userid` = `w`.`who` AND `od`.`state` = 'door' LIMIT 1), 0) AS `door`,
    (SELECT GROUP_CONCAT(`os`.`skill`, ':', `os`.`ranks`) FROM `v4_skills` AS `os` WHERE `os`.`userid` = `w`.`who`) AS `skills`", 'LEFT JOIN `v4_outfit` AS `ou` ON `ou`.`userid` = `w`.`who` AND `ou`.`right_hand` = 1', function (int $id, array $r): void {
        $GLOBALS['mcc_beside'][$id] ??= $r;
    });

/** The right hand's bonus. Only while they are paid. */
function outfit_bonus(int $userid, string $kind): int
{
    static $kept = [];
    if (!isset($kept[$userid])) {
        $m = outfit_beside($userid);
        $kept[$userid] = $m['trade'] === null || (int)$m['paid_until'] <= time() || !isset(MCC_OUTFIT_TRADES[$m['trade']]) ? ['', 0] : outfit_gift($m);
    }
    return $kept[$userid][0] === $kind ? $kept[$userid][1] : 0;
}

bonus_provide('outfit_bonus', 'Your outfit', 'outfit.php');
