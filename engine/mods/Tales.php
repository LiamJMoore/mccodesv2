<?php
declare(strict_types=1);

/**
 * LMCodes: the news of power. Who was elected or thrown out, whose gang was taken from them, which company went under, who is on the way up: told as stories
 * worth following, on stories.php, in the paper, on Earwig and by Mate. Following somebody is Follow.php; how it looks is TalesView.php.
 *
 * Nothing here is made up. tale_read() takes what is written in the city's own books (v4_resident_news, v4_power_log, the Hall's terms) and finds the facts;
 * the sentences come from engine/power/, and one that asks for a fact the book does not have is passed over. Every sentence that is printed is noted in
 * v4_tale_used, and is not printed again for MCC_TALE_AGAIN; when a kind of story has no fresh words left, it is not told that day.
 *
 * It is quiet on purpose. The clock looks into the books twice an hour (resident_house_step) and tells one story, or two when one is very big; there are at
 * most MCC_TALE_DAY in a day, whatever ten thousand residents get up to, and so many of a kind, and nobody is in two within MCC_TALE_REST (tale_waits). None of it
 * goes on the Wire, which has its own say about them (resident_news_out).
 *
 * In a stored text a person is [[p:12]], a gang [[g:3]] and a company [[f:9]]. Names are put in when it is read (tale_names), so that whoever changes theirs,
 * is not to be named (courier_hush) or has left is shown as they are now.
 *
 * What comes over a city that nobody in it did (Acts.php) is told by engine/acts/paper.php, before anything else and beside the number of stories for the day.
 */
require_once dirname(__DIR__) . '/acts/paper.php';

const MCC_TALE_EVERY = 1800;                 // seconds between two looks into the books
const MCC_TALE_BACK = 6 * 3600;              // what is older than this is no news any more
const MCC_TALE_DAY = 14;                     // stories in a day, at most...
const MCC_TALE_ALIKE = [2, 4];               // ...of one kind, and of one kind when they are big
const MCC_TALE_BIG = 80;                     // the weight from which a story is big
const MCC_TALE_LEAST = 40;                   // below this it is not worth a story of its own
const MCC_TALE_REST = 20 * 3600;             // nobody, no gang and no company is in two stories within this long, except that big news does not wait for small
const MCC_TALE_AGAIN = 8 * 86400;            // before a sentence may be printed again: more than a week
const MCC_TALE_KEEP = 60 * 86400;
const MCC_TALE_PROFILE = 30 * 86400;         // nobody has two profiles within this long
const MCC_TALE_PLAYER = 14;                  // a story about a player weighs this much more

/** kind => [over it, weight, what it is about: hall, gang, firm or people]. */
const MCC_TALE_KINDS = [
    'night' => ['Election night', 96, 'hall'], 'elected' => ['City Hall', 88, 'hall'], 'ousted' => ['City Hall', 92, 'hall'], 'standing' => ['City Hall', 50, 'hall'], 'law' => ['City Hall', 52, 'hall'], 'hallrow' => ['City Hall', 48, 'hall'],
    'coup' => ['Gangland', 86, 'gang'], 'founded' => ['Gangland', 62, 'gang'], 'folded' => ['Gangland', 76, 'gang'], 'feud' => ['A feud', 66, 'gang'], 'settled' => ['A feud', 72, 'gang'], 'moved' => ['Gangland', 56, 'gang'],
    'opened' => ['Business', 46, 'firm'], 'broke' => ['Business', 78, 'firm'], 'notice' => ['Business', 60, 'firm'], 'takeover' => ['Business', 84, 'firm'], 'boom' => ['Business', 54, 'firm'], 'sacked' => ['Business', 48, 'firm'],
    'climb' => ['On the way up', 50, 'people'], 'retired' => ['Leaving', 64, 'people'], 'scandal' => ['Scandal', 58, 'people'], 'priced' => ['A price', 52, 'people'], 'any' => ['About town', 42, 'people'],
    'r_hall' => ['City Hall', 56, 'hall'], 'r_gang' => ['Gangland', 58, 'gang'], 'r_firm' => ['Business', 54, 'firm'], 'r_city' => ['The city', 50, 'people'],
    'act' => ['The city', 100, 'city'], 'act_luck' => ['The city', 100, 'city'], 'act_on' => ['The city', 84, 'city'], 'act_end' => ['The city', 100, 'city'],
    'profile' => ['A profile', 60, 'people'], 'gossip' => ['The Lace Curtain', 40, 'desk'], 'leader' => ['Leading article', 40, 'desk'],
];
/** Words of the record of power that are told as a story of their own kind, when the tables bear them out... */
const MCC_TALE_WORDS = ['coup' => 'coup', 'founded' => 'founded', 'takeover' => 'takeover', 'broke' => 'broke', 'bankrupt' => 'broke', 'closed' => 'broke', 'bought' => 'takeover'];
/** ...and those of the Hall that are not told from there, because the Hall's terms have them. */
const MCC_TALE_HALL = ['won', 'win', 'elected', 'election', 'ousted', 'night', 'don', 'recall'];
/** Words of the gangs for which the other in the row is a gang and not a person. */
const MCC_TALE_GANGS = "'won', 'war', 'split', 'robbery'";
/** What is read of the record: what is news, and the end or the sale of a company however small. */
const MCC_TALE_NEWS = "(`n`.`weight` >= 2 OR (`n`.`field` = 'firm' AND `n`.`kind` IN ('closed', 'bankrupt', 'bought')))";
/** What the paper writes for itself, and not from one row of a book. */
const MCC_TALE_DESK = ['profile', 'gossip', 'leader'];

/* ---- words ---- */

/** The texts for every kind of story: kind => ['h', 'a', 'b', 'c', 'w']. */
function tale_words(): array
{
    return once('tale_words', fn (): array => array_merge(...array_map(tale_bank(...), ['hall', 'gangs', 'firms', 'people', 'night', 'record', 'acts'])));
}

/** One file of engine/power/. */
function tale_bank(string $file): array
{
    return once("tale_bank_{$file}", fn (): array => require dirname(__DIR__) . "/power/{$file}.php");
}

/**
 * One of $lines, filled in, that has not been printed lately; null when there is none left. $used: pieces that may not be used, as keys. What is chosen is added to it, and
 * to $mine. $who: only lines that name the subject, where there are any.
 */
function tale_say(array $lines, array $f, Closure $r, array &$used, array &$mine, bool $who = false): ?string
{
    $lines = array_values(array_filter(courier_fits($lines, $f, $who), fn (string $l): bool => !isset($used[tale_piece($l)])));
    if (!$lines) {
        return null;
    }
    $line = $lines[$r(0, count($lines) - 1)];
    $used[tale_piece($line)] = $mine[] = tale_piece($line);
    $fill = [];
    foreach ($f as $k => $v) {
        $fill['{' . $k . '}'] = (string)$v;
    }
    return (string)preg_replace(['/\.\.(?!\.)/', '/([!?]["\']?|\.["\'])\.(?!\.)/'], ['.', '$1'], ucfirst(strtr($line, $fill)));      // a line of the record may bring its own end
}

function tale_piece(string $line): string
{
    return substr(md5($line), 0, 10);
}

/** The pieces printed within MCC_TALE_AGAIN, as keys. One query. */
function tale_used(int $now): array
{
    global $db;
    return array_fill_keys(array_column($db->all('SELECT `piece` FROM `v4_tale_used` WHERE `at` > ?', [$now - MCC_TALE_AGAIN]), 'piece'), true);
}

/**
 * Write a story: ['head', 'body' => sentences, 'watch', 'pieces'], or null when some part of it has no fresh words. $lines: ['h', 'a', 'b', 'c', 'w'], $f the facts,
 * $long: with a second remark in the middle, if there are two left.
 */
function tale_write(array $lines, array $f, bool $long, Closure $r, array $used): ?array
{
    $mine = [];
    $head = tale_say($lines['h'], $f, $r, $used, $mine);
    $a = tale_say($lines['a'], $f, $r, $used, $mine, true);
    $b = tale_say($lines['b'], $f, $r, $used, $mine);
    $more = $long ? tale_say($lines['b'], $f, $r, $used, $mine) : null;
    $c = tale_say($lines['c'], $f, $r, $used, $mine);
    $w = tale_say($lines['w'], $f, $r, $used, $mine);
    return in_array(null, [$head, $a, $b, $c, $w], true) ? null : ['head' => $head, 'body' => array_values(array_filter([$a, $b, $more, $c])), 'watch' => $w, 'pieces' => $mine];
}

/* ---- the books ---- */

/** Something that happened, ready to be told: the facts that are certain are put in by whoever calls. */
function tale_item(string $kind, string $src, int $ref, int $at, array $f, array $of = []): array
{
    return ['kind' => $kind, 'w' => MCC_TALE_KINDS[$kind][1] + (int)($of['more'] ?? 0), 'src' => $src, 'ref' => $ref, 'at' => $at, 'f' => array_filter($f, fn (mixed $v): bool => (string)$v !== '')]
        + array_map('intval', array_diff_key($of, ['more' => 1, 'gangn' => 1, 'firmn' => 1])) + ['who' => 0, 'them' => 0, 'gang' => 0, 'firm' => 0, 'city' => 0]
        + ['gangn' => substr((string)($of['gangn'] ?? ''), 0, 80), 'firmn' => substr((string)($of['firmn'] ?? ''), 0, 80)];
}

/** A line of a book as a clause: what it says before its first full stop, with the other person's name as a mark. */
function tale_line(string $text, int $them, ?string $name): string
{
    $line = courier_plain($text);
    if ($them > 0 && $name !== null && $name !== '') {
        $line = (string)preg_replace('/(?<![A-Za-z0-9_])(?:' . preg_quote(courier_plain($name), '/') . '|' . preg_quote(courier_plain(resident_plain($name)), '/') . ')(?![A-Za-z0-9_])/', "[[p:{$them}]]", $line);
    }
    return rtrim($line, '. ');
}

/** One row of the residents' book (v4_resident_news, with `name` and `them_name`) as something to tell, or null when there is nothing in it. */
function tale_from_book(array $n): ?array
{
    $text = (string)$n['text'];
    [$a, $b, $gang, $city] = [(int)$n['a'], (int)$n['b'], (int)$n['gang'], (int)$n['city']];
    $of = ['who' => $a, 'them' => $b, 'gang' => $gang, 'city' => $city, 'more' => (int)$n['big'] >= 3 ? 6 : 0];
    $f = ['who' => "[[p:{$a}]]", 'them' => $b > 0 ? "[[p:{$b}]]" : '', 'city' => $city > 0 ? city_name($city) : ''];
    $tell = fn (string $kind, array $facts = [], array $also = []): array => tale_item($kind, 'n', (int)$n['id'], (int)$n['at'], $facts + $f, $also + $of);
    $line = tale_line($text, $b, $n['them_name'] ?? null);
    switch ($n['kind']) {
        case 'gang':
            $named = fn (string $name): array => [['gang' => "[[g:{$gang}]]"], ['gangn' => rtrim(courier_plain($name), '. ')]];
            return match (true) {
                $gang === 0 => null,
                (bool)preg_match('/^founded a gang: (.+)$/', $text, $m) => $tell('founded', ...$named($m[1])),
                (bool)preg_match('/^has put an old name back over a door: (.+)$/', $text, $m) => $tell('any', ['line' => "has put an old name back over a door, and the name is [[g:{$gang}]]"], ['gangn' => rtrim(courier_plain($m[1]), '. '), 'more' => 14]),
                (bool)preg_match('/^has turned the key on (.+?)(?:\. Nobody argued)?$/', $text, $m) => $tell('folded', ...$named($m[1])),
                (bool)preg_match('/^has lost (.+), which was broken in a war$/', $text, $m) => $tell('folded', ...$named($m[1])),
                (bool)preg_match('/^has moved on, and left (.+) to /', $text, $m) => $b === 0 ? null : $tell('moved', ...$named($m[1])),
                default => null,
            };
        case 'firm':
            if (preg_match('/^opened (.+), an? ([^,]+), and is looking for people$/', $text, $m)) {
                return $tell('opened', ['firm' => $m[1], 'what' => (preg_match('/^[aeiou]/i', $m[2]) ? 'an ' : 'a ') . $m[2]], ['firmn' => courier_plain($m[1])]);
            }
            // notice first, with the reason after the name, and days later the closing itself
            if (preg_match('/^is closing (.+?)(?:: the landlord .*|, (?:and leaving the|which nobody could|having done well|to go in for) .*)?$/', $text, $m)) {
                return $tell('notice', ['firm' => $m[1], 'on' => firm_date(firm_today((int)$n['at']) + MCC_RESIDENT_FIRM_DOWN, 'l')], ['firmn' => courier_plain($m[1])]);
            }
            return preg_match('/^has closed (.+) for good$/', $text, $m) ? $tell('broke', ['firm' => $m[1]], ['firmn' => courier_plain($m[1])]) : null;
        case 'feud':
            // two of the book's lines are two sentences: made into one, which can follow a name
            $line = (string)preg_replace(['/^and (\[\[p:\d+\]\]) have a feud on\. (\d+) fights so far, and it stands at (\d+ to \d+)$/', '/ for the third time running\. It stands at (\d+ to \d+)$/'], ['has a feud on with $1, $2 fights old, and it stands at $3', ' for the third time running, which makes it $1'], $line);
            return $b > 0 && !str_contains($line, '.') ? $tell(str_starts_with($line, 'has settled') ? 'settled' : 'feud', ['line' => $line]) : null;
        case 'rose':
            return preg_match('/level (\d+)$/', $text, $m) ? $tell('climb', ['n' => $m[1], 'line' => $m[1]], ['more' => intdiv((int)$m[1], 4) + ((int)$n['big'] >= 3 ? 6 : 0)]) : null;
        case 'gone':
            return preg_match('/at level (\d+), ([\d,]+) days? /', $text, $m) ? $tell('retired', ['n' => $m[1], 'line' => $m[1], 'days' => $m[2]]) : null;
        case 'hot':
        case 'jail':
            $line = (string)preg_replace('/^is in a cell for (\d+) minutes\b.*$/', 'has been put in a cell for $1 minutes', $line);
            return str_contains($line, '.') ? null : $tell('scandal', ['line' => $line], ['more' => $n['kind'] === 'hot' ? 4 : 0]);
        case 'price':
            return $b > 0 && str_contains($line, "[[p:{$b}]]") ? $tell('priced', ['line' => $line, 'sum' => preg_match('/\$[\d,]+/', $text, $m) ? $m[0] : '']) : null;
        case 'wed':
        case 'parted':
        case 'heir':
            return $b > 0 && str_contains($line, "[[p:{$b}]]") && !str_contains($line, '.') ? $tell('any', ['line' => $line]) : null;
        case 'want':
            return $tell('any', ['line' => $line]);
    }
    return null;
}

/**
 * What has happened lately and has not been told, the biggest first. The rows of a book are found by index, so many and no more. A person, a gang or a company that is in a
 * story within MCC_TALE_REST is left alone. Five queries or so.
 */
function tale_read(int $now): array
{
    global $db;
    $from = $now - MCC_TALE_BACK;
    $out = [];
    foreach ($db->all('SELECT `n`.*, `u`.`username` AS `name`, `v`.`username` AS `them_name` FROM `v4_resident_news` AS `n` INNER JOIN `users` AS `u` ON `u`.`userid` = `n`.`a` LEFT JOIN `users` AS `v` ON `v`.`userid` = `n`.`b` AND `n`.`b` > 0
                       WHERE `n`.`big` IN (2, 3) AND `n`.`at` > ? AND `n`.`at` <= ? AND NOT EXISTS (SELECT 1 FROM `v4_tales` AS `s` WHERE `s`.`src` = \'n\' AND `s`.`ref` = `n`.`id`) ORDER BY `n`.`big` DESC, `n`.`at` DESC LIMIT 250', [$from, $now]) as $n) {
        $out[] = tale_from_book($n);
    }
    $hush = courier_hush();
    array_push($out, ...tale_hall($now, $hush), ...tale_from_power($from, $now, $hush));
    $out = array_filter($out);
    if (!$out) {
        return [];
    }
    // a gang that ended in a war is in the story of whoever won it
    $end = array_filter($out, fn (array $s): bool => $s['kind'] === 'folded' || isset($s['f']['end']));
    if ($end) {
        $lost = $db->all("SELECT `other`, `at` FROM `v4_power_log` WHERE `at` > ? AND `field` = 'gang' AND `kind` = 'won' AND `other` IN (" . implode(',', array_map(fn (array $s): int => (int)$s['gang'], $end)) . ')', [$from]);
        $out = array_filter($out, fn (array $s): bool => !($s['kind'] === 'folded' || isset($s['f']['end'])) || !array_filter($lost, fn (array $w): bool => (int)$w['other'] === (int)$s['gang'] && (int)$w['at'] >= $s['at'] - 5));
    }
    $rest = tale_resting($now);
    $out = array_filter($out, fn (array $s): bool => $s['w'] >= MCC_TALE_LEAST && !isset($hush[$s['who']]) && !isset($hush[$s['them']]) && !tale_waits($s, $rest));
    return tale_weigh(tale_firms_of(array_values($out)));
}

/**
 * A line of the record of power (v4_power_log, with `who_name`, `other_name`, `gang_name`, `firm_name`) as a sentence with marks for whom it names, and no full stop at its end.
 * A line that begins in the middle and does not name whoever did it is put after their name; '' when they are gone and there is no name to put.
 */
function tale_record(array $n): string
{
    $line = rtrim(courier_plain((string)$n['line']), '. ');
    $mark = [];
    $of = [['p', 'who', 'who_name'], ['p', 'other', 'other_name'], ['g', 'gang', 'gang_name'], ['f', 'firm', 'firm_name']];
    foreach ([false, true] as $short) {                                          // names as they are stored before the short ones: a player may be called what a resident is, but for the word after it
        foreach ($of as [$k, $id, $name]) {
            $say = (int)$n[$id] <= 0 || $n[$name] === null ? '' : ($short || $k === 'g' ? tale_name($k, (string)$n[$name]) : courier_plain((string)$n[$name]));
            $say !== '' ? $mark += [$say => "[[{$k}:{$n[$id]}]]"] : null;
        }
    }
    if ($mark) {                                                                 // all of them in one go, the longest first: a gang called 39 is not to be found in the mark of whoever has that number
        $all = array_map(strval(...), array_keys($mark));
        usort($all, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $line = (string)preg_replace_callback('/(?<![A-Za-z0-9_])(' . implode('|', array_map(fn (string $s): string => preg_quote($s, '/'), $all)) . ')(?![A-Za-z0-9_])/', fn (array $m): string => $mark[$m[1]], $line);
    }
    if ((int)$n['who'] > 0 && preg_match('/^[a-z]/', $line) && !str_contains($line, "[[p:{$n['who']}]]")) {
        if ($n['who_name'] === null) {
            return '';
        }
        $line = "[[p:{$n['who']}]] {$line}";
    }
    return ucfirst($line);
}

/** Rows of the record of power with the names that go with them. $where in SQL on `n`. One query. */
function tale_records(string $where, array $args, string $end): array
{
    global $db;
    $gangs = "`n`.`field` = 'gang' AND `n`.`kind` IN (" . MCC_TALE_GANGS . ')';
    return $db->all("SELECT `n`.*, IF({$gangs}, 0, `n`.`other`) AS `other`, IF({$gangs}, `n`.`other`, 0) AS `against`, `u`.`username` AS `who_name`, `v`.`username` AS `other_name`, `g`.`gangNAME` AS `gang_name`, `g`.`gangPRESIDENT` AS `gang_head`, `f`.`name` AS `firm_name`, `f`.`owner` AS `firm_owner`, `f`.`state` AS `firm_state`
        FROM `v4_power_log` AS `n` LEFT JOIN `users` AS `u` ON `u`.`userid` = `n`.`who` AND `n`.`who` > 0 LEFT JOIN `users` AS `v` ON `v`.`userid` = `n`.`other` AND `n`.`other` > 0 AND NOT ({$gangs}) LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `n`.`gang` AND `n`.`gang` > 0
        LEFT JOIN `v4_firms` AS `f` ON `f`.`id` = `n`.`firm` AND `n`.`firm` > 0 WHERE {$where} {$end}", $args);
}

/**
 * What the record of power has (ResidentSway.php). Anybody may write there, in a word of their own, so a word is believed only as far as the tables bear it out: a coup is told as one
 * when whoever is said to have made it sits at the head of the gang now. An act of God has its own stories (engine/acts/paper.php), and its lines are not told one by one. Everything else is told with the record's own line, and nothing added to it. Who was elected and who was
 * thrown out is read from the Hall's terms (tale_hall), and not here as well. One query.
 *
 * The words are whole words, MCC_TALE_WORDS and MCC_TALE_HALL. A coup that failed is to be put down as anything else (coup_failed), and is told as it was written.
 * A row has room for two people; a resident who is a third in the line has to have (resident) after the name there.
 */
function tale_from_power(int $from, int $now, ?array $hush = null): array
{
    $out = [];
    $said = courier_hushed($hush ?? courier_hush());
    foreach (tale_records(MCC_TALE_NEWS . " AND `n`.`kind` <> 'act' AND `n`.`at` > ? AND `n`.`at` <= ? AND NOT EXISTS (SELECT 1 FROM `v4_tales` AS `s` WHERE `s`.`src` = 'l' AND `s`.`ref` = `n`.`id`)", [$from, $now], 'ORDER BY `n`.`weight` DESC, `n`.`at` DESC LIMIT 100') as $n) {
        [$who, $them, $gang, $firm, $city] = [(int)$n['who'], (int)$n['other'], (int)$n['gang'], (int)$n['firm'], (int)$n['city']];
        $word = strtolower((string)$n['kind']);
        if (($n['field'] === 'hall' && in_array($word, MCC_TALE_HALL, true)) || ($who > 0 && $n['who_name'] === null)) {
            continue;
        }
        $runs = $gang > 0 && $who > 0 && (int)$n['gang_head'] === $who;
        $owns = $firm > 0 && $who > 0 && (int)$n['firm_owner'] === $who && $n['firm_state'] !== 'closed';
        $tell = preg_match('/\b(?:fail|put down|fought off|survived|tried|attempt|bid)/i', (string)$n['line']) ? '' : (MCC_TALE_WORDS[$word] ?? '');
        $kind = match (true) {
            $tell === 'coup' && $runs && $them > 0 && $them !== $who, $tell === 'founded' && $runs, $tell === 'takeover' && $owns && $them > 0 && $them !== $who,
            $tell === 'broke' && $firm > 0 && $who > 0 && $n['firm_state'] === 'closed' && ((int)$n['firm_owner'] === $who || ($n['firm_owner'] === null && in_array($word, ['closed', 'bankrupt'], true))) => $tell,
            default => 'r_' . (isset(MCC_POWER_FIELDS[$n['field']]) ? $n['field'] : 'city'),
        };
        // an owner who has gone does not begin again
        $kind = $kind === 'broke' && str_ends_with(rtrim((string)$n['line'], '. '), ' left the city') ? 'r_firm' : $kind;
        $line = tale_record($n);
        if ($line === '' || $said($line)) {              // asked of the line with marks in it: what is left in letters is a third person, or no person
            continue;
        }
        $f = ['who' => $who > 0 ? "[[p:{$who}]]" : '', 'them' => $them > 0 && $n['other_name'] !== null ? "[[p:{$them}]]" : '', 'gang' => $n['gang_name'] !== null ? "[[g:{$gang}]]" : '', 'firm' => $n['firm_name'] !== null ? "[[f:{$firm}]]" : '', 'city' => $city > 0 ? city_name($city) : '', 'line' => $line];
        // what only some lines have: the vote, how long it was open, and the price
        $f += $kind === 'coup' && preg_match('/\b(\d+) votes? to (\d+)$/', $line, $m) ? ['yes' => $m[1], 'no' => $m[2]] + ((int)$m[2] > 1 ? ['many' => $m[2]] : ['lone' => 'one']) : [];
        $f += $kind === 'broke' && preg_match('/ after (\d+) days?\b/', $line, $m) ? ['n' => $m[1]] : [];
        $f += $kind === 'takeover' && (int)$n['amount'] > 0 ? ['sum' => money_formatter((int)$n['amount'])] : [];
        $f += $n['field'] === 'hall' && in_array($word, ['scandal', 'fell', 'head'], true) ? ['out' => '1'] : [];
        $f += $n['field'] === 'gang' && in_array($word, ['broken', 'fell'], true) ? ['end' => '1'] : [];
        $out[] = tale_item($kind, 'l', (int)$n['id'], (int)$n['at'], $f, ['who' => $who, 'them' => $n['other_name'] !== null ? $them : 0, 'gang' => $gang, 'firm' => $firm, 'city' => $city, 'against' => (int)$n['against'], 'more' => [1 => -20, 2 => 0][(int)$n['weight']] ?? 26,
            'gangn' => $n['gang_name'] === null ? '' : tale_name('g', (string)$n['gang_name']), 'firmn' => $n['firm_name'] === null ? '' : tale_name('f', (string)$n['firm_name'])]);
    }
    return $out;
}

/** Whether a story has to wait because somebody in it was in another lately. Big news does not wait for small, unless it is the same kind of news, or is only known from the record's own line. Whoever is thrown out of office does not wait at all: that they were elected is not to stand alone. Nor does an election after that, or a company that has shut or been sold
 * before the day in its notice, or whoever leaves for good. */
function tale_waits(array $s, array $rest): bool
{
    if ($s['kind'] === 'ousted' || isset($s['f']['out']) || ($s['kind'] === 'elected' && isset($rest["p{$s['who']}"]['ousted'])) || (in_array($s['kind'], ['broke', 'takeover'], true) && (isset($rest["p{$s['who']}"]['notice']) || isset($rest["f{$s['firm']}"]['notice'])))
        || ($s['kind'] === 'retired' && !isset($rest["p{$s['who']}"]['retired']))) {
        return false;
    }
    foreach (tale_about($s) as $k) {
        if (isset($rest[$k]) && ($s['w'] < MCC_TALE_BIG || $rest[$k]['big'] || isset($rest[$k][$s['kind']]) || str_starts_with($s['kind'], 'r_'))) {
            return true;
        }
    }
    return false;
}

/** Whom a story is about, as "p12", "g3", "f9". */
function tale_about(array $s): array
{
    return array_values(array_filter([(int)$s['who'] > 0 ? "p{$s['who']}" : '', (int)$s['them'] > 0 ? "p{$s['them']}" : '', (int)$s['gang'] > 0 ? "g{$s['gang']}" : '', (int)($s['against'] ?? 0) > 0 ? "g{$s['against']}" : '', (int)$s['firm'] > 0 ? "f{$s['firm']}" : '']));
}

/** Everybody and everything that has been in a story within MCC_TALE_REST: key => ['big' => whether one of them was big, and the kinds of story as keys]. */
function tale_resting(int $now): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `kind`, `weight`, `who`, `them`, `gang`, `firm` FROM `v4_tales` WHERE `at` > ? AND `kind` NOT IN ('gossip', 'leader', 'night')", [$now - MCC_TALE_REST]) as $s) {
        foreach (tale_about($s) as $k) {
            $out[$k]['big'] = ($out[$k]['big'] ?? false) || (int)$s['weight'] >= MCC_TALE_BIG;
            $out[$k][$s['kind']] = true;
        }
    }
    return $out;
}

/** The residents' book has a company's name and not its number: that is looked up, by its owner. */
function tale_firms_of(array $all): array
{
    global $db;
    $owners = array_values(array_unique(array_column(array_filter($all, fn (array $s): bool => $s['firm'] === 0 && $s['firmn'] !== '' && $s['who'] > 0), 'who')));
    $known = $open = [];
    foreach ($owners ? $db->all('SELECT `id`, `owner`, `name`, `state` FROM `v4_firms` WHERE `owner` IN (' . implode(',', array_slice($owners, 0, 60)) . ') ORDER BY `id`') : [] as $f) {
        $open[(int)$f['id']] = $f['state'] === 'open';
        $known[(int)$f['owner'] . courier_plain(resident_plain((string)$f['name']))] = (int)$f['id'];
    }
    foreach ($all as $i => &$s) {
        if ($s['firm'] === 0 && $s['firmn'] !== '') {
            $s['firm'] = $known[$s['who'] . $s['firmn']] ?? 0;
        }
        if ($s['kind'] === 'notice' && !($open[$s['firm']] ?? false)) {           // shut by now, or somebody has bought it, and it is not to close at all
            unset($all[$i]);
            continue;
        }
        if ($s['firm'] > 0) {
            $s['f']['firm'] = "[[f:{$s['firm']}]]";
        } elseif (isset($s['f']['firm'])) {
            $s['f']['firm'] = courier_plain((string)$s['f']['firm']);
        }
    }
    unset($s);
    return array_values($all);
}

/** Heaviest first. Somebody who is a player weighs more, and nobody from staff who is off the boards, and nobody who is gone, is in it at all. */
function tale_weigh(array $all): array
{
    global $db;
    $ids = array_values(array_filter(array_unique([...array_column($all, 'who'), ...array_column($all, 'them')])));
    $here = $ids ? array_column($db->all('SELECT `u`.`userid`, `u`.`username` FROM `users` AS `u` WHERE `u`.`userid` IN (' . implode(',', $ids) . ')' . staff_off_boards('u')), 'username', 'userid') : [];
    $out = [];
    foreach ($all as $i => $s) {
        if (($s['who'] > 0 && !isset($here[$s['who']])) || ($s['them'] > 0 && !isset($here[$s['them']]))) {
            continue;
        }
        $s['player'] = ($s['who'] > 0 && !resident_named($here[$s['who']])) || ($s['them'] > 0 && !resident_named($here[$s['them']]));
        $s['w'] += $s['player'] ? MCC_TALE_PLAYER : 0;
        $out[] = $s;
    }
    usort($out, fn (array $a, array $b): int => [$b['w'], $b['at'], $a['src'], $a['ref']] <=> [$a['w'], $a['at'], $b['src'], $b['ref']]);
    return $out;
}

/* ---- City Hall ---- */

/** The week as a number, for v4_tales.ref: 202652. */
function tale_week(int $now): int
{
    return (int)preg_replace('/\D/', '', turf_week($now));
}

/** The count in every city, for a day after it, and any Don who has been thrown out since. From the Hall's own terms. Four queries at most. */
function tale_hall(int $now, ?array $hush = null): array
{
    global $db;
    $week = turf_week($now);
    $ref = tale_week($now) * 1000;
    $past = strtotime('monday this week', $now) - 43200;                         // last week, for whoever was thrown out in its last hours
    $out = $won = $sits = [];
    $fresh = tale_monday($now) > $now - 86400;
    foreach ($db->all('SELECT `t`.*, `c`.`cityname` FROM `v4_hall_terms` AS `t` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`city` WHERE (`t`.`week` = ? OR (`t`.`week` = ? AND `t`.`ousted` > ?)) AND (`t`.`userid` > 0 OR `t`.`soul` <> \'\') ORDER BY `t`.`week` DESC, `t`.`city` LIMIT 120', [$week, turf_week($past), $now - MCC_TALE_BACK]) as $t) {
        $of = $t['week'] === $week ? $ref : tale_week($past) * 1000;
        $id = (int)$t['userid'];
        $city = (int)$t['city'];
        $f = ['who' => "[[p:{$id}]]", 'city' => courier_plain((string)$t['cityname'])];
        $of === $ref ? $sits[$city] = $id : null;
        if ($id > 0 && (int)$t['ousted'] > $now - MCC_TALE_BACK && $city < 500 && ($of === $ref || ($sits[$city] ?? 0) !== $id)) {
            $out[] = tale_item('ousted', 'h', $of + 500 + $city, (int)$t['ousted'], $f, ['who' => $id, 'city' => $city]);
        }
        if ($fresh && $of === $ref && (int)$t['ousted'] === 0) {
            $won[] = $t;
            if ($id > 0 && $city < 500) {
                $out[] = tale_item('elected', 'h', $ref + $city, $now, $f, ['who' => $id, 'city' => $city]);
            }
        }
    }
    // a resident may also go for a scandal, which the record has in words of its own, or with the train. Only a petition is told as one
    $gone = array_filter($out, fn (array $s): bool => $s['kind'] === 'ousted');
    if ($gone) {
        $in = implode(',', array_column($gone, 'who'));
        $real = array_column($db->all("SELECT `u`.`userid` FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `u`.`userid` IN ({$in}) AND `r`.`userid` IS NULL"), 'userid', 'userid');
        $signed = $db->all("SELECT `who`, `city`, `at` FROM `v4_power_log` WHERE `who` IN ({$in}) AND `at` > ? AND `field` = 'hall' AND `kind` = 'recall'", [$now - MCC_TALE_BACK - 600]);
        $out = array_filter($out, fn (array $s): bool => $s['kind'] !== 'ousted' || isset($real[$s['who']]) || array_filter($signed, fn (array $n): bool => (int)$n['who'] === $s['who'] && (int)$n['city'] === $s['city'] && abs((int)$n['at'] - $s['at']) < 600));
    }
    if (count($won) >= 2 && ($night = tale_night($won, $now, $ref, $hush ?? courier_hush())) !== null) {
        $out[] = $night;
    }
    // told already
    $had = $out ? array_column($db->all("SELECT `ref` FROM `v4_tales` WHERE `src` = 'h' AND `ref` IN (" . implode(',', array_column($out, 'ref')) . ')'), 'ref') : [];
    return array_values(array_filter($out, fn (array $s): bool => !in_array($s['ref'], array_map('intval', $had), true)));
}

/** When the Hall's week began: Monday, midnight, as turf_week() has it. */
function tale_monday(int $now): int
{
    return (int)strtotime('monday this week', $now);
}

/** Election night, all of it in one piece: who won what, city by city. $won: rows of v4_hall_terms with `cityname`. */
function tale_night(array $won, int $now, int $ref, array $hush): ?array
{
    $lines = [];
    foreach ($won as $t) {
        $id = (int)$t['userid'];
        $name = $id > 0 ? (isset($hush[$id]) ? '' : "[[p:{$id}]]") : courier_plain((string)(hall_folk((string)$t['soul'])['name'] ?? ''));
        if ($name !== '') {
            $lines[] = ['who' => $name, 'city' => courier_plain((string)$t['cityname']), 'n' => (int)$t['outof'] > 0 ? (string)(int)$t['score'] : '', 'of' => (string)(int)$t['outof'], 'at' => (int)$t['city'], 'id' => $id];
        }
    }
    if (count($lines) < 2) {
        return null;
    }
    usort($lines, fn (array $a, array $b): int => [$b['id'] > 0, $a['at']] <=> [$a['id'] > 0, $b['at']]);      // whoever has a profile to look at, before the city's own characters
    return tale_item('night', 'h', $ref + 999, $now, ['n' => (string)count($lines), 'who' => $lines[0]['who'], 'city' => $lines[0]['city']], ['more' => 24]) + ['lines' => array_slice($lines, 0, 8), 'left' => max(0, count($lines) - 8)];
}

/* ---- telling ---- */

/** The dice of a story: the same row of the same book is always told in the same way, whoever's clock it is. */
function tale_dice(string $of): Closure
{
    return art_random((int)hexdec(substr(md5($of), 0, 7)));
}

/** Write a story down, once. Its number, or 0 when there are no fresh words for it or it is written already. */
function tale_tell(array $s, int $now, array &$used): int
{
    $r = tale_dice($s['src'] . $s['ref'] . $s['kind']);
    if ($s['kind'] === 'gossip' || $s['kind'] === 'leader' || $s['kind'] === 'profile') {
        $told = $s['told'];                                                      // the desk has written it itself
    } else {
        $told = tale_write(tale_words()[$s['kind']], $s['f'], $s['w'] >= MCC_TALE_BIG, $r, $used);
    }
    if ($told === null) {
        return 0;
    }
    if ($s['kind'] === 'night') {
        $counts = [];
        $mine = [];
        foreach ($s['lines'] as $line) {
            $say = tale_say(tale_words()['night']['city'], $line, $r, $used, $mine, true);
            $counts[] = $say ?? "{$line['city']} has {$line['who']}.";
        }
        array_splice($told['body'], 1, 0, [...$counts, ...($s['left'] > 0 ? ["In {$s['left']} more " . ($s['left'] === 1 ? 'city' : 'cities') . ' somebody won as well, and has been given the keys.'] : [])]);
        array_push($told['pieces'], ...$mine);
    }
    return tale_keep($s, $told, $now, $used);
}

function tale_keep(array $s, array $told, int $now, array &$used): int
{
    global $db;
    $id = $db->transaction(function () use ($db, $s, $told, $now): int {
        $row = [$now, $s['kind'], $s['src'], $s['ref'], $s['who'], $s['them'], $s['gang'], $s['firm'], $s['city'], $s['w'], $s['gangn'], $s['firmn'], strlen($s['f']['line'] ?? '') <= 255 ? $s['f']['line'] ?? '' : '', substr($told['head'], 0, 200), implode("\n", $told['body']), substr($told['watch'], 0, 400)];
        if ($db->exec('INSERT IGNORE INTO `v4_tales` (`at`, `kind`, `src`, `ref`, `who`, `them`, `gang`, `firm`, `city`, `weight`, `gangn`, `firmn`, `line`, `head`, `body`, `watch`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $row) !== 1) {
            return 0;
        }
        $id = (int)$db->value('SELECT `id` FROM `v4_tales` WHERE `src` = ? AND `ref` = ?', [$s['src'], $s['ref']]);
        $new = array_values(array_unique($told['pieces']));
        if ($new) {
            $db->exec('INSERT INTO `v4_tale_used` (`piece`, `at`) VALUES ' . implode(', ', array_fill(0, count($new), '(?, ?)')) . ' ON DUPLICATE KEY UPDATE `at` = VALUES(`at`)', array_merge(...array_map(fn (string $p): array => [$p, $now], $new)));
        }
        return $id;
    });
    if ($id > 0) {
        $used += array_fill_keys($told['pieces'], true);
    }
    return $id;
}

/** One look into the books: at most one story, and one more when both are big. Returns the numbers of those it told. */
function tale_step(int $now): array
{
    global $db;
    $today = [];
    foreach ($db->all('SELECT `kind`, COUNT(*) AS `n` FROM `v4_tales` WHERE `at` > ? GROUP BY `kind`', [$now - 86400]) as $r) {
        $today[$r['kind']] = (int)$r['n'];
    }
    $left = MCC_TALE_DAY - array_sum(array_diff_key($today, array_flip([...MCC_TALE_DESK, ...MCC_ACT_PAPER_KINDS])));
    $told = [];
    if ($left <= 0) {
        return $told;
    }
    $all = tale_read($now);
    $used = $all ? tale_used($now) : [];
    $rest = [];
    foreach ($all as $s) {
        $big = $s['w'] >= MCC_TALE_BIG;
        if (count($told) >= min($left, 2) || (count($told) === 1 && !$big)) {
            break;
        }
        if (($today[$s['kind']] ?? 0) >= MCC_TALE_ALIKE[$big ? 1 : 0] || array_intersect(tale_about($s), $rest)) {
            continue;
        }
        $id = tale_tell($s, $now, $used);
        if ($id > 0) {
            $told[] = $id;
            $today[$s['kind']] = ($today[$s['kind']] ?? 0) + 1;
            array_push($rest, ...tale_about($s));
        }
    }
    return $told;
}

/** Old stories, and pieces that may be said again, a few at a time. */
function tale_tidy(int $now): void
{
    global $db;
    $db->exec('DELETE FROM `v4_tales` WHERE `at` < ? ORDER BY `at` LIMIT 100', [$now - MCC_TALE_KEEP]);
    $db->exec('DELETE FROM `v4_tale_used` WHERE `at` < ? LIMIT 500', [$now - MCC_TALE_AGAIN - 86400]);
}

/** Staff take a story away, from here and out of the papers that printed it, and a leading article that has a sentence of it goes with it. */
function tale_drop(int $id): bool
{
    global $db;
    foreach ($db->all("SELECT `id` FROM `v4_tales` WHERE `kind` = 'leader' AND `line` = ?", ["#{$id}"]) as $l) {
        tale_drop((int)$l['id']);
    }
    $at = (int)$db->value('SELECT `at` FROM `v4_tales` WHERE `id` = ?', [$id], 0);
    if ($at > 0) {
        courier_untell("stories.php?id={$id}", date('Y-m-d', $at), date('Y-m-d', $at + 3 * 86400));
    }
    return $db->exec("UPDATE `v4_tales` SET `kind` = 'gone', `head` = '', `body` = '', `watch` = '', `who` = 0, `them` = 0, `gang` = 0, `firm` = 0, `gangn` = '', `firmn` = '' WHERE `id` = ? AND `kind` <> 'gone'", [$id]) === 1;      // the row stays, so that it is not told again
}

/** Somebody is not to be named any more: stories go that have the name in plain letters, as a line of the record has that of a third. Those with a mark for them look after themselves. */
function tale_unname(string $name, int $userid = 0): void
{
    global $db;
    foreach ($userid > 0 ? names_had($userid) : [] as $r) {                         // and what they were called before
        tale_unname((string)$r['value']);
    }
    $said = courier_hushed([$name]);
    foreach ($name === '' ? [] : $db->all("SELECT `id`, `head`, `body`, `watch` FROM `v4_tales` WHERE `src` = 'l' AND `kind` <> 'gone' AND CONCAT(`head`, ' ', `body`, ' ', `watch`) LIKE ?", ['%' . addcslashes($name, '%_\\') . '%']) as $s) {
        $said("{$s['head']} {$s['body']} {$s['watch']}") ? tale_drop((int)$s['id']) : null;
    }
}

/**
 * A marked text with something put for every mark: $put(kind, number) gives [what is put, whether it ends with a full stop, whether it stands in for a name]. What stands in for a name
 * has a capital where a sentence begins, and a name with a full stop at its end takes the sentence's own for it.
 */
function tale_fill(string $text, Closure $put): string
{
    return (string)preg_replace_callback('/\[\[([pgf]):(\d+)\]\](\.?)/', function (array $m) use ($put, $text): string {
        [$say, $dot, $some] = $put($m[1][0], (int)$m[2][0]);
        $first = $m[0][1] === 0 || preg_match('/(?:[.!?]["\']?\s+|\n)$/', substr($text, max(0, $m[0][1] - 6), min(6, $m[0][1])));
        return ($some && $first ? ucfirst($say) : $say) . ($dot ? '' : $m[3][0]);
    }, $text, -1, $n, PREG_OFFSET_CAPTURE);
}

/* ---- reading ---- */

/**
 * Stories by what is asked of them, newest first: $where in SQL on `s`. Those whose subject is not to be named, or was taken away, are not among them. Each comes with the names
 * it needs most, as they are now (`who_name`, `them_name`, `gang_name`, `firm_name`; null for somebody not to be named and for what is gone). One query.
 */
function tale_list(string $where, array $args, int $most, int $from = 0): array
{
    global $db;
    $ok = fn (string $u): string => "`{$u}`.`fedjail` = 0" . staff_off_boards($u) . " AND NOT EXISTS (SELECT 1 FROM `v3_perks` AS `p{$u}` WHERE `p{$u}`.`perk` = 'unnamed' AND `p{$u}`.`userid` = `{$u}`.`userid`)";
    return $db->all("SELECT `s`.*, `u`.`username` AS `who_name`, `v`.`username` AS `them_name`, `g`.`gangNAME` AS `gang_name`, `f`.`name` AS `firm_name`,
                     (SELECT `state` FROM `v4_residents` WHERE `userid` = `s`.`who`) AS `who_state`, (SELECT `state` FROM `v4_residents` WHERE `userid` = `s`.`them`) AS `them_state` FROM `v4_tales` AS `s` LEFT JOIN `users` AS `u` ON `u`.`userid` = `s`.`who` AND `s`.`who` > 0 LEFT JOIN `users` AS `v` ON `v`.`userid` = `s`.`them` AND `s`.`them` > 0 AND {$ok('v')}
                     LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `s`.`gang` AND `s`.`gang` > 0 LEFT JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` AND `s`.`firm` > 0 AND `f`.`state` <> 'closed'
                     WHERE `s`.`kind` <> 'gone' AND (`s`.`who` = 0 OR (`u`.`userid` IS NOT NULL AND {$ok('u')})) AND {$where} ORDER BY `s`.`at` DESC, `s`.`id` DESC LIMIT " . max(1, $most) . ' OFFSET ' . max(0, $from), $args);
}

/** The story to put in front of somebody who has two minutes: the heaviest of the last day and a half that can be followed, the newer the better. One query. */
function tale_lead(?int $now = null): ?array
{
    $now ??= time();
    $all = tale_list("`s`.`at` > ? AND `s`.`kind` NOT IN ('gossip', 'leader')", [$now - 129600], 30);
    usort($all, fn (array $a, array $b): int => [(int)$b['weight'] - intdiv($now - (int)$b['at'], 3600), (int)$b['id']] <=> [(int)$a['weight'] - intdiv($now - (int)$a['at'], 3600), (int)$a['id']]);
    return $all[0] ?? null;
}

/**
 * The names behind the marks in these texts: ['p12' => [name, is a resident], 'g3' => [name, false, is gone], 'f9' => the same], as they are now. Somebody not to be named, or gone, has ''. What is
 * gone keeps the name it had, from $rows. One query, or none when $rows, from tale_list(), have them all.
 */
function tale_names(array $texts, array $rows = []): array
{
    global $db;
    preg_match_all('/\[\[([pgf]):(\d+)\]\]/', implode(' ', $texts), $m, PREG_SET_ORDER);
    $want = ['p' => [], 'g' => [], 'f' => []];
    foreach ($m as [, $k, $id]) {
        $want[$k][(int)$id] = (int)$id;
    }
    $names = $sql = [];
    foreach ($want['p'] as $id) {
        $names["p{$id}"] = ['', false];
    }
    foreach ($rows as $s) {
        foreach (['who' => 'p', 'them' => 'p', 'gang' => 'g', 'firm' => 'f'] as $col => $k) {
            $id = (int)($s[$col] ?? 0);
            if ($id === 0 || !isset($want[$k][$id])) {
                continue;
            }
            $name = $s["{$col}_name"] ?? null;
            if ($k === 'p' ? $name !== null : true) {
                $names["{$k}{$id}"] = $name === null ? [(string)($s["{$col}n"] ?? ''), false, true] : [tale_name($k, (string)$name), $k === 'p' && resident_named((string)$name)];
            }
            if (array_key_exists("{$col}_name", $s)) {                          // it came with the story: no need to ask again
                unset($want[$k][$id]);
            }
        }
    }
    if ($want['p']) {
        $sql[] = "SELECT 'p' AS `k`, `u`.`userid` AS `id`, `u`.`username` AS `name` FROM `users` AS `u` WHERE `u`.`userid` IN (" . implode(',', $want['p']) . ') AND `u`.`fedjail` = 0' . staff_off_boards('u') . " AND NOT EXISTS (SELECT 1 FROM `v3_perks` AS `x` WHERE `x`.`perk` = 'unnamed' AND `x`.`userid` = `u`.`userid`)";
    }
    if ($want['g']) {
        $sql[] = "SELECT 'g' AS `k`, `gangID` AS `id`, `gangNAME` AS `name` FROM `gangs` WHERE `gangID` IN (" . implode(',', $want['g']) . ')';
    }
    if ($want['f']) {
        $sql[] = "SELECT 'f' AS `k`, `id`, `name` FROM `v4_firms` WHERE `state` <> 'closed' AND `id` IN (" . implode(',', $want['f']) . ')';
    }
    foreach ($sql ? $db->all('(' . implode(') UNION ALL (', $sql) . ')') : [] as $r) {
        $names[$r['k'] . $r['id']] = [tale_name((string)$r['k'], (string)$r['name']), $r['k'] === 'p' && resident_named((string)$r['name'])];
    }
    return $names;
}

/**
 * Stories for the daily paper (Courier.php), of between two moments, the heaviest first: ['news' => pieces of news, 'columns' => gossip, profile and leader], each as the paper
 * prints a story, with the city's picture to go over it. Names of gangs and companies are put in as they are now; people stay as marks and are added to $people.
 */
function tale_print(int $from, int $to, array &$people): array
{
    $all = tale_list('`s`.`at` >= ? AND `s`.`at` < ?', [$from, $to], 40);
    $names = tale_names(array_merge([], ...array_map(fn (array $s): array => [$s['head'], $s['body'], $s['watch']], $all)), $all);
    $out = ['news' => [], 'columns' => []];
    foreach ($all as $s) {
        $put = fn (string $t): string => tale_fill($t, function (string $k, int $id) use ($names): array {
            $name = $k === 'p' ? "[[p:{$id}]]" : (string)($names[$k . $id][0] ?? '');
            return [$name !== '' ? $name : ($k === 'g' ? 'a gang' : 'a company'), str_ends_with($name, '.'), $name === ''];
        });
        $p = array_map($put, explode("\n", (string)$s['body']));
        foreach (courier_names_in([$s['head'], $s['body'], $s['watch']]) as $id) {
            $people[$id] = $names["p{$id}"] ?? ['', false];
        }
        $out[in_array($s['kind'], MCC_TALE_DESK, true) ? 'columns' : 'news'][] = ['t' => 'city', 'k' => MCC_TALE_KINDS[$s['kind']][0], 'h' => $put((string)$s['head']), 'p' => $p, 'u' => "stories.php?id={$s['id']}", 'd' => 'city', 'w' => (int)$s['weight'],
            'art' => ['hall' => 'chapel', 'gang' => 'street', 'firm' => 'vault'][MCC_TALE_KINDS[$s['kind']][2]] ?? 'press'] + ($s['src'] === 'e' ? act_paper_mark($s) : []);
    }
    usort($out['news'], fn (array $a, array $b): int => $b['w'] <=> $a['w']);
    return $out;
}

/** The name of a person, a gang (g) or a company (f), as the game stores it, as plain words that are safe to put marks round. */
function tale_name(string $kind, string $name): string
{
    return courier_plain($kind === 'g' ? gang_plain($name) : resident_plain($name));
}

/** A stored text as plain words. $mark: say of residents that they are. */
function tale_plain(string $text, array $names, bool $mark = false): string
{
    return tale_fill($text, function (string $k, int $id) use ($names, $mark): array {
        [$name, $resident] = $names[$k . $id] ?? ['', false];
        $say = $name . ($mark && $resident ? ' (resident)' : '');
        return $name === '' ? [['p' => 'somebody', 'g' => 'a gang', 'f' => 'a company'][$k], false, true] : [$say, str_ends_with($say, '.'), false];
    });
}

resident_house_step('tales', MCC_TALE_EVERY, function (array &$m): void {
    $now = time();
    if (($m['tales_tidy'] ?? 0) < $now - 6 * 3600) {
        $m['tales_tidy'] = $now;
        tale_tidy($now);
    }
    if (!act_paper_step($now) && !tale_desk($now)) {                           // one of the three in a round
        tale_step($now);
    }
});
