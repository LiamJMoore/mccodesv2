<?php
declare(strict_types=1);

/**
 * LMCodes: how trade stands in each city, and why. Every reason is something that happened among the residents and the Hall (BigMoney.php), with its weight, and follow.php lists
 * them: public work, quiet nights and new doors on one side; robberies, wars, closings, dear envelopes and policemen on the other. Part of yesterday's mood carries over, so
 * trade turns slowly, and it has to come back most of the way before good or bad times are over.
 *
 * What it does. To the residents' companies there: MCC_BIG_BOOST percent on a day, up or down, and the envelope with it. To robberies: a few points (big_job_odds()). To a player who is in the
 * city: a boom adds MCC_BIG_BOOM_PAY percent to a shift at a job, and a slump takes nothing. Players' own companies, prices, shops and shares are left out of it.
 */
const MCC_BIG_PULSE_EVERY = 6 * 3600;      // a city's trade is worked out this often
const MCC_BIG_PULSE_BACK = 3 * 86400;      // from what happened in this long
const MCC_BIG_POLICE = 12;                 // what the police in the doorways take off it
const MCC_BIG_TURN = [35, 15];             // good or bad times begin past the first of these, and end inside the second
const MCC_BIG_SHARE = 0.75;                // how fast one event counts for less as a city has more companies than MCC_BIG_TOWN: 1 would be by the head, 0 not at all
const MCC_BIG_BOOST = 8;
const MCC_BIG_FEED = 6;                    // companies at a time that it reaches
const MCC_BIG_USUAL = 17;                  // days of the companies' books that say what is usual, the last three of them being what it is held against
const MCC_BIG_BOOM_PAY = 3;

/** Every city's: city => ['mood', 'state', 'since', 'at', 'crack', 'why' => [[words, points], ...]]. One query, kept for the request. */
function big_pulses(bool $fresh = false): array
{
    global $db;
    static $kept = null;
    if ($kept === null || $fresh) {
        $kept = [];
        foreach ($db->all('SELECT * FROM `v4_big_pulse`') as $r) {
            $kept[(int)$r['city']] = ['mood' => (int)$r['mood'], 'state' => (string)$r['state'], 'since' => (int)$r['since'], 'at' => (int)$r['at'], 'crack' => (int)$r['crack'], 'why' => firm_unpack_st((string)$r['why'])];
        }
    }
    return $kept;
}

function big_pulse(int $city): array
{
    return big_pulses()[$city] ?? ['mood' => 0, 'state' => 'even', 'since' => 0, 'at' => 0, 'crack' => 0, 'why' => []];
}

/** Why trade is as it is: [[words, points], ...], the weightiest first. Reads only what is indexed, or a table with a few hundred rows. */
function big_reasons(int $city): array
{
    global $db;
    $now = time();
    $n = array_fill_keys(['work', 'bent', 'robbed', 'failed'], 0);
    foreach ($db->all("SELECT `kind`, COUNT(*) AS `n` FROM `v4_big_flows` WHERE `city` = ? AND `at` > ? AND `kind` IN ('work', 'bent', 'robbed', 'failed') GROUP BY `kind`", [$city, $now - MCC_BIG_PULSE_BACK]) as $r) {
        $n[$r['kind']] = (int)$r['n'];
    }
    $f = $db->row("SELECT COUNT(*) AS `n`, COALESCE(SUM(`opened` > ?), 0) AS `new`, COALESCE(SUM(`st` LIKE '%\"down\":%'), 0) AS `down` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ?", [$now - 7 * 86400, $city]);
    $c = $db->row('SELECT AVG(`rate`) AS `rate`, COALESCE(SUM(`missed` > 0), 0) AS `late` FROM `v4_big_covers` WHERE `city` = ?', [$city]);
    $rate = $c['rate'];
    // the last days that are closed, against the fortnight before them: by the companies' own books, each day measured by what is ordinary for the size of the place
    $today = firm_today();
    $sold = $usual = [0, 0];
    foreach ($db->all("SELECT `f`.`kind`, `f`.`size`, `b`.`day` >= ? AS `new`, COUNT(*) AS `days`, SUM(`b`.`sales`) AS `sales` FROM `v4_firms` AS `f` INNER JOIN `v4_firm_books` AS `b` ON `b`.`firm` = `f`.`id` AND `b`.`day` BETWEEN ? AND ? WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? GROUP BY `f`.`id`, `f`.`kind`, `f`.`size`, `b`.`day` >= ?",
        [$today - 3, $today - MCC_BIG_USUAL, $today - 1, $city, $today - 3]) as $b) {
        $sold[(int)$b['new']] += (int)$b['sales'];
        $usual[(int)$b['new']] += (int)$b['days'] * firm_gross($b);
    }
    $busy = min($sold[0], $usual[1]) > 0 ? max(-20, min(20, (int)round(($sold[1] / $usual[1] * $usual[0] / $sold[0] - 1) * 60))) : 0;
    $wars = (int)$db->value('SELECT COUNT(*) FROM `gangwars` AS `w` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `w`.`warDECLARER` INNER JOIN `v4_resident_gangs` AS `y` ON `y`.`gang` = `w`.`warDECLARED` WHERE `x`.`city` = ? OR `y`.`city` = ?', [$city, $city], 0);
    $many = fn (int $n, string $one, string $more): string => $n === 1 ? $one : sprintf($more, number_format($n));
    // one robbery is the talk of a town with eight companies, and page four in a city with a hundred
    $size = (MCC_BIG_TOWN / max(MCC_BIG_TOWN, (int)$f['n'])) ** MCC_BIG_SHARE;
    $of = fn (int $each, int|string $n, int $most): int => (int)round(min($most, $each * (int)$n * $size));
    $why = [];
    $n['work'] > 0 && $why[] = ['The Hall gave out work, and paid for it', $of(16, $n['work'], 26)];
    $n['bent'] > 0 && $why[] = ['The Hall gave out work, and paid well over the odds for it', $of(18, $n['bent'], 30)];
    $n['robbed'] > 0 ? $why[] = [$many($n['robbed'], 'There was a robbery', 'There were %s robberies'), -$of(17, $n['robbed'], 45)] : ((int)$f['n'] > 0 && $why[] = ['Nobody has been robbed for three days', 8]);
    $n['failed'] > 0 && $why[] = ['Somebody tried to rob a neighbour, and people have bought bolts', -$of(8, $n['failed'], 16)];
    abs($busy) >= 4 && $why[] = [$busy > 0 ? 'Shops have taken more than usual these three days' : 'Shops have taken less than usual these three days', $busy];
    (int)$c['late'] > 0 && $why[] = [$many((int)$c['late'], 'A company cannot pay for its windows', '%s companies cannot pay for their windows'), -$of(6, $c['late'], 18)];
    (int)$f['new'] > 0 && $why[] = [$many((int)$f['new'], 'A new company opened its doors', '%s new companies opened their doors'), $of(10, $f['new'], 20)];
    (int)$f['down'] > 0 && $why[] = [$many((int)$f['down'], 'A company is closing for good', '%s companies are closing for good'), -$of(15, $f['down'], 30)];
    $wars > 0 && $why[] = [$many($wars, 'Two gangs of residents are at war', '%s wars between gangs of residents'), -$of(15, $wars, 30)];
    $rate !== null && (float)$rate >= 7 && $why[] = ['The envelopes are heavy, and it is on the price of everything', -12];
    $rate === null && (int)$f['n'] > 0 && $why[] = ['Nobody is paying to keep their windows', 8];
    big_cracked($city) && $why[] = ['The police are in every doorway, where the customers used to be', -MCC_BIG_POLICE];
    array_push($why, ...string_reasons($city));          // a flood, a sickness, or a season somebody has arranged: Strings.php
    array_push($why, ...econ_reasons($city));            // what a day of work buys, and who has stopped doing any: EconomyPeople.php
    array_push($why, ...act_reasons($city));             // a fire, a hard winter or a good year: Acts.php
    array_push($why, ...city_projects_trade($city));     // what its Don has built with the city's money: CityProjects.php
    array_push($why, ...nation_reasons($city));          // what is between this city and the others, and between it and its Don: Nation.php
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    usort($why, fn (array $a, array $b): int => abs($b[1]) <=> abs($a[1]));
    return $why;
}

/** What a mood makes of the times that are on. */
function big_times(string $was, int $mood): string
{
    [$in, $out] = MCC_BIG_TURN;
    return match (true) {
        $mood >= $in => 'boom',
        $mood <= -$in => 'slump',
        $was === 'boom' && $mood > $out, $was === 'slump' && $mood < -$out => $was,
        default => 'even',
    };
}

/** The one city whose trade has gone longest without being looked at, if that is long enough. Whether there was one. */
function big_pulse_step(): bool
{
    global $db;
    $now = time();
    $city = 0;
    $old = $now - MCC_BIG_PULSE_EVERY;
    $c = $db->row("SELECT `f`.`city` FROM `v4_firms` AS `f` LEFT JOIN `v4_big_pulse` AS `p` ON `p`.`city` = `f`.`city` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` > 0 AND (`p`.`at` IS NULL OR `p`.`at` < ?) ORDER BY `p`.`at` LIMIT 1", [$old])
        ?? $db->row('SELECT `city` FROM `v4_big_pulse` WHERE `at` < ? ORDER BY `at` LIMIT 1', [$old]);
    if ($c === null) {
        return false;
    }
    $city = (int)$c['city'];
    big_try(fn () => big_pulse_take($city), fn (int $at) => $db->exec('UPDATE `v4_big_pulse` SET `at` = ? WHERE `city` = ?', [$at - MCC_BIG_PULSE_EVERY, $city]));
    return true;
}

/** Work out one city's trade. In a transaction. */
function big_pulse_take(int $city): void
{
    global $db;
    $now = time();
    $was = $db->row('SELECT * FROM `v4_big_pulse` WHERE `city` = ? FOR UPDATE', [$city]);
    if ($was === null) {
        $db->insert('v4_big_pulse', ['city' => $city, 'since' => $now, 'at' => $now, 'why' => '[]']);
    }
    big_pulses(true);
    $firms = $db->all("SELECT `id`, `owner` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? ORDER BY `id` LIMIT 100", [$city]);
    if (!$firms) {                                       // nobody trades there any more
        $db->exec('DELETE FROM `v4_big_pulse` WHERE `city` = ? AND `crack` < ?', [$city, $now - MCC_BIG_CRACK_REST]);
    }
    $why = $firms ? big_reasons($city) : [];
    $left = (int)round((int)($was['mood'] ?? 0) * 0.3);
    if ($left !== 0) {
        $why[] = [$left > 0 ? 'Yesterday was good, and people remember' : 'Yesterday was bad, and people remember', $left];
    }
    $mood = max(-100, min(100, array_sum(array_column($why, 1))));
    $old = (string)($was['state'] ?? 'even');
    $new = big_times($old, $mood);
    $kept = (array)firm_unpack_st((string)($was['why'] ?? ''));          // [words, points, 2 => cities did it, 3 => what acts took, 4 => prices or strikes did it]
    $asked = (big_told_police($city) ? MCC_BIG_POLICE : 0) - ($firms ? intdiv(nation_weighs($city) * 10, 7) : 0);
    if ($new !== 'boom' && big_times($old, $mood + $asked) === 'boom') {
        $new = 'boom';                                   // players are paid more in one: neither police that somebody asked for nor a quarrel between cities takes that from them
    }
    // the same for what came over a city, where a boom was on already: what an act took from trade this time, and what is remembered of what it took before
    $took = -array_sum(array_map(fn (array $w): int => min(0, (int)$w[1]), $firms ? [...act_reasons($city), ...econ_reasons($city)] : [])) + (int)round(0.3 * (int)(array_column($kept, 3)[0] ?? 0));
    if ($new !== 'boom' && $old === 'boom' && $took > 0 && $firms && big_times($old, $mood + $took + $asked) === 'boom') {
        $new = 'boom';
    }
    if ($new === 'slump' && $why && (($firms && nation_weighs($city) < 0) || ($old === 'slump' && !empty($kept[0][2])))) {
        $why[0][2] = 1;                                  // cities did it to each other, and that stays so until the bad times are over: nation_slump()
    }
    if ($new === 'slump' && $why && (($firms && min([0, ...array_column(econ_reasons($city), 1)]) < 0) || ($old === 'slump' && !empty($kept[0][4])))) {
        $why[0][4] = 1;                                  // what a wage buys, or a strike, had a part in it: econ_slump()
    }
    if ($took > 0 && $why) {
        $why[array_key_last($why)][3] = $took;           // for the next time
    }
    $db->exec('UPDATE `v4_big_pulse` SET `mood` = ?, `state` = ?, `since` = IF(? = 1, ?, `since`), `at` = ?, `why` = ? WHERE `city` = ?', [$mood, $new, (int)($new !== $old), $now, $now, firm_pack($why), $city]);
    if ($new !== $old && $new !== 'even' && $firms) {
        $name = city_name($city);
        $first = array_values(array_filter($why, fn (array $w): bool => ($w[1] > 0) === ($new === 'boom')))[0][0] ?? '';
        resident_news('trade', (int)$firms[random_int(0, count($firms) - 1)]['owner'], $new === 'boom' ? "has had to put a second lock on the till: trade is booming in {$name}" : "has let the boy go. Trade in {$name} is on its knees", $city, 3);
        big_note('city', $new, ($new === 'boom' ? "Trade is booming in {$name}. " : "Trade has gone bad in {$name}. ") . $first . '.', ['city' => $city, 'weight' => 2]);
    }
    big_pulses(true);
    big_boom_keep();
}

/** Good or bad times reach the companies of one city: once a day for each, for the day that is on, and a few of them at a time. Whether there was anything to do. */
function big_feed_step(): bool
{
    global $db;
    $city = (int)$db->value("SELECT `city` FROM `v4_big_pulse` WHERE `state` <> 'even' AND `fed` < ? ORDER BY `city` LIMIT 1", [firm_today()], 0);
    if ($city > 0) {
        big_try(fn () => big_feed($city), fn () => $db->exec('UPDATE `v4_big_pulse` SET `upto` = `upto` + 1 WHERE `city` = ?', [$city]));       // whoever is held misses it, sooner than everybody waiting for them
    }
    return $city > 0;
}

/** The next few companies of a city. In a transaction. Whether that was all of them. */
function big_feed(int $city): bool
{
    global $db;
    $p = $db->row('SELECT * FROM `v4_big_pulse` WHERE `city` = ? FOR UPDATE', [$city]);
    if ($p === null || $p['state'] === 'even' || (int)$p['fed'] >= firm_today()) {
        return true;
    }
    $next = array_map('intval', array_column($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? AND `id` > ? ORDER BY `id` LIMIT " . MCC_BIG_FEED, [$city, (int)$p['upto']]), 'id'));
    foreach ($next as $id) {
        $f = big_firm($id);
        if ($f !== null && ($p['state'] === 'boom' || !string_spares($city, $id))) {
            $f['st']['boost'][] = [$p['state'] === 'boom' ? MCC_BIG_BOOST : -MCC_BIG_BOOST, 1];
            firm_save($f);
        }
    }
    $all = count($next) < MCC_BIG_FEED;
    $db->exec('UPDATE `v4_big_pulse` SET `upto` = ?, `fed` = ? WHERE `city` = ?', [$all ? 0 : end($next), $all ? firm_today() : (int)$p['fed'], $city]);
    return $all;
}

/** The cities where a boom is on, for big_boom_bonus(): in a setting, so that it costs no page a query. It runs out by itself if nobody looks after it. */
function big_boom_keep(): void
{
    $on = [];
    foreach (big_pulses() as $city => $p) {
        if ($p['state'] === 'boom') {
            $on[$city] = $p['at'] + 2 * MCC_BIG_PULSE_EVERY;
        }
    }
    setting_put('engine_big_pulse', $on ? (string)json_encode($on) : '');
}

function big_boom_bonus(int $userid, string $kind): int
{
    global $set;
    $on = (string)($set['engine_big_pulse'] ?? '');
    if ($kind !== 'job_pay' || $on === '' || big_shut()) {
        return 0;
    }
    return (int)(json_decode($on, true)[hall_whereabouts($userid)] ?? 0) > time() ? MCC_BIG_BOOM_PAY : 0;
}
bonus_provide('big_boom_bonus', 'Good trade in the city', 'follow.php');
