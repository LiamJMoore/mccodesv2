<?php
declare(strict_types=1);

/**
 * LMCodes: the people behind the counters.
 *
 * Every shop has somebody: a name, a face, a temper, a day they are not in, an opinion of each player, and something against
 * the shop across the street. What is written about them is in engine/keepers/, a file for each stretch of the line:
 *
 *   @ id | Name of the shop | Full name | Short name | he, she or they | temper=dry|warm|gruff|grand|shy|sharp off=N kind=K soft=claim sore=claim soul=id
 *   look: trait=choice slot=piece ...     the face, in the choices of engine/Person.php and the clothes of engine/Clothes.php
 *   is: one line about them               hi: what they say when somebody comes in         thanks: as they wrap something
 *   off: what the shop is like on the day they are not in (off=N: 1 is Monday, 0 never)
 *   of +id: "..."                         what they say of another one: + a friend, - somebody they have a quarrel with
 *   # Title |                             a bit of small talk; the lines under it are its words
 *   > What the player says | +4 | what happens | what they say about it some other day (may be left out)
 *
 * A NEW SHOP. Write its person under any id of up to twelve letters, with the shop's name as it is in engine/world/: they are
 * behind the counter from the next page on. A shop that nobody wrote about, such as one that staff open, gets somebody made
 * up from its number and from what is on its shelves (keepers_stranger()), who can do everything the others can.
 * soul= is for a shop that belongs to one of the characters of Souls.php: the name and the face come from there, and what is
 * thought of a player goes back there.
 *
 * What can be done at a counter, all of it once a day in each shop, is in KeepersTrade.php: a haggle, bringing something back, something
 * kept under the counter, and something up a sleeve. What they have to tell is in KeepersNews.php, the drawings in KeepersArt.php and
 * the page in KeepersView.php. Buying and the shelves are in Shops.php, and work just the same for somebody who never says a word.
 *
 * The setting `engine_keepers`: empty, everything runs; 'in', nobody has a day off; 'off', the shops are as they were before there were any people in them.
 */
const MCC_KEEPERS_FILES = ['first', 'line', 'end', 'modern'];
const MCC_KEEPERS_REGULAR = [30, 4];             // liked this much, and bought from on this many days: a regular
const MCC_KEEPERS_BUY = 3;                       // liked more, for the first thing bought in a day
const MCC_KEEPERS_BARRED = 3 * 86400;            // how long somebody who was caught is served and not spoken to
const MCC_KEEPERS_MEM = 10;                      // things each of them remembers about a player
const MCC_KEEPERS_MEM_DAYS = 21;                 // and for how long they bring them up
const MCC_KEEPERS_SORE = -40;                    // where a quarrel starts, and goes back to
const MCC_KEEPERS_MENDED = [30, 60, 4];          // made up at this; then it stands at this, and wears off by this much a day until they start again
const MCC_KEEPERS_WORD = ['plain' => [-6, 3, -2], 'soft' => [8, 1, 3], 'none' => [0, -1, 0]];     // a message: what it does to the quarrel, and to what the sender and the other one think of who carried it
const MCC_KEEPERS_WORDS = 3;                     // messages in a day that move a quarrel; what comes after that is old news

// ---- the books

/** Everything in engine/keepers/ about particular people: ['people' => [id => ...], 'shops' => [name in small letters => id], 'quarrels' => [pair => ...], 'shared' => [key => scene]]. */
function keepers_books(): array
{
    static $books = null;
    if ($books !== null) {
        return $books;
    }
    $dir = dirname(__DIR__) . '/keepers/';
    $books = ['people' => [], 'shops' => [], 'quarrels' => [], 'shared' => []];
    foreach (['shared', ...MCC_KEEPERS_FILES] as $file) {
        $who = '';
        $n = 0;
        $scene = '';
        foreach (explode("\n", require $dir . $file . '.php') as $line) {
            if ($line === '') {
                continue;
            }
            if ($line[0] === '@') {
                [$who, $shop, $name, $short, $they, $more] = array_map('trim', explode('|', substr($line, 1)));
                preg_match_all('/(\w+)=([\w]*)/', $more, $m);
                $books['shops'][strtolower($shop)] = $who;
                $books['people'][$who] = array_combine($m[1], $m[2]) + ['id' => $who, 'name' => $name, 'short' => $short, 'they' => $they, 'soul' => '', 'look' => '', 'is' => '', 'off_line' => '', 'hi' => [], 'thanks' => [], 'of' => [], 'scenes' => []];
                $n = 0;
                $scene = '';
            } elseif ($line[0] === '#') {
                $scene = $who === '' ? 's' . ++$n : (string)++$n;
                $new = ['key' => $scene, 'title' => trim(explode('|', substr($line, 1))[0]), 'text' => '', 'ways' => []];
                if ($who === '') {
                    $books['shared'][$scene] = $new;
                } else {
                    $books['people'][$who]['scenes'][$scene] = $new;
                }
            } else {
                if ($who === '') {
                    $into = &$books['shared'][$scene];
                } else {
                    $into = &$books['people'][$who]['scenes'][$scene];
                }
                if ($line[0] === '>') {
                    [$say, $likes, $then, $later] = array_map('trim', explode('|', substr($line, 1))) + [3 => ''];
                    $into['ways'][] = [$say, (int)$likes, $then, $later];
                } elseif ($scene !== '') {
                    $into['text'] .= ($into['text'] === '' ? '' : ' ') . trim($line);
                } elseif (preg_match('/^of ([+-]?)(\w+): (.+)$/', $line, $m)) {
                    unset($into, $books['people'][$who]['scenes']['']);
                    $books['people'][$who]['of'][$m[2]] = [$m[1], $m[3]];
                } elseif (preg_match('/^(\w+): (.+)$/', $line, $m)) {
                    unset($into, $books['people'][$who]['scenes']['']);
                    if ($m[1] === 'hi' || $m[1] === 'thanks') {
                        $books['people'][$who][$m[1]][] = $m[2];
                    } else {
                        $books['people'][$who][$m[1] === 'off' ? 'off_line' : $m[1]] = $m[2];
                    }
                }
                unset($into);
            }
        }
    }
    $pair = '';
    foreach (explode("\n", require $dir . 'quarrels.php') as $line) {
        if (str_starts_with($line, '= ')) {
            [$a, $b, $over] = array_map('trim', explode('|', substr($line, 2)));
            $pair = "{$a}-{$b}";
            $books['quarrels'][$pair] = ['a' => $a, 'b' => $b, 'over' => $over];
        } elseif ($pair !== '' && preg_match('/^([a-z]+[+-]?): (.+)$/', $line, $m)) {
            $books['quarrels'][$pair][$m[1]] = $m[2];
        }
    }
    return $books;
}

/** What any of them can say: engine/keepers/words.php. */
function keepers_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/keepers/words.php';
}

/** The same roll of the dice for the same words. */
function keepers_dice(string $of): Closure
{
    return art_random(crc32($of) & 0x3fffffff);
}

/** One of a list, a different one each day until they have all been round. */
function keepers_turn(array $list, string $of, int $day): string
{
    return $list === [] ? '' : (string)$list[($day + crc32($of) % 97) % count($list)];
}

/** Put somebody, and whatever else is given, into a line of the books. Plain text. */
function keepers_text(string $line, array $p, array $more = []): string
{
    $x = ['he' => ['he', 'his', 'him'], 'she' => ['she', 'her', 'her']][$p['they']] ?? [$p['short'], 'their', 'them'];       // 'the clerk looks up', and never 'they looks up'
    $put = ['name' => $p['name'], 'short' => $p['short'], 'they' => $x[0], 'their' => $x[1], 'them' => $x[2]] + $more;
    return (string)preg_replace_callback('/\{(\w+)\}/', function (array $m) use ($put): string {
        $k = lcfirst($m[1]);
        return !isset($put[$k]) ? '' : ($k === $m[1] ? (string)$put[$k] : ucfirst((string)$put[$k]));
    }, $line);
}

/** Words of the books, for the page. */
function keepers_e(string $line): string
{
    return souls_e($line);
}

// ---- who, and when

function keepers_on(): bool
{
    global $set;
    return ($set['engine_keepers'] ?? '') !== 'off';
}

/** The number of a day, as the city counts them. */
function keepers_day(?int $now = null): int
{
    return intdiv((int)gmmktime(12, 0, 0, (int)date('n', $now ?? time()), (int)date('j', $now ?? time()), (int)date('Y', $now ?? time())), 86400);
}

/** The number of a week, from Monday to Sunday. Day 4 was a Monday. */
function keepers_week(?int $now = null): int
{
    return intdiv(keepers_day($now) - 4, 7);
}

/** Every shop there is, by number: its row and nothing of its shelves. One query, kept. */
function keepers_shops(bool $fresh = false): array
{
    global $db;
    if ($fresh || !isset($GLOBALS['mcc_keepers_shops'])) {
        $GLOBALS['mcc_keepers_shops'] = array_column($db->all('SELECT s.`shopID`, s.`shopNAME`, s.`shopLOCATION`, COALESCE(k.`who`, \'\') AS `who` FROM `shops` AS s LEFT JOIN `v4_keepers_shops` AS k ON k.`shop` = s.`shopID` ORDER BY s.`shopID`'), null, 'shopID');
    }
    return $GLOBALS['mcc_keepers_shops'];
}

/** What sort of shop it is, from the types of the things on its shelves. */
function keepers_kind(array $types): string
{
    $n = [];
    foreach ($types as $t) {
        $t = strtolower((string)$t);
        $k = match (true) {
            str_contains($t, 'food') || str_contains($t, 'drink') => 'grocer', (bool)preg_match('/medic|drug/', $t) => 'chemist', (bool)preg_match('/firearm|gun/', $t) => 'guns', (bool)preg_match('/blade|club|melee|weapon/', $t) => 'blades',
            (bool)preg_match('/armou?r|cloth|shoe/', $t) => 'tailor', str_contains($t, 'part') => 'iron', (bool)preg_match('/gadget|phone|tech/', $t) => 'tech', (bool)preg_match('/game|toy/', $t) => 'games', (bool)preg_match('/house|home|garden/', $t) => 'home',
            (bool)preg_match('/collect|gift/', $t) => 'pawn', (bool)preg_match('/heirloom|jewel/', $t) => 'jewel', default => 'any',
        };
        $n[$k] = ($n[$k] ?? 0) + 1;
    }
    arsort($n);
    return (string)(array_key_first($n) ?? 'any');
}

/** Somebody for a shop that nobody wrote about, made up from its number: always the same one. */
function keepers_stranger(int $shop, string $kind = 'any'): array
{
    $w = keepers_words();
    $r = keepers_dice("keeper|{$shop}");
    $r(0, 9);
    [$name, $short, $they] = explode('|', $w['names'][($shop * 7 + 3) % count($w['names'])]);
    $for = isset($w['is'][$kind]) ? $kind : 'any';
    $seed = $shop * 7919 + 13;
    for ($i = 0; $i < 40; $i++) {                            // a face that goes with the name
        $look = person_from($seed + $i);
        if (($look['paint'] !== 'none') === ($they === 'she') && ($they === 'she' || $look['beard'] !== 'none' || $i > 25)) {
            break;
        }
    }
    $claims = array_keys(array_diff_key($w['claims'], ['rival' => 1]));
    $soft = $r(0, count($claims) - 1);
    return ['id' => "x{$shop}", 'name' => $name, 'short' => $short, 'they' => $they, 'soul' => '', 'temper' => ['dry', 'warm', 'gruff', 'grand', 'shy', 'sharp'][$r(0, 5)], 'off' => (string)$r(1, 7), 'kind' => $kind,
        'soft' => $claims[$soft], 'sore' => $claims[($soft + $r(1, count($claims) - 1)) % count($claims)], 'look' => '', 'face' => $look, 'is' => $w['is'][$for][$r(0, count($w['is'][$for]) - 1)],
        'off_line' => $w['they_off'][$r(0, count($w['they_off']) - 1)], 'hi' => $w['hi'][$for], 'thanks' => [], 'of' => [], 'scenes' => []];
}

/** Who keeps a shop. $shop is its row; $kind is only for somebody made up. */
function keepers_of(array $shop, string $kind = 'any'): array
{
    $books = keepers_books();
    $id = (string)($shop['who'] ?? '');
    if (!isset($books['people'][$id])) {
        $id = $books['shops'][strtolower(trim(html_entity_decode((string)$shop['shopNAME'], ENT_QUOTES, 'ISO-8859-1')))] ?? '';
    }
    $p = $books['people'][$id] ?? keepers_stranger((int)$shop['shopID'], $kind);
    if ($p['soul'] !== '' && ($soul = souls_person($p['soul'])) !== null) {
        $p['temper'] = $soul['temper'];
        [$p['name'], $p['they']] = [$soul['name'], $soul['they']];
    }
    return $p + ['shop' => (int)$shop['shopID'], 'city' => (int)$shop['shopLOCATION']];
}

/** Everybody behind a counter in a city, by the number of the shop. */
function keepers_city(int $city): array
{
    return array_map('keepers_of', array_filter(keepers_shops(), fn (array $s): bool => (int)$s['shopLOCATION'] === $city));
}

/** Whether they are in today. One of Souls.php's people may also be hurt, or away. */
function keepers_in(array $p, ?int $now = null): bool
{
    global $set;
    $now ??= time();
    if ($p['soul'] !== '') {
        $soul = souls_people()[$p['soul']] ?? null;
        if ($soul !== null && ($soul['state'] === 'hurt' || $soul['state'] === 'away')) {
            return false;
        }
    }
    return ($set['engine_keepers'] ?? '') === 'in' || (int)$p['off'] !== (int)date('N', $now);
}

/** Who minds the shop today: [name, look, their line], or null where the books say it themselves (off:) and the page shows an empty place behind the counter. */
function keepers_relief(array $p, int $day): ?array
{
    if (isset(keepers_books()['people'][$p['id']])) {
        return null;
    }
    $all = keepers_words()['relief'];
    $r = $all[($p['shop'] + intdiv($day, 7)) % count($all)];
    return [$r[0], $r[1], keepers_turn($r[2], $r[0], intdiv($day, 7) + $p['shop'])];
}

// ---- what they think of a player

function keepers_row(int $userid, int $shop, ?array $r): array
{
    $r ??= ['userid' => $userid, 'shop' => $shop, 'heard' => '', 'hag' => '', 'mem' => '', 'slips' => ''];
    $new = !isset($r['met']);
    foreach (['userid', 'shop', 'likes', 'met', 'days', 'buy_day', 'talk_day', 'hag_day', 'back_day', 'kept_week', 'stole', 'barred'] as $n) {
        $r[$n] = (int)($r[$n] ?? 0);
    }
    foreach (['heard', 'hag', 'mem', 'slips'] as $n) {
        $r[$n] = json_decode((string)$r[$n], true) ?: [];
    }
    $r['new'] = $new;
    return $r;
}

/** What one of them knows of a player; somebody they have never met gets an empty row, which is not written. */
function keepers_known(int $userid, int $shop): array
{
    global $db;
    return keepers_row($userid, $shop, $db->row('SELECT * FROM `v4_keepers_known` WHERE `userid` = ? AND `shop` = ?', [$userid, $shop]));
}

/**
 * Change it, with the player's row and this one locked. $work is given the row as it stands and returns the columns to set, or null for nothing.
 * Inside it money and things may move as well; it may be run twice, so nothing outside the database may be added up in it.
 */
function keepers_change(int $userid, int $shop, callable $work): ?array
{
    global $db;
    return $db->transaction(function () use ($db, $userid, $shop, $work): ?array {
        players_lock($userid);
        $k = keepers_row($userid, $shop, $db->row('SELECT * FROM `v4_keepers_known` WHERE `userid` = ? AND `shop` = ? FOR UPDATE', [$userid, $shop]));
        $set = $work($k);
        if ($set === null) {
            return null;
        }
        if (isset($set['likes'])) {
            $set['likes'] = max(-100, min(100, $set['likes']));
        }
        $set += ['met' => $k['met'] ?: time()];
        $all = array_merge(array_diff_key($k, ['new' => 1]), $set);
        $all['mem'] = array_slice($all['mem'], -MCC_KEEPERS_MEM);
        $row = $all;
        foreach (['heard', 'hag', 'mem', 'slips'] as $n) {
            $row[$n] = $row[$n] === [] ? '' : json_encode($row[$n], JSON_INVALID_UTF8_SUBSTITUTE);
        }
        $cols = array_keys($row);
        $db->run('INSERT INTO `v4_keepers_known` (`' . implode('`, `', $cols) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ') ON DUPLICATE KEY UPDATE '
            . implode(', ', array_map(fn (string $c): string => "`{$c}` = VALUES(`{$c}`)", array_diff($cols, ['userid', 'shop']))), array_values($row));
        return $all + ['new' => false];
    });
}

/** The player's row for what is limited over all the shops. $lock inside a transaction that has the player's row. */
function keepers_today(int $userid, int $day, bool $lock = false): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_keepers_day` WHERE `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$userid]) ?? ['day' => 0, 'saved' => 0, 'took_day' => 0, 'word_day' => 0, 'word' => ''];
    return ['userid' => $userid, 'day' => $day, 'saved' => (int)$r['day'] === $day ? (int)$r['saved'] : 0, 'took_day' => (int)$r['took_day'], 'word_day' => (int)$r['word_day'], 'word' => keepers_word_lost((string)$r['word']) ? '' : (string)$r['word']];
}

/** Whether a message can no longer be delivered: staff have closed the shop of one of the two, or moved it to another city. The player may take another. */
function keepers_word_lost(string $word): bool
{
    if ($word === '') {
        return false;
    }
    $in = array_fill_keys(explode('>', $word), []);
    foreach (keepers_shops() as $s) {
        $id = keepers_of($s)['id'];
        if (isset($in[$id])) {
            $in[$id][] = (int)$s['shopLOCATION'];
        }
    }
    return count($in) < 2 || array_intersect(...array_values($in)) === [];
}

function keepers_today_save(array $t): void
{
    global $db;
    $db->run('INSERT INTO `v4_keepers_day` (`userid`, `day`, `saved`, `took_day`, `word_day`, `word`) VALUES (?, ?, ?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE `day` = VALUES(`day`), `saved` = VALUES(`saved`), `took_day` = VALUES(`took_day`), `word_day` = VALUES(`word_day`), `word` = VALUES(`word`)', [$t['userid'], $t['day'], $t['saved'], $t['took_day'], $t['word_day'], $t['word']]);
}

function keepers_regular(array $k): bool
{
    return $k['likes'] >= MCC_KEEPERS_REGULAR[0] && $k['days'] >= MCC_KEEPERS_REGULAR[1];
}

function keepers_barred(array $k, ?int $now = null): bool
{
    return $k['barred'] > ($now ?? time());
}

/** How things stand, in a few words, and how many of the five marks on the slate it is. */
function keepers_terms(array $k, ?int $now = null): array
{
    return match (true) {
        keepers_barred($k, $now) => ['Serves you, and does not speak to you', 0], $k['likes'] <= -20 => ['Watches your hands', 0], $k['likes'] < 0 => ['Does not care for you', 0],
        $k['new'] || $k['met'] === 0 => ['Has never seen you before', 0], $k['likes'] >= 75 && $k['days'] >= 12 => ['Would leave you the shop', 5], keepers_regular($k) => ['You are a regular', 4],
        $k['likes'] >= 20 => ['Glad when it is you', 3], $k['likes'] >= 8 => ['Knows your face', 2], default => ['Has seen you before', 1],
    };
}

/** Something to bring up some other day. */
function keepers_note(array $k, string $kind, int $day, string $what): array
{
    $k['mem'][] = [$kind, $day, preg_replace('/[^\x20-\x7e]/', '', html_entity_decode($what, ENT_QUOTES, 'ISO-8859-1')), 0];
    return $k['mem'];
}

/** What they bring up as the player comes in: [which, the words], or null. One thing a day, the one that weighs most, and nothing twice. */
function keepers_recall(array $p, array $k, int $day): ?array
{
    $weight = array_flip(['buy', 'haggle', 'back', 'lie', 'said', 'short', 'caught', 'thief']);
    $best = null;
    foreach ($k['mem'] as $n => [$kind, $on, $what, $told]) {
        if (!isset($weight[$kind]) || $on >= $day || $on < $day - MCC_KEEPERS_MEM_DAYS || ($told !== 0 && $told !== $day)) {
            continue;
        }
        $rank = ($told === $day ? 100 : 0) + $weight[$kind] + $on / 100000;
        if ($best === null || $rank > $best[0]) {
            $best = [$rank, $n];
        }
    }
    if ($best === null) {
        return null;
    }
    [$kind, , $what] = $k['mem'][$best[1]];
    if ($kind === 'said') {
        [$scene, $way] = explode('|', $what) + [1 => '0'];
        $line = ($p['scenes'][$scene] ?? keepers_books()['shared'][$scene] ?? null)['ways'][(int)$way][3] ?? '';
    } else {
        $line = keepers_turn(keepers_words()['recall'][$kind], $p['id'] . $kind, $day);
    }
    return $line === '' ? null : [$best[1], keepers_text($line, $p, ['thing' => $what])];
}

/** What is said, or done, as somebody comes in. Writes down that something was brought up, once. */
function keepers_greeting(int $userid, array $p, array $k, ?array $quarrel, ?int $now = null): string
{
    $now ??= time();
    $day = keepers_day($now);
    $w = keepers_words();
    if (keepers_barred($k, $now)) {
        return keepers_text(keepers_turn($w['barred'], $p['id'], $day), $p);
    }
    $was = keepers_recall($p, $k, $day);
    if ($was !== null) {
        if ($k['mem'][$was[0]][3] === 0) {
            backstage(fn () => keepers_change($userid, $p['shop'], function (array $k) use ($was, $day): ?array {
                if (!isset($k['mem'][$was[0]])) {
                    return null;
                }
                $k['mem'][$was[0]][3] = $day;
                return ['mem' => $k['mem']];
            }));
        }
        return $was[1];
    }
    if ($quarrel !== null && !$quarrel['mended'] && $quarrel['other'] !== null && ($day + $p['shop']) % 4 === 0) {
        return keepers_text(keepers_turn($w['jibe'], $p['id'], $day), $p, ['rival' => $quarrel['other']['short']]);
    }
    $hello = $w['hello'][$p['temper']];
    if ($k['met'] === 0) {                                      // nothing that only makes sense to somebody who has been in before
        $hello = preg_grep('/There you are|look better|left it|Welcome back|You again|it is you|thinking of you/', $hello, PREG_GREP_INVERT);
    }
    return keepers_text(keepers_turn([...$p['hi'], ...$hello], $p['id'], $day), $p);
}

// ---- small talk

/** The scene they have in them today: one of their own that the player has not heard, then the ones anybody has, then whichever is longest ago. */
function keepers_scene(array $p, array $k): array
{
    $shared = keepers_books()['shared'];
    $n = count($shared);
    $from = crc32($p['id']) % max(1, $n);
    $all = $p['scenes'] + [...array_slice($shared, $from, null, true), ...array_slice($shared, 0, $from, true)];
    $best = null;
    foreach ($all as $key => $s) {
        $heard = (int)($k['heard'][$key] ?? 0);
        if ($heard === 0) {
            return $s;
        }
        if ($best === null || $heard < $best[0]) {
            $best = [$heard, $s];
        }
    }
    return $best[1];
}

/** Answer it. $key is the scene the player was shown. Returns the outcome to show. */
function keepers_say(int $userid, array $p, string $key, int $way, ?int $now = null): string
{
    $now ??= time();
    $day = keepers_day($now);
    $out = null;
    if (!keepers_in($p, $now)) {
        return play_outcome('info', 'Not in today', 'There is somebody else behind the counter.');
    }
    keepers_change($userid, $p['shop'], function (array $k) use ($p, $key, $way, $now, $day, &$out): ?array {
        $s = keepers_scene($p, $k);
        $out = null;
        if (keepers_barred($k, $now) || $k['talk_day'] === $day) {
            return null;
        }
        if ($s['key'] !== $key || !isset($s['ways'][$way])) {
            $out = false;
            return null;
        }
        [$say, $likes, $then, $later] = $s['ways'][$way];
        $out = [$say, $likes, $then];
        $k['heard'][$key] = $day;
        return ['likes' => $k['likes'] + $likes, 'talk_day' => $day, 'heard' => $k['heard']] + ($later !== '' ? ['mem' => keepers_note($k, 'said', $day, "{$key}|{$way}")] : []);
    });
    if (!is_array($out)) {
        return $out === false ? play_outcome('info', 'The talk has moved on', 'That was about something else. Have another listen.') : play_outcome('info', 'That was the talk for today', ucfirst(e($p['short'])) . ' has a shop to run. Come back tomorrow.');
    }
    if ($p['soul'] !== '') {
        souls_nudge($userid, $p['soul'], $out[1] > 0 ? 1 : ($out[1] < 0 ? -1 : 0));
    }
    return play_outcome($out[1] < 0 ? 'lose' : 'win', keepers_e(keepers_text($out[0], $p)), keepers_e(keepers_text($out[2], $p)) . "<small class='felt'>" . keepers_felt($p, $out[1]) . '</small>');
}

/** How it went down, for those who cannot tell. */
function keepers_felt(array $p, int $likes): string
{
    $who = ucfirst(e($p['short']));
    return match (true) { $likes >= 5 => "{$who} will remember that, and fondly.", $likes >= 3 => "{$who} thinks better of you.", $likes > 0 => "{$who} did not mind that.", $likes >= -2 => "{$who} thinks a little less of you.", default => "{$who} thinks a good deal less of you." };
}

// ---- quarrels

/** How a quarrel stands, from its row or none: ['val', 'mended' (bool), 'mender']. */
function keepers_tie(?array $r, ?int $now = null): array
{
    $now ??= time();
    $days = intdiv(max(0, $now - (int)($r['at'] ?? $now)), 86400);
    if ($r !== null && (int)$r['mended'] > 0) {
        $val = (int)$r['val'] - MCC_KEEPERS_MENDED[2] * $days;
        if ($val > 0) {
            return ['val' => $val, 'mended' => true, 'mender' => (int)$r['mender'], 'day' => (int)$r['day'], 'moved' => (int)$r['moved'], 'since' => (int)$r['mended']];
        }
        return ['val' => MCC_KEEPERS_SORE, 'mended' => false, 'mender' => 0, 'day' => 0, 'moved' => 0, 'since' => 0];
    }
    $val = (int)($r['val'] ?? MCC_KEEPERS_SORE);
    $val = $val > MCC_KEEPERS_SORE ? max(MCC_KEEPERS_SORE, $val - $days) : min(MCC_KEEPERS_SORE, $val + $days);
    return ['val' => $val, 'mended' => false, 'mender' => 0, 'day' => (int)($r['day'] ?? 0), 'moved' => (int)($r['moved'] ?? 0), 'since' => 0];
}

/** The quarrels of a city whose two shops are both there: [pair => the words, 'a_is', 'b_is' (the people) and how it stands]. One query. */
function keepers_quarrels(int $city, ?int $now = null): array
{
    global $db;
    $here = array_column(keepers_city($city), null, 'id');
    $all = array_filter(keepers_books()['quarrels'], fn (array $q): bool => isset($here[$q['a']], $here[$q['b']]));
    if (!$all) {
        return [];
    }
    $rows = array_column($db->all('SELECT * FROM `v4_keepers_ties` WHERE `pair` IN (' . implode(', ', array_fill(0, count($all), '?')) . ')', array_keys($all)), null, 'pair');
    foreach ($all as $pair => $q) {
        $all[$pair] += keepers_tie($rows[$pair] ?? null, $now) + ['pair' => $pair, 'a_is' => $here[$q['a']], 'b_is' => $here[$q['b']]];
    }
    return $all;
}

/** The one that somebody is in, or null; with 'other' for the other party, and 'side' for which of the two they are. */
function keepers_quarrel_of(array $p, array $quarrels): ?array
{
    foreach ($quarrels as $q) {
        if ($q['a'] === $p['id'] || $q['b'] === $p['id']) {
            $side = $q['a'] === $p['id'] ? 'a' : 'b';
            return $q + ['side' => $side, 'other' => $q[($side === 'a' ? 'b' : 'a') . '_is']];
        }
    }
    return null;
}

/** Take a message to the other one. One a day, and one at a time. */
function keepers_carry(int $userid, array $p, ?array $q, ?int $now = null): string
{
    global $db;
    $now ??= time();
    $day = keepers_day($now);
    if ($q === null || $q['mended'] || !keepers_in($p, $now)) {
        return play_outcome('info', 'Nothing to carry', 'There is no message for anybody today.');
    }
    $why = $db->transaction(function () use ($db, $userid, $p, $q, $now, $day): ?string {
        players_lock($userid);
        $k = keepers_known($userid, $p['shop']);
        $t = keepers_today($userid, $day, true);
        if (keepers_barred($k, $now)) {
            return 'Not by you.';
        }
        if ($t['word'] !== '') {
            return 'You are carrying a message already. Deliver that one first.';
        }
        if ($t['word_day'] === $day) {
            return 'You have carried one today, and people talk.';
        }
        keepers_today_save(['word_day' => $day, 'word' => "{$p['id']}>{$q['other']['id']}"] + $t);
        return null;
    });
    return $why !== null ? play_outcome('info', 'Not now', $why)
        : play_outcome('win', 'You have a message to carry', 'It is for ' . e($q['other']['name']) . ", across the street. How you put it when you get there is your own affair. <a href='shops.php?shop={$q['other']['shop']}&amp;do=word#counter'>Go over there</a>.");
}

/** Whether the player has a message for this one: the quarrel, with 'from' (the person) and 'way' ('ab' or 'ba'); or null. */
function keepers_word_for(array $p, array $t, ?array $q): ?array
{
    return $q === null || $t['word'] !== "{$q['other']['id']}>{$p['id']}" ? null : $q + ['from' => $q['other'], 'way' => $q['side'] === 'b' ? 'ab' : 'ba'];
}

/** Deliver it: $how is 'plain', 'soft' or 'none'. */
function keepers_word(int $userid, array $p, ?array $q, string $how, ?int $now = null): string
{
    global $db;
    $now ??= time();
    $day = keepers_day($now);
    if ($q === null || !isset(MCC_KEEPERS_WORD[$how]) || !keepers_in($p, $now)) {
        return play_outcome('info', 'Nothing to deliver', 'You have no message for anybody here.');
    }
    [$by, $sender, $hearer] = MCC_KEEPERS_WORD[$how];
    $out = $db->transaction(function () use ($db, $userid, $p, $q, $now, $day, $by, $sender, $hearer): ?array {
        players_lock($userid);
        $t = keepers_today($userid, $day, true);
        $q = keepers_word_for($p, $t, $q);
        if ($q === null) {
            return null;
        }
        keepers_today_save(['word' => ''] + $t);
        $shops = [[$p['shop'], $hearer], [$q['other']['shop'], $sender]];
        sort($shops);
        foreach ($shops as [$shop, $likes]) {
            if ($likes !== 0) {
                keepers_change($userid, $shop, fn (array $k): array => ['likes' => $k['likes'] + $likes]);
            }
        }
        $db->run('INSERT IGNORE INTO `v4_keepers_ties` (`pair`, `val`, `at`) VALUES (?, ?, ?)', [$q['pair'], MCC_KEEPERS_SORE, $now]);
        $is = keepers_tie($db->row('SELECT * FROM `v4_keepers_ties` WHERE `pair` = ? FOR UPDATE', [$q['pair']]), $now);
        $moved = $is['day'] === $day ? $is['moved'] : 0;
        if ($by === 0 || $is['mended'] || $moved >= MCC_KEEPERS_WORDS) {
            return ['q' => $q, 'mend' => false, 'old' => $by !== 0];
        }
        $val = max(-100, $is['val'] + $by);
        $mend = $val >= MCC_KEEPERS_MENDED[0];
        $db->run('UPDATE `v4_keepers_ties` SET `val` = ?, `at` = ?, `mended` = ?, `mender` = ?, `day` = ?, `moved` = ? WHERE `pair` = ?',
            [$mend ? MCC_KEEPERS_MENDED[1] : $val, $now, $mend ? $now : 0, $mend ? $userid : 0, $day, $moved + 1, $q['pair']]);
        return ['q' => $q, 'mend' => $mend, 'old' => false];
    });
    if ($out === null) {
        return play_outcome('info', 'Nothing to deliver', 'You have no message for anybody here.');
    }
    $q = $out['q'];
    $from = e($q['from']['short']);
    if ($how === 'none') {
        return play_outcome('info', 'You kept it to yourself', "You buy nothing, you say nothing, and you go and look at the weather. {$from} will hear that it never came.");
    }
    $said = keepers_e($q[$q['way'] . ($how === 'plain' ? '-' : '+')]);
    if (!$out['mend']) {
        return play_outcome($how === 'plain' ? 'lose' : 'win', $how === 'plain' ? 'Word for word' : 'With the edges off', $said . ($out['old'] ? "<small class='felt'>Others had been over with the same thing today, so it changed nothing between the two of them.</small>" : ''));
    }
    backstage(function () use ($userid, $p, $q): void {
        foreach ([$p['shop'], $q['from']['shop']] as $shop) {
            keepers_change($userid, $shop, fn (array $k): array => ['likes' => $k['likes'] + 10]);
        }
        wire_post('event', $userid, 'has got ' . $q['a_is']['name'] . ' and ' . $q['b_is']['name'] . ' speaking again, over ' . $q['over'], $p['city']);
    });
    return play_outcome('jackpot', 'They are speaking', $said . '</p><p>' . keepers_e($q['mend']) . "<small class='felt'>That was you. They will both remember it.</small>");
}
