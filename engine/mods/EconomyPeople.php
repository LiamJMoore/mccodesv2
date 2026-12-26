<?php
declare(strict_types=1);

/**
 * LMCodes: what residents do about the economy (Economy.php): they move for work, and they stop doing it. And what the rest of the engine asks when it pays or feeds one of them.
 *
 * MOVING. Once a day some leave a city where living is dear and work is short for one where it is better (econ_pull()). At most MCC_ECON_MOVES of a city in a day, never below MCC_ECON_FLOOR people, and nobody
 *     from the first city, where new players start and need a crowd. Those without work go first. Nobody goes whom a player is counting on, who has a gang, a company, a post or an office, who is on a train or in a
 *     bed, or whose city is under water; and the married go together or not at all. They pack once, are home when they arrive, and any hand's job in the old city is over (resident_hands_moved()).
 * STRIKES. When a day's work has bought too little for MCC_ECON_POOR[1] days, the hands of one trade in that city may stop work for two to four days. Residents' companies only, and not one with a player in it.
 *     And about once in a week it is about the next city and not about bread: the same trade pays better there (MCC_ECON_LESS), and somebody has told them.
 *     They bring nothing and are paid nothing while it lasts, which is not the same as being left unpaid: nobody walks out for good. It ends with a raise for all of them, half of one, or none: that goes by how
 *     good trade is, and by how many others there are to do the work.
 *
 * WHAT IT COSTS A HOST. econ_people_piece() is called by the one house step of the economy (EconomyDay.php) until it says it is done. A piece is one city, one strike or a few companies, in a transaction of its own that can be
 * done again: how many have gone is in v4_econ_days, and a company knows which strike it last gave a raise for. Locks: companies, then people by number, then our own tables.
 */
const MCC_ECON_FIRST = 1;                  // the city newcomers start in. It keeps its people
const MCC_ECON_FLOOR = 60;                 // nobody leaves a city with no more than so many: a good deal goes quiet under forty
const MCC_ECON_MOVES = 6;                  // thousandths of a city that may leave in a day
const MCC_ECON_BATCH = 6;                  // people who go in one transaction...
const MCC_ECON_TURNS = 8;                  // ...and transactions for one city in a day
const MCC_ECON_COMES = 20;                 // thousandths of a city that it takes in in a day, and five at the least
const MCC_ECON_GAP = [1, 10];              // points another city has to be better by (econ_pull()) before anybody packs, and by which as many go as may
const MCC_ECON_POOR = [0.955, 3];          // what a day's work buys, 1.0 being usual, and for how many days it has to be less before there is talk of a strike
const MCC_ECON_REST = 14;                  // days after a strike before the same trade in the same city has another
const MCC_ECON_STRIKE_LEAST = [2, 8];      // companies and hands of a trade in a city, or nobody notices
const MCC_ECON_LESS = [94, 6];             // percent of what their trade gets in the other cities, or less, is something to walk out over; and once in so many days somebody does
const MCC_ECON_STRIKES_DAY = 3;            // strikes that begin in one day
const MCC_ECON_ASK = [5, 25];              // percent they ask for
const MCC_ECON_PEOPLE_MS = 6;              // a piece takes on nothing more after so many milliseconds
const MCC_ECON_HELD = 3;                  // times a held row is tried again before it is passed over for the day
/** Who it is that stops work, by the trade of the company. */
const MCC_ECON_HANDS = ['stand' => 'paper sellers', 'cart' => 'sausage sellers', 'garage' => 'mechanics', 'laundry' => 'laundry hands', 'press' => 'printers', 'brewery' => 'brewery hands', 'club' => 'waiters', 'trucks' => 'carters',
    'studio' => 'stage hands', 'ships' => 'dockers', 'mine' => 'miners', 'airline' => 'ground crews', 'casino' => 'croupiers', 'rig' => 'riggers'];
/** The trade goods that a city short of something will pay a little more for: which of its shortages each one is. The rest are nobody's supper. */
const MCC_ECON_LOADS = ['coffee' => 'food', 'tea' => 'food', 'sardines' => 'food', 'honey' => 'food', 'salt' => 'food', 'cheese' => 'food', 'spice' => 'food', 'oysters' => 'food', 'lobsters' => 'food', 'peaches' => 'food', 'caviar' => 'food', 'truffles' => 'food',
    'lamps' => 'fuel', 'soap' => 'medicine', 'brandy' => 'medicine'];

/* ---- what the rest of the engine asks ---- */

/** What a resident of this city goes through in a day of living, 1.0 as usual: the prices there, and whether saving is worth their while. */
function econ_living(int $city): float
{
    return econ_cost($city) * econ_thrift();
}

/** The same for one of them, wherever they live. No query while everything is as usual. */
function econ_living_of(int $id): float
{
    global $db;
    return econ_now() === [] ? 1.0 : econ_living((int)$db->value('SELECT `home` FROM `v4_residents` WHERE `userid` = ?', [$id], 0));
}

/** What a hand at this company is paid today, at so many percent of the ordinary wage. */
function econ_hand_wage(array $f, int $pay): int
{
    return max(1, intdiv(MCC_HANDS[$f['kind']][1] * $pay * (int)round(econ_wage((int)$f['city']) * 1000), 100000));
}

/** Whether nobody but residents is in a company of theirs, while there is an economy to feel. True, and no query, when everything is as usual. */
function econ_alone(array $f): bool
{
    return econ_now() === [] || string_firm_free((int)$f['id']);
}

/** Strikes with their first day and their last, 'city|kind' => [from, until], in a setting of their own: a company closes the last day of one when the next has begun, and by then the economy's own list (econ_now()) has let go of it. */
function econ_outs(): array
{
    static $was = null, $got = [];
    global $set;
    $kept = (string)($set['engine_econ_out'] ?? '');
    if ($kept !== $was) {
        $was = $kept;
        $got = $kept === '' ? [] : (array)json_decode($kept, true);
    }
    return $got;
}

/** Whether the hands of a company are out on this day (today, if none is given). No query: what is on is kept in a setting. Never at a player's company; whether a player has a post in this one is for econ_out() to ask. */
function econ_striking(array $f, ?int $day = null): bool
{
    $now = (int)($f['npc'] ?? 0) === 1 ? econ_now() : [];
    $key = $now === [] ? '' : (int)$f['city'] . '|' . $f['kind'];
    $day ??= econ_day();
    if ($now === []) {
        return false;
    }
    [$from, $until] = econ_outs()[$key] ?? [0, (int)($now['s'][$key] ?? 0)];
    return $from <= $day && $until >= $day;
}

/** The same, and nobody but residents works there. */
function econ_out(array $f, ?int $day = null): bool
{
    return econ_striking($f, $day) && string_firm_free((int)$f['id']);
}

/** What a crate of this fetches more of its margin in a city that is short of it: 1.0 to 1.08, for trade_sell_price(). Whoever quotes a price and whoever pays it ask the same. */
function econ_crate(string $good, int $city): float
{
    return isset(MCC_ECON_LOADS[$good]) ? econ_freight(MCC_ECON_LOADS[$good], $city) : 1.0;
}

/** Whether bad times that are on in a city came with what a wage buys there, or with a strike. They outlast it by days, and whatever a player is spared they are spared until the end of them: like nation_slump(), and as cheap. */
function econ_slump(int $city): bool
{
    $p = big_pulse($city);
    return $p['state'] === 'slump' && !empty($p['why'][0][4]);
}

/** Reasons for trade in a city to be as it is, for big_reasons(): [[words, points], ...]. Two at most, and no more than twenty points between them. */
function econ_reasons(int $city): array
{
    $now = econ_now();
    if (!isset($now['c'][$city])) {
        return [];
    }
    $why = [];
    $real = (int)round((econ_wage($city) / econ_cost($city) - 1) * 100);
    if (in_array($city, $now['t'] ?? [], true)) {
        $real = 0;                                                       // an act, water or a war is on the prices there, and trade has heard of it already: act_reasons(), string_reasons(), nation_reasons()
    }
    if ($real <= -5) {
        $why[] = ['A day of work buys less than a day of living', max(-12, $real)];
    } elseif ($real >= 5) {
        $why[] = ['A day of work pays for a day of living, with something over', min(12, $real)];
    }
    foreach ($now['s'] ?? [] as $key => $last) {
        [$at, $kind] = explode('|', (string)$key) + [1 => ''];
        if ((int)$at === $city && isset(MCC_ECON_HANDS[$kind]) && econ_striking(['npc' => 1, 'city' => $city, 'kind' => $kind])) {
            $why[] = ['The ' . MCC_ECON_HANDS[$kind] . ' are on strike', -8];
            break;
        }
    }
    return $why;
}

/** Strikes, newest first: of one city, or of all. $days: how far back. */
function econ_strikes(?int $city = null, int $days = 14): array
{
    global $db;
    return array_map(function (array $r): array {
        foreach (['id', 'city', 'from', 'until', 'asked', 'got', 'firms', 'hands'] as $k) {
            $r[$k] = (int)$r[$k];
        }
        return $r;
    }, $db->all('SELECT * FROM `v4_econ_strikes` WHERE `until` >= ?' . ($city === null ? '' : ' AND `city` = ?') . ' ORDER BY `id` DESC LIMIT 200', $city === null ? [econ_day() - $days] : [econ_day() - $days, $city]));
}

/* ---- the day ---- */

/** The next piece of the day's comings and goings. True when there is nothing left to do. $p is ours to keep between two pieces. */
function econ_people_piece(int $day, array &$p): bool
{
    if ((int)($p['day'] ?? 0) !== $day) {
        $p = ['day' => $day, 'at' => 'ends'];
    }
    $over = match ($p['at']) {
        'ends' => econ_strike_ends($day, $p),
        'begin' => econ_strike_begins($day, $p),
        'move' => econ_moves($day, $p),
        default => true,
    };
    if ($over) {
        $p = ['day' => $day, 'at' => ['ends' => 'begin', 'begin' => 'move'][$p['at']] ?? 'done'];
    }
    return $p['at'] === 'done';
}

/** One thing in a transaction. False when a row of it was held and it is worth trying again; what cannot be done after a few tries is left alone. */
function econ_try(array &$p, callable $do): bool
{
    $held = !big_try($do, fn (int $at) => null);
    $p['held'] = $held ? (int)($p['held'] ?? 0) + 1 : 0;
    if ($held && $p['held'] < MCC_ECON_HELD) {
        return false;
    }
    $p['held'] = 0;
    return true;
}

/** Cities under water, and the strings that did it: [city => string]. */
function econ_wet(): array
{
    $wet = [];
    foreach (strings_on() as $s) {
        $s['kind'] === 'flood' && $wet[$s['city']] = $s['id'];
    }
    return $wet;
}

/** Whether a city has something on that moves people by itself, or that nobody would move to: a bad act, water, a sickness, or a war (an act, a flood and a war each bring their own home again). No query but the war's. */
function econ_hot(int $city): bool
{
    $w = nation_war();
    return act_trouble($city) || ($w !== null && in_array($city, [$w['a'], $w['b']], true));
}

/** The city, as a name for a line. */
function econ_place(int $city): string
{
    return (string)city_name($city);
}

/* ---- strikes ---- */

/** What is on, kept where econ_striking() finds it. A strike stays there until every company has closed its last day. */
function econ_strikes_keep(int $day): void
{
    global $db;
    $now = econ_now();
    if ($now === []) {
        return;
    }
    $s = $out = [];
    foreach ($db->all('SELECT `city`, `kind`, `from`, `until` FROM `v4_econ_strikes` WHERE `until` >= ? ORDER BY `id`', [$day - 2]) as $r) {
        $out["{$r['city']}|{$r['kind']}"] = [(int)$r['from'], (int)$r['until']];
        if ((int)$r['until'] >= $day) {
            $s["{$r['city']}|{$r['kind']}"] = (int)$r['until'];
        }
    }
    if (econ_outs() != $out) {
        setting_put('engine_econ_out', (string)json_encode($out));
    }
    if (($now['s'] ?? []) != $s) {
        econ_keep(['s' => $s] + $now);
    }
}

/** Those that are over: how each ended, and then the raise, company by company. True when all of them are settled. */
function econ_strike_ends(int $day, array &$p): bool
{
    global $db;
    $s = $db->row("SELECT * FROM `v4_econ_strikes` WHERE (`state` = 'on' AND `until` < ?) OR `state` = 'ends' ORDER BY `id` LIMIT 1", [$day]);
    if ($s === null) {
        econ_strikes_keep($day);
        return true;
    }
    [$id, $city, $kind] = [(int)$s['id'], (int)$s['city'], (string)$s['kind']];
    if ($s['state'] === 'on') {
        $got = econ_strike_settled($s, $day);
        econ_try($p, function () use ($db, $s, $id, $city, $kind, $got): void {
            if ($db->exec('UPDATE `v4_econ_strikes` SET `state` = ?, `got` = ? WHERE `id` = ? AND `state` = \'on\'', [$got > 0 ? 'ends' : 'lost', $got, $id]) !== 1) {
                return;
            }
            $who = 'The ' . (MCC_ECON_HANDS[$kind] ?? 'hands') . ' of ' . econ_place($city);
            econ_note('strike', $got >= (int)$s['asked'] ? "{$who} are back at work with the {$got} percent they asked for. Their employers call it a sensible compromise."
                : ($got > 0 ? "{$who} are back at work for {$got} percent. They asked for {$s['asked']}. Both sides say they won."
                : "{$who} are back at work with nothing to show for it but the rest."), $city, 2);
        });
        $p['firm'] = 0;
        return false;
    }
    $began = hrtime(true);
    $next = array_map('intval', array_column($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? AND `kind` = ? AND `id` > ? ORDER BY `id` LIMIT 40", [$city, $kind, (int)($p['firm'] ?? 0)]), 'id'));
    foreach ($next as $firm) {
        if (!econ_try($p, fn () => econ_strike_raise($firm, $id, (int)$s['got']))) {
            return false;
        }
        $p['firm'] = $firm;
        if ((hrtime(true) - $began) / 1e6 > MCC_ECON_PEOPLE_MS) {
            return false;
        }
    }
    if (count($next) < 40) {
        $db->exec("UPDATE `v4_econ_strikes` SET `state` = 'won' WHERE `id` = ?", [$id]);
        $p['firm'] = 0;
    }
    return false;
}

/** What they get: all of it when the owners cannot do without them, half when it is a near thing. Trade as the companies have had it, how many of the places were filled, and how many are standing at the gate for one. */
function econ_strike_settled(array $s, int $day): int
{
    global $db;
    $trade = $places = $hands = $n = 0;
    foreach ($db->all("SELECT `f`.`kind`, `f`.`size`, `f`.`st`, (SELECT COUNT(*) FROM `v4_resident_hands` AS `h` WHERE `h`.`firm` = `f`.`id`) AS `n` FROM `v4_firms` AS `f` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? AND `f`.`kind` = ? ORDER BY `f`.`id` LIMIT 40", [(int)$s['city'], (string)$s['kind']]) as $f) {
        $trade += (float)(firm_unpack_st((string)$f['st'])['roll']['trade'] ?? 0.8);
        $places += resident_hands_full((string)$f['kind'], (int)$f['size']);
        $hands += (int)$f['n'];
        $n++;
    }
    if ($n === 0) {
        return 0;
    }
    $c = $db->row('SELECT `able`, `jobs` FROM `v4_econ_days` WHERE `city` = ? AND `day` <= ? ORDER BY `day` DESC LIMIT 1', [(int)$s['city'], $day]) ?? ['able' => 0, 'jobs' => 0];
    $idle = (int)$c['able'] > 0 ? 100 * max(0, 1 - (int)$c['jobs'] / (int)$c['able']) : 10;
    $need = 50 + 60 * ($trade / $n - 0.7) + 30 * ($hands / max(1, $places) - 0.6) - 1.2 * ($idle - 12) + (crc32("strike/{$s['id']}") & 0x3fffffff) % 31 - 15;
    return $need >= 60 ? (int)$s['asked'] : ($need >= 40 ? max(1, intdiv((int)$s['asked'], 2)) : 0);
}

/** One company puts up its wages for this strike, once, and for everybody on its payroll. In a transaction. */
function econ_strike_raise(int $firm, int $strike, int $got): void
{
    global $db;
    $f = big_firm($firm);
    if ($f === null || (int)($f['st']['roll']['won'] ?? 0) === $strike || !string_firm_free($firm, true)) {
        return;
    }
    $f['st']['roll'] ??= ['trade' => 0.8, 'pay' => 100, 'short' => 0];
    $f['st']['roll']['pay'] = max((int)$f['st']['roll']['pay'], min(MCC_HANDS_PAY[1], (int)ceil((int)$f['st']['roll']['pay'] * (100 + $got) / 100)));
    $f['st']['roll']['won'] = $strike;
    $db->exec('UPDATE `v4_resident_hands` SET `wage` = GREATEST(`wage`, LEAST(?, CEIL(`wage` * ? / 100))) WHERE `firm` = ?', [econ_hand_wage($f, MCC_HANDS_PAY[1]), 100 + $got, $firm]);
    firm_note($firm, ["The hands are back, for {$got} percent more."]);
    firm_save($f);
}

/** One trade in one city that gets less than the same trade does elsewhere: the worst of them walk out, if nothing else is going on there. Nothing when there is none. */
function econ_strike_less(int $day, array &$p): void
{
    global $db;
    $all = $sum = $n = $in = [];
    foreach ($db->all("SELECT `f`.`city`, `f`.`kind`, COUNT(DISTINCT `f`.`id`) AS `firms`, COUNT(*) AS `hands`, SUM(`h`.`wage`) AS `sum` FROM `v4_firms` AS `f` INNER JOIN `v4_resident_hands` AS `h` ON `h`.`firm` = `f`.`id` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open'
        AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = `f`.`id` AND `u`.`user_level` <> 0) GROUP BY `f`.`city`, `f`.`kind`") as $r) {
        $all[] = $r = ['kind' => (string)$r['kind']] + array_map(intval(...), $r);
        $sum[$r['kind']] = ($sum[$r['kind']] ?? 0) + $r['sum'];
        $n[$r['kind']] = ($n[$r['kind']] ?? 0) + $r['hands'];
    }
    $rest = [];
    foreach ($db->all("SELECT `city`, `kind`, `state` FROM `v4_econ_strikes` WHERE `until` >= ? OR `state` IN ('on', 'ends')", [$day - MCC_ECON_REST]) as $s) {
        $rest[$s['city'] . '/' . $s['kind']] = true;
        $in[(int)$s['city']] = ($in[(int)$s['city']] ?? false) || $s['state'] === 'on' || $s['state'] === 'ends';
    }
    $told = nation_unrest_told()['strike'] ?? [];
    [$worst, $least] = [null, MCC_ECON_LESS[0] + 0.001];
    foreach ($all as $r) {
        $others = $n[$r['kind']] - $r['hands'];
        if ($others < MCC_ECON_STRIKE_LEAST[1] || $r['hands'] < MCC_ECON_STRIKE_LEAST[1] || $r['firms'] < MCC_ECON_STRIKE_LEAST[0] || !empty($in[$r['city']]) || isset($rest[$r['city'] . '/' . $r['kind']]) || ($told[$r['city']] ?? 0) > time()) {
            continue;
        }
        $part = 100 * ($r['sum'] / $r['hands']) / max(1, ($sum[$r['kind']] - $r['sum']) / $others);
        if ($part < $least && !econ_hot($r['city'])) {
            [$worst, $least] = [$r, $part];
        }
    }
    if ($worst === null) {
        return;
    }
    $asked = max(MCC_ECON_ASK[0], min(MCC_ECON_ASK[1], (int)round(10000 / max(1, $least) - 100)));
    $until = $day + 1 + (crc32("less/{$day}/long") & 0x3fffffff) % 3;
    econ_try($p, function () use ($db, $day, $worst, $asked, $until): void {
        $db->insert('v4_econ_strikes', ['city' => $worst['city'], 'kind' => $worst['kind'], 'from' => $day, 'until' => $until, 'asked' => $asked, 'firms' => $worst['firms'], 'hands' => $worst['hands']]);
        $db->exec('UPDATE `v4_econ_days` SET `strikes` = `strikes` + 1 WHERE `day` = ? AND `city` IN (0, ?)', [$day, $worst['city']]);
        econ_note('strike', 'The ' . MCC_ECON_HANDS[$worst['kind']] . ' of ' . econ_place($worst['city']) . " have stopped work. The same work pays {$asked} percent more elsewhere, and one of them has a cousin.", $worst['city'], 2);
    });
}

/** One more city where work has been badly paid for days, and whether anybody there has had enough. True when all of them have been looked at. */
function econ_strike_begins(int $day, array &$p): bool{
    global $db;
    [$poor, $days] = MCC_ECON_POOR;
    $city = $db->row('SELECT `city`, MAX(`wage` / `cost`) AS `best`, AVG(`wage` / `cost`) AS `real` FROM `v4_econ_days` WHERE `day` BETWEEN ? AND ? AND `city` > ? GROUP BY `city` HAVING COUNT(*) >= ? AND `best` < ? ORDER BY `city` LIMIT 1',
        [$day - $days + 1, $day, (int)($p['city'] ?? 0), $days, $poor]);
    if ($city === null) {
        if (empty($p['less'])) {
            $p['less'] = 1;
            if ((crc32("less/{$day}") & 0x3fffffff) % MCC_ECON_LESS[1] === 0) {
                econ_strike_less($day, $p);
                return false;
            }
        }
        econ_strikes_keep($day);
        $db->exec('DELETE FROM `v4_econ_strikes` WHERE `until` < ?', [$day - MCC_ECON_KEEP]);
        return true;
    }
    [$c, $real] = [(int)$city['city'], max(0.4, (float)$city['real'])];
    $luck = fn (string $of): int => (crc32("strike/{$day}/{$c}/{$of}") & 0x3fffffff) % 100;
    $rest = array_column($db->all('SELECT `kind`, `state`, `from` FROM `v4_econ_strikes` WHERE `city` = ? AND `until` >= ?', [$c, $day - MCC_ECON_REST]), null, 'kind');
    $new = (int)$db->value('SELECT COUNT(*) FROM `v4_econ_strikes` WHERE `from` = ?', [$day], 0);
    if ($new < MCC_ECON_STRIKES_DAY && !econ_hot($c) && (nation_unrest_told()['strike'][$c] ?? 0) <= time() && !in_array('on', array_column($rest, 'state'), true) && !in_array($day, array_map('intval', array_column($rest, 'from')), true) && $luck('now') < 10 + 250 * ($poor - $real)) {
        [$best, $most] = [null, 0.0];
        foreach ($db->all("SELECT `f`.`kind`, COUNT(DISTINCT `f`.`id`) AS `firms`, COUNT(*) AS `hands`, AVG(`h`.`wage`) AS `wage` FROM `v4_firms` AS `f` INNER JOIN `v4_resident_hands` AS `h` ON `h`.`firm` = `f`.`id` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ?
            AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`firm` = `f`.`id` AND `u`.`user_level` <> 0) GROUP BY `f`.`kind`", [$c]) as $k) {
            $like = (int)$k['hands'] * max(0.2, 2.2 - (float)$k['wage'] / MCC_HANDS[$k['kind']][1]) * (50 + $luck((string)$k['kind']));      // the many and the badly paid, more often than not
            if (!isset($rest[$k['kind']]) && (int)$k['firms'] >= MCC_ECON_STRIKE_LEAST[0] && (int)$k['hands'] >= MCC_ECON_STRIKE_LEAST[1] && $like > $most) {
                [$best, $most] = [$k, $like];
            }
        }
        if ($best !== null) {
            $asked = max(MCC_ECON_ASK[0], min(MCC_ECON_ASK[1], (int)round((1 / $real - 1) * 100)));
            $until = $day + 1 + $luck('long') % 3;
            if (!econ_try($p, function () use ($db, $day, $c, $best, $asked, $until): void {
                $db->insert('v4_econ_strikes', ['city' => $c, 'kind' => $best['kind'], 'from' => $day, 'until' => $until, 'asked' => $asked, 'firms' => (int)$best['firms'], 'hands' => (int)$best['hands']]);
                $db->exec('UPDATE `v4_econ_days` SET `strikes` = `strikes` + 1 WHERE `day` = ? AND `city` IN (0, ?)', [$day, $c]);
                econ_note('strike', 'The ' . MCC_ECON_HANDS[$best['kind']] . ' of ' . econ_place($c) . " have stopped work. They want {$asked} percent more, on the grounds that everything else has had it.", $c, 2);
            })) {
                return false;
            }
        }
    }
    $p['city'] = $c;
    return false;
}

/* ---- moving ---- */

/** How a city looks to somebody who would live there, in points: what a day's work buys, how many have none, the rent, and whether there is a roof to be had. $r: its row for the day. */
function econ_pull(array $r): float
{
    $idle = 100 * max(0, 1 - (int)$r['jobs'] / max(1, (int)$r['able']));       // where there are no companies there is no work
    $full = (int)$r['homes'] > 0 ? max(0, (int)$r['folk'] / (int)$r['homes'] - 1) : 0;
    return 100 * (int)$r['wage'] / max(1, (int)$r['cost']) - 0.5 * $idle - ((int)$r['rent'] - 1000) / 25 - 50 * $full;
}

/** How many may leave a city today, all told, when another is so many points better. A small one takes a few days over one person. */
function econ_leave(int $city, int $folk, float $gap, int $day): int
{
    [$from, $all] = MCC_ECON_GAP;
    $most = $folk * MCC_ECON_MOVES / 1000;
    $n = $gap < $from || $city === MCC_ECON_FIRST ? 0.0 : $most * min(1.0, $gap / $all);
    return max(0, min($folk - MCC_ECON_FLOOR, (int)$n + ((crc32("move/{$day}/{$city}") & 0x3fffffff) % 1000 < 1000 * ($n - (int)$n) ? 1 : 0)));
}

/** The next few leave, from one city, for wherever is better. True when every city has been asked. */
function econ_moves(int $day, array &$p): bool
{
    global $db;
    $wet = econ_wet();
    $least = array_map('intval', array_column($db->all('SELECT `cityid`, `cityminlevel` FROM `cities` ORDER BY `cityid`'), 'cityminlevel', 'cityid'));
    $rows = array_diff_key(array_intersect_key(array_column($db->all('SELECT `city`, `cost`, `wage`, `rent`, `folk`, `able`, `jobs`, `came`, `went`, `homes` FROM `v4_econ_days` WHERE `day` = ? AND `city` > 0 ORDER BY `city`', [$day]), null, 'city'), $least), $wet);
    $rows = array_filter($rows, fn (int $c): bool => !econ_hot($c), ARRAY_FILTER_USE_KEY);
    $pull = array_map(econ_pull(...), $rows);
    foreach ($rows as $from => $r) {
        if ($from <= (int)($p['city'] ?? 0)) {
            continue;
        }
        $there = [];
        foreach ($rows as $to => $x) {
            $room = max(5, intdiv((int)$x['folk'] * MCC_ECON_COMES, 1000)) - (int)$x['came'];
            if ($to !== $from && nation_border($from, $to) !== 'shut' && $pull[$to] - $pull[$from] >= MCC_ECON_GAP[0] && $room > 0 && ((int)$x['homes'] === 0 || (int)$x['folk'] + (int)$x['came'] < 1.05 * (int)$x['homes'])) {
                $there[$to] = ['room' => $room, 'pull' => $pull[$to] - $pull[$from], 'level' => $least[$to]];
            }
        }
        $left = $there ? econ_leave($from, (int)$r['folk'], max(array_column($there, 'pull')), $day) - (int)$r['went'] : 0;
        if ($left < 1 || (int)($p['times'] ?? 0) >= MCC_ECON_TURNS) {
            [$p['city'], $p['times']] = [$from, 0];
            continue;
        }
        $p['times'] = (int)($p['times'] ?? 0) + 1;
        $free = econ_free_sql($wet);
        $pairs = econ_packed($day, $from, min(array_column($there, 'level')), min(MCC_ECON_BATCH, $left), $free);
        $gone = 0;
        if (!$pairs || (econ_try($p, function () use ($day, $from, $there, $pairs, $free, &$gone): void {
            $gone = econ_go($day, $from, $there, $pairs, $free);
        }) && $gone === 0)) {
            [$p['city'], $p['times']] = [$from, 0];         // nobody who could go wanted to
        }
        return false;
    }
    $most = $db->row('SELECT * FROM (SELECT `city`, `went` FROM `v4_econ_days` WHERE `day` = ? AND `city` > 0 ORDER BY `went` DESC, `city` LIMIT 1) AS `a` CROSS JOIN (SELECT `city` AS `to`, `came` FROM `v4_econ_days` WHERE `day` = ? AND `city` > 0 ORDER BY `came` DESC, `city` LIMIT 1) AS `b`', [$day, $day]);
    if ($most !== null && (int)$most['went'] >= 4 && (int)$most['to'] !== (int)$most['city'] && $db->value("SELECT 1 FROM `v4_econ_log` WHERE `city` = ? AND `kind` = 'moved' AND `at` >= ? LIMIT 1", [(int)$most['city'], strtotime('today') - 6 * 86400]) === null) {
        econ_note('moved', number_format((int)$most['went']) . ' people packed up and left ' . econ_place((int)$most['city']) . ' today. ' . econ_place((int)$most['to']) . ' took in ' . ((int)$most['came'] === 1 ? 'one' : number_format((int)$most['came'])) . ', and has not found them all a chair yet.', (int)$most['city']);
    }
    return true;
}

/** Whoever has nothing to keep them, as SQL about `r` and `u`: no gang, company, post, seat or pulpit, not the head of a house, no player who counts on them, and nobody a flood, an act or a war has moved already. $wet: econ_wet(). */
function econ_free_sql(array $wet): string
{
    return '`u`.`user_level` = 0 AND `u`.`gang` = 0 AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `r`.`state` = 1 AND NOT EXISTS (SELECT 1 FROM `v4_firm_staff` AS `ps` WHERE `ps`.`userid` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `o` WHERE `o`.`owner` = `r`.`userid`)
        AND NOT EXISTS (SELECT 1 FROM `gangs` AS `gb` WHERE `gb`.`gangPRESIDENT` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_great` AS `gh` WHERE `gh`.`head` = `r`.`userid`)
        AND NOT EXISTS (SELECT 1 FROM `v4_chapels` AS `ch` WHERE `ch`.`preacher` = `r`.`userid` AND `ch`.`ended` = 0)'
        . ($wet ? ' AND NOT EXISTS (SELECT 1 FROM `v4_string_people` AS `sp` WHERE `sp`.`userid` = `r`.`userid` AND `sp`.`string` IN (' . implode(', ', array_map('intval', $wet)) . '))' : '') . ' AND ' . act_unmoved_sql() . ' AND ' . nation_war_free() . ' AND ' . string_flood_free_sql();
}

const MCC_ECON_WHO = 'SELECT STRAIGHT_JOIN `r`.`userid`, `u`.`level`, COALESCE(`l`.`spouse`, 0) AS `spouse`, `h`.`userid` IS NOT NULL AS `works` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `r`.`userid` WHERE ';

/** $n of a city at most who would go: [[the one, or the two who are married], the lower level of them], ... Nobody is held up by looking. */
function econ_packed(int $day, int $from, int $least, int $n, string $free): array
{
    global $db;
    $ends = $db->row('SELECT MIN(`userid`) AS `a`, MAX(`userid`) AS `b` FROM `v4_residents` WHERE `state` = 1 AND `home` = ?', [$from]);
    if ($ends === null || $ends['a'] === null) {
        return [];
    }
    $at = random_int((int)$ends['a'], (int)$ends['b']);
    $some = [];
    foreach ([$at, 0] as $start) {
        if (count($some) < 2 * $n) {
            $some += array_column($db->all(str_replace('FROM `v4_residents` AS `r`', 'FROM `v4_residents` AS `r` FORCE INDEX (`at_home`)', MCC_ECON_WHO) . "`r`.`home` = ? AND `r`.`userid` >= ? AND `u`.`level` >= ? AND {$free} ORDER BY `r`.`userid` LIMIT " . (3 * $n + 4), [$from, $start, $least]), null, 'userid');
        }
    }
    // whoever has work thinks longer about it than whoever has none
    $some = array_filter($some, fn (array $r): bool => !(int)$r['works'] || (crc32("move/{$day}/{$r['userid']}") & 0x3fffffff) % 5 === 0);
    $with = array_diff(array_filter(array_map('intval', array_column($some, 'spouse'))), array_keys($some));
    $two = $with ? array_column($db->all(MCC_ECON_WHO . "`r`.`home` = ? AND `r`.`userid` IN (" . implode(', ', $with) . ") AND {$free}", [$from]), null, 'userid') : [];
    $pairs = [];
    $count = 0;
    $taken = [];
    foreach ($some as $id => $r) {
        $them = (int)$r['spouse'];
        $other = $them > 0 ? $some[$them] ?? $two[$them] ?? null : null;
        $party = $them > 0 ? [$id, $them] : [$id];
        if (isset($taken[$id]) || ($them > 0 && $other === null) || $count + count($party) > $n) {
            continue;
        }
        $pairs[] = [$party, min((int)$r['level'], (int)($other['level'] ?? PHP_INT_MAX))];
        $taken += array_flip($party);
        $count += count($party);
    }
    return $pairs;
}

/** They go, in a transaction. $there: the cities that are better, city => room, pull, level. $pairs: econ_packed(). Returns how many went. */
function econ_go(int $day, int $from, array $there, array $pairs, string $free): int
{
    global $db;
    $ids = array_merge(...array_column($pairs, 0));
    sort($ids);
    $in = implode(', ', $ids);
    $db->all("SELECT `userid` FROM `users` WHERE `userid` IN ({$in}) AND `user_level` = 0 ORDER BY `userid` FOR UPDATE");
    $sure = array_flip(array_map('intval', array_column($db->all(MCC_ECON_WHO . "`r`.`home` = ? AND `r`.`userid` IN ({$in}) AND {$free}", [$from]), 'userid')));      // asked again now that they are held
    $stay = string_busy($ids) + string_backed($ids, true);
    $came = [];
    $went = 0;
    foreach ($pairs as [$party, $level]) {
        if (array_diff($party, array_keys($sure)) || array_intersect($party, array_keys($stay))) {
            continue;
        }
        $to = econ_where($there, $came, $level, count($party));
        if ($to === 0) {
            continue;
        }
        foreach ($party as $id) {
            if ($db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ? AND `home` = ? AND `state` = 1', [$to, $id, $from]) !== 1) {
                continue;
            }
            resident_hands_moved($id);
            $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ? AND `user_level` = 0 AND `location` = ? AND `hospital` = 0 AND `jail` = 0', [$to, $id, $from]);     // on a train already: resident_journey() sees to it later
            $came[$to] = ($came[$to] ?? 0) + 1;
            $went++;
        }
    }
    if ($went > 0) {
        resident_book('moved', 0, $went);
        ksort($came);
        $db->exec('UPDATE `v4_econ_days` SET `came` = `came` + ?, `went` = `went` + ? WHERE `city` = 0 AND `day` = ?', [$went, $went, $day]);
        $db->exec('UPDATE `v4_econ_days` SET `went` = `went` + ? WHERE `city` = ? AND `day` = ?', [$went, $from, $day]);
        foreach ($came as $to => $k) {
            $db->exec('UPDATE `v4_econ_days` SET `came` = `came` + ? WHERE `city` = ? AND `day` = ?', [$k, $to, $day]);
        }
    }
    return $went;
}

/** Where somebody of this level goes: the better a city looks, the more often. 0 for nowhere. */
function econ_where(array $there, array $came, int $level, int $n): int
{
    $there = array_filter($there, fn (array $c, int $id): bool => $c['level'] <= $level && $c['room'] - ($came[$id] ?? 0) >= $n, ARRAY_FILTER_USE_BOTH);
    if (!$there) {
        return 0;
    }
    $at = random_int(1, max(1, (int)array_sum(array_map(fn (array $c): float => ceil($c['pull'] ** 1.5), $there))));
    foreach ($there as $id => $c) {
        $at -= (int)ceil($c['pull'] ** 1.5);
        if ($at <= 0) {
            return $id;
        }
    }
    return (int)array_key_last($there);
}
