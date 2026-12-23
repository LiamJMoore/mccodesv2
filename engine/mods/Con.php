<?php
declare(strict_types=1);

/**
 * LMCodes: the long con. Days of being somebody else, for one afternoon (con.php).
 *
 * Four of the twelve in engine/con/marks.php are in town each week, the same four for everybody. A player picks who to be, and
 * meets one of them once a day. A meeting is four to six exchanges: something they do that gives them away, something they ask
 * about you, something they check. What they are vain of, greedy for, afraid of, who they trust and what they are hiding are
 * drawn afresh for each player and each stay, so nobody can look them up. THE PAGE NEVER SAYS WHAT A TELL MEANT, AND NEVER
 * REPEATS WHAT THE PLAYER SAID. They have a shirt cuff to write on (MCC_CON_CUFF letters), and it holds what they wrote.
 *
 * Every lie is kept (data.lies) and comes round again: asked from the side, said back right, or said back wrong on purpose.
 * Somebody who left without knowing keeps believing it: when they are next in town the old lies are still in force.
 *
 * The company, the plays and the afternoon itself are in ConSting.php, other players' parts in ConParts.php, the drawings in
 * ConArt.php, and the words in engine/con/. All of it is theatre against the game's own characters, who have it coming.
 *
 * WHAT IT IS WORTH. Shares are percent of ordinary_day(). tools/dev/con_sim.php plays it with these functions: about 5% of a
 * day, each day, for somebody who reads people well and forgets nothing, and next to nothing for somebody who guesses.
 *
 * ONCE ONLY. A con is one row, locked behind the player's own; every step carries `seq`, and an old one does nothing.
 */
const MCC_CON_LEVEL = 12;                            // to be let into the lobby
const MCC_CON_AT_ONCE = 2;                           // marks on the go together
const MCC_CON_CUFF = 240;                            // letters there is room for on a cuff
const MCC_CON_WEEK = 4;                              // of them in town
const MCC_CON_STAY = 12;                             // days they wait about for somebody who does not come
const MCC_CON_MEET = [8, 0.2];                       // percent of the energy bar, and percent of a day on the bill, for one meeting
const MCC_CON_BLOWN = 100;                           // doubt at which it is all over
const MCC_CON_START = [8, 16];                      // trust and doubt, to begin with
const MCC_CON_NIGHT = 4;                             // doubt that a night's sleep takes off
const MCC_CON_SLIP = [26, 8];                        // doubt for contradicting yourself, and how much more each time after
const MCC_CON_CLASH = 16;                            // for two lies that cannot both be true
const MCC_CON_DODGE = [6, 3];                        // for changing the subject, and how much more each time after
const MCC_CON_WRONG = 30;                            // for telling the wrong person that you know who they are
const MCC_CON_BACK = ['never' => 18, 'clean' => 18, 'proud' => 45, 'early' => 25, 'cold' => 18, 'gone' => 10, 'known' => 45, 'turned' => 45, 'sent' => 16, 'blown' => 16];      // days before each will be in town again
const MCC_CON_HATS = ['sent', 'blown'];              // the ends after which they come back as somebody else
const MCC_CON_KNOWN = 2.5;                           // percent of a day, for seeing through a hat
const MCC_CON_RANKS = [0 => 'A new face', 4 => 'Tells a good story', 10 => 'Second chair', 20 => 'First chair', 36 => 'The long game', 60 => 'Nobody you could describe'];
const MCC_CON_POINTS = ['never' => 3, 'clean' => 2, 'proud' => 1, 'known' => 2];
const MCC_CON_ENDS = ['never' => 'Never knew', 'clean' => 'Clean away', 'proud' => 'Knew, and was too proud to say', 'sent' => 'Knew, and sent somebody', 'early' => 'You left early', 'cold' => 'Thought better of it', 'blown' => 'Saw through you',
    'gone' => 'Went home waiting', 'known' => 'You saw through the hat', 'turned' => 'Had you, for a change'];
/** Which answers please which sort of vanity. */
const MCC_CON_PLEASES = ['blood' => 'grand', 'rank' => 'grand', 'taste' => 'learned', 'wits' => 'sharp', 'courage' => 'bold', 'looks' => 'idle'];
/** Pairs of answers that cannot both be true. */
const MCC_CON_CLASHES = [['father/river', 'money/family'], ['home/ships', 'sea/never'], ['home/shop', 'money/family'], ['school/osric', 'home/ships'], ['stay/piano', 'money/family'], ['town/buy', 'money/shoes'],
    ['luck/never', 'dog/greyhound'], ['luck/chess', 'hand/corrigan'], ['wed/home', 'stay/about'], ['name/crate', 'father/bishop'], ['name/crate', 'money/uncle'], ['school/night', 'home/hotels'], ['father/lock', 'name/other'], ['drink/none', 'hand/corrigan'],
    ['name/crate', 'father/lock'], ['school/aunt', 'last/capital'], ['sea/cape', 'last/library'], ['home/stairs', 'father/lock']];
const MCC_CON_FACTS = ['v', 'g', 'f', 't', 'h'];

// ---- the books

/** A file of engine/con/, read once: [key => ['key', 'f' => the fields after it, 'ways' => [...], 'subs' => [...], ...and its named lines]]. */
function con_book(string $file, string $part = ''): array
{
    static $kept = [];
    if (isset($kept["{$file}/{$part}"])) {
        return $kept["{$file}/{$part}"];
    }
    $raw = require dirname(__DIR__) . "/con/{$file}.php";
    $out = [];
    foreach (explode("\n", $part === '' ? $raw : $raw[$part]) as $line) {
        if ($line === '') {
            continue;
        }
        $f = array_map('trim', explode('|', substr($line, 1)));
        if ($line[0] === '@') {
            unset($at, $on);
            $key = array_shift($f);
            $out[$key] = ['key' => $key, 'f' => $f, 'text' => [], 'ways' => [], 'subs' => []];
            $on = &$out[$key];
            $at = &$on;
        } elseif ($line[0] === '#' || $line[0] === '=' || $line[0] === '~') {
            unset($at);
            $on['subs'][] = ['mark' => $line[0], 'key' => array_shift($f), 'f' => $f, 'text' => [], 'ways' => []];
            $at = &$on['subs'][array_key_last($on['subs'])];
        } elseif ($line[0] === '>') {
            $at['ways'][] = $f;
        } elseif ($line[0] === '+') {
            $at['text'][] = trim(substr($line, 1));
        } elseif (preg_match('/^([a-z]+)\+ (.+)$/', $line, $m)) {
            $at[$m[1]][] = $m[2];
        } elseif (preg_match('/^([a-z]+): (.+)$/', $line, $m)) {
            $at[$m[1]] = $m[2];
        } else {
            $at['text'][] = $line;
        }
    }
    return $kept["{$file}/{$part}"] = $out;
}

/** The parts of an entry called $key: all of its "# open", say. */
function con_subs(array $entry, string $key): array
{
    return array_values(array_filter($entry['subs'], fn (array $s): bool => $s['key'] === $key));
}

function con_words(string $list): array
{
    static $w = null;
    $w ??= require dirname(__DIR__) . '/con/words.php';
    return $w[$list];
}

/** "a=1 b=x,y $0.2" as an array. */
function con_tags(string $text): array
{
    $o = [];
    foreach (preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY) as $t) {
        if (preg_match('/^([td])([+-]\d+)$/', $t, $m)) {
            $o[$m[1]] = (int)$m[2];
        } elseif ($t[0] === '$') {
            $o['cost'] = (float)substr($t, 1);
        } elseif (str_contains($t, '=')) {
            [$k, $v] = explode('=', $t, 2);
            $o[$k] = $v;
        } elseif (str_contains($t, ':')) {
            $o['if'] = $t;
        }
    }
    return $o;
}

/** One of the twelve, as they are or under the hat: ['key', 'name', 'short', 'line', 'at', 'they', 'rich', 'room', 'habit', 'old' => who it is underneath, ...]. */
function con_mark(string $key, bool $hat = false): ?array
{
    $m = con_book('marks')[$key] ?? null;
    if ($m === null) {
        return null;
    }
    [$name, $short, $they, $rich, $room, $facts] = $m['f'];
    $out = ['key' => $key, 'name' => $name, 'short' => $short, 'they' => $they, 'rich' => (int)$rich, 'room' => $room, 'old' => $short, 'hat' => $hat, 'facts' => array_map(fn (string $s): array => explode(',', $s), con_tags($facts))] + $m;
    if ($hat) {
        [$out['name'], $out['short'], $out['line'], $out['at']] = array_map('trim', explode('|', $m['hat']));
        $out['line'] .= '.';
    }
    return $out;
}

/** Fill in a line. Plain text in, plain text out. */
function con_text(string $line, array $m, array $more = []): string
{
    $she = $m['they'] === 'she';
    $put = ['Name' => $m['short'], 'They' => $she ? 'She' : 'He', 'they' => $she ? 'she' : 'he', 'their' => $she ? 'her' : 'his', 'them' => $she ? 'her' : 'him', 'themself' => $she ? 'herself' : 'himself', 'as2' => $m['short'], 'old' => $m['old'], 'you' => 'You'] + [];
    $put = $more + $put;
    return preg_replace_callback('/\{(\w+)\}/', fn (array $x): string => (string)($put[$x[1]] ?? ''), $line);
}

/** One of a list, which has not been used in this con before if there is any other. $used is kept with it. */
function con_pick(array $lines, array &$used): string
{
    $new = array_values(array_filter($lines, fn (string $l): bool => !in_array(crc32($l), $used, true)));
    $line = ($new ?: array_values($lines))[random_int(0, count($new ?: $lines) - 1)];
    $used[] = crc32($line);
    $used = array_slice($used, -90);
    return $line;
}

// ---- who is in town

/** The number of the week, from Monday. */
function con_week_no(?int $now = null): int
{
    return intdiv(living_day($now) + 3, 7);
}

/** The four who are in town for everybody this week. All twelve come by every three weeks, in a new order each time. */
function con_week(?int $now = null): array
{
    $n = con_week_no($now);
    $all = array_keys(con_book('marks'));
    $r = souls_dice('con|' . intdiv($n, 3));
    for ($i = count($all) - 1; $i > 0; $i--) {
        $j = $r(0, $i);
        [$all[$i], $all[$j]] = [$all[$j], $all[$i]];
    }
    return array_slice($all, ($n % 3) * MCC_CON_WEEK, MCC_CON_WEEK);
}

/** What a player has been to each of them: [mark => row]. */
function con_known(int $userid): array
{
    global $db;
    return array_column($db->all('SELECT * FROM `v4_con_known` WHERE `userid` = ?', [$userid]), null, 'mark');
}

/** Who a player can walk up to: [[mark, hat, 'why' => '' or why they are not there], ...]. Somebody in a hat is there for that player only. */
function con_lobby(array $known, array $busy, ?int $now = null): array
{
    $now ??= time();
    $out = [];
    foreach (con_week($now) as $key) {
        $k = $known[$key] ?? null;
        $hat = $k !== null && in_array($k['end'], MCC_CON_HATS, true);
        $out[$key] = ['mark' => $key, 'hat' => false, 'why' => isset($busy[$key]) ? 'busy' : ($k !== null && ($hat || (int)$k['back_at'] > $now) ? 'away' : '')];
    }
    foreach ($known as $key => $k) {
        if (in_array($k['end'], MCC_CON_HATS, true) && (int)$k['back_at'] <= $now && !isset($busy[$key])) {
            unset($out[$key]);
            $out["{$key}*"] = ['mark' => $key, 'hat' => true, 'why' => ''];
            break;                                            // one at a time
        }
    }
    return array_values($out);
}

function con_me(int $userid): array
{
    global $db;
    $r = $db->row('SELECT * FROM `v4_con_me` WHERE `userid` = ?', [$userid]) ?? [];
    $p = (int)($r['points'] ?? 0);
    $rank = count(array_filter(array_keys(MCC_CON_RANKS), fn (int $n): bool => $p >= $n)) - 1;
    return ['points' => $p, 'rank' => $rank, 'title' => array_values(MCC_CON_RANKS)[$rank], 'next' => array_keys(MCC_CON_RANKS)[$rank + 1] ?? null, 'jobs' => (int)($r['jobs'] ?? 0), 'parts' => (int)($r['parts'] ?? 0), 'best' => (int)($r['best'] ?? 0), 'cast' => json_decode((string)($r['cast'] ?? ''), true) ?: []];
}

// ---- the row

function con_row(?array $c): ?array
{
    if ($c === null || con_mark($c['mark']) === null) {
        return null;
    }
    foreach (['id', 'userid', 'hat', 'met', 'days', 'trust', 'doubt', 'seq', 'spent', 'take', 'ended'] as $n) {
        $c[$n] = (int)$c[$n];
    }
    $c['data'] = courier_unpack($c['data']) + ['facts' => [], 'lies' => [], 'seen' => [], 'used' => [], 'asked' => [], 'slips' => 0, 'dodges' => 0, 'prep' => [], 'evs' => [], 'day' => [], 'i' => 0, 'now' => null, 'after' => null];
    return $c;
}

/** The cons a player has open, by id. */
function con_open_ones(int $userid): array
{
    global $db;
    return array_column(array_filter(array_map('con_row', $db->all("SELECT * FROM `v4_con` WHERE `userid` = ? AND `state` IN ('on', 'sting', 'visit') ORDER BY `id`", [$userid]))), null, 'id');
}

/** What the words need to know: who the player is, and who they are being. */
function con_who(array $c): array
{
    return ['as' => con_persona($c['persona'])['name'], 'you' => (string)($GLOBALS['db']->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$c['userid']], 'You'))];
}

/** Everybody a player can be: [key => ['key', 'name', 'is', 'rank', 'suits', 'jars', 'play', 'line', 'card']]. */
function con_personas(): array
{
    return array_map(function (array $p): array {
        $t = con_tags($p['f'][3]);
        return ['key' => $p['key'], 'name' => $p['f'][0], 'is' => $p['f'][1], 'rank' => (int)$p['f'][2], 'suits' => explode(',', $t['suits']), 'jars' => explode(',', $t['jars']), 'play' => explode(',', $t['play']), 'line' => $p['line'], 'card' => $p['card'][0]];
    }, con_book('personas', 'personas'));
}

function con_persona(string $key): array
{
    $all = con_personas();
    return $all[$key] ?? reset($all);
}

/**
 * Do something to a con, once. $work gets the row, locked, by reference, and returns null or why not. The player's own row is
 * locked first, as everywhere. $seq is what the page had; an older page changes nothing.
 */
function con_do(int $userid, int $id, int $seq, callable $work): ?string
{
    global $db;
    $why = null;
    $db->attempt(function () use ($db, $userid, $id, $seq, $work, &$why): bool {
        $u = $db->row('SELECT `userid`, `username`, `level`, `money`, `energy`, `maxenergy`, `brave`, `maxbrave`, `jail`, `hospital`, `location` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $c = con_row($db->row('SELECT * FROM `v4_con` WHERE `id` = ? AND `userid` = ? FOR UPDATE', [$id, $userid]));
        if ($c === null || $c['state'] === 'done') {
            $why = 'That is over and done with.';
            return false;
        }
        if ($c['seq'] !== $seq) {
            $why = 'You had said that already. The page has caught up with you.';
            return false;
        }
        if ((int)$u['jail'] > 0 || (int)$u['hospital'] > 0) {
            $why = 'You are in no state to be anybody else.';
            return false;
        }
        $why = $work($c, $u);
        if ($why !== null) {
            return false;
        }
        con_save($c);
        return true;
    });
    return $why;
}

function con_save(array $c): void
{
    global $db;
    $db->exec('UPDATE `v4_con` SET `state` = ?, `last_day` = ?, `days` = ?, `prep_day` = ?, `trust` = ?, `doubt` = ?, `seq` = `seq` + 1, `play` = ?, `spent` = ?, `take` = ?, `end` = ?, `ended` = ?, `data` = ? WHERE `id` = ?',
        [$c['state'], $c['last_day'], $c['days'], $c['prep_day'], max(0, min(100, $c['trust'])), max(0, min(MCC_CON_BLOWN, $c['doubt'])), $c['play'], $c['spent'], $c['take'], $c['end'], $c['ended'], courier_pack($c['data']), $c['id']]);
}

function con_sum(float $percent, int $level): int
{
    return $percent <= 0 ? 0 : max(1, (int)round(ordinary_day($level) * $percent / 100));
}

/** Take money for the con out of a pocket. False if it is not there. */
function con_pay(array &$c, int $sum): bool
{
    if ($sum > 0 && !wallet_take($c['userid'], 'money', $sum)) {
        return false;
    }
    $c['spent'] += $sum;
    return true;
}

/** What the last line of the ledger was for. */
function con_note(int $userid, string $for): void
{
    global $db;
    $db->exec("UPDATE `v3_ledger` SET `note` = ? WHERE `userid` = ? ORDER BY `id` DESC LIMIT 1", [$for, $userid]);
}

// ---- meeting them

/** What is true of a mark for this player and this stay: [v => rank, g => more, ...]. */
function con_draw(array $m): array
{
    $o = [];
    foreach (MCC_CON_FACTS as $f) {
        $o[$f] = $m['facts'][$f][random_int(0, count($m['facts'][$f]) - 1)];
    }
    if ($m['hat']) {
        $o['h'] = 'you';
    }
    return $o;
}

/** Walk up to somebody as somebody else. Returns [why not or null, the con's id]. */
function con_begin(int $userid, string $mark, string $persona, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $why = null;
    $new = 0;
    $db->attempt(function () use ($db, $userid, $mark, $persona, $now, &$why, &$new): bool {
        $new = 0;
        $u = $db->row('SELECT `userid`, `level`, `energy`, `maxenergy`, `jail`, `hospital` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
        $open = con_open_ones($userid);
        $known = con_known($userid);
        $here = array_column(con_lobby($known, array_column($open, null, 'mark'), $now), null, 'mark')[$mark] ?? null;
        $p = con_personas()[$persona] ?? null;
        $k = $known[$mark] ?? null;
        $old = $k !== null && $here !== null && !$here['hat'] && $k['persona'] !== '';
        $why = match (true) {
            (int)$u['level'] < MCC_CON_LEVEL => 'The porter looks at your boots. Come back at level ' . MCC_CON_LEVEL . '.',
            (int)$u['jail'] > 0 || (int)$u['hospital'] > 0 => 'You are in no state to be anybody else.',
            in_array('visit', array_column($open, 'state'), true) => 'There is somebody sitting on your stairs. See to that first.',
            count($open) >= MCC_CON_AT_ONCE => 'You are ' . MCC_CON_AT_ONCE . ' people already. That is as many as anybody can keep up.',
            $here === null || $here['why'] !== '' => 'They are not there.',
            $p === null || $p['rank'] > con_me($userid)['rank'] => 'You do not know how to be that person yet.',
            $old && $k['persona'] !== $persona => 'They have met you, and it was as ' . con_persona($k['persona'])['name'] . '. You had better go on being that.',
            !bar_spend($userid, 'energy', con_energy((int)$u['maxenergy'], MCC_CON_MEET[0])) => 'You are too tired to be charming.',
            default => null,
        };
        if ($why !== null) {
            return false;
        }
        $m = con_mark($mark, $here['hat']);
        $lies = $old ? (json_decode((string)$k['lies'], true) ?: []) : [];
        $data = ['facts' => con_draw($m), 'lies' => $lies, 'old' => $old ? array_keys($lies) : []];
        $new = $db->insert('v4_con', ['userid' => $userid, 'mark' => $mark, 'hat' => $here['hat'] ? 1 : 0, 'persona' => $persona, 'met' => $now, 'last_day' => date('Y-m-d', $now), 'days' => 1, 'trust' => MCC_CON_START[0] + ($old && $k['end'] === 'never' ? 14 : 0), 'doubt' => MCC_CON_START[1], 'cuff' => $old ? (string)$k['cuff'] : '', 'data' => courier_pack($data)]);
        $c = con_row($db->row('SELECT * FROM `v4_con` WHERE `id` = ? FOR UPDATE', [$new]));
        con_day($c, $lies !== []);
        con_save($c);
        return true;
    });
    $why === null && progress_add($userid, 'sittings');
    return [$why, $why === null ? $new : 0];
}

function con_energy(int $max, int $percent): int
{
    return max(1, (int)round($max * $percent / 100));
}

/** Today's exchanges, in order. */
function con_day(array &$c, bool $old = false): void
{
    $n = $c['days'];
    $c['data']['day'] = $n === 1 ? ($old ? ['look', 'echo', 'lie', 'look'] : ['look', 'lie', 'lie', 'look'])
        : ($n === 2 ? ['look', 'echo', 'lie', 'event', 'look'] : ($n === 3 ? ['look', 'echo', 'own', 'lie', 'echo', 'look'] : ($n % 2 === 0 ? ['look', 'echo', 'lie', 'event', 'look'] : ['look', 'echo', 'event', 'echo', 'look'])));
    $c['data']['i'] = 0;
    $c['data']['after'] = null;
    con_next($c);
}

/** Go and see them again: once a day. */
function con_call(int $userid, int $id, int $seq, ?int $now = null): ?string
{
    $now ??= time();
    $why = con_do($userid, $id, $seq, function (array &$c, array $u) use ($now): ?string {
        $today = date('Y-m-d', $now);
        if ($c['state'] !== 'on' || $c['data']['now'] !== null) {
            return 'You are with them now.';
        }
        if ($c['last_day'] >= $today) {
            return 'You have seen them today. Anybody who comes twice wants something.';
        }
        if (!con_pay($c, con_sum(MCC_CON_MEET[1], (int)$u['level']))) {
            return 'You have to be able to pay for the coffee.';
        }
        if (!bar_spend($c['userid'], 'energy', con_energy((int)$u['maxenergy'], MCC_CON_MEET[0]))) {
            return 'You are too tired to be charming.';
        }
        $gap = max(0, (int)round((strtotime($today) - strtotime($c['last_day'])) / 86400) - 1);
        $c['doubt'] = max(0, $c['doubt'] - MCC_CON_NIGHT * ($gap + 1));
        $c['trust'] = max(0, $c['trust'] - 2 * $gap);                        // they had expected you
        $c['days']++;
        $c['last_day'] = $today;
        con_day($c);
        return null;
    });
    $why === null && progress_add($userid, 'sittings');
    return $why;
}

/** Set out the next exchange, or end the day. */
function con_next(array &$c): void
{
    $d = &$c['data'];
    $kind = $d['day'][$d['i']] ?? null;
    if ($kind === null) {
        $d['now'] = null;
        return;
    }
    $d['now'] = con_beat($c, $kind);
}

function con_shuffled(array $list): array
{
    for ($i = count($list) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$list[$i], $list[$j]] = [$list[$j], $list[$i]];
    }
    return $list;
}

/** One exchange, settled: ['k' => kind, 'text', 'ways' => [[what is said, ...], ...]]. It is kept, so looking at the page again changes nothing. */
function con_beat(array &$c, string $kind): array
{
    $d = &$c['data'];
    $m = con_mark($c['mark'], $c['hat'] === 1);
    $who = con_who($c);
    $say = fn (string $l, array $more = []): string => con_text($l, $m, $more + $who);
    $told = array_intersect_key($d['lies'], con_book('lies'));
    if ($kind === 'lie') {
        $left = array_values(array_diff(array_keys(con_book('lies')), array_keys($d['lies'])));
        if (!$left) {
            $kind = 'echo';
        } else {
            $topic = $left[random_int(0, count($left) - 1)];
            $t = con_book('lies')[$topic];
            $ways = array_slice(con_shuffled(array_keys($t['ways'])), 0, 3);
            return ['k' => 'lie', 'topic' => $topic, 'text' => $say(con_pick($t['ask'], $d['used'])), 'ways' => array_map(fn (int $i): array => [$t['ways'][$i][0], strtok($t['ways'][$i][1], ' ')], $ways)];
        }
    }
    if ($kind === 'echo') {
        if (!$told) {
            $kind = 'look';
        } else {
            return con_echo($c, random_int(0, 2));
        }
    }
    if ($kind === 'own' || $kind === 'event') {
        $e = $kind === 'own' && !$c['hat'] ? con_subs(con_mark($c['mark']), 'own')[0] : null;
        if ($e === null) {
            $all = con_book('events');
            $left = array_values(array_diff(array_keys($all), $d['evs'])) ?: array_keys($all);
            $key = $left[random_int(0, count($left) - 1)];
            $d['evs'][] = $key;
            $e = $all[$key];
        }
        return ['k' => 'event', 'title' => $e['f'][0], 'text' => $say(implode(' ', $e['text'])), 'ways' => array_map(fn (array $w): array => [$say($w[0]), $w[1], $say($w[2])], $e['ways'])];
    }
    $first = $d['i'] === 0;
    $text = $first ? $say(con_pick(con_words($c['days'] === 1 ? 'hello' : 'again'), $d['used'])) . ' ' . $say($c['days'] === 1 || ($c['hat'] && $c['days'] % 2 === 1) ? $m['habit'] : ($c['hat'] ? '' : con_pick($m['opens'], $d['used']))) : $say(con_pick(con_words('lull'), $d['used']));
    return ['k' => 'look', 'text' => $text, 'ways' => array_map(fn (string $f): array => [con_book('tells')[$f]['f'][1], $f], MCC_CON_FACTS)];
}

/** They come back to something you told them. $how: 0 they have forgotten, 1 they have it right, 2 they have it wrong on purpose. */
function con_echo(array &$c, int $how): array
{
    $d = &$c['data'];
    $m = con_mark($c['mark'], $c['hat'] === 1);
    $told = array_intersect_key($d['lies'], con_book('lies'));
    $n = array_map(fn (string $t): int => $d['asked'][$t] ?? 0, array_combine(array_keys($told), array_keys($told)));
    $least = array_keys($n, min($n), true);
    $topic = $least[random_int(0, count($least) - 1)];
    $d['asked'][$topic] = ($d['asked'][$topic] ?? 0) + 1;
    $t = con_book('lies')[$topic];
    $claims = array_column(array_map(fn (array $w): array => ['key' => strtok($w[1], ' '), 'say' => $w[0], 'is' => $w[2]], $t['ways']), null, 'key');
    if ($how === 0) {
        return ['k' => 'recall', 'topic' => $topic, 'text' => con_text(con_pick($t['sly'], $d['used']), $m), 'ways' => [...array_map(fn (array $x): array => [$x['say'], $x['key']], con_shuffled(array_values($claims))), ['Change the subject.', '-']]];
    }
    $as = $how === 1 ? $told[$topic] : con_shuffled(array_values(array_diff(array_keys($claims), [$told[$topic]])))[0];
    return ['k' => 'quote', 'topic' => $topic, 'as' => $as, 'text' => con_text(con_pick(con_words('quote'), $d['used']), $m, ['is' => $claims[$as]['is'] ?? '']), 'ways' => [['"That is right."', 'yes'], ['"No. I never said so."', 'no'], ['Change the subject.', '-']]];
}

/** How they would put what you told them about something: "that your father was a bishop". */
function con_is(string $topic, string $claim): string
{
    foreach (con_book('lies')[$topic]['ways'] ?? [] as $w) {
        if (strtok($w[1], ' ') === $claim) {
            return $w[2];
        }
    }
    return 'something else';
}

/** What a lie sounds like: its tags. */
function con_sounds(string $topic, string $claim): array
{
    foreach (con_book('lies')[$topic]['ways'] ?? [] as $w) {
        if (strtok($w[1], ' ') === $claim) {
            return array_slice(explode(' ', $w[1]), 1);
        }
    }
    return [];
}

/** A tell for one of the five things: the first look could be either of two, the ones after that could not. */
function con_tell(array &$c, string $fact, bool $clear = false): string
{
    $d = &$c['data'];
    $is = $d['facts'][$fact];
    $seen = $d['seen'][$fact] ?? 0;
    $d['seen'][$fact] = $seen + 1;
    foreach (con_book('tells')[$fact]['subs'] as $s) {
        if (($seen === 0 && !$clear && $is !== 'you') ? $s['mark'] === '~' && in_array($is, explode(' ', $s['key']), true) : $s['mark'] === '=' && $s['key'] === $is) {
            return con_text(con_pick($s['text'], $d['used']), con_mark($c['mark'], $c['hat'] === 1));
        }
    }
    return '';
}

/** Answer them. $way is the number of the button. */
function con_say(int $userid, int $id, int $seq, int $way): ?string
{
    return con_do($userid, $id, $seq, function (array &$c, array $u) use ($way): ?string {
        $d = &$c['data'];
        $now = $d['now'];
        if ($c['state'] !== 'on' || $now === null || !isset($now['ways'][$way])) {
            return 'They are not listening for that.';
        }
        $why = con_reply($c, $u, $now, $now['ways'][$way]);
        if ($why !== null) {
            return $why;
        }
        if ($c['doubt'] >= MCC_CON_BLOWN) {
            con_burn($c, $u);
            return null;
        }
        $d['i']++;
        con_next($c);
        return null;
    });
}

/** What comes of an answer, in a meeting or in the middle of the afternoon itself. Sets data.after. */
function con_reply(array &$c, array $u, array $now, array $w): ?string
{
    $d = &$c['data'];
    $m = con_mark($c['mark'], $c['hat'] === 1);
    $who = con_who($c);
    $say = function (string $list, array $more = []) use ($m, $who, &$d): string {
        return con_text(con_pick(con_words($list), $d['used']), $m, $more + $who);
    };
    $after = ['said' => $w[0], 'text' => '', 'tone' => ''];
    switch ($now['k']) {
        case 'look':
            $over = ($d['seen'][$w[1]] ?? 0) >= 2;                         // there is no more to be had there, and they have noticed
            $after['text'] = con_tell($c, $w[1]);
            $c['trust'] += $over ? 0 : 1;
            $c['doubt'] += $over ? 5 : 1;
            break;
        case 'lie':
            [$topic, $claim] = [$now['topic'], $w[1]];
            $sounds = con_sounds($topic, $claim);
            $clash = null;
            foreach (MCC_CON_CLASHES as [$a, $b]) {
                foreach ([[$a, $b], [$b, $a]] as [$x, $y]) {
                    [$yt, $yc] = explode('/', $y);
                    if ($x === "{$topic}/{$claim}" && ($d['lies'][$yt] ?? '') === $yc) {
                        $clash = con_is($yt, $yc);
                    }
                }
            }
            $d['lies'][$topic] = $claim;
            $p = con_persona($c['persona']);
            $jars = array_intersect($sounds, $p['jars']) !== [] && array_intersect($sounds, $p['suits']) === [];
            $nice = in_array(MCC_CON_PLEASES[$d['facts']['v']], $sounds, true);
            if ($clash !== null) {
                $c['doubt'] += MCC_CON_CLASH;
                $after = ['text' => $say('clash', ['old' => $clash]), 'tone' => 'bad'] + $after;
            } elseif ($jars) {
                $c['doubt'] += 8;
                $after = ['text' => $say('jars'), 'tone' => 'bad'] + $after;
            } else {
                $c['trust'] += ($nice ? 6 : 1) + (array_intersect($sounds, $p['suits']) !== [] ? 2 : 0);
                $c['doubt'] += $nice ? 0 : 3;
                $after = ['text' => $say($nice ? 'nice' : 'plain'), 'tone' => $nice ? 'good' : ''] + $after;
            }
            break;
        case 'recall':
        case 'quote':
            $true = $d['lies'][$now['topic']] ?? '';
            $old = ['old' => con_is($now['topic'], $true)];
            if ($w[1] === '-') {
                $c['doubt'] += MCC_CON_DODGE[0] + MCC_CON_DODGE[1] * $d['dodges']++;
                $c['trust'] -= 1;
                $after['text'] = $say('dodge');
            } elseif ($now['k'] === 'recall' ? $w[1] === $true : ($w[1] === 'yes') === ($now['as'] === $true)) {
                $c['trust'] += 3;
                $c['doubt'] -= 2;
                $after = ['text' => $say($now['k'] === 'recall' ? 'right' : ($w[1] === 'yes' ? 'nod' : 'put')), 'tone' => 'good'] + $after;
            } else {
                $c['doubt'] += MCC_CON_SLIP[0] + MCC_CON_SLIP[1] * $d['slips']++;
                $c['trust'] -= 5;
                $after = ['text' => $say($now['k'] === 'recall' ? 'slip' : ($w[1] === 'yes' ? 'caught' : 'wrongly'), $old), 'tone' => 'bad'] + $after;
            }
            break;
        case 'event':
            $t = con_tags($w[1]);
            if (!con_pay($c, con_sum((float)($t['cost'] ?? 0), (int)$u['level']))) {
                return 'You have not got that on you.';
            }
            [$k, $v] = explode(':', $t['if'] ?? ':');
            $hit = $k !== '' && $d['facts'][$k] === $v;
            $c['trust'] += ($t['t'] ?? 0) + ($hit ? 3 : 0);
            $c['doubt'] += ($t['d'] ?? 0) - ($hit ? 3 : 0);
            $score = ($t['t'] ?? 0) - ($t['d'] ?? 0) + ($hit ? 6 : 0);
            $after = ['text' => $w[2], 'tone' => $score >= 4 ? 'good' : ($score < 0 ? 'bad' : '')] + $after;
            break;
    }
    $c['trust'] = max(0, min(100, $c['trust']));
    $c['doubt'] = max(0, $c['doubt']);
    $d['after'] = $after;
    return null;
}

/** Letters there is room for: half as many again for somebody who learned shorthand at the school. */
function con_cuff_room(int $userid): int
{
    return school_knows($userid, 'letters') ? intdiv(MCC_CON_CUFF * 3, 2) : MCC_CON_CUFF;
}

/** Write on the cuff. There is room for so much, and it is for nobody else's eyes. */
function con_cuff(int $userid, int $id, string $text): ?string
{
    global $db;
    $text = trim((string)preg_replace('/[^\x20-\x7E\xA0-\xFF\n]+/', '', str_replace("\r", '', $text)));
    if (strlen($text) > ($room = con_cuff_room($userid))) {
        return 'There is only room for ' . $room . ' letters on a cuff.';
    }
    $db->exec("UPDATE `v4_con` SET `cuff` = ? WHERE `id` = ? AND `userid` = ? AND `state` IN ('on', 'sting')", [$text, $id, $userid]);
    return null;
}

/** Tell them that you know who they are. It had better be so. */
function con_unhat(int $userid, int $id, int $seq, string $guess): ?string
{
    return con_do($userid, $id, $seq, function (array &$c, array $u) use ($guess): ?string {
        if ($c['state'] !== 'on' || $c['days'] < 2 || $c['data']['now'] === null) {
            return 'Not yet. You have only just met.';
        }
        if (con_mark($guess) === null) {
            return 'You cannot think of the name.';
        }
        if ($guess === $c['mark'] && !$c['hat']) {
            return 'They know that. It is on the card.';
        }
        $m = con_mark($c['mark'], $c['hat'] === 1);
        if ($guess === $c['mark']) {
            con_finish($c, $u, 'known', con_sum(MCC_CON_KNOWN, (int)$u['level']), con_text(con_pick(con_words('known'), $c['data']['used']), $m));
            return null;
        }
        $c['doubt'] += MCC_CON_WRONG;
        $c['trust'] -= 6;
        $c['data']['after'] = ['said' => 'You say that you know who they are.', 'text' => con_text(con_pick(con_words('wrong'), $c['data']['used']), $m), 'tone' => 'bad'];
        if ($c['doubt'] >= MCC_CON_BLOWN) {
            con_burn($c, $u);
        }
        return null;
    });
}

/** Leave one of them be. Nothing is owed. */
function con_drop(int $userid, int $id, int $seq): ?string
{
    return con_do($userid, $id, $seq, function (array &$c, array $u): ?string {
        if ($c['state'] !== 'on') {
            return 'It is too late for that.';
        }
        con_finish($c, $u, 'gone', 0, con_text(con_pick(con_words('gone'), $c['data']['used']), con_mark($c['mark'], $c['hat'] === 1)));
        return null;
    });
}

/** What the page calls somebody, so that it does not give away who is under a hat. */
function con_slug(array $m): string
{
    return substr(md5('con|' . $m['name']), 0, 10);
}

/** Those who have waited too long go home. Called when the page is looked at. */
function con_tidy(int $userid, array $open, ?int $now = null): bool
{
    $now ??= time();
    $any = false;
    foreach ($open as $c) {
        if ($c['state'] === 'on' && strtotime($c['last_day']) < $now - MCC_CON_STAY * 86400) {
            $any = con_drop($userid, $c['id'], $c['seq']) === null || $any;
        } elseif ($c['state'] === 'sting' && $c['data']['s']['at'] < $now - MCC_CON_LATE) {
            $any = con_play($userid, $c['id'], $c['seq'], 0) === null || $any;          // they got tired of standing there, or, with nothing left to say but goodbye, found their own cab
        }
    }
    return $any;
}
