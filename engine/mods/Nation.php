<?php
declare(strict_types=1);

/**
 * LMCodes: cities that behave like countries (nations.php for everybody, staff_nations.php for an administrator). This is the part the others stand on:
 *
 *   Nation.php         how every two cities get on and why, the city's own standing, the clock, the levers and what a player may say
 *   NationTies.php     what the Dons do about each other: trade, tolls, embargoes, borders, pacts, debts and insults
 *   NationWar.php      a short war between two of them, the front, the refugees, the price and the peace
 *   NationLaws.php     what the government proposes, argues about and passes, and what it bends
 *   NationUnrest.php   protest, a general strike, a coup, and a city that votes to leave
 *   NationRising.php   those who want Old Man Harrow gone, and say so
 *   NationView.php     what all of it looks like
 *
 * HOW TWO CITIES GET ON is a sum anybody can read (nation_why()): what they have always thought of each other (`base`, from their numbers), what is so at the moment (`live`: their parties, what
 * is signed between them), and what has happened (v4_nation_marks), which wears off evenly until it is forgotten. The sum has a name: MCC_NATION_MOODS.
 *
 * PLAYERS. Residents fight, march, strike, flee and pay. Nothing here takes money, goods, health, a post, an office, a gang, a company or a train from a player; a city whose Don is a player
 * (nation_player()) is never made to do anything: it signs, leaves, fights and votes only by that player's own hand. What the public record says is what happened, and never who asked for it.
 *
 * MONEY. The only purses are the city funds (v4_hall_fund), tills, kitties and what residents have put by, and Old Man Harrow's vault. A dollar that leaves one arrives in another. A fund is never
 * taken under MCC_NATION_FLOOR, and the fund of a player's city is not touched at all. Whatever it is for, a city lets go of a tenth a day of what it holds over the floor, all of it together
 * (nation_room()), and of what it has borrowed on top of that when it gives it back.
 *
 * THE CLOCK. One house step. Each part (nation_part()) says when it wants to be called again, in v4_nation_clock, and the one that has waited longest is called, once, for a few milliseconds.
 * Everything runs while the residents stand still (their lock), so no two parts are ever at work at once. All of it goes by the time and nothing by how often it was looked at.
 *
 * Locks: a part's own rows first (a war, a law, a rising), then an office, companies by number, people by number, gangs by number, v4_big_pulse, v4_hall_fund by city, v4_nation_ties, v4_nation_city, and
 * v4_harrow* last.
 */
const MCC_NATION_EVERY = 45;                // seconds between two steps
const MCC_NATION_FLOOR = 10000;            // a city fund is never taken below this
const MCC_NATION_MOODS = [                  // from so many points: key => [from, what it is called, what it is like]
    'foe' => [-100, 'Cold war', 'They have stopped saying each other\'s names.'],
    'sour' => [-59, 'Sour', 'Letters are answered late, and in the third person.'],
    'even' => [-24, 'Correct', 'They nod.'],
    'warm' => [25, 'Friendly', 'The mayors know each other\'s dogs.'],
    'ally' => [60, 'Thick as thieves', 'And, on the whole, for the same reason.'],
];
const MCC_NATION_KEEP = 60 * 86400;         // how long a line of small news is kept. History stays
const MCC_NATION_TRADE = 24;                // the most all of this can add to or take from trade in one city (big_reasons())
const MCC_NATION_ANGER = 100;               // where a city's anger goes by itself, of a thousand

$GLOBALS['mcc_nation_parts'] ??= [];
$GLOBALS['mcc_nation_levers'] ??= [];
$GLOBALS['mcc_nation_says'] ??= [];

/* ---- what the other files hang on this one ---- */

/**
 * One part of it. $does:
 *   'step'    fn(int $now): int         does a small piece of what is due, and returns when it wants to be called again. Outside any transaction; the residents stand still
 *   'cards'   fn(bool $staff): array    what is going on, for the pages (nation_card()). At most four queries
 *   'past'    fn(bool $staff): array    what is over, as cards too, the latest first, twelve at most. At most two queries
 *   'trade'   fn(int $city): array      [[words, points], ...], why trade in a city is as it is. At most one query
 *   'live'    fn(): array               [[a, b, words, points], ...], what is so between two cities at the moment. At most two queries
 * All but 'step' may be left out.
 */
function nation_part(string $key, array $does): void
{
    $GLOBALS['mcc_nation_parts'][$key] = $does;
}

/**
 * Something the administrator can do on staff_nations.php. $l:
 *   'at'      which corner it stands in: ties, war, laws, unrest, rising
 *   'name', 'line'   what the button says, and a sentence about what it does and what it costs later
 *   'takes'   ['a' => 'city', 'b' => 'city', 'arg' => [key => words, ...], 'id' => 'hidden']: what the form asks for. 'a' and 'b' are cities, 'arg' a choice, 'id' a row that a card's button brings along
 *   'heavy'   true: asked twice
 *   'bar'     fn(array $args, bool $lock): ?string    why it cannot be done, or null. For the form, for the second look and again under the locks
 *   'plan'    fn(array $args): array     lines of plain text for the second look (heavy ones), optional
 *   'do'      fn(array $args, int $staff, int $now): string    does it, in the caller's transaction, and returns what he reads about it. string_no() undoes everything
 */
function nation_lever(string $key, array $l): void
{
    $GLOBALS['mcc_nation_levers'][$key] = $l + ['at' => 'ties', 'name' => $key, 'line' => '', 'takes' => [], 'heavy' => false, 'plan' => null];
}

/**
 * Something a player can say on nations.php. $s: 'at', 'name', 'line', 'takes' as above, 'who' => 'don' (a player who has the office in args['a']) or 'all', 'bar' fn(array $args, int $userid): ?string,
 * 'do' fn(array $args, int $userid, int $now): string, in the caller's transaction. It never costs or earns them anything.
 */
function nation_say(string $key, array $s): void
{
    $GLOBALS['mcc_nation_says'][$key] = $s + ['at' => 'ties', 'name' => $key, 'line' => '', 'takes' => [], 'who' => 'all'];
}

/** The arguments of a lever, whole numbers and short words only: ['a', 'b', 'id' => int, 'arg' => string]. */
function nation_args(array $args): array
{
    $n = fn (string $k): int => max(0, is_scalar($args[$k] ?? null) ? (int)$args[$k] : 0);
    $arg = is_string($args['arg'] ?? null) ? $args['arg'] : '';
    return ['a' => $n('a'), 'b' => $n('b'), 'id' => $n('id'), 'arg' => preg_match('/^[a-z0-9_:-]{0,24}$/', $arg) ? $arg : ''];
}

/** Whether what a form asks for is there at all, before anybody's own bar is asked. */
function nation_args_no(array $takes, array $args): ?string
{
    foreach (['a', 'b'] as $k) {
        if (isset($takes[$k]) && !isset(hall_state()[$args[$k]])) {
            return 'Pick a city.';
        }
    }
    if (isset($takes['a'], $takes['b']) && $args['a'] === $args['b']) {
        return 'It takes two cities.';
    }
    return isset($takes['arg']) && !isset($takes['arg'][$args['arg']]) ? 'Say what exactly.' : null;
}

/** Why a lever cannot be pulled, or null. */
function nation_bar(string $key, array $args, bool $lock = false): ?string
{
    $l = $GLOBALS['mcc_nation_levers'][$key] ?? null;
    if ($l === null) {
        return 'There is no such lever.';
    }
    $s = resident_settings();
    if (!$s['ready'] || $s['paused']) {
        return 'The residents are standing still. Set them going first, or nobody will notice.';
    }
    $args = nation_args($args);
    return nation_args_no($l['takes'], $args) ?? (isset($l['bar']) ? $l['bar']($args, $lock) : null);
}

/** Pull it. ['ok' => true, 'said'] or ['ok' => false, 'why']. The whole of it or nothing, while the residents stand still. The staff log has who; nobody else has. */
function nation_pull(string $key, array $args, int $staff): array
{
    global $db;
    $args = nation_args($args);
    return string_alone(function () use ($db, $key, $args, $staff): array {
        try {
            return $db->transaction(function () use ($key, $args, $staff): array {
                nation_fresh();                                        // in here, for a try that was undone may have left something behind
                if (($why = nation_bar($key, $args, true)) !== null) {
                    string_no($why);
                }
                $l = $GLOBALS['mcc_nation_levers'][$key];
                $said = $l['do']($args, $staff, time());
                $where = implode(' and ', array_map(city_name(...), array_filter([isset($l['takes']['a']) ? $args['a'] : 0, isset($l['takes']['b']) ? $args['b'] : 0])));
                function_exists('staff_log') && staff_log("Nations: {$l['name']}" . ($where !== '' ? ", {$where}" : '') . ($args['arg'] !== '' ? ", {$args['arg']}" : '') . ($args['id'] > 0 ? " (no. {$args['id']})" : ''));
                return ['ok' => true, 'said' => $said];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        } finally {
            nation_fresh();
        }
    }, ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']);
}

/** What a player says. ['ok' => true, 'said'] or ['ok' => false, 'why']. */
function nation_says(string $key, array $args, int $userid): array
{
    global $db;
    $args = nation_args($args);
    $s = $GLOBALS['mcc_nation_says'][$key] ?? null;
    if ($s === null) {
        return ['ok' => false, 'why' => 'Nobody asked.'];
    }
    return string_alone(function () use ($db, $s, $args, $userid): array {
        try {
            return $db->transaction(function () use ($s, $args, $userid): array {
                nation_fresh();
                $why = nation_args_no($s['takes'], $args);
                if ($why === null && $s['who'] === 'don' && hall_office($userid, $args['a']) === null) {
                    $why = 'Only the Don can say that.';
                }
                if (($why ??= isset($s['bar']) ? $s['bar']($args, $userid) : null) !== null) {
                    string_no($why);
                }
                return ['ok' => true, 'said' => $s['do']($args, $userid, time())];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        } finally {
            nation_fresh();
        }
    }, ['ok' => false, 'why' => 'There is a queue at the counter. Try again in a moment.']);
}

/** Whatever is kept for the request is read again when it is next asked for, and the settings at once: they were read when the page began, which may be long before it was its turn. */
function nation_fresh(): void
{
    global $db, $set;
    $now = array_column($db->all("SELECT `conf_name`, `conf_value` FROM `settings` WHERE `conf_name` IN ('engine_nation_out', 'engine_nation_unrest', 'engine_nation_laws')"), 'conf_value', 'conf_name');
    foreach (['engine_nation_out', 'engine_nation_unrest', 'engine_nation_laws'] as $name) {
        $set[$name] = (string)($now[$name] ?? '');
    }
    hall_state(true);
    strings_on(true);
    $GLOBALS['mcc_nation_kept'] = [];
}

/** Read once in a request: nation_kept('wars', fn () => ...). nation_fresh() forgets it. */
function nation_kept(string $key, callable $read): mixed
{
    $GLOBALS['mcc_nation_kept'] ??= [];
    if (!array_key_exists($key, $GLOBALS['mcc_nation_kept'])) {
        $GLOBALS['mcc_nation_kept'][$key] = $read();
    }
    return $GLOBALS['mcc_nation_kept'][$key];
}

/* ---- a city ---- */

/** Whether a player has the office there: then nobody decides anything for that city but them. No query of its own. */
function nation_player(int $city): bool
{
    $c = hall_state()[$city] ?? null;
    return $c !== null && $c['don'] > 0 && !resident_named($c['don_name']);
}

/** The resident who has the office there, or null: ['who', 'name', 'temper', 'trade', 'party', 'clout', 'loyal' => to Old Man Harrow or null]. One query for all of them. */
function nation_don(int $city): ?array
{
    global $db;
    $all = nation_kept('dons', function () use ($db): array {
        $dons = [];
        foreach (hall_state() as $id => $c) {
            $c['don'] > 0 && resident_named($c['don_name']) && $dons[$c['don']] = $id;
        }
        $out = [];
        foreach ($dons ? $db->all("SELECT `r`.`userid`, `r`.`temper`, `r`.`trade`, COALESCE(`s`.`clout`, 0) AS `clout`, `h`.`loyal` FROM `v4_residents` AS `r` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid`
            LEFT JOIN `v4_harrow_payers` AS `h` ON `h`.`kind` = 'man' AND `h`.`id` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`userid` IN (" . implode(', ', array_keys($dons)) . ')') : [] as $r) {
            $city = $dons[(int)$r['userid']];
            $c = hall_state()[$city];
            $out[$city] = ['who' => (int)$r['userid'], 'name' => resident_plain($c['don_name']), 'temper' => (string)$r['temper'], 'trade' => (string)$r['trade'], 'party' => (string)$c['term']['party'], 'clout' => (int)$r['clout'], 'loyal' => $r['loyal'] === null ? null : (int)$r['loyal']];
        }
        return $out;
    });
    return $all[$city] ?? null;
}

/** Every city's standing: city => ['anger' => 0 to 1000, 'out_since', 'out_until']. One query. */
function nation_cities(): array
{
    global $db;
    return nation_kept('cities', function () use ($db): array {
        $out = array_fill_keys(array_keys(hall_state()), ['anger' => MCC_NATION_ANGER, 'out_since' => 0, 'out_until' => 0, 'spent' => 0, 'spent_day' => 0]);
        foreach ($db->all('SELECT * FROM `v4_nation_city`') as $r) {
            isset($out[(int)$r['city']]) && $out[(int)$r['city']] = ['anger' => (int)$r['anger'], 'out_since' => (int)$r['out_since'], 'out_until' => (int)$r['out_until'], 'spent' => (int)$r['spent'], 'spent_day' => (int)$r['spent_day']];
        }
        return $out;
    });
}

/** People there are angrier by so much, or less. It goes back to MCC_NATION_ANGER by itself, a tenth of the way every six hours. In the caller's transaction. */
function nation_anger(int $city, int $by): void
{
    global $db;
    $db->exec('INSERT INTO `v4_nation_city` (`city`, `anger`, `at`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `anger` = GREATEST(0, LEAST(1000, `anger` + ?))', [$city, max(0, min(1000, MCC_NATION_ANGER + $by)), time(), $by]);
    unset($GLOBALS['mcc_nation_kept']['cities']);
}

/** Whether a city has left the union: no seat at the Dons' table and no law of theirs, and its Don keeps the office. From a setting: no query, so HallTable.php can ask on any page. */
function nation_out(int $city, ?int $now = null): bool
{
    global $set;
    $out = json_decode((string)($set['engine_nation_out'] ?? ''), true);
    return is_array($out) && (int)($out[$city] ?? 0) > ($now ?? time());
}

/** It leaves until $until, or comes back with 0. In the caller's transaction, which goes on to dons_hold(). */
function nation_out_set(int $city, int $until, int $now): void
{
    global $db;
    $db->exec('INSERT INTO `v4_nation_city` (`city`, `out_since`, `out_until`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `out_since` = VALUES(`out_since`), `out_until` = VALUES(`out_until`)', [$city, $until > 0 ? $now : 0, $until, $now]);
    unset($GLOBALS['mcc_nation_kept']['cities']);
    $out = array_filter(array_map(fn (array $c): int => $c['out_until'], nation_cities()), fn (int $u): bool => $u > $now);
    setting_put('engine_nation_out', $out ? (string)json_encode($out) : '');
}

/** What a city could spend on this today: what its fund holds over the floor. Nothing where a player is Don. */
function nation_purse(int $city): int
{
    return nation_player($city) ? 0 : max(0, (int)(hall_state()[$city]['fund'] ?? 0) - MCC_NATION_FLOOR);
}

/** Which day it is for a city's purse: the clock's own time while a part is at work. */
function nation_day(): int
{
    return intdiv($GLOBALS['mcc_nation_now'] ?? time(), 86400);
}

/** What of that it will still let go of today, over all the parts together. */
function nation_room(int $city): int
{
    $c = nation_cities()[$city] ?? null;
    $spent = $c !== null && $c['spent_day'] === nation_day() ? $c['spent'] : 0;
    return nation_player($city) ? 0 : max(0, intdiv(nation_purse($city) + $spent, 10) - $spent);
}

/** It has let go of so much. In the caller's transaction. */
function nation_spent(int $city, int $money): void
{
    global $db;
    $db->exec('INSERT INTO `v4_nation_city` (`city`, `at`, `spent`, `spent_day`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `spent` = IF(`spent_day` = VALUES(`spent_day`), `spent`, 0) + VALUES(`spent`), `spent_day` = VALUES(`spent_day`)', [$city, time(), $money, nation_day()]);
    unset($GLOBALS['mcc_nation_kept']['cities']);
    hall_state(true);
}

/** Money from one city's fund to another's. Whether it went: never under the floor, never out of a player's city, never more than is left for the day unless it is $owed. In the caller's transaction. */
function nation_pays(int $from, int $to, int $money, bool $owed = false): bool
{
    global $db;
    if ($money <= 0 || $from === $to || nation_player($from) || !isset(hall_state()[$to]) || (!$owed && $money > nation_room($from))) {
        return false;
    }
    $cities = [$from, $to];
    sort($cities);
    $db->all('SELECT `city` FROM `v4_hall_fund` WHERE `city` IN (?, ?) ORDER BY `city` FOR UPDATE', $cities);
    if ($db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` - ? WHERE `city` = ? AND `balance` >= ?', [$money, $from, $money + MCC_NATION_FLOOR]) !== 1) {
        return false;
    }
    $db->exec('INSERT INTO `v4_hall_fund` (`city`, `balance`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `balance` = `balance` + VALUES(`balance`)', [$to, $money]);
    $owed || nation_spent($from, $money);
    return true;
}

/**
 * The city orders something from the residents' companies in it: out of the fund and into up to $n tills, evenly. Returns what was spent, 0 when there was nobody to buy from or nothing to buy with.
 * In the caller's transaction, before anybody or anything after companies in the order of locks is held.
 */
function nation_buys(int $city, int $money, string $what, int $n = 5): int
{
    global $db;
    $money = min($money, nation_room($city));
    if ($money <= 0 || nation_player($city)) {
        return 0;
    }
    $firms = [];
    foreach ($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' AND `city` = ? ORDER BY CRC32(CONCAT(`id`, '/', ?)) LIMIT " . max(1, min(12, $n)), [$city, intdiv(time(), 3600)]) as $r) {
        $firms[] = (int)$r['id'];
    }
    sort($firms);
    $firms = array_values(array_filter(array_map(big_firm(...), $firms)));
    $each = $firms ? intdiv($money, count($firms)) : 0;
    if ($each < 1 || $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` - ?, `spent` = `spent` + ? WHERE `city` = ? AND `balance` >= ?', [$each * count($firms), $each * count($firms), $city, $each * count($firms) + MCC_NATION_FLOOR]) !== 1) {
        return 0;
    }
    foreach ($firms as $f) {
        $f['till'] += $each;
        firm_book($f['id'], ['other' => $each]);
        firm_note($f['id'], ["The city has bought {$what} from us, for $" . number_format($each) . '.']);
        firm_save($f);
    }
    nation_spent($city, $each * count($firms));
    return $each * count($firms);
}

/* ---- two cities ---- */

/** [the smaller number, the larger]: how a pair is written everywhere. */
function nation_pair(int $a, int $b): array
{
    return $a < $b ? [$a, $b] : [$b, $a];
}

/** What a sum is called. */
function nation_mood(int $score): string
{
    $mood = 'foe';
    foreach (MCC_NATION_MOODS as $key => [$from]) {
        $mood = $score >= $from ? $key : $mood;
    }
    return $mood;
}

/** What it is called after having been called $was: a point or two over the line is not a change of heart. */
function nation_turns(string $was, int $score): string
{
    $at = array_flip(array_keys(MCC_NATION_MOODS));
    [$up, $down] = [nation_mood($score - 2), nation_mood($score + 2)];
    return $at[$up] > $at[$was] ? $up : ($at[$down] < $at[$was] ? $down : $was);
}

/** Every pair: "a/b" => ['a', 'b', 'score', 'was' => a day ago, 'mood', 'since', 'base', 'live' => [[words, points], ...]]. One query, kept for the request. */
function nation_ties(): array
{
    global $db;
    return nation_kept('ties', function () use ($db): array {
        $out = [];
        foreach ($db->all('SELECT * FROM `v4_nation_ties` ORDER BY `a`, `b`') as $r) {
            $out["{$r['a']}/{$r['b']}"] = ['a' => (int)$r['a'], 'b' => (int)$r['b'], 'score' => (int)$r['score'], 'was' => (int)$r['was'], 'mood' => (string)$r['mood'], 'since' => (int)$r['since'], 'base' => (int)$r['base'], 'live' => json_decode((string)$r['live'], true) ?: []];
        }
        return $out;
    });
}

function nation_tie(int $a, int $b): array
{
    [$a, $b] = nation_pair($a, $b);
    return nation_ties()["{$a}/{$b}"] ?? ['a' => $a, 'b' => $b, 'score' => 0, 'was' => 0, 'mood' => 'even', 'since' => 0, 'base' => 0, 'live' => []];
}

/** What two cities have always thought of each other. It follows from who they are, and never changes. -18 to 18. */
function nation_base(int $a, int $b): int
{
    [$a, $b] = nation_pair($a, $b);
    return crc32("neighbours/{$a}/{$b}") % 37 - 18;
}

/** What a mark still counts for. */
function nation_worn(int $points, int $at, int $until, int $now): int
{
    return $now >= $until ? 0 : (int)round($points * ($until - max($at, $now)) / max(1, $until - $at));
}

/**
 * Something has happened between two cities that counts for so many points, up to 60 either way, and is forgotten in $days. $line: plain text, a whole sentence without a full stop, that may be read by anybody.
 * It is counted at once. In the caller's transaction.
 */
function nation_mark(int $a, int $b, string $kind, int $points, string $line, float $days = 7, int $staff = 0): void
{
    global $db;
    [$a, $b] = nation_pair($a, $b);
    if ($a === $b || $points === 0) {
        return;
    }
    $now = time();
    $db->insert('v4_nation_marks', ['a' => $a, 'b' => $b, 'kind' => substr($kind, 0, 12), 'points' => max(-60, min(60, $points)), 'line' => substr($line, 0, 200), 'at' => $now, 'until' => $now + max(3600, (int)round($days * 86400)), 'staff' => $staff]);
    nation_count($now, $a, $b);
}

/** Why two cities get on as they do: [[words, points, since or 0, kind, id of the mark or 0], ...], the weightiest first. The sum of it is their score. One query. */
function nation_why(int $a, int $b, ?int $now = null): array
{
    global $db;
    $now ??= time();
    [$a, $b] = nation_pair($a, $b);
    $t = nation_tie($a, $b);
    $why = [];
    $t['base'] !== 0 && $why[] = [$t['base'] > 0 ? 'They have always got on, and nobody remembers why' : 'They never could stand each other, and nobody remembers why', $t['base'], 0, 'base', 0];
    foreach ($t['live'] as [$words, $points]) {
        $why[] = [(string)$words, (int)$points, 0, 'live', 0];
    }
    foreach ($db->all('SELECT * FROM `v4_nation_marks` WHERE `a` = ? AND `b` = ? AND `until` > ? ORDER BY `id` DESC LIMIT 60', [$a, $b, $now]) as $m) {
        $n = nation_worn((int)$m['points'], (int)$m['at'], (int)$m['until'], $now);
        $n !== 0 && $why[] = [(string)$m['line'], $n, (int)$m['at'], (string)$m['kind'], (int)$m['id']];
    }
    usort($why, fn (array $x, array $y): int => abs($y[1]) <=> abs($x[1]));
    return $why;
}

/** Count again how they get on: these two, or everybody. A mood that has changed is written down, and said out loud when it matters. */
function nation_count(int $now, int $a = 0, int $b = 0): void
{
    global $db;
    unset($GLOBALS['mcc_nation_kept']['ties']);
    $one = $a > 0;
    $sum = [];
    foreach ($db->all('SELECT `a`, `b`, `points`, `at`, `until` FROM `v4_nation_marks` WHERE `until` > ?' . ($one ? ' AND `a` = ? AND `b` = ?' : ''), $one ? [$now, $a, $b] : [$now]) as $m) {
        $sum["{$m['a']}/{$m['b']}"] = ($sum["{$m['a']}/{$m['b']}"] ?? 0) + nation_worn((int)$m['points'], (int)$m['at'], (int)$m['until'], $now);
    }
    $live = [];
    if (!$one) {
        foreach ($GLOBALS['mcc_nation_parts'] as $p) {
            foreach (isset($p['live']) ? $p['live']() : [] as [$x, $y, $words, $points]) {
                [$x, $y] = nation_pair((int)$x, (int)$y);
                $live["{$x}/{$y}"][] = [substr((string)$words, 0, 160), (int)$points];
            }
        }
        $cities = array_keys(hall_state());
        sort($cities);
        $new = [];
        foreach ($cities as $i => $x) {
            foreach (array_slice($cities, $i + 1) as $y) {
                isset(nation_ties()["{$x}/{$y}"]) || $new[] = "({$x}, {$y}, " . nation_base($x, $y) . ", {$now}, {$now})";
            }
        }
        if ($new) {
            $db->exec('INSERT IGNORE INTO `v4_nation_ties` (`a`, `b`, `base`, `since`, `at`) VALUES ' . implode(', ', $new));
            unset($GLOBALS['mcc_nation_kept']['ties']);
        }
        if ($cities && array_filter(nation_ties(), fn (array $t): bool => !isset(hall_state()[$t['a']], hall_state()[$t['b']]))) {      // a city has been taken off the map
            $in = implode(', ', array_map(intval(...), $cities));
            $db->exec("DELETE FROM `v4_nation_ties` WHERE `a` NOT IN ({$in}) OR `b` NOT IN ({$in})");
            unset($GLOBALS['mcc_nation_kept']['ties']);
        }
    }
    $rows = [];
    $turned = [];
    foreach ($one ? array_intersect_key(nation_ties(), ["{$a}/{$b}" => 1]) : nation_ties() as $key => $t) {
        $now_live = $one ? $t['live'] : array_slice($live[$key] ?? [], 0, 6);
        $score = max(-100, min(100, $t['base'] + array_sum(array_column($now_live, 1)) + ($sum[$key] ?? 0)));
        $mood = nation_turns($t['mood'], $score);
        if ($score !== $t['score'] || $mood !== $t['mood'] || $now_live !== $t['live']) {
            $rows[] = [$t['a'], $t['b'], (string)json_encode($now_live), $score, $mood, $mood === $t['mood'] ? $t['since'] : $now, $now];
            $mood !== $t['mood'] && $turned[] = [$t['a'], $t['b'], $t['mood'], $mood];
        }
    }
    foreach (array_chunk($rows, 50) as $some) {
        $db->exec('INSERT INTO `v4_nation_ties` (`a`, `b`, `live`, `score`, `mood`, `since`, `at`) VALUES ' . implode(', ', array_fill(0, count($some), '(?, ?, ?, ?, ?, ?, ?)'))
            . ' ON DUPLICATE KEY UPDATE `live` = VALUES(`live`), `score` = VALUES(`score`), `mood` = VALUES(`mood`), `since` = VALUES(`since`), `at` = VALUES(`at`)', array_merge(...$some));
    }
    unset($GLOBALS['mcc_nation_kept']['ties']);
    foreach ($turned as [$x, $y, $was, $is]) {
        $line = strtr(nation_line("mood_{$is}", "{$x}/{$y}/{$now}"), ['{a}' => city_name($x), '{b}' => city_name($y)]);
        nation_log("mood", $line, $x, $y, in_array($is, ['foe', 'ally'], true) ? 2 : 1);
    }
}

/* ---- words and the record ---- */

/** Every file in engine/nation/ gives [key => [lines]]. One of them, always the same for the same $seed. */
function nation_line(string $key, string $seed, array $with = []): string
{
    static $words = null;
    if ($words === null) {
        $words = [];
        foreach (glob(dirname(__DIR__) . '/nation/*.php') ?: [] as $f) {
            $words += require $f;
        }
    }
    $all = $words[$key] ?? [$key];
    return strtr($all[crc32($seed) % count($all)], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with)));
}

/**
 * Something has happened that anybody may read: plain text, whole sentences. $weight: 1 only on nations.php, 2 in the city's record as well (power.php), 3 on the Wire too, for what a whole city would talk about.
 * No more than a few 3s a day out of any one part. It says what happened, never who asked for it. In the caller's transaction or not.
 */
function nation_log(string $kind, string $line, int $a = 0, int $b = 0, int $weight = 1, int $money = 0): void
{
    global $db;
    $db->insert('v4_nation_log', ['at' => time(), 'kind' => substr($kind, 0, 12), 'a' => $a, 'b' => $b, 'line' => substr($line, 0, 255), 'weight' => $weight, 'money' => $money]);
    if ($weight >= 3) {
        string_tell(substr($kind, 0, 12), $line, $a, $money);
    } elseif ($weight === 2) {
        power_note('city', substr($kind, 0, 12), $line, ['weight' => 2, 'city' => $a, 'amount' => $money]);
    }
}

/** The latest lines, about one city or two or all: [['at', 'kind', 'a', 'b', 'line', 'weight', 'money'], ...]. One query. */
function nation_news(int $n = 30, int $a = 0, int $b = 0): array
{
    global $db;
    $n = max(1, min(100, $n));
    $cols = '`id`, `at`, `kind`, `a`, `b`, `line`, `weight`, `money`';
    return match (true) {
        $a > 0 && $b > 0 => $db->all("SELECT {$cols} FROM `v4_nation_log` WHERE (`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?) ORDER BY `id` DESC LIMIT {$n}", [$a, $b, $b, $a]),
        $a > 0 => $db->all("(SELECT {$cols} FROM `v4_nation_log` WHERE `a` = ? ORDER BY `id` DESC LIMIT {$n}) UNION (SELECT {$cols} FROM `v4_nation_log` WHERE `b` = ? ORDER BY `id` DESC LIMIT {$n}) ORDER BY `id` DESC LIMIT {$n}", [$a, $a]),
        default => $db->all("SELECT {$cols} FROM `v4_nation_log` ORDER BY `id` DESC LIMIT {$n}"),
    };
}

/**
 * One thing that is going on, for the pages. Everything is plain text; the page escapes it. 'id', 'at' => corner (ties, war, laws, unrest, rising), 'title', 'tag' => a word or two, 'tone' => good, bad or even, 'line' => a sentence or two,
 * 'cities' => [city, ...], 'when' => a time, 'facts' => [[what, how much], ...], 'why' => [[words, points], ...], 'bar' => ['left' => words, 'right' => words, 'at' => 0 to 100] or null,
 * 'levers' => [[lever, args, what the button says], ...] for staff, 'says' => [[key, args, what the button says], ...] for players, 'list' => [[name, note], ...] people or cities by name.
 */
function nation_card(array $c): array
{
    return $c + ['id' => 0, 'at' => 'ties', 'title' => '', 'tag' => '', 'tone' => 'even', 'line' => '', 'cities' => [], 'when' => 0, 'facts' => [], 'why' => [], 'bar' => null, 'levers' => [], 'says' => [], 'list' => []];
}

/** Every part's cards, or one's. $what: cards or past. */
function nation_cards(bool $staff, string $what = 'cards', string $part = ''): array
{
    $out = [];
    foreach ($GLOBALS['mcc_nation_parts'] as $key => $p) {
        if (isset($p[$what]) && ($part === '' || $part === $key)) {
            array_push($out, ...array_map(nation_card(...), $p[$what]($staff)));
        }
    }
    return $out;
}

/* ---- what it does to trade ---- */

/** For big_reasons(): why trade in a city is as it is, as far as it is about other cities. All of it together never more than MCC_NATION_TRADE either way. */
function nation_reasons(int $city): array
{
    return nation_kept("trade/{$city}", function () use ($city): array {
        $why = [];
        foreach ($GLOBALS['mcc_nation_parts'] as $p) {
            array_push($why, ...(isset($p['trade']) ? $p['trade']($city) : []));
        }
        $why = array_values(array_filter($why, fn (array $w): bool => (int)$w[1] !== 0));
        $sum = array_sum(array_column($why, 1));
        if (abs($sum) > MCC_NATION_TRADE) {
            $why = array_values(array_filter(array_map(fn (array $w): array => [$w[0], (int)($w[1] * MCC_NATION_TRADE / abs($sum))], $why), fn (array $w): bool => $w[1] !== 0));
        }
        return $why;
    });
}

/** How much of that is against trade, as points from nought down. A company with a player in it is spared bad times that need this to be bad, and a boom that players are paid more in is not taken away by it (BigMoneyCity.php). */
function nation_weighs(int $city): int
{
    return array_sum(array_filter(array_column(nation_reasons($city), 1), fn (int $n): bool => $n < 0));
}

/** Whether bad times that are on in a city came with something cities did to each other. They can outlast it by days, and whatever a player is spared they are spared until the end of them. It is written down with the reasons (big_pulse_take()), so it costs nothing to ask. */
function nation_slump(int $city): bool
{
    $p = big_pulse($city);
    return $p['state'] === 'slump' && !empty($p['why'][0][2]);
}

/* ---- the clock ---- */

/** A part wants to be called at this time at the latest: for a lever or a player's word that sets something going. In the caller's transaction. */
function nation_wake(string $part, int $at): void
{
    global $db;
    $db->exec('INSERT INTO `v4_nation_clock` (`part`, `next`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `next` = LEAST(`next`, VALUES(`next`))', [$part, $at]);
}

/** Whether there is anything to do. One query. */
function nation_due(?int $now = null): bool
{
    global $db;
    $now ??= time();
    $n = $db->row('SELECT COUNT(*) AS `n`, COALESCE(SUM(`next` <= ?), 0) AS `due` FROM `v4_nation_clock`', [$now]);
    return (int)$n['due'] > 0 || (int)$n['n'] < count($GLOBALS['mcc_nation_parts']);
}

/** Call the part that has waited longest. Returns its key, or ''. Something that goes wrong puts that part off for ten minutes, or a minute and a half when somebody held a row, and leaves the others alone. */
function nation_step(?int $now = null): string
{
    global $db;
    $now ??= time();
    $next = array_map(intval(...), array_column($db->all('SELECT `part`, `next` FROM `v4_nation_clock`'), 'next', 'part'));
    $late = [];
    foreach (array_keys($GLOBALS['mcc_nation_parts']) as $key) {
        ($next[$key] ?? 0) <= $now && $late[$key] = $next[$key] ?? 0;
    }
    if (!$late) {
        return '';
    }
    asort($late);
    $key = (string)array_key_first($late);
    nation_fresh();
    $GLOBALS['mcc_nation_now'] = $now;
    try {
        $at = max($now + 30, $GLOBALS['mcc_nation_parts'][$key]['step']($now));
    } catch (DomainException) {                                        // it is not so any more
        $at = $now + 300;
    } catch (Throwable $e) {
        $held = str_starts_with($e->getMessage(), '1205') || str_starts_with($e->getMessage(), '1213');
        $held || error_log("Residents: nations: {$key}: " . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
        $at = $now + ($held ? 90 : 600);
    } finally {
        unset($GLOBALS['mcc_nation_now']);
        nation_fresh();
    }
    $db->exec('INSERT INTO `v4_nation_clock` (`part`, `next`, `last`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `next` = VALUES(`next`), `last` = VALUES(`last`)', [$key, $at, $now]);
    return $key;
}

/** The hour: everybody's sum again, tempers cool, and what is long over goes. */
function nation_hour(int $now): int
{
    global $db;
    $today = intdiv($now, 86400);
    $db->transaction(function () use ($db, $now, $today): void {
        $last = (int)$db->value("SELECT `last` FROM `v4_nation_clock` WHERE `part` = 'count'", [], 0);
        intdiv($last, 86400) !== $today && $db->exec('UPDATE `v4_nation_ties` SET `was` = `score`');
        nation_count($now);
        // a tenth of the way every six hours, however long nobody looked: once
        $db->exec('UPDATE `v4_nation_city` SET `anger` = `anger` + IF(`anger` > ?, -CEIL((`anger` - ?) / 10), CEIL((? - `anger`) / 10)), `at` = ? WHERE `at` <= ? AND `anger` <> ?', [MCC_NATION_ANGER, MCC_NATION_ANGER, MCC_NATION_ANGER, $now, $now - 6 * 3600, MCC_NATION_ANGER]);
    });
    $db->exec('DELETE FROM `v4_nation_marks` WHERE `until` < ? LIMIT 500', [$now - 86400]);
    $db->exec('DELETE FROM `v4_nation_log` WHERE `at` < ? AND `weight` < 3 LIMIT 500', [$now - MCC_NATION_KEEP]);
    return $now + 3600;
}

nation_part('count', ['step' => nation_hour(...)]);
resident_house_step('nations', MCC_NATION_EVERY, function (array &$m): void {
    nation_step();
}, fn (array $m): bool => nation_due());
