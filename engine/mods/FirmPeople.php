<?php
declare(strict_types=1);

/**
 * LMCodes: the people a company hires who are not players. Each has a trade, a figure they think they are worth, a temper, a
 * habit, sooner or later a friend, and a habit in somebody else that they cannot bear. Nothing here touches the database: they
 * live in the company's own row, in st['hands'], so whatever locks and saves a company locks and saves its people. Who comes and goes is in FirmCrew.php,
 * what happens between them in FirmThreads.php, what they say in engine/firms/people.php, and how they look in FirmCrewView.php.
 *
 *   Places       a place at a post that no player holds is worked by one of them, or by a hired hand without a name, as it always was.
 *                A company whose owner never hires anybody by name runs exactly as before.
 *   Worth        a hired hand counts for 0.67. One of these is worth 0.60 as a beginner and never more than MCC_HAND_BEST, which is
 *                under the least a player can be (0.78): people who play are always worth more. Skill costs wages, so most of what a good
 *                one brings in goes out again in their envelope. tools/dev/staffers_sim.php plays years of it.
 *   Growing      they learn at work up to a ceiling of their own that no page shows; an interview can hint at it. School is quicker.
 *   Foreman      somebody who has served MCC_HAND_FORE_DAYS and can lead. Whether they can is something you find out.
 *   Feeling      moves a little each night towards what their life there is like: wages against worth, friends, the ones they cannot
 *                bear, the state of the crew, and what you did to them, which fades by half in MCC_HAND_FADE days and is written on their card.
 *   Away         when nobody has looked in for MCC_HAND_LEFT_ALONE days everything here stands still. Nobody loses a person by being on holiday.
 *
 * One of them: id, n name, s the number their face and past come from, p post, k skill, g its ceiling, w wage a day, t temper, h habit, x the habit they cannot bear,
 * l how well they lead, v how far out their own price is, m feeling, e tiredness, d the day they came, a and b (they were a years old on day b), f a friend's id,
 * o and y (off until day o, and why), mem [[day, what], ...], c pieces of their past told, kn what is known of them, q what came of asking.
 */
const MCC_HAND_BEST = 0.77;                // the most one of them can be worth. Under a player's least
const MCC_HAND_WAGE = [0.84, 0.0031];      // of the post's going rate: with no skill, and for each point of it
const MCC_HAND_FORE_PAY = 1.12;
const MCC_HAND_FORE_DAYS = 21;
const MCC_HAND_FORE_HELPS = 0.02;          // what a good foreman adds to everybody who is not a player
const MCC_HAND_EXTRA = 2;                  // people a company can keep beyond its places, to learn
const MCC_HAND_LEFT_ALONE = 8;
const MCC_HAND_FADE = 60;
const MCC_HAND_YEAR = 30;                  // days in which they grow a year older
const MCC_HAND_OLD = 65;
const MCC_HAND_BENCH = 4;                  // people waiting to be seen, and how many days they wait
const MCC_HAND_BENCH_DAYS = 3;
const MCC_HAND_ASKS = 2;                   // questions for each of them
const MCC_HAND_SCHOOL = [5, 4, 8];         // days, days' wages at the going rate, points of skill

/** What each habit is called, and what it does. */
const MCC_HAND_HABITS = [
    'drink' => ['Drinks', 'Ill more often, and the first to be looked at when something goes missing.'], 'cards' => ['Gambles', 'Always a little short. Will ask you for money.'], 'late' => ['Comes in late', 'Worth a little less for it.'],
    'talk' => ['Talks', 'Knows everything that goes on, and tells everybody. That includes inspectors.'], 'sing' => ['Sings', 'The crew are happier for it, apart from those who are not.'], 'moan' => ['Complains', 'Wears the others down a little.'],
    'neat' => ['Tidy', 'The place wears better.'], 'nap' => ['Sleeps', 'Worth a little less. Hardly ever tired.'],
];
const MCC_HAND_TEMPERS = ['even' => ['Even', 'What you see is what there is.'], 'hot' => ['Hot', 'Quarrels start here, and end here too.'], 'proud' => ['Proud', 'A kindness counts for more. So does an insult.'], 'soft' => ['Kind', 'Kindness goes a long way, and lasts.'], 'dry' => ['Dry', 'Hard to please and hard to hurt.']];
/** What a thing you did is worth to them, in points of feeling, on the day. */
const MCC_HAND_MEM = ['paid' => 18, 'blamed' => -22, 'forgave' => 26, 'accused' => -24, 'docked' => -14, 'raise' => 12, 'norise' => -10, 'deal' => 8, 'scab' => -16, 'heavy' => -26, 'broke' => -9, 'clock' => 20, 'visit' => 14, 'child' => 18, 'nochild' => -20, 'school' => 12, 'kept' => 14,
    'side' => 10, 'wrong' => -14, 'lent' => 12, 'nolent' => -8, 'party' => 9, 'shut' => -12, 'short' => -12, 'fore' => 16, 'nofore' => -20, 'stood' => 12, 'word' => 6, 'sold' => 6, 'law' => -6];

/** The words, read when somebody needs them. */
function firm_words(string $part = 'people'): array
{
    static $all = [];
    return $all[$part] ??= require dirname(__DIR__) . "/firms/{$part}.php";
}

/** One of several lines, always the same one for the same number. */
function firm_one_of(array $lines, int $n): mixed
{
    return $lines[crc32('line' . $n) % count($lines)];
}

// ---------------------------------------------------------------- somebody new

/** Somebody worked out from a number: the same person each time. They know nobody here yet, and you know nothing of them. */
function hand_new(int $seed, string $kind, int $day, string $post = ''): array
{
    $r = art_random($seed & 0x7fffffff);
    $r(0, 9);
    $pick = fn (array $from): mixed => $from[$r(0, count($from) - 1)];
    $w = firm_words();
    $age = $r(17, 60);
    $k = min(74, $r(14, 46) + intdiv($age, 4) + ($r(1, 100) <= 12 ? 14 : 0));
    $gift = max($k + 2, min(100, $r(48, 88) + ($r(1, 100) <= 18 ? 12 : 0) - intdiv(max(0, $age - 45), 2)));
    $habit = $pick(array_keys(MCC_HAND_HABITS));
    $lead = $r(0, 100);
    $h = ['id' => 0, 'n' => $pick($w['first']) . ' ' . $pick($w['last']), 's' => $seed & 0x7fffffff, 'p' => $post !== '' ? $post : $pick(array_keys(MCC_FIRMS[$kind]['posts'])), 'k' => (float)$k, 'g' => $gift, 'w' => 0, 't' => $pick(array_keys(MCC_HAND_TEMPERS)), 'h' => $habit,
        'x' => $pick(array_values(array_diff(array_keys(MCC_HAND_HABITS), [$habit]))), 'l' => intdiv($lead * $lead, 100), 'v' => $r(-7, 11), 'm' => 58.0, 'e' => 0, 'd' => $day, 'a' => $age, 'b' => $day, 'f' => 0, 'o' => 0, 'y' => '', 'mem' => [], 'c' => 0, 'kn' => []];
    $h['w'] = hand_asks($h, $kind);
    return $h;
}

/** What somebody that good is worth a day at that post, whatever they think themselves. */
function hand_fair(array $h, string $kind, bool $fore = false): int
{
    $n = MCC_FIRMS[$kind]['posts'][$h['p']][4] * (MCC_HAND_WAGE[0] + MCC_HAND_WAGE[1] * $h['k']) * ($fore ? MCC_HAND_FORE_PAY : 1);
    return (int)round($n, $n < 5000 ? -1 : -2);
}

/** And what they ask for. */
function hand_asks(array $h, string $kind): int
{
    $n = hand_fair($h, $kind) * (100 + $h['v']) / 100;
    return max(1, (int)round($n, $n < 5000 ? -1 : -2));
}

function hand_age(array $h, int $day): int
{
    return $h['a'] + intdiv(max(0, $day - $h['b']), MCC_HAND_YEAR);
}

// ---------------------------------------------------------------- who is where

/** Everybody hired by name. */
function firm_hands(array $f): array
{
    return $f['st']['hands'] ?? [];
}

/** Where one of them stands in the list, or null. */
function hand_at(array $f, int $id): ?int
{
    foreach (firm_hands($f) as $i => $h) {
        if ($h['id'] === $id) {
            return $i;
        }
    }
    return null;
}

function firm_hand(array $f, int $id): ?array
{
    $i = hand_at($f, $id);
    return $i === null ? null : $f['st']['hands'][$i];
}

/** The foreman, if there is one and they are in today. */
function firm_foreman(array $f): ?array
{
    return ($f['st']['fore'] ?? 0) > 0 ? firm_hand($f, (int)$f['st']['fore']) : null;
}

/** Whether these two can bear each other. */
function hands_clash(array $a, array $b): bool
{
    return $a['x'] === $b['h'] || $b['x'] === $a['h'];
}

/**
 * Who does what today: ['work' => [ids in a place], 'learn' => [ids with none], 'off' => [ids], 'free' => post => places worked by a hired hand
 * without a name]. $taken is post => how many players hold it: they come first, then the foreman.
 */
function firm_hands_today(array $f, array $taken): array
{
    $out = ['work' => [], 'learn' => [], 'off' => [], 'free' => []];
    $fore = (int)($f['st']['fore'] ?? 0);
    $by = [];
    foreach (firm_hands($f) as $h) {
        if ($h['o'] > 0) {
            $out['off'][] = $h['id'];
        } else {
            $by[$h['p']][] = $h;
        }
    }
    foreach (firm_places($f['kind'], (int)$f['size']) as $post => $n) {
        $free = max(0, $n - ($taken[$post] ?? 0));
        $here = $by[$post] ?? [];
        usort($here, fn (array $a, array $b): int => [$b['id'] === $fore, $b['k'], $a['id']] <=> [$a['id'] === $fore, $a['k'], $b['id']]);
        foreach ($here as $i => $h) {
            $out[$i < $free ? 'work' : 'learn'][] = $h['id'];
        }
        $out['free'][$post] = max(0, $free - count($here));
    }
    return $out;
}

/** What one of them is worth in a place. */
function hand_quality(array $h, bool $led = false): float
{
    $q = 0.60 + 0.17 * $h['k'] / 100 - (in_array($h['h'], ['late', 'nap'], true) ? 0.008 : 0) - max(0, $h['e'] - 60) * 0.0006 + ($h['m'] - 55) * 0.0002 + ($led ? MCC_HAND_FORE_HELPS : 0);
    return round(max(0.55, min(MCC_HAND_BEST, $q)), 3);
}

/** A foreman people listen to. */
function firm_led(array $f): bool
{
    $h = firm_foreman($f);
    return $h !== null && $h['o'] === 0 && $h['l'] >= 45;
}

/** All the places no player holds, as one sum for firm_crew(). On strike, whoever has a name is outside and few cross to stand in for them. */
function firm_hands_sum(array $f, array $taken): float
{
    $t = firm_hands_today($f, $taken);
    $strike = (int)($f['st']['strike'] ?? 0);
    $led = firm_led($f) && $strike === 0;
    $sum = 0.0;
    foreach (firm_hands($f) as $h) {
        $sum += in_array($h['id'], $t['work'], true) ? ($strike === 0 ? hand_quality($h, $led) : ($strike === 2 ? MCC_FIRM_HAND * 0.8 : 0)) : 0;
    }
    return $sum + array_sum($t['free']) * ($strike === 1 ? 0.45 : MCC_FIRM_HAND + ($led ? MCC_HAND_FORE_HELPS : 0));
}

/** And what those places cost for a day. */
function firm_hands_bill(array $f, array $taken): int
{
    $t = firm_hands_today($f, $taken);
    $strike = (int)($f['st']['strike'] ?? 0);
    $rate = fn (string $post): int => MCC_FIRMS[$f['kind']]['posts'][$post][4];
    $sum = 0;
    foreach ($t['free'] as $post => $n) {
        $sum += $n * $rate($post);
    }
    foreach (firm_hands($f) as $h) {
        $in = in_array($h['id'], $t['work'], true);
        if ($strike > 0) {
            $sum += $strike === 2 && $in ? (int)($rate($h['p']) * 1.5) : 0;
        } else {                                               // whoever is at home, or still learning, is on half pay
            $sum += $in ? $h['w'] : intdiv($h['w'], 2);
        }
    }
    return $sum;
}

/** Whether there is room for one more on the books. */
function firm_hands_room(array $f, int $players): int
{
    return max(0, array_sum(firm_places($f['kind'], (int)$f['size'])) - $players + MCC_HAND_EXTRA - count(firm_hands($f)));
}

// ---------------------------------------------------------------- how they feel

/** Something happens to one of them: $n points of feeling now, and perhaps a thing to remember. */
function hand_feel(array &$f, int $id, float $n, string $mem = '', int $day = 0): void
{
    $i = hand_at($f, $id);
    if ($i === null) {
        return;
    }
    $h = &$f['st']['hands'][$i];
    $n *= ['proud' => 1.3, 'soft' => $n > 0 ? 1.35 : 0.9, 'dry' => 0.6, 'hot' => $n < 0 ? 1.25 : 1][$h['t']] ?? 1;
    $h['m'] = round(max(0, min(100, $h['m'] + $n)), 1);
    if ($mem !== '' && isset(MCC_HAND_MEM[$mem])) {
        $day = $day > 0 ? $day : (int)$f['tended'];
        $h['mem'] = array_values(array_filter($h['mem'], fn (array $x): bool => $x[1] !== $mem));      // the last time is the one that counts
        $h['mem'][] = [$day, $mem];
        $h['mem'] = array_slice($h['mem'], -7);
    }
}

function hands_feel(array &$f, float $n, string $mem = '', array $but = []): void
{
    foreach (firm_hands($f) as $h) {
        if (!in_array($h['id'], $but, true)) {
            hand_feel($f, $h['id'], $n, $mem);
        }
    }
}

/** What is left of what you did to them. */
function hand_past_with_you(array $h, int $day): float
{
    $sum = 0.0;
    foreach ($h['mem'] as [$at, $what]) {
        $sum += (MCC_HAND_MEM[$what] ?? 0) * 0.5 ** (max(0, $day - $at) / MCC_HAND_FADE);
    }
    return max(-32, min(28, $sum));
}

/** Where their feeling is heading, and why: [what => points]. The card shows the largest of them. */
function hand_reasons(array $f, array $h, int $day): array
{
    $fore = firm_foreman($f);
    $am = $fore !== null && $fore['id'] === $h['id'];
    $out = ['pay' => max(-26, min(14, ($h['w'] / max(1, hand_fair($h, $f['kind'], $am)) - 1) * 140)), 'crew' => ((int)$f['morale'] - 50) * 0.2, 'you' => hand_past_with_you($h, $day), 'tired' => -max(0, $h['e'] - 55) * 0.4,
        'friend' => $h['f'] > 0 && firm_hand($f, $h['f']) !== null ? 7 : 0, 'boss' => $am || $fore === null ? 0 : ($fore['l'] >= 60 ? 5 : ($fore['l'] < 35 ? -9 : 0)), 'clash' => 0, 'song' => 0];
    foreach (firm_hands($f) as $o) {
        if ($o['id'] === $h['id']) {
            continue;
        }
        if ($h['x'] === $o['h']) {
            $out['clash'] -= $o['p'] === $h['p'] ? 11 : 3;
        }
        $out['song'] += $o['h'] === 'sing' && $h['x'] !== 'sing' ? 2 : ($o['h'] === 'moan' ? -2 : 0);
    }
    $out['clash'] = max(-20, $out['clash']);
    $out['song'] = max(-5, min(4, $out['song']));
    return $out;
}

/** How somebody is, in a word. */
function hand_mood_word(array $h): string
{
    return $h['m'] >= 80 ? 'would walk into a river for you' : ($h['m'] >= 65 ? 'glad to be here' : ($h['m'] >= 45 ? 'content' : ($h['m'] >= 30 ? 'has something on their mind' : ($h['m'] >= 16 ? 'unhappy' : 'about to walk out'))));
}

/** The average feeling, 55 with nobody there. */
function firm_hands_mood(array $f): float
{
    $all = array_column(firm_hands($f), 'm');
    return $all ? array_sum($all) / count($all) : 55.0;
}

// ---------------------------------------------------------------- coming and going

/** Take one of them off the books. They go on a list that FirmCrew.php writes down when the company is saved: they are somewhere, and may come back. $why: left, sacked, retired, poached, police. */
function firm_hand_goes(array &$f, int $id, string $why, int $day, int $to = 0, int $wage = 0): ?array
{
    $i = hand_at($f, $id);
    if ($i === null) {
        return null;
    }
    $h = $f['st']['hands'][$i];
    array_splice($f['st']['hands'], $i, 1);
    if ((int)($f['st']['fore'] ?? 0) === $id) {
        $f['st']['fore'] = 0;
    }
    foreach ($f['st']['hands'] as &$o) {
        if ($o['f'] === $id) {
            $o['f'] = 0;
            $o['m'] = round(max(0, $o['m'] - ($why === 'retired' ? 3 : 10)), 1);
        }
    }
    unset($o);
    $f['st']['gone'][] = [$h, $why, $day, $to, $wage];
    $f['st']['wall'] = array_slice([[$h['n'], $h['s'], $h['p'], max(1, $day - $h['d']), $why, $day], ...($f['st']['wall'] ?? [])], 0, 9);
    return $h;
}

/** Send somebody home for some days. $why: ill, hurt, rest, school. */
function hand_off(array &$f, int $id, int $days, string $why, int $day): void
{
    $i = hand_at($f, $id);
    if ($i !== null) {
        $f['st']['hands'][$i]['o'] = $day + $days;
        $f['st']['hands'][$i]['y'] = $why;
    }
}

/** Give a pair of friends to each other. */
function hands_befriend(array &$f, int $a, int $b): void
{
    [$i, $j] = [hand_at($f, $a), hand_at($f, $b)];
    if ($i !== null && $j !== null && $i !== $j) {
        foreach ($f['st']['hands'] as &$o) {
            $o['f'] = in_array($o['f'], [$a, $b], true) ? 0 : $o['f'];
        }
        unset($o);
        $f['st']['hands'][$i]['f'] = $b;
        $f['st']['hands'][$j]['f'] = $a;
    }
}

/** One night in the lives of everybody there. $taken is post => players in it. */
function firm_hands_night(array &$f, array $taken, int $day, array &$notes): void
{
    if (!firm_hands($f) || $day - (int)$f['tended'] >= MCC_HAND_LEFT_ALONE) {
        return;
    }
    $today = firm_hands_today($f, $taken);
    $strike = (int)($f['st']['strike'] ?? 0) > 0;
    $led = firm_led($f);
    $fore = (int)($f['st']['fore'] ?? 0);
    $short = (int)($f['st']['short'] ?? 0) > 0;
    $busy = array_filter([(int)($f['st']['thread']['who'] ?? 0), (int)($f['st']['thread']['other'] ?? 0)]);
    $sunday = firm_dow($day) === 7;
    foreach ($f['st']['hands'] as $i => &$h) {
        $first = explode(' ', $h['n'])[0];
        $works = in_array($h['id'], $today['work'], true);
        if ($h['o'] > 0) {
            $h['e'] = max(0, $h['e'] - 14);
            if ($h['o'] <= $day) {
                if ($h['y'] === 'school') {
                    $h['k'] = min((float)$h['g'], $h['k'] + MCC_HAND_SCHOOL[2]);
                    $notes[] = "{$h['n']} is back from school, and keeps saying \"in principle\".";
                } elseif ($h['y'] !== 'rest') {
                    $notes[] = "{$h['n']} is back at work" . ($h['y'] === 'hurt' ? ', with a limp and a good story.' : ', thinner.');
                }
                [$h['o'], $h['y']] = [0, ''];
            }
        } elseif (!$strike) {
            $h['k'] = round(min((float)$h['g'], $h['k'] + 0.32 * max(0, 1 - $h['k'] / ($h['g'] + 3)) * [0.7, 1, 1.4][(int)$f['train']] * ($works ? 1 : ($led ? 2.4 : 1.6))), 2);
            $h['e'] = max(0, min(100, $h['e'] + ($works ? random_int(1, 2) : 0) - ($sunday ? ($h['h'] === 'nap' ? 10 : 7) : 0)));
            if (firm_chance(0.22 + max(0, $h['e'] - 45) * 0.035 + ($h['h'] === 'drink' ? 0.2 : 0))) {
                $h['o'] = $day + random_int(2, 5);
                $h['y'] = 'ill';
                $notes[] = "{$first} has sent word. " . firm_one_of(['A fever.', 'Something with the chest.', 'The stomach. They went into detail.', 'Their back has gone. It went without them.', 'A tooth.'], $day + $h['id']) . ' Home until ' . firm_date($h['o'] + 1, 'l') . ', on half pay.';
            } elseif ($led && $h['e'] > 68 && $h['id'] !== $fore && !array_filter(array_column($f['st']['hands'], 'y'), fn (string $y): bool => $y === 'rest')) {
                $h['o'] = $day + 4;
                $h['y'] = 'rest';
                $notes[] = firm_foreman($f)['n'] . " looked at {$h['n']} and sent them home for a few days.";
            }
        }
        $aim = max(2, min(97, 55 + array_sum(hand_reasons($f, $h, $day)) - ($works || $h['o'] > 0 ? 0 : ($h['k'] < 40 ? 0 : 9)) - ($short ? 14 : 0)));
        $h['m'] = round(max(0, min(100, $h['m'] + ($aim - $h['m']) * 0.08 + ($h['t'] === 'hot' ? firm_swing() : 0))), 1);
        if (!in_array('h', $h['kn'], true) && $day - $h['d'] >= 10) {               // ten days beside somebody is enough
            $h['kn'][] = 'h';
        }
    }
    unset($h);
    // friends are made slowly
    $alone = array_values(array_filter($f['st']['hands'], fn (array $h): bool => $h['f'] === 0 && $h['o'] === 0 && $day - $h['d'] > 9));
    if (count($alone) > 1 && firm_chance(5)) {
        shuffle($alone);
        [$a, $b] = $alone;
        if (!hands_clash($a, $b)) {
            hands_befriend($f, $a['id'], $b['id']);
            $notes[] = firm_one_of(["{$a['n']} and {$b['n']} have started walking home the same way. It is not the shortest way for either of them.", "{$a['n']} has been keeping a seat for {$b['n']}.", "{$a['n']} and {$b['n']} turned out to have had the same landlord. That did it."], $day);
        }
    }
    // and somebody who has had enough goes, with nobody's leave
    foreach ($strike ? [] : firm_hands($f) as $h) {
        if ($h['m'] < 15 && $day - $h['d'] > 10 && !in_array($h['id'], $busy, true) && firm_chance(9)) {
            firm_hand_goes($f, $h['id'], 'left', $day);
            $notes[] = "{$h['n']} hung up their coat, looked at it, and took it down again. They have gone.";
            break;
        }
    }
    if ($h = firm_foreman($f)) {
        if ($day - (int)($f['st']['fore_day'] ?? 0) === 7) {
            $notes[] = $h['l'] >= 60 ? "A week with {$h['n']} as foreman. Things start on time. Nobody can say how it is done." : ($h['l'] >= 35 ? "A week with {$h['n']} as foreman. It is much as it was, with keys." : "A week with {$h['n']} as foreman. People have begun to do what they say, slowly, and exactly.");
        }
    }
    foreach ($f['st']['letters'] ?? [] as $i => [$at, $name, $n]) {                // from people who went home for good
        if ($day >= $at) {
            unset($f['st']['letters'][$i]);
            $f['st']['letters'] = array_values($f['st']['letters']);
            $f['morale'] = min(100, (int)$f['morale'] + 3);
            $notes[] = "A letter from {$name}. " . firm_words('threads')['letters'][$n % count(firm_words('threads')['letters'])];
            break;
        }
    }
    $f['st']['heard'] = [];                                      // what will be going round in the morning
    foreach (hands_heard($f, $day + 1) as [$i, $line]) {
        $f['st']['heard'][] = $line;
        $f['st']['had_heard'] = array_slice([$i, ...($f['st']['had_heard'] ?? [])], 0, 40);
    }
    $mood = firm_hands_mood($f) - 55;
    if (firm_chance(abs($mood) * 1.6)) {
        $f['morale'] = max(0, min(100, (int)$f['morale'] + ($mood > 0 ? 1 : -1)));
    }
    if ($sunday && in_array('neat', array_column(firm_hands($f), 'h'), true)) {
        $f['cond'] = min(1000, (int)$f['cond'] + 2);
    }
}

// ---------------------------------------------------------------- what is said

/** What somebody answers to a question, as plain text. */
function hand_answer(array $h, string $ask): string
{
    $w = firm_words();
    $s = $h['s'];
    $band = fn (float $n, array $steps): int => count(array_filter($steps, fn (int $x): bool => $n >= $x));
    return match ($ask) {
        'work' => firm_one_of($w['work'][$band($h['k'], [30, 45, 60, 75])], $s) . ' ' . ($h['g'] - $h['k'] > 28 ? firm_one_of($w['more'], $s + 1) : ($h['g'] - $h['k'] < 9 ? firm_one_of($w['full'], $s + 1) : '')),
        'left' => firm_one_of($w['left'][$h['h']], $s), 'who' => firm_one_of($w['who'][$h['x']], $s), 'lead' => firm_one_of($w['lead'][$band($h['l'], [35, 60, 80])], $s),
        'worth' => firm_one_of($w['worth'][$h['v'] > 3 ? 'high' : ($h['v'] < -2 ? 'low' : 'fair')], $s), 'home' => firm_one_of($w['home'][$h['t']], $s), default => '',
    };
}

/** What an answer lets you write down about them. */
const MCC_HAND_LEARN = ['work' => 'k', 'left' => 'h', 'who' => 'x', 'lead' => 'l', 'worth' => 'v', 'home' => 't'];

/** The pieces of somebody's past, five of them, always the same. */
function hand_past(array $h): array
{
    $all = firm_words()['past'];
    $r = art_random($h['s'] ^ 0x51ed27);
    $r(0, 9);
    $out = [];
    while (count($out) < 5) {
        $out[$r(0, count($all) - 1)] = true;
    }
    return array_map(fn (int $i): string => $all[$i], array_keys($out));
}

/** What was heard about the place on a day: up to $n lines, [which, text]. None of the last forty comes round again. */
function hands_heard(array $f, int $day, int $n = 2): array
{
    $hands = array_values(array_filter(firm_hands($f), fn (array $h): bool => $h['o'] === 0));
    if (!$hands || (int)($f['st']['strike'] ?? 0) > 0) {
        return [];
    }
    $fore = (int)($f['st']['fore'] ?? 0);
    $had = $f['st']['had_heard'] ?? [];
    $out = $used = [];
    foreach (firm_words()['heard'] as $i => [$when, $text]) {
        if (in_array($i, $had, true)) {
            continue;
        }
        $who = [];
        foreach ($hands as $j => $h) {
            $any = count($hands) > 1 ? $hands[($j + 1 + $i % (count($hands) - 1)) % count($hands)] : null;
            if ($when === 'pair') {
                $with = $h['f'] > 0 ? firm_hand($f, $h['f']) : null;
            } elseif ($when === 'cross') {
                $with = array_values(array_filter($hands, fn (array $o): bool => $o['id'] !== $h['id'] && $h['x'] === $o['h']))[0] ?? null;
            } else {
                $with = $when === 'two' || str_contains($text, '{b}') ? $any : $h;
            }
            $fits = match ($when) {
                'any', 'pair', 'cross', 'two' => true, 'happy' => $h['m'] >= 66, 'sore' => $h['m'] < 38, 'tired' => $h['e'] > 50, 'new' => $day - $h['d'] < 12, 'old' => $day - $h['d'] > 90, 'fore' => $h['id'] === $fore && $h['l'] >= 45, default => $h['h'] === $when || $h['t'] === $when,
            };
            if ($fits && $with !== null) {
                $who[] = [$h, $with];
            }
        }
        if ($who) {
            $lines[] = [crc32("{$f['id']}|{$day}|{$i}") % 1000 + ($when === 'any' ? 400 : 0), $i, $text, $who];       // what is true of them in particular comes first, mostly
        }
    }
    $lines ??= [];
    sort($lines);
    foreach ($lines as [, $i, $text, $who]) {
        $who = array_values(array_filter($who, fn (array $p): bool => !isset($used[$p[0]['id']])));
        if ($who) {
            [$a, $b] = $who[crc32("{$day}|{$i}") % count($who)];
            $used[$a['id']] = true;
            $out[] = [$i, strtr($text, ['{a}' => explode(' ', $a['n'])[0], '{b}' => explode(' ', $b['n'])[0]])];
        }
        if (count($out) >= $n) {
            break;
        }
    }
    return $out;
}
