<?php
declare(strict_types=1);

/**
 * The Case File: one small murder-mystery a day without the murder. Everybody gets the same case. Five suspects, eight
 * clues face down; uncover them in any order, and accuse once.
 *
 * The logic. At the hour of the crime each suspect was in one of four places, and each has said where. The innocent
 * always tell the truth; the culprit always lies, so they were not where they say. That leaves fifteen possible
 * truths: five culprits, each in one of the three places they did not mention. A clue is a test on a truth
 * (case_fits()). case_make() deals suspects and clues until, by trying every truth against every clue:
 *  - all eight clues together leave exactly one culprit;
 *  - no single clue does, and none is useless;
 *  - the fewest clues that settle it ("par") is two early in the week and three from Wednesday, and
 *    one such handful can be followed clue by clue, which is how the solution is explained the next day.
 *
 * What is sent to the browser: titles of face-down clues, never their text; nothing about the answer until the player
 * has accused. case_view() builds that from the stored case, so a page cannot leak what it was never given.
 *
 * Pay is per level (up to 50), less for each clue past par, and only in full if the clues uncovered prove it. Tried on
 * 400 cases, paying for half of the clues: uncovering them blindly makes about $600 a day for each level, choosing
 * well about $800. So some $3,500 a day at level 5, $14,000 at level 20 and $35,000 at level 50, with half a gold piece
 * a day for never missing one. Experience is 2% of a level.
 * Any dollars quoted above were measured before the pay below level 25 came down (ordinary_day() in Payday.php): there it is less
 * now, by up to two fifths. tools/dev/income.php adds up the whole game.
 */
require_once __DIR__ . '/Payday.php';
const MCC_CASE_SUSPECTS = 5;
const MCC_CASE_CLUES = 8;
const MCC_CASE_PAY = [1000, 820, 660, 520, 400, 300];   // times level: at par, then for each clue past it
const MCC_CASE_HUNCH = 200;                // times level: right, but the clues uncovered did not prove it
const MCC_CASE_BRIBE = 40;                 // times level: to have somebody else fetch a clue
const MCC_CASE_LEGWORK = 2;                // energy: to fetch it yourself
const MCC_CASE_EXP_PERCENT = 2;            // of the experience the next level takes, for a case proved
const MCC_CASE_STREAK_DAYS = 7;            // every this many days in a row...
const MCC_CASE_STREAK_CRYSTALS = 4;        // ...pays this
const MCC_CASE_SHOWN = 10;                 // names on the day's board
const MCC_CASE_OPEN = 0;
const MCC_CASE_PROVED = 1;
const MCC_CASE_GUESSED = 2;
const MCC_CASE_WRONG = 3;

/* ---- the logic ---- */

/**
 * Whether a clue holds if suspect $c did it and was really in place $r. $w is the cast: 'claim' => place each says,
 * 'traits' => [trait => value for each], 'height' => inches for each.
 */
function case_fits(array $clue, int $c, int $r, array $w): bool
{
    return match ($clue['kind']) {
        'trait' => $w['traits'][$clue['trait']][$c] === $clue['value'],
        'not' => $w['traits'][$clue['trait']][$c] !== $clue['value'],
        'taller' => $w['height'][$c] > $w['height'][$clue['a']],
        'shorter' => $w['height'][$c] < $w['height'][$clue['a']],
        'pair' => $c !== $clue['a'] && $c !== $clue['b'],
        'room' => $r === $clue['room'],
        'count' => case_count($clue['room'], $c, $r, $w) === $clue['n'],
        'claimed' => (($clue['b'] === $c ? $r : $w['claim'][$clue['b']]) === $clue['room']),
        'either' => $c === $clue['a'] || $c === $clue['b'],
        'notthem' => $c !== $clue['b'],
        // somebody says so: true if they are innocent, false if it was them
        'says' => ($clue['by'] === $c) !== case_fits($clue['what'], $c, $r, $w),
    };
}

/** How many of the five were in a place, if $c did it and was really in $r. */
function case_count(int $room, int $c, int $r, array $w): int
{
    $n = 0;
    foreach ($w['claim'] as $i => $place) {
        $n += ($i === $c ? $r : $place) === $room ? 1 : 0;
    }
    return $n;
}

/** Every truth a set of clues allows, as [[culprit, place], ...]. This is the brute force. */
function case_truths(array $clues, array $w): array
{
    $out = [];
    for ($c = 0; $c < MCC_CASE_SUSPECTS; $c++) {
        for ($r = 0; $r < 4; $r++) {
            if ($r === $w['claim'][$c]) {
                continue;
            }
            foreach ($clues as $clue) {
                if (!case_fits($clue, $c, $r, $w)) {
                    continue 2;
                }
            }
            $out[] = [$c, $r];
        }
    }
    return $out;
}

/** The suspects still possible after a set of clues. */
function case_left(array $clues, array $w): array
{
    return array_values(array_unique(array_column(case_truths($clues, $w), 0)));
}

/** Every handful of $n keys out of 0..$of-1. */
function case_handfuls(int $of, int $n): array
{
    if ($n === 0) {
        return [[]];
    }
    $out = [];
    foreach (case_handfuls($of, $n - 1) as $h) {
        for ($i = $h ? end($h) + 1 : 0; $i < $of; $i++) {
            $out[] = array_merge($h, [$i]);
        }
    }
    return $out;
}

/* ---- the generator ---- */

/** The case for a day: the same every time for the same day and key. */
function case_make(string $day, string $key): array
{
    $rng = new Random\Randomizer(new Random\Engine\Xoshiro256StarStar(hash('sha256', "{$key}|{$day}", true)));
    $pick = fn (array $list) => $list[$rng->getInt(0, count($list) - 1)];
    $deal = fn (array $list, int $n): array => array_slice($rng->shuffleArray($list), 0, $n);
    $date = new DateTimeImmutable($day . ' 12:00:00', new DateTimeZone('UTC'));
    $n = (int)$date->diff(new DateTimeImmutable('2020-01-01 12:00:00', new DateTimeZone('UTC')))->days;
    // the crimes are gone through in an order of this game's own, so none comes round again until all have been
    $crimes = [];
    foreach (MCC_CASE_PLACES as $p => $place) {
        foreach (array_keys($place[2]) as $k) {
            $crimes[] = [$p, $k];
        }
    }
    $order = new Random\Randomizer(new Random\Engine\Xoshiro256StarStar(hash('sha256', "{$key}|order", true)));
    [$p, $k] = $order->shuffleArray($crimes)[$n % count($crimes)];
    [$place, $rooms] = MCC_CASE_PLACES[$p];
    [$title, $who, $story] = MCC_CASE_PLACES[$p][2][$k];
    $time = $pick(MCC_CASE_TIMES);
    $par = (int)$date->format('N') <= 2 ? 2 : 3;

    while (true) {
        // the cast
        $traits = array_merge(['hat', 'coat'], $deal(['hand', 'smoke', 'shoe', 'drink', 'scent'], 2));
        $w = ['claim' => [], 'traits' => [], 'height' => $deal(range(61, 77), MCC_CASE_SUSPECTS)];
        foreach ($traits as $t) {
            $values = array_map('strval', array_keys(MCC_CASE_TRAITS[$t]['values']));
            // no value on more than three people, so that every trait divides the five
            $w['traits'][$t] = $deal(array_merge($values, $values, count($values) === 2 ? $values : [$pick($values)]), MCC_CASE_SUSPECTS);
        }
        $w['claim'] = $deal([0, 0, 1, 1, 2, 2, 3, 3], MCC_CASE_SUSPECTS);
        $culprit = $rng->getInt(0, MCC_CASE_SUSPECTS - 1);
        $real = $pick(array_values(array_diff([0, 1, 2, 3], [$w['claim'][$culprit]])));

        // eight true clues, of mixed kinds
        $kinds = array_merge(['count', 'count', 'says', 'says'], $deal(['trait', 'trait', 'trait', 'not', 'height', 'height', 'pair', 'room'], MCC_CASE_CLUES - 4));
        $clues = [];
        $seen = [];
        foreach ($kinds as $kind) {
            $clue = case_clue($kind, $w, $culprit, $real, $rng);
            if ($clue === null || isset($seen[$id = json_encode(array_intersect_key($clue, ['kind' => 1, 'trait' => 1, 'room' => 1, 'by' => 1]))])) {
                continue 2;
            }
            $seen[$id] = true;
            $clues[] = $clue;
        }

        // the proof: try every truth
        if (case_truths($clues, $w) === [] || case_left($clues, $w) !== [$culprit]) {
            continue;
        }
        $alone = array_map(fn ($c) => case_left([$c], $w), $clues);
        foreach ($alone as $left) {
            if (count($left) < 2 || count($left) === MCC_CASE_SUSPECTS) {
                continue 2;
            }
        }
        $solves = fn (int $size): array => array_values(array_filter(case_handfuls(MCC_CASE_CLUES, $size), fn ($h) => case_left(array_map(fn ($i) => $clues[$i], $h), $w) === [$culprit]));
        $pairs = $solves(2);
        if ($par === 2 ? (!$pairs || count($pairs) > 9) : (bool)$pairs) {
            continue;
        }
        // a handful that can be followed one clue at a time, each ruling somebody out by itself
        $path = null;
        foreach ($par === 2 ? $pairs : $solves($par) as $h) {
            $left = range(0, MCC_CASE_SUSPECTS - 1);
            foreach ($h as $i) {
                $left = array_values(array_intersect($left, $alone[$i]));
            }
            if ($left === [$culprit]) {
                $path = $h;
                break;
            }
        }
        if ($path === null) {
            continue;
        }

        // it is a case: now give it people and words
        $names = [];
        foreach (array_map(null, $deal(MCC_CASE_FIRST, MCC_CASE_SUSPECTS), $deal(MCC_CASE_LAST, MCC_CASE_SUSPECTS), $deal(MCC_CASE_JOBS, MCC_CASE_SUSPECTS), $deal(MCC_CASE_CLAIMS, MCC_CASE_SUSPECTS)) as $i => [$first, $last, $job, $claim]) {
            $at = $rooms[$w['claim'][$i]][1];
            $names[] = ['first' => $first, 'last' => $last, 'job' => $job[0], 'about' => $job[1], 'claim' => strtr($claim, ['{At}' => ucfirst($at), '{at}' => $at]), 'face' => $rng->getInt(1, 1000000)];
        }
        $case = ['day' => $day, 'place' => $place, 'rooms' => $rooms, 'title' => $title, 'who' => $who, 'story' => $story, 'time' => $time, 'par' => $par, 'people' => $names, 'world' => $w, 'culprit' => $culprit, 'real' => $real, 'path' => $path, 'clues' => []];
        $said = [];
        foreach ($clues as $i => $clue) {
            $case['clues'][] = case_word($clue, $case, $rng, $said) + ['fact' => $clue, 'left' => $alone[$i]];
        }
        // two clues may not share a title, or the board would read badly
        if (count(array_unique(array_column($case['clues'], 'title'))) < MCC_CASE_CLUES) {
            continue;
        }
        return $case;
    }
}

/** One true clue of a kind, or null if this cast has none that is any use. */
function case_clue(string $kind, array $w, int $culprit, int $real, Random\Randomizer $rng): ?array
{
    $trait = array_keys($w['traits'])[$rng->getInt(0, count($w['traits']) - 1)];
    $mine = $w['traits'][$trait][$culprit];
    $others = array_values(array_diff(range(0, MCC_CASE_SUSPECTS - 1), [$culprit]));
    $someone = $others[$rng->getInt(0, 3)];
    $different = array_values(array_unique(array_diff($w['traits'][$trait], [$mine])));
    $room = $rng->getInt(0, 3);
    switch ($kind) {
        case 'trait':
            return ['kind' => 'trait', 'trait' => $trait, 'value' => $mine];
        case 'not':
            return count($different) < 2 ? null : ['kind' => 'not', 'trait' => $trait, 'value' => $different[$rng->getInt(0, count($different) - 1)]];
        case 'height':
            return ['kind' => $w['height'][$culprit] > $w['height'][$someone] ? 'taller' : 'shorter', 'a' => $someone];
        case 'pair':
            [$a, $b] = $rng->shuffleArray($others);
            return ['kind' => 'pair', 'a' => min($a, $b), 'b' => max($a, $b)];
        case 'room':
            return ['kind' => 'room', 'room' => $real];
        case 'count':
            return ['kind' => 'count', 'room' => $room, 'n' => case_count($room, $culprit, $real, $w)];
        default:
            // anybody may be asked again, the culprit included, and what they say has to come out as the rule demands
            $by = $rng->getInt(0, MCC_CASE_SUSPECTS - 1);
            for ($i = 0; $i < 30; $i++) {
                $a = $rng->getInt(0, MCC_CASE_SUSPECTS - 1);
                $b = $rng->getInt(0, MCC_CASE_SUSPECTS - 1);
                $t = array_keys($w['traits'])[$rng->getInt(0, count($w['traits']) - 1)];
                $what = match ($rng->getInt(0, 4)) {
                    0 => ['kind' => 'trait', 'trait' => $t, 'value' => $w['traits'][$t][$a]],
                    1 => ['kind' => 'either', 'a' => min($a, $b), 'b' => max($a, $b)],
                    2 => ['kind' => 'notthem', 'b' => $b],
                    3 => ['kind' => 'taller', 'a' => $by],
                    default => ['kind' => 'claimed', 'b' => $b, 'room' => $rng->getInt(0, 3)],
                };
                if (($what['kind'] === 'either' && ($a === $b || $a === $by || $b === $by)) || (in_array($what['kind'], ['notthem', 'claimed'], true) && $b === $by)) {
                    continue;
                }
                $clue = ['kind' => 'says', 'by' => $by, 'what' => $what];
                if (case_fits($clue, $culprit, $real, $w) && in_array(count(case_left([$clue], $w)), [2, 3, 4], true)) {
                    return $clue;
                }
            }
            return null;
    }
}

/** What a clue is called while it is face down, what it is about, and what it says: ['title', 'about', 'text']. $said keeps two clues from telling the same joke. */
function case_word(array $clue, array $case, Random\Randomizer $rng, array &$said): array
{
    $pick = function (array $list) use ($rng, &$said) {
        $fresh = array_values(array_filter($list, fn ($l) => !in_array($l, $said, true))) ?: $list;
        return $said[] = $fresh[$rng->getInt(0, count($fresh) - 1)];
    };
    $name = fn (int $i): string => $case['people'][$i]['last'];
    $put = ['{who}' => $case['who'], '{time}' => $case['time'], '{A}' => $name($clue['a'] ?? $clue['by'] ?? 0), '{B}' => $name($clue['b'] ?? 0)];
    [$title, $text, $about] = match ($clue['kind']) {
        'trait' => (fn ($from) => [$from[0], $from[1][$clue['value']], MCC_CASE_TRAITS[$clue['trait']]['about']])($pick(MCC_CASE_TRAITS[$clue['trait']]['from'])),
        'not' => (fn ($h) => [$h[0], strtr($h[1], ['{Not}' => MCC_CASE_TRAITS[$clue['trait']]['values'][$clue['value']][2]]), 'one thing the {who} was not'])($pick(MCC_CASE_HALF)),
        'taller' => array_merge($pick(MCC_CASE_TALLER), ['how tall the {who} is, near enough']),
        'shorter' => array_merge($pick(MCC_CASE_SHORTER), ['how tall the {who} is, near enough']),
        'pair' => array_merge($pick(MCC_CASE_PAIRS), ['two people who are in the clear']),
        'room' => array_merge($pick(MCC_CASE_ROOMS), ['where the {who} really was']),
        'count' => [$pick(MCC_CASE_COUNTERS) . ': ' . $case['rooms'][$clue['room']][0], $pick(MCC_CASE_COUNTS), 'how many were ' . $case['rooms'][$clue['room']][1]],
        'says' => ['A second word with ' . $name($clue['by']), $pick(MCC_CASE_SAYS), 'something ' . $name($clue['by']) . ' did not say the first time'],
    };
    if ($clue['kind'] === 'count') {
        $words = ['none', 'one', 'two', 'three', 'four', 'five'];
        $put['{count}'] = $words[$clue['n']] . ' of your five ' . ($clue['n'] < 2 ? 'was' : 'were');
    }
    if (isset($clue['room'])) {
        $put += ['{at}' => $case['rooms'][$clue['room']][1], '{AT}' => strtoupper($case['rooms'][$clue['room']][1]), '{WHO}' => strtoupper($case['who']), '{TIME}' => strtoupper($case['time'])];
    }
    if ($clue['kind'] === 'says') {
        $put['{S}'] = case_statement($clue['what'], $case);
        if (!str_ends_with($text, '{S}."') && str_starts_with($text, '{A} writes')) {
            $text = str_replace('{S}."', '{S}"', $text);
        }
    }
    return ['title' => strtr($title, $put), 'about' => strtr($about, $put), 'text' => strtr(strtr($text, $put), $put)];
}

/** A statement in a suspect's own words, with no full stop. */
function case_statement(array $what, array $case): string
{
    $name = fn (int $i): string => $case['people'][$i]['last'];
    return match ($what['kind']) {
        'trait' => 'Whoever did it ' . MCC_CASE_TRAITS[$what['trait']]['values'][$what['value']][1],
        'either' => 'It was ' . $name($what['a']) . ' or it was ' . $name($what['b']),
        'notthem' => 'It was not ' . $name($what['b']),
        'taller' => 'Whoever did it is taller than me',
        'claimed' => $name($what['b']) . ' was ' . $case['rooms'][$what['room']][1] . '. I saw them',
    };
}

/** "Pike", "Pike and Nye", "Pike, Nye and Orlov" */
function case_names(array $ids, array $case): string
{
    $n = array_map(fn ($i) => $case['people'][$i]['last'], array_values($ids));
    $last = array_pop($n);
    return $n ? implode(', ', $n) . ' and ' . $last : (string)$last;
}

/** Why a clue rules out whom it does, in a sentence or two. */
function case_reason(array $c, array $case): string
{
    $clue = $c['fact'];
    $w = $case['world'];
    $left = case_names($c['left'], $case);
    $one = count($c['left']) === 1;
    if ($clue['kind'] === 'count') {
        $room = $case['rooms'][$clue['room']];
        $said = array_keys($w['claim'], $clue['room'], true);
        $words = ['Nobody says', 'One says', 'Two say', 'Three say'];
        $n = ['nobody was', 'one was', 'two were', 'three were'][$clue['n']];
        $head = "{$words[count($said)]} they were {$room[1]}, and {$n}. ";
        return $head . (count($said) === $clue['n'] ? 'So nobody lied about it: ' . case_names($said, $case) . (count($said) === 1 ? ' is' : ' are') . ' telling the truth.'
            : (count($said) > $clue['n'] ? 'One of them was not there, and only the guilty lie. It is ' . str_replace(' and ', ' or ', $left) . '.'
            : 'The extra one is the ' . $case['who'] . ', who says they were somewhere else.' . ($said ? ' That clears ' . case_names($said, $case) . '.' : '')));
    }
    if ($clue['kind'] === 'says') {
        $by = $case['people'][$clue['by']]['last'];
        $what = $clue['what'];
        if ($what['kind'] === 'notthem') {
            $them = $case['people'][$what['b']]['last'];
            return "If {$by} were guilty this would be a lie, and it would be {$them} after all, which cannot be. So {$by} is honest, and it is neither of them.";
        }
        if ($what['kind'] === 'claimed' && $w['claim'][$what['b']] === $what['room']) {
            return "{$by} backs up {$case['people'][$what['b']]['last']}. Only if {$case['people'][$what['b']]['last']} were lying could that be false, and there is only one liar. So {$case['people'][$what['b']]['last']} is in the clear.";
        }
        if ($what['kind'] === 'claimed') {
            return "{$case['people'][$what['b']]['last']} says otherwise, so one of the two is lying, and only the guilty lie.";
        }
        return in_array($clue['by'], $c['left'], true) ? "Either that is true, or {$by} is lying, which would make it {$by}. That leaves " . str_replace(' and ', ' or ', $left) . '.'
            : "If {$by} were guilty this would have to be a lie, and of {$by} it happens to be true. So {$by} is honest, and it is " . str_replace(' and ', ' or ', $left) . '.';
    }
    return match ($clue['kind']) {
        'pair' => 'That is two fewer to worry about.',
        'room' => 'They would never say so. Anybody who does say they were ' . $case['rooms'][$clue['room']][1] . ' is telling the truth.',
        'not' => 'That leaves ' . $left . '.',
        default => 'That fits ' . $left . ($one ? '' : ', and nobody else') . '.',
    };
}

/** The solution, a clue at a time: [['title', 'text', 'why', 'out' => names it adds to those ruled out], ...] */
function case_solution(array $case): array
{
    $left = range(0, MCC_CASE_SUSPECTS - 1);
    $out = [];
    foreach ($case['path'] as $i) {
        $c = $case['clues'][$i];
        $now = array_values(array_intersect($left, $c['left']));
        $gone = array_diff($left, $now);
        $out[] = ['title' => $c['title'], 'text' => $c['text'], 'why' => case_reason($c, $case), 'out' => $gone ? case_names($gone, $case) : '', 'left' => case_names($now, $case)];
        $left = $now;
    }
    return $out;
}

/* ---- the case on file ---- */

/** The whole case for a day, answer included. Never print this: print case_view(). */
function case_of(string $day): array
{
    global $db;
    $read = fn () => $db->value('SELECT `data` FROM `v4_cases` WHERE `day` = ?', [$day]);
    $data = $read();
    if ($data === null) {
        $key = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_case_key' ORDER BY `conf_id` LIMIT 1", [], '');
        // the first to ask writes it down; anybody arriving at the same moment made the same one
        $db->run('INSERT IGNORE INTO `v4_cases` (`day`, `data`) VALUES (?, ?)', [$day, json_encode(case_make($day, $key), JSON_THROW_ON_ERROR)]);
        $data = $read();
    }
    return json_decode((string)$data, true, 64, JSON_THROW_ON_ERROR);
}

/** The player's file on a case: ['clues' => [uncovered, in order], 'status', 'accused', 'paid']. */
function case_file(int $userid, string $day): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_case_files` WHERE `day` = ? AND `userid` = ?', [$day, $userid]);
    return ['clues' => $r === null || $r['clues'] === '' ? [] : array_map('intval', explode(',', $r['clues'])), 'status' => (int)($r['status'] ?? 0), 'accused' => (int)($r['accused'] ?? -1), 'paid' => (int)($r['paid'] ?? 0)];
}

/** What a player may see of a case: every clue's title, the text of those uncovered, and nothing of the answer. */
function case_view(array $case, array $clues): array
{
    $v = array_intersect_key($case, array_flip(['day', 'place', 'rooms', 'title', 'who', 'story', 'time', 'par', 'people']));
    $v['traits'] = $case['world']['traits'];
    $v['height'] = $case['world']['height'];
    foreach ($case['clues'] as $i => $c) {
        $open = in_array($i, $clues, true);
        $v['clues'][$i] = ['title' => $c['title'], 'about' => $c['about'], 'open' => $open] + ($open ? ['text' => $c['text'], 'names' => case_named($c['fact'])] : []);
    }
    return $v;
}

/** The suspects a clue names, for the string on the board. Only what its own text says. */
function case_named(array $fact): array
{
    $w = $fact['what'] ?? [];
    return array_values(array_unique(array_filter([$fact['a'] ?? null, $fact['b'] ?? null, $fact['by'] ?? null, $w['a'] ?? null, $w['b'] ?? null], fn ($v) => $v !== null)));
}

function case_level(int $level): int
{
    return pay_level($level, 50);
}

/** What a proof pays now, for a player who has used this many clues. */
function case_pay(int $used, int $par, int $level): int
{
    return MCC_CASE_PAY[max(0, min(count(MCC_CASE_PAY) - 1, $used - $par))] * case_level($level);
}

/** Lock the player's file for the day, making it if need be. Inside a transaction. */
function case_lock(int $userid, string $day): array
{
    global $db;
    $db->run('INSERT IGNORE INTO `v4_case_files` (`day`, `userid`) VALUES (?, ?)', [$day, $userid]);
    $db->row('SELECT `userid` FROM `v4_case_files` WHERE `day` = ? AND `userid` = ? FOR UPDATE', [$day, $userid]);
    return case_file($userid, $day);
}

/** Uncover a clue: on foot for energy, or paid for. Null when it is on the board, or why not. */
function case_uncover(int $userid, string $day, int $clue, string $how): ?string
{
    global $db;
    if ($clue < 0 || $clue >= MCC_CASE_CLUES) {
        return 'There is no such clue.';
    }
    $why = null;
    $db->attempt(function () use ($db, $userid, $day, $clue, $how, &$why) {
        $f = case_lock($userid, $day);
        if ($f['status'] !== MCC_CASE_OPEN) {
            $why = 'This case is closed.';
            return false;
        }
        if (in_array($clue, $f['clues'], true)) {
            $why = 'You already have that one. It has not changed.';
            return false;
        }
        $u = $db->row('SELECT `level`, `jail`, `hospital` FROM `users` WHERE `userid` = ?', [$userid]);
        if ($how === 'walk') {
            if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
                $why = 'You are not going anywhere. You can still pay somebody.';
                return false;
            }
            if (!bar_spend($userid, 'energy', MCC_CASE_LEGWORK)) {
                $why = 'That takes ' . MCC_CASE_LEGWORK . ' energy. You could always pay somebody.';
                return false;
            }
        } elseif (!wallet_take($userid, 'money', MCC_CASE_BRIBE * case_level((int)$u['level']))) {
            $why = 'Nobody talks for less than ' . money_formatter(MCC_CASE_BRIBE * case_level((int)$u['level'])) . '.';
            return false;
        }
        $f['clues'][] = $clue;
        $db->exec('UPDATE `v4_case_files` SET `clues` = ?, `used` = ? WHERE `day` = ? AND `userid` = ?', [implode(',', $f['clues']), count($f['clues']), $day, $userid]);
        return true;
    });
    return $why;
}

/**
 * Accuse somebody, once. Returns ['status', 'money', 'exp', 'crystals', 'streak'], or why not. It is proved if the
 * clues uncovered leave nobody else.
 */
function case_accuse(int $userid, string $day, int $suspect): array|string
{
    global $db;
    if ($suspect < 0 || $suspect >= MCC_CASE_SUSPECTS) {
        return 'Point at somebody first.';
    }
    $case = case_of($day);
    $out = 'You have made your accusation. The District Attorney does not do seconds.';
    $db->attempt(function () use ($db, $userid, $day, $suspect, $case, &$out) {
        $f = case_lock($userid, $day);
        if ($f['status'] !== MCC_CASE_OPEN) {
            return false;
        }
        $u = $db->row('SELECT `level` FROM `users` WHERE `userid` = ?', [$userid]);
        $level = (int)$u['level'];
        $right = $suspect === $case['culprit'];
        $proved = $right && case_left(array_map(fn ($i) => $case['clues'][$i]['fact'], $f['clues']), $case['world']) === [$suspect];
        $out = ['status' => $proved ? MCC_CASE_PROVED : ($right ? MCC_CASE_GUESSED : MCC_CASE_WRONG), 'money' => $proved ? case_pay(count($f['clues']), $case['par'], $level) : ($right ? MCC_CASE_HUNCH * case_level($level) : 0),
            'exp' => 0, 'crystals' => 0, 'streak' => 0];
        $db->exec('UPDATE `v4_case_files` SET `status` = ?, `accused` = ?, `paid` = ?, `at` = ? WHERE `day` = ? AND `userid` = ?', [$out['status'], $suspect, $out['money'], time(), $day, $userid]);
        $db->run("INSERT IGNORE INTO `v4_case_streaks` (`userid`, `last`) VALUES (?, '2000-01-01')", [$userid]);
        if (!$right) {
            $db->exec('UPDATE `v4_case_streaks` SET `streak` = 0 WHERE `userid` = ?', [$userid]);
            return true;
        }
        $db->exec('UPDATE `v4_case_streaks` SET `streak` = IF(`last` = ?, `streak` + 1, 1), `best` = GREATEST(`best`, `streak`), `closed` = `closed` + 1, `last` = ? WHERE `userid` = ?', [date('Y-m-d', strtotime($day . ' -1 day')), $day, $userid]);
        $out['streak'] = (int)$db->value('SELECT `streak` FROM `v4_case_streaks` WHERE `userid` = ?', [$userid]);
        if ($proved) {
            $out['exp'] = (int)round(bonus_apply(($level + 1) ** 3 * 2.2 * MCC_CASE_EXP_PERCENT / 100, $userid, 'exp_gain'));
            $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$out['exp'], $userid]);
        }
        $out['crystals'] = $out['streak'] % MCC_CASE_STREAK_DAYS === 0 ? MCC_CASE_STREAK_CRYSTALS : 0;
        wallet_give($userid, 'money', $out['money']);
        wallet_give($userid, 'crystals', $out['crystals']);
        return true;
    });
    if (is_array($out) && $out['status'] !== MCC_CASE_WRONG) {
        progress_add($userid, 'cases');
        if (in_array($out['streak'], [10, 25, 50, 100, 200, 365], true)) {
            wire_post('event', $userid, "has named the right suspect {$out['streak']} days running");
        }
    }
    return $out;
}

/** The streak as it stands today: ['streak', 'best', 'closed']. A day missed ends it. */
function case_streak(int $userid): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_case_streaks` WHERE `userid` = ?', [$userid]);
    $alive = $r !== null && $r['last'] >= date('Y-m-d', strtotime('-1 day'));
    return ['streak' => $alive ? (int)$r['streak'] : 0, 'best' => (int)($r['best'] ?? 0), 'closed' => (int)($r['closed'] ?? 0)];
}

/** The sharpest solvers of a day: proved, fewest clues, then who got there first. */
function case_board(string $day): array
{
    global $db;
    return $db->all('SELECT `f`.`userid`, `f`.`used`, `f`.`at`, `u`.`username` FROM `v4_case_files` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`userid` WHERE `f`.`day` = ? AND `f`.`status` = ? ORDER BY `f`.`used`, `f`.`at`, `f`.`userid` LIMIT ' . MCC_CASE_SHOWN, [$day, MCC_CASE_PROVED]);
}

/** How a day went for everybody: [status => how many]. */
function case_tally(string $day): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `status`, COUNT(*) AS `n` FROM `v4_case_files` WHERE `day` = ? GROUP BY `status`', [$day]), 'n', 'status'));
}

/** A suspect's photograph: their hat and coat are the ones on their card, the rest is their own. */
function case_face(int $face, string $hat, string $coat): string
{
    $r = art_random($face);
    $skin = ['#E6C3A0', '#CFA07A', '#AC7752', '#83573B', '#5F4030', '#DDB391'][$r(0, 5)];
    $hair = ['#2A231D', '#5A3E29', '#8A6A42', '#9B9890', '#6E3A28'][$r(0, 4)];
    $cloth = ['grey' => '#8A9096', 'brown' => '#7C5534', 'black' => '#222226'][$coat];
    $o = "<path d='M0 0h96v104H0z' fill='#B9AF97'/><path d='M0 74h96v30H0z' fill='#A69C84'/><path d='M0 22h96M0 48h96M0 74h96' stroke='#9A9079' stroke-width='1.5'/>";
    $long = $r(0, 2) === 0;
    if ($long) {
        $o .= "<path d='M27 46q-5 32 4 40h34q9-8 4-40z' fill='{$hair}'/>";
    }
    $o .= "<path d='M6 104q2-26 28-30h28q26 4 28 30z' fill='{$cloth}'/><path d='M39 64h18v12l-9 9-9-9z' fill='{$skin}'/><path d='M39 67q9 8 18 0v5q-9 8-18 0z' opacity='.2'/>
<path d='M36 73l12 15 12-15 8 5-13 26H41L28 78z' fill='{$cloth}'/><path d='M36 73l12 15 12-15M28 78l13 26M68 78l-13 26' fill='none' stroke='#000' stroke-opacity='.4' stroke-width='2'/>
<path d='M31 44q0-18 17-18t17 18q0 27-17 29-17-2-17-29z' fill='{$skin}'/><path d='M48 26q17 0 17 18 0 27-17 29 9-14 0-47z' opacity='.12'/>";
    $o .= match ($r(0, 3)) {
        0 => "<circle cx='40' cy='50' r='6.5' fill='#EDE6D3' stroke='#26221C' stroke-width='1.8'/><circle cx='56' cy='50' r='6.5' fill='#EDE6D3' stroke='#26221C' stroke-width='1.8'/><path d='M46.5 50h3' stroke='#26221C' stroke-width='1.8'/><circle cx='41' cy='50' r='2' fill='#26221C'/><circle cx='57' cy='50' r='2' fill='#26221C'/>",
        1 => "<path d='M36 50h8M52 50h8' stroke='#26221C' stroke-width='2.6' stroke-linecap='round'/><path d='M35 44l9 2M61 44l-9 2' stroke='{$hair}' stroke-width='2.6' stroke-linecap='round'/>",
        default => "<circle cx='40' cy='50' r='2.4' fill='#26221C'/><circle cx='56' cy='50' r='2.4' fill='#26221C'/><path d='M35 44q5-3 9 0M52 44q5-3 9 0' fill='none' stroke='{$hair}' stroke-width='2.4' stroke-linecap='round'/>",
    };
    $o .= "<path d='M48 51l-3 8h5' fill='none' stroke='#26221C' stroke-opacity='.45' stroke-width='1.6'/>" . match ($r(0, 4)) {
        0 => "<path d='M37 62q11-8 22 0-11 4-22 0z' fill='{$hair}'/>",
        1 => "<path d='M31.5 52q2 21 16.5 21t16.5-21q-3 9-16.5 8t-16.5-8z' fill='{$hair}'/><path d='M43 65h10' stroke='#6A2E24' stroke-width='2'/>",
        2 => "<path d='M42 64q6 5 12-1' stroke='#6A2E24' stroke-width='2.2' fill='none' stroke-linecap='round'/>",
        3 => "<path d='M42 66q6-4 12 0' stroke='#6A2E24' stroke-width='2.2' fill='none' stroke-linecap='round'/>",
        default => "<path d='M42 65h12' stroke='#9C3B32' stroke-width='3' stroke-linecap='round'/>",
    };
    $o .= match ($hat) {
        'homburg' => "<path d='M16 38q32-9 64 0-8 6-32 6t-32-6z' fill='#33302C'/><path d='M29 37l2-22q8-7 17-2 9-5 17 2l2 22q-19-5-38 0z' fill='#33302C'/><path d='M29.5 32q18-5 37 0l.5 5q-19-5-38 0z' fill='#8C2F2A'/><path d='M48 14v10' stroke='#1E1C19' stroke-width='2'/>",
        'cap' => "<path d='M26 38q-2-20 22-20t23 14q0 5-3 7-20-7-42-1z' fill='#6D6A55'/><path d='M50 37q20-3 27 5-13 1-29-2z' fill='#514F3F'/><path d='M44 18l-4 18M56 19l3 17' stroke='#514F3F' stroke-width='1.6'/><circle cx='48' cy='18' r='2' fill='#514F3F'/>",
        default => $r(0, 4) === 0 && !$long ? "<path d='M31 46q-2-9 2-14-1 9 1 13zM65 46q2-9-2-14 1 9-1 13z' fill='{$hair}'/><path d='M40 30q5-3 10-2' stroke='#fff' stroke-opacity='.4' stroke-width='2' fill='none'/>"
            : ($r(0, 1) === 0 ? "<path d='M29 46q-3-26 19-26t19 26q-3-11-8-14-14 6-24 2-4 5-6 12z' fill='{$hair}'/>" : "<path d='M29 45q-2-28 24-26 18 3 14 26-3-10-9-13-10 3-20-2-6 6-9 15z' fill='{$hair}'/><path d='M40 21q8-7 20-1' stroke='{$hair}' stroke-width='5' fill='none'/>"),
    };
    return "<svg class='mug' viewBox='0 0 96 104' aria-hidden='true'>{$o}</svg>";
}
