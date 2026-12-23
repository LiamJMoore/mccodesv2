<?php
declare(strict_types=1);

/**
 * LMCodes: the people a player comes to know.
 *
 * Thirty-four of them live in the fourteen cities. Each has a routine (where they are goes by the hour, the weekday and
 * the weather), tastes, a secret, a door that opens to a friend, opinions of the others, and a memory of each player.
 * What is written about them is in engine/souls/, a file for each stretch of the line:
 *
 *   @ id | Full name | Short name | Trade | he or she | city=N temper=dry|warm|gruff|grand|shy|sharp door=KEY[:kind] sweet=id
 *   is: one line about them                stranger: what is seen of them before they are met
 *   taste: crimes+0 fights-1 ...           what they make of each deed in MCC_SOULS_DEEDS, from -2 to +2
 *   loves: Item Name, Item Name            hates: Item Name, ...
 *   ties: id+20 id-10                      what they think of the others to begin with
 *   day: 9-17 1-5 rain market | Place | doing        hours, weekdays (1 is Monday, or *), weather (clear, rain, fog, cold or *) and
 *                                          district ('-' where nobody can call on them). The first line that fits is where they are.
 *   of id: "what they say of them"         secret: a sentence           msg key: something they send by telephone later
 *   # key | Title | tags                   a scene; the lines under it are its text
 *   > What the player says | w+4 t+2 g-3 | what happens          one way to answer it
 *
 * Tags: first, once, t=20 (trust it takes), after=key, secret (they tell theirs), by=dusk,night, wx=rain, deed=crimes with
 * like or hate, mood=low, state=hurt|away|wed|split, grudge=25, heat=2-, lv=-5, gang=1, cash=40, hurt=1, gone=6,
 * did=bout=won,own;ch>=3 (what was done in either story: Remembered.php). A scene called 'known' is the first meeting of
 * somebody whom the player knows from a story already, in place of the one marked first.
 * Effects: w, t and g are warmth, trust and grudge; cost:1 is a quarter of a percent of an ordinary day (phone_day);
 * heat+2; hp+10 percent; tie:id+4; msg:key:48 sends a message that many hours later.
 *
 * Talking is in SoulsTalk.php, favours both ways in SoulsDoors.php, the days going by in SoulsDays.php, the drawings in
 * SoulsArt.php and the page is souls.php. For anybody else's use, all safe to call anywhere:
 *
 *     souls_like($userid, 'mags')          how they feel about a player: -100 to 100, 0 for a stranger. One query for all of them, kept
 *     souls_friend($userid, 'mags')        whether they would open a door for them
 *     souls_person('mags')                 who they are: ['name', 'short', 'trade', 'they', 'city' (home), ...] or null
 *     souls_nudge($userid, 'mags', 3, 1)   something happened that they would think better (or worse) of a player for
 *     souls_seen($userid, 'crimes')        the player was seen to do something in MCC_SOULS_DEEDS
 *     souls_here($city)                    who can be called on there now
 */

// ---- the numbers. Money: see SoulsDoors.php.
const MCC_SOULS_TALKS = 3;                           // conversations in a day, one to a person
const MCC_SOULS_AGAIN = 30;                          // days before a scene may come round again
const MCC_SOULS_FRIEND = [25, 20];                   // warmth and trust before a door opens
const MCC_SOULS_COLD = 25;                           // grudge at which they turn their chair round
const MCC_SOULS_GRUDGE_FADE = 2;                     // points of grudge that go by themselves in a day. Warmth and trust never fade
const MCC_SOULS_SEEN = 2;                            // warmth for each point of taste, once a day for each kind of deed
const MCC_SOULS_KEEP = 12;                           // things each of them remembers about a player
const MCC_SOULS_FILES = ['harrow', 'harrow2', 'coast', 'line', 'end', 'bench'];

/** What people have opinions about: the counter in engine/Progress.php that says it happened, and the words for it. */
const MCC_SOULS_DEEDS = [
    'crimes' => ['crimes', 'thieving'], 'fights' => ['fights_won', 'fighting'], 'mug' => ['', 'mugging people'], 'heists' => ['heists', 'big jobs'], 'gym' => ['gym', 'hard training'],
    'cars' => ['cars_stolen', 'taking cars'], 'races' => ['races_won', 'street racing'], 'chases' => ['chases', 'giving the law the slip'], 'barrels' => ['barrels', 'moonshine'],
    'relics' => ['relics', 'digging up the past'], 'cases' => ['cases', 'finding things out'], 'votes' => ['votes_cast', 'voting'], 'bosses' => ['bosses', 'hunting the Most Wanted'],
    'trade' => ['trade_profit', 'trading'], 'crafted' => ['crafted', 'making things'], 'courses' => ['courses', 'studying'],
];
const MCC_SOULS_MOODS = ['good' => 'In good spirits', 'plain' => 'Much as usual', 'low' => 'Low today', 'worried' => 'Worried about something', 'sore' => 'In a temper'];
const MCC_SOULS_TEMPERS = ['dry' => 'Dry', 'warm' => 'Warm', 'gruff' => 'Gruff', 'grand' => 'Grand', 'shy' => 'Shy', 'sharp' => 'Sharp'];

// ---- the books

/** Everything in engine/souls/: ['people' => [id => ...], 'shared' => [key => scene]]. */
function souls_books(): array
{
    static $books = null;
    if ($books !== null) {
        return $books;
    }
    $books = ['people' => [], 'shared' => []];
    foreach ([...MCC_SOULS_FILES, 'shared'] as $file) {
        $who = '';
        $scene = null;
        foreach (explode("\n", require dirname(__DIR__) . "/souls/{$file}.php") as $line) {
            if ($line === '') {
                continue;
            }
            if ($line[0] === '@') {
                [$who, $name, $short, $trade, $they, $more] = array_map('trim', explode('|', substr($line, 1)));
                preg_match_all('/(\w+)=([\w:]*)/', $more, $m);
                $books['people'][$who] = ['id' => $who, 'name' => $name, 'short' => $short, 'trade' => $trade, 'they' => $they, 'home' => 1, 'loves' => [], 'hates' => [], 'taste' => [], 'ties' => [], 'day' => [], 'of' => [], 'msg' => [],
                    'is' => '', 'stranger' => '', 'secret' => '', 'scenes' => []] + array_combine($m[1], $m[2]);
                $books['people'][$who]['home'] = (int)$books['people'][$who]['city'];
                $scene = null;
            } elseif ($line[0] === '#') {
                $f = array_map('trim', explode('|', substr($line, 1)));
                $tags = [];
                foreach (preg_split('/\s+/', $f[2] ?? '', -1, PREG_SPLIT_NO_EMPTY) as $t) {
                    [$k, $v] = explode('=', $t, 2) + [1 => ''];
                    $tags[$k] = $v;
                }
                $list = $who === '' ? 'shared' : $who;
                $scene = $f[0];
                $new = ['key' => $scene, 'title' => $f[1], 'tags' => $tags, 'text' => '', 'ways' => []];
                if ($who === '') {
                    $books['shared'][$scene] = $new;
                    $into = &$books['shared'][$scene];
                } else {
                    $books['people'][$who]['scenes'][$scene] = $new;
                    $into = &$books['people'][$who]['scenes'][$scene];
                }
            } elseif ($line[0] === '>') {
                $into['ways'][] = array_map('trim', explode('|', substr($line, 1), 3));
            } elseif ($scene !== null) {
                $into['text'] .= ($into['text'] === '' ? '' : ' ') . trim($line);
            } elseif (preg_match('/^(of|msg) (\w+): (.+)$/', $line, $m)) {
                $books['people'][$who][$m[1]][$m[2]] = $m[3];
            } elseif (preg_match('/^(\w+): (.+)$/', $line, $m)) {
                $p = &$books['people'][$who];
                switch ($m[1]) {
                    case 'loves':
                    case 'hates':
                        $p[$m[1]] = array_map('trim', explode(',', $m[2]));
                        break;
                    case 'taste':
                    case 'ties':
                        preg_match_all('/(\w+)([+-]\d+)/', $m[2], $n);
                        $p[$m[1]] = array_combine($n[1], array_map('intval', $n[2]));
                        break;
                    case 'day':
                        [$when, $place, $doing] = array_map('trim', explode('|', $m[2]));
                        $when = preg_split('/\s+/', $when);
                        $wx = count($when) === 4 ? $when[2] : (preg_match('/^(clear|rain|fog|cold)$/', $when[1]) ? $when[1] : '*');
                        $p['day'][] = ['hours' => array_map('intval', explode('-', $when[0])), 'days' => $wx === $when[1] && $wx !== '*' ? '*' : $when[1], 'wx' => $wx, 'at' => $when[count($when) - 1], 'place' => $place, 'doing' => $doing];
                        break;
                    default:
                        $p[$m[1]] = $m[2];
                }
                unset($p);
            }
        }
        unset($into);
    }
    return $books;
}

function souls_person(string $who): ?array
{
    return souls_books()['people'][$who] ?? null;
}

/** The small words, in engine/souls/words.php. */
function souls_lines(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/souls/words.php';
}

/** Put a person, and whatever else is given, into a line of the books. Plain text. */
function souls_text(string $line, array $p, array $more = []): string
{
    $she = $p['they'] === 'she';
    $spouse = souls_person((string)($p['spouse'] ?? ''))['short'] ?? 'the other one';
    $put = ['Name' => $p['short'], 'They' => $she ? 'She' : 'He', 'they' => $she ? 'she' : 'he', 'their' => $she ? 'her' : 'his', 'them' => $she ? 'her' : 'him', 'Spouse' => $spouse, 'spouse' => $spouse,
        'ex' => souls_person((string)($p['ex'] ?? ''))['short'] ?? 'somebody', 'city' => city_name((int)$p['city'])] + $more;
    return preg_replace_callback('/\{(\w+)\}/', fn (array $m): string => (string)($put[$m[1]] ?? $put[lcfirst($m[1])] ?? ''), $line);
}

/** Words out of the books, for the page: escaped, with proper quotation marks. */
function souls_e(string $text): string
{
    $o = preg_replace(['/(^|[\s(])&quot;/', '/&quot;/', '/(^|[\s(]|&ldquo;)&#0?39;/', '/&#0?39;/'], ['$1&ldquo;', '&rdquo;', '$1&lsquo;', '&rsquo;'], e($text));
    return $o ?? e($text);
}

/** The same roll of the dice for the same words, so that a day is the same day on every page. */
function souls_dice(string $of): Closure
{
    return art_random(crc32($of) & 0x3fffffff);
}

/** One of a list, at random. */
function souls_one(array $list): mixed
{
    return $list[array_rand($list)];
}

// ---- where they are, and how

function souls_cities(): array
{
    global $db;
    return once('souls_cities', fn (): array => array_map('intval', array_column($db->all('SELECT `cityid` FROM `cities` ORDER BY `cityid`'), 'cityid'))) ?: [1];
}

/** The people as they are today: what is written about them, with 'city', 'state', 'until', 'spouse', 'ex' and 'since'. One query, kept. */
function souls_people(): array
{
    global $db;
    if (isset($GLOBALS['mcc_souls'])) {
        return $GLOBALS['mcc_souls'];
    }
    $rows = array_column($db->all('SELECT * FROM `v4_souls`'), null, 'who');
    $out = [];
    foreach (souls_books()['people'] as $who => $p) {
        $out[$who] = souls_whole($p, $rows[$who] ?? []);
    }
    return $GLOBALS['mcc_souls'] = $out;
}

function souls_whole(array $p, array $row): array
{
    $cities = souls_cities();
    $p['home'] = $cities[($p['home'] - 1) % count($cities)];                 // a game with fewer cities has more people in each
    return ['city' => (int)($row['city'] ?? 0) ?: $p['home'], 'state' => (string)($row['state'] ?? ''), 'until' => (int)($row['until'] ?? 0), 'spouse' => (string)($row['spouse'] ?? ''), 'ex' => (string)($row['ex'] ?? ''), 'since' => (int)($row['since'] ?? 0)] + $p;
}

/** The weather, as it matters to them: clear, rain, fog or cold. From the weather itself where the game has any. */
function souls_sky(int $city, ?int $now = null): string
{
    $now ??= time();
    if (function_exists('weather_at')) {
        $w = weather_at($city, $now);
        $sky = (string)($w['as'] ?? $w['key'] ?? 'clear');
        return ['rain' => 'rain', 'storm' => 'rain', 'fog' => 'fog', 'snow' => 'cold'][$sky] ?? ((int)($w['temp'] ?? 10) <= 2 ? 'cold' : 'clear');
    }
    if (function_exists('happening_now') && (happening_now($now)['key'] ?? '') === 'fog') {
        return 'fog';
    }
    $r = souls_dice("sky|{$city}|" . intdiv($now, 21600))(1, 100);
    return $r <= 52 ? 'clear' : ($r <= 76 ? 'rain' : ($r <= 88 ? 'fog' : 'cold'));
}

/** Where somebody is: ['at' => district, or '-' when they cannot be called on, 'place', 'doing', 'to' => the hour they move on]. */
function souls_where(array $p, ?int $now = null, ?string $sky = null): array
{
    $now ??= time();
    if ($p['state'] === 'hurt') {
        return ['at' => 'back', 'place' => 'The infirmary', 'doing' => 'in the end bed, by the window', 'to' => -1];
    }
    $h = (int)date('G', $now);
    if ($p['state'] === 'away') {
        return ($h >= 23 || $h < 8) ? ['at' => '-', 'place' => 'A rented room', 'doing' => 'asleep, with one bag', 'to' => 8]
            : ($h < 17 ? ['at' => 'market', 'place' => 'The market', 'doing' => 'looking for something that tastes as it does at home', 'to' => 17]
                : ['at' => 'strip', 'place' => 'The bar by the station', 'doing' => 'near the door, where the timetable is', 'to' => 23]);
    }
    $sky ??= souls_sky((int)$p['city'], $now);
    $day = date('N', $now);
    foreach ($p['day'] as $d) {
        [$from, $to] = $d['hours'];
        $in = $from < $to ? $h >= $from && $h < $to : $h >= $from || $h < $to;
        $on = $d['days'] === '*' || (preg_match('/^(\d)-(\d)$/', $d['days'], $m) ? $day >= $m[1] && $day <= $m[2] : str_contains($d['days'], $day));
        if ($in && $on && ($d['wx'] === '*' || $d['wx'] === $sky)) {
            return ['at' => $d['at'], 'place' => $d['place'], 'doing' => $d['doing'], 'to' => $from === 0 && $to === 24 ? -1 : $to % 24];
        }
    }
    return ['at' => '-', 'place' => 'Nobody knows where', 'doing' => 'nowhere to be found', 'to' => -1];
}

/** Whether it can be said of them that they are there to be talked to. */
function souls_about(array $p, int $city, ?int $now = null): bool
{
    return (int)$p['city'] === $city && souls_where($p, $now)['at'] !== '-';
}

/** Everybody who can be called on in a city now, by id. */
function souls_here(int $city, ?int $now = null): array
{
    return array_filter(souls_people(), fn (array $p): bool => souls_about($p, $city, $now));
}

/** How they are today: a key of MCC_SOULS_MOODS. */
function souls_mood(array $p, ?int $now = null): string
{
    $now ??= time();
    if ($p['state'] === 'hurt') {
        return 'low';
    }
    if ($p['since'] > $now - 10 * 86400) {
        return $p['spouse'] !== '' ? 'good' : 'low';
    }
    $r = souls_dice("mood|{$p['id']}|" . date('Y-m-d', $now))(1, 100);
    return $r <= 24 ? 'good' : ($r <= 66 ? 'plain' : ($r <= 78 ? 'low' : ($r <= 89 ? 'worried' : 'sore')));
}

// ---- what they think of a player

/** What each of them has against, for and in common with a player, by id. Grudges are as they stand now. One query, kept. */
function souls_known(int $userid): array
{
    global $db;
    if (isset($GLOBALS['mcc_souls_known'][$userid])) {
        return $GLOBALS['mcc_souls_known'][$userid];
    }
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_souls_known` WHERE `userid` = ? ORDER BY `seen` DESC, `met`', [$userid]) as $k) {
        $out[$k['who']] = souls_row($k);
    }
    return $GLOBALS['mcc_souls_known'][$userid] = $out;
}

function souls_row(array $k): array
{
    foreach (['userid', 'met', 'seen', 'warm', 'trust', 'grudge', 'cooled', 'secret', 'door_at'] as $n) {
        $k[$n] = (int)$k[$n];
    }
    $k['grudge'] = max(0, $k['grudge'] - MCC_SOULS_GRUDGE_FADE * intdiv(max(0, time() - $k['cooled']), 86400));
    $k['mem'] = json_decode($k['mem'], true) ?: [];
    $k['gifts'] = json_decode($k['gifts'], true) ?: [];
    return $k;
}

function souls_forget(int $userid): void
{
    unset($GLOBALS['mcc_souls_known'][$userid], $GLOBALS['mcc_souls'], $GLOBALS['mcc_souls_me'][$userid]);
}

function souls_like(int $userid, string $who): int
{
    $k = souls_known($userid)[$who] ?? null;
    return $k === null ? 0 : max(-100, min(100, $k['warm'] - $k['grudge']));
}

function souls_friend(int $userid, string $who): bool
{
    $k = souls_known($userid)[$who] ?? null;
    return $k !== null && $k['warm'] >= MCC_SOULS_FRIEND[0] && $k['trust'] >= MCC_SOULS_FRIEND[1] && $k['grudge'] < MCC_SOULS_COLD;
}

/** How things stand, in a word or two. */
function souls_terms(?array $k): string
{
    if ($k === null) {
        return 'A stranger';
    }
    if ($k['grudge'] >= MCC_SOULS_COLD) {
        return $k['grudge'] >= 60 ? 'Will not have you in the room' : 'Not speaking to you';
    }
    if ($k['warm'] < 0) {
        return 'Does not care for you';
    }
    return $k['warm'] >= 75 ? ($k['trust'] >= 60 ? 'As good a friend as you have' : 'Very fond of you') : ($k['warm'] >= 45 ? 'A friend' : ($k['warm'] >= MCC_SOULS_FRIEND[0] ? 'Glad to see you' : ($k['warm'] >= 10 ? 'Getting used to you' : 'You have met')));
}

/**
 * Change what one of them thinks of a player. $w, $t and $g are warmth, trust and grudge; $mem is something to remember,
 * [kind, words]; $set is other columns. Meets them if they had not met. Warmth and trust come more slowly the more there is.
 */
function souls_nudge(int $userid, string $who, int $w = 0, int $t = 0, int $g = 0, array $mem = [], array $set = []): void
{
    global $db;
    if (souls_person($who) === null) {
        return;
    }
    $db->transaction(function () use ($db, $userid, $who, $w, $t, $g, $mem, $set): void {
        $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $now = time();
        $db->exec("INSERT IGNORE INTO `v4_souls_known` (`userid`, `who`, `met`, `cooled`, `gifts`, `mem`) VALUES (?, ?, ?, ?, '', '')", [$userid, $who, $now, $now]);
        $k = souls_row($db->row('SELECT * FROM `v4_souls_known` WHERE `userid` = ? AND `who` = ? FOR UPDATE', [$userid, $who]));
        $more = fn (int $have, int $by): int => $by <= 0 ? $by : (int)max(1, round($by * (115 - max(0, $have)) / 100));
        if ($mem) {
            $k['mem'][] = [$mem[0], $now, substr((string)$mem[1], 0, 160)];
            $k['mem'] = array_slice($k['mem'], -MCC_SOULS_KEEP);
        }
        $set += ['warm' => max(-100, min(100, $k['warm'] + $more($k['warm'], $w))), 'trust' => max(0, min(100, $k['trust'] + $more($k['trust'], $t))), 'grudge' => max(0, min(100, $k['grudge'] + $g)), 'mem' => json_encode($k['mem'])];
        $set['cooled'] = $g !== 0 ? $now : $k['cooled'] + 86400 * intdiv(max(0, $now - $k['cooled']), 86400);
        $db->exec('UPDATE `v4_souls_known` SET ' . implode(', ', array_map(fn (string $c): string => "`{$c}` = ?", array_keys($set))) . ' WHERE `userid` = ? AND `who` = ?', [...array_values($set), $userid, $who]);
    });
    unset($GLOBALS['mcc_souls_known'][$userid]);
}

/** Move what two of them think of each other, both ways. */
function souls_tie(string $a, string $b, int $by): void
{
    global $db;
    if ($by !== 0 && $a !== $b && souls_person($a) !== null && souls_person($b) !== null) {
        $first = max(-100, min(100, $by));
        $db->exec('INSERT INTO `v4_souls_ties` (`a`, `b`, `val`) VALUES (?, ?, ?), (?, ?, ?) ON DUPLICATE KEY UPDATE `val` = GREATEST(-100, LEAST(100, `val` + ?))', [$a, $b, $first, $b, $a, $first, $by]);
    }
}

/** What one of them thinks of the others, by id. */
function souls_ties(string $who): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `b`, `val` FROM `v4_souls_ties` WHERE `a` = ? ORDER BY `val` DESC', [$who]), 'val', 'b'));
}

// ---- being seen to do things

/** The player did something people have opinions about. One query. What they make of it is worked out when the player next looks in on them. */
function souls_seen(int $userid, string $deed): void
{
    global $db;
    $db->exec('INSERT INTO `v4_souls_deeds` (`userid`, `day`, `deed`, `city`) SELECT `userid`, ?, ?, `location` FROM `users` WHERE `userid` = ? ON DUPLICATE KEY UPDATE `n` = `n` + 1', [date('Y-m-d'), $deed, $userid]);
}

function souls_count(int $userid, string $stat, int $added, int $total): void
{
    static $by = null;
    $by ??= array_flip(array_filter(array_map(fn (array $d): string => $d[0], MCC_SOULS_DEEDS)));
    if (isset($by[$stat])) {
        souls_seen($userid, $by[$stat]);
    }
}

/** Let what is waiting come about: deeds the city has noticed, and words that have got back to people. Returns what was done lately, [deed => city]. */
function souls_settle(int $userid): array
{
    global $db;
    $now = time();
    $deeds = $db->all('SELECT `day`, `deed`, `city`, `told` FROM `v4_souls_deeds` WHERE `userid` = ? AND `day` >= ? ORDER BY `day`', [$userid, date('Y-m-d', $now - 6 * 86400)]);
    $due = $db->all('SELECT `id`, `who`, `kind` FROM `v4_souls_due` WHERE `userid` = ? AND `at` <= ?', [$userid, $now]);
    $new = array_filter($deeds, fn (array $d): bool => !$d['told']);
    if ($new || $due) {
        $db->transaction(function () use ($db, $userid, $new, $due): void {
            $db->value('SELECT `userid` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
            $moved = [];
            foreach ($new as $d) {
                if ($db->exec('UPDATE `v4_souls_deeds` SET `told` = 1 WHERE `userid` = ? AND `day` = ? AND `deed` = ? AND `told` = 0', [$userid, $d['day'], $d['deed']]) === 1) {
                    foreach (souls_known($userid) as $who => $k) {
                        $p = souls_people()[$who] ?? null;
                        if ($p !== null && $p['city'] === (int)$d['city']) {
                            $moved[$who] = ($moved[$who] ?? 0) + MCC_SOULS_SEEN * ($p['taste'][$d['deed']] ?? 0);
                        }
                    }
                }
            }
            foreach ($moved as $who => $w) {
                if ($w !== 0) {
                    souls_nudge($userid, $who, max(-6, min(6, $w)));
                }
            }
            foreach ($due as $d) {
                if ($db->exec('DELETE FROM `v4_souls_due` WHERE `id` = ?', [$d['id']]) === 1) {
                    [$w, $t, $g] = MCC_SOULS_HEARD[$d['kind']];
                    souls_nudge($userid, $d['who'], $w, $t, $g, ['heard', $d['kind']]);
                }
            }
        });
    }
    if (random_int(1, 40) === 1) {
        $db->exec('DELETE FROM `v4_souls_deeds` WHERE `userid` = ? AND `day` < ?', [$userid, date('Y-m-d', $now - 9 * 86400)]);
    }
    return array_map('intval', array_column($deeds, 'city', 'deed'));
}

$GLOBALS['mcc_progress_listeners'][] = 'souls_count';           // as progress_listen()
fight_listen(function (array $winner, array $loser, string $how): ?string {
    if ($how === 'mug') {
        souls_seen((int)$winner['userid'], 'mug');
    }
    return null;
});
