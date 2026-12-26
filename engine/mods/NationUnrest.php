<?php
declare(strict_types=1);

/**
 * LMCodes: what a city does when it has had enough: it marches, it strikes, somebody tries to take the office in the night, or it votes to leave the union.
 *
 * ANGER (v4_nation_city.anger, 0 to 1000). Every six hours each city counts what it has against its Don and the rest of the world (nation_unrest_causes()): bad trade, a large cut, Old Man Harrow, a war, a toll, a promise that was broken.
 * Every cause weighs so many points and the sum of them is added; a public work, a boom and a cut that has come down count the other way. The core lets a tenth of all anger go in the same time, so a city whose causes add up to 25
 * is on its way to 350 and gets there in a week or so. The causes are kept (v4_nation_grudge.why), so the page can say them.
 *
 *   protest   from about 270   a leader, a crowd and one demand. The Don gives in, talks, waits or sends the police, by temper, party and purse, and each of the four is paid for later: whoever has got something comes back sooner, a promise has
 *                              to be kept in two days, waiting tires both, and the police leave a grudge for five days
 *   strike    from about 420   a day or two, in one city or many. Trade is worse, Old Man Harrow's man comes back with an empty bag (nation_street()), and the Don counts for less. Ends with something given or with nothing
 *   coup      from about 480   and only where the Don is weak (nation_unrest_weak()). A plotter and a few backers, a day of whispers, a count of heads and a night. The odds are a sum anybody on the staff page can read (nation_coup_odds())
 *   leave     from about 400, or where most of the others cannot stand them: a day of argument, then every resident votes. A city that is out has no chair at the Dons' table and no law of theirs, for about a week
 *
 * PLAYERS. A city whose Don is a player has none of this: nothing begins there, it is not counted, and when a player takes the office in the middle, what is on ends quietly and a city that was out is back (nation_unrest_yield()).
 * No plot is ever against a Don a player stands behind, or one whose fall could bring down a government with a player in it, nor while an election has been called, nor in the last day of a week. Nobody is locked up whom a player counts on
 * (nation_unrest_free()). The police only really go round where that touches nothing of a player's (nation_unrest_police_bar()). Whoever comes to hold the office in the night keeps the policy and what players pay of the cut, or less.
 * A player may carry a sign or speak for calm, once for each event, and gains and loses nothing by it.
 *
 * MONEY. Only out of the fund of the city itself, for a public work or for something bought from the companies there: at most a tenth of what it holds over the floor in a day (nation_unrest_room()).
 *
 * WHAT IS DECIDED BY CHANCE is decided by crc32 of numbers that are written down, so the page and the clock agree. An event does one thing each time it is due, and the next follows from now: a week in which nobody looked is one step.
 *
 * In v4_nation_unrest: `slot` "city:3" while something is on there, "out:3" while it is out (unique). `phase`: march, talks, waits, police; on; whisper, count, night; ballot, out. `st`: 'why' => what decided the Don, 'said', 'ask', and by kind
 * 'backers', 'yes', 'no', 'claims', 'left'. In v4_nation_grudge.st: words => until when they count (gave, martyrs, broken, lost, beaten, taken, strong, soft, stirred), 'rest' => [kind => not before], 'promise', 'tax', 'war', 'spent' => [day, money].
 *
 * Locks: the event, then as in the head of Nation.php.
 */
const MCC_UNREST_EVERY = 6 * 3600;                                      // between two counts of what a city has against anybody
const MCC_UNREST_LOOK = 300;                                            // seconds between two looks when nothing is due: whether a player has taken an office
const MCC_UNREST_AT = ['protest' => 270, 'strike' => 420, 'coup' => 480, 'leave' => 400];
const MCC_UNREST_AGAIN = 250;                                           // a city that has got something by shouting shouts from here
const MCC_UNREST_REST = ['protest' => 3 * 86400, 'strike' => 6 * 86400, 'coup' => 10 * 86400, 'leave' => 14 * 86400];
const MCC_UNREST_SOUR = -20;                                            // how they get on with the others on average, for a city to think of leaving although it is not that angry
const MCC_UNREST_JOIN = [500, 3, 10 * 86400];                           // others strike along from so much anger, if there are so many of them, and not again for so long
const MCC_UNREST_STREET = 40;                                           // percent of the street that Old Man Harrow has from a city on strike
const MCC_UNREST_OUT = 50;                                              // ...and from one that has left
const MCC_UNREST_TRADE = ['protest' => -4, 'strike' => -16, 'out' => -6];
const MCC_UNREST_TURN = 86400;                                          // what is due longer ago than this has blown over
const MCC_UNREST_ASKS = ['cut' => 'a smaller cut for the Hall', 'work' => 'something built for once', 'peace' => 'an end to the war', 'toll' => 'an end to the toll', 'law' => 'a law taken back'];
/** What each way out is worth to a Don: by temper, by party. */
const MCC_UNREST_MINDS = [
    'give' => ['kind' => 14, 'nervy' => 12, 'sly' => 2, 'cold' => -2, 'hot' => -8, 'proud' => -14, 'lamp' => 8, 'rate' => 5, 'gate' => -8],
    'talks' => ['sly' => 12, 'kind' => 8, 'cold' => 6, 'nervy' => 4, 'proud' => -4, 'hot' => -8, 'rate' => 4, 'door' => 5],
    'waits' => ['cold' => 10, 'proud' => 8, 'nervy' => 2, 'hot' => -6, 'kind' => -8, 'door' => 3],
    'police' => ['hot' => 16, 'proud' => 6, 'cold' => 4, 'kind' => -20, 'nervy' => -2, 'gate' => 12, 'bell' => 5, 'door' => -8, 'lamp' => -14],
];
const MCC_UNREST_TEMPERS = ['kind' => 'They cannot bear to be shouted at', 'nervy' => 'They have not slept since it began', 'sly' => 'They would sooner be clever than right', 'cold' => 'They have looked at the clock, and not at the crowd', 'hot' => 'They have already broken a chair', 'proud' => 'They do not bend, and have said so on a box'];
const MCC_UNREST_KEEPS = ['kind' => 90, 'proud' => 85, 'cold' => 70, 'nervy' => 55, 'hot' => 50, 'sly' => 35];      // how many in a hundred of them keep a promise
const MCC_UNREST_STAY = ['proud' => 10, 'hot' => 8, 'sly' => 3, 'cold' => -4, 'kind' => -6, 'nervy' => -10];         // how a temper takes to leaving, in points of a hundred
const MCC_UNREST_COUP = [5, 90];                                        // the odds are never under or over this
/** From so much anger: what people say. */
const MCC_UNREST_WORDS = [0 => 'Content, and suspicious about it', 200 => 'Grumbling', 350 => 'Angry', 500 => 'Very angry', 700 => 'Counting heads', 850 => 'Past talking to'];

/* ---- what others ask ---- */

/** Percent of what Old Man Harrow would have had from the street of a city that he has (Harrow.php): less where they have left or are on strike, and where a law says so (NationLaws.php). No query: it is all in settings. */
function nation_street(int $city, ?int $now = null): int
{
    $has = nation_out($city, $now) ? MCC_UNREST_OUT : 100;
    (nation_unrest_told()['strike'][$city] ?? 0) > ($now ?? time()) && $has = intdiv($has * MCC_UNREST_STREET, 100);
    return function_exists('nation_law_street') ? intdiv($has * nation_law_street($city), 100) : $has;
}

/** Whether the police are in a city because its Don sent for them against a crowd. No query. */
function nation_police(int $city, ?int $now = null): bool
{
    return (nation_unrest_told()['police'][$city] ?? 0) > ($now ?? time());
}

/** What is on, the oldest first, in one city or in all: rows as nation_unrest_unpack() has them. Nothing where a player is Don. One query, kept for the request. */
function nation_unrest(int $city = 0): array
{
    return array_values(array_filter(nation_unrest_all(), fn (array $e): bool => ($city === 0 || $e['city'] === $city) && !nation_player($e['city'])));
}

/** The people of a city march, with $about on the sign (cut, work, peace, toll, law, or '' for whatever weighs most). The number of the event, or 0 when it cannot be. In the caller's transaction or not. */
function nation_protest_start(int $city, string $about, int $now): int
{
    global $db;
    if (nation_unrest_bar($city) !== null) {
        return 0;
    }
    $about = nation_unrest_demand($city, $about);
    return (int)$db->transaction(function () use ($city, $about, $now): int {
        $anger = nation_cities()[$city]['anger'] ?? MCC_NATION_ANGER;
        $size = max(12, intdiv(nation_unrest_homes($city) * max(200, $anger) * (function_exists('nation_law_protest') ? nation_law_protest($city) : 100), 400000));
        $face = nation_unrest_face($city, "sign/{$city}/{$now}");
        $id = nation_unrest_put(['city' => $city, 'kind' => 'protest', 'phase' => 'march', 'about' => $about, 'size' => $size, 'next' => $now + 3 * 3600 + crc32("answer/{$city}/{$now}") % 7200, 'ends' => $now + 86400] + $face, $now);
        nation_log('protest', nation_line('unrest_march', "march/{$id}", ['n' => number_format($size), 'who' => $face['name'], 'ask' => MCC_UNREST_ASKS[$about], 'city' => city_name($city)]), $city, 0, 2);
        return $id;
    });
}

/** A city remembers something for so many days: martyrs, broken (a promise), lost (a war), beaten (a strike that got nothing), taken (the office, at night), stirred. In the caller's transaction. Nothing where a player is Don. */
function nation_unrest_flag(int $city, string $what, float $days, int $now): void
{
    if (!nation_player($city) && isset(hall_state()[$city])) {
        nation_grudge_keep($city, [$what => $now + (int)round($days * 86400)]);
    }
}

/** What a city has against anybody, as it was last counted: [[words, points], ...], the weightiest first. What there is to say under its anger. */
function nation_anger_why(int $city): array
{
    return nation_player($city) ? [] : array_map(fn (array $w): array => [(string)$w[0], (int)$w[1]], nation_grudge($city)['why']);
}

/** Where its anger is going if nothing changes. */
function nation_anger_goes(int $city): int
{
    return max(0, min(1000, MCC_NATION_ANGER + 10 * array_sum(array_column(nation_anger_why($city), 1))));
}

/* ---- the rows ---- */

/** The settings that are read on any page: ['strike' => [city => until], 'police' => [city => until]]. */
function nation_unrest_told(): array
{
    global $set;
    static $raw = null, $on = [];
    $is = (string)($set['engine_nation_unrest'] ?? '');
    if ($is !== $raw) {
        [$raw, $on] = [$is, json_decode($is, true) ?: []];
    }
    return $on;
}

function nation_unrest_tell(string $what, int $city, int $until, int $now): void
{
    $on = [$what => [$city => $until] + (nation_unrest_told()[$what] ?? [])] + nation_unrest_told();
    $on = array_filter(array_map(fn (array $all): array => array_filter($all, fn (int $u): bool => $u > $now), $on));
    setting_put('engine_nation_unrest', $on ? (string)json_encode($on) : '');
}

function nation_unrest_unpack(array $r): array
{
    foreach (['id', 'city', 'who', 'don', 'size', 'grp', 'signs', 'calm', 'began', 'next', 'ends', 'ended'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    $r['st'] = firm_unpack_st((string)$r['st']);
    return $r;
}

/** Everything that is on, whoever is Don there. One query, kept. */
function nation_unrest_all(): array
{
    global $db;
    return nation_kept('unrest', fn (): array => array_map(nation_unrest_unpack(...), $db->all('SELECT * FROM `v4_nation_unrest` WHERE `ended` = 0 ORDER BY `id`')));
}

/** What is on in a city beside its being out, or null. */
function nation_unrest_open(int $city): ?array
{
    foreach (nation_unrest_all() as $e) {
        if ($e['city'] === $city && $e['phase'] !== 'out') {
            return $e;
        }
    }
    return null;
}

/** One of them, locked, as long as it is on; or string_no(). */
function nation_unrest_hold(int $id): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_nation_unrest` WHERE `id` = ? AND `ended` = 0 FOR UPDATE', [$id]);
    return $r === null ? string_no('That is over.') : nation_unrest_unpack($r);
}

/** A new one. $e: city, kind, phase, next, ends and whatever else there is. */
function nation_unrest_put(array $e, int $now): int
{
    global $db;
    $e['st'] = firm_pack($e['st'] ?? []);
    $id = (int)$db->insert('v4_nation_unrest', $e + ['slot' => "city:{$e['city']}", 'don' => nation_don($e['city'])['who'] ?? 0, 'began' => $now]);
    unset($GLOBALS['mcc_nation_kept']['unrest']);
    nation_wake('unrest', $e['next']);
    return $id;
}

/** Write down where it has got to. */
function nation_unrest_save(array $e): void
{
    global $db;
    $db->exec('UPDATE `v4_nation_unrest` SET `slot` = ?, `phase` = ?, `size` = ?, `next` = ?, `ends` = ?, `line` = ?, `st` = ? WHERE `id` = ? AND `ended` = 0', [$e['slot'], $e['phase'], $e['size'], $e['next'], $e['ends'], substr($e['line'], 0, 255), firm_pack($e['st']), $e['id']]);
    unset($GLOBALS['mcc_nation_kept']['unrest']);
}

/** It is over. $how: gave, talks, tired, police, strike, deal, took, foiled, nothing, stays, back, quiet, settled, late. Whether this call ended it. */
function nation_unrest_end(array $e, string $how, string $line, int $now, int $weight = 1): bool
{
    global $db;
    if ($db->exec('UPDATE `v4_nation_unrest` SET `slot` = NULL, `ended` = ?, `how` = ?, `line` = ?, `size` = ?, `st` = ? WHERE `id` = ? AND `ended` = 0', [$now, $how, substr($line, 0, 255), $e['size'], firm_pack($e['st']), $e['id']]) !== 1) {
        return false;
    }
    unset($GLOBALS['mcc_nation_kept']['unrest']);
    $line !== '' && nation_log($e['kind'], $line, $e['city'], 0, $weight);
    if ($e['kind'] === 'strike') {
        nation_unrest_tell('strike', $e['city'], 0, $now);
        string_pulse_again($e['city']);
    }
    return true;
}

/** What a city holds against people: ['at' => when it was counted, 'why' => [[words, points, key], ...], 'st']. One query for all of them. */
function nation_grudge(int $city): array
{
    global $db;
    return nation_kept('grudges', function () use ($db): array {
        $out = [];
        foreach ($db->all('SELECT * FROM `v4_nation_grudge`') as $r) {
            $out[(int)$r['city']] = ['at' => (int)$r['at'], 'why' => firm_unpack_st((string)$r['why']), 'st' => firm_unpack_st((string)$r['st'])];
        }
        return $out;
    })[$city] ?? ['at' => 0, 'why' => [], 'st' => []];
}

/** Remember these as well (null: forget). $why and $at: of a new count. */
function nation_grudge_keep(int $city, array $st, ?array $why = null, ?int $at = null): void
{
    global $db;
    $g = nation_grudge($city);
    $st = array_filter($st + $g['st'], fn (mixed $v): bool => $v !== null);
    $db->exec('INSERT INTO `v4_nation_grudge` (`city`, `at`, `why`, `st`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `at` = VALUES(`at`), `why` = VALUES(`why`), `st` = VALUES(`st`)', [$city, $at ?? $g['at'], firm_pack($why ?? $g['why']), firm_pack($st)]);
    unset($GLOBALS['mcc_nation_kept']['grudges']);
}

/** Whether a city still remembers something. */
function nation_unrest_has(int $city, string $what, int $now): bool
{
    return (int)(nation_grudge($city)['st'][$what] ?? 0) > $now;
}

/** It does not do that again before... */
function nation_unrest_rests(int $city, string $kind, int $until): void
{
    nation_grudge_keep($city, ['rest' => [$kind => $until] + (nation_grudge($city)['st']['rest'] ?? [])]);
}

function nation_unrest_tired(int $city, string $kind, int $now): bool
{
    return (int)(nation_grudge($city)['st']['rest'][$kind] ?? 0) > $now;
}

/** What the city can still spend on this today: a tenth of what it holds over the floor, and once. */
function nation_unrest_room(int $city, int $now): int
{
    [$day, $spent] = nation_grudge($city)['st']['spent'] ?? [0, 0];
    return max(0, intdiv(nation_purse($city) + ($day === intdiv($now, 86400) ? $spent : 0), 10) - ($day === intdiv($now, 86400) ? $spent : 0));
}

function nation_unrest_spent(int $city, int $money, int $now): void
{
    [$day, $spent] = nation_grudge($city)['st']['spent'] ?? [0, 0];
    nation_grudge_keep($city, ['spent' => [intdiv($now, 86400), $money + ($day === intdiv($now, 86400) ? $spent : 0)]]);
}

/* ---- people ---- */

/** How many live in a city. Out of an index. */
function nation_unrest_homes(int $city): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1 AND `home` = ?', [$city], 0);
}

/** Which of these nobody of the players counts on in any way: in no gang and no company with one, with nothing of theirs at stake, on no ballot, and with nobody behind them. id => anything. */
function nation_unrest_free(array $ids): array
{
    $free = nation_war_ok($ids);                                         // nor anybody with a player's price on their head, who owes one a favour or is on good terms with one
    $ids = array_keys($free);
    if (!$ids) {
        return [];
    }
    global $db;                                                          // nor anybody who is at a front, or away from home because of one
    $here = array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`userid` IN (' . implode(', ', array_map(intval(...), $ids)) . ') AND ' . nation_war_free()), 'userid', 'userid');
    return array_diff_key(array_intersect_key($free, $here), harrow_spared($ids), string_backed($ids), string_busy($ids));
}

/** Somebody who lives there and is up to it, to stand in front: ['who' => id, 'name']. By number, from a place the seed says, so nobody's whole list is read. */
function nation_unrest_face(int $city, string $seed): array
{
    global $db;
    $m = $db->row('SELECT MIN(`userid`) AS `lo`, MAX(`userid`) AS `hi` FROM `v4_residents` WHERE `state` = 1 AND `home` = ?', [$city]);
    $some = [];
    foreach ((int)$m['lo'] > 0 ? [(int)$m['lo'] + crc32($seed) % ((int)$m['hi'] - (int)$m['lo'] + 1), (int)$m['lo']] : [] as $from) {
        $some += array_column($db->all('SELECT `r`.`userid`, `r`.`temper`, `u`.`username` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 AND `u`.`jail` = 0 AND `u`.`hospital` = 0
            WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`userid` >= ? ORDER BY `r`.`userid` LIMIT 15', [$city, $from]), null, 'userid');
        if (count($some) >= 8) {
            break;
        }
    }
    $free = nation_unrest_free(array_keys($some));
    $can = array_intersect_key($some, $free) ?: $some;
    $bold = array_flip(['hot', 'proud', 'kind', 'cold', 'sly', 'nervy']);
    usort($can, fn (array $a, array $b): int => [$bold[$a['temper']] ?? 9, (int)$a['userid']] <=> [$bold[$b['temper']] ?? 9, (int)$b['userid']]);
    return $can ? ['who' => (int)$can[0]['userid'], 'name' => resident_plain((string)$can[0]['username'])] : ['who' => 0, 'name' => 'A man with a ladder'];
}

/** Into a cell for so many minutes, if no player counts on them. Whether they went. */
function nation_unrest_cell(int $id, int $minutes, string $why): bool
{
    global $db;
    if ($id <= 0 || resident_held($id) || !isset(nation_unrest_free([$id])[$id]) || $db->value('SELECT 1 FROM `users` WHERE `userid` = ? AND `user_level` = 0 AND `jail` = 0 AND `hospital` = 0 FOR UPDATE', [$id]) === null) {
        return false;
    }
    resident_jailed($id, $minutes, $why);
    return true;
}

/* ---- what a city has against anybody ---- */

/** The causes, counted now: [[words, points, key], ...], the weightiest first. The sum is what a count adds to the anger. */
function nation_unrest_causes(int $city, int $now): array
{
    $c = hall_state()[$city];
    $st = nation_grudge($city)['st'];
    $has = fn (string $k): bool => (int)($st[$k] ?? 0) > $now;
    $why = [];
    $mood = big_pulse($city)['mood'];
    abs($mood) >= 12 && $why[] = [$mood < 0 ? 'Trade is bad, and they have decided whose fault it is' : 'Trade is good, and nobody marches on a full stomach', -intdiv($mood, 6), 'trade'];
    $c['tax'] > 3 && $why[] = ["The Hall takes {$c['tax']} in a hundred of the street", 2 * ($c['tax'] - 3), 'cut'];
    $c['don'] > 0 && $c['tax'] < 2 && $why[] = ['The Hall takes next to nothing', -3, 'cut'];
    $rate = harrow_rate($now);
    $rate > MCC_HARROW_FAIR && !nation_out($city, $now) && $why[] = ['Old Man Harrow\'s man asks for more than he used to', intdiv($rate - MCC_HARROW_FAIR + 1, 2), 'harrow'];
    $heat = harrow()['heat'];
    $heat >= 300 && $why[] = ['Everybody mutters about Old Man Harrow, and muttering spreads', min(8, intdiv($heat - 200, 80)), 'harrow'];
    $war = function_exists('nation_war') ? nation_war() : null;
    $war !== null && in_array($city, [(int)$war['a'], (int)$war['b']], true) && $why[] = ['There is a war on, and it is theirs', 12, 'war'];
    $n = [0, 0];
    foreach (function_exists('nation_deals') ? nation_deals() : [] as $d) {
        in_array($d['kind'], ['toll', 'embargo', 'shut'], true) && in_array($city, [(int)$d['a'], (int)$d['b']], true) && $n[(int)$d['a'] === $city ? 0 : 1]++;
    }
    $n[1] > 0 && $why[] = ['Another city makes it hard to buy a simple tin of paint', min(9, 4 * $n[1]), 'deal'];
    $n[0] > 0 && $why[] = ['Their own Hall has fallen out with a neighbour, and it is on the price of everything', min(8, 4 * $n[0]), 'toll'];
    foreach (strings_on() as $s) {
        if ($s['kind'] === 'flood' && $s['phase'] !== 'home') {
            $a = $s['city'] === $city ? 'wet' : (string)($s['st']['ans'][$city] ?? '');
            ($p = ['wet' => 8, 'open' => 5, 'quota' => 3][$a] ?? 0) > 0 && $why[] = [$a === 'wet' ? 'The cellars are full of water, and the Hall is on a hill' : 'There are people from the flood in every spare room', $p, 'flood'];
        } elseif ($s['kind'] === 'sick' && ($s['st']['part'][$city] ?? 0) >= 2) {
            $why[] = ['Half the street is ill, and the other half is making the soup', 3, 'sick'];
        }
    }
    if ($war !== null && !in_array($city, [(int)$war['a'], (int)$war['b']], true) && ($war['st']['hosts'][$city] ?? 0) > 0) {
        $why[] = ['There are people from the war in every spare room', 3, 'flood'];
    }
    $law = nation_unrest_law($city);
    $law !== '' && $why[] = ["The union has a law they cannot stand: {$law}", 4, 'law'];
    big_cracked($city) && $why[] = ['There is a policeman in every doorway', 3, 'police'];
    $c['don'] > 0 && $c['own_policy'] !== (string)$c['term']['promise'] && $why[] = ['One thing was on the poster, and another is on the door', 5, 'word'];
    foreach (['martyrs' => ['The police went into the crowd, and there is a song about it', 7], 'broken' => ['They were promised something and did not get it', 7], 'lost' => ['A war was lost, and somebody has to have lost it', 8], 'beaten' => ['They struck for days and got nothing', 4],
        'taken' => ['Nobody voted for whoever has the office', 5], 'stirred' => ['There is a rumour going round, and it is getting better', 6], 'soft' => ['The cut has come down', -6], 'strong' => ['The Don slept through a plot, and people like that in a Don', -8],
        'feast' => ['There was a feast, and some of it is still in the larder', -6]] as $k => [$words, $n]) {
        $has($k) && $why[] = [$words, $n, $k];
    }
    $works = count(array_diff($c['works'], ['feast']));
    $works > 0 && $why[] = [$works === 1 ? 'The Hall has built something, and it works' : "The Hall has {$works} public works going", -4 * $works, 'work'];
    $own = crc32("grumbles/{$city}") % 7 - 3;
    $own !== 0 && $why[] = [$own > 0 ? 'It is a city that has always complained' : 'It is a city that puts up with a good deal', $own, 'city'];
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    usort($why, fn (array $a, array $b): int => abs($b[1]) <=> abs($a[1]));
    return $why;
}

/** The name of the law in force that the party this city has voted for likes least, or ''. No law reaches a city that is out. */
function nation_unrest_law(int $city): string
{
    if (nation_out($city) || !function_exists('nation_laws')) {
        return '';
    }
    $party = nation_don($city)['party'] ?? '';
    [$name, $least] = ['', -1];
    foreach (nation_laws() as $l) {
        $n = (int)(defined('MCC_NLAWS') ? constant('MCC_NLAWS')[$l['key']]['party'][$party] ?? 0 : 0);
        $n < $least && nation_law_in((string)$l['key'], $city) && [$name, $least] = [(string)$l['name'], $n];
    }
    return $name;
}

/** What is written on the sign: what was asked for if there is any sense in it, and what weighs most if not. */
function nation_unrest_demand(int $city, string $about = ''): string
{
    $why = nation_grudge($city)['why'];
    $tax = hall_state()[$city]['tax'] ?? 0;
    if (isset(MCC_UNREST_ASKS[$about]) && ($about !== 'cut' || $tax > 0)) {
        return $about;
    }
    foreach ($why as $w) {
        $ask = ['cut' => 'cut', 'harrow' => 'cut', 'war' => 'peace', 'toll' => 'toll', 'law' => 'law', 'trade' => 'work', 'flood' => 'work'][$w[2] ?? ''] ?? '';
        if ((int)$w[1] > 0 && $ask !== '' && ($ask !== 'cut' || $tax > 0)) {
            return $ask;
        }
    }
    return $tax > 2 ? 'cut' : 'work';
}

/** One city counts, and may have had enough. In a transaction. */
function nation_unrest_count(int $city, int $now): void
{
    $g = nation_grudge($city);
    $c = hall_state()[$city];
    $new = [];
    foreach ($g['st'] as $k => $until) {
        is_int($until) && !in_array($k, ['tax', 'war', 'don'], true) && $until <= $now && $new[$k] = null;
    }
    if (isset($g['st']['tax']) && ($g['st']['don'] ?? 0) === $c['don'] && $c['tax'] < $g['st']['tax']) {
        $new['soft'] = $now + 3 * 86400;
    }
    $new += ['tax' => $c['tax'], 'don' => $c['don']];
    $w = function_exists('nation_war_latest') ? nation_war_latest() : null;
    if ($w !== null && (int)$w['ended'] > $now - 3 * 86400 && in_array($city, [(int)$w['a'], (int)$w['b']], true) && ($g['st']['war'] ?? 0) !== (int)$w['id']) {
        $new['war'] = (int)$w['id'];
        in_array($w['how'], ['won', 'gave', 'tired'], true) && (int)$w['won'] !== 0 && (int)$w['won'] !== $city && $new['lost'] = $now + 6 * 86400;
    }
    nation_grudge_keep($city, $new);
    isset($g['st']['promise']) && $g['st']['promise'][1] <= $now && nation_unrest_promise($city, $g['st']['promise'], $now);
    $why = nation_unrest_causes($city, $now);
    $sum = array_sum(array_column($why, 1));
    $sum !== 0 && nation_anger($city, $sum);
    nation_grudge_keep($city, [], $why, $g['at'] === 0 ? $now - crc32("first/{$city}") % intdiv(MCC_UNREST_EVERY, 2) : $now);
    nation_unrest_begin($city, $now);
}

/** The day a promise falls due. */
function nation_unrest_promise(int $city, array $promise, int $now): void
{
    [$about, , $who] = $promise;
    nation_grudge_keep($city, ['promise' => null]);
    $don = nation_don($city);
    if ($don === null || $don['who'] !== $who) {                       // whoever gave their word has gone, and it with them
        return;
    }
    $with = ['don' => $don['name'], 'city' => city_name($city), 'ask' => MCC_UNREST_ASKS[$about] ?? 'something'];
    $what = null;
    if (crc32("word/{$city}/{$who}/{$promise[1]}") % 100 < (MCC_UNREST_KEEPS[$don['temper']] ?? 60)) {
        [$what] = nation_unrest_give($city, $about, $now);
    }
    if ($what !== null) {
        nation_anger($city, -60);
        sway_give($who, 4);
        nation_log('protest', nation_line('unrest_kept', "kept/{$city}/{$promise[1]}", $with + ['what' => $what]), $city);
        return;
    }
    nation_unrest_flag($city, 'broken', 5, $now);
    nation_unrest_rests($city, 'protest', $now);
    nation_anger($city, 60);
    sway_give($who, -8);
    nation_log('protest', nation_line('unrest_broke', "broke/{$city}/{$promise[1]}", $with), $city, 0, 2);
}

/** What comes of its anger, if anything: one time in so many, by the city and the hour. The worst first. */
function nation_unrest_begin(int $city, int $now): void
{
    if (nation_unrest_open($city) !== null || nation_player($city)) {
        return;
    }
    $a = nation_cities()[$city]['anger'];
    $may = fn (string $kind, int $odds): bool => !nation_unrest_tired($city, $kind, $now) && crc32("begins/{$kind}/{$city}/" . intdiv($now, MCC_UNREST_EVERY)) % 100 < $odds;
    $others = array_filter(nation_unrest_all(), fn (array $e): bool => in_array($e['kind'], ['coup', 'leave'], true) && $e['phase'] !== 'out');
    $don = nation_don($city);
    if ($a >= MCC_UNREST_AT['coup'] && !$others && $may('coup', 30) && nation_coup_bar($city, $now) === null && nation_unrest_weak($city, $now) && nation_coup_start($city, $now) > 0) {
        return;
    }
    if (!$others && $don !== null && ($a >= MCC_UNREST_AT['leave'] || ($a >= 300 && nation_unrest_liked($city) <= MCC_UNREST_SOUR)) && $may('leave', 15) && nation_leave_bar($city, $now) === null) {
        nation_leave_start($city, $now);
        return;
    }
    if ($a >= MCC_UNREST_AT['strike'] && $may('strike', 25)) {
        $along = array_keys(array_filter(nation_cities(), fn (array $c, int $id): bool => $id !== $city && $c['anger'] >= MCC_UNREST_JOIN[0] && nation_unrest_bar($id) === null && !nation_unrest_tired($id, 'strike', $now), ARRAY_FILTER_USE_BOTH));
        nation_strike_start(count($along) >= MCC_UNREST_JOIN[1] ? [$city, ...$along] : [$city], $now);
        return;
    }
    if ($a >= (nation_unrest_has($city, 'gave', $now) ? MCC_UNREST_AGAIN : MCC_UNREST_AT['protest']) && $may('protest', intdiv($a - 240, 8))) {
        nation_protest_start($city, '', $now);
    }
}

/** Why nothing can begin in a city now, or null. */
function nation_unrest_bar(int $city): ?string
{
    return match (true) {
        !isset(hall_state()[$city]) => 'There is no such city.', nation_player($city) => 'The Don there is a player. What that city does is up to them.', nation_unrest_open($city) !== null => 'Something is going on there already.',
        nation_unrest_homes($city) < 12 => 'Hardly anybody lives there. It would be a queue.', default => null,
    };
}

/** How they get on with all the others, on average. */
function nation_unrest_liked(int $city): int
{
    $n = array_column(array_filter(nation_ties(), fn (array $t): bool => $t['a'] === $city || $t['b'] === $city), 'score');
    return $n ? intdiv(array_sum($n), count($n)) : 0;
}

/* ---- what a Don can give ---- */

/** The Don does what is asked, by the ordinary functions of the Hall: [what it was, in words, or null, why not]. In a transaction; the office is locked here. */
function nation_unrest_give(int $city, string $about, int $now): array
{
    global $db;
    $t = nation_player($city) ? null : string_don($city, true);
    $u = $t === null ? null : $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `user_level` = 0', [(int)$t['userid']]);
    if ($u === null) {
        return [null, 'Nobody has the office who could.'];
    }
    $don = (int)$t['userid'];
    if ($about === 'cut') {
        $h = $db->value('SELECT `own` FROM `v4_harrow_tax` WHERE `city` = ? AND `week` = ? FOR UPDATE', [$city, $t['week']]);
        $was = (int)$t['tax'];
        $to = max(0, $was - ($was > 5 ? 3 : 2));
        $own = min($was, (int)($h ?? $was), $to);                       // what players pay goes down with it or stays, never up
        if (($why = resident_as($u, fn (): ?string => hall_set_tax($don, $city, $to))) !== null) {
            return [null, $why];
        }
        $own < $to && $db->run('INSERT INTO `v4_harrow_tax` (`city`, `week`, `own`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `own` = VALUES(`own`)', [$city, $t['week'], $own]);
        hall_state(true);
        nation_grudge_keep($city, ['tax' => $to, 'soft' => $now + 3 * 86400]);
        return ["the cut comes down from {$was} in a hundred to {$to}", null];
    }
    if ($about === 'work') {
        $room = min(nation_unrest_room($city, $now), nation_room($city));
        $c = hall_state()[$city];
        foreach (count($c['works']) < MCC_HALL_WORKS_AT_ONCE ? array_diff(hall_party((string)$t['party'])['builds'] ?: ['lamps', 'legal', 'cranes', 'library', 'gloves'], $c['works'], ['feast']) : [] as $work) {
            if (MCC_HALL_WORKS[$work]['cost'] <= $room && resident_as($u, fn (): ?string => hall_build($don, $city, $work)) === null) {
                nation_unrest_spent($city, MCC_HALL_WORKS[$work]['cost'], $now);
                nation_spent($city, MCC_HALL_WORKS[$work]['cost']);        // hall_build() knows nothing of what the other parts have had today
                return ['the Hall has signed for ' . ['lamps' => 'street lamps', 'legal' => 'a lawyer for everybody', 'cranes' => 'new cranes', 'gloves' => 'a boxing hall', 'library' => 'a reading room'][$work], null];
            }
        }
        $spent = $room >= 2000 ? nation_buys($city, min(30000, $room), 'paint, planks and a bandstand') : 0;
        if ($spent < 1) {
            return [null, 'The fund has nothing to spare, or nobody to spend it with.'];
        }
        nation_unrest_spent($city, $spent, $now);
        hall_state(true);
        return ['there will be benches, paint and a bandstand, for $' . number_format($spent), null];
    }
    if ($about === 'toll') {
        foreach (function_exists('nation_deals') && function_exists('nation_deal_end') ? nation_deals() : [] as $d) {
            if ((int)$d['a'] === $city && in_array($d['kind'], ['toll', 'embargo', 'shut'], true)) {
                nation_deal_end((int)$d['id'], 'street', city_name($city) . ' has dropped its quarrel with ' . city_name((int)$d['b']) . ', after some shouting under the window.', $now);
                return ['the quarrel with ' . city_name((int)$d['b']) . ' is dropped', null];
            }
        }
        return [null, 'It is another city that asks for the toll.'];
    }
    if ($about === 'peace') {
        $war = function_exists('nation_war') ? nation_war() : null;
        $them = $war === null ? 0 : ((int)$war['a'] === $city ? (int)$war['b'] : ((int)$war['b'] === $city ? (int)$war['a'] : 0));
        if ($them === 0) {
            return [null, 'There is no war of theirs to stop.'];
        }
        nation_mark($city, $them, 'street', 10, 'The people of ' . city_name($city) . ' have made their Don write a polite letter', 7);
        return ['a letter has gone to ' . city_name($them) . ', and it says please', null];
    }
    $law = nation_unrest_law($city);
    return $law === '' ? [null, 'No law is in force that they mind.'] : ["the Don has said out loud that nobody there ever liked " . lcfirst($law), null];
}

/** Whether a Don could give what is asked now, without doing it. */
function nation_unrest_able(int $city, string $about, int $now): bool
{
    $c = hall_state()[$city];
    return match ($about) {
        'cut' => $c['tax'] > 0 && (int)$c['term']['tax_at'] <= time() - MCC_HALL_TAX_WAIT,
        'work' => min(nation_unrest_room($city, $now), nation_room($city)) >= 2000,
        'toll' => (bool)array_filter(function_exists('nation_deals') ? nation_deals() : [], fn (array $d): bool => (int)$d['a'] === $city && in_array($d['kind'], ['toll', 'embargo', 'shut'], true)),
        'peace' => ($w = function_exists('nation_war') ? nation_war() : null) !== null && in_array($city, [(int)$w['a'], (int)$w['b']], true),
        'law' => nation_unrest_law($city) !== '', default => false,
    };
}

/** What the Don makes of a crowd: [what they do => [[words, points], ...]], for each way out there is. The largest sum is what happens; the same however often it is asked. */
function nation_unrest_minds(array $e, int $now, array $ways = ['give', 'talks', 'waits', 'police']): array
{
    $city = $e['city'];
    $d = nation_don($city);
    if ($d === null) {
        return ['waits' => [['Nobody is in who could answer', 1]]];
    }
    $a = nation_cities()[$city]['anger'];
    $has = fn (string $k): bool => nation_unrest_has($city, $k, $now);
    $said = max(-6, min(6, $e['signs'] - $e['calm']));
    $out = [];
    foreach ($ways as $way) {
        if ($way === 'give' && !nation_unrest_able($city, $e['about'], $now)) {
            continue;
        }
        $party = MCC_UNREST_MINDS[$way][$d['party']] ?? 0;
        $why = [[MCC_UNREST_TEMPERS[$d['temper']] ?? 'They are as they are', MCC_UNREST_MINDS[$way][$d['temper']] ?? 0], [$party > 0 ? 'It is what their party would do' : 'Their party would not like it', $party]];
        array_push($why, ...match ($way) {
            'give' => [['The crowd is large, and it is under the window', min(15, max(0, intdiv($a - 300, 30)))], ['They gave in only the other day', $has('gave') ? -12 : 0], ['They have few friends to stand behind', $d['clout'] < 100 ? 6 : 0], ['Strangers have come to stand with the crowd, or to calm it', $said]],
            'talks' => [['Talking costs nothing until later', 6], ['Nobody believes a word they say', $has('broken') ? -14 : 0]],
            'waits' => [['It may rain', 4], ['They tried that last time', $has('waited') ? -8 : 0]],
            'police' => [['The crowd is very angry', $a >= 700 ? 6 : 0], ['There is a song about the last time', $has('martyrs') ? -8 : 0], ['It is a thing you cannot take back', -4], ['Strangers are watching', -abs($said)]],
        });
        $why[] = ['How they slept', crc32("mind/{$e['id']}/{$e['phase']}/{$way}") % 11];
        $out[$way] = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
        usort($out[$way], fn (array $x, array $y): int => abs($y[1]) <=> abs($x[1]));
    }
    uasort($out, fn (array $x, array $y): int => array_sum(array_column($y, 1)) <=> array_sum(array_column($x, 1)));
    return $out;
}

/** Why the police do not really go round a city against a crowd, or null: only where it touches nothing of a player's. Otherwise they stand in a row and are looked at. */
function nation_unrest_police_bar(int $city): ?string
{
    global $db;
    if (nation_player($city) || ($why = string_bar('crack', ['city' => $city])) !== null) {
        return $why ?? 'The Don there is a player.';
    }
    if (big_pulse($city)['state'] === 'boom') {
        return 'Trade is booming there, and everybody\'s wages with it.';
    }
    if (isset(harrow_sides()[$city])) {
        return 'A player has a side in a robbery there.';
    }
    return $db->value('SELECT 1 FROM `v4_big_covers` AS `c` INNER JOIN `users` AS `u` ON `u`.`gang` = `c`.`gang` AND `u`.`user_level` <> 0 WHERE `c`.`city` = ? LIMIT 1', [$city]) !== null ? 'A gang with a player in it takes envelopes there.' : null;
}

/* ---- the clock ---- */

/** A small piece of it: a player's city is let go, or the one event that is due longest takes its next step, or one city counts. */
function nation_unrest_step(int $now): int
{
    global $db;
    foreach (nation_unrest_all() as $e) {
        if (!isset(hall_state()[$e['city']])) {                       // the city itself is gone, and there is nobody to tell
            $db->transaction(fn () => nation_unrest_end(nation_unrest_hold($e['id']), 'quiet', '', $now));
            return $now + 30;
        }
        if (nation_player($e['city'])) {
            $db->transaction(fn () => nation_unrest_yield(nation_unrest_hold($e['id']), $now));
            return $now + 30;
        }
    }
    foreach (nation_cities() as $city => $c) {
        if ($c['out_until'] > $now && nation_player($city)) {
            $db->transaction(fn () => nation_unrest_home($city, $now));
            return $now + 30;
        }
    }
    $next = $now + MCC_UNREST_LOOK;
    $due = null;
    foreach (nation_unrest_all() as $e) {
        $next = min($next, $e['next']);
        $e['next'] <= $now && $e['next'] < ($due['next'] ?? PHP_INT_MAX) && $due = $e;
    }
    if ($due !== null) {
        $db->transaction(fn () => nation_unrest_turn(nation_unrest_hold($due['id']), $now));
        return $now + 30;
    }
    $late = [];
    foreach (hall_state() as $city => $c) {
        nation_player($city) || $late[$city] = nation_grudge($city)['at'];
    }
    asort($late);
    $city = (int)array_key_first($late);
    if ($late && $late[$city] <= $now - MCC_UNREST_EVERY) {
        $db->transaction(fn () => nation_unrest_count($city, $now));
        return $now + 30;
    }
    return max($now + 30, min($next, $late ? $late[$city] + MCC_UNREST_EVERY : $next));
}

/** A player has the office there now. What is on ends without anybody winning, and a city that was out is back at the table. */
function nation_unrest_yield(array $e, int $now): void
{
    $e['phase'] === 'out' && nation_unrest_home($e['city'], $now);
    nation_unrest_end($e, 'quiet', nation_line($e['phase'] === 'out' ? 'unrest_back' : 'unrest_quiet', "quiet/{$e['id']}", ['city' => city_name($e['city'])]), $now);
}

/** A city is in the union again, and the Dons count their chairs. */
function nation_unrest_home(int $city, int $now): void
{
    nation_out_set($city, 0, $now);
    dons_hold(city_name($city) . ' is back at the table.', $now);
    hall_state(true);
}

/** One event takes its next step. In a transaction that holds it. */
function nation_unrest_turn(array $e, int $now): void
{
    if ($e['next'] > $now) {
        return;
    }
    if ($e['phase'] !== 'out' && $e['next'] < $now - MCC_UNREST_TURN) {                  // nobody was here to see it
        nation_unrest_end($e, 'late', nation_line('unrest_late', "late/{$e['id']}", nation_unrest_with($e)), $now);
        return;
    }
    match ($e['kind']) { 'protest' => nation_protest_turn($e, $now), 'strike' => nation_strike_turn($e, $now), 'coup' => nation_coup_turn($e, $now), default => $e['phase'] === 'out' ? nation_out_turn($e, $now) : nation_leave_turn($e, $now) };
}

/** What every line about an event may need. */
function nation_unrest_with(array $e): array
{
    $c = hall_state()[$e['city']] ?? null;
    return ['city' => city_name($e['city']), 'don' => nation_don($e['city'])['name'] ?? ($c['runs'] ?? '' ?: 'the caretaker'), 'who' => $e['name'], 'n' => number_format($e['size']), 'ask' => MCC_UNREST_ASKS[$e['about']] ?? 'something else'];
}

/* ---- a protest ---- */

function nation_protest_turn(array $e, int $now): void
{
    $city = $e['city'];
    $with = nation_unrest_with($e);
    $say = fn (string $key, array $more = []): string => nation_line("unrest_{$key}", "{$key}/{$e['id']}", $more + $with);
    $a = nation_cities()[$city]['anger'];
    if ($e['phase'] === 'march') {
        $minds = nation_unrest_minds($e, $now);
        $way = (string)array_key_first($minds);
        $don = nation_don($city);
        $e['st']['why'] = array_slice($minds[$way], 0, 6);
        if ($way === 'give') {
            [$what] = nation_unrest_give($city, $e['about'], $now);
            if ($what !== null) {
                $e['size'] = 0;
                nation_anger($city, -120);
                nation_unrest_flag($city, 'gave', 6, $now);
                nation_unrest_rests($city, 'protest', $now + 86400);
                nation_unrest_end($e, 'gave', $say('gave', ['what' => $what]), $now, 2);
                return;
            }
            $way = 'talks';                                             // they would have, and could not
        }
        $e['phase'] = $way;
        if ($way === 'talks') {
            $e['next'] = $now + 5 * 3600;
            $e['line'] = $say('talks');
        } elseif ($way === 'waits') {
            $e['next'] = $now + 8 * 3600;
            $e['line'] = $say($don === null ? 'empty' : 'wait');
            $e['size'] = intdiv($e['size'] * 7, 10);
        } else {
            $did = null;
            $e['st']['round'] = nation_unrest_police_bar($city) === null && big_crackdown($city, true, $did);
            $e['st']['round'] && nation_unrest_tell('police', $city, $now + MCC_BIG_CRACK, $now);
            $e['st']['cell'] = nation_unrest_cell($e['who'], 60 + crc32("cell/{$e['id']}") % 121, 'Stood on a box and was heard');
            $e['line'] = $say('police') . ($e['st']['cell'] ? ' ' . $e['name'] . ' is in a cell.' : '');
            $e['size'] = intdiv($e['size'] * 5, 10);
            $e['next'] = $now + 3 * 3600;
            nation_anger($city, 80);
            nation_unrest_flag($city, 'martyrs', 5, $now);
        }
        $e['ends'] = $e['next'];
        nation_unrest_save($e);
        nation_log('protest', $e['line'], $city, 0, $way === 'police' ? 2 : 1);
        return;
    }
    // it was answered some hours ago
    $rest = $now + MCC_UNREST_REST['protest'];
    $don = nation_don($city);
    if ($e['phase'] === 'talks' && $don !== null) {
        nation_anger($city, -60);
        nation_grudge_keep($city, ['promise' => [$e['about'], $now + 2 * 86400, $don['who']]]);
        nation_unrest_rests($city, 'protest', $rest);
        nation_unrest_end($e, 'talks', $say('word'), $now);
        return;
    }
    if ($a >= 500 && $e['phase'] !== 'talks' && crc32("worse/{$e['id']}") % 100 < min(75, intdiv($a - 350, 5)) && !nation_unrest_tired($city, 'strike', $now)) {
        nation_unrest_end($e, 'strike', '', $now);
        nation_strike_start([$city], $now, $e['about'], ['who' => $e['who'], 'name' => $e['name']]);
        return;
    }
    nation_anger($city, $e['phase'] === 'police' ? -10 : -40);
    $don !== null && sway_give($don['who'], $e['phase'] === 'police' ? -3 : -6);
    $e['phase'] === 'waits' && nation_unrest_flag($city, 'waited', 10, $now);
    nation_unrest_rests($city, 'protest', $rest);
    nation_unrest_end($e, $e['phase'] === 'police' ? 'police' : 'tired', $e['phase'] === 'police' && $e['st']['cell'] ? $say('cell') : $say('tired'), $now);
}

/* ---- a general strike ---- */

/** They put down their tools in these cities, all at once. The number of the first, or 0. Whatever protest is on there goes over into it. $face: who leads it in the first. */
function nation_strike_start(array $cities, int $now, string $about = '', ?array $face = null): int
{
    global $db;
    $cities = array_values(array_filter($cities, function (int $city) use ($now): bool {
        $on = nation_unrest_open($city);
        return !nation_player($city) && isset(hall_state()[$city]) && ($on === null || $on['kind'] === 'protest') && nation_unrest_homes($city) >= 12;
    }));
    if (!$cities) {
        return 0;
    }
    return (int)$db->transaction(function () use ($db, $cities, $now, $about, $face): int {
        $first = 0;
        $loud = $db->value("SELECT 1 FROM `v4_nation_unrest` WHERE `kind` = 'strike' AND `began` > ? LIMIT 1", [$now - 86400]) === null;
        $hours = 24 + crc32("strike/{$cities[0]}/{$now}") % 25;
        foreach ($cities as $i => $city) {
            $on = nation_unrest_open($city);
            if ($on !== null) {
                nation_unrest_end(nation_unrest_hold($on['id']), 'strike', '', $now);
            }
            $lead = $i === 0 && $face !== null ? $face : ($on !== null ? ['who' => $on['who'], 'name' => $on['name']] : nation_unrest_face($city, "strike/{$city}/{$now}"));
            $ask = nation_unrest_demand($city, $about !== '' ? $about : ($on['about'] ?? ''));
            $id = nation_unrest_put(['city' => $city, 'kind' => 'strike', 'phase' => 'on', 'about' => $ask, 'size' => intdiv(nation_unrest_homes($city) * 3, 4), 'grp' => $first, 'next' => $now + $hours * 1440 + 60 * $i, 'ends' => $now + $hours * 3600 + 60 * $i] + $lead, $now);
            $first = $first ?: $id;
            nation_unrest_tell('strike', $city, $now + $hours * 3600 + 60 * $i, $now);
            string_pulse_again($city);
            nation_unrest_rests($city, 'strike', $now + ($i > 0 || count($cities) > 1 ? MCC_UNREST_JOIN[2] : MCC_UNREST_REST['strike']));
            nation_unrest_rests($city, 'protest', $now + MCC_UNREST_REST['protest']);
            ($don = nation_don($city)) !== null && sway_give($don['who'], -8);
            count($cities) === 1 && nation_log('strike', nation_line('unrest_strike', "strike/{$id}", nation_unrest_with(['id' => $id, 'city' => $city, 'about' => $ask, 'size' => 0] + $lead)), $city, 0, $loud ? 3 : 2);
        }
        if (count($cities) > 1) {
            $db->exec('UPDATE `v4_nation_unrest` SET `grp` = ? WHERE `id` = ?', [$first, $first]);
            unset($GLOBALS['mcc_nation_kept']['unrest']);
            $last = $cities[count($cities) - 1];
            nation_log('strike', nation_line('unrest_strikes', "strikes/{$first}", ['city' => city_name($cities[0]), 'b' => city_name($last), 'n' => count($cities)]), $cities[0], $last, $loud ? 3 : 2);
        }
        return $first;
    });
}

/** Some way in, the Don looks at the shutters; in the end the soup runs out. */
function nation_strike_turn(array $e, int $now): void
{
    $city = $e['city'];
    $with = nation_unrest_with($e);
    $don = nation_don($city);
    if ($now < $e['ends']) {
        $minds = nation_unrest_minds($e, $now, ['give', 'waits']);
        $way = (string)array_key_first($minds);
        $e['st']['why'] = array_slice($minds[$way], 0, 6);
        [$what] = $way === 'give' ? nation_unrest_give($city, $e['about'], $now) : [null];
        if ($what !== null) {
            nation_anger($city, -200);
            nation_unrest_flag($city, 'gave', 8, $now);
            nation_unrest_end($e, 'deal', nation_line('unrest_deal', "deal/{$e['id']}", $with + ['what' => $what]), $now, 2);
            return;
        }
        $e['next'] = $e['ends'];
        nation_unrest_save($e);
        return;
    }
    nation_anger($city, -110);
    nation_unrest_flag($city, 'beaten', 4, $now);
    $don !== null && sway_give($don['who'], -10);
    nation_unrest_end($e, 'tired', nation_line('unrest_starved', "starved/{$e['id']}", $with), $now, 2);
}

/* ---- a plot against a Don ---- */

/** Why nobody can plot against the Don of a city now, or null. The same before it begins and when it comes to it ($lock). */
function nation_coup_bar(int $city, int $now, bool $lock = false): ?string
{
    if (nation_player($city)) {
        return 'The Don there is a player, and only an election touches a player.';
    }
    if (hall_snap(0, $now) !== null || array_filter(strings_on(), fn (array $s): bool => $s['kind'] === 'vote')) {
        return 'An election has been called. Nobody steals what is being given away.';
    }
    if (turf_week_left($now) <= 86400) {
        return 'They vote in a day. Whoever wants the office can wait that long.';
    }
    if (turf_week($now) !== turf_week()) {
        return 'The week has changed.';
    }
    return string_scandal_bar(['city' => $city], $lock);
}

/** What makes a Don weak: [[words, points], ...], as it counts in the odds. */
function nation_unrest_weak(int $city, int $now): array
{
    $c = hall_state()[$city];
    $d = nation_don($city);
    $why = [];
    $d !== null && $d['clout'] < 120 && $why[] = ['Nobody owes the Don anything', 10];
    if ($c['don'] > 0 && ($c['own_policy'] !== (string)$c['term']['promise'] || nation_unrest_has($city, 'broken', $now))) {
        $why[] = ['The Don has broken a promise', 8];
    }
    nation_unrest_has($city, 'lost', $now) && $why[] = ['The Don has lost a war', 12];
    nation_unrest_has($city, 'taken', $now) && $why[] = ['The Don got in the same way', 8];
    return $why;
}

/** Whoever would do it, and who would hold their coat: [['who', 'name', 'temper', 'clout', 'as' => gang, rival or name], ...], the plotter first; fewer than three when there is nobody. */
function nation_plotters(int $city, int $now): array
{
    global $db;
    $don = (int)(hall_state()[$city]['don'] ?? 0);
    $as = [];
    foreach ($db->all('SELECT `g`.`gangPRESIDENT` AS `who` FROM `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `x`.`city` = ? LIMIT 10', [$city]) as $r) {
        $as[(int)$r['who']] = 'gang';
    }
    $rival = (int)$db->value('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$don], 0);
    $rival > 0 && $as[$rival] = 'rival';
    unset($as[0], $as[$don]);
    $cols = '`r`.`userid`, `r`.`temper`, `u`.`username`, COALESCE(`s`.`clout`, 0) AS `clout`';
    $from = 'FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 AND `u`.`jail` = 0 AND `u`.`hospital` = 0 LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`userid` <> ?';
    $all = $db->all("SELECT {$cols} {$from} ORDER BY COALESCE(`s`.`clout`, 0) DESC, `r`.`userid` LIMIT 20", [$city, $don]);
    $as && array_push($all, ...$db->all("SELECT {$cols} {$from} AND `r`.`userid` IN (" . implode(', ', array_keys($as)) . ')', [$city, $don]));
    $all = array_column($all, null, 'userid');
    $all = array_intersect_key($all, nation_unrest_free(array_keys($all)));
    $out = [];
    foreach ($all as $id => $r) {
        $n = min(200, (int)$r['clout']) + (['gang' => 60, 'rival' => 50][$as[$id] ?? ''] ?? 0);
        $n += ['hot' => 30, 'proud' => 30, 'sly' => 25, 'cold' => 5, 'nervy' => -30, 'kind' => -60][$r['temper']] ?? 0;
        $out[] = [$n + crc32("plot/{$city}/{$id}/" . intdiv($now, 86400)) % 30, ['who' => (int)$id, 'name' => resident_plain((string)$r['username']), 'temper' => (string)$r['temper'], 'clout' => (int)$r['clout'], 'as' => $as[$id] ?? 'name']];
    }
    usort($out, fn (array $a, array $b): int => [$b[0], $a[1]['who']] <=> [$a[0], $b[1]['who']]);
    return array_slice(array_column($out, 1), 0, 3 + crc32("backers/{$city}/{$now}") % 3);
}

/** Somebody has begun to count heads. Nobody is told anything yet but that it is quiet. The number of the event, or 0 when there is nobody who would. */
function nation_coup_start(int $city, int $now): int
{
    global $db;
    if (nation_unrest_bar($city) !== null || nation_coup_bar($city, $now) !== null || turf_week_left($now) <= 2 * 86400 + 7200) {      // it takes a day, and has to be over a day before they vote
        return 0;
    }
    $them = nation_plotters($city, $now);
    if (count($them) < 3) {
        return 0;
    }
    return (int)$db->transaction(function () use ($city, $now, $them): int {
        $lead = array_shift($them);
        $id = nation_unrest_put(['city' => $city, 'kind' => 'coup', 'phase' => 'whisper', 'who' => $lead['who'], 'name' => $lead['name'], 'size' => count($them), 'next' => $now + 6 * 3600 + crc32("whisper/{$city}/{$now}") % 10800, 'ends' => $now + 86400, 'st' => ['lead' => $lead, 'backers' => $them]], $now);
        nation_unrest_rests($city, 'coup', $now + MCC_UNREST_REST['coup']);
        nation_log('coup', nation_line('unrest_whisper', "whisper/{$id}", nation_unrest_with(['id' => $id, 'city' => $city, 'name' => $lead['name'], 'about' => '', 'size' => 0])), $city);
        return $id;
    });
}

/** How many times in a hundred it would come off, and why: ['odds' => n, 'why' => [[words, points], ...]]. No query that is not kept. */
function nation_coup_odds(array $e, int $now): array
{
    $city = $e['city'];
    $d = nation_don($city);
    $a = nation_cities()[$city]['anger'];
    $lead = $e['st']['lead'] ?? ['clout' => 0, 'as' => 'name'];
    $n = max(-20, min(20, intdiv($lead['clout'] - ($d['clout'] ?? 0), 10)));
    $why = [['It has been done before, once or twice', 25], [$a >= 600 ? 'The city would not mind' : 'The city is not angry enough to look away', max(-20, min(30, intdiv($a - 600, 10)))], [$n > 0 ? 'The plotter counts for more than the Don' : 'The Don counts for more than the plotter', $n],
        ['There are ' . count($e['st']['backers'] ?? []) . ' who would hold a coat', 4 * count($e['st']['backers'] ?? [])], ['A gang is behind it', $lead['as'] === 'gang' ? 10 : 0], ['It is personal', $lead['as'] === 'rival' ? 5 : 0], ...nation_unrest_weak($city, $now),
        ['The Don\'s party has the police on its side', ($d['party'] ?? '') === 'gate' ? -8 : 0], ['The Don has seen off one of these already', nation_unrest_has($city, 'strong', $now) ? -20 : 0], ['Somebody has paid for the lorry', ($e['st']['backed'] ?? 0) ? 20 : 0],
        [($e['st']['told'] ?? '') === '' ? 'The Don has been warned' : "{$e['st']['told']} has talked, and the Don knows", ($e['st']['warned'] ?? 0) ? -30 : 0]];
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    usort($why, fn (array $x, array $y): int => abs($y[1]) <=> abs($x[1]));
    return ['odds' => max(MCC_UNREST_COUP[0], min(MCC_UNREST_COUP[1], array_sum(array_column($why, 1)))), 'why' => $why];
}

/** The Don hears of it: from the staff page, or from one of them. */
function nation_coup_warn(array $e, string $who): void
{
    $e['st'] = ['warned' => 1, 'told' => $who] + $e['st'];
    nation_unrest_save($e);
    nation_log('coup', nation_line('unrest_told', "told/{$e['id']}", nation_unrest_with($e)), $e['city']);
}

/** Whether a plotter lives in the city, is in it, and is in no bed, cell or train. $lock: held, for the moment itself. */
function nation_coup_there(int $who, int $city, bool $lock = false): bool
{
    global $db;
    return $db->value('SELECT 1 FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 AND `r`.`home` = ? WHERE `u`.`userid` = ? AND `u`.`user_level` = 0 AND `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0
        AND NOT EXISTS (SELECT 1 FROM `v3_travel` AS `t` WHERE `t`.`userid` = `u`.`userid`)' . ($lock ? ' FOR UPDATE' : ''), [$city, $who, $city]) !== null;
}

function nation_coup_turn(array $e, int $now): void
{
    $city = $e['city'];
    $don = nation_don($city);
    if ($don === null || $don['who'] !== $e['don'] || nation_coup_bar($city, $now, true) !== null || !isset(nation_unrest_free([$e['who']])[$e['who']]) || !nation_coup_there($e['who'], $city)) {      // the office has changed hands, something of a player's hangs on it now, or whoever was to do it is not there to do it
        nation_unrest_end($e, 'nothing', nation_line('unrest_nothing', "nothing/{$e['id']}", ['city' => city_name($city)]), $now);
        return;
    }
    if ($e['phase'] === 'whisper') {
        $e['phase'] = 'count';
        $e['next'] = $now + 6 * 3600 + crc32("count/{$e['id']}") % 10800;
        nation_unrest_save($e);
        $weak = array_values(array_filter($e['st']['backers'], fn (array $b): bool => in_array($b['temper'], ['nervy', 'kind', 'sly'], true)));
        if (!($e['st']['warned'] ?? 0) && crc32("tells/{$e['id']}") % 100 < 15 + 10 * min(3, count($weak))) {      // the more of them who cannot sleep, the sooner one of them talks
            $all = $weak ?: $e['st']['backers'];
            nation_coup_warn($e, (string)$all[crc32("teller/{$e['id']}") % count($all)]['name']);
        }
        return;
    }
    if ($e['phase'] === 'count') {
        $e['phase'] = 'night';
        $e['next'] = $now + 3 * 3600;
        $e['ends'] = $e['next'];
        nation_unrest_save($e);
        return;
    }
    $odds = nation_coup_odds($e, $now);
    $e['st']['odds'] = $odds['odds'];
    $e['st']['why'] = array_slice($odds['why'], 0, 8);
    $with = nation_unrest_with($e);
    if (crc32("coup/{$e['id']}/{$city}/{$e['began']}") % 100 < $odds['odds']) {
        if (nation_coup_takes($e, $now)) {
            nation_unrest_end($e, 'took', nation_line('unrest_took', "took/{$e['id']}", $with), $now, 3);
        } else {                                                         // it would have come off, and under the locks there was no chair to take or nobody to take it: no cell for that
            nation_unrest_end($e, 'nothing', nation_line('unrest_nothing', "nothing/{$e['id']}", ['city' => city_name($city)]), $now);
        }
        return;
    }
    $e['st']['cell'] = nation_unrest_cell($e['who'], 300 + crc32("cell/{$e['id']}") % 301, 'Found on the stairs of City Hall with a list');
    nation_anger($city, -80);
    nation_unrest_flag($city, 'strong', 5, $now);
    sway_give($don['who'], 20);
    sway_give($e['who'], -20);
    $line = nation_line('unrest_foiled', "foiled/{$e['id']}", $with);
    nation_unrest_end($e, 'foiled', $line, $now, 3);
    life_note($e['who'], 'hall', 'tried to take City Hall in ' . city_name($city) . ' at night, and got as far as the stairs');
}

/**
 * The office changes hands in the night: the old Don is out as after any scandal, and the plotter has it until Monday, with a term like any other. What a term is made of: the policy that players go by now stays, as policy and as promise, so nobody
 * can say it was broken; the cut is what players paid of it, or what the new one would ask by nature if that is less, and it is their own now (what the last one was told to ask on top is gone with the desk); the party is their own; nobody voted.
 */
function nation_coup_takes(array $e, int $now): bool
{
    global $db;
    $city = $e['city'];
    $t = string_don($city, true);
    $c = hall_state(true)[$city];
    if ($t === null || (int)$t['userid'] !== $e['don'] || $c['don'] !== $e['don'] || (string)$t['week'] !== turf_week($now)) {
        return false;
    }
    $db->all('SELECT `userid` FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [$e['who'], $e['don']]);
    if (!nation_coup_there($e['who'], $city, true)) {
        return false;
    }
    $p = $db->row('SELECT `r`.`trade`, `r`.`temper`, `u`.`username` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 WHERE `r`.`userid` = ? AND `r`.`state` = 1', [$e['who']]);
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `user_level` = 0', [$e['don']]);
    if ($p === null || $u === null || $db->value('SELECT 1 FROM `v4_hall_terms` WHERE `userid` = ? AND `closed` = 0 AND `ousted` = 0 LIMIT 1', [$e['who']]) !== null || hall_scandal($t, $u, $now, false) !== 'out') {
        return false;
    }
    $party = resident_party((string)$p['trade'], (string)$p['temper']);
    hall_seat($city, (string)$t['week']);
    $db->insert('v4_hall_terms', ['city' => $city, 'week' => $t['week'], 'userid' => $e['who'], 'soul' => '', 'promise' => $c['own_policy'], 'policy' => $c['own_policy'], 'tax' => min($c['own'], resident_cut($e['who'], $party, (string)$p['temper'])), 'tax_at' => $now, 'party' => $party]);
    hall_state(true);
    unset($GLOBALS['mcc_nation_kept']['dons']);
    sway_give($e['who'], MCC_HALL_SWAY['won']);
    great_deed($e['who'], 'hall');
    life_note($e['who'], 'hall', 'took City Hall in ' . city_name($city) . ' at night, without troubling the voters');
    dons_hold(resident_plain((string)$p['username']) . ' has taken the chair of ' . city_name($city) . '.', $now);
    nation_grudge_keep($city, ['broken' => null, 'strong' => null, 'lost' => null, 'promise' => null, 'taken' => $now + 5 * 86400]);
    nation_anger($city, -250);
    $head = nation_unrest_head();
    $head > 0 && $head !== $city && nation_mark($city, $head, 'coup', -10, 'In ' . city_name($city) . ' the office was taken at night, and that gives people ideas', 7);
    return true;
}

/** The city whose Don sits at the head of the table, or 0. */
function nation_unrest_head(): int
{
    $g = string_government();
    return $g === null ? 0 : (int)array_search((int)$g['row']['head'], array_map(fn (array $s): int => $s['who'], $g['seats']), true);
}

/* ---- leaving the union ---- */

/** Why a city cannot vote on leaving, or cannot go now, or null. */
function nation_leave_bar(int $city, int $now): ?string
{
    $d = nation_don($city);
    return match (true) {
        nation_player($city) => 'The Don there is a player. Whether it stays is up to them.', nation_out($city, $now) => 'It has left already.', $d === null => 'Nobody has the office there who could sit on another chair.',
        string_player_governs(string_government()) => 'A player governs, or has a seat behind the government. It could fall by this.', (bool)string_backed([$d['who']]) => 'A player stands behind that Don.',
        hall_snap(0, $now) !== null => 'An election has been called. One ballot at a time.', count(array_filter(nation_cities(), fn (array $c): bool => $c['out_until'] > $now)) >= 3 => 'Three cities are out already. One more and it is they who are the union.', default => null,
    };
}

function nation_leave_start(int $city, int $now): int
{
    global $db;
    if (nation_unrest_bar($city) !== null || nation_leave_bar($city, $now) !== null) {
        return 0;
    }
    return (int)$db->transaction(function () use ($city, $now): int {
        $face = nation_unrest_face($city, "leave/{$city}/{$now}");
        $e = ['city' => $city, 'kind' => 'leave', 'phase' => 'ballot', 'next' => $now + 8 * 3600, 'ends' => $now + 86400, 'st' => []] + $face;
        $id = nation_unrest_put($e, $now);
        $e = nation_unrest_hold($id);
        $e['st'] = nation_leave_poll($e) + ['claims' => nation_leave_says($id, 0)];
        nation_unrest_save($e);
        nation_unrest_rests($city, 'leave', $now + MCC_UNREST_REST['leave']);
        nation_log('leave', nation_line('unrest_ballot', "ballot/{$id}", nation_unrest_with($e)), $city, 0, 2);
        return $id;
    });
}

/** What both sides say this time: [for, against]. */
function nation_leave_says(int $id, int $n): array
{
    return [nation_line('unrest_for', "for/{$id}/{$n}"), nation_line('unrest_against', "against/{$id}/{$n}")];
}

/** How the residents of a city would vote now: ['yes', 'no', 'why' => [[words, points], ...]]. By temper and party of each, and by what is so for all of them. The same whenever it is asked while nothing changes. One query over those who live there. */
function nation_leave_poll(array $e): array
{
    global $db;
    $city = $e['city'];
    $g = string_government();
    $rules = $g === null ? [] : [(string)$g['row']['party'], ...dons_partners($g['row'])];
    $a = nation_cities()[$city]['anger'];
    $like = nation_unrest_liked($city);
    $d = nation_don($city);
    $why = [['So many would always go', 45], [$a >= 450 ? 'They are angry, and this is something to be angry with' : 'They are not angry enough to move', max(-20, min(20, intdiv($a - 450, 12)))], [$like < 0 ? 'They do not get on with the others' : 'They rather like the others', max(-10, min(10, intdiv(-$like, 3)))],
        [in_array($d['temper'] ?? '', ['hot', 'proud'], true) ? 'Their Don would sooner have no table to sit at' : 'Their Don likes the chair', $d === null ? 0 : (in_array($d['temper'], ['hot', 'proud'], true) ? 5 : -5)],
        ['People from elsewhere have had their say', max(-5, min(5, $e['signs'] - $e['calm']))], ['One of the speeches was better', crc32("speech/{$e['id']}") % 9 - 4]];
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    $base = array_sum(array_column($why, 1));
    $yes = $no = 0;
    foreach ($db->all('SELECT `trade`, `temper`, COUNT(*) AS `n` FROM `v4_residents` WHERE `state` = 1 AND `home` = ? GROUP BY `trade`, `temper`', [$city]) as $r) {
        $p = resident_party((string)$r['trade'], (string)$r['temper']);
        $gov = $rules ? (in_array($p, $rules, true) ? -10 : -3 * hall_between($p, $rules[0])) : 0;           // whoever has their own at the table would stay at it
        $part = max(4, min(96, $base + (MCC_UNREST_STAY[$r['temper']] ?? 0) + $gov));
        $yes += (int)$r['n'] * $part;
        $no += (int)$r['n'] * (100 - $part);
    }
    return ['yes' => intdiv($yes, 100), 'no' => intdiv($no, 100), 'why' => $why];
}

/** How many in a hundred are for it. */
function nation_leave_share(array $e): int
{
    $all = ($e['st']['yes'] ?? 0) + ($e['st']['no'] ?? 0);
    return $all > 0 ? intdiv(100 * $e['st']['yes'], $all) : 0;
}

function nation_leave_turn(array $e, int $now): void
{
    $city = $e['city'];
    $e['st'] = nation_leave_poll($e) + $e['st'];
    if ($now < $e['ends']) {
        $e['st']['claims'] = nation_leave_says($e['id'], $n = ($e['st']['round'] ?? 0) + 1);
        $e['st']['round'] = $n;
        $e['next'] = min($e['ends'], $now + 8 * 3600);
        nation_unrest_save($e);
        return;
    }
    if (nation_leave_bar($city, $now) !== null) {                      // something of a player's hangs on it now
        nation_unrest_end($e, 'late', nation_line('unrest_off', "off/{$e['id']}", ['city' => city_name($city)]), $now);
        return;
    }
    $share = nation_leave_share($e);
    $with = ['n' => $share] + nation_unrest_with($e);
    if ($e['st']['yes'] <= $e['st']['no']) {
        nation_anger($city, -80);
        nation_unrest_end($e, 'stays', nation_line('unrest_stays', "stays/{$e['id']}", $with), $now, 2);
        return;
    }
    $e['slot'] = "out:{$city}";
    $e['phase'] = 'out';
    $e['st']['left'] = $now;
    $e['ends'] = $now + 6 * 86400 + crc32("home/{$e['id']}") % (2 * 86400);
    $e['next'] = $now + 43200;
    $e['line'] = nation_line('unrest_leaves', "leaves/{$e['id']}", $with);
    nation_unrest_save($e);
    nation_out_set($city, $e['ends'] + 3600, $now);
    nation_anger($city, -150);
    nation_log('leave', $e['line'], $city, 0, 3);
    string_pulse_again($city);
    dons_hold(city_name($city) . ' has left the union.', $now);
    hall_state(true);
}

/** While it is out: whether it is time to come home, or whether they would like to. Every twelve hours. */
function nation_out_turn(array $e, int $now): void
{
    $wants = $now >= $e['st']['left'] + 3 * 86400 && nation_cities()[$e['city']]['anger'] < 250;
    if ($now < $e['ends'] && !$wants) {
        $e['next'] = min($e['ends'], $now + 43200);
        nation_unrest_save($e);
        return;
    }
    if (!nation_unrest_fits($e['city'])) {                    // a government with a player in it would fall by one more chair: another day outside does nobody any harm, and on Monday there is another government
        $e['ends'] = $e['next'] = $now + 86400;
        nation_unrest_save($e);
        nation_out_set($e['city'], $e['ends'] + 3600, $e['st']['left']);
        return;
    }
    nation_unrest_returns($e, $now);
}

/** Whether the table can have this city's chair back without a player's government falling by it. */
function nation_unrest_fits(int $city): bool
{
    $g = string_government();
    if (!string_player_governs($g) || $g['row']['kind'] === 'minority' || isset($g['seats'][$city])) {
        return true;
    }
    $theirs = in_array((string)(hall_state()[$city]['term']['party'] ?? ''), [(string)$g['row']['party'], ...dons_partners($g['row'])], true);
    return count($g['in']) + ($theirs ? 1 : 0) >= dons_need(count($g['seats']) + (hall_state()[$city]['don'] > 0 ? 1 : 0));
}

/** It comes back, on terms: dues to the city of the head of the table, a letter, or nothing at all. */
function nation_unrest_returns(array $e, int $now): void
{
    $city = $e['city'];
    $head = nation_unrest_head();
    $how = $head > 0 && $head !== $city && !nation_player($head) ? ['fee', 'sorry', 'asis'][crc32("terms/{$e['id']}") % 3] : 'asis';
    if ($how === 'fee') {
        $dues = min(50000, nation_unrest_room($city, $now));
        if ($dues >= 1000 && nation_pays($city, $head, $dues)) {
            nation_unrest_spent($city, $dues, $now);
            nation_mark($city, $head, 'back', 8, city_name($city) . ' came back to the union and paid its dues', 7);
        } else {
            $how = 'sorry';
        }
    }
    $how === 'sorry' && nation_mark($city, $head, 'back', -8, city_name($head) . ' has the letter in which ' . city_name($city) . ' says sorry, and shows it to visitors', 10);
    $e['st']['terms'] = $how;
    nation_unrest_home($city, $now);
    nation_unrest_end($e, 'back', nation_line("unrest_{$how}", "{$how}/{$e['id']}", ['city' => city_name($city), 'b' => city_name($head)]), $now, 2);
    string_pulse_again($city);
}

/* ---- for the pages ---- */

/** What is going on. The event (1 query, kept), the Dons (1, kept) and the cities (2, kept). */
function nation_unrest_cards(bool $staff): array
{
    $now = time();
    $out = [];
    $all = nation_unrest();
    foreach ($all as $e) {
        if ($e['grp'] > 0 && $e['grp'] !== $e['id'] && array_filter($all, fn (array $x): bool => $x['id'] === $e['grp'])) {
            continue;                                                  // it is on the card of the city that began it
        }
        $out[] = nation_unrest_card($e, $staff, $now, $all);
    }
    $why = [];
    foreach (nation_cities() as $city => $c) {
        nation_player($city) || $why[$city] = $c['anger'];
    }
    arsort($why);
    $top = (int)array_key_first($why);
    if ($why && ($why[$top] >= 200 || $staff)) {
        $list = [];
        foreach (array_slice($why, 0, $staff ? 20 : 5, true) as $city => $n) {
            ($n >= 200 || $staff) && $list[] = [city_name($city), nation_anger_word($n) . ($staff ? ", {$n} of 1,000 and on its way to " . nation_anger_goes($city) : '')];
        }
        $out[] = ['id' => 0, 'at' => 'unrest', 'title' => 'How the cities feel', 'tag' => nation_anger_word($why[$top]), 'tone' => $why[$top] >= MCC_UNREST_AT['protest'] ? 'bad' : 'even', 'cities' => [$top],
            'line' => city_name($top) . ' is the angriest. What is under it is what it has against anybody, as it was last counted, and it counts four times a day. A point is worth ten of the thousand.', 'why' => array_slice(nation_anger_why($top), 0, 8), 'list' => $list, 'when' => nation_grudge($top)['at']];
    }
    return $out;
}

/** What an anger of so much is called. */
function nation_anger_word(int $anger): string
{
    $say = '';
    foreach (MCC_UNREST_WORDS as $from => $words) {
        $say = $anger >= $from ? $words : $say;
    }
    return $say;
}

/** One event as a card. Who is behind a plot, and what the odds are, only the staff reads. */
function nation_unrest_card(array $e, bool $staff, int $now, array $all = []): array
{
    [$city, $id] = [$e['city'], $e['id']];
    $name = city_name($city);
    $with = nation_unrest_with($e);
    $voices = [];
    $e['signs'] > 0 && $voices[] = ['From elsewhere, with a sign', number_format($e['signs'])];
    $e['calm'] > 0 && $voices[] = ['From elsewhere, for calm', number_format($e['calm'])];
    $settle = $staff ? [['unrest_settle', ['id' => $id], 'Settle it']] : [];
    $c = ['id' => $id, 'at' => 'unrest', 'cities' => [$city], 'when' => $e['next'], 'tone' => 'bad', 'levers' => $settle];
    $says = fn (string $for, string $calm): array => [['unrest_sign', ['id' => $id], $for], ['unrest_calm', ['id' => $id], $calm]];
    $d = nation_don($city);
    if ($e['kind'] === 'protest') {
        $tag = ['march' => 'Under the window', 'talks' => 'Talking', 'waits' => 'Waiting for rain', 'police' => 'The police came'][$e['phase']] ?? '';
        return ['title' => "A protest in {$name}", 'tag' => $tag, 'line' => $e['line'] !== '' ? $e['line'] : nation_line('unrest_march', "march/{$id}", $with), 'facts' => [['In the street', number_format($e['size'])], ['In front', $e['name']], ['They want', $with['ask']], ['The Don', $with['don']], ...$voices],
            'why' => $e['st']['why'] ?? array_slice(nation_anger_why($city), 0, 6), 'says' => $says('Carry a sign', 'Speak for calm')] + $c;
    }
    if ($e['kind'] === 'strike') {
        $along = array_filter($all, fn (array $x): bool => $x['grp'] === $id && $x['id'] !== $id);
        return ['title' => $along ? 'A general strike in ' . (count($along) + 1) . ' cities' : "A general strike in {$name}", 'tag' => 'Shut', 'when' => $e['ends'], 'cities' => [$city, ...array_column($along, 'city')], 'line' => nation_line('unrest_strike', "strike/{$id}", $with),
            'facts' => [['In front', $e['name']], ['They want', $with['ask']], ['Have stopped work', number_format($e['size'] + array_sum(array_column($along, 'size')))], ['Old Man Harrow has of the street there', nation_street($city) . ' in a hundred'], ...$voices], 'why' => $e['st']['why'] ?? array_slice(nation_anger_why($city), 0, 6),
            'list' => array_map(fn (array $x): array => [city_name($x['city']), 'With ' . $x['name'] . ' in front, for ' . (MCC_UNREST_ASKS[$x['about']] ?? 'something else')], array_values($along)), 'says' => $says('Stand with them', 'Speak for calm')] + $c;
    }
    if ($e['kind'] === 'coup') {
        if (!$staff) {
            return ['title' => "It is very quiet in {$name}", 'tag' => 'Rumours', 'when' => 0, 'line' => nation_line(($e['st']['warned'] ?? 0) ? 'unrest_told' : 'unrest_whisper', "whisper/{$id}", $with), ] + $c;
        }
        $odds = nation_coup_odds($e, $now);
        return ['title' => "A plot in {$name}", 'tag' => ['whisper' => 'Whispers', 'count' => 'Counting heads', 'night' => 'Tonight'][$e['phase']] ?? '', 'line' => "{$e['name']} wants the office of {$with['don']}. " . (($e['st']['warned'] ?? 0) ? 'The Don knows.' : 'The Don knows nothing yet.') . ' Everything on the list below makes it likelier or not.',
            'facts' => [['Comes off', "{$odds['odds']} times in a hundred"], ['The Don', $with['don']], ['What the Don counts for', number_format($d['clout'] ?? 0)], ['What the plotter counts for', number_format($e['st']['lead']['clout'] ?? 0)]], 'why' => $odds['why'], 'bar' => ['left' => 'It comes off', 'right' => 'The Don stays', 'at' => $odds['odds']],
            'list' => array_map(fn (array $b): array => [$b['name'], ['nervy' => 'Has not slept', 'kind' => 'Has second thoughts', 'sly' => 'Has a price', 'hot' => 'Brought a crowbar', 'proud' => 'Wants to be thanked', 'cold' => 'Has said nothing'][$b['temper']] ?? 'Is in on it'], $e['st']['backers'] ?? []),
            'levers' => [...(($e['st']['backed'] ?? 0) ? [] : [['unrest_back', ['id' => $id], 'Pay for the lorry']]), ...(($e['st']['warned'] ?? 0) ? [] : [['unrest_warn', ['id' => $id], 'Warn the Don']]), ...$settle]] + $c;
    }
    if ($e['phase'] === 'out') {
        return ['title' => "{$name} has left the union", 'tag' => 'Out', 'when' => $e['ends'], 'line' => $e['line'], 'facts' => [['Voted to go', nation_leave_share($e) . ' in a hundred'], ['Old Man Harrow has of the street there', nation_street($city) . ' in a hundred'], ['Out since', date('l j F', $e['st']['left'] ?? $e['began'])]],
            'levers' => $staff ? [['unrest_home', ['a' => $city], 'Bring it back']] : []] + $c;
    }
    return ['title' => "{$name} votes on leaving", 'tag' => 'A vote', 'when' => $e['ends'], 'tone' => 'even', 'line' => nation_line('unrest_ballot', "ballot/{$id}", $with), 'facts' => [['Would go', number_format($e['st']['yes'] ?? 0)], ['Would stay', number_format($e['st']['no'] ?? 0)], ['For it, out loud', $e['name']], ...$voices],
        'why' => $e['st']['why'] ?? [], 'bar' => ['left' => 'Leave', 'right' => 'Stay', 'at' => nation_leave_share($e)], 'list' => isset($e['st']['claims']) ? [['For leaving', $e['st']['claims'][0]], ['For staying', $e['st']['claims'][1]]] : [], 'says' => $says('Speak for leaving', 'Speak for staying')] + $c;
}

/** What is over. One query. */
function nation_unrest_past(bool $staff): array
{
    global $db;
    $tags = ['gave' => ['The Don gave in', 'good'], 'talks' => ['A promise', 'even'], 'tired' => ['They went home', 'even'], 'police' => ['The police', 'bad'], 'strike' => ['Became a strike', 'bad'], 'deal' => ['A deal', 'good'], 'took' => ['The office was taken', 'bad'], 'foiled' => ['The Don stayed', 'even'], 'nothing' => ['Came to nothing', 'even'],
        'stays' => ['It stays', 'good'], 'back' => ['Back in the union', 'good'], 'quiet' => ['Went quiet', 'even'], 'settled' => ['Settled', 'good'], 'late' => ['Blew over', 'even']];
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_nation_unrest` WHERE `ended` > 0 AND `line` <> \'\' ORDER BY `ended` DESC, `id` DESC LIMIT 12') as $r) {
        $e = nation_unrest_unpack($r);
        $name = city_name($e['city']);
        [$tag, $tone] = $tags[!$staff && $e['how'] === 'settled' ? 'late' : $e['how']] ?? ['Over', 'even'];       // things are only ever settled from one desk, and that is not for everybody
        $out[] = ['id' => $e['id'], 'at' => 'unrest', 'title' => ['protest' => "A protest in {$name}", 'strike' => "A strike in {$name}", 'coup' => $e['how'] === 'nothing' || ($e['how'] !== 'took' && $e['how'] !== 'foiled' && !$staff) ? "A quiet week in {$name}" : "A night in {$name}", 'leave' => "{$name} and the union"][$e['kind']] ?? $name,
            'tag' => $tag, 'tone' => $tone, 'line' => $e['line'], 'cities' => [$e['city']], 'when' => $e['ended'], 'why' => $e['kind'] === 'coup' && !$staff ? [] : ($e['st']['why'] ?? []), 'facts' => $staff && isset($e['st']['odds']) ? [['It would have come off', "{$e['st']['odds']} times in a hundred"]] : []];
    }
    return $out;
}

/** Why trade there is worse. */
function nation_unrest_trade(int $city, ?int $now = null): array
{
    $why = [];
    foreach (nation_unrest($city) as $e) {
        if ($e['phase'] === 'out') {
            $why[] = ['The city has left the union, and every crate needs two stamps', MCC_UNREST_TRADE['out']];
        } elseif ($e['kind'] === 'strike' && $e['ends'] > ($now ?? time())) {
            $why[] = ['A general strike, and every shutter is down', MCC_UNREST_TRADE['strike']];
        } elseif ($e['kind'] === 'protest') {
            $why[] = ['There is a crowd in the square, and it is not shopping', MCC_UNREST_TRADE['protest']];
        }
    }
    return $why;
}

/** A city that is out is not liked by those who govern the rest. */
function nation_unrest_live(): array
{
    $gone = array_column(array_filter(nation_unrest(), fn (array $e): bool => $e['phase'] === 'out'), 'city');
    $out = [];
    foreach ($gone && ($g = string_government()) !== null ? array_keys($g['in']) : [] as $them) {
        foreach ($gone as $city) {
            $city !== $them && $out[] = [$city, $them, city_name($city) . ' has left the union, and ' . city_name($them) . ' is one of those who run it', -14];
        }
    }
    return $out;
}

nation_part('unrest', ['step' => nation_unrest_step(...), 'cards' => nation_unrest_cards(...), 'past' => nation_unrest_past(...), 'trade' => fn (int $city): array => nation_unrest_trade($city), 'live' => nation_unrest_live(...)]);

/* ---- what an administrator can do ---- */

nation_lever('unrest_protest', ['at' => 'unrest', 'name' => 'Start a protest', 'line' => 'The people of a city march on the Hall, and the Don has to think of something within hours. Whatever that is has a price: a city that gets its way asks again.',
    'takes' => ['a' => 'city', 'arg' => ['any' => 'Whatever weighs most', 'cut' => 'A smaller cut', 'work' => 'A public work', 'peace' => 'Peace', 'toll' => 'No toll', 'law' => 'A law taken back']],
    'bar' => fn (array $args, bool $lock): ?string => nation_unrest_bar($args['a']) ?? (in_array($args['arg'], ['peace', 'toll', 'law'], true) && !nation_unrest_able($args['a'], $args['arg'], time())
        ? ['peace' => 'It is not at war. Nobody would know what to shout.', 'toll' => 'It has no toll, no embargo and no shut border to be rid of.', 'law' => 'There is no law in force there that they mind.'][$args['arg']] : null),
    'do' => function (array $args, int $staff, int $now): string {
        nation_protest_start($args['a'], $args['arg'] === 'any' ? '' : $args['arg'], $now) > 0 || string_no('Nobody came.');
        return 'They are on their way to the Hall in ' . city_name($args['a']) . '. The Don answers in three to five hours.';
    }]);
nation_lever('unrest_strike', ['at' => 'unrest', 'name' => 'Call a general strike', 'line' => 'A day or two with the shutters down. Trade falls, the Don counts for less, and so does the street money from there. Players\' companies, jobs and shifts go on as always.', 'heavy' => true,
    'takes' => ['a' => 'city', 'arg' => ['one' => 'This city', 'all' => 'Everywhere at once']],
    'bar' => fn (array $args, bool $lock): ?string => ($e = nation_unrest_open($args['a'])) !== null && $e['kind'] === 'protest' && !nation_player($args['a']) ? null : nation_unrest_bar($args['a']),
    'plan' => function (array $args): array {
        $n = $args['arg'] === 'all' ? count(array_filter(array_keys(hall_state()), fn (int $c): bool => !nation_player($c))) : 1;
        return [$n === 1 ? 'It lasts one to two days, and the Don may settle it sooner.' : "Up to {$n} cities stop at once, all but those whose Don is a player and those with a plot, a vote or a strike already. A protest becomes part of it.", 'Old Man Harrow has ' . MCC_UNREST_STREET . ' in a hundred of what the street usually brings, for as long as it lasts.', 'If they get nothing for it, they stay angry about that for days.'];
    },
    'do' => function (array $args, int $staff, int $now): string {
        $all = $args['arg'] === 'all' ? array_values(array_diff(array_keys(hall_state()), [$args['a']])) : [];
        $id = nation_strike_start([$args['a'], ...$all], $now);
        $id > 0 || string_no('Nobody put anything down.');
        $n = count(array_filter(nation_unrest(), fn (array $e): bool => $e['id'] === $id || $e['grp'] === $id));
        return $n > 1 ? "They have stopped work in {$n} cities." : 'They have stopped work in ' . city_name($args['a']) . '.';
    }]);
nation_lever('unrest_plot', ['at' => 'unrest', 'name' => 'Whisper to a plotter', 'line' => 'Somebody who counts in a city begins to think about the Don\'s chair. It takes a day, one of them may talk, and it may well fail.', 'heavy' => true, 'takes' => ['a' => 'city'],
    'bar' => fn (array $args, bool $lock): ?string => nation_unrest_bar($args['a']) ?? nation_coup_bar($args['a'], time()) ?? (turf_week_left() <= 2 * 86400 + 7200 ? 'It takes a day, and has to be over a day before they vote. It is too late in the week.' : null),
    'plan' => fn (array $args): array => ['If it comes off, the Don is out, and whoever did it has the office until Monday. The government falls if it needed that chair.', 'If it does not, whoever did it is in a cell, and the Don is the stronger for it for five days.', 'Neither is ever done to a player, or to a Don a player stands behind.'],
    'do' => function (array $args, int $staff, int $now): string {
        $id = nation_coup_start($args['a'], $now);
        $id > 0 || string_no('Nobody there would dare, or nobody who is not needed elsewhere.');
        $e = nation_unrest_open($args['a']);
        return "{$e['name']} is counting heads in " . city_name($args['a']) . '. As it stands it would come off ' . nation_coup_odds($e, $now)['odds'] . ' times in a hundred.';
    }]);
$nation_unrest_id = fn (string ...$kinds): callable => function (array $args, bool $lock) use ($kinds): ?string {
    foreach (nation_unrest() as $e) {
        if ($e['id'] === $args['id']) {
            return in_array($e['kind'], $kinds, true) && $e['phase'] !== 'out' ? null : 'That does not go with it.';
        }
    }
    return 'That is over.';
};
nation_lever('unrest_back', ['at' => 'unrest', 'name' => 'Back a plot', 'line' => 'Twenty times in a hundred more. If it fails all the same, the Don is as strong as after any other.', 'takes' => ['id' => 'hidden'], 'bar' => $nation_unrest_id('coup'),
    'do' => function (array $args, int $staff, int $now): string {
        $e = nation_unrest_hold($args['id']);
        ($e['st']['backed'] ?? 0) && string_no('You have paid for the lorry already.');
        $e['st']['backed'] = 1;
        nation_unrest_save($e);
        return 'There is a lorry now. It would come off ' . nation_coup_odds($e, $now)['odds'] . ' times in a hundred.';
    }]);
nation_lever('unrest_warn', ['at' => 'unrest', 'name' => 'Warn the Don', 'line' => 'A note under the door. Thirty times in a hundred less.', 'takes' => ['id' => 'hidden'], 'bar' => $nation_unrest_id('coup'),
    'do' => function (array $args, int $staff, int $now): string {
        $e = nation_unrest_hold($args['id']);
        ($e['st']['warned'] ?? 0) && string_no('The Don knows already.');
        nation_coup_warn($e, '');
        return 'The Don has read it twice and burnt it.';
    }]);
nation_lever('unrest_vote', ['at' => 'unrest', 'name' => 'Hold a vote on leaving', 'line' => 'A day of argument, then every resident of the city votes whether to leave the union. You choose the question, not the answer.', 'heavy' => true, 'takes' => ['a' => 'city'],
    'bar' => fn (array $args, bool $lock): ?string => nation_unrest_bar($args['a']) ?? nation_leave_bar($args['a'], time()),
    'plan' => fn (array $args): array => ['If they go, the city has no chair at the table and no law of the union for about a week, and a government that needed the chair falls.', 'Old Man Harrow has ' . MCC_UNREST_OUT . ' in a hundred of what its street usually brings, for as long as it is out.', 'The angrier it is and the worse it gets on with the others, the likelier it goes.'],
    'do' => function (array $args, int $staff, int $now): string {
        $id = nation_leave_start($args['a'], $now);
        $id > 0 || string_no('Nobody would print the ballots.');
        return 'They vote tomorrow at ' . date('H:i', $now + 86400) . '. If it were today, ' . nation_leave_share(nation_unrest_open($args['a'])) . ' in a hundred would go.';
    }]);
nation_lever('unrest_home', ['at' => 'unrest', 'name' => 'Bring a city back', 'line' => 'A city that has left comes home, on whatever terms it can get. It costs it dues or its pride.', 'takes' => ['a' => 'city'],
    'bar' => fn (array $args, bool $lock): ?string => !nation_out($args['a']) ? 'It has not gone anywhere.' : (nation_unrest_fits($args['a']) ? null : 'One more chair at the table would bring down a government with a player in it.'),
    'do' => function (array $args, int $staff, int $now): string {
        foreach (nation_unrest($args['a']) as $e) {
            if ($e['phase'] === 'out') {
                nation_unrest_returns(nation_unrest_hold($e['id']), $now);
                return city_name($args['a']) . ' is back at the table.';
            }
        }
        nation_unrest_home($args['a'], $now);
        return city_name($args['a']) . ' is back at the table.';
    }]);
nation_lever('unrest_calm', ['at' => 'unrest', 'name' => 'Calm a city', 'line' => 'It is less angry at once, and for two days after. A feast comes out of its own fund; a borrowed band is held against it by a neighbour.', 'takes' => ['a' => 'city', 'arg' => ['feast' => 'A feast, from its fund', 'band' => 'A band from its best friend']],
    'bar' => fn (array $args, bool $lock): ?string => nation_player($args['a']) ? 'The Don there is a player. They keep their own people happy.' : (nation_unrest_has($args['a'], 'feast', time()) ? 'They have not finished the last of it.' : ($args['arg'] === 'feast' && nation_unrest_room($args['a'], time()) < 2000 ? 'The fund has nothing to spare today.' : null)),
    'do' => function (array $args, int $staff, int $now): string {
        $a = $args['a'];
        $by = -100;
        if ($args['arg'] === 'feast') {
            $spent = nation_buys($a, min(60000, nation_unrest_room($a, $now)), 'bread, beer and a band');
            $spent > 0 || string_no('There was nobody there to buy a feast from.');
            nation_unrest_spent($a, $spent, $now);
            $by = -60 - min(60, intdiv($spent, 500));
            $said = 'It cost the fund $' . number_format($spent) . '.';
            nation_log('unrest', nation_line('unrest_feast', "feast/{$a}/{$now}", ['city' => city_name($a)]), $a, 0, 1, $spent);
        } else {
            $them = 0;
            $most = -101;
            foreach (nation_ties() as $t) {
                $x = $t['a'] === $a ? $t['b'] : ($t['b'] === $a ? $t['a'] : 0);
                $x > 0 && !nation_player($x) && $t['score'] > $most && [$them, $most] = [$x, $t['score']];
            }
            $them > 0 || string_no('It has no friends to borrow a band from.');
            nation_mark($a, $them, 'band', -12, city_name($a) . ' has borrowed a band from ' . city_name($them) . ' and is slow to send it back', 10);
            $said = city_name($them) . ' will want it back, and will remember.';
            nation_log('unrest', nation_line('unrest_borrow', "borrow/{$a}/{$now}", ['city' => city_name($a), 'b' => city_name($them)]), $a, $them);
        }
        nation_anger($a, $by);
        nation_unrest_flag($a, 'feast', 2, $now);
        return city_name($a) . ' is calmer by ' . -$by . " points. {$said}";
    }]);
nation_lever('unrest_stir', ['at' => 'unrest', 'name' => 'Stir a city up', 'line' => 'A rumour, or a list nailed to a door. It is angrier at once, and the rumour goes on for days. Nobody can say where it stops.', 'takes' => ['a' => 'city', 'arg' => ['joke' => 'A bad joke', 'list' => 'A list on the door', 'fire' => 'Everything at once']],
    'bar' => fn (array $args, bool $lock): ?string => nation_player($args['a']) ? 'The Don there is a player. Nobody sets a city on a player.' : (nation_unrest_has($args['a'], 'stirred', time()) ? 'It is still talking about the last one.' : null),
    'do' => function (array $args, int $staff, int $now): string {
        $a = $args['a'];
        [$by, $days] = ['joke' => [80, 1], 'list' => [180, 2], 'fire' => [320, 3]][$args['arg']];
        nation_anger($a, $by);
        nation_unrest_flag($a, 'stirred', $days, $now);
        nation_log('unrest', nation_line('unrest_stir', "stir/{$a}/{$now}", ['city' => city_name($a), 'don' => nation_don($a)['name'] ?? 'the caretaker']), $a);
        return city_name($a) . ': ' . lcfirst(nation_anger_word(nation_cities()[$a]['anger'])) . ', at ' . nation_cities()[$a]['anger'] . ' of 1,000.';
    }]);
nation_lever('unrest_settle', ['at' => 'unrest', 'name' => 'Settle it', 'line' => 'Whatever is on there ends today, without anybody winning. What it was about is still so.', 'takes' => ['id' => 'hidden'], 'bar' => $nation_unrest_id('protest', 'strike', 'coup', 'leave'),
    'do' => function (array $args, int $staff, int $now): string {
        $e = nation_unrest_hold($args['id']);
        $n = 0;
        foreach (array_filter(nation_unrest(), fn (array $x): bool => $x['id'] === $e['id'] || ($x['grp'] > 0 && $x['grp'] === $e['id'])) as $x) {
            $x = $x['id'] === $e['id'] ? $e : nation_unrest_hold($x['id']);
            nation_anger($x['city'], -40);
            nation_unrest_end($x, 'settled', nation_line(['coup' => 'unrest_nothing', 'leave' => 'unrest_off'][$x['kind']] ?? 'unrest_late', "settled/{$x['id']}", nation_unrest_with($x)), $now);
            $n++;
        }
        return $n > 1 ? "It is over in {$n} cities." : 'It is over in ' . city_name($e['city']) . '.';
    }]);

/* ---- what a player can say ---- */

/** One voice for each player and event: it is counted, and that is all it does to anybody but the crowd. */
function nation_unrest_voice(int $id, int $userid, string $says, int $now): string
{
    global $db;
    $e = nation_unrest_hold($id);
    if ($db->exec('INSERT IGNORE INTO `v4_nation_voices` (`event`, `userid`, `says`, `at`) VALUES (?, ?, ?, ?)', [$id, $userid, $says, $now]) !== 1) {
        string_no('You have had your say about this one.');
    }
    $col = $says === 'sign' ? 'signs' : 'calm';
    $db->exec("UPDATE `v4_nation_unrest` SET `{$col}` = `{$col}` + 1 WHERE `id` = ?", [$id]);
    unset($GLOBALS['mcc_nation_kept']['unrest']);
    $name = city_name($e['city']);
    return $says === 'sign' ? ($e['kind'] === 'leave' ? "You have told {$name} to go. Several people agreed with your hat." : "You carry a sign through {$name} for an hour. Nobody can read it, and everybody is glad of it.")
        : ($e['kind'] === 'leave' ? "You have told {$name} that it would be missed. Somebody wrote it down." : "You stand on a step in {$name} and ask for calm. A few people go home, and one of them thanks you.");
}

$nation_unrest_may = function (array $args, int $userid): ?string {
    foreach (nation_unrest() as $e) {
        if ($e['id'] === $args['id']) {
            return $e['kind'] === 'coup' || $e['phase'] === 'out' ? 'Nobody is asking.' : null;
        }
    }
    return 'They have all gone home.';
};
nation_say('unrest_sign', ['at' => 'unrest', 'name' => 'Carry a sign', 'line' => 'You stand with the crowd for an hour. It costs you nothing and earns you nothing, and the Don sees one more face.', 'takes' => ['id' => 'hidden'], 'who' => 'all', 'bar' => $nation_unrest_may,
    'do' => fn (array $args, int $userid, int $now): string => nation_unrest_voice($args['id'], $userid, 'sign', $now)]);
nation_say('unrest_calm', ['at' => 'unrest', 'name' => 'Speak for calm', 'line' => 'You ask them to go home. It costs you nothing and earns you nothing, and one or two may listen.', 'takes' => ['id' => 'hidden'], 'who' => 'all', 'bar' => $nation_unrest_may,
    'do' => fn (array $args, int $userid, int $now): string => nation_unrest_voice($args['id'], $userid, 'calm', $now)]);
unset($nation_unrest_id, $nation_unrest_may);
