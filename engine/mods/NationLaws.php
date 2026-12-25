<?php
declare(strict_types=1);

/**
 * LMCodes: the laws of the union (Nation.php): what the government of Dons proposes, argues over and passes, and what it bends.
 *
 * A BILL. Every couple of days the head of the government or a Don in opposition who is a resident puts one up, chosen by their party, their temper and what is going on (nation_law_mind()). For a day, and up to half a day more,
 * the Dons argue. Each resident Don says once which way they lean, and why: every reason has its points, and the sum of them is their side. Some change it once: they slept on it, or were promised something by whoever
 * put it up, and that promise is kept or broken two days after the count, which is a mark between the two cities. Then the hands are counted. It takes more than half of the Dons who sit; a player who is Don and has said nothing
 * is not counted at all, neither way. One bill at a time, three laws at most, and none again within two weeks of its end.
 *
 * WHAT A LAW DOES is in MCC_NLAWS, by things that are there already: points in the trade of residents' companies, how angry people are, how cities get on, how large a protest may be, what a city may ask of its corners, what Old Man
 * Harrow has of the street, and orders from the city funds to residents' companies. It holds for five to ten days and ends by itself; it may be voted away before that.
 *
 * PLAYERS. They only ever gain by one: a few points of a bonus (no more than a policy of City Hall gives) while they are in a city where it holds, and only the best law counts for each kind. If a law is struck down or voted away they keep
 * that until its time would have been up. A PLAYER WHO IS DON has a vote, and is told once that there is one, a whole day before the count at least. A law holds in their city only if they voted for it or took it over
 * afterwards, and even then it never brings trouble there: no anger, no loss of trade, no cent out of the fund, and their cut is theirs. They may put up a bill themselves once a week. Everybody else may write one letter about each bill;
 * all the letters together move one Don who is in two minds by two points at the most.
 *
 * WHEN THE TABLE CHANGES. A new week has new Dons: what was argued over is dropped, and what is law stays law. If only the government falls, or whoever put it up has gone, another of their party may pick the bill up; otherwise it dies.
 * A chair with somebody new in it, after an election in the middle of the week, is asked again; a new player among them is given a whole day.
 *
 * NO QUERY ON A PAGE: the laws in force are kept in a setting (nation_laws_keep()), and nation_law(), nation_law_in(), nation_law_street(), nation_law_protest() and the bonus read that.
 *
 * MONEY. Orders come out of the fund and go into tills (nation_buys()), and from the fullest fund to the emptiest (nation_pays()): with every such law in force at once, six percent a day at most of what a fund holds over the floor.
 *
 * Locks: v4_nation_laws, v4_nation_votes, then v4_hall_terms and the government, companies, v4_hall_fund, v4_nation_ties, v4_nation_city.
 */
const MCC_NLAW_TALKS = [86400, 43200];      // seconds a bill is argued over, and up to so many more
const MCC_NLAW_REST = [129600, 86400];      // from one bill to the next, and up to so many more
const MCC_NLAW_LASTS = [5, 10];             // days
const MCC_NLAW_MOST = 3;
const MCC_NLAW_AGAIN = 14 * 86400;          // before the same one may come back
const MCC_NLAW_LATE = 3600;                 // a count is never closer than this to the end of the week
const MCC_NLAW_LETTERS = 2;                 // points, all of them together
const MCC_NLAW_LEAN = 3;                    // points on each of three Dons, when somebody has had a word with them
const MCC_NLAW_OWED = 2 * 86400;            // after the count it is seen what a promise was worth, and what a lunch cost
const MCC_NLAW_LONGER = ['2' => 'Two days', '4' => 'Four days'];
const MCC_NLAW_SIDES = ['for' => 'For it', 'against' => 'Against it'];
const MCC_NLAW_VOTES = MCC_NLAW_SIDES + ['out' => 'Stay out of it'];
const MCC_NLAW_ENDS = [2 => 'Voted down', 3 => 'Dropped', 4 => 'Ran its time', 5 => 'Voted away', 6 => 'Struck down'];
/**
 * The laws. 'line': what it does, for the page. 'party', 'temper', 'crowd': whom it suits, in points. 'when': what makes it look like a good idea. 'not': what it cannot stand beside.
 * 'bonus' => [kind, percent] for players. 'trade' => [words, points, crowd or '' for every city]. 'anger' => [points a day, points when it ends]. 'ties' => [words, points] between every two cities where it holds.
 * 'protest': how large one may be, of a hundred. 'street': what Old Man Harrow has of the street, of a hundred. 'cap': percent, the most a city may ask of its corners. 'buys' => [what, thousandths a day of what the fund holds over the floor].
 */
const MCC_NLAWS = [
    'open' => ['name' => 'The Open Borders Act', 'line' => 'Nobody asks a visitor what they want. Cities get on better for it, trade picks up everywhere, and people grumble a little about all the new faces.',
        'party' => ['door' => 3, 'lamp' => 2, 'gate' => -3, 'bell' => -1], 'temper' => ['kind' => 1, 'sly' => 2, 'nervy' => -2], 'crowd' => ['docks' => 1, 'night' => 1, 'homes' => -1], 'when' => ['poor'], 'not' => ['toll'],
        'trade' => ['Anybody can come and buy, and does', 5, ''], 'anger' => [8, 0], 'ties' => ['The gates are open between them', 5]],
    'toll' => ['name' => 'The Union Toll Act', 'line' => 'There is a stamp on every crate that goes from one city to another. It is good for shops with neighbours and bad for docks, and no city thinks better of the others for it.',
        'party' => ['gate' => 3, 'rate' => 1, 'door' => -3, 'lamp' => -1], 'temper' => ['cold' => 2, 'proud' => 1, 'sly' => -1], 'crowd' => ['shops' => 2, 'docks' => -2], 'when' => ['war'], 'not' => ['open'],
        'trade' => ['People buy round the corner, since the crates are dear', 4, 'shops'], 'costs' => ['Every crate waits for its stamp', -6, 'docks'], 'anger' => [0, 0], 'ties' => ['They stamp each other\'s crates', -4]],
    'order' => ['name' => 'The Public Order Act', 'line' => 'No more than so many people on one corner with one opinion. Protests are smaller while it holds. What nobody was allowed to say is said when it ends, and louder.',
        'party' => ['gate' => 3, 'rate' => -1, 'door' => -1, 'lamp' => -3], 'temper' => ['nervy' => 2, 'cold' => 1, 'hot' => 1, 'kind' => -2], 'crowd' => ['shops' => 1, 'night' => -1, 'letters' => -1], 'when' => ['unrest', 'rising'], 'not' => ['meeting'],
        'anger' => [-12, 90], 'protest' => 60],
    'meeting' => ['name' => 'The Right of Meeting Act', 'line' => 'Anybody may stand on a crate and say it. Protests are larger, and people go home from them in a better temper. The shops behind the crate do a little less.',
        'party' => ['lamp' => 2, 'rate' => 2, 'bell' => 1, 'gate' => -3], 'temper' => ['kind' => 2, 'proud' => 1, 'nervy' => -2], 'crowd' => ['letters' => 2, 'homes' => 1, 'shops' => -1], 'when' => ['unrest'], 'not' => ['order'],
        'trade' => ['There is a crowd in front of the shop, and it is not a queue', -3, ''], 'anger' => [-25, 0], 'protest' => 130],
    'cap' => ['name' => 'The Honest Cut Act', 'line' => 'No city may ask for more than four in the hundred of what is earned on its corners. A Don who asks for more comes down to it. People like it, and the funds fill more slowly.',
        'party' => ['lamp' => 3, 'door' => 2, 'rate' => 1, 'gate' => -3], 'temper' => ['kind' => 1, 'sly' => -2], 'crowd' => ['night' => 2, 'ring' => 1, 'letters' => -1], 'when' => ['unrest'], 'not' => [], 'anger' => [-10, 0], 'cap' => 4],
    'street' => ['name' => 'The Closed Door Act', 'line' => 'Nobody need open the door to a man with a bag after six. The Act names no names. Old Man Harrow has a quarter less of what residents spend.',
        'party' => ['rate' => 2, 'bell' => 2, 'gate' => 1, 'door' => -2, 'lamp' => -1], 'temper' => ['proud' => 2, 'hot' => 2, 'nervy' => -2, 'sly' => -1], 'crowd' => ['homes' => 2, 'shops' => 1, 'night' => -1], 'when' => ['rising'], 'not' => [], 'anger' => [-8, 0], 'street' => 75],
    'relief' => ['name' => 'The Blanket Act', 'line' => 'Every city buys blankets and soup for whoever has come without either. It is paid out of the funds, people are easier for it, and nobody lies in a hospital corridor for longer than they must.',
        'party' => ['rate' => 2, 'lamp' => 2, 'gate' => 0, 'door' => -1], 'temper' => ['kind' => 3, 'cold' => -2], 'crowd' => ['homes' => 2, 'letters' => 1], 'when' => ['war', 'war'], 'not' => [],
        'bonus' => ['hospital_time', 3], 'anger' => [-10, 0], 'ties' => ['They have sent each other blankets', 2], 'buys' => ['blankets and soup', 10]],
    'works' => ['name' => 'The Public Works Act', 'line' => 'Every city orders bricks, whether or not it has a use for them. The money comes out of the funds and goes into tills, and trade is the better for it.',
        'party' => ['rate' => 3, 'bell' => 1, 'gate' => 1, 'door' => 0, 'lamp' => -1], 'temper' => ['proud' => 2, 'cold' => -1], 'crowd' => ['docks' => 2, 'homes' => 1], 'when' => ['poor', 'poor'], 'not' => [],
        'trade' => ['The city is buying bricks', 4, ''], 'anger' => [-5, 0], 'buys' => ['bricks', 30]],
    'wage' => ['name' => 'The Day\'s Pay Act', 'line' => 'A day\'s pay is paid on the day. Whoever has a job is better off, whoever has a shop is worse off, and the two are often married.',
        'party' => ['rate' => 3, 'lamp' => 1, 'gate' => 1, 'door' => -3], 'temper' => ['kind' => 2, 'cold' => -1, 'sly' => -1], 'crowd' => ['docks' => 2, 'homes' => 2, 'shops' => -2], 'when' => ['unrest'], 'not' => [],
        'bonus' => ['job_pay', 3], 'trade' => ['Wages are paid on the day, and the shops can feel it', -3, 'shops'], 'anger' => [-12, 0]],
    'night' => ['name' => 'The Long Evening Act', 'line' => 'Public houses may shut when they are empty. Trade is better wherever there is a night to speak of, and whoever lives above it is not consulted.',
        'party' => ['lamp' => 3, 'door' => 2, 'bell' => 1, 'gate' => -3], 'temper' => ['hot' => 1, 'sly' => 1, 'nervy' => -2], 'crowd' => ['night' => 3, 'homes' => -2], 'when' => ['poor'], 'not' => [],
        'trade' => ['The doors are open until the last one leaves', 7, 'night'], 'anger' => [3, 0]],
    'ring' => ['name' => 'The Fair Fight Act', 'line' => 'Every quarrel is to have a referee, and every gym a bell that works. Whoever trains gets more out of it.',
        'party' => ['bell' => 3, 'rate' => 1, 'gate' => -2], 'temper' => ['hot' => 2, 'proud' => 2, 'nervy' => -1], 'crowd' => ['ring' => 3, 'letters' => -1], 'when' => ['war'], 'not' => [], 'bonus' => ['gym_gain', 3], 'trade' => ['There is a queue for liniment', 3, 'ring'], 'anger' => [3, 0]],
    'school' => ['name' => 'The Evening Class Act', 'line' => 'Every school leaves a lamp on until nine. People learn more from what they do, and the public houses are a little emptier for it.',
        'party' => ['gate' => 2, 'rate' => 2, 'lamp' => 0, 'bell' => -1, 'door' => -1], 'temper' => ['cold' => 2, 'kind' => 1, 'hot' => -1], 'crowd' => ['letters' => 3, 'night' => -1], 'when' => [], 'not' => [],
        'bonus' => ['exp_gain', 3], 'trade' => ['The regulars are learning to read a map', -2, 'night'], 'anger' => [-4, 0]],
    'bail' => ['name' => 'The Small Bail Act', 'line' => 'Nobody sits in a cell for something that would fit in a pocket. Sentences are a little shorter, and people think a little better of the Hall.',
        'party' => ['lamp' => 3, 'door' => 2, 'gate' => -3], 'temper' => ['kind' => 2, 'sly' => 1, 'cold' => -1, 'nervy' => -1], 'crowd' => ['night' => 2, 'homes' => 1, 'shops' => -1], 'when' => ['rising'], 'not' => [], 'bonus' => ['jail_time', 3], 'anger' => [-8, 0]],
    'purse' => ['name' => 'The Common Purse Act', 'line' => 'Every day the city with the fullest fund sends a little of it to the one with the emptiest. The one is asked nicely, and the other says thank you.',
        'party' => ['rate' => 2, 'lamp' => 1, 'gate' => 0, 'bell' => 0, 'door' => -2], 'temper' => ['kind' => 2, 'proud' => -1, 'sly' => -1], 'crowd' => ['homes' => 1, 'shops' => -1], 'when' => ['poor'], 'not' => [], 'anger' => [-3, 0], 'purse' => 20],
];

/* ---- what is law, for every page and every other part: no query ---- */

/** What the setting says: [['id', 'key', 'until', 'yes' => [city => the player who took it], 'off' => 1 when only its bonus is left], ...]. */
function nation_laws_kept(): array
{
    global $set;
    static $of = ['', []];
    $text = (string)($set['engine_nation_laws'] ?? '');
    if ($of[0] !== $text) {
        $of = [$text, array_values(array_filter(json_decode($text, true) ?: [], fn (mixed $l): bool => is_array($l) && isset(MCC_NLAWS[$l['key'] ?? ''])))];
    }
    return $of[1];
}

/** The laws in force: key => ['id', 'key', 'name', 'arg', 'until', 'yes']. No query. */
function nation_laws(): array
{
    $out = [];
    foreach (nation_laws_kept() as $l) {
        if ($l['off'] === 0 && $l['until'] > time()) {
            $out[$l['key']] = ['id' => (int)$l['id'], 'key' => $l['key'], 'name' => MCC_NLAWS[$l['key']]['name'], 'arg' => (string)(MCC_NLAWS[$l['key']]['cap'] ?? ''), 'until' => (int)$l['until'], 'yes' => $l['yes']];
        }
    }
    return $out;
}

/** A law in force, or null. No query. Whether it holds in a certain city is nation_law_in(). */
function nation_law(string $key): ?array
{
    return nation_laws()[$key] ?? null;
}

/** Whether a law with these yeses holds in a city: not in one that has left, and in a player's only if that same player took it. */
function nation_law_holds(array $yes, int $city): bool
{
    return isset(hall_state()[$city]) && !nation_out($city) && (!nation_player($city) || (int)($yes[$city] ?? 0) === (int)hall_state()[$city]['don']);
}

/** Whether this law is in force and holds in this city. No query of its own. */
function nation_law_in(string $key, int $city): bool
{
    $l = nation_law($key);
    return $l !== null && nation_law_holds($l['yes'], $city);
}

/** Of a hundred: what Old Man Harrow has of the street of a city, as far as it is about a law. For nation_street(). */
function nation_law_street(int $city): int
{
    return nation_law_in('street', $city) ? MCC_NLAWS['street']['street'] : 100;
}

/** Of a hundred: how large a protest may be in a city. For NationUnrest.php. */
function nation_law_protest(int $city): int
{
    return nation_law_in('order', $city) ? MCC_NLAWS['order']['protest'] : (nation_law_in('meeting', $city) ? MCC_NLAWS['meeting']['protest'] : 100);
}

/** What the laws add for a player: the best one of each kind, while they are in a city where it holds. One that was voted away or struck down goes on giving it until its time would have been up. */
function nation_law_bonus(int $userid, string $kind): int
{
    $best = 0;
    foreach (nation_laws_kept() as $l) {
        [$of, $n] = MCC_NLAWS[$l['key']]['bonus'] ?? ['', 0];
        if ($of === $kind && $n > $best && $l['until'] > time() && nation_law_holds($l['yes'], hall_whereabouts($userid))) {
            $best = $n;
        }
    }
    return $best;
}
bonus_provide('nation_law_bonus', 'A law of the Dons', 'nations.php');

/** What the laws are to trade in a city. A player's city has only the good of it. No query. */
function nation_law_trade(int $city): array
{
    $why = [];
    $crowds = hall_crowds($city);
    foreach (nation_laws() as $key => $l) {
        if (nation_law_holds($l['yes'], $city)) {
            foreach (['trade', 'costs'] as $k) {
                [$words, $n, $crowd] = MCC_NLAWS[$key][$k] ?? ['', 0, ''];
                $n !== 0 && ($crowd === '' || isset($crowds[$crowd])) && ($n > 0 || !nation_player($city)) && $why[] = [$words, $n];
            }
        }
    }
    return $why;
}

/** What the laws are between two cities. No query. */
function nation_law_live(): array
{
    $out = [];
    foreach (nation_laws() as $key => $l) {
        [$words, $n] = MCC_NLAWS[$key]['ties'] ?? ['', 0];
        $in = $n !== 0 ? array_values(array_filter(array_keys(hall_state()), fn (int $c): bool => nation_law_holds($l['yes'], $c))) : [];
        foreach ($in as $i => $a) {
            foreach (array_slice($in, $i + 1) as $b) {
                $out[] = [$a, $b, $words, $n];
            }
        }
    }
    return $out;
}

/** Write the laws in force where nation_law() finds them, if that is not what is there. */
function nation_laws_keep(int $now): void
{
    global $db, $set;
    $on = [];
    foreach ($db->all('SELECT `id`, `law`, `state`, `until`, `takes` FROM `v4_nation_laws` WHERE `state` IN (1, 5, 6) AND `until` > ? ORDER BY `id`', [$now]) as $r) {
        if ((int)$r['state'] === 1 || isset(MCC_NLAWS[$r['law']]['bonus'])) {
            $on[] = ['id' => (int)$r['id'], 'key' => (string)$r['law'], 'until' => (int)$r['until'], 'yes' => (object)nation_law_takes($r), 'off' => (int)$r['state'] === 1 ? 0 : 1];
        }
    }
    $text = $on ? (string)json_encode($on) : '';
    ($set['engine_nation_laws'] ?? null) !== $text && setting_put('engine_nation_laws', $text);
}

/* ---- the table ---- */

/** A row of v4_nation_laws with whole numbers where they belong. */
function nation_law_row(?array $r): ?array
{
    foreach ($r === null ? [] : ['id', 'target', 'state', 'city', 'who', 'player', 'gov', 'at', 'due', 'tries', 'owed', 'yes', 'nay', 'stay', 'need', 'began', 'until', 'ended', 'longer', 'fed', 'upto', 'today', 'spent'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    return $r;
}

/** Players who took a law: city => who. */
function nation_law_takes(array $r): array
{
    return array_map(intval(...), json_decode((string)$r['takes'], true) ?: []);
}

/** The bill that is argued over, or null. $lock: for use inside a transaction. */
function nation_bill(bool $lock = false): ?array
{
    global $db;
    return nation_law_row($db->row("SELECT * FROM `v4_nation_laws` WHERE `slot` = 'bill'" . ($lock ? ' FOR UPDATE' : '')));
}

/** One law or bill by its number, locked. */
function nation_law_get(int $id): ?array
{
    global $db;
    return nation_law_row($db->row('SELECT * FROM `v4_nation_laws` WHERE `id` = ? FOR UPDATE', [$id]));
}

/** The same without holding it: a page may only want to know whether a button is worth showing. */
function nation_law_seen(int $id): ?array
{
    global $db;
    return nation_kept("law {$id}", fn (): ?array => nation_law_row($db->row('SELECT * FROM `v4_nation_laws` WHERE `id` = ?', [$id])));
}

/** What the Dons have said about a bill: city => row, with 'why' unpacked. */
function nation_law_votes(int $bill): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_nation_votes` WHERE `bill` = ? ORDER BY `city`', [$bill]) as $r) {
        foreach (['bill', 'city', 'who', 'player', 'side', 'score', 'due', 'said', 'turned', 'leaned'] as $k) {
            $r[$k] = (int)$r[$k];
        }
        $r['why'] = firm_unpack_st((string)$r['why']);
        $out[$r['city']] = $r;
    }
    return $out;
}

/** One line of engine/nation/laws.php with a law's name in it, and a capital wherever a sentence begins. */
function nation_law_line(string $key, string $seed, string $law, array $with = []): string
{
    $line = nation_line("law_{$key}", $seed, $with + ['law' => isset(MCC_NLAWS[$law]) ? lcfirst(MCC_NLAWS[$law]['name']) : '']);
    return (string)preg_replace_callback('/(?:^|(?<=[.?:] ))[a-z]/', fn (array $m): string => strtoupper($m[0]), $line);
}

/** Someone's name as the record has it. */
function nation_law_who(array $seat): string
{
    return substr($seat['resident'] ? resident_plain($seat['called']) : $seat['called'], 0, 80);
}

/** What is going on that a law might be about: ['war' => [cities], 'unrest' => [cities], 'rising' => every city or none, 'poor' => [cities]]. */
function nation_law_times(): array
{
    return nation_kept('law_times', function (): array {
        $all = array_keys(hall_state());
        $war = function_exists('nation_war') ? nation_war() : null;
        $angry = array_keys(array_filter(nation_cities(), fn (array $c): bool => $c['anger'] >= 300));
        foreach (function_exists('nation_unrest') ? nation_unrest() : [] as $u) {
            is_array($u) && isset($u['city']) && $angry[] = (int)$u['city'];
        }
        return ['war' => $war !== null ? [(int)$war['a'], (int)$war['b']] : [], 'unrest' => array_values(array_unique($angry)), 'rising' => function_exists('nation_rising') && nation_rising() !== null ? $all : [],
            'poor' => array_values(array_filter($all, fn (int $c): bool => big_pulse($c)['mood'] <= -15))];
    });
}

/**
 * What a resident Don makes of a law, or of being rid of it: [[words, points], ...], the weightiest first. The sum is their side. $bill: ['id', 'kind', 'city' => whose it is, 'gov' => the government that asks or 0], or null
 * when they are only thinking about putting it up themselves. The words are whole sentences without a full stop, for anybody to read.
 */
function nation_law_mind(string $key, int $city, array $seat, ?array $bill = null): array
{
    $l = MCC_NLAWS[$key];
    $temper = (string)(nation_don($city)['temper'] ?? '');
    $way = ($bill['kind'] ?? 'make') === 'end' ? -1 : 1;
    $why = [];
    $say = function (int $n, string $for, string $against) use (&$why, &$way): void {
        $n *= $way;
        $n !== 0 && $why[] = [$n > 0 ? $for : $against, $n];
    };
    $p = hall_party($seat['party'])['name'];
    $say($l['party'][$seat['party']] ?? 0, "{$p} has wanted it for years", "{$p} will not hear of it");
    $say($l['temper'][$temper] ?? 0, 'It is just the sort of thing they like', 'It is not the sort of thing they like');
    $crowds = array_intersect_key(hall_crowds($city), $l['crowd']);
    if ($crowds) {                                                       // whoever is loudest in that city
        uksort($crowds, fn (string $a, string $b): int => abs($l['crowd'][$b]) <=> abs($l['crowd'][$a]));
        $say($l['crowd'][(string)key($crowds)], current($crowds) . ' have asked for it', current($crowds) . ' would never forgive them');
    }
    $times = nation_law_times();
    $words = ['war' => 'There is a war on, and something has to be done', 'unrest' => 'People are in the streets, and something has to be done', 'rising' => 'There is talk of a rising, and it might help', 'poor' => 'Trade is bad there, and it could not get much worse'];
    foreach (array_count_values($l['when']) as $what => $n) {
        $say($times[$what] === [] ? 0 : (in_array($city, $times[$what], true) ? 2 * $n : ($what === 'war' ? $n : 0)), $words[$what], 'They think this is no time to take it away');
    }
    if (isset($l['purse'])) {
        $funds = array_map(nation_purse(...), array_combine(array_keys(hall_state()), array_keys(hall_state())));
        $say($funds[$city] > 0 && $funds[$city] === max($funds) ? -3 : ($funds[$city] === 0 ? 2 : 0), 'Their fund is as good as empty, and here comes somebody else\'s', 'It would be their fund that pays for it');
    }
    if ($bill !== null) {
        $gov = string_government();
        $in = isset($gov['in'][$city]);
        $way = 1;                                                        // from here on it is about whoever asks, and not about the law
        $say($gov === null ? 0 : ($bill['gov'] > 0 ? ($in ? 2 : -2) : ($in ? -2 : 1)), $in ? 'They sit behind the government, and have been reminded of it' : 'It comes from their own side of the table', $in ? 'It comes from the other side of the table' : 'The government wants it, and they are not in it');
        $say($bill['kind'] === 'end' ? -1 : -1 - count(nation_laws()), '', $bill['kind'] === 'end' ? 'They would leave it alone, now that it is on the wall' : (nation_laws() ? 'They think there are laws enough' : 'They have always managed without'));
        $mood = nation_tie($city, $bill['city'])['mood'];
        $say($city === $bill['city'] ? 0 : ['foe' => -3, 'sour' => -1, 'warm' => 1, 'ally' => 2][$mood] ?? 0, 'They get on with ' . city_name($bill['city']), 'It is ' . city_name($bill['city']) . ' that is asking, and they do not get on');
        $say(crc32("bed/{$bill['id']}/{$city}") % 3 - 1, 'They were in a good mood when they were asked', 'They were asked before breakfast');
    }
    usort($why, fn (array $a, array $b): int => abs($b[1]) <=> abs($a[1]));
    return $why;
}

/** Why no bill can be put up at all at the moment, or null. */
function nation_law_shut(int $now): ?string
{
    return match (true) {
        nation_bill() !== null => 'There is a bill on the table already. One at a time.',
        count(dons_seats()) < MCC_DONS_LEAST => 'There are too few Dons at the table to argue.',
        string_government() === null => 'There is no government. The Dons are still arguing about that.',
        hall_snap(0, $now) !== null => 'There is an election on. Wait and see who is at the table afterwards.',
        turf_week_left($now) < MCC_NLAW_TALKS[0] + 2 * MCC_NLAW_LATE => 'The Dons change on Monday, and a bill takes a day at least. Leave it to the new ones.',
        default => null,
    };
}

/** Which laws were up lately: [key => ['make' => until when it cannot come back, 'end' => ...]]. One query. */
function nation_law_recent(int $now): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `law`, `kind`, MAX(IF(`state` < 2, ?, GREATEST(`at`, `ended`))) AS `last` FROM `v4_nation_laws` WHERE `state` < 2 OR `at` > ? GROUP BY `law`, `kind`', [$now, $now - MCC_NLAW_AGAIN - 40 * 86400]) as $r) {
        $out[$r['law']][$r['kind']] = (int)$r['last'] + MCC_NLAW_AGAIN;
    }
    return $out;
}

/** Why this law cannot be proposed now, or null. $recent: nation_law_recent(). */
function nation_law_no(string $key, int $now, ?array $recent = null): ?string
{
    if (!isset(MCC_NLAWS[$key])) {
        return 'There is no such law.';
    }
    if (nation_law($key) !== null) {
        return 'That is the law already.';
    }
    if (count(nation_laws()) >= MCC_NLAW_MOST) {
        return 'Three laws at a time is all that anybody can remember. One has to go first.';
    }
    foreach (MCC_NLAWS[$key]['not'] as $other) {
        if (nation_law($other) !== null) {
            return MCC_NLAWS[$other]['name'] . ' says the opposite, and it is in force.';
        }
    }
    $back = ($recent ?? nation_law_recent($now))[$key]['make'] ?? 0;
    return $back > $now ? 'The Dons have had that one lately. Not again before ' . date('l j F', $back) . '.' : null;
}

/**
 * Put it on the table. $kind: make, or end for being rid of the law with the number $target. $city: whose Don asks. Every Don gets a line in v4_nation_votes and a time to speak, and players among them are told, once.
 * In the caller's transaction, after nation_law_shut() and nation_law_no() have been asked. Returns its number.
 */
function nation_law_put(string $kind, string $key, int $target, int $city, int $now): int
{
    global $db;
    $seats = dons_seats();
    $s = $seats[$city] ?? string_no('They have no seat at the table.');
    $gov = string_government();
    $last = (int)$db->value('SELECT MAX(`id`) FROM `v4_nation_laws`', [], 0);
    $due = max($now + MCC_NLAW_TALKS[0], min($now + MCC_NLAW_TALKS[0] + crc32("talks/{$last}") % MCC_NLAW_TALKS[1], $now + turf_week_left($now) - MCC_NLAW_LATE));
    if ($db->exec("INSERT IGNORE INTO `v4_nation_laws` (`kind`, `law`, `target`, `slot`, `city`, `who`, `player`, `name`, `party`, `gov`, `week`, `at`, `due`) VALUES (?, ?, ?, 'bill', ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$kind, $key, $target, $city, $s['who'], (int)!$s['resident'], nation_law_who($s), $s['party'], $gov !== null && (int)$gov['row']['head'] === $s['who'] ? (int)$gov['row']['id'] : 0, turf_week($now), $now, $due]) !== 1) {
        string_no('There is a bill on the table already. One at a time.');
    }
    $b = nation_bill(true);
    foreach ($seats as $id => $seat) {
        nation_law_sits($b, $id, $seat, $now, $now + 1800);
    }
    $db->exec('UPDATE `v4_nation_votes` SET `side` = 1, `score` = 6, `said` = ?, `turned` = 1, `why` = ? WHERE `bill` = ? AND `city` = ?', [$now, firm_pack([[$s['resident'] ? 'It is their own idea' : 'They put it up themselves', 6]]), $b['id'], $city]);
    nation_log('law_up', nation_law_line($kind === 'end' ? 'up_end' : 'up', "up/{$b['id']}", $key, ['don' => $b['name'], 'city' => city_name($city)]), $city, 0, 2);
    return $b['id'];
}

/** Somebody has a chair, and a line for their vote. Residents are given a time to speak, from $from on; a player is told, and has a day at least. */
function nation_law_sits(array $b, int $city, array $seat, int $now, int $from): void
{
    global $db;
    $most = max(600, intdiv(max(0, $b['due'] - $from) * 11, 20));
    $db->run('REPLACE INTO `v4_nation_votes` (`bill`, `city`, `who`, `player`, `name`, `party`, `due`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$b['id'], $city, $seat['who'], (int)!$seat['resident'], nation_law_who($seat), $seat['party'], $from + crc32("speaks/{$b['id']}/{$city}") % $most]);
    if (!$seat['resident'] && $seat['who'] !== $b['who']) {
        $name = e(lcfirst(MCC_NLAWS[$b['law']]['name']));
        event_add($seat['who'], ($b['kind'] === 'end' ? "The Dons are arguing about doing away with {$name}" : "The Dons are arguing about {$name}") . ', and you have a vote until ' . date('l, H:i', $b['due']) . '. If you say nothing, nobody counts you, and '
            . ($b['kind'] === 'end' ? 'nothing changes in your city that you did not choose' : 'it does not hold in your city') . ". <a href='nations.php?at=on&amp;part=laws#laws'>What it says</a>");
    }
}

/* ---- the argument ---- */

/** One resident Don says which way they lean, and why. $v: their line. In the caller's transaction. Returns the line as it is now. */
function nation_law_speak(array $b, array $v, array $seat, int $now, bool $aloud = true): array
{
    global $db;
    $v['why'] = array_merge($v['why'], nation_law_mind($b['law'], $v['city'], $seat, $b));
    $v = nation_law_sum($b, $v);
    $v['said'] = $now;
    nation_law_vote_keep($v);
    if ($aloud) {
        nation_log('law_says', nation_law_line($v['side'] > 0 ? 'for' : 'against', "says/{$b['id']}/{$v['city']}", $b['law'], ['don' => $v['name'], 'city' => city_name($v['city']), 'why' => nation_law_because($v)]), $v['city'], $b['city']);
    }
    return $v;
}

/** Their reasons added up. When they come to nothing it is the toss of a coin, and the coin always falls the same way. */
function nation_law_sum(array $b, array $v): array
{
    $v['score'] = (int)array_sum(array_column($v['why'], 1));
    $v['side'] = $v['score'] <=> 0 ?: (crc32("coin/{$b['id']}/{$v['city']}") % 2 === 0 ? 1 : -1);
    return $v;
}

function nation_law_vote_keep(array $v): void
{
    global $db;
    usort($v['why'], fn (array $a, array $b): int => abs($b[1]) <=> abs($a[1]));
    $db->exec('UPDATE `v4_nation_votes` SET `side` = ?, `score` = ?, `why` = ?, `said` = ?, `turned` = ?, `deal` = ?, `leaned` = ? WHERE `bill` = ? AND `city` = ?',
        [$v['side'], $v['score'], firm_pack(array_slice($v['why'], 0, 9)), $v['said'], $v['turned'], $v['deal'], $v['leaned'], $v['bill'], $v['city']]);
}

/** The weightiest reason for the side they are on, or the $n weightiest, as sentences. */
function nation_law_because(array $v, int $n = 1): string
{
    $why = array_values(array_filter($v['why'], fn (array $w): bool => ($w[1] <=> 0) === $v['side']));
    usort($why, fn (array $a, array $b): int => abs($b[1]) <=> abs($a[1]));
    return $why ? implode(' ', array_map(fn (array $w): string => rtrim((string)$w[0], '.') . '.', array_slice($why, 0, $n))) : 'They tossed a coin for it.';
}

/** Something has been added to somebody's reasons, and may have turned them. Whether it did. Each of them turns once. In the caller's transaction. */
function nation_law_nudge(array $b, array $v, string $words, int $by, int $now): bool
{
    $was = $v['side'];
    $v['why'][] = [$words, $by];
    $v = nation_law_sum($b, $v);
    $turned = $v['side'] !== $was;
    $v['turned'] = $turned ? 1 : $v['turned'];
    nation_law_vote_keep($v);
    return $turned;
}

/** Whoever put it up is short of a vote or two and goes to see somebody. One try at a time, two at the most. Whether it was tried. Only between residents. In the caller's transaction. */
function nation_law_bargain(array $b, array $votes, int $now): bool
{
    global $db;
    $db->exec('UPDATE `v4_nation_laws` SET `tries` = `tries` + 1 WHERE `id` = ?', [$b['id']]);
    $yes = count(array_filter($votes, fn (array $v): bool => $v['side'] > 0));
    $may = array_filter($votes, fn (array $v): bool => $v['player'] === 0 && $v['said'] > 0 && $v['side'] < 0 && $v['turned'] === 0 && $v['deal'] === '' && $v['score'] >= -5);
    if ($b['player'] === 1 || !$may || $yes >= dons_need(count($votes))) {
        return false;
    }
    uasort($may, fn (array $x, array $y): int => $y['score'] <=> $x['score'] ?: $x['city'] <=> $y['city']);
    $v = reset($may);
    $seed = "deal/{$b['id']}/{$v['city']}";
    $thing = nation_line('law_thing', $seed);
    $with = ['don' => $v['name'], 'city' => city_name($v['city']), 'other' => $b['name'], 'thing' => $thing];
    if (crc32($seed) % 100 >= 70) {
        nation_log('law_deal', nation_law_line('deal_no', $seed, $b['law'], $with), $v['city'], $b['city']);
        $db->exec('UPDATE `v4_nation_votes` SET `turned` = 1 WHERE `bill` = ? AND `city` = ?', [$b['id'], $v['city']]);
        return true;
    }
    $v['deal'] = $thing;
    nation_law_nudge($b, $v, "They have been promised {$thing}", 2 - $v['score'], $now);
    nation_log('law_deal', nation_law_line('deal', $seed, $b['law'], $with), $v['city'], $b['city']);
    nation_mark($b['city'], $v['city'], 'law', 5, city_name($b['city']) . ' asked ' . city_name($v['city']) . " for a vote, and promised {$thing}", 8);
    return true;
}

/** The bill is off the table without a vote. $key: the words for it. In the caller's transaction, which holds the row. */
function nation_law_drop(array $b, string $key, int $now): void
{
    global $db;
    $line = nation_law_line($key, "drop/{$b['id']}", $b['law'], ['don' => $b['name'], 'city' => city_name($b['city'])]);
    $db->exec('UPDATE `v4_nation_laws` SET `state` = 3, `slot` = NULL, `ended` = ?, `line` = ? WHERE `id` = ?', [$now, $line, $b['id']]);
    nation_log('law_drop', $line, $b['city'], 0, $key === 'monday' ? 1 : 2);
}

/**
 * One look at the bill on the table: who sits, whether anybody still wants it, and then one thing: a count, a speech, a bargain or a change of heart. Whether anything was done.
 * Everything by the time that is written down, so a game that stood still goes on with whatever is due now: a new week drops it, and a count that is late is held at once.
 */
function nation_bill_step(int $now): bool
{
    global $db;
    return $db->transaction(function () use ($db, $now): bool {
        $b = nation_bill(true);
        if ($b === null) {
            return false;
        }
        $seats = dons_seats();
        if ($b['week'] !== turf_week($now) || count($seats) < MCC_DONS_LEAST) {
            nation_law_drop($b, $b['week'] !== turf_week($now) ? 'monday' : 'empty', $now);
            return true;
        }
        $votes = nation_law_votes($b['id']);
        $new = false;
        foreach ($seats as $city => $s) {                                // somebody else in the chair is asked again
            if (($votes[$city]['who'] ?? 0) !== $s['who']) {
                if (!$s['resident'] && $b['due'] < $now + MCC_NLAW_TALKS[0]) {
                    $b['due'] = $now + MCC_NLAW_TALKS[0];                 // over the end of the week, if it has to be: then it is dropped
                    $db->exec('UPDATE `v4_nation_laws` SET `due` = ? WHERE `id` = ?', [$b['due'], $b['id']]);
                }
                nation_law_sits($b, $city, $s, $now, $now);
                $new = true;
            }
        }
        foreach (array_diff_key($votes, $seats) as $city => $v) {
            $db->exec('DELETE FROM `v4_nation_votes` WHERE `bill` = ? AND `city` = ?', [$b['id'], $city]);
            $new = true;
        }
        $votes = $new ? nation_law_votes($b['id']) : $votes;
        $gov = string_government();
        if (($seats[$b['city']]['who'] ?? 0) !== $b['who'] || ($b['gov'] > 0 && (int)($gov['row']['id'] ?? 0) !== $b['gov'])) {
            nation_law_orphan($b, $votes, $now);
            return true;
        }
        if ($now >= $b['due']) {
            nation_law_count($b, $votes, $seats, $gov, $now);
            return true;
        }
        foreach ($votes as $city => $v) {
            if ($v['said'] === 0 && $v['player'] === 0 && $v['due'] <= $now) {
                nation_law_speak($b, $v, $seats[$city], $now);
                return true;
            }
        }
        $gone = ($now - $b['at']) / max(1, $b['due'] - $b['at']);
        if (($b['tries'] === 0 && $gone >= .6) || ($b['tries'] === 1 && $gone >= .8)) {
            nation_law_bargain($b, $votes, $now);
            return true;
        }
        foreach ($votes as $city => $v) {                                // some sleep on it. Whoever was sure, or has turned once, sleeps well
            if ($gone >= .7 && $v['player'] === 0 && $v['said'] > 0 && $v['turned'] === 0 && abs($v['score']) <= 2 && crc32("sleeps/{$b['id']}/{$city}") % 100 < 30) {
                $words = nation_line('law_slept', "slept/{$b['id']}/{$city}");
                $to = -$v['side'];
                nation_law_nudge($b, $v, $words, $to * (abs($v['score']) + 1), $now);
                nation_log('law_turn', nation_law_line($to > 0 ? 'turn_for' : 'turn_against', "turns/{$b['id']}/{$city}", $b['law'], ['don' => $v['name'], 'city' => city_name($city), 'why' => $words . '.']), $city, $b['city']);
                return true;
            }
        }
        return $new;
    });
}

/** Whoever wanted it has gone, or the government that did. Another resident of the same party who is all for it may carry it to the vote; if not, that was that. */
function nation_law_orphan(array $b, array $votes, int $now): void
{
    global $db;
    $may = array_filter($votes, fn (array $v): bool => $v['player'] === 0 && $v['said'] > 0 && $v['side'] > 0 && $v['party'] === $b['party'] && $b['party'] !== '');
    uasort($may, fn (array $x, array $y): int => $y['score'] <=> $x['score'] ?: $x['city'] <=> $y['city']);
    $v = reset($may);
    if ($v === false || crc32("carry/{$b['id']}/{$v['who']}") % 100 >= 65) {
        nation_law_drop($b, 'fell', $now);
        return;
    }
    $gov = string_government();
    $db->exec('UPDATE `v4_nation_laws` SET `city` = ?, `who` = ?, `player` = 0, `name` = ?, `gov` = ? WHERE `id` = ?', [$v['city'], $v['who'], $v['name'], (int)($gov['row']['head'] ?? 0) === $v['who'] ? (int)$gov['row']['id'] : 0, $b['id']]);
    nation_log('law_up', nation_law_line('carried', "carry/{$b['id']}", $b['law'], ['don' => $v['name'], 'city' => city_name($v['city'])]), $v['city'], $b['city'], 2);
}

/* ---- the count ---- */

/** All hands. Residents who have not spoken yet do now, and the letters are read out. In the caller's transaction, which holds the row. */
function nation_law_count(array $b, array $votes, array $seats, ?array $gov, int $now): void
{
    global $db;
    foreach ($votes as $city => $v) {
        $v['said'] === 0 && $v['player'] === 0 && $votes[$city] = nation_law_speak($b, $v, $seats[$city], $now, false);
    }
    $n = max(-MCC_NLAW_LETTERS, min(MCC_NLAW_LETTERS, (int)$db->value('SELECT SUM(`side`) FROM `v4_nation_letters` WHERE `bill` = ?', [$b['id']], 0)));
    if ($n !== 0) {                                                      // one Don, the one who is least sure, and only if they are on the other side
        $may = array_filter($votes, fn (array $v): bool => $v['player'] === 0 && $v['city'] !== $b['city'] && $v['side'] === -($n <=> 0) && abs($v['score']) <= MCC_NLAW_LETTERS);
        uasort($may, fn (array $x, array $y): int => abs($x['score']) <=> abs($y['score']) ?: $x['city'] <=> $y['city']);
        if (($v = reset($may)) !== false && nation_law_nudge($b, $v, nation_line('law_letters', "letters/{$b['id']}"), $n, $now)) {
            $votes[$v['city']]['side'] = $n <=> 0;
        }
    }
    $sides = array_count_values(array_column($votes, 'side')) + [1 => 0, -1 => 0, 0 => 0];
    $need = dons_need(count($votes) - $sides[0]);                        // whoever said nothing is not counted, neither way
    $yes = $sides[1] >= $need;
    $end = $b['kind'] === 'end';
    $until = $yes && !$end ? $now + 86400 * (MCC_NLAW_LASTS[0] + crc32("lasts/{$b['id']}") % (MCC_NLAW_LASTS[1] - MCC_NLAW_LASTS[0] + 1)) : 0;
    $takes = [];
    foreach ($votes as $city => $v) {
        $until > 0 && $v['player'] === 1 && $v['side'] === 1 && $takes[$city] = $v['who'];
    }
    $line = nation_law_line($end ? ($yes ? 'gone' : 'stays') : ($yes ? 'passed' : 'failed'), "count/{$b['id']}", $b['law'], ['yes' => $sides[1], 'nay' => $sides[-1], 'need' => $need, 'don' => $b['name'], 'city' => city_name($b['city']), 'until' => date('l j F', $until)]);
    $db->exec('UPDATE `v4_nation_laws` SET `state` = ?, `slot` = NULL, `yes` = ?, `nay` = ?, `stay` = ?, `need` = ?, `began` = ?, `until` = ?, `ended` = ?, `takes` = ?, `line` = ?, `owed` = ? WHERE `id` = ?',
        [$until > 0 ? 1 : ($yes ? 4 : 2), $sides[1], $sides[-1], $sides[0], $need, $until > 0 ? $now : 0, $until, $until > 0 ? 0 : $now, (string)json_encode((object)$takes), $line, array_filter($votes, fn (array $v): bool => $v['deal'] !== '' || $v['leaned'] === 1) ? $now + MCC_NLAW_OWED : 0, $b['id']]);
    $b['player'] === 0 && sway_give($b['who'], $yes ? 8 : -4);
    nation_log($yes ? 'law_pass' : 'law_fail', $line, $b['city'], 0, $yes ? 3 : 2);
    if ($yes && $end && ($old = nation_law_get($b['target'])) !== null && $old['state'] === 1) {
        nation_law_close($old, 5, '', $now);
    }
    nation_laws_keep($now);
    nation_wake('count', $now);
    $b['gov'] > 0 && $gov !== null && nation_law_walks($b, $votes, $gov, $now);
}

/** Somebody from another party of the government has voted against its own bill. One in four of them gets up from its side of the table, and then it is seen whether it still stands (dons_hold()). Never when a player sits in it. */
function nation_law_walks(array $b, array $votes, array $gov, int $now): void
{
    global $db;
    if (string_player_governs($gov) || turf_week_left($now) < 86400) {
        return;
    }
    foreach ($votes as $city => $v) {
        if ($v['side'] < 0 && $v['party'] !== $gov['row']['party'] && isset($gov['in'][$city]) && crc32("walks/{$b['id']}/{$city}") % 100 < 25) {
            if ($db->exec("UPDATE `v4_hall_terms` SET `stance` = 'out' WHERE `city` = ? AND `week` = ? AND `userid` = ? AND `ousted` = 0", [$city, turf_week($now), $v['who']]) === 1) {
                $line = nation_law_line('walks', "walks/{$b['id']}/{$city}", $b['law'], ['don' => $v['name'], 'city' => city_name($city)]);
                nation_log('law_walks', $line, $city, $b['city'], 2);
                nation_mark($city, $b['city'], 'law', -8, city_name($city) . ' got up from the table over ' . lcfirst(MCC_NLAWS[$b['law']]['name']), 8);
                dons_hold($line, $now);
                hall_state(true);
            }
            return;
        }
    }
}

/** A law is over: 4 its time was up, 5 it was voted away, 6 it was struck down. What it kept down comes up again. $line: '' when it has been said already. In the caller's transaction, which holds the row. */
function nation_law_close(array $r, int $state, string $line, int $now): void
{
    global $db;
    $db->exec('UPDATE `v4_nation_laws` SET `state` = ?, `ended` = ?, `line` = IF(? = \'\', `line`, ?) WHERE `id` = ? AND `state` = 1', [$state, $now, $line, $line, $r['id']]);
    $line !== '' && nation_log('law_over', $line, $r['city'], 0, $state === 6 ? 3 : 2);
    if (($b = nation_bill(true)) !== null && $b['kind'] === 'end' && $b['target'] === $r['id']) {
        nation_law_drop($b, 'moot', $now);                               // nobody argues about being rid of what is gone
    }
    $by = MCC_NLAWS[$r['law']]['anger'][1];
    foreach ($by !== 0 ? array_keys(hall_state()) : [] as $city) {
        !nation_player($city) && nation_law_holds([], $city) && nation_anger($city, $by);
    }
    nation_laws_keep($now);
    nation_wake('count', $now);
}

/** Two days after a count: what was promised for a vote has come or has not, and a lunch may have been noticed. In the caller's transaction, which holds the row. */
function nation_law_owed(array $r, int $now): void
{
    global $db;
    $db->exec('UPDATE `v4_nation_laws` SET `owed` = 0 WHERE `id` = ?', [$r['id']]);
    $temper = (string)$db->value('SELECT `temper` FROM `v4_residents` WHERE `userid` = ?', [$r['who']], '');
    foreach (nation_law_votes($r['id']) as $city => $v) {
        if (nation_player($city) || nation_player($r['city']) || $city === $r['city']) {     // whoever sits there now has promised nobody anything
            continue;
        }
        $seed = "owed/{$r['id']}/{$city}";
        [$a, $c] = [city_name($r['city']), city_name($city)];
        if ($v['deal'] !== '') {
            $broke = crc32($seed) % 100 < 15 + (hall_politics()['breaks'][$temper] ?? 0);
            $line = nation_line($broke ? 'law_broke_word' : 'law_kept_word', $seed, ['a' => $a, 'b' => $c, 'thing' => $v['deal']]);
            nation_mark($r['city'], $city, 'law', $broke ? -14 : 6, $line, 10);
            nation_log('law_owed', $line . '.', $r['city'], $city, $broke ? 2 : 1);
        }
        if ($v['leaned'] === 1 && crc32("lunch/{$r['id']}") % 100 < 45) {            // of those who had it, the first
            nation_log('law_scandal', nation_law_line('scandal', $seed, $r['law'], ['don' => $v['name'], 'city' => $c]), $city, $r['city'], 2);
            nation_mark($city, $r['city'], 'law', -8, nation_line('law_scandal_why', $seed, ['a' => $c, 'b' => $a]), 7);
            sway_give($v['who'], -8);
            $r['id'] = 0;
            break;
        }
    }
}

/* ---- what a law does by itself, day by day ---- */

/** A day of one law: tempers, and what the funds buy, one city that buys at a time. The day that is on and never one that was missed. In the caller's transaction, which holds the row. */
function nation_law_day(array $r, int $now): void
{
    global $db;
    $l = MCC_NLAWS[$r['law']];
    $day = intdiv(max(0, $now - $r['began']), 86400);
    $cities = array_keys(hall_state());
    sort($cities);
    $yes = nation_law_takes($r);
    foreach ($cities as $city) {
        if ($city <= $r['upto'] || nation_player($city) || !nation_law_holds($yes, $city)) {
            continue;
        }
        [$what, $of] = $l['buys'] ?? ['', 0];
        $spent = $of > 0 ? nation_buys($city, intdiv(nation_purse($city) * $of, 1000), $what) : 0;
        $l['anger'][0] !== 0 && nation_anger($city, $l['anger'][0]);
        if ($spent > 0) {
            $db->exec('UPDATE `v4_nation_laws` SET `upto` = ?, `today` = `today` + ?, `spent` = `spent` + ? WHERE `id` = ?', [$city, $spent, $spent, $r['id']]);
            return;
        }
    }
    $db->exec('UPDATE `v4_nation_laws` SET `fed` = ?, `upto` = 0, `today` = 0 WHERE `id` = ?', [$day, $r['id']]);
    if ($r['today'] > 0) {
        nation_log('law_buys', nation_law_line('buys', "buys/{$r['id']}/{$day}", $r['law'], ['what' => $l['buys'][0], 'money' => '$' . number_format($r['today'])]), 0, 0, 1, $r['today']);
    }
    isset($l['purse']) && nation_law_purse($r, $day, $yes, $l['purse']);
}

/** The fullest fund sends a little to the emptiest, of those where the law holds and no player keeps the key. */
function nation_law_purse(array $r, int $day, array $yes, int $of): void
{
    global $db;
    $funds = array_map(fn (array $c): int => $c['fund'], array_filter(hall_state(), fn (array $c, int $city): bool => !nation_player($city) && nation_law_holds($yes, $city), ARRAY_FILTER_USE_BOTH));
    if (count($funds) < 2) {
        return;
    }
    arsort($funds);
    [$a, $b] = [(int)array_key_first($funds), (int)array_key_last($funds)];
    $money = intdiv(nation_purse($a) * $of, 1000);
    if ($money >= 100 && $funds[$a] - $funds[$b] > 2 * $money && nation_pays($a, $b, $money)) {
        $db->exec('UPDATE `v4_nation_laws` SET `spent` = `spent` + ? WHERE `id` = ?', [$money, $r['id']]);
        $with = ['a' => city_name($a), 'b' => city_name($b), 'money' => '$' . number_format($money)];
        nation_log('law_purse', nation_law_line('purse', "purse/{$r['id']}/{$day}", $r['law'], $with), $a, $b, 1, $money);
        nation_mark($a, $b, 'law', 3, nation_line('law_purse_why', "purse/{$r['id']}/{$day}", $with), 5);
    }
}

/** One resident Don who asks for more than the law allows comes down to it, by the function behind their own desk and no more than once a day, as anybody. Players there pay what the Don set before if that is less. Whether one did. */
function nation_law_cap(array $r, int $now): bool
{
    global $db;
    $cap = MCC_NLAWS[$r['law']]['cap'] ?? null;
    $yes = nation_law_takes($r);
    foreach ($cap === null ? [] : hall_state() as $city => $c) {
        if ($c['tax'] > $cap && $c['don'] > 0 && !nation_player($city) && nation_law_holds($yes, $city) && (int)$c['term']['tax_at'] > 0 && (int)$c['term']['tax_at'] <= time() - MCC_HALL_TAX_WAIT) {
            return $db->transaction(function () use ($db, $city, $c, $cap, $r, $now): bool {
                $u = $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `user_level` = 0', [$c['don']]);
                if ($u === null || resident_as($u, fn (): ?string => hall_set_tax((int)$u['userid'], $city, min($cap, $c['own']))) !== null) {
                    return false;
                }
                nation_log('law_cap', nation_law_line('cap', "cap/{$r['id']}/{$city}", $r['law'], ['don' => resident_plain($c['don_name']), 'city' => $c['name']]), $city);
                return true;
            });
        }
    }
    return false;
}

/* ---- who thinks of it ---- */

/** Somebody at the table has an idea: the head of the government two times in three, a Don in opposition otherwise, and never a player. When it can be asked again. */
function nation_law_think(int $now): int
{
    global $db;
    $last = $db->row('SELECT `id`, `at` FROM `v4_nation_laws` ORDER BY `id` DESC LIMIT 1');
    $n = (int)($last['id'] ?? 0);
    $next = (int)($last['at'] ?? 0) + MCC_NLAW_REST[0] + crc32("rest/{$n}") % MCC_NLAW_REST[1];
    if ($now < $next) {
        return $next;
    }
    if (nation_law_shut($now) !== null) {
        return $now + 7200;
    }
    $gov = string_government();
    $seats = array_filter(dons_seats(), fn (array $s): bool => $s['resident']);
    $heads = array_filter($seats, fn (array $s): bool => $s['who'] === (int)$gov['row']['head']);
    $others = array_diff_key($seats, $gov['in']);
    $from = $heads && ($others === [] || crc32("turn/{$n}") % 3 < 2) ? $heads : ($others ?: $heads);
    if (!$from) {
        return $now + 7200;
    }
    $cities = array_keys($from);
    $city = $cities[crc32("asks/{$n}") % count($cities)];
    $recent = nation_law_recent($now);
    $likes = fn (string $key): int => (int)array_sum(array_column(nation_law_mind($key, $city, $seats[$city]), 1));
    $worst = null;
    foreach (nation_laws() as $key => $l) {                              // is there one they cannot live with? It is given two days
        $so = $likes($key);
        if ($so <= -3 && ($worst === null || $so < $worst[1]) && ($recent[$key]['end'] ?? 0) <= $now && (int)$db->value('SELECT `began` FROM `v4_nation_laws` WHERE `id` = ?', [$l['id']], 0) < $now - 2 * 86400) {
            $worst = [$key, $so, $l['id']];
        }
    }
    $best = ['', 0];
    foreach (array_keys(MCC_NLAWS) as $key) {
        if (nation_law_no($key, $now, $recent) === null && ($so = $likes($key)) > 0 && ($so = $so * 10 + crc32("idea/{$n}/{$key}") % 25) > $best[1]) {
            $best = [$key, $so];
        }
    }
    if ($worst !== null && ($best[0] === '' || crc32("rid/{$n}") % 2 === 0)) {
        $best = [$worst[0], 0, $worst[2]];
    }
    if ($best[0] === '') {
        return $now + 6 * 3600;
    }
    $db->transaction(fn (): int => nation_law_put(isset($best[2]) ? 'end' : 'make', $best[0], $best[2] ?? 0, $city, $now));
    return $now + 1800;
}

/** One small thing: a law whose time is up, a promise that is due, the bill, a day of a law, a Don who asks for too much, or an idea. */
function nation_laws_step(int $now): int
{
    global $db;
    $all = array_map(nation_law_row(...), $db->all('SELECT * FROM `v4_nation_laws` WHERE `state` < 2 OR `owed` > 0 ORDER BY `id`'));
    $on = array_filter($all, fn (array $r): bool => $r['state'] === 1);
    /** Hold one row and do something with it, if it is still so. */
    $with = fn (int $id, callable $do) => $db->transaction(function () use ($id, $do): void {
        ($r = nation_law_get($id)) !== null && $do($r);
    });
    foreach ($on as $r) {
        if ($r['until'] <= $now) {
            $with($r['id'], fn (array $r) => $r['state'] === 1 && $r['until'] <= $now && nation_law_close($r, 4, nation_law_line('over', "over/{$r['id']}", $r['law']), $now));
            return $now + 30;
        }
    }
    foreach ($all as $r) {
        if ($r['owed'] > 0 && $r['owed'] <= $now) {
            $with($r['id'], fn (array $r) => $r['owed'] > 0 && nation_law_owed($r, $now));
            return $now + 30;
        }
    }
    nation_laws_keep($now);                                              // if it was lost it is put back here
    $bill = array_values(array_filter($all, fn (array $r): bool => $r['state'] === 0))[0] ?? null;
    if ($bill !== null && nation_bill_step($now)) {
        return $now + 30;
    }
    foreach ($on as $r) {
        if ($r['fed'] < intdiv($now - $r['began'], 86400)) {
            $with($r['id'], fn (array $r) => $r['state'] === 1 && nation_law_day($r, $now));
            return $now + 30;
        }
        if (nation_law_cap($r, $now)) {
            return $now + 30;
        }
    }
    $next = [$now + 1800];
    if ($bill === null) {
        $next[] = nation_law_think($now);
        $db->exec('DELETE FROM `v4_nation_votes` WHERE `bill` < ? LIMIT 200', [(int)$db->value('SELECT MAX(`id`) FROM `v4_nation_laws`', [], 0) - 40]);
        $db->exec('DELETE FROM `v4_nation_letters` WHERE `bill` < ? LIMIT 500', [(int)$db->value('SELECT MAX(`id`) FROM `v4_nation_laws`', [], 0) - 40]);
    } else {
        $next[] = $bill['due'];
        $next[] = $now + 300;
    }
    foreach ($on as $r) {
        $next[] = min($r['until'], $r['began'] + 86400 * (intdiv($now - $r['began'], 86400) + 1));
    }
    return min(array_filter($next, fn (int $t): bool => $t > $now));
}

/* ---- for the page ---- */

/** What a law does, as [[what, how much], ...]. */
function nation_law_facts(string $key): array
{
    $l = MCC_NLAWS[$key];
    $of = fn (string $crowd): string => $crowd === '' ? 'in every city' : ['docks' => 'where there are docks', 'shops' => 'where there are shops to speak of', 'night' => 'where there is a night to speak of', 'ring' => 'where there is a ring'][$crowd] ?? "for {$crowd}";
    $out = [];
    foreach (['trade', 'costs'] as $k) {
        isset($l[$k]) && $out[] = ['Trade ' . $of($l[$k][2]), sprintf('%+d', $l[$k][1])];
    }
    isset($l['ties']) && $out[] = ['How any two cities get on', sprintf('%+d', $l['ties'][1])];
    $l['anger'][0] !== 0 && $out[] = [$l['anger'][0] < 0 ? 'People are calmer, every day' : 'People are crosser, every day', sprintf('%+d', $l['anger'][0]) . ' of a thousand'];
    $l['anger'][1] !== 0 && $out[] = ['People are crosser on the day it ends', sprintf('%+d', $l['anger'][1]) . ' of a thousand'];
    isset($l['protest']) && $out[] = ['A protest is as large as', "{$l['protest']} for every hundred"];
    isset($l['street']) && $out[] = ['Old Man Harrow has of the street', "{$l['street']} of a hundred"];
    isset($l['buys']) && $out[] = ['Every city buys, each day', $l['buys'][0] . ', for $' . intdiv($l['buys'][1], 10) . ' of every hundred its fund can spare'];
    isset($l['purse']) && $out[] = ['The fullest fund sends, each day', '$' . intdiv($l['purse'], 10) . ' of every hundred it can spare'];
    isset($l['bonus']) && $out[] = ['For players who are in such a city', implode(', ', array_column(hall_effects([$l['bonus'][0] => $l['bonus'][1]]), 1))];
    return $out;
}

/** The cities the player whose page this is has the office of. */
function nation_law_mine(): array
{
    $me = (int)($GLOBALS['userid'] ?? 0);
    return array_keys(array_filter(hall_state(), fn (array $c): bool => $me > 0 && $c['don'] === $me && !resident_named($c['don_name'])));
}

/** The bill and the laws in force, as cards. Three queries. */
function nation_law_cards(bool $staff): array
{
    global $db;
    $rows = array_map(nation_law_row(...), $db->all('SELECT * FROM `v4_nation_laws` WHERE `state` < 2 ORDER BY `state`, `id`'));
    $mine = nation_law_mine();
    $out = [];
    foreach ($rows as $r) {
        $l = MCC_NLAWS[$r['law']] ?? null;
        if ($l !== null) {
            $out[] = $r['state'] === 0 ? nation_law_card_bill($r, $l, $staff, $mine) : nation_law_card_on($r, $l, $staff, $mine);
        }
    }
    return $out;
}

/** The bill on the table: who votes how, and why. Two queries. */
function nation_law_card_bill(array $r, array $l, bool $staff, array $mine): array
{
    global $db;
    $votes = nation_law_votes($r['id']);
    $w = $db->row('SELECT COALESCE(SUM(`side` > 0), 0) AS `yes`, COALESCE(SUM(`side` < 0), 0) AS `nay` FROM `v4_nation_letters` WHERE `bill` = ?', [$r['id']]);
    $end = $r['kind'] === 'end';
    $list = [];
    $n = [1 => 0, -1 => 0, 0 => 0];
    uasort($votes, fn (array $x, array $y): int => [$y['side'], abs($y['score'])] <=> [$x['side'], abs($x['score'])]);
    foreach ($votes as $city => $v) {
        $n[$v['side']]++;
        $said = $v['side'] === 0 ? ($v['player'] === 1 ? ($v['said'] > 0 ? 'Stays out of it.' : 'Has a vote, and has not used it. That is allowed.') : 'Has not said yet.') : ($v['side'] > 0 ? 'For. ' : 'Against. ') . ($v['player'] === 1 ? '' : nation_law_because($v, 2));
        $list[] = [$v['name'] . ', ' . city_name($city), trim($said) . ($staff && $v['said'] > 0 && $v['player'] === 0 ? sprintf(' (%+d)', $v['score']) . ($v['leaned'] === 1 ? ' Somebody of yours had a word.' : '') : '')];
    }
    $need = dons_need(count(array_filter($votes, fn (array $v): bool => $v['player'] === 0 || $v['side'] !== 0)));
    $by = $r['name'] . ' of ' . city_name($r['city']) . ($r['gov'] > 0 ? ', for the government,' : '');
    $says = [];
    foreach ($mine as $c) {
        if (isset($votes[$c])) {
            foreach ($r['who'] === $votes[$c]['who'] ? [] : MCC_NLAW_VOTES as $arg => $what) {
                $votes[$c]['side'] !== ['for' => 1, 'against' => -1, 'out' => 9][$arg] && $says[] = ['law_vote', ['a' => $c, 'id' => $r['id'], 'arg' => $arg], $what];
            }
        }
    }
    foreach ($mine ? [] : MCC_NLAW_SIDES as $arg => $what) {
        $says[] = ['law_letter', ['id' => $r['id'], 'arg' => $arg], $arg === 'for' ? 'Write a letter for it' : 'Write a letter against it'];
    }
    return ['id' => $r['id'], 'at' => 'laws', 'title' => ($end ? 'To be rid of ' : '') . ($end ? lcfirst($l['name']) : $l['name']), 'tag' => array_sum($n) - $n[0] < 2 ? 'Proposed' : 'Argued over', 'tone' => 'even', 'cities' => [$r['city']], 'when' => $r['due'],
        'line' => ($end ? "{$by} wants it taken down before its time. What it does now: " : "{$by} put it up. ") . $l['line'] . ($end ? '' : ' It would not hold in the city of a player who is Don, unless that player votes for it.'),
        'facts' => [['Votes for', $n[1]], ['Votes against', $n[-1]], ['Have not said', $n[0]], ['It takes', $need], ['Letters', (int)$w['yes'] + (int)$w['nay'] === 0 ? 'None yet' : (int)$w['yes'] . ' for, ' . (int)$w['nay'] . ' against'], ...nation_law_facts($r['law'])],
        'bar' => ['left' => "For {$n[1]}", 'right' => "Against {$n[-1]}", 'at' => $n[1] + $n[-1] > 0 ? (int)round(100 * $n[1] / ($n[1] + $n[-1])) : 50], 'list' => $list, 'says' => $says,
        'levers' => $staff ? [['law_lean', ['id' => $r['id'], 'arg' => 'for'], 'Lean on it: for'], ['law_lean', ['id' => $r['id'], 'arg' => 'against'], 'Lean on it: against'], ['law_strike', ['id' => $r['id']], 'Have it taken back']] : []];
}

/** A law in force. No query. */
function nation_law_card_on(array $r, array $l, bool $staff, array $mine): array
{
    $yes = nation_law_takes($r);
    $not = array_values(array_filter(array_keys(hall_state()), fn (int $c): bool => !nation_law_holds($yes, $c)));
    $says = [];
    foreach ($mine as $c) {
        $in = nation_law_holds($yes, $c);
        nation_out($c) || $says[] = ['law_take', ['a' => $c, 'id' => $r['id'], 'arg' => $in ? 'no' : 'yes'], $in ? 'Take it down in ' . city_name($c) : 'Have it in ' . city_name($c) . ' as well'];
        $says[] = ['law_off', ['a' => $c, 'id' => $r['id']], 'Ask the Dons to be rid of it'];
    }
    $why = array_values(array_filter([isset($l['trade']) ? [$l['trade'][0], $l['trade'][1]] : null, isset($l['costs']) ? [$l['costs'][0], $l['costs'][1]] : null, isset($l['ties']) ? [$l['ties'][0], $l['ties'][1]] : null]));
    return ['id' => $r['id'], 'at' => 'laws', 'title' => $l['name'], 'tag' => 'In force', 'tone' => 'good', 'cities' => [$r['city']], 'when' => $r['until'], 'why' => $why,
        'line' => $l['line'] . ($not ? ' It does not hold in ' . implode(', ', array_map(city_name(...), $not)) . ': a player who is Don decides that for their own city, and a city that has left has no part in it.' : ''),
        'facts' => array_values(array_filter([['Put up by', $r['name'] . ', ' . city_name($r['city'])], ['It was', "{$r['yes']} for, {$r['nay']} against"], $r['spent'] > 0 ? ['Paid out of the funds so far', '$' . number_format($r['spent'])] : null, ...nation_law_facts($r['law'])])),
        'says' => $says, 'levers' => $staff ? [['law_strike', ['id' => $r['id']], 'Strike it down'], ['law_longer', ['id' => $r['id'], 'arg' => '4'], 'Four days longer']] : []];
}

/** What is over, the latest first. One query. */
function nation_law_past(bool $staff): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_nation_laws` WHERE `state` >= 2 ORDER BY `ended` DESC, `id` DESC LIMIT 12') as $r) {
        $r = nation_law_row($r);
        if (isset(MCC_NLAWS[$r['law']])) {
            $end = $r['kind'] === 'end';
            $out[] = ['id' => $r['id'], 'at' => 'laws', 'title' => $end ? 'To be rid of ' . lcfirst(MCC_NLAWS[$r['law']]['name']) : MCC_NLAWS[$r['law']]['name'], 'tag' => $end && $r['state'] === 4 ? 'Carried' : MCC_NLAW_ENDS[$r['state']], 'tone' => $r['state'] === 4 ? 'good' : ($r['state'] === 3 ? 'even' : 'bad'),
                'line' => $r['line'], 'cities' => [$r['city']], 'when' => $r['ended'], 'facts' => array_values(array_filter([['Put up by', $r['name'] . ', ' . city_name($r['city'])], $r['need'] > 0 ? ['It was', "{$r['yes']} for, {$r['nay']} against"] : null, $r['spent'] > 0 ? ['Paid out of the funds', '$' . number_format($r['spent'])] : null,
                    $staff && $r['leaned'] !== '' ? ['You leaned on it', MCC_NLAW_SIDES[$r['leaned']] ?? $r['leaned']] : null]))];
        }
    }
    return $out;
}

nation_part('laws', ['step' => nation_laws_step(...), 'cards' => nation_law_cards(...), 'past' => nation_law_past(...), 'trade' => nation_law_trade(...), 'live' => nation_law_live(...)]);

/* ---- the levers ---- */

/** The resident who would put it up when somebody wants it put up: the head of the government if they can bear it, or whoever likes it best. The city of their seat, or 0. */
function nation_law_friend(string $key): int
{
    $head = (int)(string_government()['row']['head'] ?? 0);
    $best = [0, -99];
    foreach (dons_seats() as $city => $s) {
        if ($s['resident']) {
            $n = (int)array_sum(array_column(nation_law_mind($key, $city, $s), 1)) + ($s['who'] === $head ? 3 : 0);
            $n > $best[1] && $best = [$city, $n];
        }
    }
    return $best[0];
}

nation_lever('law_bill', ['at' => 'laws', 'name' => 'Put up a bill', 'line' => 'A resident who is Don puts it on the table, as their own idea. The Dons argue for a day or more, and may well say no: then nobody can bring it again for two weeks.',
    'takes' => ['arg' => array_map(fn (array $l): string => $l['name'], MCC_NLAWS)],
    'bar' => fn (array $a, bool $lock): ?string => nation_law_shut(time()) ?? nation_law_no($a['arg'], time()) ?? (nation_law_friend($a['arg']) === 0 ? 'No resident has a seat at the table.' : null),
    'do' => function (array $a, int $staff, int $now): string {
        $city = nation_law_friend($a['arg']);
        nation_law_put('make', $a['arg'], 0, $city, $now);
        $b = nation_bill();
        nation_wake('laws', $now);
        return "{$b['name']} of " . city_name($city) . ' has put up ' . lcfirst(MCC_NLAWS[$a['arg']]['name']) . ', and thinks it was their idea. The hands are counted on ' . date('l, H:i', $b['due']) . '.';
    }]);

/** The bill a lever is about, or why not. */
function nation_law_bar_bill(array $a, bool $lock): array|string
{
    $b = nation_bill($lock);
    return $b === null || ($a['id'] > 0 && $b['id'] !== $a['id']) ? 'That is not on the table any more.' : $b;
}

/** The three resident Dons a word would do the most with: those on the other side who are least sure, then those who have not said yet. */
function nation_law_ears(array $b, int $side): array
{
    $may = array_filter(nation_law_votes($b['id']), fn (array $v): bool => $v['player'] === 0 && $v['city'] !== $b['city'] && $v['leaned'] === 0 && ($v['said'] === 0 || ($v['side'] !== $side && $v['turned'] === 0)));
    uasort($may, fn (array $x, array $y): int => [$x['said'] === 0 ? 1 : 0, abs($x['score']), $x['city']] <=> [$y['said'] === 0 ? 1 : 0, abs($y['score']), $y['city']]);
    return array_slice($may, 0, 3, true);
}

nation_lever('law_lean', ['at' => 'laws', 'name' => 'Lean on the vote', 'line' => 'Three Dons who are in two minds find one more reason, worth three points. Once for each bill. It may come out two days after the count: then one of them is a laughing stock, and two cities think less of each other.',
    'takes' => ['id' => 'hidden', 'arg' => MCC_NLAW_SIDES], 'heavy' => true,
    'bar' => function (array $a, bool $lock): ?string {
        $b = nation_law_bar_bill($a, $lock);
        return is_string($b) ? $b : ($b['leaned'] !== '' ? 'You have leaned on this one already. Any more and it would fall over.' : (nation_law_ears($b, $a['arg'] === 'for' ? 1 : -1) ? null : 'There is nobody left to have a word with.'));
    },
    'plan' => function (array $a): array {
        $b = nation_law_bar_bill($a, false);
        return is_string($b) ? [] : ['Somebody has a word with ' . implode(', ', array_map(fn (array $v): string => $v['name'] . ' of ' . city_name($v['city']), nation_law_ears($b, $a['arg'] === 'for' ? 1 : -1))) . '.', 'Whoever has said which way they lean may change it, once. No player is asked, and nobody is told.'];
    },
    'do' => function (array $a, int $staff, int $now): string {
        global $db;
        $b = nation_law_bar_bill($a, true);
        $side = $a['arg'] === 'for' ? 1 : -1;
        $told = [];
        foreach (nation_law_ears($b, $side) as $city => $v) {
            $v['leaned'] = 1;
            $words = nation_line('law_lunch', "lunch/{$b['id']}/{$city}");
            if ($v['said'] === 0) {
                $v['why'][] = [$words, MCC_NLAW_LEAN * $side];
                nation_law_vote_keep($v);
                $told[] = "{$v['name']} has not said yet, and will remember it";
            } elseif (nation_law_nudge($b, $v, $words, MCC_NLAW_LEAN * $side, $now)) {
                nation_log('law_turn', nation_law_line($side > 0 ? 'turn_for' : 'turn_against', "turns/{$b['id']}/{$city}", $b['law'], ['don' => $v['name'], 'city' => city_name($city), 'why' => $words . '.']), $city, $b['city']);
                $told[] = "{$v['name']} has changed sides";
            } else {
                $told[] = "{$v['name']} listened, and it was not enough";
            }
        }
        $db->exec('UPDATE `v4_nation_laws` SET `leaned` = ? WHERE `id` = ?', [$a['arg'], $b['id']]);
        return implode('. ', $told) . '.';
    }]);

nation_lever('law_strike', ['at' => 'laws', 'name' => 'Strike it down', 'line' => 'A law is no longer law from this moment, or a bill is taken back. What players had by a law they keep until its time would have been up. Whatever it kept down comes up at once, and nobody can bring it again for two weeks.',
    'takes' => ['id' => 'hidden'], 'heavy' => true,
    'plan' => function (array $a): array {
        $r = nation_law_seen($a['id']);
        $name = MCC_NLAWS[$r['law']]['name'];
        return [$r['state'] === 1 ? "It is " . lcfirst($name) . ", and it would have held until " . date('l j F', $r['until']) . '.' : 'It is the bill ' . ($r['kind'] === 'end' ? 'to be rid of ' . lcfirst($name) : 'for ' . lcfirst($name)) . ", which {$r['name']} put up."];
    },
    'bar' => function (array $a, bool $lock): ?string {
        $r = $lock ? nation_law_get($a['id']) : nation_law_seen($a['id']);
        return $r === null || $r['state'] > 1 ? 'That is over already.' : ($r['player'] === 1 ? ($r['state'] === 0 ? 'A player put that up. It stays until the hands are counted, and you may lean on the vote.' : 'A player put that up. It stays until its time is up, or until the Dons vote it away.') : null);
    },
    'do' => function (array $a, int $staff, int $now): string {
        $r = nation_law_get($a['id']);
        if ($r['state'] === 0) {
            nation_law_drop($r, 'back', $now);
            return 'It is off the table. ' . $r['name'] . ' says it was only a draft.';
        }
        nation_law_close($r, 6, nation_law_line('struck', "struck/{$r['id']}", $r['law']), $now);
        return MCC_NLAWS[$r['law']]['name'] . ' is no longer law. A clerk has taken the blame.';
    }]);

nation_lever('law_longer', ['at' => 'laws', 'name' => 'Make it hold for longer', 'line' => 'A few days more than it said. Once for each law. What it does goes on for as long, the bad with the good.', 'takes' => ['id' => 'hidden', 'arg' => MCC_NLAW_LONGER],
    'bar' => function (array $a, bool $lock): ?string {
        $r = $lock ? nation_law_get($a['id']) : nation_law_seen($a['id']);
        return $r === null || $r['state'] !== 1 || $r['until'] <= time() ? 'That is not law any more.' : ($r['longer'] > 0 ? 'It has been given longer once. Even paper wears out.' : null);
    },
    'do' => function (array $a, int $staff, int $now): string {
        global $db;
        $r = nation_law_get($a['id']);
        $until = $r['until'] + 86400 * (int)$a['arg'];
        $db->exec('UPDATE `v4_nation_laws` SET `until` = ?, `longer` = ? WHERE `id` = ?', [$until, (int)$a['arg'], $r['id']]);
        nation_log('law_longer', nation_law_line('longer', "longer/{$r['id']}", $r['law'], ['until' => date('l j F', $until)]), $r['city'], 0, 2);
        nation_laws_keep($now);
        return MCC_NLAWS[$r['law']]['name'] . ' holds until ' . date('l j F, H:i', $until) . '.';
    }]);

/* ---- what a player may say ---- */

/** Whether this player has put one up this week. */
function nation_law_had(int $userid): ?string
{
    global $db;
    return $db->value('SELECT 1 FROM `v4_nation_laws` WHERE `who` = ? AND `player` = 1 AND `week` = ? LIMIT 1', [$userid, turf_week()]) !== null ? 'You have put one up this week. The others would like a turn.' : null;
}

nation_say('law_vote', ['at' => 'laws', 'name' => 'Vote on the bill', 'line' => 'You have a seat, so you have a vote. Say nothing and you are not counted, neither way. A law holds in your city only if you vote for it, or take it over later. You can change your mind until the count.',
    'takes' => ['a' => 'city', 'id' => 'hidden', 'arg' => MCC_NLAW_VOTES], 'who' => 'don',
    'bar' => function (array $a, int $userid): ?string {
        global $db;
        $b = nation_bill();
        return match (true) {
            $b === null || $b['id'] !== $a['id'] || $b['due'] <= time() => 'The hands have been counted, or are being counted now.',
            $b['who'] === $userid => 'It is your own bill. They have you down as being for it.',
            (int)$db->value('SELECT `who` FROM `v4_nation_votes` WHERE `bill` = ? AND `city` = ?', [$a['id'], $a['a']], 0) !== $userid => 'Your chair is still being dusted. Try again in a few minutes.',
            default => null,
        };
    },
    'do' => function (array $a, int $userid, int $now): string {
        global $db;
        $side = ['for' => 1, 'against' => -1, 'out' => 0][$a['arg']];
        (nation_bill(true)['id'] ?? 0) === $a['id'] || string_no('The hands have been counted.');
        $db->exec('UPDATE `v4_nation_votes` SET `side` = ?, `said` = ? WHERE `bill` = ? AND `city` = ? AND `who` = ?', [$side, $now, $a['id'], $a['a'], $userid]);
        $end = nation_bill()['kind'] === 'end';
        return match ($side) {
            1 => $end ? 'You are down as being for it. If enough of the others are, that is the end of the law.' : 'You are down as being for it. If it passes, it holds in ' . city_name($a['a']) . ' as well.',
            -1 => $end ? 'You are down as being against it: the law should stay.' : 'You are down as being against it. If it passes all the same, it does not hold in ' . city_name($a['a']) . '.',
            default => 'You are staying out of it. Nobody counts you, and nothing changes in ' . city_name($a['a']) . '.',
        };
    }]);

nation_say('law_take', ['at' => 'laws', 'name' => 'Have it in your city', 'line' => 'A law holds in your city only if you say so. You can take it down again whenever you like. It never costs your city or its fund anything.', 'takes' => ['a' => 'city', 'id' => 'hidden', 'arg' => ['yes' => 'Have it', 'no' => 'Take it down']], 'who' => 'don',
    'bar' => function (array $a, int $userid): ?string {
        $r = nation_law_seen($a['id']);
        return $r === null || $r['state'] !== 1 || $r['until'] <= time() ? 'That is not law any more.' : (nation_out($a['a']) ? 'Your city has left the union, and its laws with it.' : null);
    },
    'do' => function (array $a, int $userid, int $now): string {
        global $db;
        $r = nation_law_get($a['id']);
        $r !== null && $r['state'] === 1 || string_no('That is not law any more.');
        $takes = nation_law_takes($r);
        unset($takes[$a['a']]);
        $a['arg'] === 'yes' && $takes[$a['a']] = $userid;
        $db->exec('UPDATE `v4_nation_laws` SET `takes` = ? WHERE `id` = ?', [(string)json_encode((object)$takes), $r['id']]);
        nation_laws_keep($now);
        return MCC_NLAWS[$r['law']]['name'] . ($a['arg'] === 'yes' ? ' holds in ' : ' does not hold in ') . city_name($a['a']) . ' from now on.';
    }]);

nation_say('law_bill', ['at' => 'laws', 'name' => 'Put up a bill', 'line' => 'Once a week a Don may put something on the table. The others argue about it for a day or more, and then the hands are counted. You are down as being for it.', 'takes' => ['a' => 'city', 'arg' => array_map(fn (array $l): string => $l['name'], MCC_NLAWS)], 'who' => 'don',
    'bar' => fn (array $a, int $userid): ?string => nation_law_had($userid) ?? nation_law_shut(time()) ?? nation_law_no($a['arg'], time()),
    'do' => function (array $a, int $userid, int $now): string {
        nation_law_put('make', $a['arg'], 0, $a['a'], $now);
        nation_wake('laws', $now);
        return MCC_NLAWS[$a['arg']]['name'] . ' is on the table. The hands are counted on ' . date('l, H:i', nation_bill()['due']) . '.';
    }]);

nation_say('law_off', ['at' => 'laws', 'name' => 'Ask to be rid of a law', 'line' => 'The Dons argue about whether to take it down before its time. It counts as the bill you may put up once a week.', 'takes' => ['a' => 'city', 'id' => 'hidden'], 'who' => 'don',
    'bar' => function (array $a, int $userid): ?string {
        $r = nation_law_seen($a['id']);
        return nation_law_had($userid) ?? nation_law_shut(time()) ?? ($r === null || $r['state'] !== 1 ? 'That is not law any more.' : ((nation_law_recent(time())[$r['law']]['end'] ?? 0) > time() ? 'The Dons have been asked that lately, and said what they said.' : null));
    },
    'do' => function (array $a, int $userid, int $now): string {
        $r = nation_law_get($a['id']);
        nation_law_put('end', $r['law'], $r['id'], $a['a'], $now);
        nation_wake('laws', $now);
        return 'The Dons will argue about it. The hands are counted on ' . date('l, H:i', nation_bill()['due']) . '.';
    }]);

nation_say('law_letter', ['at' => 'laws', 'name' => 'Write a letter about the bill', 'line' => 'Anybody may write once about each bill. All the letters together can sway one Don who is in two minds, and no more than that.', 'takes' => ['id' => 'hidden', 'arg' => MCC_NLAW_SIDES],
    'bar' => function (array $a, int $userid): ?string {
        global $db;
        $b = nation_bill();
        $u = $db->row('SELECT `username`, `level`, `signedup` FROM `users` WHERE `userid` = ?', [$userid]);
        return match (true) {
            $b === null || $b['id'] !== $a['id'] || $b['due'] <= time() => 'The hands have been counted. The letter would arrive tomorrow.',
            $u === null || resident_named($u['username']) => 'Nobody can read the signature.',
            hall_vote_bar($u) !== null => 'Nobody here knows you yet. A letter counts from level ' . MCC_HALL_VOTE_LEVEL . ', a day after you came.',
            in_array($userid, array_column(dons_seats(), 'who'), true) => 'You have a vote. The others have only paper.',
            $db->value('SELECT 1 FROM `v4_nation_letters` WHERE `bill` = ? AND `userid` = ?', [$a['id'], $userid]) !== null => 'They have your letter already. It is on the pile.',
            default => null,
        };
    },
    'do' => function (array $a, int $userid, int $now): string {
        global $db;
        (nation_bill(true)['id'] ?? 0) === $a['id'] || string_no('The hands have been counted. The letter would arrive tomorrow.');
        $db->exec('INSERT IGNORE INTO `v4_nation_letters` (`bill`, `userid`, `side`, `at`) VALUES (?, ?, ?, ?)', [$a['id'], $userid, $a['arg'] === 'for' ? 1 : -1, $now]) === 1 || string_no('They have your letter already. It is on the pile.');
        return 'Your letter is on the pile. They are read out before the hands are counted, and now and then somebody listens.';
    }]);
