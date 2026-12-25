<?php
declare(strict_types=1);

/**
 * LMCodes: Ringway Prestige, the showroom. Modern cars, new, at the full price.
 *
 * THE FLOOR. Nine cars a week, the same for everybody, out of MCC_MODERN_CARS: two of each of the first four classes and one of the
 * fifth, taken in turn so that everything comes round (showroom_floor()). Only what is on the floor can be bought. One stands in the
 * middle, and the colour it is in costs nothing on it that week. A car is sold to somebody who could meet one like it in the street by
 * their level (MCC_MOTORS_CLASS_LEVEL): the purses of the races go by class, and nobody should buy their way into those early.
 *
 * A SINK. Nothing is ever knocked off the price of a car. A colour, wheels, seats, extras and a plate cost more and count for nothing
 * when it is sold: they are drawn, and that is all they do. The fence gives 55% of the book price on an ordinary day, and with every
 * wind behind it (a good day, a body he is after, the right ship) 97%. So nobody gets back what they paid. Two things would break that,
 * and showroom_ties() stops both: a car that is not paid for yet cannot be sold or stripped, and a car stolen to order cannot be sold at all.
 *
 * FINANCE. A quarter down, or the old car if that is more, and the rest over eight weeks with a tenth on top. The week's sum is taken
 * from the pocket, then the bank. If it is not there Accounts writes, kindly, twice, three days apart, and adds nothing. After that the
 * car goes back, whatever is owed goes with it, and anything it is worth beyond that comes back to them. The debt is never more than the car.
 *
 * THE LIST. The three rarest are not on the floor. A place on the list costs a tenth of the price, which comes off the car or comes back.
 * Each Monday the ones who have waited longest are told: two, or one in six if that is more, so nobody waits more than a few weeks however
 * long the list is. A place cannot be bought, sold or passed on, and there is nothing that moves anybody up.
 *
 * ROUND THE BACK. Norris takes orders both ways. He will have one stolen for you: MCC_SHOWROOM_JOB percent of the price in two halves, and
 * going for it is one of the four car jobs of the day (v4_motor_jobs), with its nerve and its risk. It comes used and hot. And he has two
 * cars on his slate each week, for which he gives MCC_SHOWROOM_SLATE percent more than the fence: they still have to be taken off the
 * street, by the same four jobs, so all he adds is that much of two cars a week. tools/dev/dealer_sim.php works it out: under 1% of a day.
 *
 * THE MEET. On Sundays, owners' cars side by side. A nod is a nod: it is counted and it is worth nothing.
 *
 * Everything that changes something goes through motors_do(), so a player's garage and user row are locked, in that order.
 */
const MCC_SHOWROOM_NAME = 'Ringway Prestige';
const MCC_SHOWROOM_RARE = ['cavallo', 'phantasm', 'veloce'];
const MCC_SHOWROOM_ON = [1 => 2, 2, 2, 2, 1];              // cars on the floor, by class
/** name, colour, finish, percent of the price, and the nearest thing in the lock-up's own paint shop (what the car is on its papers). */
const MCC_SHOWROOM_COATS = [
    'slate' => ['Wet Slate', '#5E666E', 'solid', 0, 'dove'], 'chalk' => ['Divorce White', '#DEDCD5', 'solid', 0, 'cream'], 'night' => ['Night Shift Black', '#1B1C22', 'solid', 0, 'black'],
    'red' => ['Brake Light Red', '#A8231F', 'solid', 1, 'brick'], 'yellow' => ['Headache Yellow', '#E0B21C', 'solid', 1, 'tan'], 'silver' => ['Airport Silver', '#A9B0B6', 'metal', 1, 'dove'],
    'navy' => ['Alibi Blue', '#1F4A86', 'metal', 2, 'navy'], 'green' => ['Tax Return Green', '#1E5B41', 'metal', 2, 'bottle'], 'copper' => ['Stolen Copper', '#A4582F', 'metal', 2, 'brick'],
    'putty' => ['Matt Putty', '#8C8674', 'matt', 3, 'tan'], 'void' => ['Matt Nothing', '#26282C', 'matt', 3, 'black'], 'plum' => ['Last Orders Plum', '#5B2A55', 'pearl', 4, 'plum'], 'mint' => ['Duty Free Mint', '#6FB5A0', 'pearl', 4, 'teal'],
];
/** What the lock-up calls the nearest wheels it has, so that a car looks much the same in there, and what its wheels are called here. */
const MCC_SHOWROOM_RIMS_THERE = ['aero' => 'disc', 'ink' => 'black', 'dish' => 'deep', 'gold' => 'mesh'];
const MCC_SHOWROOM_RIMS_HERE = ['disc' => 'aero', 'black' => 'ink', 'deep' => 'dish', 'mesh' => 'gold', 'white' => 'dish'];
const MCC_SHOWROOM_RIMS = [
    'plain' => ['As it comes', 0, 'Nine spokes. Nobody has ever remarked on them.'], 'five' => ['Five spokes', 2, 'The ones a child draws, and the child is right.'], 'split' => ['Split sevens', 3, 'Fourteen spokes that say seven.'],
    'aero' => ['Wind cheaters', 3, 'Four more miles to the charge, and it looks like a dinner service.'], 'ink' => ['All black', 3, 'For people who like to be told that they have forgotten the wheels.'], 'dish' => ['Deep dish', 4, 'You could eat out of them. Darren has.'],
    'gold' => ['Gold mesh', 5, 'Won a rally once, on another car, in another country.'],
];
/** name, percent, the hide, the stitching, a line */
const MCC_SHOWROOM_SEATS = [
    'cloth' => ['Grey cloth', 0, '#3B3E44', '#70757D', 'It has survived a taxi firm.'], 'tartan' => ['Tartan', 1, '#4A3B36', '#C9B98F', 'Clan unknown. They have been asked.'], 'black' => ['Black leather', 3, '#232428', '#8A8E95', 'Hot in summer, cold in winter, wipes clean of both.'],
    'tan' => ['Saddle tan', 4, '#8F5B34', '#E6CFA6', 'Smells like a shoe shop that is doing well.'], 'oxblood' => ['Oxblood', 4, '#64262A', '#C98F84', 'It will not show the wine.'], 'cream' => ['Cream hide', 6, '#CFC4AC', '#8C7A58', 'It will show the wine.'],
];
/** name, percent, a line, and the bodies it can go on (none: any) */
const MCC_SHOWROOM_EXTRAS = [
    'tint' => ['Black glass', 2, 'Everybody will wonder who it is. It is only you.', []], 'line' => ['A gold coachline', 1, 'By hand, by a man called Eric, in one breath.', []], 'sound' => ['A bigger stereo', 2, 'It has a fuse box of its own, and the neighbours have a petition.', []],
    'heat' => ['Heated everything', 2, 'Seats, wheel, mirrors, and a cup holder that has opinions about tea.', []], 'glow' => ['Lights underneath', 2, 'So that the road can see you.', []], 'box' => ['A box for the roof', 1, 'For skis. Nobody has said skis.', ['suv', 'estate', 'hatch']],
    'stars' => ['Stars in the roof', 4, 'Eight hundred little lamps, put in one by one. The Plough is upside down.', []], 'hook' => ['A tow bar', 1, 'You will be asked to help everybody move, for ever.', ['suv', 'estate', 'hatch', 'saloon', 'pickup', 'van']],
];
const MCC_SHOWROOM_EXTRAS_MOST = 5;
const MCC_SHOWROOM_LEVEL = 5;              // finance from here
const MCC_SHOWROOM_DOWN = 25;              // percent of the price
const MCC_SHOWROOM_WEEKS = 8;
const MCC_SHOWROOM_CHARGE = 10;            // percent of the loan, spread over the weeks; what has not been reached is dropped when it is paid off early
const MCC_SHOWROOM_DAYS = 14;              // ordinary days' pay: the most that is lent
const MCC_SHOWROOM_GRACE = 3 * 86400;
const MCC_SHOWROOM_BACK = 40;              // percent of the list price, for one in perfect order, that a car taken back is sold for: a little more than it would fetch, so nobody is worse off for having told them, and nobody better
const MCC_SHOWROOM_SHUT = 30 * 86400;      // no finance for this long after that
const MCC_SHOWROOM_LIST_DOWN = 10;         // percent of the price, for a place on the list
const MCC_SHOWROOM_LIST_HOLD = 7 * 86400;  // how long one is kept for somebody whose turn it is
const MCC_SHOWROOM_JOB = 60;               // percent of the list price for one stolen to order, half of it before and half after
const MCC_SHOWROOM_JOB_COND = [68, 80];
const MCC_SHOWROOM_JOB_KEEP = 10;          // percent of the first half that Norris keeps if you call it off
const MCC_SHOWROOM_JOB_EXP = [1 => 20, 60, 140, 280, 500];
const MCC_SHOWROOM_SLATE = 115;            // percent of the fence's price
const MCC_SHOWROOM_PLATE = [1 => 5000000, 1500000, 500000, 180000, 75000, 35000, 18000];      // by how many characters
const MCC_SHOWROOM_PLATES = 6;             // plates a player may have
const MCC_SHOWROOM_NODS = 5;               // nods a player has each Sunday
/** What a plate may not say, however it is spelt: rot13, so that this file can be read aloud. The second list only counts as the whole plate. */
const MCC_SHOWROOM_RUDE = ['shpx', 'shx', 'phag', 'xhag', 'jnax', 'fuvg', 'gjng', 'ovgpu', 'juber', 'avtt', 'snttbg', 'cnxv', 'ergneq', 'fcnfgvp', 'genaal', 'anmv', 'uvgyre', 'encvfg', 'cnrqb', 'cravf', 'intvan', 'cbea', 'phzfubg', 'xxx', 'jbt', 'lvq', 'puvax', 'wrjf', 'ornare', 'gvgf', 'fyhg', 'chffl', 'qvyqb', 'wvmm'];
const MCC_SHOWROOM_RUDE_WHOLE = ['encr', 'nany', 'fcvp', 'qlxr', 'snt', 'sntf', 'snaal', 'gvg', 'nff', 'nefr', 'phz', 'frk', 'qvpx', 'pbpx', 'cevpx', 'tbbx', 'wnc', 'xvxr', 'fynt', 'cvff', 'pbba', 'qntb', 'ff', 'vfvf', 'urvy', 'nqzva', 'fgnss', 'zbq', 'bjare', 'cbbs', 'ubzb', 'gneq', 'fcnm', 'ulzvr', 'tvzc', 'abapr', 'crqb', 'obyybk', 'gbffre', 'zvatr', 'arteb', 'avt', 'avtn', 'avte', 'nqbys', 'tlccb', 'encre'];

// ---------------------------------------------------------------- the cars and what they cost

/** Any car by its model, old or new: ['name', 'class', 'body', 'price']. */
function showroom_spec(string $model): array
{
    if (isset(MCC_MODERN_CARS[$model])) {
        [$maker, $name, $body, $class, $price] = MCC_MODERN_CARS[$model];
        return ['name' => "{$maker} {$name}", 'class' => $class, 'body' => $body, 'price' => $price];
    }
    [$name, $class, $body, $price] = MCC_MOTORS_MODELS[$model] ?? ['car', 1, 'coupe', 0];
    return ['name' => $name, 'class' => $class, 'body' => $body, 'price' => $price];
}

/** A week as a number that goes up by one, whatever the year does. */
function showroom_week_no(string $week): int
{
    return intdiv((int)strtotime(substr($week, 0, 4) . 'W' . substr($week, 6) . ' 12:00:00 UTC'), 7 * 86400);
}

/** What is on the floor in a week: ['star' => model, 'coat' => the colour that is free on it, 'cars' => [model => the colour it stands there in]]. */
function showroom_floor(?string $week = null): array
{
    $week ??= turf_week();
    return once("showroom_floor_{$week}", function () use ($week): array {
        $n = showroom_week_no($week);
        $coats = array_keys(MCC_SHOWROOM_COATS);
        $cars = [];
        foreach (MCC_SHOWROOM_ON as $class => $many) {
            $all = array_keys(array_filter(MCC_MODERN_CARS, fn (array $c, string $k): bool => $c[3] === $class && !in_array($k, MCC_SHOWROOM_RARE, true), ARRAY_FILTER_USE_BOTH));
            for ($i = 0; $i < $many; $i++) {                 // on by so many each week: every one of a class has been seen before any comes back
                $k = $all[($n * $many + $i) % count($all)];
                $cars[$k] = $coats[($n * 5 + count($cars) * 7) % count($coats)];
            }
        }
        $star = array_keys($cars)[$n * 2 % count($cars)];
        // the one in the middle is in something worth having for nothing
        $dear = array_keys(array_filter(MCC_SHOWROOM_COATS, fn (array $c): bool => $c[3] >= 2));
        $cars[$star] = $dear[$n % count($dear)];
        return ['star' => $star, 'coat' => $cars[$star], 'cars' => $cars];
    });
}

/** Whatever was sent, made into something that can be ordered for this model. */
function showroom_picks(string $model, array $from): array
{
    $body = MCC_MODERN_CARS[$model][2];
    $of = fn (string $k, array $all, string $or): string => is_string($from[$k] ?? null) && isset($all[$from[$k]]) ? $from[$k] : $or;
    $extras = array_filter(array_keys(MCC_SHOWROOM_EXTRAS), fn (string $k): bool => in_array($k, is_array($from['extras'] ?? null) ? $from['extras'] : [], true)
        && (MCC_SHOWROOM_EXTRAS[$k][3] === [] || in_array($body, MCC_SHOWROOM_EXTRAS[$k][3], true)));
    return ['coat' => $of('coat', MCC_SHOWROOM_COATS, 'slate'), 'rims' => $of('rims', MCC_SHOWROOM_RIMS, 'plain'), 'seats' => $of('seats', MCC_SHOWROOM_SEATS, 'cloth'), 'extras' => array_slice(array_values($extras), 0, MCC_SHOWROOM_EXTRAS_MOST)];
}

/** The bill: ['list' => the car, 'lines' => [[words, sum], ...], 'total']. $free: a colour that costs nothing, $gift: the dearest extra is thrown in. */
function showroom_bill(string $model, array $p, string $free = '', bool $gift = false): array
{
    $list = MCC_MODERN_CARS[$model][4];
    $of = fn (int $percent): int => (int)(round($list * $percent / 1000) * 10);
    $lines = [];
    $coat = MCC_SHOWROOM_COATS[$p['coat']];
    $coat[3] > 0 && $lines[] = [$coat[0], $p['coat'] === $free ? 0 : $of($coat[3])];
    MCC_SHOWROOM_RIMS[$p['rims']][1] > 0 && $lines[] = [MCC_SHOWROOM_RIMS[$p['rims']][0], $of(MCC_SHOWROOM_RIMS[$p['rims']][1])];
    MCC_SHOWROOM_SEATS[$p['seats']][1] > 0 && $lines[] = [MCC_SHOWROOM_SEATS[$p['seats']][0], $of(MCC_SHOWROOM_SEATS[$p['seats']][1])];
    $extras = $p['extras'];
    usort($extras, fn (string $a, string $b): int => MCC_SHOWROOM_EXTRAS[$b][1] <=> MCC_SHOWROOM_EXTRAS[$a][1]);
    foreach ($extras as $i => $k) {
        $lines[] = [MCC_SHOWROOM_EXTRAS[$k][0], $gift && $i === 0 ? 0 : $of(MCC_SHOWROOM_EXTRAS[$k][1])];
    }
    return ['list' => $list, 'lines' => $lines, 'total' => $list + array_sum(array_column($lines, 1))];
}

/** How the rest is paid: null when it cannot be. $trade is what their old car is worth. */
function showroom_terms(int $total, int $trade = 0): array
{
    $down = max((int)ceil($total * MCC_SHOWROOM_DOWN / 100), min($trade, $total));
    $loan = $total - $down;
    $owed = $loan + (int)ceil($loan * MCC_SHOWROOM_CHARGE / 100);
    return ['down' => $down, 'now' => $down - min($trade, $total), 'loan' => $loan, 'owed' => $owed, 'weekly' => (int)ceil($owed / MCC_SHOWROOM_WEEKS)];
}

/** What it takes to be rid of the debt today: the charge for the weeks that have not come is dropped. */
function showroom_off(array $s): int
{
    return min((int)$s['owed'], (int)ceil((int)$s['owed'] * 100 / (100 + MCC_SHOWROOM_CHARGE)));
}

/** Why somebody cannot have finance, or null. */
function showroom_bars(int $userid, int $level, int $loan, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    if ($level < MCC_SHOWROOM_LEVEL) {
        return 'Accounts would like to have heard of you. Come back at level ' . MCC_SHOWROOM_LEVEL . '.';
    }
    if ($db->value('SELECT 1 FROM `v4_showroom_cars` WHERE `userid` = ? AND `owed` > 0 LIMIT 1', [$userid]) !== null) {
        return 'One at a time. Finish paying for the one that you have.';
    }
    if ((int)$db->value('SELECT `shut` FROM `v4_showroom_people` WHERE `userid` = ?', [$userid], 0) > $now) {
        return 'Accounts had to send for a car of yours. She needs a month to get over it.';
    }
    $most = (int)(floor(ordinary_day($level) * MCC_SHOWROOM_DAYS / 1000) * 1000);
    return $loan > $most ? 'At level ' . $level . ' Accounts lends ' . money_formatter($most) . ' at the most. Put more down, or a car with it.' : null;
}

/** Why a car is not theirs to let go of, or null. $to: 'money' for a sale, 'parts' for the breaker. Asked by motors_sell(), motors_strip() and port_send_car(). */
function showroom_ties(int $car, string $to = 'money'): ?string
{
    global $db;
    $s = $db->row('SELECT `owed`, `source` FROM `v4_showroom_cars` WHERE `car` = ?', [$car]);
    if ($s === null) {
        return null;
    }
    if ((int)$s['owed'] > 0) {
        return 'There is still ' . money_formatter((int)$s['owed']) . ' to pay on it at the showroom. Until then it is mostly theirs.';
    }
    return $s['source'] === 'order' && $to === 'money' ? 'He reads the number on the engine and gives you back the keys. "Norris got you that," he says. "I am not paying for it twice." You can keep it, or strip it.' : null;
}

/** What the showroom gives for a car against a new one: what the fence would, today. */
function showroom_trade(array $car): int
{
    return isset(MCC_MOTORS_MODELS[$car['model']]) ? motors_price($car) : (int)(showroom_spec($car['model'])['price'] * 0.35 * (0.3 + 0.7 * (int)$car['cond'] / 100));      // the second half goes when wheels is joined
}

// ---------------------------------------------------------------- whose

function showroom_person(int $userid): array
{
    global $db;
    $sql = 'SELECT * FROM `v4_showroom_people` WHERE `userid` = ?';
    $p = $db->row($sql, [$userid]);
    if ($p === null) {
        $db->exec('INSERT IGNORE INTO `v4_showroom_people` (`userid`) VALUES (?)', [$userid]);
        $p = $db->row($sql . ' FOR UPDATE', [$userid]);
    }
    return $p;
}

/** A player's cars with what the showroom knows of each: the columns of v4_motor_cars, and 'source', 'coat', 'rims', 'seats', 'extras', 'owed'..., 'plate'. */
function showroom_mine(int $userid): array
{
    global $db;
    return array_column($db->all('SELECT `s`.*, `c`.*, `p`.`plate` FROM `v4_motor_cars` AS `c` LEFT JOIN `v4_showroom_cars` AS `s` ON `s`.`car` = `c`.`id` LEFT JOIN `v4_showroom_plates` AS `p` ON `p`.`car` = `c`.`id` AND `p`.`userid` = `c`.`userid` WHERE `c`.`userid` = ? ORDER BY `c`.`id`', [$userid]), null, 'id');
}

/** What a car looks like, from a row of showroom_mine(): if it has been painted since, in the lock-up's paint. */
function showroom_look(array $c): array
{
    $coat = (string)($c['coat'] ?? '');
    if (!isset(MCC_SHOWROOM_COATS[$coat]) || MCC_SHOWROOM_COATS[$coat][4] !== ($c['paint'] ?? '')) {
        $coat = '';
    }
    $rims = (string)($c['wheels'] ?? 'plain');
    $extras = explode(',', (string)($c['extras'] ?? ''));
    if (isset($c['rims'], $c['tint'], $c['glow'])) {           // the lock-up fits wheels, glass and lamps as well, and whatever was done last is what it looks like
        $rims = (MCC_SHOWROOM_RIMS_THERE[$rims] ?? 'stock') === $c['rims'] ? $rims : (MCC_SHOWROOM_RIMS_HERE[$c['rims']] ?? 'plain');
        $extras = array_diff($extras, ['tint', 'glow']);
        $c['tint'] !== 'clear' && $extras[] = 'tint';
        in_array($c['glow'], ['violet', 'green'], true) && $extras[] = 'glow';
    }
    return ['model' => (string)$c['model'], 'coat' => $coat, 'paint' => $coat === '' ? MCC_MOTORS_PAINTS[$c['paint'] ?? ''] ?? null : null, 'rims' => isset(MCC_SHOWROOM_RIMS[$rims]) ? $rims : 'plain', 'seats' => isset(MCC_SHOWROOM_SEATS[$c['seats'] ?? '']) ? $c['seats'] : 'cloth',
        'extras' => array_values(array_intersect($extras, array_keys(MCC_SHOWROOM_EXTRAS)))];
}

/** The car itself has gone, or is going: nothing hangs on its number any more, and its plate is back in the drawer. */
function showroom_gone(int $car): void
{
    global $db;
    $db->exec('DELETE FROM `v4_showroom_cars` WHERE `car` = ?', [$car]);
    $db->exec('UPDATE `v4_showroom_plates` SET `car` = 0 WHERE `car` = ?', [$car]);
}

/** Take a sum from the pocket, then the bank. For use inside motors_do(). */
function showroom_charge(int $userid, int $sum, string $note): bool
{
    global $db;
    $pocket = min($sum, max(0, (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid])));
    if ($sum > $pocket && $db->exec('UPDATE `users` SET `bankmoney` = `bankmoney` - ? WHERE `userid` = ? AND `bankmoney` >= ?', [$sum - $pocket, $userid, $sum - $pocket]) !== 1) {
        return false;
    }
    ledger_add($userid, 'bankmoney', -($sum - $pocket), $note);
    return motors_take($userid, $pocket, $note);
}

/** Put a car in somebody's bay with everything on it. For use inside motors_do(). */
function showroom_hand_over(int $userid, string $model, array $p, array $more): int|string
{
    global $db;
    $id = motors_new($userid, $model, MCC_SHOWROOM_COATS[$p['coat']][4], 'plain');
    if (is_string($id)) {
        return $id;
    }
    showroom_gone($id);
    $db->insert('v4_showroom_cars', ['car' => $id, 'userid' => $userid, 'coat' => $p['coat'], 'wheels' => $p['rims'], 'seats' => $p['seats'], 'extras' => implode(',', $p['extras']), 'at' => time()] + $more);
    if (defined('MCC_MOTORS_LOOKS')) {                         // no question to ask when wheels is joined
        $db->exec('UPDATE `v4_motor_cars` SET `rims` = ?, `tint` = ?, `glow` = ?, `papers` = ? WHERE `id` = ?', [MCC_SHOWROOM_RIMS_THERE[$p['rims']] ?? 'stock', in_array('tint', $p['extras'], true) ? 'limo' : 'clear', in_array('glow', $p['extras'], true) ? 'violet' : 'stock', (int)(($more['source'] ?? '') !== 'order'), $id]);
    }
    return $id;
}

// ---------------------------------------------------------------- buying

/**
 * Buy a car. $quoted is the bill the player was shown, $trade a car of theirs that goes against it, worth $worth when they looked.
 * $how is 'cash', or 'terms' for a quarter down. The array has 'car', 'bill', 'paid' (today), 'terms' and 'trade'; a string says why not.
 * $have is how many cars they had when they looked, so that one press sent twice buys one car.
 */
function showroom_buy(int $userid, string $model, array $from, string $how, int $quoted, int $trade = 0, int $worth = 0, ?int $now = null, ?int $have = null): array|string
{
    global $db;
    $now ??= time();
    if (!isset(MCC_MODERN_CARS[$model])) {
        return 'They do not have one of those.';
    }
    $p = showroom_picks($model, $from);
    $spec = showroom_spec($model);
    $out = motors_do($userid, function (array $g, array $u) use ($db, $userid, $model, $p, $spec, $how, $quoted, $trade, $worth, $now, $have): array|string {
        if ($have !== null && $have !== (int)$db->value('SELECT COUNT(*) FROM `v4_motor_cars` WHERE `userid` = ?', [$userid])) {
            return 'Your lock-up has changed since you looked. See what is in it, and then say so again.';
        }
        $floor = showroom_floor(turf_week($now));
        $me = showroom_person($userid);
        $place = null;
        if (in_array($model, MCC_SHOWROOM_RARE, true)) {
            $place = $db->row('SELECT * FROM `v4_showroom_list` WHERE `userid` = ? AND `model` = ? AND `until` > ? FOR UPDATE', [$userid, $model, $now]);
            if ($place === null) {
                return 'There is a list for that one, and it is not your turn.';
            }
        } elseif (!isset($floor['cars'][$model])) {
            return 'That one is not on the floor this week. It will be back.';
        }
        if ((int)$u['level'] < MCC_MOTORS_CLASS_LEVEL[$spec['class']]) {
            return 'The insurance on that starts at level ' . MCC_MOTORS_CLASS_LEVEL[$spec['class']] . '.';
        }
        $gift = $me['gift'] === turf_week($now) . '|' . $model;
        $bill = showroom_bill($model, $p, $model === $floor['star'] ? $floor['coat'] : '', $gift);
        if ($quoted !== $bill['total']) {
            return 'It comes to ' . money_formatter($bill['total']) . ' like that. Look at the bill again.';
        }
        $give = 0;
        $old = null;
        if ($trade > 0) {
            $old = motors_car($userid, $trade);
            if (is_string($old)) {
                return $old;
            }
            if (($why = showroom_ties($trade)) !== null) {
                return $why;
            }
            if ((int)$old['hot_until'] > $now) {
                return 'They will not take a car that somebody is out looking for. Let it cool down first.';
            }
            $give = showroom_trade($old);
            if ($give < $worth) {
                return 'They have looked at yours again. It is ' . money_formatter($give) . ' now.';
            }
            if ($give >= $bill['total']) {
                return 'Yours is worth more than theirs, and they do not give change.';
            }
            $db->exec('DELETE FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ?', [$trade, $userid]);
            showroom_gone($trade);
        }
        $down = (int)($place['down'] ?? 0);                    // what they left for their place on the list
        $terms = $how === 'terms' ? showroom_terms($bill['total'], $give + $down) : null;
        if ($terms !== null && ($why = showroom_bars($userid, (int)$u['level'], $terms['loan'], $now)) !== null) {
            return $why;
        }
        $pay = $terms !== null ? $terms['now'] : max(0, $bill['total'] - $give - $down);
        if (!showroom_charge($userid, $pay, 'bought a ' . $spec['name'])) {
            return 'That is ' . money_formatter($pay) . ' today. You have not got it, not even with the bank.';
        }
        $id = showroom_hand_over($userid, $model, $p, ['paid' => $bill['total'] - ($terms['loan'] ?? 0), 'loan' => $terms['loan'] ?? 0, 'owed' => $terms['owed'] ?? 0, 'weekly' => $terms['weekly'] ?? 0, 'due' => ($terms['owed'] ?? 0) > 0 ? $now + 7 * 86400 : 0]);
        if (is_string($id)) {
            return $id;
        }
        $place !== null && $db->exec('DELETE FROM `v4_showroom_list` WHERE `id` = ?', [$place['id']]);
        // the first is the one they show people; after that they say
        $db->exec("UPDATE `v4_showroom_people` SET `gift` = IF(?, '', `gift`), `shown` = IF(`shown` = 0 OR `shown` = ?, ?, `shown`) WHERE `userid` = ?", [(int)$gift, $trade, $id, $userid]);
        return ['car' => $id, 'bill' => $bill, 'paid' => $pay, 'terms' => $terms, 'trade' => $give, 'old' => $old];
    });
    if (is_array($out) && $spec['class'] >= 4) {
        wire_post('money', $userid, 'drove a new ' . $spec['name'] . ' out of the showroom');
    }
    return $out;
}

/** Pay a week early, or all of it. $owed is what was owing when they looked, so that one press sent twice pays once. */
function showroom_pay(int $userid, int $car, bool $all, int $quoted, int $owed, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    return motors_do($userid, function () use ($db, $userid, $car, $all, $quoted, $owed, $now): array|string {
        $s = $db->row('SELECT * FROM `v4_showroom_cars` WHERE `car` = ? AND `userid` = ? AND `owed` > 0 FOR UPDATE', [$car, $userid]);
        if ($s === null) {
            return 'There is nothing owing on that.';
        }
        $sum = $all ? showroom_off($s) : min((int)$s['weekly'], (int)$s['owed']);
        if ($sum !== $quoted || $owed !== (int)$s['owed']) {
            return 'That has changed since you looked. It is ' . money_formatter($sum) . ' now.';
        }
        if ((int)$s['due'] > $now + 7 * 86400 && !$all) {
            return 'You are a week ahead already. Accounts says that is quite far enough.';
        }
        if (!showroom_charge($userid, $sum, 'car finance')) {
            return 'You have not got that, not even with the bank.';
        }
        $left = $all ? 0 : (int)$s['owed'] - $sum;
        $db->exec('UPDATE `v4_showroom_cars` SET `owed` = ?, `due` = ?, `missed` = 0, `paid` = `paid` + ? WHERE `car` = ?', [$left, $left === 0 ? 0 : max((int)$s['due'], $now) + 7 * 86400, $sum, $car]);
        return ['sum' => $sum, 'left' => $left];
    });
}

/** The weeks that are due, for the hourly job. Returns how many it dealt with. */
function showroom_tick(?int $now = null, int $only = 0): int
{
    global $db;
    $now ??= time();
    $n = 0;
    foreach ($db->all('SELECT `car`, `userid` FROM `v4_showroom_cars` WHERE `due` > 0 AND `due` <= ? AND `owed` > 0' . ($only > 0 ? ' AND `userid` = ?' : '') . ' ORDER BY `due` LIMIT 500', $only > 0 ? [$now, $only] : [$now]) as $r) {
        $tell = '';
        $n += $db->attempt(function () use ($r, $now, &$tell): bool {
            return showroom_week((int)$r['car'], (int)$r['userid'], $now, $tell);
        }) ? 1 : 0;
        $tell !== '' && event_add((int)$r['userid'], $tell);
    }
    return $n;
}

function showroom_week(int $car, int $userid, int $now, string &$tell): bool
{
    global $db;
    $tell = '';
    $db->row('SELECT `userid` FROM `v4_motor_garage` WHERE `userid` = ? FOR UPDATE', [$userid]);        // the same order of locks as motors_do()
    $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $s = $db->row('SELECT * FROM `v4_showroom_cars` WHERE `car` = ? AND `userid` = ? AND `owed` > 0 AND `due` > 0 AND `due` <= ? FOR UPDATE', [$car, $userid, $now]);
    if ($s === null) {
        return false;                                          // paid while this waited
    }
    $c = $db->row('SELECT * FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ? FOR UPDATE', [$car, $userid]);
    $sum = min((int)$s['weekly'], (int)$s['owed']);
    $name = $c === null ? 'car' : e(showroom_spec($c['model'])['name']);
    $link = " <a href='showroom.php?v=papers'>Your papers</a>";
    if ($c !== null && showroom_charge($userid, $sum, 'car finance')) {
        $left = (int)$s['owed'] - $sum;
        $db->exec('UPDATE `v4_showroom_cars` SET `owed` = ?, `due` = ?, `missed` = 0, `paid` = `paid` + ? WHERE `car` = ?', [$left, $left === 0 ? 0 : $now + 7 * 86400, $sum, $car]);
        $tell = showroom_letter($left === 0 ? 'paid' : 'took', ['car' => $name, 'sum' => money_formatter($sum), 'left' => money_formatter($left)], intdiv($left, max(1, $sum))) . $link;
        return true;
    }
    if ($c !== null && (int)$s['missed'] < 2) {
        $db->exec('UPDATE `v4_showroom_cars` SET `missed` = `missed` + 1, `due` = ? WHERE `car` = ?', [$now + MCC_SHOWROOM_GRACE, $car]);
        $tell = showroom_letter('miss' . ((int)$s['missed'] + 1), ['car' => $name, 'sum' => money_formatter($sum)]) . $link;
        return true;
    }
    if ($c !== null && chase_has($car)) {
        $db->exec('UPDATE `v4_showroom_cars` SET `due` = ? WHERE `car` = ?', [$now + 3600, $car]);       // it is out with the police behind it; in an hour, then
        return true;
    }
    $race = '';
    if ($c !== null && (int)$c['duel'] > 0) {                  // putting it up for a race does not keep it: the race is off, and the stake comes back
        $duel = $db->row('SELECT * FROM `v4_motor_duels` WHERE `id` = ? FOR UPDATE', [$c['duel']]);
        $race = $duel !== null && motors_return($duel, 'cancelled') ? ' The race it was down for is off, and your stake is in your pocket.' : '';
    }
    // it goes back, or it had gone already, and the debt goes with it either way
    $back = $c === null ? 0 : max(0, (int)(showroom_spec($c['model'])['price'] * MCC_SHOWROOM_BACK / 100 * (int)$c['cond'] / 100) - showroom_off($s));
    $db->exec('DELETE FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ?', [$car, $userid]);
    showroom_gone($car);
    showroom_person($userid);
    $db->exec('UPDATE `v4_showroom_people` SET `shut` = ?, `shown` = IF(`shown` = ?, 0, `shown`) WHERE `userid` = ?', [$now + MCC_SHOWROOM_SHUT, $car, $userid]);
    motors_give($userid, $back, 'left over from a car that went back');
    $tell = showroom_letter('back', ['car' => $name, 'back' => ($back > 0 ? ' There was ' . money_formatter($back) . ' over, and it is in your pocket.' : '') . $race]) . $link;
    return true;
}

// ---------------------------------------------------------------- the waiting list

/** Everybody's place on the lists: [model => ['waiting', 'before' => how many are ahead of this player, or null, 'until' => theirs is here until then, 'down']]. */
function showroom_lists(int $userid): array
{
    global $db;
    $out = array_fill_keys(MCC_SHOWROOM_RARE, ['waiting' => 0, 'before' => null, 'until' => 0, 'down' => 0]);
    foreach ($db->all('SELECT `l`.`model`, SUM(`l`.`until` = 0) AS `waiting`, SUM(`l`.`until` = 0 AND `l`.`id` < `m`.`id`) AS `before`, MAX(`m`.`until`) AS `until`, MAX(`m`.`down`) AS `down` FROM `v4_showroom_list` AS `l`
            LEFT JOIN `v4_showroom_list` AS `m` ON `m`.`userid` = ? AND `m`.`model` = `l`.`model` GROUP BY `l`.`model`', [$userid]) as $r) {
        if (isset($out[$r['model']])) {
            $out[$r['model']] = ['waiting' => (int)$r['waiting'], 'before' => $r['until'] === null ? null : (int)$r['before'], 'until' => (int)$r['until'], 'down' => (int)$r['down']];
        }
    }
    return $out;
}

/** How many of a car are given out on a Monday, with so many waiting. */
function showroom_share(int $waiting): int
{
    return max(2, (int)ceil($waiting / 6));
}

function showroom_join(int $userid, string $model, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    if (!in_array($model, MCC_SHOWROOM_RARE, true)) {
        return 'There is no list for that one.';
    }
    return motors_do($userid, function (array $g, array $u) use ($db, $userid, $model, $now): array|string {
        $spec = showroom_spec($model);
        if ((int)$u['level'] < MCC_MOTORS_CLASS_LEVEL[$spec['class']]) {
            return 'The insurance on that starts at level ' . MCC_MOTORS_CLASS_LEVEL[$spec['class']] . ', and so does the list.';
        }
        if ($db->value('SELECT 1 FROM `v4_motor_cars` WHERE `userid` = ? AND `model` = ? LIMIT 1', [$userid, $model]) !== null) {
            return 'You have one. Let somebody else have a go.';
        }
        $down = (int)ceil($spec['price'] * MCC_SHOWROOM_LIST_DOWN / 100);
        if ($db->exec('INSERT IGNORE INTO `v4_showroom_list` (`userid`, `model`, `down`, `at`) VALUES (?, ?, ?, ?)', [$userid, $model, $down, $now]) !== 1) {
            return 'You are on it already. Asking again does not move you.';
        }
        return showroom_charge($userid, $down, "a place on the list for a {$spec['name']}") ? ['down' => $down] : 'A place is ' . money_formatter($down) . ', and it comes back if you change your mind. You have not got it.';
    });
}

function showroom_leave(int $userid, string $model): array|string
{
    global $db;
    return motors_do($userid, function () use ($db, $userid, $model): array|string {
        $l = $db->row('SELECT * FROM `v4_showroom_list` WHERE `userid` = ? AND `model` = ? FOR UPDATE', [$userid, $model]);
        if ($l === null || $db->exec('DELETE FROM `v4_showroom_list` WHERE `id` = ?', [$l['id']]) !== 1) {
            return 'You are not on that list.';
        }
        motors_give($userid, (int)$l['down'], 'off the list for a ' . showroom_spec($model)['name']);
        return ['down' => (int)$l['down']];
    });
}

/** What a new week brings, once: turns on the lists, the best of the last meet, and a sweep of what hangs on cars that have gone. Called when anybody opens the page, and by the hourly job. */
function showroom_settle(?int $now = null): int
{
    global $db;
    $now ??= time();
    $week = turf_week($now);
    foreach ($db->all('SELECT `id`, `userid`, `model` FROM `v4_showroom_list` WHERE `until` > 0 AND `until` <= ? ORDER BY `id` LIMIT 20', [$now]) as $l) {       // nobody came for it
        $did = $db->attempt(function () use ($db, $l, $now): bool {
            $db->row('SELECT `userid` FROM `v4_motor_garage` WHERE `userid` = ? FOR UPDATE', [$l['userid']]);
            $row = $db->row('SELECT * FROM `v4_showroom_list` WHERE `id` = ? AND `until` > 0 AND `until` <= ? FOR UPDATE', [$l['id'], $now]);
            if ($row === null || $db->exec('DELETE FROM `v4_showroom_list` WHERE `id` = ?', [$l['id']]) !== 1) {
                return false;
            }
            motors_give((int)$row['userid'], (int)$row['down'], 'off the list for a ' . showroom_spec($row['model'])['name']);
            return true;
        });
        $did && event_add((int)$l['userid'], 'Nobody came for the ' . e(showroom_spec($l['model'])['name']) . ' they were keeping for you, so it has gone to the next on the list. What you put down is back in your pocket. <a href="showroom.php?v=list">The list</a>');
    }
    if ($db->value("SELECT 1 FROM `v4_showroom_weeks` WHERE `week` = ? AND `what` = 'done'", [$week]) !== null) {
        return 0;
    }
    $told = $best = [];
    $db->attempt(function () use ($db, $week, $now, &$told, &$best): bool {
        $told = $best = [];
        if ($db->exec("INSERT IGNORE INTO `v4_showroom_weeks` (`week`, `what`) VALUES (?, 'done')", [$week]) !== 1) {
            return false;                                      // somebody else has it
        }
        foreach (MCC_SHOWROOM_RARE as $model) {
            $all = $db->all('SELECT `id`, `userid` FROM `v4_showroom_list` WHERE `model` = ? AND `until` = 0 ORDER BY `id` FOR UPDATE', [$model]);
            foreach (array_slice($all, 0, showroom_share(count($all))) as $l) {
                $db->exec('UPDATE `v4_showroom_list` SET `until` = ? WHERE `id` = ?', [$now + MCC_SHOWROOM_LIST_HOLD, $l['id']]);
                $told[] = [(int)$l['userid'], $model];
            }
        }
        $last = turf_week($now - 7 * 86400);
        $best = $db->row('SELECT `userid`, `nods` FROM `v4_showroom_meet` WHERE `week` = ? AND `nods` >= 2 ORDER BY `nods` DESC, `at`, `userid` LIMIT 1', [$last]) ?? [];
        foreach (['v4_showroom_nods', 'v4_showroom_meet', 'v4_showroom_weeks'] as $t) {
            $db->exec("DELETE FROM `{$t}` WHERE `week` < ?", [date('o-\WW', strtotime('-8 weeks', $now))]);
        }
        $db->exec('DELETE `s` FROM `v4_showroom_cars` AS `s` LEFT JOIN `v4_motor_cars` AS `c` ON `c`.`id` = `s`.`car` WHERE `c`.`id` IS NULL AND `s`.`owed` = 0');
        return true;
    });
    foreach ($told as [$who, $model]) {
        event_add($who, 'It is your turn. There is a ' . e(showroom_spec($model)['name']) . ' at the showroom with a cloth over it and your name on the cloth. They keep it a week. <a href="showroom.php?v=car&amp;m=' . $model . '">Go and take the cloth off</a>');
    }
    if ($best) {
        wire_post('event', (int)$best['userid'], 'had the most nods at Sunday\'s car meet');
    }
    return count($told);
}

// ---------------------------------------------------------------- number plates

/** What was typed, as it would be stamped: capitals, no spaces. Not checked. */
function showroom_stamp(string $text): string
{
    return strtoupper(str_replace(' ', '', trim($text)));
}

/** What it is taken for across a road: the machine has one stamp for O and nought, so there is one of BOSS, not two. */
function showroom_seen(string $plate): string
{
    return str_replace('O', '0', $plate);
}

/** Why a plate cannot be made, or null. Whether somebody has it is another matter. */
function showroom_plate_bars(string $plate): ?string
{
    if (preg_match('/^[A-Z0-9]{1,7}$/D', $plate) !== 1) {
        return 'One to seven letters and figures, and nothing else. The machine only has those.';
    }
    $read = [];
    $bare = trim($plate, '0123456789');                        // a figure or two after a word does not hide it
    foreach (['1' => ['I', 'L'], 'V' => ['V', 'U']] as $c => $ways) {
        foreach ($ways as $w) {
            $t = strtr(str_replace((string)$c, $w, $plate), ['0' => 'O', '1' => 'I', '2' => 'Z', '3' => 'E', '4' => 'A', '5' => 'S', '6' => 'G', '7' => 'T', '8' => 'B', '9' => 'G']);
            array_push($read, $t, $bare, (string)preg_replace('/(.)\1+/', '$1', $t), str_replace('PH', 'F', $t));
        }
    }
    foreach ($read as $t) {
        foreach (MCC_SHOWROOM_RUDE as $word) {
            if (str_contains($t, strtoupper(str_rot13($word)))) {
                return 'The woman at the plate office has read it aloud, slowly, twice, and says no.';
            }
        }
        foreach (MCC_SHOWROOM_RUDE_WHOLE as $word) {
            if ($t === strtoupper(str_rot13($word)) || $t === strtoupper(str_rot13($word)) . 'S') {
                return 'The woman at the plate office has read it aloud, slowly, twice, and says no.';
            }
        }
    }
    return in_array($plate, ['1488', '14WORDS', '88HH', 'HH88'], true) ? 'The woman at the plate office knows what that means, and says no.' : null;
}

function showroom_plate_buy(int $userid, string $typed, int $quoted): array|string
{
    global $db;
    $plate = showroom_stamp($typed);
    if (($why = showroom_plate_bars($plate)) !== null) {
        return $why;
    }
    $price = MCC_SHOWROOM_PLATE[strlen($plate)];
    if ($quoted !== $price) {
        return "{$plate} is " . money_formatter($price) . '. Say so if you still want it.';
    }
    return motors_do($userid, function () use ($db, $userid, $plate, $price): array|string {
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_showroom_plates` WHERE `userid` = ?', [$userid]) >= MCC_SHOWROOM_PLATES) {
            return 'You have ' . MCC_SHOWROOM_PLATES . ' plates. It is starting to look like something else.';
        }
        if ($db->exec('INSERT IGNORE INTO `v4_showroom_plates` (`plate`, `seen`, `userid`, `paid`, `at`) VALUES (?, ?, ?, ?, ?)', [$plate, showroom_seen($plate), $userid, $price, time()]) !== 1) {
            return "{$plate} is on the road already.";
        }
        return showroom_charge($userid, $price, "the plate {$plate}") ? ['plate' => $plate, 'price' => $price] : "{$plate} is " . money_formatter($price) . '. You have not got it, not even with the bank.';
    });
}

/** Screw a plate on to a car, or take it off (0). What was on that car goes in the drawer. */
function showroom_plate_fit(int $userid, string $plate, int $car): array|string
{
    global $db;
    return motors_do($userid, function () use ($db, $userid, $plate, $car): array|string {
        if ($db->row('SELECT `plate` FROM `v4_showroom_plates` WHERE `plate` = ? AND `userid` = ? FOR UPDATE', [$plate, $userid]) === null) {
            return 'That plate is not yours.';
        }
        $c = null;
        if ($car > 0) {
            $c = $db->row('SELECT * FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ?', [$car, $userid]);
            if ($c === null) {
                return 'That car is not in your lock-up.';
            }
            if ((int)$c['hot_until'] > time()) {
                return 'Half the city is looking for that car. This is not the moment to write your name on it.';
            }
            $db->exec('UPDATE `v4_showroom_plates` SET `car` = 0 WHERE `car` = ?', [$car]);
        }
        $db->exec('UPDATE `v4_showroom_plates` SET `car` = ? WHERE `plate` = ?', [$car, $plate]);
        return ['car' => $c, 'plate' => $plate];
    });
}

/** Staff take a plate off the road for good. Its owner has back what they paid. */
function showroom_plate_pull(string $plate): ?string
{
    global $db;
    $p = $db->row('SELECT * FROM `v4_showroom_plates` WHERE `plate` = ? AND `userid` > 0', [$plate]);
    if ($p === null) {
        return 'Nobody has that plate.';
    }
    $who = (int)$p['userid'];
    if ($db->exec('UPDATE `v4_showroom_plates` SET `userid` = 0, `car` = 0 WHERE `plate` = ? AND `userid` = ?', [$plate, $who]) !== 1) {
        return 'Somebody has done it already.';
    }
    motors_give($who, (int)$p['paid'], "the plate {$plate}, taken back");
    event_add($who, 'The plate office has taken ' . e($plate) . ' off the road. You have had your ' . money_formatter((int)$p['paid']) . ' back.');
    stafflog_add("Took the number plate {$plate} from player {$who}");
    return null;
}

// ---------------------------------------------------------------- the car that is shown

function showroom_show(int $userid, int $car): array|string
{
    global $db;
    return motors_do($userid, function () use ($db, $userid, $car): array|string {
        $c = $car === 0 ? null : $db->row('SELECT * FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ?', [$car, $userid]);
        if ($car !== 0 && $c === null) {
            return 'That car is not in your lock-up.';
        }
        if ($c !== null && (int)$c['hot_until'] > time()) {
            return 'Not while it is hot. There are people who would recognise it.';
        }
        showroom_person($userid);
        $db->exec('UPDATE `v4_showroom_people` SET `shown` = ? WHERE `userid` = ?', [$car, $userid]);
        return ['car' => $c];
    });
}

/** What engine/mods/Showcase.php and the house ask for: the car somebody shows, as z_ columns, and how it is joined. $on is the user's number in that query. */
function showroom_columns(): string
{
    return (defined('MCC_MOTORS_LOOKS') ? '`zc`.`rims` AS `z_rims`, `zc`.`tint` AS `z_tint`, `zc`.`glow` AS `z_glow`, `zc`.`papers` AS `z_papers`, ' : '') . '`zc`.`id` AS `z_id`, `zc`.`model` AS `z_model`, `zc`.`paint` AS `z_paint`, `zc`.`trim` AS `z_trim`, `zc`.`cond` AS `z_cond`, `zc`.`tyres` AS `z_tyres`, `zs`.`coat` AS `z_coat`, `zs`.`wheels` AS `z_wheels`, `zs`.`seats` AS `z_seats`, `zs`.`extras` AS `z_extras`, `zl`.`plate` AS `z_plate`, `zp`.`nods` AS `z_nods`';
}

function showroom_joins(string $on): string
{
    return " LEFT JOIN `v4_showroom_people` AS `zp` ON `zp`.`userid` = {$on} LEFT JOIN `v4_motor_cars` AS `zc` ON `zc`.`id` = `zp`.`shown` AND `zc`.`userid` = `zp`.`userid` AND `zc`.`hot_until` <= UNIX_TIMESTAMP()"
        . ' LEFT JOIN `v4_showroom_cars` AS `zs` ON `zs`.`car` = `zc`.`id` LEFT JOIN `v4_showroom_plates` AS `zl` ON `zl`.`car` = `zc`.`id` AND `zl`.`userid` = `zc`.`userid`';
}

/** The z_ columns as a car, or null when they show none, or one nobody has the drawings of. */
function showroom_shown(array $x): ?array
{
    if (!isset($x['z_id'], $x['z_model']) || (!isset(MCC_MODERN_CARS[$x['z_model']]) && !isset(MCC_MOTORS_MODELS[$x['z_model']]))) {
        return null;
    }
    $c = [];
    foreach ($x as $k => $v) {
        str_starts_with((string)$k, 'z_') && $c[substr((string)$k, 2)] = $v;
    }
    return $c;
}

/** The car somebody shows, for the front of their house: a drawing with its plate, or nothing. */
function showroom_outside(int $userid): string
{
    global $db;
    $car = showroom_shown($db->row('SELECT ' . showroom_columns() . ' FROM (SELECT ? AS `id`) AS `me`' . showroom_joins('`me`.`id`'), [$userid]) ?? []);
    return $car === null ? '' : "<a class='sr-kerb' href='showroom.php?v=papers' title='" . e(showroom_spec($car['model'])['name']) . "'>" . showroom_any($car) . '</a>';
}

// ---------------------------------------------------------------- the test drive

/** Get in with a salesman. Once a day, and only what they would be sold. */
function showroom_drive(int $userid, string $model, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    if (!isset(MCC_MODERN_CARS[$model])) {
        return 'They do not have one of those.';
    }
    return motors_do($userid, function (array $g, array $u) use ($db, $userid, $model, $now): array|string {
        $me = showroom_person($userid);
        $was = json_decode($me['drive'], true);
        if (is_array($was) && $was['day'] === date('Y-m-d', $now)) {
            return count($was['did']) < 3 ? 'You are out in one now.' : 'One a day. They have to clean it.';
        }
        $spec = showroom_spec($model);
        if ((int)$u['level'] < MCC_MOTORS_CLASS_LEVEL[$spec['class']]) {
            return 'You may sit in it. The insurance to drive it starts at level ' . MCC_MOTORS_CLASS_LEVEL[$spec['class']] . '.';
        }
        if (in_array($model, MCC_SHOWROOM_RARE, true) || !isset(showroom_floor(turf_week($now))['cars'][$model])) {
            return 'That one is not here to be driven.';
        }
        $drive = ['m' => $model, 'day' => date('Y-m-d', $now), 'who' => showroom_who($now), 'seed' => random_int(1, 999999), 'did' => []];
        $db->exec('UPDATE `v4_showroom_people` SET `drive` = ? WHERE `userid` = ?', [json_encode($drive), $userid]);
        return $drive;
    });
}

/** The drive somebody is on or has come back from today, or null. */
function showroom_out(array $me, ?int $now = null): ?array
{
    $d = json_decode((string)$me['drive'], true);
    return is_array($d) && isset($d['m'], $d['seed'], $d['did'], MCC_SHOWROOM_STAFF[$d['who'] ?? '']) && isset(MCC_MODERN_CARS[$d['m']]) && ($d['day'] ?? '') === date('Y-m-d', $now ?? time()) ? $d : null;
}

/** One stretch of it. $step is the one the player was looking at, so that a press sent twice is one turning. After the third, the array has 'marks', and 'gift' when something is thrown in. */
function showroom_turn(int $userid, int $step, string $way, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    return motors_do($userid, function () use ($db, $userid, $step, $way, $now): array|string {
        $d = showroom_out(showroom_person($userid), $now);
        if ($d === null || count($d['did']) >= 3) {
            return 'You are not out in anything.';
        }
        $here = showroom_route((int)$d['seed'])[count($d['did'])];
        if ($step !== count($d['did']) || !isset(MCC_SHOWROOM_DRIVE[$here][1][$way])) {
            return 'That is behind you now.';
        }
        $d['did'][] = $way;
        $db->exec('UPDATE `v4_showroom_people` SET `drive` = ? WHERE `userid` = ?', [json_encode($d), $userid]);
        $out = ['said' => MCC_SHOWROOM_DRIVE[$here][1][$way][1], 'drive' => $d, 'marks' => null, 'gift' => false];
        if (count($d['did']) === 3) {
            $out['marks'] = showroom_marks($d['who'], $d['did']);
            $out['gift'] = $out['marks'] >= 2;
            $out['gift'] && $db->exec('UPDATE `v4_showroom_people` SET `gift` = ? WHERE `userid` = ?', [turf_week($now) . '|' . $d['m'], $userid]);
        }
        return $out;
    });
}

// ---------------------------------------------------------------- round the back

/** The hourly job. Nothing falls due while staff have the place shut: nobody could go in and pay. */
function showroom_hour(): void
{
    if (isset(city_shut()['showroom'])) {
        return;
    }
    showroom_settle();
    showroom_tick();
}

/** What Norris wants for having one taken: [now, when it comes]. */
function showroom_job_price(string $model): array
{
    $all = (int)ceil(MCC_MODERN_CARS[$model][4] * MCC_SHOWROOM_JOB / 100);
    return [(int)ceil($all / 2), intdiv($all, 2)];
}

function showroom_job_order(int $userid, string $model): array|string
{
    global $db;
    if (!isset(MCC_MODERN_CARS[$model]) || in_array($model, MCC_SHOWROOM_RARE, true)) {
        return '"There are four of those in the country," says Norris, "and I can tell you where they all are, and you cannot have one."';
    }
    return motors_do($userid, function (array $g, array $u) use ($db, $userid, $model): array|string {
        $spec = showroom_spec($model);
        if ((int)$u['level'] < MCC_MOTORS_CLASS_LEVEL[$spec['class']]) {
            return '"People would ask," says Norris. Come back at level ' . MCC_MOTORS_CLASS_LEVEL[$spec['class']] . '.';
        }
        showroom_person($userid);
        [$down] = showroom_job_price($model);
        if ($db->exec("UPDATE `v4_showroom_people` SET `job` = ?, `job_down` = ?, `job_tries` = 0 WHERE `userid` = ? AND `job` = ''", [$model, $down, $userid]) !== 1) {
            return 'He is looking for one for you already.';
        }
        return motors_take($userid, $down, 'an order with Norris') ? ['down' => $down] : 'Norris wants ' . money_formatter($down) . ' first, in notes, and he has heard about banks.';
    });
}

function showroom_job_off(int $userid): array|string
{
    global $db;
    return motors_do($userid, function () use ($db, $userid): array|string {
        $me = showroom_person($userid);
        if ($me['job'] === '' || $db->exec("UPDATE `v4_showroom_people` SET `job` = '', `job_down` = 0 WHERE `userid` = ? AND `job` <> ''", [$userid]) !== 1) {
            return 'He is not looking for anything for you.';
        }
        $back = (int)$me['job_down'] - (int)ceil((int)$me['job_down'] * MCC_SHOWROOM_JOB_KEEP / 100);
        motors_give($userid, $back, 'an order with Norris, called off');
        return ['back' => $back];
    });
}

/** The chance of coming back with it, in percent. */
function showroom_job_chance(string $model, int $level): int
{
    return max(10, min(92, MCC_MOTORS_CHANCE['quiet'] - MCC_MOTORS_CHANCE_CLASS * (MCC_MODERN_CARS[$model][3] - 1) + min(10, intdiv($level, 5))));
}

/** Go for it tonight: one of the four jobs of the day, and one try a day. $roll is for tests. The array says whether it was 'won'. */
function showroom_job_go(int $userid, ?int $roll = null, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    $roll ??= random_int(1, 100);
    $out = motors_do($userid, function (array $g, array $u) use ($db, $userid, $roll, $now): array|string {
        $me = showroom_person($userid);
        $model = $me['job'];
        if (!isset(MCC_MODERN_CARS[$model])) {
            return 'Norris is not looking for anything for you.';
        }
        [, , , $class] = MCC_MODERN_CARS[$model];
        [, $rest] = showroom_job_price($model);
        $day = date('Y-m-d', $now);
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_motor_jobs` WHERE `userid` = ? AND `day` = ?', [$userid, $day]) >= MCC_MOTORS_JOBS_A_DAY) {
            return 'You have been seen around too many cars today. Leave it until tomorrow.';
        }
        if ($db->exec('INSERT IGNORE INTO `v4_motor_jobs` (`userid`, `slot`, `city`, `spot`, `day`, `won`) VALUES (?, ?, 0, 9, ?, ?)', [$userid, "{$day} order", $day, 0]) !== 1) {
            return 'You have been for it once today. "Tomorrow," says Norris. "Cars sleep as well."';
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_motor_cars` WHERE `userid` = ?', [$userid]) >= (int)$g['bays'] + patron_extra($userid, 'bay')) {
            return 'Your lock-up is full, and he is not leaving it in the road. Sell a car, strip one, or rent another bay.';     // said before the risk, not after it
        }
        if ((int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$userid]) < $rest) {
            return 'Norris wants the other ' . money_formatter($rest) . ' in your hand before anybody goes anywhere.';
        }
        if (!bar_spend($userid, 'brave', MCC_MOTORS_BRAVE['quiet'][$class])) {
            return 'You do not have the brave for that.';
        }
        if ($roll > showroom_job_chance($model, (int)$u['level'])) {
            $db->exec('UPDATE `v4_showroom_people` SET `job_tries` = LEAST(250, `job_tries` + 1) WHERE `userid` = ?', [$userid]);
            $jail = 0;
            if (random_int(1, 100) <= MCC_MOTORS_JAIL_CHANCE) {
                $jail = arrest_minutes(MCC_MOTORS_JAIL + 4 * $class, $userid);
                $db->exec('UPDATE `users` SET `jail` = ?, `jail_reason` = ? WHERE `userid` = ?', [$jail, 'Caught in the front seat of a ' . showroom_spec($model)['name'], $userid]);
            }
            return ['won' => false, 'model' => $model, 'jail' => $jail];
        }
        $coats = ['slate', 'chalk', 'night', 'silver'];
        $p = ['coat' => $coats[random_int(0, 3)], 'rims' => 'plain', 'seats' => 'cloth', 'extras' => []];
        $id = showroom_hand_over($userid, $model, $p, ['source' => 'order', 'paid' => (int)$me['job_down'] + $rest]);
        if (is_string($id)) {
            return $id;
        }
        if (!motors_take($userid, $rest, 'the other half to Norris')) {
            return 'Norris wants the other ' . money_formatter($rest) . ' first.';
        }
        $cond = random_int(...MCC_SHOWROOM_JOB_COND);
        $db->exec('UPDATE `v4_motor_cars` SET `cond` = ?, `hot_until` = ? WHERE `id` = ?', [$cond, $now + MCC_MOTORS_HOT_HOURS * 3600, $id]);
        $db->exec("UPDATE `v4_motor_jobs` SET `won` = 1 WHERE `userid` = ? AND `slot` = ? AND `city` = 0 AND `spot` = 9", [$userid, "{$day} order"]);
        $db->exec("UPDATE `v4_showroom_people` SET `job` = '', `job_down` = 0, `job_tries` = 0 WHERE `userid` = ?", [$userid]);
        $exp = (int)pace_apply(MCC_SHOWROOM_JOB_EXP[$class], $userid);
        $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$exp, $userid]);
        progress_add($userid, 'cars_stolen');
        return ['won' => true, 'model' => $model, 'jail' => 0, 'car' => $id, 'cond' => $cond, 'paid' => $rest, 'exp' => $exp, 'coat' => $p['coat']];
    });
    if (is_array($out)) {
        heat_add($userid, $out['won'] ? 10 : 6, $out['won'] ? 'took a car' : 'were seen at a car that was not yours');
    }
    return $out;
}

/** The two cars Norris is after this week, for somebody of this class, and which he has had: [model => bool]. */
function showroom_slate(int $userid, int $class, string $kept, ?string $week = null): array
{
    $week ??= turf_week();
    $r = motors_random("slate|{$week}|{$userid}|{$class}");
    $all = array_keys(array_filter(MCC_MOTORS_MODELS, fn (array $m, string $k): bool => !isset(MCC_MODERN_CARS[$k]) && $m[1] <= $class && $m[1] >= $class - 1, ARRAY_FILTER_USE_BOTH));
    $a = $r(0, count($all) - 1);
    $b = ($a + $r(1, count($all) - 1)) % count($all);
    $had = explode('|', $kept);
    $had = $had[0] === $week ? array_slice($had, 1) : [];
    return [$all[$a] => in_array('1', $had, true), $all[$b] => in_array('2', $had, true)];
}

/** What he gives for one of them. */
function showroom_slate_price(array $car, ?int $now = null): int
{
    return intdiv(motors_price($car, $now) * MCC_SHOWROOM_SLATE, 100);
}

/** Take him one off his slate. It has to be one that was taken, and he has each once a week. */
function showroom_slate_sell(int $userid, int $id, int $quoted, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    return motors_do($userid, function (array $g, array $u) use ($db, $userid, $id, $quoted, $now): array|string {
        if ((int)$u['level'] < MCC_COLLECT_LEVEL) {
            return 'Norris does not know you well enough yet. Come back at level ' . MCC_COLLECT_LEVEL . '.';
        }
        $me = showroom_person($userid);
        $slate = showroom_slate($userid, motors_class_for((int)$u['level']), $me['slate'], turf_week($now));
        $car = motors_car($userid, $id);
        if (is_string($car)) {
            return $car;
        }
        if (!isset($slate[$car['model']])) {
            return '"Lovely," says Norris. "Not what I asked for, though."';
        }
        if ($slate[$car['model']]) {
            return '"I have had one of those," says Norris. "I have not had it long enough to need another."';
        }
        if (($why = showroom_ties($id)) !== null) {
            return $why;
        }
        $price = showroom_slate_price($car, $now);
        if ($price < $quoted) {
            return 'Norris has thought about it. It is ' . money_formatter($price) . ' now.';
        }
        $had = explode('|', $me['slate']);
        $had = $had[0] === turf_week($now) ? $me['slate'] : turf_week($now);
        $db->exec('DELETE FROM `v4_motor_cars` WHERE `id` = ?', [$id]);
        showroom_gone($id);
        $db->exec('UPDATE `v4_showroom_people` SET `slate` = ? WHERE `userid` = ?', [$had . '|' . (array_search($car['model'], array_keys($slate), true) + 1), $userid]);
        motors_give($userid, $price, 'a ' . showroom_spec($car['model'])['name'] . ' for Norris');
        return ['car' => $car, 'price' => $price];
    });
}

// ---------------------------------------------------------------- the Sunday meet

function showroom_sunday(?int $now = null): bool
{
    return date('N', $now ?? time()) === '7';
}

/** Put the car one shows in the line for this week's Sunday, or take it out. Any day of the week will do. */
function showroom_meet_enter(int $userid, bool $in, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    return motors_do($userid, function () use ($db, $userid, $in, $now): array|string {
        $week = turf_week($now);
        if (!$in) {
            // nods already had stay in the count: leaving and coming back does not get a second round of them
            return $db->exec('UPDATE `v4_showroom_meet` SET `car` = 0 WHERE `week` = ? AND `userid` = ? AND `car` > 0', [$week, $userid]) === 1 ? ['in' => false] : 'You are not in the line.';
        }
        $me = showroom_person($userid);
        $car = $db->row('SELECT * FROM `v4_motor_cars` WHERE `id` = ? AND `userid` = ?', [$me['shown'], $userid]);
        if ($car === null) {
            return 'First say which car is the one you show people.';
        }
        if ((int)$car['hot_until'] > $now) {
            return 'Not in that. There will be constables there, on their day off, looking at cars.';
        }
        $db->exec('INSERT INTO `v4_showroom_meet` (`week`, `userid`, `car`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `car` = VALUES(`car`)', [$week, $userid, $car['id'], $now]);
        return ['in' => true, 'car' => $car];
    });
}

/** Nod at somebody's car. Sundays only, one for each owner, and five in all. */
function showroom_nod(int $userid, int $to, ?int $now = null): array|string
{
    global $db;
    $now ??= time();
    if (!showroom_sunday($now)) {
        return 'There is nobody here but a man with a broom. The meet is on Sunday.';
    }
    if ($to === $userid) {
        return 'You nod at your own car. It does not count, but it was nice.';
    }
    $said = 'Their car is not in the line.';
    $done = $db->attempt(function () use ($db, $userid, $to, $now, &$said): bool {
        $said = 'Their car is not in the line.';
        $week = turf_week($now);
        $db->row('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($db->row('SELECT `userid` FROM `v4_showroom_meet` WHERE `week` = ? AND `userid` = ? AND `car` > 0 FOR UPDATE', [$week, $to]) === null) {
            return false;
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `v4_showroom_nods` WHERE `week` = ? AND `from_user` = ?', [$week, $userid]) >= MCC_SHOWROOM_NODS) {
            $said = 'You have nodded ' . MCC_SHOWROOM_NODS . ' times. After that it is a twitch.';
            return false;
        }
        if ($db->exec('INSERT IGNORE INTO `v4_showroom_nods` (`week`, `from_user`, `to_user`) VALUES (?, ?, ?)', [$week, $userid, $to]) !== 1) {
            $said = 'You have nodded at that one.';
            return false;
        }
        $db->exec('UPDATE `v4_showroom_meet` SET `nods` = `nods` + 1 WHERE `week` = ? AND `userid` = ?', [$week, $to]);
        $db->exec('UPDATE `v4_showroom_people` SET `nods` = `nods` + 1 WHERE `userid` = ?', [$to]);
        return true;
    });
    return $done ? ['to' => $to] : $said;
}

/** The line of a week: rows with everything a drawing needs, 'username', 'nods', 'npc' for a resident, and 'mine' when the viewer has nodded. Residents fill the gaps while there are few players. */
function showroom_line(int $viewer, string $week, int $limit = 30): array
{
    global $db;
    $cols = '`s`.`coat`, `s`.`wheels`, `s`.`seats`, `s`.`extras`, `c`.*, `p`.`plate`, `u`.`username`';
    $join = 'LEFT JOIN `v4_showroom_cars` AS `s` ON `s`.`car` = `c`.`id` LEFT JOIN `v4_showroom_plates` AS `p` ON `p`.`car` = `c`.`id` AND `p`.`userid` = `c`.`userid`';
    $out = $db->all("SELECT {$cols}, `m`.`nods`, `n`.`to_user` AS `mine`, 0 AS `npc` FROM `v4_showroom_meet` AS `m` INNER JOIN `v4_motor_cars` AS `c` ON `c`.`id` = `m`.`car` AND `c`.`userid` = `m`.`userid` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` {$join}
        LEFT JOIN `v4_showroom_nods` AS `n` ON `n`.`week` = `m`.`week` AND `n`.`from_user` = ? AND `n`.`to_user` = `m`.`userid` WHERE `m`.`week` = ? ORDER BY `m`.`userid` = ? DESC, `m`.`at`, `m`.`userid` LIMIT " . max(1, min(60, $limit)), [$viewer, $week, $viewer]);
    $room = 6 - count($out);
    if ($room > 0) {
        // which cars first, and then what they look like: residents have thousands of them
        array_push($out, ...$db->all("SELECT {$cols}, 0 AS `nods`, NULL AS `mine`, 1 AS `npc` FROM (SELECT `x`.`id`, CRC32(CONCAT(`x`.`id`, ?)) AS `lot` FROM `v4_motor_cars` AS `x` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `x`.`userid` WHERE `x`.`cond` >= 60 ORDER BY `lot` LIMIT {$room}) AS `one`
            INNER JOIN `v4_motor_cars` AS `c` ON `c`.`id` = `one`.`id` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` {$join} ORDER BY `one`.`lot`", [$week]));
    }
    return array_values(array_filter($out, fn (array $c): bool => isset(MCC_MODERN_CARS[$c['model']]) || isset(MCC_MOTORS_MODELS[$c['model']])));
}
