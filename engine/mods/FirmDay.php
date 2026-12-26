<?php
declare(strict_types=1);

/**
 * What one day does to a company. Nothing here touches the database or the clock: firm_day() takes the company as it
 * stood, the people in it and the day's weather and prices, and gives back the company as it is that midnight with the
 * day's books. The game and the year-long simulation (tools/dev/firms.php) run the same code.
 *
 * A company is its row in v4_firms with `st` unpacked: what is in the store, the machines, the week's plan.
 */
const MCC_FIRM_HAND = 0.67;                // how good a hired hand is; a player is between 0.78 and 1.21
const MCC_FIRM_PAR = 0.82;                 // the crew an ordinary owner has: half hands, half players
const MCC_FIRM_AWAY = [2, 0.03, 0.55];    // days nobody looks in before trade slips; how much a day; and the least it falls to
const MCC_FIRM_SHUTTERS = 30;              // days away after which the place closes its shutters: nothing earned, nothing owed, nothing lost
const MCC_FIRM_RUSH = 1.15;                // what missing goods cost when somebody has to run out for them...
const MCC_FIRM_WHOLESALE = 1.05;           // ...and what they cost ordered ahead
const MCC_FIRM_CITY_PAYS = 0.92;           // what the city pays a maker for goods, of the day's price. Below what it charges, so goods cannot be turned round
const MCC_FIRM_STORE_DAYS = 12;            // days of goods a store holds, used or made
const MCC_FIRM_PRICE_BITE = 1.6;           // how fast customers leave as the price goes up
const MCC_FIRM_ARREARS = 10;               // days of unpaid rent and licences before the shutters come down
const MCC_FIRM_AUDIT = [30, 0.12];         // attention under which nobody looks; over it, percent of chance a day for each point
const MCC_FIRM_CALM = 2.5;                 // attention that fades in a day

/** True so many times in 10,000. */
function firm_chance(float $percent): bool
{
    return $percent > 0 && random_int(1, 10000) <= $percent * 100;
}

/** A number near 0, mostly within 1 of it and hardly ever beyond 3. */
function firm_swing(): float
{
    return (random_int(0, 1000) + random_int(0, 1000) + random_int(0, 1000) + random_int(0, 1000) - 2000) / 577;
}

/** How good a player is at a post: their stat, what they have learned in this trade, and school. 0.78 to 1.21; a hired hand is 0.67. */
function firm_quality(float $stat, int $need, int $skill, int $courses, bool $knows): float
{
    return round(0.78 + 0.20 * min(1, $stat / max(1, $need)) + 0.14 * min(100, $skill) / 100 + 0.01 * min(4, $courses) + ($knows ? 0.05 : 0), 3);
}

/** The whole crew as one number. $staff is [['q' => ...], ...]; hired hands fill the rest. */
function firm_crew(array $f, array $staff): float
{
    $all = array_sum(firm_places($f['kind'], (int)$f['size']));
    $q = array_sum(array_column($staff, 'q')) + (empty($f['st']['hands']) ? max(0, $all - count($staff)) * MCC_FIRM_HAND : firm_hands_sum($f, array_count_values(array_column($staff, 'post'))));
    return $q / max(1, $all, count($staff)) * (0.92 + 0.16 * (int)$f['morale'] / 100);
}

/** What hired hands cost for a day. $taken is post => how many players hold it. */
function firm_hands_pay(array $f, array $taken): int
{
    if (!empty($f['st']['hands'])) {                             // some of them have names: FirmPeople.php
        return firm_hands_bill($f, $taken);
    }
    $sum = 0;
    foreach (firm_places($f['kind'], (int)$f['size']) as $post => $n) {
        $sum += max(0, $n - ($taken[$post] ?? 0)) * MCC_FIRMS[$f['kind']]['posts'][$post][4];
    }
    return $sum;
}

/** How the trade slips when nobody has looked in for a while: 1, falling gently. */
function firm_minding(int $tended, int $day): float
{
    [$free, $step, $least] = MCC_FIRM_AWAY;
    return max($least, 1 - $step * max(0, $day - $tended - $free));
}

/** What an open door brings in, 1 being an ordinary day: name, price, advertising, crew, upkeep, and anything running for or against. */
function firm_pull(array $f, float $crew, int $day): float
{
    $k = MCC_FIRMS[$f['kind']];
    $m = (0.52 + 0.48 * $crew / MCC_FIRM_PAR) * (0.76 + 0.24 * min(1.1, (int)$f['cond'] / 800)) * firm_minding((int)$f['tended'], $day) * (1 + 0.006 * ((int)$f['stars'] - 5)) * (1 + 0.03 * firm_fit($f, 'draw'));
    $m *= $k['shop']
        ? (0.85 + 0.30 * (int)$f['rep'] / 1000) * MCC_FIRM_ADS[(int)$f['ads']][2] * (100 / max(50, (int)$f['price'])) ** MCC_FIRM_PRICE_BITE
        : (0.92 + 0.16 * (int)$f['rep'] / 1000);
    foreach ($f['st']['boost'] ?? [] as [$percent, $days]) {
        $m *= 1 + $percent / 100;
    }
    return max(0.05, $m) * (!empty($f['rough']) ? 1.05 : 1);
}

/** Units of a good that so much money of trade needs at the ordinary price. */
function firm_goods_for(string $good, float $worth): int
{
    return (int)ceil($worth / MCC_FIRM_GOODS[$good]['base']);
}

/** What the store holds of the good a company uses or makes. */
function firm_store_room(array $f, bool $makes = false): int
{
    $k = MCC_FIRMS[$f['kind']];
    $good = $makes ? $k['makes'] : ($k['uses'][0] ?? null);
    if ($good === null) {
        return 0;
    }
    return max(10, firm_goods_for($good, firm_gross($f) * ($makes ? 1 : $k['uses'][1]) * MCC_FIRM_STORE_DAYS * (1 + 0.5 * firm_fit($f, 'store')) * (100 + ($makes ? 0 : patron_extra((int)($f['owner'] ?? 0), 'till'))) / 100));
}

/** Take a cost from the till, as far as it goes. */
function firm_pay(array &$f, array &$r, string $line, int $amount, bool $all_or_nothing = false): int
{
    $paid = max(0, min($amount, (int)$f['till'] + $r['in'] - $r['out']));
    if ($all_or_nothing && $paid < $amount) {
        return 0;
    }
    $r[$line] += $paid;
    $r['out'] += $paid;
    return $paid;
}

function firm_earn(array &$r, string $line, float $amount): void
{
    $n = max(0, (int)round($amount));
    $r[$line] += $n;
    $r['in'] += $n;
}

/** Use goods worth so much at the ordinary price: from the store, and the rest fetched in a hurry. Returns the share of what was needed that was had. */
function firm_use(array &$f, array &$r, array $env, float $worth): float
{
    $good = MCC_FIRMS[$f['kind']]['uses'][0] ?? null;
    $need = $good === null ? 0 : firm_goods_for($good, $worth * (1 - 0.07 * firm_fit($f, 'waste')));
    if ($need < 1) {
        return 1.0;
    }
    $have = min($need, (int)($f['st']['stock'][$good] ?? 0));
    $f['st']['stock'][$good] = (int)($f['st']['stock'][$good] ?? 0) - $have;
    $r['used'] += $have;
    if ($have < $need) {
        $each = $env['price'][$good] * MCC_FIRM_RUSH;
        $can = min($need - $have, (int)floor(max(0, (int)$f['till'] + $r['in'] - $r['out'] - $r['keep']) / max(1, $each)));
        firm_pay($f, $r, 'goods', (int)ceil($can * $each));
        $have += $can;
    }
    return $have / $need;
}

/** A maker's store at the end of the day: sold to the city if the price is right or there is no more room. */
function firm_sell_store(array &$f, array &$r, array $env): void
{
    $good = MCC_FIRMS[$f['kind']]['makes'];
    $have = (int)($f['st']['stock'][$good] ?? 0);
    $room = firm_store_room($f, true);
    $price = $env['price'][$good];
    $sell = $price >= (int)($f['st']['ask'] ?? 0) ? $have - (int)($f['st']['floor'] ?? 0) : 0;
    if ($have - max(0, $sell) > $room * 0.9) {                   // no room to wait any longer
        $sell = max($sell, $have - (int)($room * 0.6));
    }
    if ($sell > 0 && !($good === 'oil' && $env['sky'] === 'storm')) {        // no tanker comes alongside in a storm
        $f['st']['stock'][$good] = $have - $sell;
        firm_earn($r, 'sales', $sell * $price * MCC_FIRM_CITY_PAYS);
        $r['sold'] += $sell;
    }
}

/**
 * One day. $f is the company (its `st` an array), $staff the players in it [['userid', 'post', 'wage', 'q'], ...], and
 * $env ['day', 'dow' => 1 to 7, 'sky' => clear|cloud|rain|fog|storm, 'news' => 0 to 2, 'price' => [good or tide => number], 'crowd' => what is left of the market, and 'fees' => what part of the usual it pays the city, for a company of residents only].
 * Returns [the company, the day's books].
 */
function firm_day(array $f, array $staff, array $env): array
{
    $k = MCC_FIRMS[$f['kind']];
    $gross = firm_gross($f);
    $day = (int)$env['day'];
    // keep: wages of real people, which goods may never eat into. in/out: how the till has moved so far today
    $r = ['sales' => 0, 'other' => 0, 'goods' => 0, 'wages' => 0, 'hands' => 0, 'running' => 0, 'fees' => 0, 'upkeep' => 0, 'losses' => 0, 'in' => 0, 'out' => 0, 'used' => 0, 'sold' => 0,
        'paid' => [], 'owed' => [], 'notes' => [], 'wire' => [], 'keep' => array_sum(array_column($staff, 'wage')), 'busy' => 0.0];
    $opened = (int)$f['till'];
    $taken = array_count_values(array_column($staff, 'post'));
    $crew = firm_crew($f, $staff);
    if (($f['st']['short'] ?? 0) > 0) {
        $crew *= 0.8;                       // the hired hands were not paid yesterday, and it shows
    }
    $shut = (int)($f['st']['shut'] ?? 0) > 0;
    $pull = firm_pull($f, $crew, $day);
    $f['pull'] = (int)round($pull * firm_scale((int)$f['size']) * 100);
    $worth = $gross * $pull * ($k['makes'] === null || $f['kind'] === 'press' ? $env['crowd'] : 1);   // for the makers the market is in the price already
    $hands = 1.0;
    $wear = 1.0;
    if ($shut) {
        $f['st']['shut']--;
        $r['notes'][] = 'Closed by order. The doors open again ' . ($f['st']['shut'] > 0 ? "in {$f['st']['shut']} days" : 'tomorrow') . '.';
        $hands = 0.5;
        $wear = 0.3;
    } else {
        $fn = 'firm_day_' . $f['kind'];
        [$hands, $wear] = $fn($f, $r, $env, $worth, $crew);
    }
    if ($k['makes'] !== null) {
        firm_sell_store($f, $r, $env);
    }
    // the people first, then the hired hands, then the bills
    foreach ($staff as $s) {
        $got = firm_pay($f, $r, 'wages', (int)$s['wage']);
        $r['paid'][(int)$s['userid']] = $got;
        if ($got < (int)$s['wage']) {
            $r['owed'][(int)$s['userid']] = (int)$s['wage'] - $got;
        }
    }
    $due = (int)round(firm_hands_pay($f, $taken) * $hands);
    $got = firm_pay($f, $r, 'hands', $due);
    $f['st']['short'] = $got < $due * 0.95 ? min(9, (int)($f['st']['short'] ?? 0) + 1) : 0;
    $bill = (int)round($gross * $k['fees'] * ($r['rent'] ?? 1) * ($env['fees'] ?? 1)) + (int)($f['st']['arrears'] ?? 0);
    $f['st']['arrears'] = $bill - firm_pay($f, $r, 'fees', $bill);
    $away = $day - (int)$f['tended'];
    foreach ([['ads', MCC_FIRM_ADS], ['train', MCC_FIRM_TRAIN], ['cover', MCC_FIRM_COVER], ['upkeep', MCC_FIRM_UPKEEP]] as [$dial, $list]) {
        $cost = (int)round($gross * $list[(int)$f[$dial]][1]);
        if ($cost > 0 && firm_pay($f, $r, $dial === 'upkeep' ? 'upkeep' : 'running', $cost, true) === 0) {
            $f[$dial] = $dial === 'cover' ? 0 : max(0, (int)$f[$dial] - 1);
            $r['notes'][] = ['ads' => 'The advertising stopped: there was nothing to pay for it.', 'train' => 'The training stopped: there was nothing to pay for it.', 'cover' => 'The insurance lapsed: the premium was not paid.', 'upkeep' => 'Upkeep was cut: there was nothing to pay for it.'][$dial];
        }
    }
    $f['st']['covered'] = (int)$f['cover'];                      // what the premium was paid for last night is what holds by day
    if ((int)$f['wash'] > 0 && !$shut) {
        [, $adds, $eyes] = MCC_FIRM_WASH[(int)$f['wash']];
        $clean = $gross * $adds * min(1.1, $pull);
        firm_earn($r, 'other', $clean);
        $f['st']['dirty'] = (int)($f['st']['dirty'] ?? 0) + (int)$clean;
        $f['heat'] = (int)$f['heat'] + (int)round($eyes * 10 * (1 - 0.2 * firm_fit($f, 'quiet')));
    }
    if ((isset($f['st']['line']) || isset($f['st']['kept'])) && function_exists('line_day')) {     // the thing it makes its own: engine/mods/FirmLine.php
        line_day($f, $r, $env, $shut);
    }
    // how it stands tomorrow
    $f['heat'] = max(0, min(1000, (int)$f['heat'] - (int)(MCC_FIRM_CALM * 10)));
    $target = MCC_FIRM_UPKEEP[(int)$f['upkeep']][2];
    $f['cond'] = max(50, min(1000, (int)round((int)$f['cond'] + ($target - (int)$f['cond']) * 0.07 - max(0, $wear - 1) * $k['wear'] * (1 - 0.2 * firm_fit($f, 'keep')))));
    $mood = MCC_FIRM_TRAIN[(int)$f['train']][2] + min(10, 2 * count($staff)) - 8 * (int)$f['st']['short'] - ($r['owed'] ? 15 : 0);
    $f['morale'] = max(0, min(100, (int)round((int)$f['morale'] + ($mood - (int)$f['morale']) * 0.12 + firm_swing() * 0.4)));
    $name = 330 + 620 * ($crew - MCC_FIRM_HAND) / 0.45 + ((int)$f['cond'] - 700) * 0.25 + 28 * (int)$f['ads'] - ($k['shop'] ? ((int)$f['price'] - 100) * 6 : 0) - 9 * max(0, $away - MCC_FIRM_AWAY[0]);
    $f['rep'] = max(0, min(1000, (int)round((int)$f['rep'] + (max(80, min(980, $name)) - (int)$f['rep']) * 0.05 + ($f['st']['care'] ?? 0))));
    unset($f['st']['care']);
    $boost = [];
    foreach ($f['st']['boost'] ?? [] as [$percent, $days]) {
        if ($days > 1) {
            $boost[] = [$percent, $days - 1];
        }
    }
    $f['st']['boost'] = $boost;
    if (!empty($f['st']['hands'])) {
        firm_hands_night($f, $taken, $day, $r['notes']);
    }
    firm_mishap($f, $r, $gross);
    firm_audit($f, $r, $gross);
    if ($f['st']['arrears'] > $gross * $k['fees'] * MCC_FIRM_ARREARS) {
        $f['state'] = 'quiet';
        $r['notes'][] = 'The rent has not been paid for too long. The shutters are down until you put money in and open up again.';
    }
    $r['other'] += (int)$f['till'] - $opened;                     // an insurer's cheque, which goes straight to the till
    $f['till'] = (int)$f['till'] + $r['in'] - $r['out'];
    return [$f, $r];
}

/** The insurance that holds in the middle of a day: what last night's premium paid for. Taking it out an hour before the trouble is no use. */
function firm_covered(array $f): int
{
    return min((int)$f['cover'], (int)($f['st']['covered'] ?? 0));
}

/** Something breaks. A place that is kept up breaks less; insurance pays for most of it. Never more than a few days' takings. */
function firm_mishap(array &$f, array &$r, int $gross): void
{
    if (!firm_chance(0.55 * max(0.4, 1 + (850 - (int)$f['cond']) / 300) * (1 - 0.2 * firm_fit($f, 'safe')))) {
        return;
    }
    $cost = (int)($gross * random_int(90, 220) / 100);
    $back = intdiv($cost * MCC_FIRM_COVER[(int)$f['cover']][2], 100);
    $what = MCC_FIRMS[$f['kind']]['mishaps'][random_int(0, 1)];
    firm_pay($f, $r, 'losses', $cost - $back);
    $f['cond'] = max(50, (int)$f['cond'] - random_int(50, 120));
    $r['notes'][] = "{$what}. Damage: $" . number_format($cost) . ($back > 0 ? ', of which the insurance paid $' . number_format($back) : '. You were not insured') . '.';
}

/** The taxman, or the law. The more attention, the likelier; the fine comes out of what was made that way. */
function firm_audit(array &$f, array &$r, int $gross): void
{
    [$from, $step] = MCC_FIRM_AUDIT;
    $heat = (int)$f['heat'] / 10;
    if ($heat <= $from || !firm_chance(($heat - $from) * $step)) {
        return;
    }
    $dirty = (int)($f['st']['dirty'] ?? 0);
    $fine = min((int)($dirty * 0.7) + $gross, $gross * 14);
    $paid = firm_pay($f, $r, 'losses', $fine);
    $f['heat'] = 80;
    $f['rep'] = max(0, (int)$f['rep'] - 60);
    $f['st']['dirty'] = 0;
    $f['st']['shut'] = 1;
    $r['notes'][] = 'Four people with briefcases came at nine and left at six. The fine was $' . number_format($paid) . ', and you are shut for a day.';
    $r['wire'][] = ['crime', 'had the books of ' . $f['name'] . ' opened by the taxman'];
}

/* ---- the kinds. Each takes the day's worth of trade, writes the books, and returns [hands' pay, wear], 1 being ordinary ---- */

function firm_day_stand(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $want = $worth * MCC_FIRM_NEWS[$env['news']];
    $pile = $worth * MCC_FIRM_STACK[$f['st']['plan'] ?? 'usual'];
    $sold = min($want, $pile);
    firm_earn($r, 'sales', $sold * (int)$f['price'] / 100);
    firm_use($f, $r, $env, MCC_FIRMS['stand']['uses'][1] * ($sold + 0.6 * ($pile - $sold)));
    if ($want > $pile * 1.15) {
        $r['notes'][] = 'Sold out early. There were people still asking.';
    } elseif ($pile > $want * 1.3) {
        $r['notes'][] = 'A lot of paper went back unsold.';
    }
    return [1, 1];
}

/** How good a pitch is on a day of the week (1 to 7) in such weather. */
function firm_pitch(string $pitch, int $dow, string $sky, int $awning = 0): float
{
    $p = MCC_FIRM_PITCHES[$pitch] ?? MCC_FIRM_PITCHES['s'];
    $wet = $sky === 'rain' ? $p['wet'] : ($sky === 'storm' ? $p['wet'] * 0.6 : 1);
    return $p['week'][$dow - 1] * (1 - (1 - $wet) * (1 - 0.25 * $awning));
}

function firm_day_cart(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $sold = $worth * firm_pitch(($f['st']['roster'] ?? 'sssssss')[$env['dow'] - 1], (int)$env['dow'], $env['sky'], firm_fit($f, 'dry')) * random_int(88, 112) / 100;
    firm_earn($r, 'sales', $sold * (int)$f['price'] / 100);
    firm_use($f, $r, $env, $sold * MCC_FIRMS['cart']['uses'][1]);
    return [1, 1];
}

function firm_day_plan(array &$f, array &$r, array $env, float $worth): array
{
    [, , $trade, $goods, $hands, $wear, $care, $heat] = MCC_FIRM_PLANS[$f['kind']][$f['st']['plan'] ?? ''] ?? array_values(MCC_FIRM_PLANS[$f['kind']])[0];
    firm_earn($r, 'sales', $worth * $trade * (int)$f['price'] / 100 * random_int(93, 107) / 100);
    firm_use($f, $r, $env, $worth * $goods * MCC_FIRMS[$f['kind']]['uses'][1]);
    $f['st']['care'] = $care;
    if ($heat > 0) {
        $f['heat'] = (int)$f['heat'] + (int)round($heat * 10 * (1 - 0.2 * firm_fit($f, 'quiet')));
        $f['st']['dirty'] = (int)($f['st']['dirty'] ?? 0) + (int)($worth * 0.25);
    }
    return [$hands, $wear];
}

function firm_day_garage(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    return firm_day_plan($f, $r, $env, $worth);
}

function firm_day_laundry(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $f['cond'] = max(50, (int)$f['cond'] - (int)round(8 * (1 - 0.2 * firm_fit($f, 'keep'))));       // these machines never rest
    return firm_day_plan($f, $r, $env, $worth);
}

function firm_day_press(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $u = &$f['st']['units'];
    $each = $worth / count($u);
    $posters = 0;
    foreach ($u as $i => &$m) {
        $t = MCC_FIRM_TASKS['press'][$m['t']];
        $had = firm_use($f, $r, $env, $each * MCC_FIRMS['press']['uses'][1]);
        if ($m['t'] === 'papers') {
            $f['st']['stock']['papers'] = (int)($f['st']['stock']['papers'] ?? 0) + (int)round($each / $env['crowd'] * $had * 1.08 / MCC_FIRM_GOODS['papers']['base']);
        } elseif ($m['t'] === 'book') {
            $m['pot'] = (int)(($m['pot'] ?? 0) + $each * $had);
            $m['left'] = (int)($m['left'] ?? 5) - 1;
            if ($m['left'] <= 0) {
                $spoiled = firm_chance(3 + max(0, 750 - (int)$f['cond']) / 20 + ($crew < 0.75 ? 6 : 0));
                firm_earn($r, 'sales', $m['pot'] * $t['pay'] * ($spoiled ? 0.45 : 1));
                $r['notes'][] = 'Press ' . ($i + 1) . ($spoiled ? ' finished its book with forty pages upside down. The publisher paid less than half.' : ' finished its book. The publisher paid $' . number_format($m['pot'] * $t['pay']) . '.');
                $m = ['t' => $m['next'] ?? 'book', 'left' => 5];
            }
        } else {
            if ($m['t'] === 'posters') {
                $posters++;
            } else {
                $f['heat'] = (int)$f['heat'] + (int)round(80 / count($u) * 2);
                $f['st']['dirty'] = (int)($f['st']['dirty'] ?? 0) + (int)($each * 0.5);
            }
            firm_earn($r, 'sales', $each * $had * $t['pay'] * ($m['t'] === 'posters' ? max(0.45, 1.12 - 0.24 * ($posters - 1)) : 1));
        }
    }
    return [1, 1];
}

function firm_day_brewery(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $u = &$f['st']['units'];
    $each = $worth / count($u);
    foreach ($u as $i => &$m) {
        $t = MCC_FIRM_TASKS['brewery'][$m['t']];
        $m['pot'] = (int)(($m['pot'] ?? 0) + $each * firm_use($f, $r, $env, $each * MCC_FIRMS['brewery']['uses'][1]));
        $m['left'] = (int)($m['left'] ?? $t['days']) - 1;
        if (firm_chance($t['risk'] * max(0.4, 2.2 - $crew * 1.4) * (1 - 0.2 * firm_fit($f, 'safe')))) {
            $r['notes'][] = 'Vat ' . ($i + 1) . ' turned sour. ' . $t['name'] . ' for the river.';
            $m = ['t' => $m['next'] ?? $m['t'], 'left' => MCC_FIRM_TASKS['brewery'][$m['next'] ?? $m['t']]['days']];
        } elseif ($m['left'] <= 0) {
            $n = (int)round($m['pot'] * $t['pay'] * 1.10 / MCC_FIRM_GOODS['beer']['base']);
            $f['st']['stock']['beer'] = (int)($f['st']['stock']['beer'] ?? 0) + $n;
            $r['notes'][] = "{$t['name']} is ready in vat " . ($i + 1) . ': ' . number_format($n) . ' barrels.';
            $m = ['t' => $m['next'] ?? $m['t'], 'left' => MCC_FIRM_TASKS['brewery'][$m['next'] ?? $m['t']]['days']];
        }
    }
    return [1, 1];
}

function firm_day_club(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $act = MCC_FIRM_ACTS[($f['st']['roster'] ?? 'bbbbbbb')[$env['dow'] - 1]] ?? MCC_FIRM_ACTS['b'];
    if ($act['draw'] <= 0) {
        $f['st']['care'] = 1;
        return [0.35, 0.5];
    }
    $sold = $worth * MCC_FIRM_NIGHTS[$env['dow'] - 1] * $act['draw'] * ($env['sky'] === 'storm' ? 0.8 : 1) * random_int(90, 110) / 100;
    firm_earn($r, 'sales', $sold * (int)$f['price'] / 100);
    firm_use($f, $r, $env, $sold * MCC_FIRMS['club']['uses'][1]);
    firm_pay($f, $r, 'running', (int)(firm_gross($f) * $act['cost']));
    $f['st']['care'] = $act['draw'] > 1.2 ? 3 : 0;
    return [1, $act['draw']];
}

function firm_day_trucks(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $u = &$f['st']['units'];
    $each = $worth / count($u);
    foreach ($u as $i => &$m) {
        $m['c'] = (int)($m['c'] ?? 85);
        $go = $m['t'];
        if ($go !== 'yard' && $m['c'] < 25) {                    // the fitter will not let it out
            $go = 'yard';
            $r['notes'][] = 'Truck ' . ($i + 1) . ' was in no state to go out and spent the day in the yard.';
        }
        $t = MCC_FIRM_TASKS['trucks'][$go];
        $m['c'] = max(5, min(100, $m['c'] - (int)round($t['wear'] * ($t['wear'] > 0 ? 1 - 0.2 * firm_fit($f, 'keep') : 1))));
        if ($t['pay'] <= 0) {
            continue;
        }
        $had = firm_use($f, $r, $env, $each * MCC_FIRMS['trucks']['uses'][1] * (0.8 + 0.2 * $t['pay']));
        $pay = $each * $had * $t['pay'] * ($go === 'coast' && in_array($env['sky'], ['storm', 'fog'], true) ? 0.6 : 1);
        $risk = $t['risk'] * (1 - 0.22 * firm_fit($f, 'safe')) * ($crew > 1 ? 0.8 : 1);
        if (firm_chance($risk)) {
            $loss = (int)($each * random_int(150, 330) / 100);
            $back = intdiv($loss * MCC_FIRM_COVER[(int)$f['cover']][2], 100);
            firm_pay($f, $r, 'losses', $loss - $back);
            $r['notes'][] = 'Truck ' . ($i + 1) . ' was stopped on ' . strtolower($t['name']) . ' and came home empty. The load was worth $' . number_format($loss) . ($back ? '; the insurance covers $' . number_format($back) : '') . '.';
            continue;
        }
        if ($m['c'] < 45 && firm_chance((45 - $m['c']) / 2)) {
            $r['notes'][] = 'Truck ' . ($i + 1) . ' broke down a long way from anywhere.';
            $pay *= 0.2;
        }
        firm_earn($r, 'sales', $pay);
    }
    return [1, 1];
}

/** Start a picture on a stage, or rent the stage out. */
function firm_picture(string $genre, string $budget, bool $again = false): array
{
    if ($genre === 'rent' || !isset(MCC_FIRM_TITLES[$genre], MCC_FIRM_BUDGETS[$budget])) {
        return ['t' => 'rent'];
    }
    return ['t' => $genre, 'b' => $budget, 'name' => MCC_FIRM_TITLES[$genre][random_int(0, 4)], 'left' => 1 + MCC_FIRM_BUDGETS[$budget]['days'] + 1, 'pot' => 0, 'again' => $again ? 1 : 0];
}

function firm_day_studio(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $u = &$f['st']['units'];
    $each = $worth / count($u);
    $cost_each = firm_gross($f) / count($u);
    foreach ($u as $i => &$m) {
        if ($m['t'] === 'rent') {
            firm_earn($r, 'sales', $each * 0.62);
            continue;
        }
        $b = MCC_FIRM_BUDGETS[$m['b']];
        $m['left']--;
        $m['pot'] = (int)($m['pot'] + $each);
        if ($m['left'] > 0 && $m['left'] <= $b['days']) {        // the first day is the script, the last the cut; between them it costs money
            $had = firm_use($f, $r, $env, $cost_each * MCC_FIRMS['studio']['uses'][1] * (0.6 + $b['cost']));
            $spent = firm_pay($f, $r, 'running', (int)($cost_each * $b['cost']));
            if ($spent < (int)($cost_each * $b['cost']) || $had < 1) {
                $m['pot'] = (int)($m['pot'] - $each * 0.6);       // nobody shoots without money
            }
        }
        if ($m['left'] <= 0) {
            $luck = max(0.35, min(2.6, 1 + 0.42 * firm_swing() + (firm_chance(4) ? 0.9 : 0)));
            if ($luck < 0.7) {
                $luck += 0.08 * firm_fit($f, 'safe');
            }
            $total = $m['pot'] * $b['worth'] * $luck * $env['price'][$m['t']] / 100;
            // the first night pays a third; the rest comes in over nine days
            $f['st']['out'][] = ['name' => $m['name'], 't' => $m['t'], 'sum' => (int)$total, 'day' => 0, 'luck' => (int)($luck * 100)];
            $r['notes'][] = "\"{$m['name']}\" opened. " . ($luck > 1.55 ? 'They are queueing round the block.' : ($luck > 1.1 ? 'The papers liked it.' : ($luck > 0.8 ? 'Polite applause.' : 'The kindest review was short.')));
            if ($luck > 1.7) {
                $r['wire'][] = ['money', 'has a hit: "' . $m['name'] . '" is packing them in'];
                $f['st']['care'] = 25;
            }
            $m = !empty($m['again']) ? firm_picture($m['t'], $m['b'], true) : ['t' => 'rent'];
        }
    }
    unset($m);
    $out = [];
    foreach ($f['st']['out'] ?? [] as $p) {
        firm_earn($r, 'sales', $p['sum'] * [0.32, 0.17, 0.13, 0.10, 0.08, 0.06, 0.05, 0.04, 0.03, 0.02][$p['day']]);
        $p['day']++;
        if ($p['day'] < 10) {
            $out[] = $p;
        }
    }
    $f['st']['out'] = $out;
    return [1, 1];
}

function firm_day_ships(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $u = &$f['st']['units'];
    $each = $worth / count($u);
    foreach ($u as $i => &$m) {
        $name = MCC_FIRM_SHIPS[$i] ?? 'The new ship';
        $m['c'] = (int)($m['c'] ?? 85);
        if (empty($m['left'])) {                                  // in port: she loads and sails at the day's rate
            $m['now'] = $m['c'] < 25 ? 'dock' : $m['t'];
            $m['left'] = MCC_FIRM_TASKS['ships'][$m['now']]['days'];
            $m['pot'] = 0;
            $m['rate'] = $env['price'][$m['now']] ?? 100;
            $m['dark'] = (int)($m['under'] ?? 0);
        }
        $lane = $m['now'];
        if ($lane === 'dock') {
            $m['c'] = min(100, $m['c'] + 38);
            $m['left']--;
            continue;
        }
        if ($env['sky'] === 'storm' && firm_chance(50 * (1 - 0.25 * firm_fit($f, 'safe')))) {
            $m['c'] = max(5, $m['c'] - random_int(4, 12));
            $r['notes'][] = "{$name} lost a day to the weather.";
            continue;
        }
        $m['pot'] = (int)($m['pot'] + $each * firm_use($f, $r, $env, $each * MCC_FIRMS['ships']['uses'][1]));
        $m['c'] = max(5, $m['c'] - random_int(2, 4));
        $m['left']--;
        if ($m['left'] <= 0) {
            $pay = $m['pot'] * MCC_FIRM_TASKS['ships'][$lane]['pay'] * $m['rate'] / 100 * ($m['c'] < 30 ? 0.8 : 1);
            if ($m['dark']) {
                if (firm_chance(9 * (1 - 0.2 * firm_fit($f, 'quiet')))) {
                    $fine = (int)($pay * 0.6);
                    $f['heat'] = (int)$f['heat'] + 120;
                    firm_pay($f, $r, 'losses', $fine);
                    $r['notes'][] = "Customs looked under the coal on {$name}. The fine was $" . number_format($fine) . '.';
                } else {
                    $pay *= 1.28;
                    $f['heat'] = (int)$f['heat'] + 30 * MCC_FIRM_TASKS['ships'][$lane]['days'];
                    $f['st']['dirty'] = (int)($f['st']['dirty'] ?? 0) + (int)($pay * 0.2);
                }
            }
            firm_earn($r, 'sales', $pay);
            $r['notes'][] = "{$name} came home and was paid $" . number_format($pay) . '.';
            $m['left'] = 0;
        }
    }
    return [1, 1];
}

/** A new shaft: how rich it is only shows as you dig. */
function firm_shaft(): array
{
    return ['t' => 'dig', 'depth' => 1, 'g' => random_int(80, 125), 'props' => 85, 'left' => 0];
}

function firm_day_mine(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $u = &$f['st']['units'];
    $each = $worth / count($u);
    foreach ($u as $i => &$m) {
        $n = 'Shaft ' . ($i + 1);
        if (!empty($m['down'])) {
            $m['down']--;
            if (!$m['down']) {
                $r['notes'][] = "{$n} is clear again.";
            }
            continue;
        }
        if ($m['t'] === 'deepen') {
            $m['left'] = (int)($m['left'] ?: 3) - 1;
            firm_pay($f, $r, 'running', (int)($each * 0.25));
            $m['props'] = max(0, $m['props'] - 4);
            if ($m['left'] <= 0) {
                $m['depth']++;
                $m['g'] = max(45, min(210, (int)round(96 + 7 * $m['depth'] + 22 * firm_swing())));
                $m['t'] = 'dig';
                $m['left'] = 0;
                $r['notes'][] = "{$n} reached level {$m['depth']}. " . ($m['g'] >= 150 ? 'The rock glitters.' : ($m['g'] >= 110 ? 'Good rock.' : ($m['g'] >= 85 ? 'Fair rock.' : 'Poor rock. It happens.')));
                if ($m['g'] >= 170) {
                    $r['wire'][] = ['money', 'struck a rich seam at ' . $f['name']];
                }
            }
            continue;
        }
        $go = $m['t'] === 'dig' && $m['props'] < 22 ? 'prop' : $m['t'];         // the men will not go in under that
        if ($m['g'] < 50) {                                       // the foreman does not dig dust for long
            $m['t'] = 'deepen';
        }
        if ($go === 'prop') {
            $m['props'] = min(100, $m['props'] + 34);
        } else {
            $m['props'] = max(0, $m['props'] - 5 - intdiv($m['depth'], 3));
        }
        $m['g'] = max(35, $m['g'] - ($go === 'dig' ? 0.9 : 0.4));
        $make = $each * 1.12 * MCC_FIRM_TASKS['mine'][$go]['pay'] * $m['g'] / 100;
        $f['st']['stock']['metal'] = (int)($f['st']['stock']['metal'] ?? 0) + (int)round($make / MCC_FIRM_GOODS['metal']['base']);
        if (firm_chance(max(0, 55 - $m['props']) / 55 * 5 * (1 + 0.08 * $m['depth']) * (1 - 0.2 * firm_fit($f, 'safe')))) {
            $loss = (int)($each * random_int(150, 350) / 100);
            $back = intdiv($loss * MCC_FIRM_COVER[(int)$f['cover']][2], 100);
            firm_pay($f, $r, 'losses', $loss - $back);
            $m['down'] = 5;
            $m['props'] = 60;
            $r['notes'][] = "{$n} came down. Everybody got out. Five days to clear it, and $" . number_format($loss) . ' of gear lost' . ($back ? '; the insurance covers $' . number_format($back) : '') . '.';
            $r['wire'][] = ['money', 'lost a shaft at ' . $f['name'] . '. Everybody got out'];
        }
    }
    return [1, 1];
}

function firm_day_airline(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $u = &$f['st']['units'];
    $each = $worth / count($u);
    $on = [];
    foreach ($u as $i => &$m) {
        $m['c'] = (int)($m['c'] ?? 85);
        $go = $m['t'] !== 'hangar' && $m['c'] < 30 ? 'hangar' : $m['t'];
        if ($go !== $m['t']) {
            $r['notes'][] = 'Plane ' . ($i + 1) . ' was grounded by its own engineer.';
        }
        $t = MCC_FIRM_TASKS['airline'][$go];
        $m['c'] = max(5, min(100, $m['c'] - (int)round($t['wear'] * ($t['wear'] > 0 ? 1 - 0.2 * firm_fit($f, 'keep') : 1))));
        if ($t['pay'] <= 0) {
            continue;
        }
        if ($env['sky'] === 'storm' || ($env['sky'] === 'fog' && firm_chance(40))) {
            firm_pay($f, $r, 'running', (int)($each * 0.08));
            $r['notes'][] = 'Plane ' . ($i + 1) . ' sat on the ground all day in the ' . $env['sky'] . '.';
            continue;
        }
        $on[$go] = ($on[$go] ?? 0) + 1;
        $seats = $each * $t['pay'] * ($env['price'][$go] ?? 100) / 100 * 0.86 ** ($on[$go] - 1)
            * ($go === 'capital' ? ($env['dow'] <= 5 ? 1.14 : 0.65) : ($go === 'overseas' ? ($env['dow'] >= 5 ? 1.12 : 0.95) : 1)) * random_int(92, 108) / 100;
        $had = firm_use($f, $r, $env, $each * MCC_FIRMS['airline']['uses'][1] * ['hop' => 0.95, 'capital' => 0.95, 'overseas' => 1.15][$go]);        // a plane burns the same with nobody in it
        if ($m['c'] < 50 && firm_chance((50 - $m['c']) / 6)) {
            firm_pay($f, $r, 'losses', (int)($seats * 0.5));
            $f['st']['care'] = -25;
            $r['notes'][] = 'Plane ' . ($i + 1) . ' turned back with one engine. The passengers got their money and their knees back.';
            continue;
        }
        firm_earn($r, 'sales', $seats * $had * (int)$f['price'] / 100);
    }
    return [1, 1];
}

function firm_day_casino(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    $u = &$f['st']['units'];
    $each = $worth / count($u);
    [$more, $wild] = ['low' => [0.92, 0.6], 'mid' => [1.0, 1.0], 'high' => [1.03, 1.5]][$f['st']['limit'] ?? 'mid'];
    $seen = [];
    $lost = 0;
    foreach ($u as $i => $m) {
        $t = MCC_FIRM_TASKS['casino'][$m['t']];
        $seen[$m['t']] = ($seen[$m['t']] ?? 0) + 1;
        $skill = $m['t'] === 'cards' ? 0.6 + 0.4 * $crew / MCC_FIRM_PAR : 1;
        $night = $each * $more * $t['pay'] * $skill * 0.90 ** ($seen[$m['t']] - 1) + $each * $t['swing'] * $wild * firm_swing() * (1 - 0.1 * firm_fit($f, 'safe'));
        if ($night >= 0) {
            firm_earn($r, 'sales', $night);
        } else {
            $lost += (int)-$night;
        }
    }
    if ($lost > 0) {
        $paid = firm_pay($f, $r, 'losses', $lost);
        $r['notes'][] = 'Somebody had a very good night. The house paid out $' . number_format($paid) . '.';
        if ($paid < $lost) {
            $f['rep'] = max(0, (int)$f['rep'] - 120);
            $f['st']['boost'][] = [-25, 5];
            $r['notes'][] = 'The till could not cover it all. Word of that travels: expect a thin week.';
            $r['wire'][] = ['money', 'broke the bank at ' . $f['name'] . ', near enough'];
        }
    }
    firm_use($f, $r, $env, $worth * MCC_FIRMS['casino']['uses'][1]);
    return [1, 1];
}

function firm_day_rig(array &$f, array &$r, array $env, float $worth, float $crew): array
{
    return rig_day($f, $r, $env, $worth / firm_gross($f), $crew);
}

/** A company as it opens: the state behind its row. */
function firm_state_new(string $kind, int $size = 1): array
{
    $st = ['stock' => [], 'boost' => []];
    if (isset(MCC_FIRM_PLANS[$kind])) {
        $st['plan'] = array_key_first(MCC_FIRM_PLANS[$kind]);
    }
    if ($kind === 'cart' || $kind === 'club') {
        $st['roster'] = str_repeat($kind === 'cart' ? 's' : 'b', 7);
    }
    $st['units'] = [];
    for ($i = 0; $i < firm_units($kind, $size); $i++) {
        $st['units'][] = firm_unit_new($kind, $i);
    }
    if ($kind === 'casino') {
        $st['limit'] = 'mid';
    }
    if ($kind === 'airline') {
        $st['licences'] = [];
    }
    return $st;
}

/** One more machine, truck, ship... with something sensible on it, so a company works before its owner has touched a thing. */
function firm_unit_new(string $kind, int $i): array
{
    return match ($kind) {
        'press' => ['t' => $i === 1 ? 'posters' : 'papers'], 'brewery' => ['t' => 'ale', 'left' => 3], 'trucks' => ['t' => $i % 2 ? 'coast' : 'town', 'c' => 90], 'studio' => ['t' => 'rent'],
        'ships' => ['t' => $i % 2 ? 'channel' : 'coast', 'c' => 90], 'mine' => firm_shaft(), 'airline' => ['t' => 'hop', 'c' => 90], 'casino' => ['t' => ['slots', 'cards', 'wheel'][$i % 3]], 'rig' => ['s' => 'empty'], default => [],
    };
}

/**
 * The week's standing, 1 to 10: mostly the profit against what an ordinary owner would make of a place that size, then
 * the name it has, the crew, the state of it, and days that ended in the black.
 */
function firm_standing(array $f, int $net, int $black, float $crew, int $days = 7): int
{
    $par = max(1, firm_gross($f) * 0.30 * $days);
    $score = 45 * max(0, min(1.4, $net / $par)) + 22 * (int)$f['rep'] / 1000 + 16 * max(0, min(1, ($crew - 0.6) / 0.5)) + 10 * (int)$f['cond'] / 1000 + 7 * $black / max(1, $days);
    return max(1, min(10, (int)round($score / 9.6)));
}
