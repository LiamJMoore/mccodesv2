<?php
declare(strict_types=1);

/**
 * LMCodes: what Old Man Harrow tells the Dons (Harrow.php), and what they say to it. The words are in engine/harrow/orders.php.
 *
 * AN ORDER is one row in v4_harrow_orders. The Don has it at once and answers within the hour if they are up, or when they are: out of bed, out of a cell, off the ward. After a day, or when the
 * office has changed hands, there is no answer and nobody is blamed. `slot` is held for as long as an order waits, one for a city, so two clicks make one.
 *
 * WHETHER THEY DO IT is a sum of reasons that can be read (harrow_order_score()), as at the gates (string_gate_score()): nought or more and it is done. Loyalty and temper count most, then what is asked.
 * The part that is a mood follows from the order's own number: the same order always gets the same answer.
 *
 * WHAT IS DONE goes through the functions behind the Don's own desk, as themselves (resident_as()): hall_set_tax(), hall_decree(), hall_build(), string_pull('crack'), string_gate_told(). The city hears
 * what was done, and at most that somebody had a word.
 *
 * PLAYERS PAY FOR NONE OF IT.
 *   tax       comes off what crime pays players. After a raise that he asked for they go on paying what the Don had set by themselves (v4_harrow_tax, hall_state()['own']): residents pay the rest.
 *             Less is less for everybody, and nothing he asks for ever raises what players pay.
 *   policy    every policy in MCC_HALL_POLICIES costs players something, and there is no pair of them where going from one to the other takes nothing away: looked at line by line, 'does' against 'does'.
 *             So all of them may be asked for, and players go by the one the Don chose (v4_harrow_policy, hall_state()['own_policy']) until Monday. What changes is what residents make of it: how the Hall
 *             gives out work, whether the police go round, the gates, and the votes. Not while a player has a side in a robbery there, whose odds it would move.
 *   build     is paid out of the city fund, which is for exactly that. No work in MCC_HALL_WORKS takes anything from anybody. The feast is left out: it writes to everybody in town at once.
 *   police    is string_pull('crack'), which passes over a gang with a player in it, and asks again under the lock.
 *   gates     are for residents. A player walks through any of them.
 *
 * A DON WHO IS A PLAYER is not ordered. They get a letter without a name, for the four things that cost nobody anything, and may light the stove with it. Whatever they do, they gain and lose nothing by it.
 * Nor is one of the city's characters, or a caretaker.
 *
 * Locks, in this order: the order, the office, what the string or the vault locks, v4_harrow_payers, v4_harrow. Everything is done while the residents stand still (string_alone(), or their own step).
 */
const MCC_HARROW_ORDERS = [                // kind => [name, what it is, [what may be asked => in words]]
    'tax_up' => ['Ask for more', 'The Don puts up what residents of the city pay. Players go on paying what the Don had set before. The difference is yours, as long as you ask for anything at all.', ['1' => 'One point', '2' => 'Two points', '3' => 'Three points']],
    'tax_down' => ['Ask for less', 'The Don brings the cut down, for everybody. People notice.', ['1' => 'One point', '2' => 'Two points', '3' => 'Three points']],
    'police' => ['Send the police round', 'A day and a half of policemen in the doorways. The gangs of residents that take envelopes there pay for it.', []],
    'shut' => ['Shut the gates', 'Nobody more from the city under water. Only while there is one.', []],
    'open' => ['Open the gates', 'Everybody from the city under water, twice as many as there are beds. Only while there is one.', []],
    'policy' => ['Change the policy', 'The Don goes back on the poster, for residents. Players keep the policy they were promised. Once a week, and people remember.', ['blind' => 'Blind Eye', 'curfew' => 'Curfew', 'wage' => 'Fair Wage', 'fights' => 'Prize Fights', 'amnesty' => 'Amnesty', 'port' => 'Free Port', 'school' => 'Night School', 'season' => 'Open Season']],
    'build' => ['Order a public work', 'From the city fund. Everybody in the city has the good of it.', ['lamps' => 'Street lamps', 'legal' => 'Legal aid', 'cranes' => 'New dock cranes', 'gloves' => 'Boxing hall', 'library' => 'Reading room']],
    'project' => ['Order a city project', 'Millions, from the city fund. What it is good for is on the page of the Hall.', ['estate' => 'Housing estate', 'ward' => 'City hospital', 'police' => 'Police headquarters', 'academy' => 'Academy', 'stadium' => 'Stadium', 'exchange' => 'Trade hall', 'wall' => 'City wall', 'militia' => 'Militia', 'carnival' => 'Carnival', 'bread' => 'Bread for a fortnight', 'grant' => 'Company grants', 'share' => 'A share for everybody']],
];
const MCC_HARROW_LETTERS = ['tax_down', 'open', 'shut', 'build', 'project'];          // what a player who is Don may be asked for: none of it takes anything from another player
const MCC_HARROW_ORDER_DUE = [600, 1800];  // seconds until an answer: so many, and up to so many more
const MCC_HARROW_ORDER_AGAIN = 900;        // when somebody who was not up is tried again
const MCC_HARROW_ORDER_LATE = 26 * 3600;   // after this it has lapsed. Everybody is up at some time in a day
const MCC_HARROW_ORDER_REST = 3 * 3600;    // between two orders to one city
const MCC_HARROW_ORDER_GATE = 10;          // hours a gate stays as he had it, unless it is full before
const MCC_HARROW_ORDER_AFTER = 3 * 86400;  // how long after a no something can still be done about it
const MCC_HARROW_LETTER = [3 * 86400, 48 * 3600, 6 * 3600];                 // seconds between two letters to one player, until one is closed, and between two looks at whether they did it
const MCC_HARROW_ASKS = ['tax_up' => ['It is they who will be shouted at for it', -10], 'tax_down' => ['It will make them popular', 8], 'police' => ['The police have to be asked, and so do their wives', -14], 'shut' => ['Shutting a gate is easily done and hard to live with', -4],
    'open' => ['Somebody has to stand there and say welcome', -4], 'policy' => ['It means going back on the poster', -12], 'build' => ['Nobody minds signing for a public work', 10], 'project' => ['It is a great deal of money, and their name will be on it', 4]];
/** What it does between the two of them, and to the heat: [favour, heat]. A raise counts for each point. */
const MCC_HARROW_ORDER_DONE = ['tax_up' => [-3, 5], 'tax_down' => [3, -8], 'police' => [-5, 15], 'shut' => [-3, 5], 'open' => [-2, -5], 'policy' => [-6, 8], 'build' => [3, -5], 'project' => [4, -8]];
const MCC_HARROW_HEAT_ASK = 300;           // from here on people notice that others say no
const MCC_HARROW_ORDER_NO = [-2, 10];      // and a no, of which everybody hears by the evening
const MCC_HARROW_AFTER = [                 // what may be done about a no => [name, what it is, favour, heat]
    'forget' => ['Forget about it', 'They will wonder why, for weeks. They like you a little better for it.', 6, -5],
    'scandal' => ['A scandal', 'Something comes out, and they are out of the office until Monday. The other Dons read the papers too.', -40, 40],
    'police' => ['Send the police round', 'If the Don will not ask them, somebody else can.', -20, 30],
    'sweeten' => ['Something for their trouble', 'A sum from the vault to what they have put by. It works, and it is remembered.', 0, 0],      // harrow_spend() sees to both
];
const MCC_HARROW_ORDER_STATES = ['sent' => 'Waiting for an answer', 'obeyed' => 'Done', 'refused' => 'Refused', 'lapsed' => 'Came to nothing', 'letter' => 'A letter is out', 'ignored' => 'The letter went unanswered', 'thanked' => 'Done, by themselves'];

/** Why neither the policy nor the police nor whoever has the office changes in a city just now. */
const MCC_HARROW_SIDES = 'A player has a side in a robbery there, and the odds are not to change under them. Wait until it is over.';

function harrow_order_words(): array
{
    static $words = null;
    return $words ??= require dirname(__DIR__) . '/harrow/orders.php';
}

/** One of several lines, always the same one for the same $seed, with {names} put in. */
function harrow_order_line(array $lines, string $seed, array $with = []): string
{
    return strtr($lines[crc32($seed) % count($lines)], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with)));
}

/* ---- what can be asked ---- */

/**
 * Everything the bar, the score and the page want to know, for one city or for all of them: ['still' => why nothing can be set going, 'flood' => its string or null, 'gates', 'dons' => [userid => row], 'open' => [city => what for],
 * 'last' => [city => when], 'letters' => [userid => when], 'sides' => [city => 1], 'crack' => [city => why not], for all of them]. Eight short queries at most, by index or in small tables.
 */
function harrow_order_facts(?int $city = null, bool $lock = false): array
{
    global $db;
    $s = resident_settings();
    $now = time();
    $halls = $city === null ? hall_state() : array_intersect_key(hall_state(), [$city => 1]);
    $dons = array_values(array_filter(array_column($halls, 'don')));
    $flood = null;
    foreach (strings_on() as $x) {
        $flood = $x['kind'] === 'flood' && $x['phase'] !== 'home' && string_flood_water($x, $now) !== 'gone' ? $x : $flood;
    }
    $who = $dons ? $db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`user_level`, `r`.`temper`, `r`.`trade`, `r`.`starts`, COALESCE(`r`.`state`, 0) AS `here`, COALESCE(`s`.`clout`, 0) AS `clout`, `h`.`loyal` FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid`
        LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `u`.`userid` LEFT JOIN `v4_harrow_payers` AS `h` ON `h`.`kind` = \'man\' AND `h`.`id` = `u`.`userid` WHERE `u`.`userid` IN (' . implode(', ', $dons) . ')') : [];
    $one = $city === null ? '' : ' AND `city` = ' . $city;
    $f = ['still' => !$s['ready'] || $s['paused'] ? 'The residents are standing still. Set them going first, or nobody will read it.' : null, 'flood' => $flood, 'gates' => $flood === null ? [] : string_gates($flood['id']), 'dons' => array_column($who, null, 'userid'),
        'open' => array_column($db->all('SELECT `city`, `state` FROM `v4_harrow_orders` WHERE ' . ($city === null ? '`slot` IS NOT NULL' : "`slot` = 'city:{$city}'") . ($lock ? ' FOR UPDATE' : '')), 'state', 'city'),
        'last' => array_map(intval(...), array_column($db->all("SELECT `city`, MAX(`at`) AS `at` FROM `v4_harrow_orders` WHERE `at` > ?{$one} GROUP BY `city`", [$now - MCC_HARROW_ORDER_REST]), 'at', 'city')),
        'letters' => $dons ? array_map(intval(...), array_column($db->all('SELECT `don`, MAX(`at`) AS `at` FROM `v4_harrow_orders` WHERE `don` IN (' . implode(', ', $dons) . ') AND `at` > ? AND `player` = 1 GROUP BY `don`', [$now - MCC_HARROW_LETTER[0]]), 'at', 'don')) : [],
        'sides' => harrow_sides(), 'crack' => []];
    if ($city === null) {                                // for one city string_bar() is asked, which has the last word
        $rest = array_map(intval(...), array_column($db->all("SELECT `city`, MAX(`ended`) AS `at` FROM `v4_strings` WHERE `kind` = 'crack' GROUP BY `city`"), 'at', 'city'));
        $calls = array_flip(array_map(intval(...), array_column($db->all('SELECT DISTINCT `c`.`city` FROM `v4_big_covers` AS `c` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `c`.`gang` WHERE NOT EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`gang` = `c`.`gang` AND `u`.`user_level` <> 0)'), 'city')));
        foreach (array_keys($halls) as $c) {
            $f['crack'][$c] = match (true) {
                big_shut() => 'Big money is shut at the switchboard.', big_cracked($c) => 'They are there already.', ($rest[$c] ?? 0) + MCC_STRINGS['crack'][3] * 86400 > $now => 'They have only just got over the last time.',
                !isset($calls[$c]) => 'No gang of residents alone takes envelopes there, so there is nobody to call on.', default => null,
            };
        }
    }
    return $f;
}

/** The cities where a player has a side in a robbery that is to come: city => anything. */
function harrow_sides(): array
{
    global $db;
    return array_flip(array_map(intval(...), array_column($db->all("SELECT DISTINCT `j`.`city` FROM `v4_big_jobs` AS `j` INNER JOIN `v4_big_sides` AS `s` ON `s`.`job` = `j`.`id` WHERE `j`.`state` = 'plan'"), 'city')));
}

/** Why this cannot be asked of whoever has the office there, or null. From the facts: no query. */
function harrow_order_no(string $kind, int $city, string $arg, array $f): ?string
{
    $c = hall_state()[$city] ?? null;
    if (!isset(MCC_HARROW_ORDERS[$kind]) || $c === null) {
        return $c === null ? 'There is no such city.' : 'There is no such order.';
    }
    $args = MCC_HARROW_ORDERS[$kind][2];
    if ($args ? !isset($args[$arg]) : $arg !== '') {
        return 'Say what exactly.';
    }
    if ($f['still'] !== null) {
        return $f['still'];
    }
    if ($c['don'] === 0) {
        return $c['soul'] !== '' ? "{$c['runs']} has the office, belongs to the city, and does not open letters." : 'A caretaker minds the office. He takes his orders from the boiler.';
    }
    $d = $f['dons'][$c['don']] ?? null;
    $player = (int)($d['user_level'] ?? 0) !== 0;
    if (!$player && (int)($d['here'] ?? 0) !== 1) {
        return 'Nobody of yours has the office there.';
    }
    if (isset($f['open'][$city])) {
        return $player ? 'A letter is out already.' : 'You are waiting for an answer from there already.';
    }
    if ($player && isset($f['letters'][$c['don']])) {
        return 'The Don is a player, and has had a letter lately. One in three days is a courtesy, two is a campaign.';
    }
    if ($player && !in_array($kind, MCC_HARROW_LETTERS, true)) {
        return 'The Don is a player, and players are never ordered. ' . ($kind === 'police' ? 'A player has no say over the police.' : 'If they did this, other players would pay for it.');
    }
    if (($f['last'][$city] ?? 0) > time() - MCC_HARROW_ORDER_REST) {
        return 'They have only just heard from you. Not before ' . date('H:i', $f['last'][$city] + MCC_HARROW_ORDER_REST) . '.';
    }
    $t = $c['term'];
    if ($kind === 'tax_up' || $kind === 'tax_down') {
        $to = $c['tax'] + ($kind === 'tax_up' ? 1 : -1) * (int)$arg;
        return match (true) {
            $to > MCC_HALL_TAX_MAX => "It stands at {$c['tax']}%, and no city may ask for more than " . MCC_HALL_TAX_MAX . '%.',
            $to < 0 => $c['tax'] === 0 ? 'They ask for nothing as it is.' : "It stands at {$c['tax']}%. That would be paying people to live there.",
            $player => null,
            (int)$t['tax_at'] === 0 && resident_cut($c['don'], (string)$t['party'], (string)$d['temper']) !== $c['tax'] => 'They have not made up their own mind about the cut yet. Give them a day in the chair.',
            (int)$t['tax_at'] > time() - MCC_HALL_TAX_WAIT => 'The cut there was changed less than a day ago. It can be again on ' . date('l, H:i', (int)$t['tax_at'] + MCC_HALL_TAX_WAIT) . '.',
            default => null,
        };
    }
    if ($kind === 'shut' || $kind === 'open') {
        $g = $f['gates'][$city] ?? null;
        return match (true) {
            $f['flood'] === null => 'No city is under water, so nobody is at any gate.', $g === null => 'That is the city under water. Its gates are under it too.',
            $kind === 'open' && $g['answer'] === 'open' => 'They are open already.', $kind === 'shut' && in_array($g['answer'], ['shut', 'guard'], true) => 'They are shut already.', default => null,
        };
    }
    if ($kind === 'policy') {
        return match (true) {
            $t['policy'] !== $t['promise'] => 'They have gone back on the poster once this week, and once is all a week allows.', $t['policy'] === $arg => 'That is the policy now.',
            isset($f['sides'][$city]) => MCC_HARROW_SIDES, default => null,
        };
    }
    if ($kind === 'build') {
        return match (true) {
            in_array($arg, $c['works'], true) => 'The city has that already.', count($c['works']) >= MCC_HALL_WORKS_AT_ONCE => 'Three works at a time is all the city can staff.',
            $c['fund'] < MCC_HALL_WORKS[$arg]['cost'] => 'The fund does not hold ' . money_formatter(MCC_HALL_WORKS[$arg]['cost']) . '.', default => null,
        };
    }
    if ($kind === 'project') {
        return $c['fund'] < MCC_CITY_PROJECTS[$arg]['cost'] ? 'The fund does not hold ' . money_formatter(MCC_CITY_PROJECTS[$arg]['cost']) . '.' : city_project_bar($city, $arg);
    }
    return isset($f['sides'][$city]) ? MCC_HARROW_SIDES : ($f['crack'][$city] ?? null);
}

/** Why it cannot be ordered now, or null. The same for the form and again under the lock ($lock), and once more when they come to answer. */
function harrow_order_bar(string $kind, int $city, string $arg, bool $lock = false): ?string
{
    return harrow_order_no($kind, $city, $arg, harrow_order_facts($city, $lock)) ?? ($kind === 'police' ? string_bar('crack', ['city' => $city], $lock) : null);
}

/** Order it. $staff: who did. ['ok' => true, 'id', 'state' => sent or letter, 'said' => plain text] or ['ok' => false, 'why']. */
function harrow_order(string $kind, int $city, string $arg, int $staff): array
{
    global $db;
    return string_alone(function () use ($db, $kind, $city, $arg, $staff): array {
        hall_state(true);
        strings_on(true);
        try {
            return $db->transaction(function () use ($db, $kind, $city, $arg, $staff): array {
                $db->value('SELECT 1 FROM `v4_harrow_orders` WHERE `slot` = ? FOR UPDATE', ["city:{$city}"]);
                $don = (int)$db->value('SELECT `userid` FROM `v4_hall_terms` WHERE `city` = ? AND `week` = ? AND `ousted` = 0 FOR UPDATE', [$city, turf_week()], 0);
                if (($why = harrow_order_bar($kind, $city, $arg, true)) !== null) {
                    string_no($why);
                }
                $c = hall_state()[$city];
                if ($c['don'] !== $don) {
                    string_no('The office has just changed hands.');
                }
                $now = time();
                $player = !resident_is($don);
                $o = ['slot' => "city:{$city}", 'city' => $city, 'don' => $don, 'player' => (int)$player, 'kind' => $kind, 'arg' => $arg, 'state' => $player ? 'letter' : 'sent', 'at' => $now, 'staff' => $staff,
                    'due' => $now + ($player ? MCC_HARROW_LETTER[2] : MCC_HARROW_ORDER_DUE[0] + crc32("due/{$city}/{$now}") % MCC_HARROW_ORDER_DUE[1])];
                if ($player) {
                    $o['why'] = string_pack([['The cut stood at so many percent', $c['tax']]]);            // so that it can be seen whether they did it
                    event_add($don, harrow_order_letter($kind, $city, $arg));
                }
                $id = $db->insert('v4_harrow_orders', $o);
                $what = harrow_order_what($kind, $arg);
                $said = $player ? $c['don_name'] . ' is ' . (cast_named($c['don_name']) ? 'one of the Twelve' : 'a player') . ", so it is a letter without a name on it. They may do as they like." : resident_plain($c['don_name']) . ' has the note. An answer comes when they are up and about.';
                harrow_note($player ? 'letter' : 'order', "{$c['name']}: {$what}. " . ($player ? 'A letter to ' : 'To ') . resident_plain($c['don_name']) . '.', ['who' => $don, 'city' => $city, 'staff' => $staff]);
                function_exists('staff_log') && staff_log('Old Man Harrow: ' . ($player ? 'a letter' : 'an order') . " to {$c['don_name']} in {$c['name']}: {$what}");
                return ['ok' => true, 'id' => $id, 'state' => $o['state'], 'said' => $said];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        }
    }, ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']);
}

/** "Ask for more, two points" */
function harrow_order_what(string $kind, string $arg): string
{
    $o = MCC_HARROW_ORDERS[$kind] ?? [$kind, '', []];
    return $o[0] . ($arg === '' ? '' : ', ' . ($kind === 'policy' ? $o[2][$arg] ?? $arg : lcfirst($o[2][$arg] ?? $arg)));
}

/** What a player who is Don finds under the door, as HTML. */
function harrow_order_letter(string $kind, int $city, string $arg): string
{
    $w = harrow_order_words();
    $from = array_values(array_filter(strings_on(), fn (array $s): bool => $s['kind'] === 'flood'))[0]['city'] ?? 0;
    return e(strtr($w['letters'][$kind], ['{city}' => city_name($city), '{work}' => strtolower(MCC_HALL_WORKS[$arg]['name'] ?? ''), '{from}' => $from > 0 ? city_name($from) : 'elsewhere']) . ' ' . $w['letter_end']) . " <a href='cityhall.php?city={$city}'>City Hall</a>";
}

/* ---- whether they do it ---- */

/** What speaks for doing it and what against: [points, [[words, points], ...]], the weightiest first. Nought or more and it is done. $o: the order. $f: harrow_order_facts() of its city. */
function harrow_order_score(array $o, array $f): array
{
    global $db;
    [$city, $kind, $arg] = [(int)$o['city'], (string)$o['kind'], (string)$o['arg']];
    $c = hall_state()[$city];
    $d = $f['dons'][$c['don']];
    $words = harrow_order_words();
    [$temper, $trade, $party, $clout] = [(string)$d['temper'], (string)$d['trade'], (string)$c['term']['party'], (int)$d['clout']];
    $rate = harrow_rate();
    $loyal = $d['loyal'] === null ? harrow_leans($c['don'], $temper, $clout, 0, $rate) : (int)$d['loyal'];
    $why = [['Nobody has ever said no to him and been thanked for it', 10], [harrow_loyal_word($loyal), (int)round(0.8 * ($loyal - 50))], $words['tempers'][$temper] ?? ['', 0], [$clout >= 400 ? 'They count for a good deal without him' : 'They are somebody without him', -min(15, intdiv($clout, 40))]];
    // how hard everybody is being squeezed
    $rate > MCC_HARROW_FAIR && $why[] = ["He takes {$rate} percent of everything as it is", -intdiv($rate - MCC_HARROW_FAIR, 2)];
    $h = harrow();
    $h['heat'] > MCC_HARROW_HEAT_ASK && $why[] = ['People are saying it out loud, and nothing has happened to them', -min(20, intdiv($h['heat'] - MCC_HARROW_HEAT_ASK, 25))];
    $h['strike'] > time() && $why[] = ['Half the city is not paying, and they would sooner be in that half', -20];
    $n = (int)$db->value("SELECT COUNT(*) FROM `v4_harrow_orders` WHERE `don` = ? AND `at` > ? AND `state` IN ('obeyed', 'refused') AND `after` <> 'sweeten'", [$c['don'], time() - 7 * 86400], 0);
    $n > 0 && $why[] = ['He has asked for something this week already', -min(16, 4 * $n)];
    // what is asked, and what they think of it themselves
    $why[] = MCC_HARROW_ASKS[$kind];
    switch ($kind) {
        case 'tax_up':
            $over = $c['tax'] + (int)$arg - resident_cut($c['don'], $party, $temper);
            (int)$arg > 1 && $why[] = ['It is a good deal at once', -3 * ((int)$arg - 1)];
            $over > 0 && $why[] = ['It is more than they would ask by themselves', -2 * $over];
            $party === 'lamp' && $why[] = ['Their party would sooner nobody paid anything', -6];
            break;
        case 'tax_down':
            $under = resident_cut($c['don'], $party, $temper) - $c['tax'] + (int)$arg;
            $under > 0 && $why[] = ['It is less than they would ask by themselves', -2 * $under];
            break;
        case 'police':
            $why[] = ['gate' => ['Their party is fond of a uniform', 12], 'lamp' => ['Their party has been in those cells', -12], 'door' => ['Their party does business with those people', -8]][$party] ?? ['', 0];
            big_don_gang($city) > 0 && $why[] = ['Their own gang would not be called on, and the others would', 8];
            break;
        case 'shut':
        case 'open':
            if (isset($f['gates'][$city], $f['flood'])) {
                $n = max(-25, min(25, intdiv(string_gate_score($f['flood'], $f['gates'][$city])[0], 2))) * ($kind === 'open' ? 1 : -1);
                $why[] = [$n > 0 ? 'It is what they were inclined to do' : 'It is not what they think of the people outside', $n];
            }
            break;
        case 'policy':
            $n = max(-15, min(15, 2 * (resident_likes($arg, $trade, $temper) - resident_likes($c['policy'], $trade, $temper))));
            $why[] = [$n > 0 ? 'They like it better than what they promised' : 'They like what they promised better', $n];
            in_array($arg, hall_party($party)['runs'], true) && $why[] = ['Their party has it on its own posters', 8];
            $temper === 'proud' && $why[] = ['They gave their word, out loud, on a box', -8];
            break;
        case 'build':
            in_array($arg, array_slice(hall_party($party)['builds'], 0, 2), true) && $why[] = ['They were going to anyway', 8];
            break;
        case 'project':
            (in_array($arg, MCC_CITY_PARTIES[$party] ?? [], true) || (MCC_CITY_TEMPERS[$temper] ?? '') === $arg) && $why[] = ['They were going to anyway', 8];
            break;
    }
    $why[] = ['How they slept', crc32('mood/' . $o['id']) % 21 - 10];
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    usort($why, fn (array $a, array $b): int => abs($b[1]) <=> abs($a[1]));
    return [array_sum(array_column($why, 1)), $why];
}

function harrow_loyal_word(int $loyal): string
{
    $word = '';
    foreach (harrow_order_words()['loyal'] as $from => $w) {
        $word = $loyal >= $from ? $w : $word;
    }
    return $word;
}

/* ---- the answer ---- */

/** The one that is due and has waited longest: a Don answers, or a letter is looked at. Whether there was one. Nothing due: one query, by index. */
function harrow_orders_step(int $now): bool
{
    global $db;
    $o = $db->row("SELECT `id`, `state` FROM `v4_harrow_orders` WHERE `state` IN ('sent', 'letter') AND `due` <= ? ORDER BY `due` LIMIT 1", [$now]);
    if ($o === null) {
        return false;
    }
    try {
        hall_state(true);
        strings_on(true);
        $db->transaction(fn () => $o['state'] === 'letter' ? harrow_letter_look((int)$o['id'], $now) : harrow_order_answer((int)$o['id'], $now));
    } catch (Throwable $e) {                             // somebody holds a row, or worse: it waits, and the rest of his affairs go on
        if (!str_starts_with($e->getMessage(), '1205') && !str_starts_with($e->getMessage(), '1213')) {
            error_log('Residents: harrow: ' . $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine());
        }
        $db->exec('UPDATE `v4_harrow_orders` SET `due` = ? WHERE `id` = ? AND `slot` IS NOT NULL', [$now + 300, (int)$o['id']]);
    } finally {
        hall_state(true);
        big_pulses(true);
        strings_on(true);
        harrow(true);
    }
    return true;
}

/** It is over, one way or another, and the slot is free again. */
function harrow_order_close(int $id, string $state, string $said, int $now, int $score = 0, array $why = []): void
{
    global $db;
    $pack = string_pack($why);
    while (strlen($pack) > 1190) {
        array_pop($why);
        $pack = string_pack($why);
    }
    $db->exec('UPDATE `v4_harrow_orders` SET `slot` = NULL, `state` = ?, `said` = ?, `done` = ?, `score` = ?, `why` = IF(? = \'[]\', `why`, ?) WHERE `id` = ?', [$state, substr($said, 0, 255), $now, $score, $pack, $pack, $id]);
}

/** One Don answers, does it or does not. In a transaction, while the residents stand still. */
function harrow_order_answer(int $id, int $now): void
{
    global $db;
    $o = $db->row("SELECT * FROM `v4_harrow_orders` WHERE `id` = ? AND `state` = 'sent' FOR UPDATE", [$id]);
    if ($o === null) {
        return;
    }
    [$city, $don, $kind, $arg] = [(int)$o['city'], (int)$o['don'], (string)$o['kind'], (string)$o['arg']];
    $w = harrow_order_words();
    $t = string_don($city, true);
    $u = $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$don]);
    $name = resident_plain((string)($u['username'] ?? ''));
    $with = ['don' => $name, 'city' => city_name($city)];
    if ($t === null || (int)$t['userid'] !== $don || $u === null) {
        harrow_order_close($id, 'lapsed', harrow_order_line($w['lapsed']['gone'], (string)$id, $with), $now);
        return;
    }
    if ((int)$o['at'] < $now - MCC_HARROW_ORDER_LATE) {
        harrow_order_close($id, 'lapsed', harrow_order_line($w['lapsed']['late'], (string)$id, $with), $now);
        return;
    }
    $f = harrow_order_facts($city);
    if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0 || !resident_awake((int)$f['dons'][$don]['starts'], $now) || $f['still'] !== null) {
        $db->exec('UPDATE `v4_harrow_orders` SET `due` = ? WHERE `id` = ?', [$now + MCC_HARROW_ORDER_AGAIN, $id]);
        return;
    }
    $f['open'] = $f['last'] = [];                        // that is this one
    [$score, $why] = harrow_order_score($o, $f);
    $no = harrow_order_no($kind, $city, $arg, $f);
    if ($no === null && $score < 0) {
        $said = harrow_order_line($w['said'][$kind][$score < -20 ? 'loud' : 'no'], (string)$id, $with);
        harrow_order_close($id, 'refused', $said, $now, $score, $why);
        harrow_note('refused', $said, ['who' => $don, 'city' => $city, 'staff' => (int)$o['staff']]);
        harrow_favour('man', $don, MCC_HARROW_ORDER_NO[0]);
        harrow_heat(MCC_HARROW_ORDER_NO[1]);
        return;
    }
    $no ??= harrow_order_do($o, $f['dons'][$don] + $u, $now);
    if ($no !== null) {                                  // they would have, and could not
        harrow_order_close($id, 'lapsed', harrow_order_line($w['lapsed']['bar'], (string)$id, $with + ['why' => $no]), $now, $score, $why);
        return;
    }
    $said = harrow_order_line($w['said'][$kind][$score < 10 ? 'sour' : 'yes'], (string)$id, $with);
    harrow_order_close($id, 'obeyed', $said, $now, $score, $why);
    harrow_note('done', $said, ['who' => $don, 'city' => $city, 'staff' => (int)$o['staff']]);
    [$favour, $heat] = MCC_HARROW_ORDER_DONE[$kind];
    $times = str_starts_with($kind, 'tax') ? (int)$arg : 1;
    harrow_favour('man', $don, $favour * $times);
    harrow_heat($heat * $times);
}

/** They do it, by the same functions and limits as at their own desk. Why it could not be done, or null. $u: them, with trade and temper. The office is locked. */
function harrow_order_do(array $o, array $u, int $now): ?string
{
    global $db;
    [$city, $don, $kind, $arg] = [(int)$o['city'], (int)$o['don'], (string)$o['kind'], (string)$o['arg']];
    $c = hall_state()[$city];
    $week = turf_week();
    $tell = function (string $key, array $with, int $weight, int $amount = 0) use ($o, $city, $don, $c): void {
        power_note('hall', $key, harrow_order_line(harrow_order_words()['city'][$o['kind']], 'city/' . $o['id'], $with + ['don' => $c['don_name'], 'city' => $c['name']]), ['weight' => $weight, 'city' => $city, 'who' => $don, 'amount' => $amount]);
    };
    if ($kind === 'tax_up' || $kind === 'tax_down') {
        $t = $db->row('SELECT `t`.`tax`, `h`.`own` FROM `v4_hall_terms` AS `t` LEFT JOIN `v4_harrow_tax` AS `h` ON `h`.`city` = `t`.`city` AND `h`.`week` = `t`.`week` WHERE `t`.`city` = ? AND `t`.`week` = ? FOR UPDATE', [$city, $week]);
        $was = (int)$t['tax'];
        $to = $was + ($kind === 'tax_up' ? 1 : -1) * (int)$arg;
        $own = min($was, (int)($t['own'] ?? $was), $to);                  // what players pay never goes up by it
        if (($why = resident_as($u, fn (): ?string => hall_set_tax($don, $city, $to))) !== null) {
            return $why;
        }
        if ($own < $to) {                                // hall_set_tax() has taken the old line away: it takes this for the Don's own idea
            $db->run('INSERT INTO `v4_harrow_tax` (`city`, `week`, `own`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `own` = VALUES(`own`)', [$city, $week, $own]);
        }
        hall_state(true);
        $tell('cut', ['n' => $to, 'was' => $was], $kind === 'tax_up' ? 2 : 1);
        return null;
    }
    if ($kind === 'policy') {
        $was = $c['own_policy'];                         // before, because hall_decree() is for good
        if (($why = resident_as($u, fn (): ?string => hall_decree($don, $city, $arg))) !== null) {
            return $why;
        }
        $db->run('INSERT INTO `v4_harrow_policy` (`city`, `week`, `own`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `own` = VALUES(`own`)', [$city, $week, $was]);
        hall_state(true);
        sway_give($don, -MCC_HALL_SWAY['broke']);        // as for any Don of theirs who goes back on a poster (hall_resident_rule())
        $tell('broke', ['policy' => MCC_HALL_POLICIES[$arg]['name'], 'promise' => hall_policy((string)$c['term']['promise'])['name']], 2);
        return null;
    }
    if ($kind === 'build') {
        if (($why = resident_as($u, fn (): ?string => hall_build($don, $city, $arg))) !== null) {
            return $why;
        }
        sway_give($don, MCC_HALL_SWAY['work']);
        $tell('built', ['work' => strtolower(MCC_HALL_WORKS[$arg]['name'])], 1, MCC_HALL_WORKS[$arg]['cost']);
        return null;
    }
    if ($kind === 'project') {
        if (($why = resident_as($u, fn (): ?string => city_project_sign($don, $city, $arg))) !== null) {
            return $why;
        }
        $tell('built', ['work' => lcfirst(MCC_CITY_PROJECTS[$arg]['name'])], 2, MCC_CITY_PROJECTS[$arg]['cost']);
        return null;
    }
    if ($kind === 'police') {
        // the staff log is to have the administrator who asked, and not whoever happens to have a page open while the clock runs
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $_SERVER['REMOTE_ADDR'] = '';
        try {
            $r = resident_as(['userid' => (int)$o['staff'], 'username' => ''], fn (): array => string_pull('crack', ['city' => $city], (int)$o['staff']));
        } finally {
            if ($ip === null) {
                unset($_SERVER['REMOTE_ADDR']);
            } else {
                $_SERVER['REMOTE_ADDR'] = $ip;
            }
        }
        return $r['ok'] ? null : $r['why'];
    }
    return string_gate_told($city, $kind, MCC_HARROW_ORDER_GATE, $now);
}

/** Whether a player did what a letter wondered about, for whatever reason of their own. If so there is a line in his book, and nothing else. After two days it is closed. */
function harrow_letter_look(int $id, int $now): void
{
    global $db;
    $o = $db->row("SELECT * FROM `v4_harrow_orders` WHERE `id` = ? AND `state` = 'letter' AND `slot` IS NOT NULL FOR UPDATE", [$id]);
    if ($o === null) {
        return;
    }
    [$city, $don, $at] = [(int)$o['city'], (int)$o['don'], (int)$o['at']];
    $c = hall_state()[$city] ?? null;
    $sits = $c !== null && $c['don'] === $don;
    $gate = in_array($o['kind'], ['open', 'shut'], true) ? $db->row("SELECT `answer`, `player`, `asked` FROM `v4_string_gates` WHERE `city` = ? ORDER BY `string` DESC LIMIT 1", [$city]) : null;
    $did = $sits && match ((string)$o['kind']) {
        'tax_down' => (int)$c['term']['tax_at'] >= $at && $c['tax'] < (int)(firm_unpack_st((string)$o['why'])[0][1] ?? 0),
        'build' => $db->value('SELECT 1 FROM `v4_hall_works` WHERE `city` = ? AND `until` > ? AND `work` = ? AND `userid` = ? AND `at` >= ? LIMIT 1', [$city, $at, $o['arg'], $don, $at]) !== null,
        'project' => $db->value('SELECT 1 FROM `v4_city_projects` WHERE `city` = ? AND `kind` = ? AND `who` = ? AND `at` >= ? LIMIT 1', [$city, $o['arg'], $don, $at]) !== null,
        default => $gate !== null && (int)$gate['player'] === 2 && (int)$gate['asked'] >= $at && $gate['answer'] === $o['kind'],
    };
    if ($did) {
        $said = harrow_order_line(harrow_order_words()['thanks'], (string)$id, ['don' => $c['don_name'], 'city' => $c['name']]);
        harrow_order_close($id, 'thanked', $said, $now);
        harrow_note('thanks', $said, ['who' => $don, 'city' => $city]);
    } elseif (!$sits || $at <= $now - MCC_HARROW_LETTER[1]) {
        harrow_order_close($id, 'ignored', 'Nothing came of it, and nothing comes of that.', $now);
    } else {
        $db->exec('UPDATE `v4_harrow_orders` SET `due` = ? WHERE `id` = ?', [$now + MCC_HARROW_LETTER[2], $id]);
    }
}

/* ---- what is done about a no ---- */

/** Why nothing (more) can be done about this one, or null. No query. */
function harrow_after_no(array $o, string $what): ?string
{
    return match (true) {
        !isset(MCC_HARROW_AFTER[$what]) => 'There is no such thing to do about it.',
        (int)$o['player'] !== 0 => 'They are a player. It was a letter, and nothing is ever done about one.',
        $o['state'] !== 'refused' => 'There is nothing there to do anything about.',
        $o['after'] !== '' => 'That has been seen to: ' . lcfirst(MCC_HARROW_AFTER[$o['after']][0] ?? 'something') . '.',
        (int)$o['done'] < time() - MCC_HARROW_ORDER_AFTER => 'That was days ago. Doing something about it now would only look small.',
        $what === 'scandal' && (hall_state()[(int)$o['city']]['don'] ?? 0) !== (int)$o['don'] => 'They are not in the office any more.',
        default => null,
    };
}

/** What a sweetener comes to: half of what they could put to use, as far as the vault goes today. */
function harrow_sweet(int $don): int
{
    return function_exists('harrow_spend_on') ? intdiv(min(intdiv(harrow_spend_on('rise', $don)['most'], 2), harrow_spend_room()['most']['rise']), 100) * 100 : 0;
}

/** Do something about a refusal, once. ['ok' => true, 'said'] or ['ok' => false, 'why']. */
function harrow_order_after(int $id, string $what, int $staff): array
{
    global $db;
    return string_alone(function () use ($db, $id, $what, $staff): array {
        hall_state(true);
        strings_on(true);
        harrow(true);
        try {
            return $db->transaction(function () use ($db, $id, $what, $staff): array {
                $o = $db->row('SELECT * FROM `v4_harrow_orders` WHERE `id` = ? FOR UPDATE', [$id]);
                if (($why = $o === null ? 'There is no such order.' : harrow_after_no($o, $what)) !== null) {
                    string_no($why);
                }
                [$city, $don] = [(int)$o['city'], (int)$o['don']];
                if (in_array($what, ['police', 'scandal'], true) && isset(harrow_sides()[$city])) {
                    string_no(MCC_HARROW_SIDES);
                }
                $name = resident_plain((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ? AND `user_level` = 0', [$don], ''));
                if ($name === '') {
                    string_no('They have left town.');
                }
                $db->exec('UPDATE `v4_harrow_orders` SET `after` = ? WHERE `id` = ?', [$what, $id]);
                [$called, , $favour, $heat] = MCC_HARROW_AFTER[$what];
                if ($what === 'sweeten') {
                    $r = function_exists('harrow_spend') ? harrow_spend('rise', $don, harrow_sweet($don), $staff) : ['ok' => false, 'why' => 'The vault is shut.'];
                    if (!$r['ok']) {
                        string_no($r['why']);
                    }
                    return ['ok' => true, 'said' => $r['line'] ?? 'It is with them.'];      // the line, the favour and the talk are the vault's
                }
                if ($what === 'scandal') {               // a caretaker goes by no policy at all, and players would lose the one they have: they keep it until Monday
                    $db->run('INSERT IGNORE INTO `v4_harrow_policy` (`city`, `week`, `own`) VALUES (?, ?, ?)', [$city, turf_week(), hall_state()[$city]['own_policy']]);
                }
                $r = $what === 'forget' ? ['ok' => true] : string_pull($what === 'police' ? 'crack' : 'scandal', ['city' => $city], $staff);
                if (!$r['ok']) {
                    string_no($r['why']);
                }
                $said = match ($what) {
                    'forget' => "You have let it go. {$name} has not.",
                    'scandal' => "It will be in the paper by the evening. {$name} is packing.",
                    'police' => 'They are going round ' . city_name($city) . " now. {$name} was not asked.",
                };
                harrow_note('after', "{$called}. {$said}", ['who' => $don, 'city' => $city, 'staff' => $staff]);
                harrow_favour('man', $don, $favour);
                harrow_heat($heat);
                return ['ok' => true, 'said' => $said];
            });
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        } finally {
            hall_state(true);
            harrow(true);
        }
    }, ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']);
}

/* ---- for his room ---- */

/**
 * The latest, newest first: [['id', 'city', 'city_name', 'don', 'don_name', 'player' => bool, 'kind', 'name', 'arg', 'arg_name', 'state', 'state_name', 'score', 'why' => [[words, points], ...], 'said', 'after', 'after_name', 'at', 'due', 'done',
 * 'can' => [what => null or why not], for a refusal that nothing has been done about], ...]. Plain text. It only reads. Two queries, and a few more when somebody has said no.
 */
function harrow_orders(int $n = 12): array
{
    global $db;
    $out = [];
    $facts = null;
    $held = null;
    foreach ($db->all('SELECT `o`.*, `u`.`username` FROM `v4_harrow_orders` AS `o` LEFT JOIN `users` AS `u` ON `u`.`userid` = `o`.`don` ORDER BY `o`.`id` DESC LIMIT ' . max(1, min(100, $n))) as $r) {
        [$city, $don] = [(int)$r['city'], (int)$r['don']];
        $can = [];
        if ($r['state'] === 'refused' && $r['after'] === '' && (int)$r['done'] > time() - MCC_HARROW_ORDER_AFTER) {
            $facts ??= harrow_order_facts();
            $sides = isset($facts['sides'][$city]) ? MCC_HARROW_SIDES : null;
            $held ??= string_player_governs(string_government());
            foreach (array_keys(MCC_HARROW_AFTER) as $what) {
                $can[$what] = harrow_after_no($r, $what) ?? match ($what) {
                    'scandal' => $sides ?? ($held ? 'It could bring down a government with a player in it.' : null), 'police' => $sides ?? $facts['crack'][$city] ?? null,
                    'sweeten' => !function_exists('harrow_spend_bar') ? 'The vault is shut.' : harrow_spend_bar('rise', $don, harrow_sweet($don)), default => null,
                };
            }
        }
        $out[] = ['id' => (int)$r['id'], 'city' => $city, 'city_name' => city_name($city), 'don' => $don, 'don_name' => resident_plain((string)($r['username'] ?? 'Somebody who has left')), 'player' => (int)$r['player'] === 1, 'kind' => $r['kind'], 'name' => MCC_HARROW_ORDERS[$r['kind']][0] ?? $r['kind'],
            'arg' => $r['arg'], 'arg_name' => MCC_HARROW_ORDERS[$r['kind']][2][$r['arg']] ?? '', 'state' => $r['state'], 'state_name' => MCC_HARROW_ORDER_STATES[$r['state']] ?? $r['state'], 'score' => (int)$r['score'], 'why' => (int)$r['player'] === 1 ? [] : firm_unpack_st((string)$r['why']), 'said' => $r['said'],
            'after' => $r['after'], 'after_name' => MCC_HARROW_AFTER[$r['after']][0] ?? '', 'at' => (int)$r['at'], 'due' => (int)$r['due'], 'done' => (int)$r['done'], 'can' => $can];
    }
    return $out;
}

/**
 * What the form needs: [city => ['name', 'don' => id or 0, 'don_name', 'player' => bool, 'party' => its name, 'temper', 'loyal' => ?int, 'loyal_word', 'tax', 'own' => what players pay of it, 'fund', 'policy' => its name, 'waits' => bool,
 * 'can' => [kind => null, or why not], 'args' => [kind => [what may be asked there now, ...]]]]. No more than ten queries, however many cities.
 */
function harrow_orders_menu(): array
{
    $f = harrow_order_facts();
    $out = [];
    foreach (hall_state() as $city => $c) {
        $d = $f['dons'][$c['don']] ?? null;
        $player = (int)($d['user_level'] ?? 0) !== 0;
        $loyal = $player || $d === null || $d['temper'] === null ? null : ($d['loyal'] === null ? harrow_leans($c['don'], (string)$d['temper'], (int)$d['clout'], 0, harrow_rate()) : (int)$d['loyal']);
        [$can, $args] = [[], []];
        foreach (MCC_HARROW_ORDERS as $kind => [, , $may]) {
            $why = [];
            foreach ($may ? array_map(strval(...), array_keys($may)) : [''] as $arg) {
                $why[$arg] = harrow_order_no($kind, $city, $arg, $f);
            }
            $ok = array_map(strval(...), array_keys(array_filter($why, is_null(...))));
            $can[$kind] = $ok ? null : reset($why);
            $may && $args[$kind] = $ok;
        }
        $out[$city] = ['name' => $c['name'], 'don' => $c['don'], 'don_name' => resident_plain($c['runs']), 'player' => $player, 'party' => $c['don'] > 0 ? hall_party((string)$c['term']['party'])['name'] : '', 'temper' => $player ? '' : (string)($d['temper'] ?? ''), 'loyal' => $loyal,
            'loyal_word' => $loyal === null ? '' : harrow_loyal_word($loyal), 'tax' => $c['tax'], 'own' => $c['own'], 'fund' => $c['fund'], 'policy' => hall_policy($c['policy'])['name'], 'waits' => isset($f['open'][$city]), 'can' => $can, 'args' => $args];
    }
    return $out;
}
