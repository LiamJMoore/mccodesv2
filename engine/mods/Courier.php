<?php
declare(strict_types=1);

/**
 * LMCodes: the daily paper (newspaper.php). One edition a day, the same for everybody and unchanged afterwards.
 *
 * The first page anybody opens after midnight, or the first reader if they are quicker, has the edition for that day made:
 * courier_gather() (CourierNews.php) reads what happened the day before, courier_compose() picks a lead by weight and writes
 * everything from the templates in engine/courier/, courier_picture() (CourierArt.php) draws, and the lot is stored in one row
 * of v4_courier. From then on a reader costs one query. Every choice that looks like luck comes from the date.
 *
 * In a stored text a player is [[p:12]]; the names as they were that day are kept beside it, so an old edition does not change
 * when somebody changes their name, and staff can take a name or a word out of one (courier_strike()).
 */
const MCC_COURIER_TALES = 4;                   // risings and fallings in the short list inside
const MCC_COURIER_TRIES = 3;                // goes at the safe, a day
const MCC_COURIER_PRIZE = 0.4;              // percent of a day's work for opening it: less than half a juror's fee
const MCC_COURIER_BACK = 31;                // back numbers on one page of the list

/** What the paper is called: a setting, changed on newspaper.php?see=desk. Plain text. */
function courier_name(): string
{
    $name = trim((string)($GLOBALS['set']['paper_name'] ?? ''));
    return $name !== '' ? $name : 'The Evening Courier';
}

/** The data files of engine/courier/, read once. */
function courier_words(string $file): array
{
    return once("courier_{$file}", fn (): array => require dirname(__DIR__) . "/courier/{$file}.php");
}

/* ---- kept as text: the database is latin1, and so are names ---- */

function courier_pack(array $data): string
{
    array_walk_recursive($data, function (mixed &$v): void {
        $v = is_string($v) ? mb_convert_encoding($v, 'UTF-8', 'Windows-1252') : $v;
    });
    return json_encode($data, JSON_THROW_ON_ERROR);
}

function courier_unpack(string $text): array
{
    $data = json_decode($text, true) ?: [];
    array_walk_recursive($data, function (mixed &$v): void {
        $v = is_string($v) ? mb_convert_encoding($v, 'Windows-1252', 'UTF-8') : $v;
    });
    return $data;
}

/* ---- writing ---- */

/** The lines of a list that can be said with these facts. $who: where some of them name the person it is about, only those. */
function courier_fits(array $lines, array $facts, bool $who = false): array
{
    $ok = array_filter($lines, function (string $line) use ($facts): bool {
        preg_match_all('/\{(\w+)\}/', $line, $m);
        return !array_filter($m[1], fn (string $k): bool => ($facts[$k] ?? '') === '');
    });
    $named = $who && isset($facts['who']) ? array_filter($ok, fn (string $line): bool => str_contains($line, '{who}')) : [];
    return $named ?: $ok;
}

/** One of $lines, filled in, and not one of $avoid (what the last edition used) if there is any other. $used collects what was chosen. */
function courier_say(array $lines, array $facts, Closure $r, array $avoid, array &$used, bool $who = false): string
{
    $lines = courier_fits($lines, $facts, $who);
    if (!$lines) {
        return '';
    }
    $key = fn (string $line): string => substr(md5($line), 0, 6);
    $fresh = array_filter($lines, fn (string $line): bool => !in_array($key($line), $avoid, true) && !in_array($key($line), $used, true));
    $lines = array_values($fresh ?: $lines);
    $line = $lines[$r(0, count($lines) - 1)];
    $used[] = $key($line);
    $fill = [];
    foreach ($facts as $k => $v) {
        $fill['{' . $k . '}'] = (string)$v;
    }
    $text = ucfirst(strtr($line, $fill));
    return (string)preg_replace(['/\bthe The\b/', '/\bThe The\b/', '/\.\.(?!\.)/'], ['the', 'The', '.'], $text);
}

/** A story as it is printed: ['t', 'k' => over it, 'h' => headline, 'p' => sentences, 'u' => the page it leads to, 'd' => department, and 'npc' if only residents are in it]. $long: how many sentences. */
function courier_write(array $story, int $long, Closure $r, array $avoid, array &$used): array
{
    $T = courier_words('stories')[$story['t']];
    $p = [courier_say($T['a'], $story['f'], $r, $avoid, $used, true)];
    if ($long > 1) {
        $p[] = courier_say($T['b'], $story['f'], $r, $avoid, $used);
    }
    if ($long > 3 && count(courier_fits($T['b'], $story['f'])) > 1) {                                     // a lead has room for one more, before the last word
        $p[] = courier_say($T['b'], $story['f'], $r, [...$avoid, ...$used], $used);
    }
    if ($long > 2) {
        $p[] = courier_say($T['c'], $story['f'], $r, $avoid, $used);
    }
    $p = array_values(array_unique(array_filter($p)));
    isset($story['q']) ? $p[] = $story['q'] : null;                                                       // what they said to the night desk (Cuttings.php)
    return ['t' => $story['t'], 'k' => $T['k'], 'h' => $long > 1 ? courier_say($T['h'], $story['f'], $r, $avoid, $used) : '', 'p' => $p, 'u' => $T['u'], 'd' => $T['d']] + (($story['npc'] ?? false) ? ['npc' => 1] : []);
}

/** A piece the city wrote about itself, for a quiet day. */
function courier_feature(int $n): array
{
    $all = courier_words('city')['features'];
    [$k, $pic, $h, $text] = $all[$n % count($all)];
    return ['t' => 'city', 'k' => $k, 'h' => $h, 'p' => [$text], 'u' => '', 'd' => 'city', 'art' => $pic];
}

/** How many times this player is in a story. */
function courier_names_in(array $facts): array
{
    return preg_match_all('/\[\[p:(\d+)\]\]/', implode(' ', $facts), $m) ? array_unique(array_map('intval', $m[1])) : [];
}

/**
 * Pick, weigh and write. $news is what courier_gather() returned, $prev the edition before or [], $seed the number of the day, $to its midnight.
 * Returns ['data' => what is kept, 'pics' => slot => story to draw].
 */
function courier_compose(array $news, array $prev, int $no, int $seed, int $to): array
{
    $r = art_random($seed);
    [$act, $tales] = act_paper_front($news['tales']['news'] ?? []);              // who rose and who fell (Tales.php). They have the room that players leave. What came over a city (engine/acts/paper.php) has a place of its own
    $avoid = $prev['used'] ?? [];
    $used = [];
    $led = $prev['lead']['t'] ?? '';
    $list = [];
    foreach ($news['stories'] as $i => $s) {
        $list[] = ['w' => $s['w'] - ($s['t'] === $led ? 9 : 0), 'i' => $i] + $s;       // two mornings running is one too many, all else being near
    }
    $npc = fn (array $s): bool => $s['npc'] ?? false;
    usort($list, fn (array $a, array $b): int => [$npc($a), $b['w'], $a['i']] <=> [$npc($b), $a['w'], $b['i']]);         // what residents did waits until players have been told of

    // the front page: a lead and up to three more, of different kinds, and nobody on it twice. What a player did gets on more easily than the rest, and one story at the most is residents'
    $front = $kinds = [];
    $seen = $act === null ? [] : courier_names_in([$act['h'], ...$act['p']]);
    $places = $act === null ? 4 : 3;
    foreach ($list as $k => $s) {
        $who = courier_names_in($s['f']);
        if (count($front) >= $places || $s['w'] < ($s['by'] > 0 && !$npc($s) ? 18 : ($front ? 24 : 30)) || isset($kinds[$s['t']]) || ($npc($s) && array_filter($front, $npc)) || array_intersect($who, $seen)) {
            continue;
        }
        $front[] = $s;
        $kinds[$s['t']] = true;
        array_push($seen, ...$who);
        unset($list[$k]);
    }
    $said = array_column(array_filter($news['stories'], fn (array $s): bool => isset($s['q'])), null, 'q');      // answers not printed yet
    foreach ($front as $s) {
        unset($said[$s['q'] ?? '']);
    }
    $pics = [];
    $features = 0;
    $tales = array_values(array_filter($tales, fn (array $s): bool => !array_intersect(courier_names_in([$s['h'], ...$s['p']]), $seen)));
    $tell = function () use (&$tales, &$seen): ?array {                          // the next one about somebody who is not on the page yet
        foreach ($tales as $i => $s) {
            $who = courier_names_in([$s['h'], ...$s['p']]);
            if (!array_intersect($who, $seen)) {
                unset($tales[$i]);
                array_push($seen, ...$who);
                return array_diff_key($s, ['w' => 1]);
            }
        }
        return null;
    };
    $over = $act === null ? null : ['t' => 'act', 'pic' => $act['act'], 'f' => [], 'by' => 0, 'city' => 0];
    $leads = $act !== null && (!$front || $act['w'] >= MCC_ACT_PAPER_LEAD);
    if ($leads) {
        $lead = array_diff_key($act, ['w' => 1, 'act' => 1]);
        $pics['lead'] = $over;
    } elseif ($front) {
        $lead = courier_write($front[0], 4, $r, $avoid, $used);
        $lead += ['f' => $front[0]['f']] + array_intersect_key($front[0], ['q' => 1]);     // kept for the outside writer (CourierWriter.php)
        $pics['lead'] = $front[0];
    } else {
        $lead = $tell() ?? courier_feature($no * 3 + $features++);
        $pics['lead'] = ['t' => 'city', 'pic' => ['art' => $lead['art']], 'f' => [], 'by' => 0, 'city' => 0];
    }
    $seconds = [];
    if ($act !== null && !$leads) {
        $seconds[] = ['p' => array_slice($act['p'], 0, 5)] + array_diff_key($act, ['w' => 1, 'act' => 1]);
        $pics['second'] = $over;
    }
    foreach (array_slice($front, $leads ? 0 : 1) as $s) {
        $seconds[] = courier_write($s, count($seconds) === 0 ? 3 : 2, $r, $avoid, $used);
        isset($pics['second']) ? null : $pics['second'] = $s;
    }
    while (count($seconds) < 3) {                       // the city always has something to say for itself
        $f = $tell() ?? courier_feature($no * 3 + $features++);
        $seconds[] = $f;
        isset($pics['second']) ? null : $pics['second'] = ['t' => 'city', 'pic' => ['art' => $f['art']], 'f' => [], 'by' => 0, 'city' => 0];
    }

    // the departments: one sentence each, nobody in more than two of them. Players' news first; residents get two places in each at the most, and one for a kind of story
    $brief = ['city' => [], 'money' => [], 'sport' => [], 'courts' => []];
    $count = array_count_values($seen);
    $told = [];
    $put = function (string $d, array $facts, string $kind, bool $theirs, Closure $words) use (&$brief, &$count, &$told): void {
        $who = courier_names_in($facts);
        if (count($brief[$d]) >= 5 || array_filter($who, fn (int $id): bool => ($count[$id] ?? 0) >= 2) || ($theirs && (($told[$d] ?? 0) >= 2 || isset($told["{$d} {$kind}"])))) {
            return;
        }
        $brief[$d][] = $words();
        foreach ($who as $id) {
            $count[$id] = ($count[$id] ?? 0) + 1;
        }
        if ($theirs) {
            $told[$d] = ($told[$d] ?? 0) + 1;
            $told["{$d} {$kind}"] = true;
        }
    };
    foreach ([false, true] as $theirs) {
        foreach ($list as $s) {
            if ($npc($s) !== $theirs || in_array($s['t'], ['wed', 'foal', 'raced', 'verdict'], true)) {
                continue;                                // weddings, foals, results and verdicts have lists of their own
            }
            $put(courier_words('stories')[$s['t']]['d'], $s['f'], $s['t'], $theirs, function () use ($s, $r, $avoid, &$used, &$said): array {
                $w = courier_write($s, 1, $r, $avoid, $used);
                unset($said[$s['q'] ?? '']);
                return [implode(' ', $w['p']), $w['u']];
            });
        }
        foreach ($news['lines'] as [$who, $text, $kind, $npcs]) {
            if ($npcs === $theirs) {
                $put(['money' => 'money', 'crime' => 'courts', 'fight' => 'sport'][$kind] ?? 'city', [$who, $text], "line {$kind}", $theirs, fn (): array => [ucfirst(trim("{$who} " . rtrim($text, '.'))) . '.', '']);
            }
        }
    }
    $filler = courier_words('city')['briefs'];
    for ($i = 0; count($brief['city']) < 4; $i++) {
        $brief['city'][] = [$filler[($no * 4 + $i) % count($filler)], ''];
    }

    // the sky, as anybody who looks out of the window would have it: often right
    $sky = [];
    $eye = ['certain' => 0, 'right' => 60, 'warned' => 0];
    foreach (array_slice(weather_cities(), 0, 5) as $city) {
        $was = weather_at($city, $to - 43200);
        $w = weather_forecast($city, $to + 43200, $eye, $to);
        $sky[] = [city_name($city), $w['icon'], (string)$w['name'], (int)$w['temp'], (string)$was['name']];
    }
    $city = courier_words('city');
    $ads = [];
    for ($i = 0; $i < 4; $i++) {
        $ads[] = ($no * 4 + $i) % count($city['ads']);
    }
    $rise = [];
    foreach (array_slice($tales, 0, MCC_COURIER_TALES) as $s) {
        $rise[] = ['h' => $s['h'], 'p' => $s['p'][0], 'u' => $s['u']];
    }
    $columns = array_map(fn (array $s): array => array_diff_key($s, ['w' => 1, 'art' => 1]), $news['tales']['columns'] ?? []);
    $keep = array_diff_key($news, ['stories' => 1, 'lines' => 1, 'tales' => 1]) + ['tales' => ['rise' => $rise, 'columns' => $columns]];
    return ['pics' => $pics, 'data' => ['lead' => $lead, 'seconds' => $seconds, 'brief' => $brief, 'said' => array_map(fn (array $s): array => [$s['line'], $s['q']], array_slice(array_values($said), 0, MCC_PRESS_LIST)), 'sky' => $sky, 'ear' => $city['ears'][$no % count($city['ears'])],
        'caption' => $leads ? act_paper_caption($act['act']) : $city['captions'][$no % count($city['captions'])], 'ads' => $ads, 'part' => ($no - 1) % count($city['serial'][1]), 'safe' => courier_safe($seed), 'used' => $used] + $keep];
}

/* ---- the safe: a puzzle a day ---- */

/** Everything a clue can say about three figures: the words, and whether it is so. */
function courier_clues(int $n): array
{
    [$a, $b, $c] = [intdiv($n, 100), intdiv($n, 10) % 10, $n % 10];
    $words = ['no', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];
    $order = [$a, $b, $c];
    sort($order);
    $odd = $a % 2 + $b % 2 + $c % 2;
    return [
        'The three of them add up to ' . ($a + $b + $c) . '.',
        ['The first and the last are the same.', $a > $c ? 'The first is more than the last.' : 'The last is more than the first.'][$a === $c ? 0 : 1],
        ['The middle one is the same as the first.', $b > $a ? 'The middle one is more than the first.' : 'The middle one is less than the first.'][$a === $b ? 0 : 1],
        $odd === 0 ? 'Not one of them is odd.' : ($odd === 3 ? 'All of them are odd.' : ucfirst($words[$odd]) . ($odd === 1 ? ' of them is odd.' : ' of them are odd.')),
        abs($a - $c) === 0 ? 'Between the first and the last there is nothing to choose.' : 'The first and the last are ' . $words[abs($a - $c)] . ' apart.',
        abs($b - $c) === 0 ? 'The last two are twins.' : 'The last two are ' . $words[abs($b - $c)] . ' apart.',
        $order[0] === 0 ? 'There is a nought in it.' : 'There is no nought in it.',
        'The biggest of them is ' . $words[$order[2]] . '.',
        $a * $b === 0 ? 'The first times the second comes to nothing.' : 'The first times the second is ' . $a * $b . '.',
        $n % 3 === 0 ? 'Read as one number, it divides by three.' : 'Read as one number, it does not divide by three.',
    ];
}

/** The safe for a day: ['code' => '407', 'clues' => [...]]. The clues have one answer between them, and none of them can be left out. */
function courier_safe(int $day): array
{
    $r = art_random($day * 31 + 407);
    $code = $r(100, 999);
    $say = courier_clues($code);
    $order = array_keys($say);
    for ($i = count($order) - 1; $i > 0; $i--) {
        $j = $r(0, $i);
        [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
    }
    $fits = array_fill_keys($order, []);
    for ($n = 0; $n < 1000; $n++) {
        foreach (courier_clues($n) as $k => $text) {
            if ($text === $say[$k]) {
                $fits[$k][$n] = true;
            }
        }
    }
    $left = fn (array $keys): int => count(array_intersect_key(...array_merge([array_fill(0, 1000, true)], array_map(fn (int $k): array => $fits[$k], $keys))));
    $keys = [];
    foreach ($order as $k) {
        if ($left([...$keys, $k]) < $left($keys)) {
            $keys[] = $k;
        }
    }
    foreach ($keys as $k) {
        $less = array_values(array_diff($keys, [$k]));
        if ($left($less) === $left($keys)) {
            $keys = $less;
        }
    }
    if ($left($keys) > 1) {                                                          // a few numbers cannot be told apart by these alone
        $say['x'] = 'The first is ' . intdiv($code, 100) . ', and the middle one is ' . (intdiv($code, 10) % 10) . '.';
        $keys[] = 'x';
    }
    return ['code' => (string)$code, 'clues' => array_map(fn (int|string $k): string => $say[$k], $keys)];
}

/** What this player has done with today's safe: ['tries', 'said' => ['123', ...], 'opened']. One query. */
function courier_safe_mine(string $day, int $userid): array
{
    global $db;
    $r = $db->row('SELECT `tries`, `said`, `opened` FROM `v4_courier_safe` WHERE `day` = ? AND `userid` = ?', [$day, $userid]);
    return ['tries' => (int)($r['tries'] ?? 0), 'said' => array_filter(explode(',', (string)($r['said'] ?? ''))), 'opened' => (int)($r['opened'] ?? 0) > 0];
}

/** Try the handle. Three goes a day, one prize, today's paper only. Returns the card to show. */
function courier_safe_try(array $ir, array $edition, string $code): string
{
    global $db;
    if (!preg_match('/^\d{3}$/', $code)) {
        return play_outcome('info', 'Three figures', 'The dial takes three figures, no more and no fewer. That did not count as a go.');
    }
    if ($edition['day'] !== date('Y-m-d')) {
        return play_outcome('info', 'Yesterday\'s safe', 'It has been emptied. Today\'s paper has another.');
    }
    $me = (int)$ir['userid'];
    $right = hash_equals((string)$edition['data']['safe']['code'], $code);
    [$how, $left, $pay] = $db->transaction(function () use ($db, $me, $edition, $code, $right): array {
        $db->exec('INSERT IGNORE INTO `v4_courier_safe` (`day`, `userid`) VALUES (?, ?)', [$edition['day'], $me]);
        $row = $db->row('SELECT * FROM `v4_courier_safe` WHERE `day` = ? AND `userid` = ? FOR UPDATE', [$edition['day'], $me]);
        $tries = (int)$row['tries'];
        $said = array_filter(explode(',', (string)$row['said']));
        if ((int)$row['opened'] > 0) {
            return ['had', 0, 0];
        }
        if ($tries >= MCC_COURIER_TRIES) {
            return ['out', 0, 0];
        }
        if (in_array($code, $said, true)) {
            return ['same', MCC_COURIER_TRIES - $tries, 0];
        }
        $said[] = $code;
        $db->exec('UPDATE `v4_courier_safe` SET `tries` = ?, `said` = ?, `opened` = ? WHERE `day` = ? AND `userid` = ?', [$tries + 1, implode(',', $said), $right ? time() : 0, $edition['day'], $me]);
        if (!$right) {
            return ['wrong', MCC_COURIER_TRIES - $tries - 1, 0];
        }
        $pay = days_share(MCC_COURIER_PRIZE, (int)$db->value('SELECT `level` FROM `users` WHERE `userid` = ?', [$me], 1));
        wallet_give($me, 'money', $pay);
        return ['open', 0, $pay];
    });
    return match ($how) {
        'open' => play_outcome('win', 'It opens', 'Inside there is an envelope, and a note from the puzzle editor saying that you were not supposed to be this quick.', ['money' => $pay]),
        'had' => play_outcome('info', 'It is open', 'You have had what was in it. There is another tomorrow.'),
        'out' => play_outcome('info', 'The handle will not turn', 'That was your third go. The answer is in tomorrow\'s paper.'),
        'same' => play_outcome('info', 'You have tried that', 'It was wrong then as well. It did not count as a go.'),
        default => play_outcome('lose', 'Not that', $left > 0 ? "Something inside goes clunk. You have {$left} more " . ($left === 1 ? 'go' : 'goes') . ' today.' : 'Something inside goes clunk, and the handle locks. The answer is in tomorrow\'s paper.'),
    };
}

/* ---- the editions ---- */

/** A stored edition ready to print, or null. $day is YYYY-MM-DD. One query. */
function courier_open(string $day): ?array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_courier` WHERE `day` = ?', [$day]);
    if ($r === null) {
        return null;
    }
    return ['data' => courier_unpack($r['data']), 'art' => json_decode((string)$r['art'], true) ?: [], 'no' => (int)$r['no'], 'made' => (int)$r['made']] + $r;
}

/** Today's edition, made now if nobody has had it made. Null only if it cannot be made, which staff see on the health page. */
function courier_today(): ?array
{
    $day = date('Y-m-d');
    return courier_open($day) ?? backstage(function () use ($day): ?array {
        $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + courier_make($day);      // the city's timed work, not this page's
        return courier_open($day);
    });
}

/** Make the edition for a day, once, however many ask at the same moment. Returns how many queries it took. */
function courier_make(string $day): int
{
    global $db;
    $from = $db->num_queries;
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_courier_', LEFT(MD5(DATABASE()), 16)), 8)") !== 1) {
        return $db->num_queries - $from;
    }
    try {
        if ($db->value('SELECT 1 FROM `v4_courier` WHERE `day` = ?', [$day]) === null) {
            $last = $db->row('SELECT `day`, `no`, `data` FROM `v4_courier` WHERE `day` < ? ORDER BY `day` DESC LIMIT 1', [$day]);
            $prev = $last === null ? [] : courier_unpack($last['data']);
            $no = (int)($last['no'] ?? 0) + 1;
            $to = strtotime($day);
            $news = courier_gather(strtotime('-1 day', $to), $to, $prev);
            $news['tales'] = tale_print(strtotime('-1 day', $to), $to, $news['people']);
            if ($last !== null) {                        // how the last safe went
                $won = $db->all("SELECT `s`.`userid`, `u`.`username` FROM `v4_courier_safe` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `s`.`day` = ? AND `s`.`opened` > 0 ORDER BY `s`.`opened`, `s`.`userid` LIMIT 200", [$last['day']]);
                $first = $won && !isset(courier_hush()[(int)$won[0]['userid']]) ? (int)$won[0]['userid'] : 0;
                if ($first > 0) {
                    $news['people'][$first] = [courier_plain(resident_plain((string)$won[0]['username'])), false];
                }
                $news['was'] = ['code' => (string)($prev['safe']['code'] ?? ''), 'won' => count($won), 'first' => $first];
            }
            $made = courier_compose($news, $prev, $no, intdiv($to + (int)date('Z', $to), 86400), $to);
            $art = [];
            foreach ($made['pics'] as $slot => $story) {
                $art[$slot] = (string)backstage(fn (): string => courier_picture($story), '');
            }
            $staff = (string)$db->value('SELECT `content` FROM `papercontent` LIMIT 1', [], '');
            $head = substr(courier_flat($made['data']['lead']['h'], $made['data']['people']), 0, 250);
            $db->transaction(function () use ($db, $day, $no, $head, $made, $art, $staff, $last): void {
                $new = $db->exec('INSERT IGNORE INTO `v4_courier` (`day`, `no`, `name`, `head`, `data`, `art`, `staff`, `made`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$day, $no, substr(courier_name(), 0, 60), $head, courier_pack($made['data']), json_encode($art, JSON_THROW_ON_ERROR), $staff, time()]);
                $new === 1 ? cuttings_file($day, $made['data']) : null;                    // whoever is on the front is told, with the page (Cuttings.php)
                if ($last !== null) {                    // the staff could change their column until midnight; now it is history
                    $db->exec('UPDATE `v4_courier` SET `staff` = ? WHERE `day` = ?', [$staff, $last['day']]);
                }
                $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_courier_day'", [$day]);
            });
        }
    } finally {
        $db->value("SELECT RELEASE_LOCK(CONCAT('mcc_courier_', LEFT(MD5(DATABASE()), 16)))");
    }
    return $db->num_queries - $from;
}

/** The clock: the first page after midnight has the paper made when it has been sent, so that the first reader need not wait. Always ''. */
function courier_tick(array $ir): string
{
    if ((string)($GLOBALS['set']['engine_courier_day'] ?? '') !== date('Y-m-d') && basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) !== 'newspaper.php') {
        register_shutdown_function(fn (): ?array => courier_today());
    }
    return '';
}

/** The back numbers, newest first: day, no, head, name. $month 'YYYY-MM' or '' for the latest. */
function courier_back(string $month = ''): array
{
    global $db;
    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)
        ? $db->all('SELECT `day`, `no`, `name`, `head` FROM `v4_courier` WHERE `day` BETWEEN ? AND ? ORDER BY `day` DESC', ["{$month}-01", date('Y-m-t', strtotime("{$month}-01"))])
        : $db->all('SELECT `day`, `no`, `name`, `head` FROM `v4_courier` ORDER BY `day` DESC LIMIT ' . MCC_COURIER_BACK);
}

/**
 * Staff: take words out of an edition already printed. A player's name goes from the list of names and is not a link any more.
 * Returns how many places it was in.
 */
function courier_strike(string $day, string $words): int
{
    global $db;
    return $db->transaction(function () use ($db, $day, $words): int {
        $r = $db->row('SELECT `data`, `head`, `staff` FROM `v4_courier` WHERE `day` = ? FOR UPDATE', [$day]);
        if ($r === null || strlen($words) < 3) {
            return 0;
        }
        $n = 0;
        $data = courier_unpack($r['data']);
        $gone = str_repeat('-', 6);
        foreach ($data['people'] as $id => [$name]) {
            if (strcasecmp($name, $words) === 0) {
                $data['people'][$id] = ['', false];
                $n++;
            }
        }
        foreach (['lead', 'lead_was', 'seconds', 'brief', 'said', 'people', 'races', 'wed', 'born', 'market', 'tales'] as $part) {
            if (is_array($data[$part] ?? null)) {
                array_walk_recursive($data[$part], function (mixed &$v, mixed $k) use ($words, $gone, &$n): void {
                    if (is_string($v) && !in_array($k, ['t', 'u', 'd', 'art'], true)) {
                        $v = str_ireplace($words, $gone, $v, $hits);
                        $n += $hits;
                    }
                });
            }
        }
        $head = str_ireplace($words, $gone, $r['head'], $hits);
        $staff = str_ireplace($words, $gone, $r['staff'], $more);
        $n += $hits + $more;
        if ($n > 0) {
            $db->exec('UPDATE `v4_courier` SET `data` = ?, `head` = ?, `staff` = ? WHERE `day` = ?', [courier_pack($data), $head, $staff, $day]);
        }
        return $n;
    });
}

/** Take a story, known by the page it leads to, out of the editions of these days: its place on the front says so, and elsewhere there is one piece fewer. */
function courier_untell(string $to, string $from, string $until): void
{
    global $db;
    $db->transaction(function () use ($db, $to, $from, $until): void {
        foreach ($db->all('SELECT `day`, `data`, `head` FROM `v4_courier` WHERE `day` BETWEEN ? AND ? FOR UPDATE', [$from, $until]) as $r) {
            $data = courier_unpack($r['data']);
            $was = serialize($data);
            $other = fn (mixed $s): bool => !is_array($s) || ($s['u'] ?? '') !== $to;
            if (!$other($data['lead'] ?? null)) {
                $data['lead'] = ['h' => 'Taken out', 'p' => ['There was a story here. The paper has taken it back, and the space is left as it is.'], 'u' => ''] + $data['lead'];
                unset($data['lead_was']);                // nor is what stood there before the AI writer had it to be put back, or written again
                $r['head'] = 'Taken out';
            }
            foreach ([&$data['seconds'], &$data['tales']['rise'], &$data['tales']['columns']] as &$part) {
                $part = array_values(array_filter($part ?? [], $other));
            }
            unset($part);
            if (serialize($data) !== $was) {
                $db->exec('UPDATE `v4_courier` SET `data` = ?, `head` = ? WHERE `day` = ?', [courier_pack($data), $r['head'], $r['day']]);
            }
        }
    });
}

/** Keep a player's name out of the editions made from now on, or let it back in. */
function courier_unname(int $userid, bool $out): void
{
    global $db;
    $out ? $db->exec("INSERT INTO `v3_perks` (`userid`, `perk`, `value`, `bought`) VALUES (?, 'unnamed', '1', ?) ON DUPLICATE KEY UPDATE `value` = '1'", [$userid, time()])
        : $db->exec("DELETE FROM `v3_perks` WHERE `userid` = ? AND `perk` = 'unnamed'", [$userid]);
    $out ? tale_unname((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$userid], ''), $userid) : null;
    $GLOBALS['mcc_perks_stale'][$userid] = true;
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'courier_tick');
