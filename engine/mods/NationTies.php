<?php
declare(strict_types=1);

/**
 * LMCodes: what the Dons do about each other (Nation.php). The words are in engine/nation/deals.php.
 *
 * WHAT THERE CAN BE BETWEEN TWO CITIES (v4_nation_deals), one of each to a pair, and `a` is the one who asked for it, does it, or owes:
 *   trade    a trade deal. Good for trade in both, for a week or so. Whoever tears it up before pays something for it, and is remembered
 *   pact     they will not go to war with each other, and take in each other's people when there is a flood. Two weeks
 *   toll     people from b pay at the gate of a: a little against trade in b, and a little a day from b's fund to a's
 *   embargo  a does not trade with b. Bad for trade in both, and worse in b
 *   shut     a has shut its border to people from b. Each side has a border of its own, so there can be two
 *   debt     a has borrowed from b's fund, for a week, at so much on top. It is paid back, paid back late, or never, and the last of those is remembered for weeks by everybody who has money to lend
 *   cold     a cold war: they have been on the worst of terms for two days. It has small events of its own, and gets tired in the end
 * An insult, a good word, a present and an apology are over as soon as they are done: they are written down here too, because the other side remembers them when it is their turn.
 *
 * WHO DECIDES. Eight times a day somebody looks up from the desk: one pair of cities, those with something between them sooner than others (nation_look_pair()), and one Don of the two. What they do is the best of what
 * there is, if anything is worth doing: a sum of reasons for each (nation_deal_score()), as with an order of Old Man Harrow's. An offer is answered hours later by the other Don, by a sum of their own. A city without a
 * Don, or with one of the city's characters in the office, does nothing: its clerks pay what is due, and everything runs out.
 *
 * PLAYERS. A city whose Don is a player gets offers, one a day at most, and good words. Saying no, or nothing, is written down nowhere that counts. No toll, embargo, shut border, cold war or insult is ever pointed at it, nor is a
 * debt to it ever refused; and what was there when a player came to the office is over at once (nation_deal_stands()), even before anybody has tidied it away. It never pays: its fund is not touched, and no money goes there
 * either but what is owed. What such a Don may do by themselves is in the says at the end, once a day each, free. A border that is shut is shut to residents. Players walk through everything.
 *
 * MONEY goes from fund to fund (nation_pays()). A toll is a hundredth of what a city could spend, a day, and there are two against a city at most; a present half of that; a loan a twenty-fifth of what the lender could spend, one
 * at a time. What was borrowed is not the city's own, and goes back whole.
 *
 * Everything ends by itself: `ends` is the last of it, and it stops counting on that second whether or not anybody has tidied. A game that stood still for a week finds one thing to look at, not fifty.
 * Locks: v4_nation_deals first, then v4_hall_fund by city and the rest as in Nation.php.
 */
const MCC_NATION_DEAL_LOOK = 3 * 3600;                          // from one look at a pair to the next
const MCC_NATION_DEAL_DAYS = ['trade' => 8, 'pact' => 14, 'toll' => 5, 'embargo' => 5, 'shut' => 4, 'debt' => 7, 'cold' => 10];
const MCC_NATION_DEAL_CALLED = ['trade' => 'Trade deal', 'pact' => 'Pact', 'toll' => 'Toll', 'embargo' => 'Embargo', 'shut' => 'Shut border', 'debt' => 'Debt', 'cold' => 'Cold war', 'insult' => 'Insult', 'kind' => 'Good word', 'gift' => 'Present', 'sorry' => 'Apology'];
const MCC_NATION_DEAL_KINDS = ['trade', 'pact', 'toll', 'embargo', 'shut', 'debt'];
const MCC_NATION_DEAL_FOUL = ['toll', 'embargo', 'shut'];       // what one does to another
const MCC_NATION_DEAL_MOST = ['trade' => 3, 'pact' => 2, 'toll' => 2, 'embargo' => 2, 'shut' => 3];       // of each kind that one city can be in, or have against it
const MCC_NATION_DEAL_ANSWER = [2 * 3600, 6 * 3600, 30 * 3600]; // seconds until a Don who is a resident answers: so many, up to so many more, and after so many it has lapsed
const MCC_NATION_DEAL_WAIT = 2 * 86400;                         // and how long an offer waits for a player
const MCC_NATION_DEAL_TOLL = [100, 100, 10000];                 // one part in so many of what the city could spend a day, the least and the most
const MCC_NATION_DEAL_GIFT = [200, 500, 10000];
const MCC_NATION_DEAL_LOAN = [25, 10000, 250000];
const MCC_NATION_DEAL_INTEREST = [5, 2];                        // in the hundred on top, and for being late
const MCC_NATION_DEAL_POOR = 150000;                            // a fund under this thinks about borrowing
const MCC_NATION_DEAL_LATE = 4;                                 // days after the day before it is given up
const MCC_NATION_DEAL_REMEMBER = 28;                            // days that a debt never paid is remembered
const MCC_NATION_DEAL_COLD = [2 * 86400, 5 * 86400, 20 * 3600]; // on the worst of terms for so long before it has a name, rest between two of them, and between two events in it
const MCC_NATION_DEAL_NUDGE = 25;                               // what a word in the ear is worth
const MCC_NATION_DEAL_KEEP = 60 * 86400;                        // how long what is over is kept
/** What it does to trade: [in a, in b]. A trade deal has points of its own, by how the two were doing on the day it was signed. */
const MCC_NATION_DEAL_TRADE = ['toll' => [0, -3], 'embargo' => [-6, -9]];
/** What it does between the two while it is on. */
const MCC_NATION_DEAL_LIVE = ['trade' => 10, 'pact' => 16, 'toll' => -7, 'embargo' => -14, 'shut' => -9, 'debt' => -2, 'cold' => -5];
/** What is remembered of it afterwards: [points, days]. */
const MCC_NATION_DEAL_MARKS = ['trade' => [6, 6], 'pact' => [8, 8], 'trade_tear' => [-15, 10], 'pact_tear' => [-24, 14], 'no' => [-3, 4], 'paid' => [8, 10], 'late' => [-5, 6], 'default' => [-26, MCC_NATION_DEAL_REMEMBER], 'forgive' => [14, 12], 'call' => [-5, 5], 'toll' => [-9, 8], 'embargo' => [-16, 10], 'shut' => [-11, 9],
    'lift' => [7, 6], 'insult' => [-11, 6], 'kind' => [6, 5], 'gift' => [10, 7], 'sorry' => [9, 7], 'smooth' => [12, 6], 'poison' => [-12, 6], 'cold' => [-4, 4], 'swap' => [5, 5], 'thaw' => [10, 8], 'gate_open' => [14, 14], 'gate_toll' => [-5, 8], 'gate_shut' => [-8, 12], 'gate_guard' => [-15, 14], 'gate_pact' => [-20, 14]];
/** What a Don may do about another city: [what it is like to do it, points for that, how much of how the two get on counts, what each step between their parties counts]. */
const MCC_NATION_DEAL_DOES = [
    'trade' => ['A trade deal is a good deal of paper', -9, 0.45, 4],
    'pact' => ['A promise like that is hard to get out of', -24, 0.6, 5],
    'loan' => ['Nobody likes to ask for money', -14, 0.3, 3],
    'gift' => ['A present has to be paid for', -15, 0.35, 3],
    'kind' => ['A good word costs a stamp', -8, 0.25, 2],
    'sorry' => ['It sticks in the throat', -14, 0.1, 2],
    'insult' => ['An insult is cheap, and it is kept', -14, -0.3, -3],
    'toll' => ['Somebody has to sit at the gate with a tin', -14, -0.4, -3],
    'embargo' => ['It costs the shops at home as well', -22, -0.65, -4],
    'shut' => ['A rope across the road is ugly', -17, -0.5, -3],
    'lift' => ['It looks like giving in', -8, 0.4, 3],
    'tear' => ['It is their own name on the paper', -26, -0.55, -5],
    'call' => ['It is not done, to ask before the day', -18, -0.3, -2],
    'lend' => ['It is the city\'s money, and it would be somewhere else', -12, 0.35, 3],
];
const MCC_NATION_DEAL_TEMPERS = [
    'kind' => ['The Don means well', ['trade' => 4, 'pact' => 10, 'gift' => 10, 'kind' => 10, 'sorry' => 12, 'insult' => -18, 'toll' => -10, 'embargo' => -14, 'shut' => -16, 'lift' => 12, 'tear' => -12, 'call' => -12, 'lend' => 12]],
    'sly' => ['The Don sees something in it', ['trade' => 6, 'pact' => -4, 'loan' => 8, 'gift' => -6, 'kind' => 4, 'insult' => -6, 'toll' => 12, 'embargo' => -2, 'tear' => 6, 'call' => 4, 'lend' => 6]],
    'hot' => ['The Don has a temper', ['trade' => -3, 'pact' => -8, 'kind' => -8, 'sorry' => -14, 'insult' => 14, 'toll' => 4, 'embargo' => 10, 'shut' => 8, 'lift' => -8, 'tear' => 10, 'call' => 8]],
    'cold' => ['The Don does not do things out of friendship', ['trade' => 4, 'pact' => -4, 'gift' => -10, 'kind' => -8, 'sorry' => -8, 'insult' => -4, 'toll' => 6, 'embargo' => 5, 'shut' => 5, 'lend' => -5, 'call' => 5]],
    'proud' => ['The Don has a name to keep up', ['trade' => -2, 'pact' => 4, 'loan' => -14, 'gift' => 6, 'sorry' => -16, 'insult' => 8, 'toll' => -4, 'embargo' => 6, 'lift' => -8, 'tear' => -6]],
    'nervy' => ['The Don sleeps badly', ['trade' => -2, 'pact' => 14, 'kind' => 4, 'sorry' => 6, 'insult' => -8, 'embargo' => -6, 'shut' => 14, 'lift' => -4, 'lend' => -8, 'call' => 6]],
];

/* ---- what there is ---- */

/** Everything that is offered or in force, cold wars too, as whole numbers and words, whether it still counts or not. One query, kept for the request. */
function nation_deal_all(): array
{
    global $db;
    return nation_kept('deals', fn (): array => array_column(array_map(nation_deal_row(...), $db->all("SELECT * FROM `v4_nation_deals` WHERE `slot` IS NOT NULL ORDER BY `id`")), null, 'id'));
}

function nation_deal_row(array $r): array
{
    foreach ($r as $k => $v) {
        $r[$k] = in_array($k, ['slot', 'kind', 'state', 'how', 'said', 'why'], true) ? (string)$v : (int)$v;
    }
    return $r;
}

/** Whether there is still anybody to keep it: nothing is pointed at a city whose Don is a player, and nothing goes on in the name of one but what they signed themselves. No query. */
function nation_deal_stands(array $d): bool
{
    $s = hall_state();
    if (!isset($s[$d['a']], $s[$d['b']])) {
        return false;
    }
    [$pa, $pb] = [nation_player($d['a']), nation_player($d['b'])];
    if ($d['state'] === 'offer') {
        return $s[$d['a']]['don'] === $d['don_a'] && ($d['waits'] > 0 ? $pb && $s[$d['b']]['don'] === $d['waits'] : !$pb && $s[$d['b']]['don'] > 0);
    }
    return match ($d['kind']) { 'toll', 'embargo', 'cold' => !$pa && !$pb, 'shut' => !$pb && (!$pa || $s[$d['a']]['don'] === $d['don_a']), 'debt' => !$pa, default => true };
}

/** Everything in force: id => row. One query, kept. For other files too. */
function nation_deals(): array
{
    return nation_kept('deals_on', fn (): array => array_filter(nation_deal_all(), fn (array $d): bool => $d['state'] === 'on' && $d['kind'] !== 'cold' && ($d['kind'] === 'debt' || $d['ends'] > time()) && nation_deal_stands($d)));
}

/** Something has been written: they are read again when next asked for. */
function nation_deal_forget(): void
{
    unset($GLOBALS['mcc_nation_kept']['deals'], $GLOBALS['mcc_nation_kept']['deals_on']);
}

/** The deal of that kind in force between two cities, or any if ''. Of two shut borders the one $a has shut comes first. */
function nation_deal(int $a, int $b, string $kind = ''): ?array
{
    $other = null;
    foreach (nation_deals() as $d) {
        if ($kind === '' || $d['kind'] === $kind) {
            if ($d['a'] === $a && $d['b'] === $b) {
                return $d;
            }
            $d['a'] === $b && $d['b'] === $a && $other ??= $d;
        }
    }
    return $other;
}

/** The cold war between two cities, or null. */
function nation_cold(int $a, int $b): ?array
{
    [$a, $b] = nation_pair($a, $b);
    foreach (nation_deal_all() as $d) {
        if ($d['kind'] === 'cold' && $d['a'] === $a && $d['b'] === $b && nation_deal_stands($d)) {
            return $d;
        }
    }
    return null;
}

/** Whether these two are at war with each other (NationWar.php). */
function nation_ties_war(int $a, int $b): bool
{
    $w = function_exists('nation_war') ? nation_war() : null;
    return $w !== null && nation_pair((int)$w['a'], (int)$w['b']) === nation_pair($a, $b);
}

/** open, toll or shut, for a resident of $from who wants to go to $to. Never asked about a player: they walk through everything. No query once the deals are read. */
function nation_border(int $from, int $to): string
{
    if ($from === $to || $from < 1 || $to < 1) {
        return 'open';
    }
    if (nation_ties_war($from, $to)) {
        return 'shut';
    }
    $is = 'open';
    foreach (nation_deals() as $d) {
        if ($d['a'] === $to && $d['b'] === $from) {
            $is = $d['kind'] === 'shut' ? 'shut' : ($d['kind'] === 'toll' && $is === 'open' ? 'toll' : $is);
        }
    }
    return $is === 'toll' && function_exists('nation_law_in') && nation_law_in('open', $from) && nation_law_in('open', $to) ? 'open' : $is;       // the Open Borders Act
}

/** How much less a resident of $from wants to live in $to for it: nothing, a little, or a lot. Of a scale where home counts 14 (ResidentRise.php) and an open gate 24 (StringsFlood.php). */
function nation_border_weighs(int $from, int $to): int
{
    return ['open' => 0, 'toll' => 7, 'shut' => 30][nation_border($from, $to)];
}

/** What is between a city and the one under water, for string_gate_score(): [[words, points], ...]. No query once the deals are read. */
function nation_gate_reasons(int $city, int $from): array
{
    if (nation_player($city)) {
        return [];
    }
    $why = [];
    nation_deal($city, $from, 'pact') !== null && $why[] = ['There is a pact, and this is what it was for', 25];
    $shut = nation_deal($city, $from, 'shut');
    $shut !== null && $shut['a'] === $city && $why[] = ['The border is shut to them as it is', -20];
    $n = max(-15, min(15, intdiv(nation_tie($city, $from)['score'], 4)));
    abs($n) >= 4 && $why[] = [$n > 0 ? 'The two cities get on' : 'The two cities do not get on', $n];
    return $why;
}

/* ---- making and ending ---- */

/** One of each kind to a pair. A border is shut from one side. */
function nation_deal_slot(string $kind, int $a, int $b): string
{
    [$x, $y] = $kind === 'shut' ? [$a, $b] : nation_pair($a, $b);
    return "{$kind}/{$x}/{$y}";
}

/** A row, offered or in force. Its number, or 0 when there is one already. What was only offered makes way for what is done. In the caller's transaction. */
function nation_deal_put(array $d): int
{
    global $db;
    $slot = nation_deal_slot($d['kind'], $d['a'], $d['b']);
    $there = $db->row('SELECT `id`, `state` FROM `v4_nation_deals` WHERE `slot` = ? FOR UPDATE', [$slot]);
    if ($there !== null) {
        if ($there['state'] !== 'offer' || $d['state'] === 'offer') {
            return 0;
        }
        $db->exec("UPDATE `v4_nation_deals` SET `slot` = NULL, `state` = 'over', `how` = 'lapsed', `ended` = ? WHERE `id` = ?", [$d['at'], (int)$there['id']]);
    }
    $s = hall_state();
    $id = $db->insert('v4_nation_deals', $d + ['slot' => $slot, 'don_a' => $s[$d['a']]['don'] ?? 0, 'don_b' => $s[$d['b']]['don'] ?? 0]);
    nation_deal_forget();
    return $id;
}

/**
 * Something between two cities is in force from now on, for so many days, and $line is said about it. 'debt': only the paper; whoever makes one sees to the money (nation_pays()) and gives here what is owed.
 * Its number, or 0: when there is one, or when one of the two has a player for a Don, for whom nobody signs. In the caller's transaction, while the residents stand still. For other files too.
 */
function nation_deal_make(string $kind, int $a, int $b, int $money, float $days, string $line, int $now): int
{
    return !in_array($kind, MCC_NATION_DEAL_KINDS, true) || $a === $b || !isset(hall_state()[$a], hall_state()[$b]) || nation_player($a) || nation_player($b) ? 0 : nation_deal_begin($kind, $a, $b, $money, $days, $line, $now);
}

/** The same without asking who has the office: for a player's own hand and for an answer. $more: other columns. */
function nation_deal_begin(string $kind, int $a, int $b, int $money, float $days, string $line, int $now, array $more = []): int
{
    $ends = $now + max(3600, (int)round($days * 86400));
    $id = nation_deal_put($more + ['kind' => $kind, 'a' => $a, 'b' => $b, 'state' => 'on', 'money' => max(0, $money), 'points' => $kind === 'trade' ? nation_deal_worth($a, $b) : 0, 'days' => (int)ceil($days), 'at' => $now, 'began' => $now, 'next' => $kind === 'toll' ? $now + 86400 : $ends, 'ends' => $ends, 'said' => substr($line, 0, 255)]);
    if ($id > 0) {
        nation_deal_after($kind, $a, $b, $now);
        if ($line !== '') {
            nation_log($kind, $line, $a, $b, nation_ties_weight(['pact' => 3, 'embargo' => 3, 'trade' => 2, 'shut' => 2, 'toll' => 2, 'debt' => 1][$kind] ?? 1), $kind === 'debt' ? $money : 0);
        }
        // nobody trades with, or stands by, somebody they do not trade with
        foreach ($kind === 'embargo' ? ['trade', 'pact'] : ($kind === 'trade' ? ['toll', 'embargo'] : []) as $k) {
            $d = nation_deal($a, $b, $k);
            $d !== null && !nation_player($a) && !nation_player($b) && nation_deal_end($d['id'], $kind, '', $now);
        }
    }
    return $id;
}

/** Trade is asked again how it is, the sum of the two is done again when the hour comes, and people have an opinion. */
function nation_deal_after(string $kind, int $a, int $b, int $now): void
{
    in_array($kind, ['trade', 'toll', 'embargo'], true) && string_pulse_again($a, $b);
    foreach (['trade' => [-8, -8], 'pact' => [-8, -8], 'embargo' => [20, 25], 'shut' => [5, 0], 'toll' => [0, 8]][$kind] ?? [] as $i => $by) {
        $by !== 0 && !nation_player([$a, $b][$i]) && nation_anger([$a, $b][$i], $by);
    }
    nation_wake('count', $now + 60);
}

/** It is over: 'over' its time was up, 'tear', 'lift', 'paid', 'default', 'office', 'war' or a word of the caller's. $line is said about it, unless ''. Twice does nothing. In the caller's transaction. For other files too. */
function nation_deal_end(int $id, string $how, string $line, ?int $now = null): void
{
    global $db;
    $d = $db->row('SELECT * FROM `v4_nation_deals` WHERE `id` = ? AND `slot` IS NOT NULL FOR UPDATE', [$id]);
    if ($d === null) {
        return;
    }
    $now ??= time();
    $db->exec("UPDATE `v4_nation_deals` SET `slot` = NULL, `state` = 'over', `how` = ?, `ended` = ?, `said` = IF(? = '', `said`, ?) WHERE `id` = ?", [substr($how, 0, 12), max($now, (int)$d['at']), $line, substr($line, 0, 255), $id]);
    nation_deal_forget();
    if ($d['state'] === 'on') {
        in_array($d['kind'], ['trade', 'toll', 'embargo'], true) && string_pulse_again((int)$d['a'], (int)$d['b']);
        nation_wake('count', $now + 60);
    }
    $line !== '' && nation_log((string)$d['kind'], $line, (int)$d['a'], (int)$d['b'], nation_ties_weight($how === 'tear' && $d['kind'] === 'pact' ? 3 : ($how === 'over' ? 1 : 2)));
}

/** What a trade deal is worth in points of trade: more when both are doing well on the day, and more the first than the third. */
function nation_deal_worth(int $a, int $b): int
{
    $of = fn (int $c): int => ['boom' => 1, 'even' => 0][big_pulse($c)['state']] ?? -1;
    return 6 + $of($a) + $of($b);
}

/** No more than two 3s a day out of here: the rest are 2s. */
function nation_ties_weight(int $weight): int
{
    global $db;
    return $weight < 3 || (int)$db->value("SELECT COUNT(*) FROM `v4_nation_log` WHERE `at` > ? AND `weight` = 3 AND `kind` IN ('trade', 'pact', 'toll', 'embargo', 'shut', 'debt', 'cold')", [time() - 86400], 0) < 2 ? $weight : 2;
}

/** Who speaks for a city, with the comma that a title wants. */
function nation_who(int $city): string
{
    $d = nation_don($city);
    return $d !== null ? "{$d['name']}, Don of " . city_name($city) . ',' : (nation_player($city) ? 'City Hall in ' : 'A clerk in ') . city_name($city);
}

/** A line about two of them, with the names in. */
function nation_deal_line(string $key, int $a, int $b, string $seed, int $n = 0): string
{
    return nation_line($key, $seed, ['a' => city_name($a), 'b' => city_name($b), 'who' => nation_who($a), 'n' => '$' . number_format($n)]);
}

/** What will be remembered of it. */
function nation_deal_mark(string $what, int $a, int $b, int $staff = 0, float $times = 1.0): void
{
    [$points, $days] = MCC_NATION_DEAL_MARKS[$what];
    nation_mark($a, $b, substr($what, 0, 12), (int)round($points * $times), nation_deal_line("mark_{$what}", $a, $b, ''), $days, $staff);
}

/* ---- the reasons ---- */

/** All that a Don looks at before doing something about $b: one city's side of it. Five small queries at most, by index or in small tables. */
function nation_deal_facts(int $a, int $b, int $now): array
{
    global $db;
    $past = array_map(nation_deal_row(...), $db->all('SELECT * FROM `v4_nation_deals` WHERE `at` > ? AND ((`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?)) ORDER BY `id` DESC LIMIT 30', [$now - 14 * 86400, $a, $b, $b, $a]));
    $bad = [];
    foreach ($db->all("SELECT `a`, COUNT(*) AS `n` FROM `v4_nation_deals` WHERE `state` = 'over' AND `ended` > ? AND `kind` = 'debt' AND `how` = 'default' GROUP BY `a`", [$now - MCC_NATION_DEAL_REMEMBER * 86400]) as $r) {
        $bad[(int)$r['a']] = (int)$r['n'];
    }
    $flood = null;
    foreach (strings_on() as $x) {
        $flood = $x['kind'] === 'flood' && $x['phase'] !== 'home' && in_array($x['city'], [$a, $b], true) ? $x : $flood;
    }
    return ['now' => $now, 'don' => nation_don($a), 'past' => $past, 'bad' => $bad, 'flood' => $flood === null ? 0 : $flood['city'], 'gate' => $flood === null || $flood['city'] !== $a ? '' : (string)(string_gates($flood['id'])[$b]['answer'] ?? ''), 'pulse' => [big_pulse($a)['state'], big_pulse($b)['state']]];
}

/** What $by has done to the other in so many days, and when last: kind => time. An offer that was turned down is 'no', a paper torn up 'tear', and what somebody took back does not count. */
function nation_deal_did(array $past, int $by, int $since): array
{
    $did = [];
    foreach ($past as $p) {
        if ($p['at'] > $since && $p['a'] === $by && $p['state'] !== 'offer' && !in_array($p['how'], ['lapsed', 'no', 'lift'], true)) {
            $did[$p['kind']] = max($did[$p['kind']] ?? 0, $p['at']);
        }
        if ($p['ended'] > $since && $p['how'] === 'no' && $p['b'] === $by) {
            $did['no'] = max($did['no'] ?? 0, $p['ended']);
        }
        if ($p['ended'] > $since && $p['how'] === 'tear' && $p['money'] === $by) {                    // who tore it is kept there: a trade deal and a pact have no sum
            $did['tear'] = max($did['tear'] ?? 0, $p['ended']);
        }
    }
    return $did;
}

/**
 * What speaks for doing it and what against, in the head of the Don of $a, who is a resident: [points, [[words, points], ...]]. Nought or more, and it is worth doing. $f: nation_deal_facts(). No query of its own.
 * $kind: a key of MCC_NATION_DEAL_DOES. $asked: the other side has asked for it, and this is the answer. $seed: the same question gets the same mood.
 */
function nation_deal_score(string $kind, int $a, int $b, array $f, string $seed, bool $asked = false, bool $nudge = false): array
{
    [$line, $base, $of, $step] = MCC_NATION_DEAL_DOES[$kind];
    $don = $f['don'];
    $tie = nation_tie($a, $b);
    $foul = $of < 0;
    $good = in_array($kind, ['trade', 'pact', 'gift', 'kind', 'sorry', 'lift', 'lend'], true);
    $sad = fn (string $s): bool => !in_array($s, ['boom', 'even'], true);
    [$here, $there] = $f['pulse'];
    [$mine, $theirs] = [nation_purse($a), nation_purse($b)];
    $why = [[$line, $base]];
    $t = (int)round($tie['score'] * $of);
    $why[] = [['foe' => 'The two cities cannot stand each other', 'sour' => 'The two cities have gone sour on each other', 'even' => 'The two cities nod to each other, and that is all', 'warm' => 'The two cities get on', 'ally' => 'The two cities are as thick as thieves'][$tie['mood']], $t];
    $why[] = [MCC_NATION_DEAL_TEMPERS[$don['temper']][0] ?? '', MCC_NATION_DEAL_TEMPERS[$don['temper']][1][$kind] ?? 0];
    $them = hall_state()[$b];
    $between = $them['don'] > 0 && $don['party'] !== '' && (string)$them['term']['party'] !== '' ? hall_between($don['party'], (string)$them['term']['party']) : 0;
    $don['party'] === (string)$them['term']['party'] && $don['party'] !== '' && $them['don'] > 0 && $between = 2;
    $why[] = [$between > 0 ? 'Their parties sit well together' : 'Their parties would sooner sit on the pavement', $between * $step];
    $asked && in_array($kind, ['trade', 'pact'], true) && $why[] = ['It was the others who asked', 7];
    // what the other side did last
    $did = nation_deal_did($f['past'], $b, $f['now'] - 6 * 86400);
    $sore = array_intersect_key($did, ['insult' => 1, 'toll' => 1, 'embargo' => 1, 'shut' => 1, 'tear' => 1]);
    $soft = array_intersect_key($did, ['gift' => 1, 'kind' => 1, 'sorry' => 1]);
    $own = nation_deal_did($f['past'], $a, $f['now'] - 6 * 86400);
    if ($sore && $good !== $foul) {
        $worst = array_key_first(array_intersect_key(['tear' => 1, 'embargo' => 1, 'shut' => 1, 'toll' => 1, 'insult' => 1], $sore));
        $n = ['tear' => 18, 'embargo' => 18, 'shut' => 14, 'toll' => 12, 'insult' => 10][$worst];
        $said = ['tear' => 'They tore up a paper that they had signed', 'embargo' => 'They stopped buying from here', 'shut' => 'They shut their border', 'toll' => 'They take money at the gate', 'insult' => 'They said something, and it was heard'][$worst];
        $made_up = $soft && max($soft) > max($sore);
        $why[] = $made_up ? ['They did something, and have made up for it since', $foul ? 2 : -2] : [$said, $foul ? $n : -$n];
    }
    if ($soft && !($sore && max($sore) > max($soft)) && $good !== $foul) {
        $why[] = [isset($soft['sorry']) ? 'They have said sorry' : (isset($soft['gift']) ? 'They sent something, and it was nice' : 'They had a good word to say'), ($foul ? -1 : 1) * (isset($soft['kind']) && count($soft) === 1 ? 4 : 8)];
    }
    isset($did['no']) && in_array($kind, ['trade', 'pact', 'loan'], true) && !$asked && $why[] = ['They said no the last time', -16];
    $again = $own[['loan' => 'debt'][$kind] ?? $kind] ?? 0;
    $again > 0 && !$asked && $why[] = ['It was done only the other day', $again > $f['now'] - 2 * 86400 ? -24 : -12];
    // what it is good for
    switch ($kind) {
        case 'trade':
            $sad($here) && $why[] = ['Trade at home could do with it', 9];
            $there === 'boom' && $why[] = ['Trade there is good, and some of it would come this way', 7];
            $sad($there) && $why[] = ['Trade there is bad, and that is catching', -6];
            break;
        case 'pact':
            nation_deal_foes($a) > 0 && $why[] = ['There are others who mean this city no good', 10];
            break;
        case 'toll':
            $mine < 50000 && $why[] = ['The fund could do with it', 9];
            $theirs > 4 * max(50000, $mine) && $why[] = ['They have it, and would not miss it', 6];
            break;
        case 'embargo':
            $sad($here) && $why[] = ['Trade at home is bad enough as it is', -12];
            $here === 'boom' && $why[] = ['Trade at home can stand it', 6];
            break;
        case 'loan':
            $fund = hall_state()[$a]['fund'];
            $why[] = [$fund < MCC_NATION_DEAL_POOR / 3 ? 'The fund is a drawer with a button in it' : 'The fund has been fuller', $fund < MCC_NATION_DEAL_POOR / 3 ? 22 : 10];
            break;
        case 'lend':
            ($f['bad'][$b] ?? 0) > 0 && $why[] = ['They never paid back the last one, and everybody knows it', -40];
            $mine > 2000000 && $why[] = ['The money is only lying there', 8];
            break;
        case 'gift':
            $mine > 1000000 && $why[] = ['The fund would not notice', 5];
            $mine < 100000 && $why[] = ['There is not much to give', -8];
            break;
        case 'sorry':
            $mean = array_intersect_key($own, ['insult' => 1, 'toll' => 1, 'embargo' => 1, 'shut' => 1, 'tear' => 1]);
            $mean && $why[] = ['It was not well done, and they know it', isset($mean['tear']) || isset($mean['embargo']) ? 18 : 12];
            break;
        case 'lift':
            $sad($here) && $why[] = ['Trade at home could do without it', 8];
            break;
        case 'call':
            $mine < 100000 && $why[] = ['The money is wanted at home', 16];
            break;
    }
    // the water
    if ($f['flood'] === $b && ($foul || in_array($kind, ['gift', 'kind', 'lift', 'lend'], true))) {
        $why[] = $foul ? ['They are under water, and it would look bad', -14] : ['They are under water, and something ought to be done', 12];
    }
    if ($f['gate'] !== '' && $good !== $foul) {
        [$words, $n] = ['open' => ['They opened their gates when the water came', 14], 'quota' => ['They let some in when the water came', 6], 'toll' => ['They charged at the gate when the water came', -6], 'shut' => ['They shut their gates when the water came', -10], 'guard' => ['They put guards on the wall when the water came', -16]][$f['gate']] ?? ['', 0];
        $why[] = [$words, $foul ? -$n : $n];
    }
    // at home
    $anger = nation_cities()[$a]['anger'] ?? MCC_NATION_ANGER;
    $anger >= 350 && in_array($kind, ['insult', 'toll', 'embargo', 'shut'], true) && $why[] = ['It takes people\'s minds off things at home', min(12, intdiv($anger - 200, 40))];
    nation_cold($a, $b) !== null && $good !== $foul && $why[] = ['There is a cold war on', $foul ? 4 : -6];
    $why[] = ['How they slept', crc32("slept/{$seed}/{$kind}/{$a}") % 17 - 8];
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0 && $w[0] !== ''));
    usort($why, fn (array $x, array $y): int => abs($y[1]) <=> abs($x[1]));
    $nudge && array_unshift($why, ['Somebody had a word with the Don', MCC_NATION_DEAL_NUDGE, 1]);             // the third says that it is not for the public
    return [array_sum(array_column($why, 1)), $why];
}

/** How many other cities are on the worst of terms with this one. No query once the ties are read. */
function nation_deal_foes(int $city): int
{
    return count(array_filter(nation_ties(), fn (array $t): bool => ($t['a'] === $city || $t['b'] === $city) && $t['mood'] === 'foe'));
}

/** The reasons as they are kept, the weightiest first and no more than ten. */
function nation_deal_pack(array $why): string
{
    return string_pack(array_slice($why, 0, 10));
}

/** And as they are shown: what is not for the public only to staff. */
function nation_deal_why(array $d, bool $staff): array
{
    $why = array_values(array_filter(firm_unpack_st($d['why']), fn (array $w): bool => $staff || empty($w[2])));
    if (!$staff && in_array($d['kind'], ['insult', 'kind', 'gift', 'sorry'], true)) {
        return [];                                       // sometimes there are none, and that would say something
    }
    // nobody does what comes to less than nothing: where the rest of it is not for the public, what spoke against it is left out as far as it has to be. Never of a no
    while (!$staff && $d['how'] !== 'no' && $why && array_sum(array_column($why, 1)) < 0) {
        $least = array_search(min(array_column($why, 1)), array_column($why, 1), true);
        array_splice($why, $least, 1);
    }
    return array_values(array_map(fn (array $w): array => [(string)$w[0], (int)$w[1]], $why));
}

/* ---- what cannot be ---- */

/** Why there cannot be this between two cities, or null, whoever asks. $kind: a key of MCC_NATION_DEAL_DOES. $f: nation_deal_all(), or read here. No query once that and the ties are read. */
function nation_deal_no(string $kind, int $a, int $b): ?string
{
    [$pa, $pb] = [nation_player($a), nation_player($b)];
    $s = hall_state();
    if ($pa) {
        return city_name($a) . ' has a player for a Don. Nobody signs for them, and nobody speaks for them.';
    }
    if ($pb && !in_array($kind, ['trade', 'pact', 'kind', 'gift'], true)) {
        return city_name($b) . ' has a player for a Don. It can be made an offer, and sent a kind word. That is all.';
    }
    if ($s[$a]['don'] === 0) {
        return 'Nobody in ' . city_name($a) . ' can do that. The office is minded by somebody who only minds it.';
    }
    if (in_array($kind, ['trade', 'pact', 'loan'], true) && $s[$b]['don'] === 0) {
        return 'Nobody in ' . city_name($b) . ' can sign. The office is minded by somebody who only minds it.';
    }
    if (nation_ties_war($a, $b)) {
        return 'They are at war with each other. That comes first.';
    }
    $row = ['loan' => 'debt'][$kind] ?? $kind;
    $slot = in_array($row, MCC_NATION_DEAL_KINDS, true) ? nation_deal_slot($row, $a, $b) : '';
    $n = ['a' => 0, 'b' => 0];
    foreach (nation_deal_all() as $d) {
        if ($slot !== '' && $d['slot'] === $slot && nation_deal_stands($d)) {
            return $d['state'] === 'offer' ? 'There is an offer out already, and no answer to it yet.' : 'They have that already.';
        }
        if ($d['kind'] === $row) {
            foreach (['a' => $a, 'b' => $b] as $k => $c) {
                $n[$k] += in_array($row, ['trade', 'pact', 'debt'], true) ? (int)($d['a'] === $c || $d['b'] === $c) : (int)($d[$k] === $c);
            }
        }
    }
    $most = $row === 'debt' ? 1 : (MCC_NATION_DEAL_MOST[$row] ?? 99);
    if (max($n) >= $most) {
        return city_name($n['a'] >= $most ? $a : $b) . ' has as much of that as it can carry.';
    }
    if ($kind === 'trade' && nation_deal($a, $b, 'embargo') !== null) {
        return 'There is an embargo between them. That would have to go first.';
    }
    if ($kind === 'pact' && nation_tie($a, $b)['score'] < 0) {
        return 'They do not get on well enough for that. Nobody promises peace to somebody they would like to hit.';
    }
    if ($kind === 'loan') {
        if ($s[$a]['fund'] >= MCC_NATION_DEAL_POOR) {
            return city_name($a) . ' has money of its own.';
        }
        return nation_deal_sum($b) < 1 ? city_name($b) . ' has nothing to lend.' : null;
    }
    if (in_array($kind, MCC_NATION_DEAL_FOUL, true) && nation_deal($a, $b, 'pact') !== null && $kind !== 'toll') {
        return 'There is a pact between them. That would have to go first.';
    }
    return $kind === 'toll' && nation_deal($a, $b, 'trade') !== null ? 'There is a trade deal between them. That would have to go first.' : null;
}

/** What a city could lend, or 0. */
function nation_deal_sum(int $city): int
{
    $n = intdiv(nation_purse($city), MCC_NATION_DEAL_LOAN[0]);
    return $n < MCC_NATION_DEAL_LOAN[1] ? 0 : min($n - $n % 1000, MCC_NATION_DEAL_LOAN[2]);
}

/** What this Don could take back or tear up, for 'lift', 'tear' and 'call': the row, or null. */
function nation_deal_own(string $kind, int $a, int $b): ?array
{
    foreach (nation_deals() as $d) {
        $theirs = $d['a'] === $b && $d['b'] === $a;
        $ours = $d['a'] === $a && $d['b'] === $b;
        if (nation_player($d['a']) || nation_player($d['b'])) {
            continue;                                    // what a player has signed runs its time
        }
        if (($kind === 'lift' && $ours && in_array($d['kind'], MCC_NATION_DEAL_FOUL, true)) || ($kind === 'tear' && ($ours || $theirs) && in_array($d['kind'], ['trade', 'pact'], true)) || ($kind === 'call' && $theirs && $d['kind'] === 'debt' && $d['late'] === 0 && $d['how'] !== 'called')) {
            return $d;
        }
    }
    return null;
}

/* ---- the look ---- */

/** Which pair is looked at in this slot of three hours, and by which of the two: [who looks, at whom], or null when no Don is a resident. The same slot always gives the same answer, as long as the cities stand as they do. No query of its own. */
function nation_look_pair(int $slot): ?array
{
    $s = hall_state();
    $own = fn (int $c): bool => $s[$c]['don'] > 0 && !nation_player($c) && nation_don($c) !== null;
    $busy = [];
    foreach (nation_deals() as $d) {
        $busy[implode('/', nation_pair($d['a'], $d['b']))] = 5;
    }
    $all = [];
    $sum = 0;
    foreach (nation_ties() as $key => $t) {
        if (!isset($s[$t['a']], $s[$t['b']]) || (!$own($t['a']) && !$own($t['b']))) {
            continue;
        }
        $odds = $s[$t['a']]['don'] > 0 && $s[$t['b']]['don'] > 0 ? [-2 => 6, -1 => 2, 2 => 2][hall_between((string)$s[$t['a']]['term']['party'], (string)$s[$t['b']]['term']['party'])] ?? 0 : 0;
        $w = 2 + intdiv(abs($t['score']), 4) + intdiv(abs($t['score'] - $t['base']), 3) + $odds + ($busy[$key] ?? 0);       // where something has happened, something happens
        $sum += $w;
        $all[] = [$t['a'], $t['b'], $w];
    }
    if (!$all) {
        return null;
    }
    $n = crc32("look/{$slot}") % $sum;
    foreach ($all as [$a, $b, $w]) {
        if (($n -= $w) < 0) {
            break;
        }
    }
    return !$own($a) || ($own($b) && crc32("side/{$slot}") % 2 === 1) ? [$b, $a] : [$a, $b];
}

/** Whether a Don is up and about: not in a bed, a cell or a hospital. One query. */
function nation_don_up(int $who, int $now): bool
{
    global $db;
    $r = $db->row('SELECT `r`.`starts`, `u`.`jail`, `u`.`hospital` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` = ? AND `r`.`state` = 1', [$who]);
    return $r !== null && (int)$r['jail'] === 0 && (int)$r['hospital'] === 0 && resident_awake((int)$r['starts'], $now);
}

/** Everything this Don could do about that city now, the best first: [[kind, points, why], ...]. */
function nation_look_ways(int $a, int $b, array $f, string $seed): array
{
    $ways = [];
    foreach (array_diff_key(MCC_NATION_DEAL_DOES, ['lend' => 1]) as $kind => $x) {
        if (nation_deal_no($kind, $a, $b) !== null || (in_array($kind, ['lift', 'tear', 'call'], true) && nation_deal_own($kind, $a, $b) === null) || ($kind === 'sorry' && !array_intersect_key(nation_deal_did($f['past'], $a, $f['now'] - 6 * 86400), ['insult' => 1, 'toll' => 1, 'embargo' => 1, 'shut' => 1, 'tear' => 1]))
            || (nation_player($b) && in_array($kind, ['trade', 'pact'], true) && !nation_offer_may($b, $f['now']))) {
            continue;
        }
        [$n, $why] = nation_deal_score($kind, $a, $b, $f, $seed);
        $ways[] = [$kind, $n, $why];
    }
    usort($ways, fn (array $x, array $y): int => [$y[1], $x[0]] <=> [$x[1], $y[0]]);
    return $ways;
}

/** Whether the player who is Don there has had no offer for a day and has none open. One query. */
function nation_offer_may(int $city, int $now): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_nation_deals` WHERE `waits` = ? AND (`at` > ? OR `state` = 'offer') LIMIT 1", [hall_state()[$city]['don'], $now - 86400]) === null;
}

/** One Don looks up from the desk. In a transaction of its own. */
function nation_look(int $slot, int $now): void
{
    global $db;
    [$a, $b] = nation_look_pair($slot) ?? [0, 0];
    if ($a === 0 || !nation_don_up(nation_don($a)['who'], $now)) {
        return;
    }
    $f = nation_deal_facts($a, $b, $now);
    [$kind, $n, $why] = nation_look_ways($a, $b, $f, (string)$slot)[0] ?? ['', -1, []];
    $n >= 0 && $db->transaction(fn (): string => nation_deal_does($kind, $a, $b, $why, $now));
}

/**
 * It is done, by the Don of $a or by a clerk: any key of MCC_NATION_DEAL_DOES but 'lend'. What an administrator reads about it. $arg: what sort of insult. In the caller's transaction, after nation_deal_no().
 * A trade deal, a pact and a loan are only asked for.
 */
function nation_deal_does(string $kind, int $a, int $b, array $why, int $now, int $staff = 0, string $arg = ''): string
{
    $seed = "{$kind}/{$a}/{$b}/{$now}";
    $pack = nation_deal_pack($why);
    [$from, $to] = [city_name($a), city_name($b)];
    if (in_array($kind, ['trade', 'pact', 'loan'], true)) {
        $id = nation_deal_offer($kind === 'loan' ? 'debt' : $kind, $a, $b, $now, ['why' => $pack, 'staff' => $staff]);
        $id < 1 && string_no('There is an offer out already.');
        return "{$from} has made {$to} an offer. " . (nation_player($b) ? 'A player is Don there. They have two days to answer, and may leave it in the tray.' : 'The Don there answers in a few hours.');
    }
    if (in_array($kind, MCC_NATION_DEAL_FOUL, true)) {
        $money = $kind === 'toll' ? max(MCC_NATION_DEAL_TOLL[1], min(MCC_NATION_DEAL_TOLL[2], intdiv(nation_purse($b), MCC_NATION_DEAL_TOLL[0]))) : 0;
        nation_deal_begin($kind, $a, $b, $money, MCC_NATION_DEAL_DAYS[$kind], nation_deal_line("deal_{$kind}_on", $a, $b, $seed), $now, ['why' => $pack, 'staff' => $staff]) > 0 || string_no('They have that already.');
        nation_deal_mark($kind, $a, $b, $staff);
        return ['toll' => "{$from} asks people from {$to} for money at the gate", 'embargo' => "{$from} has stopped all trade with {$to}", 'shut' => "{$from} has shut its border to people from {$to}"][$kind] . '. It lasts ' . MCC_NATION_DEAL_DAYS[$kind] . ' days, unless somebody thinks better of it.';
    }
    if (in_array($kind, ['lift', 'tear', 'call'], true)) {
        $d = nation_deal_own($kind, $a, $b) ?? string_no('There is nothing of the kind between them.');
        return nation_deal_undo($d, $kind, $a, $now, $staff);
    }
    $n = $kind === 'gift' && !nation_player($b) ? min(MCC_NATION_DEAL_GIFT[2], intdiv(nation_purse($a), MCC_NATION_DEAL_GIFT[0])) : 0;
    $n = $n >= MCC_NATION_DEAL_GIFT[1] && nation_pays($a, $b, $n) ? $n : 0;
    $arg = $kind === 'insult' && $arg === '' ? ['food', 'trains', 'statue', 'don'][crc32("what/{$seed}") % ($b > 0 && hall_state()[$b]['don'] > 0 ? 4 : 3)] : $arg;
    $line = nation_deal_line('deal_' . $kind . ($kind === 'insult' ? "_{$arg}" : ($kind === 'gift' && $n === 0 ? '_free' : '')), $a, $b, $seed, $n);
    nation_ties_done($kind, $a, $b, $line, $now, ['why' => $pack, 'staff' => $staff, 'paid' => $n]);
    nation_deal_mark($kind, $a, $b, $staff);
    nation_log($kind, $line, $a, $b, 1, $n);
    return $line;
}

/** Something that is over as soon as it is done is written down, so that the other side remembers it when it is their turn. */
function nation_ties_done(string $kind, int $a, int $b, string $line, int $now, array $more = []): void
{
    global $db;
    $s = hall_state();
    $db->insert('v4_nation_deals', $more + ['kind' => $kind, 'a' => $a, 'b' => $b, 'state' => 'over', 'how' => 'done', 'don_a' => $s[$a]['don'], 'don_b' => $s[$b]['don'], 'at' => $now, 'began' => $now, 'ended' => $now, 'said' => substr($line, 0, 255)]);
}

/** Take back what one did ('lift'), tear up what both signed ('tear'), or ask for money before the day ('call'). By $by. In the caller's transaction. */
function nation_deal_undo(array $d, string $kind, int $by, int $now, int $staff = 0): string
{
    global $db;
    $other = $d['a'] === $by ? $d['b'] : $d['a'];
    $seed = "{$kind}/{$d['id']}";
    if ($kind === 'call') {
        $line = nation_deal_line('deal_debt_call', $d['a'], $d['b'], $seed);
        $db->exec("UPDATE `v4_nation_deals` SET `next` = LEAST(`next`, ?), `ends` = LEAST(`ends`, ?), `how` = 'called', `said` = ? WHERE `id` = ? AND `state` = 'on'", [$now + 6 * 3600, $now + 6 * 3600, substr($line, 0, 255), $d['id']]);
        nation_deal_forget();
        nation_deal_mark('call', $d['a'], $d['b'], $staff);
        nation_log('debt', $line, $d['a'], $d['b'], 1);
        nation_wake('ties', $now + 6 * 3600);
        return $line;
    }
    if ($kind === 'lift') {
        $line = nation_deal_line("deal_{$d['kind']}_over", $d['a'], $d['b'], $seed);
        nation_deal_end($d['id'], 'lift', $line, $now);
        nation_deal_mark('lift', $by, $other, $staff);
        return $line;
    }
    $n = $d['kind'] === 'trade' ? min(MCC_NATION_DEAL_GIFT[2], intdiv(nation_purse($by), MCC_NATION_DEAL_GIFT[0])) : 0;
    $n = $n >= MCC_NATION_DEAL_GIFT[1] && nation_pays($by, $other, $n) ? $n : 0;
    $line = nation_deal_line("deal_{$d['kind']}_tear" . ($d['kind'] === 'trade' && $n === 0 ? '_free' : ''), $by, $other, $seed, $n);
    $db->exec('UPDATE `v4_nation_deals` SET `money` = ?, `paid` = ? WHERE `id` = ?', [$by, $n, $d['id']]);
    nation_deal_end($d['id'], 'tear', $line, $now);
    nation_deal_mark("{$d['kind']}_tear", $by, $other, $staff);
    return $line;
}

/* ---- offers and answers ---- */

/** An offer goes out. To a player who is Don it is a letter, once. Its number, or 0. In the caller's transaction. */
function nation_deal_offer(string $kind, int $a, int $b, int $now, array $more = []): int
{
    $player = nation_player($b);
    $due = $player ? $now + MCC_NATION_DEAL_WAIT : $now + MCC_NATION_DEAL_ANSWER[0] + crc32("due/{$kind}/{$a}/{$b}/{$now}") % MCC_NATION_DEAL_ANSWER[1];
    $id = nation_deal_put($more + ['kind' => $kind, 'a' => $a, 'b' => $b, 'state' => 'offer', 'waits' => $player ? hall_state()[$b]['don'] : 0, 'money' => $kind === 'debt' ? nation_deal_sum($b) : 0, 'days' => MCC_NATION_DEAL_DAYS[$kind], 'at' => $now, 'next' => $due, 'ends' => $player ? $due : $now + MCC_NATION_DEAL_ANSWER[2]]);
    if ($id > 0) {
        $player && event_add(hall_state()[$b]['don'], e(city_name($a) . ' offers ' . city_name($b) . ($kind === 'pact' ? ' a pact: neither goes to war with the other, for ' : ' a trade deal: good for the shops in both cities, for ') . MCC_NATION_DEAL_DAYS[$kind] . ' days. You have two days to answer, and nobody minds if you do not.') . " <a href='nations.php'>Read it</a>");
        nation_wake('ties', $due);
    }
    return $id;
}

/** Somebody has said yes or no to an offer. $by: a player's number, or 0 for a Don who is a resident. In the caller's transaction. What was said about it, or null when it had to be no after all. */
function nation_deal_answer(array $d, bool $yes, array $why, int $now, int $by = 0): string
{
    global $db;
    [$kind, $a, $b] = [$d['kind'], $d['a'], $d['b']];
    $seed = "answer/{$d['id']}";
    $asked = nation_player($a) ? $d['don_a'] : 0;
    $yes = $yes && !nation_ties_war($a, $b);
    if ($yes && $kind === 'debt') {
        $yes = nation_pays($b, $a, $d['money']);
    }
    if (!$yes) {
        $line = nation_deal_line("deal_{$kind}_no", $a, $b, $seed);
        $db->exec("UPDATE `v4_nation_deals` SET `slot` = NULL, `state` = 'over', `how` = 'no', `ended` = ?, `said` = ?, `why` = ? WHERE `id` = ? AND `state` = 'offer'", [$now, $by > 0 ? '' : $line, $why ? nation_deal_pack($why) : $d['why'], $d['id']]);
        nation_deal_forget();
        if ($by === 0 && $asked === 0) {                 // a player may say no, or hear it, without its being held against anybody
            nation_deal_mark('no', $a, $b);
            nation_log($kind, $line, $a, $b, 1);
        }
    } else {
        $owed = $kind === 'debt' ? $d['money'] + intdiv($d['money'] * MCC_NATION_DEAL_INTEREST[0], 100) : 0;
        $line = nation_deal_line("deal_{$kind}_on", $a, $b, $seed, $d['money']);
        $db->exec("UPDATE `v4_nation_deals` SET `slot` = NULL WHERE `id` = ? AND `state` = 'offer'", [$d['id']]);
        $id = nation_deal_begin($kind, $a, $b, $owed, $d['days'], $line, $now, ['why' => $why ? nation_deal_pack($why) : $d['why'], 'staff' => $d['staff'], 'don_a' => $d['don_a']]);
        $id > 0 || string_no('They have that already.');
        $db->exec('DELETE FROM `v4_nation_deals` WHERE `id` = ?', [$d['id']]);
        // so that a player has no second offer today
        $by > 0 && $db->exec('UPDATE `v4_nation_deals` SET `waits` = ? WHERE `id` = ?', [$by, $id]);
    }
    $asked > 0 && $by !== $asked && event_add($asked, e(city_name($b) . ($yes ? ' has signed. There is a ' . lcfirst(MCC_NATION_DEAL_CALLED[$kind]) . ' between it and ' . city_name($a) . ' for ' . $d['days'] . ' days.' : ' has read your offer of a ' . lcfirst(MCC_NATION_DEAL_CALLED[$kind]) . ', and says no. It has cost ' . city_name($a) . ' nothing.')) . " <a href='nations.php'>The nations</a>");
    return $line;
}

/* ---- the clock ---- */

/** One small piece of what is due: something nobody can keep any more, something whose time has come, a flood that is remembered, a cold war, or a look at a pair. When it wants to be called again. */
function nation_ties_step(int $now): int
{
    global $db;
    $all = nation_deal_all();
    foreach ($all as $d) {
        if (!nation_deal_stands($d) || (nation_ties_war($d['a'], $d['b']) && $d['state'] === 'on' && in_array($d['kind'], ['trade', 'pact', 'cold'], true)) || ($d['state'] === 'offer' && $d['ends'] <= $now)) {
            $how = $d['state'] === 'offer' ? 'lapsed' : (nation_deal_stands($d) ? 'war' : 'office');
            $db->transaction(fn () => nation_deal_end($d['id'], $how, '', $now));                       // quietly: nobody is told that somebody did not answer
            return $now;
        }
    }
    $due = array_filter($all, fn (array $d): bool => $d['next'] <= $now);
    if ($due) {
        usort($due, fn (array $x, array $y): int => [$x['next'], $x['id']] <=> [$y['next'], $y['id']]);
        $db->transaction(function () use ($db, $due, $now): void {
            $d = $db->row('SELECT * FROM `v4_nation_deals` WHERE `id` = ? AND `slot` IS NOT NULL AND `next` <= ? FOR UPDATE', [$due[0]['id'], $now]);
            $d !== null && nation_deal_due(nation_deal_row($d), $now);
        });
        return $now;
    }
    if (nation_ties_flood($now) || nation_ties_cold($now)) {
        return $now;
    }
    $slot = intdiv($now, MCC_NATION_DEAL_LOOK);
    if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_nation_look' AND CAST(`conf_value` AS UNSIGNED) < ?", [(string)$slot, $slot]) === 1) {
        nation_look($slot, $now);
        $db->exec("DELETE FROM `v4_nation_deals` WHERE `state` = 'over' AND `ended` < ? LIMIT 200", [$now - MCC_NATION_DEAL_KEEP]);
        return $now;
    }
    $next = ($slot + 1) * MCC_NATION_DEAL_LOOK + 60 + crc32("late/{$slot}") % 1800;
    foreach ($all as $d) {
        $next = min($next, $d['next'], $d['ends'] > $now ? $d['ends'] : $next);
    }
    return $next;
}

/** The time of one of them has come. In a transaction, its row held. */
function nation_deal_due(array $d, int $now): void
{
    global $db;
    [$id, $a, $b] = [$d['id'], $d['a'], $d['b']];
    $set = function (array $s) use ($db, $id): void {
        $db->exec('UPDATE `v4_nation_deals` SET ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", array_keys($s))) . ' WHERE `id` = ?', [...array_values($s), $id]);
        nation_deal_forget();
    };
    if ($d['state'] === 'offer') {
        $don = nation_don($b);
        if ($don === null || !nation_don_up($don['who'], $now)) {
            $set(['next' => $now + 1800]);               // asleep, or indisposed. It lapses by itself
            return;
        }
        [$n, $why] = nation_deal_score($d['kind'] === 'debt' ? 'lend' : $d['kind'], $b, $a, nation_deal_facts($b, $a, $now), "offer/{$id}", true, $d['staff'] > 0);
        nation_deal_answer($d, $n >= 0, $why, $now);
        return;
    }
    if ($d['kind'] === 'cold') {
        nation_cold_event($d, $now, $set);
        return;
    }
    if ($d['kind'] === 'debt') {
        nation_debt_due($d, $now, $set);
        return;
    }
    if ($d['kind'] === 'toll' && $d['next'] < $d['ends']) {                                       // a day's worth, however long nobody came for it
        $n = min($d['money'], intdiv(nation_purse($b), MCC_NATION_DEAL_TOLL[0]));
        $set(['next' => min($d['ends'], $now + 86400), 'paid' => $d['paid'] + ($n > 0 && nation_pays($b, $a, $n) ? $n : 0)]);
        return;
    }
    nation_deal_end($id, 'over', nation_deal_line("deal_{$d['kind']}_over", $a, $b, "over/{$id}"), $now);
    isset(MCC_NATION_DEAL_MARKS[$d['kind']]) && !in_array($d['kind'], MCC_NATION_DEAL_FOUL, true) && nation_deal_mark($d['kind'], $a, $b);
}

/** The day has come on which money is to be paid back, or another day after that. The city pays if its fund can, and if whoever has the office cares to. */
function nation_debt_due(array $d, int $now, callable $set): void
{
    [$id, $a, $b, $owed] = [$d['id'], $d['a'], $d['b'], $d['money']];
    $don = nation_don($a);
    $tie = nation_tie($a, $b);
    // somebody who can and will not: only one with that sort of temper, and only to somebody they do not get on with. Never to a player
    $will = $don === null || nation_player($b) || !in_array($don['temper'], ['sly', 'hot', 'cold'], true) || $tie['score'] > -35 || crc32("pays/{$id}") % 100 >= 60;
    if ($will && nation_pays($a, $b, $owed, true)) {
        nation_deal_end($id, 'paid', nation_deal_line($d['late'] > 0 ? 'deal_debt_paid_late' : 'deal_debt_paid', $a, $b, "paid/{$id}", $owed), $now);
        $set(['paid' => $owed]);
        nation_deal_mark('paid', $a, $b, 0, $d['late'] > 0 ? 0.5 : 1.0);
        return;
    }
    if ($d['late'] === 0) {
        $line = nation_deal_line('deal_debt_late', $a, $b, "late/{$id}");
        $set(['late' => 1, 'money' => $owed + intdiv($owed * MCC_NATION_DEAL_INTEREST[1], 100), 'ends' => $now + MCC_NATION_DEAL_LATE * 86400, 'next' => $now + 8 * 3600, 'said' => $line]);
        nation_deal_mark('late', $a, $b);
        nation_log('debt', $line, $a, $b, 1);
        return;
    }
    if ($now < $d['ends']) {
        $set(['next' => min($d['ends'], $now + 8 * 3600)]);
        return;
    }
    if (nation_player($b) || $don === null) {            // the clerks pay what they can until there is no more to pay, and nobody calls it a default
        $n = min($owed, nation_purse($a));
        $n = $n > 0 && nation_pays($a, $b, $n, true) ? $n : 0;
        if ($n >= $owed || $now >= $d['began'] + MCC_NATION_DEAL_KEEP) {
            nation_deal_end($id, 'paid', '', $now);
        }
        $set(['money' => $owed - $n, 'paid' => $d['paid'] + $n] + ($n < $owed && $now < $d['began'] + MCC_NATION_DEAL_KEEP ? ['next' => $now + 86400, 'ends' => $now + 86400] : []));
        return;
    }
    nation_deal_end($id, 'default', nation_deal_line('deal_debt_default', $a, $b, "default/{$id}"), $now);
    nation_deal_mark('default', $a, $b);
}

/** A flood is remembered: once for each gate that has said something, between the city that is under water and the one that said it. Whether there was one. Nothing under water: no query. */
function nation_ties_flood(int $now): bool
{
    global $db;
    foreach (strings_on() as $s) {
        if ($s['kind'] !== 'flood' || $s['phase'] === 'home') {
            continue;
        }
        $done = [];
        foreach ($db->all("SELECT `a`, `b` FROM `v4_nation_marks` WHERE `kind` LIKE 'gate%' AND `at` >= ? AND (`a` = ? OR `b` = ?)", [$s['began'], $s['city'], $s['city']]) as $m) {
            $done[(int)$m['a'] === $s['city'] ? (int)$m['b'] : (int)$m['a']] = true;
        }
        foreach (string_gates($s['id']) as $c => $g) {
            if (isset($done[$c]) || $g['player'] > 0 || nation_player($c) || nation_player($s['city']) || !in_array($g['answer'], ['open', 'toll', 'shut', 'guard'], true) || !isset(hall_state()[$c])) {
                continue;
            }
            $broke = in_array($g['answer'], ['shut', 'guard'], true) && nation_deal($c, $s['city'], 'pact') !== null;
            $db->transaction(fn () => nation_deal_mark($broke ? 'gate_pact' : "gate_{$g['answer']}", $c, $s['city']));
            return true;
        }
    }
    return false;
}

/** A cold war begins where two have been on the worst of terms for two days, and is over when they are not any more. Whether anything happened. No query when nothing does, once the ties are read. */
function nation_ties_cold(int $now): bool
{
    global $db;
    foreach (nation_ties() as $t) {
        [$a, $b] = [$t['a'], $t['b']];
        $on = nation_cold($a, $b);
        if ($on !== null && $t['mood'] !== 'foe' && $on['began'] <= $now - MCC_NATION_DEAL_COLD[0]) {        // not on the first good day
            $db->transaction(function () use ($on, $a, $b, $now): void {
                nation_deal_end($on['id'], 'thaw', nation_deal_line('cold_over', $a, $b, "thaw/{$on['id']}"), $now);
                nation_deal_mark('thaw', $a, $b);
            });
            return true;
        }
        if ($on !== null || $t['mood'] !== 'foe' || $t['since'] < 1 || $t['since'] > $now - MCC_NATION_DEAL_COLD[0] || nation_player($a) || nation_player($b) || nation_ties_war($a, $b)
            || $db->value("SELECT 1 FROM `v4_nation_deals` WHERE `a` = ? AND `b` = ? AND `kind` = 'cold' AND `ended` > ? LIMIT 1", [$a, $b, $now - MCC_NATION_DEAL_COLD[1]]) !== null) {
            continue;
        }
        $line = nation_deal_line('cold_on', $a, $b, "cold/{$now}");
        $db->transaction(function () use ($a, $b, $now, $line): void {
            nation_deal_put(['kind' => 'cold', 'a' => $a, 'b' => $b, 'state' => 'on', 'days' => MCC_NATION_DEAL_DAYS['cold'], 'at' => $now, 'began' => $now, 'next' => $now + MCC_NATION_DEAL_COLD[2], 'ends' => $now + MCC_NATION_DEAL_DAYS['cold'] * 86400, 'said' => $line]) > 0
                && nation_log('cold', $line, $a, $b, nation_ties_weight(3));
        });
        return true;
    }
    return false;
}

/** Something happens in a cold war, or everybody has had enough of it. In a transaction. */
function nation_cold_event(array $d, int $now, callable $set): void
{
    [$a, $b, $id] = [$d['a'], $d['b'], $d['id']];
    if ($now >= $d['ends']) {
        nation_deal_end($id, 'tired', nation_deal_line('cold_tired', $a, $b, "tired/{$id}"), $now);
        nation_deal_mark('thaw', $a, $b);
        return;
    }
    $n = $d['points'] + 1;
    $what = $n % 5 === 0 ? 'swap' : ['spy', 'radio', 'statue', 'wall'][crc32("event/{$id}/{$n}") % 4];
    [$x, $y] = crc32("whose/{$id}/{$n}") % 2 === 1 ? [$b, $a] : [$a, $b];
    $line = nation_deal_line("cold_{$what}", $x, $y, "{$id}/{$n}");
    $set(['points' => $n, 'said' => $line, 'next' => min($d['ends'], $now + MCC_NATION_DEAL_COLD[2] + crc32("rest/{$id}/{$n}") % 36000)]);
    nation_deal_mark($what === 'swap' ? 'swap' : 'cold', $x, $y);
    nation_log('cold', $line, $x, $y, 1);
}

/* ---- what it does ---- */

/** Why trade in a city is as it is, as far as it is about deals. The second and third trade deal are worth less than the first. */
function nation_ties_trade(int $city): array
{
    $why = [];
    $n = 0;
    foreach (nation_deals() as $d) {
        if ($d['a'] !== $city && $d['b'] !== $city) {
            continue;
        }
        $us = $d['a'] === $city;
        $them = city_name($us ? $d['b'] : $d['a']);
        if ($d['kind'] === 'trade') {
            $why[] = ["There is a trade deal with {$them}", max(1, $d['points'] - 2 * $n++)];
        } elseif (isset(MCC_NATION_DEAL_TRADE[$d['kind']])) {
            $why[] = [$d['kind'] === 'toll' ? "{$them} takes money at its gate from people who live here" : ($us ? "Nothing is sold to {$them}, and that was decided here" : "{$them} buys nothing from here any more"), MCC_NATION_DEAL_TRADE[$d['kind']][$us ? 0 : 1]];
        }
    }
    return $why;
}

/** What is so between two cities at the moment: what they have signed or done, and how the parties of the two Dons get on. */
function nation_ties_live(): array
{
    $out = [];
    foreach (nation_deals() as $d) {
        [$x, $y] = [city_name($d['a']), city_name($d['b'])];
        $out[] = [$d['a'], $d['b'], ['trade' => 'They have a trade deal', 'pact' => 'They have promised not to go to war', 'toll' => "{$x} takes money at the gate from people from {$y}", 'embargo' => "{$x} does not trade with {$y}", 'shut' => "{$x} has shut its border to {$y}",
            'debt' => "{$x} owes {$y} money" . ($d['late'] > 0 ? ', and it is late' : '')][$d['kind']], MCC_NATION_DEAL_LIVE[$d['kind']] * ($d['late'] > 0 ? 4 : 1)];
    }
    foreach (nation_deal_all() as $d) {
        $d['kind'] === 'cold' && nation_deal_stands($d) && $out[] = [$d['a'], $d['b'], 'There is a cold war on', MCC_NATION_DEAL_LIVE['cold']];
    }
    $s = array_filter(hall_state(), fn (array $c): bool => $c['don'] > 0 && (string)$c['term']['party'] !== '');
    $ids = array_keys($s);
    foreach ($ids as $i => $a) {
        foreach (array_slice($ids, $i + 1) as $b) {
            [$p, $q] = [(string)$s[$a]['term']['party'], (string)$s[$b]['term']['party']];
            $n = $p === $q ? 8 : 5 * hall_between($p, $q);
            $n !== 0 && $out[] = [$a, $b, $p === $q ? 'Both Dons are in the same party' : ($n > 0 ? 'The parties of the two Dons get on' : 'The parties of the two Dons do not get on'), $n];
        }
    }
    return $out;
}

/* ---- the pages ---- */

/** One of them as a card. */
function nation_deal_card(array $d, bool $staff): array
{
    [$a, $b, $kind] = [$d['a'], $d['b'], $d['kind']];
    [$x, $y] = [city_name($a), city_name($b)];
    $on = $d['state'] === 'on';
    $offer = $d['state'] === 'offer';
    $now = time();
    $title = ['trade' => "{$x} and {$y}: a trade deal", 'pact' => "{$x} and {$y}: a pact", 'toll' => "{$x} asks {$y} for money at the gate", 'embargo' => "{$x} does not trade with {$y}", 'shut' => "{$x} has shut its border to {$y}", 'debt' => "{$x} owes {$y}", 'cold' => "{$x} and {$y}: a cold war",
        'insult' => "{$x} insulted {$y}", 'kind' => "{$x} had a good word for {$y}", 'gift' => "{$x} sent {$y} a present", 'sorry' => "{$x} said sorry to {$y}"][$kind] ?? '';
    $offer && $title = $kind === 'debt' ? "{$x} asks {$y} for a loan" : "{$x} offers {$y} a " . lcfirst(MCC_NATION_DEAL_CALLED[$kind]);
    !$on && !$offer && $d['how'] === 'no' && $title = $kind === 'debt' ? "{$y} would not lend {$x} anything" : "{$y} said no to a " . lcfirst(MCC_NATION_DEAL_CALLED[$kind]) . " with {$x}";
    $tag = $offer ? 'Offered' : ($on ? ($d['late'] > 0 ? 'Late' : MCC_NATION_DEAL_CALLED[$kind]) : (['over' => 'Ran out', 'tear' => 'Torn up', 'lift' => 'Taken back', 'paid' => 'Paid back', 'default' => 'Never paid', 'no' => 'Turned down', 'lapsed' => 'No answer', 'office' => 'New Don', 'thaw' => 'Thawed', 'tired' => 'Given up', 'war' => 'War', 'forgive' => 'Forgiven'][$d['how']] ?? 'Over'));
    $facts = [];
    $kind === 'debt' && $facts[] = [$on ? 'Owed' : 'The sum', '$' . number_format($d['how'] === 'paid' ? $d['paid'] : $d['money'])];
    $kind === 'toll' && $facts[] = ['A day, at most', '$' . number_format($d['money'])];
    $kind === 'toll' && $d['paid'] > 0 && $facts[] = ['So far', '$' . number_format($d['paid'])];
    $kind === 'gift' && $d['paid'] > 0 && $facts[] = ['The sum', '$' . number_format($d['paid'])];
    $kind === 'trade' && $d['points'] > 0 && $facts[] = ['Good for trade in both', "+{$d['points']}"];
    $kind === 'embargo' && array_push($facts, ["Trade in {$x}", (string)MCC_NATION_DEAL_TRADE['embargo'][0]], ["Trade in {$y}", (string)MCC_NATION_DEAL_TRADE['embargo'][1]]);
    $kind === 'toll' && $facts[] = ["Trade in {$y}", (string)MCC_NATION_DEAL_TRADE['toll'][1]];
    $levers = $says = [];
    if ($on && !nation_player($a) && !nation_player($b)) {
        $kind === 'debt' && $d['late'] === 0 && $d['how'] !== 'called' && $levers[] = ['ties_call', ['id' => $d['id']], 'Call it in'];
        $kind !== 'cold' && $levers[] = ['ties_tear', ['id' => $d['id']], $kind === 'debt' ? 'Have it forgiven' : (in_array($kind, MCC_NATION_DEAL_FOUL, true) ? 'Have it taken back' : 'Have it torn up')];
    }
    if ($offer && $d['waits'] > 0) {
        $says = [['ties_yes', ['a' => $b, 'id' => $d['id']], 'Sign it'], ['ties_no', ['a' => $b, 'id' => $d['id']], 'Say no, politely']];
    }
    $on && $kind === 'shut' && nation_player($a) && $says[] = ['ties_border', ['a' => $a, 'b' => $b, 'arg' => 'open'], 'Open it again'];
    $line = $d['said'] !== '' ? $d['said'] : ($offer ? ($d['waits'] > 0 ? 'It is on the desk of whoever is Don there. Nothing happens if it stays there.' : 'The answer comes when the Don there has slept on it.') : '');
    return ['id' => $d['id'], 'at' => 'ties', 'title' => $title, 'tag' => $tag, 'tone' => in_array($kind, ['trade', 'pact', 'kind', 'gift', 'sorry'], true) && !in_array($d['how'], ['tear', 'no'], true) || $d['how'] === 'paid' ? 'good' : (($kind === 'debt' && $d['late'] === 0) || $offer || in_array($d['how'], ['lift', 'thaw', 'tired', 'no'], true) ? 'even' : 'bad'),
        'line' => $line, 'cities' => [$a, $b], 'when' => $on || $offer ? $d['ends'] : $d['ended'], 'facts' => $facts, 'why' => nation_deal_why($d, $staff),
        'bar' => $on && $d['ends'] > $d['began'] ? ['left' => 'Begun', 'right' => $kind === 'debt' ? 'Due' : 'Over', 'at' => max(0, min(100, (int)round(100 * ($now - $d['began']) / ($d['ends'] - $d['began']))))] : null, 'levers' => $staff ? $levers : [], 'says' => $says];
}

/** What is going on, the weightiest first. */
function nation_ties_cards(bool $staff): array
{
    $all = array_filter(nation_deal_all(), fn (array $d): bool => nation_deal_stands($d) && ($d['state'] === 'on' || $d['ends'] > time()));
    $rank = array_flip(['cold', 'embargo', 'pact', 'trade', 'shut', 'toll', 'debt']);
    uasort($all, fn (array $x, array $y): int => [$x['state'] === 'offer' ? 1 : 0, $rank[$x['kind']] ?? 9, -$x['id']] <=> [$y['state'] === 'offer' ? 1 : 0, $rank[$y['kind']] ?? 9, -$y['id']]);
    return array_values(array_map(fn (array $d): array => nation_deal_card($d, $staff), $all));
}

/** What is over, the latest first. An offer that nobody answered is nobody's business. */
function nation_ties_past(bool $staff): array
{
    global $db;
    return array_map(fn (array $r): array => nation_deal_card(nation_deal_row($r), $staff), $db->all("SELECT * FROM `v4_nation_deals` WHERE `state` = 'over'" . ($staff ? '' : " AND `how` NOT IN ('lapsed', 'office') AND NOT (`how` = 'no' AND `said` = '')") . ' ORDER BY `ended` DESC, `id` DESC LIMIT 12'));
}

nation_part('ties', ['step' => nation_ties_step(...), 'cards' => nation_ties_cards(...), 'past' => nation_ties_past(...), 'trade' => nation_ties_trade(...), 'live' => nation_ties_live(...)]);

/* ---- what the administrator can do ---- */

/** The Don of $a is asked to do it, with a word in the ear: the reasons, and whether that is enough. */
function nation_nudge(string $kind, int $a, int $b, int $now): array
{
    return nation_deal_score($kind, $a, $b, nation_deal_facts($a, $b, $now), "nudge/{$a}/{$b}/" . intdiv($now, 86400), false, true);
}

/** "Nobody likes to ask for money (-14)" and so on, for whoever pulled the lever. */
function nation_nudge_words(array $why, bool $against): string
{
    $why = array_slice(array_filter($why, fn (array $w): bool => $against ? $w[1] < 0 : $w[1] > 0), 0, 4);
    return implode('; ', array_map(fn (array $w): string => lcfirst($w[0]) . ' (' . ($w[1] > 0 ? '+' : '') . $w[1] . ')', $why));
}

/** Done, if the Don can be brought to it. Otherwise nothing has happened, and the reasons are given. */
function nation_nudged(string $kind, int $a, int $b, int $staff, int $now): string
{
    [$n, $why] = nation_nudge($kind, $a, $b, $now);
    $n < 0 && string_no(nation_who_plain($a) . " will not do it. It comes to {$n}, with your word in it. Against it: " . nation_nudge_words($why, true) . '.');
    return nation_deal_does($kind, $a, $b, $why, $now, $staff) . ' What spoke for it: ' . nation_nudge_words($why, false) . '.';
}

function nation_who_plain(int $city): string
{
    return nation_don($city)['name'] ?? city_name($city);
}

$nation_two = ['a' => 'city', 'b' => 'city'];
foreach ([
    'trade' => ['Push a trade deal', 'The first city offers the second a trade deal. Good for trade in both for a week, and it is remembered who tears it up. Both Dons make up their own minds, with your word as one reason among others.', false],
    'pact' => ['Push a pact', 'The first city offers the second a pact: no war between them for two weeks, and a bed for each other\'s people in a flood. They have to be on speaking terms. Whoever walks out of it later is not forgiven soon.', false],
    'toll' => ['Have a toll put up', 'The first city takes money at the gate from residents of the second. A little against trade there, and a little a day from fund to fund. It is not forgotten quickly.', false],
    'embargo' => ['Have trade stopped', 'The first city stops trading with the second. Bad for shops in both, worse in the second, and a deal or a pact between them is over. People in both get angry, and the second will want to do something about it.', true],
    'shut' => ['Have a border shut', 'The first city shuts its border to residents of the second. They look for work and a home elsewhere, and in a flood they stand outside. Players walk through it.', false],
] as $nation_kind => [$nation_name, $nation_line_, $nation_heavy]) {
    nation_lever("ties_{$nation_kind}", ['at' => 'ties', 'name' => $nation_name, 'line' => $nation_line_, 'takes' => $nation_two, 'heavy' => $nation_heavy,
        'bar' => fn (array $x, bool $lock): ?string => nation_deal_no($nation_kind, $x['a'], $x['b']) ?? (nation_don($x['a']) === null ? 'Nobody in ' . city_name($x['a']) . ' can sign that.' : (nation_player($x['b']) && !nation_offer_may($x['b'], time()) ? 'The Don of ' . city_name($x['b']) . ' is a player, and has had an offer today. One a day is enough.' : null)),
        'plan' => function (array $x) use ($nation_kind): array {
            [$n, $why] = nation_nudge($nation_kind, $x['a'], $x['b'], time());
            return [nation_who_plain($x['a']) . ($n >= 0 ? ' will do it' : ' will not do it') . ", as things stand. It comes to {$n}, with your word in it.", 'For it: ' . (nation_nudge_words($why, false) ?: 'nothing') . '.', 'Against it: ' . (nation_nudge_words($why, true) ?: 'nothing') . '.'];
        },
        'do' => fn (array $x, int $staff, int $now): string => nation_nudged($nation_kind, $x['a'], $x['b'], $staff, $now)]);
}
unset($nation_kind, $nation_name, $nation_line_, $nation_heavy, $nation_two);

/** Why nobody can be made to speak ill of, or be spoken ill of: a player's city is left out of it. */
function nation_foul_no(int $a, int $b): ?string
{
    foreach ([$a, $b] as $c) {
        if (nation_player($c)) {
            return city_name($c) . ' has a player for a Don. Leave it out of this.';
        }
    }
    return null;
}

nation_lever('ties_insult', ['at' => 'ties', 'name' => 'Put an insult in somebody\'s mouth', 'line' => 'Somebody at City Hall in the first city says something about the second. It is forgotten in six days, unless somebody answers it.', 'takes' => ['a' => 'city', 'b' => 'city', 'arg' => ['food' => 'About the cooking', 'trains' => 'About the trains', 'statue' => 'About the statue', 'don' => 'About City Hall']],
    'bar' => fn (array $x, bool $lock): ?string => nation_foul_no($x['a'], $x['b']),
    'do' => fn (array $x, int $staff, int $now): string => nation_deal_does('insult', $x['a'], $x['b'], [], $now, $staff, $x['arg'])]);
nation_lever('ties_kind', ['at' => 'ties', 'name' => 'Have something nice done', 'line' => 'The first city says or sends something nice. A present comes out of its fund and goes into the other one, if it can spare it. People will wonder what it wants.', 'takes' => ['a' => 'city', 'b' => 'city', 'arg' => ['kind' => 'A good word', 'gift' => 'A present', 'sorry' => 'An apology']],
    'bar' => fn (array $x, bool $lock): ?string => nation_player($x['a']) ? city_name($x['a']) . ' has a player for a Don. They say their own nice things.' : null,
    'do' => fn (array $x, int $staff, int $now): string => nation_deal_does($x['arg'], $x['a'], $x['b'], [], $now, $staff)]);
nation_lever('ties_smooth', ['at' => 'ties', 'name' => 'Let something go right', 'line' => 'Something ordinary happens between two cities, and people like each other a little better for most of a week.', 'takes' => ['a' => 'city', 'b' => 'city', 'arg' => ['match' => 'A football match', 'choir' => 'A choir', 'child' => 'Something with a child or a dog']],
    'bar' => fn (array $x, bool $lock): ?string => null, 'do' => fn (array $x, int $staff, int $now): string => nation_ties_happens('smooth', $x, $staff, $now)]);
nation_lever('ties_poison', ['at' => 'ties', 'name' => 'Let something go wrong', 'line' => 'Something ordinary happens between two cities, and goes down badly in the second. Half forgotten in three days. Enough of them, and somebody shuts a gate.', 'takes' => ['a' => 'city', 'b' => 'city', 'arg' => ['cargo' => 'A delivery', 'song' => 'A song', 'match' => 'A football match']],
    'bar' => fn (array $x, bool $lock): ?string => nation_foul_no($x['a'], $x['b']), 'do' => fn (array $x, int $staff, int $now): string => nation_ties_happens('poison', $x, $staff, $now)]);

/** An ordinary event with a mark in it. One of each to a pair within six hours: a third football match on one day would be noticed. */
function nation_ties_happens(string $what, array $x, int $staff, int $now): string
{
    global $db;
    [$a, $b] = nation_pair($x['a'], $x['b']);
    $db->value('SELECT 1 FROM `v4_nation_marks` WHERE `a` = ? AND `b` = ? AND `kind` = ? AND `at` > ? LIMIT 1', [$a, $b, $what, $now - 6 * 3600]) !== null && string_no('Something like that has only just happened between them. A second one today would be noticed.');
    $line = nation_deal_line("{$what}_{$x['arg']}", $x['a'], $x['b'], "{$what}/{$now}");
    nation_deal_mark($what, $x['a'], $x['b'], $staff);
    nation_log($what, $line, $x['a'], $x['b'], 1);
    return $line . ' ' . sprintf('They stand at %d now.', nation_tie($a, $b)['score']);
}

/** The row a lever is about, held and still in force, with nobody's name on it but residents'. */
function nation_deal_lever(int $id): ?array
{
    $d = nation_deals()[$id] ?? null;
    return $d === null || nation_player($d['a']) || nation_player($d['b']) ? null : $d;
}

/** Who would undo it: the one who did it, the one who is owed, or, of two who have signed, the one who would sooner. [city, kind, points, why] or null when there is no Don who could. */
function nation_deal_undoer(array $d, int $now): ?array
{
    $foul = in_array($d['kind'], MCC_NATION_DEAL_FOUL, true);
    $best = null;
    foreach ($foul ? [$d['a']] : ($d['kind'] === 'debt' ? [$d['b']] : [$d['a'], $d['b']]) as $c) {
        if (nation_don($c) !== null) {
            $kind = $foul || $d['kind'] === 'debt' ? 'lift' : 'tear';
            [$n, $why] = nation_nudge($kind, $c, $c === $d['a'] ? $d['b'] : $d['a'], $now);
            ($best === null || $n > $best[2]) && $best = [$c, $kind, $n, $why];
        }
    }
    return $best;
}

nation_lever('ties_call', ['at' => 'ties', 'name' => 'Call in a debt', 'line' => 'Whoever lent the money asks for it before the day. It has to be there within six hours, or it is late, and four days after that it is a scandal.', 'takes' => ['id' => 'hidden'],
    'bar' => function (array $x, bool $lock): ?string {
        $d = nation_deal_lever($x['id']);
        return $d === null || $d['kind'] !== 'debt' ? 'There is no such debt any more.' : ($d['late'] > 0 || $d['how'] === 'called' ? 'It has been asked for already.' : (nation_don($d['b']) === null ? 'Nobody in ' . city_name($d['b']) . ' asks for anything.' : null));
    },
    'do' => function (array $x, int $staff, int $now): string {
        $d = nation_deal_lever($x['id']);
        return nation_nudged('call', $d['b'], $d['a'], $staff, $now);
    }]);
nation_lever('ties_tear', ['at' => 'ties', 'name' => 'Undo what is between two cities', 'line' => 'A deal or a pact is torn up by whichever of the two would sooner, who pays for it and is remembered. A toll, an embargo or a shut border is taken back by whoever began it. A debt is forgiven.', 'takes' => ['id' => 'hidden'], 'heavy' => true,
    'bar' => function (array $x, bool $lock): ?string {
        $d = nation_deal_lever($x['id']);
        return $d === null ? 'That is over, or a player has signed it.' : (($lock ? nation_deal_undoer($d, time()) : nation_kept("undoer {$x['id']}", fn (): ?array => nation_deal_undoer($d, time()))) === null ? 'There is nobody at City Hall who could do that. It ends by itself.' : null);
    },
    'plan' => function (array $x): array {
        $d = nation_deal_lever($x['id']);
        [$c, , $n, $why] = nation_kept("undoer {$x['id']}", fn (): ?array => nation_deal_undoer($d, time()));
        return ['This is about: ' . nation_deal_card($d, true)['title'] . '.', nation_who_plain($c) . ' in ' . city_name($c) . ($n >= 0 ? ' will do it' : ' will not do it') . ", as things stand. It comes to {$n}, with your word in it.", 'For it: ' . (nation_nudge_words($why, false) ?: 'nothing') . '.', 'Against it: ' . (nation_nudge_words($why, true) ?: 'nothing') . '.'];
    },
    'do' => function (array $x, int $staff, int $now): string {
        $d = nation_deal_lever($x['id']);
        [$c, $kind, $n, $why] = nation_deal_undoer($d, $now);
        $n < 0 && string_no(nation_who_plain($c) . " will not do it. It comes to {$n}, with your word in it. Against it: " . nation_nudge_words($why, true) . '.');
        if ($d['kind'] === 'debt') {
            $line = nation_deal_line('deal_debt_forgive', $d['a'], $d['b'], "forgive/{$d['id']}", $d['money']);
            nation_deal_end($d['id'], 'forgive', $line);
            nation_deal_mark('forgive', $d['a'], $d['b'], $staff);
            return $line;
        }
        return nation_deal_undo($d, $kind, $c, $now, $staff);
    }]);

/* ---- what a player who is Don can say. Free, once a day each, and it earns and costs them nothing ---- */

/** The offer that waits for this player, in the city they speak for, or null. */
function nation_offer_for(int $id, int $city, int $userid): ?array
{
    $d = nation_deal_all()[$id] ?? null;
    return $d !== null && $d['state'] === 'offer' && $d['b'] === $city && $d['waits'] === $userid && $d['ends'] > time() && nation_deal_stands($d) ? $d : null;
}

/** Whether they have said something of the kind today, in this city. By index. */
function nation_said_today(array $kinds, int $city, int $userid): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_nation_deals` WHERE `a` = ? AND `don_a` = ? AND `kind` IN (' . implode(', ', array_fill(0, count($kinds), '?')) . ') AND (`at` > ? OR `ended` > ?) LIMIT 1', [$city, $userid, ...$kinds, time() - 86400, time() - 86400]) !== null;
}

nation_say('ties_yes', ['at' => 'ties', 'name' => 'Sign an offer', 'line' => 'Your city keeps its side of it by itself. It costs you nothing.', 'takes' => ['a' => 'city', 'id' => 'hidden'], 'who' => 'don',
    'bar' => fn (array $x, int $userid): ?string => nation_offer_for($x['id'], $x['a'], $userid) === null ? 'That offer is not on your desk any more.' : null,
    'do' => fn (array $x, int $userid, int $now): string => nation_deal_answer(nation_offer_for($x['id'], $x['a'], $userid), true, [], $now, $userid)]);
nation_say('ties_no', ['at' => 'ties', 'name' => 'Decline an offer', 'line' => 'Nobody holds it against you, or against your city.', 'takes' => ['a' => 'city', 'id' => 'hidden'], 'who' => 'don',
    'bar' => fn (array $x, int $userid): ?string => nation_offer_for($x['id'], $x['a'], $userid) === null ? 'That offer is not on your desk any more.' : null,
    'do' => function (array $x, int $userid, int $now): string {
        nation_deal_answer(nation_offer_for($x['id'], $x['a'], $userid), false, [], $now, $userid);
        return 'You have said no, politely. That is the end of it.';
    }]);
nation_say('ties_offer', ['at' => 'ties', 'name' => 'Make an offer', 'line' => 'To the Don of another city. Residents answer in a few hours, by how the two cities get on and what is in it for them. Once a day.', 'takes' => ['a' => 'city', 'b' => 'city', 'arg' => ['trade' => 'A trade deal, good for shops in both', 'pact' => 'A pact: no war, and help in a flood']], 'who' => 'don',
    'bar' => function (array $x, int $userid): ?string {
        [$a, $b, $kind] = [$x['a'], $x['b'], $x['arg']];
        $n = [$a => 0, $b => 0];
        foreach (nation_deal_all() as $d) {
            if ($d['kind'] === $kind && nation_deal_stands($d)) {
                if ($d['slot'] === nation_deal_slot($kind, $a, $b)) {
                    return $d['state'] === 'on' ? 'You have that with them already.' : 'There is an offer between you already.';
                }
                isset($n[$d['a']]) && $n[$d['a']]++;
                isset($n[$d['b']]) && $n[$d['b']]++;
            }
        }
        return match (true) {
            hall_state()[$b]['don'] === 0 => 'Nobody there can sign. The office is minded by somebody who only minds it.',
            max($n) >= MCC_NATION_DEAL_MOST[$kind] => ($n[$a] >= MCC_NATION_DEAL_MOST[$kind] ? 'Your city' : 'That city') . ' has as many of those as it can keep.',
            nation_ties_war($a, $b) => 'The two of you are at war. That comes first.',
            nation_player($b) && !nation_offer_may($b, time()) => 'They have had an offer today. Try tomorrow.',
            nation_said_today(['trade', 'pact'], $a, $userid) => 'You have made an offer today. Tomorrow is another day.',
            default => null,
        };
    },
    'do' => function (array $x, int $userid, int $now): string {
        nation_deal_offer($x['arg'], $x['a'], $x['b'], $now) > 0 || string_no('There is an offer between you already.');
        return 'It is on its way to ' . city_name($x['b']) . '. ' . (nation_player($x['b']) ? 'They have two days to answer.' : 'You will hear in a few hours.');
    }]);
nation_say('ties_border', ['at' => 'ties', 'name' => 'Your border', 'line' => 'Shut or open it to residents of another city. Players walk through either way. A shut one opens by itself after four days. Once a day.', 'takes' => ['a' => 'city', 'b' => 'city', 'arg' => ['shut' => 'Shut it', 'open' => 'Open it']], 'who' => 'don',
    'bar' => function (array $x, int $userid): ?string {
        $d = nation_deal($x['a'], $x['b'], 'shut');
        $is = $d !== null && $d['a'] === $x['a'];
        return match (true) {
            $x['arg'] === 'open' && !$is => 'It is open.', $x['arg'] === 'shut' && $is => 'It is shut.',
            $x['arg'] === 'shut' && nation_player($x['b']) => 'A player is Don there. Their people are let through.',
            $x['arg'] === 'shut' && nation_said_today(['shut'], $x['a'], $userid) => 'The gatekeeper has moved that rope once today, and has asked to sit down.',
            default => null,                             // opening it again is always possible
        };
    },
    'do' => function (array $x, int $userid, int $now): string {
        if ($x['arg'] === 'open') {
            $line = nation_deal_line('deal_shut_over', $x['a'], $x['b'], "says/{$now}");
            nation_deal_end(nation_deal($x['a'], $x['b'], 'shut')['id'], 'lift', $line);
            return $line;
        }
        $line = nation_deal_line('deal_shut_on', $x['a'], $x['b'], "says/{$now}");
        nation_deal_begin('shut', $x['a'], $x['b'], 0, MCC_NATION_DEAL_DAYS['shut'], $line, $now) > 0 || string_no('It is shut.');
        return $line;
    }]);
nation_say('ties_letter', ['at' => 'ties', 'name' => 'Send a kind letter', 'line' => 'The two cities think a little better of each other for five days. Once a day.', 'takes' => ['a' => 'city', 'b' => 'city'], 'who' => 'don',
    'bar' => fn (array $x, int $userid): ?string => nation_said_today(['kind'], $x['a'], $userid) ? 'You have written one today. Two would look as if you wanted something.' : null,
    'do' => fn (array $x, int $userid, int $now): string => nation_deal_does('kind', $x['a'], $x['b'], [], $now)]);
