<?php
declare(strict_types=1);

/**
 * LMCodes: the rest of a working life. Careers.php has the shift, the money and the ladder; this has the people, the story, the
 * direction a trade divides into, the piece of work shown on the day, and what is written about somebody when they go.
 *
 * Five people work at every firm (engine/careers/people.php), by the part they play. Each has an opinion of a player, 0 to 100, which
 * moves with what the player does on a shift, by as much as the page says, and stays when they leave. From a mark on it is worth something,
 * small and written beside their name (MCC_CAREER_FOLK). None of it adds money of its own: it saves a poor shift, or helps on the day.
 *
 * A story runs through each trade: eight parts, one every third shift. What is done in a part leans to one of three ends, and the most
 * leaned to is who has the keys afterwards: they are who the player asks from then on, with a temper of their own. The firm remembers
 * who settled it and how, and the next player's story starts from there, leaning that way a little.
 *
 * Players at the same firm can do a shift beside each other and put in a word: a point of standing or a few on a chance, once a day,
 * and never at anybody's cost. Nothing here moves money between accounts.
 */

/** The part => [the opinion from which it is worth something, what for, in words]. The rival's works both ways: see career_rival(). */
const MCC_CAREER_FOLK = [
    'pal' => [70, 'Covers for you: once a week a poor shift goes down as a fair one'],
    'rival' => [65, 'Would not try too hard against you: his piece is 15 weaker'],
    'thief' => [70, 'Looks out for you: an offer is 8 points less likely to come out'],
    'old' => [70, 'Has a word with the boss: 4 points when you ask to go up'],
    'kid' => [70, 'Holds the other end: your piece of work grows by 5 more each shift'],
];
const MCC_CAREER_FOLK_START = ['pal' => 55, 'rival' => 45, 'thief' => 50, 'old' => 50, 'kid' => 55];
const MCC_CAREER_RIVAL_SORE = 30;          // an opinion at or under this, and the rival's piece is 15 better
/** The two directions a trade divides into at its middle rung: [name, perk kind, size, in words]. What happens there is in engine/careers/trades/. */
const MCC_CAREER_FORKS = [
    'docks' => ['a' => ['Crane driver', 'job_pay', 2, 'on your wages'], 'b' => ['Union hand', 'jail_time', 3, 'less time in jail']],
    'door' => ['a' => ['Head of the rope', 'mug_pay', 3, 'more from muggings'], 'b' => ['Walks the floor', 'crime_pay', 2, 'more from crimes']],
    'press' => ['a' => ['Crime desk', 'crime_success', 1, 'on the chance of a crime'], 'b' => ['Society page', 'heist_pay', 2, 'more from heists']],
    'garage' => ['a' => ['Engine room', 'gym_gain', 1, 'more from the gym'], 'b' => ['Body shop', 'jail_time', 3, 'less time in jail']],
    'ward' => ['a' => ['The table', 'fight_guard', 1, 'better guard in a fight'], 'b' => ['Out on the van', 'hospital_time', 3, 'less time in hospital']],
    'office' => ['a' => ['Records', 'jail_time', 3, 'less time in jail'], 'b' => ['The corridors', 'heist_pay', 2, 'more from heists']],
    'stage' => ['a' => ['On the boards', 'mug_pay', 3, 'more from muggings'], 'b' => ['Behind it', 'heist_pay', 2, 'more from heists']],
    'tables' => ['a' => ['The wheel', 'crime_pay', 2, 'more from crimes'], 'b' => ['The cage', 'job_pay', 2, 'on your wages']],
    'pit' => ['a' => ['The face', 'gym_gain', 1, 'more from the gym'], 'b' => ['Lamps and rescue', 'fight_guard', 1, 'better guard in a fight']],
];
const MCC_CAREER_TOLD = 66;                // scenes remembered, so that none comes back inside a month of shifts
const MCC_CAREER_TALE = [3, 3, 8];         // shifts at a firm before its story starts, shifts between two parts, parts
const MCC_CAREER_PIECE = [5 => 34, 3 => 26, 1 => 18, -9 => 6];         // what a shift adds to the piece being made, by how the shift went (as MCC_CAREER_MARKS)
const MCC_CAREER_SHOWN = [-6, 8];          // the least and the most that a piece of work can do to the chance of a yes
const MCC_CAREER_WORD = [3, 2];            // points for a word from another player, and how many count
const MCC_CAREER_POACH = [8, 65, 14, 8];   // shifts there, standing, days since the last card, and one shift in this many brings one
const MCC_CAREER_POACH_SHOW = [60, 8];     // the chance that showing the card to the boss helps, and the standing it moves either way
/** How a job can end => [what the reference says of it, standing it adds at the next firm]. */
const MCC_CAREER_LEFT = ['well' => ['Left well', 8], 'poached' => ['Poached', 4], 'plain' => ['Walked out', 0], 'cold' => ['Left under a cloud', -5], 'sacked' => ['Sacked', -8]];

/** The book of one trade: 'happens', 'offers', 'forks', 'first', 'pieces', 'story'. */
function career_trade_book(string $trade): array
{
    static $books = [];
    return $books[$trade] ??= (function () use ($trade): array {
        $first = career_book()[$trade] ?? career_book()['office'];
        $more = require dirname(__DIR__) . '/careers/trades/' . (isset(MCC_CAREERS[$trade]) ? $trade : 'office') . '.php';
        $more['happens'] = array_merge($first['happens'], $more['happens']);          // the old ones keep their numbers: a shift may be half done
        return ['offers' => $first['offers']] + $more;
    })();
}

/** What can happen in any trade. */
function career_shared(): array
{
    static $book = null;
    return $book ??= require dirname(__DIR__) . '/careers/together.php';
}

/** Who works at a firm: [part => ['name', 'short', 'face', 'line']], as plain text. A firm that staff made gets one of three spare sets. */
function career_cast(array $job): array
{
    static $all = null;
    $all ??= require dirname(__DIR__) . '/careers/people.php';
    $five = $all[$job['jNAME']] ?? $all[''][(int)$job['jID'] % count($all[''])];
    return array_map(fn (array $p): array => ['name' => $p[0], 'short' => $p[1], 'face' => MCC_CAREER_FACES + $p[2], 'line' => $p[3]], $five);
}

/** {pal} and the rest become names. Still plain text. $more adds words of its own. */
function career_words(string $text, array $job, array $more = []): string
{
    $boss = (string)$job['jOWNER'] !== '' ? (string)$job['jOWNER'] : 'the boss';
    $in = ['{boss}' => $boss, '{firm}' => (string)$job['jNAME']];
    foreach (career_cast($job) as $part => $p) {
        $in['{' . $part . '}'] = $p['short'];
    }
    foreach ($more as $k => $v) {
        $in['{' . $k . '}'] = (string)$v;
    }
    $text = strtr($text, $in);
    return $boss === 'the boss' ? (string)preg_replace('/(^|[.:?!] )the boss\b/', '$1The boss', $text) : $text;
}

// ---------------------------------------------------------------- what somebody has been through at one firm

/** Their row for a firm, with 'folk' as an array. One that is missing is made up here, and written with the first change. With a $trade, $tale becomes where they are in its story: see career_tale(). One query. */
function career_life(int $userid, int $job, int $shifts = 0, string $trade = '', ?array &$tale = null): array
{
    global $db;
    $all = $db->row('SELECT `l`.*, `t`.`trade` AS `t_trade`, `t`.`job` AS `t_job`, `t`.`part` AS `t_part`, `t`.`due` AS `t_due`, `t`.`a` AS `t_a`, `t`.`b` AS `t_b`, `t`.`c` AS `t_c`, `t`.`before` AS `t_before`, `t`.`ended` AS `t_ended`, `u`.`username` AS `t_who`
                     FROM (SELECT ? AS `who`) AS `w` LEFT JOIN `v4_career_life` AS `l` ON `l`.`userid` = `w`.`who` AND `l`.`job` = ? LEFT JOIN `v4_career_tale` AS `t` ON `t`.`userid` = `w`.`who` AND `t`.`trade` = ?
                     LEFT JOIN `users` AS `u` ON `u`.`userid` = `t`.`before_by`', [$userid, $job, $trade]);
    $r = $t = [];
    foreach ($all as $k => $v) {
        str_starts_with($k, 't_') ? $t[substr($k, 2)] = $v : $r[$k] = $v;
    }
    $tale = $t['trade'] === null || ($t['ended'] === '' && (int)$t['job'] !== $job) ? null : $t;
    if ($r['userid'] === null) {
        $r = ['userid' => $userid, 'job' => $job, 'folk' => '', 'since' => 0, 'shifts' => min(99, $shifts), 'piece' => 0, 'quality' => 0, 'good' => '', 'bad' => '', 'covered' => 0, 'poach' => 0];
    }
    $r['folk'] = array_map('intval', array_intersect_key((array)json_decode((string)$r['folk'], true), MCC_CAREER_FOLK_START)) + MCC_CAREER_FOLK_START;
    return $r;
}

function career_life_save(array $l): void
{
    global $db;
    $l['folk'] = json_encode($l['folk']);
    $keep = ['folk', 'since', 'shifts', 'piece', 'quality', 'good', 'bad', 'covered', 'poach'];
    $values = array_map(fn (string $k): mixed => $l[$k], $keep);
    $db->run('INSERT INTO `v4_career_life` (`userid`, `job`, `' . implode('`, `', $keep) . '`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn (string $k): string => "`{$k}` = ?", $keep)), [$l['userid'], $l['job'], ...$values, ...$values]);
}

/** The first day at a firm, inside job_join()'s lock: a fresh count, and the same people. */
function career_life_start(int $userid, int $job): void
{
    career_life_save(['since' => career_day(), 'shifts' => 0, 'piece' => 0, 'quality' => 0, 'good' => '', 'bad' => '', 'poach' => career_day()] + career_life($userid, $job));
}

/** 'pal+6 rival-4 @a@a' as [[part => points], 'aa']. */
function career_effects(string $text): array
{
    preg_match_all('/([a-z]+)([+-]\d+)/', $text, $m, PREG_SET_ORDER);
    preg_match_all('/@([abc])/', $text, $l);
    return [array_column(array_map(fn (array $x): array => [$x[1], (int)$x[2]], $m), 1, 0), implode('', $l[1])];
}

/** What somebody makes of the player, in a word. */
function career_feels(int $n): string
{
    return $n >= 85 ? 'Would lie for you' : ($n >= 70 ? 'Likes you' : ($n >= 45 ? 'Knows you' : ($n > MCC_CAREER_RIVAL_SORE ? 'Is not sure of you' : 'Would trip you up')));
}

/** Whether somebody's opinion is worth what MCC_CAREER_FOLK says. */
function career_has(array $me, string $part): bool
{
    return $me['life']['folk'][$part] >= MCC_CAREER_FOLK[$part][0];
}

// ---------------------------------------------------------------- the story

/** Where somebody is in their trade's story, or null before it has begun. One that was left half way at another firm of the trade starts again. */
function career_tale(int $userid, string $trade, int $job): ?array
{
    career_life($userid, $job, 0, $trade, $tale);
    return $tale;
}

/** The part that is due now, or null. */
function career_tale_due(array $me): ?int
{
    $t = $me['tale'];
    if ($t === null) {
        return (int)$me['life']['shifts'] >= MCC_CAREER_TALE[0] ? 0 : null;
    }
    return $t['ended'] === '' && (int)$t['part'] < MCC_CAREER_TALE[2] && (int)$me['c']['total'] >= (int)$t['due'] ? (int)$t['part'] : null;
}

/** Which way it is going: 'a', 'b' or 'c', or '' while nothing leads. */
function career_leads(array $t): string
{
    $n = ['a' => (int)$t['a'], 'b' => (int)$t['b'], 'c' => (int)$t['c']];
    arsort($n);
    $k = array_keys($n);
    return $n[$k[0]] > $n[$k[1]] ? $k[0] : '';
}

/** The first part, inside the lock: the firm's last settlement is written down, so that it stays theirs whatever anybody does meanwhile. */
function career_tale_begin(array $me): array
{
    global $db;
    $h = $db->row('SELECT `how`, `userid` FROM `v4_career_house` WHERE `job` = ?', [$me['job']]);
    $how = $h !== null && (int)$h['userid'] !== (int)$me['userid'] ? (string)$h['how'] : '';
    $lean = ['a' => 0, 'b' => 0, 'c' => 0];
    if ($how !== '') {
        $lean[$how] = 2;
    }
    $db->run("REPLACE INTO `v4_career_tale` (`userid`, `trade`, `job`, `part`, `due`, `a`, `b`, `c`, `before`, `before_by`) VALUES (?, ?, ?, 0, ?, ?, ?, ?, ?, ?)",
        [$me['userid'], $me['trade'], $me['job'], $me['c']['total'], $lean['a'], $lean['b'], $lean['c'], $how, $how !== '' ? $h['userid'] : 0]);
    return career_tale((int)$me['userid'], $me['trade'], (int)$me['job']);
}

/** One part is dealt with, inside the lock. Returns null, or how it ends: ['how', 'text', 'runs']. */
function career_tale_step(array $me, int $way, string $lean, bool $won): ?array
{
    global $db;
    $t = $me['tale'];
    foreach (str_split($lean) as $l) {
        $t[$l] = (int)$t[$l] + ($won ? 2 : 1);
    }
    $part = (int)$t['part'] + 1;
    $end = $part >= MCC_CAREER_TALE[2] ? (career_leads($t) ?: (substr($lean, -1) ?: 'a')) : '';
    $db->run('UPDATE `v4_career_tale` SET `part` = ?, `due` = ?, `a` = ?, `b` = ?, `c` = ?, `steps` = CONCAT(`steps`, ?), `ended` = ?, `ended_day` = ? WHERE `userid` = ? AND `trade` = ?',
        [$part, (int)$me['c']['total'] + MCC_CAREER_TALE[1] - 1, $t['a'], $t['b'], $t['c'], $way . ($won ? '+' : '-'), $end, $end !== '' ? career_day() : 0, $me['userid'], $me['trade']]);
    if ($end === '') {
        return null;
    }
    $db->run('INSERT INTO `v4_career_house` (`job`, `how`, `userid`, `day`, `times`) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE `how` = VALUES(`how`), `userid` = VALUES(`userid`), `day` = VALUES(`day`), `times` = `times` + 1',
        [$me['job'], $end, $me['userid'], career_day()]);
    [$runs, , $text] = career_trade_book($me['trade'])['story']['ends'][$end];
    $keys = $runs === '' ? career_boss($me['j'])['name'] : career_cast($me['j'])[$runs]['name'];
    wire_post('event', (int)$me['userid'], 'has settled an old story at ' . $me['j']['jNAME'] . ($keys !== '' ? ". {$keys} has the keys now" : ''));
    if (in_array($runs, ['pal', 'old', 'kid'], true)) {
        living_deed((int)$me['userid'], 'stood', 1, (string)$me['j']['jNAME']);
    }
    return ['how' => $end, 'text' => career_words($text, $me['j']), 'runs' => $runs];
}

/** The text of a part as the player reads it: who settled it last and how it is going are put in here. */
function career_tale_text(array $me, int $part, ?array $t): string
{
    $s = career_trade_book($me['trade'])['story'];
    $text = $s['parts'][$part][0];
    if ($part === 0 && $t !== null && $t['before'] !== '') {
        $text = $s['before'][$t['before']] . ' ' . $text;
    }
    $lead = $t === null ? '' : career_leads($t);
    return career_words(str_replace('{lead} ', $lead === '' ? '' : $s['lead'][$lead] . ' ', str_replace(' {lead}"', '"', preg_replace('/ \{lead\}$/', $lead === '' ? '' : ' ' . addcslashes($s['lead'][$lead], '\\$'), $text))), $me['j'], ['who' => $t['who'] ?? 'somebody']);
}

/** Who has the keys: ['name', 'temper', 'face', 'role']. The boss, until a story here has ended another way for this player. */
function career_head(array $me): array
{
    $b = career_boss($me['j']) + ['role' => ''];
    $t = $me['tale'] ?? null;
    if ($t === null || $t['ended'] === '' || (int)$t['job'] !== (int)$me['job']) {
        return $b;
    }
    [$role, $temper] = career_trade_book($me['trade'])['story']['ends'][$t['ended']];
    $p = $role === '' ? null : career_cast($me['j'])[$role];
    return $p === null ? ['temper' => $temper] + $b : ['name' => $p['name'], 'temper' => $temper, 'face' => $p['face'], 'role' => $role];
}

// ---------------------------------------------------------------- choosing what happens

/** The two scenes of a new shift: ['what' => [key, key], 'mate' => a player or 0, 'told' => the list to keep]. */
function career_plan(array $me): array
{
    global $db;
    $c = $me['c'];
    $told = $c['told'] === '' ? [] : explode(',', $c['told']);
    $book = career_trade_book($me['trade']);
    $no = array_search($me['trade'], array_keys(MCC_CAREERS), true);
    $mark = fn (int|string $k): string => is_int($k) || $k[0] === 'a' || $k[0] === 'b' ? "{$no}{$k}" : $k;      // a trade's own are told apart by the trade
    $pick = function (array $keys) use (&$told, $mark): int|string|null {
        $new = array_values(array_filter($keys, fn (int|string $k): bool => !in_array($mark($k), $told, true)));
        if (!$new) {
            return null;
        }
        $k = $new[random_int(0, count($new) - 1)];
        $told[] = $mark($k);
        return $k;
    };
    $trade = range(0, count($book['happens']) - 1);
    $own = $c['way'] === '' ? [] : array_map(fn (int $i): string => $c['way'] . $i, range(0, count($book['forks'][$c['way']]['happens']) - 1));
    $folk = array_map(fn (int $i): string => "p{$i}", range(0, count(career_shared()['folk']) - 1));
    if ((int)$c['total'] < MCC_CAREER_FREE && (int)$c['here'] < MCC_CAREER_FREE) {          // somebody's first days: the trade's own welcome, then the shared ones
        return ['what' => ['f' . (int)$c['total'], $pick(array_slice($trade, 0, 5)) ?? 0], 'mate' => 0, 'told' => $told];
    }
    $mate = (int)$db->value("SELECT `m`.`mate` FROM `v4_career_mates` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`mate` AND `u`.`job` = `m`.`job` WHERE `m`.`day` = ? AND `m`.`userid` = ? AND `m`.`kind` = 'with' AND `m`.`job` = ? AND `m`.`used` = 0", [career_day(), $me['userid'], $me['job']], 0);
    $first = $mate > 0 ? $pick(array_map(fn (int $i): string => "m{$i}", range(0, count(career_shared()['mates']) - 1))) ?? 'm' . random_int(0, count(career_shared()['mates']) - 1)
        : ($own && random_int(1, 5) <= 2 ? $pick($own) : null) ?? $pick([...$trade, ...$own]) ?? $pick($folk);
    $part = career_tale_due($me);
    $second = $part !== null ? "s{$part}" : $pick($folk) ?? $pick([...$trade, ...$own]);
    // everything has been told: start again with what was told longest ago (a trade that has been cut down by hand)
    return ['what' => [$first ?? $trade[random_int(0, count($trade) - 1)], $second ?? $folk[random_int(0, count($folk) - 1)]], 'mate' => $mate, 'told' => array_slice($told, -MCC_CAREER_TOLD)];
}

/** What a key stands for: [text, ways, whose it is]. Anything the book no longer has is its first scene. */
function career_told(array $me, int|string $key): array
{
    $book = career_trade_book($me['trade']);
    if (is_int($key) || ctype_digit($key)) {
        return $book['happens'][(int)$key] ?? $book['happens'][0];
    }
    $n = (int)substr($key, 1);
    return match ($key[0]) {
        'f' => $n === 0 ? $book['first'] : career_shared()['first'][$n - 1] ?? $book['first'],
        'a', 'b' => $book['forks'][$key[0]]['happens'][$n] ?? $book['happens'][0],
        'p' => career_shared()['folk'][$n] ?? $book['happens'][0],
        'm' => career_shared()['mates'][$n] ?? $book['happens'][0],
        's' => $book['story']['parts'][$n] ?? $book['happens'][0],
        default => $book['happens'][0],
    };
}

/** An ask at the end of a shift, from the trade's two or the shared ones, not one of the last few. Adds itself to what has been told. */
function career_offer_pick(array $me, array &$told): int|string
{
    $all = [...array_keys(career_trade_book($me['trade'])['offers']), ...array_map(fn (int $i): string => "x{$i}", array_keys(career_shared()['offers']))];
    $new = array_values(array_filter($all, fn (int|string $k): bool => !in_array("o{$k}", $told, true))) ?: $all;
    $k = $new[random_int(0, count($new) - 1)];
    $told[] = "o{$k}";
    return $k;
}

// ---------------------------------------------------------------- the direction

function career_fork_name(string $trade, string $way): string
{
    return MCC_CAREER_FORKS[$trade][$way][0] ?? '';
}

/** "+1 on the chance of a crime", "2% on your wages". */
function career_fork_text(string $trade, string $way): string
{
    [, $kind, $n, $words] = MCC_CAREER_FORKS[$trade][$way] ?? ['', '', 0, ''];
    return $n === 0 ? '' : ($kind === 'crime_success' ? "+{$n} {$words}" : "{$n}% {$words}");
}

/** Take one of the two directions, once: it holds for as long as they keep the job. */
function career_fork(int $userid, string $way): array|string
{
    return career_do($userid, function (array $me) use ($userid, $way): array|string {
        global $db;
        if ((int)$me['c']['perk'] < 1 || $me['c']['way'] !== '' || !isset(MCC_CAREER_FORKS[$me['trade']][$way])) {
            return $me['c']['way'] !== '' ? 'You have chosen. It is painted on your peg.' : 'That is for later, further up the ladder.';
        }
        $db->run('UPDATE `v4_career` SET `way` = ? WHERE `userid` = ?', [$way, $userid]);
        unset($GLOBALS['mcc_career_perks'][$userid]);
        return ['name' => career_fork_name($me['trade'], $way), 'perk' => career_fork_text($me['trade'], $way)];
    });
}

// ---------------------------------------------------------------- the day

/** Start on one of the trade's three pieces of work, or change to another, which begins again from nothing. */
function career_piece(int $userid, int $piece): array|string
{
    return career_do($userid, function (array $me) use ($piece): array|string {
        $all = career_trade_book($me['trade'])['pieces'];
        if (!isset($all[$piece - 1]) || !isset($me['rungs'][$me['at'] + 1])) {
            return 'There is nobody to show it to.';
        }
        if ((int)$me['life']['piece'] === $piece) {
            return 'You are at work on that one.';
        }
        career_life_save(['piece' => $piece, 'quality' => 0] + $me['life']);
        return ['name' => $all[$piece - 1][0]];
    });
}

/** How good the rival's own piece is, 0 to 100. It grows with the shifts the player has been at this rung, and he works harder against somebody he cannot stand. */
function career_rival(array $me): int
{
    $o = $me['life']['folk']['rival'];
    $n = 34 + 5 * min(8, (int)$me['c']['here']) + (int)$me['c']['post'] * 7 % 11 + ($o <= MCC_CAREER_RIVAL_SORE ? 15 : ($o >= MCC_CAREER_FOLK['rival'][0] ? -15 : 0));
    return max(5, min(95, $n));
}

/** What else counts when somebody asks to go up: [[what, points], ...]. Shown on the page as it is rolled. */
function career_counts(array $me): array
{
    $out = [];
    $l = $me['life'];
    if ((int)$l['piece'] > 0) {
        $out[] = ['Your piece of work, beside ' . career_cast($me['j'])['rival']['short'] . '&rsquo;s', (int)max(MCC_CAREER_SHOWN[0], min(MCC_CAREER_SHOWN[1], round(((int)$l['quality'] - career_rival($me)) / 5)))];
    }
    if ($l['good'] !== '') {
        $out[] = ['Remembered: &ldquo;' . e($l['good']) . '.&rdquo; It came off', 3];
    }
    if ($l['bad'] !== '') {
        $out[] = ['Remembered: &ldquo;' . e($l['bad']) . '.&rdquo; It did not', -3];
    }
    if (career_has($me, 'old')) {
        $out[] = [e(career_cast($me['j'])['old']['short']) . ' has had a word', 4];
    }
    $words = min(MCC_CAREER_WORD[1], career_given((int)$me['userid'])['for'][(int)$me['job']] ?? 0);
    if ($words > 0) {
        $out[] = [$words === 1 ? 'Another player put in a word' : 'Two players put in a word', $words * MCC_CAREER_WORD[0]];
    }
    return $out;
}

// ---------------------------------------------------------------- the others at the firm

/** Players at the same firm who have been in lately: [['id', 'name', 'post', 'today', 'up' => could go higher], ...]. One query. */
function career_mates(array $me): array
{
    global $db;
    $rung = array_map('intval', array_column($me['rungs'], 'jrID'));
    $out = [];
    foreach ($db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`jobrank`, `c`.`shift_day` FROM `v4_career` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` AND `u`.`job` = `c`.`job`
                       WHERE `c`.`job` = ? AND `c`.`seen` >= ? AND `c`.`userid` <> ? AND `u`.`fedjail` = 0
                       AND NOT EXISTS (SELECT 1 FROM `blacklist` AS `b` WHERE (`b`.`bl_ADDER` = `c`.`userid` AND `b`.`bl_ADDED` = ?) OR (`b`.`bl_ADDER` = ? AND `b`.`bl_ADDED` = `c`.`userid`))
                       ORDER BY `c`.`seen` DESC, `c`.`userid` LIMIT 6', [$me['job'], career_day() - 7, $me['userid'], $me['userid'], $me['userid']]) as $r) {
        $at = array_search((int)$r['jobrank'], $rung, true);
        $out[] = ['id' => (int)$r['userid'], 'name' => (string)$r['username'], 'post' => $at === false ? '' : (string)$me['rungs'][$at]['jrNAME'], 'today' => (int)$r['shift_day'] >= career_day(), 'up' => $at !== false && $at < count($rung) - 1];
    }
    return $out;
}

/** What this player has done for others today, and what others have for them: ['with' => id, 'word' => id, 'for' => [job => words not yet used]]. One query a page, until something changes. */
function career_given(int $userid): array
{
    global $db;
    return $GLOBALS['mcc_career_given'][$userid] ??= (function () use ($db, $userid): array {
        $out = ['for' => []];
        foreach ($db->all("SELECT `kind`, `userid`, `mate`, `job` FROM `v4_career_mates` WHERE `day` = ? AND `userid` = ? UNION ALL SELECT 'for', `userid`, `mate`, `job` FROM `v4_career_mates` WHERE `mate` = ? AND `kind` = 'word' AND `used` = 0", [career_day(), $userid, $userid]) as $r) {
            if ($r['kind'] === 'for') {
                $out['for'][(int)$r['job']] = ($out['for'][(int)$r['job']] ?? 0) + 1;
            } else {
                $out[$r['kind']] = (int)$r['mate'];
            }
        }
        return $out;
    })();
}

/** Put in a word for somebody at the same firm, or arrange to work beside them. Null when it is done, or why not. Once a day each. */
function career_for(int $userid, string $kind, int $mate): ?string
{
    global $db;
    if (!in_array($kind, ['with', 'word'], true)) {
        return 'That is not something you can do.';
    }
    $me = career_of($userid);
    $them = $me === null ? null : (array_column(career_mates($me), null, 'id')[$mate] ?? null);
    if ($them === null) {
        return 'They do not work here, or have not been in for a week.';
    }
    if ($kind === 'word') {
        if (!$them['up']) {
            return 'There is nowhere higher for them to go.';
        }
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_career_mates` WHERE `mate` = ? AND `kind` = 'word' AND `used` = 0 AND `job` = ?", [$mate, $me['job']]) >= MCC_CAREER_WORD[1]) {
            return 'Two people have already spoken up for them. A third would sound like a plan.';
        }
    } elseif ($me['c']['shift'] !== null || career_shut($me) !== null) {
        return 'Not today: your shift has been done, or is under way.';
    }
    if ($db->exec('INSERT IGNORE INTO `v4_career_mates` (`day`, `userid`, `kind`, `mate`, `job`) VALUES (?, ?, ?, ?, ?)', [career_day(), $userid, $kind, $mate, $me['job']]) !== 1) {
        return $kind === 'word' ? 'You have put in your word for today.' : 'You have asked somebody already today.';
    }
    unset($GLOBALS['mcc_career_given'][$userid], $GLOBALS['mcc_career_given'][$mate]);
    if ($kind === 'word') {
        $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid]);
        event_add($mate, "<a href='viewuser.php?u={$userid}'>" . e($name) . "</a> put in a word for you at <a href='job.php'>" . e((string)$me['j']['jNAME']) . '</a>. It is worth ' . MCC_CAREER_WORD[0] . ' points the next time that you ask to go up.');
    }
    return null;
}

/** After a shift beside somebody that came off, outside the lock on whoever did it: a point of standing for the other, three times a day at most, and a line to say so. */
function career_beside(int $userid, int $mate, array $me): void
{
    global $db;
    if ($db->exec("UPDATE `v4_career_mates` SET `used` = 1 WHERE `day` = ? AND `userid` = ? AND `kind` = 'with' AND `mate` = ? AND `used` = 0", [career_day(), $userid, $mate]) !== 1
        || (int)$db->value("SELECT COUNT(*) FROM `v4_career_mates` WHERE `mate` = ? AND `kind` = 'with' AND `used` = 1 AND `day` = ?", [$mate, career_day()]) > 3) {
        return;
    }
    $db->exec('UPDATE `v4_career` SET `standing` = LEAST(100, `standing` + 1) WHERE `userid` = ? AND `job` = ?', [$mate, $me['job']]);
    $name = (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid]);
    event_add($mate, "<a href='viewuser.php?u={$userid}'>" . e($name) . "</a> did a shift beside you at <a href='job.php'>" . e((string)$me['j']['jNAME']) . '</a>, and it was noticed. Your standing is up 1.');
}

// ---------------------------------------------------------------- going

/** What would be written if they left today: a key of MCC_CAREER_LEFT. */
function career_leaving(array $me): string
{
    $n = (int)$me['life']['shifts'];
    $s = (int)$me['c']['standing'];
    return $n >= 6 && $s >= 60 ? 'well' : ($n >= 3 && $s < 30 ? 'cold' : 'plain');
}

/** The last thing that was written about somebody, or null: ['firm', 'how', 'said', 'ref', 'boss', 'to_day']. */
function career_reference(int $userid): ?array
{
    global $db;
    return $db->row('SELECT `firm`, `how`, `said`, `ref`, `boss`, `to_day` FROM `v4_career_record` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 1', [$userid]);
}

/** The scene, and the line in the record, inside the lock. ['how', 'scene', 'said', 'ref'] as plain text. Somebody who never did a shift there gets no reference, unless they were sacked. */
function career_goodbye(array $me, string $how): array
{
    global $db;
    $book = career_shared();
    $one = fn (array $of): string => career_words($of[random_int(0, count($of) - 1)], $me['j']);
    $scene = $one($book[['well' => 'left', 'plain' => 'walked'][$how] ?? $how]);
    if ((int)$me['life']['shifts'] < 1 && $how !== 'sacked') {
        return ['how' => $how, 'scene' => $scene, 'said' => '', 'ref' => 0];
    }
    $said = $one($book['refs'][$how]);
    if ($how === 'well' && $me['life']['good'] !== '') {
        $said .= ' We still talk about it: ' . lcfirst($me['life']['good']) . '.';
    }
    $ref = MCC_CAREER_LEFT[$how][1];
    $db->insert('v4_career_record', ['userid' => $me['userid'], 'job' => $me['job'], 'firm' => substr((string)$me['j']['jNAME'], 0, 255), 'boss' => substr(career_head($me)['name'], 0, 255), 'trade' => $me['trade'], 'way' => $me['c']['way'],
        'post' => substr((string)$me['rungs'][$me['at']]['jrNAME'], 0, 255), 'at' => $me['at'] + 1, 'of' => count($me['rungs']), 'shifts' => (int)$me['life']['shifts'], 'from_day' => (int)$me['life']['since'], 'to_day' => career_day(), 'how' => $how, 'said' => substr($said, 0, 255), 'ref' => $ref]);
    return ['how' => $how, 'scene' => $scene, 'said' => $said, 'ref' => $ref];
}

/** A firm that would have somebody, or 0: a rung they are good enough for that pays about what they have now, never more than a tenth above it. */
function career_poacher(array $me): int
{
    global $db;
    $pay = (int)$me['rungs'][$me['at']]['jrPAY'];
    $all = $db->all('SELECT `r`.`jrID` FROM `jobranks` AS `r` INNER JOIN `jobs` AS `j` ON `j`.`jID` = `r`.`jrJOB` WHERE `r`.`jrJOB` <> ? AND `r`.`jrPAY` BETWEEN ? AND ? AND `r`.`jrSTRN` <= ? AND `r`.`jrLABOURN` <= ? AND `r`.`jrIQN` <= ?
                     AND NOT (`r`.`jrJOB` = ? AND ? > ?) ORDER BY `r`.`jrPAY` DESC LIMIT 4', [$me['job'], intdiv($pay * 7, 10), intdiv($pay * 11, 10), (float)$me['strength'], (float)$me['labour'], (float)$me['IQ'], $me['c']['barred'], $me['c']['barred_till'], career_day()]);
    return $all ? (int)$all[random_int(0, count($all) - 1)]['jrID'] : 0;
}

/** The card under the cup: 'go', 'show' it to the boss, or 'no'. */
function career_poached(int $userid, string $answer): array|string
{
    return career_do($userid, function (array $me) use ($userid, $answer): array|string {
        global $db;
        $o = career_scene($me);
        if (!isset($o['poach']) || !in_array($answer, ['go', 'show', 'no'], true)) {
            return 'The card has gone.';
        }
        if ($answer === 'go') {
            $job = $db->row('SELECT * FROM `jobs` WHERE `jID` = ?', [$o['poach']['job']]);
            $rungs = career_rungs((int)$o['poach']['job']);
            $at = (int)array_search($o['poach']['rank'], array_map('intval', array_column($rungs, 'jrID')), true);
            $bye = career_end($me, 'poached');
            $db->exec('UPDATE `users` SET `job` = ?, `jobrank` = ? WHERE `userid` = ?', [$job['jID'], $o['poach']['rank'], $userid]);
            career_begin($userid, (int)$job['jID'], $o['poach']['rank'], career_trade($job, $rungs), career_perk_at($at, count($rungs)), 45, 0);
            career_life_start($userid, (int)$job['jID']);
            return ['how' => 'go', 'firm' => $o['poach']['firm'], 'post' => $o['poach']['post']] + ['bye' => $bye];
        }
        $me['life']['folk']['pal'] = min(100, $me['life']['folk']['pal'] + 5);
        career_life_save($me['life']);
        $won = $answer === 'show' && random_int(1, 100) <= MCC_CAREER_POACH_SHOW[0];
        $by = $answer === 'no' ? 0 : ($won ? 1 : -1) * MCC_CAREER_POACH_SHOW[1];
        $db->run("UPDATE `v4_career` SET `shift` = '', `standing` = GREATEST(0, LEAST(100, CAST(`standing` AS SIGNED) + ?)) WHERE `userid` = ?", [$by, $userid]);
        return ['how' => $answer, 'won' => $won, 'by' => $by];
    });
}

// ---------------------------------------------------------------- on the page

/** A line under what happens in somebody's first three shifts. HTML. */
function career_tip(int $shift, int $step): string
{
    $tips = [
        1 => ['The number is the chance that it comes off. Easy is safer; bold teaches you more, and pays more if it works.', 'You get better at whatever you use. Look at what each one builds, and choose what you want more of.'],
        2 => ['A name with a number is what that person will think of it. People who like you do things for you.', 'The better the two halves go, the more you are paid on the spot. The wage itself comes at midnight.'],
        3 => ['Each good shift raises your standing. At ' . MCC_CAREER_ASK_FROM . ' you can ask to go up a rung.', 'After this it is one shift a day. In the meantime there is the <a href="gym.php">gym</a>, and there is <a href="criminal.php">crime</a>.'],
    ];
    return $tips[max(1, min(3, $shift))][$step === 0 ? 0 : 1];
}

/** The book of a working life: the drawing, the page of each job, and the stories. HTML; four short queries. */
function career_record_page(int $userid, ?array $me): string
{
    global $db;
    $all = $db->all('SELECT * FROM `v4_career_record` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 24', [$userid]);
    $tales = $db->all("SELECT `t`.`trade`, `t`.`part`, `t`.`ended`, `t`.`ended_day`, `j`.* FROM `v4_career_tale` AS `t` INNER JOIN `jobs` AS `j` ON `j`.`jID` = `t`.`job` WHERE `t`.`userid` = ? ORDER BY `t`.`ended_day` DESC", [$userid]);
    $known = $db->all('SELECT `k`.`job`, `k`.`best`, `k`.`shifts`, `j`.`jNAME` FROM `v4_career_known` AS `k` INNER JOIN `jobs` AS `j` ON `j`.`jID` = `k`.`job` WHERE `k`.`userid` = ? ORDER BY `k`.`shifts` DESC, `k`.`job` LIMIT 12', [$userid]);
    $when = fn (int $d): string => gmdate('j M Y', $d * 86400);
    $jobs = array_map(fn (array $r): array => ['trade' => $r['trade'], 'at' => (int)$r['at'], 'of' => (int)$r['of'], 'shifts' => (int)$r['shifts'], 'now' => false], array_reverse($all));
    if ($me !== null) {
        $jobs[] = ['trade' => $me['trade'], 'at' => $me['at'] + 1, 'of' => count($me['rungs']), 'shifts' => (int)$me['life']['shifts'], 'now' => true];
    }
    $out = "<p class='lede'>Where you have worked, how far up you got, and what they said about you when you had gone.</p>" . ($jobs ? career_ladders(array_slice($jobs, -7)) : '');
    $page = function (string $firm, string $post, string $way, string $trade, string $line, string $stamp, string $kind, string $said, string $by): string {
        return "<li><div><small>{$line}</small><h4>" . e($firm) . '</h4><p>' . e($post) . ($way !== '' ? ', ' . strtolower(career_fork_name($trade, $way)) : '') . '. ' . (MCC_CAREERS[$trade]['name'] ?? 'Work') . '.</p>' . ($said !== '' ? '<blockquote>&ldquo;' . e($said) . '&rdquo;<cite>' . e($by !== '' ? $by : 'The boss') . '</cite></blockquote>' : '') . "</div><span class='stamp {$kind}'>{$stamp}</span></li>";
    };
    $shifts = fn (int $n): string => number_format($n) . ($n === 1 ? ' shift' : ' shifts');
    $out .= "<ol class='book'>";
    if ($me !== null) {
        $l = $me['life'];
        $out .= $page((string)$me['j']['jNAME'], (string)$me['rungs'][$me['at']]['jrNAME'], (string)$me['c']['way'], $me['trade'], ((int)$l['since'] > 0 ? 'Since ' . $when((int)$l['since']) . ', ' : '') . $shifts((int)$l['shifts']), 'Works here', 'now', '', '');
    }
    foreach ($all as $r) {
        $out .= $page((string)$r['firm'], (string)$r['post'], (string)$r['way'], (string)$r['trade'], ((int)$r['from_day'] > 0 ? $when((int)$r['from_day']) . ' to ' : 'Until ') . $when((int)$r['to_day']) . ', ' . $shifts((int)$r['shifts']), MCC_CAREER_LEFT[$r['how']][0] ?? 'Left', (string)$r['how'], (string)$r['said'], (string)$r['boss']);
    }
    $out .= '</ol>';
    if ($me === null && !$all) {
        $out .= "<p>There is nothing in it yet. <a href='job.php'>Find a job</a>, and somebody will write something.</p>";
    }
    $told = '';
    foreach ($tales as $t) {
        $s = career_trade_book((string)$t['trade'])['story'];
        $told .= '<li><b>' . e($s['name']) . '</b> <small>' . e((string)$t['jNAME']) . '</small><p>' . ($t['ended'] !== '' ? e(career_words($s['ends'][$t['ended']][3], $t)) . ' <small>' . $when((int)$t['ended_day']) . '</small>' : 'Not over. You have heard ' . (int)$t['part'] . ' parts of ' . MCC_CAREER_TALE[2] . '.') . '</p></li>';
    }
    $written = array_map('intval', array_column($all, 'job'));
    $before = '';
    foreach ($known as $k) {
        if (!in_array((int)$k['job'], $written, true)) {
            $before .= '<li><b>' . e((string)$k['jNAME']) . '</b> <small>rung ' . ((int)$k['best'] + 1) . ', ' . $shifts((int)$k['shifts']) . ($k['shifts'] >= 99 ? ' or more' : '') . '</small></li>';
        }
    }
    return $out . ($told !== '' ? "<h4>What you had a hand in</h4><ul class='told'>{$told}</ul>" : '') . ($before !== '' ? "<h4>Before anybody wrote it down</h4><ul class='told'>{$before}</ul>" : '')
        . "<p><a class='btn' href='job.php'>" . ($me !== null ? 'Back to work' : 'Find a job') . '</a></p>';
}
