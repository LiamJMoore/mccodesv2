<?php
declare(strict_types=1);

/**
 * LMCodes: those who want Old Man Harrow gone, and say so. HarrowPlots.php is the rich, the Dons and the gangs, who quietly stop paying; this is the street, in the open, with a name, a teapot and a list of demands.
 * The words are in engine/nation/rising.php.
 *
 * A MOVEMENT begins over something that has happened (MCC_RISING_GRIEFS), when what speaks for it comes to enough (rising_begin()). It has three to five leaders, who are residents with a part to play (MCC_RISING_ROLES), chapters in
 * cities, each with a strength of 0 to 100, and two or three demands that can all be met. It goes from whispers to pamphlets, to marches, to the week of the empty chairs (MCC_RISING_STAGES).
 *
 * HOW STRONG a chapter gets is a sum anybody can read: what speaks for the movement everywhere (rising_why()) and what is so in that city (rising_local()). Every three hours a chapter goes a part of the way there. The movement is as strong
 * as its three strongest chapters are on the average. All of it follows from the time and from crc32 of numbers written down, and nothing from how often it was looked at.
 *
 * WHAT HE CAN DO, and what each costs him later, in v4_nation_memory with the day it falls due (rising_price()):
 *   crush       quiet at once, heat at once. In four to nine days the one they took founds a larger one, or makes the one that is on larger
 *   buy         an envelope to a leader (harrow_spend()), and the movement slows down or splits. In two to six days it comes out, by odds he can read: they are thrown out, and the heat goes up
 *   give in     one demand at a time. A week of love, and then the Dons and the gangs have seen that asking works; and the next movement comes sooner and asks for more
 *   stall       an inquiry. They wait for it, two or three days, and it says nothing
 *   listen      he learns who they are and what comes next. Sometimes they find the man at the wall
 * If he does nothing it runs out, or it wins: his rate is held down for four days and a part of the vault goes to the funds of the cities. No office, gang or company changes hands by any of this, and it always mends by itself.
 *
 * PLOTS (HarrowPlots.php) go their own way. While one is on the movement gains by it and waits with the chairs until a strike is over; while he is held to his word it loses by it, and a cap that is lower already is left as it is.
 *
 * PLAYERS lose nothing by it and gain nothing. No leader is somebody a player counts on (string_free(), harrow_spared()): that is asked again at every look and before anything happens to them. There is no chapter in a city whose Don is a player.
 * A player may take a pamphlet or tell them to go home, once in a movement, and all players together weigh MCC_RISING_WORD points.
 *
 * NOBODY OUTSIDE HIS ROOM is told what he paid or whom he asked: rising_why(), the cards and the memory have two sets of words where there are two truths.
 *
 * WHEN THE CLOCK STANDS STILL so does the movement: hours nobody lived through are added to everything it waits for. One look, or one price, is one short transaction.
 * Locks: the movement, its memory, people by number, v4_hall_fund by city, v4_nation_city, v4_harrow_payers, v4_harrow.
 */
const MCC_RISING_LOOK = 3 * 3600;          // seconds between two looks at a movement, or for one
const MCC_RISING_REST = [7, 4];            // days from the end of one to the beginning of the next; and when the last one was given something
const MCC_RISING_STAGES = [                // stage => [what it is called, what it is, from what strength, hours in the stage before]
    'whispers' => ['Whispers', 'They meet, and say it is about cards.', 0, 0],
    'pamphlets' => ['Pamphlets', 'They have a printer.', 25, 20],
    'marches' => ['Marches', 'They walk through the cities, and say his name.', 45, 30],
    'chairs' => ['The week of the empty chairs', 'Nobody is to pay him. They put a chair out for him instead.', 62, 36],
];
const MCC_RISING_CHAIRS = [5, 2];          // days the chairs are out, and up to so many more
const MCC_RISING_WINS = 50;                // strength it has to have when they are over
const MCC_RISING_LOW = 12;                 // under this it is a few people and a kettle, and it is over
const MCC_RISING_DAYS = 21;                // the longest any of them lasts
const MCC_RISING_BEGINS = 45;              // points it takes for one to begin. One less for each day over a fortnight since the last one, or since he came, and twenty less at the most
const MCC_RISING_HEADS = [3, 5];
const MCC_RISING_CHAPTERS = 6;
const MCC_RISING_WORD = 3;                 // points, the most that players' pamphlets come to either way
const MCC_RISING_OLD = [5, 20, 45];        // points for each thing that is remembered, at most, and for how many days
const MCC_RISING_CELL = [480, 960];        // minutes
const MCC_RISING_MARTYR = [4, 9];          // days until they are remembered
const MCC_RISING_LEAKS = [2, 6];           // days until it comes out who was paid, if it does
const MCC_RISING_LOVE = 7;                 // days they are grateful
const MCC_RISING_HEAT = ['crush' => 40, 'cell' => 20, 'out' => 25, 'report' => 10, 'ears' => 8, 'gave' => -8, 'met' => -20, 'won' => -60, 'chairs' => 8, 'row' => 5];      // what it does to the heat. One scandal he orders is 40 (MCC_HARROW_AFTER)
const MCC_RISING_HEAT_MOST = 150;          // all that marching and chairs can add to it in one movement
const MCC_RISING_LOSS = [5, 500000];       // percent of the vault that goes when they win, and the most for one city
const MCC_RISING_CAP = [4, 7];             // days he is held to a rate: when they won, and when he gave it them
const MCC_RISING_GRIEFS = ['rate' => 'What he asks', 'police' => 'A visit from the police', 'refused' => 'A Don who said no', 'scandal' => 'A scandal nobody believes', 'law' => 'A law', 'war' => 'The war', 'martyr' => 'Somebody who went to a cell'];
const MCC_RISING_ROLES = [                 // role => [what they are called, what they do for it, in which stage it counts, points]
    'printer' => ['the printer', 'The printer has paper and ink', 'pamphlets', 6],
    'baker' => ['the baker', 'The baker sees that nobody marches hungry', 'marches', 6],
    'hothead' => ['the hothead', 'The hothead cannot be kept indoors', 'marches', 6],
    'saint' => ['the saint', 'Nobody can say a word against the saint', 'chairs', 6],
    'chair' => ['the one in the chair', 'Somebody runs a proper meeting', 'whispers', 4],
    'clerk' => ['the clerk', 'The clerk has a list of who has paid and who has not', 'chairs', 4],
    'lookout' => ['the lookout', 'Somebody stands at the corner and whistles', 'whispers', 4],
];
const MCC_RISING_ROLE_OF = ['press' => 'printer', 'books' => 'printer', 'butcher' => 'baker', 'bar' => 'baker', 'boxer' => 'hothead', 'organ' => 'saint', 'nurse' => 'saint', 'hot' => 'hothead', 'kind' => 'saint', 'cold' => 'clerk', 'sly' => 'printer', 'proud' => 'chair', 'nervy' => 'lookout'];
const MCC_RISING_TEMPERS = ['hot' => 'hot-tempered', 'cold' => 'cold', 'sly' => 'sly', 'proud' => 'proud', 'kind' => 'kind', 'nervy' => 'nervous'];
/** In a hundred, that it comes out that somebody was paid: words => points, added up in rising_odds(). */
const MCC_RISING_ODDS = ['proud' => 15, 'hot' => 15, 'nervy' => 10, 'kind' => 5, 'cold' => -5, 'sly' => -15];
const MCC_RISING_EARS = [30, 20];          // in a hundred, that they find the man at the wall; and so much more where there is a lookout
const MCC_RISING_WORKS = ['lamps' => 'street lamps', 'legal' => 'legal aid', 'cranes' => 'new cranes', 'gloves' => 'a boxing hall', 'library' => 'a reading room'];

/* ---- the row ---- */

function rising_unpack(?array $row): ?array
{
    if ($row === null) {
        return null;
    }
    foreach (['id', 'city', 'stage_at', 'strength', 'most', 'began', 'due', 'next', 'ended', 'took', 'signs', 'homes'] as $k) {
        $row[$k] = (int)$row[$k];
    }
    $row['st'] = firm_unpack_st((string)$row['st']) + ['seen' => 0, 'look' => 0, 'heat' => 0, 'old' => 0, 'gave' => 0, 'ears' => 0, 'stall' => 0, 'seat' => 0, 'said' => [], 'marks' => [], 'in' => [], 'ch' => [], 'asks' => []];
    return $row;
}

/**
 * The movement that is on, or null. One query, kept for the request: 'id', 'name', 'grief' => a key of MCC_RISING_GRIEFS, 'line' => what it is about, 'city' => where it began, 'stage' => a key of MCC_RISING_STAGES, 'stage_at', 'strength' 0 to 100,
 * 'began', 'due' => when it is over at the latest, 'signs' and 'homes' => pamphlets taken by players and players who told them to go home; and in 'st' 'ch' => [city => ['n' => strength, 'was' => three hours ago]], 'in' => leaders by seat, 'asks' => demands.
 * What is in 'st' is not for the public: the cards are.
 */
function nation_rising(): ?array
{
    global $db;
    return nation_kept('rising', fn (): ?array => rising_unpack($db->row("SELECT * FROM `v4_nation_rising` WHERE `slot` = 'on'")));
}

/** Its row under the lock, as it is now; whoever comes too late is told no. */
function rising_hold(int $id = 0): array
{
    global $db;
    $p = rising_unpack($db->row("SELECT * FROM `v4_nation_rising` WHERE `slot` = 'on' FOR UPDATE"));
    return $p !== null && ($id === 0 || $p['id'] === $id) ? $p : string_no('That is over already.');
}

function rising_keep(array $p): void
{
    global $db;
    $p['strength'] = rising_strength($p);
    $db->exec('UPDATE `v4_nation_rising` SET `stage` = ?, `stage_at` = ?, `strength` = ?, `most` = GREATEST(`most`, ?), `due` = ?, `next` = ?, `st` = ? WHERE `id` = ?', [$p['stage'], $p['stage_at'], $p['strength'], $p['strength'], $p['due'], $p['next'], firm_pack($p['st']), $p['id']]);
    unset($GLOBALS['mcc_nation_kept']['rising']);
}

/** The average of the three strongest chapters. */
function rising_strength(array $p): int
{
    $n = array_column($p['st']['ch'], 'n');
    rsort($n);
    $n = array_slice($n, 0, 3);
    return $n ? intdiv(array_sum($n), count($n)) : 0;
}

/** Those who still lead it: seat => them. $true: without those who have been paid not to. */
function rising_in(array $p, bool $true = false): array
{
    return array_filter($p['st']['in'], fn (array $l): bool => $l['out'] === '' && !($true && $l['sold'] > 0));
}

/** The strongest chapter: a city. */
function rising_heart(array $p): int
{
    $n = array_map(fn (array $c): int => $c['n'], $p['st']['ch']);
    arsort($n);
    return (int)(array_key_first($n) ?? $p['city']);
}

/** Something that weighs for a while: $points until $days are over, beginning $after days from now. $secret: what his room reads instead of $words. */
function rising_mark(array &$p, string $words, int $points, float $days, int $now, float $after = 0, string $secret = ''): void
{
    $p['st']['marks'][] = [$words, $points, $now + (int)($after * 86400), $now + (int)(($after + $days) * 86400), $secret];
}

/** Heat from marching and from chairs, which has a limit, or from something he did, which has not. The row of v4_harrow is the last that is locked. */
function rising_heat(array &$p, string $what): void
{
    $by = MCC_RISING_HEAT[$what];
    if (in_array($what, ['chairs', 'row'], true)) {
        $by = min($by, max(0, MCC_RISING_HEAT_MOST - $p['st']['heat']));
        $p['st']['heat'] += $by;
    }
    $by !== 0 && harrow_heat($by);
}

/** People in a city are angrier, up to a point, or less so. Never where a player is Don. */
function rising_anger(int $city, int $by): void
{
    if (!nation_player($city) && ($by < 0 || nation_cities()[$city]['anger'] < 500)) {
        nation_anger($city, $by);
    }
}

/** One line for everybody, about the movement. */
function rising_tell(array $p, string $key, string $seed, array $with = [], int $city = 0, int $weight = 1): void
{
    nation_log('rising', nation_line($key, "rising/{$p['id']}/{$seed}", $with + ['m' => $p['name'], 'city' => city_name($city > 0 ? $city : $p['city'])]), $city > 0 ? $city : $p['city'], 0, $weight);
}

/** Something that was done and will be remembered. $open: from when anybody may read the line, 0 for never yet. $due: when its price is asked. */
function rising_remember(array $p, string $what, array $with, int $now, int $open, int $due = 0, int $odds = 100, int $money = 0): int
{
    global $db;
    $city = (int)($with['at'] ?? $p['city']);
    $line = nation_line("rising_mem_{$what}", "rising/{$p['id']}/{$what}/" . ($with['who'] ?? $with['what'] ?? ''), array_diff_key($with, ['id' => 1, 'at' => 1]) + ['m' => $p['name'], 'city' => city_name($city)]);
    return $db->insert('v4_nation_memory', ['rising' => $p['id'], 'at' => $now, 'what' => $what, 'who' => (int)($with['id'] ?? 0), 'name' => (string)($with['who'] ?? $with['what'] ?? ''), 'city' => $city, 'line' => substr(ucfirst($line), 0, 255), 'money' => $money, 'open' => $open, 'due' => $due, 'odds' => $odds]);
}

/** A number of seconds between so many days and so many, the same for the same seed. */
function rising_days(array $days, string $seed): int
{
    return $days[0] * 86400 + crc32("rising/days/{$seed}") % (($days[1] - $days[0]) * 86400);
}

/* ---- what speaks for it ---- */

/** Everywhere: [[words, points, what his room reads instead or ''], ...]. Every chapter is on its way to the sum of these and its own (rising_local()). No query but his row, and the war. */
function rising_why(array $p, int $now): array
{
    $h = harrow();
    $rate = harrow_rate($now);
    $plot = harrow_plot();
    $days = intdiv(max(0, $now - $p['began']), 86400);
    $war = $p['grief'] !== 'war' && function_exists('nation_war') && nation_war() !== null;
    $why = [
        ['How hot the city is on Old Man Harrow', min(45, intdiv($h['heat'], 14)), ''],
        [$rate > MCC_HARROW_FAIR ? 'He asks for more than people are used to' : 'He asks for less than people are used to', max(-20, min(24, intdiv(3 * ($rate - MCC_HARROW_FAIR), 2))), ''],
        [$days < 4 ? 'What it is about has only just happened' : 'What it is about has not been forgotten yet', max(0, ($p['grief'] === 'martyr' ? 28 : 20) - 2 * $days), ''],
        ['They remember what was done to the last ones', max(0, $p['st']['old']), ''],
        [$h['strike'] > $now ? 'Others have stopped paying as well' : 'There is talk that others mean to stop paying', $plot !== null ? 8 : 0, $h['strike'] > $now ? '' : 'Somebody else is plotting, and it is in the air'],
        ['He has said how much he will take, and is keeping to it', $h['cap_until'] > $now ? -15 : 0, ''],
        ['There is a war on, and people have other things to be angry about', $war ? -8 : 0, ''],
        [$p['signs'] >= $p['homes'] ? 'People from out of town have taken their pamphlets' : 'People from out of town have told them to go home', max(-MCC_RISING_WORD, min(MCC_RISING_WORD, $p['signs'] - $p['homes'])), ''],
    ];
    $led = array_column(rising_in($p, true), null, 'role');
    foreach (MCC_RISING_ROLES as $role => [, $does, $stage, $points]) {
        isset($led[$role]) && $stage === $p['stage'] && $why[] = [$does, $points, ''];
    }
    count(rising_in($p)) < 2 && $why[] = ['There is hardly anybody left to speak for them', -12, ''];
    foreach ($p['st']['marks'] as [$words, $points, $from, $until, $secret]) {
        $from <= $now && $until > $now && $why[] = [$words, $points, $secret];
    }
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    usort($why, fn (array $a, array $b): int => abs($b[1]) <=> abs($a[1]));
    return $why;
}

/** In one city: [[words, points], ...]. No query of its own but what the parts keep. */
function rising_local(array $p, int $city): array
{
    $anger = intdiv(nation_cities()[$city]['anger'] - MCC_NATION_ANGER, 10);
    $here = array_filter(rising_in($p, true), fn (array $l): bool => $l['city'] === $city);
    $don = nation_don($city);
    return array_values(array_filter([
        [$anger > 0 ? 'People there are angry already' : 'People there are content', max(-5, min(25, $anger))],
        ['One of the leaders lives there', $here ? 10 : 0],
        ['It began there', $city === $p['city'] ? 5 : 0],
        ['The Don there looks the other way', $don !== null && $don['loyal'] !== null && $don['loyal'] < 35 ? 5 : 0],
        ['The city has left the union', nation_out($city) ? 5 : 0],
        ['People are in the streets there about something else as well', in_array($city, rising_unrest(), true) ? 8 : 0],
    ], fn (array $w): bool => $w[1] !== 0));
}

/** The cities where there is a protest or worse (NationUnrest.php). Asked once in a request. */
function rising_unrest(): array
{
    return nation_kept('rising_unrest', fn (): array => array_map(fn (array $u): int => (int)($u['city'] ?? 0), array_values(array_filter(function_exists('nation_unrest') ? nation_unrest() : [], is_array(...)))));
}

/** Its mood, from what weighs the most: [a word, a sentence]. */
function rising_mood(array $p, int $now): array
{
    $marks = array_filter($p['st']['marks'], fn (array $m): bool => $m[2] <= $now && $m[3] > $now);
    usort($marks, fn (array $a, array $b): int => abs($b[1]) <=> abs($a[1]));
    $to = max(0, min(100, array_sum(array_column(rising_why($p, $now), 1))));
    return match (true) {
        count(rising_in($p)) < 2 => ['Afraid', 'They look at the door a good deal.'],
        $marks && $marks[0][1] >= 10 => ['Bitter', 'They have been wronged, and it agrees with them.'],
        $marks && $marks[0][1] <= -10 => ['Quiet', 'They are waiting, and do not all say what for.'],
        $to >= $p['strength'] + 12 => ['Hopeful', 'They have begun to buy more chairs.'],
        $to <= $p['strength'] - 12 => ['Tired', 'The speeches are getting shorter, which nobody minds.'],
        $p['stage'] === 'chairs' => ['Certain', 'They have never been so sure of anything, or so hungry.'],
        default => ['Patient', 'They have been waiting for years. A week more is nothing.'],
    };
}

/* ---- who ---- */

/** What somebody would be in it: what they do for a living or are like, if nobody is that yet. */
function rising_role(string $trade, string $temper, array $taken): string
{
    foreach ([MCC_RISING_ROLE_OF[$trade] ?? '', MCC_RISING_ROLE_OF[$temper] ?? '', ...array_keys(MCC_RISING_ROLES)] as $role) {
        if ($role !== '' && !in_array($role, $taken, true)) {
            return $role;
        }
    }
    return 'chair';
}

/** Which of these nothing may happen to, and who may not lead: whoever a player counts on, carries, is owed by, is on good terms with or is hunting, whose company or gang has a player in it, who is in office, or away at a war. id => anything for those who are free. $now: also not on a train nor in the middle of a fight. */
function rising_free(array $ids, bool $now = false): array
{
    global $db;
    $in = implode(', ', array_map(intval(...), $ids));
    if ($in === '') {
        return [];
    }
    $free = array_diff_key(string_free($ids), harrow_spared($ids), $now ? string_busy($ids) : []);
    $here = $db->all("SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 WHERE `r`.`userid` IN ({$in}) AND `r`.`state` = 1 AND NOT EXISTS (SELECT 1 FROM `v3_bounties` AS `b` INNER JOIN `users` AS `bp` ON `bp`.`userid` = `b`.`placer` AND `bp`.`user_level` <> 0 WHERE `b`.`status` = 'open' AND `b`.`target` = `r`.`userid`)
        AND (`u`.`gang` = 0 OR NOT EXISTS (SELECT 1 FROM `users` AS `g` WHERE `g`.`gang` = `u`.`gang` AND `g`.`user_level` <> 0)) AND NOT EXISTS (SELECT 1 FROM `v4_hall_terms` AS `t` WHERE `t`.`userid` = `r`.`userid` AND `t`.`closed` = 0 AND `t`.`ousted` = 0)
        AND NOT EXISTS (SELECT 1 FROM `v4_king_patrons` AS `kp` WHERE `kp`.`climber` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_king_owed` AS `ko` WHERE `ko`.`resident` = `r`.`userid` AND `ko`.`owed` > 0) AND NOT EXISTS (SELECT 1 FROM `v4_resident_bonds` AS `rb` WHERE `rb`.`resident` = `r`.`userid` AND `rb`.`standing` >= 3)"
        . (function_exists('nation_war_free') ? ' AND ' . nation_war_free() : ''));
    return array_intersect_key($free, array_flip(array_map(intval(...), array_column($here, 'userid'))));
}

/** Up to $n people of a city who could lead it, those with something put by first, for they can be talked to: [['id', 'name', 'trade', 'temper'], ...]. All by index, some thirty of them looked at. */
function rising_people(int $city, int $n, string $seed, array $not = []): array
{
    global $db;
    $ends = $db->row('SELECT MIN(`userid`) AS `a`, MAX(`userid`) AS `b` FROM `v4_residents` WHERE `state` = 1 AND `home` = ?', [$city]);
    if ($ends === null || $ends['a'] === null) {
        return [];
    }
    $from = (int)$ends['a'] + crc32("rising/people/{$seed}/{$city}") % max(1, (int)$ends['b'] - (int)$ends['a'] + 1);
    $rows = [];
    foreach (['>=', '<'] as $side) {
        $rows += array_column(count($rows) >= 30 ? [] : $db->all("SELECT `r`.`userid`, `r`.`trade`, `r`.`temper`, `u`.`username`, `m`.`saved` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 AND `u`.`jail` = 0 AND `u`.`hospital` = 0
            LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `r`.`userid` {$side} ? ORDER BY `r`.`userid` LIMIT 30", [$city, $from]), null, 'userid');
    }
    foreach (harrow_plot()['st']['in'] ?? [] as $m) {                  // one thing at a time
        $not[] = $m['boss'];
    }
    $rows = array_diff_key($rows, array_flip($not));
    $rows = array_intersect_key($rows, rising_free(array_keys($rows)));
    uasort($rows, fn (array $a, array $b): int => [$b['saved'] !== null, crc32("{$seed}/{$a['userid']}")] <=> [$a['saved'] !== null, crc32("{$seed}/{$b['userid']}")]);
    return array_map(fn (array $r): array => ['id' => (int)$r['userid'], 'name' => resident_plain((string)$r['username']), 'trade' => (string)$r['trade'], 'temper' => (string)$r['temper']], array_slice(array_values($rows), 0, $n));
}

/** Somebody new at the front. 'out' is '' while they are in it: cell, thrown, left. 'till' is when a cell is over; 'sold' that they have been paid; 'open' that anybody knows the name; 'known' that his room does. */
function rising_joins(array &$p, array $who, int $city, bool $open, string $role = ''): int
{
    $seat = ++$p['st']['seat'];
    $role = $role !== '' ? $role : rising_role($who['trade'], $who['temper'], array_column(rising_in($p), 'role'));
    $p['st']['in'][$seat] = ['id' => $who['id'], 'name' => $who['name'], 'role' => $role, 'temper' => $who['temper'], 'city' => $city, 'out' => '', 'till' => 0, 'sold' => 0, 'open' => $open ? 1 : 0, 'known' => 0];
    return $seat;
}

/* ---- how one begins ---- */

/** What there is to be angry about at the moment: [[grievance, city, what is put in its line], ...], the freshest sort first. Four short queries. */
function rising_griefs(int $now): array
{
    global $db;
    $h = harrow();
    $since = $now - 4 * 86400;
    $out = [];
    foreach ($db->all("SELECT `city`, `kind`, `state`, `after`, `player` FROM `v4_harrow_orders` WHERE `at` > ? AND `state` IN ('obeyed', 'refused') ORDER BY `id` DESC LIMIT 20", [$since]) as $o) {
        if ((int)$o['player'] === 0) {
            $out[] = [match (true) { $o['after'] === 'scandal' => 'scandal', $o['after'] === 'police', $o['kind'] === 'police' && $o['state'] === 'obeyed' => 'police', $o['state'] === 'refused' => 'refused', default => '' }, (int)$o['city'], []];
        }
    }
    $war = function_exists('nation_war') ? nation_war() : null;
    $war !== null && $out[] = ['war', (int)$war['a'], []];
    ($law = rising_law()) !== null && $out[] = ['law', 0, []];
    (harrow_rate($now) >= 14 || $h['heat'] >= 300 || ($h['rate'] > $h['rate_was'] && $h['rate_at'] > $since)) && $out[] = ['rate', 0, []];
    return array_values(array_filter($out, fn (array $g): bool => $g[0] !== '' && ($g[1] === 0 || !nation_player($g[1]))));
}

/** A law in force that people could want gone, or null: ['id', 'key', 'name', ...]. One that a player put up is theirs, and nobody asks for it. One query, when there is such a law. */
function rising_law(): ?array
{
    foreach (function_exists('nation_law_seen') ? ['order', 'toll'] : [] as $key) {
        if (($law = nation_law($key)) !== null) {
            return (nation_law_seen((int)$law['id'])['player'] ?? 1) === 0 ? $law : null;
        }
    }
    return null;
}

/** Nothing is on: does something begin? Whoever was last given something is back sooner. Returns whether it did. */
function rising_begin(int $now): bool
{
    global $db;
    $last = $db->row('SELECT `r`.`id`, `r`.`ended`, (SELECT COUNT(*) FROM `v4_nation_memory` AS `m` WHERE `m`.`rising` = `r`.`id` AND `m`.`what` = \'gave\') AS `gave` FROM `v4_nation_rising` AS `r` ORDER BY `r`.`id` DESC LIMIT 1');
    if ($last !== null && (int)$last['ended'] > $now - MCC_RISING_REST[(int)$last['gave'] > 0 ? 1 : 0] * 86400) {
        return false;
    }
    if ($db->value("SELECT 1 FROM `v4_nation_memory` WHERE `due` > 0 AND `what` = 'jailed' LIMIT 1") !== null) {        // somebody was taken, and it will be about them (rising_price())
        return false;
    }
    $id = (int)($last['id'] ?? 0) + 1;
    if (harrow_rate($now) < 1 || crc32("rising/begins/{$id}/" . intdiv($now, MCC_RISING_LOOK)) % 3 !== 0) {       // not on every evening that it could
        return false;
    }
    $quiet = max(0, min(20, intdiv($now - (int)($last['ended'] ?? harrow()['since']), 86400) - 14));
    $griefs = rising_griefs($now);
    $griefs === [] && $quiet >= 14 && $griefs[] = ['rate', 0, []];     // after a month there is always the principle of the thing
    if (!$griefs) {
        return false;
    }
    [$grief, $city, $with] = $griefs[0];
    $city = $city > 0 ? $city : rising_where([], "{$id}");
    $like = rising_unpack(['id' => $id, 'city' => $city, 'grief' => $grief, 'name' => '', 'stage' => 'whispers', 'stage_at' => $now, 'strength' => 0, 'most' => 0, 'began' => $now, 'due' => 0, 'next' => 0, 'ended' => 0, 'took' => 0, 'signs' => 0, 'homes' => 0, 'st' => '']);
    $like['st']['old'] = rising_old($now)[0];
    $points = array_sum(array_column(rising_why($like, $now), 1)) + 12 + array_sum(array_column($city > 0 ? rising_local($like, $city) : [], 1));     // 12: it has leaders yet to come, and hardly anybody left is not among them
    return $city > 0 && $points >= MCC_RISING_BEGINS - $quiet && rising_found($grief, $city, $now, $with) > 0;
}

/** The angriest city that no player governs and that has no chapter yet, or 0. */
function rising_where(array $not, string $seed): int
{
    $at = [];
    foreach (nation_cities() as $city => $c) {
        in_array($city, $not, true) || nation_player($city) || $at[$city] = $c['anger'] + crc32("rising/where/{$seed}/{$city}") % 40;
    }
    arsort($at);
    return (int)(array_key_first($at) ?? 0);
}

/** What those who come after remember: [points, how many times somebody was given something by the last]. One query. */
function rising_old(int $now): array
{
    global $db;
    [$each, $most, $days] = MCC_RISING_OLD;
    $r = $db->row("SELECT COUNT(*) AS `n`, COALESCE(SUM(`what` = 'gave' AND `rising` = (SELECT MAX(`id`) FROM `v4_nation_rising`)), 0) AS `gave` FROM `v4_nation_memory` WHERE `at` > ? AND `open` > 0 AND `open` <= ?", [$now - $days * 86400, $now]);
    return [min($most, $each * (int)$r['n']), (int)$r['gave']];
}

/**
 * One is founded. $grief: a key of MCC_RISING_GRIEFS, $city: where, $with: what goes into its line ('who' for a martyr, with 'id' if it is known). Returns its number, or 0 when there is nobody to lead it.
 * A transaction of its own, or the caller's. Of two at once the second is told no.
 */
function rising_found(string $grief, int $city, int $now, array $with = []): int
{
    global $db;
    $id = (int)$db->value('SELECT MAX(`id`) FROM `v4_nation_rising`', [], 0) + 1;       // what is decided by it is decided before it has a row
    $martyr = $grief === 'martyr';
    [$old, $gave] = rising_old($now);
    $name = $martyr && crc32("rising/name/{$id}") % 2 === 0 ? "The Friends of {$with['who']}" : nation_line('rising_name_a', "rising/a/{$id}") . ' ' . nation_line('rising_name_b', "rising/b/{$id}");
    $line = nation_line("rising_grief_{$grief}", "rising/{$id}", ['city' => city_name($city), 'n' => harrow_rate($now)] + array_diff_key($with, ['id' => 1]));
    $p = rising_unpack(['id' => $id, 'name' => substr($name, 0, 80), 'grief' => $grief, 'line' => $line, 'city' => $city, 'stage' => 'whispers', 'stage_at' => $now, 'strength' => 0, 'most' => 0, 'began' => $now, 'due' => $now + MCC_RISING_DAYS * 86400, 'next' => $now + MCC_RISING_LOOK, 'ended' => 0, 'took' => 0, 'signs' => 0, 'homes' => 0, 'st' => '']);
    $p['st']['old'] = $old;
    $p['st']['gave'] = $gave;
    $p['st']['seen'] = $now;
    $at = 14 + intdiv($old, 2) + ($martyr ? 10 : 0);
    $p['st']['ch'][$city] = ['n' => $at, 'was' => $at];
    $more = rising_where([$city], (string)$id);
    $more > 0 && $p['st']['ch'][$more] = ['n' => intdiv($at * 2, 3), 'was' => intdiv($at * 2, 3)];
    [$least, $most] = MCC_RISING_HEADS;
    $n = min($most, $least + crc32("rising/heads/{$id}") % 2 + ($martyr ? 1 : 0) + ($old >= 15 ? 1 : 0));
    if ($martyr && ($with['id'] ?? 0) > 0 && isset(rising_free([(int)$with['id']])[(int)$with['id']])) {       // the one it is about, if they are still here and nobody holds them
        $r = $db->row('SELECT `r`.`trade`, `r`.`temper`, `r`.`home` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 AND `u`.`jail` = 0 WHERE `r`.`userid` = ? AND `r`.`state` = 1', [(int)$with['id']]);
        $r !== null && !nation_player((int)$r['home']) && rising_joins($p, ['id' => (int)$with['id'], 'name' => (string)$with['who'], 'trade' => (string)$r['trade'], 'temper' => (string)$r['temper']], (int)$r['home'], false, 'saint');
    }
    foreach ($more > 0 ? [$more, $city] : [$city] as $i => $c) {       // one or two from the second city, and the others from the first
        $wants = $i === 0 && $more > 0 ? min(2, $n - 2) : $n - count($p['st']['in']);
        foreach (rising_people($c, max(0, $wants), "{$id}", array_column($p['st']['in'], 'id')) as $who) {
            rising_joins($p, $who, $c, false);
        }
    }
    if (count($p['st']['in']) < $least) {
        return 0;
    }
    $p['st']['asks'] = rising_demands($p, 2 + ($martyr || $gave > 0 ? 1 : 0), $now, $with);
    return $db->transaction(function () use ($db, $p, $city, $now): int {
        $row = array_diff_key($p, ['ended' => 1, 'took' => 1, 'signs' => 1, 'homes' => 1]);
        $row['strength'] = $row['most'] = rising_strength($p);
        $row['st'] = firm_pack($p['st']);
        if ($db->exec("INSERT IGNORE INTO `v4_nation_rising` (`slot`, `" . implode('`, `', array_keys($row)) . "`) VALUES ('on'" . str_repeat(', ?', count($row)) . ')', array_values($row)) !== 1) {
            string_no('There is one on already.');
        }
        unset($GLOBALS['mcc_nation_kept']['rising']);
        nation_log('rising', $p['line'], $city, 0, 1);
        rising_tell($p, 'rising_starts', 'starts', [], $city, 2);
        nation_wake('rising', $p['next']);
        harrow_note('rising', nation_line('rising_room_starts', "{$p['id']}", ['m' => $p['name'], 'city' => city_name($city)]), ['city' => $city]);
        return $p['id'];
    });
}

/* ---- what they want ---- */

/** Two or three things that can be done: [['k' => rate, work, free, law, sorry or inquiry, 'arg', 'city', 'who', 'met' => 0, 1 done, 2 fallen away, 'since' => from when it has been so], ...]. What it is about comes first. */
function rising_demands(array $p, int $n, int $now, array $with = []): array
{
    $rate = harrow_rate($now);
    $could = [];
    $rate >= 5 && $could['rate'] = ['arg' => (string)max(0, min($rate - 3, MCC_HARROW_FAIR + 1 - crc32("rising/rate/{$p['id']}") % 3 - 2 * $p['st']['gave']))];
    ($law = rising_law()) !== null && $could['law'] = ['arg' => $law['key'], 'who' => $law['name']];
    foreach (array_keys($p['st']['ch']) as $city) {
        $c = hall_state()[$city];
        $works = array_values(array_diff(array_keys(MCC_RISING_WORKS), $c['works']));
        if (!isset($could['work']) && nation_don($city) !== null && $works) {
            $could['work'] = ['arg' => $works[crc32("rising/work/{$p['id']}") % count($works)], 'city' => $city];
        }
    }
    $could += ['sorry' => [], 'inquiry' => []];
    $first = ['rate' => 'rate', 'law' => 'law', 'police' => 'inquiry', 'scandal' => 'inquiry', 'martyr' => 'sorry', 'refused' => 'rate', 'war' => 'work'][$p['grief']];
    uksort($could, fn (string $a, string $b): int => [$a !== $first, crc32("rising/asks/{$p['id']}/{$a}")] <=> [$b !== $first, crc32("rising/asks/{$p['id']}/{$b}")]);
    $out = [];
    foreach (array_slice($could, 0, $n, true) as $k => $a) {
        $out[] = ['k' => $k, 'met' => 0, 'since' => 0] + $a + ['arg' => '', 'city' => $p['city'], 'who' => ''];
    }
    return $out;
}

/** A demand in words. $short: as it goes into another sentence. */
function rising_ask(array $a, bool $short = false): string
{
    return match ($a['k']) {
        'rate' => $short ? "{$a['arg']} in the hundred" : ($a['arg'] === '0' ? 'Nothing at all for Old Man Harrow, for a week' : "No more than {$a['arg']} in the hundred for Old Man Harrow, for a week"),
        'work' => $short ? MCC_RISING_WORKS[$a['arg']] . ' in ' . city_name($a['city']) : ucfirst(MCC_RISING_WORKS[$a['arg']]) . ' for ' . city_name($a['city']),
        'free' => $short ? "the release of {$a['who']}" : "{$a['who']} let out of the cell",
        'law' => $short ? "the end of the law called {$a['who']}" : "An end to the law called {$a['who']}",
        'sorry' => $short ? 'an apology' : 'An apology, where everybody can read it',
        default => $short ? 'an inquiry' : 'An inquiry, with a chairman they have heard of',
    };
}

/** What has been met since, by anybody, and what nobody can be asked for any more. Puts it in $p; returns the numbers of those that have just been met. */
function rising_asked(array &$p, int $now): array
{
    global $db;
    $met = [];
    foreach ($p['st']['asks'] as $i => &$a) {
        if ($a['met'] > 0) {
            continue;
        }
        $c = hall_state()[$a['city']] ?? null;
        $so = match ($a['k']) {
            'rate' => harrow_rate($now) <= (int)$a['arg'],
            'work' => $c !== null && in_array($a['arg'], $c['works'], true),
            'law' => function_exists('nation_law') && nation_law($a['arg']) === null,
            default => false,
        };
        if ($a['k'] === 'free') {
            $l = $p['st']['in'][(int)$a['arg']] ?? null;
            if ($l === null || $l['out'] !== 'cell' || $l['till'] <= $now || (int)$db->value('SELECT `jail` FROM `users` WHERE `userid` = ?', [$l['id']], 0) === 0) {
                $a['met'] = 2;                                         // they are out, and nobody was asked
            }
        } elseif ($a['k'] === 'work' && !$so && nation_don($a['city']) === null) {
            $a['met'] = 2;                                             // nobody there can sign for it, or it is a player's business now
        } elseif (!$so) {
            $a['since'] = 0;
        } elseif ($a['k'] === 'rate' && ($a['since'] === 0 || $a['since'] > $now - 86400)) {
            $a['since'] = $a['since'] ?: $now;                         // they give it a day, to see whether it is true
        } else {
            $a['met'] = 1;
            $met[] = $i;
        }
    }
    unset($a);
    if (!array_filter($p['st']['asks'], fn (array $a): bool => $a['met'] < 2)) {
        $p['st']['asks'][] = ['k' => 'sorry', 'met' => 0, 'since' => 0, 'arg' => '', 'city' => $p['city'], 'who' => ''];
    }
    return $met;
}

/** One of them has been given what it wants: what it does at once, and what is remembered. The heat is for the caller, who does it last. In the transaction. */
function rising_given(array &$p, int $i, int $now): void
{
    $a = $p['st']['asks'][$i];
    $p['st']['asks'][$i]['met'] = 1;
    rising_mark($p, 'They have been given something, and are admiring it', -12, 5, $now);
    rising_tell($p, "rising_gave_{$a['k']}", "gave/{$i}", ['n' => $a['arg'], 'who' => $a['who'], 'what' => $a['k'] === 'work' ? MCC_RISING_WORKS[$a['arg']] : rising_ask($a, true)], $a['city'], 2);
    rising_remember($p, 'gave', ['what' => rising_ask($a, true), 'at' => $a['city']], $now, $now, $now + MCC_RISING_LOVE * 86400);
    foreach (array_keys($p['st']['ch']) as $city) {
        rising_anger($city, -15);
    }
}

/** Whether there is nothing left that they want. */
function rising_content(array $p): bool
{
    return !array_filter($p['st']['asks'], fn (array $a): bool => $a['met'] === 0) && array_filter($p['st']['asks'], fn (array $a): bool => $a['met'] === 1);
}

/* ---- the clock ---- */

/** A price that is due, or a look at the one that is on, or whether one begins. One of them each time. */
function rising_step(int $now): int
{
    global $db;
    harrow(true);
    harrow_plot(true);
    $m = $db->row('SELECT * FROM `v4_nation_memory` WHERE `due` > 0 AND `due` <= ? ORDER BY `due`, `id` LIMIT 1', [$now]);
    if ($m !== null) {
        rising_price($m, $now);
        return $now + 60;
    }
    $p = nation_rising();
    if ($p !== null) {
        $next = $p['next'];
        if ($next <= $now) {
            rising_look($p['id'], $now);
            $next = $now + MCC_RISING_LOOK;
        }
    } else {
        rising_begin($now);
        $next = $now + MCC_RISING_LOOK;
    }
    $due = (int)$db->value('SELECT MIN(`due`) FROM `v4_nation_memory` WHERE `due` > 0', [], 0);
    return $due > 0 ? min($next, max($now + 60, $due)) : $next;
}

/** One look: who is still in it, what they have got, how strong it is, whether it goes on to the next thing or is over, and something small that happens. One transaction. */
function rising_look(int $id, int $now): void
{
    global $db;
    $db->transaction(function () use ($id, $now): void {
        $p = rising_hold($id);
        $still = max(0, $now - $p['st']['seen'] - 2 * MCC_RISING_LOOK);        // nobody lived through this: neither did they
        if ($still > 0) {
            foreach (['stage_at', 'due', 'began'] as $k) {
                $p[$k] += $still;
            }
            foreach ($p['st']['marks'] as &$m) {
                [$m[2], $m[3]] = [$m[2] + $still, $m[3] + $still];
            }
            unset($m);
        }
        $p['st']['seen'] = $now;
        $p['st']['look']++;
        $p['next'] = $now + MCC_RISING_LOOK;
        $p['st']['marks'] = array_values(array_filter($p['st']['marks'], fn (array $m): bool => $m[3] > $now));
        $p['st']['ch'] = array_filter($p['st']['ch'], fn (int $city): bool => isset(hall_state()[$city]) && !nation_player($city), ARRAY_FILTER_USE_KEY);       // a player has the office there now, or the city is gone. Nothing is said of it
        rising_heads($p, $now);
        foreach ($met = rising_asked($p, $now) as $i) {
            rising_given($p, $i, $now);
        }
        rising_grow($p, $now);
        $p['strength'] = rising_strength($p);
        $how = rising_over($p, $now);
        if ($how !== '') {
            rising_end($p, $how, $now);
            return;
        }
        $heat = $met ? ['gave'] : [];
        rising_goes_on($p, $now) || rising_happens($p, $heat);
        $p['stage'] === 'chairs' && $heat[] = 'chairs';
        rising_heats($p, $heat);
        rising_keep($p);
    });
}

/** What has been put off until the end, because the vault's row is locked last. */
function rising_heats(array &$p, array $what): void
{
    foreach ($what as $w) {
        rising_heat($p, $w);
    }
}

/** Who has left, or is counted on by a player now, or is out of a cell again; and somebody new when there are fewer than three. */
function rising_heads(array &$p, int $now): void
{
    foreach ($p['st']['in'] as $seat => &$l) {
        if ($l['out'] === 'cell' && $l['till'] <= $now) {
            $l['out'] = '';
            rising_tell($p, 'rising_freed', "freed/{$seat}/{$l['till']}", ['who' => $l['name']], $l['city'], 1);
        }
    }
    unset($l);
    $in = rising_in($p);
    $free = rising_free(array_column($in, 'id'));
    foreach ($in as $seat => $l) {
        if (!isset($free[$l['id']]) || !isset(hall_state()[$l['city']]) || nation_player($l['city'])) {
            unset($p['st']['in'][$seat]);                              // for reasons of their own, and nobody asks
        }
    }
    if (count(rising_in($p)) < MCC_RISING_HEADS[0]) {
        $city = rising_heart($p);
        $who = rising_people($city, 1, "{$p['id']}/{$p['st']['look']}", array_column($p['st']['in'], 'id'))[0] ?? null;
        if ($who !== null) {
            $seat = rising_joins($p, $who, $city, in_array($p['stage'], ['marches', 'chairs'], true));
            $l = $p['st']['in'][$seat];
            $l['open'] === 1 && rising_tell($p, 'rising_leader', "joins/{$seat}", ['who' => $l['name'], 'role' => MCC_RISING_ROLES[$l['role']][0]], $city, 1);
        }
    }
}

/** Every chapter goes a sixth of the way to where it would be, up, and a fifth of it down. Every twelve hours a strong one has a branch somewhere else, and one that is nearly nothing shuts. */
function rising_grow(array &$p, int $now): void
{
    $all = array_sum(array_column(rising_why($p, $now), 1));
    foreach ($p['st']['ch'] as $city => &$c) {
        $to = max(0, min(100, $all + array_sum(array_column(rising_local($p, $city), 1))));
        $c['was'] = $c['n'];
        $c['n'] += $to > $c['n'] ? min(8, intdiv($to - $c['n'] + 5, 6)) : -intdiv($c['n'] - $to + 4, 5);
    }
    unset($c);
    foreach ($p['st']['ch'] as $city => $c) {
        if ($c['n'] <= 3 && count($p['st']['ch']) > 1) {
            unset($p['st']['ch'][$city]);
            rising_tell($p, 'rising_shut', "shut/{$city}/{$p['st']['look']}", [], $city, 1);
        }
    }
    if ($p['st']['look'] % 4 === 0 && rising_strength($p) >= 30 && count($p['st']['ch']) < MCC_RISING_CHAPTERS && ($city = rising_where(array_keys($p['st']['ch']), "{$p['id']}/{$p['st']['look']}")) > 0) {
        $p['st']['ch'][$city] = ['n' => 8, 'was' => 0];
        rising_tell($p, 'rising_chapter', "chapter/{$city}", [], $city, 1);
    }
}

/** How it is over, or ''. */
function rising_over(array $p, int $now): string
{
    return match (true) {
        !$p['st']['ch'] || !rising_in($p) => 'faded',
        rising_content($p) => 'met',
        $p['stage'] === 'chairs' && $now >= $p['stage_at'] + rising_chairs($p['id']) => $p['strength'] >= MCC_RISING_WINS ? 'won' : 'faded',
        $now >= $p['due'] => 'faded',
        $p['strength'] < MCC_RISING_LOW && $now > $p['began'] + 36 * 3600 => 'faded',
        default => '',
    };
}

/** How long the chairs of this one are out, in seconds. */
function rising_chairs(int $id): int
{
    return rising_days([MCC_RISING_CHAIRS[0], array_sum(MCC_RISING_CHAIRS)], "chairs/{$id}");
}

/** The stage after this one and what it waits for: [stage, from what strength, not before], or null. */
function rising_next(array $p): ?array
{
    $all = array_keys(MCC_RISING_STAGES);
    $to = $all[(int)array_search($p['stage'], $all, true) + 1] ?? null;
    return $to === null ? null : [$to, MCC_RISING_STAGES[$to][2], $p['stage_at'] + MCC_RISING_STAGES[$to][3] * 3600];
}

/** On to the next stage, if it is strong enough and has been long enough in this one. Not to the chairs while the rich are on strike themselves: it would look arranged. */
function rising_goes_on(array &$p, int $now): bool
{
    $next = rising_next($p);
    if ($next === null || $p['strength'] < $next[1] || $now < $next[2] || ($next[0] === 'chairs' && harrow()['strike'] > $now)) {
        return false;
    }
    $p['stage'] = $next[0];
    $p['stage_at'] = $now;
    foreach (array_keys(rising_in($p)) as $i => $seat) {               // whoever signs is known, and whoever walks at the front
        ($i === 0 || $next[0] !== 'pamphlets') && $p['st']['in'][$seat]['open'] = 1;
    }
    $first = array_values(rising_in($p))[0];
    rising_tell($p, "rising_to_{$next[0]}", 'stage', ['who' => $first['name']], rising_heart($p), $next[0] === 'pamphlets' ? 2 : 3);
    return true;
}

/** Something small in one of the cities, twice in three looks: it goes well or badly, and the chapter is three points up or down for it. */
function rising_happens(array &$p, array &$heat): void
{
    $dice = crc32("rising/happens/{$p['id']}/{$p['st']['look']}");
    if ($dice % 3 === 0) {
        return;
    }
    $cities = array_keys($p['st']['ch']);
    $city = $cities[intdiv($dice, 3) % count($cities)];
    $c = &$p['st']['ch'][$city];
    $up = intdiv($dice, 64) % 100 < ($c['n'] >= $c['was'] ? 70 : 30);
    $led = array_filter(rising_in($p), fn (array $l): bool => $l['open'] === 1);
    $hot = array_filter($led, fn (array $l): bool => $l['role'] === 'hothead');
    $row = $p['stage'] === 'marches' && $hot && intdiv($dice, 8192) % 5 === 0;
    $key = "rising_{$p['stage']}_" . ($row ? 'row' : ($up ? 'up' : 'down'));
    $who = $row ? reset($hot) : ($led ? array_values($led)[$dice % count($led)] : null);
    $line = '';
    for ($i = 0; $i < 6; $i++) {                                       // not what was said only just now
        $line = nation_line($key, "rising/{$p['id']}/{$p['st']['look']}/{$i}");
        if (!in_array(crc32($line), $p['st']['said'], true) && ($who !== null || !str_contains($line, '{who}'))) {
            break;
        }
    }
    $p['st']['said'] = array_slice([...$p['st']['said'], crc32($line)], -8);
    nation_log('rising', strtr($line, ['{city}' => city_name($city), '{m}' => $p['name'], '{who}' => $who['name'] ?? 'Somebody']), $city);
    $c['n'] = max(0, min(100, $c['n'] + ($up && !$row ? 3 : -3)));
    in_array($p['stage'], ['marches', 'chairs'], true) && rising_anger($city, $row ? 12 : 6);
    $row && $heat[] = 'row';
}

/* ---- how it is over ---- */

/**
 * It is over. $how: 'crushed', 'split' (he bought it), 'met' (they have what they asked for), 'won' (the chairs were out for as long as they had said) or 'faded'. $n: how many went to a cell. In the caller's transaction, with the row held: the end of all it locks.
 */
function rising_end(array $p, string $how, int $now, int $staff = 0, int $n = 0): void
{
    global $db;
    $h = harrow(true);
    $rate = harrow_rate($now);
    $cities = array_keys($p['st']['ch']);
    sort($cities);
    $took = 0;
    $cap = null;
    if ($how === 'won') {
        $asked = array_values(array_filter($p['st']['asks'], fn (array $a): bool => $a['k'] === 'rate' && $a['met'] === 0))[0]['arg'] ?? null;
        $cap = $asked !== null ? min($rate, (int)$asked) : max(0, $rate - ($h['cap_until'] > $now ? 0 : 3));       // a word he is keeping already is enough
        $to = array_values(array_filter($cities, fn (int $c): bool => !nation_player($c)));
        $each = $to ? min(MCC_RISING_LOSS[1], intdiv(intdiv($h['vault'] * MCC_RISING_LOSS[0], 100), count($to))) : 0;
        foreach ($each > 0 ? $to : [] as $city) {
            $db->exec('INSERT INTO `v4_hall_fund` (`city`, `balance`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `balance` = `balance` + VALUES(`balance`)', [$city, $each]);
        }
        $took = $each * count($to);
    }
    foreach ($cities as $city) {
        rising_anger($city, ['crushed' => 40, 'met' => -30, 'won' => -30][$how] ?? -5);
    }
    $p['took'] = $took;
    if ($db->exec('UPDATE `v4_nation_rising` SET `slot` = NULL, `ended` = ?, `how` = ?, `took` = ?, `strength` = ?, `st` = ? WHERE `id` = ? AND `slot` = \'on\'', [$now, $how, $took, $p['strength'], firm_pack($p['st']), $p['id']]) !== 1) {
        string_no('That is over already.');
    }
    unset($GLOBALS['mcc_nation_kept']['rising']);
    $with = ['n' => $how === 'won' ? $cap : $n];
    rising_tell($p, 'rising_end_' . ($how === 'won' && $took === 0 ? 'dry' : $how), 'end', $with, rising_heart($p), $p['stage'] === 'whispers' ? 1 : (in_array($p['stage'], ['marches', 'chairs'], true) ? 3 : 2));
    in_array($how, ['crushed', 'split', 'won'], true) && rising_remember($p, $how, ['n' => $n], $now, $now);
    if ($how === 'won') {
        $until = $now + MCC_RISING_CAP[0] * 86400;
        rising_cap($cap, $until, $now);
        $db->exec('UPDATE `v4_harrow` SET `vault` = `vault` - ?, `lost` = `lost` + ? WHERE `id` = 1 AND `vault` >= ?', [$took, $took, $took]) === 1 || $took === 0 || string_no('The vault has moved.');
        harrow_note('rising', nation_line('rising_room_won', "{$p['id']}", ['m' => $p['name'], 'n' => $cap, 'until' => date('l j F', $until), 'took' => '$' . number_format($took)]), ['money' => $took]);
    }
    if (in_array($how, ['met', 'won'], true)) {
        rising_heat($p, $how);
    }
    harrow(true);
}

/** He is held to a rate until then, as after a plot (harrow_plot_end()). A word he has given already that is lower stays as it is. */
function rising_cap(int $cap, int $until, int $now): void
{
    global $db;
    $db->exec('UPDATE `v4_harrow` SET `cap` = ?, `cap_until` = ? WHERE `id` = 1 AND NOT (`cap_until` > ? AND `cap` <= ?)', [$cap, $until, $now, $cap]);
    harrow(true);
}

/* ---- the price ---- */

/** What it costs him in the end. One row of the memory that is due: it is asked once. A transaction of its own. */
function rising_price(array $m, int $now): void
{
    global $db;
    $db->transaction(function () use ($db, $m, $now): void {
        $p = nation_rising() === null ? null : rising_hold();
        if ($db->exec('UPDATE `v4_nation_memory` SET `due` = 0 WHERE `id` = ? AND `due` = ?', [(int)$m['id'], (int)$m['due']]) !== 1) {
            return;
        }
        $same = $p !== null && $p['id'] === (int)$m['rising'];
        $was = $same ? $p : ['id' => (int)$m['rising'], 'city' => (int)$m['city'], 'name' => (string)$db->value('SELECT `name` FROM `v4_nation_rising` WHERE `id` = ?', [(int)$m['rising']], 'the last lot')];
        $who = (string)$m['name'];
        $city = nation_player((int)$m['city']) ? rising_where([], "price/{$m['id']}") : (int)$m['city'];
        $yes = crc32("rising/price/{$m['id']}/{$m['rising']}") % 100 < (int)$m['odds'];
        $heat = '';
        $line = null;
        switch ((string)$m['what']) {
            case 'jailed':
                if ($p === null) {
                    $line = $city > 0 && rising_found('martyr', $city, $now, ['who' => $who, 'id' => (int)$m['who']]) > 0 ? nation_line('rising_room_martyr', (string)$m['id'], ['who' => $who]) : null;
                    break;
                }
                rising_mark($p, "They have not forgotten {$who}", 12, 8, $now);
                foreach ($p['st']['ch'] as &$c) {
                    $c['n'] = min(100, $c['n'] + 6);
                }
                unset($c);
                rising_tell($p, 'rising_martyr_on', "martyr/{$m['id']}", ['who' => $who], $city, 2);
                $line = nation_line('rising_room_martyr_on', (string)$m['id'], ['who' => $who, 'm' => $p['name']]);
                break;
            case 'bought':
                if (!$yes) {
                    $line = nation_line('rising_room_kept', (string)$m['id'], ['who' => $who]);
                    break;
                }
                $db->exec('UPDATE `v4_nation_memory` SET `open` = ? WHERE `id` = ?', [$now, (int)$m['id']]);
                rising_tell($was, 'rising_out', "out/{$m['id']}", ['who' => $who], $city, 3);
                if ($same) {
                    foreach ($p['st']['in'] as &$l) {
                        $l['id'] === (int)$m['who'] && $l['out'] = 'thrown';
                    }
                    unset($l);
                    rising_mark($p, 'One of their own was sold', 14, 7, $now, 1);
                }
                rising_anger($city, 20);
                $heat = 'out';
                $line = nation_line('rising_room_out', (string)$m['id'], ['who' => $who]);
                break;
            case 'gave':
                foreach (array_keys(hall_state()) as $c) {
                    ($don = nation_don($c)) !== null && harrow_favour('man', $don['who'], -4);
                }
                foreach ($db->all("SELECT `id` FROM `v4_harrow_payers` WHERE `kind` = 'gang' ORDER BY `next` LIMIT 12") as $g) {
                    harrow_favour('gang', (int)$g['id'], -4);
                }
                $line = nation_line('rising_room_love', (string)$m['id'], ['what' => $who]);
                break;
            case 'stalled':
                $db->exec('UPDATE `v4_nation_memory` SET `open` = ? WHERE `id` = ?', [$now, (int)$m['id']]);
                rising_tell($was, 'rising_report_empty', "report/{$m['id']}", [], $city, 2);
                if ($same) {
                    rising_mark($p, 'They were promised a report, and it said nothing', 15, 8, $now);
                }
                $heat = 'report';
                break;
            case 'ears':
                if (!$yes) {
                    $db->exec('DELETE FROM `v4_nation_memory` WHERE `id` = ?', [(int)$m['id']]);
                    $line = nation_line('rising_room_ears', (string)$m['id']);
                    break;
                }
                $db->exec('UPDATE `v4_nation_memory` SET `open` = ? WHERE `id` = ?', [$now, (int)$m['id']]);
                rising_tell($was, 'rising_stranger', "ears/{$m['id']}", [], $city, 2);
                if ($same) {
                    rising_mark($p, 'They have been listened to through a wall', 8, 6, $now);
                }
                $heat = 'ears';
                break;
            case 'inquiry':
                rising_tell($was, 'rising_report_true', "report/{$m['id']}", [], $city, 2);
                $db->exec('DELETE FROM `v4_nation_memory` WHERE `id` = ?', [(int)$m['id']]);
                $heat = 'report';
        }
        $same && rising_keep($p);
        $line !== null && harrow_note('rising', $line, ['city' => $city, 'who' => (int)$m['who']]);
        $heat !== '' && harrow_heat(MCC_RISING_HEAT[$heat]);
    });
}

/** How likely it is to come out that somebody was paid: ['n' => in a hundred, 'why' => [[words, points], ...]]. $others: how many of them have been paid already. */
function rising_odds(array $p, array $l, int $others): array
{
    $why = [['Somebody always notices a new coat', 30], ['They are ' . (MCC_RISING_TEMPERS[$l['temper']] ?? 'as they are'), MCC_RISING_ODDS[$l['temper']] ?? 0], ['Nobody expects it of a saint, and everybody looks', $l['role'] === 'saint' ? 10 : 0],
        ['There are others who have been paid, and they talk to each other', 10 * $others], ['Everybody is watching them by now', in_array($p['stage'], ['marches', 'chairs'], true) ? 10 : 0]];
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    return ['n' => max(5, min(90, array_sum(array_column($why, 1)))), 'why' => $why];
}

/* ---- what he can do ---- */

/** The number a button carries for one leader or one demand: the movement's, and which. */
function rising_ref(int $id, int $n): int
{
    return $id * 1000 + $n;
}

/** The movement a lever is about, held or as it is on the page. $id: its number, 0 for whichever is on; or with $of a rising_ref(). */
function rising_on(int $id, bool $lock, bool $of = false): array
{
    $p = $lock ? rising_hold() : nation_rising();
    if ($p === null) {
        string_no('There is no movement at the moment.');
    }
    if ($id > 0 && ($of ? intdiv($id, 1000) : $id) !== $p['id']) {
        string_no('That one is over already.');
    }
    return $p;
}

/** A bar written as something that throws: its words, or null. */
function rising_bars(callable $asks): ?string
{
    try {
        $asks();
        return null;
    } catch (DomainException $no) {
        return $no->getMessage();
    }
}

/** The leader somebody pointed at, as his room knows them, or it is no. [seat, them]. */
function rising_them(array $p, int $id): array
{
    $seat = $id % 1000;
    $l = $p['st']['in'][$seat] ?? null;
    if ($l === null || ($l['open'] === 0 && $l['known'] === 0)) {
        string_no('Your ears have no name for that one yet.');
    }
    if ($l['out'] !== '') {
        string_no("{$l['name']} is out of it already.");
    }
    return [$seat, $l];
}

/** To a cell. Whoever a player counts on, or who cannot be found this minute, is left alone: false. In the transaction. */
function rising_jail(array &$p, int $seat, int $now, bool $martyr): bool
{
    $l = $p['st']['in'][$seat];
    $minutes = MCC_RISING_CELL[0] + crc32("rising/cell/{$p['id']}/{$seat}") % (MCC_RISING_CELL[1] - MCC_RISING_CELL[0]);
    resident_jailed($l['id'], $minutes, 'Asked to a meeting with the police, about a meeting');
    $p['st']['in'][$seat] = ['out' => 'cell', 'till' => $now + $minutes * 60, 'open' => 1] + $l;
    rising_remember($p, 'jailed', ['who' => $l['name'], 'id' => $l['id'], 'at' => $l['city'], 'role' => MCC_RISING_ROLES[$l['role']][0]], $now, $now, $martyr ? $now + rising_days(MCC_RISING_MARTYR, "martyr/{$p['id']}/{$seat}") : 0);
    return true;
}

/** Those of its leaders who can be taken now: seat => them. */
function rising_taken(array $p): array
{
    $in = rising_in($p);
    $free = rising_free(array_column($in, 'id'), true);
    return array_filter($in, fn (array $l): bool => isset($free[$l['id']]) && !nation_player($l['city']));
}

nation_lever('rising_stir', ['at' => 'rising', 'name' => 'Start a movement', 'line' => 'Somebody in a city finds a room and a teapot, and it is about you. After that it goes its own way.', 'takes' => ['a' => 'city', 'arg' => array_diff_key(MCC_RISING_GRIEFS, ['martyr' => 1, 'law' => 1, 'war' => 1])], 'heavy' => true,
    'bar' => fn (array $a, bool $lock): ?string => match (true) {
        nation_rising() !== null => 'There is one on already.',
        nation_player($a['a']) => 'A player has the office there. That city is left alone.',
        (int)$GLOBALS['db']->value('SELECT MAX(`ended`) FROM `v4_nation_rising`', [], 0) > time() - 86400 => 'They have only just gone home. Give them a day.',
        default => null,
    },
    'plan' => fn (array $a): array => ['It starts small. How large it gets depends on what you ask for, how hot the city is on you, and what is remembered.', 'It is over in ' . MCC_RISING_DAYS . ' days at the latest. If it wins, your rate is held down for ' . MCC_RISING_CAP[0] . ' days and up to ' . MCC_RISING_LOSS[0] . ' percent of the vault goes to the city funds.'],
    'do' => function (array $a, int $staff, int $now): string {
        $id = rising_found($a['arg'], $a['a'], $now);
        $id > 0 || string_no('There is nobody there who would lead it.');
        return nation_rising()['name'] . ' has met for the first time, in ' . city_name($a['a']) . '.';
    }]);

nation_lever('rising_crush', ['at' => 'rising', 'name' => 'Crush it', 'line' => 'The police take every leader they can find, and it is over tonight. The city gets hotter at once, and in four to nine days somebody founds a larger one in the name of whoever you took.', 'takes' => ['id' => 'hidden'], 'heavy' => true,
    'bar' => fn (array $a, bool $lock): ?string => rising_bars(function () use ($a, $lock): void {
        rising_taken(rising_on($a['id'], $lock)) || string_no('Not one of them can be taken tonight. Somebody is counting on them, or they are on a train.');
    }),
    'plan' => function (array $a): array {
        $n = count(rising_taken(rising_on($a['id'], false)));
        return ["{$n} of them can be found tonight. They are in a cell for eight to sixteen hours. Anybody a player is counting on is left alone.", 'The heat goes up by ' . MCC_RISING_HEAT['crush'] . ', and people are angrier in every city with a chapter.', 'In four to nine days there is a martyr, and a new movement that starts stronger, has more leaders and asks for more.'];
    },
    'do' => function (array $a, int $staff, int $now): string {
        $p = rising_on($a['id'], true);
        $take = rising_taken($p);
        $take || string_no('Not one of them can be taken tonight.');
        uasort($take, fn (array $x, array $y): int => [$y['role'] === 'saint', $y['open'], $x['id']] <=> [$x['role'] === 'saint', $x['open'], $y['id']]);
        $martyr = array_key_first($take);                              // the best loved of them
        ksort($take);
        $city = rising_heart($p);
        if (!nation_player($city) && !isset(harrow_sides()[$city])) {  // and the police go round, where there is somebody to go round to
            string_pull('crack', ['city' => $city], $staff);
        }
        foreach (array_keys($take) as $seat) {
            rising_jail($p, $seat, $now, $seat === $martyr);
        }
        $n = count($take);
        rising_end($p, 'crushed', $now, $staff, $n);
        nation_wake('rising', $now + MCC_RISING_LOOK);
        $said = nation_line('rising_room_heard', "{$p['id']}", ['m' => $p['name'], 'n' => $n]);
        harrow_note('rising', $said, ['city' => $city, 'staff' => $staff]);
        harrow_heat(MCC_RISING_HEAT['crush']);
        return $said;
    }]);

nation_lever('rising_cell', ['at' => 'rising', 'name' => 'Arrest one of them', 'line' => 'One leader goes to a cell. Their city falls quiet, for two days. In four to nine days there is a song about them.', 'takes' => ['id' => 'hidden'], 'heavy' => true,
    'bar' => fn (array $a, bool $lock): ?string => rising_bars(function () use ($a, $lock): void {
        $p = rising_on($a['id'], $lock, true);
        [$seat, $l] = rising_them($p, $a['id']);
        isset(rising_taken($p)[$seat]) || string_no("{$l['name']} is left alone: somebody is counting on them, or they are on a train.");
    }),
    'plan' => function (array $a): array {
        [, $l] = rising_them(rising_on($a['id'], false, true), $a['id']);
        return ["{$l['name']}, " . MCC_RISING_ROLES[$l['role']][0] . ', goes to a cell in ' . city_name($l['city']) . ' for eight to sixteen hours.', 'The heat goes up by ' . MCC_RISING_HEAT['cell'] . '. The movement is 15 points weaker for two days, and then stronger than before for a week.', 'They will ask for them back. Letting them out can be had for nothing, and is remembered as well.'];
    },
    'do' => function (array $a, int $staff, int $now): string {
        $p = rising_on($a['id'], true, true);
        [$seat, $l] = rising_them($p, $a['id']);
        rising_jail($p, $seat, $now, true);
        rising_mark($p, 'It has gone quiet since the arrest', -15, 2, $now);
        rising_mark($p, "They took {$l['name']}", 10, 6, $now, 2);
        if (isset($p['st']['ch'][$l['city']])) {
            $p['st']['ch'][$l['city']]['n'] = max(4, $p['st']['ch'][$l['city']]['n'] - 15);
        }
        $p['st']['asks'] = array_values(array_filter($p['st']['asks'], fn (array $x): bool => $x['k'] !== 'free' || $x['met'] === 1));
        $p['st']['asks'][] = ['k' => 'free', 'met' => 0, 'since' => 0, 'arg' => (string)$seat, 'city' => $l['city'], 'who' => $l['name']];
        rising_tell($p, 'rising_cell', "cell/{$seat}", ['who' => $l['name']], $l['city'], 2);
        rising_anger($l['city'], 25);
        rising_keep($p);
        $said = "{$l['name']} is in a cell. It is quiet in " . city_name($l['city']) . ', and people are counting the days.';
        harrow_note('rising', $said, ['who' => $l['id'], 'city' => $l['city'], 'staff' => $staff]);
        harrow_heat(MCC_RISING_HEAT['cell']);
        return $said;
    }]);

/** What each of these would take, or why they cannot be paid, for a second look: id => [money, '' or why]. The same rules as harrow_plot_price(), which has the last word, but asked for all of them at once. */
function rising_prices(array $ids): array
{
    global $db;
    $ids = array_map(intval(...), $ids);
    if (!$ids) {
        return [];
    }
    return nation_kept('prices ' . implode(',', $ids), function () use ($db, $ids): array {
        $them = array_column($db->all('SELECT `u`.`userid`, `u`.`level`, `m`.`worth` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 LEFT JOIN `v4_resident_means` AS `m` ON `m`.`userid` = `u`.`userid`
            WHERE `u`.`user_level` = 0 AND `u`.`userid` IN (' . implode(', ', $ids) . ')'), null, 'userid');
        [$spared, $rich, $lately, $room] = [harrow_spared($ids), harrow_rich_from(), harrow_spend_lately()['rise'], harrow_spend_room()['most']['rise']];
        $out = [];
        foreach ($ids as $id) {
            $u = $them[$id] ?? null;
            $most = $u === null ? 0 : (int)(MCC_HARROW_RISE_DAYS * ordinary_day(max(1, (int)$u['level'])));
            $n = min($most, $room);
            $why = match (true) {
                $u === null => 'That is not a resident.',
                $u['worth'] === null => 'They have no wish to get on. It would go on a sofa.',
                (int)$u['worth'] >= $rich => 'They are rich enough already.',
                isset($spared[$id]) => 'They own a company with a player in it. That is left alone.',
                $n * 3 < $most || $n < MCC_HARROW_SPEND_LEAST => 'It would take more than you can put on the table today.',
                isset($lately[$id]) => 'They had something from you only just now.',
                default => '',
            };
            $out[$id] = [$why === '' ? $n : 0, $why];
        }
        return $out;
    });
}

/** Pay one of them, by the rules of any other gift (harrow_spend()). What it came to, or string_no(). $p is held, and is changed but not kept. */
function rising_pays(array &$p, int $seat, int $staff, int $now): int
{
    $l = $p['st']['in'][$seat];
    isset(rising_free([$l['id']])[$l['id']]) || string_no("{$l['name']} is left alone: a player is counting on them.");
    [$n, $why] = harrow_plot_price(['k' => 'man', 'id' => $l['id']]);
    $n > 0 || string_no("{$l['name']}: {$why}");
    $odds = rising_odds($p, $l, count(rising_in($p)) - count(rising_in($p, true)));
    $r = harrow_spend('rise', $l['id'], $n, $staff, function () use (&$p, $seat, $l, $n, $odds, $now): void {
        rising_remember($p, 'bought', ['who' => $l['name'], 'id' => $l['id'], 'at' => $l['city'], 'role' => MCC_RISING_ROLES[$l['role']][0]], $now, 0, $now + rising_days(MCC_RISING_LEAKS, "leaks/{$p['id']}/{$seat}"), $odds['n'], $n);
    });
    $r['ok'] || string_no($r['why']);
    $p['st']['in'][$seat]['sold'] = 1;
    rising_mark($p, 'Meetings have been ending early', -10, 6, $now, 0, "{$l['name']} has been paid to go slowly");
    return $n;
}

/** Whether there are fewer left who mean it than have been paid: then it falls apart. */
function rising_splits(array $p): bool
{
    $true = count(rising_in($p, true));
    return $true < count(rising_in($p)) - $true;
}

nation_lever('rising_buy', ['at' => 'rising', 'name' => 'Buy it', 'line' => 'An envelope for every leader whose name you have and who wants one. When more of them have been paid than have not, it falls apart. By odds you can read, it comes out some days later who was paid.', 'takes' => ['id' => 'hidden'], 'heavy' => true,
    'bar' => fn (array $a, bool $lock): ?string => rising_bars(function () use ($a, $lock): void {
        array_filter(rising_in(rising_on($a['id'], $lock), true), fn (array $l): bool => $l['open'] + $l['known'] > 0) || string_no('You have no name to put on an envelope. Send your ears first.');
    }),
    'plan' => function (array $a): array {
        $p = rising_on($a['id'], false);
        $out = [];
        $paid = count(rising_in($p)) - count(rising_in($p, true));
        $some = array_filter(rising_in($p, true), fn (array $l): bool => $l['open'] + $l['known'] > 0);
        $price = rising_prices(array_column($some, 'id'));
        foreach ($some as $l) {
            [$n, $why] = $price[$l['id']];
            $out[] = "{$l['name']}: " . ($n > 0 ? '$' . number_format($n) . ', and ' . rising_odds($p, $l, $paid++)['n'] . ' in a hundred that it comes out.' : $why);
        }
        return [...$out, 'If it comes out, the heat goes up by ' . MCC_RISING_HEAT['out'] . ', they are thrown out, and whoever is left is angrier than before.'];
    },
    'do' => function (array $a, int $staff, int $now): string {
        $p = rising_on($a['id'], true);
        $said = [];
        $sum = 0;
        foreach (array_filter(rising_in($p, true), fn (array $l): bool => $l['open'] + $l['known'] > 0) as $seat => $l) {
            try {
                $sum += rising_pays($p, $seat, $staff, $now);
                $said[] = $l['name'];
            } catch (DomainException) {                                // a saint, or somebody rich, or there is no more to be had today
            }
        }
        $said || string_no('Not one of them can be had for money today.');
        if (rising_splits($p)) {
            rising_end($p, 'split', $now, $staff);
            nation_wake('rising', $now + MCC_RISING_LOOK);
        } else {
            rising_keep($p);
        }
        $last = array_pop($said);
        return ($said ? implode(', ', $said) . " and {$last} had $" . number_format($sum) . ' between them. ' : "{$last} had $" . number_format($sum) . '. ') . (rising_splits($p) ? "{$p['name']} has fallen out with itself." : 'The others have noticed nothing yet.');
    }]);

nation_lever('rising_pay', ['at' => 'rising', 'name' => 'Pay one of them', 'line' => 'An envelope from the vault, by the rules of any other. They stay where they are and go slowly. It may come out.', 'takes' => ['id' => 'hidden'], 'heavy' => true,
    'bar' => fn (array $a, bool $lock): ?string => rising_bars(function () use ($a, $lock): void {
        $p = rising_on($a['id'], $lock, true);
        [, $l] = rising_them($p, $a['id']);
        $l['sold'] > 0 && string_no("{$l['name']} has had an envelope already.");
        [$n, $why] = $lock ? harrow_plot_price(['k' => 'man', 'id' => $l['id']]) : rising_prices([$l['id']])[$l['id']];
        $n > 0 || string_no("{$l['name']}: {$why}");
    }),
    'plan' => function (array $a): array {
        $p = rising_on($a['id'], false, true);
        [, $l] = rising_them($p, $a['id']);
        $odds = rising_odds($p, $l, count(rising_in($p)) - count(rising_in($p, true)));
        return ["{$l['name']} would take $" . number_format(rising_prices([$l['id']])[$l['id']][0]) . '. The movement is 10 points weaker for six days.', "It comes out with {$odds['n']} in a hundred, in two to six days: " . implode(', ', array_map(fn (array $w): string => lcfirst($w[0]) . ' (' . sprintf('%+d', $w[1]) . ')', $odds['why'])) . '.', 'If it does, the heat goes up by ' . MCC_RISING_HEAT['out'] . ' and they are thrown out.'];
    },
    'do' => function (array $a, int $staff, int $now): string {
        $p = rising_on($a['id'], true, true);
        [$seat, $l] = rising_them($p, $a['id']);
        $l['sold'] > 0 && string_no("{$l['name']} has had an envelope already.");
        $n = rising_pays($p, $seat, $staff, $now);
        if (rising_splits($p)) {
            rising_end($p, 'split', $now, $staff);
            nation_wake('rising', $now + MCC_RISING_LOOK);
            return "{$l['name']} had $" . number_format($n) . ", and that was one too many. {$p['name']} has fallen out with itself.";
        }
        rising_keep($p);
        return "{$l['name']} had $" . number_format($n) . ', and has begun to look at the clock during meetings.';
    }]);

/** The demand a button is about, if it is still open: [which, it]. */
function rising_which(array $p, int $id): array
{
    $a = $p['st']['asks'][$id % 1000] ?? null;
    if ($a === null || $a['met'] > 0) {
        string_no('They are not asking for that any more.');
    }
    return [$id % 1000, $a];
}

/** The law they mean, as the lever that strikes it down wants it. */
function rising_law_args(array $a): array
{
    $law = function_exists('nation_law') ? nation_law($a['arg']) : null;
    return ['a' => 0, 'b' => 0, 'id' => (int)($law['id'] ?? string_no('That is no longer law.')), 'arg' => ''];
}

/** Do what they ask for, so that it is so: by the desk it would be done at anyway. string_no() when it cannot be. In the transaction; what is his own row is left for last (rising_gives_last()). */
function rising_gives(array $p, array $a, int $staff, int $now): void
{
    global $db;
    if ($a['k'] === 'work') {
        $don = nation_don($a['city']) ?? string_no('There is nobody in the office there who could sign for it.');
        $cost = MCC_HALL_WORKS[$a['arg']]['cost'];
        hall_office($don['who'], $a['city']) === null && string_no('There is nobody in the office there who could sign for it.');       // the office before the fund
        $db->exec('INSERT INTO `v4_hall_fund` (`city`, `balance`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `balance` = `balance` + VALUES(`balance`)', [$a['city'], $cost]);
        $u = $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `user_level` = 0', [$don['who']]) ?? string_no('There is nobody in the office there who could sign for it.');
        ($why = resident_as($u, fn (): ?string => hall_build($don['who'], $a['city'], $a['arg']))) === null || string_no($why);
        hall_state(true);
    } elseif ($a['k'] === 'free') {
        $l = $p['st']['in'][(int)$a['arg']] ?? string_no('They are not there.');
        $db->exec("UPDATE `users` SET `jail` = 0, `jail_reason` = '' WHERE `userid` = ? AND `user_level` = 0", [$l['id']]);
    } elseif ($a['k'] === 'law') {                                     // it goes the way any law goes that is struck down (NationLaws.php)
        $args = rising_law_args($a);
        ($why = nation_bar('law_strike', $args, true)) === null || string_no($why);
        $GLOBALS['mcc_nation_levers']['law_strike']['do']($args, $staff, $now);
    }
}

/** And what concerns his own row: the rate and his word on it, or the price of the public work. */
function rising_gives_last(array $a, int $staff, int $now): void
{
    if ($a['k'] === 'rate') {
        if (harrow(true)['rate'] > (int)$a['arg']) {
            ($why = harrow_set_rate((int)$a['arg'], $staff)) === null || string_no($why);
        }
        rising_cap((int)$a['arg'], $now + MCC_RISING_CAP[1] * 86400, $now);
    } elseif ($a['k'] === 'work') {
        $cost = MCC_HALL_WORKS[$a['arg']]['cost'];
        harrow_note('rising', '$' . number_format($cost) . ' for ' . MCC_RISING_WORKS[$a['arg']] . ' in ' . city_name($a['city']) . ', because they asked.', ['money' => $cost, 'city' => $a['city'], 'staff' => $staff]);
        harrow_out($cost, $now) || string_no('There is not that much in the vault that may still go out today.');
    }
}

nation_lever('rising_give', ['at' => 'rising', 'name' => 'Give them what they ask', 'line' => 'One demand is met. They love you for a week. After that the Dons and the gangs have seen that asking works, and the next movement comes sooner and asks for more.', 'takes' => ['id' => 'hidden'], 'heavy' => true,
    'bar' => fn (array $a, bool $lock): ?string => rising_bars(function () use ($a, $lock): void {
        [, $x] = rising_which(rising_on($a['id'], $lock, true), $a['id']);
        $x['k'] === 'law' && ($why = nation_bar('law_strike', rising_law_args($x), $lock)) !== null && string_no($why);
        $x['k'] === 'work' && nation_don($x['city']) === null && string_no('There is nobody in the office there who could sign for it.');
        $x['k'] === 'work' && harrow_spend_room()['left'] < MCC_HALL_WORKS[$x['arg']]['cost'] && string_no('It costs $' . number_format(MCC_HALL_WORKS[$x['arg']]['cost']) . ', and there is not that much in the vault that may still go out today.');
    }),
    'plan' => function (array $a): array {
        [, $x] = rising_which(rising_on($a['id'], false, true), $a['id']);
        return [rising_ask($x) . '.', match ($x['k']) {
            'rate' => 'Your rate goes to ' . min(harrow()['rate'], (int)$x['arg']) . ' percent, and you are held to it for ' . MCC_RISING_CAP[1] . ' days.', 'work' => '$' . number_format(MCC_HALL_WORKS[$x['arg']]['cost']) . ' goes from the vault to the city, and the Don signs for it.', 'free' => 'They are home within the minute.',
            'law' => 'It is struck down tonight, and whatever it kept down comes up.', 'sorry' => 'A note, without a name on it. The city will know whose it is.', default => 'It will report in two or three days, and say what happened. The heat goes up by ' . MCC_RISING_HEAT['report'] . ' when it does.' },
            'The heat goes down by ' . -MCC_RISING_HEAT['gave'] . ' and the movement is 12 points weaker for five days. In a week every Don and a dozen gangs are a little less loyal.'];
    },
    'do' => function (array $a, int $staff, int $now): string {
        $p = rising_on($a['id'], true, true);
        [$i, $x] = rising_which($p, $a['id']);
        rising_gives($p, $x, $staff, $now);
        rising_given($p, $i, $now);
        if ($x['k'] === 'free') {
            $p['st']['in'][(int)$x['arg']]['out'] = '';
        }
        $x['k'] === 'inquiry' && rising_remember($p, 'inquiry', ['at' => $p['city']], $now, 0, $now + rising_days([2, 3], "report/{$p['id']}"));
        $over = rising_content($p);
        if ($over) {
            rising_end($p, 'met', $now, $staff);
        } else {
            rising_keep($p);
        }
        nation_wake('rising', $now + MCC_RISING_LOOK);
        $said = 'They have it: ' . rising_ask($x, true) . '.' . ($over ? " That was all of it, and {$p['name']} has gone home." : '');
        rising_gives_last($x, $staff, $now);
        $x['k'] === 'work' || harrow_note('rising', $said, ['staff' => $staff]);
        harrow_heat(MCC_RISING_HEAT['gave']);
        return $said;
    }]);

nation_lever('rising_stall', ['at' => 'rising', 'name' => 'Promise an inquiry', 'line' => 'They wait for the report, two or three days, and are 18 points weaker for it. Then it arrives, and says nothing. Once in a movement.', 'takes' => ['id' => 'hidden'], 'heavy' => true,
    'bar' => fn (array $a, bool $lock): ?string => rising_bars(fn () => rising_on($a['id'], $lock)['st']['stall'] > 0 && string_no('They have been promised one already.')),
    'plan' => fn (array $a): array => ['They are 18 points weaker until the report comes.', 'Then they are 15 points stronger for eight days, the heat goes up by ' . MCC_RISING_HEAT['report'] . ', and it is remembered.'],
    'do' => function (array $a, int $staff, int $now): string {
        $p = rising_on($a['id'], true);
        $p['st']['stall'] > 0 && string_no('They have been promised one already.');
        $wait = rising_days([2, 3], "stall/{$p['id']}");
        $p['st']['stall'] = 1;
        rising_mark($p, 'They are waiting for a report', -18, $wait / 86400, $now);
        rising_remember($p, 'stalled', ['at' => $p['city']], $now, 0, $now + $wait);
        rising_tell($p, 'rising_inquiry', 'stall', [], $p['city'], 2);
        rising_keep($p);
        nation_wake('rising', $now + MCC_RISING_LOOK);
        $said = 'There is a chairman, a carafe and a date. It will report about ' . date('l', $now + $wait) . '.';
        harrow_note('rising', $said, ['staff' => $staff]);
        return $said;
    }]);

nation_lever('rising_ears', ['at' => 'rising', 'name' => 'Send your ears', 'line' => 'Somebody listens at the wall. You have the name of every leader, and for two days you know what comes next. Now and then they find him.', 'takes' => ['id' => 'hidden'], 'heavy' => false,
    'bar' => fn (array $a, bool $lock): ?string => rising_bars(fn () => rising_on($a['id'], $lock)['st']['ears'] > time() && string_no('He is there already, with his ear to the wall.')),
    'do' => function (array $a, int $staff, int $now): string {
        $p = rising_on($a['id'], true);
        $p['st']['ears'] > $now && string_no('He is there already.');
        $p['st']['ears'] = $now + 2 * 86400;
        $in = rising_in($p);
        foreach (array_keys($in) as $seat) {
            $p['st']['in'][$seat]['known'] = 1;
        }
        $odds = MCC_RISING_EARS[0] + (in_array('lookout', array_column($in, 'role'), true) ? MCC_RISING_EARS[1] : 0);
        rising_remember($p, 'ears', ['at' => $p['city']], $now, 0, $now + rising_days([1, 2], "ears/{$p['id']}/{$p['st']['look']}"), $odds);
        rising_keep($p);
        nation_wake('rising', $now + MCC_RISING_LOOK);
        $said = 'You have ' . count($in) . ' names: ' . implode(', ', array_column($in, 'name')) . ". There is {$odds} in a hundred that they find him.";
        harrow_note('rising', $said, ['staff' => $staff]);
        return $said;
    }]);

/* ---- what a player can say ---- */

/** Once in a movement, and it is counted. */
function rising_says(int $id, int $userid, int $takes, int $now): void
{
    global $db;
    $p = rising_on($id, true);
    if ($db->exec('INSERT IGNORE INTO `v4_nation_pamphlets` (`rising`, `userid`, `takes`, `at`) VALUES (?, ?, ?, ?)', [$p['id'], $userid, $takes, $now]) !== 1) {
        string_no('You have told them already.');
    }
    $db->exec('UPDATE `v4_nation_rising` SET `' . ($takes === 1 ? 'signs' : 'homes') . '` = `' . ($takes === 1 ? 'signs' : 'homes') . '` + 1 WHERE `id` = ?', [$p['id']]);
}

/** Why somebody cannot say it, or null. */
function rising_says_no(array $a, int $userid): ?string
{
    global $db;
    return rising_bars(function () use ($db, $a, $userid): void {
        $p = rising_on($a['id'], false);
        $db->value('SELECT 1 FROM `v4_nation_pamphlets` WHERE `rising` = ? AND `userid` = ?', [$p['id'], $userid]) === null || string_no('You have told them already.');
    });
}
nation_say('rising_sign', ['at' => 'rising', 'name' => 'Take a pamphlet', 'line' => 'It costs nothing and gives you nothing, except something to read. All players together make next to no difference.', 'takes' => ['id' => 'hidden'], 'bar' => rising_says_no(...), 'do' => function (array $a, int $userid, int $now): string {
    rising_says($a['id'], $userid, 1, $now);
    return 'You take a pamphlet. It is about Old Man Harrow, and there is a recipe on the back.';
}]);
nation_say('rising_home', ['at' => 'rising', 'name' => 'Tell them to go home', 'line' => 'It costs nothing and gives you nothing. They will thank you for your opinion.', 'takes' => ['id' => 'hidden'], 'bar' => rising_says_no(...), 'do' => function (array $a, int $userid, int $now): string {
    rising_says($a['id'], $userid, 0, $now);
    return 'You tell them to go home. They say that they are home, and that this is the street.';
}]);

/* ---- for the pages ---- */

/** What is going on: the movement, who leads it, and what is remembered. Three queries. */
function rising_cards(bool $staff): array
{
    $now = time();
    $p = nation_rising();
    $out = [];
    if ($p !== null) {
        $why = rising_why($p, $now);
        [$mood, $says] = rising_mood($p, $now);
        [$called, $what] = MCC_RISING_STAGES[$p['stage']];
        $facts = [['Stage', $called], ['Mood', "{$mood}. {$says}"], ['Players who took a pamphlet', number_format($p['signs'])], ['Players who told them to go home', number_format($p['homes'])]];
        $asks = [];
        $give = [];
        foreach ($p['st']['asks'] as $i => $a) {
            if ($a['met'] < 2) {
                $asks[] = [rising_ask($a), $a['met'] === 1 ? 'They have it' : ($a['k'] === 'rate' && $a['since'] > 0 ? 'It is so, and they are waiting a day to see if it stays so' : 'Not yet')];
                $a['met'] === 0 && $give[] = ['rising_give', ['id' => rising_ref($p['id'], $i)], 'Give them ' . rising_ask($a, true)];
            }
        }
        if ($staff) {
            $next = rising_next($p);
            $facts[] = ['What comes next', $p['st']['ears'] <= $now ? 'Send your ears, if you would like to know.' : ($next === null ? 'The chairs stay out until ' . date('l, H:i', $p['stage_at'] + rising_chairs($p['id'])) . '. If it is ' . MCC_RISING_WINS . ' strong or more by then, it has won.'
                : MCC_RISING_STAGES[$next[0]][0] . ", when it is {$next[1]} strong, and not before " . date('l, H:i', $next[2]) . '.')];
            $facts[] = ['Where it is heading', max(0, min(100, array_sum(array_column($why, 1)))) . ', before what is so in each city'];
        }
        $here = $p['st']['ch'];
        uasort($here, fn (array $a, array $b): int => $b['n'] <=> $a['n']);
        $out[] = ['id' => $p['id'], 'at' => 'rising', 'title' => $p['name'], 'tag' => $called, 'tone' => 'bad', 'line' => "{$p['line']} {$what}", 'cities' => array_keys($here), 'when' => $p['began'], 'facts' => $facts,
            'why' => array_map(fn (array $w): array => [$staff && $w[2] !== '' ? $w[2] : $w[0], $w[1]], $why), 'bar' => ['left' => 'A grumble', 'right' => 'A city of empty chairs', 'at' => $p['strength']],
            'levers' => $staff ? [['rising_ears', ['id' => $p['id']], 'Send your ears'], ['rising_crush', ['id' => $p['id']], 'Crush it'], ['rising_buy', ['id' => $p['id']], 'Buy it'], ['rising_stall', ['id' => $p['id']], 'Promise an inquiry']] : [],
            'says' => [['rising_sign', ['id' => $p['id']], 'Take a pamphlet'], ['rising_home', ['id' => $p['id']], 'Tell them to go home']],
            'list' => array_map(fn (int $c, array $n): array => [city_name($c), "{$n['n']} of 100" . ($n['n'] > $n['was'] ? ', and growing' : ($n['n'] < $n['was'] ? ', and falling' : ''))], array_keys($here), $here)];
        $out[] = ['id' => $p['id'], 'at' => 'rising', 'title' => 'What they want', 'tag' => count($give) > 0 ? 'Asked for' : '', 'line' => 'If they get all of it, they go home.', 'facts' => $asks, 'levers' => $staff ? $give : []];
        $out[] = rising_leaders_card($p, $staff, $now);
    }
    $list = array_map(fn (array $m): array => [(string)$m['line'], date('j F', (int)$m['at']) . ($staff && (int)$m['open'] === 0 ? ((int)$m['due'] > 0 ? ". Nobody knows yet. {$m['odds']} in a hundred that it comes out" : '. Nobody knows') : ($staff && (int)$m['due'] > 0 ? '. Not over yet' : ''))], rising_memory($staff ? 14 : 8, $staff));
    $list && $out[] = ['id' => 0, 'at' => 'rising', 'title' => 'What is remembered', 'line' => 'Everything here makes the next movement larger, for ' . MCC_RISING_OLD[2] . ' days.', 'list' => $list];
    return $out;
}

/** Who leads it, as far as anybody knows, or as far as his room does. No query. */
function rising_leaders_card(array $p, bool $staff, int $now): array
{
    $list = [];
    $levers = [];
    foreach ($p['st']['in'] as $seat => $l) {
        [$called] = MCC_RISING_ROLES[$l['role']];
        $city = city_name($l['city']);
        if ($l['open'] === 0 && !($staff && $l['known'] === 1)) {
            $l['out'] === '' && $list[] = ["Somebody in {$city}", 'Nobody has a name yet'];
            continue;
        }
        $list[] = [$l['name'], ucfirst($called) . ", {$city}, " . MCC_RISING_TEMPERS[$l['temper']] . match ($l['out']) { 'cell' => '. In a cell', 'thrown' => '. Thrown out, for taking money', default => '' } . ($staff && $l['sold'] > 0 && $l['out'] !== 'thrown' ? '. Has had an envelope' : '')];
        if ($staff && $l['out'] === '') {
            $levers[] = ['rising_cell', ['id' => rising_ref($p['id'], $seat)], "Arrest {$l['name']}"];
            $l['sold'] === 0 && $levers[] = ['rising_pay', ['id' => rising_ref($p['id'], $seat)], "Pay {$l['name']}"];
        }
    }
    return ['id' => $p['id'], 'at' => 'rising', 'title' => 'Who speaks for them', 'line' => 'They are residents, and any of them may have had enough by tomorrow.', 'list' => $list, 'levers' => $levers];
}

/** What was done to whom, the latest first: [['at', 'what', 'name', 'city', 'line', 'open', 'due', 'odds'], ...]. $staff: also what nobody knows yet. One query. */
function rising_memory(int $n = 12, bool $staff = false): array
{
    global $db;
    return $db->all('SELECT `at`, `what`, `name`, `city`, `line`, `money`, `open`, `due`, `odds` FROM `v4_nation_memory` WHERE ' . ($staff ? "`what` <> 'inquiry'" : '`open` > 0') . ' ORDER BY `id` DESC LIMIT ' . max(1, min(40, $n)));
}

/** Those that are over, the latest first. One query. */
function rising_past(bool $staff): array
{
    global $db;
    $out = [];
    $how = ['crushed' => ['Put down', 'bad'], 'split' => ['Fell apart', 'even'], 'met' => ['Got what it asked for', 'good'], 'won' => ['Won', 'good'], 'faded' => ['Ran out', 'even']];
    foreach ($db->all('SELECT * FROM `v4_nation_rising` WHERE `ended` > 0 ORDER BY `ended` DESC, `id` DESC LIMIT 12') as $row) {
        $p = rising_unpack($row);
        [$tag, $tone] = $how[$p['how']] ?? ['Over', 'even'];
        $led = array_values(array_map(fn (array $l): array => [$l['name'], ucfirst(MCC_RISING_ROLES[$l['role']][0])], array_filter($p['st']['in'], fn (array $l): bool => $l['open'] === 1 || ($staff && $l['known'] === 1))));
        $facts = [['Lasted', (($days = max(1, intdiv($p['ended'] - $p['began'], 86400))) === 1 ? '1 day' : "{$days} days")], ['At its strongest', "{$p['most']} of 100"], ['Got as far as', MCC_RISING_STAGES[$p['stage']][0]]];
        $staff && $p['took'] > 0 && $facts[] = ['It cost the vault', '$' . number_format($p['took'])];
        $out[] = ['id' => $p['id'], 'at' => 'rising', 'title' => $p['name'], 'tag' => $tag, 'tone' => $tone, 'line' => $p['line'], 'cities' => array_keys($p['st']['ch']), 'when' => $p['ended'], 'facts' => $facts, 'list' => $led];
    }
    return $out;
}

/** What it does to trade where they march or sit: up to 6 points, or 12 when the chairs are out. The one query is kept. */
function rising_trade(int $city): array
{
    $p = nation_rising();
    $n = nation_player($city) ? 0 : $p['st']['ch'][$city]['n'] ?? 0;
    $by = match ($p['stage'] ?? '') { 'marches' => min(6, intdiv($n, 12)), 'chairs' => min(12, intdiv($n, 6)), default => 0 };
    return $by > 0 ? [[$p['stage'] === 'chairs' ? 'There are empty chairs on the pavement, and nobody gets past to the shops' : 'They march, and the shops put the shutters down until it has gone by', -$by]] : [];
}

nation_part('rising', ['step' => rising_step(...), 'cards' => rising_cards(...), 'past' => rising_past(...), 'trade' => rising_trade(...)]);
