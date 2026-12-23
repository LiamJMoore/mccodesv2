<?php
declare(strict_types=1);

/**
 * LMCodes: the city's secrets. Small things are hidden all over the game: a chalk mark on the map at certain hours, a window
 * lit in the wrong building, writing on an item, an odd small ad. Press one and look closer, and it goes in your notebook
 * (secrets.php). Some lead on to others, over days, to rooms and people.
 *
 * WHERE THINGS SHOW. A page that can hold something asks for it in one line:
 *     echo secret_here('item', $name);          what is written on this item          (iteminfo.php)
 *     echo secret_here('paper');                the odd small ads                     (newspaper.php)
 *     echo secret_here('streets', $district);   what there is to notice in a district (streets.php)
 *     echo secret_on_map($map);                 marks on the drawing of the city      (explore.php)
 *     echo secret_shelf($owner);  secret_worn($who);   what somebody shows at home, and wears (home.php, viewuser.php)
 * and the skyline of every other page through secret_scene(), a scene note as in engine/Wire.php.
 *
 * WHAT IT COSTS. What could be waiting for a player is worked out by one query and kept in their session for
 * MCC_SECRET_KEEP seconds. Every other page only looks through that short list: no query at all.
 *
 * WHAT IS SECRET. Answers are worked out from a key made when the game was installed and the player's number
 * (secret_int), and checked in secret_take(). A page never carries an answer, a list of what exists, or how much of it
 * there is; a mark's address is good for one player, while the thing is there to be seen.
 *
 * MONEY. Hardly any: about one find in seventy pays a few percent of an ordinary day, and each once ever.
 */
const MCC_SECRET_KEEP = 600;               // seconds that a page trusts the list in the session
const MCC_SECRET_DAY = 6;                  // loose finds in a day: after that the city keeps the rest for tomorrow
const MCC_SECRET_OUT = 3;                  // one loose find in so many is out on any one day, and which ones is different for each player
const MCC_SECRET_ON_MAP = 3;               // marks on the map at one time
const MCC_SECRET_GRACE = 1200;             // seconds that a thing can still be looked at after its hour, by somebody who saw it
const MCC_SECRET_REST = 72000;             // between starting one long hunt and seeing the first sign of another
const MCC_SECRET_TRIES = 4;                // wrong answers before a lock wants to be left alone...
const MCC_SECRET_SHUT = 14400;             // ...for so long
const MCC_SECRET_HINTS = [86400, 259200, 604800];     // how long a step has been open before each hint is there for the asking
const MCC_SECRET_WIDEN = [172800, 2];      // after so long, a step that keeps hours keeps longer ones: so many hours more at both ends each day
const MCC_SECRET_MOST = ['exp' => 5, 'crystals' => 3, 'money' => 10, 'energy' => 50, 'brave' => 50, 'heat' => 40];
const MCC_SECRET_WEEK = '/^w\d{4}-\d\d$/';                    // what the small case of a week is called
/** Pages on which the skyline says nothing about secrets. */
const MCC_SECRET_SILENT = ['secrets.php', 'wire.php', 'attack.php', 'chase.php', 'iteminfo.php', 'newspaper.php', 'explore.php', 'heist.php', 'under.php', 'inside.php'];

/** The time by the city's clocks. The setting is there for tests, and for an owner who wants to see what midnight looks like. */
function secret_now(): int
{
    global $set;
    return time() + (int)($set['engine_secrets_shift'] ?? 0);
}

/**
 * Everything there is to know about a player's secrets, in one query:
 * ['found' => [what => [city, at]], 'threads' => [hunt => row], 'book' => row, 'cities' => [id => level], 'keeps' => [id => [at, used]], 'pieces' => [n => qty], 'own' => hunts by the owner].
 */
function secret_state(int $userid): array
{
    global $db;
    $s = ['found' => [], 'threads' => [], 'book' => [], 'cities' => [], 'keeps' => [], 'pieces' => [], 'own' => []];
    foreach ($db->all("SELECT 'f' AS `k`, `what` AS `a`, `city` AS `b`, `at` AS `c`, '' AS `d` FROM `v4_secrets` WHERE `userid` = ?
        UNION ALL SELECT 't', `hunt`, `step`, `began`, CONCAT_WS('|', `ready`, `tries`, `shut`, `done`, `way`, `post`) FROM `v4_secret_threads` WHERE `userid` = ?
        UNION ALL SELECT 'b', `day`, `took`, `calls`, CONCAT_WS('|', `shown`, `told_at`, `told`, `rang_at`, `rang`, `worn`, `shelf`) FROM `v4_secret_book` WHERE `userid` = ?
        UNION ALL SELECT 'c', '', `cityid`, `cityminlevel`, '' FROM `cities`
        UNION ALL SELECT 'k', `keep`, `at`, `used`, '' FROM `v4_secret_keeps` WHERE `userid` = ?
        UNION ALL SELECT 'p', '', `piece`, `qty`, '' FROM `v4_secret_pieces` WHERE `userid` = ? AND `qty` > 0
        UNION ALL SELECT 'o', `id`, `open`, `at`, `text` FROM `v4_secret_hunts`", [$userid, $userid, $userid, $userid, $userid]) as $r) {
        [$a, $b, $c, $d] = [(string)$r['a'], (int)$r['b'], (int)$r['c'], explode('|', (string)$r['d'])];
        switch ($r['k']) {
            case 'f':
                $s['found'][$a] = [$b, $c];
                break;
            case 't':
                $s['threads'][$a] = ['step' => $b, 'began' => $c, 'ready' => (int)$d[0], 'tries' => (int)$d[1], 'shut' => (int)$d[2], 'done' => (int)$d[3], 'way' => $d[4], 'post' => (int)$d[5]];
                break;
            case 'b':
                $today = $a === date('Y-m-d', secret_now());
                $s['book'] = ['took' => $today ? $b : 0, 'calls' => $today ? $c : 0, 'shown' => $today ? (int)$d[0] : 0, 'told_at' => (int)$d[1], 'told' => (int)$d[2], 'rang_at' => (int)$d[3], 'rang' => (int)$d[4], 'worn' => $d[5], 'shelf' => $d[6]];
                break;
            case 'c':
                $s['cities'][$b] = $c;
                break;
            case 'k':
                $s['keeps'][$a] = [$b, $c];
                break;
            case 'p':
                $s['pieces'][$b] = $c;
                break;
            default:
                $s['own'][$a] = [$b, (string)$r['d']];
        }
    }
    ksort($s['cities']);
    $s['book'] = $s['book'] ?: ['took' => 0, 'calls' => 0, 'shown' => 0, 'told_at' => 0, 'told' => 0, 'rang_at' => 0, 'rang' => 0, 'worn' => '', 'shelf' => ''];
    return $s;
}

/** Every hunt a player could be on: the game's own, the owner's, this week's small case, and any older case they have begun. */
function secret_hunts(array $state): array
{
    $out = secret_files()['hunts'];
    foreach ($state['own'] as $id => [$open, $text]) {
        if ($open === 1 || isset($state['threads'][$id])) {
            $out += secret_parse($text)['hunts'];
        }
    }
    $weeks = array_filter(array_keys($state['threads']), fn (string $id): bool => (bool)preg_match(MCC_SECRET_WEEK, $id));
    foreach (array_unique([...$weeks, secret_week()]) as $id) {
        $out[$id] = secret_compose($id);
    }
    return $out;
}

/** Every keepsake: the game's, and those in the owner's hunts. */
function secret_keeps(array $state): array
{
    $out = secret_files()['keeps'];
    foreach ($state['own'] as [$open, $text]) {
        $out += secret_parse($text)['keeps'];
    }
    return $out;
}

/**
 * What this player could notice, wherever they went: [['k' => 'f:first' or 'h:lamp:0' or 'c', 't' => kind of place, 'w' => which, 'c' => city or 0, 'h' => hours, 's' => sign, 'f' => not before], ...].
 * Nothing here is an answer, but it is a list of what is hidden: it stays in the session, on the server.
 */
function secret_list(int $userid, array $state, int $level, int $now): array
{
    $day = date('Y-m-d', $now);
    $out = [];
    $add = function (string $key, array $e, float $wide, int $from, array $vars = []) use (&$out, $userid): void {
        $say = fn (string $v): string => preg_match('/^\{(\w+)\}$/', $v, $m) ? ($vars[$m[1]]['value'] ?? '') : $v;
        [$kind, $which] = explode(':', $e['at'], 2) + [1 => ''];
        $out[] = ['k' => $key, 't' => $kind, 'w' => $say($which), 'c' => (int)$say($e['c'] ?? '0'), 'h' => secret_hours($say($e['by'] ?? ''), $wide), 's' => $e['sign'] ?? 'chalk', 'f' => $from];
    };
    // the hunts first: something waited for is never hidden behind something new
    $rest = $state['threads'] ? max(array_column($state['threads'], 'began')) + MCC_SECRET_REST : 0;
    foreach (secret_hunts($state) as $id => $h) {
        $t = $state['threads'][$id] ?? null;
        $weekly = isset($h['week']);
        if ($t === null) {
            $ripe = $weekly || secret_int("{$userid}|{$id}|{$day}", MCC_SECRET_OUT) === 0 || isset($h['need']);
            if ($level < (int)($h['lv'] ?? 1) || (!$weekly && $now < $rest) || !$ripe || (($h['need'] ?? '') === 'map' && !isset($state['keeps']['survey'])) || (isset($h['after']) && ($state['threads'][$h['after']]['done'] ?? 0) === 0)) {
                continue;
            }
            $add("h:{$id}:0", $h['steps'][0], 0, 0, secret_vars($id, $h, $userid, $state['cities']));
        } elseif ($t['step'] < count($h['steps'])) {
            $late = $now - $t['ready'] - MCC_SECRET_WIDEN[0];
            $add("h:{$id}:{$t['step']}", $h['steps'][$t['step']], $late > 0 ? MCC_SECRET_WIDEN[1] * (1 + intdiv($late, 86400)) : 0, $t['ready'], secret_vars($id, $h, $userid, $state['cities']));
        }
    }
    if (count($state['found']) >= 3 && $state['book']['calls'] < MCC_SECRET_CALLS && !secret_wall_full()) {
        $out[] = ['k' => 'c', 't' => 'line', 'w' => '', 'c' => 0, 'h' => [], 's' => '', 'f' => 0];
    }
    if ($state['book']['took'] < MCC_SECRET_DAY) {
        foreach (secret_files()['finds'] as $id => $e) {
            if (!isset($state['found']["f:{$id}"]) && ($id === 'first' || secret_int("{$userid}|{$id}|{$day}", MCC_SECRET_OUT) === 0 || in_array($e['at'], ['cell', 'ward'], true))) {
                $add("f:{$id}", $e, 0, 0);
            }
        }
    }
    return $out;
}

/** The list from the session, made afresh when it is old, the day has turned or the owner has changed something. */
function secret_open(array $ir): array
{
    global $set;
    $now = secret_now();
    $kept = $_SESSION['mcc_secrets'] ?? null;
    $mark = ($set['engine_secrets_rev'] ?? '') . date('Ymd', $now) . $ir['userid'] . '.' . $ir['level'];
    if (!is_array($kept) || $kept['mark'] !== $mark || abs($now - $kept['at']) > MCC_SECRET_KEEP) {
        $state = secret_state((int)$ir['userid']);
        secret_post((int)$ir['userid'], $state, $now);
        $kept = secret_keep_list((int)$ir['userid'], $state, (int)$ir['level'], $now, $mark);
    }
    return $kept['list'];
}

function secret_keep_list(int $userid, array $state, int $level, int $now, ?string $mark = null): array
{
    global $set;
    $mark ??= ($set['engine_secrets_rev'] ?? '') . date('Ymd', $now) . $userid . '.' . $level;
    return $_SESSION['mcc_secrets'] = ['mark' => $mark, 'at' => $now, 'cities' => $state['cities'], 'list' => secret_list($userid, $state, $level, $now)];
}

/** Whether something on the list is there now, for somebody standing in a city. */
function secret_there(array $c, int $city, int $now, int $userid): bool
{
    if ($c['k'] === 'c') {                            // the telephone: about one quarter of an hour in five
        return secret_int("{$userid}|ring|" . intdiv($now, 900), 5) === 0;
    }
    return $now >= $c['f'] && ($c['c'] === 0 || $c['c'] === $city) && secret_in_hours($c['h'], $now);
}

/** What of the list is within reach: in a cell or on a ward, only what is there; at large, everything else. */
function secret_reach(array $list, array $me): array
{
    $in = (int)$me['jail'] > 0 ? 'cell' : ((int)$me['hospital'] > 0 ? 'ward' : '');
    return array_filter($list, fn (array $c): bool => $in === '' ? !in_array($c['t'], ['cell', 'ward'], true) : $c['t'] === $in);
}

/** The address of a thing, for one player on one day. */
function secret_mark(int $userid, string $key, int $now): string
{
    global $set;
    return substr(hash_hmac('sha256', "mark|{$userid}|{$key}|" . date('Ymd', $now), (string)($set['engine_secrets_key'] ?? '')), 0, 20);
}

/** The entry behind a key: [entry, variables, seed]. */
function secret_entry(int $userid, string $key, array $state): array
{
    if ($key === 'c') {
        return [['title' => 'A telephone', 'pass' => 'Somewhere close by [a telephone is ringing].', 'body' => '', 'pic' => 'radio', 'gives' => ''], [], ''];
    }
    [$kind, $id, $step] = explode(':', $key) + [2 => '0'];
    if ($kind === 'f') {
        $e = secret_files()['finds'][$id];
        if ($e['alt'] !== '' && secret_forged($userid) === $id) {
            $e['body'] = $e['alt'];
        }
        return [$e, [], secret_seed($userid, $id)];
    }
    $h = secret_hunts($state)[$id];
    return [$h['steps'][(int)$step] + ['hunt' => $h['title']], secret_vars($id, $h, $userid, $state['cities']), secret_seed($userid, $id)];
}

/** A passing line as HTML, with its [part] as the way in. */
function secret_pass(array $entry, array $vars, string $seed, int $city, string $href, string $style = ''): string
{
    $line = secret_text($entry['pass'], $vars, $city, $seed);
    return (string)preg_replace('/\[(.+?)\]/s', "<a class='sc-mark' href='{$href}'" . ($style !== '' ? " style='{$style}'" : '') . '>$1</a>', $line, 1);
}

/** Each thing of one kind that is there now, as [passing line, key], at most $most of them. No query unless there is something to say. */
function secret_seen(array $ir, string $type, callable $fits, int $most, string $style = ''): array
{
    $now = secret_now();
    $id = (int)$ir['userid'];
    $city = (int)$ir['location'];
    $out = [];
    $open = secret_reach(secret_open($ir), $ir);
    usort($open, fn (array $a, array $b): int => ($b['k'] === 'f:first') <=> ($a['k'] === 'f:first'));      // the first anybody finds is never crowded out
    foreach ($open as $c) {
        if (count($out) < $most && $c['t'] === $type && $fits($c['w']) && secret_there($c, $city, $now, $id)) {
            // the words of the owner's hunts are in the database: only a hunt of theirs has to go and get them
            $hunt = explode(':', $c['k'])[1] ?? '';
            $state = $c['k'][0] !== 'h' || isset(secret_files()['hunts'][$hunt]) || preg_match(MCC_SECRET_WEEK, $hunt)
                ? ['own' => [], 'threads' => [$hunt => []], 'cities' => $_SESSION['mcc_secrets']['cities']] : once('secret_state', fn (): array => secret_state($id));
            [$e, $vars, $seed] = secret_entry($id, $c['k'], $state);
            $out[] = ['html' => secret_pass($e, $vars, $seed, $city, 'secrets.php?look=' . secret_mark($id, $c['k'], $now), $style), 'key' => $c['k'], 'sign' => $c['s'], 'mark' => secret_mark($id, $c['k'], $now), 'entry' => $e];
        }
    }
    return $out;
}

function secret_ready(): bool
{
    global $set;
    return (string)($set['engine_secrets_key'] ?? '') !== '';
}

/** What there is to notice on a page that is not the map: a line or two of HTML, or nothing. See the top of this file. */
function secret_here(string $type, string $which = ''): string
{
    global $ir;
    if (!secret_ready() || !isset($ir['userid'])) {
        return '';
    }
    if ($type === 'item') {
        $id = (int)$ir['userid'];
        $sevenths = secret_int("item|{$which}", 7);
        $seen = secret_seen($ir, 'item', fn (string $w): bool => $w === 'any' ? $sevenths === secret_int("{$id}|seventh", 7) : str_replace('_', ' ', $w) === $which, 1);
        return $seen ? "<p class='sc-line'>{$seen[0]['html']}</p>" : '';
    }
    if ($type === 'paper') {
        return implode('', array_map(fn (array $s): string => "<p class='sc-line'>{$s['html']}</p>", secret_seen($ir, 'paper', fn (): bool => true, 2))) . secret_corrections();
    }
    $seen = secret_seen($ir, $type, fn (string $w): bool => $w === '' || $w === $which, 1);
    return $seen ? "<p class='sc-line'>{$seen[0]['html']}</p>" : '';
}

/** What the paper has had to print since: for everybody, once somebody has found out. */
function secret_corrections(): string
{
    global $set;
    $news = (string)($set['engine_secrets_news'] ?? '');
    return (str_contains($news, 'n') ? '<p><b>Correction.</b> There was a ninth of November. This paper regrets the omission.</p>' : '')
        . (str_contains($news, 'w') ? '<p><b>Telephones.</b> Position nine is open. Callers are asked to be patient, and kind.</p>' : '');
}

/** The skyline's line. In a cell or on a ward it is what is scratched there; elsewhere it is there one minute in three, so an event that is on is what players mostly read. */
function secret_scene(array $ir): string
{
    if (!secret_ready() || in_array(ui_here(), MCC_SECRET_SILENT, true) || ($GLOBALS['MCC_TRIP'] ?? null) !== null) {
        return '';
    }
    $style = 'display:inline-block;margin:-10px 0;padding:10px 0;color:inherit;text-decoration:underline dotted;text-underline-offset:3px';
    if ((int)$ir['jail'] > 0 || (int)$ir['hospital'] > 0) {
        return secret_seen($ir, (int)$ir['jail'] > 0 ? 'cell' : 'ward', fn (): bool => true, 1, $style)[0]['html'] ?? '';
    }
    if (intdiv(secret_now(), 60) % 3 !== 0) {
        return '';
    }
    $page = ui_here();
    return secret_seen($ir, 'page', fn (string $w): bool => $w === $page, 1, $style)[0]['html'] ?? secret_seen($ir, 'line', fn (): bool => true, 1, $style)[0]['html'] ?? '';
}

/** The map of the city with whatever is marked on it now. */
function secret_on_map(string $map): string
{
    global $ir;
    if (!secret_ready() || !str_ends_with($map, '</div>')) {
        return $map;
    }
    $id = (int)$ir['userid'];
    $city = (int)$ir['location'];
    $marks = '';
    $spots = secret_map_spots($city, $id . date('Ymd', secret_now()));
    foreach (secret_seen($ir, 'map', fn (): bool => true, MCC_SECRET_ON_MAP) as $n => $s) {
        [$x, $y] = $s['sign'] === 'statue' ? secret_statue_spot($city) : $spots[$n];
        $marks .= "<a class='sc-sign' href='secrets.php?look={$s['mark']}' title='" . e(MCC_SECRET_SIGNS[$s['sign']] ?? 'Something') . "' style='left:" . round($x / MCC_MAP_W * 100, 2) . '%;top:' . round($y / MCC_MAP_H * 100, 2) . "%'>" . secret_sign($s['sign'])
            . "<span class='sr'>" . e(MCC_SECRET_SIGNS[$s['sign']] ?? 'Something') . '</span></a>';
    }
    // the marks lie over the map, in a frame of the same size, and are not part of it: a list of the places on the map has none of them
    return $marks === '' ? $map : "<div class='sc-over'>{$marks}{$map}</div>"
        . '<style>.sc-over{position:relative;width:fit-content;min-width:min(100%,1180px);max-width:1180px;margin:0 auto}.sc-sign{position:absolute;z-index:2;display:grid;place-items:center;width:44px;height:44px;margin:-22px 0 0 -22px;border-radius:50%;opacity:.82}.sc-sign:hover,.sc-sign:focus-visible{opacity:1;background:#0009}.sc-sign .sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}</style>';
}

/** Free ground on the map: the strips beside the names of the districts, in an order of the player's own. */
function secret_map_spots(int $city, string $seed): array
{
    $out = [];
    foreach (city_layout($city)['at'] as $d => [$x, $y]) {
        $out[secret_int("{$seed}|{$d}", 1 << 20) . $d] = [$x + 176 + secret_int("{$seed}|{$d}|x", 70), $y + 13];
    }
    ksort($out);
    return array_values($out);
}

/** The statue stands on the avenue between the middle districts. */
function secret_statue_spot(int $city): array
{
    return [city_layout($city)['at']['downtown'][0] + MCC_MAP_CELL[0] / 2, 311];
}

// ---- finding things

/** What stands behind an address, if it is there to be seen: its key, or ''. */
function secret_behind(int $userid, string $mark, array $list, int $city, int $now): string
{
    foreach ($list as $c) {
        foreach ([$now, $now - MCC_SECRET_GRACE] as $when) {
            if (hash_equals(secret_mark($userid, $c['k'], $when), $mark) && (secret_there($c, $city, $now, $userid) || secret_there($c, $city, $now - MCC_SECRET_GRACE, $userid))) {
                return $c['k'];
            }
        }
    }
    return '';
}

/** Lock a player and their notebook for a change. Everything that changes a notebook starts here, so one thing happens at a time. */
function secret_lock(int $userid): array
{
    global $db;
    $me = $db->row('SELECT `userid`, `username`, `level`, `location`, `jail`, `hospital`, `energy`, `maxenergy`, `brave`, `maxbrave`, `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]);
    $day = date('Y-m-d', secret_now());
    $db->run('INSERT IGNORE INTO `v4_secret_book` (`userid`, `day`) VALUES (?, ?)', [$userid, $day]);
    $db->exec('UPDATE `v4_secret_book` SET `day` = ?, `took` = 0, `calls` = 0, `shown` = 0 WHERE `userid` = ? AND `day` <> ?', [$day, $userid, $day]);
    return $me;
}

/**
 * Look closer: the one door through which anything is found. $answer is what was typed or pressed, for a thing that asks.
 * Returns ['why' => nothing happened] or ['key', 'entry', 'vars', 'seed', 'wrong' => bool, 'shut' => until, 'gains', 'said' => [HTML lines], 'end' => bool].
 */
function secret_take(int $userid, string $mark, string $answer = ''): array
{
    global $db;
    $now = secret_now();
    $out = $db->transaction(function () use ($db, $userid, $mark, $answer, $now): array {
        $me = secret_lock($userid);
        $state = secret_state($userid);
        $key = secret_behind($userid, $mark, secret_reach(secret_list($userid, $state, (int)$me['level'], $now), $me), (int)$me['location'], $now);
        if ($key === '') {
            return ['why' => 'Whatever it was, it is not there now. Or it is in your notebook already.'];
        }
        [$e, $vars, $seed] = secret_entry($userid, $key, $state);
        $out = ['why' => '', 'key' => $key, 'entry' => $e, 'vars' => $vars, 'seed' => $seed, 'wrong' => false, 'shut' => 0, 'gains' => [], 'said' => [], 'end' => false, 'city' => (int)$me['location']];
        if ($key === 'c') {
            return array_merge($out, secret_hear($userid, $now));
        }
        [$kind, $id, $step] = explode(':', $key) + [2 => '0'];
        if ($kind === 'f') {
            if ($db->exec('INSERT IGNORE INTO `v4_secrets` (`userid`, `what`, `city`, `at`) VALUES (?, ?, ?, ?)', [$userid, $key, $me['location'], $now]) !== 1) {
                return ['why' => 'It is in your notebook already.'];
            }
            $db->exec('UPDATE `v4_secret_book` SET `took` = `took` + 1 WHERE `userid` = ?', [$userid]);
            [$out['gains'], $out['said']] = secret_give($userid, $me, $e['gives'] ?? '', $state);
            return $out;
        }
        $t = $state['threads'][$id] ?? null;
        if ($t !== null && $t['shut'] > $now) {
            return ['shut' => $t['shut'], 'wrong' => true] + $out;
        }
        if (isset($e['ask']) && !secret_right($e['ask'], $vars, $answer)) {
            $shut = $t['tries'] + 1 >= MCC_SECRET_TRIES ? $now + MCC_SECRET_SHUT : 0;
            $db->exec('UPDATE `v4_secret_threads` SET `tries` = ?, `shut` = ? WHERE `userid` = ? AND `hunt` = ?', [$shut ? 0 : $t['tries'] + 1, $shut, $userid, $id]);
            return ['wrong' => true, 'shut' => $shut] + $out;
        }
        $h = secret_hunts($state)[$id];
        $wait = (int)($h['steps'][(int)$step + 1]['wait'] ?? 0) * 3600;
        $db->run('INSERT INTO `v4_secret_threads` (`userid`, `hunt`, `step`, `began`, `ready`) VALUES (?, ?, 1, ?, ?) ON DUPLICATE KEY UPDATE `step` = ?, `ready` = VALUES(`ready`), `tries` = 0, `shut` = 0',
            [$userid, $id, $now, $now + $wait, (int)$step + 1]);
        $db->run('INSERT IGNORE INTO `v4_secrets` (`userid`, `what`, `city`, `at`) VALUES (?, ?, ?, ?)', [$userid, $key, $me['location'], $now]);
        if ((int)$step + 1 === count($h['steps']) && !$h['ways']) {
            $out['end'] = true;
            [$out['gains'], $out['said']] = secret_finish($userid, $me, $id, $h, '', $state, $now);
            $out['finish'] = $h['ends'][''];
        }
        return $out;
    });
    if ($out['why'] === '' && !$out['wrong'] && $out['key'] !== 'c') {
        progress_add($userid, 'secrets');
    }
    secret_forget();
    return $out;
}

/** The choice at the end of a hunt. */
function secret_choose(int $userid, string $id, string $way): array
{
    global $db;
    $now = secret_now();
    $out = $db->transaction(function () use ($userid, $id, $way, $now): array {
        $me = secret_lock($userid);
        $state = secret_state($userid);
        $t = $state['threads'][$id] ?? null;
        $h = $t === null ? null : secret_hunts($state)[$id] ?? null;
        if ($h === null || $t['done'] > 0 || $t['step'] < count($h['steps']) || !isset($h['ways'][$way])) {
            return ['why' => 'That is decided, or it is not yours to decide.'];
        }
        [$gains, $said] = secret_finish($userid, $me, $id, $h, $way, $state, $now);
        return ['why' => '', 'gains' => $gains, 'said' => $said, 'finish' => $h['ends'][$way], 'vars' => secret_vars($id, $h, $userid, $state['cities']), 'seed' => secret_seed($userid, $id), 'city' => (int)$me['location']];
    });
    secret_forget();
    return $out;
}

/** Close a hunt, inside the lock: what it leaves the player with. The city hears about it once, from whoever is first. */
function secret_finish(int $userid, array $me, string $id, array $h, string $way, array $state, int $now): array
{
    global $db;
    $end = $h['ends'][$way];
    $db->exec('UPDATE `v4_secret_threads` SET `done` = ?, `way` = ?, `post` = ? WHERE `userid` = ? AND `hunt` = ? AND `done` = 0', [$now, $way, $end['later'] > 0 ? $now + $end['later'] * 3600 : 0, $userid, $id]);
    if (!isset($h['week']) && (int)$db->value('SELECT COUNT(*) FROM `v4_secret_threads` WHERE `hunt` = ? AND `done` > 0', [$id]) === 1) {
        wire_post('event', $userid, 'has been up all night, and is smiling about it');
    }
    return secret_give($userid, $me, $end['gives'] ?? '', $state);
}

/** Whether an answer is the one. Digits are digits; words and notes may be typed any way that means the same. */
function secret_right(string $ask, array $vars, string $answer): bool
{
    [$kind, $var] = explode(':', $ask);
    $want = $vars[trim($var, '{}')]['value'];
    $got = match ($kind) {
        'code' => (string)preg_replace('/\D/', '', $answer),
        'pick' => trim($answer),
        default => (string)preg_replace('/[^A-Z]/', '', strtoupper($answer)),
    };
    return $got !== '' && hash_equals($want, $got);
}

/** Hand over what something gives, inside the lock: [gains for play_outcome, lines of HTML]. */
function secret_give(int $userid, array $me, string $gives, array $state): array
{
    global $db;
    $gains = $said = [];
    $level = (int)$me['level'];
    foreach (secret_gifts($gives) as [$what, $n]) {
        $by = min(abs((int)$n), MCC_SECRET_MOST[$what] ?? 0);
        switch ($what) {
            case 'map':
                $said[] = secret_piece_give($userid, $state);
                break;
            case 'exp':
                $gains['exp'] = (int)pace_apply((int)max(1, ($level + 1) ** 3 * 2.2 * $by / 100), $userid);
                $db->exec('UPDATE `users` SET `exp` = `exp` + ? WHERE `userid` = ?', [$gains['exp'], $userid]);
                break;
            case 'crystals':
                $gains['crystals'] = $by;
                wallet_give($userid, 'crystals', $by);
                break;
            case 'money':
                $gains['money'] = (int)round(phone_day($level) * $by / 100);
                wallet_give($userid, 'money', $gains['money']);
                break;
            case 'energy':
            case 'brave':
                $gain = min((int)ceil($me["max{$what}"] * $by / 100), max(0, (int)$me["max{$what}"] - (int)$me[$what]));
                $gains[$what] = $gain;
                $db->exec("UPDATE `users` SET `{$what}` = LEAST(`max{$what}`, `{$what}` + ?) WHERE `userid` = ? AND `{$what}` < `max{$what}`", [$gain, $userid]);
                break;
            case 'heat':
                heat_change($userid, fn (array $row): array => ['points' => $row['points'] - $by]);
                break;
            default:
                $k = secret_keeps($state)[$n] ?? null;
                if ($k !== null && $db->exec('INSERT IGNORE INTO `v4_secret_keeps` (`userid`, `keep`, `at`) VALUES (?, ?, ?)', [$userid, $n, secret_now()]) === 1) {
                    $said[] = ['shelf' => 'You keep', 'wear' => 'You can wear', 'power' => 'You have, to use once,', 'room' => 'You can go back to'][$k['kind']] . ' <b>' . e(lcfirst($k['name'])) . '</b>.';
                    foreach ($GLOBALS['mcc_secret_keeps'] as $fn) {
                        $fn($userid, $n, $k);
                    }
                }
        }
    }
    return [$gains, $said];
}

/** Letters that are due from hunts that ended days ago. Each is sent once, whoever asks. */
function secret_post(int $userid, array $state, int $now): void
{
    global $db;
    foreach ($state['threads'] as $id => $t) {
        if ($t['post'] > 0 && $t['post'] <= $now && $db->exec('UPDATE `v4_secret_threads` SET `post` = 0 WHERE `userid` = ? AND `hunt` = ? AND `post` > 0', [$userid, $id]) === 1) {
            event_add($userid, "Something came for you by hand. <a href='secrets.php?at=hunts&amp;hunt={$id}#h-{$id}'>It is tucked in your notebook</a>.");
        }
    }
}

/** The list in the session is out of date: the next page makes it again. */
function secret_forget(): void
{
    unset($_SESSION['mcc_secrets']);
}

// ---- keepsakes

/** Use something that works once. Null, or why not. */
function secret_use(int $userid, string $id): ?string
{
    global $db;
    $why = 'You do not have that, or it is used up.';
    $db->attempt(function () use ($db, $userid, $id, &$why): bool {
        $me = secret_lock($userid);
        $does = secret_keeps(secret_state($userid))[$id]['does'] ?? '';
        if ($does === '' || $db->exec('UPDATE `v4_secret_keeps` SET `used` = ? WHERE `userid` = ? AND `keep` = ? AND `used` = 0', [secret_now(), $userid, $id]) !== 1) {
            return false;
        }
        [$ok, $why] = match ($does) {
            'walkout' => [$db->exec("UPDATE `users` SET `jail` = 0, `jail_reason` = '' WHERE `userid` = ? AND `jail` > 0", [$userid]) === 1, 'You are not in a cell. Keep it until you are.'],
            'doctor' => [$db->exec("UPDATE `users` SET `hospital` = 0, `hospreason` = '', `hp` = GREATEST(`hp`, `maxhp` DIV 2) WHERE `userid` = ? AND `hospital` > 0", [$userid]) === 1, 'You are on your feet. Keep it until you are not.'],
            'hush' => [heat_change($userid, fn (array $row): array|string => $row['points'] < 1 ? 'Nobody is looking for you.' : ['points' => 0]) === null, 'Nobody is looking for you. Keep it until they are.'],
            'wind' => [$db->exec('UPDATE `users` SET `energy` = `maxenergy` WHERE `userid` = ? AND `energy` < `maxenergy`', [$userid]) === 1, 'You are not tired. Keep it until you are.'],
            'nerve' => [$db->exec('UPDATE `users` SET `brave` = `maxbrave` WHERE `userid` = ? AND `brave` < `maxbrave`', [$userid]) === 1, 'You have all the nerve you can hold. Keep it.'],
            'day' => [$db->exec('UPDATE `v4_secret_threads` SET `ready` = ? WHERE `userid` = ? AND `done` = 0 AND `ready` > ?', [secret_now(), $userid, secret_now()]) > 0, 'You are not waiting for anybody. Keep it until you are.'],
        };
        $why = $ok ? null : $why;
        return $ok;
    });
    if ($why === null) {
        secret_forget();
    }
    return $why;
}

/** Put something on or take it off; stand something on the shelf at home or take it down. */
function secret_wear(int $userid, string $id): ?string
{
    global $db;
    $why = null;
    $db->transaction(function () use ($db, $userid, $id, &$why): void {
        secret_lock($userid);
        $s = secret_state($userid);
        $k = secret_keeps($s)[$id] ?? null;
        if ($k === null || !isset($s['keeps'][$id]) || !in_array($k['kind'], ['wear', 'shelf'], true)) {
            $why = 'You do not have that.';
        } elseif ($k['kind'] === 'wear') {
            $db->exec('UPDATE `v4_secret_book` SET `worn` = ? WHERE `userid` = ?', [$s['book']['worn'] === $id ? '' : $id, $userid]);
        } else {
            $on = array_filter(explode(',', $s['book']['shelf']));
            $on = in_array($id, $on, true) ? array_diff($on, [$id]) : [...$on, $id];
            if (count($on) > 3) {
                $why = 'The shelf holds three. Take something down first.';
            } else {
                $db->exec('UPDATE `v4_secret_book` SET `shelf` = ? WHERE `userid` = ?', [implode(',', $on), $userid]);
            }
        }
    });
    return $why;
}

/** What a player has chosen to show, in one query: [`worn` keep or null, [shelf keeps]]. */
function secret_shown(int $userid): array
{
    global $db;
    $r = $db->row('SELECT `worn`, `shelf` FROM `v4_secret_book` WHERE `userid` = ?', [$userid]);
    $all = $r === null || $r['worn'] . $r['shelf'] === '' ? [] : secret_files()['keeps'];
    foreach (array_filter(explode(',', ($r['worn'] ?? '') . ',' . ($r['shelf'] ?? ''))) as $id) {
        if (!isset($all[$id])) {                      // from a hunt the owner wrote
            $all += secret_keeps(['own' => array_map(fn (array $o): array => [1, (string)$o['text']], $db->all('SELECT `text` FROM `v4_secret_hunts`'))]);
            break;
        }
    }
    return [$all[$r['worn'] ?? ''] ?? null, array_values(array_filter(array_map(fn (string $id): ?array => $all[$id] ?? null, array_filter(explode(',', $r['shelf'] ?? '')))))];
}

/** "Wears a red scarf...", for a profile. */
function secret_worn(int $userid): string
{
    $k = secret_shown($userid)[0];
    return $k === null ? '' : "<p class='quiet' style='display:flex;align-items:center;gap:8px'>" . secret_draw($k['pic'], 28) . '<span>Wears ' . e($k['line']) . '.</span></p>';
}

/** The shelf in a player's place: up to three things, for whoever comes round. */
function secret_shelf(int $userid): string
{
    $on = secret_shown($userid)[1];
    if (!$on) {
        return '';
    }
    return "<section><h4>On the shelf</h4><ul style='list-style:none;display:flex;flex-wrap:wrap;gap:0 34px;margin:0;padding:0'>"
        . implode('', array_map(fn (array $k): string => "<li style='flex:1 1 200px;max-width:300px'><div style='width:88px;padding:8px 8px 0;margin:0 0 8px;background:#DDD3B9;border-bottom:6px solid #5A4030'>" . secret_draw($k['pic'], 72) . '</div><b>' . e($k['name']) . "</b><br /><small class='quiet'>" . e($k['line']) . '</small></li>', $on)) . '</ul></section>';
}

/** The way to the notebook, for somebody who has one. No query. */
function secret_door(): string
{
    global $ir;
    if (!secret_ready() || !isset($ir['userid'])) {
        return '';
    }
    secret_open($ir);
    return in_array('f:first', array_column($_SESSION['mcc_secrets']['list'], 'k'), true) ? '' : "<p class='quiet'>You keep a <a href='secrets.php'>notebook</a> of things that did not look right.</p>";
}

/** Called with (player, keepsake, what it is) when somebody is given one, so that a wardrobe or a house can take it from there. */
$GLOBALS['mcc_secret_keeps'] ??= [];
// before what is on in the city, which says its piece the rest of the time; after hall_tick and the rest, which must always run
$GLOBALS['mcc_scene_notes'] ??= [];
$mcc_i = array_search('happening_scene', $GLOBALS['mcc_scene_notes'], true);
array_splice($GLOBALS['mcc_scene_notes'], $mcc_i === false ? count($GLOBALS['mcc_scene_notes']) : (int)$mcc_i, 0, ['secret_scene']);
unset($mcc_i);
