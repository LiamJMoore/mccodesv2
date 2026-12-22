<?php
declare(strict_types=1);

/**
 * LMCodes: how the city's secrets are written, and how one is read. The words are in engine/secrets/, and an owner can add
 * hunts of their own on staff_secrets.php in the same form:
 *
 *     # id | Title | at=map c=1 by=night sign=window pic=window gives=map       a loose find: found once, on its own
 *     ~ [One window is lit]                                                     what is seen in passing; the part in brackets is pressed
 *     Third floor, over the bank, which has two floors. ...                     what it turns out to be
 *
 *     @ id | Title | lv=2                                                       a hunt: steps in order, over days
 *     var where: district                                                       something that is different for every player
 *     * First step | at=line pic=radio                                          a step is written like a find
 *     ~ A telephone [will not stop ringing].
 *     "Meet me in {where}," it says.
 *     * Second step | at=streets:{where} by=night wait=20 ask=code:{code}       wait: hours before it can be seen
 *     ? a hint after a day of being stuck, the next after three, the next after a week
 *     > a | A choice, after the last step                                       (not needed)
 *     = The end | way=a gives=keep:id,power:id,map                              one end, or one for each choice
 *     & 72 | a letter that comes so many hours later
 *     + id | Name | shelf pic=key | a line about it                             a keepsake (see engine/secrets/keeps.php)
 *
 * at=   map; line (the skyline of any page); page:bank.php (the skyline of that page); paper (the classifieds); item:Brass_Lighter
 *       (that item's page; item:any is one item in seven, different for each player); streets or streets:docks; cell; ward.
 * c=    a city's number, or {town}. by= dawn, day, dusk, night, or {when}.
 * ask=  code:{x}  word:{x}  tune:{x}  pick:{x}: what has to be answered, checked here and never sent to the page.
 * var   district; city (one this player's level reaches); person; word; digits 3; tune 5; hours 21-1,22-2; pick a,b,c;
 *       ledger (eight names, one of whom does not add up).
 * {x}   says it plainly. {x|words} spells digits out, {x|caps} shouts; |tally |roman |back |shift |morse |acrostic |stave hide it; {where|way}
 *       is the direction of a district from the middle of the map; {page|door} describes a page's building; {x|table} is the ledger.
 * gives= map, exp:2 (percent of a level), crystals:2, money:3 (percent of an ordinary day), energy:20, brave:20 (percent of the
 *       bar), heat:-30, and any keepsake as kind:id.
 *
 * secret_check() reads a hunt and says what is wrong with it: above all, whether everything a player is asked for, and
 * every place, city and hour that is theirs alone, was told to them in an earlier step. Nothing that fails it goes out.
 */
const MCC_SECRET_FILES = ['anywhere', 'cities'];
const MCC_SECRET_PHASES = ['dawn' => [5, 3], 'day' => [8, 9], 'dusk' => [17, 4], 'night' => [21, 8]];     // from, and for how many hours (as art_phase)
const MCC_SECRET_SIGNS = ['chalk' => 'Chalk on a wall', 'window' => 'A lit window', 'boat' => 'Something on the water', 'kite' => 'Something in the air', 'lamp' => 'A light', 'cat' => 'A cat', 'smoke' => 'Something on a roof',
    'flag' => 'A flag', 'bird' => 'A bird', 'bell' => 'A bell', 'ladder' => 'Something against a wall', 'statue' => 'A statue'];
const MCC_SECRET_KINDS = ['shelf', 'wear', 'power', 'room'];
const MCC_SECRET_DOES = ['walkout', 'doctor', 'hush', 'wind', 'nerve', 'day'];
const MCC_SECRET_NOTES = ['C', 'D', 'E', 'G', 'A'];
const MCC_SECRET_DOORS = ['museum.php' => 'a dome, and a lion asleep under it', 'bank.php' => 'six columns and a very thick door', 'monorail.php' => 'a platform, a clock, and somebody late', 'gym.php' => 'two gloves on a nail'];
const MCC_SECRET_MORSE = ['A' => '.-', 'B' => '-...', 'C' => '-.-.', 'D' => '-..', 'E' => '.', 'F' => '..-.', 'G' => '--.', 'H' => '....', 'I' => '..', 'J' => '.---', 'K' => '-.-', 'L' => '.-..', 'M' => '--', 'N' => '-.', 'O' => '---', 'P' => '.--.',
    'Q' => '--.-', 'R' => '.-.', 'S' => '...', 'T' => '-', 'U' => '..-', 'V' => '...-', 'W' => '.--', 'X' => '-..-', 'Y' => '-.--', 'Z' => '--..'];

/** Tags as they are written: 'at=map by=dusk,night night' => ['at' => 'map', 'by' => 'dusk,night', 'night' => '1']. */
function secret_tags(string $s): array
{
    $out = [];
    foreach (preg_split('/\s+/', trim($s), -1, PREG_SPLIT_NO_EMPTY) as $t) {
        [$k, $v] = explode('=', $t, 2) + [1 => '1'];
        $out[$k] = $v;
    }
    return $out;
}

/**
 * Read a text into ['finds' => [id => entry], 'hunts' => [id => hunt], 'keeps' => [id => keep], 'bad' => [what could not be read]].
 * An entry is its tags and 'title', 'pass', 'body', 'alt'; a hunt is its tags and 'title', 'vars', 'steps' (entries with 'hints'), 'ways', 'ends'.
 */
function secret_parse(string $text): array
{
    $out = ['finds' => [], 'hunts' => [], 'keeps' => [], 'bad' => []];
    $hunt = '';
    $at = null;                                       // the entry that plain lines belong to
    $free = [];
    foreach (preg_split('/\R/', $text) as $n => $line) {
        $line = rtrim($line);
        if ($line === '') {
            continue;
        }
        $rest = trim(substr($line, 1));
        $bits = array_map('trim', explode('|', $rest));
        $entry = fn (string $title, string $tags): array => secret_tags($tags) + ['title' => $title, 'pass' => '', 'body' => '', 'alt' => '', 'hints' => []];
        if (preg_match('/^var (\w+): (\w+)(?: (.+))?$/', $line, $m) && $hunt !== '') {
            $out['hunts'][$hunt]['vars'][$m[1]] = [$m[2], $m[3] ?? ''];
        } elseif ($line[0] === '#' && count($bits) >= 3) {
            unset($at);
            $hunt = '';
            $out['finds'][$bits[0]] = $entry($bits[1], $bits[2]);
            $at = &$out['finds'][$bits[0]];
        } elseif ($line[0] === '@' && count($bits) >= 2) {
            unset($at);
            $hunt = $bits[0];
            if (isset($out['hunts'][$hunt])) {
                $out['bad'][] = "There are two hunts called {$hunt}.";
            }
            $out['hunts'][$hunt] = secret_tags($bits[2] ?? '') + ['title' => $bits[1], 'vars' => [], 'steps' => [], 'ways' => [], 'ends' => []];
            $at = &$free;
        } elseif ($line[0] === '+' && count($bits) >= 4) {
            $t = secret_tags(strstr($bits[2], ' ') ?: '');
            $out['keeps'][$bits[0]] = ['name' => $bits[1], 'kind' => strtok($bits[2], ' '), 'pic' => $t['pic'] ?? 'tin', 'does' => $t['does'] ?? '', 'line' => $bits[3]];
        } elseif ($line[0] === '*' && $hunt !== '' && count($bits) >= 2) {
            unset($at);
            $out['hunts'][$hunt]['steps'][] = $entry($bits[0], $bits[1]);
            $at = &$out['hunts'][$hunt]['steps'][count($out['hunts'][$hunt]['steps']) - 1];
        } elseif ($line[0] === '=' && $hunt !== '') {
            unset($at);
            $end = $entry($bits[0], $bits[1] ?? '') + ['later' => 0, 'letter' => ''];
            $out['hunts'][$hunt]['ends'][$end['way'] ?? ''] = $end;
            $at = &$out['hunts'][$hunt]['ends'][$end['way'] ?? ''];
        } elseif ($line[0] === '>' && $hunt !== '' && count($bits) >= 2) {
            $out['hunts'][$hunt]['ways'][$bits[0]] = $bits[1];
        } elseif ($line[0] === '&' && isset($at['later']) && count($bits) >= 2) {
            $at['later'] = (int)$bits[0];
            $at['letter'] = $bits[1];
        } elseif (is_array($at) && isset($at['body'])) {
            if ($line[0] === '~') {
                $at['pass'] = $rest;
            } elseif ($line[0] === '?') {
                $at['hints'][] = $rest;
            } elseif (str_starts_with($line, 'alt: ')) {
                $at['alt'] = substr($line, 5);
            } else {
                $at['body'] = ltrim($at['body'] . "\n" . $line);
            }
        } else {
            $out['bad'][] = 'Line ' . ($n + 1) . ' belongs to nothing: ' . substr($line, 0, 60);
        }
    }
    unset($at);
    return $out;
}

/** Everything in the files, read once for a page that wants it. */
function secret_files(): array
{
    return once('secret_files', function (): array {
        $dir = dirname(__DIR__) . '/secrets/';
        $night = require $dir . 'night.php';
        return secret_parse(implode("\n", array_map(fn (string $f): string => (string)require "{$dir}{$f}.php", MCC_SECRET_FILES)) . "\n" . $night['finds'] . "\n" . (require $dir . 'hunts.php') . "\n" . (require $dir . 'keeps.php'));
    });
}

function secret_parts(): array
{
    return once('secret_parts', fn (): array => require dirname(__DIR__) . '/secrets/weekly.php');
}

/** Hours that a find can be seen in, [[from, how many], ...], from by=. Empty means always. $wide adds so many hours at both ends. */
function secret_hours(string $by, float $wide = 0): array
{
    $out = [];
    foreach (array_filter(explode(',', $by)) as $b) {
        if (isset(MCC_SECRET_PHASES[$b])) {
            [$from, $len] = MCC_SECRET_PHASES[$b];
        } else {
            [$from, $to] = array_map('intval', explode('-', $b) + [1 => '0']);
            $len = ($to - $from + 24) % 24 ?: 24;
        }
        if ($len + 2 * $wide >= 24) {
            return [];
        }
        $out[] = [$from - $wide, $len + 2 * $wide];
    }
    return $out;
}

function secret_in_hours(array $hours, int $now): bool
{
    $h = (int)date('G', $now) + (int)date('i', $now) / 60;
    foreach ($hours as [$from, $len]) {
        if (fmod($h - $from + 48, 24) < $len) {
            return true;
        }
    }
    return $hours === [];
}

// ---- what is different for each player

/** The secret number behind everything: 0 to $n - 1, always the same for the same words in this game, and not to be guessed from outside it. */
function secret_int(string $what, int $n): int
{
    global $set;
    return (int)(hexdec(substr(hash_hmac('sha256', $what, (string)($set['engine_secrets_key'] ?? '')), 0, 12)) % max(1, $n));
}

/** The variables of a hunt as they are for one player: [name => ['kind', 'value']]. $cities: [id => level needed]. */
function secret_vars(string $id, array $hunt, int $userid, array $cities): array
{
    $out = [];
    foreach ($hunt['vars'] as $name => [$kind, $arg]) {
        $r = fn (string $more, int $n): int => secret_int("{$userid}|{$id}|{$name}|{$more}", $n);
        $list = array_map('trim', explode(',', $arg));
        $one = fn (array $from) => $from[$r('', count($from))];
        $lv = (int)($hunt['lv'] ?? 1);
        $value = match ($kind) {
            'district' => $one(array_keys(MCC_STREETS_DISTRICTS)),
            'pick', 'hours' => $one($list),
            'person', 'ledger' => $one(secret_parts()['people']),
            'word' => $one(secret_parts()['words']),
            'city' => $one(array_keys(array_filter($cities, fn (int $need): bool => $need <= $lv)) ?: [1]),
            'digits' => implode('', array_map(fn (int $i): int => 1 + $r("d{$i}", 9), range(1, max(1, (int)$arg)))),
            'tune' => implode('', array_map(fn (int $i): string => MCC_SECRET_NOTES[$r("t{$i}", count(MCC_SECRET_NOTES))], range(1, max(1, (int)$arg)))),
            default => '',
        };
        $out[$name] = ['kind' => $kind, 'value' => (string)$value];
    }
    return $out;
}

/** The names a pick can be made from, in this player's order. The right one is among them, and nothing marks it. */
function secret_options(string $seed, array $var): array
{
    $names = $var['kind'] === 'ledger' ? array_column(secret_ledger($seed, $var['value']), 0) : ($var['kind'] === 'district' ? array_keys(MCC_STREETS_DISTRICTS) : secret_parts()['people']);
    $out = [];
    foreach ($names as $n) {
        $out[$n] = $var['kind'] === 'district' ? MCC_STREETS_DISTRICTS[$n][0] : $n;
    }
    asort($out);
    return $out;
}

/** The page of the ledger: eight rows of [name, four sums, total], one of which (the guilty one's) is short. */
function secret_ledger(string $seed, string $guilty): array
{
    $names = array_values(array_diff(secret_parts()['people'], [$guilty]));
    usort($names, fn (string $a, string $b): int => secret_int("{$seed}|{$a}", 1 << 30) <=> secret_int("{$seed}|{$b}", 1 << 30));
    $names = array_slice($names, 0, 7);
    array_splice($names, secret_int("{$seed}|at", 8), 0, [$guilty]);
    $out = [];
    foreach ($names as $i => $name) {
        $sums = array_map(fn (int $k): int => 20 + secret_int("{$seed}|{$i}|{$k}", 480), range(0, 3));
        $out[] = [$name, $sums, array_sum($sums) + ($name === $guilty ? 10 * (1 + secret_int("{$seed}|short", 6)) : 0)];      // always out in the tens: it can be found by eye and proved by adding
    }
    return $out;
}

/** 'between nine at night and one in the morning' from '21-1'. */
function secret_hours_say(string $hours): string
{
    $say = function (int $h): string {
        $n = ['midnight', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'noon'];
        return $h === 0 || $h === 12 ? $n[$h] : $n[$h % 12] . ($h < 12 ? ' in the morning' : ($h < 18 ? ' in the afternoon' : ($h < 21 ? ' in the evening' : ' at night')));
    };
    [$a, $b] = array_map('intval', explode('-', $hours));
    return 'between ' . $say($a) . ' and ' . $say($b % 24);
}

/** Which way a district lies from the statue in the middle of a city's map. */
function secret_way(string $district, int $city): array
{
    [$x, $y] = city_layout($city)['at'][$district];
    $mid = array_map(fn (array $c): int => $c[0], city_layout($city)['at']);
    sort($mid);
    $col = $x === $mid[0] ? -1 : ($x === $mid[5] ? 1 : 0);
    $up = $y < MCC_MAP_H / 2 - 40;
    return [$col, $up ? -1 : 1, ($up ? 'up the map' : 'down the map') . ($col === 0 ? ', and neither left nor right' : ($col < 0 ? ' and to the left' : ' and to the right'))];
}

/** Words with their {variables} said, as safe HTML. $city is where the player was standing, for directions; $seed is secret_seed(). */
function secret_text(string $text, array $vars, int $city, string $seed): string
{
    $out = '';
    foreach (preg_split('/(\{\w+(?:\|\w+)?\})/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $bit) {
        if ($i % 2 === 0) {
            $out .= nl2br(e($bit), false);
            continue;
        }
        [$name, $how] = explode('|', trim($bit, '{}')) + [1 => ''];
        $say = isset($vars[$name]) ? secret_show($vars[$name], $how, $city, $seed) : '';
        $out .= preg_match('/(^|[.!?]\s)$/', $out) ? ucfirst($say) : $say;
    }
    return $out;
}

/** What the parts of a hunt that are not variables (the sums in a ledger, the order of a list) are worked out from. */
function secret_seed(int $userid, string $hunt): string
{
    return "{$userid}|{$hunt}";
}

/** A word hidden in the first letters of a list of lines: small ads, or for a case of the week a shopping list. */
function secret_acrostic(string $word, string $seed): string
{
    $list = preg_match('/\|w\d/', $seed);
    $seen = $out = [];
    foreach (str_split($word) as $c) {
        $seen[$c] = ($seen[$c] ?? -1) + 1;
        $out[] = e((secret_parts()['lines'][$c] ?? [$c, $c])[($list + $seen[$c]) % 2]) . '.';
    }
    return "<span class='sc-list'>" . implode('<br>', $out) . '</span>';
}

/** One variable, said in one way, as HTML. */
function secret_show(array $v, string $how, int $city, string $seed): string
{
    $x = $v['value'];
    $names = ['1' => 'one', '2' => 'two', '3' => 'three', '4' => 'four', '5' => 'five', '6' => 'six', '7' => 'seven', '8' => 'eight', '9' => 'nine'];
    $roman = ['1' => 'I', '2' => 'II', '3' => 'III', '4' => 'IV', '5' => 'V', '6' => 'VI', '7' => 'VII', '8' => 'VIII', '9' => 'IX'];
    $chars = str_split($x);
    return match ($how) {
        'caps' => strtoupper(html_entity_decode(secret_show($v, '', $city, $seed), ENT_QUOTES)),
        'words' => implode(', ', array_map(fn (string $c): string => $names[$c] ?? $c, $chars)),
        'roman' => "<span class='sc-roman'>" . implode(' &middot; ', array_map(fn (string $c): string => $roman[$c] ?? $c, $chars)) . '</span>',
        'tally' => "<span class='sc-tallies'>" . implode('', array_map(fn (string $c): string => secret_strokes((int)$c), $chars)) . '</span>',
        'back' => "<span class='sc-back'>" . e(strrev($x)) . '</span>',
        'shift' => "<span class='sc-back'>" . e(implode('', array_map(fn (string $c): string => $c === 'Z' ? 'A' : chr(ord($c) + 1), $chars))) . '</span>',
        'morse' => "<span class='sc-morse'>" . implode("<i> / </i>", array_map(fn (string $c): string => "<span role='img' aria-label='" . trim(strtr(MCC_SECRET_MORSE[$c], ['.' => 'short ', '-' => 'long '])) . "'>" . strtr(MCC_SECRET_MORSE[$c], ['.' => '<b class="s"></b>', '-' => '<b class="l"></b>']) . '</span>', $chars)) . '</span>',
        'acrostic' => secret_acrostic($x, $seed),
        'stave' => secret_stave($x),
        'way' => secret_way($x, $city)[2],
        'door' => e(MCC_SECRET_DOORS[$x] ?? 'a door'),
        'table' => secret_ledger_html(secret_ledger($seed, $x)),
        default => match ($v['kind']) {
            'district' => e(str_replace('The ', 'the ', MCC_STREETS_DISTRICTS[$x][0] ?? $x)),
            'city' => e(city_name((int)$x)),
            'hours' => secret_hours_say($x),
            'tune' => implode(', ', $chars),
            default => e($x),
        },
    };
}

// ---- is it fair?

/** What is wrong with a hunt, in plain words: an empty list if it can go out. $cities: [id => level needed]. $keeps: every keepsake there is. */
function secret_check(string $id, array $h, array $cities, array $keeps): array
{
    $bad = [];
    if (!preg_match('/^[a-z0-9-]{2,24}$/', $id)) {
        $bad[] = 'The id is 2 to 24 small letters, numbers or dashes.';
    }
    if ($h['title'] === '' || !$h['steps'] || !$h['ends']) {
        $bad[] = 'A hunt needs a title, at least one step (*) and an end (=).';
    }
    if (count($h['steps']) > 12) {
        $bad[] = 'Twelve steps is the most.';
    }
    foreach ($h['vars'] as $name => [$kind, $arg]) {
        $ok = match ($kind) {
            'district', 'person', 'word', 'city', 'ledger' => true,
            'digits', 'tune' => (int)$arg >= 2 && (int)$arg <= 6,
            'hours' => (bool)preg_match('/^\d{1,2}-\d{1,2}(,\d{1,2}-\d{1,2})*$/', $arg),
            'pick' => $arg !== '',
            default => false,
        };
        if (!$ok) {
            $bad[] = "var {$name}: there is no '{$kind} {$arg}'.";
        }
    }
    $lv = (int)($h['lv'] ?? 1);
    $used = function (string $s): array {
        preg_match_all('/\{(\w+)/', $s, $m);
        return $m[1];
    };
    $told = [];
    foreach ($h['steps'] as $i => $s) {
        $n = 'Step ' . ($i + 1);
        $at = explode(':', $s['at'] ?? '', 2) + [1 => ''];
        $where = trim($at[1], '{}');
        $fixed = $at[1] !== '' && $at[1][0] !== '{';
        if (!in_array($at[0], ['map', 'line', 'page', 'paper', 'item', 'streets', 'cell', 'ward'], true)) {
            $bad[] = "{$n}: at={$s['at']} is not a place.";
        }
        if (in_array($at[0], ['cell', 'ward'], true)) {
            $bad[] = "{$n}: a hunt cannot ask anybody to go to a cell or a ward.";
        }
        if ($at[0] === 'streets' && $fixed && !isset(MCC_STREETS_DISTRICTS[$at[1]])) {
            $bad[] = "{$n}: there is no district called {$at[1]}.";
        }
        if (in_array($at[0], ['page', 'item'], true) && $at[1] === '') {
            $bad[] = "{$n}: which {$at[0]}?";
        }
        if ($at[0] === 'page') {
            $pages = $fixed ? [$at[1]] : array_map('trim', explode(',', $h['vars'][$where][1] ?? ''));
            foreach ($pages as $p) {
                if (!preg_match('/^[a-z_]+\.php$/', $p) || !city_page_exists($p) || in_array($p, MCC_SECRET_SILENT, true) || str_starts_with($p, 'staff')) {
                    $bad[] = "{$n}: nothing can be shown on {$p}.";
                }
            }
        }
        if ($at[0] === 'map' && isset($s['sign']) && !isset(MCC_SECRET_SIGNS[$s['sign']])) {
            $bad[] = "{$n}: there is no sign called {$s['sign']}.";
        }
        if (!preg_match('/\[[^\]]+\]/', $s['pass'])) {
            $bad[] = "{$n}: the passing line (~) needs something in [brackets] to press.";
        }
        if ($s['body'] === '') {
            $bad[] = "{$n}: it has no words.";
        }
        if (isset($s['by']) && !preg_match('/^\{\w+\}$/', $s['by']) && array_diff(explode(',', $s['by']), array_keys(MCC_SECRET_PHASES))) {
            $bad[] = "{$n}: by={$s['by']} is not a time of day.";
        }
        if (isset($s['pic']) && !isset(MCC_SECRET_PICS[$s['pic']])) {
            $bad[] = "{$n}: there is no picture called {$s['pic']}.";
        }
        if ((int)($s['wait'] ?? 0) > 96) {
            $bad[] = "{$n}: 96 hours is the longest wait.";
        }
        if (isset($s['c']) && $s['c'][0] !== '{' && (!isset($cities[(int)$s['c']]) || $cities[(int)$s['c']] > $lv)) {
            $bad[] = "{$n}: a player at level {$lv} cannot get to city {$s['c']}.";
        }
        $ask = explode(':', $s['ask'] ?? '', 2) + [1 => ''];
        if ($ask[0] !== '') {
            $fits = ['code' => ['digits'], 'word' => ['word'], 'tune' => ['tune'], 'pick' => ['person', 'ledger', 'district']][$ask[0]] ?? [];
            if (!in_array($h['vars'][trim($ask[1], '{}')][0] ?? '', $fits, true)) {
                $bad[] = "{$n}: ask={$s['ask']} does not match a var of the right kind.";
            }
        }
        // the heart of it: whatever this step turns on must have been said before
        $needs = array_unique(array_merge($used($s['at'] ?? ''), $used($s['c'] ?? ''), $used($s['by'] ?? ''), $used($s['ask'] ?? '')));
        foreach ($needs as $v) {
            if (!in_array($v, $told, true)) {
                $bad[] = "{$n}: it turns on {{$v}}, which no earlier step has told the player.";
            }
        }
        foreach (array_merge($used($s['pass'] . $s['body'] . implode('', $s['hints'])), $needs) as $v) {
            if (!isset($h['vars'][$v])) {
                $bad[] = "{$n}: there is no var {$v}.";
            }
        }
        foreach ($s['ask'] ?? '' ? $used($s['pass']) : [] as $v) {
            if (str_contains($s['ask'], "{{$v}}")) {
                $bad[] = "{$n}: the passing line gives its own answer away.";
            }
        }
        $told = array_merge($told, $used($s['body']), $used($s['pass']));
    }
    if ($h['ways'] ? array_diff(array_keys($h['ways']), array_keys($h['ends'])) : !isset($h['ends'][''])) {
        $bad[] = 'Every choice (>) needs an end (=) with its letter, and a hunt with no choice needs one end with no way=.';
    }
    foreach ($h['ends'] as $end) {
        foreach (secret_gifts($end['gives'] ?? '') as [$what, $n]) {
            if (in_array($what, ['keep', ...MCC_SECRET_KINDS], true) ? !isset($keeps[$n]) : !in_array($what, ['map', 'exp', 'crystals', 'money', 'energy', 'brave', 'heat'], true)) {
                $bad[] = "The end gives {$what}" . ($n !== '' ? ":{$n}" : '') . ', and there is no such thing.';
            } elseif (isset(MCC_SECRET_MOST[$what]) && abs((int)$n) > MCC_SECRET_MOST[$what]) {
                $bad[] = "The end gives {$what}:{$n}. The most is " . MCC_SECRET_MOST[$what] . '.';
            }
        }
    }
    return array_values(array_unique($bad));
}

/** 'map,exp:2' => [['map', ''], ['exp', '2']]. */
function secret_gifts(string $gives): array
{
    return array_map(fn (string $g): array => explode(':', $g, 2) + [1 => ''], array_filter(array_map('trim', explode(',', $gives))));
}
