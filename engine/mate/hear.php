<?php
declare(strict_types=1);

/**
 * LMCodes: how a machine of a player's own reads what is typed to it. Loaded by mate.php alone.
 *
 * Nothing here is sent anywhere and nothing here guesses at more than it can say why. A line is put into plain small words (lexicon.php), what it names is
 * found (something with a price, somewhere in the city, a crime, a player, a sum), and it is then held against every way of asking in asks.php. A rare word
 * counts for more than a common one. Below a certain likeness the machine says that it does not know, and offers the nearest it does.
 */

const MATE_SURE = 0.56;          // as like as this, and it is answered
const MATE_NEAR = 0.30;          // as like as this, and it is offered
const MATE_MEND = 12;            // words in one line that it will look for the right spelling of: each is held against every word it knows

function mate_lexicon(): array
{
    static $lex = null;
    if ($lex === null) {
        $lex = require __DIR__ . '/lexicon.php';
        $turn = [];
        foreach ($lex['turns'] as $to => $from) {
            foreach ($from as $f) {
                $turn[$f] = $to;
            }
        }
        uksort($turn, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $lex['turn'] = array_combine(array_map(fn (string|int $f): string => " {$f} ", array_keys($turn)), array_map(fn (string $t): string => " {$t} ", $turn));
        $lex['plain'] = array_fill_keys(explode(' ', $lex['plain']), true);
    }
    return $lex;
}

/** The line in small letters with nothing in it but words and figures: ' how much is 10 grand ' */
function mate_flat(string $said): string
{
    $s = strtolower(strtr($said, ["\x91" => "'", "\x92" => "'", '`' => "'", "\xB4" => "'", "\xA3" => ' ', '$' => ' ', "\x93" => ' ', "\x94" => ' ']));
    $s = strtr($s, ["\xE9" => 'e', "\xE8" => 'e', "\xEA" => 'e', "\xE0" => 'a', "\xE2" => 'a', "\xE4" => 'a', "\xF6" => 'o', "\xF4" => 'o', "\xFC" => 'u', "\xE7" => 'c', "\xF1" => 'n']);
    $s = (string)preg_replace('/(?<=\d),(?=\d{3})/', '', $s);
    $s = (string)preg_replace("/[^a-z0-9'.\\-+*\\/%@]+/", ' ', $s);
    $s = (string)preg_replace(["/(?<!\\d)\\.|\\.(?!\\d)/", "/(?<![a-z])'|'(?![a-z])/", '/(?<![a-z0-9])-|-(?![a-z0-9])/'], ' ', $s);
    $s = (string)preg_replace('/([a-z])\1{2,}/', '$1$1', $s);         // sooooo
    return ' ' . trim((string)preg_replace('/\s+/', ' ', $s)) . ' ';
}

/** A word without its ending, so that crimes, crime and mugging, mugged meet. */
function mate_stem(string $w): string
{
    $n = strlen($w);
    if ($n > 4 && str_ends_with($w, 'ies')) {
        return substr($w, 0, -3) . 'y';
    }
    if ($n > 5 && str_ends_with($w, 'ing')) {
        $w = substr($w, 0, -3);
    } elseif ($n > 4 && str_ends_with($w, 'ed') && !str_ends_with($w, 'eed')) {
        $w = substr($w, 0, -2);
    } elseif ($n > 3 && str_ends_with($w, 's') && !str_ends_with($w, 'ss') && !str_ends_with($w, 'us') && !str_ends_with($w, 'is')) {
        return rtrim(substr($w, 0, -1), 'e') ?: $w;
    } else {
        return $n > 4 ? rtrim($w, 'e') : $w;
    }
    $w = (string)preg_replace('/([bdgklmnprt])\1$/', '$1', $w);
    return rtrim($w, 'e') ?: $w;
}

/** Turns of phrase and slang, as the plain words for them. $words are found words, with endings on. */
function mate_plain(string $flat): array
{
    $lex = mate_lexicon();
    $flat = str_replace("'s ", ' ', strtr($flat, $lex['turn']));
    $flat = strtr($flat, $lex['turn']);
    $out = [];
    foreach (explode(' ', trim(str_replace("'", '', $flat))) as $w) {
        if ($w !== '') {
            array_push($out, ...explode(' ', $lex['slang'][$w] ?? $w));
        }
    }
    return $out;
}

/** Every way of asking, ready to be compared: [['ask' => , 'w' => [stem => weight], 'sum' => , 'raw' => ]], the weights, and the words it knows. */
function mate_ear(): array
{
    static $ear = null;
    if ($ear !== null) {
        return $ear;
    }
    $lex = mate_lexicon();
    $ways = [];
    $in = [];
    $known = [];
    foreach (require __DIR__ . '/asks.php' as $ask => [, , $said]) {
        foreach (explode('|', $said) as $way) {
            $words = preg_match('/@/', $way) ? preg_replace('/^at(who|thing|place|crime|amount)$/', '@$1', mate_plain(mate_flat(str_replace('@', 'at', $way)))) : mate_plain(mate_flat($way));
            $stems = [];
            foreach ($words as $w) {
                if ($w[0] !== '@') {
                    $known[$w] = ($known[$w] ?? 0) + 1;
                }
                $s = $w[0] === '@' ? $w : mate_stem($w);
                $stems[$s] = true;
                $in[$s][$ask] = true;
            }
            $ways[] = ['ask' => $ask, 'stems' => array_map('strval', array_keys($stems)), 'raw' => implode(' ', $words)];
        }
    }
    $weight = [];
    foreach ($in as $s => $asks) {
        $weight[$s] = ((string)$s)[0] === '@' ? 1.0 : max(0.55, 1.35 - 0.16 * count($asks));      // in one ask only: it settles things
    }
    foreach ($lex['light'] as $w => $much) {
        $weight[mate_stem((string)$w)] = $much;
    }
    foreach ($ways as &$way) {
        $way['sum'] = array_sum(array_map(fn (string $s): float => $weight[$s] ?? 1.0, $way['stems']));
    }
    unset($way);
    foreach ($lex['slang'] as $w => $to) {
        $known[$w] = $known[$w] ?? 1;
    }
    return $ear = ['ways' => $ways, 'weight' => $weight, 'known' => $known];
}

/** How far a typed word is from a real one. A letter left out is the likeliest slip, then two the wrong way round, then one too many, then a wrong one. */
function mate_slips(string $typed, string $real): float
{
    $n = strlen($typed);
    $m = strlen($real);
    $d = [];
    for ($j = 0; $j <= $m; $j++) {
        $d[0][$j] = 0.9 * $j;
    }
    for ($i = 1; $i <= $n; $i++) {
        $d[$i][0] = (float)$i;
        for ($j = 1; $j <= $m; $j++) {
            $spare = $i > 1 && $typed[$i - 1] === $typed[$i - 2] ? 0.7 : 1.0;
            $d[$i][$j] = min($d[$i - 1][$j] + $spare, $d[$i][$j - 1] + 0.9, $d[$i - 1][$j - 1] + ($typed[$i - 1] === $real[$j - 1] ? 0 : 1.2));
            if ($i > 1 && $j > 1 && $typed[$i - 1] === $real[$j - 2] && $typed[$i - 2] === $real[$j - 1]) {
                $d[$i][$j] = min($d[$i][$j], $d[$i - 2][$j - 2] + 0.85);
            }
        }
    }
    return $d[$n][$m];
}

/** What a word was meant to be, or '' if nothing it knows is near enough. */
function mate_mend(string $w, array $known): string
{
    $n = strlen($w);
    if ($n < 3 || $n > 18 || ctype_digit($w)) {
        return '';
    }
    $most = $n >= 7 ? 2 : 1;
    $best = '';
    $score = 99.0;
    foreach ($known as $k => $times) {
        $k = (string)$k;
        $l = strlen($k);
        if ($l < 3 || abs($l - $n) > $most || ($n < 5 && $k[0] !== $w[0]) || ($n === 3 && $l === 3 && count_chars($k, 3) !== count_chars($w, 3))) {
            continue;
        }
        $slips = mate_slips($w, $k);
        if ($slips > $most * 1.2 || ($slips > 1.2 && ($l < 7 || $k[0] !== $w[0]))) {
            continue;
        }
        $s = $slips + ($k[0] === $w[0] ? 0 : 0.6) + ($times === 0 ? 0.25 : 0) - min(0.3, $times / 60);
        if ($s < $score) {
            [$best, $score] = [$k, $s];
        }
    }
    return $best;
}

/** A sum in what was typed: 5k, 10 grand, 1.5m, two hundred is beyond it. Null when there is none. */
function mate_amount(string $flat): ?int
{
    if (preg_match('/ (\d{1,12}(?:\.\d{1,4})?) ?(k|grand|thousand|g|m|mil|mill|million|b|bn|billion|monkey|pony|ton)? /', $flat, $m)) {
        $by = ['k' => 1e3, 'grand' => 1e3, 'thousand' => 1e3, 'g' => 1e3, 'm' => 1e6, 'mil' => 1e6, 'mill' => 1e6, 'million' => 1e6, 'b' => 1e9, 'bn' => 1e9, 'billion' => 1e9][$m[2] ?? ''] ?? 1;
        return (int)min(9e15, round((float)$m[1] * $by));
    }
    if (preg_match('/ (?:a|half a|one) (million|grand|thousand|billion|hundred|ton|monkey|pony) /', $flat, $m)) {
        return (int)(['million' => 1e6, 'grand' => 1e3, 'thousand' => 1e3, 'billion' => 1e9, 'hundred' => 100, 'ton' => 100, 'monkey' => 500, 'pony' => 25][$m[1]] * (str_contains($flat, ' half a ') ? 0.5 : 1));
    }
    return null;
}

/** Everything with a name that a line can be about: [first stem => [[stems, kind, key, name], ...]]. Kinds: thing, place, crime. One query for items, one for the rest. */
function mate_names(): array
{
    static $all = null;
    if ($all !== null) {
        return $all;
    }
    $all = [];
    $light = array_flip(array_map('mate_stem', array_map('strval', array_keys(mate_lexicon()['light']))));
    $put = function (string $kind, string $key, string $name, string $found = '') use (&$all, $light): void {
        $stems = array_values(array_map('mate_stem', array_filter(mate_plain(mate_flat(html_entity_decode($found !== '' ? $found : $name, ENT_QUOTES, 'ISO-8859-1'))), fn (string $w): bool => !in_array($w, ['the', 'a', 'of', 'an'], true))));
        if ($stems !== [] && !(count($stems) === 1 && isset($light[$stems[0]]))) {       // "Cane" must not be heard in every "can"
            $all[$stems[0]][] = [$stems, $kind, $key, $name];
        }
    };
    foreach (mate_things() as $key => $t) {
        $put('thing', $key, $t['name']);
        foreach ($t['by'] ?? [] as $by) {
            $put('thing', $key, $t['name'], $by);
        }
    }
    foreach (mate_named('c') as $id => $name) {
        $put('crime', (string)$id, $name);
    }
    foreach (guide_topics() as $key => $t) {
        $put('place', $key, $t['title']);
    }
    foreach (require dirname(__DIR__) . '/guide/words.php' as [$names, $key]) {
        foreach (explode('|', $names) as $name) {
            $put('place', $key, $name);
        }
    }
    foreach (city_places($GLOBALS['ir']) as $id => $d) {
        $put('place', "d:{$id}", (string)$d['name']);
    }
    foreach (once('mate_doors', fn (): array => city_links($GLOBALS['ir'])) as [$href, $name]) {
        if (!str_starts_with($href, 'staff')) {
            $put('place', guide_key((string)strtok($href, '?')) ?: "p:{$href}", (string)$name);
        }
    }
    return $all;
}

/** Whether what was typed could be a player's name, and whose: asked of the database once, by the names alone. [lower-case words => row]. */
function mate_people(string $said): array
{
    global $db;
    $words = preg_split('/\s+/', trim((string)preg_replace('/[?!.,;:"]+/', ' ', $said))) ?: [];
    $try = [];
    foreach ($words as $i => $w) {
        for ($n = 1; $n <= 4 && $i + $n <= count($words); $n++) {
            $name = implode(' ', array_slice($words, $i, $n));
            $try[strtolower($name)] = $name;
            $short = preg_replace("/'s$/", '', $name);
            $try[strtolower((string)$short)] = $short;
        }
    }
    $lex = mate_lexicon();
    $try = array_filter($try, fn (string $n, int|string $k): bool => strlen($n) >= 3 && strlen($n) <= 40 && !isset($lex['light'][$k]), ARRAY_FILTER_USE_BOTH);
    if ($try === [] || count($words) > 24) {
        return [];
    }
    $ask = [];
    foreach ($try as $n) {
        $ask[] = htmlspecialchars($n, ENT_QUOTES, 'ISO-8859-1');
    }
    $out = [];
    foreach ($db->all('SELECT `userid`, `username` FROM `users` WHERE `username` IN (' . implode(', ', array_fill(0, count($ask), '?')) . ') ORDER BY LENGTH(`username`) DESC LIMIT 5', $ask) as $r) {
        $out[strtolower(html_entity_decode((string)$r['username'], ENT_QUOTES, 'ISO-8859-1'))] = $r;
    }
    return $out;
}

/**
 * What a line means: ['ask' => key or '', 'like' => 0 to 1, 'near' => [asks], 'thing' =>, 'place' =>, 'crime' =>, 'who' => row, 'amount' =>, 'words' =>, 'bare' => said little but a name].
 */
function mate_hear(string $said): array
{
    $ear = mate_ear();
    $lex = mate_lexicon();
    $flat = mate_flat($said);
    foreach (mate_named('t') as $id => $city) {                             // the other cities are all one to it: they are somewhere the train goes
        $n = ' ' . strtolower($city) . ' ';
        if ($id !== (int)$GLOBALS['ir']['location'] && !str_contains($flat, "house in{$n}")) {
            $flat = str_replace($n, ' another city ', $flat);
        }
    }
    $names = mate_names();
    $people = mate_people($said);
    foreach (array_keys($people) as $name) {                             // a player by name comes out first: 'could I beat Dusty Pete'
        $n = trim(mate_flat((string)$name));
        if ($n !== '' && !isset($ear['known'][$n])) {
            $flat = str_replace(" {$n} ", ' zzwho ', str_replace(" {$n}'s ", " {$n} ", $flat));
        }
    }
    $flat = (string)preg_replace('/ (?:player|number|id) #?(\d{1,9}) /', ' zzwho ', $flat, 1, $byid);
    $words = $mended = [];
    $name_words = [];
    foreach ($names as $list) {
        foreach ($list as $row) {
            foreach ($row[0] as $s) {
                $name_words[$s] = true;
            }
        }
    }
    foreach (mate_plain($flat) as $w) {
        $s = mate_stem($w);
        if ($w === 'zzwho' || isset($ear['known'][$w]) || ($ear['weight'][$s] ?? 0) >= 0.3 || isset($lex['light'][$w]) || isset($name_words[$s]) || isset($lex['plain'][$w]) || preg_match('/\d/', $w)) {
            $words[] = $w;
            continue;
        }
        static $spell = null;
        $spell ??= $ear['known'] + array_fill_keys(array_merge(...array_map(fn (array $l): array => array_merge(...array_map(fn (array $r): array => explode(' ', trim(mate_flat($r[3]))), $l)), array_values($names))), 0);
        $mended[$w] ??= count($mended) < MATE_MEND ? mate_mend($w, $spell) : '';
        $m = $mended[$w];
        array_push($words, ...explode(' ', $m === '' ? $w : ($lex['slang'][$m] ?? $m)));
    }
    $stems = array_map('mate_stem', $words);
    $stems = array_map(fn (string $s): string => $s === 'zzwho' ? '@who' : $s, $stems);

    // what it names: the longest name of each kind, and where it stands in the line
    $found = [];
    foreach ($stems as $i => $s) {
        foreach ($names[$s] ?? [] as [$run, $kind, $key, $name]) {
            $n = count($run);
            if (array_slice(array_values(array_filter(array_slice($stems, $i), fn (string $x): bool => !in_array($x, ['the', 'of', 'a', 'an'], true))), 0, $n) === $run && $n > ($found[$kind]['n'] ?? 0)) {
                $found[$kind] = ['n' => $n, 'at' => $i, 'key' => $key, 'name' => $name, 'run' => $run];
            }
        }
    }
    if (!isset($found['crime'])) {                                      // crimes have long names: two of its own words are enough
        $best = 1;
        foreach ($names as $list) {
            foreach ($list as [$run, $kind, $key, $name]) {
                $own = array_filter(array_unique($run), fn (string $s): bool => strlen($s) > 3 && !isset($ear['weight'][$s]));
                $hit = array_intersect($own, $stems);
                if ($kind === 'crime' && count($hit) > $best) {
                    $best = count($hit);
                    $found['crime'] = ['n' => $best, 'at' => 0, 'key' => $key, 'name' => $name, 'run' => array_values(array_intersect($run, $stems))];
                }
            }
        }
    }
    $amount = mate_amount($flat);
    $faces = [[$stems, '']];
    foreach ($found as $kind => $f) {
        $faces[] = [[...array_diff($stems, $f['run']), "@{$kind}"], $kind];
    }
    if ($amount !== null) {
        $faces[] = [[...array_filter($stems, fn (string $s): bool => !preg_match('/\d|^(grand|thousand|million|billion|mil|bn|hundr|k)$/', $s)), '@amount'], 'amount'];
    }
    $like = [];
    $by = [];
    foreach ($faces as [$q, $kind]) {
        $q = array_unique($q);
        $w = [];
        foreach ($q as $s) {
            $w[$s] = $ear['weight'][$s] ?? (isset($lex['plain'][$s]) ? 0.6 : 0.9);
        }
        $sum = array_sum($w);
        foreach ($ear['ways'] as $way) {
            $same = 0.0;
            foreach ($way['stems'] as $s) {
                $same += $w[$s] ?? 0;
            }
            if ($same <= 0) {
                continue;
            }
            $score = $same / ($same + 0.62 * ($way['sum'] - $same) + 0.42 * ($sum - $same)) - ($kind === '' ? 0 : ($kind === 'place' ? 0.08 : 0.04)) + ($way['raw'] === implode(' ', $words) ? 0.05 : 0);
            if ($score > ($like[$way['ask']] ?? 0)) {
                $like[$way['ask']] = $score;
                $by[$way['ask']] = $kind;
            }
        }
    }
    arsort($like);
    $ask = (string)array_key_first($like);
    $top = $like[$ask] ?? 0.0;
    $heavy = array_filter($stems, fn (string $s): bool => ($ear['weight'][$s] ?? 1.0) >= 0.5);
    $out = ['ask' => $top >= MATE_SURE ? $ask : '', 'like' => round($top, 3), 'near' => array_values(array_filter(array_slice(array_keys(array_filter($like, fn (float $x): bool => $x >= MATE_NEAR)), 0, 5), fn (string $a): bool => $a !== 'low')),
        'by' => $by[$ask] ?? '', 'amount' => $amount, 'words' => $words, 'flat' => $flat, 'who' => null, 'wanted' => $found, 'bare' => count($heavy) <= max(1, max([0, ...array_column($found, 'n')]))];
    foreach (['thing', 'place', 'crime'] as $kind) {
        $out[$kind] = $found[$kind]['key'] ?? '';
    }
    $out['who'] = $people === [] ? null : reset($people);
    if ($out['who'] === null && $byid && preg_match('/(?:player|number|id) #?(\d{1,9})/i', $said, $m)) {
        $out['who'] = $GLOBALS['db']->row('SELECT `userid`, `username` FROM `users` WHERE `userid` = ?', [(int)$m[1]]) ?: null;
    }
    return $out;
}
