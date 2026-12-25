<?php
declare(strict_types=1);

/**
 * LMCodes: Earwig, the feed on the phone. The city's own people, its shops, powers and machines post there, and so do players.
 *
 * How the city writes. Nothing is made up on a view and nothing is asked of anybody outside: every line was written beforehand, in
 * engine/feed/, and is chosen by plain rules from what truly happened (feed_news()). About every twenty minutes one request takes the
 * turn (feed_clock()), looks at what is new since the last one and stores whatever is to be said, answers included, each with its own
 * moment; an answer whose moment has not come is not shown. A piece is not used again for MCC_FEED_AGAIN days: when all that fits has
 * been said, nothing is.
 *
 * What the city may talk about: what was public when it happened. Never mail, chat, notes, photographs, spies, evidence or staff. Nobody
 * in federal jail or who has asked not to be named is named, on the day or later: a name is stored as [[p:number]] and read on showing.
 */
const MCC_FEED_NAME = 'Earwig';
const MCC_FEED_MAX = 240;                       // letters in a post
const MCC_FEED_BURST = [3, 60];                 // so many posts and answers in so many seconds
const MCC_FEED_DAY = ['posts' => 12, 'answers' => 50, 'likes' => 300, 'ears' => 60];      // a player's most in a day
const MCC_FEED_AGAIN = 35;                      // days before a piece may come round again
const MCC_FEED_BEAT = 1200;                     // seconds between two looks at the city
const MCC_FEED_BACK = 60;                       // hours that are filled in after a gap, or on the first day
const MCC_FEED_NEWS_DAY = 9;                    // threads about the news in a day, at most
const MCC_FEED_ROW_DAYS = 3;
const MCC_FEED_RING = 600;                      // seconds between two rings about answers
const MCC_FEED_KEEP = 120;                      // days a post is kept
const MCC_FEED_TIDY = 200;                      // threads older than that which one turn takes away: some 14,000 in a day
/** Ears are pride and nothing else: [from how many, what it is called]. */
const MCC_FEED_RANKS = [[1, 'Muttering'], [5, 'Overheard'], [15, 'Talk of the street'], [40, 'Talk of the town'], [100, 'Heard through walls']];

/** Where a line of the Wire has another player's name in it: [what it looks like, whether it can only be a player]. The name is kept as a number too. */
const MCC_FEED_OTHERS = [
    ['~^(?:mugged|beat) (?<n>.+?) (?:at the Battle Tent )?for \$[\d,]+$~', true], ['~ at dice from (?<n>.+)$~', true], ["~ from (?<n>.+) at Grist's table$~", true], ['~^kept .+\. (?<n>.+) laid down the wrong hand$~', true],
    ['~, past (?<n>.+)$~', false], ['~ hold on to .+ against (?<n>.+)$~', false], ['~ knocked out (?<n>.+) in the ~', false],
];

/* ---- the words ---- */

/** The city's own: id => ['name', 'is', 'group', 'city', 'face', 'bio', 'hours', 'shop']. */
function feed_cast(): array
{
    return once('feed_cast', function (): array {
        global $db;
        $out = [];
        foreach (require dirname(__DIR__) . '/feed/cast.php' as $id => $c) {
            $out[$id] = ['name' => $c[0], 'is' => $c[1], 'group' => $c[2], 'city' => $c[3], 'face' => $c[4], 'bio' => $c[5], 'hours' => $c[6], 'shop' => $c[7] ?? 0];
        }
        $shops = array_filter(array_column($out, 'shop'));
        $names = array_column($db->all('SELECT `shopID`, `shopNAME` FROM `shops` WHERE `shopID` IN (' . implode(',', array_map('intval', $shops)) . ')'), 'shopNAME', 'shopID');
        foreach ($out as $id => $c) {
            if ($c['shop'] > 0) {
                if (!isset($names[$c['shop']])) {           // staff have shut it
                    unset($out[$id]);
                    continue;
                }
                $out[$id]['name'] = html_entity_decode((string)$names[$c['shop']], ENT_QUOTES, 'ISO-8859-1');
            }
        }
        return $out;
    });
}

/** One of the word files as threads: section => [['id', 'voice', 'when', 'text', 'say', 'then' => [[voice, when, text], ...]], ...]. */
function feed_book(string $file): array
{
    static $kept = [];
    if (isset($kept[$file])) {
        return $kept[$file];
    }
    $out = [];
    $kind = $file;
    $now = null;
    $end = function () use (&$out, &$kind, &$now): void {
        if ($now !== null) {
            $out[$kind][] = $now;
        }
        $now = null;
    };
    foreach (explode("\n", (require dirname(__DIR__) . "/feed/{$file}.php") . ($file === 'events' ? "\n\n" . require dirname(__DIR__) . '/power/feed.php' : '')) as $line) {
        $line = rtrim($line);
        if ($line === '') {
            $end();
        } elseif ($line[0] === '#') {
            $end();
            $kind = trim(substr($line, 1));
            $out[$kind] ??= [];
        } elseif (preg_match('/^(>\s*)?(?:@(\w+)\s+)?([a-z0-9*]+)(?:\s+\[([a-z0-9,]+)\])?: (.+)$/', $line, $m)) {
            $when = $m[4] === '' ? [] : explode(',', $m[4]);
            if ($m[1] !== '' && $now !== null) {
                $now['then'][] = [$m[3], $when, $m[5]];
            } else {
                $end();
                $now = ['id' => substr($kind, 0, 12) . ':' . substr(md5($m[3] . $m[5]), 0, 12), 'voice' => $m[3], 'when' => $when, 'say' => $m[2], 'text' => $m[5], 'then' => []];
            }
        } else {
            throw new LogicException("engine/feed/{$file}.php has a line that cannot be read: {$line}");
        }
    }
    $end();
    return $kept[$file] = $out;
}

/** The rows: key => ['tag', 'ask', 'a', 'b', 'open' => [threads], 'on' => .., 'enda' => .., 'endb' => .., 'endtie' => ..]. */
function feed_rows(): array
{
    return once('feed_rows', function (): array {
        $out = [];
        foreach (feed_book('rows') as $head => $threads) {
            [$key, $tag, $ask, $a, $b] = array_map('trim', explode('|', $head));
            $out[$key] = ['tag' => $tag, 'ask' => $ask, 'a' => $a, 'b' => $b, 'open' => [], 'on' => [], 'enda' => [], 'endb' => [], 'endtie' => []];
            foreach ($threads as $t) {
                $out[$key][in_array($t['say'], ['open', 'on'], true) ? $t['say'] : 'end' . $t['say']][] = $t;
            }
        }
        return $out;
    });
}

/** The answers: ['quiet' => words, 'topics' => topic => [words], 'lines' => topic => [[voice or '', text, piece], ...]]. */
function feed_answers(): array
{
    return once('feed_answers', function (): array {
        $out = ['quiet' => [], 'topics' => [], 'lines' => []];
        $at = '';
        foreach (explode("\n", require dirname(__DIR__) . '/feed/answers.php') as $line) {
            $line = rtrim($line);
            if ($line === '') {
                continue;
            }
            if ($line[0] === '#') {
                [$at, $words] = explode(': ', substr($line, 2), 2) + [1 => ''];
                $words = $words === '' ? [] : array_map('trim', explode(',', $words));
                if ($at === 'quiet') {
                    $out['quiet'] = $words;
                } elseif ($words) {
                    $out['topics'][$at] = $words;
                }
                continue;
            }
            [$voice, $text] = str_starts_with($at, 'back') ? [substr($at, 5) ?: '', $line] : explode(': ', $line, 2);
            $out['lines'][$at][] = [$voice, $text, 'ans:' . substr(md5($at . $line), 0, 12)];
        }
        return $out;
    });
}

/** A number from 0 to $n - 1 that is always the same for the same words, so that a turn taken twice says the same. */
function feed_dice(string $of, int $n): int
{
    return $n < 2 ? 0 : (int)(hexdec(substr(md5($of), 0, 8)) % $n);
}

/** Is what stands in brackets true at that moment, over that city? */
function feed_fits(array $when, int $city, int $at): bool
{
    $h = (int)date('G', $at);
    foreach ($when as $w) {
        $ok = match (true) {
            $w === 'am' => $h >= 5 && $h < 11,
            $w === 'noon' => $h >= 11 && $h < 14,
            $w === 'pm' => $h >= 12 && $h < 18,
            $w === 'eve' => $h >= 17,
            $w === 'night' => $h >= 22 || $h < 5,
            $w === 'weekend' => (int)date('N', $at) > 5,
            in_array($w, ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'], true) => strtolower(date('D', $at)) === $w,
            preg_match('/^m\d+$/', $w) === 1 => (int)date('n', $at) === (int)substr($w, 1),
            $w === 'cold' => weather_at($city, $at)['temp'] <= 4,
            default => (weather_at($city, $at)['as'] ?? '') === $w,
        };
        if (!$ok) {
            return false;
        }
    }
    return true;
}

function feed_awake(array $c, int $at): bool
{
    [$from, $to] = $c['hours'];
    $h = (int)date('G', $at);
    return ($h >= $from && $h < $to) || $h + 24 < $to;
}

/* ---- the news ---- */

/**
 * What has truly happened after $from and up to $now: [['kind', 'w' => weight, 'f' => facts, 'by' => player or 0, 'not' => voices who cannot say it, 'at'], ...].
 * $s holds how far each book has been read, and is moved on.
 */
function feed_news(int $from, int $now, array &$s): array
{
    global $db;
    $out = [];
    $hush = courier_hush();
    $said = courier_hushed($hush);
    $p = fn (int $id): string => "[[p:{$id}]]";
    $add = function (string $kind, float $w, array $f, int $at, int $by = 0, array $not = []) use (&$out): void {
        $out[] = ['kind' => $kind, 'w' => $w, 'f' => $f, 'by' => $by, 'at' => $at, 'not' => $not];
    };
    $off = staff_off_boards('u');

    // what the city's people and the powers did is on the Wire in the same words, so these are read first
    $own = array_fill_keys(array_column(DIRT_DEEDS, 6), true);
    foreach (MCC_WEATHER_RARE as $r) {
        $own[$r['wire'] . '.'] = $own[$r['wire']] = true;
    }
    foreach ($db->all('SELECT `id`, `at`, `kind`, `a`, `b`, `text` FROM `v4_souls_news` WHERE `at` > ? AND `at` <= ? ORDER BY `id` LIMIT 60', [$from, $now]) as $r) {
        $own[$r['text']] = true;
        $add('folk', $r['kind'] === 'wed' ? 64 : 34, ['line' => rtrim(courier_plain($r['text']), '.') . '.'], (int)$r['at'], 0, [(string)$r['a'], (string)$r['b']]);
    }
    $had = (int)($s['living'] ?? 0);
    foreach ($db->all('SELECT `id`, `power`, `big`, `text` FROM `v4_living_log` WHERE `day` >= ? ORDER BY `id` LIMIT 200', [intdiv($from, 86400) - 1]) as $r) {
        $own[$r['text']] = true;
        if ((int)$r['id'] > $had) {
            $s['living'] = max((int)($s['living'] ?? 0), (int)$r['id']);
            if (isset(feed_cast()[$r['power']]) && !$said((string)$r['text'])) {
                $add('power', (int)$r['big'] === 1 ? 62 : 36, ['line' => rtrim(courier_plain($r['text']), '.') . '.', 'power' => $r['power']], $now);
            }
        }
    }

    // what is said of Old Man Harrow is news to talk about, whichever line it was; and so is his name (HarrowTales.php)
    foreach (array_keys(harrow_heard($from, $now + 1)) as $text) {
        $own[$text] = 'harrow';
    }
    $him = harrow_shown();
    $shown = harrow()['shown'];
    if ($him !== null && $him['at'] > $from && $him['at'] <= $now) {
        $add('harrowname', 99, ['who' => $p($him['userid'])], $him['at'], $him['userid']);
    }
    $own[MCC_HARROW_IS] = true;

    // the Wire
    $lines = $db->all("SELECT `w`.`id`, `w`.`kind`, `w`.`userid`, `w`.`city`, `w`.`text`, `w`.`at`, `u`.`username` FROM `v4_wire` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid`
                       WHERE `w`.`id` > ? AND `w`.`at` > ? AND (`w`.`userid` = 0 OR (`u`.`userid` IS NOT NULL{$off})) ORDER BY `w`.`id` DESC LIMIT 600", [(int)($s['wire'] ?? 0), $from]);
    $names = $known = [];
    foreach ($lines as $i => $w) {
        foreach (MCC_FEED_OTHERS as [$like, $sure]) {
            if ((int)$w['userid'] > 0 && preg_match($like, (string)$w['text'], $m, PREG_OFFSET_CAPTURE)) {
                $names[$i] = [...$m['n'], $sure];
                break;
            }
        }
    }
    foreach (array_chunk(array_values(array_unique(array_column($names, 0))), 200) as $of) {
        foreach ($db->all("SELECT `u`.`userid`, `u`.`username`, (1 = 1{$off}) AS `open` FROM `users` AS `u` WHERE `u`.`username` IN (" . implode(',', array_fill(0, count($of), '?')) . ')', $of) as $u) {
            $known[strtolower((string)$u['username'])] = [(int)$u['userid'], (int)$u['open'] === 1 && !isset($hush[(int)$u['userid']])];
        }
    }
    foreach ($lines as $i => $w) {
        $s['wire'] = max((int)($s['wire'] ?? 0), (int)$w['id']);
        $id = (int)$w['userid'];
        $text = (string)$w['text'];
        if ($id === 0 && ($own[$text] ?? '') === 'harrow') {
            (int)$w['at'] >= $shown ? $add($shown > 0 ? 'harrowafter' : 'harrow', 46, [], (int)$w['at']) : null;       // other words for it, once he is known
        }
        if (isset($hush[$id]) || isset($own[$text]) || $said($text)
            || preg_match('/Somebody has been talking|^(?:was in court for|was found (?:not )?guilty|has split a jury|has made a bargain with|was tried without|(?:has )?skipped bail|has been charged on)/', $text)) {
            continue;                                       // a court is not laughed about
        }
        $them = null;
        if (isset($names[$i])) {
            [$name, $where, $sure] = $names[$i];
            $them = $known[strtolower($name)] ?? null;
            if ($them === null ? $sure : !$them[1]) {
                continue;                                   // gone, or not to be named
            }
            $text = $them === null ? $text : substr_replace($text, "\x01", $where, strlen($name));
        }
        $resident = resident_named($w['username']) ? 14 : 0;
        if ($w['kind'] === 'arrival') {
            if ($resident === 0) {
                $add('arrival', 58, ['who' => $p($id)], (int)$w['at'], $id);
            }
            continue;
        }
        $t = courier_tell($text);
        $f = ($t['f'] ?? []) + ($id > 0 ? ['who' => $p($id)] : []);
        $kind = $t['t'] ?? '';
        if (!isset(feed_book('events')[$kind])) {
            if ($id === 0) {
                continue;
            }
            $kind = 'any';
        }
        if (in_array($kind, ['any', 'rail'], true)) {
            $f['line'] = rtrim($f['line'] ?? courier_plain($text), '.');
        }
        $f = str_replace("\x01", $them === null ? '' : $p($them[0]), $f);
        $add($kind, ($t['w'] ?? 30) - $resident, $f, (int)$w['at'], $id);
    }

    // who rose and who fell (Tales.php). The words here are the feed's own; the story says the rest
    foreach (array_reverse(tale_list("`s`.`id` > ? AND `s`.`at` > ? AND `s`.`kind` NOT IN ('night', 'gossip', 'profile', 'leader')", [(int)($s['tale'] ?? 0), $from], 30)) as $r) {
        $s['tale'] = max((int)($s['tale'] ?? 0), (int)$r['id']);
        $kind = MCC_FEED_TALES[$r['kind']] ?? $r['kind'];
        if (isset(feed_book('events')[$kind]) && $kind !== 'any') {
            $res = resident_named((string)$r['who_name']) || (int)$r['who'] === 0 ? 14 : 0;
            $add($kind, (int)$r['weight'] - 20 - $res, array_filter(['who' => (int)$r['who'] > 0 ? $p((int)$r['who']) : '', 'them' => (int)$r['them'] > 0 && $r['them_name'] !== null ? $p((int)$r['them']) : '', 'gang' => $r['gang_name'] !== null ? tale_name('g', $r['gang_name']) : $r['gangn'],
                'firm' => $r['firm_name'] !== null ? tale_name('f', $r['firm_name']) : $r['firmn'], 'city' => (int)$r['city'] > 0 ? city_name((int)$r['city']) : '', 'n' => in_array($r['kind'], ['climb', 'retired'], true) ? $r['line'] : '',
                'line' => !in_array($r['kind'], ['climb', 'retired'], true) && preg_replace('/\[\[[gf]:\d+\]\]/', '', $r['line']) === $r['line'] ? $r['line'] : ''], fn (string $v): bool => $v !== ''), (int)$r['at'], (int)$r['who']);
        }
    }

    foreach ($db->all("SELECT `s`.`userid`, `s`.`spouse`, `s`.`since` FROM `v3_spouses` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` INNER JOIN `users` AS `v` ON `v`.`userid` = `s`.`spouse`
                       WHERE `s`.`since` > ? AND `s`.`since` <= ? AND `s`.`userid` < `s`.`spouse`{$off}" . staff_off_boards('v') . ' LIMIT 20', [$from, $now]) as $r) {
        if (!isset($hush[(int)$r['userid']]) && !isset($hush[(int)$r['spouse']])) {
            $add('wed', 72, ['who' => $p((int)$r['userid']), 'them' => $p((int)$r['spouse'])], (int)$r['since'], (int)$r['userid']);
        }
    }
    foreach ($db->all("SELECT `r`.`off`, `r`.`city`, `r`.`class`, `r`.`name`, `x`.`win`, `h`.`name` AS `horse` FROM `v4_track_races` AS `r` INNER JOIN `v4_track_runners` AS `x` ON `x`.`race` = `r`.`id` AND `x`.`official` = 1
                       INNER JOIN `v4_track_horses` AS `h` ON `h`.`id` = `x`.`horse` WHERE `r`.`off` > ? AND `r`.`off` <= ? AND `r`.`state` IN ('run', 'paid') AND `r`.`class` > 0 ORDER BY `r`.`class`, `r`.`off` LIMIT 12", [$from, $now]) as $r) {
        if (!$said((string)$r['horse'])) {
            $add('race', 44 - 2 * (int)$r['class'] + min(20, (int)$r['win'] / 200), ['horse' => courier_plain($r['horse']), 'race' => preg_replace('/^The /', '', courier_plain(html_entity_decode((string)$r['name'], ENT_QUOTES, 'ISO-8859-1'))),
                'city' => city_name((int)$r['city']), 'odds' => track_odds((int)$r['win'])], (int)$r['off']);
        }
    }

    // once a day: the biggest mugging at six in the evening, and the figures at eight in the morning if somebody is up to read them
    for ($day = strtotime('today', $from); $day <= $now; $day = strtotime('+1 day', $day)) {
        $six = $day + 18 * 3600;
        if ($six > $from && $six <= $now) {
            $m = $db->row("SELECT `a`.`attacker`, `a`.`attacked`, `a`.`stole` FROM `attacklogs` AS `a` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`attacker` INNER JOIN `users` AS `v` ON `v`.`userid` = `a`.`attacked`
                WHERE `a`.`time` >= ? AND `a`.`time` < ? AND `a`.`result` = 'won' AND `a`.`stole` >= 100 AND `u`.`fedjail` = 0 AND `v`.`fedjail` = 0{$off}" . staff_off_boards('v') . "
                AND NOT EXISTS (SELECT 1 FROM `v3_perks` AS `p` WHERE `p`.`perk` = 'unnamed' AND `p`.`userid` IN (`a`.`attacker`, `a`.`attacked`)) ORDER BY `a`.`stole` DESC, `a`.`log_id` LIMIT 1", [$six - 86400, $six]);
            if ($m !== null) {
                $add('mug', 40 + min(30, max(0, (log10((int)$m['stole']) - 2) * 8)), ['who' => $p((int)$m['attacker']), 'them' => $p((int)$m['attacked']), 'sum' => money_formatter((int)$m['stole'])], $six, (int)$m['attacker']);
            }
        }
        $eight = $day + 8 * 3600;
        if ($eight > $from && $eight <= $now && $eight > $now - 4 * 3600) {
            $n = $db->row('SELECT (SELECT COUNT(*) FROM `attacklogs` WHERE `time` >= ? AND `time` < ? AND ' . fight_players_sql() . ') AS `fights`, (SELECT COUNT(*) FROM `users` WHERE `jail` > 0 AND `fedjail` = 0 AND `user_level` <> 0' . cast_not_sql('`userid`') . ') AS `jail`, (SELECT COUNT(*) FROM `users` WHERE `hospital` > 0 AND `user_level` <> 0' . cast_not_sql('`userid`') . ') AS `ward`',
                [strtotime('-1 day', $day), $day]);
            if ((int)$n['fights'] > 1) {
                $add('tally', 38, array_map('number_format', array_map('intval', $n)), $eight);
            }
        }
        // the sky, over one city: the one with the most to say for itself, a different one each day where it can
        $seven = $day + 7 * 3600 + feed_dice("sky{$day}", 10) * 3600;
        if ($seven > $from && $seven <= $now) {
            $best = null;
            foreach (city_names() as $city => $name) {
                $w = weather_at((int)$city, $seven);
                $score = (['snow' => 60, 'storm' => 55, 'fog' => 45, 'heat' => 45, 'rain' => 30][$w['key']] ?? 0) + feed_dice("sky{$day}{$city}", 25) - (($s['skies'][$city] ?? 0) > $day - 4 * 86400 ? 40 : 0) + ((int)$city === 1 ? 8 : 0);
                if (isset(feed_book('events')[$w['key']]) && !$w['off'] && ($best === null || $score > $best[0])) {
                    $best = [$score, (int)$city, $w['key'], $name];
                }
            }
            if ($best !== null && $best[0] > 20) {
                $s['skies'][$best[1]] = $day;
                $add($best[2], 40, ['city' => $best[3]], $seven);
            }
        }
    }
    foreach (weather_rares($now, 0, (int)ceil(($now - $from) / 3600)) as $r) {
        if (($s['rare'] ?? '') !== $r['id'] && $r['from'] > $from - 7200 && $r['from'] <= $now) {
            $s['rare'] = $r['id'];
            $add('rare', 84, ['line' => rtrim(MCC_WEATHER_RARE[$r['key']]['wire'], '.'), 'city' => city_name((int)$r['city'])], max($from + 1, (int)$r['from']));
        }
    }
    $on = happening_now($now);
    if ($on !== null && ($s['on'] ?? 0) !== (int)$on['to'] && (int)$on['to'] - $now > 1800) {
        $s['on'] = (int)$on['to'];
        $add('happening', 50, ['what' => $on['name'], 'until' => date('g:ia', (int)$on['to'])], $now);
    }

    // coins: today's price against a day ago
    $was = [];
    foreach ($db->all('SELECT `coin`, `at`, `o` FROM `v4_coin_candles` WHERE `span` = 7200 AND `at` >= ? ORDER BY `at` DESC', [$now - 86400 - 7200]) as $r) {
        $was[(int)$r['coin']] = [(float)$r['o'], (int)$r['at']];
    }
    foreach ($db->all("SELECT `id`, `symbol`, `price`, `state`, `ended` FROM `v4_coins` WHERE `state` IN ('live', 'dead') LIMIT 60") as $r) {
        $id = (int)$r['id'];
        $name = coin_name((string)$r['symbol']);
        if ($r['state'] === 'dead') {
            if ((int)$r['ended'] > $from && (int)$r['ended'] <= $now) {
                $add('coindead', 70, ['coin' => courier_plain($name)], (int)$r['ended']);
            }
            continue;
        }
        if (!isset($was[$id]) || $was[$id][0] <= 0 || $was[$id][1] > $now - 72000 || ($s['coins'][$id] ?? 0) > $now - 86400) {
            continue;
        }
        $by = 100 * ((float)$r['price'] - $was[$id][0]) / $was[$id][0];
        if (abs($by) >= 8) {
            $s['coins'][$id] = $now;
            $add($by > 0 ? 'coinup' : 'coindown', 40 + min(30, abs($by) / 2), ['coin' => courier_plain($name), 'n' => (string)(int)round(abs($by))], $now);
        }
    }
    return $out;
}

/** What the feed calls a story, where it is not the word the stories use. */
const MCC_FEED_TALES = ['priced' => 'scandal', 'elected' => 'don'];

/* ---- the turn ---- */

/** Put facts into a line. null when the line asks for one that is not there. */
function feed_fill(string $text, array $f): ?string
{
    $missing = false;
    $text = (string)preg_replace_callback('/\{(\w+)\}/', function (array $m) use ($f, &$missing): string {
        $missing = $missing || !isset($f[$m[1]]) || $f[$m[1]] === '';
        return (string)($f[$m[1]] ?? '');
    }, $text);
    return $missing ? null : $text;
}

/** Which of these threads may be said at that moment: not used lately, not by who has just spoken, and only where all of it is true. */
function feed_choose(array $threads, array $f, int $at, array $used, array $recent, array $not = []): ?array
{
    $cast = feed_cast();
    $fit = [];
    foreach ($threads as $t) {
        $voice = $t['voice'] === '*' ? (string)($f['power'] ?? '') : $t['voice'];
        $voices = [$voice, ...array_map(fn (array $r): string => $r[0] === '*' ? $voice : $r[0], $t['then'])];
        if (isset($used[$t['id']]) || array_diff($voices, array_keys($cast)) || array_intersect($not, $voices) || in_array($voice, $recent, true) || !feed_awake($cast[$voice], $at) || !feed_fits($t['when'], $cast[$voice]['city'], $at)) {
            continue;
        }
        $t['voice'] = $voice;
        $t['text'] = feed_fill($t['text'], $f);
        foreach ($t['then'] as $i => $r) {
            $t['then'][$i] = [$voices[$i + 1], $r[1], feed_fill($r[2], $f)];
        }
        if ($t['text'] !== null && !in_array(null, array_column($t['then'], 2), true)) {
            $fit[] = $t;
        }
    }
    if (!$fit) {
        return null;
    }
    // what needs a certain hour, day or sky goes first when its hour has come: it has fewer chances
    usort($fit, fn (array $a, array $b): int => [count($b['when']) > 0 && feed_dice($b['id'] . $at, 3) > 0, feed_dice($b['id'] . $at, 9999)] <=> [count($a['when']) > 0 && feed_dice($a['id'] . $at, 3) > 0, feed_dice($a['id'] . $at, 9999)]);
    return $fit[0];
}

/** Store a thread: what is said, and the answers at their own moments after it. Returns the number of the first post. */
function feed_say(array $t, int $at, string $kind, int $about = 0, bool $use = true): int
{
    global $db;
    $seed = $t['id'] . $at;
    $loud = fn (string $voice, string $text): string => $voice === 'bea' ? str_replace('[[P:', '[[p:', strtoupper($text)) : $text;      // nobody has shown her where the small letters are
    $others = array_values(array_diff(array_keys(feed_cast()), [$t['voice']]));
    $heard = [];
    for ($i = feed_dice("{$seed}h", 7); $i > 0; $i--) {
        $heard[] = $others[feed_dice("{$seed}h{$i}", count($others))];
    }
    // a subject comes from words of ours only: in a piece of news a # is part of what some player called their gang
    $tag = in_array($kind, ['idle', 'row'], true) && preg_match('/#([A-Za-z0-9]{2,24})/', $t['text'], $m) ? strtolower($m[1]) : '';
    $row = ['parent' => 0, 'voice' => $t['voice'], 'at' => $at, 'kind' => $kind, 'tag' => $tag, 'text' => $loud($t['voice'], $t['text']), 'piece' => $t['id'], 'about' => $about, 'cast' => implode(',', array_unique($heard))];
    $id = $db->insert('v4_feed_posts', $row);
    foreach ($t['then'] as $i => $r) {
        if (!isset(feed_cast()[$r[0]])) {
            break;                                          // a shop that has gone, and what was said to it
        }
        $at += 70 + feed_dice("{$seed}r{$i}", 560) + ($r[1] ? 5 * 3600 : 0);
        $db->insert('v4_feed_posts', ['parent' => $id, 'voice' => $r[0], 'at' => $at, 'kind' => $kind, 'text' => $loud($r[0], $r[2])]);
    }
    if ($use) {
        feed_use($t['id'], $row['at']);
    }
    return $id;
}

function feed_use(string $piece, int $at): void
{
    global $db;
    $db->run('INSERT INTO `v4_feed_used` (`piece`, `at`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `at` = ?', [$piece, $at, $at]);
}

/** Take the city's turn up to $now. Everything is in one transaction behind the state's row, so two at once cannot both say it. Returns how many threads were begun. */
function feed_turn(int $now): int
{
    global $db;
    $made = 0;
    $db->transaction(function () use ($db, $now, &$made): void {
        $made = 0;
        $s = json_decode((string)$db->value('SELECT `state` FROM `v4_feed_state` WHERE `id` = 1 FOR UPDATE', [], '{}'), true) ?: [];
        $from = max((int)($s['at'] ?? 0), $now - MCC_FEED_BACK * 3600);
        if ($now - $from < 60) {
            return;
        }
        $used = array_column($db->all('SELECT `piece`, `at` FROM `v4_feed_used` WHERE `at` > ?', [$now - MCC_FEED_AGAIN * 86400]), 'at', 'piece');
        $loud = (int)$db->value('SELECT COUNT(*) FROM `v4_feed_posts` WHERE `userid` > 0 AND `at` > ?', [$now - 86400], 0) > 60;
        $news = array_merge($s['news'] ?? [], feed_news($from, $now, $s));
        $row = $db->row("SELECT * FROM `v4_feed_rows` WHERE `result` = '' ORDER BY `id` DESC LIMIT 1 FOR UPDATE");
        $recent = $s['voices'] ?? [];
        $say = function (array $t, int $at, string $kind, int $about = 0) use (&$used, &$recent, &$made): int {
            $used[$t['id']] = $at;
            $recent = array_slice([$t['voice'], ...$recent], 0, 6);
            $made++;
            return feed_say($t, $at, $kind, $about);
        };
        for ($t = $from + MCC_FEED_BEAT - $from % MCC_FEED_BEAT; $t <= $now; $t += MCC_FEED_BEAT) {
            $at = max($from + 1, $t - feed_dice("at{$t}", MCC_FEED_BEAT - 60));

            // the row that is on
            if ($row !== null && (int)$row['ends'] <= $t) {
                $r = feed_rows()[$row['row']] ?? null;
                $won = (int)$row['a'] <=> (int)$row['b'];
                $won = $won === 0 ? 'tie' : ($won > 0 ? 'a' : 'b');
                $db->exec('UPDATE `v4_feed_rows` SET `result` = ? WHERE `id` = ?', [$won, (int)$row['id']]);
                $end = $r['end' . $won][0] ?? null;
                if ($end !== null && isset(feed_cast()[$end['voice']])) {
                    $end['text'] = feed_fill($end['text'], ['a' => number_format((int)$row['a']), 'b' => number_format((int)$row['b'])]);
                    $say($end, $at, 'row');
                }
                $s['row_rest'] = $t + 5 * 3600;
                $row = null;
            } elseif ($row === null && $t >= ($s['row_rest'] ?? 0) && (int)date('G', $t) >= 9 && (int)date('G', $t) < 21) {
                $done = array_slice($s['rows'] ?? [], 1 - count(feed_rows()));       // none comes back until all the others have been
                $left = array_values(array_filter(array_diff(array_keys(feed_rows()), $done), fn (string $k): bool => isset(feed_cast()[feed_rows()[$k]['open'][0]['voice']]))) ?: ['pie'];
                $key = $left[feed_dice("row{$t}", count($left))];
                $s['rows'] = [...$done, $key];
                $count = count(feed_cast());                // the city's own have their say as well, and it is close, so five players can settle it
                $a = intdiv($count, 2) + feed_dice("side{$t}", 5) - 2;
                $post = $say(feed_rows()[$key]['open'][0], $at, 'row');
                $new = ['row' => $key, 'post' => $post, 'started' => $at, 'ends' => $at + MCC_FEED_ROW_DAYS * 86400, 'a' => $a, 'b' => $count - $a, 'result' => ''];
                $row = ['id' => $db->insert('v4_feed_rows', $new)] + $new;
                $s['row_next'] = $t + 6 * 3600;
            } elseif ($row !== null && $t >= ($s['row_next'] ?? 0)) {
                foreach (feed_rows()[$row['row']]['on'] ?? [] as $on) {
                    if (!isset($used[$on['id']]) && isset(feed_cast()[$on['voice']])) {
                        if (feed_awake(feed_cast()[$on['voice']], $t)) {
                            $say($on, $at, 'row');
                            $s['row_next'] = $t + 8 * 3600 + feed_dice("on{$t}", 5) * 3600;
                        }
                        break;
                    }
                }
            }

            // the news, the biggest first, and not the same kind all day
            $day = date('Y-m-d', $t);
            $s['told'] = ($s['told'][0] ?? '') === $day ? $s['told'] : [$day, 0];
            $news = array_values(array_filter($news, fn (array $n): bool => $n['at'] > $t - 8 * 3600));
            if ($s['told'][1] < MCC_FEED_NEWS_DAY) {
                usort($news, fn (array $a, array $b): int => [$b['w'], $b['at']] <=> [$a['w'], $a['at']]);
                foreach ($news as $i => $n) {
                    if ($n['at'] > $t || ($n['w'] < 60 && $t - ($s['news_at'] ?? 0) < 4000) || $t - ($s['kinds'][$n['kind']] ?? 0) < ($n['w'] >= 80 ? 3600 : ($n['kind'] === 'arrival' ? 7200 : 20 * 3600)) || ($n['by'] > 0 && $t - ($s['about'][$n['by']] ?? 0) < 20 * 3600)) {
                        continue;
                    }
                    $pick = feed_choose(feed_book('events')[$n['kind']], $n['f'], $t, $used, $recent, $n['not']);
                    if ($pick === null) {
                        continue;
                    }
                    $say($pick, max($at, min($t, $n['at'] + 60)), $n['kind'], $n['by']);
                    unset($news[$i]);
                    $s['told'][1]++;
                    $s['news_at'] = $s['kinds'][$n['kind']] = $t;
                    if ($n['by'] > 0) {
                        $s['about'][$n['by']] = $t;
                    }
                    break;
                }
            }

            // and what anybody says on a day when nothing has happened
            if ($t >= ($s['idle'] ?? 0)) {
                $pick = feed_choose(feed_book('idle')['idle'], [], $t, $used, $recent);
                if ($pick !== null) {
                    $say($pick, $at, 'idle');
                }
                $night = (int)date('G', $t) < 6 ? 5400 : 0;
                $s['idle'] = $t + (int)((12600 + feed_dice("idle{$t}", 7200) + $night) * ($loud ? 1.5 : 1));
            }
        }
        $s['at'] = $now;
        $s['voices'] = $recent;
        $s['news'] = array_slice(array_values($news), 0, 25);
        $s['about'] = array_filter($s['about'] ?? [], fn (int $was): bool => $was > $now - 86400);
        $s['coins'] = array_filter($s['coins'] ?? [], fn (int $was): bool => $was > $now - 86400);
        $db->exec('UPDATE `v4_feed_state` SET `state` = ? WHERE `id` = 1', [(string)json_encode($s, JSON_INVALID_UTF8_SUBSTITUTE)]);
        // the oldest threads go whole, a few at every turn. Found by their key: a DELETE by `at` alone read and locked every answer and every ear in the game
        $old = array_column($db->all('SELECT `id` FROM `v4_feed_posts` WHERE `parent` = 0 AND `at` < ? ORDER BY `at` LIMIT ' . MCC_FEED_TIDY, [$now - MCC_FEED_KEEP * 86400]), 'id');
        if ($old) {
            $in = implode(',', array_map('intval', $old));
            $db->exec("DELETE `l` FROM `v4_feed_likes` AS `l` INNER JOIN `v4_feed_posts` AS `a` ON `a`.`id` = `l`.`post` WHERE `a`.`parent` IN ({$in})");
            $db->exec("DELETE FROM `v4_feed_likes` WHERE `post` IN ({$in})");
            $db->exec("DELETE FROM `v4_feed_posts` WHERE `parent` IN ({$in})");
            $db->exec("DELETE FROM `v4_feed_posts` WHERE `id` IN ({$in})");
        }
    });
    return $made;
}

/** On every page: is the city's turn due? It costs a page nothing until it is, and then one request takes it. */
function feed_clock(array $ir): string
{
    global $db, $set;
    $due = (int)($set['engine_feed_due'] ?? 0);
    if ($due > 0 && $due <= time() && city_shut_page('feed.php') === '') {
        $asked = $db->num_queries;
        backstage(function () use ($db, $due): void {
            $next = time() + MCC_FEED_BEAT - 300 + feed_dice('due' . $due, 600);
            if ($db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_feed_due' AND `conf_value` = ?", [(string)$next, (string)$due]) === 1) {
                $GLOBALS['set']['engine_feed_due'] = (string)$next;
                feed_turn(time());
            }
        });
        $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $db->num_queries - $asked;
    }
    return '';
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'feed_clock');

/* ---- players ---- */

/** Why somebody may not write here at all, or null. The rules are the chat's: federal jail, a ban from mail, a mute. */
function feed_barred(?array $u): ?string
{
    return $u === null ? 'You are logged out.' : chat_barred($u);
}

/**
 * Write a post, or an answer to one. Returns ['id' => number] or ['why' => reason]. The same form sent twice (its nonce) is one post.
 */
function feed_post(int $userid, string $text, int $under = 0, string $nonce = ''): array
{
    global $db;
    $text = text_clean($text);
    $nonce = preg_match('/^[A-Za-z0-9]{8,32}$/', $nonce) ? $nonce : null;
    if ($text === '') {
        return ['why' => 'Write something first.'];
    }
    if (text_length($text) > MCC_FEED_MAX) {
        return ['why' => 'That is ' . text_length($text) . ' characters. ' . MCC_FEED_MAX . ' is the most.'];
    }
    $tags = chat_mentions($text);
    $out = ['why' => 'That did not go through.'];
    $fresh = false;
    $root = null;
    $db->attempt(function () use ($db, $userid, $text, $under, $nonce, $tags, &$out, &$fresh, &$root) {
        $fresh = false;
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);       // their own row is the lock: several browsers take turns
        if ($nonce !== null && ($had = $db->value('SELECT `id` FROM `v4_feed_posts` WHERE `userid` = ? AND `nonce` = ?', [$userid, $nonce])) !== null) {
            $out = ['id' => (int)$had];
            return true;
        }
        if (($why = feed_barred(chat_player($userid))) !== null) {
            $out = ['why' => $why];
            return false;
        }
        $now = time();
        if ($under > 0) {
            $root = feed_root($under, $now);
            if ($root === null) {
                $out = ['why' => 'That post is gone.'];
                return false;
            }
            if ((int)$root['userid'] > 0 && ($why = talk_blocks($userid, (int)$root['userid'])) !== null) {
                $out = ['why' => $why];
                return false;
            }
        }
        $recent = $day = 0;
        foreach ($db->all('SELECT `at`, `text`, `parent` FROM `v4_feed_posts` WHERE `userid` = ? AND `at` > ? ORDER BY `id` DESC LIMIT 200', [$userid, $now - 86400]) as $r) {
            $recent += (int)$r['at'] > $now - MCC_FEED_BURST[1] ? 1 : 0;
            $day += ((int)$r['parent'] > 0) === ($root !== null) ? 1 : 0;
            if (strcasecmp((string)$r['text'], $text) === 0 && ($root === null || (int)$r['parent'] === (int)$root['id'] || (int)$r['at'] > $now - 3600)) {
                $out = ['why' => 'You have already said that today.'];
                return false;
            }
        }
        if ($recent >= MCC_FEED_BURST[0]) {
            $out = ['why' => 'Slow down. Give it a minute.'];
            return false;
        }
        $most = MCC_FEED_DAY[$root === null ? 'posts' : 'answers'];
        if ($day >= $most) {
            $out = ['why' => "That is {$most} in a day, and that is the most. The city needs a rest from everybody."];
            return false;
        }
        $keep = '';
        foreach ($tags as $id => $name) {
            $more = ($keep === '' ? '' : ';') . "{$id}:{$name}";
            $keep .= strlen($keep . $more) <= 255 ? $more : '';
        }
        $out = ['id' => $db->insert('v4_feed_posts', ['parent' => (int)($root['id'] ?? 0), 'userid' => $userid, 'at' => $now, 'kind' => 'player', 'tag' => $root === null && preg_match('/(?<![&\w])#([A-Za-z][A-Za-z0-9]{1,23})(?![A-Za-z0-9])/', $text, $m) ? strtolower($m[1]) : '',
            'text' => $text, 'tags' => $keep, 'nonce' => $nonce])];
        return $fresh = true;
    });
    if ($fresh) {
        $to = array_keys($tags);
        if ($root !== null && (int)$root['userid'] > 0) {
            array_unshift($to, (int)$root['userid']);
        }
        feed_ring($userid, $to, $root === null ? $out['id'] : (int)$root['id'], (int)($root['userid'] ?? 0));
        backstage(fn () => feed_answer($userid, $out['id'], $text, $root, time()));
    }
    return $out;
}

/** The post a number belongs to: itself, or the one it answers. Only what can be seen now. */
function feed_root(int $post, int $now): ?array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_feed_posts` WHERE `id` = ? AND `gone` = 0 AND `at` <= ?', [$post, $now]);
    return $r === null || (int)$r['parent'] === 0 ? $r : $db->row('SELECT * FROM `v4_feed_posts` WHERE `id` = ? AND `parent` = 0 AND `gone` = 0 AND `at` <= ?', [(int)$r['parent'], $now]);
}

/** Tell people they were answered or named: once in MCC_FEED_RING seconds each, and never those who ignore the writer. */
function feed_ring(int $from, array $to, int $post, int $owner = 0, string $said = ''): void
{
    global $db;
    $to = array_slice(array_values(array_diff(array_unique($to), [$from, 0])), 0, 6);
    if (!$to) {
        return;
    }
    $name = resident_plain((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$from], ''));
    foreach ($to as $id) {
        if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `userid` = ? AND `user_level` > 0', [$id], 0) === 0 || talk_ignores($id, $from)) {
            continue;
        }
        $now = time();
        if ($db->exec('INSERT IGNORE INTO `v4_feed_me` (`userid`, `rung`) VALUES (?, ?)', [$id, $now]) !== 1 && $db->exec('UPDATE `v4_feed_me` SET `rung` = ? WHERE `userid` = ? AND `rung` <= ?', [$now, $id, $now - MCC_FEED_RING]) !== 1) {
            continue;
        }
        event_add($id, "<a href='viewuser.php?u={$from}'>" . e($name) . '</a> ' . ($said !== '' ? $said : ($id === $owner ? 'answered you' : 'named you') . " on <a href='feed.php?post={$post}'>" . MCC_FEED_NAME . '</a>.'));
    }
}

/** What a post is about, by its words: 'quiet' (say nothing), a topic, 'question' or ''. */
function feed_topic(string $text): string
{
    $a = feed_answers();
    $text = strtolower((string)preg_replace('/&#\d+;/', ' ', $text));
    $has = fn (array $words): bool => preg_match('/(?<![a-z])(?:' . implode('|', array_map(fn (string $w): string => preg_quote($w, '/'), $words)) . ')(?![a-z])/', $text) === 1;
    if ($has($a['quiet'])) {
        return 'quiet';
    }
    foreach ($a['topics'] as $topic => $words) {
        if ($has($words)) {
            return $topic;
        }
    }
    return str_ends_with(rtrim($text), '?') ? 'question' : '';
}

/**
 * Does somebody in the city answer this? A first post always gets one; after that one a player in eight hours at most, and only if there is a line left
 * that has not been used lately. Somebody of the city who is answered has a word of their own to say back, once a day to each player.
 */
function feed_answer(int $userid, int $post, string $text, ?array $root, int $now): ?int
{
    global $db;
    $topic = feed_topic($text);
    if ($topic === 'quiet') {
        return null;
    }
    $a = feed_answers()['lines'];
    $voice = (string)($root['voice'] ?? '');
    if ($root !== null && $voice === '') {
        return null;                                        // two players talking are left alone
    }
    $id = null;
    $db->transaction(function () use ($db, $userid, $post, $topic, $a, $voice, $root, $now, &$id): void {
        $id = null;
        $db->value('SELECT `id` FROM `v4_feed_state` WHERE `id` = 1 FOR UPDATE');        // one at a time, so no line is used twice
        $first = $root === null && (int)$db->value('SELECT COUNT(*) FROM `v4_feed_posts` WHERE `userid` = ? AND `parent` = 0', [$userid], 0) === 1;
        $had = $db->row("SELECT MAX(CASE WHEN `kind` = 'answer' THEN `at` ELSE 0 END) AS `answer`, MAX(CASE WHEN `kind` = 'back' THEN `at` ELSE 0 END) AS `back` FROM `v4_feed_posts` WHERE `about` = ? AND `kind` IN ('answer', 'back') AND `at` > ?", [$userid, $now - 86400]);
        if ($root === null) {
            $heard = array_unique(array_map(fn (int $i): string => (string)array_keys(feed_cast())[feed_dice("{$post}c{$i}", count(feed_cast()))], range(1, 1 + feed_dice("{$post}c", 3))));
            $db->exec('UPDATE `v4_feed_posts` SET `cast` = ? WHERE `id` = ?', [implode(',', $heard), $post]);
        }
        if (!$first && (int)($had[$root === null ? 'answer' : 'back'] ?? 0) > $now - ($root === null ? 8 * 3600 : 86400)) {
            return;
        }
        $lines = $root !== null ? array_merge($a["back:{$voice}"] ?? [], $a['back']) : ($first ? $a['first'] : ($a[$topic] ?? (feed_dice("any{$post}", 10) < 5 ? $a['any'] : [])));
        $used = array_column($db->all("SELECT `piece`, `at` FROM `v4_feed_used` WHERE `piece` LIKE 'ans:%' AND `at` > ?", [$now - MCC_FEED_AGAIN * 86400]), 'at', 'piece');
        $lines = array_filter($lines, fn (array $l): bool => ($l[0] === '' || isset(feed_cast()[$l[0]])) && ($first || !isset($used[$l[2]])));
        if (!$lines) {
            return;
        }
        usort($lines, fn (array $x, array $y): int => [$used[$x[2]] ?? 0, $x[0] === '', feed_dice($x[2] . $post, 9999)] <=> [$used[$y[2]] ?? 0, $y[0] === '', feed_dice($y[2] . $post, 9999)]);
        [$by, $line, $piece] = array_values($lines)[0];
        $line = $voice === 'bea' && $by === '' ? strtoupper(rtrim($line, '.')) . '. LOVE, BEA' : $line;
        $at = $now + 45 + feed_dice("wait{$post}", 260);
        feed_use($piece, $now);
        $id = $db->insert('v4_feed_posts', ['parent' => (int)($root['id'] ?? $post), 'voice' => $by === '' ? $voice : $by, 'at' => $at, 'kind' => $root === null ? 'answer' : 'back', 'text' => $line, 'piece' => $piece, 'about' => $userid]);
    });
    return $id;
}

/** Say that a post was heard, or take it back. null or why not. */
function feed_hear(int $userid, int $post, bool $on): ?string
{
    global $db;
    $why = 'That did not go through.';
    $db->attempt(function () use ($db, $userid, $post, $on, &$why) {
        $why = null;
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $r = $db->row('SELECT `id`, `userid` FROM `v4_feed_posts` WHERE `id` = ? AND `gone` = 0 AND `at` <= ? FOR UPDATE', [$post, time()]);
        if ($r === null) {
            $why = 'That post is gone.';
        } elseif ((int)$r['userid'] === $userid) {
            $why = 'You heard yourself. Everybody does.';
        } elseif ($on && (int)$r['userid'] > 0) {
            $why = talk_blocks($userid, (int)$r['userid']);
        }
        if ($why === null && $on && (int)$db->value('SELECT COUNT(*) FROM `v4_feed_likes` WHERE `userid` = ? AND `at` > ?', [$userid, time() - 86400], 0) >= MCC_FEED_DAY['likes']) {
            $why = 'You have heard enough for one day.';
        }
        if ($why !== null) {
            return false;
        }
        if ($on && $db->exec('INSERT IGNORE INTO `v4_feed_likes` (`post`, `userid`, `at`) VALUES (?, ?, ?)', [$post, $userid, time()]) === 1) {
            $db->exec('UPDATE `v4_feed_posts` SET `heard` = `heard` + 1 WHERE `id` = ?', [$post]);
        } elseif (!$on && $db->exec('DELETE FROM `v4_feed_likes` WHERE `post` = ? AND `userid` = ?', [$post, $userid]) === 1) {
            $db->exec('UPDATE `v4_feed_posts` SET `heard` = `heard` - 1 WHERE `id` = ? AND `heard` > 0', [$post]);
        }
        return true;
    });
    return $why;
}

/** Listen to a player or one of the city's own ($how 1), stop (0), or cover your ears to one of the city's own (-1). null or why not. */
function feed_listen(int $userid, int|string $who, int $how): ?string
{
    global $db;
    $player = is_int($who);
    if (!in_array($how, $player ? [0, 1] : [-1, 0, 1], true) || (!$player && !isset(feed_cast()[$who]))) {
        return 'There is nobody of that name.';
    }
    if ($who === $userid) {
        return 'You hear yourself already.';
    }
    $why = 'That did not go through.';
    $ring = false;
    $db->attempt(function () use ($db, $userid, $who, $player, $how, &$why, &$ring) {
        $why = null;
        $ring = false;
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        if ($player && $how === 1) {
            $why = $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? AND `user_level` > 0', [$who]) === null ? 'There is nobody of that name.' : talk_blocks($userid, $who);
        }
        if ($why === null && $how !== 0 && (int)$db->value('SELECT COUNT(*) FROM `v4_feed_ears` WHERE `userid` = ? AND `at` > ?', [$userid, time() - 86400], 0) >= MCC_FEED_DAY['ears']) {
            $why = 'That is enough new voices for one day.';
        }
        if ($why !== null) {
            return false;
        }
        [$target, $voice] = $player ? [$who, ''] : [0, $who];
        if ($how !== 0 && $db->exec('INSERT IGNORE INTO `v4_feed_ears` (`userid`, `target`, `voice`, `how`, `at`) VALUES (?, ?, ?, ?, ?)', [$userid, $target, $voice, $how, time()]) === 1) {
            $ring = $player && $how === 1;                  // told the first time only, however often it is taken back
        } else {
            $db->exec('UPDATE `v4_feed_ears` SET `how` = ? WHERE `userid` = ? AND `target` = ? AND `voice` = ?', [$how, $userid, $target, $voice]);
        }
        return true;
    });
    if ($ring) {
        feed_ring($userid, [(int)$who], 0, 0, "is listening to you on <a href='feed.php?see=you'>" . MCC_FEED_NAME . '</a>.');
    }
    return $why;
}

/** Take a side in the row that is on, once. null or why not. */
function feed_side(int $userid, int $row, string $side): ?string
{
    global $db;
    if (!in_array($side, ['a', 'b'], true)) {
        return 'Pick a side.';
    }
    $why = 'That did not go through.';
    $db->attempt(function () use ($db, $userid, $row, $side, &$why) {
        $why = null;
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $r = $db->row('SELECT `id`, `ends`, `result` FROM `v4_feed_rows` WHERE `id` = ? FOR UPDATE', [$row]);
        if ($r === null || $r['result'] !== '' || (int)$r['ends'] <= time()) {
            $why = 'That one is settled.';
            return false;
        }
        if (($why = feed_barred(chat_player($userid))) !== null) {
            return false;
        }
        if ($db->exec('INSERT IGNORE INTO `v4_feed_sides` (`row`, `userid`, `side`) VALUES (?, ?, ?)', [$row, $userid, $side]) !== 1) {
            $why = 'You have taken a side already. Stand by it.';
            return false;
        }
        $db->exec("UPDATE `v4_feed_rows` SET `{$side}` = `{$side}` + 1 WHERE `id` = ?", [$row]);
        return true;
    });
    return $why;
}

/** Take a post down: the player's own, or anybody's if staff may. null or why not. */
function feed_drop(int $userid, int $post, bool $staff): ?string
{
    global $db;
    $r = $db->row('SELECT `id`, `userid`, `voice`, `text` FROM `v4_feed_posts` WHERE `id` = ? AND `gone` = 0 AND `at` <= ?', [$post, time()]);
    if ($r === null) {
        return 'That post is gone.';
    }
    $own = (int)$r['userid'] === $userid;
    if (!$own && !$staff) {
        return 'That is not yours to take down.';
    }
    if ($db->exec('UPDATE `v4_feed_posts` SET `gone` = ? WHERE `id` = ? AND `gone` = 0', [$own ? 1 : 2, $post]) !== 1) {
        return 'That post is gone.';
    }
    if (!$own) {
        stafflog_add('Took down post ' . $post . ' on ' . MCC_FEED_NAME . ((int)$r['userid'] > 0 ? " by player {$r['userid']}" : " by {$r['voice']}") . ': ' . e(text_cut((string)$r['text'], 200)));
    }
    return null;
}

/** Everything one player has here, when the account goes. Call it inside a transaction. */
function feed_forget(int $userid): void
{
    global $db;
    $db->run('UPDATE `v4_feed_posts` AS `p` INNER JOIN `v4_feed_likes` AS `l` ON `l`.`post` = `p`.`id` SET `p`.`heard` = `p`.`heard` - 1 WHERE `l`.`userid` = ? AND `p`.`heard` > 0', [$userid]);
    $db->run('DELETE FROM `v4_feed_likes` WHERE `userid` = ?', [$userid]);
    $db->run('DELETE `l` FROM `v4_feed_likes` AS `l` INNER JOIN `v4_feed_posts` AS `a` ON `a`.`id` = `l`.`post` INNER JOIN `v4_feed_posts` AS `p` ON `p`.`id` = `a`.`parent` WHERE `p`.`userid` = ?', [$userid]);
    $db->run('DELETE `l` FROM `v4_feed_likes` AS `l` INNER JOIN `v4_feed_posts` AS `p` ON `p`.`id` = `l`.`post` WHERE `p`.`userid` = ?', [$userid]);
    $db->run('DELETE `a` FROM `v4_feed_posts` AS `a` INNER JOIN `v4_feed_posts` AS `p` ON `p`.`id` = `a`.`parent` WHERE `p`.`userid` = ?', [$userid]);
    $db->run('DELETE FROM `v4_feed_posts` WHERE `userid` = ?', [$userid]);
    $db->run('DELETE FROM `v4_feed_ears` WHERE `userid` = ? OR `target` = ?', [$userid, $userid]);
    $db->run('DELETE FROM `v4_feed_sides` WHERE `userid` = ?', [$userid]);
    $db->run('DELETE FROM `v4_feed_me` WHERE `userid` = ?', [$userid]);
}

/** How many players listen to each of these: userid => number. */
function feed_ears(array $ids): array
{
    global $db;
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    return $ids ? array_map('intval', array_column($db->all('SELECT `target`, COUNT(*) AS `n` FROM `v4_feed_ears` WHERE `how` = 1 AND `target` IN (' . implode(',', array_fill(0, count($ids), '?')) . ') GROUP BY `target`', $ids), 'n', 'target')) : [];
}

/** The rank that many ears come to: [number from 1, name] or null. */
function feed_rank(int $ears): ?array
{
    $out = null;
    foreach (MCC_FEED_RANKS as $i => [$from, $name]) {
        if ($ears >= $from) {
            $out = [$i + 1, $name];
        }
    }
    return $out;
}

const MCC_FEED_ANSWERS = 'SELECT COUNT(*) FROM `v4_feed_posts` AS `a` INNER JOIN `v4_feed_posts` AS `p` ON `p`.`id` = `a`.`parent` AND `p`.`gone` = 0 WHERE `p`.`userid` = ? AND `a`.`userid` <> ? AND `a`.`gone` = 0 AND `a`.`at` <= ?
        AND `a`.`at` > COALESCE((SELECT `seen` FROM `v4_feed_me` WHERE `userid` = ?), 0) AND `a`.`userid` NOT IN (SELECT `bl_ADDED` FROM `blacklist` WHERE `bl_ADDER` = ?)';

/** Answers to a player that they have not looked at. */
function feed_unread(int $userid): int
{
    global $db;
    return (int)$db->value(MCC_FEED_ANSWERS, [$userid, $userid, time(), $userid, $userid], 0);
}
