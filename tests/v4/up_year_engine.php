<?php
/** What the festivals and the happenings are made of: books that are whole, sums that hold, and drawings that fill. Run by tests/v4/up_year.py. No database, no clock, no luck. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
if (($argv[1] ?? '') === 'past') {                     // php up_year_engine.php past masks 2026: what the year's page says of one the hour after it ended, whatever today is. This one does need the database
    $MCC_BOOT = 'public';
    $_SERVER['SCRIPT_NAME'] = '/up_year_engine.php';
    require 'engine/boot.php';
    $e = year_event($argv[2], (int)$argv[3]);
    echo year_past($e, 2, $e['to'] + 3600);
    exit(0);
}
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
$set = [];
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok ? '' : "\n      " . substr((string)json_encode($detail), 0, 900)) . "\n";
    $bad += $ok ? 0 : 1;
}

// ---- the festivals
$wrong = [];
foreach (MCC_YEAR as $key => $x) {
    $act = year_act_of($key);
    if ($act === null || array_filter($act, fn (string $w): bool => $w === '') !== [] || strlen($x['name'] . '. ' . $act['full']) > 200) {
        $wrong[] = $key;
    }
    $lit = array_map(fn (int $n): string => year_drawing($key, $n), [0, 1, 24, MCC_YEAR_MARKS]);
    if (count(array_unique($lit)) !== 4 || max(array_map('strlen', $lit)) > 40000 || simplexml_load_string(str_replace('<svg ', "<svg xmlns='http://www.w3.org/2000/svg' ", $lit[2])) === false) {
        $wrong[] = "{$key} drawing";
    }
}
check($wrong === [], 'every festival of the year has a thing of its own to do, and a drawing that fills up', $wrong);
check(count(array_unique(array_map(fn (string $k): string => year_act_of($k)['name'], array_keys(MCC_YEAR)))) === count(MCC_YEAR), 'no two of them are the same thing');
$wrong = [];
foreach (year_book() as $key => $b) {
    foreach ($b['ways'] as $w) {
        if (count($b['ways']) !== 3 || $w['did'] === [] || $w['do'] === '' || $w['hint'] === '' || $w['after'] === '') {
            $wrong[] = $key;
        }
    }
}
check($wrong === [] && count(year_book()) + 4 === count(MCC_YEAR), 'where it is a choice of three, all three are written to the end', $wrong);
$wrong = [];
foreach (MCC_YEAR as $key => $x) {
    $e = year_event($key, 2027);
    $all = year_act_share((int)$e['days']);
    if ($all * $e['days'] < 100 || $all * ($e['days'] - 1) >= 100 || year_share($e, 0, 0, (int)$e['days']) !== 100 || year_share($e, 0, 0, 0) !== 0 || year_share($e, 9999, 9999, 99) !== 100) {
        $wrong[] = $key;
    }
}
check($wrong === [], 'every day of it is enough for the keepsake, one day fewer is not, and nothing goes over', $wrong);
check(year_goal(1, 7) === 15 && year_goal(200, 7) === 490 && year_goal(1000000, 7) === 6000, 'the drawing asks more of a full town than of an empty one, within limits', [year_goal(1, 7), year_goal(200, 7)]);
$e = year_event('midwinter', 2026);
check(year_city_part($e, 100, $e['from']) === 0 && year_city_part($e, 100, $e['to']) === 40 && year_city_part($e, 100, $e['to'] + 9999999) === 40, 'the city fills four tenths of it by itself, and never the rest');
$files = [];
for ($i = 0; $i < 7; $i++) {
    $files = array_merge($files, array_keys(year_files($e, year_day($e['from'] + $i * 86400 + 40000))));
}
check(count($files) === 21 && count(array_unique($files)) === 21, 'the clerk has three other files on the desk every day', $files);
check(array_keys(year_files($e, 20261221)) === array_keys(year_files($e, 20261221)) && array_keys(year_files($e, 20261221)) !== array_keys(year_files(year_event('midwinter', 2027), 20271221)), 'the same three for everybody, and others next year');
$names = array_map('year_mask_name', range(0, 436));
check(count(array_unique($names)) === 437, 'no two masks in a room have one name');
$who = ['userid' => 2, 'level' => 27, 'gang' => 0, 'signedup' => 1000, 'location' => 3, 'jail' => 5];
$slips = implode(' ', array_map(fn (string $k): string => year_slip($k, $who, 90000), ['level', 'gang', 'since']));
check(str_contains($slips, 'between level 20 and 29') && !preg_match('/city|jail|hospital/i', $slips), 'a mask lets slip a level band and no whereabouts', $slips);
$wrong = [];
for ($spot = 2; $spot < 200; $spot++) {
    if (!year_seat_kept($spot)) {
        $by = year_seats_by($spot);
        if (!year_seat_kept($by['city']) || year_seat_kept($by['player']) || abs($by['city'] - $spot) !== 1 || abs($by['player'] - $spot) !== 1 || year_seats_by($by['player'])['player'] !== $spot) {
            $wrong[] = $spot;
        }
    }
}
check($wrong === [], 'at the table everybody has the city on one side and a chair for a player on the other, and the two are beside each other', $wrong);

// ---- the happenings
$wrong = [];
foreach (MCC_HAPPENINGS as $key => $h) {
    $b = tonight_book()[$key] ?? null;
    if ($b === null || count($b['ways']) !== 3 || count($b['turns']) !== 3 || $b['opens'] === [] || $b['end'] === '' || $b['place'] === '') {
        $wrong[] = $key;
        continue;
    }
    foreach (array_merge([$b['ways']], array_column($b['turns'], 'ways')) as $i => $ways) {
        foreach ($ways as $w) {
            if (count($ways) !== ($i === 0 ? 3 : 2) || !isset(MCC_TONIGHT_KINDS[$w['kind']]) || $w['won'] === [] || ($w['kind'] !== 'safe' && $w['lost'] === [])) {
                $wrong[] = "{$key} {$w['do']}";
            }
            foreach (array_merge($w['won'], $w['lost']) as $l) {
                if (strlen('had the best of it: ' . $l . '.') > 200 || preg_match('/^(was|has|is)\b/', told_to_you($l))) {
                    $wrong[] = $l;
                }
            }
        }
    }
    foreach ($b['turns'] as $t) {
        if (strlen("{$h['name']}. {$t['name']}: " . strstr($t['text'] . ' ', '. ', true)) > 198) {
            $wrong[] = $t['name'];
        }
    }
}
check($wrong === [], 'every happening has three things to do, three ways to turn and two things after each, all written, and what the Wire gets fits', $wrong);
check(told_to_you('was paid, and has the stubs, and it was the wife') === 'were paid, and have the stubs, and it was the wife', 'a line told to the one who did it says "you were", and leaves the others in it alone', told_to_you('was paid, and has the stubs, and it was the wife'));
$wrong = [];
foreach ([1, 5, 20, 50, 100] as $level) {
    $best = max(array_map(fn (string $k): float => MCC_TONIGHT_KINDS[$k][0] / 100 * tonight_pay($k, $level), array_keys(MCC_TONIGHT_KINDS)));
    if (4 * $best > days_work($level) * 0.2 * 2 / 8) {              // all four of a day at the boldest, against a bonus of a fifth on two of the eight times a day somebody empties their brave
        $wrong[$level] = $best;
    }
}
check($wrong === [], 'at every level, all of a day of it pays less than the bonus is worth to somebody who uses it', $wrong);
$on = ['key' => 'gala', 'from' => 100000, 'to' => 110800];
check(tonight_turns_at($on, 100000) === 105400 && tonight_turns_at($on, 105000) === 106800 && tonight_turns_at($on, 108500) === 0, 'it turns half way, half an hour after the first visitor if that is later, and not at all with no time left');
exit($bad ? 1 : 0);
